<?php
declare(strict_types=1);

function e(?string $v): string { return htmlspecialchars($v ?? '', ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); }
function redirect(string $to = './'): never {
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_write_close();
    }
    if (!headers_sent()) {
        header('Cache-Control: no-store, max-age=0');
        header('Location: '.$to, true, 303);
    }
    exit;
}
function requestString(array $source, string $key, string $default = ''): string { $value = $source[$key] ?? $default; return is_string($value) ? $value : $default; }
function safeReturnTarget(string $target, string $fallback = './'): string {
    if ($target === '' || str_starts_with($target, '//') || str_contains($target, '\\') || preg_match('/[\x00-\x20\x7f]/', $target)) return $fallback;
    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return $fallback;
    if ($target !== './' && $target[0] !== '/' && $target[0] !== '?') return $fallback;
    return $target;
}
function deviceLanguage(): string {
    $header = strtolower(trim((string)($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? '')));
    $first = trim(explode(',', $header)[0] ?? '');
    $primary = preg_replace('/[^a-z].*$/', '', $first) ?? '';
    return $primary === 'fa' ? 'fa' : 'en';
}
function isAjaxRequest(): bool {
    $ryuHeader = (string)($_SERVER['HTTP_X_RYU_AJAX'] ?? '');
    $requestedWith = strtolower((string)($_SERVER['HTTP_X_REQUESTED_WITH'] ?? ''));
    $accept = strtolower((string)($_SERVER['HTTP_ACCEPT'] ?? ''));
    return $ryuHeader === '1' || $requestedWith === 'xmlhttprequest' || str_contains($accept, 'application/json');
}
function jsonResponse(array $data, int $status = 200): never {
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, max-age=0');
    header('X-Content-Type-Options: nosniff');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit;
}
function csrf(): string { if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32)); return $_SESSION['csrf']; }
function verifyCsrf(string $action = ''): void {
    $s = $_POST['_csrf'] ?? '';
    $valid = is_string($s) && $s !== '' && hash_equals((string)($_SESSION['csrf'] ?? ''), $s);
    if (!$valid && $action === 'account_switch' && is_string($s) && $s !== '') {
        $targetId = filter_var($_POST['target_account_id'] ?? null, FILTER_VALIDATE_INT, ['options'=>['min_range'=>1]]);
        $currentId = (int)($_SESSION['uid'] ?? 0);
        if (is_int($targetId) && $currentId > 0 && $targetId !== $currentId) {
            $low = min($currentId, $targetId); $high = max($currentId, $targetId);
            $now = time();
            foreach (($_SESSION['account_switch_csrf_grace'] ?? []) as $entry) {
                if (!is_array($entry) || (int)($entry['expires'] ?? 0) < $now
                    || (int)($entry['low'] ?? 0) !== $low || (int)($entry['high'] ?? 0) !== $high) continue;
                $storedHash = (string)($entry['hash'] ?? '');
                if ($storedHash !== '' && hash_equals($storedHash, hash('sha256', $s))) { $valid = true; break; }
            }
        }
    }
    if (!$valid) {
        if (isAjaxRequest()) jsonResponse(['ok'=>false,'message'=>ryuPublicMessage(419)], 419);
        ryuServiceError(419);
    }
}
function rememberAccountSwitchCsrf(int $sourceId, int $targetId): void {
    $old = $_SESSION['csrf'] ?? '';
    if (!is_string($old) || $old === '' || $sourceId < 1 || $targetId < 1 || $sourceId === $targetId) return;
    $now = time();
    $entries = array_values(array_filter($_SESSION['account_switch_csrf_grace'] ?? [], static fn($entry) =>
        is_array($entry) && (int)($entry['expires'] ?? 0) >= $now
    ));
    $entries[] = ['hash'=>hash('sha256',$old),'low'=>min($sourceId,$targetId),'high'=>max($sourceId,$targetId),'expires'=>$now+300];
    $_SESSION['account_switch_csrf_grace'] = array_slice($entries, -4);
}
function isAdminSessionFresh(): bool {
    $stamp = (int)($_SESSION['admin_auth_at'] ?? 0);
    $sessionUid = (int)($_SESSION['uid'] ?? 0);
    $verifiedUid = (int)($_SESSION['admin_auth_uid'] ?? 0);
    return $sessionUid > 0 && $verifiedUid === $sessionUid
        && $stamp > 0 && $stamp <= time() && (time() - $stamp) <= 900;
}
function auditAdminAction(PDO $db, int $actorId, ?int $targetId, string $action, string $details = ''): void {
    try {
        $q = $db->prepare('INSERT INTO admin_audit_logs(actor_id,target_id,action,details) VALUES(?,?,?,?)');
        $q->execute([$actorId, $targetId, substr($action, 0, 64), $details !== '' ? mb_substr($details, 0, 255, 'UTF-8') : null]);
    } catch (Throwable $auditError) {
        error_log('Ryu admin audit insert failed: '.$auditError->getMessage());
    }
}
function flash(string $m, string $t = 'ok'): void { $_SESSION['flash'] = ['message'=>$m,'type'=>$t]; }
function takeFlash(): ?array { $f = $_SESSION['flash'] ?? null; unset($_SESSION['flash']); return $f; }
function cleanText(string $s, int $max): string {
    $s = trim(str_replace(["\r\n","\r"], "\n", $s));
    $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    if (mb_strlen($s, 'UTF-8') > $max) throw new UserFacingException("متن بیش از حد مجاز است.");
    return $s;
}
function messageKey(): string {
    $file = RYU_ROOT.'/storage/.message-key';
    if (!is_file($file)) {
        $key = random_bytes(32);
        if ($h = @fopen($file, 'x')) { fwrite($h, $key); fclose($h); @chmod($file, 0600); }
    }
    $key = @file_get_contents($file);
    if (!is_string($key) || strlen($key) !== 32) throw new RuntimeException('Key error');
    return $key;
}
function encryptMessage(string $plain): string {
    $iv = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', messageKey(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($cipher === false) throw new RuntimeException('Encrypt failed');
    return base64_encode($iv.$tag.$cipher);
}
function decryptMessage(string $encoded): string {
    $raw = base64_decode($encoded, true);
    if ($raw === false || strlen($raw) < 28) return '[unreadable]';
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', messageKey(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $plain === false ? '[unreadable]' : $plain;
}
function ryuSealWithMasterKey(string $plain): string {
    $iv = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', messageKey(), OPENSSL_RAW_DATA, $iv, $tag, 'ryu-chat-key-v1', 16);
    if ($cipher === false) throw new RuntimeException('Key wrap failed');
    return base64_encode($iv.$tag.$cipher);
}
function ryuOpenWithMasterKey(string $wrapped): string {
    $raw = base64_decode($wrapped, true);
    if ($raw === false || strlen($raw) !== 60) throw new RuntimeException('Wrapped chat key is invalid');
    $key = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', messageKey(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), 'ryu-chat-key-v1');
    if (!is_string($key) || strlen($key) !== 32) throw new RuntimeException('Chat key cannot be opened');
    return $key;
}
function messageChatKey(PDO $db, int $userA, int $userB): string {
    if ($userA < 1 || $userB < 1 || $userA === $userB) throw new RuntimeException('Invalid chat pair');
    $low = min($userA, $userB); $high = max($userA, $userB);
    $read = $db->prepare('SELECT wrapped_key FROM message_chat_keys WHERE user_low=? AND user_high=? LIMIT 1');
    $read->execute([$low,$high]);
    $wrapped = $read->fetchColumn();
    if (!is_string($wrapped) || $wrapped === '') {
        $candidate = ryuSealWithMasterKey(random_bytes(32));
        $db->prepare('INSERT IGNORE INTO message_chat_keys(user_low,user_high,wrapped_key) VALUES(?,?,?)')->execute([$low,$high,$candidate]);
        $read->execute([$low,$high]);
        $wrapped = $read->fetchColumn();
    }
    if (!is_string($wrapped) || $wrapped === '') throw new RuntimeException('Chat key missing');
    return ryuOpenWithMasterKey($wrapped);
}
function encryptChatMessage(string $plain, string $chatKey): string {
    if (strlen($chatKey) !== 32) throw new RuntimeException('Invalid chat encryption key');
    $iv = random_bytes(12); $tag = '';
    $cipher = openssl_encrypt($plain, 'aes-256-gcm', $chatKey, OPENSSL_RAW_DATA, $iv, $tag, 'ryu-message-v1', 16);
    if ($cipher === false) throw new RuntimeException('Message encryption failed');
    return 'v1:'.base64_encode($iv.$tag.$cipher);
}
function decryptChatMessage(string $encoded, string $chatKey): string {
    if (!str_starts_with($encoded, 'v1:')) return '[unreadable]';
    $raw = base64_decode(substr($encoded, 3), true);
    if ($raw === false || strlen($raw) < 28) return '[unreadable]';
    $plain = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', $chatKey, OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16), 'ryu-message-v1');
    return $plain === false ? '[unreadable]' : $plain;
}
function decryptStoredChatMessage(PDO $db, array $row, int $userA, int $userB, ?string $knownKey = null): string {
    $version = (int)($row['encryption_version'] ?? 0);
    if ($version >= 1) {
        $key = $knownKey ?? messageChatKey($db, $userA, $userB);
        return decryptChatMessage((string)$row['body'], $key);
    }
    
    
    $plain = decryptMessage((string)$row['body']);
    if ($plain !== '[unreadable]') {
        $key = $knownKey ?? messageChatKey($db, $userA, $userB);
        $repacked = encryptChatMessage($plain, $key);
        $db->prepare('UPDATE messages SET body=?,encryption_version=1 WHERE id=? AND encryption_version=0')->execute([$repacked,(int)$row['id']]);
    }
    return $plain;
}
function ryuDateTime(string $value, string $format = 'Y/m/d H:i'): string {
    try {
        $utc = new DateTimeZone('UTC');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, $utc);
        if (!$date) $date = new DateTimeImmutable($value, $utc);
        return $date->setTimezone(new DateTimeZone('Asia/Tehran'))->format($format);
    } catch (Throwable $e) { return ''; }
}
function ryuMessageDateTime(string $value, string $format = 'H:i'): string {
    try {
        $utc = new DateTimeZone('UTC');
        $date = DateTimeImmutable::createFromFormat('!Y-m-d H:i:s', $value, $utc);
        if (!$date) $date = new DateTimeImmutable($value, $utc);
        
        return $date->modify('+60 seconds')->setTimezone(new DateTimeZone('Asia/Tehran'))->format($format);
    } catch (Throwable $e) { return ''; }
}
function ryuRememberCookieOptions(int $expires): array {
    $isHttps = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
    return ['expires'=>$expires,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax'];
}
function clearRyuRememberCookie(): void {
    setcookie('ryu_remember','',ryuRememberCookieOptions(time()-3600));
    unset($_COOKIE['ryu_remember']);
}
function issueRyuRememberToken(PDO $db, int $userId): void {
    $old = $_COOKIE['ryu_remember'] ?? '';
    if (is_string($old) && preg_match('/\\A([a-f0-9]{24})\\.[a-f0-9]{64}\\z/', $old, $m)) {
        $db->prepare('DELETE FROM remember_tokens WHERE selector=?')->execute([$m[1]]);
    }
    $selector = bin2hex(random_bytes(12));
    $validator = bin2hex(random_bytes(32));
    $expires = time()+31536000;
    $db->prepare('INSERT INTO remember_tokens(selector,user_id,token_hash,expires_at) VALUES(?,?,?,?)')
       ->execute([$selector,$userId,hash('sha256',$validator),gmdate('Y-m-d H:i:s',$expires)]);
    $value = $selector.'.'.$validator;
    setcookie('ryu_remember',$value,ryuRememberCookieOptions($expires));
    $_COOKIE['ryu_remember'] = $value;
}
function restoreRyuRememberedSession(PDO $db): void {
    if (!empty($_SESSION['uid'])) return;
    $cookie = $_COOKIE['ryu_remember'] ?? '';
    if (!is_string($cookie) || !preg_match('/\\A([a-f0-9]{24})\\.([a-f0-9]{64})\\z/', $cookie, $m)) {
        if ($cookie !== '') clearRyuRememberCookie();
        return;
    }
    $q = $db->prepare('SELECT t.user_id,t.token_hash,UNIX_TIMESTAMP(t.expires_at) expires_at,u.banned,u.role,u.system_account FROM remember_tokens t JOIN users u ON u.id=t.user_id WHERE t.selector=? LIMIT 1');
    $q->execute([$m[1]]);
    $row = $q->fetch();
    $valid = $row && (int)$row['expires_at'] > time()
        && hash_equals((string)$row['token_hash'],hash('sha256',$m[2]))
        && ((int)$row['banned'] === 0 || (string)$row['role'] === 'admin')
        && (int)($row['system_account'] ?? 0) === 0;
    if (!$valid) {
        $db->prepare('DELETE FROM remember_tokens WHERE selector=?')->execute([$m[1]]);
        clearRyuRememberCookie();
        return;
    }
    session_regenerate_id(true);
    unset($_SESSION['admin_auth_at'], $_SESSION['admin_auth_uid']);
    $_SESSION['uid'] = (int)$row['user_id'];
    $_SESSION['csrf'] = bin2hex(random_bytes(32));
    
    
    $newValidator = bin2hex(random_bytes(32));
    $newExpiry = time()+31536000;
    $db->prepare('UPDATE remember_tokens SET token_hash=?,expires_at=?,last_used_at=CURRENT_TIMESTAMP WHERE selector=? AND user_id=?')
       ->execute([hash('sha256',$newValidator),gmdate('Y-m-d H:i:s',$newExpiry),$m[1],(int)$row['user_id']]);
    $newCookie = $m[1].'.'.$newValidator;
    setcookie('ryu_remember',$newCookie,ryuRememberCookieOptions($newExpiry));
    $_COOKIE['ryu_remember'] = $newCookie;
}
function refreshRyuRememberToken(PDO $db, int $userId): bool {
    $cookie = $_COOKIE['ryu_remember'] ?? '';
    if (!is_string($cookie) || !preg_match('/\A([a-f0-9]{24})\.([a-f0-9]{64})\z/', $cookie, $m)) return false;
    try {
        $q = $db->prepare('SELECT token_hash,UNIX_TIMESTAMP(expires_at) expires_at FROM remember_tokens WHERE selector=? AND user_id=? LIMIT 1');
        $q->execute([$m[1],$userId]);
        $row = $q->fetch();
        if (!$row || (int)$row['expires_at'] <= time() || !hash_equals((string)$row['token_hash'],hash('sha256',$m[2]))) {
            clearRyuRememberCookie();
            return false;
        }
        
        if ((int)$row['expires_at'] < time()+2592000) {
            $expiry = time()+31536000;
            $db->prepare('UPDATE remember_tokens SET expires_at=?,last_used_at=CURRENT_TIMESTAMP WHERE selector=? AND user_id=?')
               ->execute([gmdate('Y-m-d H:i:s',$expiry),$m[1],$userId]);
            setcookie('ryu_remember',$cookie,ryuRememberCookieOptions($expiry));
        }
        return true;
    } catch (Throwable $e) { error_log('Ryu remember-token refresh failed: '.$e->getMessage()); return false; }
}
function ryuPushEndpointAllowed(string $endpoint): bool {
    if ($endpoint === '' || strlen($endpoint) > 2048) return false;
    $parts = parse_url($endpoint);
    if (!is_array($parts) || strtolower((string)($parts['scheme'] ?? '')) !== 'https'
        || empty($parts['host']) || isset($parts['user']) || isset($parts['pass'])
        || (isset($parts['port']) && (int)$parts['port'] !== 443)) return false;
    $host = strtolower(rtrim((string)$parts['host'], '.'));
    return $host === 'fcm.googleapis.com'
        || $host === 'push.services.mozilla.com'
        || str_ends_with($host, '.push.services.mozilla.com')
        || str_ends_with($host, '.push.apple.com')
        || $host === 'notify.windows.com' || str_ends_with($host, '.notify.windows.com');
}
function ryuPushRuntimeReady(): bool {
    return PHP_VERSION_ID >= 80100 && extension_loaded('openssl') && extension_loaded('curl')
        && is_file(RYU_ROOT.'/WebPush.php');
}
function ryuPushKeyConfig(): ?array {
    if (!ryuPushRuntimeReady() || empty($_SERVER['HTTPS']) || strtolower((string)$_SERVER['HTTPS']) === 'off') return null;
    $path = RYU_ROOT.'/storage/ryu-webpush-vapid.php';
    if (is_file($path)) {
        try {
            $cfg = require $path;
            if (is_array($cfg) && isset($cfg['public'],$cfg['private'],$cfg['subject'])
                && is_string($cfg['public']) && is_string($cfg['private']) && is_string($cfg['subject'])
                && $cfg['public'] !== '' && $cfg['private'] !== '') return $cfg;
        } catch (Throwable $e) { error_log('Ryu Web Push key file could not be loaded: '.$e->getMessage()); }
        return null;
    }
    $lock = @fopen(RYU_ROOT.'/storage/.webpush-vapid.lock','c');
    if (!$lock) return null;
    try {
        if (!@flock($lock,LOCK_EX)) return null;
        if (is_file($path)) {
            $cfg = require $path;
            return is_array($cfg) && !empty($cfg['public']) && !empty($cfg['private']) ? $cfg : null;
        }
        require_once RYU_ROOT.'/WebPush.php';
        $keys = \AsilTechSoft\WebPush\WebPush::generateVapidKeys();
        $host = strtolower((string)($_SERVER['SERVER_NAME'] ?? 'localhost'));
        $host = preg_replace('/[^a-z0-9.\-]/','',$host) ?? '';
        if ($host === '') $host = 'localhost';
        $cfg = ['public'=>$keys['public'],'private'=>$keys['private'],'subject'=>'https://'.$host];
        $contents = "<?php\nreturn ".var_export($cfg,true).";\n";
        $tmp = RYU_ROOT.'/storage/.webpush-vapid-'.bin2hex(random_bytes(6)).'.tmp';
        $oldMask = umask(0077);
        $written = @file_put_contents($tmp,$contents,LOCK_EX);
        if ($written === false || !@rename($tmp,$path)) {
            @unlink($tmp); umask($oldMask); return null;
        }
        @chmod($path,0600);
        umask($oldMask);
        return $cfg;
    } catch (Throwable $e) {
        error_log('Ryu Web Push key generation failed: '.$e->getMessage());
        return null;
    } finally {
        @flock($lock,LOCK_UN);
        @fclose($lock);
    }
}
function ryuPushPublicKey(): string {
    $cfg = ryuPushKeyConfig();
    return is_array($cfg) ? (string)($cfg['public'] ?? '') : '';
}
function queuePushForNotification(PDO $db, int $notificationId): void {
    if ($notificationId < 1 || !ryuPushRuntimeReady()) return;
    try {
        $q = $db->prepare('INSERT IGNORE INTO push_delivery_queue(notification_id,subscription_id) '
            .'SELECT n.id,s.id FROM notifications n '
            .'JOIN users recipient ON recipient.id=n.user_id AND recipient.push_enabled=1 '
            .'JOIN push_subscriptions s ON s.user_id=n.user_id '
            .'WHERE n.id=? AND NOT EXISTS(SELECT 1 FROM push_notification_mutes pm WHERE pm.user_id=n.user_id AND pm.muted_user_id=n.actor_id)');
        $q->execute([$notificationId]);
    } catch (Throwable $e) { error_log('Ryu push queue insert failed: '.$e->getMessage()); }
}
function queuePushForPostFollowers(PDO $db, int $actorId, int $postId): void {
    if ($actorId < 1 || $postId < 1 || !ryuPushRuntimeReady()) return;
    try {
        $q=$db->prepare('INSERT IGNORE INTO push_delivery_queue(notification_id,subscription_id) '
            .'SELECT n.id,s.id FROM notifications n '
            .'JOIN users recipient ON recipient.id=n.user_id AND recipient.push_enabled=1 '
            .'JOIN push_subscriptions s ON s.user_id=n.user_id '
            .'WHERE n.actor_id=? AND n.post_id=? AND n.type=\'followed_post\' '
            .'AND NOT EXISTS(SELECT 1 FROM push_notification_mutes pm WHERE pm.user_id=n.user_id AND pm.muted_user_id=n.actor_id)');
        $q->execute([$actorId,$postId]);
    } catch (Throwable $e) { error_log('Ryu follower push queue insert failed: '.$e->getMessage()); }
}
function processRyuPushQueue(PDO $db, int $limit = 1): void {
    static $requestDeliveries = 0;
    if (!ryuPushRuntimeReady() || $requestDeliveries >= 2) return;
    $cfg = ryuPushKeyConfig();
    if (!$cfg) return;
    try {
        require_once RYU_ROOT.'/WebPush.php';
        $push = new \AsilTechSoft\WebPush\WebPush((string)$cfg['public'],(string)$cfg['private'],(string)$cfg['subject']);
    } catch (Throwable $e) {
        error_log('Ryu Web Push initialization failed: '.$e->getMessage());
        return;
    }
    $limit = min(max(1,min(2,$limit)), 2 - $requestDeliveries);
    for ($i=0; $i<$limit; $i++) {
        $row = null;
        try {
            $db->beginTransaction();
            $q=$db->query('SELECT q.id AS queue_id,q.attempts,n.id AS notification_id,n.user_id,n.actor_id,n.type,n.post_id,n.comment_id, '
                .'s.id AS subscription_id,s.endpoint,s.p256dh,s.auth,recipient.push_enabled,actor.display_name AS actor_name,actor.username AS actor_username, '
                .'EXISTS(SELECT 1 FROM push_notification_mutes pm WHERE pm.user_id=n.user_id AND pm.muted_user_id=n.actor_id) AS actor_muted '
                .'FROM push_delivery_queue q JOIN notifications n ON n.id=q.notification_id '
                .'JOIN push_subscriptions s ON s.id=q.subscription_id AND s.user_id=n.user_id '
                .'JOIN users recipient ON recipient.id=n.user_id AND recipient.banned=0 JOIN users actor ON actor.id=n.actor_id AND actor.banned=0 '
                .'WHERE q.available_at<=UTC_TIMESTAMP() AND (q.locked_until IS NULL OR q.locked_until<UTC_TIMESTAMP()) '
                .'ORDER BY q.id ASC LIMIT 1 FOR UPDATE');
            $row=$q->fetch(PDO::FETCH_ASSOC);
            if (!$row) { $db->commit(); break; }
            $db->prepare('UPDATE push_delivery_queue SET attempts=attempts+1,locked_until=DATE_ADD(UTC_TIMESTAMP(),INTERVAL 45 SECOND) WHERE id=?')->execute([(int)$row['queue_id']]);
            $row['attempts']=(int)$row['attempts']+1;
            $db->commit();
        } catch (Throwable $e) {
            if ($db->inTransaction()) $db->rollBack();
            error_log('Ryu push queue claim failed: '.$e->getMessage());
            break;
        }
        $queueId=(int)$row['queue_id'];
        
        
        $policyQ=$db->prepare('SELECT u.push_enabled,EXISTS(SELECT 1 FROM push_notification_mutes pm WHERE pm.user_id=u.id AND pm.muted_user_id=?) AS actor_muted,EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=u.id AND b.blocked_id=?) OR (b.blocker_id=? AND b.blocked_id=u.id)) AS is_blocked FROM users u WHERE u.id=? AND u.banned=0 LIMIT 1');
        $policyQ->execute([(int)$row['actor_id'],(int)$row['actor_id'],(int)$row['actor_id'],(int)$row['user_id']]);
        $policy=$policyQ->fetch(PDO::FETCH_ASSOC);
        if (!$policy || (int)$policy['push_enabled'] !== 1 || (int)$policy['actor_muted'] === 1 || (int)$policy['is_blocked'] === 1 || !ryuPushEndpointAllowed((string)$row['endpoint'])) {
            if (!ryuPushEndpointAllowed((string)$row['endpoint'])) {
                $db->prepare('DELETE FROM push_subscriptions WHERE id=?')->execute([(int)$row['subscription_id']]);
            } else {
                $db->prepare('DELETE FROM push_delivery_queue WHERE id=?')->execute([$queueId]);
            }
            continue;
        }
        $actorName=trim((string)$row['actor_name']);
        $type=(string)$row['type'];
        $postId=(int)($row['post_id'] ?? 0);
        $actorId=(int)$row['actor_id'];
        $message='یک اعلان تازه در Ryu داری.';
        $url='?page=notifications';
        if ($type==='message') { $message=($actorName!==''?$actorName:'یک کاربر').' برایت پیام فرستاد.'; $url='?page=messages&with='.$actorId; }
        elseif ($type==='follow') { $message=($actorName!==''?$actorName:'یک کاربر').' دنبالت کرد.'; $url='?page=profile&u='.rawurlencode((string)$row['actor_username']); }
        elseif ($type==='follow_request') { $message=($actorName!==''?$actorName:'یک کاربر').' درخواست دنبال‌کردن فرستاد.'; $url='?page=requests'; }
        elseif ($type==='follow_accepted') { $message=($actorName!==''?$actorName:'یک کاربر').' درخواستت را پذیرفت.'; $url='?page=profile&u='.rawurlencode((string)$row['actor_username']); }
        elseif ($type==='followed_post') { $message=($actorName!==''?$actorName:'یک کاربر').' یک Ryux تازه منتشر کرد.'; if($postId>0)$url='?page=post&id='.$postId; }
        elseif ($type==='like') { $message=($actorName!==''?$actorName:'یک کاربر').' Ryux تو را پسندید.'; if($postId>0)$url='?page=post&id='.$postId; }
        elseif ($type==='comment') { $message=($actorName!==''?$actorName:'یک کاربر').' برای Ryux تو دیدگاه نوشت.'; if($postId>0)$url='?page=post&id='.$postId; }
        elseif ($type==='reply') { $message=($actorName!==''?$actorName:'یک کاربر').' به دیدگاهت پاسخ داد.'; if($postId>0)$url='?page=post&id='.$postId; }
        elseif ($type==='comment_like') { $message=($actorName!==''?$actorName:'یک کاربر').' دیدگاهت را پسندید.'; if($postId>0)$url='?page=post&id='.$postId; }
        elseif ($type==='mention') { $message=($actorName!==''?$actorName:'یک کاربر').' تو را منشن کرد.'; if($postId>0)$url='?page=post&id='.$postId; }
        $section='notifications';
        $contextId=0;
        if ($type==='message') { $section='messages'; $contextId=$actorId; }
        elseif ($type==='follow_request') { $section='requests'; }
        elseif ($type==='followed_post') { $section='home'; $contextId=$postId; }
        elseif (in_array($type,['like','comment','reply','comment_like','mention'],true)) { $section='post'; $contextId=$postId; }
        $tagContext=$contextId>0?(string)$contextId:'all';
        $payload=json_encode(['title'=>'Ryu','body'=>$message,'url'=>$url,'icon'=>'ryu-notification.png','badge'=>'ryu-badge.png',
            'tag'=>'ryu-'.$type.'-'.$tagContext,'section'=>$section,'contextId'=>$contextId,'type'=>$type],JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES|JSON_INVALID_UTF8_SUBSTITUTE);
        if (!is_string($payload) || strlen($payload)>3500) $payload=json_encode(['title'=>'Ryu','body'=>'اعلان تازه‌ای داری.','url'=>'?page=notifications','icon'=>'ryu-notification.png','badge'=>'ryu-badge.png','section'=>'notifications']);
        try {
            $sub=['endpoint'=>(string)$row['endpoint'],'keys'=>['p256dh'=>(string)$row['p256dh'],'auth'=>(string)$row['auth']]];
            $requestDeliveries++;
            $result=$push->send($sub,(string)$payload,3600,'high');
            if ($result->ok()) {
                $db->prepare('DELETE FROM push_delivery_queue WHERE id=?')->execute([$queueId]);
            } elseif ($result->expired()) {
                $db->prepare('DELETE FROM push_subscriptions WHERE id=?')->execute([(int)$row['subscription_id']]);
            } elseif ((int)$row['attempts']>=3) {
                $db->prepare('DELETE FROM push_delivery_queue WHERE id=?')->execute([$queueId]);
            } else {
                $delay=(int)$row['attempts']*300;
                $db->prepare('UPDATE push_delivery_queue SET available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL '.$delay.' SECOND),locked_until=NULL WHERE id=?')->execute([$queueId]);
            }
        } catch (Throwable $e) {
            error_log('Ryu Web Push delivery failed: '.$e->getMessage());
            if ((int)$row['attempts']>=3) $db->prepare('DELETE FROM push_delivery_queue WHERE id=?')->execute([$queueId]);
            else {
                $delay=(int)$row['attempts']*300;
                $db->prepare('UPDATE push_delivery_queue SET available_at=DATE_ADD(UTC_TIMESTAMP(),INTERVAL '.$delay.' SECOND),locked_until=NULL WHERE id=?')->execute([$queueId]);
            }
        }
    }
}

function addNotification(PDO $db, int $recipientId, int $actorId, string $type, int $postId = 0, int $commentId = 0): void {
    if ($recipientId < 1 || $actorId < 1 || $recipientId === $actorId) return;
    if (!in_array($type,['comment','reply','comment_like','follow','follow_request','follow_accepted','like','mention','followed_post','message'],true)) return;
    try {
        $q = $db->prepare('INSERT INTO notifications(user_id,actor_id,type,post_id,comment_id) '
            .'SELECT ?,?,?,?,? FROM users recipient WHERE recipient.id=? AND recipient.banned=0 '
            .'AND EXISTS(SELECT 1 FROM users actor WHERE actor.id=? AND actor.banned=0) '
            .'AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=? AND b.blocked_id=?) OR (b.blocker_id=? AND b.blocked_id=?))');
        $q->execute([$recipientId,$actorId,$type,$postId>0?$postId:null,$commentId>0?$commentId:null,
            $recipientId,$actorId,$recipientId,$actorId,$actorId,$recipientId]);
        if ($q->rowCount() > 0) {
            queuePushForNotification($db,(int)$db->lastInsertId());
            if (!$db->inTransaction()) processRyuPushQueue($db,1);
        }
    } catch (Throwable $e) {
        
        error_log('Ryu notification insert failed: '.$e->getMessage());
    }
}
function logUserActivity(PDO $db, int $userId, string $type, int $targetId = 0): void {
    if ($userId < 1 || !in_array($type, ['post','like','comment','reply','follow','save','poll_vote'], true)) return;
    try {
        $q = $db->prepare('INSERT INTO user_activity(user_id,activity_type,target_id) VALUES(?,?,?)');
        $q->execute([$userId,$type,$targetId > 0 ? $targetId : null]);
        $countQ=$db->prepare('SELECT COUNT(*) FROM user_activity WHERE user_id=?'); $countQ->execute([$userId]);
        if ((int)$countQ->fetchColumn()>500) $db->prepare('DELETE FROM user_activity WHERE user_id=? ORDER BY id ASC LIMIT 50')->execute([$userId]);
    } catch (Throwable $e) { error_log('Ryu activity log failed: '.$e->getMessage()); }
}

function notifyMentions(PDO $db, int $actorId, string $body, int $postId = 0, int $commentId = 0): void {
    try {
        if (!preg_match_all('/(?<![\\pL\\pN_])@([A-Za-z0-9_]{2,24}|[0-9]{1,20})/u',$body,$matches)) return;
        $seen = [];
        foreach (array_unique($matches[1]) as $handle) {
            $q = $db->prepare('SELECT id FROM users WHERE username=? AND banned=0 LIMIT 1');
            $q->execute([$handle]);
            $recipientId = (int)$q->fetchColumn();
            
            
            if ($recipientId < 1 && ctype_digit($handle)) {
                $q = $db->prepare('SELECT id FROM users WHERE id=? AND banned=0 LIMIT 1');
                $q->execute([(int)$handle]);
                $recipientId = (int)$q->fetchColumn();
            }
            if ($recipientId < 1 || $recipientId === $actorId || isset($seen[$recipientId])) continue;
            $seen[$recipientId] = true;
            if (!canViewUserContent($db,['id'=>$recipientId],$actorId)) continue;
            addNotification($db,$recipientId,$actorId,'mention',$postId,$commentId);
        }
    } catch (Throwable $e) { error_log('Ryu mention notification failed: '.$e->getMessage()); }
}
function notifyPostFollowers(PDO $db, int $actorId, int $postId): void {
    try {
        $q=$db->prepare('INSERT INTO notifications(user_id,actor_id,type,post_id) '
            .'SELECT f.follower_id,?,?,? FROM follows f JOIN users recipient ON recipient.id=f.follower_id '
            .'WHERE f.followed_id=? AND f.follower_id<>? AND recipient.banned=0 '
            .'AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=f.follower_id AND b.blocked_id=?) OR (b.blocker_id=? AND b.blocked_id=f.follower_id))');
        $q->execute([$actorId,'followed_post',$postId,$actorId,$actorId,$actorId,$actorId]);
        queuePushForPostFollowers($db,$actorId,$postId);
        if (!$db->inTransaction()) processRyuPushQueue($db,2);
    } catch (Throwable $e) { error_log('Ryu follower notification insert failed: '.$e->getMessage()); }
}

function linkedAccountId(PDO $db, int $accountId): int {
    if ($accountId < 1) return 0;
    
    
    $q = $db->prepare('SELECT linked_user_id FROM account_links_v2 WHERE user_id=? LIMIT 1');
    $q->execute([$accountId]);
    $other = (int)$q->fetchColumn();
    if ($other > 0) return $other;
    $q = $db->prepare('SELECT user_id FROM account_links_v2 WHERE linked_user_id=? LIMIT 1');
    $q->execute([$accountId]);
    return max(0,(int)$q->fetchColumn());
}

function currentUser(PDO $db): ?array {
    if (empty($_SESSION['uid'])) return null;
    $q = $db->prepare('SELECT id,username,display_name,bio,avatar,cover,role,theme,font,language,push_enabled,verified,system_account,banned,private_account,profile_accent,profile_style,created_at FROM users WHERE id=?');
    $q->execute([(int)$_SESSION['uid']]);
    $u = $q->fetch();
    if (!$u) { unset($_SESSION['uid']); return null; }
    if ((int)($u['system_account'] ?? 0) === 1) { unset($_SESSION['uid'], $_SESSION['admin_auth_at'], $_SESSION['admin_auth_uid']); return null; }
    if (!in_array(($u['language'] ?? ''), ['fa','en'], true)) {
        $u['language'] = deviceLanguage();
        $db->prepare('UPDATE users SET language=? WHERE id=?')->execute([$u['language'],$u['id']]);
    }
    if ((int)($u['banned'] ?? 0) === 1 && ($u['role'] ?? '') !== 'admin') {
        unset($_SESSION['uid'], $_SESSION['admin_auth_at'], $_SESSION['admin_auth_uid']);
        session_regenerate_id(true);
        flash('دسترسی این حساب توسط مدیریت مسدود شده است.', 'error');
        return null;
    }
    return $u;
}
function requireLogin(?array $u): void { if (!$u) { flash('لطفاً وارد شوید.', 'error'); redirect('?page=login'); } }
function isBlockedBetween(PDO $db, int $a, int $b): bool {
    if ($a < 1 || $b < 1 || $a === $b) return false;
    static $cache = [];
    $key = min($a,$b).':'.max($a,$b);
    if (array_key_exists($key,$cache)) return $cache[$key];
    $q = $db->prepare('SELECT 1 FROM blocks WHERE (blocker_id=? AND blocked_id=?) OR (blocker_id=? AND blocked_id=?) LIMIT 1');
    $q->execute([$a,$b,$b,$a]);
    return $cache[$key] = (bool)$q->fetchColumn();
}
function isBlockedByOther(PDO $db, int $viewerId, int $otherId): bool {
    if ($viewerId < 1 || $otherId < 1 || $viewerId === $otherId) return false;
    static $cache = [];
    $key = $viewerId.':'.$otherId;
    if (array_key_exists($key,$cache)) return $cache[$key];
    $q = $db->prepare('SELECT 1 FROM blocks WHERE blocker_id=? AND blocked_id=? LIMIT 1');
    $q->execute([$otherId,$viewerId]);
    return $cache[$key] = (bool)$q->fetchColumn();
}
function canViewUserContent(PDO $db, ?array $viewer, int $targetId): bool {
    if ($targetId < 1) return false;
    $viewerId = (int)($viewer['id'] ?? 0);
    if ($viewerId === $targetId) return true;
    
    if ($viewerId > 0 && isBlockedBetween($db,$viewerId,$targetId)) return false;
    static $privacyCache = [];
    if (!array_key_exists($targetId,$privacyCache)) {
        $q = $db->prepare('SELECT private_account,banned FROM users WHERE id=?');
        $q->execute([$targetId]);
        $accountState = $q->fetch();
        $privacyCache[$targetId] = (!$accountState) ? null : ['private'=>(int)$accountState['private_account'],'banned'=>(int)$accountState['banned']];
    }
    $state = $privacyCache[$targetId];
    if ($state === null || $state['banned'] === 1) return false;
    if ($state['private'] !== 1) return true;
    if ($viewerId < 1) return false;
    $q = $db->prepare('SELECT 1 FROM follows WHERE follower_id=? AND followed_id=? LIMIT 1');
    $q->execute([$viewerId,$targetId]);
    return (bool)$q->fetchColumn();
}


function visiblePostFilter(?array $viewer, string $alias = 'u'): array {
    if (!preg_match('/\A[a-zA-Z_][a-zA-Z0-9_]*\z/', $alias)) throw new InvalidArgumentException('Invalid SQL alias');
    $viewerId = (int)($viewer['id'] ?? 0);
    if ($viewerId < 1) return ["{$alias}.private_account=0 AND {$alias}.banned=0", []];
    $sql = "{$alias}.banned=0 AND ({$alias}.private_account=0 OR {$alias}.id=? OR EXISTS (SELECT 1 FROM follows vf WHERE vf.follower_id=? AND vf.followed_id={$alias}.id))"
         . " AND NOT EXISTS (SELECT 1 FROM blocks vb WHERE (vb.blocker_id=? AND vb.blocked_id={$alias}.id) OR (vb.blocker_id={$alias}.id AND vb.blocked_id=?))";
    return [$sql, [$viewerId,$viewerId,$viewerId,$viewerId]];
}
function canMessageUser(PDO $db, ?array $viewer, int $targetId): bool {
    $viewerId = (int)($viewer['id'] ?? 0);
    if ($viewerId < 1 || $targetId < 1 || $viewerId === $targetId || isBlockedBetween($db,$viewerId,$targetId)) return false;
    $systemCheck = $db->prepare('SELECT system_account,role,banned FROM users WHERE id=? LIMIT 1');
    $systemCheck->execute([$targetId]);
    $target = $systemCheck->fetch(PDO::FETCH_ASSOC);
    if (!$target || (int)$target['system_account'] === 1 || (int)$target['banned'] === 1) return false;
    
    if ((string)$target['role'] === 'admin' || (string)($viewer['role'] ?? '') === 'admin') return true;
    return canViewUserContent($db,$viewer,$targetId);
}
function profileHref(array $account): string {
    return '?page=profile&u='.rawurlencode((string)($account['username'] ?? ''));
}
function rateLimit(PDO $db, string $key, int $limit, int $window): bool {
    $now = time();
    $window = max(1, min(86400, $window));
    $hash = hash('sha256', $key.'|'.($_SERVER['REMOTE_ADDR'] ?? 'unknown'));
    $bucket = intdiv($now, $window) * $window;
    
    
    
    $q = $db->prepare('INSERT INTO rate_limits(identity_hash,window_seconds,bucket_start,hits) VALUES(?,?,?,1) '
        . 'ON DUPLICATE KEY UPDATE hits=LEAST(hits+1,4294967295)');
    $q->execute([$hash,$window,$bucket]);
    $countQ = $db->prepare('SELECT hits FROM rate_limits WHERE identity_hash=? AND window_seconds=? AND bucket_start=? LIMIT 1');
    $countQ->execute([$hash,$window,$bucket]);
    $allowed = (int)$countQ->fetchColumn() <= $limit;
    
    if (($now % 3600) < 10) {
        $db->prepare('DELETE FROM rate_limits WHERE bucket_start < ?')->execute([$now - 86400]);
    }
    return $allowed;
}
function basePath(): string { $p = str_replace('\\','/',dirname($_SERVER['SCRIPT_NAME'] ?? '/')); return ($p==='/'||$p==='.')?'':rtrim($p,'/'); }
function avatarUrl(?string $file): string {
    if (!$file || !preg_match('/\A[a-f0-9]{40}\.jpg\z/', $file) || !is_file(RYU_ROOT.'/avatars/'.$file)) return basePath().'/avatar-default.svg';
    return basePath().'/media.php?kind=avatar&file='.rawurlencode($file);
}
function coverUrl(?string $file): string {
    if (!$file || !preg_match('/\A[a-f0-9]{40}\.jpg\z/', $file) || !is_file(RYU_ROOT.'/covers/'.$file)) return '';
    return basePath().'/media.php?kind=cover&file='.rawurlencode($file);
}
function deleteAvatar(?string $n): void { if ($n && preg_match('/\A[a-f0-9]{40}\.jpg\z/', $n) && is_file($p=RYU_ROOT.'/avatars/'.$n)) @unlink($p); }
function deleteCover(?string $n): void { if ($n && preg_match('/\A[a-f0-9]{40}\.jpg\z/', $n) && is_file($p=RYU_ROOT.'/covers/'.$n)) @unlink($p); }

function uploadErrorMessage(int $error): string {
    if (in_array($error, [UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE], true)) return 'حجم تصویر از محدودیت آپلود هاست بیشتر است؛ تصویر کوچک‌تری انتخاب کن.';
    if ($error === UPLOAD_ERR_PARTIAL) return 'آپلود تصویر کامل نشد؛ اتصال اینترنت یا محدودیت زمانی هاست را بررسی کن.';
    if (in_array($error, [UPLOAD_ERR_NO_TMP_DIR, UPLOAD_ERR_CANT_WRITE, UPLOAD_ERR_EXTENSION], true)) return 'هاست نتوانست فایل تصویر را ذخیره کند؛ فضای هاست و پوشهٔ آپلود را بررسی کن.';
    return 'فایل تصویر نامعتبر است.';
}
function uploadAvatar(?array $f): ?string {
    if (!$f) return null;
    $uploadError = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_NO_FILE) return null;
    if ($uploadError !== UPLOAD_ERR_OK) throw new UserFacingException(uploadErrorMessage($uploadError));
    if (!is_uploaded_file($f['tmp_name']??'') || ($f['size']??0)<1 || $f['size']>MAX_AVATAR_BYTES)
        throw new UserFacingException('فایل تصویر نامعتبر است یا حجم آن بیش از ۳ مگابایت است.');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info['mime']??'', ['image/jpeg','image/png','image/webp'], true) || (int)$info[0] < 1 || (int)$info[1] < 1 || ((int)$info[0] * (int)$info[1]) > 8000000)
        throw new UserFacingException('تصویر معتبر نیست یا ابعاد آن بیش از حد مجاز است.');
    $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
    if (!$src) throw new UserFacingException('خواندن تصویر ناموفق.');
    $side = min(imagesx($src), imagesy($src));
    $sx = (int)((imagesx($src)-$side)/2); $sy = (int)((imagesy($src)-$side)/2);
    $dst = imagecreatetruecolor(512,512);
    imagefill($dst,0,0,imagecolorallocate($dst,255,255,255));
    $ok = imagecopyresampled($dst,$src,0,0,$sx,$sy,512,512,$side,$side);
    $name = bin2hex(random_bytes(20)).'.jpg';
    $path = RYU_ROOT.'/avatars/'.$name;
    imageinterlace($dst, true);
    $ok = $ok && imagejpeg($dst,$path,86);
    imagedestroy($src); imagedestroy($dst);
    if (!$ok) { @unlink($path); throw new UserFacingException('ذخیره ناموفق.'); }
    @chmod($path,0644); return $name;
}
function uploadCover(?array $f): ?string {
    if (!$f) return null;
    $uploadError = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($uploadError === UPLOAD_ERR_NO_FILE) return null;
    if ($uploadError !== UPLOAD_ERR_OK) throw new UserFacingException(uploadErrorMessage($uploadError));
    if (!is_uploaded_file($f['tmp_name']??'') || ($f['size']??0)<1 || $f['size']>MAX_AVATAR_BYTES)
        throw new UserFacingException('کاور نامعتبر است یا حجم آن بیش از ۳ مگابایت است.');
    $info = @getimagesize($f['tmp_name']);
    if (!$info || !in_array($info['mime']??'', ['image/jpeg','image/png','image/webp'], true) || (int)$info[0] < 1 || (int)$info[1] < 1 || ((int)$info[0] * (int)$info[1]) > 8000000)
        throw new UserFacingException('تصویر معتبر نیست یا ابعاد آن بیش از حد مجاز است.');
    $src = @imagecreatefromstring((string)file_get_contents($f['tmp_name']));
    if (!$src) throw new UserFacingException('خواندن ناموفق.');
    $sw=imagesx($src); $sh=imagesy($src); $ratio=$sw/$sh;
    if ($ratio>3) { $cropH=$sh; $cropW=(int)($sh*3); $sx=(int)(($sw-$cropW)/2); $sy=0; }
    else { $cropW=$sw; $cropH=(int)($sw/3); $sx=0; $sy=(int)(($sh-$cropH)/2); }
    $dst = imagecreatetruecolor(1500,500);
    $ok = imagecopyresampled($dst,$src,0,0,$sx,$sy,1500,500,$cropW,$cropH);
    $name = bin2hex(random_bytes(20)).'.jpg';
    $path = RYU_ROOT.'/covers/'.$name;
    imageinterlace($dst, true);
    $ok = $ok && imagejpeg($dst,$path,84);
    imagedestroy($src); imagedestroy($dst);
    if (!$ok) { @unlink($path); throw new UserFacingException('ذخیره کاور ناموفق.'); }
    @chmod($path,0644); return $name;
}

function mdInline(string $s): string {
    $s = e($s);
    $s = preg_replace_callback('/`([^`\n]+)`/u', fn($m)=>'<code>'.$m[1].'</code>', $s) ?? $s;
    $s = preg_replace_callback('/\[([^\]]{1,160})\]\((https?:\/\/[^\s)]+)\)/u', function($m){
        $url = html_entity_decode($m[2], ENT_QUOTES|ENT_HTML5, 'UTF-8');
        return filter_var($url, FILTER_VALIDATE_URL) ? '<a href="'.e($url).'" target="_blank" rel="nofollow noopener noreferrer">'.$m[1].'</a>' : $m[1];
    }, $s) ?? $s;
    $rules = ['/\*\*(.+?)\*\*/us'=>'<strong>$1</strong>','/__(.+?)__/us'=>'<strong>$1</strong>','/~~(.+?)~~/us'=>'<del>$1</del>','/(?<!\*)\*([^*\n]+)\*(?!\*)/u'=>'<em>$1</em>','/(?<!_)_([^_\n]+)_(?!_)/u'=>'<em>$1</em>'];
    foreach ($rules as $p=>$r) $s = preg_replace($p,$r,$s) ?? $s;
    
    $parts = preg_split('/(<[^>]+>)/u', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (is_array($parts)) {
        $skipLinking = false;
        foreach ($parts as &$part) {
            if (preg_match('/^<\s*(a|code)\b/i', $part)) { $skipLinking = true; continue; }
            if (preg_match('/^<\s*\/\s*(a|code)\s*>/i', $part)) { $skipLinking = false; continue; }
            if ($part === '' || $part[0] === '<' || $skipLinking) continue;
            $part = preg_replace_callback('~(?<![\pL\pN_@])((?:https?://|www\.)[^\s<>\"\']+|(?:[a-z0-9](?:[a-z0-9-]*[a-z0-9])?\.)+[a-z]{2,}(?:/[^\s<>\"\']*)?)~iu', function($m) {
                $raw = $m[1];
                $trimmed = rtrim($raw, '.,!?;:،؛)]}»\'\"');
                $tail = substr($raw, strlen($trimmed));
                if ($trimmed === '') return $raw;
                $url = preg_match('~^https?://~i', $trimmed) ? $trimmed : 'https://'.$trimmed;
                $decoded = html_entity_decode($url, ENT_QUOTES|ENT_HTML5, 'UTF-8');
                $parts = parse_url($decoded);
                if (!filter_var($decoded, FILTER_VALIDATE_URL) || !is_array($parts) || !in_array(strtolower((string)($parts['scheme'] ?? '')), ['http','https'], true) || empty($parts['host'])) return $raw;
                return '<a class="text-link" href="'.e($decoded).'" target="_blank" rel="nofollow noopener noreferrer">'.$trimmed.'</a>'.$tail;
            }, $part) ?? $part;
        }
        unset($part);
        $s = implode('', $parts);
    }
    
    $parts = preg_split('/(<[^>]+>)/u', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (is_array($parts)) {
        $insideProtected = false;
        foreach ($parts as &$part) {
            if (preg_match('/^<\s*(a|code)\b/i', $part)) { $insideProtected = true; continue; }
            if (preg_match('/^<\s*\/\s*(a|code)\s*>/i', $part)) { $insideProtected = false; continue; }
            if ($part === '' || $part[0] === '<' || $insideProtected) continue;
            $part = preg_replace_callback('/(?<![\pL\pN_@])@([A-Za-z0-9_]{2,24}|[0-9]{1,20})/u', static function($m) {
                $token = $m[1];
                $url = '?page=profile&amp;u='.rawurlencode($token);
                return '<a class="mention-link" href="'.$url.'">@'.e($token).'</a>';
            }, $part) ?? $part;
        }
        unset($part);
        $s = implode('', $parts);
    }
    
    $parts = preg_split('/(<[^>]+>)/u', $s, -1, PREG_SPLIT_DELIM_CAPTURE);
    if (is_array($parts)) {
        $insideProtected = false;
        foreach ($parts as &$part) {
            if (preg_match('/^<\s*(a|code)\b/i', $part)) { $insideProtected = true; continue; }
            if (preg_match('/^<\s*\/\s*(a|code)\s*>/i', $part)) { $insideProtected = false; continue; }
            if ($part === '' || $part[0] === '<' || $insideProtected) continue;
            $part = preg_replace_callback('/(?<![\pL\pN_#])#([\pL\pN_]{2,40})(?![\pL\pN_])/u', static function($m) {
                $tag = (string)$m[1];
                return '<a class="hashtag-link" href="?page=hashtag&amp;tag='.rawurlencode($tag).'">#'.e($tag).'</a>';
            }, $part) ?? $part;
        }
        unset($part);
        $s = implode('', $parts);
    }
    return $s;
}
function markdown(string $text): string {
    $lines = explode("\n", str_replace(["\r\n","\r"],"\n",$text));
    $out=[]; $para=[]; $inCode=false; $code=[]; $list=null;
    $flushP = function() use (&$para,&$out){ if($para){ $out[]='<p>'.implode('<br>',array_map('mdInline',$para)).'</p>'; $para=[]; } };
    $flushL = function() use (&$list,&$out){ if($list){ $out[]="</$list>"; $list=null; } };
    foreach ($lines as $line) {
        if (preg_match('/^\s*```/',$line)) { if(!$inCode){ $flushP(); $flushL(); $inCode=true; $code=[]; } else { $out[]='<pre><code>'.e(implode("\n",$code)).'</code></pre>'; $inCode=false; } continue; }
        if ($inCode) { $code[]=$line; continue; }
        if (trim($line)==='') { $flushP(); $flushL(); continue; }
        if (preg_match('/^\s*(#{1,3})\s+(.+)$/u',$line,$m)) { $flushP(); $flushL(); $out[]='<h'.strlen($m[1]).'>'.mdInline($m[2]).'</h'.strlen($m[1]).'>'; continue; }
        if (preg_match('/^\s*(---+|\*\*\*+)\s*$/',$line)) { $flushP(); $flushL(); $out[]='<hr>'; continue; }
        if (preg_match('/^\s*>\s?(.*)$/u',$line,$m)) { $flushP(); $flushL(); $out[]='<blockquote>'.mdInline($m[1]).'</blockquote>'; continue; }
        if (preg_match('/^\s*[-*+]\s+(.+)$/u',$line,$m)) { $flushP(); if($list!=='ul'){ $flushL(); $list='ul'; $out[]='<ul>'; } $out[]='<li>'.mdInline($m[1]).'</li>'; continue; }
        if (preg_match('/^\s*\d+\.\s+(.+)$/u',$line,$m)) { $flushP(); if($list!=='ol'){ $flushL(); $list='ol'; $out[]='<ol>'; } $out[]='<li>'.mdInline($m[1]).'</li>'; continue; }
        $flushL(); $para[]=$line;
    }
    if ($inCode) $out[]='<pre><code>'.e(implode("\n",$code)).'</code></pre>';
    $flushP(); $flushL();
    return implode("\n",$out);
}

