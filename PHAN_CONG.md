# PHÂN CÔNG CÔNG VIỆC NHÓM

**Đề tài:** FreshMart — Web app siêu thị mini (PHP + MySQL, XAMPP)
**Học phần:** Lập trình Web (PHP/MySQL)

## 1. Danh sách thành viên và vai trò

| STT | Họ và tên | Mã sinh viên | Vai trò | Trách nhiệm chính |
|-----|-----------|--------------|---------|-------------------|
| 1 | Bun Hin Thăm Ma Vị Chai | 2023AN050 | Coordinator (Trưởng nhóm) | Trưởng nhóm, điều phối, giữ nhịp, chốt kết luận từng nhiệm vụ |
| 2 | Bạc Thị Phương Hằng | 2023A1169 | Navigator | Tra giáo trình mục 1.1–1.12, kiểm chứng thông tin nhóm nêu |
| 3 | Hạ Minh Khánh | 2023A0886 | Driver | Ghi trực tiếp kết quả vào PROGRESS.md |
| 4 | PAOTHOR_THAN_SA_MAY | 2023A107 | Tester | Chạy thử trên máy, chụp ảnh minh chứng |

## 2. Phân công theo hạng mục công việc

| Hạng mục (theo Checklist) | Người phụ trách | Người kiểm chứng | Tệp / bằng chứng liên quan |
|---|---|---|---|
| Thiết kế cơ sở dữ liệu (bảng, khóa chính, khóa ngoại, ràng buộc) | Coordinator | Navigator | `database.sql` |
| Dữ liệu mẫu (tài khoản, danh mục, sản phẩm, voucher) | Coordinator | Driver | `database.sql` (phần Seed Data) |
| Kết nối DB, cấu hình chung, timezone, escape/format helper | Coordinator | Navigator | `config/db.php`, `config/db.example.php` |
| Đăng nhập / Đăng xuất / Session | Coordinator | Navigator | `login.php`, `logout.php`, `includes/auth.php` |
| Đăng ký thành viên | Coordinator | Driver | `register.php` |
| Trang chủ, danh mục, tìm kiếm và lọc sản phẩm | Driver | Navigator | `index.php`, `catalog.php`, `includes/product_card.php` |
| Giỏ hàng, voucher, đặt hàng (checkout) | Coordinator | Driver | `basket.php`, `includes/basket.php` |
| API giỏ hàng bằng AJAX | Coordinator | Driver | `api/basket.php`, `assets/js/basket.js` |
| Quản trị sản phẩm (Thêm / Sửa / Xóa / Tìm kiếm) | Coordinator | Driver | `admin_products.php` |
| Nhập / Xuất CSV (UTF-8) và tệp mẫu | Coordinator | Navigator | `admin_products.php`, `samples/products_sample.csv` |
| Phân quyền phía máy chủ (Customer / Admin) | Coordinator | Navigator | `includes/auth.php` (`require_login`, `require_admin`) |
| CSRF Token và kiểm tra dữ liệu phía máy chủ | Coordinator | Navigator | `includes/auth.php`, `admin_products.php`, `basket.php` |
| Giao diện responsive, nhãn trường nhập, thông báo lỗi | Driver | Tester | `includes/head.php`, `includes/header.php`, `includes/footer.php` |
| Chạy thử toàn bộ chức năng, ghi lại kết quả | Tester | Coordinator | `TESTING.md`, ảnh chụp minh chứng |
| Kiểm tra tài liệu với giáo trình mục 1.1–1.12 | Navigator | Coordinator | Checklist, tài liệu nhóm |
| Ghi tiến độ và biên bản từng buổi | Driver | Coordinator | `PROGRESS.md` |
| Tổng hợp báo cáo và kiểm tra trước khi nộp | Coordinator | Cả nhóm | `README.md`, tài liệu nộp |

## 3. Cách nhóm làm việc

1. Coordinator chia nhiệm vụ và chốt phạm vi từng buổi.
2. Navigator kiểm tra thông tin với giáo trình trước khi nhóm dùng.
3. Driver ghi kết quả vào `PROGRESS.md` ngay trong buổi làm.
4. Tester chạy thử trên máy và chụp ảnh minh chứng.
5. Coordinator xem lại bằng chứng rồi chốt nhiệm vụ đã xong.

## 4. Ghi chú

- Bảng trên là phân công theo vai trò nhóm đã thống nhất. Nếu thực tế có thay đổi, sửa lại bảng và ghi ngày sửa.
- Các tệp `TESTING.md` và `PROGRESS.md` đã có trong thư mục dự án. Tester điền kết quả vào `TESTING.md`, Driver ghi tiến độ vào `PROGRESS.md`.
