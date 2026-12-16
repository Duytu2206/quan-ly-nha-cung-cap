<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$id  = (int)get('id');

$stmt = $pdo->prepare('
    SELECT s.*, c.category_name
      FROM suppliers s JOIN supplier_categories c ON c.category_id = s.category_id
     WHERE s.supplier_id = ?');
$stmt->execute([$id]);
$s = $stmt->fetch();
if (!$s) {
    flash('danger', 'Không tìm thấy nhà cung cấp.');
    redirect('suppliers.php');
}

$q = $pdo->prepare('SELECT * FROM supplier_contacts WHERE supplier_id = ? ORDER BY is_primary DESC, full_name');
$q->execute([$id]);
$contacts = $q->fetchAll();

$q = $pdo->prepare('
    SELECT t.*, u.full_name AS creator
      FROM supply_transactions t JOIN users u ON u.user_id = t.created_by
     WHERE t.supplier_id = ? ORDER BY t.transaction_date DESC');
$q->execute([$id]);
$transactions = $q->fetchAll();

$q = $pdo->prepare('
    SELECT e.*, u.full_name AS evaluator
      FROM supplier_evaluations e JOIN users u ON u.user_id = e.evaluated_by
     WHERE e.supplier_id = ? ORDER BY e.evaluation_date DESC');
$q->execute([$id]);
$evaluations = $q->fetchAll();

$q = $pdo->prepare('SELECT * FROM v_supplier_debt WHERE supplier_id = ?');
$q->execute([$id]);
$debt = $q->fetch();

$avgScores = ['quality' => 0, 'delivery' => 0, 'service' => 0];
if ($evaluations) {
    foreach (array_keys($avgScores) as $k) {
        $avgScores[$k] = array_sum(array_column($evaluations, $k . '_score')) / count($evaluations);
    }
}
$creditUsed = $s['credit_limit'] > 0 ? min(100, $debt['debt_amount'] / $s['credit_limit'] * 100) : 0;
$tab = get('tab', 'contacts');

$pageTitle  = $s['supplier_name'];
$activeMenu = 'suppliers';
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="suppliers.php">Nhà cung cấp</a></li>
        <li class="breadcrumb-item active"><?= e($s['supplier_code']) ?></li>
    </ol>
</nav>

<div class="row g-3">
    <!-- Thông tin chung -->
    <div class="col-lg-4">
        <div class="card shadow-sm mb-3">
            <div class="card-body text-center">
                <?php if ($s['logo_url']): ?>
                    <img src="<?= e($s['logo_url']) ?>" class="logo-thumb logo-lg mb-2" alt="">
                <?php else: ?>
                    <span class="logo-thumb logo-lg logo-placeholder fs-1 mb-2"><?= e(mb_substr($s['supplier_name'], 0, 1)) ?></span>
                <?php endif; ?>
                <h1 class="h5 mb-1"><?= e($s['supplier_name']) ?></h1>
                <div class="text-body-secondary small mb-2"><?= e($s['supplier_code']) ?> &middot; <?= e($s['category_name']) ?></div>
                <?= supplier_status_badge($s['status']) ?>
                <div class="mt-2"><?= stars($s['avg_rating']) ?> <span class="small text-body-secondary">(<?= $s['avg_rating'] ?>/5 - <?= count($evaluations) ?> lượt)</span></div>
            </div>
            <ul class="list-group list-group-flush small">
                <li class="list-group-item"><i class="bi bi-upc me-2 text-body-secondary"></i>MST: <?= e($s['tax_code']) ?></li>
                <li class="list-group-item"><i class="bi bi-envelope me-2 text-body-secondary"></i><?= e($s['email']) ?: '<i class="text-body-secondary">—</i>' ?></li>
                <li class="list-group-item"><i class="bi bi-telephone me-2 text-body-secondary"></i><?= e($s['phone']) ?: '<i class="text-body-secondary">—</i>' ?></li>
                <li class="list-group-item"><i class="bi bi-geo-alt me-2 text-body-secondary"></i><?= e($s['address']) ?: '<i class="text-body-secondary">—</i>' ?></li>
            </ul>
            <div class="card-body d-flex gap-2">
                <a href="supplier_form.php?id=<?= $id ?>" class="btn btn-outline-primary btn-sm flex-fill"><i class="bi bi-pencil me-1"></i>Sửa</a>
                <?php if (is_admin()): ?>
                <button class="btn btn-outline-danger btn-sm flex-fill" data-confirm="Xoá nhà cung cấp này?"
                        data-action="suppliers.php?action=delete" data-id="<?= $id ?>"><i class="bi bi-trash me-1"></i>Xoá</button>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-wallet2 me-2"></i>Công nợ</div>
            <div class="card-body small">
                <div class="d-flex justify-content-between"><span>Tổng giao dịch</span><b><?= money($debt['total_amount']) ?></b></div>
                <div class="d-flex justify-content-between"><span>Đã thanh toán</span><b class="text-success"><?= money($debt['paid_amount']) ?></b></div>
                <div class="d-flex justify-content-between"><span>Còn nợ</span><b class="text-danger"><?= money($debt['debt_amount']) ?></b></div>
                <div class="d-flex justify-content-between mt-2"><span>Hạn mức tín dụng</span><b><?= money($s['credit_limit']) ?></b></div>
                <div class="progress mt-2" style="height: 10px;" title="Đã dùng <?= round($creditUsed) ?>% hạn mức">
                    <div class="progress-bar <?= $creditUsed >= 90 ? 'bg-danger' : ($creditUsed >= 60 ? 'bg-warning' : 'bg-success') ?>" style="width: <?= round($creditUsed) ?>%"></div>
                </div>
                <div class="text-end text-body-secondary mt-1">Đã dùng <?= round($creditUsed) ?>% hạn mức</div>
            </div>
        </div>
    </div>

    <!-- Tabs chi tiết -->
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-header bg-white">
                <ul class="nav nav-tabs card-header-tabs" role="tablist">
                    <li class="nav-item"><button class="nav-link <?= $tab === 'contacts' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabContacts">
                        <i class="bi bi-person-lines-fill me-1"></i>Người liên hệ <span class="badge text-bg-secondary"><?= count($contacts) ?></span></button></li>
                    <li class="nav-item"><button class="nav-link <?= $tab === 'transactions' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabTrans">
                        <i class="bi bi-receipt me-1"></i>Giao dịch <span class="badge text-bg-secondary"><?= count($transactions) ?></span></button></li>
                    <li class="nav-item"><button class="nav-link <?= $tab === 'evaluations' ? 'active' : '' ?>" data-bs-toggle="tab" data-bs-target="#tabEval">
                        <i class="bi bi-star me-1"></i>Đánh giá <span class="badge text-bg-secondary"><?= count($evaluations) ?></span></button></li>
                </ul>
            </div>
            <div class="card-body tab-content">
                <!-- Người liên hệ -->
                <div class="tab-pane fade <?= $tab === 'contacts' ? 'show active' : '' ?>" id="tabContacts">
                    <div class="text-end mb-2">
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#contactModal" data-contact="{}">
                            <i class="bi bi-plus-lg me-1"></i>Thêm người liên hệ</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light"><tr><th>Họ tên</th><th>Chức vụ</th><th>Email</th><th>Điện thoại</th><th class="text-end">Thao tác</th></tr></thead>
                            <tbody>
                            <?php foreach ($contacts as $c): ?>
                                <tr>
                                    <td><?= e($c['full_name']) ?> <?= $c['is_primary'] ? '<span class="badge text-bg-primary">Chính</span>' : '' ?></td>
                                    <td><?= e($c['position']) ?></td>
                                    <td><a href="mailto:<?= e($c['email']) ?>"><?= e($c['email']) ?></a></td>
                                    <td><?= e($c['phone']) ?></td>
                                    <td class="text-end table-actions">
                                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#contactModal"
                                                data-contact="<?= e(json_encode($c)) ?>"><i class="bi bi-pencil"></i></button>
                                        <button class="btn btn-sm btn-outline-danger" data-confirm="Xoá người liên hệ &quot;<?= e($c['full_name']) ?>&quot;?"
                                                data-action="contacts.php?action=delete" data-id="<?= $c['contact_id'] ?>"><i class="bi bi-trash"></i></button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$contacts): ?><tr><td colspan="5" class="text-center text-body-secondary">Chưa có người liên hệ.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Giao dịch -->
                <div class="tab-pane fade <?= $tab === 'transactions' ? 'show active' : '' ?>" id="tabTrans">
                    <div class="text-end mb-2">
                        <a href="transaction_form.php?supplier_id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm giao dịch</a>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover">
                            <thead class="table-light"><tr><th>Số HĐ</th><th>Ngày</th><th>Hạn TT</th><th class="text-end">Tổng tiền</th><th class="text-end">Còn nợ</th><th>Trạng thái</th></tr></thead>
                            <tbody>
                            <?php foreach ($transactions as $t): ?>
                                <tr>
                                    <td><a href="transaction_form.php?id=<?= $t['transaction_id'] ?>"><?= e($t['invoice_number']) ?></a>
                                        <?php if ($t['invoice_file_path']): ?><a href="<?= e($t['invoice_file_path']) ?>" target="_blank" title="Xem hoá đơn"><i class="bi bi-paperclip"></i></a><?php endif; ?></td>
                                    <td><?= fdate($t['transaction_date']) ?></td>
                                    <td><?= fdate($t['due_date']) ?></td>
                                    <td class="text-end"><?= money($t['total_amount']) ?></td>
                                    <td class="text-end"><?= money($t['remaining_amount']) ?></td>
                                    <td><?= payment_status_badge($t['payment_status']) ?></td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if (!$transactions): ?><tr><td colspan="6" class="text-center text-body-secondary">Chưa có giao dịch.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <!-- Đánh giá -->
                <div class="tab-pane fade <?= $tab === 'evaluations' ? 'show active' : '' ?>" id="tabEval">
                    <div class="row g-2 mb-3 text-center">
                        <?php foreach (['quality' => 'Chất lượng', 'delivery' => 'Giao hàng', 'service' => 'Dịch vụ'] as $k => $label): ?>
                            <div class="col-4"><div class="border rounded p-2">
                                <div class="small text-body-secondary"><?= $label ?></div>
                                <div class="fs-5 fw-bold"><?= number_format($avgScores[$k], 1) ?></div>
                            </div></div>
                        <?php endforeach; ?>
                    </div>
                    <div class="text-end mb-2">
                        <a href="evaluation_form.php?supplier_id=<?= $id ?>" class="btn btn-sm btn-primary"><i class="bi bi-plus-lg me-1"></i>Đánh giá</a>
                    </div>
                    <?php foreach ($evaluations as $ev): ?>
                        <div class="border rounded p-3 mb-2">
                            <div class="d-flex justify-content-between">
                                <div><?= stars($ev['overall_score']) ?> <b><?= $ev['overall_score'] ?></b></div>
                                <small class="text-body-secondary"><?= fdate($ev['evaluation_date']) ?> &middot; <?= e($ev['evaluator']) ?></small>
                            </div>
                            <div class="small text-body-secondary">CL: <?= $ev['quality_score'] ?> · GH: <?= $ev['delivery_score'] ?> · DV: <?= $ev['service_score'] ?></div>
                            <?php if ($ev['comment']): ?><p class="mb-0 mt-1"><?= nl2br(e($ev['comment'])) ?></p><?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                    <?php if (!$evaluations): ?><p class="text-center text-body-secondary">Chưa có đánh giá.</p><?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal người liên hệ -->
<div class="modal fade" id="contactModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="contacts.php?action=save" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="supplier_id" value="<?= $id ?>">
            <input type="hidden" name="contact_id" id="ctId">
            <div class="modal-header">
                <h5 class="modal-title" id="ctTitle">Người liên hệ</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label">Họ tên <span class="text-danger">*</span></label>
                    <input type="text" name="full_name" id="ctName" class="form-control" maxlength="100" required>
                    <div class="invalid-feedback">Vui lòng nhập họ tên.</div>
                </div>
                <div class="col-12">
                    <label class="form-label">Chức vụ</label>
                    <input type="text" name="position" id="ctPosition" class="form-control" maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" id="ctEmail" class="form-control" maxlength="100">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Điện thoại</label>
                    <input type="text" name="phone" id="ctPhone" class="form-control" pattern="[0-9+ ]{8,20}">
                </div>
                <div class="col-12 form-check form-switch ms-2">
                    <input class="form-check-input" type="checkbox" name="is_primary" value="1" id="ctPrimary">
                    <label class="form-check-label" for="ctPrimary">Người liên hệ chính</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Huỷ</button>
                <button type="submit" class="btn btn-primary">Lưu</button>
            </div>
        </form>
    </div>
</div>
<script>
document.getElementById('contactModal').addEventListener('show.bs.modal', function (ev) {
    const c = JSON.parse(ev.relatedTarget.dataset.contact || '{}');
    document.getElementById('ctId').value       = c.contact_id || '';
    document.getElementById('ctName').value     = c.full_name || '';
    document.getElementById('ctPosition').value = c.position || '';
    document.getElementById('ctEmail').value    = c.email || '';
    document.getElementById('ctPhone').value    = c.phone || '';
    document.getElementById('ctPrimary').checked = c.is_primary == 1;
    document.getElementById('ctTitle').textContent = c.contact_id ? 'Sửa người liên hệ' : 'Thêm người liên hệ';
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
