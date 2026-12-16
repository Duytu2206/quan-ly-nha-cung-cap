<?php
// Biến dùng: $pageTitle (tiêu đề), $activeMenu (mục menu đang chọn)
$pageTitle  = $pageTitle ?? 'Quản lý nhà cung cấp';
$activeMenu = $activeMenu ?? '';
$user = current_user();

function nav_item(string $key, string $href, string $icon, string $label, string $active): string
{
    $cls = $key === $active ? ' active' : '';
    return '<li class="nav-item"><a class="nav-link' . $cls . '" href="' . $href . '"><i class="bi bi-' . $icon . ' me-1"></i>' . $label . '</a></li>';
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?> | QL Nhà cung cấp</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link href="assets/css/style.css" rel="stylesheet">
</head>
<body class="bg-body-tertiary">
<nav class="navbar navbar-expand-lg navbar-dark bg-primary shadow-sm sticky-top">
    <div class="container-fluid">
        <a class="navbar-brand fw-semibold" href="index.php"><i class="bi bi-truck me-2"></i>Nhà Cung Cấp</a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#mainNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="mainNav">
            <ul class="navbar-nav me-auto">
                <?= nav_item('dashboard', 'index.php', 'speedometer2', 'Tổng quan', $activeMenu) ?>
                <?= nav_item('suppliers', 'suppliers.php', 'building', 'Nhà cung cấp', $activeMenu) ?>
                <?= nav_item('categories', 'categories.php', 'tags', 'Danh mục', $activeMenu) ?>
                <?= nav_item('transactions', 'transactions.php', 'receipt', 'Giao dịch', $activeMenu) ?>
                <?= nav_item('evaluations', 'evaluations.php', 'star-half', 'Đánh giá', $activeMenu) ?>
                <?php if (is_admin()): ?>
                    <?= nav_item('users', 'users.php', 'people', 'Người dùng', $activeMenu) ?>
                <?php endif; ?>
            </ul>
            <?php if ($user): ?>
            <div class="dropdown">
                <a class="nav-link dropdown-toggle text-white" href="#" data-bs-toggle="dropdown">
                    <i class="bi bi-person-circle me-1"></i><?= e($user['full_name']) ?>
                    <span class="badge text-bg-light ms-1"><?= $user['role'] === 'admin' ? 'Admin' : 'Nhân viên' ?></span>
                </a>
                <ul class="dropdown-menu dropdown-menu-end">
                    <li><a class="dropdown-item" href="profile.php"><i class="bi bi-key me-2"></i>Đổi mật khẩu</a></li>
                    <li><hr class="dropdown-divider"></li>
                    <li><a class="dropdown-item text-danger" href="logout.php"><i class="bi bi-box-arrow-right me-2"></i>Đăng xuất</a></li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </div>
</nav>
<main class="container-fluid py-4 px-lg-4">
    <?= render_flash() ?>
