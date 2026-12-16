<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$id  = (int)get('id');

$ev = [
    'supplier_id' => (int)get('supplier_id'), 'evaluation_date' => date('Y-m-d'),
    'quality_score' => 3, 'delivery_score' => 3, 'service_score' => 3, 'comment' => '',
];
if ($id) {
    $q = $pdo->prepare('SELECT * FROM supplier_evaluations WHERE evaluation_id = ?');
    $q->execute([$id]);
    $ev = $q->fetch();
    if (!$ev || (!is_admin() && (int)$ev['evaluated_by'] !== (int)current_user()['user_id'])) {
        flash('danger', 'Không tìm thấy đánh giá hoặc bạn không có quyền sửa.');
        redirect('evaluations.php');
    }
}

$labels = ['quality_score' => 'Chất lượng sản phẩm', 'delivery_score' => 'Giao hàng (đúng hạn, đầy đủ)', 'service_score' => 'Dịch vụ / hỗ trợ'];

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    foreach (['supplier_id', 'evaluation_date', 'quality_score', 'delivery_score', 'service_score', 'comment'] as $f) {
        $ev[$f] = post($f);
    }
    if (!(int)$ev['supplier_id']) {
        $errors[] = 'Vui lòng chọn nhà cung cấp.';
    }
    if (!strtotime($ev['evaluation_date']) || $ev['evaluation_date'] > date('Y-m-d')) {
        $errors[] = 'Ngày đánh giá không hợp lệ (không được ở tương lai).';
    }
    foreach ($labels as $k => $label) {
        if (!ctype_digit((string)$ev[$k]) || $ev[$k] < 1 || $ev[$k] > 5) {
            $errors[] = "Điểm \"$label\" phải từ 1 đến 5.";
        }
    }

    if (!$errors) {
        $data = [(int)$ev['supplier_id'], $ev['evaluation_date'], (int)$ev['quality_score'],
                 (int)$ev['delivery_score'], (int)$ev['service_score'], $ev['comment'] ?: null];
        try {
            if ($id) {
                $data[] = $id;
                $pdo->prepare('UPDATE supplier_evaluations SET supplier_id=?, evaluation_date=?, quality_score=?, delivery_score=?,
                               service_score=?, comment=? WHERE evaluation_id=?')->execute($data);
                flash('success', 'Đã cập nhật đánh giá.');
            } else {
                $data[] = current_user()['user_id'];
                $pdo->prepare('INSERT INTO supplier_evaluations (supplier_id, evaluation_date, quality_score, delivery_score,
                               service_score, comment, evaluated_by) VALUES (?,?,?,?,?,?,?)')->execute($data);
                flash('success', 'Đã thêm đánh giá. Điểm trung bình của nhà cung cấp đã được cập nhật.');
            }
            redirect('supplier_view.php?id=' . (int)$ev['supplier_id'] . '&tab=evaluations');
        } catch (PDOException $e) {
            $errors[] = $e->errorInfo[1] == 1062
                ? 'Bạn đã đánh giá nhà cung cấp này trong ngày đã chọn.'
                : db_error_message($e);
        }
    }
}

$suppliers = $pdo->query("SELECT supplier_id, CONCAT(supplier_code, ' - ', supplier_name) AS label FROM suppliers ORDER BY supplier_name")->fetchAll();

$pageTitle  = $id ? 'Sửa đánh giá' : 'Đánh giá nhà cung cấp';
$activeMenu = 'evaluations';
require __DIR__ . '/includes/header.php';
?>
<nav aria-label="breadcrumb">
    <ol class="breadcrumb">
        <li class="breadcrumb-item"><a href="evaluations.php">Đánh giá</a></li>
        <li class="breadcrumb-item active"><?= e($pageTitle) ?></li>
    </ol>
</nav>
<div class="row justify-content-center">
    <div class="col-lg-7">
        <div class="card shadow-sm">
            <div class="card-header bg-white"><h5 class="mb-0"><?= e($pageTitle) ?></h5></div>
            <div class="card-body">
                <?php if ($errors): ?>
                    <div class="alert alert-danger"><ul class="mb-0"><?php foreach ($errors as $err): ?><li><?= e($err) ?></li><?php endforeach; ?></ul></div>
                <?php endif; ?>
                <form method="post" class="needs-validation" novalidate>
                    <?= csrf_field() ?>
                    <div class="row g-3">
                        <div class="col-md-8">
                            <label class="form-label">Nhà cung cấp <span class="text-danger">*</span></label>
                            <select name="supplier_id" class="form-select" required>
                                <option value="">-- Chọn --</option>
                                <?= options($suppliers, $ev['supplier_id'], 'supplier_id', 'label') ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Ngày đánh giá</label>
                            <input type="date" name="evaluation_date" class="form-control" value="<?= e($ev['evaluation_date']) ?>" max="<?= date('Y-m-d') ?>" required>
                        </div>
                        <?php foreach ($labels as $k => $label): ?>
                            <div class="col-12">
                                <label class="form-label d-flex justify-content-between">
                                    <span><?= $label ?></span><b><span id="<?= $k ?>_val"><?= (int)$ev[$k] ?></span>/5</b>
                                </label>
                                <input type="range" class="form-range score-input" name="<?= $k ?>" min="1" max="5" step="1" value="<?= (int)$ev[$k] ?>"
                                       oninput="document.getElementById('<?= $k ?>_val').textContent = this.value">
                            </div>
                        <?php endforeach; ?>
                        <div class="col-12">
                            <div class="alert alert-info py-2 mb-0">Điểm tổng (tự tính trong CSDL): <b id="overallPreview"></b> / 5</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Nhận xét</label>
                            <textarea name="comment" class="form-control" rows="4"><?= e($ev['comment']) ?></textarea>
                        </div>
                    </div>
                    <hr>
                    <div class="d-flex justify-content-end gap-2">
                        <a href="evaluations.php" class="btn btn-secondary">Huỷ</a>
                        <button class="btn btn-primary"><i class="bi bi-save me-1"></i>Lưu</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
