<?php
require_once __DIR__ . '/includes/auth.php';
require_login();

$pdo = db();
$action = get('action');

// ----- Xử lý thêm / sửa / xoá -----
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_post();
    try {
        if ($action === 'delete') {
            require_admin();
            $pdo->prepare('DELETE FROM supplier_categories WHERE category_id = ?')->execute([(int)post('id')]);
            flash('success', 'Đã xoá danh mục.');
        } else {
            $id   = (int)post('category_id');
            $name = post('category_name');
            $desc = post('description');
            if ($name === '' || mb_strlen($name) > 100) {
                throw new InvalidArgumentException('Tên danh mục bắt buộc và tối đa 100 ký tự.');
            }
            if ($id) {
                $pdo->prepare('UPDATE supplier_categories SET category_name = ?, description = ? WHERE category_id = ?')
                    ->execute([$name, $desc ?: null, $id]);
                flash('success', 'Đã cập nhật danh mục.');
            } else {
                $pdo->prepare('INSERT INTO supplier_categories (category_name, description) VALUES (?, ?)')
                    ->execute([$name, $desc ?: null]);
                flash('success', 'Đã thêm danh mục mới.');
            }
        }
    } catch (PDOException $e) {
        flash('danger', $e->errorInfo[1] == 1451
            ? 'Không thể xoá: danh mục đang có nhà cung cấp (ràng buộc RESTRICT).'
            : db_error_message($e));
    } catch (InvalidArgumentException $e) {
        flash('danger', $e->getMessage());
    }
    redirect('categories.php');
}

$categories = $pdo->query('
    SELECT c.*, COUNT(s.supplier_id) AS supplier_count
      FROM supplier_categories c
      LEFT JOIN suppliers s ON s.category_id = c.category_id
     GROUP BY c.category_id
     ORDER BY c.category_name
')->fetchAll();

$pageTitle  = 'Danh mục nhà cung cấp';
$activeMenu = 'categories';
require __DIR__ . '/includes/header.php';
?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0">Danh mục nhà cung cấp</h1>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal"
            data-id="" data-name="" data-desc=""><i class="bi bi-plus-lg me-1"></i>Thêm danh mục</button>
</div>

<div class="card shadow-sm">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead class="table-light">
            <tr><th>#</th><th>Tên danh mục</th><th>Mô tả</th><th class="text-center">Số NCC</th><th class="text-end">Thao tác</th></tr>
            </thead>
            <tbody>
            <?php foreach ($categories as $c): ?>
                <tr>
                    <td><?= $c['category_id'] ?></td>
                    <td class="fw-semibold"><?= e($c['category_name']) ?></td>
                    <td class="text-body-secondary"><?= e($c['description']) ?></td>
                    <td class="text-center">
                        <a href="suppliers.php?category=<?= $c['category_id'] ?>" class="badge text-bg-primary text-decoration-none"><?= $c['supplier_count'] ?></a>
                    </td>
                    <td class="text-end table-actions">
                        <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#categoryModal"
                                data-id="<?= $c['category_id'] ?>" data-name="<?= e($c['category_name']) ?>" data-desc="<?= e($c['description']) ?>">
                            <i class="bi bi-pencil"></i></button>
                        <?php if (is_admin()): ?>
                        <button class="btn btn-sm btn-outline-danger" data-confirm="Xoá danh mục &quot;<?= e($c['category_name']) ?>&quot;?"
                                data-action="categories.php?action=delete" data-id="<?= $c['category_id'] ?>"><i class="bi bi-trash"></i></button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$categories): ?><tr><td colspan="5" class="text-center text-body-secondary py-4">Chưa có danh mục.</td></tr><?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- Modal thêm / sửa -->
<div class="modal fade" id="categoryModal" tabindex="-1">
    <div class="modal-dialog">
        <form method="post" action="categories.php" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="category_id" id="catId">
            <div class="modal-header">
                <h5 class="modal-title" id="catTitle">Danh mục</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Tên danh mục <span class="text-danger">*</span></label>
                    <input type="text" name="category_name" id="catName" class="form-control" maxlength="100" required>
                    <div class="invalid-feedback">Vui lòng nhập tên danh mục.</div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mô tả</label>
                    <textarea name="description" id="catDesc" class="form-control" rows="3" maxlength="255"></textarea>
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
document.getElementById('categoryModal').addEventListener('show.bs.modal', function (ev) {
    const b = ev.relatedTarget;
    document.getElementById('catId').value   = b.dataset.id;
    document.getElementById('catName').value = b.dataset.name;
    document.getElementById('catDesc').value = b.dataset.desc;
    document.getElementById('catTitle').textContent = b.dataset.id ? 'Sửa danh mục' : 'Thêm danh mục';
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
