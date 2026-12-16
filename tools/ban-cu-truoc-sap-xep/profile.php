<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $old  = (string)post('old_password');
    $new  = (string)post('new_password');
    $conf = (string)post('confirm_password');

    if (!attempt_login(current_user()['username'], $old)) {
        $errors[] = 'Mật khẩu hiện tại không đúng.';
    }
    if (strlen($new) < 6) {
        $errors[] = 'Mật khẩu mới phải có ít nhất 6 ký tự.';
    }
    if ($new !== $conf) {
        $errors[] = 'Xác nhận mật khẩu không khớp.';
    }
    if (!$errors) {
        db()->prepare('UPDATE users SET password_hash = ? WHERE user_id = ?')
            ->execute([password_hash($new, PASSWORD_DEFAULT), current_user()['user_id']]);
        flash('success', 'Đổi mật khẩu thành công.');
        redirect('index.php');
    }
}

$pageTitle = 'Đổi mật khẩu';
require __DIR__ . '/includes/header.php';
?>
<div class="row justify-content-center">
    <div class="col-md-6 col-lg-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><h5 class="mb-0"><i class="bi bi-key me-2"></i>Đổi mật khẩu</h5></div>
            <div class="card-body">
                <?php foreach ($errors as $err): ?>
                    <div class="alert alert-danger py-2"><?= e($err) ?></div>
                <?php endforeach; ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu hiện tại</label>
                        <input type="password" name="old_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Mật khẩu mới</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                        <div class="invalid-feedback">Ít nhất 6 ký tự.</div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Nhập lại mật khẩu mới</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                    <button class="btn btn-primary w-100">Lưu</button>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
