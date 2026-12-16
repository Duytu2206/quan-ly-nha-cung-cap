<?php
// Khởi động ứng dụng: session → cấu hình CSDL → hàm tiện ích → đăng nhập & phân quyền
defined('APP_ROOT') || exit;

session_start();

require APP_ROOT . '/config/database.php';
require APP_ROOT . '/app/helpers.php';
require APP_ROOT . '/app/view.php';
require APP_ROOT . '/app/auth.php';
