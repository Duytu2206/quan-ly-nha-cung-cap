<?php
// Đăng xuất (chỉ nhận POST)
defined('APP_ROOT') || exit;
require_post();

$_SESSION = [];
session_regenerate_id(true);
flash('info', 'Bạn đã đăng xuất.');
redirect(url('login'));
