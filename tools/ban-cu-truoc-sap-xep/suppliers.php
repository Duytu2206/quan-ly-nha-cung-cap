<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();

// ----- Xoá nhà cung cấp (chỉ admin) -----
if (get('action') === 'delete') {
    require_post();
    require_admin();
    $id = (int)post('id');
    try {
        $logo = $pdo->prepare('SELECT logo_url FROM suppliers WHERE supplier_id = ?');
        $logo->execute([$id]);
        $logoPath = $logo->fetchColumn();
        $pdo->prepare('DELETE FROM suppliers WHERE supplier_id = ?')->execute([$id]);
        delete_upload($logoPath ?: null);
        flash('success', 'Đã xoá nhà cung cấp (kèm người liên hệ và đánh giá).');
    } catch (PDOException $e) {
        flash('danger', $e->errorInfo[1] == 1451
            ? 'Không thể xoá: nhà cung cấp đã có giao dịch. Hãy chuyển sang trạng thái "Ngừng hợp tác".'
            : db_error_message($e));
    }
    redirect('suppliers.php');
}

// ----- Bộ lọc + phân trang -----
$keyword  = get('q');
$category = (int)get('category');
$status   = get('status');
$sort     = get('sort', 'newest');
$page     = max(1, (int)get('page', 1));
$perPage  = 10;

$where  = [];
$params = [];
if ($keyword !== '') {
    $where[] = '(s.supplier_name LIKE ? OR s.supplier_code LIKE ? OR s.tax_code LIKE ? OR s.email LIKE ? OR s.phone LIKE ?)';
    array_push($params, ...array_fill(0, 5, "%$keyword%"));
}
if ($category) {
    $where[]  = 's.category_id = ?';
    $params[] = $category;
}
if (in_array($status, ['active', 'inactive', 'blacklisted'], true)) {
    $where[]  = 's.status = ?';
    $params[] = $status;
}
$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$orderBy = match ($sort) {
    'name'   => 's.supplier_name ASC',
    'rating' => 's.avg_rating DESC',
    'debt'   => 'debt DESC',
    default  => 's.supplier_id DESC',
};

$count = $pdo->prepare("SELECT COUNT(*) FROM suppliers s $whereSql");
$count->execute($params);
$total = (int)$count->fetchColumn();

$offset = ($page - 1) * $perPage;
$stmt = $pdo->prepare("
    SELECT s.*, c.category_name,
           COALESCE((SELECT SUM(remaining_amount) FROM supply_transactions t WHERE t.supplier_id = s.supplier_id), 0) AS debt
      FROM suppliers s
      JOIN supplier_categories c ON c.category_id = s.category_id
      $whereSql
     ORDER BY $orderBy
     LIMIT $perPage OFFSET $offset
");
$stmt->execute($params);
$suppliers = $stmt->fetchAll();

$categories = $pdo->query('SELECT category_id, category_name FROM supplier_categories ORDER BY category_name')->fetchAll();

$pageTitle  = 'Nhà cung cấp';
$activeMenu = 'suppliers';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Nhà cung cấp <span class="badge text-bg-secondary fs-6 align-middle"><?= $total ?></span></h1>
    <a href="supplier_form.php" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>Thêm mới</a>
</div>

<form class="card card-body shadow-sm mb-3" method="get">
    <div class="row g-2">
        <div class="col-md-4">
            <div class="input-group">
                <span class="input-group-text"><i class="bi bi-search"></i></span>
                <input type="text" name="q" class="form-control" placeholder="Tên, mã, MST, email, SĐT..." value="<?= e($keyword) ?>">
            </div>
        </div>
        <div class="col-md-3">
            <select name="category" class="form-select">
                <option value="">-- Tất cả danh mục --</option>
                <?= options($categories, $category, 'category_id', 'category_name') ?>
            </select>
        </div>
        <div class="col-md-2">
            <select name="status" class="form-select">
                <option value="">-- Trạng thái --</option>
                <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Đang hợp tác</option>
                <option value="inactive" <?= $status === 'inactive' ? 'selected' : '' ?>>Ngừng hợp tác</option>
                <option value="blacklisted" <?= $status === 'blacklisted' ? 'selected' : '' ?>>Danh sách đen</option>
            </select>
        </div>
        <div class="col-md-2">
            <select name="sort" class="form-select">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>Tên A-Z</option>
                <option value="rating" <?= $sort === 'rating' ? 'selected' : '' ?>>Đánh giá cao</option>
                <option value="debt" <?= $sort === 'debt' ? 'selected' : '' ?>>Công nợ lớn</option>
            </select>
        </div>
        <div class="col-md-1 d-grid">
            <button class="btn btn-outline-primary">Lọc</button>
        </div>
    </div>
</form>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr>
                <th>Nhà cung cấp</th><th>Danh mục</th><th>MST</th><th>Liên hệ</th>
                <th>Đánh giá</th><th class="text-end">Hạn mức</th><th class="text-end">Công nợ</th><th>Trạng thái</th><th class="text-end">Thao tác</th>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($suppliers as $s): $over = $s['credit_limit'] > 0 && $s['debt'] > $s['credit_limit']; ?>
                <tr>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <?php if ($s['logo_url']): ?>
                                <img src="<?= e($s['logo_url']) ?>" class="logo-thumb" alt="">
                            <?php else: ?>
                                <span class="logo-thumb logo-placeholder"><?= e(mb_substr($s['supplier_name'], 0, 1)) ?></span>
                            <?php endif; ?>
                            <div>
                                <a href="supplier_view.php?id=<?= $s['supplier_id'] ?>" class="fw-semibold text-decoration-none"><?= e($s['supplier_name']) ?></a>
                                <div class="small text-body-secondary"><?= e($s['supplier_code']) ?></div>
                            </div>
                        </div>
                    </td>
                    <td><?= e($s['category_name']) ?></td>
                    <td><?= e($s['tax_code']) ?></td>
                    <td class="small"><?= e($s['phone']) ?><br><span class="text-body-secondary"><?= e($s['email']) ?></span></td>
                    <td class="text-nowrap"><?= stars($s['avg_rating']) ?></td>
                    <td class="text-end text-nowrap"><?= money($s['credit_limit']) ?></td>
                    <td class="text-end text-nowrap <?= $over ? 'text-danger fw-bold' : '' ?>" <?= $over ? 'title="Vượt hạn mức tín dụng"' : '' ?>>
                        <?= money($s['debt']) ?><?= $over ? ' <i class="bi bi-exclamation-circle"></i>' : '' ?>
                    </td>
                    <td><?= supplier_status_badge($s['status']) ?></td>
                    <td class="text-end table-actions">
                        <a href="supplier_view.php?id=<?= $s['supplier_id'] ?>" class="btn btn-sm btn-outline-secondary" title="Chi tiết"><i class="bi bi-eye"></i></a>
                        <a href="supplier_form.php?id=<?= $s['supplier_id'] ?>" class="btn btn-sm btn-outline-primary" title="Sửa"><i class="bi bi-pencil"></i></a>
                        <?php if (is_admin()): ?>
                        <button class="btn btn-sm btn-outline-danger" title="Xoá" data-confirm="Xoá nhà cung cấp &quot;<?= e($s['supplier_name']) ?>&quot;? Người liên hệ và đánh giá sẽ bị xoá theo."
                                data-action="suppliers.php?action=delete" data-id="<?= $s['supplier_id'] ?>"><i class="bi bi-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$suppliers): ?><tr><td colspan="9" class="text-center text-body-secondary py-4">Không tìm thấy nhà cung cấp nào.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white"><?= pagination($total, $page, $perPage) ?></div>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
