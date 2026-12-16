<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

// ----- Xoá đánh giá (admin hoặc người đã đánh giá) -----
if (get('action') === 'delete') {
    require_post();
    $id = (int)post('id');
    $q = $pdo->prepare('SELECT evaluated_by FROM supplier_evaluations WHERE evaluation_id = ?');
    $q->execute([$id]);
    $owner = (int)$q->fetchColumn();
    if (is_admin() || $owner === (int)current_user()['user_id']) {
        // Trigger trg_eval_after_delete sẽ tự cập nhật lại suppliers.avg_rating
        $pdo->prepare('DELETE FROM supplier_evaluations WHERE evaluation_id = ?')->execute([$id]);
        flash('success', 'Đã xoá đánh giá.');
    } else {
        flash('danger', 'Bạn chỉ có thể xoá đánh giá của chính mình.');
    }
    redirect('evaluations.php');
}

$supplier = (int)get('supplier');
$minScore = (int)get('min');
$page     = max(1, (int)get('page', 1));
$perPage  = 10;

$where = [];
$params = [];
if ($supplier) {
    $where[] = 'e.supplier_id = ?';
    $params[] = $supplier;
}
if ($minScore >= 1 && $minScore <= 5) {
    $where[] = 'e.overall_score >= ?';
    $params[] = $minScore;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$c = $pdo->prepare("SELECT COUNT(*) FROM supplier_evaluations e $whereSql");
$c->execute($params);
$total = (int)$c->fetchColumn();

$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare("
    SELECT e.*, s.supplier_name, s.supplier_code, u.full_name AS evaluator
      FROM supplier_evaluations e
      JOIN suppliers s ON s.supplier_id = e.supplier_id
      JOIN users u ON u.user_id = e.evaluated_by
      $whereSql
     ORDER BY e.evaluation_date DESC, e.evaluation_id DESC
     LIMIT $perPage OFFSET $offset");
$stmt->execute($params);
$rows = $stmt->fetchAll();

$ranking = $pdo->query("
    SELECT s.supplier_id, s.supplier_name, s.avg_rating, COUNT(e.evaluation_id) AS cnt,
           ROUND(AVG(e.quality_score),1) AS q, ROUND(AVG(e.delivery_score),1) AS d, ROUND(AVG(e.service_score),1) AS sv
      FROM suppliers s JOIN supplier_evaluations e ON e.supplier_id = s.supplier_id
     GROUP BY s.supplier_id, s.supplier_name, s.avg_rating
     ORDER BY s.avg_rating DESC")->fetchAll();

$suppliers = $pdo->query('SELECT supplier_id, supplier_name FROM suppliers ORDER BY supplier_name')->fetchAll();

$pageTitle  = 'Đánh giá nhà cung cấp';
$activeMenu = 'evaluations';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Đánh giá nhà cung cấp</h1>
    <a href="evaluation_form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm đánh giá</a>
</div>

<div class="row g-3">
    <div class="col-xl-8">
        <form class="card card-body shadow-sm mb-3" method="get">
            <div class="row g-2">
                <div class="col-md-6">
                    <select name="supplier" class="form-select">
                        <option value="">-- Tất cả NCC --</option>
                        <?= options($suppliers, $supplier, 'supplier_id', 'supplier_name') ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <select name="min" class="form-select">
                        <option value="">-- Điểm tối thiểu --</option>
                        <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>" <?= $minScore === $i ? 'selected' : '' ?>>Từ <?= $i ?> sao</option><?php endfor; ?>
                    </select>
                </div>
                <div class="col-md-2 d-grid"><button class="btn btn-outline-primary">Lọc</button></div>
            </div>
        </form>

        <div class="card shadow-sm">
            <div class="table-responsive">
                <table class="table table-hover mb-0">
                    <thead class="table-light">
                    <tr><th>Ngày</th><th>Nhà cung cấp</th><th class="text-center">Chất lượng</th><th class="text-center">Giao hàng</th>
                        <th class="text-center">Dịch vụ</th><th>Tổng</th><th>Người đánh giá</th><th class="text-end"></th></tr>
                    </thead>
                    <tbody>
                    <?php foreach ($rows as $r): $canEdit = is_admin() || (int)$r['evaluated_by'] === (int)current_user()['user_id']; ?>
                        <tr>
                            <td><?= fdate($r['evaluation_date']) ?></td>
                            <td><a href="supplier_view.php?id=<?= $r['supplier_id'] ?>&tab=evaluations" class="text-decoration-none"><?= e($r['supplier_name']) ?></a>
                                <?php if ($r['comment']): ?><div class="small text-body-secondary text-truncate" style="max-width: 260px;" title="<?= e($r['comment']) ?>"><?= e($r['comment']) ?></div><?php endif; ?></td>
                            <td class="text-center"><?= $r['quality_score'] ?></td>
                            <td class="text-center"><?= $r['delivery_score'] ?></td>
                            <td class="text-center"><?= $r['service_score'] ?></td>
                            <td class="text-nowrap"><?= stars($r['overall_score']) ?> <b><?= $r['overall_score'] ?></b></td>
                            <td class="small"><?= e($r['evaluator']) ?></td>
                            <td class="text-end table-actions">
                                <?php if ($canEdit): ?>
                                <a href="evaluation_form.php?id=<?= $r['evaluation_id'] ?>" class="btn btn-sm btn-outline-primary"><i class="bi bi-pencil"></i></a>
                                <button class="btn btn-sm btn-outline-danger" data-confirm="Xoá đánh giá này?"
                                        data-action="evaluations.php?action=delete" data-id="<?= $r['evaluation_id'] ?>"><i class="bi bi-trash"></i></button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$rows): ?><tr><td colspan="8" class="text-center text-body-secondary py-4">Chưa có đánh giá.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white"><?= pagination($total, $page, $perPage) ?></div>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card shadow-sm">
            <div class="card-header bg-white fw-semibold"><i class="bi bi-bar-chart me-2"></i>Xếp hạng nhà cung cấp</div>
            <ul class="list-group list-group-flush">
                <?php foreach ($ranking as $i => $r): ?>
                    <li class="list-group-item">
                        <div class="d-flex justify-content-between">
                            <span><b>#<?= $i + 1 ?></b> <?= e($r['supplier_name']) ?></span>
                            <span class="fw-semibold"><?= $r['avg_rating'] ?></span>
                        </div>
                        <div class="progress my-1" style="height: 6px;">
                            <div class="progress-bar bg-warning" style="width: <?= $r['avg_rating'] / 5 * 100 ?>%"></div>
                        </div>
                        <div class="small text-body-secondary">CL <?= $r['q'] ?> · GH <?= $r['d'] ?> · DV <?= $r['sv'] ?> · <?= $r['cnt'] ?> lượt</div>
                    </li>
                <?php endforeach; ?>
            </ul>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
