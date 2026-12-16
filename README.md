# Quản lý nhà cung cấp

Code web nằm trong thư mục `LTW BAI3` (xem `LTW BAI3/README.md` để biết chi tiết chức năng và cấu trúc).

## Chạy trên máy mới

Chỉ cần Windows 10/11 có mạng Internet. Không cần cài PHP, MySQL hay XAMPP.

1. Clone về máy:
   ```
   git clone https://github.com/Duytu2206/quan-ly-nha-cung-cap.git
   ```
2. Vào thư mục vừa clone, nháy đúp **`chay-web.bat`**.
3. Trình duyệt tự mở http://127.0.0.1:8088. Đăng nhập: `admin` / `123456` (quản trị) hoặc `khachhang1` / `123456` (khách hàng, chỉ xem).

**Lần chạy đầu tiên** script tự làm các việc sau (chỉ một lần):
- Máy thiếu thư viện Visual C++ thì tự tải và cài. Windows sẽ hỏi quyền quản trị, bấm **Yes**.
- Máy chưa có MySQL 8.0 thì tự tải bản ZIP (khoảng 245MB) vào `tools\mysql`. Tuỳ tốc độ mạng mất vài phút.
- Tạo dữ liệu MySQL riêng (cổng 3307) và nạp dữ liệu mẫu từ `LTW BAI3\database\supplier_db.sql`.

Từ lần sau, nháy đúp là chạy ngay.

**Tắt web:** nhấn Ctrl+C trong cửa sổ đen, rồi đóng cửa sổ "MySQL 3307".

**Muốn làm lại dữ liệu mẫu từ đầu:** tắt web, xoá thư mục `tools\mysql-data`, rồi chạy lại `chay-web.bat`.
