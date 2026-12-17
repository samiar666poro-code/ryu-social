<?php
declare(strict_types=1);



$kind = $_GET['kind'] ?? '';
$file = $_GET['file'] ?? '';
if (!is_string($kind) || !in_array($kind, ['avatar', 'cover'], true)
    || !is_string($file) || !preg_match('/\A[a-f0-9]{40}\.jpg\z/', $file)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Not found');
}
$directory = __DIR__ . ($kind === 'avatar' ? '/avatars' : '/covers');
$base = realpath($directory);
$path = realpath($directory . DIRECTORY_SEPARATOR . $file);
if ($base === false || $path === false || dirname($path) !== $base || !is_file($path) || !is_readable($path)) {
    http_response_code(404);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Not found');
}
$size = filesize($path);
$mtime = filemtime($path);
if ($size === false || $mtime === false) {
    http_response_code(404);
    exit;
}
$etag = '"' . hash('sha256', $file . ':' . $size . ':' . $mtime) . '"';
header('Content-Type: image/jpeg');
header('X-Content-Type-Options: nosniff');
header('X-Frame-Options: DENY');
header('Referrer-Policy: no-referrer');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header('X-Permitted-Cross-Domain-Policies: none');
header('Cross-Origin-Resource-Policy: same-origin');
if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') header('Strict-Transport-Security: max-age=31536000');
header('Cache-Control: public, max-age=604800, immutable');
header('ETag: ' . $etag);
header('Last-Modified: ' . gmdate('D, d M Y H:i:s', $mtime) . ' GMT');
if (trim((string)($_SERVER['HTTP_IF_NONE_MATCH'] ?? '')) === $etag) {
    http_response_code(304);
    exit;
}
header('Content-Length: ' . (string)$size);
readfile($path);
