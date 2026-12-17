<?php
declare(strict_types=1);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 8 * 1024 * 1024 || ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 0 && empty($_POST) && empty($_FILES))) ryuServiceError(413);
    $action = requestString($_POST, 'action');
    
    
    
    $honeypotExemptActions = ['admin_reauth','account_add','account_switch','account_remove'];
    if (!in_array($action, $honeypotExemptActions, true) && trim(requestString($_POST, 'middle_name_r4')) !== '') ryuServiceError(400);
    verifyCsrf($action);
    try {
        if ($action === 'register') {
            if (!rateLimit($db, 'register', 5, 3600)) throw new UserFacingException('تعداد تلاش‌ها زیاد است.');
            $username = trim(requestString($_POST, 'username'));
            $display = cleanText(requestString($_POST, 'display_name'), 40);
            $password = requestString($_POST, 'password');
            if (!preg_match('/\A[a-zA-Z0-9_]{7,24}\z/', $username))
                throw new UserFacingException('شناسه باید ۷ تا ۲۴ نویسه انگلیسی، عدد یا زیرخط باشد.');
            if (strtolower($username) === 'question') throw new UserFacingException('شناسهٔ question برای حساب رسمی سؤال روز رزرو شده است.');
            if ($display === '') $display = $username;
            if (strlen($password) < 10 || strlen($password) > 200)
                throw new UserFacingException('رمز عبور باید حداقل ۱۰ نویسه باشد.');
            $newUserId = 0;
            $db->beginTransaction();
            try {
                
                $claimAdmin = $db->prepare("UPDATE app_meta SET meta_value='1' WHERE meta_key='initial_admin_created' AND meta_value='0'");
                $claimAdmin->execute();
                $role = $claimAdmin->rowCount() === 1 ? 'admin' : 'user';
                $db->prepare('INSERT INTO users(username,password_hash,display_name,role,language) VALUES(?,?,?,?,?)')
                   ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $display, $role, deviceLanguage()]);
                $newUserId = (int)$db->lastInsertId();
                if ($newUserId < 1) throw new RuntimeException('New account ID was not returned by MySQL.');
                $db->commit();
            } catch (Throwable $registrationError) {
                if ($db->inTransaction()) $db->rollBack();
                throw $registrationError;
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = $newUserId;
            $_SESSION['linked_accounts'] = [$newUserId];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            if ($role === 'admin') {
                $_SESSION['admin_auth_at'] = time();
                $_SESSION['admin_auth_uid'] = $newUserId;
            } else {
                unset($_SESSION['admin_auth_at'], $_SESSION['admin_auth_uid']);
            }
            issueRyuRememberToken($db,$newUserId);
            flash($role === 'admin' ? 'حساب مدیر ساخته شد.' : 'خوش آمدید.');
            redirect('./');
        }
        if ($action === 'login') {
            if (!rateLimit($db, 'login:'.strtolower(trim(requestString($_POST, 'username'))), 8, 900))
                throw new UserFacingException('تلاش‌های ورود زیاد است.');
            $q = $db->prepare('SELECT * FROM users WHERE username=?');
            $q->execute([trim(requestString($_POST, 'username'))]);
            $found = $q->fetch();
            if (!$found || (int)($found['system_account'] ?? 0) === 1 || !password_verify(requestString($_POST, 'password'), $found['password_hash']))
                throw new UserFacingException('شناسه یا رمز عبور اشتباه است.');
            if ((int)($found['banned'] ?? 0) === 1 && $found['role'] !== 'admin')
                throw new UserFacingException('دسترسی این حساب توسط مدیریت مسدود شده است.');
            if (!in_array(($found['language'] ?? ''), ['fa','en'], true)) {
                $db->prepare('UPDATE users SET language=? WHERE id=?')->execute([deviceLanguage(),$found['id']]);
            }
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$found['id'];
            $_SESSION['linked_accounts'] = [(int)$found['id']];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            if (($found['role'] ?? '') === 'admin') {
                $_SESSION['admin_auth_at'] = time();
                $_SESSION['admin_auth_uid'] = (int)$found['id'];
            } else {
                unset($_SESSION['admin_auth_at'], $_SESSION['admin_auth_uid']);
            }
            issueRyuRememberToken($db,(int)$found['id']);
            flash('خوش برگشتید.');
            redirect(safeReturnTarget(requestString($_POST, 'next', './')));
        }
        if ($action === 'logout') {
            requireLogin($user);
            $rememberCookie = $_COOKIE['ryu_remember'] ?? '';
            if (is_string($rememberCookie) && preg_match('/\A([a-f0-9]{24})\.[a-f0-9]{64}\z/', $rememberCookie, $rememberParts)) {
                $db->prepare('DELETE FROM remember_tokens WHERE selector=? AND user_id=?')->execute([$rememberParts[1],(int)$user['id']]);
            }
            clearRyuRememberCookie();
            $_SESSION = [];
            session_regenerate_id(true);
            flash('خارج شدید.');
            redirect('./');
        }
        requireLogin($user);
        if ($action === 'report_user') {
            requireLogin($user);
            if (!rateLimit($db,'report-user:'.(int)$user['id'],5,3600)) throw new UserFacingException('تعداد گزارش‌ها بیش از حد مجاز است؛ بعداً دوباره تلاش کن.');
            $targetId = filter_var($_POST['target_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if (!is_int($targetId) || $targetId === (int)$user['id']) throw new UserFacingException('حساب انتخاب‌شده برای گزارش معتبر نیست.');
            $reason = requestString($_POST,'reason','other');
            $allowedReasons = ['spam','harassment','impersonation','inappropriate','other'];
            if (!in_array($reason,$allowedReasons,true)) throw new UserFacingException('دلیل گزارش معتبر نیست.');
            $details = cleanText(requestString($_POST,'details'),500);
            $targetQ = $db->prepare('SELECT id,username,system_account,banned FROM users WHERE id=? LIMIT 1');
            $targetQ->execute([$targetId]);
            $reportedUser = $targetQ->fetch(PDO::FETCH_ASSOC);
            if (!$reportedUser || (int)$reportedUser['banned'] === 1 || (int)$reportedUser['system_account'] === 1 || (string)$reportedUser['username'] === 'question') throw new UserFacingException('این حساب قابل گزارش نیست.');
            
            $db->beginTransaction();
            try {
                $targetLock = $db->prepare('SELECT id FROM users WHERE id=? AND banned=0 AND system_account=0 FOR UPDATE');
                $targetLock->execute([$targetId]);
                if (!$targetLock->fetchColumn()) throw new UserFacingException('این حساب دیگر قابل گزارش نیست.');
                $duplicateQ = $db->prepare("SELECT id FROM user_reports WHERE reporter_id=? AND target_user_id=? AND status='pending' LIMIT 1 FOR UPDATE");
                $duplicateQ->execute([(int)$user['id'],$targetId]);
                if ($duplicateQ->fetchColumn()) throw new UserFacingException('گزارش قبلی تو برای این حساب هنوز در حال بررسی است.');
                $db->prepare("INSERT INTO user_reports(reporter_id,target_user_id,reason,details,status) VALUES(?,?,?,?, 'pending')")
                   ->execute([(int)$user['id'],$targetId,$reason,$details !== '' ? $details : null]);
                $db->commit();
            } catch (Throwable $reportError) {
                if ($db->inTransaction()) $db->rollBack();
                throw $reportError;
            }
            flash('گزارش به مدیر ارسال شد و پس از بررسی نتیجه‌اش مشخص می‌شود.');
            redirect('?page=profile&u='.rawurlencode((string)$reportedUser['username']));
        }
        if ($action === 'save_push_preference') {
            if (!rateLimit($db,'push-preference:'.(int)$user['id'],20,3600)) throw new UserFacingException('تغییر تنظیمات اعلان بیش از حد مجاز است.');
            $enabled = requestString($_POST,'push_enabled','0') === '1' ? 1 : 0;
            $db->prepare('UPDATE users SET push_enabled=? WHERE id=?')->execute([$enabled,(int)$user['id']]);
            if ($enabled === 0) {
                $db->prepare('DELETE q FROM push_delivery_queue q JOIN notifications n ON n.id=q.notification_id WHERE n.user_id=?')->execute([(int)$user['id']]);
            }
            flash($enabled ? 'ارسال اعلان‌های دستگاه فعال شد؛ اعلان‌های داخل سایت همواره حفظ می‌شوند.' : 'ارسال اعلان‌های دستگاه خاموش شد؛ اعلان‌های داخل سایت همچنان نمایش داده می‌شوند.');
            redirect('?page=settings#push-notifications');
        }
        if ($action === 'push_subscribe') {
            if (!ryuPushRuntimeReady()) throw new UserFacingException('سرویس Push روی سرور آماده نیست؛ PHP 8.1، OpenSSL و cURL لازم است.');
            if (!rateLimit($db,'push-subscribe:'.(int)$user['id'],12,3600)) throw new UserFacingException('تعداد دفعات ثبت دستگاه زیاد است؛ بعداً دوباره تلاش کن.');
            $rawSubscription=requestString($_POST,'subscription');
            if ($rawSubscription==='' || strlen($rawSubscription)>6000) throw new UserFacingException('اطلاعات اشتراک اعلان معتبر نیست.');
            $subscription=json_decode($rawSubscription,true);
            if (!is_array($subscription)) throw new UserFacingException('ساختار اشتراک اعلان معتبر نیست.');
            $endpoint=$subscription['endpoint'] ?? '';
            $keys=$subscription['keys'] ?? [];
            if (!is_string($endpoint) || strlen($endpoint)>2048 || !is_array($keys)) throw new UserFacingException('اطلاعات دستگاه معتبر نیست.');
            if (!ryuPushEndpointAllowed($endpoint)) throw new UserFacingException('نشانی یا ارائه‌دهندهٔ سرویس اعلان معتبر نیست.');
            $p256dh=$keys['p256dh'] ?? ''; $auth=$keys['auth'] ?? '';
            if (!is_string($p256dh) || !is_string($auth) || strlen($p256dh)>128 || strlen($auth)>64) throw new UserFacingException('کلیدهای دستگاه معتبر نیستند.');
            $decodePushKey=static function(string $value): string|false {
                if (!preg_match('/\A[A-Za-z0-9_-]+\z/',$value)) return false;
                return base64_decode(strtr($value,'-_','+/').str_repeat('=',(4-strlen($value)%4)%4),true);
            };
            $decodedPublic=$decodePushKey($p256dh); $decodedAuth=$decodePushKey($auth);
            if (!is_string($decodedPublic) || strlen($decodedPublic)!==65 || $decodedPublic[0]!=="\x04" || !is_string($decodedAuth) || strlen($decodedAuth)!==16) throw new UserFacingException('کلیدهای رمزنگاری دستگاه قابل‌قبول نیستند.');
            $endpointHash=hash('sha256',$endpoint);
            $existingSubQ=$db->prepare('SELECT id,user_id FROM push_subscriptions WHERE endpoint_hash=? LIMIT 1');
            $existingSubQ->execute([$endpointHash]);
            $existingSub=$existingSubQ->fetch(PDO::FETCH_ASSOC);
            if ($existingSub && (int)$existingSub['user_id'] !== (int)$user['id']) {
                $db->prepare('DELETE FROM push_delivery_queue WHERE subscription_id=?')->execute([(int)$existingSub['id']]);
            }
            $db->prepare('INSERT INTO push_subscriptions(user_id,endpoint_hash,endpoint,p256dh,auth) VALUES(?,?,?,?,?) '
                .'ON DUPLICATE KEY UPDATE user_id=VALUES(user_id),endpoint=VALUES(endpoint),p256dh=VALUES(p256dh),auth=VALUES(auth),updated_at=CURRENT_TIMESTAMP')
                ->execute([(int)$user['id'],$endpointHash,$endpoint,$p256dh,$auth]);
            $deviceQ=$db->prepare('SELECT id FROM push_subscriptions WHERE user_id=? ORDER BY updated_at DESC,id DESC');
            $deviceQ->execute([(int)$user['id']]);
            $deviceIds=array_map('intval',$deviceQ->fetchAll(PDO::FETCH_COLUMN));
            if (count($deviceIds)>3) {
                $drop=array_slice($deviceIds,3);
                $marks=implode(',',array_fill(0,count($drop),'?'));
                $db->prepare('DELETE FROM push_subscriptions WHERE id IN ('.$marks.')')->execute($drop);
            }
            jsonResponse(['ok'=>true,'message'=>'این دستگاه برای دریافت اعلان آماده شد.']);
        }
        if ($action === 'toggle_push_mute') {
            $targetId=filter_var($_POST['target_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if (!is_int($targetId) || $targetId===(int)$user['id']) throw new UserFacingException('حساب انتخاب‌شده معتبر نیست.');
            if (!rateLimit($db,'push-mute:'.(int)$user['id'],40,3600)) throw new UserFacingException('تغییر تنظیمات اعلان حساب‌ها بیش از حد مجاز است.');
            if (isBlockedBetween($db,(int)$user['id'],$targetId)) throw new UserFacingException('این حساب در حال حاضر در دسترس نیست.');
            $followQ=$db->prepare('SELECT 1 FROM follows WHERE follower_id=? AND followed_id=? LIMIT 1');
            $followQ->execute([(int)$user['id'],$targetId]);
            if (!$followQ->fetchColumn()) throw new UserFacingException('برای تنظیم اعلان، ابتدا باید این حساب را دنبال کنی.');
            $muteQ=$db->prepare('SELECT 1 FROM push_notification_mutes WHERE user_id=? AND muted_user_id=? LIMIT 1');
            $muteQ->execute([(int)$user['id'],$targetId]);
            if ($muteQ->fetchColumn()) {
                $db->prepare('DELETE FROM push_notification_mutes WHERE user_id=? AND muted_user_id=?')->execute([(int)$user['id'],$targetId]);
                flash('اعلان‌های دستگاه از این حساب دوباره فعال شدند.');
            } else {
                $db->prepare('INSERT IGNORE INTO push_notification_mutes(user_id,muted_user_id) VALUES(?,?)')->execute([(int)$user['id'],$targetId]);
                $db->prepare('DELETE q FROM push_delivery_queue q JOIN notifications n ON n.id=q.notification_id WHERE n.user_id=? AND n.actor_id=?')->execute([(int)$user['id'],$targetId]);
                flash('اعلان‌های دستگاه از این حساب خاموش شدند؛ اعلان‌های داخل سایت تغییر نمی‌کنند.');
            }
            $usernameQ=$db->prepare('SELECT username FROM users WHERE id=? LIMIT 1');
            $usernameQ->execute([$targetId]);
            $targetUsername=(string)$usernameQ->fetchColumn();
            redirect('?page=profile&u='.rawurlencode($targetUsername));
        }
        if ($action === 'save_font_preference') {
            $font = requestString($_POST, 'font', 'system');
            if (!in_array($font, ['system', 'vazirmatn', 'notosans', 'iransans', 'tanha'], true)) {
                throw new UserFacingException('فونت انتخاب‌شده معتبر نیست.');
            }
            if (!rateLimit($db, 'font-preference:' . (int)$user['id'], 20, 60)) {
                throw new UserFacingException('تغییر فونت بیش از حد مجاز است. کمی بعد دوباره تلاش کن.');
            }
            $font = normalizeRyuFont($font);
            $db->prepare('UPDATE users SET font=? WHERE id=?')->execute([$font, (int)$user['id']]);
            jsonResponse(['ok'=>true, 'font'=>$font]);
        }
        if ($action === 'save_settings') {
            $theme = requestString($_POST, 'theme', 'light');
            $font = requestString($_POST, 'font', 'system');
            $language = requestString($_POST, 'language', (string)($user['language'] ?? deviceLanguage()));
            if (!in_array($theme, ['light', 'dark'], true)) throw new UserFacingException('پوسته انتخاب‌شده معتبر نیست.');
            if (!in_array($font, ['system', 'vazirmatn', 'notosans', 'iransans', 'tanha'], true)) throw new UserFacingException('فونت انتخاب‌شده معتبر نیست.');
            $font = normalizeRyuFont($font);
            if (!in_array($language, ['fa','en'], true)) throw new UserFacingException('زبان انتخاب‌شده معتبر نیست.');
            $db->prepare('UPDATE users SET theme=?,font=?,language=? WHERE id=?')->execute([$theme,$font,$language,$user['id']]);
            flash('تنظیمات ظاهری ذخیره شد.');
            redirect('?page=settings');
        }
        if ($action === 'save_status') {
            $statusBody = cleanText(requestString($_POST, 'status_body'), 120);
            $durationRaw = filter_var($_POST['status_minutes'] ?? '30', FILTER_VALIDATE_INT);
            if (!is_int($durationRaw)) throw new UserFacingException('مدت وضعیت باید عددی بین ۱۰ تا ۱۴۴۰ دقیقه باشد.');
            $duration = $durationRaw;
            if ($duration < 10 || $duration > 1440) throw new UserFacingException('مدت وضعیت باید بین ۱۰ دقیقه تا ۲۴ ساعت باشد.');
            if (!rateLimit($db, 'status:'.$user['id'], 20, 3600)) throw new UserFacingException('تغییر وضعیت بیش از حد مجاز است.');
            if ($statusBody === '') {
                $db->prepare('DELETE FROM user_status WHERE user_id=?')->execute([(int)$user['id']]);
                flash('وضعیت حذف شد.');
            } else {
                $q = $db->prepare('INSERT INTO user_status(user_id,body,expires_at) VALUES(?,?,DATE_ADD(UTC_TIMESTAMP(), INTERVAL '.$duration.' MINUTE)) ON DUPLICATE KEY UPDATE body=VALUES(body),expires_at=VALUES(expires_at),updated_at=CURRENT_TIMESTAMP');
                $q->execute([(int)$user['id'],$statusBody]);
                flash('وضعیت برای '.$duration.' دقیقه ثبت شد.');
            }
            redirect('?page=edit-profile#status-settings');
        }
        if ($action === 'save_profile_customization') {
            $accent = requestString($_POST, 'profile_accent', '#2196F3');
            $style = requestString($_POST, 'profile_style', 'classic');
            $allowedAccents = ['#2196F3','#8B5CF6','#16A085','#E08B34','#E05274'];
            if (!in_array($accent,$allowedAccents,true) || !in_array($style,['classic','compact'],true)) throw new UserFacingException('تنظیمات پروفایل معتبر نیست.');
            $db->prepare('UPDATE users SET profile_accent=?,profile_style=? WHERE id=?')->execute([$accent,$style,(int)$user['id']]);
            flash('ظاهر پروفایل ذخیره شد.');
            redirect('?page=edit-profile#profile-customization');
        }
        if ($action === 'account_add') {
            if (!rateLimit($db,'account-add:'.(int)$user['id'].':'.($_SERVER['REMOTE_ADDR'] ?? 'unknown'),5,900)) throw new UserFacingException('تلاش برای افزودن حساب زیاد است.');
            $currentId = (int)$user['id'];
            $existingLinked = linkedAccountId($db,$currentId);
            if ($existingLinked > 0) throw new UserFacingException('این حساب قبلاً به حساب دیگری متصل شده است؛ ابتدا آن را جدا کن.');
            $username = trim(requestString($_POST,'account_username'));
            $password = requestString($_POST,'account_password');
            $currentPassword = requestString($_POST,'current_password');
            if (!preg_match('/\A[A-Za-z0-9_]{2,24}\z/',$username) || $password==='' || $currentPassword==='' || strlen($password)>200 || strlen($currentPassword)>200) throw new UserFacingException('اطلاعات هر دو حساب را کامل وارد کن.');
            $currentHashQ = $db->prepare('SELECT password_hash FROM users WHERE id=? LIMIT 1');
            $currentHashQ->execute([$currentId]);
            if (!password_verify($currentPassword,(string)$currentHashQ->fetchColumn())) throw new UserFacingException('رمز حساب فعلی درست نیست.');
            $q = $db->prepare('SELECT id,password_hash,banned,role,system_account FROM users WHERE username=? LIMIT 1');
            $q->execute([$username]); $candidate = $q->fetch();
            if (!$candidate || (int)($candidate['system_account'] ?? 0) === 1 || !password_verify($password,(string)$candidate['password_hash'])) throw new UserFacingException('شناسه یا رمز حساب دوم درست نیست.');
            $candidateId = (int)$candidate['id'];
            if ($candidateId === $currentId) throw new UserFacingException('این حساب، حساب فعلی است.');
            if ((int)$candidate['banned'] === 1 && (string)$candidate['role'] !== 'admin') throw new UserFacingException('این حساب در حال حاضر قابل اتصال نیست.');
            try {
                $db->beginTransaction();
                $userLockQ = $db->prepare('SELECT id FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE');
                $userLockQ->execute([$currentId,$candidateId]);
                if (count($userLockQ->fetchAll(PDO::FETCH_COLUMN)) !== 2) throw new UserFacingException('یکی از حساب‌ها دیگر در دسترس نیست.');
                $lockQ = $db->prepare('SELECT user_id FROM account_links_v2 WHERE user_id IN (?,?) OR linked_user_id IN (?,?) FOR UPDATE');
                $lockQ->execute([$currentId,$candidateId,$currentId,$candidateId]);
                if ($lockQ->fetch()) throw new UserFacingException('یکی از حساب‌ها قبلاً به حساب دیگری متصل شده است.');
                $db->prepare('INSERT INTO account_links_v2(user_id,linked_user_id) VALUES(?,?),(?,?)')->execute([$currentId,$candidateId,$candidateId,$currentId]);
                $db->commit();
            } catch (Throwable $linkError) {
                if ($db->inTransaction()) $db->rollBack();
                if ($linkError instanceof UserFacingException) throw $linkError;
                if ($linkError instanceof PDOException && (string)$linkError->getCode()==='23000') throw new UserFacingException('یکی از حساب‌ها قبلاً به حساب دیگری متصل شده است.');
                throw $linkError;
            }
            $_SESSION['linked_accounts'] = [$currentId,$candidateId];
            unset($_SESSION['account_switch_csrf_grace']);
            session_regenerate_id(true); $_SESSION['csrf'] = bin2hex(random_bytes(32));
            flash('حساب دوم با موفقیت متصل شد.');
            redirect('?page=settings#accounts');
        }
        if ($action === 'account_switch') {
            if (!rateLimit($db,'account-switch:'.(int)$user['id'],20,900)) throw new UserFacingException('تعداد تلاش‌های جابه‌جایی زیاد است.');
            $targetId = filter_var($_POST['target_account_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $currentId = (int)$user['id'];
            if (!is_int($targetId) || $targetId === $currentId) throw new UserFacingException('حساب انتخاب‌شده معتبر نیست.');
            $switchPassword=requestString($_POST,'account_password');
            if ($switchPassword === '' || strlen($switchPassword)>200) throw new UserFacingException('رمز حساب مقصد را وارد کن.');
            $db->beginTransaction();
            try {
                
                
                $userLockQ = $db->prepare('SELECT id FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE');
                $userLockQ->execute([$currentId,$targetId]);
                if (count($userLockQ->fetchAll(PDO::FETCH_COLUMN)) !== 2) throw new UserFacingException('یکی از حساب‌ها دیگر در دسترس نیست.');
                if (linkedAccountId($db,$currentId) !== $targetId) throw new UserFacingException('حساب انتخاب‌شده به این حساب متصل نیست.');
                $q = $db->prepare('SELECT id,password_hash,banned,role,system_account FROM users WHERE id=? LIMIT 1 FOR UPDATE');
                $q->execute([$targetId]); $candidate = $q->fetch();
                if (!$candidate || (int)($candidate['system_account'] ?? 0) === 1 || ((int)$candidate['banned'] === 1 && (string)$candidate['role'] !== 'admin') || !password_verify($switchPassword,(string)($candidate['password_hash'] ?? ''))) throw new UserFacingException('رمز حساب مقصد درست نیست یا حساب در دسترس نیست.');
                $db->commit();
            } catch (Throwable $switchError) {
                if ($db->inTransaction()) $db->rollBack();
                throw $switchError;
            }
            
            issueRyuRememberToken($db,$targetId);
            rememberAccountSwitchCsrf($currentId,$targetId);
            session_regenerate_id(true);
            $_SESSION['uid'] = $targetId;
            $_SESSION['linked_accounts'] = [$targetId,$currentId];
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            if ((string)$candidate['role'] === 'admin') {
                
                $_SESSION['admin_auth_at'] = time();
                $_SESSION['admin_auth_uid'] = $targetId;
            } else {
                unset($_SESSION['admin_auth_at'],$_SESSION['admin_auth_uid']);
            }
            flash('حساب تغییر کرد.');
            redirect('./');
        }
        if ($action === 'account_remove') {
            if (!rateLimit($db,'account-remove:'.(int)$user['id'],8,900)) throw new UserFacingException('تعداد تلاش‌های جداسازی حساب زیاد است.');
            $targetId = filter_var($_POST['target_account_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            $currentId = (int)$user['id'];
            if (!is_int($targetId) || $targetId === $currentId) throw new UserFacingException('حساب انتخاب‌شده معتبر نیست.');
            $unlinkPassword = requestString($_POST,'account_password');
            if ($unlinkPassword === '' || strlen($unlinkPassword)>200) throw new UserFacingException('برای جداسازی، رمز حساب فعلی را وارد کن.');
            $db->beginTransaction();
            try {
                $userLockQ = $db->prepare('SELECT id FROM users WHERE id IN (?,?) ORDER BY id FOR UPDATE');
                $userLockQ->execute([$currentId,$targetId]);
                if (count($userLockQ->fetchAll(PDO::FETCH_COLUMN)) !== 2) throw new UserFacingException('یکی از حساب‌ها دیگر در دسترس نیست.');
                if (linkedAccountId($db,$currentId) !== $targetId) throw new UserFacingException('حساب انتخاب‌شده به این حساب متصل نیست.');
                $passwordQ = $db->prepare('SELECT password_hash FROM users WHERE id=? LIMIT 1 FOR UPDATE');
                $passwordQ->execute([$currentId]);
                $currentHash = (string)$passwordQ->fetchColumn();
                if (!password_verify($unlinkPassword,$currentHash)) throw new UserFacingException('برای جداکردن حساب، رمز حساب فعلی را درست وارد کن.');
                $db->prepare('DELETE FROM account_links_v2 WHERE user_id IN (?,?) OR linked_user_id IN (?,?)')->execute([$currentId,$targetId,$currentId,$targetId]);
                $db->commit();
            } catch (Throwable $unlinkError) { if($db->inTransaction())$db->rollBack(); throw $unlinkError; }
            $_SESSION['linked_accounts'] = [$currentId];
            unset($_SESSION['account_switch_csrf_grace']);
            session_regenerate_id(true); $_SESSION['csrf'] = bin2hex(random_bytes(32));
            flash('حساب دوم جدا شد.');
            redirect('?page=settings#accounts');
        }
        if ($action === 'draft_save') {
            requireLogin($user);
            if (!rateLimit($db, 'draft-save:'.$user['id'], 180, 300)) {
                jsonResponse(['ok'=>false,'message'=>'ذخیرهٔ خودکار موقتاً محدود شده است.'],429);
            }
            $body = cleanText(requestString($_POST, 'body'), MAX_POST);
            $draftRaw = $_POST['draft_id'] ?? '';
            $draftId = is_scalar($draftRaw) ? (int)$draftRaw : 0;
            if ($draftId < 0) $draftId = 0;
            if ($body === '') {
                if ($draftId > 0) $db->prepare('DELETE FROM post_drafts WHERE id=? AND user_id=?')->execute([$draftId,(int)$user['id']]);
                jsonResponse(['ok'=>true,'draft_id'=>0,'deleted'=>true]);
            }
            if ($draftId > 0) {
                $owned = $db->prepare('SELECT id FROM post_drafts WHERE id=? AND user_id=? LIMIT 1');
                $owned->execute([$draftId,(int)$user['id']]);
                if (!$owned->fetchColumn()) $draftId = 0;
            }
            if ($draftId > 0) {
                $db->prepare('UPDATE post_drafts SET body=?,updated_at=CURRENT_TIMESTAMP WHERE id=? AND user_id=?')->execute([$body,$draftId,(int)$user['id']]);
            } else {
                $db->beginTransaction();
                try {
                    $countQ = $db->prepare('SELECT COUNT(*) FROM post_drafts WHERE user_id=?');
                    $countQ->execute([(int)$user['id']]);
                    if ((int)$countQ->fetchColumn() >= 10) {
                        $oldestQ = $db->prepare('SELECT id FROM post_drafts WHERE user_id=? ORDER BY updated_at ASC,id ASC LIMIT 1');
                        $oldestQ->execute([(int)$user['id']]);
                        $oldestId = (int)$oldestQ->fetchColumn();
                        if ($oldestId > 0) $db->prepare('DELETE FROM post_drafts WHERE id=? AND user_id=?')->execute([$oldestId,(int)$user['id']]);
                    }
                    $db->prepare('INSERT INTO post_drafts(user_id,body) VALUES(?,?)')->execute([(int)$user['id'],$body]);
                    $draftId = (int)$db->lastInsertId();
                    $db->commit();
                } catch (Throwable $draftError) {
                    if ($db->inTransaction()) $db->rollBack();
                    throw $draftError;
                }
            }
            jsonResponse(['ok'=>true,'draft_id'=>$draftId,'saved_at'=>gmdate('c')]);
        }
        if ($action === 'draft_delete') {
            requireLogin($user);
            $draftId = filter_var($_POST['draft_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if (!is_int($draftId)) throw new UserFacingException('پیش‌نویس انتخاب‌شده معتبر نیست.');
            $deleteDraft = $db->prepare('DELETE FROM post_drafts WHERE id=? AND user_id=?');
            $deleteDraft->execute([$draftId,(int)$user['id']]);
            if ($deleteDraft->rowCount() !== 1) throw new UserFacingException('پیش‌نویس پیدا نشد.');
            flash('پیش‌نویس حذف شد.');
            redirect('?page=drafts');
        }
        if ($action === 'post') {
            if (!rateLimit($db, 'post:'.$user['id'], 5, 300)) throw new UserFacingException('کمی بعد دوباره پست بگذارید.');
            $body = cleanText(requestString($_POST, 'body'), MAX_POST);
            if ($body === '') throw new UserFacingException('متن خالی است.');
            $contentType = requestString($_POST,'content_type','normal');
            if (!in_array($contentType,['normal','poll','series'],true)) $contentType='normal';
            $parts = [$body];
            $newPostIds = [];
            if ($contentType === 'poll') {
                $rawOptions = $_POST['poll_options'] ?? [];
                if (!is_array($rawOptions)) throw new UserFacingException('گزینه‌های نظرسنجی معتبر نیستند.');
                $options = []; $optionPositions = [];
                foreach (array_slice($rawOptions,0,4) as $rawIndex=>$raw) {
                    if (!is_string($raw)) continue;
                    $value = cleanText($raw,100);
                    if ($value === '') continue;
                    $normalized = mb_strtolower($value,'UTF-8');
                    $existingPosition = null;
                    foreach ($options as $existingIndex=>$existingValue) {
                        if (mb_strtolower($existingValue,'UTF-8') === $normalized) { $existingPosition = $existingIndex + 1; break; }
                    }
                    if ($existingPosition !== null) $optionPositions[(int)$rawIndex+1] = $existingPosition;
                    else { $options[]=$value; $optionPositions[(int)$rawIndex+1] = count($options); }
                }
                if (count($options)<2) throw new UserFacingException('برای نظرسنجی دست‌کم دو گزینهٔ متفاوت وارد کن.');
                $quizEnabled = isset($_POST['quiz_enabled']) && is_scalar($_POST['quiz_enabled']) && (string)$_POST['quiz_enabled'] === '1';
                $correctRaw = isset($_POST['correct_option_index']) && is_scalar($_POST['correct_option_index']) ? (int)$_POST['correct_option_index'] : 0;
                $correctPosition = $quizEnabled ? (int)($optionPositions[$correctRaw] ?? 0) : 0;
                if ($quizEnabled && ($correctRaw < 1 || $correctRaw > 4 || $correctPosition < 1 || $correctPosition > count($options))) {
                    throw new UserFacingException('برای آزمون، یکی از گزینه‌های معتبر را به‌عنوان پاسخ درست انتخاب کن.');
                }
                $db->beginTransaction();
                try {
                    $db->prepare('INSERT INTO posts(user_id,body) VALUES(?,?)')->execute([(int)$user['id'],$body]);
                    $postId=(int)$db->lastInsertId();
                    $db->prepare('INSERT INTO polls(post_id,quiz_mode) VALUES(?,?)')->execute([$postId,$quizEnabled?1:0]);
                    $pollId=(int)$db->lastInsertId();
                    $oq=$db->prepare('INSERT INTO poll_options(poll_id,label,position) VALUES(?,?,?)');
                    $correctOptionId=0;
                    foreach ($options as $idx=>$label) { $oq->execute([$pollId,$label,$idx+1]); if ($quizEnabled && $correctPosition===$idx+1) $correctOptionId=(int)$db->lastInsertId(); }
                    if ($quizEnabled && $correctOptionId>0) $db->prepare('UPDATE polls SET correct_option_id=? WHERE id=?')->execute([$correctOptionId,$pollId]);
                    $db->commit(); $newPostIds[]=$postId;
                } catch (Throwable $pollError) { if($db->inTransaction())$db->rollBack(); throw $pollError; }
            } elseif ($contentType === 'series') {
                $seriesTitle=cleanText(requestString($_POST,'series_title'),120);
                $rawParts=$_POST['series_parts'] ?? [];
                if ($seriesTitle==='') throw new UserFacingException('برای زنجیره یک عنوان وارد کن.');
                if (!is_array($rawParts)) throw new UserFacingException('بخش‌های زنجیره معتبر نیستند.');
                foreach (array_slice($rawParts,0,5) as $raw) { if (!is_string($raw)) continue; $part=cleanText($raw,MAX_POST); if($part!=='') $parts[]=$part; }
                if (count($parts)<2 || count($parts)>6) throw new UserFacingException('زنجیره باید بین ۲ تا ۶ بخش داشته باشد.');
                $db->beginTransaction();
                try {
                    $db->prepare('INSERT INTO ryux_series(user_id,title) VALUES(?,?)')->execute([(int)$user['id'],$seriesTitle]);
                    $seriesId=(int)$db->lastInsertId();
                    $postQ=$db->prepare('INSERT INTO posts(user_id,body) VALUES(?,?)');
                    $itemQ=$db->prepare('INSERT INTO ryux_series_items(series_id,post_id,position) VALUES(?,?,?)');
                    foreach ($parts as $idx=>$part) { $postQ->execute([(int)$user['id'],$part]); $postId=(int)$db->lastInsertId(); $itemQ->execute([$seriesId,$postId,$idx+1]); $newPostIds[]=$postId; }
                    $db->commit();
                } catch (Throwable $seriesError) { if($db->inTransaction())$db->rollBack(); throw $seriesError; }
            } else {
                $db->prepare('INSERT INTO posts(user_id,body) VALUES(?,?)')->execute([(int)$user['id'],$body]);
                $newPostIds[]=(int)$db->lastInsertId();
            }
            $draftRaw = $_POST['draft_id'] ?? '';
            $draftId = is_scalar($draftRaw) ? (int)$draftRaw : 0;
            if ($draftId > 0) $db->prepare('DELETE FROM post_drafts WHERE id=? AND user_id=?')->execute([$draftId,(int)$user['id']]);
            foreach ($newPostIds as $idx=>$newPostId) {
                if ($newPostId > 0) {
                    if ($idx===0) notifyPostFollowers($db,(int)$user['id'],$newPostId);
                    notifyMentions($db,(int)$user['id'],$idx===0?$body:($parts[$idx] ?? $body),$newPostId,0);
                }
            }
            if (!empty($newPostIds[0])) logUserActivity($db,(int)$user['id'],'post',(int)$newPostIds[0]);
            flash($contentType==='poll'?'نظرسنجی منتشر شد.':($contentType==='series'?'زنجیرهٔ Ryux منتشر شد.':'منتشر شد.'));
            redirect('./');
        }
        if ($action === 'edit_post') {
            if (!rateLimit($db, 'edit:'.$user['id'], 10, 300)) throw new UserFacingException('ویرایش‌ها زیاد است.');
            $pid = (int)($_POST['post_id'] ?? 0);
            $body = cleanText(requestString($_POST, 'body'), MAX_POST);
            if ($body === '') throw new UserFacingException('متن خالی است.');
            $q = $db->prepare('SELECT user_id FROM posts WHERE id=?');
            $q->execute([$pid]);
            if ((int)$q->fetchColumn() !== (int)$user['id']) throw new UserFacingException('اجازه ویرایش ندارید.');
            $db->prepare('UPDATE posts SET body=?, edited_at=CURRENT_TIMESTAMP WHERE id=?')->execute([$body, $pid]);
            flash('ویرایش شد.');
            redirect('?page=post&id='.$pid);
        }
        if ($action === 'poll_vote') {
            if (!rateLimit($db,'poll-vote:'.(int)$user['id'],60,300)) throw new UserFacingException('تعداد رأی‌ها بیش از حد مجاز است.');
            $postId=(int)($_POST['post_id'] ?? 0); $optionId=(int)($_POST['option_id'] ?? 0);
            $q=$db->prepare('SELECT p.user_id,po.id option_id,po.poll_id,pl.quiz_mode,pl.correct_option_id FROM posts p JOIN polls pl ON pl.post_id=p.id JOIN poll_options po ON po.poll_id=pl.id WHERE p.id=? AND po.id=? LIMIT 1');
            $q->execute([$postId,$optionId]); $voteTarget=$q->fetch();
            if (!$voteTarget || !canViewUserContent($db,$user,(int)$voteTarget['user_id'])) throw new UserFacingException('این نظرسنجی در دسترس نیست.');
            try {
                $db->prepare('INSERT INTO poll_votes(poll_id,option_id,user_id) VALUES(?,?,?)')->execute([(int)$voteTarget['poll_id'],$optionId,(int)$user['id']]);
            } catch (PDOException $voteError) {
                if ((string)$voteError->getCode()==='23000') throw new UserFacingException('قبلاً در این نظرسنجی رأی داده‌ای.');
                throw $voteError;
            }
            logUserActivity($db,(int)$user['id'],'poll_vote',$postId);
            if ((int)$voteTarget['quiz_mode'] === 1) {
                $correctId=(int)($voteTarget['correct_option_id'] ?? 0);
                if ($correctId>0 && $optionId===$correctId) flash('آفرین! پاسخ درست بود.');
                else { $correctLabelQ=$db->prepare('SELECT label FROM poll_options WHERE id=? AND poll_id=? LIMIT 1'); $correctLabelQ->execute([$correctId,(int)$voteTarget['poll_id']]); $correctLabel=(string)$correctLabelQ->fetchColumn(); flash('این پاسخ درست نبود.'.($correctLabel!==''?' پاسخ درست: '.$correctLabel:'')); }
            } else flash('رأی تو ثبت شد.');
            redirect('?page=post&id='.$postId);
        }
        if ($action === 'comment') {
            $pid = (int)($_POST['post_id'] ?? 0);
            $parentId = max(0,(int)($_POST['parent_id'] ?? 0));
            $body = cleanText(requestString($_POST, 'body'), 1000);
            if ($body === '') throw new UserFacingException('دیدگاه خالی است.');
            if (!rateLimit($db, 'comment:'.$user['id'], 12, 300)) throw new UserFacingException('دیدگاه‌ها زیاد است.');
            $q = $db->prepare('SELECT p.id,p.user_id,u.system_account FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=?');
            $q->execute([$pid]);
            $commentPost = $q->fetch();
            if (!$commentPost) throw new UserFacingException('پست پیدا نشد.');
            if (!canViewUserContent($db,$user,(int)$commentPost['user_id'])) throw new UserFacingException('اجازه دیدن یا پاسخ به این پست را ندارید.');
            $parent = null;
            if ($parentId > 0) {
                $pq = $db->prepare('SELECT id,user_id,post_id FROM comments WHERE id=? AND post_id=? LIMIT 1');
                $pq->execute([$parentId,$pid]);
                $parent = $pq->fetch();
                if (!$parent || !canViewUserContent($db,$user,(int)$parent['user_id'])) throw new UserFacingException('دیدگاه موردنظر برای پاسخ در دسترس نیست.');
            }
            $db->prepare('INSERT INTO comments(post_id,user_id,parent_id,body) VALUES(?,?,?,?)')->execute([$pid,$user['id'],$parentId>0?$parentId:null,$body]);
            $newCommentId = (int)$db->lastInsertId();
            logUserActivity($db,(int)$user['id'],$parent ? 'reply' : 'comment',$pid);
            if ($parent && (int)$parent['user_id'] !== (int)$user['id']) {
                addNotification($db,(int)$parent['user_id'],(int)$user['id'],'reply',$pid,$newCommentId);
            }
            $postOwnerId = (int)$commentPost['user_id'];
            if ((int)($commentPost['system_account'] ?? 0) !== 1 && $postOwnerId !== (int)$user['id'] && (!$parent || $postOwnerId !== (int)$parent['user_id'])) {
                addNotification($db,$postOwnerId,(int)$user['id'],'comment',$pid,$newCommentId);
            }
            if ($newCommentId > 0) notifyMentions($db,(int)$user['id'],$body,$pid,$newCommentId);
            flash($parent ? 'پاسخت ثبت شد.' : 'دیدگاه ثبت شد.');
            redirect('?page=post&id='.$pid.'#comment-'.$newCommentId);
        }
        if ($action === 'comment_like') {
            if (!rateLimit($db,'comment-like:'.(int)$user['id'],90,300)) throw new UserFacingException('تعداد لایک دیدگاه‌ها زیاد است.');
            $pid=(int)($_POST['post_id'] ?? 0); $cid=(int)($_POST['comment_id'] ?? 0);
            $desired=$_POST['liked_state'] ?? null;
            if (!in_array($desired,['0','1'],true)) throw new UserFacingException('درخواست لایک معتبر نیست.');
            $targetQ=$db->prepare('SELECT c.id,c.user_id comment_owner,c.post_id,p.user_id post_owner FROM comments c JOIN posts p ON p.id=c.post_id WHERE c.id=? AND c.post_id=? LIMIT 1');
            $targetQ->execute([$cid,$pid]); $target=$targetQ->fetch(PDO::FETCH_ASSOC);
            if (!$target || !canViewUserContent($db,$user,(int)$target['post_owner']) || !canViewUserContent($db,$user,(int)$target['comment_owner'])) throw new UserFacingException('این دیدگاه در دسترس نیست.');
            if ($desired==='1') {
                $insert=$db->prepare('INSERT IGNORE INTO comment_likes(comment_id,user_id) VALUES(?,?)');
                $insert->execute([$cid,(int)$user['id']]);
                if ($insert->rowCount()>0) addNotification($db,(int)$target['comment_owner'],(int)$user['id'],'comment_like',$pid,$cid);
            } else $db->prepare('DELETE FROM comment_likes WHERE comment_id=? AND user_id=?')->execute([$cid,(int)$user['id']]);
            redirect('?page=post&id='.$pid.'#comment-'.$cid);
        }
        if ($action === 'delete_comment') {
            $cid = (int)($_POST['comment_id'] ?? 0);
            $q = $db->prepare('SELECT user_id,post_id FROM comments WHERE id=?');
            $q->execute([$cid]);
            $c = $q->fetch();
            if (!$c || ((int)$c['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin')) throw new UserFacingException('اجازه حذف ندارید.');
            $postOwnerQ = $db->prepare('SELECT user_id FROM posts WHERE id=?'); $postOwnerQ->execute([(int)$c['post_id']]);
            $postOwnerId = (int)$postOwnerQ->fetchColumn();
            if ($postOwnerId < 1 || !canViewUserContent($db,$user,$postOwnerId)) throw new UserFacingException('این گفتگو در دسترس نیست.');
            $db->prepare('UPDATE comments SET parent_id=NULL WHERE parent_id=?')->execute([$cid]);
            $db->prepare('DELETE FROM notifications WHERE comment_id=?')->execute([$cid]);
            $db->prepare('DELETE FROM comments WHERE id=?')->execute([$cid]);
            redirect('?page=post&id='.(int)$c['post_id'].'#comments');
        }
        if ($action === 'like') {
            if (!rateLimit($db, 'like:'.$user['id'], 90, 300)) throw new UserFacingException('لایک‌ها زیاد است.');
            $pid = (int)($_POST['post_id'] ?? 0);
            $q = $db->prepare('SELECT id,user_id FROM posts WHERE id=?');
            $q->execute([$pid]);
            $targetPost = $q->fetch();
            if (!$targetPost) throw new UserFacingException('پست پیدا نشد.');
            if (!canViewUserContent($db,$user,(int)$targetPost['user_id'])) throw new UserFacingException('این پست در دسترس نیست.');
            $desiredLikeState = $_POST['liked_state'] ?? null;
            if (is_string($desiredLikeState) && in_array($desiredLikeState, ['0','1'], true)) {
                
                if ($desiredLikeState === '1') {
                    $wasLikedQ = $db->prepare('SELECT 1 FROM likes WHERE user_id=? AND post_id=? LIMIT 1');
                    $wasLikedQ->execute([$user['id'],$pid]);
                    $wasLiked = (bool)$wasLikedQ->fetchColumn();
                    $db->prepare('INSERT IGNORE INTO likes(user_id,post_id) VALUES(?,?)')->execute([$user['id'], $pid]);
                    if (!$wasLiked) { addNotification($db,(int)$targetPost['user_id'],(int)$user['id'],'like',$pid,0); logUserActivity($db,(int)$user['id'],'like',$pid); }
                }
                else $db->prepare('DELETE FROM likes WHERE user_id=? AND post_id=?')->execute([$user['id'], $pid]);
            } else {
                $q = $db->prepare('SELECT 1 FROM likes WHERE user_id=? AND post_id=?');
                $q->execute([$user['id'], $pid]);
                if ($q->fetchColumn()) $db->prepare('DELETE FROM likes WHERE user_id=? AND post_id=?')->execute([$user['id'], $pid]);
                else $db->prepare('INSERT IGNORE INTO likes(user_id,post_id) VALUES(?,?)')->execute([$user['id'], $pid]);
            }
            if (isAjaxRequest()) {
                $stateQ = $db->prepare('SELECT 1 FROM likes WHERE user_id=? AND post_id=? LIMIT 1');
                $stateQ->execute([$user['id'],$pid]);
                $countQ = $db->prepare('SELECT COUNT(*) FROM likes WHERE post_id=?');
                $countQ->execute([$pid]);
                jsonResponse(['ok'=>true,'liked'=>(bool)$stateQ->fetchColumn(),'count'=>(int)$countQ->fetchColumn()]);
            }
            redirect(safeReturnTarget(requestString($_POST, 'return_to', './')).'#post-'.$pid);
        }
        if ($action === 'save_post') {
            if (!rateLimit($db, 'save:'.$user['id'], 120, 300)) throw new UserFacingException('تعداد ذخیره‌سازی‌ها زیاد است.');
            $pid = (int)($_POST['post_id'] ?? 0);
            $q = $db->prepare('SELECT id,user_id FROM posts WHERE id=?');
            $q->execute([$pid]);
            $targetPost = $q->fetch();
            if (!$targetPost) throw new UserFacingException('پست پیدا نشد.');
            if (!canViewUserContent($db,$user,(int)$targetPost['user_id'])) throw new UserFacingException('این پست در دسترس نیست.');
            $wasSavedQ = $db->prepare('SELECT 1 FROM saved_posts WHERE user_id=? AND post_id=? LIMIT 1');
            $wasSavedQ->execute([(int)$user['id'],$pid]);
            $wasSaved = (bool)$wasSavedQ->fetchColumn();
            $desiredSavedState = $_POST['saved_state'] ?? null;
            if (is_string($desiredSavedState) && in_array($desiredSavedState, ['0','1'], true)) {
                if ($desiredSavedState === '1') $db->prepare('INSERT IGNORE INTO saved_posts(user_id,post_id) VALUES(?,?)')->execute([$user['id'], $pid]);
                else $db->prepare('DELETE FROM saved_posts WHERE user_id=? AND post_id=?')->execute([$user['id'], $pid]);
            } else {
                $q = $db->prepare('SELECT 1 FROM saved_posts WHERE user_id=? AND post_id=?');
                $q->execute([$user['id'], $pid]);
                if ($q->fetchColumn()) $db->prepare('DELETE FROM saved_posts WHERE user_id=? AND post_id=?')->execute([$user['id'], $pid]);
                else $db->prepare('INSERT IGNORE INTO saved_posts(user_id,post_id) VALUES(?,?)')->execute([$user['id'], $pid]);
            }
            $savedNowQ = $db->prepare('SELECT 1 FROM saved_posts WHERE user_id=? AND post_id=? LIMIT 1');
            $savedNowQ->execute([$user['id'],$pid]);
            if (!$wasSaved && $savedNowQ->fetchColumn()) logUserActivity($db,(int)$user['id'],'save',$pid);
            if (isAjaxRequest()) {
                $q = $db->prepare('SELECT 1 FROM saved_posts WHERE user_id=? AND post_id=?'); $q->execute([$user['id'],$pid]);
                jsonResponse(['ok'=>true,'saved'=>(bool)$q->fetchColumn()]);
            }
            redirect(safeReturnTarget(requestString($_POST, 'return_to', './')).'#post-'.$pid);
        }
        if ($action === 'follow') {
            if (!rateLimit($db, 'follow:'.$user['id'], 40, 3600)) throw new UserFacingException('تغییرات دنبال‌کردن زیاد است.');
            $tid = (int)($_POST['target_id'] ?? 0);
            $usernameOnlyAdminEdit = $action === 'admin_update_username';
            if ($tid < 1 || ($tid === (int)$user['id'] && !$usernameOnlyAdminEdit)) throw new UserFacingException('حساب انتخاب‌شده معتبر نیست.');
            if (isBlockedBetween($db,(int)$user['id'],$tid)) throw new UserFacingException('این ارتباط به‌دلیل مسدودسازی امکان‌پذیر نیست.');
            $q = $db->prepare('SELECT private_account,username,system_account,role FROM users WHERE id=? AND banned=0');
            $q->execute([$tid]);
            $targetAccount = $q->fetch();
            if (!$targetAccount) throw new UserFacingException('کاربر پیدا نشد.');
            
            
            $targetPrivate = (string)$targetAccount['role'] === 'admin' ? 0 : (int)$targetAccount['private_account'];
            $q = $db->prepare('SELECT 1 FROM follows WHERE follower_id=? AND followed_id=?');
            $q->execute([$user['id'],$tid]);
            if ($q->fetchColumn()) {
                $db->prepare('DELETE FROM follows WHERE follower_id=? AND followed_id=?')->execute([$user['id'],$tid]);
                $db->prepare('DELETE FROM follow_requests WHERE requester_id=? AND target_id=?')->execute([$user['id'],$tid]);
                $db->prepare('DELETE FROM push_notification_mutes WHERE user_id=? AND muted_user_id=?')->execute([(int)$user['id'],$tid]);
                $db->prepare('DELETE q FROM push_delivery_queue q JOIN notifications n ON n.id=q.notification_id WHERE n.user_id=? AND n.actor_id=?')->execute([(int)$user['id'],$tid]);
                flash('دنبال‌کردن لغو شد.');
            } else {
                $q = $db->prepare('SELECT 1 FROM follow_requests WHERE requester_id=? AND target_id=?');
                $q->execute([$user['id'],$tid]);
                if ($q->fetchColumn()) {
                    $db->prepare('DELETE FROM follow_requests WHERE requester_id=? AND target_id=?')->execute([$user['id'],$tid]);
                    $db->prepare("DELETE FROM notifications WHERE user_id=? AND actor_id=? AND type='follow_request'")->execute([$tid,(int)$user['id']]);
                    if ($targetPrivate === 1) {
                        flash('درخواست لغو شد.');
                    } else {
                        $db->prepare('INSERT IGNORE INTO follows(follower_id,followed_id) VALUES(?,?)')->execute([$user['id'],$tid]);
                        addNotification($db,$tid,(int)$user['id'],'follow');
                        logUserActivity($db,(int)$user['id'],'follow',$tid);
                        flash('حساب عمومی است؛ دنبال‌کردن انجام شد.');
                    }
                } elseif ($targetPrivate === 1) {
                    $db->prepare('INSERT IGNORE INTO follow_requests(requester_id,target_id) VALUES(?,?)')->execute([$user['id'],$tid]);
                    addNotification($db,$tid,(int)$user['id'],'follow_request');
                    flash('درخواست دنبال‌کردن ارسال شد.');
                } else {
                    $db->prepare('INSERT IGNORE INTO follows(follower_id,followed_id) VALUES(?,?)')->execute([$user['id'],$tid]);
                    addNotification($db,$tid,(int)$user['id'],'follow');
                    logUserActivity($db,(int)$user['id'],'follow',$tid);
                    flash('دنبال‌کردن انجام شد.');
                }
            }
            redirect('?page=profile&u='.rawurlencode((string)$targetAccount['username']));
        }
        if ($action === 'follow_request_decide') {
            $requestId = (int)($_POST['request_id'] ?? 0);
            $decision = requestString($_POST, 'decision', 'decline');
            $q = $db->prepare('SELECT id,requester_id FROM follow_requests WHERE id=? AND target_id=?');
            $q->execute([$requestId,$user['id']]);
            $request = $q->fetch();
            if (!$request) throw new UserFacingException('درخواست پیدا نشد.');
            if (isBlockedBetween($db,(int)$user['id'],(int)$request['requester_id'])) {
                $db->prepare('DELETE FROM follow_requests WHERE id=?')->execute([$requestId]);
                throw new UserFacingException('این حساب مسدود شده است.');
            }
            $db->prepare("DELETE FROM notifications WHERE user_id=? AND actor_id=? AND type='follow_request'")->execute([(int)$user['id'],(int)$request['requester_id']]);
            if ($decision === 'accept') {
                $db->prepare('INSERT IGNORE INTO follows(follower_id,followed_id) VALUES(?,?)')->execute([$request['requester_id'],$user['id']]);
                addNotification($db,(int)$user['id'],(int)$request['requester_id'],'follow');
                addNotification($db,(int)$request['requester_id'],(int)$user['id'],'follow_accepted');
                logUserActivity($db,(int)$request['requester_id'],'follow',(int)$user['id']);
                flash('درخواست دنبال‌کردن پذیرفته شد.');
            } else {
                flash('درخواست رد شد.');
            }
            $db->prepare('DELETE FROM follow_requests WHERE id=?')->execute([$requestId]);
            redirect('?page=requests');
        }
        if ($action === 'block_user' || $action === 'unblock_user') {
            if (!rateLimit($db,'profile-block:'.(int)$user['id'],30,3600)) throw new UserFacingException('تعداد تغییرات مسدودسازی زیاد است؛ کمی بعد دوباره تلاش کن.');
            $tid = (int)($_POST['target_id'] ?? 0);
            $usernameOnlyAdminEdit = $action === 'admin_update_username';
            if ($tid < 1 || ($tid === (int)$user['id'] && !$usernameOnlyAdminEdit)) throw new UserFacingException('حساب انتخاب‌شده معتبر نیست.');
            $q = $db->prepare('SELECT role,username,system_account FROM users WHERE id=?'); $q->execute([$tid]); $targetInfo = $q->fetch();
            if (!$targetInfo) throw new UserFacingException('کاربر پیدا نشد.');
            if ($targetInfo['role'] === 'admin') throw new UserFacingException('حساب مدیر قابل مسدودسازی نیست.');
            
            if ($action === 'block_user') {
                $db->prepare('INSERT IGNORE INTO blocks(blocker_id,blocked_id) VALUES(?,?)')->execute([$user['id'],$tid]);
                $db->prepare('DELETE FROM follows WHERE (follower_id=? AND followed_id=?) OR (follower_id=? AND followed_id=?)')->execute([$user['id'],$tid,$tid,$user['id']]);
                $db->prepare('DELETE FROM follow_requests WHERE (requester_id=? AND target_id=?) OR (requester_id=? AND target_id=?)')->execute([$user['id'],$tid,$tid,$user['id']]);
                $db->prepare('DELETE q FROM push_delivery_queue q JOIN notifications n ON n.id=q.notification_id WHERE (n.user_id=? AND n.actor_id=?) OR (n.user_id=? AND n.actor_id=?)')->execute([(int)$user['id'],$tid,$tid,(int)$user['id']]);
                flash('این حساب مسدود شد.');
            } else {
                $db->prepare('DELETE FROM blocks WHERE blocker_id=? AND blocked_id=?')->execute([$user['id'],$tid]);
                flash('مسدودیت برداشته شد.');
            }
            redirect('?page=profile&u='.rawurlencode((string)$targetInfo['username']));
        }
        if ($action === 'save_privacy') {
            
            $isAdminAccount = (string)($user['role'] ?? '') === 'admin';
            $private = $isAdminAccount ? 0 : ((int)($_POST['private_account'] ?? 0) === 1 ? 1 : 0);
            $db->beginTransaction();
            try {
                $db->prepare('UPDATE users SET private_account=? WHERE id=?')->execute([$private,$user['id']]);
                if ($private === 0) {
                    
                    
                    $db->prepare('INSERT INTO notifications(user_id,actor_id,type) '
                        ."SELECT r.target_id,r.requester_id,'follow' FROM follow_requests r "
                        .'JOIN users a ON a.id=r.requester_id AND a.banned=0 '
                        .'WHERE r.target_id=? AND r.requester_id<>? '
                        .'AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=r.requester_id AND b.blocked_id=r.target_id) OR (b.blocker_id=r.target_id AND b.blocked_id=r.requester_id))')
                        ->execute([(int)$user['id'],(int)$user['id']]);
                    $db->prepare('INSERT INTO notifications(user_id,actor_id,type) '
                        ."SELECT r.requester_id,r.target_id,'follow_accepted' FROM follow_requests r "
                        .'JOIN users a ON a.id=r.requester_id AND a.banned=0 '
                        .'WHERE r.target_id=? AND r.requester_id<>? '
                        .'AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=r.requester_id AND b.blocked_id=r.target_id) OR (b.blocker_id=r.target_id AND b.blocked_id=r.requester_id))')
                        ->execute([(int)$user['id'],(int)$user['id']]);
                    $db->prepare('INSERT IGNORE INTO push_delivery_queue(notification_id,subscription_id) '
                        .'SELECT n.id,s.id FROM notifications n JOIN push_subscriptions s ON s.user_id=n.user_id '
                        .'JOIN users recipient ON recipient.id=n.user_id AND recipient.push_enabled=1 '
                        .'JOIN follow_requests r ON ((n.type=\'follow\' AND n.user_id=r.target_id AND n.actor_id=r.requester_id) OR (n.type=\'follow_accepted\' AND n.user_id=r.requester_id AND n.actor_id=r.target_id)) '
                        .'WHERE r.target_id=? AND NOT EXISTS(SELECT 1 FROM push_notification_mutes pm WHERE pm.user_id=n.user_id AND pm.muted_user_id=n.actor_id)')->execute([(int)$user['id']]);
                    $db->prepare('INSERT IGNORE INTO follows(follower_id,followed_id) SELECT r.requester_id,r.target_id FROM follow_requests r WHERE r.target_id=? AND NOT EXISTS (SELECT 1 FROM blocks b WHERE (b.blocker_id=r.requester_id AND b.blocked_id=r.target_id) OR (b.blocker_id=r.target_id AND b.blocked_id=r.requester_id))')->execute([$user['id']]);
                    $db->prepare('DELETE FROM follow_requests WHERE target_id=?')->execute([$user['id']]);
                }
                $db->commit();
            } catch (Throwable $privacyError) {
                if ($db->inTransaction()) $db->rollBack();
                throw $privacyError;
            }
            flash($isAdminAccount ? 'حساب مدیر عمومی و قابل دنبال‌کردن باقی می‌ماند.' : ($private ? 'حساب خصوصی شد.' : 'حساب عمومی شد و درخواست‌های قبلی پذیرفته شدند.'));
            redirect('?page=settings');
        }
        if ($action === 'send_message') {
            $to = (int)($_POST['recipient_id'] ?? 0);
            $body = cleanText(requestString($_POST, 'body'), 2000);
            $replyTo = max(0,(int)($_POST['reply_to_id'] ?? 0));
            if ($to < 1 || $to === (int)$user['id']) throw new UserFacingException('گیرنده معتبر نیست.');
            if ($body === '') throw new UserFacingException('پیام خالی است.');
            if (!rateLimit($db, 'msg:'.$user['id'], 30, 300)) throw new UserFacingException('پیام‌ها زیاد است.');
            $q = $db->prepare('SELECT id FROM users WHERE id=? AND banned=0');
            $q->execute([$to]);
            if (!$q->fetch()) throw new UserFacingException('گیرنده پیدا نشد یا حساب او مسدود است.');
            if (!canMessageUser($db,$user,$to)) throw new UserFacingException('امکان ارسال پیام به این حساب وجود ندارد.');
            if ($replyTo > 0) {
                $rq = $db->prepare('SELECT id FROM messages WHERE id=? AND ((sender_id=? AND recipient_id=? AND hidden_for_sender=0) OR (sender_id=? AND recipient_id=? AND hidden_for_recipient=0)) LIMIT 1');
                $rq->execute([$replyTo,(int)$user['id'],$to,$to,(int)$user['id']]);
                if (!$rq->fetchColumn()) throw new UserFacingException('پیامی که می‌خواهی به آن پاسخ بدهی در این گفتگو پیدا نشد.');
            }
            $chatKey = messageChatKey($db,(int)$user['id'],$to);
            $db->prepare('INSERT INTO messages(sender_id,recipient_id,body,encryption_version,reply_to_id) VALUES(?,?,?,1,?)')
                ->execute([(int)$user['id'],$to,encryptChatMessage($body,$chatKey),$replyTo>0?$replyTo:null]);
            addNotification($db,$to,(int)$user['id'],'message');
            redirect('?page=messages&with='.$to);
        }
        if ($action === 'profile') {
            $display = cleanText(requestString($_POST, 'display_name'), 40);
            $bio = cleanText(requestString($_POST, 'bio'), 280);
            if ($display === '') throw new UserFacingException('نام نمایشی الزامی است.');
            $hasAvatarUpload = isset($_FILES['avatar']) && (int)($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            $hasCoverUpload = isset($_FILES['cover']) && (int)($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
            if (($hasAvatarUpload || $hasCoverUpload) && !rateLimit($db, 'profile-image:'.$user['id'], 8, 3600)) {
                throw new UserFacingException('تعداد بارگذاری تصویر زیاد است؛ کمی بعد دوباره تلاش کن.');
            }
            $newA = uploadAvatar($_FILES['avatar'] ?? null);
            $newC = uploadCover($_FILES['cover'] ?? null);
            $oldA = $user['avatar']; $oldC = $user['cover'] ?? null;
            if ($newA !== null || $newC !== null) {
                $db->prepare('UPDATE users SET display_name=?,bio=?,avatar=COALESCE(?,avatar),cover=COALESCE(?,cover) WHERE id=?')
                   ->execute([$display, $bio, $newA, $newC, $user['id']]);
            } else {
                $db->prepare('UPDATE users SET display_name=?,bio=? WHERE id=?')->execute([$display, $bio, $user['id']]);
            }
            if ($newA && $oldA !== $newA) deleteAvatar($oldA);
            if ($newC && $oldC !== $newC) deleteCover($oldC);
            flash('پروفایل به‌روز شد.');
            redirect('?page=profile&u='.rawurlencode((string)$user['username']));
        }
        if ($action === 'delete_post') {
            $pid = (int)($_POST['post_id'] ?? 0);
            $q = $db->prepare('SELECT p.user_id,u.system_account FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=?');
            $q->execute([$pid]);
            $owner = $q->fetch();
            if (!$owner || (int)($owner['system_account'] ?? 0) === 1 || ((int)$owner['user_id'] !== (int)$user['id'] && $user['role'] !== 'admin')) throw new UserFacingException('اجازه حذف این نوشته را ندارید.');
            $db->prepare('DELETE FROM posts WHERE id=?')->execute([$pid]);
            flash('حذف شد.');
            redirect('./');
        }
        if ($action === 'admin_reauth') {
            if (!$user || ($user['role'] ?? '') !== 'admin') throw new UserFacingException('اجازه دسترسی ندارید.');
            $adminId = (int)$user['id'];
            $adminPassword = requestString($_POST, 'admin_password');
            $windowSeconds = 900;
            $bucketStart = intdiv(time(), $windowSeconds) * $windowSeconds;
            $rateIdentity = hash('sha256', 'admin-reauth-v2:'.$adminId.'|'.($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
            $attemptQuery = $db->prepare('SELECT hits FROM rate_limits WHERE identity_hash=? AND window_seconds=? AND bucket_start=? LIMIT 1');
            $attemptQuery->execute([$rateIdentity, $windowSeconds, $bucketStart]);
            $failedAttempts = (int)$attemptQuery->fetchColumn();
            if ($failedAttempts >= 8) {
                flash('تعداد تلاش‌های ناموفق زیاد شده است؛ پس از پایان محدودیت دوباره تلاش کن.','error');
                redirect('admin.php');
            }
            $pwq = $db->prepare('SELECT password_hash FROM users WHERE id=? AND role=\'admin\' LIMIT 1');
            $pwq->execute([$adminId]);
            $adminHash = (string)$pwq->fetchColumn();
            $validPassword = $adminHash !== '' && $adminPassword !== ''
                && strlen($adminPassword) <= 200 && password_verify($adminPassword, $adminHash);
            if (!$validPassword) {
                $failQ = $db->prepare('INSERT INTO rate_limits(identity_hash,window_seconds,bucket_start,hits) VALUES(?,?,?,1) ON DUPLICATE KEY UPDATE hits=LEAST(hits+1,4294967295)');
                $failQ->execute([$rateIdentity, $windowSeconds, $bucketStart]);
                auditAdminAction($db,$adminId,null,'admin_reauth_failed');
                flash('رمز عبور حساب مدیر درست نیست. همان رمزی را وارد کن که با آن به Ryu وارد می‌شوی؛ رمز دیتابیس یا هاست نیست.','error');
                redirect('admin.php');
            }
            
            $db->prepare('DELETE FROM rate_limits WHERE identity_hash=? AND window_seconds=? AND bucket_start=?')->execute([$rateIdentity,$windowSeconds,$bucketStart]);
            if (password_needs_rehash($adminHash, PASSWORD_DEFAULT)) {
                $db->prepare('UPDATE users SET password_hash=? WHERE id=? AND role=\'admin\'')->execute([password_hash($adminPassword, PASSWORD_DEFAULT),$adminId]);
            }
            session_regenerate_id(true);
            $_SESSION['csrf'] = bin2hex(random_bytes(32));
            $_SESSION['admin_auth_at'] = time();
            $_SESSION['admin_auth_uid'] = $adminId;
            auditAdminAction($db,$adminId,null,'admin_reauth');
            flash('دسترسی مدیریتی برای ۱۵ دقیقه تأیید شد.');
            redirect('admin.php');
        }
        if (str_starts_with($action, 'admin_') || $action === 'delete_user') {
            if (!$user || $user['role'] !== 'admin') throw new UserFacingException('اجازه دسترسی ندارید.');
            if (!isAdminSessionFresh()) throw new UserFacingException('برای عملیات مدیریتی، رمز عبور مدیر را دوباره تأیید کن.');
            if (!rateLimit($db, 'admin-action:'.$user['id'], 40, 300)) throw new UserFacingException('تعداد عملیات مدیریتی زیاد است.');
            $tid = (int)($_POST['target_id'] ?? 0);
            $usernameOnlyAdminEdit = $action === 'admin_update_username';
            $questionProfileEdit = $action === 'admin_update_question_profile';
            $reportReviewAction = $action === 'admin_report_review';
            if ($tid < 1 || ($tid === (int)$user['id'] && !$usernameOnlyAdminEdit && !$reportReviewAction)) throw new UserFacingException('حساب انتخاب‌شده معتبر نیست.');
            $q = $db->prepare('SELECT id,username,role,avatar,cover,system_account FROM users WHERE id=?');
            $q->execute([$tid]);
            $target = $q->fetch();
            if (!$target) throw new UserFacingException('کاربر پیدا نشد.');
            $isSystemTarget = (int)($target['system_account'] ?? 0) === 1;
            if ($isSystemTarget && (!$questionProfileEdit || (string)$target['username'] !== 'question')) throw new UserFacingException('حساب سیستمی فقط از فرم اختصاصی پروفایل Question قابل ویرایش است.');
            if ($questionProfileEdit && (!$isSystemTarget || (string)$target['username'] !== 'question')) throw new UserFacingException('حساب انتخاب‌شده، ربات رسمی Question نیست.');
            if ($target['role'] === 'admin' && !$usernameOnlyAdminEdit && !$questionProfileEdit && !$reportReviewAction) throw new UserFacingException('عملیات مدیریتی روی حساب مدیر مجاز نیست.');

            if ($action === 'admin_report_review') {
                $reportId = filter_var($_POST['report_id'] ?? null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
                $newStatus = requestString($_POST,'report_status');
                if (!is_int($reportId) || !in_array($newStatus,['reviewed','dismissed'],true)) throw new UserFacingException('اطلاعات بررسی گزارش معتبر نیست.');
                $pendingReportQ = $db->prepare("SELECT id FROM user_reports WHERE id=? AND target_user_id=? AND status='pending' LIMIT 1");
                $pendingReportQ->execute([$reportId,$tid]);
                if (!$pendingReportQ->fetchColumn()) throw new UserFacingException('گزارش پیدا نشد یا قبلاً بررسی شده است.');
                $reviewQ = $db->prepare("UPDATE user_reports SET status=?,reviewed_by=?,reviewed_at=UTC_TIMESTAMP() WHERE id=? AND target_user_id=? AND status='pending'");
                $reviewQ->execute([$newStatus,(int)$user['id'],$reportId,$tid]);
                if ($reviewQ->rowCount() !== 1) throw new UserFacingException('وضعیت گزارش هم‌زمان تغییر کرده است؛ فهرست را تازه کن.');
                auditAdminAction($db,(int)$user['id'],$tid,'admin_report_review','#'.$reportId.' '.$newStatus);
                flash($newStatus === 'reviewed' ? 'گزارش بررسی‌شده علامت خورد.' : 'گزارش رد شد.');
            } elseif ($action === 'admin_update_question_profile') {
                $display = cleanText(requestString($_POST,'display_name'),40);
                $bio = cleanText(requestString($_POST,'bio'),280);
                if ($display === '') throw new UserFacingException('نام نمایشی ربات الزامی است.');
                $hasAvatarUpload = isset($_FILES['avatar']) && (int)($_FILES['avatar']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                $hasCoverUpload = isset($_FILES['cover']) && (int)($_FILES['cover']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;
                if (($hasAvatarUpload || $hasCoverUpload) && !rateLimit($db,'admin-question-profile-image:'.(int)$user['id'],8,3600)) throw new UserFacingException('تعداد بارگذاری تصویر زیاد است؛ بعداً دوباره تلاش کن.');
                $newAvatar = uploadAvatar($_FILES['avatar'] ?? null);
                $newCover = uploadCover($_FILES['cover'] ?? null);
                $removeAvatar = !$newAvatar && (string)($_POST['remove_avatar'] ?? '') === '1';
                $removeCover = !$newCover && (string)($_POST['remove_cover'] ?? '') === '1';
                $avatarValue = $newAvatar !== null ? $newAvatar : ($removeAvatar ? null : ($target['avatar'] ?? null));
                $coverValue = $newCover !== null ? $newCover : ($removeCover ? null : ($target['cover'] ?? null));
                $db->prepare('UPDATE users SET display_name=?,bio=?,avatar=?,cover=?,verified=1,private_account=0 WHERE id=? AND username=\'question\' AND system_account=1')
                   ->execute([$display,$bio,$avatarValue,$coverValue,$tid]);
                if (($target['avatar'] ?? null) !== $avatarValue) deleteAvatar($target['avatar'] ?? null);
                if (($target['cover'] ?? null) !== $coverValue) deleteCover($target['cover'] ?? null);
                auditAdminAction($db,(int)$user['id'],$tid,'admin_update_question_profile');
                flash('پروفایل ربات Question به‌روزرسانی شد.');
            } elseif ($action === 'admin_update_username') {
                $newUsername = trim(requestString($_POST, 'new_username'));
                if (!preg_match('/\A[A-Za-z0-9_]{2,24}\z/', $newUsername)) {
                    throw new UserFacingException('شناسهٔ جدید باید ۲ تا ۲۴ نویسه انگلیسی، عدد یا زیرخط باشد.');
                }
                $dup = $db->prepare('SELECT id FROM users WHERE username=? AND id<>? LIMIT 1');
                $dup->execute([$newUsername, $tid]);
                if ($dup->fetchColumn()) throw new UserFacingException('این شناسه قبلاً استفاده شده است.');
                $oldUsernameQ = $db->prepare('SELECT username FROM users WHERE id=? LIMIT 1');
                $oldUsernameQ->execute([$tid]);
                $oldUsername = (string)$oldUsernameQ->fetchColumn();
                try {
                    $db->prepare('UPDATE users SET username=? WHERE id=?')->execute([$newUsername, $tid]);
                } catch (PDOException $usernameError) {
                    if ((string)$usernameError->getCode() === '23000') throw new UserFacingException('این شناسه قبلاً استفاده شده است.');
                    throw $usernameError;
                }
                auditAdminAction($db,(int)$user['id'],$tid,'admin_update_username',$oldUsername.' -> '.$newUsername);
                flash('شناسهٔ کاربر به‌روزرسانی شد.');
            } elseif ($action === 'admin_verify') {
                $verified = (int)($_POST['verified'] ?? 0) === 1 ? 1 : 0;
                $db->prepare('UPDATE users SET verified=? WHERE id=?')->execute([$verified, $tid]);
                auditAdminAction($db,(int)$user['id'],$tid,$action,(string)$verified);
                flash($verified ? 'تیک آبی فعال شد.' : 'تیک آبی برداشته شد.');
            } elseif ($action === 'admin_ban') {
                $db->prepare('UPDATE users SET banned=1 WHERE id=?')->execute([$tid]);
                auditAdminAction($db,(int)$user['id'],$tid,$action);
                flash('حساب کاربر مسدود شد.');
            } elseif ($action === 'admin_unban') {
                $db->prepare('UPDATE users SET banned=0 WHERE id=?')->execute([$tid]);
                auditAdminAction($db,(int)$user['id'],$tid,$action);
                flash('مسدودیت حساب برداشته شد.');
            } elseif ($action === 'admin_remove_avatar') {
                $db->prepare('UPDATE users SET avatar=NULL WHERE id=?')->execute([$tid]);
                deleteAvatar($target['avatar'] ?? null);
                auditAdminAction($db,(int)$user['id'],$tid,$action);
                flash('تصویر پروفایل حذف شد.');
            } elseif ($action === 'admin_remove_cover') {
                $db->prepare('UPDATE users SET cover=NULL WHERE id=?')->execute([$tid]);
                deleteCover($target['cover'] ?? null);
                auditAdminAction($db,(int)$user['id'],$tid,$action);
                flash('کاور پروفایل حذف شد.');
            } elseif ($action === 'admin_delete_posts') {
                $db->prepare('DELETE FROM posts WHERE user_id=?')->execute([$tid]);
                auditAdminAction($db,(int)$user['id'],$tid,$action);
                flash('تمام Ryustهای کاربر حذف شدند.');
            } elseif ($action === 'delete_user') {
                auditAdminAction($db,(int)$user['id'],$tid,$action);
                $db->prepare('DELETE FROM users WHERE id=?')->execute([$tid]);
                deleteAvatar($target['avatar'] ?? null);
                deleteCover($target['cover'] ?? null);
                flash('حساب کاربر حذف شد.');
            } else {
                throw new UserFacingException('عملیات مدیریتی نامعتبر است.');
            }
            redirect('admin.php?'.http_build_query(['users_page'=>max(1,(int)($_POST['users_page'] ?? 1)), 'user_q'=>is_string($_POST['user_q'] ?? null) ? mb_substr((string)$_POST['user_q'],0,60,'UTF-8') : '']));
        }
        throw new UserFacingException('درخواست نامعتبر.');
    } catch (Throwable $ex) {
        if ($ex instanceof UserFacingException) {
            $msg = $ex->getMessage();
            $status = 422;
        } else {
            error_log('Ryu POST action failure: '.$ex);
            $msg = ryuPublicMessage(500);
            $status = 500;
        }
        if (isAjaxRequest()) jsonResponse(['ok'=>false,'message'=>$msg], $status);
        flash($msg, 'error');
        $back = (str_starts_with($action, 'admin_') || $action === 'delete_user') ? 'admin.php' : (string)($_SERVER['HTTP_REFERER'] ?? './');
        $parts = parse_url($back);
        if ($back !== 'admin.php' && ($parts === false || isset($parts['host']) || isset($parts['scheme']) || str_starts_with($back, '//') || str_contains($back, '\\') || !str_starts_with($back, '/'))) $back = './';
        redirect($back);
    }
}
