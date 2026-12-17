<?php
declare(strict_types=1);

function avatarHtml(array $u, int $size = 44): string {
    $src = avatarUrl($u['avatar'] ?? null);
    $fb = basePath().'/avatar-default.svg';
    return '<img class="avatar" width="'.$size.'" height="'.$size.'" src="'.e($src).'" data-fallback="'.e($fb).'" alt="" loading="lazy" decoding="async" fetchpriority="low">';
}

function icon(string $name): string {
    $icons = [
        'home' => '<path d="m3 9 9-7 9 7v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2z"/><polyline points="9 22 9 12 15 12 15 22"/>',
        'search' => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
        'activity' => '<path d="M3 12h4l3-8 4 16 3-8h4"/>',
        'layers' => '<path d="m12 2 9 5-9 5-9-5 9-5Z"/><path d="m3 12 9 5 9-5M3 17l9 5 9-5"/>',
        'check-circle' => '<circle cx="12" cy="12" r="10"/><path d="m8 12 2.5 2.5L16 9"/>',
        'user' => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
        'moon' => '<path d="M12 3a6 6 0 0 0 9 9 9 9 0 1 1-9-9Z"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>',
        'heart' => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
        'comment' => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
        'eye' => '<path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/>',
        'bookmark' => '<path d="M6 4.5A1.5 1.5 0 0 1 7.5 3h9A1.5 1.5 0 0 1 18 4.5V21l-6-3.7L6 21Z"/>',
        'file-text' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6M8 13h8M8 17h8"/>',
        'share' => '<circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="m8.7 10.7 6.6-4.4M8.7 13.3l6.6 4.4"/>',
        'plus' => '<path d="M5 12h14M12 5v14"/>',
        'close' => '<path d="M18 6 6 18M6 6l12 12"/>',
        'edit' => '<path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/><path d="m15 5 4 4"/>',
        'more' => '<circle cx="12" cy="5" r="2" fill="currentColor" stroke="none"/><circle cx="12" cy="12" r="2" fill="currentColor" stroke="none"/><circle cx="12" cy="19" r="2" fill="currentColor" stroke="none"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'send' => '<path d="M12 19V5"/><path d="m5 12 7-7 7 7"/>',
        'menu' => '<path d="M4 7h16M4 12h16M4 17h16"/>',
        'settings' => '<path d="M12 8.5a3.5 3.5 0 1 0 0 7 3.5 3.5 0 0 0 0-7Z"/><path d="m19.4 15 .1.1 1.4 1.1-1.4 2.4-1.7-.7a8 8 0 0 1-1.6.9l-.3 1.8h-2.8l-.3-1.8a8 8 0 0 1-1.6-.9l-1.7.7-1.4-2.4 1.4-1.1a7 7 0 0 1 0-1.9l-1.4-1.1 1.4-2.4 1.7.7a8 8 0 0 1 1.6-.9l.3-1.8h2.8l.3 1.8a8 8 0 0 1 1.6.9l1.7-.7 1.4 2.4-1.4 1.1a7 7 0 0 1 0 1.8Z" transform="translate(-1 -1)"/>',
        'message' => '<path d="M21 11.5a8.4 8.4 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.4 8.4 0 0 1-3.8-.9L3 21l1.9-5.7a8.4 8.4 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.4 8.4 0 0 1 3.8-.9h.5a8.5 8.5 0 0 1 8 8v.5Z"/>',
        'logout' => '<path d="M10 17l5-5-5-5M15 12H3"/><path d="M12 3h6a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-6"/>',
        'arrow-left' => '<path d="m15 18-6-6 6-6"/><path d="M9 12h12"/>',
        'chevron-left' => '<path d="m15 18-6-6 6-6"/>',
        'chevron-down' => '<path d="m6 9 6 6 6-6"/>',
        'lock' => '<rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3"/>',
        'ban' => '<circle cx="12" cy="12" r="9"/><path d="m5.6 5.6 12.8 12.8"/>',
        'flag' => '<path d="M5 21V5m0 0c5-4 9 4 14 0v10c-5 4-9-4-14 0"/>',
        'user-check' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="m16 11 2 2 4-4"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2m-9 0 1 14h8l1-14M10 10v6m4-6v6"/>',
        'shield' => '<path d="M12 22s8-4 8-11V5l-8-3-8 3v6c0 7 8 11 8 11Z"/><path d="m9 12 2 2 4-4"/>',
        'font' => '<path d="M4 7V4h16v3M12 4v16M8 20h8"/>',
        'palette' => '<path d="M12 3a9 9 0 1 0 0 18h1.2a1.8 1.8 0 0 0 1.3-3.1 1.7 1.7 0 0 1 1.2-2.9H18a3 3 0 0 0 3-3c0-5-4-9-9-9Z"/><circle cx="7.5" cy="10" r="1"/><circle cx="11" cy="7" r="1"/><circle cx="16" cy="8" r="1"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
        'chart-no-axes-column' => '<path d="M4 20V10M10 20V4M16 20v-7M22 20H2"/>',
        'calendar-clock' => '<rect x="3" y="4" width="18" height="17" rx="2"/><path d="M16 2v4M8 2v4M3 9h18M12 13v3l2 1"/>'
    ];
    return '<svg class="ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'.($icons[$name] ?? '').'</svg>';
}

function logo(): string {
    return '<span class="brand-mark"><svg viewBox="0 0 48 48" fill="none" aria-hidden="true"><path d="M10 35V13.5A3.5 3.5 0 0 1 13.5 10H25c7.1 0 11.5 3.8 11.5 9.4 0 5.2-3.7 8.4-9.8 9.1L37 38" stroke="#F7F7F4" stroke-width="4" stroke-linecap="round" stroke-linejoin="round"/><path d="M14 10h11" stroke="#F7F7F4" stroke-width="4" stroke-linecap="round"/><path d="M34.5 9.5c2.4 1.3 4 3.2 4.6 5.8" stroke="#F48FB1" stroke-width="3" stroke-linecap="round"/><circle cx="38" cy="9" r="2.5" fill="#F48FB1"/></svg></span>';
}

function normalizeRyuFont(string $font): string {
    
    if ($font === 'notosans') return 'iransans'; 
    return in_array($font, ['system','iransans','tanha','vazirmatn'], true) ? $font : 'system';
}
function ryuFontPreloadMarkup(string $font): string {
    static $files = [
        'iransans' => 'iransans.ttf',
        'tanha' => 'Tanha.ttf',
        'vazirmatn' => 'vazirmatn.ttf'
    ];
    if (!isset($files[$font])) return '';
    $url = './' . $files[$font] . '?v=20261214-r44';
    return '<link rel="preload" href="'.e($url).'" as="font" type="font/ttf" crossorigin fetchpriority="high">';
}

function authPage(string $title, string $content, ?array $flash): void {
    $v = $GLOBALS['viewer'] ?? null;
    $storedTheme = is_array($v) ? (string)($v['theme'] ?? 'light') : 'light';
    $storedFont = is_array($v) ? (string)($v['font'] ?? 'system') : 'system';
    $storedLanguage = is_array($v) ? (string)($v['language'] ?? '') : '';
    $theme = in_array($storedTheme, ['light','dark'], true) ? $storedTheme : 'light';
    $font = normalizeRyuFont($storedFont);
    $language = in_array($storedLanguage, ['fa','en'], true) ? $storedLanguage : deviceLanguage();
    $direction = $language === 'fa' ? 'rtl' : 'ltr';
    echo '<!doctype html><html lang="'.e($language).'" dir="'.$direction.'" data-lang="'.e($language).'" data-theme="'.e($theme).'" data-font="'.e($font).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="'.($theme==='dark'?'#202427':'#f6f7fb').'"><title>'.e($title).' · '.APP_NAME.'</title><link rel="icon" href="ryu-icon.svg?v=20261213-r19" type="image/svg+xml">'.ryuFontPreloadMarkup($font).'<link rel="stylesheet" href="style.css?v=20261215-r51"></head><body data-ryu-user="'.(is_array($v)?(int)$v['id']:0).'">';
    echo '<div class="app auth-app"><main class="main" style="padding-bottom:calc(24px + env(safe-area-inset-bottom))">';
    if ($flash) echo '<div class="notice '.e($flash['type']).'">'.e($flash['message']).'</div>';
    echo '<div class="auth-page">'.$content.'</div>';
    echo '</main></div>';
    echo '<script src="app.js?v=20261215-r51" defer></script></body></html>';
    exit;
}

function pageHeader(string $title, ?array $u, ?array $f): void {
    $active = requestString($_GET, 'page', 'home');
    $storedTheme = is_array($u) ? (string)($u['theme'] ?? 'light') : 'light';
    $storedFont = is_array($u) ? (string)($u['font'] ?? 'system') : 'system';
    $storedLanguage = is_array($u) ? (string)($u['language'] ?? '') : '';
    $theme = in_array($storedTheme, ['light','dark'], true) ? $storedTheme : 'light';
    $font = normalizeRyuFont($storedFont);
    $language = in_array($storedLanguage, ['fa','en'], true) ? $storedLanguage : deviceLanguage();
    $direction = $language === 'fa' ? 'rtl' : 'ltr';
    $unreadNotifications = 0;
    $unreadMessages = 0;
    if ($u) {
        $nq = $GLOBALS['db']->prepare('SELECT COUNT(*) FROM notifications WHERE user_id=? AND is_read=0');
        $nq->execute([(int)$u['id']]);
        $unreadNotifications = (int)$nq->fetchColumn();
        $mq = $GLOBALS['db']->prepare('SELECT COUNT(*) FROM messages WHERE recipient_id=? AND read_at IS NULL AND hidden_for_recipient=0');
        $mq->execute([(int)$u['id']]);
        $unreadMessages = (int)$mq->fetchColumn();
    }
    $GLOBALS['notification_unread_count'] = $unreadNotifications;
    $GLOBALS['message_unread_count'] = $unreadMessages;
    $notificationBadge = $unreadNotifications > 0 ? '<span class="nav-notification-badge">'.($unreadNotifications>99?'99+':$unreadNotifications).'</span>' : '';
    $messageBadge = $unreadMessages > 0 ? '<span class="nav-message-badge">'.($unreadMessages>99?'99+':$unreadMessages).'</span>' : '';
    $pushPublicKey = is_array($u) ? ryuPushPublicKey() : '';
    $GLOBALS['ryu_push_public_key'] = $pushPublicKey;
    $pushEnabled = is_array($u) ? (int)($u['push_enabled'] ?? 1) : 0;
    echo '<!doctype html><html lang="'.e($language).'" dir="'.$direction.'" data-lang="'.e($language).'" data-theme="'.e($theme).'" data-font="'.e($font).'"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="theme-color" content="'.($theme==='dark'?'#202427':'#f6f7fb').'"><title>'.e($title).' · '.APP_NAME.'</title><link rel="icon" href="ryu-icon.svg?v=20261213-r19" type="image/svg+xml">'.ryuFontPreloadMarkup($font).'<link rel="stylesheet" href="style.css?v=20261215-r51"></head><body data-ryu-user="'.(is_array($u)?(int)$u['id']:0).'" data-push-public-key="'.e($pushPublicKey).'" data-push-enabled="'.$pushEnabled.'">';
    echo '<div class="app"><aside class="sidebar"><a class="brand" href="./">'.logo().'<span>Ryu</span></a><nav class="nav">';
    echo '<a class="'.($active==='home'?'active':'').'" href="./">'.icon('home').'<span>خانه</span></a>';
    echo '<a class="'.($active==='search'?'active':'').'" href="?page=search">'.icon('search').'<span>جست‌وجو</span></a>';
    if ($u) {
        echo '<a class="'.($active==='notifications'?'active':'').' nav-notification-link" href="?page=notifications">'.icon('bell').'<span>اعلان‌ها</span>'.$notificationBadge.'</a>';
        echo '<a class="'.($active==='messages'?'active':'').'" href="?page=messages">'.icon('message').'<span>پیام‌های خصوصی</span>'.$messageBadge.'</a>';
        echo '<a class="'.($active==='saved'?'active':'').'" href="?page=saved">'.icon('bookmark').'<span>پست‌های ذخیره‌شده</span></a>';
        echo '<a class="'.($active==='drafts'?'active':'').'" href="?page=drafts">'.icon('file-text').'<span>پیش‌نویس‌ها</span></a>';
        echo '<a class="'.($active==='activity'?'active':'').'" href="?page=activity">'.icon('activity').'<span>تاریخچهٔ فعالیت</span></a>';
        if ((int)($u['private_account'] ?? 0) === 1) echo '<a class="'.($active==='requests'?'active':'').'" href="?page=requests">'.icon('users').'<span>درخواست‌های دنبال‌کردن</span></a>';
        echo '<a class="'.(in_array($active,['settings','edit-profile'],true)?'active':'').'" href="?page=settings">'.icon('settings').'<span>تنظیمات</span></a>';
        if ($u['role']==='admin') echo '<a class="'.($active==='admin'?'active':'').'" href="admin.php">'.icon('shield').'<span>مدیریت</span></a>';
    } else {
        echo '<a class="'.($active==='login'?'active':'').'" href="?page=login">'.icon('user').'<span>ورود</span></a>';
    }
    echo '</nav><div class="sidebar-foot">';
    if ($u) {
        echo '<a class="user-mini" href="'.e(profileHref($u)).'">'.avatarHtml($u,40).'<span><b>'.e($u['display_name']).'</b><small>@'.e($u['username']).'</small></span></a>';
        echo '<form method="post" class="sidebar-logout"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="logout"><button type="submit">'.icon('logout').'<span>خروج از حساب</span></button></form>';
    } else {
        echo '<a class="btn btn-primary" style="margin-top:12px;text-align:center" href="?page=register">ساخت حساب</a>';
    }
    echo '</div></aside><main class="main"><header class="mobile-header">';
    echo '<div class="mobile-menu-wrap">';
    echo '<button type="button" class="account-menu-trigger" data-menu-trigger aria-controls="account-menu" aria-expanded="false" aria-label="باز کردن منوی حساب">'.icon('menu').'</button>';
    echo '<button type="button" class="menu-scrim" data-menu-close aria-label="بستن منو" tabindex="-1"></button>';
    echo '<nav class="account-menu" id="account-menu" hidden>';
    if ($u) {
        echo '<div class="account-menu-head">'.avatarHtml($u,44).'<span><b>'.e($u['display_name']).'</b><small>@'.e($u['username']).'</small></span></div>';
        echo '<a href="'.e(profileHref($u)).'">'.icon('user').'<span>نمایش پروفایل</span></a>';
        echo '<a class="account-notifications-link" href="?page=notifications">'.icon('bell').'<span>اعلان‌ها</span>'.$notificationBadge.'</a>';
        echo '<a href="?page=messages">'.icon('message').'<span>پیام‌های خصوصی</span>'.$messageBadge.'</a>';
        echo '<a href="?page=saved">'.icon('bookmark').'<span>پست‌های ذخیره‌شده</span></a>';
        echo '<a href="?page=drafts">'.icon('file-text').'<span>پیش‌نویس‌ها</span></a>';
        echo '<a href="?page=activity">'.icon('activity').'<span>تاریخچهٔ فعالیت</span></a>';
        if ((int)($u['private_account'] ?? 0) === 1) echo '<a href="?page=requests">'.icon('users').'<span>درخواست‌های دنبال‌کردن</span></a>';
        echo '<a href="?page=settings">'.icon('settings').'<span>تنظیمات برنامه</span></a>';
        echo '<a href="?page=edit-profile">'.icon('edit').'<span>ویرایش پروفایل</span></a>';
        if ($u['role']==='admin') echo '<a href="admin.php">'.icon('shield').'<span>مدیریت سامانه</span></a>';
        echo '<div class="account-menu-divider"></div><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="logout"><button type="submit" class="menu-logout">'.icon('logout').'<span>خروج از حساب</span></button></form>';
    } else {
        echo '<div class="account-menu-head"><span class="guest-avatar">'.icon('user').'</span><span><b>به Ryu خوش آمدی</b><small>برای دسترسی به امکانات وارد شو</small></span></div>';
        echo '<a href="?page=login">'.icon('user').'<span>ورود به حساب</span></a><a href="?page=register">'.icon('plus').'<span>ساخت حساب</span></a>';
    }
    echo '</nav></div><a class="brand" href="./">'.logo().'<span>Ryu</span></a>';
    if ($u) echo '<a class="mobile-header-profile" href="'.e(profileHref($u)).'" aria-label="نمایش پروفایل">'.avatarHtml($u,38).'</a>';
    else echo '<a class="mobile-header-profile" href="?page=login" aria-label="ورود">'.icon('user').'</a>';
    echo '</header>';
    if ($f) echo '<div class="notice '.e($f['type']).'" role="'.(($f['type'] ?? '')==='error'?'alert':'status').'" aria-live="polite">'.e($f['message']).'</div>';
}

function pageFooter(): void {
    $v = $GLOBALS['viewer'] ?? null;
    $active = requestString($_GET, 'page', 'home');
    echo '</main></div><nav class="mobile-nav">';
    echo '<a href="./" class="'.($active==='home'?'active':'').'" aria-label="خانه">'.icon('home').'</a>';
    echo '<a href="?page=search" class="'.($active==='search'?'active':'').'" aria-label="جست‌وجو">'.icon('search').'</a>';
    if ($v) {
        $navUnread = (int)($GLOBALS['notification_unread_count'] ?? 0);
        $navUnreadMessages = (int)($GLOBALS['message_unread_count'] ?? 0);
        echo '<a href="?page=notifications" class="'.($active==='notifications'?'active':'').' mobile-notification-link" aria-label="اعلان‌ها">'.icon('bell').($navUnread>0?'<span class="nav-notification-badge">'.($navUnread>99?'99+':$navUnread).'</span>':'').'</a>';
        echo '<button type="button" class="m-fab" data-open-composer aria-label="نوشتن Ryust">'.icon('plus').'</button>';
        echo '<a href="?page=messages" class="'.($active==='messages'?'active':'').' mobile-message-link" aria-label="پیام‌ها">'.icon('message').($navUnreadMessages>0?'<span class="nav-message-badge">'.($navUnreadMessages>99?'99+':$navUnreadMessages).'</span>':'').'</a>';
    } else {
        echo '<a href="?page=register" aria-label="ساخت حساب">'.icon('user').'</a>';
    }
    echo '</nav>';
    if ($v) {
        echo '<div class="sheet-bg" data-close-composer></div><section class="composer"><div style="text-align:center;padding:8px 0"><div style="width:36px;height:4px;background:var(--border);border-radius:2px;margin:0 auto"></div></div><div style="display:flex;justify-content:space-between;align-items:center;padding:0 16px 8px"><h2 id="sheet-title" style="margin:0;font-size:17px">Ryux تازه</h2><button type="button" data-close-composer style="padding:6px">'.icon('close').'</button></div><form method="post"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" autocomplete="off" tabindex="-1"><input type="hidden" name="action" value="post"><input type="hidden" name="post_id" value=""><input type="hidden" name="draft_id" value=""><textarea name="body" dir="auto" maxlength="'.MAX_POST.'" data-count="cnt" placeholder="چه چیزی در ذهنت می‌گذرد؟" required></textarea><div class="composer-type-row"><label>نوع انتشار</label><input type="hidden" name="content_type" value="normal" data-content-type><button type="button" class="composer-type-trigger" data-type-dialog-open aria-haspopup="dialog"><span data-content-type-label>Ryux معمولی</span>' . icon('chevron-down'). '</button></div><div class="composer-type-backdrop" data-type-dialog-backdrop hidden></div><section class="composer-type-dialog" data-type-dialog role="dialog" aria-modal="true" aria-label="انتخاب نوع انتشار" hidden><div class="composer-type-dialog-head"><b>نوع انتشار را انتخاب کن</b><button type="button" data-type-dialog-close aria-label="بستن">' . icon('close') . '</button></div><button type="button" data-content-choice="normal" class="composer-type-option selected"><span class="composer-type-option-icon">' . icon('file-text') . '</span><span><b>Ryux معمولی</b><small>یک نوشتهٔ ساده منتشر کن.</small></span></button><button type="button" data-content-choice="poll" class="composer-type-option"><span class="composer-type-option-icon">' . icon('chart-no-axes-column') . '</span><span><b>نظرسنجی</b><small>از کاربران رأی بگیر.</small></span></button><button type="button" data-content-choice="series" class="composer-type-option"><span class="composer-type-option-icon">' . icon('layers') . '</span><span><b>زنجیرهٔ Ryux</b><small>نوشته را در چند بخش منتشر کن.</small></span></button></section><div class="composer-extra" data-poll-fields hidden><b>گزینه‌های نظرسنجی</b><input name="poll_options[]" maxlength="100" placeholder="گزینهٔ اول" disabled><input name="poll_options[]" maxlength="100" placeholder="گزینهٔ دوم" disabled><input name="poll_options[]" maxlength="100" placeholder="گزینهٔ سوم (اختیاری)" disabled><input name="poll_options[]" maxlength="100" placeholder="گزینهٔ چهارم (اختیاری)" disabled><label class="quiz-enable-row"><input type="checkbox" name="quiz_enabled" value="1" data-quiz-toggle disabled> <span>این نظرسنجی آزمون است و یک پاسخ درست دارد</span></label><div class="quiz-correct-select" data-quiz-answer hidden><label for="quiz-correct-option">پاسخ درست</label><select id="quiz-correct-option" name="correct_option_index" data-correct-option disabled><option value="">انتخاب گزینهٔ درست</option><option value="1">گزینهٔ اول</option><option value="2">گزینهٔ دوم</option><option value="3">گزینهٔ سوم</option><option value="4">گزینهٔ چهارم</option></select><small>هر کاربر پس از انتخاب پاسخ، نتیجه را می‌بیند.</small></div></div><div class="composer-extra" data-series-fields hidden><b>زنجیرهٔ چندبخشی</b><input name="series_title" maxlength="120" placeholder="عنوان زنجیره" disabled><textarea name="series_parts[]" maxlength="'.MAX_POST.'" placeholder="بخش دوم" disabled></textarea><textarea name="series_parts[]" maxlength="'.MAX_POST.'" placeholder="بخش سوم (اختیاری)" disabled></textarea><textarea name="series_parts[]" maxlength="'.MAX_POST.'" placeholder="بخش چهارم (اختیاری)" disabled></textarea><textarea name="series_parts[]" maxlength="'.MAX_POST.'" placeholder="بخش پنجم (اختیاری)" disabled></textarea><textarea name="series_parts[]" maxlength="'.MAX_POST.'" placeholder="بخش ششم (اختیاری)" disabled></textarea></div><div class="sheet-foot"><span id="cnt">0 / '.MAX_POST.'</span><small class="draft-save-status" id="draft-save-status" role="status" aria-live="polite">ذخیرهٔ خودکار فعال است</small><button class="btn btn-primary" style="width:auto;padding:10px 20px">انتشار</button></div></form></section>';
        echo '<div class="popup-bg" id="popup-bg"></div><div class="post-popup" id="post-popup"></div>';
    }
    if ($v && !empty($GLOBALS['ryu_push_public_key'])) {
        echo '<div class="push-permission-backdrop" id="ryu-push-permission" hidden><section class="push-permission-sheet" role="dialog" aria-modal="true" aria-labelledby="ryu-push-title"><span class="push-permission-icon">'.icon('bell').'</span><h2 id="ryu-push-title">اعلان‌های Ryu</h2><p>برای باخبرشدن از پیام‌ها و اتفاق‌های تازه، اعلان مرورگر را فعال کن. هر زمان خواستی می‌توانی از تنظیمات خاموشش کنی.</p><input type="hidden" data-push-csrf value="'.e(csrf()).'"><div class="push-permission-actions"><button type="button" class="btn btn-primary" data-push-enable>فعال‌سازی اعلان‌ها</button><button type="button" class="btn btn-outline" data-push-later>فعلاً نه</button></div><small data-push-modal-status role="status" aria-live="polite"></small></section></div>';
    }
    echo '<script src="app.js?v=20261215-r51" defer></script></body></html>';
}

function postStateSql(?array $viewer): string {
    $viewerId = (int)($viewer['id'] ?? 0);
    return ', (SELECT COUNT(*) FROM post_views pv WHERE pv.post_id=p.id) AS view_count'
        . ', EXISTS(SELECT 1 FROM likes pl WHERE pl.post_id=p.id AND pl.user_id='.$viewerId.') AS viewer_liked'
        . ', EXISTS(SELECT 1 FROM saved_posts ps WHERE ps.post_id=p.id AND ps.user_id='.$viewerId.') AS viewer_saved';
}

function verificationBadge(array $account): string {
    if (($account['role'] ?? '') === 'admin') {
        return '<span class="account-badge admin-badge" title="مدیر Ryu" aria-label="مدیر"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="badge-shape" d="M12.00,1.40 L13.85,2.68 L16.06,2.21 L17.28,4.10 L19.50,4.50 L19.90,6.72 L21.79,7.94 L21.32,10.15 L22.60,12.00 L21.32,13.85 L21.79,16.06 L19.90,17.28 L19.50,19.50 L17.28,19.90 L16.06,21.79 L13.85,21.32 L12.00,22.60 L10.15,21.32 L7.94,21.79 L6.72,19.90 L4.50,19.50 L4.10,17.28 L2.21,16.06 L2.68,13.85 L1.40,12.00 L2.68,10.15 L2.21,7.94 L4.10,6.72 L4.50,4.50 L6.72,4.10 L7.94,2.21 L10.15,2.68 Z"/><path class="badge-check" d="m7.1 12.1 3.2 3.2 6.8-7"/></svg></span>';
    }
    if ((int)($account['verified'] ?? 0) === 1) {
        return '<span class="account-badge verified-badge" title="حساب تأییدشده" aria-label="تأییدشده"><svg viewBox="0 0 24 24" aria-hidden="true"><path class="badge-shape" d="M12.00,1.40 L13.85,2.68 L16.06,2.21 L17.28,4.10 L19.50,4.50 L19.90,6.72 L21.79,7.94 L21.32,10.15 L22.60,12.00 L21.32,13.85 L21.79,16.06 L19.90,17.28 L19.50,19.50 L17.28,19.90 L16.06,21.79 L13.85,21.32 L12.00,22.60 L10.15,21.32 L7.94,21.79 L6.72,19.90 L4.50,19.50 L4.10,17.28 L2.21,16.06 L2.68,13.85 L1.40,12.00 L2.68,10.15 L2.21,7.94 L4.10,6.72 L4.50,4.50 L6.72,4.10 L7.94,2.21 L10.15,2.68 Z"/><path class="badge-check" d="m7.1 12.1 3.2 3.2 6.8-7"/></svg></span>';
    }
    return '';
}

function registerPostViews(PDO $db, ?array $viewer, array &$posts): void {
    if (!$posts) return;
    foreach ($posts as &$postRow) $postRow['_view_prepared'] = true;
    unset($postRow);
    $viewerId = (int)($viewer['id'] ?? 0);
    if ($viewerId < 1) return;
    $ids = [];
    foreach ($posts as $postRow) {
        $id = (int)($postRow['id'] ?? 0);
        if ($id > 0) $ids[$id] = $id;
    }
    if (!$ids) return;
    $ids = array_values($ids);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $viewerKey = 'user:'.$viewerId;
    $existingQuery = $db->prepare('SELECT post_id FROM post_views WHERE viewer_key=? AND post_id IN ('.$placeholders.')');
    $existingQuery->execute(array_merge([$viewerKey],$ids));
    $alreadyViewed = [];
    foreach ($existingQuery->fetchAll(PDO::FETCH_COLUMN) as $viewedId) $alreadyViewed[(int)$viewedId] = true;
    $insertQuery = $db->prepare('INSERT IGNORE INTO post_views(post_id,viewer_key) SELECT id,? FROM posts WHERE id IN ('.$placeholders.')');
    $insertQuery->execute(array_merge([$viewerKey],$ids));
    foreach ($posts as &$postRow) {
        $id = (int)($postRow['id'] ?? 0);
        $postRow['view_count'] = (int)($postRow['view_count'] ?? 0) + (isset($alreadyViewed[$id]) ? 0 : 1);
    }
    unset($postRow);
}

function renderPoll(PDO $db, int $pollId, int $postId, ?array $viewer): void {
    $metaQ=$db->prepare('SELECT quiz_mode,correct_option_id FROM polls WHERE id=? LIMIT 1');
    $metaQ->execute([$pollId]); $meta=$metaQ->fetch(PDO::FETCH_ASSOC) ?: [];
    $quizMode=(int)($meta['quiz_mode'] ?? 0)===1;
    $correctOptionId=(int)($meta['correct_option_id'] ?? 0);
    $q=$db->prepare('SELECT id,label,position,(SELECT COUNT(*) FROM poll_votes v WHERE v.option_id=po.id) votes FROM poll_options po WHERE poll_id=? ORDER BY position ASC');
    $q->execute([$pollId]); $options=$q->fetchAll();
    if (count($options)<2) return;
    $total=array_sum(array_map(static fn($o)=>(int)$o['votes'],$options));
    $userVote=0;
    if ($viewer) { $vq=$db->prepare('SELECT option_id FROM poll_votes WHERE poll_id=? AND user_id=? LIMIT 1'); $vq->execute([$pollId,(int)$viewer['id']]); $userVote=(int)$vq->fetchColumn(); }
    $revealAnswer=$quizMode && $userVote>0 && $correctOptionId>0;
    echo '<section class="poll-card'.($quizMode?' quiz-poll-card':'').'" aria-label="'.($quizMode?'آزمون چندگزینه‌ای':'نظرسنجی').'">';
    if ($quizMode) echo '<div class="quiz-poll-label">'.icon('graduation-cap').' <span>آزمون · پاسخ درست پس از انتخاب نمایش داده می‌شود</span></div>';
    foreach ($options as $option) {
        $oid=(int)$option['id']; $votes=(int)$option['votes']; $percent=$total>0?(int)round($votes*100/$total):0;
        if ($viewer && $userVote===0) {
            echo '<form method="post" class="poll-option-form"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp" autocomplete="off"><input type="hidden" name="action" value="poll_vote"><input type="hidden" name="post_id" value="'.$postId.'"><input type="hidden" name="option_id" value="'.$oid.'"><button class="poll-option-button" type="submit"><span>'.e((string)$option['label']).'</span>'.icon('chevron-left').'</button></form>';
        } else {
            $classes='poll-result'.($userVote===$oid?' selected':'');
            if ($revealAnswer && $oid===$correctOptionId) $classes.=' quiz-correct';
            if ($revealAnswer && $userVote===$oid && $oid!==$correctOptionId) $classes.=' quiz-incorrect';
            echo '<div class="'.e($classes).'"><span class="poll-result-bar" style="width:'.$percent.'%"></span><span class="poll-result-label">'.e((string)$option['label']).'</span><b>'.$percent.'%</b>';
            if ($revealAnswer && $oid===$correctOptionId) echo '<small class="quiz-answer-mark">پاسخ درست</small>';
            if ($revealAnswer && $userVote===$oid && $oid!==$correctOptionId) echo '<small class="quiz-answer-mark">انتخاب تو</small>';
            echo '</div>';
        }
    }
    echo '<small class="poll-total">'.$total.' رأی'.($userVote>0?' · رأی تو ثبت شده':' · برای شرکت وارد شو').'</small>';
    if ($revealAnswer) echo '<div class="quiz-feedback '.($userVote===$correctOptionId?'is-correct':'is-incorrect').'">'.($userVote===$correctOptionId?'پاسخت درست بود.':'پاسخت نادرست بود؛ پاسخ درست مشخص شده است.').'</div>';
    if (!$viewer && $userVote===0) echo '<a class="poll-login-link" href="?page=login">برای رأی دادن وارد شو</a>';
    echo '</section>';
}

function preparePostExtras(PDO $db, array $posts): void {
    $ids = [];
    foreach ($posts as $post) {
        $id = (int)($post['id'] ?? 0);
        if ($id > 0) $ids[$id] = $id;
    }
    $cache = [];
    foreach ($ids as $id) $cache[$id] = ['poll_id'=>0,'series'=>null];
    if (!$ids) { $GLOBALS['post_feature_cache'] = $cache; return; }
    $marks = implode(',', array_fill(0, count($ids), '?'));
    $pollQ = $db->prepare('SELECT post_id,id FROM polls WHERE post_id IN ('.$marks.')');
    $pollQ->execute(array_values($ids));
    foreach ($pollQ->fetchAll() as $row) $cache[(int)$row['post_id']]['poll_id'] = (int)$row['id'];
    $seriesQ = $db->prepare('SELECT i.post_id,s.id,s.title,i.position,(SELECT COUNT(*) FROM ryux_series_items x WHERE x.series_id=s.id) total FROM ryux_series_items i JOIN ryux_series s ON s.id=i.series_id WHERE i.post_id IN ('.$marks.')');
    $seriesQ->execute(array_values($ids));
    foreach ($seriesQ->fetchAll() as $row) {
        $cache[(int)$row['post_id']]['series'] = ['id'=>(int)$row['id'],'title'=>(string)$row['title'],'position'=>(int)$row['position'],'total'=>(int)$row['total']];
    }
    $GLOBALS['post_feature_cache'] = $cache;
}

function renderPost(array $p, ?array $viewer): void {
    global $db;
    $pid = (int)$p['id'];
    $likes = (int)($p['like_count'] ?? 0);
    $comments = (int)($p['comment_count'] ?? 0);
    $can = (string)($p['username'] ?? '') !== 'question' && $viewer && ((int)$viewer['id'] === (int)$p['user_id'] || $viewer['role'] === 'admin');
    $edited = !empty($p['edited_at']);
    $bodyData = htmlspecialchars($p['body'], ENT_QUOTES|ENT_HTML5, 'UTF-8');
    $viewerId = $viewer ? (int)$viewer['id'] : 0;
    $addedView = 0;
    if ($viewer && $viewerId > 0 && empty($p['_view_prepared'])) {
        $viewerKey = 'user:'.$viewerId;
        $viewInsert = $db->prepare('INSERT IGNORE INTO post_views(post_id,viewer_key) SELECT id,? FROM posts WHERE id=?');
        $viewInsert->execute([$viewerKey,$pid]);
        $addedView = $viewInsert->rowCount() > 0 ? 1 : 0;
    }
    $views = (int)($p['view_count'] ?? 0) + $addedView;
    $liked = !empty($p['viewer_liked']);
    $saved = !empty($p['viewer_saved']);
    $returnTo = e((string)($_SERVER['REQUEST_URI'] ?? './'));
    $postUrl = '?page=post&amp;id='.$pid;

    $isQuestionAccount = (string)($p['username'] ?? '') === 'question';
    $displayDate = ryuDateTime((string)$p['created_at'],'Y/m/d H:i');
    $displayIso = ryuDateTime((string)$p['created_at'],DATE_ATOM);
    if ($isQuestionAccount) {
        try {
            $questionTime = new DateTimeImmutable((string)$p['created_at'],new DateTimeZone('UTC'));
            $questionTime = $questionTime->setTimezone(new DateTimeZone((string)($GLOBALS['daily_question_timezone'] ?? 'Asia/Tehran')));
            $displayDate = $questionTime->format('Y/m/d H:i');
            $displayIso = $questionTime->format(DateTimeInterface::ATOM);
        } catch (Throwable $timeError) {  }
    }
    echo '<article class="post" id="post-'.$pid.'"><div class="post-header">'.avatarHtml($p,44).'<div class="post-meta"><div class="post-author"><a href="'.e(profileHref($p)).'"><strong>'.e($p['display_name']).'</strong></a>'.verificationBadge($p).'</div><div class="time"><span class="post-handle">@'.e($p['username']).'</span><span class="post-dot">·</span><time datetime="'.e($displayIso).'">'.e($displayDate).'</time>'.($edited?' <span class="edited-label">ویرایش‌شده</span>':'').'</div></div>';
    if ($can) echo '<button type="button" class="more-btn" data-post-id="'.$pid.'" data-body="'.$bodyData.'" data-owner="'.((int)$viewer['id']===(int)$p['user_id']?'1':'0').'" aria-label="گزینه‌های Ryust" title="گزینه‌ها">'.icon('more').'</button>';
    echo '</div><div class="post-body-link" data-post-url="'.$postUrl.'"><div class="post-body markdown" dir="auto">'.markdown($p['body']).'</div></div>';
    $featureCache = $GLOBALS['post_feature_cache'] ?? [];
    if (array_key_exists($pid,$featureCache)) {
        $pollId = (int)$featureCache[$pid]['poll_id'];
        $seriesInfo = $featureCache[$pid]['series'];
    } else {
        $pollQ=$db->prepare('SELECT id FROM polls WHERE post_id=? LIMIT 1'); $pollQ->execute([$pid]); $pollId=(int)$pollQ->fetchColumn();
        $seriesQ=$db->prepare('SELECT s.id,s.title,i.position,(SELECT COUNT(*) FROM ryux_series_items x WHERE x.series_id=s.id) total FROM ryux_series_items i JOIN ryux_series s ON s.id=i.series_id WHERE i.post_id=? LIMIT 1');
        $seriesQ->execute([$pid]); $seriesInfo=$seriesQ->fetch();
    }
    if ($pollId>0) renderPoll($db,$pollId,$pid,$viewer);
    if ($seriesInfo) echo '<a class="ryux-series-chip" href="?page=series&amp;id='.(int)$seriesInfo['id'].'">'.icon('layers').' '.e((string)$seriesInfo['title']).' · بخش '.(int)$seriesInfo['position'].' از '.(int)$seriesInfo['total'].'</a>';
    echo '<div class="post-actions" aria-label="تعامل با Ryux">';
    echo '<a class="post-action" href="?page=post&amp;id='.$pid.'#comments" aria-label="'.$comments.' دیدگاه" title="دیدگاه‌ها">'.icon('comment').'<span class="action-count">'.$comments.'</span></a>';
    echo '<span class="post-action post-view-count" aria-label="'.$views.' بازدید" title="بازدیدها">'.icon('eye').'<span class="action-count">'.$views.'</span></span>';
    if ($viewer) {
        echo '<form method="post" action="'.e(basePath().'/like.php').'" class="post-action-form" data-server-like="1"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="hidden" name="post_id" value="'.$pid.'"><input type="hidden" name="liked_state" value="'.($liked?'0':'1').'"><input type="hidden" name="return_to" value="'.$returnTo.'"><button type="submit" class="post-action like-action'.($liked?' liked':'').'" aria-pressed="'.($liked?'true':'false').'" aria-label="'.($liked?'پسندیده‌شده':'پسندیدن').'" title="'.($liked?'پسندیده‌شده':'پسندیدن').'">'.icon('heart').'<span class="action-count">'.$likes.'</span></button></form>';
        echo '<form method="post" class="post-action-form"><input type="hidden" name="_csrf" value="'.e(csrf()).'"><input type="text" name="middle_name_r4" class="hp"><input type="hidden" name="action" value="save_post"><input type="hidden" name="post_id" value="'.$pid.'"><input type="hidden" name="saved_state" value="'.($saved?'0':'1').'"><input type="hidden" name="return_to" value="'.$returnTo.'"><button type="submit" class="post-action save-action'.($saved?' saved':'').'" aria-label="'.($saved?'حذف از ذخیره‌شده‌ها':'ذخیره Ryust').'" title="'.($saved?'حذف از ذخیره‌شده‌ها':'ذخیره Ryust').'">'.icon('bookmark').'</button></form>';
    } else {
        echo '<a class="post-action like-action" href="?page=login" aria-label="برای پسندیدن وارد شوید" title="پسندیدن">'.icon('heart').'<span class="action-count">'.$likes.'</span></a>';
        echo '<a class="post-action save-action" href="?page=login" aria-label="برای ذخیره وارد شوید" title="ذخیره Ryust">'.icon('bookmark').'</a>';
    }
    echo '<button type="button" class="post-action share-post" data-share-post data-share-url="'.$postUrl.'" aria-label="اشتراک‌گذاری Ryust" title="اشتراک‌گذاری">'.icon('share').'</button>';
    echo '</div></article>';
}


