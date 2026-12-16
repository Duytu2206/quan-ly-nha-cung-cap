<?php
// Giao dịch cung ứng (admin)
defined('APP_ROOT') || exit;

$pdo    = db();
$action = get('action');

// ----- 1. Ghi nhận thanh toán -----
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
    redirect(url('transactions'));
}

// ----- 2. Xoá giao dịch -----
if ($action === 'delete') {
    require_post();
    $id = (int)post('id');
    $q = $pdo->prepare('SELECT invoice_file_path FROM supply_transactions WHERE transaction_id = ?');
    $q->execute([$id]);
    $file = $q->fetchColumn();
    $pdo->prepare('DELETE FROM supply_transactions WHERE transaction_id = ?')->execute([$id]);
    delete_upload($file ?: null);
    flash('success', 'Đã xoá giao dịch.');
    redirect(url('transactions'));
}

// ----- 3. Bộ lọc + phân trang -----
$keyword  = get('q');
$supplier = (int)get('supplier');
$status   = get('status');
$from     = get('from');
$to       = get('to');
$page     = max(1, (int)get('page', '1'));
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
    SELECT t.*, s.supplier_name, s.supplier_code
      FROM supply_transactions t
      JOIN suppliers s ON s.supplier_id = t.supplier_id
      $whereSql
     ORDER BY t.transaction_date DESC, t.transaction_id DESC
     LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$suppliers = $pdo->query('SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name')->fetchAll();

// ----- 4. Giao diện -----
$pageTitle  = 'Giao dịch cung ứng';
$activeMenu = 'transactions';
require APP_ROOT . '/layouts/header.php';

echo page_header('Giao dịch', 'Hoá đơn và thanh toán với nhà cung cấp.',
    '<a href="' . href('transactions.form') . '" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm giao dịch</a>');
?>
<div class="stat-grid stat-grid-3">
    <?= stat_card('Tổng giá trị', money($summary['total']), 'cash-stack', 'accent', $summary['cnt'] . ' hoá đơn') ?>
    <?= stat_card('Đã thanh toán', money($summary['paid']), 'check2-circle', 'good') ?>
    <?= stat_card('Còn nợ', money($summary['remain']), 'wallet2', 'bad') ?>
</div>

<form class="filter-bar" method="get" action="index.php">
    <?= route_field('transactions') ?>
    <div class="filter-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" class="form-control" placeholder="Số hoá đơn, ghi chú" aria-label="Tìm kiếm" value="<?= e($keyword) ?>">
    </div>
    <select name="supplier" class="form-select" aria-label="Nhà cung cấp">
        <option value="">Tất cả nhà cung cấp</option>
        <?= options($suppliers, $supplier, 'supplier_id', 'supplier_name') ?>
    </select>
    <select name="status" class="form-select" aria-label="Trạng thái thanh toán">
        <option value="">Mọi trạng thái</option>
        <?php foreach (['paid' => 'Đã thanh toán', 'partial' => 'Một phần', 'unpaid' => 'Chưa thanh toán xong', 'overdue' => 'Quá hạn'] as $v => $l): ?>
            <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
    </select>
    <input type="date" name="from" class="form-control" value="<?= e($from) ?>" title="Từ ngày" aria-label="Từ ngày">
    <input type="date" name="to" class="form-control" value="<?= e($to) ?>" title="Đến ngày" aria-label="Đến ngày">
    <button class="btn btn-outline-primary" type="submit">Lọc</button>
</form>

<div class="card">
    <?php if ($rows): ?>
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
            <tr><th>Số hoá đơn</th><th>Nhà cung cấp</th><th>Hạn thanh toán</th>
                <th class="text-end">Tổng tiền</th><th class="text-end">Còn nợ</th><th class="text-end">Thao tác</th></tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $t): $late = $t['payment_status'] !== 'paid' && $t['due_date'] < date('Y-m-d'); ?>
                <tr>
                    <td class="fw-medium text-nowrap"><?= e($t['invoice_number']) ?>
                        <?php if ($t['invoice_file_path']): ?><a href="<?= e($t['invoice_file_path']) ?>" target="_blank" rel="noopener" title="Xem file hoá đơn" aria-label="Xem file hoá đơn"><i class="bi bi-paperclip"></i></a><?php endif; ?>
                        <?php if ($t['note']): ?><div class="cell-sub fw-normal text-wrap"><?= e($t['note']) ?></div><?php endif; ?>
                    </td>
                    <td><a href="<?= href('suppliers.view', ['id' => $t['supplier_id'], 'tab' => 'transactions']) ?>" class="row-title"><?= e($t['supplier_name']) ?></a></td>
                    <td class="text-nowrap"><?= fdate($t['due_date']) ?> <?= $late ? pill('bad', 'Quá hạn') : '' ?>
                        <div class="cell-sub">Lập ngày <?= fdate($t['transaction_date']) ?></div></td>
                    <td class="text-end text-nowrap"><?= money($t['total_amount']) ?>
                        <div class="cell-sub">Đã trả <?= money($t['paid_amount']) ?></div></td>
                    <td class="text-end text-nowrap"><span class="fw-medium"><?= money($t['remaining_amount']) ?></span>
                        <div><?= payment_status_badge($t['payment_status']) ?></div></td>
                    <td class="text-end table-actions">
                        <?php if ($t['payment_status'] !== 'paid'): ?>
                            <button class="btn btn-icon btn-icon-good" title="Thanh toán" aria-label="Thanh toán <?= e($t['invoice_number']) ?>" data-bs-toggle="modal" data-bs-target="#payModal"
                                    data-record="<?= e(json_encode(['id' => $t['transaction_id'], 'amount' => (float)$t['remaining_amount'], 'invoice' => $t['invoice_number'], 'remain_text' => money($t['remaining_amount'])])) ?>">
                                <i class="bi bi-cash-coin"></i></button>
                        <?php endif; ?>
                        <a href="<?= href('transactions.form', ['id' => $t['transaction_id']]) ?>" class="btn btn-icon" title="Sửa" aria-label="Sửa <?= e($t['invoice_number']) ?>"><i class="bi bi-pencil"></i></a>
                        <button class="btn btn-icon btn-icon-danger" title="Xoá" aria-label="Xoá <?= e($t['invoice_number']) ?>" data-confirm="Xoá giao dịch <?= e($t['invoice_number']) ?>?"
                                data-action="<?= href('transactions', ['action' => 'delete']) ?>" data-id="<?= $t['transaction_id'] ?>"><i class="bi bi-trash"></i></button>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?= pagination((int)$summary['cnt'], $page, $perPage) ?>
    <?php else: ?>
        <?= empty_state('Không có giao dịch nào.', 'receipt') ?>
    <?php endif; ?>
</div>

<!-- Hộp ghi nhận thanh toán -->
<div class="modal fade" id="payModal" tabindex="-1" aria-labelledby="payTitle" aria-hidden="true" data-record-modal data-pk="id">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" action="<?= href('transactions', ['action' => 'pay']) ?>" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="id">
            <div class="modal-header">
                <h2 class="modal-title" id="payTitle">Thanh toán <span data-bind="invoice"></span></h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <label class="form-label" for="payAmount">Số tiền (còn nợ <b data-bind="remain_text"></b>)</label>
                <input type="number" name="amount" id="payAmount" class="form-control" min="1" step="any" data-max-from-record required>
                <div class="invalid-feedback">Số tiền phải lớn hơn 0 và không vượt quá số còn nợ.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Huỷ</button>
                <button type="submit" class="btn btn-primary"><i class="bi bi-check2 me-1"></i>Xác nhận</button>
            </div>
        </form>
    </div>
</div>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
