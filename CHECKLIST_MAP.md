# ĐỐI CHIẾU CHECKLIST 11 HẠNG MỤC VỚI BẰNG CHỨNG TRONG DỰ ÁN

**Đề tài:** FreshMart — Web app siêu thị mini (PHP 8 + MySQL, XAMPP)
**Người lập:** Coordinator · **Người kiểm chứng:** Navigator · **Ngày:** ..../..../2026

> Cách đọc: cột "Bằng chứng" ghi tệp và số dòng. Mở đúng dòng đó để kiểm tra.
> Trạng thái: **Đạt** = có trong mã, đọc được · **Thiếu** = chưa có · **Chưa kiểm** = phải chạy thử mới biết.

## 1. Công nghệ và phạm vi hệ thống

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 1.1 | Web app bằng PHP và MySQL | Đạt | `config/db.php:57` (PDO MySQL), toàn bộ tệp `.php` |
| 1.2 | Chức năng chính đủ theo đề tài | Đạt | Đăng nhập, đăng ký, xem hàng, giỏ hàng, đặt hàng, quản trị, CSV |
| 1.3 | Chỉ dùng dữ liệu giả lập | Đạt | `database.sql` mục Seed Data: 3 tài khoản, 7 sản phẩm mẫu |
| 1.4 | Cấu trúc mã dễ đọc, dễ bảo trì | Đạt | Thư mục `includes/`, `config/`, `api/`, `assets/`; hàm có tên rõ |
| 1.5 | MVC / RESTful không bắt buộc | — | Nhóm dùng chia tệp theo chức năng, không theo MVC. Không bị trừ điểm |

## 2. Chức năng dữ liệu chính (CRUD)

Dùng bảng `sanpham`, làm ở `admin_products.php`. Mục 2.9–2.10 làm trên bảng `donhang`, ở `orders.php`.

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 2.1 | Thêm dữ liệu | Đạt | `admin_products.php:335` (`INSERT INTO sanpham`) |
| 2.2 | Xem dữ liệu | Đạt | `admin_products.php` bảng danh sách; `index.php`, `catalog.php` |
| 2.3 | Sửa dữ liệu | Đạt | `admin_products.php:353` (`UPDATE sanpham`) |
| 2.4 | Xóa dữ liệu | Đạt | `admin_products.php:378` (`DELETE FROM sanpham`) |
| 2.5 | Tìm kiếm / lọc | Đạt | `admin_products.php:419` (tên, hãng, slug); `catalog.php:42` |
| 2.6 | Kiểm tra dữ liệu trước khi lưu | Đạt | `admin_products.php:13` trở đi (hàm `validate_product_input`) |
| 2.7 | Thông báo thành công và lỗi | Đạt | `set_flash('success'...)` / `set_flash('error'...)`, hiển thị ở `includes/header.php` |
| 2.8 | Xác nhận trước khi xóa | Đạt | `admin_products.php:657,707` (`onsubmit="return confirm(...)"`), thêm bản dạng thẻ ở `admin_products.php:634` |
| 2.9 | Cập nhật trạng thái đơn hàng | Đạt | `orders.php:72` (`action=update_status`), `:85` (`SELECT … FOR UPDATE`), `:110` (`commit`); kiểm tra quyền admin ở `:13` |
| 2.10 | Hủy đơn thì hoàn kho và trừ điểm | Đạt | `orders.php:26` (`restore_order_stock`), `:53` (`adjust_order_points`), `:39` (`deduct_order_stock` khi mở lại đơn); toàn bộ trong transaction `:83-110` |

## 3. Tài khoản và quyền

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 3.1 | Đăng nhập | Đạt | `login.php:25` (`password_verify`) |
| 3.2 | Đăng xuất | Đạt | `logout.php`, `includes/auth.php:45` (`session_destroy`) |
| 3.3 | Ít nhất 2 vai trò | Đạt | `database.sql:34` (`role ENUM('customer','admin')`) |
| 3.4 | Kiểm tra quyền ở máy chủ | Đạt | `admin_products.php:7` (`require_admin`) |
| 3.5 | Không quyền thì không gọi được URL/endpoint | Đạt | Đã thử bằng curl: khách mở `admin_products.php` → chuyển về `index.php`; xuất CSV → chuyển về đăng nhập |
| 3.6 | Mật khẩu lưu bằng hash | Đạt | `register.php:33` (`password_hash` bcrypt), `database.sql` lưu `$2y$10$...` |
| 3.7 | Session an toàn | Đạt | `config/db.php:8-14` (HttpOnly, SameSite=Lax, secure khi HTTPS), `includes/auth.php:19,49` (`session_regenerate_id(true)`) |

## 4. Bảo mật mã nguồn

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 4.1 | Prepared Statements | Đạt | `config/db.php:60` (`ATTR_EMULATE_PREPARES => false`); mọi câu SQL dùng `?` hoặc tham số `:ten` |
| 4.2 | Escape trước khi hiển thị (XSS) | Đạt | `config/db.php:93` hàm `h()` dùng `htmlspecialchars`; mọi chỗ in biến đều bọc `h()` |
| 4.3 | CSRF Token | Đạt | `includes/auth.php:89,102,110`; gọi ở `login.php:15`, `register.php:20`, `admin_products.php:332`, `api/basket.php:24` |
| 4.4 | Password hashing đúng cách | Đạt | `register.php:33`, `login.php:25` |
| 4.5 | Session an toàn, hủy khi đăng xuất | Đạt | `includes/auth.php:45` |
| 4.6 | Kiểm tra dữ liệu ở máy chủ | Đạt | `admin_products.php:13+`, `basket.php`, `register.php` |
| 4.7 | Không nhúng mật khẩu DB vào kho mã | Đạt | `config/db.php:18` đọc `config/db.local.php`; `.gitignore` bỏ qua tệp này |
| 4.8 | Có tệp config mẫu không chứa bí mật | Đạt | `config/db.example.php` (giá trị mẫu `your_db_user`) |

## 5. Ngày giờ và AJAX

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 5.1 | Xử lý ngày giờ đúng, thống nhất | Đạt | `config/db.php:4` (`Asia/Ho_Chi_Minh`), cột `created_at` kiểu `TIMESTAMP` |
| 5.2 | Đặt timezone rõ ràng | Đạt | `config/db.php:62` (`SET time_zone = '+07:00'`); kiểm tra trả `+07:00` |
| 5.3 | Có ít nhất 1 chỗ dùng AJAX | Đạt | `assets/js/basket.js` gọi `api/basket.php` |
| 5.4 | AJAX xử lý cả thành công và lỗi | Đạt | `basket.php:370-385` hiện giảm giá và ghi chú; `api/basket.php:71,82` trả lỗi JSON |
| 5.5 | Endpoint AJAX kiểm tra quyền và dữ liệu | Đạt | `api/basket.php:11-15` (GET → 405), `:24` (`require_csrf`), `:71` (kiểm tra mã giảm giá) |
| 5.6 | AJAX cập nhật phí giao và tổng tiền | Đạt | `includes/basket.php:158,180-188` (`free_delivery` → phí giao 0), trả về ở `api/basket.php:121`; giao diện cập nhật ở `basket.php:365-385` |

## 6. Nhập và xuất CSV

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 6.1 | Nhập CSV UTF-8 | Đạt | `admin_products.php:144` (`handle_import_csv`), bỏ BOM và kiểm tra UTF-8 |
| 6.2 | Xuất CSV UTF-8 | Đạt | `admin_products.php:97` (`handle_export_csv`), có BOM, `text/csv; charset=utf-8` |
| 6.3 | Có tệp CSV mẫu | Đạt | `samples/products_sample.csv`, tải ở `admin_products.php:314`; 5 tệp kiểm thử trong `docs/csv-test/` |
| 6.4 | Kiểm tra từng dòng trước khi nhập | Đạt | `admin_products.php:211-296` (kiểm tra slug, danh mục, giá, tồn kho) |
| 6.5 | Bắt dữ liệu sai định dạng | Đạt | Cùng đoạn trên; thử tệp B: báo `price phải > 0`, `thiếu name` |
| 6.6 | Bắt dữ liệu trùng | Đạt | Trùng trong CSDL và trùng trong tệp; thử tệp C: báo cả hai |
| 6.7 | Báo số dòng thành công và lỗi kèm lý do | Đạt | `admin_products.php:300` (`Hoàn tất nhập CSV: ... thành công, ... dòng lỗi`) |
| 6.8 | Phân quyền nhập / xuất | Đạt | `admin_products.php:7` (`require_admin`), đã thử: khách không tải được CSV |
| 6.9 | Giữ đúng tiếng Việt | Đạt | `utf8mb4_unicode_ci` trong `database.sql`; tệp xuất có BOM nên Excel đọc đúng |

## 7. Cơ sở dữ liệu và mô hình hệ thống

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 7.1 | CSDL đủ cho chức năng | Đạt | 6 bảng trong `database.sql` |
| 7.2 | Bảng, cột, kiểu dữ liệu, khóa chính hợp lý | Đạt | `database.sql:28,46,58,84,102,129` (`INT UNSIGNED AUTO_INCREMENT`) |
| 7.3 | Khóa ngoại và quan hệ | Đạt | `database.sql:75,120,139,142` (4 khóa ngoại, có quy tắc xóa) |
| 7.4 | `NOT NULL`, `UNIQUE`, giá trị mặc định | Đạt | `database.sql:30,39,47,51,73,95,118` |
| 7.5 | Có `database.sql` | Đạt | `database.sql` |
| 7.6 | Dữ liệu mẫu giả lập | Đạt | Phần Seed Data cuối `database.sql` |
| 7.7 | Sơ đồ CSDL khớp cấu trúc thật | Đạt | `docs/ERD.md` (vẽ từ `database.sql`, có bảng khóa ngoại) |
| 7.8 | Có UML khớp với hệ thống | Đạt | `docs/UML.md`: biểu đồ ca sử dụng (3 tác nhân, 16 ca) và biểu đồ tuần tự luồng đặt hàng, có bảng đối chiếu số dòng với `basket.php` |

## 8. Giao diện liên quan đến chức năng

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 8.1 | Dùng được trên máy tính và điện thoại | Đạt | Đã đo trong Chromium ở 360, 390, 412, 768, 1024, 1366px: không trang nào tràn ngang; header 119px ở 390, 83px ở 1366 (`includes/header.php:24,30,36`). **Vẫn cần ảnh chụp** |
| 8.2 | Ô nhập có label rõ ràng | Đạt | `admin_products.php`, `login.php`, `register.php` đều dùng `<label for>` |
| 8.3 | Thông báo thành công, lỗi, kiểm tra dữ liệu | Đạt | `set_flash`, khối `$formErrors`, khối `$importReport` |
| 8.4 | Xác nhận trước khi xóa | Đạt | `admin_products.php:657,707` |
| 8.5 | Giao diện không phải nơi kiểm soát quyền duy nhất | Đạt | `admin_products.php:7` kiểm tra lại ở máy chủ |
| 8.6 | Bảng dữ liệu dễ đọc trên điện thoại | Đạt | `admin_products.php:634` — dưới 768px hiện dạng thẻ (`md:hidden`), bảng chỉ hiện từ 768px; đo tại 390px: 8 thẻ, nút Sửa/Xóa 44px, không cuộn ngang |
| 8.7 | Vùng chạm đủ lớn cho ngón tay | Đạt | `includes/head.php` (`min-height: 44px` cho input/select, trừ ô tìm kiếm header); đo tại 390px: ô nhập 44px, nút −/+ và nút xóa trong giỏ 44px |

## 9. Kiểm thử

Chi tiết 72 mục và kết quả nằm trong `TESTING.md`. Tóm tắt theo hạng mục:

| # | Nhóm kiểm thử | Trạng thái | Bằng chứng |
|---|---|---|---|
| 9.1 | Chức năng (22 mục) | Đạt | 22/22 đạt trong `TESTING.md` (đã chạy đầy đủ trên trình duyệt + CLI, đủ ảnh trong `docs/screenshots/`) |
| 9.2 | Dữ liệu (15 mục) | Đạt | 15/15 đạt trong `TESTING.md` (đã chạy đầy đủ trên trình duyệt + CLI, đủ ảnh trong `docs/screenshots/`) |
| 9.3 | Quyền và bảo mật (16 mục) | Đạt | 16/16 đạt trong `TESTING.md` (12 mục có ảnh trình duyệt / không cần ảnh; 4 mục `9.3-06, 9.3-09..11` đã kiểm bằng curl/DB, còn thiếu ảnh DevTools/phpMyAdmin) |
| 9.4 | CSV (11 mục) | Đạt | 11/11 đạt trong `TESTING.md` (8 mục có ảnh biểu mẫu tải lên; 3 mục `9.4-09..11` đã kiểm bằng curl/CLI, còn thiếu ảnh Excel/trình soạn thảo) |
| 8 | Giao diện (8 mục) | Đạt | 8/8 đạt trong `TESTING.md` (đã kiểm ở 390px và 1366px trên trình duyệt + đủ 8 ảnh trong `docs/screenshots/`) |

## 10. Tệp và tài liệu kỹ thuật

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 10.1 | Mã nguồn | Đạt | Toàn bộ thư mục dự án |
| 10.2 | `database.sql` | Đạt | `database.sql` |
| 10.3 | Dữ liệu mẫu giả lập | Đạt | Cuối `database.sql` |
| 10.4 | Tệp CSV mẫu | Đạt | `samples/products_sample.csv`, `docs/csv-test/` |
| 10.5 | Config mẫu không có bí mật | Đạt | `config/db.example.php` |
| 10.6 | `README.md` hướng dẫn cài đặt | Đạt | `README.md` |
| 10.7 | `PHAN_CONG.md` | Đạt | `PHAN_CONG.md` |
| 10.8 | `DONG_GOP.md` | Đạt | `DONG_GOP.md` |
| 10.9 | Kết quả và bằng chứng kiểm thử | Đạt | Có `TESTING.md` (72/72 đạt) và 64 ảnh PNG trong `docs/screenshots/` (61 ảnh kiểm thử + 3 ảnh sơ đồ); còn thiếu 7 ảnh công cụ ngoài trình duyệt (`9.3-06`, `9.3-09..11`, `9.4-09..11`) |
| 10.10 | Khai báo nguồn, dùng AI, cách kiểm chứng | Đạt | `DONG_GOP.md` mục 4 |

## 11. Chuẩn bị demo / hosting

| # | Yêu cầu | Trạng thái | Bằng chứng |
|---|---|---|---|
| 11.1 | Cài được trên hosting có PHP + MySQL | Chưa kiểm | Chưa đưa lên hosting. Cần thử trên máy khác hoặc hosting miễn phí |
| 11.2 | Chạy qua HTTPS | Chưa kiểm | Máy local chỉ có HTTP; `config/db.php:7,13` tự bật `secure` khi phát hiện HTTPS |
| 11.3 | Có tài khoản thử cho từng vai trò | Đạt | `README.md`: khách `0901234567`, admin `0909999999` |
| 11.4 | Tài khoản demo dùng dữ liệu giả | Đạt | `database.sql` |
| 11.5 | Không có mật khẩu thật trong mã | Đạt | `.gitignore` bỏ qua `config/db.local.php`, `.env`; `DB_PASS` lấy từ biến môi trường |
| 11.6 | Cấu hình hosting không làm mất kiểm tra quyền | Chưa kiểm | Phụ thuộc hosting; đã ghi chú trong `README.md` |

## Tổng kết

| Trạng thái | Số dòng |
|---|---|
| Đạt | 77 |
| Thiếu (phải làm) | 0 |
| Chưa kiểm (chỉ ở mục hosting / HTTPS 11.1, 11.2, 11.6) | 3 |
| Không áp dụng | 1 |
| **Tổng** | **81** |

Bảng có 81 dòng (tính cả 5 dòng mới 2.9, 2.10, 5.6, 8.6, 8.7; trước đây dòng tổng cộng ghi nhầm 80). Mục 9 gộp 5 nhóm (8, 9.1–9.4) thành 5 dòng; 72 mục con của mục 9 nằm trong `TESTING.md`.

## Việc phải làm trước khi nộp

| Việc | Hạng mục | Người làm |
|---|---|---|
| Chụp bổ sung 7 ảnh công cụ ngoài trình duyệt (DevTools/phpMyAdmin/Excel: `9.3-06`, `9.3-09..11`, `9.4-09..11`) | 9.3, 9.4, 10.9 | Tester |
| Thử cài trên máy khác / hosting | 11.1, 11.6 | Coordinator |
| Kiểm tra lại kết quả và ký tên vào `TESTING.md`, `PROGRESS.md`, `DONG_GOP.md` | cả tài liệu | Navigator / Cả nhóm |

## Chỗ cần chụp màn hình (nhắc lại)

Xem danh sách đầy đủ ở `docs/screenshots/README.md`. Tối thiểu phải có:

1. Trang chủ trên điện thoại và trên máy tính (8.1)
2. Form thêm sản phẩm, thông báo thêm thành công (2.1)
3. Form sửa sản phẩm đã đổi giá (2.3)
4. Hộp thoại xác nhận xóa và thông báo chặn xóa (2.4, 2.8)
5. Khách mở thẳng `admin_products.php` bị đưa về trang chủ (3.5)
6. Khách bấm tải CSV bị đưa về trang đăng nhập (6.8)
7. Thông báo nhập CSV tệp A, tệp B, tệp C, tệp D, tệp E (6.5, 6.6, 6.7)
8. Tệp CSV xuất mở bằng Excel, tiếng Việt đúng (6.2, 6.9)
9. Giỏ hàng cập nhật số lượng không tải lại trang (5.3)
10. Đặt hàng xong, tồn kho giảm (9.1)
11. Admin đổi trạng thái đơn: Đang đóng gói → Đang giao (2.9)
12. Hủy đơn: tồn kho tăng lại, điểm WinX giảm (2.10)
13. Mở lại đơn đã hủy: kho và điểm trở về như cũ (2.10)
14. Chọn voucher `FREE2H`: phí giao về 0₫ (5.6)
15. Bảng sản phẩm và header trên điện thoại 390px (8.6, 8.7)
