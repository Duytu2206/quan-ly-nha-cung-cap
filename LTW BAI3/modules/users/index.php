<?php
// Quản lý người dùng (admin). Vai trò: admin hoặc khách hàng (customer).
defined('APP_ROOT') || exit;

$pdo    = db();
$action = get('action');
$me     = (int)current_user()['user_id'];

// ----- 1. Xử lý thêm / sửa / khoá -----
if (is_post()) {
    try {
        if ($action === 'toggle') {
            $id = (int)post('id');
            if ($id === $me) {
                throw new InvalidArgumentException('Không thể khoá tài khoản của chính bạn.');
            }
            $pdo->prepare('UPDATE users SET is_active = 1 - is_active WHERE user_id = ?')->execute([$id]);
            flash('success', 'Đã thay đổi trạng thái tài khoản.');
        } else {
            $id       = (int)post('user_id');
            $username = post('username');
            $fullName = post('full_name');
            $email    = post('email');
            $role     = post('role') === 'admin' ? 'admin' : 'customer';
            $password = post('password');

            if (!preg_match('/^[a-zA-Z0-9_.]{3,50}$/', $username)) {
                throw new InvalidArgumentException('Tên đăng nhập 3-50 ký tự (chữ, số, _ .).');
            }
            if ($fullName === '') {
                throw new InvalidArgumentException('Họ tên là bắt buộc.');
            }
            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new InvalidArgumentException('Email không hợp lệ.');
            }
            if ((!$id || $password !== '') && strlen($password) < 6) {
                throw new InvalidArgumentException('Mật khẩu tối thiểu 6 ký tự.');
            }
            if ($id === $me && $role !== 'admin') {
                throw new InvalidArgumentException('Không thể tự hạ quyền admin của chính bạn.');
            }

            if ($id) {
                $pdo->prepare('UPDATE users SET username=?, full_name=?, email=?, role=? WHERE user_id=?')
                    ->execute([$username, $fullName, $email ?: null, $role, $id]);
                if ($password !== '') {
                    $pdo->prepare('UPDATE users SET password_hash=? WHERE user_id=?')
                        ->execute([password_hash($password, PASSWORD_DEFAULT), $id]);
                }
                flash('success', 'Đã cập nhật người dùng.');
            } else {
                $pdo->prepare('INSERT INTO users (username, password_hash, full_name, email, role) VALUES (?,?,?,?,?)')
                    ->execute([$username, password_hash($password, PASSWORD_DEFAULT), $fullName, $email ?: null, $role]);
                flash('success', 'Đã tạo người dùng mới.');
            }
        }
    } catch (InvalidArgumentException $e) {
        flash('danger', $e->getMessage());
    } catch (PDOException $e) {
        flash('danger', ($e->errorInfo[1] ?? 0) == 1062 ? 'Tên đăng nhập đã tồn tại.' : db_error_message($e));
    }
    redirect(url('users'));
}

// ----- 2. Lấy dữ liệu -----
$users = $pdo->query('SELECT user_id, username, full_name, email, role, is_active FROM users ORDER BY role, full_name')->fetchAll();

// ----- 3. Giao diện -----
$pageTitle  = 'Người dùng';
$activeMenu = 'users';
require APP_ROOT . '/layouts/header.php';

echo page_header('Người dùng', 'Quản trị viên có toàn quyền; khách hàng chỉ được xem.',
    '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" data-record="{}"><i class="bi bi-person-plus me-1"></i>Thêm người dùng</button>');
?>
<div class="card">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr><th>Họ tên</th><th>Tên đăng nhập</th><th>Email</th><th>Vai trò</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr>
                    <td class="fw-medium"><?= e($u['full_name']) ?></td>
                    <td><?= e($u['username']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= $u['role'] === 'admin' ? pill('accent', 'Quản trị viên') : pill('muted', 'Khách hàng') ?></td>
                    <td><?= $u['is_active'] ? pill('good', 'Hoạt động') : pill('bad', 'Đã khoá') ?></td>
                    <td class="text-end table-actions">
                        <button class="btn btn-icon" title="Sửa" aria-label="Sửa <?= e($u['username']) ?>" data-bs-toggle="modal" data-bs-target="#userModal"
                                data-record="<?= e(json_encode($u)) ?>"><i class="bi bi-pencil"></i></button>
                        <?php if ((int)$u['user_id'] !== $me): ?>
                            <button class="btn btn-icon btn-icon-danger" title="<?= $u['is_active'] ? 'Khoá' : 'Mở khoá' ?>"
                                    aria-label="<?= $u['is_active'] ? 'Khoá' : 'Mở khoá' ?> <?= e($u['username']) ?>"
                                    data-confirm="<?= $u['is_active'] ? 'Khoá' : 'Mở khoá' ?> tài khoản <?= e($u['username']) ?>?"
                                    data-action="<?= href('users', ['action' => 'toggle']) ?>" data-id="<?= $u['user_id'] ?>">
                                <i class="bi bi-<?= $u['is_active'] ? 'lock' : 'unlock' ?>"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="uTitle" aria-hidden="true" data-record-modal data-pk="user_id">
    <div class="modal-dialog">
        <form method="post" action="<?= href('users', ['action' => 'save']) ?>" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="user_id">
            <div class="modal-header">
                <h2 class="modal-title" id="uTitle" data-add-text="Thêm người dùng" data-edit-text="Sửa người dùng">Người dùng</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="uUsername">Tên đăng nhập <span class="req">*</span></label>
                    <input type="text" name="username" id="uUsername" class="form-control" pattern="[a-zA-Z0-9_.]{3,50}" autocomplete="off" required>
                    <div class="invalid-feedback">3-50 ký tự (chữ, số, _ .).</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="uRole">Vai trò</label>
                    <select name="role" id="uRole" class="form-select" data-default="customer">
                        <option value="customer">Khách hàng (chỉ xem)</option>
                        <option value="admin">Quản trị viên</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label" for="uFullName">Họ tên <span class="req">*</span></label>
                    <input type="text" name="full_name" id="uFullName" class="form-control" maxlength="100" required>
                    <div class="invalid-feedback">Vui lòng nhập họ tên.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="uEmail">Email</label>
                    <input type="email" name="email" id="uEmail" class="form-control" maxlength="100">
                    <div class="invalid-feedback">Email không hợp lệ.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="uPassword">Mật khẩu
                        <span class="cell-sub" data-add-text="(tối thiểu 6 ký tự)" data-edit-text="(để trống nếu không đổi)"></span></label>
                    <input type="password" name="password" id="uPassword" class="form-control" minlength="6" autocomplete="new-password" data-required-on-add>
                    <div class="invalid-feedback">Mật khẩu tối thiểu 6 ký tự.</div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Huỷ</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
