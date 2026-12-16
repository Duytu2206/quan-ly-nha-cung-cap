<?php
// Khởi tạo: session + kết nối CSDL + hàm tiện ích + kiểm tra đăng nhập
session_start();

require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/functions.php';

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

function require_login(): void
{
    if (!current_user()) {
        flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        flash('danger', 'Bạn không có quyền truy cập chức năng này.');
        redirect('index.php');
    }
}

/**
 * Kiểm tra đăng nhập. Mật khẩu dữ liệu mẫu được lưu dạng "plain:xxx";
 * khi đăng nhập đúng lần đầu sẽ tự chuyển sang bcrypt bằng password_hash().
 */
function attempt_login(string $username, string $password): ?array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if (!$user || !$user['is_active']) {
        return null;
    }

    $hash = $user['password_hash'];
    if (str_starts_with($hash, 'plain:')) {
        $ok = hash_equals(substr($hash, 6), $password);
    } else {
        $ok = password_verify($password, $hash);
    }
    if (!$ok) {
        return null;
    }

    if (str_starts_with($hash, 'plain:') || password_needs_rehash($hash, PASSWORD_DEFAULT)) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
            ->execute([password_hash($password, PASSWORD_DEFAULT), $user['user_id']]);
    }

    unset($user['password_hash']);
    return $user;
}
