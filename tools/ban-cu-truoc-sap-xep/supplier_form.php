<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$id  = (int)get('id');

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
        redirect('suppliers.php');
    }
} else {
    // Gợi ý mã NCC tiếp theo: NCC + số thứ tự 3 chữ số
    $next = (int)$pdo->query("SELECT COALESCE(MAX(CAST(SUBSTRING(supplier_code, 4) AS UNSIGNED)), 0) + 1 FROM suppliers WHERE supplier_code LIKE 'NCC%'")->fetchColumn();
    $supplier['supplier_code'] = 'NCC' . str_pad((string)$next, 3, '0', STR_PAD_LEFT);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['supplier_code', 'category_id', 'supplier_name', 'tax_code', 'email', 'phone', 'address', 'credit_limit', 'status'] as $f) {
        $supplier[$f] = post($f);
    }

    // ----- Validate phía server -----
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
            redirect('supplier_view.php?id=' . $id);
        } catch (PDOException $e) {
            delete_upload($newLogo);
            $supplier['logo_url'] = $oldLogo;
            $errors[] = db_error_message($e);
        }
    }
}

$categories = $pdo->query('SELECT category_id, category_name FROM supplier_categories ORDER BY category_name')->fetchAll();

$pageTitle  = $id ? 'Sửa nhà cung cấp' : 'Thêm nhà cung cấp';
$activeMenu = 'suppliers';
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="suppliers.php">Nhà cung cấp</a></li>
        <li class="breadcrumb-item active"><?= e($pageTitle) ?></li>
    </ol>
</nav>

<div class="card shadow-sm">
    <div class="card-header bg-white"><h5 class="mb-0"><?= e($pageTitle) ?></h5></div>
    <div class="card-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-3">
                    <label class="form-label">Mã NCC <span class="text-danger">*</span></label>
                    <input type="text" name="supplier_code" class="form-control" value="<?= e($supplier['supplier_code']) ?>" pattern="[A-Za-z0-9_\-]{2,20}" required>
                    <div class="invalid-feedback">2-20 ký tự chữ/số.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Tên nhà cung cấp <span class="text-danger">*</span></label>
                    <input type="text" name="supplier_name" class="form-control" value="<?= e($supplier['supplier_name']) ?>" maxlength="150" required>
                    <div class="invalid-feedback">Vui lòng nhập tên.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Danh mục <span class="text-danger">*</span></label>
                    <select name="category_id" class="form-select" required>
                        <option value="">-- Chọn --</option>
                        <?= options($categories, $supplier['category_id'], 'category_id', 'category_name') ?>
                    </select>
                    <div class="invalid-feedback">Chọn danh mục.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mã số thuế <span class="text-danger">*</span></label>
                    <input type="text" name="tax_code" class="form-control" value="<?= e($supplier['tax_code']) ?>" pattern="\d{10}(-\d{3})?" required>
                    <div class="invalid-feedback">10 số hoặc 10 số-3 số.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= e($supplier['email']) ?>" maxlength="100">
                    <div class="invalid-feedback">Email không hợp lệ.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Điện thoại</label>
                    <input type="text" name="phone" class="form-control" value="<?= e($supplier['phone']) ?>" pattern="[0-9+ ]{8,20}">
                    <div class="invalid-feedback">8-20 chữ số.</div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Hạn mức tín dụng (₫)</label>
                    <input type="number" name="credit_limit" class="form-control" value="<?= e($supplier['credit_limit']) ?>" min="0" step="1000" required>
                </div>
                <div class="col-md-9">
                    <label class="form-label">Địa chỉ</label>
                    <input type="text" name="address" class="form-control" value="<?= e($supplier['address']) ?>" maxlength="255">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Trạng thái</label>
                    <select name="status" class="form-select">
                        <option value="active" <?= $supplier['status'] === 'active' ? 'selected' : '' ?>>Đang hợp tác</option>
                        <option value="inactive" <?= $supplier['status'] === 'inactive' ? 'selected' : '' ?>>Ngừng hợp tác</option>
                        <option value="blacklisted" <?= $supplier['status'] === 'blacklisted' ? 'selected' : '' ?>>Danh sách đen</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Logo (jpg, png, gif, webp - tối đa 2MB)</label>
                    <input type="file" name="logo" id="logo" class="form-control" accept="image/*">
                    <?php if ($supplier['logo_url']): ?>
                        <div class="form-check mt-2">
                            <input class="form-check-input" type="checkbox" name="remove_logo" value="1" id="removeLogo">
                            <label class="form-check-label" for="removeLogo">Xoá logo hiện tại</label>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <img id="logoPreview" src="<?= e($supplier['logo_url']) ?>" class="logo-thumb logo-lg <?= $supplier['logo_url'] ? '' : 'd-none' ?>" alt="logo">
                </div>
            </div>
            <hr>
            <div class="d-flex gap-2 justify-content-end">
                <a href="<?= $id ? 'supplier_view.php?id=' . $id : 'suppliers.php' ?>" class="btn btn-secondary">Huỷ</a>
                <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Lưu</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
