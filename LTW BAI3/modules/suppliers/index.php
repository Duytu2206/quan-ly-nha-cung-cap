<?php
// Danh sách nhà cung cấp: admin xem dạng bảng quản lý, khách hàng xem dạng thẻ
defined('APP_ROOT') || exit;

$pdo = db();

// ----- 1. Xoá nhà cung cấp (chỉ admin mới vào được nhánh POST) -----
if (get('action') === 'delete') {
    require_post();
    $id = (int)post('id');
    try {
        $logo = $pdo->prepare('SELECT logo_url FROM suppliers WHERE supplier_id = ?');
        $logo->execute([$id]);
        $logoPath = $logo->fetchColumn();
        $pdo->prepare('DELETE FROM suppliers WHERE supplier_id = ?')->execute([$id]);
        delete_upload($logoPath ?: null);
        flash('success', 'Đã xoá nhà cung cấp (kèm người liên hệ và đánh giá).');
    } catch (PDOException $e) {
        flash('danger', ($e->errorInfo[1] ?? 0) == 1451
            ? 'Không thể xoá: nhà cung cấp đã có giao dịch. Hãy chuyển sang trạng thái "Ngừng hợp tác".'
            : db_error_message($e));
    }
    redirect(url('suppliers'));
}

// ----- 2. Bộ lọc + phân trang -----
$keyword  = get('q');
$category = (int)get('category');
$status   = get('status');
$sort     = get('sort', 'newest');
$page     = max(1, (int)get('page', '1'));
$perPage  = is_admin() ? 10 : 12;

$statusOptions = ['active' => 'Đang hợp tác', 'inactive' => 'Ngừng hợp tác'];
$sortOptions   = ['newest' => 'Mới nhất', 'name' => 'Tên A-Z', 'rating' => 'Đánh giá cao'];
if (is_admin()) {
    $statusOptions['blacklisted'] = 'Danh sách đen';
    $sortOptions['debt'] = 'Công nợ lớn';
}

$where  = [visible_suppliers_sql()];
$params = [];
if ($keyword !== '') {
    $where[] = '(s.supplier_name LIKE ? OR s.supplier_code LIKE ? OR s.tax_code LIKE ? OR s.email LIKE ? OR s.phone LIKE ?)';
    array_push($params, ...array_fill(0, 5, "%$keyword%"));
}
if ($category) {
    $where[]  = 's.category_id = ?';
    $params[] = $category;
}
if (isset($statusOptions[$status])) {
    $where[]  = 's.status = ?';
    $params[] = $status;
}
$whereSql = 'WHERE ' . implode(' AND ', $where);

$orderBy = match (isset($sortOptions[$sort]) ? $sort : 'newest') {
    'name'   => 's.supplier_name ASC',
    'rating' => 's.avg_rating DESC',
    'debt'   => 'debt DESC',
    default  => 's.supplier_id DESC',
};

$count = $pdo->prepare("SELECT COUNT(*) FROM suppliers s $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();

$offset = ($page - 1) * $perPage;
$debtColumn = is_admin()
    ? 'COALESCE((SELECT SUM(remaining_amount) FROM supply_transactions t WHERE t.supplier_id = s.supplier_id), 0) AS debt'
    : '0 AS debt';
$stmt = $pdo->prepare("
    SELECT s.*, c.category_name, $debtColumn
      FROM suppliers s
      JOIN supplier_categories c ON c.category_id = s.category_id
      $whereSql
     ORDER BY $orderBy
     LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

$categories = $pdo->query('SELECT category_id, category_name FROM supplier_categories ORDER BY category_name')->fetchAll();

// ----- 3. Giao diện -----
$pageTitle  = 'Nhà cung cấp';
$activeMenu = 'suppliers';
require APP_ROOT . '/layouts/header.php';

echo page_header('Nhà cung cấp', 'Tìm thấy ' . $total . ' nhà cung cấp.', is_admin()
    ? '<a href="' . href('suppliers.form') . '" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm mới</a>'
    : '');
?>
<form class="filter-bar" method="get" action="index.php">
    <?= route_field('suppliers') ?>
    <div class="filter-search">
        <i class="bi bi-search" aria-hidden="true"></i>
        <input type="search" name="q" class="form-control" placeholder="Tên, mã, mã số thuế, email, số điện thoại" aria-label="Tìm kiếm" value="<?= e($keyword) ?>">
    </div>
    <select name="category" class="form-select" aria-label="Danh mục">
        <option value="">Tất cả danh mục</option>
        <?= options($categories, $category, 'category_id', 'category_name') ?>
    </select>
    <select name="status" class="form-select" aria-label="Trạng thái">
        <option value="">Mọi trạng thái</option>
        <?php foreach ($statusOptions as $v => $l): ?>
            <option value="<?= $v ?>" <?= $status === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sort" class="form-select" aria-label="Sắp xếp">
        <?php foreach ($sortOptions as $v => $l): ?>
            <option value="<?= $v ?>" <?= $sort === $v ? 'selected' : '' ?>><?= $l ?></option>
        <?php endforeach; ?>
    </select>
    <button class="btn btn-outline-primary" type="submit">Lọc</button>
</form>

<?php if (!$suppliers): ?>
    <div class="card"><?= empty_state('Không tìm thấy nhà cung cấp nào.', 'search') ?></div>

<?php elseif (is_admin()): ?>
    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover mb-0">
                <thead>
                <tr>
                    <th class="col-identity">Nhà cung cấp</th><th>Danh mục</th><th>Liên hệ</th><th>Đánh giá</th>
                    <th class="text-end">Công nợ / hạn mức</th><th>Trạng thái</th><th class="text-end">Thao tác</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($suppliers as $s): $over = $s['credit_limit'] > 0 && $s['debt'] > $s['credit_limit']; ?>
                    <tr>
                        <td>
                            <div class="cell-identity">
                                <?= supplier_logo($s) ?>
                                <div>
                                    <a href="<?= href('suppliers.view', ['id' => $s['supplier_id']]) ?>" class="row-title"><?= e($s['supplier_name']) ?></a>
                                    <div class="cell-sub"><?= e($s['supplier_code']) ?></div>
                                </div>
                            </div>
                        </td>
                        <td><?= e($s['category_name']) ?></td>
                        <td><?= e($s['phone']) ?><div class="cell-sub"><?= e($s['email']) ?></div></td>
                        <td class="text-nowrap"><?= stars($s['avg_rating']) ?></td>
                        <td class="text-end text-nowrap">
                            <span class="fw-medium"><?= money($s['debt']) ?></span>
                            <div class="cell-sub"><?= money($s['credit_limit']) ?></div>
                            <?php if ($over): ?><div><?= pill('bad', 'Vượt hạn mức') ?></div><?php endif; ?>
                        </td>
                        <td><?= supplier_status_badge($s['status']) ?></td>
                        <td class="text-end table-actions">
                            <a href="<?= href('suppliers.form', ['id' => $s['supplier_id']]) ?>" class="btn btn-icon" title="Sửa" aria-label="Sửa <?= e($s['supplier_name']) ?>"><i class="bi bi-pencil"></i></a>
                            <button class="btn btn-icon btn-icon-danger" title="Xoá" aria-label="Xoá <?= e($s['supplier_name']) ?>"
                                    data-confirm="Xoá nhà cung cấp &quot;<?= e($s['supplier_name']) ?>&quot;? Người liên hệ và đánh giá sẽ bị xoá theo."
                                    data-action="<?= href('suppliers', ['action' => 'delete']) ?>" data-id="<?= $s['supplier_id'] ?>"><i class="bi bi-trash"></i></button>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?= pagination($total, $page, $perPage) ?>
    </div>

<?php else: ?>
    <div class="row g-3">
        <?php foreach ($suppliers as $s): ?>
            <div class="col-md-6 col-xl-4">
                <a class="card supplier-card h-100" href="<?= href('suppliers.view', ['id' => $s['supplier_id']]) ?>">
                    <div class="card-body">
                        <div class="cell-identity mb-3">
                            <?= supplier_logo($s) ?>
                            <div>
                                <div class="row-title"><?= e($s['supplier_name']) ?></div>
                                <div class="cell-sub"><?= e($s['category_name']) ?></div>
                            </div>
                        </div>
                        <div class="supplier-rating">
                            <?php if ((float)$s['avg_rating'] > 0): ?>
                                <?= stars($s['avg_rating']) ?> <b><?= number_format((float)$s['avg_rating'], 1) ?></b>
                            <?php else: ?>
                                <span class="cell-sub">Chưa có đánh giá</span>
                            <?php endif; ?>
                        </div>
                        <ul class="info-list">
                            <?php if ($s['phone']): ?><li><i class="bi bi-telephone"></i><?= e($s['phone']) ?></li><?php endif; ?>
                            <?php if ($s['email']): ?><li><i class="bi bi-envelope"></i><?= e($s['email']) ?></li><?php endif; ?>
                            <?php if ($s['address']): ?><li><i class="bi bi-geo-alt"></i><?= e($s['address']) ?></li><?php endif; ?>
                        </ul>
                    </div>
                    <div class="supplier-foot"><?= supplier_status_badge($s['status']) ?><span class="supplier-more">Xem chi tiết <i class="bi bi-arrow-right"></i></span></div>
                </a>
            </div>
        <?php endforeach; ?>
    </div>
    <div class="mt-3"><?= pagination($total, $page, $perPage) ?></div>
<?php endif; ?>
<?php require APP_ROOT . '/layouts/footer.php'; ?>
