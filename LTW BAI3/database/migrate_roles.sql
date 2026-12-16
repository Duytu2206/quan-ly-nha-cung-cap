-- =============================================================
--  CHUYỂN CSDL ĐÃ CÓ SANG 2 VAI TRÒ: admin và customer (giữ nguyên dữ liệu)
--  Chỉ cần chạy nếu CSDL được tạo từ bản cũ có vai trò nhân viên (staff).
--  Chạy lại nhiều lần vẫn an toàn.
-- =============================================================
USE supplier_db;

ALTER TABLE users MODIFY role ENUM('admin','staff','customer') NOT NULL DEFAULT 'customer';

SET @admin_id := (SELECT MIN(user_id) FROM users WHERE role = 'admin');

-- Giao dịch và đánh giá do nhân viên tạo được chuyển sang tên admin.
-- IGNORE: nếu admin đã đánh giá cùng nhà cung cấp trong cùng ngày thì giữ nguyên dòng đó.
UPDATE supply_transactions t JOIN users u ON u.user_id = t.created_by
   SET t.created_by = @admin_id WHERE u.role = 'staff';
UPDATE IGNORE supplier_evaluations e JOIN users u ON u.user_id = e.evaluated_by
   SET e.evaluated_by = @admin_id WHERE u.role = 'staff';

-- Tài khoản nhân viên trở thành khách hàng
UPDATE users SET username = 'khachhang1' WHERE username = 'nhanvien1';
UPDATE users SET username = 'khachhang2' WHERE username = 'nhanvien2';
UPDATE users SET role = 'customer' WHERE role = 'staff';

ALTER TABLE users MODIFY role ENUM('admin','customer') NOT NULL DEFAULT 'customer';
