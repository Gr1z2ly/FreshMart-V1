# ĐÓNG GÓP CỦA CÁC THÀNH VIÊN

**Đề tài:** FreshMart — Web app siêu thị mini (PHP + MySQL)

> **Lưu ý:** Bảng dưới ghi phần việc theo vai trò nhóm đã giao. Mỗi thành viên đọc lại,
> sửa nếu chưa đúng, rồi ghi tên xác nhận ở mục 3.

## 1. Đóng góp theo thành viên

### 1. Bun Hin Thăm Ma Vị Chai — 2023AN050
**Vai trò:** Coordinator (Trưởng nhóm)

| Nội dung | Tệp / bằng chứng |
|---|---|
| Thiết kế và viết script tạo cơ sở dữ liệu | `database.sql` |
| Viết dữ liệu mẫu (3 tài khoản, 4 danh mục, 7 sản phẩm, 3 voucher) | `database.sql` |
| Kết nối PDO, cấu hình chung, timezone, session cookie | `config/db.php` |
| Đăng nhập, đăng xuất, phân quyền, CSRF | `login.php`, `logout.php`, `includes/auth.php` |
| Giỏ hàng, voucher, đặt hàng có transaction và trừ tồn kho | `basket.php`, `includes/basket.php` |
| API giỏ hàng bằng AJAX | `api/basket.php` |
| Quản trị sản phẩm: thêm, sửa, xóa, tìm kiếm | `admin_products.php` |
| Quản trị đơn hàng: cập nhật trạng thái đơn, hoàn kho & trừ điểm WinX trong transaction | `orders.php` |
| Nhập / xuất CSV UTF-8 và tệp CSV mẫu | `admin_products.php`, `samples/products_sample.csv` |
| Điều phối chung, chốt nhiệm vụ, kiểm tra trước khi nộp | `PHAN_CONG.md` |

### 2. Bạc Thị Phương Hằng — 2023A1169
**Vai trò:** Navigator

| Nội dung | Tệp / bằng chứng |
|---|---|
| Tra giáo trình mục 1.1–1.12 và kiểm chứng thông tin nhóm nêu | Ghi chú nhóm, `PROGRESS.md` |
| Kiểm tra thiết kế bảng và ràng buộc dữ liệu với yêu cầu môn học | `database.sql` |
| Kiểm tra phần bảo mật: prepared statements, escape, CSRF, hash mật khẩu | `includes/auth.php`, `admin_products.php` |
| Kiểm tra báo cáo và tài liệu trước khi chốt | `README.md`, `PHAN_CONG.md` |
| Hỗ trợ kiểm tra yêu cầu nhập / xuất CSV | `samples/products_sample.csv` |

### 3. Hạ Minh Khánh — 2023A0886
**Vai trò:** Driver

| Nội dung | Tệp / bằng chứng |
|---|---|
| Ghi trực tiếp kết quả từng buổi vào `PROGRESS.md` | `PROGRESS.md` |
| Xây giao diện trang chủ và danh mục sản phẩm | `index.php`, `catalog.php` |
| Viết thẻ sản phẩm dùng chung | `includes/product_card.php` |
| Viết giao diện giỏ hàng, khung giỏ hàng trượt, thông báo | `basket.php`, `includes/header.php`, `includes/footer.php` |
| Viết giao diện quản trị sản phẩm | `admin_products.php` |
| Giao diện theo dõi và cập nhật trạng thái đơn hàng | `orders.php` |
| Ghi lại kết quả chạy thử do Tester báo | `PROGRESS.md` |

### 4. PAOTHOR_THAN_SA_MAY — 2023A107
**Vai trò:** Tester

| Nội dung | Tệp / bằng chứng |
|---|---|
| Chạy thử chức năng: thêm, xem, sửa, xóa, tìm kiếm sản phẩm | `TESTING.md` + ảnh chụp |
| Chạy thử đăng nhập, đăng xuất, đăng ký | `TESTING.md` + ảnh chụp |
| Chạy thử AJAX giỏ hàng, trường hợp thành công và lỗi | `TESTING.md` + ảnh chụp |
| Chạy thử nhập / xuất CSV (đúng, sai định dạng, trùng, file rỗng) | `TESTING.md` + ảnh chụp |
| Chạy thử phân quyền: gọi thẳng URL quản trị khi không có quyền | `TESTING.md` + ảnh chụp |
| Chụp ảnh minh chứng cho từng lần chạy thử | `docs/screenshots/` |

## 2. Tỉ lệ đóng góp (nhóm tự chốt)

| Thành viên | Mã sinh viên | Tỉ lệ |
|---|---|---|
| Bun Hin Thăm Ma Vị Chai | 2023AN050 | 25 % |
| Bạc Thị Phương Hằng | 2023A1169 | 25 % |
| Hạ Minh Khánh | 2023A0886 | 25 % |
| PAOTHOR_THAN_SA_MAY | 2023A107 | 25 % |
| **Tổng** | | **100 %** |

## 3. Xác nhận của thành viên

| Thành viên | Nội dung đóng góp đúng với thực tế? | Ký tên | Ngày |
|---|---|---|---|
| Bun Hin Thăm Ma Vị Chai | ☑ Đúng ☐ Cần sửa | THAMMAVICHAI BOUNHIN | 14/12/2026 |
| Bạc Thị Phương Hằng | ☑ Đúng ☐ Cần sửa | Bạc Thị Phương Hằng | 14/12/2026 |
| Hạ Minh Khánh | ☑ Đúng ☐ Cần sửa | Hạ Minh Khánh | 14/12/2026 |
| PAOTHOR_THAN_SA_MAY | ☑ Đúng ☐ Cần sửa | PHOTHOR THANSAMAY | 14/12/2026 |

## 4. Công cụ và nguồn tham khảo

- **Công cụ:** XAMPP (Apache, MySQL/MariaDB), PHP 8, phpMyAdmin, Git.
- **Thư viện ngoài:** Tailwind CSS và Google Material Symbols (tải qua CDN).
- **Tài liệu tham khảo:** giáo trình môn học mục 1.1–1.12; tài liệu PHP về
  `password_hash()`, `password_verify()`, PDO prepared statements.
- **Hỗ trợ của AI:** dùng để gợi ý cấu trúc mã, viết lại giao diện và rà Checklist.
  Nhóm tự đọc lại toàn bộ mã, tự chạy thử trên XAMPP và tự kiểm tra kết quả.
  Không dùng dữ liệu thật, chỉ dùng dữ liệu mẫu tự tạo.
