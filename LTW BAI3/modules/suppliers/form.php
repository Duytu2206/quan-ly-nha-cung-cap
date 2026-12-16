<?php
// Thêm / sửa nhà cung cấp (admin)
defined('APP_ROOT') || exit;

$pdo = db();
$id  = (int)get('id');

// ----- 1. Dữ liệu ban đầu -----
$supplier = [
    'supplier_code' => '', 'category_id' => '', 'supplier_name' => '', 'tax_code' => '',
    'email' => '', 'phone' => '', 'address' => '', 'logo_url' => '', 'credit_limit' => 0, 'status' => 'active',
];
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM suppliers WHERE supplier_id = ?');
    $stmt->execute([$id]);
    $supplier = $stmt->fetch();
    if (!$supplier) {
        flash('danger', 'Không tìm thấy nhà cung cấp.');
        redirect(url('suppliers'));
    }
} else {
    // Gợi ý mã NCC tiếp theo: NCC + số thứ tự 3 chữ số
    $next = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(supplier_code, 4) AS UNSIGNED)), 0) + 1 FROM suppliers WHERE supplier_code LIKE 'NCC%'")->fetchColumn();
    $supplier['supplier_code'] = 'NCC' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
}

// ----- 2. Xử lý lưu -----
$errors = [];
if (is_post()) {
    foreach (['supplier_code', 'category_id', 'supplier_name', 'tax_code', 'email', 'phone', 'address', 'credit_limit', 'status'] as $f) {
        $supplier[$f] = post($f);
    }

    if (!preg_match('/^[A-Za-z0-9_-]{2,20}$/', $supplier['supplier_code'])) {
        $errors[] = 'Mã NCC gồm 2-20 ký tự chữ, số, gạch ngang.';
    }
    if ($supplier['supplier_name'] === '') {
        $errors[] = 'Tên nhà cung cấp là bắt buộc.';
    }
    if (!preg_match('/^\d{10}(-\d{3})?$/', $supplier['tax_code'])) {
        $errors[] = 'Mã số thuế gồm 10 số (hoặc 10 số + "-" + 3 số).';
    }
    if ($supplier['email'] !== '' && !filter_var($supplier['email'], FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'Email không hợp lệ.';
    }
    if ($supplier['phone'] !== '' && !preg_match('/^[0-9+ ]{8,20}$/', $supplier['phone'])) {
        $errors[] = 'Số điện thoại không hợp lệ.';
    }
    if (!is_numeric($supplier['credit_limit']) || $supplier['credit_limit'] < 0) {
        $errors[] = 'Hạn mức tín dụng phải là số >= 0.';
    }
    if (!in_array($supplier['status'], ['active', 'inactive', 'blacklisted'], true)) {
        $errors[] = 'Trạng thái không hợp lệ.';
    }

    $newLogo = null;
    if (!$errors) {
        try {
            $newLogo = upload_file('logo', 'logos', ['jpg', 'jpeg', 'png', 'gif', 'webp'], 2 * 1048576);
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (!$errors) {
        $oldLogo = $supplier['logo_url'];
        if ($newLogo) {
            $supplier['logo_url'] = $newLogo;
        } elseif (post('remove_logo')) {
            $supplier['logo_url'] = null;
        }
        $data = [
            $supplier['supplier_code'], (int)$supplier['category_id'], $supplier['supplier_name'], $supplier['tax_code'],
            $supplier['email'] ?: null, $supplier['phone'] ?: null, $supplier['address'] ?: null,
            $supplier['logo_url'] ?: null, $supplier['credit_limit'], $supplier['status'],
        ];
        try {
            if ($id) {
                $data[] = $id;
                $pdo->prepare('UPDATE suppliers SET supplier_code=?, category_id=?, supplier_name=?, tax_code=?, email=?, phone=?,
                               address=?, logo_url=?, credit_limit=?, status=? WHERE supplier_id=?')->execute($data);
                if ($oldLogo && $oldLogo !== $supplier['logo_url']) {
                    delete_upload($oldLogo);
                }
                flash('success', 'Đã cập nhật nhà cung cấp.');
            } else {
                $pdo->prepare('INSERT INTO suppliers (supplier_code, category_id, supplier_name, tax_code, email, phone, address, logo_url, credit_limit, status)
                               VALUES (?,?,?,?,?,?,?,?,?,?)')->execute($data);
                $id = (int)$pdo->lastInsertId();
                flash('success', 'Đã thêm nhà cung cấp mới.');
            }
            redirect(url('suppliers.view', ['id' => $id]));
        } catch (PDOException $e) {
            delete_upload($newLogo);
            $supplier['logo_url'] = $oldLogo;
            $errors[] = db_error_message($e);
        }
    }
}

$categories = $pdo->query('SELECT category_id, category_name FROM supplier_categories ORDER BY category_name')->fetchAll();

// ----- 3. Giao diện -----
$pageTitle  = $id ? 'Sửa nhà cung cấp' : 'Thêm nhà cung cấp';
$activeMenu = 'suppliers';
require APP_ROOT . '/layouts/header.php';
?>
<?= $id ? back_link('suppliers.view', ['id' => $id], 'Chi tiết nhà cung cấp') : back_link('suppliers', [], 'Danh sách nhà cung cấp') ?>
<?= page_header($pageTitle) ?>
<?= render_errors($errors) ?>

<form method="post" action="<?= href('suppliers.form', $id ? ['id' => $id] : []) ?>" enctype="multipart/form-data" class="card needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <h2 class="form-section">Thông tin chung</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-3">
                <label class="form-label" for="supplier_code">Mã NCC <span class="req">*</span></label>
                <input type="text" id="supplier_code" name="supplier_code" class="form-control" value="<?= e($supplier['supplier_code']) ?>" pattern="[A-Za-z0-9_\-]{2,20}" required>
                <div class="invalid-feedback">2-20 ký tự chữ/số.</div>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="supplier_name">Tên nhà cung cấp <span class="req">*</span></label>
                <input type="text" id="supplier_name" name="supplier_name" class="form-control" value="<?= e($supplier['supplier_name']) ?>" maxlength="150" required>
                <div class="invalid-feedback">Vui lòng nhập tên.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="category_id">Danh mục <span class="req">*</span></label>
                <select id="category_id" name="category_id" class="form-select" required>
                    <option value="">Chọn danh mục</option>
                    <?= options($categories, $supplier['category_id'], 'category_id', 'category_name') ?>
                </select>
                <div class="invalid-feedback">Chọn danh mục.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="tax_code">Mã số thuế <span class="req">*</span></label>
                <input type="text" id="tax_code" name="tax_code" class="form-control" value="<?= e($supplier['tax_code']) ?>" pattern="\d{10}(-\d{3})?" required>
                <div class="invalid-feedback">10 số hoặc 10 số-3 số.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="status">Trạng thái</label>
                <select id="status" name="status" class="form-select">
                    <option value="active" <?= $supplier['status'] === 'active' ? 'selected' : '' ?>>Đang hợp tác</option>
                    <option value="inactive" <?= $supplier['status'] === 'inactive' ? 'selected' : '' ?>>Ngừng hợp tác</option>
                    <option value="blacklisted" <?= $supplier['status'] === 'blacklisted' ? 'selected' : '' ?>>Danh sách đen</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="credit_limit">Hạn mức tín dụng (₫)</label>
                <input type="number" id="credit_limit" name="credit_limit" class="form-control" value="<?= e($supplier['credit_limit']) ?>" min="0" step="1000" required>
                <div class="invalid-feedback">Phải là số từ 0 trở lên.</div>
            </div>
        </div>

        <h2 class="form-section">Liên hệ</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" name="email" class="form-control" value="<?= e($supplier['email']) ?>" maxlength="100">
                <div class="invalid-feedback">Email không hợp lệ.</div>
            </div>
            <div class="col-md-3">
                <label class="form-label" for="phone">Điện thoại</label>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= e($supplier['phone']) ?>" pattern="[0-9+ ]{8,20}">
                <div class="invalid-feedback">8-20 chữ số.</div>
            </div>
            <div class="col-md-5">
                <label class="form-label" for="address">Địa chỉ</label>
                <input type="text" id="address" name="address" class="form-control" value="<?= e($supplier['address']) ?>" maxlength="255">
            </div>
        </div>

        <h2 class="form-section">Logo</h2>
        <div class="logo-field">
            <img id="logoPreview" src="<?= e($supplier['logo_url']) ?>" class="logo logo-lg <?= $supplier['logo_url'] ? '' : 'd-none' ?>" alt="Xem trước logo">
            <div class="flex-grow-1">
                <label class="form-label" for="logo">Chọn ảnh (jpg, png, gif, webp, tối đa 2MB)</label>
                <input type="file" name="logo" id="logo" class="form-control" accept="image/*">
                <?php if ($supplier['logo_url']): ?>
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                        <label class="form-check-label" for="removeLogo">Xoá logo hiện tại</label>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <div class="form-foot">
        <a href="<?= $id ? href('suppliers.view', ['id' => $id]) : href('suppliers') ?>" class="btn btn-light">Huỷ</a>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Lưu</button>
    </div>
</form>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
