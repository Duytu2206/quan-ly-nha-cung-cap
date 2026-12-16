<?php defined('APP_ROOT') || exit; ?>
    </main>
    <footer class="site-footer">&copy; <?= date('Y') ?> Hệ thống quản lý nhà cung cấp &middot; LTW Bài 3</footer>
</div>

<?php if (is_admin()): ?>
<!-- Hộp xác nhận xoá/khoá dùng chung -->
<div class="modal fade" id="confirmModal" tabindex="-1" aria-labelledby="confirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" class="modal-content" id="confirmForm">
            <?= csrf_field() ?>
            <div class="modal-header">
                <h2 class="modal-title" id="confirmTitle">Xác nhận</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
            </div>
            <div class="modal-body" id="confirmMessage">Bạn có chắc không?</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Huỷ</button>
                <button type="submit" class="btn btn-danger">Đồng ý</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="assets/js/app.js"></script>
</body>
</html>
