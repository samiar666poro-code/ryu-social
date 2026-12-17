<?php
declare(strict_types=1);


ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('expose_php', '0');
error_reporting(E_ALL);

$isHttps = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');
ini_set('session.gc_maxlifetime', '31536000');
ini_set('session.cookie_lifetime', '31536000');
session_name('ryu_session');
session_set_cookie_params([
    'lifetime' => 31536000,
    'path' => '/',
    'secure' => $isHttps,
    'httponly' => true,
    'samesite' => 'Lax'
]);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

header('Cache-Control: no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header('X-Permitted-Cross-Domain-Policies: none');
header('Cross-Origin-Resource-Policy: same-origin');
header('Cross-Origin-Opener-Policy: same-origin');
if ($isHttps) header('Strict-Transport-Security: max-age=31536000');

function likeSafeReturn(string $target): string {
    if ($target === '' || str_starts_with($target, '//') || str_contains($target, '\\') || preg_match('/[\\x00-\\x20\\x7f]/', $target)) return './';
    $parts = parse_url($target);
    if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) return './';
    if ($target !== './' && $target[0] !== '/' && $target[0] !== '?') return './';
    return $target;
}

function likeFail(string $message, int $status = 422, string $returnTo = './', int $postId = 0): never {
    http_response_code($status);
    if (session_status() === PHP_SESSION_ACTIVE) {
        $_SESSION['flash'] = ['message' => $message, 'type' => 'error'];
        $destination = likeSafeReturn($returnTo);
        if ($postId > 0) $destination .= '#post-' . $postId;
        session_write_close();
        header('Location: ' . $destination, true, 303);
        exit;
    }
    header('Content-Type: text/plain; charset=utf-8');
    exit('The request could not be completed.');
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit;
}

$returnTo = likeSafeReturn(is_string($_POST['return_to'] ?? null) ? $_POST['return_to'] : './');
$postIdRaw = $_POST['post_id'] ?? '';
$postId = is_scalar($postIdRaw) ? filter_var((string)$postIdRaw, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) : false;
$postId = is_int($postId) ? $postId : 0;

$csrf = $_POST['_csrf'] ?? '';
$sessionCsrf = $_SESSION['csrf'] ?? '';
if (!is_string($csrf) || !is_string($sessionCsrf) || $sessionCsrf === '' || !hash_equals($sessionCsrf, $csrf)) {
    likeFail('نشست شما منقضی شده است. صفحه را تازه‌سازی کنید.', 419, $returnTo, $postId);
}

$userId = (int)($_SESSION['uid'] ?? 0);
if ($userId < 1) likeFail('لطفاً وارد شوید.', 401, '?page=login');
if ($postId < 1) likeFail('پست انتخاب‌شده معتبر نیست.', 400, $returnTo);

$desiredState = $_POST['liked_state'] ?? null;
if (!is_string($desiredState) || !in_array($desiredState, ['0', '1'], true)) {
    likeFail('درخواست لایک معتبر نیست. صفحه را تازه‌سازی کنید.', 400, $returnTo, $postId);
}


$now = time();
$bucket = intdiv($now, 300) * 300;
$limit = $_SESSION['like_rate'] ?? null;
if (!is_array($limit) || (int)($limit['bucket'] ?? -1) !== $bucket) {
    $limit = ['bucket' => $bucket, 'hits' => 0];
}
if ((int)($limit['hits'] ?? 0) >= 90) {
    likeFail('لایک‌ها زیاد است. کمی بعد دوباره تلاش کن.', 429, $returnTo, $postId);
}
$limit['hits'] = (int)$limit['hits'] + 1;
$_SESSION['like_rate'] = $limit;

try {
    $configFile = __DIR__ . '/db-config.php';
    if (!is_file($configFile)) throw new RuntimeException('Database configuration is missing.');
    $config = require $configFile;
    if (!is_array($config) || empty($config['host']) || empty($config['database']) || empty($config['username']) || !array_key_exists('password', $config)) {
        throw new RuntimeException('Database configuration is incomplete.');
    }
    if (!extension_loaded('pdo_mysql')) throw new RuntimeException('PDO MySQL is not available.');

    $dsn = 'mysql:host=' . $config['host'] . ';port=' . (int)($config['port'] ?? 3306) . ';dbname=' . $config['database'] . ';charset=utf8mb4';
    $db = new PDO($dsn, (string)$config['username'], (string)$config['password'], [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
        PDO::ATTR_STRINGIFY_FETCHES => false,
        PDO::MYSQL_ATTR_INIT_COMMAND => 'SET NAMES utf8mb4 COLLATE utf8mb4_unicode_ci'
    ]);

    $db->beginTransaction();

    $userQuery = $db->prepare('SELECT id,role,banned FROM users WHERE id=? LIMIT 1');
    $userQuery->execute([$userId]);
    $viewer = $userQuery->fetch();
    if (!$viewer || ((int)$viewer['banned'] === 1 && (string)$viewer['role'] !== 'admin')) {
        $db->rollBack();
        unset($_SESSION['uid']);
        session_regenerate_id(true);
        likeFail('لطفاً دوباره وارد حساب شوید.', 401, '?page=login');
    }

    $postQuery = $db->prepare(
        'SELECT p.id,p.user_id,u.private_account,u.banned '
        . 'FROM posts p INNER JOIN users u ON u.id=p.user_id '
        . 'WHERE p.id=? LIMIT 1 FOR UPDATE'
    );
    $postQuery->execute([$postId]);
    $post = $postQuery->fetch();
    if (!$post) {
        $db->rollBack();
        likeFail('پست پیدا نشد.', 404, $returnTo, $postId);
    }

    $ownerId = (int)$post['user_id'];
    if ($ownerId !== $userId) {
        $blockQuery = $db->prepare(
            'SELECT 1 FROM blocks WHERE (blocker_id=? AND blocked_id=?) '
            . 'OR (blocker_id=? AND blocked_id=?) LIMIT 1'
        );
        $blockQuery->execute([$userId, $ownerId, $ownerId, $userId]);
        if ($blockQuery->fetchColumn()) {
            $db->rollBack();
            likeFail('این پست در دسترس نیست.', 403, $returnTo, $postId);
        }
        if ((int)$post['banned'] === 1) {
            $db->rollBack();
            likeFail('این پست در دسترس نیست.', 403, $returnTo, $postId);
        }
        if ((int)$post['private_account'] === 1) {
            $followQuery = $db->prepare('SELECT 1 FROM follows WHERE follower_id=? AND followed_id=? LIMIT 1');
            $followQuery->execute([$userId, $ownerId]);
            if (!$followQuery->fetchColumn()) {
                $db->rollBack();
                likeFail('این پست در دسترس نیست.', 403, $returnTo, $postId);
            }
        }
    }

    if ($desiredState === '1') {
        
        $wasLikedQuery = $db->prepare('SELECT 1 FROM likes WHERE user_id=? AND post_id=? LIMIT 1');
        $wasLikedQuery->execute([$userId,$postId]);
        $wasLiked = (bool)$wasLikedQuery->fetchColumn();
        $likeQuery = $db->prepare(
            'INSERT INTO likes (user_id, post_id, created_at) VALUES (?, ?, CURRENT_TIMESTAMP) '
            . 'ON DUPLICATE KEY UPDATE post_id=VALUES(post_id)'
        );
        $likeQuery->execute([$userId, $postId]);
        if (!$wasLiked) {
            try {
                $activity = $db->prepare('INSERT INTO user_activity(user_id,activity_type,target_id) VALUES(?,?,?)');
                $activity->execute([$userId,'like',$postId]);
                $activityCount = $db->prepare('SELECT COUNT(*) FROM user_activity WHERE user_id=?');
                $activityCount->execute([$userId]);
                if ((int)$activityCount->fetchColumn() > 520) {
                    $db->prepare('DELETE FROM user_activity WHERE user_id=? ORDER BY id ASC LIMIT 50')->execute([$userId]);
                }
            } catch (Throwable $activityError) {
                
                error_log('Ryu like activity log failed: '.$activityError->getMessage());
            }
        }
        if (!$wasLiked && $ownerId !== $userId) {
            try {
                $notify = $db->prepare('INSERT INTO notifications(user_id,actor_id,type,post_id) '
                    .'SELECT ?,?,?,? FROM users recipient WHERE recipient.id=? AND recipient.banned=0 '
                    .'AND NOT EXISTS(SELECT 1 FROM blocks b WHERE (b.blocker_id=? AND b.blocked_id=?) OR (b.blocker_id=? AND b.blocked_id=?))');
                $notify->execute([$ownerId,$userId,'like',$postId,$ownerId,$ownerId,$userId,$userId,$ownerId]);
            } catch (Throwable $notifyError) {
                error_log('Ryu like notification failed: '.$notifyError->getMessage());
            }
        }
    } else {
        $unlikeQuery = $db->prepare('DELETE FROM likes WHERE user_id=? AND post_id=?');
        $unlikeQuery->execute([$userId, $postId]);
    }

    $db->commit();

    $destination = $returnTo;
    if (!str_contains($destination, '#')) $destination .= '#post-' . $postId;
    session_write_close();
    header('Location: ' . $destination, true, 303);
    exit;
} catch (Throwable $error) {
    if (isset($db) && $db instanceof PDO && $db->inTransaction()) {
        try { $db->rollBack(); } catch (Throwable $ignored) {}
    }
    error_log('Ryu like endpoint failure: ' . $error->getMessage());
    likeFail('ثبت لایک با خطا روبه‌رو شد. لطفاً دوباره تلاش کن.', 500, $returnTo, $postId);
}
