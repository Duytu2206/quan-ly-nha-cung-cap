<?php
// Đổi mật khẩu của chính mình
defined('APP_ROOT') || exit;

$errors = [];
if (is_post()) {
    $old  = post('old_password');
    $new  = post('new_password');
    $conf = post('confirm_password');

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
        redirect(url('dashboard'));
    }
}

$pageTitle = 'Đổi mật khẩu';
require APP_ROOT . '/layouts/header.php';
?>
<?= page_header('Đổi mật khẩu', 'Mật khẩu mới cần có ít nhất 6 ký tự.') ?>
<div class="card form-narrow">
    <div class="card-body">
        <?= render_errors($errors) ?>
        <form method="post" action="<?= href('profile') ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="old_password">Mật khẩu hiện tại</label>
                <input type="password" id="old_password" name="old_password" class="form-control" autocomplete="current-password" required>
                <div class="invalid-feedback">Vui lòng nhập mật khẩu hiện tại.</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="new_password">Mật khẩu mới</label>
                <input type="password" id="new_password" name="new_password" class="form-control" minlength="6" autocomplete="new-password" required>
                <div class="invalid-feedback">Ít nhất 6 ký tự.</div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="confirm_password">Nhập lại mật khẩu mới</label>
                <input type="password" id="confirm_password" name="confirm_password" class="form-control" minlength="6" autocomplete="new-password" required>
                <div class="invalid-feedback">Ít nhất 6 ký tự.</div>
            </div>
            <button class="btn btn-primary w-100" type="submit">Lưu mật khẩu mới</button>
        </form>
    </div>
</div>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
