# LTW Bài 3 – Website quản lý nhà cung cấp

Website gồm đủ 3 phần:

| Phần | Công nghệ | Vị trí |
|---|---|---|
| Frontend | HTML5, Bootstrap 5.3 (CDN), Bootstrap Icons, JavaScript | các file `*.php` (phần HTML), `assets/` |
| Backend | PHP 8 thuần + PDO (prepared statements), session, CSRF | `config/`, `includes/`, các file `*.php` |
| Database | MySQL 8 / MariaDB (XAMPP) | `database/supplier_db.sql` |

## Cài đặt với XAMPP

1. Copy cả thư mục `LTW BAI3` vào `C:\xampp\htdocs\` (có thể đổi tên thành `ltw-bai3` cho dễ gõ URL).
2. Mở XAMPP Control Panel → Start **Apache** và **MySQL**.
3. Vào http://localhost/phpmyadmin → tab **Import** → chọn file `database/supplier_db.sql` → **Import**.
   (Script tự tạo CSDL `supplier_db`, bảng, trigger, view và dữ liệu mẫu.)
4. Nếu MySQL có mật khẩu, sửa `DB_USER` / `DB_PASS` trong `config/database.php`.
5. Mở http://localhost/ltw-bai3/ (hoặc `http://localhost/LTW%20BAI3/`).

Tài khoản mẫu (mật khẩu đều là `123456`):

| Tài khoản | Vai trò |
|---|---|
| `admin` | Admin – toàn quyền, quản lý người dùng, xoá dữ liệu |
| `nhanvien1`, `nhanvien2` | Nhân viên – thêm/sửa NCC, giao dịch, đánh giá |

> Mật khẩu mẫu lưu dạng `plain:123456`; lần đăng nhập đầu tiên hệ thống tự mã hoá lại bằng `password_hash()` (bcrypt).

## Chức năng

- **Đăng nhập / đăng xuất / đổi mật khẩu**, phân quyền admin – nhân viên.
- **Tổng quan (dashboard)**: số NCC, tổng giá trị giao dịch, công nợ, hoá đơn quá hạn, NCC theo danh mục, top đánh giá, top công nợ.
- **Danh mục NCC**: thêm/sửa/xoá (không xoá được danh mục đang có NCC – RESTRICT).
- **Nhà cung cấp**: tìm kiếm, lọc theo danh mục/trạng thái, sắp xếp, phân trang; thêm/sửa có upload logo; trang chi tiết có tab người liên hệ, giao dịch, đánh giá; cảnh báo vượt hạn mức tín dụng.
- **Người liên hệ**: thêm/sửa/xoá trong trang chi tiết NCC, chỉ 1 người liên hệ chính.
- **Giao dịch cung ứng**: lọc theo NCC / trạng thái / khoảng ngày, tổng hợp tiền, ghi nhận thanh toán, upload file hoá đơn, đánh dấu quá hạn; không cho tạo giao dịch với NCC trong danh sách đen.
- **Đánh giá NCC**: chấm 3 tiêu chí 1–5 sao, điểm tổng tự tính, bảng xếp hạng; `avg_rating` của NCC tự cập nhật bằng trigger.
- **Người dùng** (admin): thêm/sửa, đổi vai trò, đặt lại mật khẩu, khoá/mở khoá.

## Thay đổi so với sơ đồ CSDL ban đầu

- Thêm `created_at`, `updated_at`; thêm `users.email`, `supply_transactions.note`.
- `users.role` = `ENUM('admin','staff')`; `suppliers.status` = `ENUM('active','inactive','blacklisted')`.
- `supply_transactions.invoice_number` là UNIQUE; `remaining_amount` và `payment_status` là **cột generated** (tự tính từ `total_amount`, `paid_amount`).
- `supplier_evaluations.overall_score` là **cột generated** = trung bình 3 điểm; CHECK điểm 1..5; mỗi người chỉ đánh giá 1 NCC 1 lần/ngày.
- CHECK: `paid_amount <= total_amount`, `due_date >= transaction_date`, `credit_limit >= 0`.
- 3 **trigger** cập nhật cache `suppliers.avg_rating` khi thêm/sửa/xoá đánh giá.
- **View** `v_supplier_debt` tổng hợp công nợ theo NCC.
- Khoá ngoại: danh mục→NCC `RESTRICT`, NCC→người liên hệ `CASCADE`, NCC→giao dịch `RESTRICT`, NCC→đánh giá `CASCADE`, người dùng→giao dịch/đánh giá `RESTRICT`.

## Cấu trúc thư mục

```
LTW BAI3/
├── assets/css/style.css, assets/js/app.js
├── config/database.php        # kết nối PDO
├── database/supplier_db.sql   # schema + trigger + view + dữ liệu mẫu
├── includes/                  # auth, hàm tiện ích, header/footer (layout Bootstrap)
├── uploads/                   # logo NCC và file hoá đơn (chặn chạy script bằng .htaccess)
├── index.php                  # dashboard
├── login.php, logout.php, profile.php
├── categories.php
├── suppliers.php, supplier_form.php, supplier_view.php, contacts.php
├── transactions.php, transaction_form.php
├── evaluations.php, evaluation_form.php
└── users.php
```

## Kiến thức tham khảo (w3schools)

- Bootstrap 5: https://www.w3schools.com/bootstrap5/ (grid, card, table, form, modal, navbar, badge, progress, tabs)
- PHP Forms & Validation: https://www.w3schools.com/php/php_forms.asp
- PHP Sessions: https://www.w3schools.com/php/php_sessions.asp
- PHP File Upload: https://www.w3schools.com/php/php_file_upload.asp
- PHP MySQL PDO / Prepared Statements: https://www.w3schools.com/php/php_mysql_prepared_statements.asp
- MySQL Foreign Key / Check / Views: https://www.w3schools.com/mysql/
