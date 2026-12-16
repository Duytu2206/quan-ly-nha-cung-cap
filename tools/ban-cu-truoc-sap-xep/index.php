<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

$stats = $pdo->query("
    SELECT
        (SELECT COUNT(*) FROM suppliers)                              AS total_suppliers,
        (SELECT COUNT(*) FROM suppliers WHERE status = 'active')      AS active_suppliers,
        (SELECT COUNT(*) FROM supply_transactions)                    AS total_transactions,
        (SELECT COALESCE(SUM(total_amount), 0) FROM supply_transactions)     AS total_amount,
        (SELECT COALESCE(SUM(remaining_amount), 0) FROM supply_transactions) AS total_debt,
        (SELECT COUNT(*) FROM supply_transactions
          WHERE payment_status <> 'paid' AND due_date < CURDATE())    AS overdue
")->fetch();

$byCategory = $pdo->query("
    SELECT c.category_name, COUNT(s.supplier_id) AS cnt
      FROM supplier_categories c
      LEFT JOIN suppliers s ON s.category_id = c.category_id
     GROUP BY c.category_id, c.category_name
     ORDER BY cnt DESC
")->fetchAll();

$topRated = $pdo->query("
    SELECT supplier_id, supplier_code, supplier_name, avg_rating
      FROM suppliers
     WHERE avg_rating > 0 AND status = 'active'
     ORDER BY avg_rating DESC
     LIMIT 5
")->fetchAll();

$topDebt = $pdo->query("
    SELECT * FROM v_supplier_debt WHERE debt_amount > 0 ORDER BY debt_amount DESC LIMIT 5
")->fetchAll();

$overdueList = $pdo->query("
    SELECT t.transaction_id, t.invoice_number, t.due_date, t.remaining_amount, s.supplier_name
      FROM supply_transactions t JOIN suppliers s ON s.supplier_id = t.supplier_id
     WHERE t.payment_status <> 'paid'
     ORDER BY t.due_date
     LIMIT 6
")->fetchAll();

$pageTitle  = 'Tổng quan';
$activeMenu = 'dashboard';
require __DIR__ . '/includes/header.php';
$maxCat = max(array_merge([1], array_column($byCategory, 'cnt')));
?>
<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 mb-0">Tổng quan</h1>
    <a href="supplier_form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm nhà cung cấp</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card shadow-sm h-100"><div class="card-body d-flex justify-content-between">
            <div><div class="text-body-secondary small">Nhà cung cấp</div>
                <div class="fs-3 fw-bold"><?= $stats['total_suppliers'] ?></div>
                <div class="small text-success"><?= $stats['active_suppliers'] ?> đang hợp tác</div></div>
            <i class="bi bi-building stat-icon text-primary"></i>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card border-success shadow-sm h-100"><div class="card-body d-flex justify-content-between">
            <div><div class="text-body-secondary small">Tổng giá trị giao dịch</div>
                <div class="fs-4 fw-bold"><?= money($stats['total_amount']) ?></div>
                <div class="small text-body-secondary"><?= $stats['total_transactions'] ?> hoá đơn</div></div>
            <i class="bi bi-cash-stack stat-icon text-success"></i>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card border-warning shadow-sm h-100"><div class="card-body d-flex justify-content-between">
            <div><div class="text-body-secondary small">Công nợ phải trả</div>
                <div class="fs-4 fw-bold"><?= money($stats['total_debt']) ?></div></div>
            <i class="bi bi-wallet2 stat-icon text-warning"></i>
        </div></div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card stat-card border-danger shadow-sm h-100"><div class="card-body d-flex justify-content-between">
            <div><div class="text-body-secondary small">Hoá đơn quá hạn</div>
                <div class="fs-3 fw-bold text-danger"><?= $stats['overdue'] ?></div></div>
            <i class="bi bi-alarm stat-icon text-danger"></i>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-tags me-2"></i>NCC theo danh mục</div>
            <div class="card-body">
                <?php foreach ($byCategory as $c): ?>
                    <div class="d-flex justify-content-between small"><span><?= e($c['category_name']) ?></span><span class="fw-semibold"><?= $c['cnt'] ?></span></div>
                    <div class="progress mb-3" style="height: 8px;">
                        <div class="progress-bar" style="width: <?= round($c['cnt'] / $maxCat * 100) ?>%"></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-trophy me-2"></i>NCC được đánh giá cao</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($topRated as $s): ?>
                    <li class="list-group-item d-flex justify-content-between align-items-center">
                        <a href="supplier_view.php?id=<?= $s['supplier_id'] ?>" class="text-decoration-none"><?= e($s['supplier_name']) ?></a>
                        <span><?= stars($s['avg_rating']) ?> <small class="text-body-secondary"><?= $s['avg_rating'] ?></small></span>
                    </li>
                <?php endforeach; ?>
                <?php if (!$topRated): ?><li class="list-group-item text-body-secondary">Chưa có đánh giá.</li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card shadow-sm h-100">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-wallet2 me-2"></i>Công nợ lớn nhất</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($topDebt as $d): ?>
                    <li class="list-group-item d-flex justify-content-between">
                        <a href="supplier_view.php?id=<?= $d['supplier_id'] ?>" class="text-decoration-none"><?= e($d['supplier_name']) ?></a>
                        <span class="fw-semibold text-danger"><?= money($d['debt_amount']) ?></span>
                    </li>
                <?php endforeach; ?>
                <?php if (!$topDebt): ?><li class="list-group-item text-body-secondary">Không có công nợ.</li><?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="col-12">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold d-flex justify-content-between">
                <span><i class="bi bi-hourglass-split me-2"></i>Hoá đơn chưa thanh toán xong</span>
                <a href="transactions.php?status=unpaid" class="small">Xem tất cả</a>
            </div>
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light"><tr><th>Số HĐ</th><th>Nhà cung cấp</th><th>Hạn thanh toán</th><th class="text-end">Còn nợ</th></tr></thead>
                    <tbody>
                    <?php foreach ($overdueList as $t): $late = $t['due_date'] < date('Y-m-d'); ?>
                        <tr>
                            <td><a href="transaction_form.php?id=<?= $t['transaction_id'] ?>"><?= e($t['invoice_number']) ?></a></td>
                            <td><?= e($t['supplier_name']) ?></td>
                            <td class="<?= $late ? 'text-danger fw-semibold' : '' ?>"><?= fdate($t['due_date']) ?><?= $late ? ' <span class="badge text-bg-danger">Quá hạn</span>' : '' ?></td>
                            <td class="text-end"><?= money($t['remaining_amount']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$overdueList): ?><tr><td colspan="4" class="text-center text-body-secondary">Không có hoá đơn nào.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
