<?php
// Đánh giá nhà cung cấp: khách hàng xem, admin thêm/sửa/xoá
defined('APP_ROOT') || exit;

$pdo = db();

// ----- 1. Xoá đánh giá (chỉ admin mới vào được nhánh POST) -----
if (get('action') === 'delete') {
    require_post();
    // Trigger trg_eval_after_delete sẽ tự cập nhật lại suppliers.avg_rating
    $pdo->prepare('DELETE FROM supplier_evaluations WHERE evaluation_id = ?')->execute([(int)post('id')]);
    flash('success', 'Đã xoá đánh giá.');
    redirect(url('evaluations'));
}

// ----- 2. Bộ lọc + phân trang -----
$supplier = (int)get('supplier');
$minScore = (int)get('min');
$page     = max(1, (int)get('page', '1'));
$perPage  = 10;
$visible  = visible_suppliers_sql();

$where = [$visible];
$params = [];
if ($supplier) {
    $where[] = 'e.supplier_id = ?';
    $params[] = $supplier;
}
if ($minScore >= 1 && $minScore <= 5) {
    $where[] = 'e.overall_score >= ?';
    $params[] = $minScore;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$c = $pdo->prepare("SELECT COUNT(*) FROM supplier_evaluations e JOIN suppliers s ON s.supplier_id = e.supplier_id $whereSql");
$c->execute($params);
$total = (int)$c->fetchColumn();

$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare("
    SELECT e.*, s.supplier_name, u.full_name AS evaluator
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
     WHERE $visible
     GROUP BY s.supplier_id, s.supplier_name, s.avg_rating
     ORDER BY s.avg_rating DESC")->fetchAll();

$suppliers = $pdo->query("SELECT s.supplier_id, s.supplier_name FROM suppliers s WHERE $visible ORDER BY s.supplier_name")->fetchAll();

// ----- 3. Giao diện -----
$pageTitle  = 'Đánh giá nhà cung cấp';
$activeMenu = 'evaluations';
require APP_ROOT . '/layouts/header.php';

echo page_header('Đánh giá', 'Điểm chất lượng, giao hàng và dịch vụ của từng nhà cung cấp.', is_admin()
    ? '<a href="' . href('evaluations.form') . '" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm đánh giá</a>'
    : '');
?>
<div class="row g-3">
    <div class="col-xl-8">
        <form class="filter-bar" method="get" action="index.php">
            <?= route_field('evaluations') ?>
            <select name="supplier" class="form-select" aria-label="Nhà cung cấp">
                <option value="">Tất cả nhà cung cấp</option>
                <?= options($suppliers, $supplier, 'supplier_id', 'supplier_name') ?>
            </select>
            <select name="min" class="form-select" aria-label="Điểm tối thiểu">
                <option value="">Mọi mức điểm</option>
                <?php for ($i = 1; $i <= 5; $i++): ?><option value="<?= $i ?>" <?= $minScore === $i ? 'selected' : '' ?>>Từ <?= $i ?> sao</option><?php endfor; ?>
            </select>
            <button class="btn btn-outline-primary" type="submit">Lọc</button>
        </form>

        <div class="card">
            <?php if ($rows): ?>
                <ul class="review-list">
                    <?php foreach ($rows as $r): ?>
                        <li class="review">
                            <div class="review-head">
                                <a class="row-title" href="<?= href('suppliers.view', ['id' => $r['supplier_id'], 'tab' => 'evaluations']) ?>"><?= e($r['supplier_name']) ?></a>
                                <span><?= stars($r['overall_score']) ?> <b><?= number_format((float)$r['overall_score'], 2) ?></b></span>
                            </div>
                            <div class="cell-sub">
                                <?= fdate($r['evaluation_date']) ?><?= is_admin() ? ' &middot; ' . e($r['evaluator']) : '' ?>
                                &middot; Chất lượng <?= $r['quality_score'] ?> &middot; Giao hàng <?= $r['delivery_score'] ?> &middot; Dịch vụ <?= $r['service_score'] ?>
                            </div>
                            <?php if ($r['comment']): ?><p class="mb-0 mt-2"><?= nl2br(e($r['comment'])) ?></p><?php endif; ?>
                            <?php if (is_admin()): ?>
                                <div class="review-actions">
                                    <a href="<?= href('evaluations.form', ['id' => $r['evaluation_id']]) ?>" class="btn btn-icon" title="Sửa" aria-label="Sửa đánh giá"><i class="bi bi-pencil"></i></a>
                                    <button class="btn btn-icon btn-icon-danger" title="Xoá" aria-label="Xoá đánh giá" data-confirm="Xoá đánh giá này?"
                                            data-action="<?= href('evaluations', ['action' => 'delete']) ?>" data-id="<?= $r['evaluation_id'] ?>"><i class="bi bi-trash"></i></button>
                                </div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <?= pagination($total, $page, $perPage) ?>
            <?php else: ?>
                <?= empty_state('Chưa có đánh giá.', 'star') ?>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="card">
            <div class="card-header">Xếp hạng nhà cung cấp</div>
            <?php if ($ranking): ?>
                <ol class="rank-list">
                    <?php foreach ($ranking as $i => $r): ?>
                        <li>
                            <span class="rank-no"><?= $i + 1 ?></span>
                            <div class="flex-grow-1 min-w-0">
                                <div class="bar-label"><a href="<?= href('suppliers.view', ['id' => $r['supplier_id'], 'tab' => 'evaluations']) ?>" class="row-title"><?= e($r['supplier_name']) ?></a><b><?= number_format((float)$r['avg_rating'], 2) ?></b></div>
                                <span class="bar-track"><span class="bar-fill" style="width: <?= $r['avg_rating'] / 5 * 100 ?>%"></span></span>
                                <div class="cell-sub mt-1">Chất lượng <?= $r['q'] ?> &middot; Giao hàng <?= $r['d'] ?> &middot; Dịch vụ <?= $r['sv'] ?> &middot; <?= $r['cnt'] ?> lượt</div>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ol>
            <?php else: ?>
                <?= empty_state('Chưa có dữ liệu xếp hạng.', 'bar-chart') ?>
            <?php endif; ?>
        </div>
    </div>
</div>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
