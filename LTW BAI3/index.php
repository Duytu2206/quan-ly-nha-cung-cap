<?php
/**
 * CỔNG VÀO DUY NHẤT của website.
 * Luồng xử lý: yêu cầu → app/bootstrap.php → app/routes.php → kiểm tra quyền → modules/<trang>.php
 * Địa chỉ trang có dạng: index.php?r=suppliers
 */

// Khi chạy bằng "php -S", file này làm router: chỉ cho tải file tĩnh trong assets/ và uploads/.
if (PHP_SAPI === 'cli-server') {
    $path = rawurldecode((string)parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
    if ($path !== '/' && $path !== '/index.php') {
        $isPublic = preg_match('#^/(assets|uploads)/#', $path)
            && !str_contains($path, '..')
            && !str_starts_with(basename($path), '.')
            && !preg_match('/\.(php\d?|phtml|phar)$/i', $path)
            && is_file(__DIR__ . $path);
        if ($isPublic) {
            return false;
        }
        http_response_code(404);
        exit('Không tìm thấy trang.');
    }
}

define('APP_ROOT', __DIR__);
require APP_ROOT . '/app/bootstrap.php';

$routes = require APP_ROOT . '/app/routes.php';
$route  = get('r', current_user() ? 'dashboard' : 'login');

if (!isset($routes[$route])) {
    flash('warning', 'Không tìm thấy trang bạn yêu cầu.');
    redirect(url(current_user() ? 'dashboard' : 'login'));
}

[$file, $access] = $routes[$route];
authorize($access);
require APP_ROOT . '/modules/' . $file;
