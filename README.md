# FreshMart — Web app siêu thị mini (PHP + MySQL)

Ứng dụng web bán hàng cho siêu thị mini, viết bằng PHP và MySQL, chạy trên XAMPP.
Giao diện tham khảo phong cách WinMart Mini Mart. Dữ liệu trong hệ thống là dữ liệu mẫu.

## Chức năng chính

**Khách hàng**
- Xem trang chủ, danh mục, tìm kiếm và lọc sản phẩm.
- Thêm sản phẩm vào giỏ hàng bằng AJAX, không tải lại trang.
- Lưu và áp dụng mã giảm giá (voucher).
- Đặt hàng (checkout), xem lịch sử đơn hàng và điểm thành viên.
- Đăng ký, đăng nhập, đăng xuất.

**Quản trị viên**
- Quản lý sản phẩm: thêm, sửa, xóa, tìm kiếm, lọc theo danh mục.
- Quản lý đơn hàng (`orders.php`): xem toàn bộ đơn hàng của cửa hàng, cập nhật trạng thái đơn; hủy đơn tự động hoàn tồn kho và trừ điểm WinX, mở lại đơn thực hiện ngược lại trong cùng transaction.
- Nhập sản phẩm từ tệp CSV (UTF-8), có kiểm tra từng dòng.
- Xuất danh sách sản phẩm ra tệp CSV (UTF-8).
- Tải tệp CSV mẫu.

## Yêu cầu hệ thống

- XAMPP có Apache và MySQL/MariaDB.
- PHP 8.0 trở lên (bật extension `pdo_mysql` và `mbstring`).
- Trình duyệt hiện đại.

## Cấu trúc thư mục

```
FreshMart/
├── index.php                # Trang chủ
├── catalog.php              # Danh mục, tìm kiếm, lọc sản phẩm
├── basket.php               # Giỏ hàng và đặt hàng
├── orders.php               # Lịch sử đơn hàng
├── login.php                # Đăng nhập
├── register.php             # Đăng ký thành viên
├── logout.php               # Đăng xuất
├── admin_products.php       # Quản trị sản phẩm + nhập/xuất CSV
├── api/
│   └── basket.php           # API JSON cho giỏ hàng (AJAX)
├── assets/
│   ├── js/basket.js         # Mã JavaScript gọi API giỏ hàng
│   └── images/              # Ảnh dùng trong giao diện
├── config/
│   ├── db.php               # Kết nối PDO, session, helper chung
│   └── db.example.php       # Mẫu cấu hình, không chứa mật khẩu thật
├── includes/
│   ├── auth.php             # Đăng nhập, phân quyền, CSRF, flash
│   ├── basket.php           # Xử lý giỏ hàng và tính tiền
│   ├── head.php             # Phần <head> dùng chung
│   ├── header.php           # Header và thanh điều hướng
│   ├── footer.php           # Footer
│   └── product_card.php     # Thẻ sản phẩm dùng chung
├── samples/
│   └── products_sample.csv  # Tệp CSV mẫu để nhập sản phẩm
├── docs/
│   ├── ERD.md               # Sơ đồ cơ sở dữ liệu (Mermaid)
│   ├── UML.md               # Biểu đồ ca sử dụng & tuần tự (Mermaid)
│   ├── csv-test/            # 5 tệp CSV kiểm thử (A–E)
│   └── screenshots/         # Ảnh sơ đồ và ảnh minh chứng kiểm thử
├── .gitignore               # Bỏ qua config/db.local.php, .env, *.log
├── database.sql             # Tạo cơ sở dữ liệu và dữ liệu mẫu
├── README.md                # Tài liệu này
├── CHECKLIST_MAP.md         # Đối chiếu 11 hạng mục checklist với mã nguồn
├── TESTING.md               # Kịch bản và kết quả kiểm thử (72 mục)
├── PROGRESS.md              # Nhật ký tiến độ nhóm
├── PHAN_CONG.md             # Phân công công việc
├── DONG_GOP.md              # Đóng góp của thành viên
└── PHP_MySQL_Code_Checklist.md  # Checklist kiểm tra của môn học
```

## Cài đặt với XAMPP

1. Chép thư mục `FreshMart` vào thư mục `htdocs` của XAMPP:
   - Windows: `C:\xampp\htdocs\FreshMart`
2. Mở **XAMPP Control Panel** và bật **Apache** và **MySQL**.
3. Mở `http://localhost/phpmyadmin`, chọn tab **Import**.
4. Chọn tệp `database.sql` và bấm **Go**.
   - Script tạo database `FreshMart` (trên Windows/phpMyAdmin thường hiển thị chữ thường `freshmart`; trên Linux giữ đúng chữ hoa/thường `FreshMart`) với 6 bảng: `taikhoan`, `danhmuc`,
     `sanpham`, `vouchers`, `donhang`, `chitietdonhang`.
   - Script cũng thêm dữ liệu mẫu.
5. Mở trình duyệt: `http://localhost/FreshMart/`

### Cấu hình kết nối (khi cần)

Mặc định hệ thống dùng tài khoản XAMPP: user `root`, mật khẩu trống.
Nếu máy bạn khác, làm như sau:

1. Chép `config/db.example.php` thành `config/db.local.php`.
2. Sửa host, tên database, user và mật khẩu trong `config/db.local.php`.
3. Tệp `config/db.local.php` đã có trong `.gitignore`, không đưa lên Git.

Hệ thống cũng đọc được biến môi trường: `DB_HOST`, `DB_PORT`, `DB_NAME`,
`DB_USER`, `DB_PASS`.

## Tài khoản dùng thử

| Vai trò | Số điện thoại | Mật khẩu |
|---|---|---|
| Quản trị viên | `0909999999` | `password123` |
| Khách hàng | `0901234567` | `password123` |
| Khách hàng | `0889911504` | `582366` |

Tất cả tài khoản trên là dữ liệu mẫu, không phải người thật.

## Nhập và xuất CSV

1. Đăng nhập bằng tài khoản quản trị viên.
2. Vào **Quản lý SP**.
3. Bấm **Tải CSV mẫu** để lấy tệp mẫu.
4. Sửa tệp, giữ đúng các cột bắt buộc:
   `slug, category_slug, name, brand, unit, price, stock_qty`.
5. Chọn tệp và bấm **Tải lên & Nhập CSV**.
6. Hệ thống báo số dòng thành công và số dòng lỗi, kèm lý do.
7. Bấm **Xuất CSV (UTF-8)** để tải toàn bộ sản phẩm.

Tệp CSV phải là UTF-8. Tệp xuất có BOM để Excel đọc đúng tiếng Việt.

## Ghi chú kỹ thuật

- Múi giờ: `Asia/Ho_Chi_Minh` (UTC+7), đặt trong `config/db.php`.
- Mật khẩu lưu bằng `password_hash()` và kiểm tra bằng `password_verify()`.
- Mọi câu SQL có dữ liệu người dùng đều dùng prepared statements.
- Mọi biểu mẫu thay đổi dữ liệu đều có CSRF token.
- Quyền được kiểm tra ở máy chủ bằng `require_login()` và `require_admin()`.
- Session cookie đặt `HttpOnly` và `SameSite=Lax`; bật `Secure` khi chạy HTTPS.
- Không có mật khẩu hay khóa bí mật trong mã nguồn.

## Tài liệu khác

- `CHECKLIST_MAP.md` — đối chiếu checklist môn học với tệp và dòng mã.
- `TESTING.md` — bảng kiểm thử 72 mục và nhật ký kiểm thử.
- `PROGRESS.md` — nhật ký tiến độ và kế hoạch hoàn thiện.
- `docs/ERD.md`, `docs/UML.md` — sơ đồ CSDL và UML của hệ thống.
- `PHAN_CONG.md` — phân công công việc của nhóm.
- `DONG_GOP.md` — đóng góp của từng thành viên.
- `PHP_MySQL_Code_Checklist.md` — checklist kiểm tra của môn học.
