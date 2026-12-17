<?php
declare(strict_types=1);

require_once __DIR__ . '/helpers.php';

const APP_NAME = 'Ryu';
const MAX_POST = 500;
const MAX_AVATAR_BYTES = 3 * 1024 * 1024;
const DB_CONFIG_FILE = RYU_ROOT . '/db-config.php';
if (!defined('RYU_BOOTSTRAPPED')) define('RYU_BOOTSTRAPPED', true);

final class UserFacingException extends RuntimeException {}

function ryuPublicMessage(int $status = 500): string {
    $fa = deviceLanguage() === 'fa';
    if ($status === 403) return $fa ? 'اجازه دسترسی به این بخش را نداری.' : 'You do not have permission to access this page.';
    if ($status === 413) return $fa ? 'حجم درخواست بیش از حد مجاز است.' : 'The request is too large.';
    if ($status === 419) return $fa ? 'نشست شما منقضی شده است. صفحه را تازه‌سازی کنید.' : 'Your session expired. Refresh the page and try again.';
    if ($status === 503) return $fa ? 'این سرویس موقتاً در دسترس نیست. کمی بعد دوباره تلاش کنید.' : 'This service is temporarily unavailable. Please try again later.';
    if ($status === 400) return $fa ? 'درخواست معتبر نیست.' : 'The request could not be accepted.';
    return $fa ? 'مشکلی پیش آمد. لطفاً کمی بعد دوباره تلاش کنید.' : 'Something went wrong. Please try again later.';
}

function ryuServiceError(int $status = 500): never {
    if (!headers_sent()) {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        header('Cache-Control: no-store, max-age=0');
    }
    $message = ryuPublicMessage($status);
    if ((string)($_SERVER['HTTP_X_RYU_AJAX'] ?? '') === '1') {
        if (!headers_sent()) header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['ok'=>false,'message'=>$message], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
        exit;
    }
    $safeMessage = htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    echo '<!doctype html><html lang="'.(deviceLanguage()==='fa'?'fa':'en').'" dir="'.(deviceLanguage()==='fa'?'rtl':'ltr').'">'
        .'<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>Ryu</title>'
        .'<style>html{color-scheme:light dark}body{margin:0;min-height:100vh;display:grid;place-items:center;background:#f4f5f8;color:#252738;font:15px system-ui,-apple-system,Segoe UI,sans-serif}.panel{width:min(420px,calc(100% - 40px));box-sizing:border-box;padding:30px 24px;border:1px solid #e1e3e9;border-radius:20px;background:#fff;text-align:center;box-shadow:0 14px 40px #2020330d}.brand{font-size:25px;font-weight:800;letter-spacing:-1px;margin-bottom:16px}.panel p{line-height:1.9;color:#696c7e;margin:0}@media(prefers-color-scheme:dark){body{background:#11121b;color:#f4f3fc}.panel{background:#1a1b29;border-color:#303145}.panel p{color:#a3a4b8}}</style></head>'
        .'<body><main class="panel"><div class="brand">Ryu</div><p>'.$safeMessage.'</p></main></body></html>';
    exit;
}

set_exception_handler(static function (Throwable $exception): void {
    error_log('Ryu uncaught exception: '.$exception);
    ryuServiceError(500);
});

ini_set('display_errors', '0');
ini_set('log_errors', '1');
ini_set('display_startup_errors', '0');
ini_set('expose_php', '0');
error_reporting(E_ALL);

set_error_handler(static function (int $severity, string $message, string $file, int $line): bool {
    $privateLogLevels = E_WARNING | E_NOTICE | E_USER_WARNING | E_USER_NOTICE | E_DEPRECATED | E_USER_DEPRECATED | E_STRICT;
    if (($severity & $privateLogLevels) !== 0 && (error_reporting() & $severity) !== 0) {
        error_log('Ryu PHP diagnostic ['.$severity.']: '.$message.' in '.$file.':'.$line);
        return true;
    }
    return false;
});

$isHttps = !empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off';
ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');
ini_set('session.cookie_httponly', '1');
ini_set('session.cookie_samesite', 'Lax');


ini_set('session.gc_maxlifetime', '31536000');
ini_set('session.cookie_lifetime', '31536000');
session_name('ryu_session');
session_set_cookie_params(['lifetime'=>31536000,'path'=>'/','secure'=>$isHttps,'httponly'=>true,'samesite'=>'Lax']);
if (session_status() !== PHP_SESSION_ACTIVE) session_start();

header('Cache-Control: private, no-store, max-age=0');
header('Pragma: no-cache');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: strict-origin-when-cross-origin');
header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
header('X-Permitted-Cross-Domain-Policies: none');
header('X-DNS-Prefetch-Control: off');
header('X-Download-Options: noopen');
header('Origin-Agent-Cluster: ?1');
header('Cross-Origin-Opener-Policy: same-origin');
header('Cross-Origin-Resource-Policy: same-origin');
if ($isHttps) header('Strict-Transport-Security: max-age=31536000');
header("Content-Security-Policy: default-src 'self'; img-src 'self' data:; style-src 'self' 'unsafe-inline'; script-src 'self'; connect-src 'self'; font-src 'self' data:; manifest-src 'self'; frame-src 'none'; child-src 'none'; object-src 'none'; base-uri 'self'; frame-ancestors 'none'; form-action 'self'; upgrade-insecure-requests");

foreach ([RYU_ROOT.'/storage', RYU_ROOT.'/avatars', RYU_ROOT.'/covers'] as $dir) {
    if (!is_dir($dir) && !@mkdir($dir, 0755, true) && !is_dir($dir)) {
        error_log('Ryu storage initialization failed.'); ryuServiceError(503);
    }
    
    
    if ($dir !== RYU_ROOT.'/storage') @chmod($dir, 0755);
}
$legacyGiftStore = RYU_ROOT.'/gifts.json';
$privateGiftStore = RYU_ROOT.'/storage/gifts.json';
if (is_file($legacyGiftStore) && !is_file($privateGiftStore)) {
    if (@rename($legacyGiftStore, $privateGiftStore)) @chmod($privateGiftStore, 0600);
    else error_log('Ryu could not move the legacy gift-code store into protected storage.');
} elseif (is_file($legacyGiftStore) && is_file($privateGiftStore)) {
    @unlink($legacyGiftStore);
}
if (!extension_loaded('pdo_mysql') || !extension_loaded('gd') || !extension_loaded('mbstring') || !extension_loaded('openssl')) {
    error_log('Ryu unavailable: missing required PHP extensions: '.implode(', ', array_filter(['pdo_mysql','gd','mbstring','openssl'], static fn($ext)=>!extension_loaded($ext))));
    ryuServiceError(503);
}

