<?php
// Chi tiết nhà cung cấp: khách hàng xem thông tin, liên hệ, đánh giá; admin có thêm giao dịch, công nợ và các nút sửa
defined('APP_ROOT') || exit;

$pdo = db();
$id  = (int)get('id');

// ----- 1. Lấy dữ liệu -----
$stmt = $pdo->prepare('
    SELECT s.*, c.category_name
      FROM suppliers s JOIN supplier_categories c ON c.category_id = s.category_id
     WHERE s.supplier_id = ? AND ' . visible_suppliers_sql());
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) {
    flash('danger', 'Không tìm thấy nhà cung cấp.');
    redirect(url('suppliers'));
}

$q = $pdo->prepare('SELECT * FROM supplier_contacts WHERE supplier_id = ? ORDER BY is_primary DESC, full_name');
$q->execute([$id]);
$contacts = $q->fetchAll();

$q = $pdo->prepare('
    SELECT e.*, u.full_name AS evaluator
      FROM supplier_evaluations e JOIN users u ON u.user_id = e.evaluated_by
     WHERE e.supplier_id = ? ORDER BY e.evaluation_date DESC');
$q->execute([$id]);
$evaluations = $q->fetchAll();

$avgScores = ['quality' => 0, 'delivery' => 0, 'service' => 0];
if ($evaluations) {
    foreach (array_keys($avgScores) as $k) {
        $avgScores[$k] = array_sum(array_column($evaluations, $k . '_score')) / count($evaluations);
    }
}

// Giao dịch và công nợ chỉ admin mới được xem
$transactions = [];
$debt = null;
$creditUsed = 0;
if (is_admin()) {
    $q = $pdo->prepare('SELECT * FROM supply_transactions WHERE supplier_id = ? ORDER BY transaction_date DESC');
    $q->execute([$id]);
    $transactions = $q->fetchAll();

    $q = $pdo->prepare('SELECT * FROM v_supplier_debt WHERE supplier_id = ?');
    $q->execute([$id]);
    $debt = $q->fetch();
    $creditUsed = $s['credit_limit'] > 0 ? min(100, $debt['debt_amount'] / $s['credit_limit'] * 100) : 0;
}

$tabs = ['contacts', 'evaluations'];
if (is_admin()) {
    $tabs[] = 'transactions';
}
$tab = in_array(get('tab'), $tabs, true) ? get('tab') : 'contacts';

// ----- 2. Giao diện -----
$pageTitle  = $s['supplier_name'];
$activeMenu = 'suppliers';
require APP_ROOT . '/layouts/header.php';
?>
<?= back_link('suppliers', [], 'Danh sách nhà cung cấp') ?>

<div class="profile-head card">
    <div class="card-body">
        <?= supplier_logo($s, 'lg') ?>
        <div class="profile-main">
            <h1><?= e($s['supplier_name']) ?></h1>
            <div class="cell-sub"><?= e($s['supplier_code']) ?> &middot; <?= e($s['category_name']) ?> &middot; MST <?= e($s['tax_code']) ?></div>
            <div class="profile-meta">
                <?= supplier_status_badge($s['status']) ?>
                <span><?= stars($s['avg_rating']) ?> <b><?= number_format((float)$s['avg_rating'], 2) ?></b> <span class="cell-sub">(<?= count($evaluations) ?> lượt)</span></span>
            </div>
        </div>
        <?php if (is_admin()): ?>
            <div class="page-actions">
                <a href="<?= href('suppliers.form', ['id' => $id]) ?>" class="btn btn-outline-primary"><i class="bi bi-pencil me-1"></i>Sửa</a>
                <button class="btn btn-outline-danger" data-confirm="Xoá nhà cung cấp &quot;<?= e($s['supplier_name']) ?>&quot;?"
                        data-action="<?= href('suppliers', ['action' => 'delete']) ?>" data-id="<?= $id ?>"><i class="bi bi-trash me-1"></i>Xoá</button>
            </div>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card mb-3">
            <div class="card-header">Thông tin liên hệ</div>
            <div class="card-body">
                <ul class="info-list mb-0">
                    <li><i class="bi bi-envelope"></i><?= $s['email'] ? e($s['email']) : 'Chưa có email' ?></li>
                    <li><i class="bi bi-telephone"></i><?= $s['phone'] ? e($s['phone']) : 'Chưa có số điện thoại' ?></li>
                    <li><i class="bi bi-geo-alt"></i><?= $s['address'] ? e($s['address']) : 'Chưa có địa chỉ' ?></li>
                </ul>
            </div>
        </div>

        <?php if (is_admin()): ?>
            <div class="card">
                <div class="card-header">Công nợ</div>
                <div class="card-body">
                    <dl class="kv">
                        <dt>Tổng giao dịch</dt><dd><?= money($debt['total_amount']) ?></dd>
                        <dt>Đã thanh toán</dt><dd><?= money($debt['paid_amount']) ?></dd>
                        <dt>Còn nợ</dt><dd class="fw-semibold"><?= money($debt['debt_amount']) ?></dd>
                        <dt>Hạn mức tín dụng</dt><dd><?= money($s['credit_limit']) ?></dd>
                    </dl>
                    <div class="bar-track mt-3" role="img" aria-label="Đã dùng <?= round($creditUsed) ?>% hạn mức">
                        <span class="bar-fill <?= $creditUsed >= 90 ? 'bar-bad' : ($creditUsed >= 60 ? 'bar-warn' : '') ?>" style="width: <?= round($creditUsed) ?>%"></span>
                    </div>
                    <div class="cell-sub text-end mt-1">Đã dùng <?= round($creditUsed) ?>% hạn mức</div>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <div class="col-lg-8">
        <div class="card">
            <div class="card-header card-header-tabs-wrap">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $tab === 'contacts' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabContacts" type="button" role="tab">
                            Người liên hệ <span class="tab-count"><?= count($contacts) ?></span></button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $tab === 'evaluations' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabEval" type="button" role="tab">
                            Đánh giá <span class="tab-count"><?= count($evaluations) ?></span></button>
                    </li>
                    <?php if (is_admin()): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $tab === 'transactions' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabTrans" type="button" role="tab">
                                Giao dịch <span class="tab-count"><?= count($transactions) ?></span></button>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="card-body tab-content">
                <!-- Người liên hệ -->
                <div class="tab-pane fade <?= $tab === 'contacts' ? 'show active' : '' ?>" id="tabContacts" role="tabpanel">
                    <?php if (is_admin()): ?>
                        <div class="text-end mb-3">
                            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal" data-record="{}">
                                <i class="bi bi-plus-lg me-1"></i>Thêm người liên hệ</button>
                        </div>
                    <?php endif; ?>
                    <?php if ($contacts): ?>
                        <div class="table-responsive">
                            <table class="table mb-0">
                                <thead><tr><th>Họ tên</th><th>Chức vụ</th><th>Email</th><th>Điện thoại</th><?= is_admin() ? '<th class="text-end">Thao tác</th>' : '' ?></tr></thead>
                                <tbody>
                                <?php foreach ($contacts as $c): ?>
                                    <tr>
                                        <td class="fw-medium"><?= e($c['full_name']) ?> <?= $c['is_primary'] ? pill('accent', 'Chính') : '' ?></td>
                                        <td><?= e($c['position']) ?></td>
                                        <td><?php if ($c['email']): ?><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a><?php endif; ?></td>
                                        <td class="text-nowrap"><?= e($c['phone']) ?></td>
                                        <?php if (is_admin()): ?>
                                            <td class="text-end table-actions">
                                                <button class="btn btn-icon" title="Sửa" aria-label="Sửa <?= e($c['full_name']) ?>" data-bs-toggle="modal" data-bs-target="#contactModal"
                                                        data-record="<?= e(json_encode($c)) ?>"><i class="bi bi-pencil"></i></button>
                                                <button class="btn btn-icon btn-icon-danger" title="Xoá" aria-label="Xoá <?= e($c['full_name']) ?>"
                                                        data-confirm="Xoá người liên hệ &quot;<?= e($c['full_name']) ?>&quot;?"
                                                        data-action="<?= href('suppliers.contacts', ['action' => 'delete']) ?>" data-id="<?= $c['contact_id'] ?>"><i class="bi bi-trash"></i></button>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <?= empty_state('Chưa có người liên hệ.', 'person') ?>
                    <?php endif; ?>
                </div>

                <!-- Đánh giá -->
                <div class="tab-pane fade <?= $tab === 'evaluations' ? 'show active' : '' ?>" id="tabEval" role="tabpanel">
                    <div class="score-grid">
                        <?php foreach (['quality' => 'Chất lượng', 'delivery' => 'Giao hàng', 'service' => 'Dịch vụ'] as $k => $label): ?>
                            <div class="score-box">
                                <div class="cell-sub"><?= $label ?></div>
                                <div class="score-value"><?= number_format($avgScores[$k], 1) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if (is_admin()): ?>
                        <div class="text-end mb-3">
                            <a href="<?= href('evaluations.form', ['supplier_id' => $id]) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm đánh giá</a>
                        </div>
                    <?php endif; ?>
                    <?php foreach ($evaluations as $ev): ?>
                        <div class="review">
                            <div class="review-head">
                                <span><?= stars($ev['overall_score']) ?> <b><?= number_format((float)$ev['overall_score'], 2) ?></b></span>
                                <span class="cell-sub"><?= fdate($ev['evaluation_date']) ?><?= is_admin() ? ' &middot; ' . e($ev['evaluator']) : '' ?></span>
                            </div>
                            <div class="cell-sub">Chất lượng <?= $ev['quality_score'] ?> &middot; Giao hàng <?= $ev['delivery_score'] ?> &middot; Dịch vụ <?= $ev['service_score'] ?></div>
                            <?php if ($ev['comment']): ?><p class="mb-0 mt-2"><?= nl2br(e($ev['comment'])) ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$evaluations): ?><?= empty_state('Chưa có đánh giá.', 'star') ?><?php endif; ?>
                </div>

                <!-- Giao dịch (admin) -->
                <?php if (is_admin()): ?>
                    <div class="tab-pane fade <?= $tab === 'transactions' ? 'show active' : '' ?>" id="tabTrans" role="tabpanel">
                        <div class="text-end mb-3">
                            <a href="<?= href('transactions.form', ['supplier_id' => $id]) ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm giao dịch</a>
                        </div>
                        <?php if ($transactions): ?>
                            <div class="table-responsive">
                                <table class="table table-hover mb-0">
                                    <thead><tr><th>Số hoá đơn</th><th>Ngày</th><th>Hạn</th><th class="text-end">Tổng tiền</th><th class="text-end">Còn nợ</th><th>Trạng thái</th></tr></thead>
                                    <tbody>
                                    <?php foreach ($transactions as $t): ?>
                                        <tr>
                                            <td class="fw-medium text-nowrap"><a href="<?= href('transactions.form', ['id' => $t['transaction_id']]) ?>"><?= e($t['invoice_number']) ?></a>
                                                <?php if ($t['invoice_file_path']): ?><a href="<?= e($t['invoice_file_path']) ?>" target="_blank" rel="noopener" title="Xem hoá đơn" aria-label="Xem file hoá đơn"><i class="bi bi-paperclip"></i></a><?php endif; ?></td>
                                            <td class="text-nowrap"><?= fdate($t['transaction_date']) ?></td>
                                            <td class="text-nowrap"><?= fdate($t['due_date']) ?></td>
                                            <td class="text-end text-nowrap"><?= money($t['total_amount']) ?></td>
                                            <td class="text-end text-nowrap"><?= money($t['remaining_amount']) ?></td>
                                            <td><?= payment_status_badge($t['payment_status']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php else: ?>
                            <?= empty_state('Chưa có giao dịch.', 'receipt') ?>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (is_admin()): ?>
<div class="modal fade" id="contactModal" tabindex="-1" aria-labelledby="ctTitle" aria-hidden="true" data-record-modal data-pk="contact_id">
    <div class="modal-dialog">
        <form method="post" action="<?= href('suppliers.contacts', ['action' => 'save']) ?>" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="supplier_id" value="<?= $id ?>" data-keep>
            <input type="hidden" name="contact_id">
            <div class="modal-header">
                <h2 class="modal-title" id="ctTitle" data-add-text="Thêm người liên hệ" data-edit-text="Sửa người liên hệ">Người liên hệ</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label" for="ctName">Họ tên <span class="req">*</span></label>
                    <input type="text" name="full_name" id="ctName" class="form-control" maxlength="100" required>
                    <div class="invalid-feedback">Vui lòng nhập họ tên.</div>
                </div>
                <div class="col-12">
                    <label class="form-label" for="ctPosition">Chức vụ</label>
                    <input type="text" name="position" id="ctPosition" class="form-control" maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="ctEmail">Email</label>
                    <input type="email" name="email" id="ctEmail" class="form-control" maxlength="100">
                    <div class="invalid-feedback">Email không hợp lệ.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="ctPhone">Điện thoại</label>
                    <input type="text" name="phone" id="ctPhone" class="form-control" pattern="[0-9+ ]{8,20}">
                    <div class="invalid-feedback">8-20 chữ số.</div>
                </div>
                <div class="col-12">
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="ctPrimary">
                        <label class="form-check-label" for="ctPrimary">Người liên hệ chính</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Huỷ</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
