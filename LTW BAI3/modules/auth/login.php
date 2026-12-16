<?php
// Đăng nhập
defined('APP_ROOT') || exit;

$error = '';
$username = '';
if (is_post()) {
    $username = post('username');
    $password = post('password');
    if ($username === '' || $password === '') {
        $error = 'Vui lòng nhập tên đăng nhập và mật khẩu.';
    } elseif ($user = attempt_login($username, $password)) {
        session_regenerate_id(true);
        $_SESSION['user_id'] = $user['user_id'];
        flash('success', 'Xin chào ' . $user['full_name'] . '!');
        redirect(url('dashboard'));
    } else {
        $error = 'Sai tên đăng nhập/mật khẩu hoặc tài khoản đã bị khoá.';
    }
}

$pageTitle = 'Đăng nhập';
require APP_ROOT . '/layouts/head.php';
?>
<body class="login-page">
<section class="login-brand" aria-hidden="true">
    <div class="sidebar-brand">
        <span class="brand-mark"><i class="bi bi-truck"></i></span>
        <span>Nhà Cung Cấp</span>
    </div>
    <div>
        <h2>Mọi nhà cung cấp, một nơi để theo dõi.</h2>
        <ul class="login-points">
            <li><i class="bi bi-building"></i>Danh bạ nhà cung cấp và người liên hệ</li>
            <li><i class="bi bi-star"></i>Điểm đánh giá chất lượng, giao hàng, dịch vụ</li>
            <li><i class="bi bi-receipt"></i>Giao dịch và công nợ cho quản trị viên</li>
        </ul>
    </div>
</section>

<main class="login-main">
    <div class="login-box">
        <h1>Đăng nhập</h1>
        <p class="login-sub">Nhập tài khoản để tiếp tục.</p>
        <?= render_flash() ?>
        <?php if ($error): ?>
            <div class="alert alert-danger" role="alert"><i class="bi bi-x-circle me-2"></i><?= e($error) ?></div>
        <?php endif; ?>
        <form method="post" action="<?= href('login') ?>" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="mb-3">
                <label class="form-label" for="username">Tên đăng nhập</label>
                <input type="text" class="form-control form-control-lg" id="username" name="username" value="<?= e($username) ?>" autocomplete="username" required autofocus>
                <div class="invalid-feedback">Vui lòng nhập tên đăng nhập.</div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="password">Mật khẩu</label>
                <input type="password" class="form-control form-control-lg" id="password" name="password" autocomplete="current-password" required>
                <div class="invalid-feedback">Vui lòng nhập mật khẩu.</div>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit">Đăng nhập</button>
        </form>
        <div class="login-demo">
            <div class="login-demo-title">Tài khoản mẫu (mật khẩu <b>123456</b>)</div>
            <div><b>admin</b> &ndash; quản trị, toàn quyền</div>
            <div><b>khachhang1</b> &ndash; khách hàng, chỉ xem</div>
        </div>
    </div>
</main>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
