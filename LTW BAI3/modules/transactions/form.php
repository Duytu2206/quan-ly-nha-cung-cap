<?php
// Thêm / sửa giao dịch (admin)
defined('APP_ROOT') || exit;

$pdo = db();
$id  = (int)get('id');

// ----- 1. Dữ liệu ban đầu -----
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
        redirect(url('transactions'));
    }
} else {
    $next = (int)$pdo->query('SELECT COALESCE(MAX(transaction_id), 0) + 1 FROM supply_transactions')->fetchColumn();
    $t['invoice_number'] = 'HD' . date('Y') . '-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);
}

// ----- 2. Xử lý lưu -----
$errors = [];
if (is_post()) {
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

    // Không cho tạo giao dịch mới với nhà cung cấp trong danh sách đen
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
            redirect(url('transactions'));
        } catch (PDOException $e) {
            delete_upload($newFile);
            $t['invoice_file_path'] = $oldFile;
            $errors[] = db_error_message($e);
        }
    }
}

$suppliers = $pdo->query("SELECT supplier_id, CONCAT(supplier_code, ' - ', supplier_name) AS label, status FROM suppliers ORDER BY supplier_name")->fetchAll();

// ----- 3. Giao diện -----
$pageTitle  = $id ? 'Sửa giao dịch' : 'Thêm giao dịch';
$activeMenu = 'transactions';
require APP_ROOT . '/layouts/header.php';
?>
<?= back_link('transactions', [], 'Danh sách giao dịch') ?>
<?= page_header($pageTitle, '', $id ? payment_status_badge($t['payment_status'] ?? 'unpaid') : '') ?>
<?= render_errors($errors) ?>

<form method="post" action="<?= href('transactions.form', $id ? ['id' => $id] : []) ?>" enctype="multipart/form-data" class="card needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <h2 class="form-section">Hoá đơn</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-6">
                <label class="form-label" for="supplier_id">Nhà cung cấp <span class="req">*</span></label>
                <select id="supplier_id" name="supplier_id" class="form-select" required>
                    <option value="">Chọn nhà cung cấp</option>
                    <?php foreach ($suppliers as $s): $selected = (int)$t['supplier_id'] === (int)$s['supplier_id']; ?>
                        <option value="<?= $s['supplier_id'] ?>" <?= $selected ? 'selected' : '' ?> <?= $s['status'] === 'blacklisted' && !$selected ? 'disabled' : '' ?>>
                            <?= e($s['label']) ?><?= $s['status'] === 'blacklisted' ? ' (danh sách đen)' : '' ?></option>
                    <?php endforeach; ?>
                </select>
                <div class="invalid-feedback">Chọn nhà cung cấp.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="invoice_number">Số hoá đơn <span class="req">*</span></label>
                <input type="text" id="invoice_number" name="invoice_number" class="form-control" value="<?= e($t['invoice_number']) ?>" maxlength="50" required>
                <div class="invalid-feedback">Vui lòng nhập số hoá đơn.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="transaction_date">Ngày giao dịch <span class="req">*</span></label>
                <input type="date" id="transaction_date" name="transaction_date" class="form-control" value="<?= e($t['transaction_date']) ?>" required>
                <div class="invalid-feedback">Chọn ngày giao dịch.</div>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="due_date">Hạn thanh toán <span class="req">*</span></label>
                <input type="date" id="due_date" name="due_date" class="form-control" value="<?= e($t['due_date']) ?>" required>
                <div class="invalid-feedback">Chọn hạn thanh toán.</div>
            </div>
        </div>

        <h2 class="form-section">Số tiền</h2>
        <div class="row g-3 mb-4">
            <div class="col-md-4">
                <label class="form-label" for="total_amount">Tổng tiền (₫) <span class="req">*</span></label>
                <input type="number" name="total_amount" id="total_amount" class="form-control" value="<?= e($t['total_amount']) ?>" min="1" step="any" required>
                <div class="invalid-feedback">Tổng tiền phải lớn hơn 0.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="paid_amount">Đã thanh toán (₫)</label>
                <input type="number" name="paid_amount" id="paid_amount" class="form-control" value="<?= e($t['paid_amount']) ?>" min="0" step="any" required>
                <div class="invalid-feedback">Số tiền không hợp lệ.</div>
            </div>
            <div class="col-md-4">
                <div class="form-label">Còn lại</div>
                <div class="computed" id="remainPreview"></div>
            </div>
        </div>

        <h2 class="form-section">Kèm theo</h2>
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label" for="invoice_file">File hoá đơn (pdf, jpg, png, tối đa 5MB)</label>
                <input type="file" id="invoice_file" name="invoice_file" class="form-control" accept=".pdf,image/*">
                <?php if ($t['invoice_file_path']): ?>
                    <div class="form-text"><a href="<?= e($t['invoice_file_path']) ?>" target="_blank" rel="noopener"><i class="bi bi-paperclip"></i> File hiện tại</a></div>
                <?php endif; ?>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="note">Ghi chú</label>
                <input type="text" id="note" name="note" class="form-control" value="<?= e($t['note']) ?>" maxlength="255">
            </div>
        </div>
    </div>
    <div class="form-foot">
        <a href="<?= href('transactions') ?>" class="btn btn-light">Huỷ</a>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Lưu</button>
    </div>
</form>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
