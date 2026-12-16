<?php
// Đăng nhập và phân quyền. Hệ thống có 2 vai trò: admin (toàn quyền) và customer (chỉ xem).
defined('APP_ROOT') || exit;

/** Người đang đăng nhập, đọc lại từ CSDL để tài khoản bị khoá hoặc đổi quyền có hiệu lực ngay. */
function current_user(): ?array
{
    static $loaded = false;
    static $user = null;
    if (!$loaded) {
        $loaded = true;
        if (!empty($_SESSION['user_id'])) {
            $stmt = db()->prepare('SELECT user_id, username, full_name, email, role FROM users WHERE user_id = ? AND is_active = 1');
            $stmt->execute([(int)$_SESSION['user_id']]);
            $user = $stmt->fetch() ?: null;
            if (!$user) {
                unset($_SESSION['user_id']);
            }
        }
    }
    return $user;
}

function is_admin(): bool
{
    return (current_user()['role'] ?? '') === 'admin';
}

/** Kiểm tra quyền của trang theo bảng định tuyến; mọi yêu cầu POST đều phải có CSRF hợp lệ. */
function authorize(string $access): void
{
    if ($access === 'guest') {
        if (current_user()) {
            redirect(url('dashboard'));
        }
    } else {
        if (!current_user()) {
            flash('warning', 'Vui lòng đăng nhập để tiếp tục.');
            redirect(url('login'));
        }
        $isWrite = $_SERVER['REQUEST_METHOD'] === 'POST';
        if (!is_admin() && ($access === 'admin' || ($access === 'view' && $isWrite))) {
            flash('danger', 'Tài khoản khách hàng chỉ được xem, không có quyền thực hiện chức năng này.');
            redirect(url('dashboard'));
        }
    }
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        csrf_check();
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

/**
 * Điều kiện SQL lọc nhà cung cấp theo vai trò:
 * khách hàng không thấy nhà cung cấp trong danh sách đen.
 */
function visible_suppliers_sql(string $alias = 's'): string
{
    return is_admin() ? '1 = 1' : "$alias.status <> 'blacklisted'";
}
