<?php
declare(strict_types=1);

if ($page === 'login' || $page === 'register') {
    $title = $page === 'login' ? 'ورود' : 'ثبت‌نام';
    $content = '<div class="auth-card">';
    if ($user) {
        $content .= '<h1>وارد شده‌اید</h1><a class="btn btn-primary" href="./">رفتن به خانه</a>';
    } elseif ($page === 'login') {
        $content .= '<div style="text-align:center;margin-bottom:8px">'.logo().'</div><h1>خوش برگشتی</h1><p class="sub">وارد حساب Ryu شو</p>';
        $loginNext = safeReturnTarget(requestString($_GET, 'next', './'));
        $content .= '<form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" tabindex="-1"><input type="hidden" name="action" value="login"><input type="hidden" name="next" value="'.e($loginNext).'">';
        $content .= '<div><label>شناسه کاربری</label><input name="username" autocomplete="username" maxlength="24" required></div>';
        $content .= '<div><label>رمز عبور</label><input type="password" name="password" autocomplete="current-password" required></div>';
        $content .= '<button class="btn btn-primary">ورود</button></form>';
        $content .= '<p class="auth-switch">حساب نداری؟ <a href="?page=register">ثبت‌نام کن</a></p>';
    } else {
        $content .= '<div style="text-align:center;margin-bottom:8px">'.logo().'</div><h1>به Ryu بپیوند</h1><p class="sub">فضایی برای نوشتن</p>';
        $content .= '<form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" tabindex="-1"><input type="hidden" name="action" value="register">';
        $content .= '<div><label>شناسه کاربری <span class="hint">۷ تا ۲۴ نویسه انگلیسی</span></label><input name="username" autocomplete="username" minlength="7" maxlength="24" pattern="[A-Za-z0-9_]{7,24}" placeholder="ryu_user" required></div>';
        $content .= '<div><label>نام نمایشی</label><input name="display_name" maxlength="40" placeholder="نام نمایشی"></div>';
        $content .= '<div><label>رمز عبور <span class="hint">حداقل ۱۰ نویسه</span></label><input type="password" name="password" autocomplete="new-password" minlength="10" required></div>';
        $content .= '<button class="btn btn-primary">ساخت حساب</button></form>';
        $content .= '<p class="auth-switch">قبلاً عضو شدی؟ <a href="?page=login">وارد شو</a></p>';
    }
    $content .= '</div>';
    authPage($title, $content, $flash);
}

if ($page === 'profile') {
    $usernameParam = trim(requestString($_GET, 'u'));
    if ($usernameParam !== '') {
        $q = $db->prepare('SELECT id,username,display_name,bio,avatar,cover,role,theme,font,language,verified,system_account,banned,private_account,profile_accent,profile_style,created_at FROM users WHERE username=?');
        $q->execute([$usernameParam]);
        $profile = $q->fetch();
        if (!$profile && ctype_digit($usernameParam)) {
            
            $q = $db->prepare('SELECT id,username,display_name,bio,avatar,cover,role,theme,font,language,verified,system_account,banned,private_account,profile_accent,profile_style,created_at FROM users WHERE id=?');
            $q->execute([(int)$usernameParam]);
            $profile = $q->fetch();
        }
    } else {
        $id = (int)($_GET['id'] ?? ($user['id'] ?? 0));
        $q = $db->prepare('SELECT id,username,display_name,bio,avatar,cover,role,theme,font,language,verified,system_account,banned,private_account,profile_accent,profile_style,created_at FROM users WHERE id=?');
        $q->execute([$id]);
        $profile = $q->fetch();
    }
    pageHeader('پروفایل', $user, $flash);
    if (!$profile) { http_response_code(404); echo '<div class="empty">حساب پیدا نشد.</div>'; pageFooter(); exit; }
    $id = (int)$profile['id'];
    $isOwner = $user && (int)$user['id'] === $id;
    $isBlockedByMe = false; $isBlockingMe = false;
    if ($user && !$isOwner) {
        $bq = $db->prepare('SELECT 1 FROM blocks WHERE blocker_id=? AND blocked_id=?'); $bq->execute([$user['id'],$id]); $isBlockedByMe = (bool)$bq->fetchColumn();
        $bq = $db->prepare('SELECT 1 FROM blocks WHERE blocker_id=? AND blocked_id=?'); $bq->execute([$id,$user['id']]); $isBlockingMe = (bool)$bq->fetchColumn();
    }
    $blocked = $isBlockedByMe || $isBlockingMe || (int)($profile['banned'] ?? 0) === 1;
    
    $canViewProfile = !$blocked;
    $canViewPosts = canViewUserContent($db,$user,$id);
    $countQ = $db->prepare('SELECT (SELECT COUNT(*) FROM follows WHERE followed_id=?) followers_count, (SELECT COUNT(*) FROM follows WHERE follower_id=?) following_count, (SELECT COUNT(*) FROM posts WHERE user_id=?) post_count');
    $countQ->execute([$id,$id,$id]);
    $profileCounts = $countQ->fetch() ?: ['followers_count'=>0,'following_count'=>0,'post_count'=>0];
    $followers = (int)$profileCounts['followers_count'];
    $following = (int)$profileCounts['following_count'];
    $ryustCount = (int)$profileCounts['post_count'];
    $coverUrl = coverUrl($profile['cover'] ?? null);
    $coverStyle = $coverUrl !== '' ? ' style="background-image:url(\''.e($coverUrl).'\');background-size:cover;background-position:center"' : '';
    $profileAccent = in_array((string)($profile['profile_accent'] ?? '#2196F3'), ['#2196F3','#8B5CF6','#16A085','#E08B34','#E05274'], true) ? (string)$profile['profile_accent'] : '#2196F3';
    $profileStyle = in_array((string)($profile['profile_style'] ?? 'classic'), ['classic','compact'], true) ? (string)$profile['profile_style'] : 'classic';
    echo '<section class="profile-card profile-style-'.e($profileStyle).'" style="--profile-accent:'.e($profileAccent).'"><div class="profile-cover"'.$coverStyle.'></div>';
    if ($user && !$isOwner && !$blocked) {
        echo '<details class="profile-overflow"><summary class="profile-overflow-trigger" aria-label="گزینه‌های پروفایل" title="گزینه‌های پروفایل">'.icon('more').'</summary><div class="profile-overflow-panel">';
        $isAdminProfile = (string)($profile['role'] ?? '') === 'admin';
        if (!$isAdminProfile && (int)($profile['system_account'] ?? 0) !== 1) {
            if ($isBlockedByMe) {
                echo '<form method="post" data-confirm="مسدودیت این حساب برداشته شود؟"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" tabindex="-1" autocomplete="off"><input type="hidden" name="action" value="unblock_user"><input type="hidden" name="target_id" value="'.$id.'"><button type="submit" class="profile-overflow-danger">'.icon('user-check').'<span>رفع مسدودیت</span></button></form>';
            } else {
                $blockLabel = $isBlockingMe ? 'مسدود کردن متقابل' : 'مسدود کردن';
                echo '<form method="post" data-confirm="این حساب مسدود شود؟"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" tabindex="-1" autocomplete="off"><input type="hidden" name="action" value="block_user"><input type="hidden" name="target_id" value="'.$id.'"><button type="submit" class="profile-overflow-danger">'.icon('ban').'<span>'.e($blockLabel).'</span></button></form>';
            }
        }
        if ((int)($profile['system_account'] ?? 0) !== 1) {
            echo '<form method="post" class="profile-report-form"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" tabindex="-1" autocomplete="off"><input type="hidden" name="action" value="report_user"><input type="hidden" name="target_id" value="'.$id.'"><label>گزارش این حساب</label><select name="reason" required><option value="spam">هرزنامه یا تبلیغات</option><option value="harassment">آزار یا توهین</option><option value="impersonation">جعل هویت</option><option value="inappropriate">محتوای نامناسب</option><option value="other">سایر موارد</option></select><textarea name="details" maxlength="500" rows="2" dir="auto" placeholder="توضیح تکمیلی (اختیاری)"></textarea><button type="submit" class="profile-overflow-danger">'.icon('flag').'<span>ارسال گزارش</span></button></form>';
        }
        echo '</div></details>';
    }
    if ($canViewProfile) {
        $connectionsVisible = $canViewPosts;
        $followersStat = $connectionsVisible ? '<a class="profile-stat" href="?page=connections&amp;id='.$id.'&amp;type=followers"><b>'.$followers.'</b><small>دنبال‌کننده</small></a>' : '<span class="profile-stat"><b>'.$followers.'</b><small>دنبال‌کننده</small></span>';
        $followingStat = $connectionsVisible ? '<a class="profile-stat" href="?page=connections&amp;id='.$id.'&amp;type=following"><b>'.$following.'</b><small>دنبال‌شونده</small></a>' : '<span class="profile-stat"><b>'.$following.'</b><small>دنبال‌شونده</small></span>';
        echo '<div class="profile-overview">'.avatarHtml($profile,104).'<div class="profile-stats">'.$followersStat.$followingStat.'<span class="profile-stat"><b>'.$ryustCount.'</b><small>Ryust</small></span></div></div>';
        echo '<div class="profile-details"><div class="profile-identity"><div class="profile-name-line"><h1>'.e($profile['display_name']).'</h1>'.verificationBadge($profile).'</div><div class="profile-handle">@'.e($profile['username']).'</div></div>';
        if ($isOwner) echo '<div class="profile-head-actions"><button type="button" class="btn btn-outline profile-share-btn" data-share-profile data-share-url="?page=profile&amp;u='.e(rawurlencode($profile['username'])).'">'.icon('share').' اشتراک</button><a class="btn btn-outline profile-edit-btn" href="?page=edit-profile">ویرایش</a></div>';
        else echo '<div class="profile-head-actions"><button type="button" class="btn btn-outline profile-share-btn" data-share-profile data-share-url="?page=profile&amp;u='.e(rawurlencode($profile['username'])).'">'.icon('share').' اشتراک‌گذاری</button></div>';
        echo '</div>';
        echo '<div class="profile-bio markdown" dir="auto">'.($profile['bio'] !== '' ? markdown($profile['bio']) : '<span class="bio-empty">هنوز بیویی نوشته نشده است.</span>').'</div>';
        $statusQ=$db->prepare('SELECT body,expires_at FROM user_status WHERE user_id=? AND expires_at>UTC_TIMESTAMP() LIMIT 1'); $statusQ->execute([$id]); $activeStatus=$statusQ->fetch();
        if ($activeStatus) echo '<div class="profile-user-status"><span class="status-pulse"></span><span dir="auto">'.e((string)$activeStatus['body']).'</span><small>وضعیت موقت</small></div>';
        echo '<div class="profile-joined">عضو از '.e(ryuDateTime((string)$profile['created_at'],'Y/m/d')).'</div>';
    } else {
        echo '<div class="private-profile-notice"><span class="private-lock">'.icon('lock').'</span><b>این پروفایل در دسترس نیست</b><small>امکان مشاهده این حساب وجود ندارد.</small></div>';
    }
    if ($user && !$isOwner && !$blocked) {
        echo '<div class="profile-controls">';
        
        if ((int)($profile['system_account'] ?? 0) !== 1 && canMessageUser($db,$user,$id)) echo '<a class="btn btn-outline" href="?page=messages&amp;with='.$id.'">'.icon('message').' پیام</a>';
        $q = $db->prepare('SELECT 1 FROM follows WHERE follower_id=? AND followed_id=?'); $q->execute([$user['id'],$id]); $isF = (bool)$q->fetchColumn();
        $q = $db->prepare('SELECT 1 FROM follow_requests WHERE requester_id=? AND target_id=?'); $q->execute([$user['id'],$id]); $isRequested = (bool)$q->fetchColumn();
        
        
        $isAdminProfile = (string)($profile['role'] ?? '') === 'admin';
        $showPendingRequest = $isRequested && !$isAdminProfile;
        $followLabel = $isF ? 'لغو دنبال‌کردن' : ($showPendingRequest ? 'لغو درخواست' : (((int)$profile['private_account']===1 && !$isAdminProfile) ? 'درخواست دنبال‌کردن' : 'دنبال کردن'));
        echo '<form class="profile-follow-form" method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" tabindex="-1" autocomplete="off"><input type="hidden" name="action" value="follow"><input type="hidden" name="target_id" value="'.$id.'"><button class="btn '.(($isF || $showPendingRequest)?'btn-outline':'btn-primary').'" type="submit">'.$followLabel.'</button></form>';
        if ($isF) {
            $mutedQ=$db->prepare('SELECT 1 FROM push_notification_mutes WHERE user_id=? AND muted_user_id=? LIMIT 1');
            $mutedQ->execute([(int)$user['id'],$id]); $isPushMuted=(bool)$mutedQ->fetchColumn();
            echo '<form class="profile-push-mute-form" method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" tabindex="-1" autocomplete="off"><input type="hidden" name="action" value="toggle_push_mute"><input type="hidden" name="target_id" value="'.$id.'"><button class="btn btn-outline" type="submit">'.icon('bell').'<span>'.($isPushMuted?'روشن‌کردن اعلان‌های دستگاه':'خاموش‌کردن اعلان‌های دستگاه').'</span></button></form>';
        }
        echo '</div>';
    }
    if ($isOwner && (int)($profile['private_account'] ?? 0) === 1) {
        $q = $db->prepare('SELECT COUNT(*) FROM follow_requests WHERE target_id=?'); $q->execute([$id]); $pendingRequests = (int)$q->fetchColumn();
        if ($pendingRequests > 0) echo '<div class="profile-request-link"><a href="?page=requests">'.icon('users').' '.$pendingRequests.' درخواست دنبال‌کردن</a></div>';
    }
    echo '</section>';
    if ($canViewPosts) {
        echo '<div class="profile-tabs"><span class="active">Ryustها</span></div>';
        $q = $db->prepare('SELECT p.*,u.username,u.display_name,u.avatar,u.role,u.verified,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) like_count,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) comment_count'.postStateSql($user).' FROM posts p JOIN users u ON u.id=p.user_id WHERE p.user_id=? ORDER BY p.id DESC LIMIT 50');
        $q->execute([$id]);
        $posts = $q->fetchAll();
        if (!$posts) echo '<div class="empty">هنوز نوشته‌ای نیست.</div>';
        registerPostViews($db,$user,$posts);
        preparePostExtras($db,$posts);
        foreach ($posts as $p) renderPost($p, $user);
    } elseif (!$blocked) {
        echo '<div class="private-profile-notice private-feed-notice"><span class="private-lock">'.icon('lock').'</span><b>این حساب خصوصی است</b><small>Ryustها فقط برای دنبال‌کنندگان تأییدشده نمایش داده می‌شوند.</small>'.((!$user) ? '<a class="btn btn-outline" href="?page=login&amp;next='.e(rawurlencode('?page=profile&u='.$profile['username'])).'">ورود برای دنبال‌کردن</a>' : '').'</div>';
    }
    pageFooter();
    exit;
}

if ($page === 'connections') {
    $id = (int)($_GET['id'] ?? 0);
    $type = requestString($_GET, 'type', 'followers');
    if (!in_array($type,['followers','following'],true)) $type = 'followers';
    $q = $db->prepare('SELECT id,username,display_name,avatar,role,verified,private_account FROM users WHERE id=?');
    $q->execute([$id]); $target = $q->fetch();
    pageHeader($type==='followers'?'دنبال‌کنندگان':'دنبال‌شوندگان',$user,$flash);
    if (!$target || !canViewUserContent($db,$user,$id)) {
        echo '<div class="empty">این فهرست در دسترس نیست.</div>';
    } else {
        $isFollowers = $type === 'followers';
        echo '<div class="connections-page"><div class="connections-head"><a href="'.e(profileHref($target)).'">'.icon('arrow-left').'</a><div><h1>'.($isFollowers?'دنبال‌کنندگان':'دنبال‌شوندگان').'</h1><small class="connections-handle">@'.e($target['username']).'</small></div></div><div class="connections-tabs"><a class="'.($isFollowers?'active':'').'" href="?page=connections&amp;id='.$id.'&amp;type=followers">دنبال‌کنندگان</a><a class="'.(!$isFollowers?'active':'').'" href="?page=connections&amp;id='.$id.'&amp;type=following">دنبال‌شوندگان</a></div><div class="people-list">';
        $connectionPage = max(1,min(100000,(int)($_GET['p'] ?? 1)));
        $connectionPageSize = 40;
        $countSql = $isFollowers ? 'SELECT COUNT(*) FROM follows WHERE followed_id=?' : 'SELECT COUNT(*) FROM follows WHERE follower_id=?';
        $countQ = $db->prepare($countSql); $countQ->execute([$id]);
        $connectionTotal = (int)$countQ->fetchColumn();
        $connectionPages = max(1,(int)ceil($connectionTotal/$connectionPageSize));
        $connectionPage = min($connectionPage,$connectionPages);
        $offset = ($connectionPage-1)*$connectionPageSize;
        if ($isFollowers) {
            $q = $db->prepare('SELECT u.id,u.username,u.display_name,u.avatar,u.role,u.verified,u.bio FROM follows f JOIN users u ON u.id=f.follower_id WHERE f.followed_id=? ORDER BY f.created_at DESC LIMIT ? OFFSET ?');
        } else {
            $q = $db->prepare('SELECT u.id,u.username,u.display_name,u.avatar,u.role,u.verified,u.bio FROM follows f JOIN users u ON u.id=f.followed_id WHERE f.follower_id=? ORDER BY f.created_at DESC LIMIT ? OFFSET ?');
        }
        $q->execute([$id,$connectionPageSize,$offset]); $people = $q->fetchAll(); $shown = 0;
        foreach ($people as $person) {
            if ($user && isBlockedBetween($db,(int)$user['id'],(int)$person['id'])) continue;
            $shown++;
            $personBio = trim((string)($person['bio'] ?? ''));
            $personBioHtml = $personBio !== '' ? '<span class="person-row-bio">'.e(mb_strimwidth($personBio,0,84,'…','UTF-8')).'</span>' : '';
            echo '<a class="person-row" href="'.e(profileHref($person)).'">'.avatarHtml($person,46).'<span class="person-row-copy"><b>'.e($person['display_name']).verificationBadge($person).'</b><small>@'.e($person['username']).'</small>'.$personBioHtml.'</span>'.icon('chevron-left').'</a>';
        }
        if ($shown===0) echo '<div class="empty">هنوز موردی برای نمایش نیست.</div>';
        if ($connectionPages>1) {
            echo '<nav class="connections-pagination" aria-label="صفحه‌های فهرست">';
            if ($connectionPage>1) echo '<a href="?page=connections&amp;id='.$id.'&amp;type='.$type.'&amp;p='.($connectionPage-1).'">'.icon('arrow-left').' قبلی</a>';
            echo '<span>'.$connectionPage.' / '.$connectionPages.'</span>';
            if ($connectionPage<$connectionPages) echo '<a href="?page=connections&amp;id='.$id.'&amp;type='.$type.'&amp;p='.($connectionPage+1).'">بعدی '.icon('chevron-left').'</a>';
            echo '</nav>';
        }
        echo '</div></div>';
    }
    pageFooter(); exit;
}

if ($page === 'requests') {
    requireLogin($user);
    if ((int)($user['private_account'] ?? 0) !== 1) redirect('?page=settings');
    pageHeader('درخواست‌های دنبال‌کردن',$user,$flash);
    echo '<div class="connections-page"><div class="connections-head"><div><h1>درخواست‌های دنبال‌کردن</h1><small>درخواست‌های حساب خصوصی</small></div></div><div class="people-list">';
    $q = $db->prepare('SELECT r.id request_id,r.created_at,u.id,u.username,u.display_name,u.avatar,u.role,u.verified FROM follow_requests r JOIN users u ON u.id=r.requester_id WHERE r.target_id=? ORDER BY r.created_at DESC LIMIT 100');
    $q->execute([$user['id']]); $requests = $q->fetchAll();
    foreach ($requests as $person) {
        if (isBlockedBetween($db,(int)$user['id'],(int)$person['id'])) continue;
        echo '<div class="person-row request-row">'.avatarHtml($person,46).'<a class="person-row-copy" href="'.e(profileHref($person)).'"><b>'.e($person['display_name']).verificationBadge($person).'</b><small>@'.e($person['username']).'</small></a><div class="request-actions">';
        foreach (['accept'=>'پذیرفتن','decline'=>'رد'] as $decision=>$label) echo '<form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="follow_request_decide"><input type="hidden" name="request_id" value="'.(int)$person['request_id'].'"><input type="hidden" name="decision" value="'.$decision.'"><button class="'.($decision==='accept'?'btn btn-primary':'btn btn-outline').'">'.$label.'</button></form>';
        echo '</div></div>';
    }
    if (!$requests) echo '<div class="empty">درخواست تازه‌ای نداری.</div>';
    echo '</div></div>';
    pageFooter(); exit;
}

if ($page === 'edit-profile') {
    requireLogin($user);
    pageHeader('ویرایش پروفایل', $user, $flash);
    echo '<div class="card" style="padding:20px"><h1>ویرایش پروفایل</h1><form method="post" enctype="multipart/form-data"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="profile">';
    echo '<div style="display:flex;align-items:center;gap:12px;margin-bottom:12px">'.avatarHtml($user,70).'<div><b>تصویر پروفایل</b><div style="font-size:12px;color:var(--muted)">JPG / PNG / WebP · حداکثر ۳ مگ</div></div></div>';
    echo '<label>تصویر جدید</label><input type="file" name="avatar" accept="image/jpeg,image/png,image/webp"><br><br>';
    echo '<label>کاور</label><input type="file" name="cover" accept="image/jpeg,image/png,image/webp"><br><br>';
    echo '<label>نام نمایشی</label><input name="display_name" maxlength="40" value="'.e($user['display_name']).'" required style="width:100%;padding:12px;border:1px solid var(--border);border-radius:10px;margin-bottom:12px">';
    echo '<label>بیوگرافی</label><div class="bio-markdown-hint">پشتیبانی: **بولد**، *ایتالیک*، ~~خط‌خورده~~، # تیتر، فهرست و [لینک](https://example.com)</div><textarea name="bio" dir="auto" maxlength="280" rows="5" style="width:100%;padding:12px;border:1px solid var(--border);border-radius:10px">'.e($user['bio']).'</textarea><br><br>';
    echo '<button class="btn btn-primary">ذخیره</button></form></div>';
    
    $statusQ=$db->prepare('SELECT body,expires_at FROM user_status WHERE user_id=? AND expires_at>UTC_TIMESTAMP() LIMIT 1'); $statusQ->execute([(int)$user['id']]); $currentStatus=$statusQ->fetch();
    echo '<section class="card extra-settings-card profile-edit-extra" id="status-settings"><h2>وضعیت موقت</h2><p>وضعیت پروفایلت پس از مدت انتخابی خودکار ناپدید می‌شود؛ حداقل ۱۰ دقیقه و حداکثر ۲۴ ساعت.</p><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="save_status"><label>متن وضعیت</label><input name="status_body" maxlength="120" value="'.e((string)($currentStatus['body'] ?? '')).'" placeholder="مثلاً: مشغول طراحی هستم" dir="auto"><label>مدت نمایش (دقیقه)</label><input type="number" name="status_minutes" min="10" max="1440" value="30" required><button class="btn btn-primary" type="submit">ذخیره وضعیت</button></form>';
    if ($currentStatus) echo '<form method="post" class="inline-small-form"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="save_status"><input type="hidden" name="status_body" value=""><input type="hidden" name="status_minutes" value="30"><button class="btn btn-outline" type="submit">حذف وضعیت فعلی</button></form>';
    echo '</section>';
    $accentChoices=['#2196F3'=>'آبی','#8B5CF6'=>'بنفش','#16A085'=>'سبزآبی','#E08B34'=>'نارنجی','#E05274'=>'صورتی'];
    $selectedAccent=in_array((string)($user['profile_accent'] ?? ''),array_keys($accentChoices),true)?(string)$user['profile_accent']:'#2196F3';
    $selectedStyle=in_array((string)($user['profile_style'] ?? 'classic'),['classic','compact'],true)?(string)$user['profile_style']:'classic';
    echo '<section class="card extra-settings-card profile-edit-extra" id="profile-customization"><h2>شخصی‌سازی پروفایل</h2><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="save_profile_customization"><label>رنگ تأکیدی پروفایل</label><div class="profile-accent-options">';
    foreach($accentChoices as $color=>$label) echo '<label><input type="radio" name="profile_accent" value="'.e($color).'"'.($selectedAccent===$color?' checked':'').'><span style="--swatch:'.e($color).'">'.e($label).'</span></label>';
    echo '</div><label>چیدمان پروفایل</label><select name="profile_style"><option value="classic"'.($selectedStyle==='classic'?' selected':'').'>استاندارد</option><option value="compact"'.($selectedStyle==='compact'?' selected':'').'>فشرده</option></select><button class="btn btn-primary" type="submit">ذخیره ظاهر پروفایل</button></form></section>';
    pageFooter();
    exit;
}

if ($page === 'settings') {
    requireLogin($user);
    pageHeader('تنظیمات برنامه', $user, $flash);
    $savedTheme = in_array($user['theme'] ?? 'light', ['light','dark'], true) ? $user['theme'] : 'light';
    $savedFont = normalizeRyuFont((string)($user['font'] ?? 'system'));
    echo '<div class="page-intro"><h1>تنظیمات برنامه</h1></div>';
    echo '<div class="settings-layout"><form class="card settings-form" method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="save_settings">';
    $savedLanguage = in_array($user['language'] ?? '', ['fa','en'], true) ? $user['language'] : deviceLanguage();
    echo '<section class="settings-section language-settings"><div class="settings-section-title"><span class="settings-icon">'.icon('users').'</span><div><h2>زبان برنامه</h2></div></div><div class="language-options"><label class="language-option"><input type="radio" name="language" value="fa"'.($savedLanguage==='fa'?' checked':'').'><span>فارسی</span></label><label class="language-option"><input type="radio" name="language" value="en"'.($savedLanguage==='en'?' checked':'').'><span>English</span></label></div></section><div class="settings-divider"></div>';
    echo '<section class="settings-section"><div class="settings-section-title"><span class="settings-icon">'.icon('palette').'</span><div><h2>پوسته و رنگ‌بندی</h2></div></div><div class="theme-options">';
    echo '<label class="theme-option"><input type="radio" name="theme" value="light"'.($savedTheme==='light'?' checked':'').'><span class="theme-swatch light-swatch"><i></i><i></i><i></i></span><b>روشن</b><small>ساده و روشن</small></label>';
    echo '<label class="theme-option"><input type="radio" name="theme" value="dark"'.($savedTheme==='dark'?' checked':'').'><span class="theme-swatch dark-swatch"><i></i><i></i><i></i></span><b>تاریک</b><small>مناسب محیط کم‌نور</small></label>';
    echo '</div></section><div class="settings-divider"></div>';
    $fontLabels = ['system'=>'پیش‌فرض دستگاه','iransans'=>'IRANSans','tanha'=>'Tanha','vazirmatn'=>'Vazirmatn'];
    echo '<section class="settings-section"><div class="settings-section-title"><span class="settings-icon">'.icon('font').'</span><div><h2>فونت رابط کاربری</h2></div></div><input type="hidden" id="font-choice" name="font" value="'.e($savedFont).'"><button type="button" class="font-picker-trigger" data-font-open aria-haspopup="dialog" aria-controls="font-dialog"><span class="font-picker-label" id="font-choice-label">'.e($fontLabels[$savedFont]).'</span>'.icon('chevron-down').'</button><div class="font-dialog-backdrop" id="font-dialog-backdrop" hidden></div><section class="font-dialog" id="font-dialog" role="dialog" aria-modal="true" aria-labelledby="font-dialog-title" hidden><div class="font-dialog-head"><h3 id="font-dialog-title">انتخاب فونت</h3><button type="button" data-font-close aria-label="بستن">'.icon('close').'</button></div><div class="font-dialog-options">';
    $fontPreviewFamilies = ['system'=>'var(--font)','iransans'=>'IRANSans','tanha'=>'Tanha','vazirmatn'=>'Vazirmatn'];
    foreach ($fontLabels as $fontValue=>$fontLabel) echo '<button type="button" class="font-choice-option'.($savedFont===$fontValue?' selected':'').'" data-font-value="'.e($fontValue).'" aria-pressed="'.($savedFont===$fontValue?'true':'false').'" style="font-family:'.e($fontPreviewFamilies[$fontValue]).'"><span><b>'.e($fontLabel).'</b><small>نمونه متن فارسی Ryu</small></span>'.($savedFont===$fontValue?'<span class="font-choice-check">✓</span>':'').'</button>';
    echo '</div></section></section>';
    echo '<div class="settings-preview"><span class="preview-label">پیش‌نمایش</span><div class="preview-post"><span class="preview-avatar">R</span><div><b>یک فضای دلنشین برای نوشتن</b><p>این نمونه، ظاهر فونت و پوسته انتخابی را نشان می‌دهد.</p></div></div></div>';
    echo '<div class="settings-actions"><button class="btn btn-primary" type="submit">ذخیره تنظیمات</button></div></form>';
    if ((string)($user['role'] ?? '') === 'admin') {
        echo '<section class="card privacy-settings-card"><div class="settings-section-title"><span class="settings-icon">'.icon('lock').'</span><div><h2>حریم خصوصی حساب</h2></div></div><p>حساب مدیر عمومی است تا همهٔ اعضا بتوانند آن را دنبال کنند و پیام بفرستند.</p></section>';
    } else {
        echo '<section class="card privacy-settings-card"><div class="settings-section-title"><span class="settings-icon">'.icon('lock').'</span><div><h2>حریم خصوصی حساب</h2></div></div><p>در حالت خصوصی، نوشته‌ها فقط برای دنبال‌کنندگان تأییدشده نمایش داده می‌شوند.</p><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="save_privacy"><label class="privacy-toggle-row"><input type="checkbox" name="private_account" value="1"'.(((int)($user['private_account'] ?? 0)===1)?' checked':'').'><span><b>حساب خصوصی</b><small>درخواست‌های دنبال‌کردن باید تأیید شوند.</small></span></label><button class="btn btn-outline" type="submit">ذخیره حریم خصوصی</button></form></section>';
    }
    $pushSupported = ryuPushRuntimeReady() && !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off' && !empty($GLOBALS['ryu_push_public_key']);
    $pushEnabledCurrent = (int)($user['push_enabled'] ?? 1) === 1;
    echo '<section class="card push-settings-card" id="push-notifications"><div class="settings-section-title"><span class="settings-icon">'.icon('bell').'</span><div><h2>اعلان‌های دستگاه</h2><small>تنظیم اعلان‌هایی که خارج از خود سایت نمایش داده می‌شوند.</small></div></div>';
    echo '<p class="push-settings-note">خاموش‌کردن این گزینه فقط اعلان‌های مرورگر را متوقف می‌کند؛ اعلان‌های داخل Ryu همچنان در صفحهٔ اعلان‌ها ثبت و نمایش داده می‌شوند.</p>';
    if ($pushSupported) {
        echo '<form method="post" class="push-preference-form"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" tabindex="-1" autocomplete="off"><input type="hidden" name="action" value="save_push_preference"><label class="privacy-toggle-row"><input type="checkbox" name="push_enabled" value="1"'.($pushEnabledCurrent?' checked':'').'><span><b>ارسال اعلان‌های دستگاه فعال باشد</b><small>پیام‌ها، دنبال‌کردن‌ها و تعامل‌های تازه را به‌صورت Push دریافت کن.</small></span></label><div class="push-settings-actions"><button class="btn btn-outline" type="submit">ذخیره تنظیم اعلان</button><button class="btn btn-primary" type="button" data-push-request>فعال‌سازی مجوز مرورگر</button></div><small class="push-browser-status" data-push-status role="status" aria-live="polite">وضعیت مجوز مرورگر پس از بررسی نمایش داده می‌شود.</small></form>';
    } else {
        echo '<p class="push-settings-unavailable">ارسال اعلان دستگاه در این سرور آماده نیست. برای آن به HTTPS، PHP 8.1 یا بالاتر و افزونه‌های OpenSSL و cURL نیاز است.</p>';
    }
    echo '</section>';
    
    
    $linkedIds=[(int)$user['id']];
    $linkedSettingsTarget=linkedAccountId($db,(int)$user['id']);
    if($linkedSettingsTarget>0) $linkedIds[]=$linkedSettingsTarget;
    $linkedUsers=[];
    if($linkedIds){$marks=implode(',',array_fill(0,count($linkedIds),'?'));$lq=$db->prepare('SELECT id,username,display_name,avatar,banned FROM users WHERE id IN ('.$marks.')');$lq->execute($linkedIds);$linkedUsers=$lq->fetchAll();}
    $linkedIds=array_values(array_unique(array_map(static fn($row)=>(int)$row['id'],$linkedUsers)));
    if(!in_array((int)$user['id'],$linkedIds,true)) $linkedIds[]=(int)$user['id'];
    $_SESSION['linked_accounts']=$linkedIds;
    echo '<section class="card extra-settings-card" id="accounts"><h2>حساب‌های متصل</h2><p>حداکثر دو حساب می‌توانند به یکدیگر متصل باشند. برای اتصال، جابه‌جایی و جداسازی، رمز حساب مربوط دوباره بررسی می‌شود؛ هیچ رمزی ذخیره نمی‌شود.</p><div class="linked-account-list">';
    foreach($linkedUsers as $linkedUser){$isCurrent=(int)$linkedUser['id']===(int)$user['id'];echo '<div class="linked-account-row">'.avatarHtml($linkedUser,40).'<span><b>'.e($linkedUser['display_name']).'</b><small>@'.e($linkedUser['username']).($isCurrent?' · حساب فعلی':'').(((int)($linkedUser['banned'] ?? 0)===1)?' · مسدود':'').'</small></span>';
        if(!$isCurrent){echo '<form method="post" class="account-switch-form"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="account_switch"><input type="hidden" name="target_account_id" value="'.(int)$linkedUser['id'].'"><input type="password" name="account_password" placeholder="رمز حساب مقصد" autocomplete="new-password" data-lpignore="true" data-1p-ignore="true" required><button class="btn btn-primary" type="submit">تغییر حساب</button></form><form method="post" class="account-remove-form" data-confirm="حساب متصل از این جفت جدا شود؟"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="account_remove"><input type="hidden" name="target_account_id" value="'.(int)$linkedUser['id'].'"><input type="password" name="account_password" placeholder="رمز حساب فعلی برای جداسازی" autocomplete="current-password" required><button class="btn btn-outline" type="submit">جدا کردن</button></form>';}
        echo '</div>';}
    echo '</div>';
    if(count($linkedIds)<2) echo '<form method="post" class="account-add-form"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="hidden" name="action" value="account_add"><h3>افزودن حساب دوم</h3><label>رمز حساب فعلی</label><input type="password" name="current_password" autocomplete="current-password" required><label>شناسه حساب دوم</label><input name="account_username" maxlength="24" autocomplete="username" required><label>رمز عبور حساب دوم</label><input type="password" name="account_password" autocomplete="current-password" required><button class="btn btn-primary" type="submit">اتصال حساب</button></form>';
    echo '</section>';
    echo '<aside class="card settings-side"><span class="settings-side-mark">'.icon('user').'</span><h2>تنظیمات پروفایل</h2><p>نام نمایشی، تصویر، کاور و توضیحات حساب از این بخش جدا مدیریت می‌شوند.</p><a class="btn btn-outline" href="?page=edit-profile">ویرایش پروفایل</a><div class="settings-side-note">برای تغییر نام، تصویر، وضعیت و ظاهر پروفایل از ویرایش پروفایل استفاده کن.</div></aside></div>';
    pageFooter();
    exit;
}

if ($page === 'drafts') {
    requireLogin($user);
    $draftQuery = $db->prepare('SELECT id,body,created_at,updated_at FROM post_drafts WHERE user_id=? ORDER BY updated_at DESC,id DESC LIMIT 10');
    $draftQuery->execute([(int)$user['id']]);
    $drafts = $draftQuery->fetchAll();
    pageHeader('پیش‌نویس‌ها',$user,$flash);
    echo '<section class="drafts-page"><div class="heading"><div><h1>پیش‌نویس‌ها</h1><p class="drafts-subtitle">نوشته‌هایت خودکار ذخیره می‌شوند و بعداً می‌توانی ادامه‌شان بدهی.</p></div><span class="drafts-count">'.count($drafts).'/10</span></div>';
    if (!$drafts) {
        echo '<div class="empty drafts-empty"><span>'.icon('file-text').'</span><b>هنوز پیش‌نویسی نداری</b><p>یک Ryux بنویس؛ حتی اگر منتشرش نکنی، اینجا نگه داشته می‌شود.</p><button class="btn btn-primary" type="button" data-open-composer>نوشتن Ryux</button></div>';
    } else {
        echo '<div class="drafts-list">';
        foreach ($drafts as $draft) {
            $did = (int)$draft['id'];
            $body = (string)$draft['body'];
            echo '<article class="draft-card"><div class="draft-card-head"><span>'.icon('file-text').' پیش‌نویس</span><time>'.e(ryuDateTime((string)$draft['updated_at'],'Y/m/d H:i')).'</time></div>';
            echo '<p class="draft-preview" dir="auto">'.nl2br(e($body)).'</p>';
            echo '<div class="draft-card-actions"><button type="button" class="btn btn-primary" data-open-draft data-draft-id="'.$did.'" data-draft-body="'.e($body).'">ادامه نوشتن</button>';
            echo '<form method="post" data-confirm="این پیش‌نویس حذف شود؟"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" autocomplete="off"><input type="hidden" name="action" value="draft_delete"><input type="hidden" name="draft_id" value="'.$did.'"><button type="submit" class="btn btn-outline draft-delete">حذف</button></form></div></article>';
        }
        echo '</div>';
    }
    echo '</section>';
    pageFooter(); exit;
}

if ($page === 'series') {
    $seriesId=(int)($_GET['id'] ?? 0);
    $sq=$db->prepare('SELECT s.id,s.user_id,s.title,s.created_at,u.username,u.display_name,u.avatar,u.role,u.verified FROM ryux_series s JOIN users u ON u.id=s.user_id WHERE s.id=? LIMIT 1');
    $sq->execute([$seriesId]); $series=$sq->fetch();
    pageHeader('زنجیرهٔ Ryux',$user,$flash);
    if(!$series || !canViewUserContent($db,$user,(int)$series['user_id'])) echo '<div class="empty">این زنجیره در دسترس نیست.</div>';
    else {
        echo '<section class="series-page"><div class="series-page-heading"><h1>'.e((string)$series['title']).'</h1><small>زنجیرهٔ Ryux · @'.e((string)$series['username']).'</small></div>';
        $pq=$db->prepare('SELECT p.*,u.username,u.display_name,u.avatar,u.role,u.verified,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) like_count,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) comment_count'.postStateSql($user).' FROM ryux_series_items i JOIN posts p ON p.id=i.post_id JOIN users u ON u.id=p.user_id WHERE i.series_id=? ORDER BY i.position ASC');
        $pq->execute([$seriesId]); $seriesPosts=$pq->fetchAll(); registerPostViews($db,$user,$seriesPosts); preparePostExtras($db,$seriesPosts); foreach($seriesPosts as $sp) renderPost($sp,$user);
        echo '</section>';
    }
    pageFooter(); exit;
}

if ($page === 'activity') {
    requireLogin($user);
    $q=$db->prepare('SELECT id,activity_type,target_id,created_at FROM user_activity WHERE user_id=? ORDER BY id DESC LIMIT 100');
    $q->execute([(int)$user['id']]); $activities=$q->fetchAll();
    pageHeader('تاریخچه فعالیت',$user,$flash);
    echo '<section class="activity-page"><div class="page-intro"><h1>تاریخچهٔ فعالیت</h1><p>فعالیت‌های اخیر حساب خودت را اینجا می‌بینی؛ این فهرست برای دیگران قابل مشاهده نیست.</p></div><div class="activity-list">';
    foreach($activities as $activity){$type=(string)$activity['activity_type'];$target=(int)($activity['target_id'] ?? 0);$label='فعالیت جدید';$href='?page=settings';
        if(in_array($type,['post','like','comment','reply','save','poll_vote'],true)&&$target>0){$label=['post'=>'یک Ryux منتشر کردی','like'=>'یک Ryux را پسندیدی','comment'=>'برای یک Ryux دیدگاه گذاشتی','reply'=>'به یک دیدگاه پاسخ دادی','save'=>'یک Ryux را ذخیره کردی','poll_vote'=>'در یک نظرسنجی رأی دادی'][$type];$href='?page=post&id='.$target;}
        elseif($type==='follow'&&$target>0){$tq=$db->prepare('SELECT username FROM users WHERE id=? LIMIT 1');$tq->execute([$target]);$tu=(string)$tq->fetchColumn();$label='یک حساب را دنبال کردی'.($tu!==''?' · @'.$tu:'');$href='?page=profile&u='.rawurlencode($tu);}
        echo '<a class="activity-row" href="'.e($href).'"><span class="activity-mark">'.icon($type==='follow'?'users':($type==='like'?'heart':($type==='poll_vote'?'check-circle':'file-text'))).'</span><span><b>'.e($label).'</b><small>'.e(ryuDateTime((string)$activity['created_at'],'Y/m/d H:i')).'</small></span>'.icon('chevron-left').'</a>';
    }
    if(!$activities) echo '<div class="empty">هنوز فعالیتی ثبت نشده است.</div>';
    echo '</div></section>'; pageFooter(); exit;
}

if ($page === 'notifications') {
    requireLogin($user);
    
    $db->prepare('UPDATE notifications SET is_read=1 WHERE user_id=? AND is_read=0')->execute([(int)$user['id']]);
    $q = $db->prepare('SELECT n.id,n.type,n.post_id,n.comment_id,n.created_at,a.id actor_id,a.username,a.display_name,a.avatar,a.role,a.verified '
        .'FROM notifications n JOIN users a ON a.id=n.actor_id '
        .'WHERE n.user_id=? AND a.banned=0 '
        .'AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=n.user_id AND b.blocked_id=n.actor_id) OR (b.blocker_id=n.actor_id AND b.blocked_id=n.user_id)) '
        .'ORDER BY n.id DESC LIMIT 100');
    $q->execute([(int)$user['id']]);
    $items = $q->fetchAll();
    pageHeader('اعلان‌ها',$user,$flash);
    echo '<section class="notifications-page"><div class="notifications-heading"><div><h1>اعلان‌ها</h1><p>اتفاق‌های تازه در Ryu</p></div><span class="notifications-heading-icon">'.icon('bell').'</span></div>';
    if (!$items) {
        echo '<div class="notifications-empty"><span>'.icon('bell').'</span><b>فعلاً اعلانی نداری</b><small>لایک‌ها، دیدگاه‌ها، پاسخ‌ها، دنبال‌کنندگان و منشن‌ها اینجا نمایش داده می‌شوند.</small></div>';
    } else {
        echo '<div class="notifications-list">';
        foreach ($items as $item) {
            $actor = '@'.(string)$item['username'];
            switch ((string)$item['type']) {
                case 'comment': $message = 'روی Ryust تو دیدگاه گذاشت.'; break;
                case 'reply': $message = 'به دیدگاهت پاسخ داد.'; break;
                case 'comment_like': $message = 'دیدگاهت را پسندید.'; break;
                case 'follow': $message = 'دنبالت کرد.'; break;
                case 'follow_request': $message = 'درخواست دنبال‌کردنت را فرستاد.'; break;
                case 'follow_accepted': $message = 'درخواست دنبال‌کردنت پذیرفته شد.'; break;
                case 'like': $message = 'Ryust تو را پسندید.'; break;
                case 'mention': $message = 'در یک Ryust یا دیدگاه منشن‌ات کرد.'; break;
                case 'followed_post': $message = 'یک Ryux تازه منتشر کرد.'; break;
                case 'message': $message = 'یک پیام تازه برایت فرستاد.'; break;
                default: $message = 'یک فعالیت تازه انجام داد.'; break;
            }
            $target = (string)$item['type'] === 'message'
                ? '?page=messages&with='.(int)$item['actor_id']
                : ((int)($item['post_id'] ?? 0) > 0
                    ? '?page=post&id='.(int)$item['post_id']
                    : '?page=profile&id='.(int)$item['actor_id']);
            if ((int)($item['comment_id'] ?? 0) > 0 && (int)($item['post_id'] ?? 0) > 0) $target .= '#comment-'.(int)$item['comment_id'];
            echo '<a class="notification-row" href="'.e($target).'">'.avatarHtml($item,48).'<span class="notification-copy"><span><b class="notification-actor">'.e($actor).'</b> '.e($message).'</span><small>'.e(ryuDateTime((string)$item['created_at'],'Y/m/d H:i')).'</small></span><span class="notification-open">'.icon('chevron-left').'</span></a>';
        }
        echo '</div>';
    }
    echo '</section>';
    pageFooter(); exit;
}

if ($page === 'admin') {
    if (!$user || $user['role'] !== 'admin') ryuServiceError(403);
    require RYU_ROOT.'/admin-view.php';
    exit;
}

if ($page === 'post') {
    $pid = (int)($_GET['id'] ?? 0);
    $q = $db->prepare('SELECT p.*,u.username,u.display_name,u.avatar,u.role,u.verified,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) like_count,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) comment_count'.postStateSql($user).' FROM posts p JOIN users u ON u.id=p.user_id WHERE p.id=?');
    $q->execute([$pid]); $post = $q->fetch();
    pageHeader('گفت‌وگو', $user, $flash);
    if (!$post) { http_response_code(404); echo '<div class="empty">نوشته پیدا نشد.</div>'; }
    elseif (!canViewUserContent($db,$user,(int)$post['user_id'])) { echo '<div class="empty private-post-empty">'.icon('lock').'<b>این نوشته در دسترس نیست.</b></div>'; }
    else {
        preparePostExtras($db,[$post]);
        renderPost($post, $user);
        $viewerId = (int)($user['id'] ?? 0);
        $commentSql = 'SELECT c.*,u.id author_id,u.username,u.display_name,u.avatar,u.role,u.verified, '
            .'(SELECT COUNT(*) FROM comment_likes cl WHERE cl.comment_id=c.id) comment_like_count, '
            .'EXISTS(SELECT 1 FROM comment_likes clv WHERE clv.comment_id=c.id AND clv.user_id='.$viewerId.') viewer_comment_liked '
            .'FROM comments c JOIN users u ON u.id=c.user_id WHERE c.post_id=? AND u.banned=0 '
            .'AND (u.id=? OR u.private_account=0 OR EXISTS(SELECT 1 FROM follows vf WHERE vf.follower_id=? AND vf.followed_id=u.id)) '
            .'AND (?=0 OR NOT EXISTS(SELECT 1 FROM blocks vb WHERE (vb.blocker_id=? AND vb.blocked_id=u.id) OR (vb.blocker_id=u.id AND vb.blocked_id=?))) '
            .'ORDER BY c.id DESC LIMIT 200';
        $q = $db->prepare($commentSql);
        $q->execute([$pid,$viewerId,$viewerId,$viewerId,$viewerId,$viewerId]);
        $visibleComments = array_reverse($q->fetchAll());
        $commentsById = [];
        foreach ($visibleComments as $commentRow) $commentsById[(int)$commentRow['id']] = $commentRow;
        $commentChildren = []; $commentRoots = [];
        foreach ($visibleComments as $commentRow) {
            $parentKey = (int)($commentRow['parent_id'] ?? 0);
            if ($parentKey > 0 && isset($commentsById[$parentKey])) $commentChildren[$parentKey][] = $commentRow;
            else $commentRoots[] = $commentRow;
        }
        $replyTarget = null;
        $replyToId = max(0,(int)($_GET['reply_to'] ?? 0));
        if ($user && $replyToId > 0 && isset($commentsById[$replyToId])) $replyTarget = $commentsById[$replyToId];
        echo '<section class="comment-thread comment-page" id="comments"><div class="conversation-heading"><div><h2>گفت‌وگو <span>· '.count($visibleComments).'</span></h2><p>دیدگاه‌ها و گفتگوهای این Ryust</p></div><span class="conversation-heading-icon">'.icon('message').'</span></div><div class="comment-list">';
        $renderCommentTree = function(array $items, int $depth = 0) use (&$renderCommentTree,$commentChildren,$pid,$user): void {
            foreach ($items as $c) {
                $cid = (int)$c['id'];
                echo '<article class="comment-item" id="comment-'.$cid.'" data-depth="'.min(4,$depth).'">'.avatarHtml($c,52).'<div class="comment-main"><div class="comment-author-line"><a class="comment-author-name" href="'.e(profileHref($c)).'"><b>'.e($c['display_name']).'</b></a>'.verificationBadge($c).'<span class="comment-handle">@'.e($c['username']).'</span><time>'.e(ryuDateTime((string)$c['created_at'],'Y/m/d H:i')).'</time></div><div class="comment-body markdown" dir="auto">'.markdown($c['body']).'</div><div class="comment-actions">';
                if ($user) {
                    echo '<a class="comment-reply-link" href="?page=post&amp;id='.$pid.'&amp;reply_to='.$cid.'#comment-composer">'.icon('message').' <span>پاسخ</span></a>';
                    $commentLiked=(int)($c['viewer_comment_liked'] ?? 0)===1;
                    echo '<form method="post" class="comment-like-form"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" autocomplete="off"><input type="hidden" name="action" value="comment_like"><input type="hidden" name="post_id" value="'.$pid.'"><input type="hidden" name="comment_id" value="'.$cid.'"><input type="hidden" name="liked_state" value="'.($commentLiked?'0':'1').'"><button type="submit" class="comment-like-btn'.($commentLiked?' liked':'').'" aria-label="'.($commentLiked?'لغو پسندیدن':'پسندیدن دیدگاه').'">'.icon('heart').'<span>'.(int)($c['comment_like_count'] ?? 0).'</span></button></form>';
                } else echo '<a class="comment-reply-link" href="?page=login">'.icon('message').' <span>پاسخ</span></a>';
                if ($user && ((int)$user['id']===(int)$c['user_id'] || $user['role']==='admin')) {
                    echo '<form method="post" class="comment-delete-form" data-confirm="این دیدگاه حذف شود؟"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="delete_comment"><input type="hidden" name="comment_id" value="'.$cid.'"><button type="submit" aria-label="حذف دیدگاه" title="حذف دیدگاه">'.icon('trash').'</button></form>';
                }
                echo '</div></div></article>';
                if (!empty($commentChildren[$cid])) {
                    echo '<div class="comment-children">';
                    $renderCommentTree($commentChildren[$cid],$depth+1);
                    echo '</div>';
                }
            }
        };
        $renderCommentTree($commentRoots,0);
        if (!$visibleComments) echo '<div class="comments-empty">هنوز دیدگاهی نوشته نشده است.</div>';
        echo '</div>';
        if ($user) {
            $composerPlaceholder = $replyTarget ? 'پاسخ به @'.$replyTarget['username'].'…' : 'دیدگاهت را بنویس…';
            echo '<form method="post" class="comment-composer comment-composer-v2" id="comment-composer"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="comment"><input type="hidden" name="post_id" value="'.$pid.'"><input type="hidden" name="parent_id" value="'.($replyTarget?(int)$replyTarget['id']:0).'">'.avatarHtml($user,42).'<div class="comment-compose-fields"><textarea name="body" dir="auto" maxlength="1000" rows="1" placeholder="'.e($composerPlaceholder).'" required></textarea><div class="comment-compose-foot"><small>'.($replyTarget?'در پاسخ به @'.e($replyTarget['username']):'گفت‌وگو دربارهٔ این Ryust').'</small><button class="comment-send-button" type="submit" aria-label="ارسال دیدگاه">'.icon('send').'</button></div></div></form>';
        } else echo '<div class="comments-signin"><a href="?page=login">برای نوشتن دیدگاه وارد حساب شو</a></div>';
        echo '</section>';    }
    pageFooter(); exit;
}

if ($page === 'saved') {
    requireLogin($user);
    pageHeader('پست‌های ذخیره‌شده', $user, $flash);
    echo '<div class="heading"><h1>پست‌های ذخیره‌شده</h1></div>';
    [$savedVisibilitySql,$savedVisibilityParams] = visiblePostFilter($user,'u');
    $q = $db->prepare('SELECT p.*,u.username,u.display_name,u.avatar,u.role,u.verified,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) like_count,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) comment_count'.postStateSql($user).' FROM saved_posts s JOIN posts p ON p.id=s.post_id JOIN users u ON u.id=p.user_id WHERE s.user_id=? AND '.$savedVisibilitySql.' ORDER BY s.created_at DESC LIMIT 100');
    $q->execute(array_merge([(int)$user['id']],$savedVisibilityParams));
    $savedPosts = $q->fetchAll();
    registerPostViews($db,$user,$savedPosts);
    preparePostExtras($db,$savedPosts);
    if (!$savedPosts) echo '<div class="empty saved-empty"><span>'.icon('bookmark').'</span><b>هنوز Ryusti ذخیره نکرده‌ای</b></div>';
    foreach ($savedPosts as $savedPost) renderPost($savedPost, $user);
    pageFooter();
    exit;
}

if ($page === 'messages') {
    requireLogin($user);
    $with = (int)($_GET['with'] ?? 0);
    pageHeader('پیام‌های خصوصی', $user, $flash);
    echo '<div class="messages-page"><div class="messages-titlebar"><h1>پیام‌ها</h1><span class="messages-title-icon">'.icon('message').'</span></div><div class="messages-shell'.($with>0?' has-thread':'').'">';

    $q = $db->prepare('SELECT u.id,u.username,u.display_name,u.avatar,u.role,u.verified,MAX(m.id) last_id,(SELECT COUNT(*) FROM messages um WHERE um.sender_id=u.id AND um.recipient_id=? AND um.read_at IS NULL AND um.hidden_for_recipient=0) unread_count FROM messages m JOIN users u ON u.id=CASE WHEN m.sender_id=? THEN m.recipient_id ELSE m.sender_id END WHERE ((m.sender_id=? AND m.hidden_for_sender=0) OR (m.recipient_id=? AND m.hidden_for_recipient=0)) GROUP BY u.id ORDER BY last_id DESC LIMIT 100');
    $q->execute([$user['id'],$user['id'],$user['id'],$user['id']]);
    $conversations = $q->fetchAll();
    $visibleConversationCount = 0;
    foreach ($conversations as $cv) if (!isBlockedByOther($db,(int)$user['id'],(int)$cv['id'])) $visibleConversationCount++;
    echo '<aside class="conversations-panel"><div class="conversations-heading"><b>گفت‌وگوها</b><span class="conversation-count">'.$visibleConversationCount.'</span></div><div class="conversation-list">';
    foreach ($conversations as $cv) {
        if (isBlockedByOther($db,(int)$user['id'],(int)$cv['id'])) continue;
        $lastQ = $db->prepare('SELECT id,body,encryption_version,created_at,sender_id,recipient_id FROM messages WHERE id=?');
        $lastQ->execute([(int)$cv['last_id']]);
        $last = $lastQ->fetch() ?: [];
        $preview = isset($last['body']) ? decryptStoredChatMessage($db,$last,(int)$user['id'],(int)$cv['id']) : '';
        $preview = preg_replace('/\s+/u',' ',trim($preview)) ?? '';
        if (mb_strlen($preview,'UTF-8') > 45) $preview = mb_substr($preview,0,45,'UTF-8').'…';
        $isMine = isset($last['sender_id']) && (int)$last['sender_id']===(int)$user['id'];
        $unread = (int)$cv['unread_count'];
        echo '<a class="conv-item '.($with===(int)$cv['id']?'active':'').'" href="?page=messages&with='.(int)$cv['id'].'">'.avatarHtml($cv,48).'<span class="conv-copy"><b class="conv-name">'.e($cv['display_name']).verificationBadge($cv).'</b><small>'.($isMine?'شما: ':'').e($preview).'</small></span><span class="conv-meta"><time>'.e(isset($last['created_at'])?ryuMessageDateTime((string)$last['created_at'],'H:i'):'').'</time>'.($unread>0?'<i class="unread-badge">'.($unread>99?'99+':$unread).'</i>':'').'</span></a>';
    }
    if ($visibleConversationCount===0) echo '<div class="conversation-empty-list"><span>'.icon('message').'</span><b>هنوز گفت‌وگویی نداری</b><small>برای شروع یک گفت‌وگو، کاربری را انتخاب کن.</small><a href="?page=search" class="btn btn-outline">رفتن به جست‌وجو</a></div>';
    echo '</div></aside><section class="conversation-panel">';

    if ($with > 0) {
        $q = $db->prepare('SELECT id,username,display_name,avatar,role,verified FROM users WHERE id=?');
        $q->execute([$with]);
        $other = $q->fetch();
        $conversationBlocked = $other ? isBlockedBetween($db,(int)$user['id'],$with) : false;
        $viewerBlockedByOther = $other ? isBlockedByOther($db,(int)$user['id'],$with) : true;
        if ($other && (int)$other['id'] !== (int)$user['id'] && !$viewerBlockedByOther && (canMessageUser($db,$user,$with) || $conversationBlocked)) {
            echo '<div class="conversation-header"><a class="mobile-back" href="?page=messages" aria-label="بازگشت به گفت‌وگوها">'.icon('arrow-left').'</a>'.avatarHtml($other,42).'<a class="conversation-person" href="?page=profile&amp;u='.rawurlencode($other['username']).'"><span class="conversation-person-title"><b>'.e($other['display_name']).'</b>'.verificationBadge($other).'</span><small>@'.e($other['username']).'</small></a><a class="conversation-profile" href="?page=profile&amp;u='.rawurlencode($other['username']).'">نمایش پروفایل</a></div>';
            $db->prepare('UPDATE messages SET read_at=CURRENT_TIMESTAMP WHERE sender_id=? AND recipient_id=? AND read_at IS NULL AND hidden_for_recipient=0')->execute([$with,$user['id']]);
            $db->prepare("UPDATE notifications SET is_read=1 WHERE user_id=? AND actor_id=? AND type='message' AND is_read=0")->execute([(int)$user['id'],$with]);
            $chatKey = messageChatKey($db,(int)$user['id'],$with);
            $q = $db->prepare('SELECT m.*,parent.body AS reply_body,parent.encryption_version AS reply_encryption_version,parent.id AS reply_message_id,parent.sender_id AS reply_sender_id,pu.display_name AS reply_sender_name '
                .'FROM messages m LEFT JOIN messages parent ON parent.id=m.reply_to_id '
                .'LEFT JOIN users pu ON pu.id=parent.sender_id '
                .'WHERE ((m.sender_id=? AND m.recipient_id=? AND m.hidden_for_sender=0) OR (m.sender_id=? AND m.recipient_id=? AND m.hidden_for_recipient=0)) ORDER BY m.id DESC LIMIT 100');
            $q->execute([$user['id'],$with,$with,$user['id']]);
            $thread = array_reverse($q->fetchAll());
            echo '<div class="msg-history" id="msg-history" data-chat-with="'.$with.'">';
            if (!$thread) echo '<div class="thread-start"><span>'.icon('message').'</span><b>گفت‌وگو را شروع کن</b><small>اولین پیام را برای '.e($other['display_name']).' بفرست.</small></div>';
            foreach ($thread as $m) {
                $mine = (int)$m['sender_id']===(int)$user['id'];
                $messageText = decryptStoredChatMessage($db,$m,(int)$user['id'],$with,$chatKey);
                $quoteHtml = '';
                if (!empty($m['reply_message_id']) && isset($m['reply_body'])) {
                    $quotedText = (int)$m['reply_encryption_version'] >= 1
                        ? decryptChatMessage((string)$m['reply_body'],$chatKey)
                        : decryptMessage((string)$m['reply_body']);
                    if ($quotedText !== '[unreadable]') $quoteHtml = '<div class="message-reply-quote"><small>پاسخ به '.e((string)($m['reply_sender_name'] ?? 'پیام')).'</small><span>'.e(mb_substr($quotedText,0,120,'UTF-8')).'</span></div>';
                }
                echo '<div class="message-row '.($mine?'mine-row':'other-row').'" data-message-id="'.(int)$m['id'].'"><div class="bubble '.($mine?'mine':'other').'" data-message-id="'.(int)$m['id'].'" data-sender-name="'.e($mine?'شما':$other['display_name']).'">'.$quoteHtml.'<div class="message-text markdown" dir="auto">'.markdown($messageText).'</div><small>'.e(ryuMessageDateTime((string)$m['created_at'],'H:i')).'</small></div></div>';
            }
            echo '</div>';
            if (!$conversationBlocked && canMessageUser($db,$user,$with)) {
                echo '<form method="post" class="message-composer"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="send_message"><input type="hidden" name="recipient_id" value="'.$with.'"><input type="hidden" name="reply_to_id" value="" data-reply-to-id><div class="message-reply-preview" data-reply-preview hidden><span><b data-reply-preview-title>پاسخ به پیام</b><small data-reply-preview-text></small></span><button type="button" data-cancel-reply aria-label="لغو پاسخ">'.icon('close').'</button></div><textarea name="body" dir="auto" maxlength="2000" rows="1" placeholder="پیامت را بنویس…" required></textarea><button type="submit" class="send-message-btn" aria-label="ارسال پیام">'.icon('send').'</button></form>';
            } else {
                echo '<div class="blocked-conversation-note">این گفت‌وگو مسدود است؛ پیام تازه نمی‌توانی بفرستی.</div>';
            }
        } else {
            echo '<div class="conversation-blank"><span>'.icon('user').'</span><b>این کاربر در دسترس نیست</b><a href="?page=messages">بازگشت به پیام‌ها</a></div>';
        }
    } else {
        echo '<div class="conversation-blank"><span class="blank-logo">'.logo().'</span><b>یک گفت‌وگو انتخاب کن</b><p>از فهرست کناری یکی از گفتگوها را باز کن یا از پروفایل کاربران پیام تازه‌ای بفرست.</p></div>';
    }
    echo '</section></div></div>';
    pageFooter();
    exit;
}

if ($page === 'hashtag') {
    $tag = trim(requestString($_GET, 'tag'));
    if (str_starts_with($tag, '#')) $tag = substr($tag, 1);
    if (!preg_match('/\A[\pL\pN_]{2,40}\z/u', $tag)) {
        pageHeader('هشتگ', $user, $flash);
        echo '<div class="empty">هشتگ معتبر نیست.</div>';
        pageFooter(); exit;
    }
    if (!rateLimit($db, 'hashtag-search:'.(int)($user['id'] ?? 0), 30, 60)) {
        pageHeader('هشتگ', $user, $flash);
        echo '<div class="empty">تعداد جست‌وجوها زیاد است؛ کمی بعد دوباره تلاش کن.</div>';
        pageFooter(); exit;
    }
    [$visibilitySql,$visibilityParams] = visiblePostFilter($user,'u');
    
    $tagLike = str_replace(['!','_'],['!!','!_'],$tag);
    $candidateQ = $db->prepare('SELECT p.*,u.username,u.display_name,u.avatar,u.role,u.verified,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) like_count,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) comment_count'.postStateSql($user).' FROM posts p JOIN users u ON u.id=p.user_id WHERE p.body LIKE ? ESCAPE \'!\' AND '.$visibilitySql.' ORDER BY p.id DESC LIMIT 180');
    $candidateQ->execute(array_merge(['%#'.$tagLike.'%'],$visibilityParams));
    $tagRegex = '/(?<![\pL\pN_])#'.preg_quote($tag,'/').'(?![\pL\pN_])/iu';
    $posts = [];
    $related = [];
    foreach ($candidateQ->fetchAll() as $candidate) {
        $body = (string)$candidate['body'];
        if (!preg_match($tagRegex,$body)) continue;
        if (count($posts) < 50) $posts[] = $candidate;
        if (preg_match_all('/(?<![\pL\pN_])#([\pL\pN_]{2,40})(?![\pL\pN_])/u',$body,$matches)) {
            $seenInPost = [];
            foreach ($matches[1] as $relatedTag) {
                $key = mb_strtolower((string)$relatedTag,'UTF-8');
                if ($key === mb_strtolower($tag,'UTF-8') || isset($seenInPost[$key])) continue;
                $seenInPost[$key] = true;
                if (!isset($related[$key])) $related[$key] = ['label'=>(string)$relatedTag,'count'=>0];
                $related[$key]['count']++;
            }
        }
    }
    uasort($related, static fn($a,$b)=>$b['count'] <=> $a['count']);
    $related = array_slice($related,0,12,true);
    pageHeader('هشتگ #'.$tag, $user, $flash);
    echo '<section class="hashtag-page"><div class="hashtag-page-heading"><span class="hashtag-symbol">#</span><div><h1>#'.e($tag).'</h1><small>'.number_format(count($posts)).' نوشتهٔ قابل‌نمایش</small></div></div>';
    echo '<form method="get" class="hashtag-search-form"><input type="hidden" name="page" value="hashtag"><input name="tag" value="#'.e($tag).'" maxlength="41" placeholder="#هشتگ موردنظر" required><button class="btn btn-primary" type="submit">جست‌وجو</button></form>';
    if ($related) {
        echo '<section class="related-hashtags"><h2>هشتگ‌های مرتبط</h2><div class="hashtag-chip-list">';
        foreach ($related as $relatedItem) echo '<a class="hashtag-chip" href="?page=hashtag&amp;tag='.rawurlencode($relatedItem['label']).'"><b>#'.e($relatedItem['label']).'</b><small>'.number_format((int)$relatedItem['count']).'</small></a>';
        echo '</div></section>';
    }
    echo '<section class="hashtag-results"><h2>نوشته‌ها</h2>';
    if (!$posts) echo '<div class="empty">برای این هشتگ نوشته‌ای پیدا نشد.</div>';
    else { registerPostViews($db,$user,$posts); preparePostExtras($db,$posts); foreach ($posts as $post) renderPost($post,$user); }
    echo '</section></section>';
    pageFooter(); exit;
}

if ($page === 'search') {
    $term = trim(requestString($_GET, 'q'));
    if (mb_strlen($term, 'UTF-8') > 80) $term = mb_substr($term, 0, 80, 'UTF-8');
    if (preg_match('/\A#([\pL\pN_]{2,40})\z/u', $term, $hashSearch)) redirect('?page=hashtag&tag='.rawurlencode($hashSearch[1]));
    pageHeader('جست‌وجو', $user, $flash);
    echo '<div class="heading"><h1>جست‌وجو</h1></div><form method="get" class="search-form"><input type="hidden" name="page" value="search"><input name="q" value="'.e($term).'" placeholder="جست‌وجوی نوشته، کاربر یا #هشتگ"><button class="btn btn-primary" type="submit">جست‌وجو</button></form>';
    if ($term !== '') {
        $searchIdentity = 'search:'.(int)($user['id'] ?? 0);
        if (!rateLimit($db, $searchIdentity, 80, 60)) {
            echo '<div class="empty">'.e(deviceLanguage()==='fa'?'تعداد جست‌وجوها زیاد است؛ کمی بعد دوباره تلاش کن.':'Too many searches. Please try again shortly.').'</div>';
            pageFooter(); exit;
        }
        $likeTerm = '%'.$term.'%';
        $accountSql = 'SELECT u.id,u.username,u.display_name,u.avatar,u.role,u.verified,u.private_account FROM users u WHERE u.banned=0 AND (u.username LIKE ? OR u.display_name LIKE ?)';
        $accountParams = [$likeTerm,$likeTerm];
        $viewerId = (int)($user['id'] ?? 0);
        
        if ($viewerId > 0) {
            $accountSql .= ' AND NOT EXISTS(SELECT 1 FROM blocks sb WHERE (sb.blocker_id=? AND sb.blocked_id=u.id) OR (sb.blocker_id=u.id AND sb.blocked_id=?))';
            array_push($accountParams,$viewerId,$viewerId);
        }
        $accountSql .= ' ORDER BY u.id DESC LIMIT 20';
        $q = $db->prepare($accountSql);
        $q->execute($accountParams);
        $accounts = $q->fetchAll();
        if ($accounts) {
            echo '<section class="search-accounts"><h2>حساب‌ها</h2><div class="people-list">';
            foreach ($accounts as $account) {
                echo '<a class="person-row" href="'.e(profileHref($account)).'">'.avatarHtml($account,44).'<span class="person-row-copy"><b>'.e($account['display_name']).verificationBadge($account).'</b><small>@'.e($account['username']).'</small></span>'.(((int)$account['private_account']===1)?'<span class="search-private-mark" title="حساب خصوصی">'.icon('lock').'</span>':'').'</a>';
            }
            echo '</div></section>';
        }
        [$visibilitySql,$visibilityParams] = visiblePostFilter($user,'u');
        $postSql = 'SELECT p.*,u.username,u.display_name,u.avatar,u.role,u.verified,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) like_count,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) comment_count'.postStateSql($user).' FROM posts p JOIN users u ON u.id=p.user_id WHERE (p.body LIKE ? OR u.username LIKE ?) AND '.$visibilitySql.' ORDER BY p.id DESC LIMIT 40';
        $q = $db->prepare($postSql);
        $q->execute(array_merge([$likeTerm,$likeTerm],$visibilityParams));
        $res = $q->fetchAll();
        echo '<section class="search-posts"><h2>Ryustها</h2>';
        if (!$res && !$accounts) echo '<div class="empty">نتیجه‌ای پیدا نشد.</div>';
        elseif (!$res) echo '<div class="empty search-empty-compact">نوشته‌ای پیدا نشد.</div>';
        registerPostViews($db,$user,$res);
        preparePostExtras($db,$res);
        foreach ($res as $p) renderPost($p, $user);
        echo '</section>';
    } else echo '<div class="empty">عبارتی بنویس تا جست‌وجو شود.</div>';
    pageFooter();
    exit;
}


pageHeader('خانه', $user, $flash);
echo '<div class="heading"><h1>خانه</h1><a href="?page=search" style="width:40px;height:40px;border:1px solid var(--border);border-radius:10px;display:grid;place-items:center;flex-shrink:0">'.icon('search').'</a></div>';
if ($user) echo '<button type="button" class="card" data-open-composer style="display:flex;align-items:center;gap:12px;width:100%;text-align:right;color:var(--muted);padding:14px;cursor:pointer">'.avatarHtml($user,42).'<span style="flex:1;min-width:0">چه چیزی در ذهنت می‌گذرد؟</span><span style="font-weight:600;color:var(--ink);white-space:nowrap;display:flex;align-items:center;gap:4px">'.icon('edit').' نوشتن</span></button>';
else echo '<div class="card" style="padding:16px;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:12px"><div style="min-width:0"><b>ایده‌هایت را به اشتراک بگذار</b><p style="margin:4px 0 0;color:var(--muted);font-size:14px">برای نوشتن وارد شو</p></div><a class="btn btn-primary" style="width:auto" href="?page=register">ساخت حساب</a></div>';
$fol = (($_GET['feed'] ?? '') === 'following' && $user);
echo '<div class="feed-tabs"><a class="'.(!$fol?'active':'').'" href="./">همه</a>'.($user?'<a class="'.($fol?'active':'').'" href="?feed=following">دنبال‌شونده‌ها</a>':'').'</div>';
[$feedVisibilitySql,$feedVisibilityParams] = visiblePostFilter($user,'u');
if ($fol) {
    $q = $db->prepare('SELECT p.*,u.username,u.display_name,u.avatar,u.role,u.verified,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) like_count,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) comment_count'.postStateSql($user).' FROM posts p JOIN users u ON u.id=p.user_id LEFT JOIN follows f ON f.followed_id=u.id AND f.follower_id=? WHERE f.follower_id IS NOT NULL AND '.$feedVisibilitySql.' ORDER BY p.id DESC LIMIT 50');
    $q->execute(array_merge([(int)$user['id']],$feedVisibilityParams));
} else {
    $q = $db->prepare('SELECT p.*,u.username,u.display_name,u.avatar,u.role,u.verified,(SELECT COUNT(*) FROM likes WHERE post_id=p.id) like_count,(SELECT COUNT(*) FROM comments WHERE post_id=p.id) comment_count'.postStateSql($user).' FROM posts p JOIN users u ON u.id=p.user_id WHERE '.$feedVisibilitySql.' ORDER BY p.id DESC LIMIT 50');
    $q->execute($feedVisibilityParams);
}
$posts = $q->fetchAll();
registerPostViews($db,$user,$posts);
preparePostExtras($db,$posts);
if (!$posts) echo '<div class="empty"><b>هنوز نوشته‌ای نیست</b><p>اولین Ryust را بنویس</p></div>';
foreach ($posts as $p) renderPost($p, $user);
pageFooter();
