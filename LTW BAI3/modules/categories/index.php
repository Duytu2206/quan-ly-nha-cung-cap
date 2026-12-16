<?php
// Danh mục nhà cung cấp: khách hàng xem, admin thêm/sửa/xoá
defined('APP_ROOT') || exit;

$pdo    = db();
$action = get('action');

// ----- 1. Xử lý thêm / sửa / xoá (chỉ admin mới vào được nhánh POST) -----
if (is_post()) {
    try {
        if ($action === 'delete') {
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
        flash('danger', ($e->errorInfo[1] ?? 0) == 1451
            ? 'Không thể xoá: danh mục đang có nhà cung cấp.'
            : db_error_message($e));
    } catch (InvalidArgumentException $e) {
        flash('danger', $e->getMessage());
    }
    redirect(url('categories'));
}

// ----- 2. Lấy dữ liệu -----
$visible = visible_suppliers_sql();
$categories = $pdo->query("
    SELECT c.category_id, c.category_name, c.description, COUNT(s.supplier_id) AS supplier_count
      FROM supplier_categories c
      LEFT JOIN suppliers s ON s.category_id = c.category_id AND $visible
     GROUP BY c.category_id, c.category_name, c.description
     ORDER BY c.category_name
")->fetchAll();

// ----- 3. Giao diện -----
$pageTitle  = 'Danh mục nhà cung cấp';
$activeMenu = 'categories';
require APP_ROOT . '/layouts/header.php';

echo page_header('Danh mục', count($categories) . ' nhóm nhà cung cấp.', is_admin()
    ? '<button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#categoryModal" data-record="{}"><i class="bi bi-plus-lg me-1"></i>Thêm danh mục</button>'
    : '');
?>
<?php if ($categories): ?>
<div class="row g-3">
    <?php foreach ($categories as $c): ?>
        <div class="col-md-6 col-xl-4">
            <div class="card category-card h-100">
                <div class="card-body">
                    <h2 class="category-name"><?= e($c['category_name']) ?></h2>
                    <p class="category-desc"><?= e($c['description']) ?: 'Chưa có mô tả.' ?></p>
                </div>
                <div class="category-foot">
                    <a href="<?= href('suppliers', ['category' => $c['category_id']]) ?>"><?= $c['supplier_count'] ?> nhà cung cấp <i class="bi bi-arrow-right"></i></a>
                    <?php if (is_admin()): ?>
                        <span class="table-actions">
                            <button class="btn btn-icon" title="Sửa" aria-label="Sửa danh mục <?= e($c['category_name']) ?>" data-bs-toggle="modal" data-bs-target="#categoryModal"
                                    data-record="<?= e(json_encode($c)) ?>"><i class="bi bi-pencil"></i></button>
                            <button class="btn btn-icon btn-icon-danger" title="Xoá" aria-label="Xoá danh mục <?= e($c['category_name']) ?>"
                                    data-confirm="Xoá danh mục &quot;<?= e($c['category_name']) ?>&quot;?"
                                    data-action="<?= href('categories', ['action' => 'delete']) ?>" data-id="<?= $c['category_id'] ?>"><i class="bi bi-trash"></i></button>
                        </span>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
<?php else: ?>
    <div class="card"><?= empty_state('Chưa có danh mục.', 'tags') ?></div>
<?php endif; ?>

<?php if (is_admin()): ?>
<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="catTitle" aria-hidden="true" data-record-modal data-pk="category_id">
    <div class="modal-dialog">
        <form method="post" action="<?= href('categories') ?>" class="modal-content needs-validation" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="category_id">
            <div class="modal-header">
                <h2 class="modal-title" id="catTitle" data-add-text="Thêm danh mục" data-edit-text="Sửa danh mục">Danh mục</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="catName">Tên danh mục <span class="req">*</span></label>
                    <input type="text" name="category_name" id="catName" class="form-control" maxlength="100" required>
                    <div class="invalid-feedback">Vui lòng nhập tên danh mục.</div>
                </div>
                <div>
                    <label class="form-label" for="catDesc">Mô tả</label>
                    <textarea name="description" id="catDesc" class="form-control" rows="3" maxlength="255"></textarea>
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
