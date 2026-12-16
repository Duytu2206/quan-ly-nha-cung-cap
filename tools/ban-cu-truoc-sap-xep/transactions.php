<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo    = db();
$action = get('action');

// ----- Ghi nhận thanh toán -----
if ($action === 'pay') {
    require_post();
    $id     = (int)post('id');
    $amount = (float)post('amount');
    $q = $pdo->prepare('SELECT remaining_amount FROM supply_transactions WHERE transaction_id = ?');
    $q->execute([$id]);
    $remain = $q->fetchColumn();
    if ($remain === false) {
        flash('danger', 'Không tìm thấy giao dịch.');
    } elseif ($amount <= 0 || $amount > (float)$remain) {
        flash('danger', 'Số tiền thanh toán phải > 0 và không vượt quá số còn nợ (' . money($remain) . ').');
    } else {
        $pdo->prepare('UPDATE supply_transactions SET paid_amount = paid_amount + ? WHERE transaction_id = ?')->execute([$amount, $id]);
        flash('success', 'Đã ghi nhận thanh toán ' . money($amount) . '.');
    }
    redirect('transactions.php');
}

// ----- Xoá giao dịch (admin) -----
if ($action === 'delete') {
    require_post();
    require_admin();
    $id = (int)post('id');
    $q = $pdo->prepare('SELECT invoice_file_path FROM supply_transactions WHERE transaction_id = ?');
    $q->execute([$id]);
    $file = $q->fetchColumn();
    $pdo->prepare('DELETE FROM supply_transactions WHERE transaction_id = ?')->execute([$id]);
    delete_upload($file ?: null);
    flash('success', 'Đã xoá giao dịch.');
    redirect('transactions.php');
}

// ----- Bộ lọc -----
$keyword  = get('q');
$supplier = (int)get('supplier');
$status   = get('status');
$from     = get('from');
$to       = get('to');
$page     = max(1, (int)get('page', 1));
$perPage  = 10;

$where = [];
$params = [];
if ($keyword !== '') {
    $where[] = '(t.invoice_number LIKE ? OR t.note LIKE ?)';
    array_push($params, "%$keyword%", "%$keyword%");
}
if ($supplier) {
    $where[] = 't.supplier_id = ?';
    $params[] = $supplier;
}
if ($status === 'overdue') {
    $where[] = "t.payment_status <> 'paid' AND t.due_date < CURDATE()";
} elseif ($status === 'unpaid') {
    $where[] = "t.payment_status <> 'paid'";
} elseif (in_array($status, ['paid', 'partial'], true)) {
    $where[] = 't.payment_status = ?';
    $params[] = $status;
}
if ($from !== '') {
    $where[] = 't.transaction_date >= ?';
    $params[] = $from;
}
if ($to !== '') {
    $where[] = 't.transaction_date <= ?';
    $params[] = $to;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$sum = $pdo->prepare("SELECT COUNT(*) AS cnt, COALESCE(SUM(total_amount),0) AS total, COALESCE(SUM(paid_amount),0) AS paid,
                             COALESCE(SUM(remaining_amount),0) AS remain
                        FROM supply_transactions t $whereSql");
$sum->execute($params);
$summary = $sum->fetch();

$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare("
    SELECT t.*, s.supplier_name, s.supplier_code, u.full_name AS creator
      FROM supply_transactions t
      JOIN suppliers s ON s.supplier_id = t.supplier_id
      JOIN users u ON u.user_id = t.created_by
      $whereSql
     ORDER BY t.transaction_date DESC, t.transaction_id DESC
     LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$suppliers = $pdo->query('SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name')->fetchAll();

$pageTitle  = 'Giao dịch cung ứng';
$activeMenu = 'transactions';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Giao dịch cung ứng</h1>
    <a href="transaction_form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm giao dịch</a>
</div>

<form class="card card-body shadow-sm mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-3"><input type="text" name="q" class="form-control" placeholder="Số hoá đơn, ghi chú..." value="<?= e($keyword) ?>"></div>
        <div class="col-md-3">
            <select name="supplier" class="form-select">
                <option value="">-- Tất cả NCC --</option>
                <?= options($suppliers, $supplier, 'supplier_id', 'supplier_name') ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">-- Trạng thái TT --</option>
                <?php foreach (['paid' => 'Đã thanh toán', 'partial' => 'Một phần', 'unpaid' => 'Chưa thanh toán xong', 'overdue' => 'Quá hạn'] as $v => $l): ?>
                    <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-3">
            <div class="input-group">
                <input type="date" name="from" class="form-control" value="<?= e($from) ?>" title="Từ ngày">
                <input type="date" name="to" class="form-control" value="<?= e($to) ?>" title="Đến ngày">
            </div>
        </div>
        <div class="col-md-1 d-grid"><button class="btn btn-outline-primary">Lọc</button></div>
    </div>
</form>

<div class="row g-3 mb-3">
    <div class="col-md-4"><div class="card stat-card shadow-sm"><div class="card-body py-2">
        <div class="small text-body-secondary">Tổng giá trị (<?= $summary['cnt'] ?> HĐ)</div><div class="fs-5 fw-bold"><?= money($summary['total']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat-card border-success shadow-sm"><div class="card-body py-2">
        <div class="small text-body-secondary">Đã thanh toán</div><div class="fs-5 fw-bold text-success"><?= money($summary['paid']) ?></div></div></div></div>
    <div class="col-md-4"><div class="card stat-card border-danger shadow-sm"><div class="card-body py-2">
        <div class="small text-body-secondary">Còn nợ</div><div class="fs-5 fw-bold text-danger"><?= money($summary['remain']) ?></div></div></div></div>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr><th>Số HĐ</th><th>Nhà cung cấp</th><th>Ngày GD</th><th>Hạn TT</th>
                <th class="text-end">Tổng tiền</th><th class="text-end">Đã trả</th><th class="text-end">Còn nợ</th><th>Trạng thái</th><th>Người tạo</th><th class="text-end">Thao tác</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $t): $late = $t['payment_status'] !== 'paid' && $t['due_date'] < date('Y-m-d'); ?>
                <tr>
                    <td class="fw-semibold"><?= e($t['invoice_number']) ?>
                        <?php if ($t['invoice_file_path']): ?><a href="<?= e($t['invoice_file_path']) ?>" target="_blank" title="Xem file hoá đơn"><i class="bi bi-paperclip"></i></a><?php endif; ?>
                        <?php if ($t['note']): ?><div class="small text-body-secondary fw-normal"><?= e($t['note']) ?></div><?php endif; ?>
                    </td>
                    <td><a href="supplier_view.php?id=<?= $t['supplier_id'] ?>&tab=transactions" class="text-decoration-none"><?= e($t['supplier_name']) ?></a></td>
                    <td><?= fdate($t['transaction_date']) ?></td>
                    <td class="<?= $late ? 'text-danger fw-semibold' : '' ?>"><?= fdate($t['due_date']) ?><?= $late ? '<br><span class="badge text-bg-danger">Quá hạn</span>' : '' ?></td>
                    <td class="text-end"><?= money($t['total_amount']) ?></td>
                    <td class="text-end text-success"><?= money($t['paid_amount']) ?></td>
                    <td class="text-end text-danger"><?= money($t['remaining_amount']) ?></td>
                    <td><?= payment_status_badge($t['payment_status']) ?></td>
                    <td class="small"><?= e($t['creator']) ?></td>
                    <td class="text-end table-actions">
                        <?php if ($t['payment_status'] !== 'paid'): ?>
                        <button class="btn btn-sm btn-outline-success" title="Thanh toán" data-bs-toggle="modal" data-bs-target="#payModal"
                                data-id="<?= $t['transaction_id'] ?>" data-invoice="<?= e($t['invoice_number']) ?>" data-remain="<?= (float)$t['remaining_amount'] ?>">
                            <i class="bi bi-cash-coin"></i></button>
                        <?php endif; ?>
                        <a href="transaction_form.php?id=<?= $t['transaction_id'] ?>" class="btn btn-sm btn-outline-primary" title="Sửa"><i class="bi bi-pencil"></i></a>
                        <?php if (is_admin()): ?>
                        <button class="btn btn-sm btn-outline-danger" title="Xoá" data-confirm="Xoá giao dịch <?= e($t['invoice_number']) ?>?"
                                data-action="transactions.php?action=delete" data-id="<?= $t['transaction_id'] ?>"><i class="bi bi-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$rows): ?><tr><td colspan="10" class="text-center text-body-secondary py-4">Không có giao dịch nào.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white"><?= pagination((int)$summary['cnt'], $page, $perPage) ?></div>
</div>

<!-- Modal thanh toán -->
<div class="modal fade" id="payModal" tabindex="-1">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <form method="post" action="transactions.php?action=pay" class="modal-content">
            <?= csrf_field() ?>
            <input type="hidden" name="id" id="payId">
            <div class="modal-header"><h5 class="modal-title">Thanh toán <span id="payInvoice"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <label class="form-label">Số tiền (còn nợ: <b id="payRemainText"></b>)</label>
                <input type="number" name="amount" id="payAmount" class="form-control" min="1" step="any" required>
            </div>
            <div class="modal-footer"><button class="btn btn-success w-100"><i class="bi bi-check2 me-1"></i>Xác nhận</button></div>
        </form>
    </div>
</div>
<script>
document.getElementById('payModal').addEventListener('show.bs.modal', function (ev) {
    const b = ev.relatedTarget;
    document.getElementById('payId').value = b.dataset.id;
    document.getElementById('payInvoice').textContent = b.dataset.invoice;
    document.getElementById('payAmount').value = b.dataset.remain;
    document.getElementById('payAmount').max = b.dataset.remain;
    document.getElementById('payRemainText').textContent = Number(b.dataset.remain).toLocaleString('vi-VN') + ' ₫';
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
