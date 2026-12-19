<?php
/**
 * 手元のパソコンで確認するとき用（本番では使いません）
 *   php -S localhost:8080 router.php
 * .htaccess の代わりに、見せないフォルダを止めて、無いページを 404.php に回します。
 */
$path = urldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
if (preg_match('#^/(inc|data|tools)(/|$)#', $path) || preg_match('#^/uploads/.*\.php#i', $path) || str_contains($path, '/.')) {
    http_response_code(403);
    exit('Forbidden');
}
$file = __DIR__ . $path;
if ($path !== '/' && is_file($file)) return false;
if (is_dir($file) && is_file(rtrim($file, '/') . '/index.php')) {
    if (!str_ends_with($path, '/')) { header('Location: ' . $path . '/'); exit; }
    return false;
}
if ($path === '/') return false;
require __DIR__ . '/404.php';
