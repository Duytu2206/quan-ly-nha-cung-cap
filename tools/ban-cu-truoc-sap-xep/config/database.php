<?php
// Cấu hình kết nối CSDL - sửa lại cho đúng máy của bạn (XAMPP mặc định: root / không mật khẩu)
define('DB_HOST', 'localhost');
define('DB_PORT', (int)(getenv('DB_PORT') ?: 3306));
define('DB_NAME', 'supplier_db');
define('DB_USER', 'root');
define('DB_PASS', '');

/**
 * Trả về kết nối PDO dùng chung (theo w3schools: PHP Connect to MySQL - PDO).
 */
function db(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=utf8mb4';
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            http_response_code(500);
            die('<h3 style="font-family:sans-serif;color:#b02a37">Không kết nối được CSDL: '
                . htmlspecialchars($e->getMessage())
                . '</h3><p style="font-family:sans-serif">Hãy import file <b>database/supplier_db.sql</b> và kiểm tra <b>config/database.php</b>.</p>');
        }
    }
    return $pdo;
}
