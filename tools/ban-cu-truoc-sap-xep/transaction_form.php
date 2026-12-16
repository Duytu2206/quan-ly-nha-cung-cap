<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$id  = (int)get('id');

$t = [
    'supplier_id' => (int)get('supplier_id'), 'invoice_number' => '', 'transaction_date' => date('Y-m-d'),
    'due_date' => date('Y-m-d', strtotime('+30 days')), 'total_amount' => '', 'paid_amount' => 0,
    'invoice_file_path' => '', 'note' => '',
];
if ($id) {
    $q = $pdo->prepare('SELECT * FROM supply_transactions WHERE transaction_id = ?');
    $q->execute([$id]);
    $t = $q->fetch();
    if (!$t) {
        flash('danger', 'Không tìm thấy giao dịch.');
        redirect('transactions.php');
    }
} else {
    $next = (int)$pdo->query('SELECT COALESCE(MAX(transaction_id), 0) + 1 FROM supply_transactions')->fetchColumn();
    $t['invoice_number'] = 'HD' . date('Y') . '-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['supplier_id', 'invoice_number', 'transaction_date', 'due_date', 'total_amount', 'paid_amount', 'note'] as $f) {
        $t[$f] = post($f);
    }
    if (!(int)$t['supplier_id']) {
        $errors[] = 'Vui lòng chọn nhà cung cấp.';
    }
    if ($t['invoice_number'] === '') {
        $errors[] = 'Số hoá đơn là bắt buộc.';
    }
    if (!strtotime($t['transaction_date']) || !strtotime($t['due_date'])) {
        $errors[] = 'Ngày không hợp lệ.';
    } elseif ($t['due_date'] < $t['transaction_date']) {
        $errors[] = 'Hạn thanh toán phải sau hoặc bằng ngày giao dịch.';
    }
    if (!is_numeric($t['total_amount']) || $t['total_amount'] <= 0) {
        $errors[] = 'Tổng tiền phải lớn hơn 0.';
    }
    if (!is_numeric($t['paid_amount']) || $t['paid_amount'] < 0) {
        $errors[] = 'Số tiền đã trả không hợp lệ.';
    } elseif (is_numeric($t['total_amount']) && $t['paid_amount'] > $t['total_amount']) {
        $errors[] = 'Số tiền đã trả không được lớn hơn tổng tiền.';
    }

    // Không cho tạo giao dịch mới với NCC bị đưa vào danh sách đen
    if (!$errors && !$id) {
        $q = $pdo->prepare('SELECT status FROM suppliers WHERE supplier_id = ?');
        $q->execute([(int)$t['supplier_id']]);
        if ($q->fetchColumn() === 'blacklisted') {
            $errors[] = 'Nhà cung cấp này đang trong danh sách đen, không thể tạo giao dịch mới.';
        }
    }

    $newFile = null;
    if (!$errors) {
        try {
            $newFile = upload_file('invoice_file', 'invoices', ['pdf', 'jpg', 'jpeg', 'png']);
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (!$errors) {
        $oldFile = $t['invoice_file_path'];
        if ($newFile) {
            $t['invoice_file_path'] = $newFile;
        }
        $data = [(int)$t['supplier_id'], $t['invoice_number'], $t['transaction_date'], $t['due_date'],
                 $t['total_amount'], $t['paid_amount'], $t['invoice_file_path'] ?: null, $t['note'] ?: null];
        try {
            if ($id) {
                $data[] = $id;
                $pdo->prepare('UPDATE supply_transactions SET supplier_id=?, invoice_number=?, transaction_date=?, due_date=?,
                               total_amount=?, paid_amount=?, invoice_file_path=?, note=? WHERE transaction_id=?')->execute($data);
                if ($newFile && $oldFile) {
                    delete_upload($oldFile);
                }
                flash('success', 'Đã cập nhật giao dịch.');
            } else {
                $data[] = current_user()['user_id'];
                $pdo->prepare('INSERT INTO supply_transactions (supplier_id, invoice_number, transaction_date, due_date,
                               total_amount, paid_amount, invoice_file_path, note, created_by) VALUES (?,?,?,?,?,?,?,?,?)')->execute($data);
                flash('success', 'Đã thêm giao dịch mới.');
            }
            redirect('transactions.php');
        } catch (PDOException $e) {
            delete_upload($newFile);
            $t['invoice_file_path'] = $oldFile;
            $errors[] = db_error_message($e);
        }
    }
}

$suppliers = $pdo->query("SELECT supplier_id, CONCAT(supplier_code, ' - ', supplier_name) AS label, status FROM suppliers ORDER BY supplier_name")->fetchAll();

$pageTitle  = $id ? 'Sửa giao dịch' : 'Thêm giao dịch';
$activeMenu = 'transactions';
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="transactions.php">Giao dịch</a></li>
        <li class="breadcrumb-item active"><?= e($pageTitle) ?></li>
    </ol>
</nav>
<div class="card shadow-sm">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h5 class="mb-0"><?= e($pageTitle) ?></h5>
        <?php if ($id): ?><?= payment_status_badge($t['payment_status']) ?><?php endif; ?>
    </div>
    <div class="card-body">
        <?php if ($errors): ?>
            <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
        <?php endif; ?>
        <form method="post" enctype="multipart/form-data" class="needs-validation" novalidate>
            <?= csrf_field() ?>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Nhà cung cấp <span class="text-danger">*</span></label>
                    <select name="supplier_id" class="form-select" required>
                        <option value="">-- Chọn nhà cung cấp --</option>
                        <?php foreach ($suppliers as $s): ?>
                            <option value="<?= $s['supplier_id'] ?>" <?= (int)$t['supplier_id'] === (int)$s['supplier_id'] ? 'selected' : '' ?>
                                <?= $s['status'] === 'blacklisted' && (int)$t['supplier_id'] !== (int)$s['supplier_id'] ? 'disabled' : '' ?>>
                                <?= e($s['label']) ?><?= $s['status'] === 'blacklisted' ? ' (danh sách đen)' : '' ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="invalid-feedback">Chọn nhà cung cấp.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Số hoá đơn <span class="text-danger">*</span></label>
                    <input type="text" name="invoice_number" class="form-control" value="<?= e($t['invoice_number']) ?>" maxlength="50" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Ngày giao dịch <span class="text-danger">*</span></label>
                    <input type="date" name="transaction_date" class="form-control" value="<?= e($t['transaction_date']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Hạn thanh toán <span class="text-danger">*</span></label>
                    <input type="date" name="due_date" class="form-control" value="<?= e($t['due_date']) ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tổng tiền (₫) <span class="text-danger">*</span></label>
                    <input type="number" name="total_amount" id="total_amount" class="form-control" value="<?= e($t['total_amount']) ?>" min="1" step="any" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Đã thanh toán (₫)</label>
                    <input type="number" name="paid_amount" id="paid_amount" class="form-control" value="<?= e($t['paid_amount']) ?>" min="0" step="any" required>
                    <div class="form-text">Còn lại: <b id="remainPreview"></b> (cột tự tính trong CSDL)</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">File hoá đơn (pdf, jpg, png - tối đa 5MB)</label>
                    <input type="file" name="invoice_file" class="form-control" accept=".pdf,image/*">
                    <?php if ($t['invoice_file_path']): ?>
                        <div class="form-text"><a href="<?= e($t['invoice_file_path']) ?>" target="_blank"><i class="bi bi-paperclip"></i> File hiện tại</a></div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Ghi chú</label>
                    <input type="text" name="note" class="form-control" value="<?= e($t['note']) ?>" maxlength="255">
                </div>
            </div>
            <hr>
            <div class="d-flex justify-content-end gap-2">
                <a href="transactions.php" class="btn btn-secondary">Huỷ</a>
                <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Lưu</button>
            </div>
        </form>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
