<?php
require_once __DIR__ . '/includes/auth.php';
require_admin();

$pdo    = db();
$action = get('action');
$me     = (int)current_user()['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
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
            $role     = post('role') === 'admin' ? 'admin' : 'staff';
            $password = (string)post('password');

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
                if ($id === $me) {
                    $_SESSION['user']['full_name'] = $fullName;
                    $_SESSION['user']['username']  = $username;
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
        flash('danger', $e->errorInfo[1] == 1062 ? 'Tên đăng nhập đã tồn tại.' : db_error_message($e));
    }
    redirect('users.php');
}

$users = $pdo->query('
    SELECT u.user_id, u.username, u.full_name, u.email, u.role, u.is_active, u.created_at,
           (SELECT COUNT(*) FROM supply_transactions t WHERE t.created_by = u.user_id) AS trans_count,
           (SELECT COUNT(*) FROM supplier_evaluations e WHERE e.evaluated_by = u.user_id) AS eval_count
      FROM users u ORDER BY u.user_id')->fetchAll();

$pageTitle  = 'Người dùng';
$activeMenu = 'users';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Người dùng</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#userModal" data-user="{}"><i class="bi bi-person-plus me-1"></i>Thêm người dùng</button>
</div>
<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr><th>#</th><th>Tên đăng nhập</th><th>Họ tên</th><th>Email</th><th>Vai trò</th>
                <th class="text-center">Giao dịch</th><th class="text-center">Đánh giá</th><th>Trạng thái</th><th class="text-end">Thao tác</th></tr>
            </thead>
            <tbody>
            <?php foreach ($users as $u): ?>
                <tr class="<?= $u['is_active'] ? '' : 'table-secondary' ?>">
                    <td><?= $u['user_id'] ?></td>
                    <td class="fw-semibold"><?= e($u['username']) ?></td>
                    <td><?= e($u['full_name']) ?></td>
                    <td><?= e($u['email']) ?></td>
                    <td><?= $u['role'] === 'admin' ? '<span class="badge text-bg-dark">Admin</span>' : '<span class="badge text-bg-info">Nhân viên</span>' ?></td>
                    <td class="text-center"><?= $u['trans_count'] ?></td>
                    <td class="text-center"><?= $u['eval_count'] ?></td>
                    <td><?= $u['is_active'] ? '<span class="badge text-bg-success">Hoạt động</span>' : '<span class="badge text-bg-secondary">Đã khoá</span>' ?></td>
                    <td class="text-end table-actions">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#userModal"
                                data-user="<?= e(json_encode($u)) ?>"><i class="bi bi-pencil"></i></button>
                        <?php if ((int)$u['user_id'] !== $me): ?>
                        <button class="btn btn-sm btn-outline-<?= $u['is_active'] ? 'warning' : 'success' ?>"
                                data-confirm="<?= $u['is_active'] ? 'Khoá' : 'Mở khoá' ?> tài khoản <?= e($u['username']) ?>?"
                                data-action="users.php?action=toggle" data-id="<?= $u['user_id'] ?>">
                            <i class="bi bi-<?= $u['is_active'] ? 'lock' : 'unlock' ?>"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<p class="small text-body-secondary mt-2">Người dùng đã tạo giao dịch/đánh giá không thể xoá (ràng buộc RESTRICT) — hãy dùng chức năng khoá tài khoản.</p>

<div class="modal fade" id="userModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="users.php?action=save" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="user_id" id="uId">
            <div class="modal-header"><h5 class="modal-title" id="uTitle">Người dùng</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">Tên đăng nhập <span class="text-danger">*</span></label>
                    <input type="text" name="username" id="uUsername" class="form-control" pattern="[a-zA-Z0-9_.]{3,50}" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Vai trò</label>
                    <select name="role" id="uRole" class="form-select">
                        <option value="staff">Nhân viên</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label">Họ tên <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" id="uFullName" class="form-control" maxlength="100" required>
                </div>
                <div class="col-12">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="uEmail" class="form-control" maxlength="100">
                </div>
                <div class="col-12">
                    <label class="form-label">Mật khẩu <span id="uPwdHint" class="text-body-secondary small"></span></label>
                    <input type="password" name="password" id="uPassword" class="form-control" minlength="6">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Huỷ</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('userModal').addEventListener('show.bs.modal', function (ev) {
    const u = JSON.parse(ev.relatedTarget.dataset.user || '{}');
    const isEdit = !!u.user_id;
    document.getElementById('uId').value       = u.user_id || '';
    document.getElementById('uUsername').value = u.username || '';
    document.getElementById('uFullName').value = u.full_name || '';
    document.getElementById('uEmail').value    = u.email || '';
    document.getElementById('uRole').value     = u.role || 'staff';
    document.getElementById('uPassword').value = '';
    document.getElementById('uPassword').required = !isEdit;
    document.getElementById('uPwdHint').textContent = isEdit ? '(để trống nếu không đổi)' : '(tối thiểu 6 ký tự)';
    document.getElementById('uTitle').textContent = isEdit ? 'Sửa người dùng' : 'Thêm người dùng';
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
