<?php
/**
 * BẢNG ĐỊNH TUYẾN: tên trang => [file trong modules/, quyền truy cập]
 * Trang không có trong bảng này thì không thể mở được.
 *
 * Quyền:
 *   guest - chỉ khi chưa đăng nhập
 *   self  - đã đăng nhập, được thao tác trên tài khoản của chính mình
 *   view  - đã đăng nhập; khách hàng chỉ được xem, admin được thêm/sửa/xoá
 *   admin - chỉ admin
 */
defined('APP_ROOT') || exit;

return [
    // 1. Tài khoản
    'login'             => ['auth/login.php', 'guest'],
    'logout'            => ['auth/logout.php', 'self'],
    'profile'           => ['auth/profile.php', 'self'],

    // 2. Tổng quan
    'dashboard'         => ['dashboard/index.php', 'view'],

    // 3. Danh mục → 4. Nhà cung cấp và người liên hệ
    'categories'        => ['categories/index.php', 'view'],
    'suppliers'         => ['suppliers/index.php', 'view'],
    'suppliers.view'    => ['suppliers/view.php', 'view'],
    'suppliers.form'    => ['suppliers/form.php', 'admin'],
    'suppliers.contacts' => ['suppliers/contacts.php', 'admin'],

    // 5. Giao dịch với nhà cung cấp
    'transactions'      => ['transactions/index.php', 'admin'],
    'transactions.form' => ['transactions/form.php', 'admin'],

    // 6. Đánh giá nhà cung cấp
    'evaluations'       => ['evaluations/index.php', 'view'],
    'evaluations.form'  => ['evaluations/form.php', 'admin'],

    // 7. Quản trị người dùng
    'users'             => ['users/index.php', 'admin'],
];
