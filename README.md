# Quản lý nhà cung cấp

Code web nằm trong thư mục `LTW BAI3` (xem `LTW BAI3/README.md` để biết chi tiết chức năng và cấu trúc).

## Chạy trên máy mới

**Yêu cầu:** Windows, đã cài **MySQL Server 8.0** ở đường dẫn mặc định
`C:\Program Files\MySQL\MySQL Server 8.0` (tải bản MySQL Community Server 8.0).
PHP đã có sẵn trong `tools\php`, không cần cài.

1. Clone về máy:
   ```
   git clone <địa chỉ repo>
   ```
2. Vào thư mục vừa clone, nháy đúp **`chay-web.bat`**.
   - Lần đầu, script tự tạo dữ liệu MySQL riêng (cổng 3307) và nạp dữ liệu mẫu từ `LTW BAI3\database\supplier_db.sql`.
   - Sau đó trình duyệt Edge tự mở http://127.0.0.1:8088
3. Đăng nhập: `admin` / `123456` (quản trị) hoặc `khachhang1` / `123456` (khách hàng, chỉ xem).

Muốn tắt web: nhấn Ctrl+C trong cửa sổ đen, rồi đóng cửa sổ "MySQL 3307".

**Không có MySQL Server 8.0?** Dùng XAMPP theo hướng dẫn trong `LTW BAI3/README.md` (mục "Cách chạy").
