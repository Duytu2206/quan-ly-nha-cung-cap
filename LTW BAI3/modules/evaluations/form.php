<?php
// Thêm / sửa đánh giá (admin)
defined('APP_ROOT') || exit;

$pdo = db();
$id  = (int)get('id');

// ----- 1. Dữ liệu ban đầu -----
$ev = [
    'supplier_id' => (int)get('supplier_id'), 'evaluation_date' => date('Y-m-d'),
    'quality_score' => 3, 'delivery_score' => 3, 'service_score' => 3, 'comment' => '',
];
if ($id) {
    $q = $pdo->prepare('SELECT * FROM supplier_evaluations WHERE evaluation_id = ?');
    $q->execute([$id]);
    $ev = $q->fetch();
    if (!$ev) {
        flash('danger', 'Không tìm thấy đánh giá.');
        redirect(url('evaluations'));
    }
}

$labels = ['quality_score' => 'Chất lượng sản phẩm', 'delivery_score' => 'Giao hàng (đúng hạn, đầy đủ)', 'service_score' => 'Dịch vụ / hỗ trợ'];

// ----- 2. Xử lý lưu -----
$errors = [];
if (is_post()) {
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
            redirect(url('suppliers.view', ['id' => (int)$ev['supplier_id'], 'tab' => 'evaluations']));
        } catch (PDOException $e) {
            $errors[] = ($e->errorInfo[1] ?? 0) == 1062
                ? 'Bạn đã đánh giá nhà cung cấp này trong ngày đã chọn.'
                : db_error_message($e);
        }
    }
}

$suppliers = $pdo->query("SELECT supplier_id, CONCAT(supplier_code, ' - ', supplier_name) AS label FROM suppliers ORDER BY supplier_name")->fetchAll();

// ----- 3. Giao diện -----
$pageTitle  = $id ? 'Sửa đánh giá' : 'Thêm đánh giá';
$activeMenu = 'evaluations';
require APP_ROOT . '/layouts/header.php';
?>
<?= back_link('evaluations', [], 'Danh sách đánh giá') ?>
<?= page_header($pageTitle) ?>
<?= render_errors($errors) ?>

<form method="post" action="<?= href('evaluations.form', $id ? ['id' => $id] : []) ?>" class="card form-medium needs-validation" novalidate>
    <?= csrf_field() ?>
    <div class="card-body">
        <div class="row g-3 mb-4">
            <div class="col-md-8">
                <label class="form-label" for="supplier_id">Nhà cung cấp <span class="req">*</span></label>
                <select id="supplier_id" name="supplier_id" class="form-select" required>
                    <option value="">Chọn nhà cung cấp</option>
                    <?= options($suppliers, $ev['supplier_id'], 'supplier_id', 'label') ?>
                </select>
                <div class="invalid-feedback">Chọn nhà cung cấp.</div>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="evaluation_date">Ngày đánh giá</label>
                <input type="date" id="evaluation_date" name="evaluation_date" class="form-control" value="<?= e($ev['evaluation_date']) ?>" max="<?= date('Y-m-d') ?>" required>
                <div class="invalid-feedback">Ngày không được ở tương lai.</div>
            </div>
        </div>

        <h2 class="form-section">Chấm điểm</h2>
        <?php foreach ($labels as $k => $label): ?>
            <div class="mb-3">
                <label class="form-label d-flex justify-content-between" for="<?= $k ?>">
                    <span><?= $label ?></span><b><span id="<?= $k ?>_val"><?= (int)$ev[$k] ?></span> / 5</b>
                </label>
                <input type="range" class="form-range score-input" id="<?= $k ?>" name="<?= $k ?>" min="1" max="5" step="1" value="<?= (int)$ev[$k] ?>">
            </div>
        <?php endforeach; ?>
        <div class="computed mb-4">Điểm tổng: <b id="overallPreview"></b> / 5</div>

        <label class="form-label" for="comment">Nhận xét</label>
        <textarea id="comment" name="comment" class="form-control" rows="4"><?= e($ev['comment']) ?></textarea>
    </div>
    <div class="form-foot">
        <a href="<?= href('evaluations') ?>" class="btn btn-light">Huỷ</a>
        <button class="btn btn-primary" type="submit"><i class="bi bi-check2 me-1"></i>Lưu</button>
    </div>
</form>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
