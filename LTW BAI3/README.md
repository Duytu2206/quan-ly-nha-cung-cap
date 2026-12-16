# LTW Bài 3 – Website quản lý nhà cung cấp

| Phần | Công nghệ |
|---|---|
| Frontend | HTML5, Bootstrap 5.3 và Bootstrap Icons (CDN), font Be Vietnam Pro, JavaScript |
| Backend | PHP 8 thuần + PDO (prepared statements), session, CSRF |
| Database | MySQL 8 / MariaDB |

## Vai trò

Mật khẩu của các tài khoản mẫu đều là `123456`.

| Tài khoản | Vai trò | Quyền |
|---|---|---|
| `admin` | Quản trị viên | Toàn quyền: danh mục, nhà cung cấp, người liên hệ, giao dịch, đánh giá, người dùng |
| `khachhang1`, `khachhang2` | Khách hàng | Chỉ xem: danh mục, nhà cung cấp, người liên hệ, đánh giá. Được đổi mật khẩu của chính mình |

Khách hàng **không** thấy giao dịch, công nợ, hạn mức tín dụng, trang người dùng, nhà cung cấp trong danh sách đen và tên người đánh giá. Tài khoản khách hàng do admin tạo ở trang **Người dùng**.

## Luồng hoạt động

```
Trình duyệt
   │  index.php?r=<tên trang>
   ▼
index.php            cổng vào duy nhất
   ▼
app/bootstrap.php    session → config/database.php → hàm tiện ích → đăng nhập
   ▼
app/routes.php       tên trang → file cần chạy + quyền truy cập
   ▼
authorize()          kiểm tra đăng nhập, vai trò, CSRF (app/auth.php)
   ▼
modules/<trang>.php  (1) xử lý dữ liệu gửi lên  (2) truy vấn  (3) giao diện
   ▼
layouts/             khung trang dùng chung
```

Luồng nghiệp vụ, cũng là thứ tự trên menu:

```
Đăng nhập → Tổng quan → Danh mục → Nhà cung cấp + người liên hệ → Giao dịch → Đánh giá → Người dùng
```

## Cấu trúc thư mục

```
LTW BAI3/
├── index.php              # cổng vào duy nhất
├── .htaccess              # Apache: chặn truy cập trực tiếp vào mã nguồn
├── config/database.php    # kết nối CSDL
├── app/
│   ├── bootstrap.php      # khởi động ứng dụng
│   ├── routes.php         # bảng trang và quyền: muốn biết trang nào ai được vào thì xem ở đây
│   ├── auth.php           # đăng nhập, phân quyền
│   ├── helpers.php        # địa chỉ trang, dữ liệu gửi lên, CSRF, upload
│   └── view.php           # thành phần giao diện dùng lại (thẻ số liệu, nhãn, sao, phân trang...)
├── layouts/               # head.php, header.php (thanh menu), footer.php
├── modules/               # các trang, chia theo luồng nghiệp vụ
│   ├── auth/              # login, logout, profile
│   ├── dashboard/         # index
│   ├── categories/        # index
│   ├── suppliers/         # index, view, form, contacts
│   ├── transactions/      # index, form
│   ├── evaluations/       # index, form
│   └── users/             # index
├── assets/                # css/style.css, js/app.js
├── uploads/               # logo và file hoá đơn
└── database/
    ├── supplier_db.sql    # tạo mới CSDL + dữ liệu mẫu (XOÁ CSDL cũ nếu có)
    └── migrate_roles.sql  # chuyển CSDL bản cũ sang 2 vai trò, giữ nguyên dữ liệu
```

## Cách chạy

**Không cần XAMPP (máy đã có MySQL Server 8.0):** nháy đúp `chay-web.bat` ở thư mục ngoài. Script dùng PHP trong `tools\php`, MySQL riêng ở cổng 3307 và tự mở Edge.

**Với XAMPP:**

1. Copy thư mục này vào `C:\xampp\htdocs\`, đổi tên thành `ltw-bai3` cho dễ gõ.
2. Start **Apache** và **MySQL** trong XAMPP Control Panel.
3. Vào http://localhost/phpmyadmin → **Import** → chọn `database/supplier_db.sql`.
4. Nếu MySQL có mật khẩu, sửa `DB_USER` / `DB_PASS` trong `config/database.php`.
5. Mở http://localhost/ltw-bai3/

> Mật khẩu mẫu lưu dạng `plain:123456`; lần đăng nhập đầu tiên hệ thống tự mã hoá lại bằng `password_hash()` (bcrypt).

## Chức năng

- **Đăng nhập / đăng xuất / đổi mật khẩu**, phân quyền admin – khách hàng.
- **Tổng quan**: admin xem số liệu tài chính, công nợ, hoá đơn chưa thanh toán; khách hàng xem số nhà cung cấp, điểm đánh giá.
- **Danh mục**: thêm/sửa/xoá (không xoá được danh mục đang có nhà cung cấp).
- **Nhà cung cấp**: tìm kiếm, lọc, sắp xếp, phân trang; admin xem dạng bảng, khách hàng xem dạng thẻ; upload logo; cảnh báo vượt hạn mức tín dụng.
- **Người liên hệ**: thêm/sửa/xoá trong trang chi tiết, chỉ 1 người liên hệ chính.
- **Giao dịch**: lọc theo nhà cung cấp / trạng thái / khoảng ngày, ghi nhận thanh toán, upload hoá đơn; không tạo được giao dịch với nhà cung cấp trong danh sách đen.
- **Đánh giá**: chấm 3 tiêu chí 1–5 sao, điểm tổng tự tính, bảng xếp hạng; `avg_rating` tự cập nhật bằng trigger.
- **Người dùng** (admin): thêm/sửa, đổi vai trò, đặt lại mật khẩu, khoá/mở khoá.

## Thay đổi so với sơ đồ CSDL ban đầu

- Thêm `created_at`, `updated_at`; thêm `users.email`, `supply_transactions.note`.
- `users.role` = `ENUM('admin','customer')`; `suppliers.status` = `ENUM('active','inactive','blacklisted')`.
- `supply_transactions.invoice_number` là UNIQUE; `remaining_amount` và `payment_status` là **cột generated**.
- `supplier_evaluations.overall_score` là **cột generated** = trung bình 3 điểm; CHECK điểm 1..5; mỗi người chỉ đánh giá 1 nhà cung cấp 1 lần/ngày.
- CHECK: `paid_amount <= total_amount`, `due_date >= transaction_date`, `credit_limit >= 0`.
- 3 **trigger** cập nhật cache `suppliers.avg_rating`; **view** `v_supplier_debt` tổng hợp công nợ.
- Khoá ngoại: danh mục→NCC `RESTRICT`, NCC→người liên hệ `CASCADE`, NCC→giao dịch `RESTRICT`, NCC→đánh giá `CASCADE`, người dùng→giao dịch/đánh giá `RESTRICT`.

## Kiến thức tham khảo (w3schools)

- Bootstrap 5: https://www.w3schools.com/bootstrap5/
- PHP Forms & Validation: https://www.w3schools.com/php/php_forms.asp
- PHP Sessions: https://www.w3schools.com/php/php_sessions.asp
- PHP File Upload: https://www.w3schools.com/php/php_file_upload.asp
- PHP MySQL PDO / Prepared Statements: https://www.w3schools.com/php/php_mysql_prepared_statements.asp
- MySQL Foreign Key / Check / Views: https://www.w3schools.com/mysql/
