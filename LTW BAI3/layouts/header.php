<?php
// Khung trang: thanh bên trái + phần mở đầu nội dung. Biến dùng: $pageTitle, $activeMenu
defined('APP_ROOT') || exit;

$activeMenu = $activeMenu ?? '';
$user = current_user();

// Menu đi theo đúng luồng công việc; mục có 'admin' => true chỉ admin mới thấy
$menu = [
    ['key' => 'dashboard',    'route' => 'dashboard',    'icon' => 'grid-1x2',     'label' => 'Tổng quan'],
    ['key' => 'categories',   'route' => 'categories',   'icon' => 'tags',         'label' => 'Danh mục'],
    ['key' => 'suppliers',    'route' => 'suppliers',    'icon' => 'building',     'label' => 'Nhà cung cấp'],
    ['key' => 'transactions', 'route' => 'transactions', 'icon' => 'receipt',      'label' => 'Giao dịch', 'admin' => true],
    ['key' => 'evaluations',  'route' => 'evaluations',  'icon' => 'star',         'label' => 'Đánh giá'],
    ['key' => 'users',        'route' => 'users',        'icon' => 'people',       'label' => 'Người dùng', 'admin' => true],
];

require APP_ROOT . '/layouts/head.php';
?>
<body>
<div class="topbar d-lg-none">
    <button class="btn btn-icon" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebar" aria-controls="sidebar" aria-label="Mở menu">
        <i class="bi bi-list"></i>
    </button>
    <span class="topbar-brand"><i class="bi bi-truck"></i> Nhà Cung Cấp</span>
</div>

<aside class="sidebar offcanvas-lg offcanvas-start" id="sidebar" tabindex="-1" aria-label="Menu chính">
    <div class="sidebar-inner">
        <a class="sidebar-brand" href="<?= href('dashboard') ?>">
            <span class="brand-mark"><i class="bi bi-truck"></i></span>
            <span>Nhà Cung Cấp</span>
        </a>
        <nav class="sidebar-nav">
            <?php foreach ($menu as $item): ?>
                <?php if (!empty($item['admin']) && !is_admin()) { continue; } ?>
                <a class="sidebar-link <?= $item['key'] === $activeMenu ? 'active' : '' ?>" href="<?= href($item['route']) ?>"
                   <?= $item['key'] === $activeMenu ? 'aria-current="page"' : '' ?>>
                    <i class="bi bi-<?= $item['icon'] ?>"></i><span><?= e($item['label']) ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
        <div class="sidebar-user">
            <div class="sidebar-user-info">
                <div class="sidebar-user-name"><?= e($user['full_name']) ?></div>
                <div class="sidebar-user-role"><?= is_admin() ? 'Quản trị viên' : 'Khách hàng' ?></div>
            </div>
            <a class="sidebar-link" href="<?= href('profile') ?>"><i class="bi bi-key"></i><span>Đổi mật khẩu</span></a>
            <form method="post" action="<?= href('logout') ?>">
                <?= csrf_field() ?>
                <button class="sidebar-link w-100" type="submit"><i class="bi bi-box-arrow-right"></i><span>Đăng xuất</span></button>
            </form>
        </div>
    </div>
</aside>

<div class="main">
    <main class="content">
        <?= render_flash() ?>
