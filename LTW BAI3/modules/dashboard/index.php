<?php
// Tổng quan: admin thấy cả số liệu tài chính; khách hàng chỉ thấy thông tin nhà cung cấp
defined('APP_ROOT') || exit;

$pdo     = db();
$visible = visible_suppliers_sql();

// ----- Dữ liệu chung -----
$byCategory = $pdo->query("
    SELECT c.category_id, c.category_name, COUNT(s.supplier_id) AS cnt
      FROM supplier_categories c
      LEFT JOIN suppliers s ON s.category_id = c.category_id AND $visible
     GROUP BY c.category_id, c.category_name
     ORDER BY cnt DESC, c.category_name
")->fetchAll();

$topRated = $pdo->query("
    SELECT supplier_id, supplier_name, avg_rating, logo_url
      FROM suppliers
     WHERE avg_rating > 0 AND status = 'active'
     ORDER BY avg_rating DESC
     LIMIT 5
")->fetchAll();

// ----- Dữ liệu riêng theo vai trò -----
if (is_admin()) {
    $stats = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM suppliers)                                     AS total_suppliers,
            (SELECT COUNT(*) FROM suppliers WHERE status = 'active')             AS active_suppliers,
            (SELECT COUNT(*) FROM supply_transactions)                           AS total_transactions,
            (SELECT COALESCE(SUM(total_amount), 0) FROM supply_transactions)     AS total_amount,
            (SELECT COALESCE(SUM(remaining_amount), 0) FROM supply_transactions) AS total_debt,
            (SELECT COUNT(*) FROM supply_transactions
              WHERE payment_status <> 'paid' AND due_date < CURDATE())           AS overdue
    ")->fetch();

    $topDebt = $pdo->query('
        SELECT * FROM v_supplier_debt WHERE debt_amount > 0 ORDER BY debt_amount DESC LIMIT 5
    ')->fetchAll();

    $unpaidList = $pdo->query("
        SELECT t.transaction_id, t.invoice_number, t.due_date, t.remaining_amount, s.supplier_name
          FROM supply_transactions t JOIN suppliers s ON s.supplier_id = t.supplier_id
         WHERE t.payment_status <> 'paid'
         ORDER BY t.due_date
         LIMIT 6
    ")->fetchAll();
} else {
    $stats = $pdo->query("
        SELECT
            (SELECT COUNT(*) FROM suppliers WHERE status = 'active') AS active_suppliers,
            (SELECT COUNT(*) FROM supplier_categories)               AS total_categories,
            (SELECT COUNT(*) FROM supplier_evaluations e JOIN suppliers s ON s.supplier_id = e.supplier_id
              WHERE $visible)                                        AS total_evaluations,
            (SELECT COALESCE(AVG(avg_rating), 0) FROM suppliers
              WHERE status = 'active' AND avg_rating > 0)            AS avg_rating
    ")->fetch();
}

$maxCat = max(array_merge([1], array_column($byCategory, 'cnt')));

// ----- Giao diện -----
$pageTitle  = 'Tổng quan';
$activeMenu = 'dashboard';
require APP_ROOT . '/layouts/header.php';

if (is_admin()) {
    echo page_header('Tổng quan', 'Tình hình nhà cung cấp, giao dịch và công nợ.',
        '<a href="' . href('suppliers.form') . '" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm nhà cung cấp</a>');
} else {
    echo page_header('Tổng quan', 'Tra cứu nhà cung cấp và điểm đánh giá.',
        '<a href="' . href('suppliers') . '" class="btn btn-primary"><i class="bi bi-building me-1"></i>Xem nhà cung cấp</a>');
}
?>
<div class="stat-grid">
    <?php if (is_admin()): ?>
        <?= stat_card('Nhà cung cấp', (string)$stats['total_suppliers'], 'building', 'accent', $stats['active_suppliers'] . ' đang hợp tác') ?>
        <?= stat_card('Tổng giá trị giao dịch', money($stats['total_amount']), 'cash-stack', 'good', $stats['total_transactions'] . ' hoá đơn') ?>
        <?= stat_card('Công nợ phải trả', money($stats['total_debt']), 'wallet2', 'warn') ?>
        <?= stat_card('Hoá đơn quá hạn', (string)$stats['overdue'], 'alarm', 'bad') ?>
    <?php else: ?>
        <?= stat_card('Đang hợp tác', (string)$stats['active_suppliers'], 'building', 'accent', 'nhà cung cấp') ?>
        <?= stat_card('Danh mục', (string)$stats['total_categories'], 'tags', 'good') ?>
        <?= stat_card('Lượt đánh giá', (string)$stats['total_evaluations'], 'chat-square-text', 'warn') ?>
        <?= stat_card('Điểm trung bình', number_format((float)$stats['avg_rating'], 2) . ' / 5', 'star', 'accent') ?>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="<?= is_admin() ? 'col-lg-4' : 'col-lg-5' ?>">
        <div class="card h-100">
            <div class="card-header">Nhà cung cấp theo danh mục</div>
            <div class="card-body">
                <?php foreach ($byCategory as $c): ?>
                    <a class="bar-row" href="<?= href('suppliers', ['category' => $c['category_id']]) ?>">
                        <span class="bar-label"><span><?= e($c['category_name']) ?></span><b><?= $c['cnt'] ?></b></span>
                        <span class="bar-track"><span class="bar-fill" style="width: <?= round($c['cnt'] / $maxCat * 100) ?>%"></span></span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <div class="<?= is_admin() ? 'col-lg-4' : 'col-lg-7' ?>">
        <div class="card h-100">
            <div class="card-header">Được đánh giá cao</div>
            <?php if ($topRated): ?>
                <ul class="row-list">
                    <?php foreach ($topRated as $s): ?>
                        <li>
                            <?= supplier_logo($s) ?>
                            <a class="row-title" href="<?= href('suppliers.view', ['id' => $s['supplier_id']]) ?>"><?= e($s['supplier_name']) ?></a>
                            <span class="row-end text-nowrap"><i class="bi bi-star-fill star-one" aria-hidden="true"></i><b><?= number_format((float)$s['avg_rating'], 2) ?></b></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <?= empty_state('Chưa có đánh giá.', 'star') ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (is_admin()): ?>
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-header">Công nợ lớn nhất</div>
                <?php if ($topDebt): ?>
                    <ul class="row-list">
                        <?php foreach ($topDebt as $d): ?>
                            <li>
                                <a class="row-title" href="<?= href('suppliers.view', ['id' => $d['supplier_id'], 'tab' => 'transactions']) ?>"><?= e($d['supplier_name']) ?></a>
                                <span class="row-end text-nowrap"><b><?= money($d['debt_amount']) ?></b></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php else: ?>
                    <?= empty_state('Không có công nợ.', 'wallet2') ?>
                <?php endif; ?>
            </div>
        </div>

        <div class="col-12">
            <div class="card">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <span>Hoá đơn chưa thanh toán xong</span>
                    <a href="<?= href('transactions', ['status' => 'unpaid']) ?>" class="card-header-link">Xem tất cả</a>
                </div>
                <?php if ($unpaidList): ?>
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Số hoá đơn</th><th>Nhà cung cấp</th><th>Hạn thanh toán</th><th class="text-end">Còn nợ</th></tr></thead>
                            <tbody>
                            <?php foreach ($unpaidList as $t): $late = $t['due_date'] < date('Y-m-d'); ?>
                                <tr>
                                    <td class="fw-medium"><a href="<?= href('transactions.form', ['id' => $t['transaction_id']]) ?>"><?= e($t['invoice_number']) ?></a></td>
                                    <td><?= e($t['supplier_name']) ?></td>
                                    <td class="text-nowrap"><?= fdate($t['due_date']) ?> <?= $late ? pill('bad', 'Quá hạn') : '' ?></td>
                                    <td class="text-end text-nowrap fw-medium"><?= money($t['remaining_amount']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <?= empty_state('Không có hoá đơn nào còn nợ.', 'check2-circle') ?>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
</div>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
