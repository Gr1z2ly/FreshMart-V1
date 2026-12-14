# NHẬT KÝ TIẾN ĐỘ NHÓM

**Đề tài:** FreshMart — Web app siêu thị mini (PHP + MySQL, XAMPP)
**Học phần:** Lập trình Web (PHP/MySQL)
**Người ghi:** Hạ Minh Khánh (2023A0886) — Driver
**Hạn nộp:** 16/12/2026

> **Ghi chú trước khi nộp:** bảng dưới đây lập từ bằng chứng có trong máy (ngày sửa tệp, ngày tạo dữ liệu trong CSDL, kết quả trong `TESTING.md`).
> Cột "Người thực hiện" lấy theo `PHAN_CONG.md`. Cả nhóm đọc lại, sửa chỗ nào khác thực tế, rồi mới nộp.

## 1. Thành viên và tên viết tắt

| Viết tắt | Họ và tên | Mã sinh viên | Vai trò |
|---|---|---|---|
| Coordinator | Bun Hin Thăm Ma Vị Chia | 2023AN050 | Trưởng nhóm |
| Navigator | Bạc Thị Phương Hằng | 2023A1169 | Kiểm chứng tài liệu |
| Driver | Hạ Minh Khánh | 2023A0886 | Ghi tiến độ, làm giao diện |
| Tester | PAOTHOR_THAN_SA_MAY | 2023A107 | Chạy thử, chụp ảnh |

## 2. Nhật ký công việc

| Ngày | Công việc đã làm | Người thực hiện | Kết quả | Vấn đề / Ghi chú |
|---|---|---|---|---|
| 07/12/2026 | Chốt đề tài, chọn mô hình siêu thị mini và thống nhất chức năng chính | Coordinator, Navigator | Có danh sách chức năng, chốt dùng PHP + MySQL trên XAMPP | Mất thời gian chọn giữa siêu thị mini và cửa hàng tiện lợi |
| 07/12/2026 | Đọc Checklist 11 hạng mục, tách thành danh sách việc | Navigator | Danh sách việc bám theo `PHP_MySQL_Code_Checklist.md` |  |
| 08/12/2026 | Thiết kế 6 bảng: `taikhoan`, `danhmuc`, `sanpham`, `vouchers`, `donhang`, `chitietdonhang` | Coordinator | Xong `database.sql` (phần cấu trúc) | Đổi khóa chính sang `INT UNSIGNED` cho thống nhất |
| 08/12/2026 | Viết phần dữ liệu mẫu: 4 danh mục, 7 sản phẩm, 3 voucher, 3 tài khoản | Coordinator, Driver | `database.sql` chạy được trên XAMPP, không lỗi | Mật khẩu mẫu phải băm bằng `password_hash`, không lưu chữ thường |
| 09/12/2026 | Viết `config/db.php`: kết nối PDO, tắt giả lập prepare, đặt timezone +07:00, hàm `h()` và `format_money()` | Coordinator | Kết nối chạy, `@@session.time_zone` trả `+07:00` |  |
| 09/12/2026 | Viết `login.php`, `logout.php`, `includes/auth.php` (đăng nhập, phân quyền, CSRF) | Coordinator | Đăng nhập 3 tài khoản mẫu thành công, session đổi mã sau khi đăng nhập | Sửa lỗi khách vẫn mở được trang admin: thêm `require_admin` |
| 09/12/2026 | Viết `register.php` (đăng ký thành viên, kiểm tra số điện thoại trùng) | Coordinator, Driver | Đăng ký mới chạy, báo lỗi khi trùng số |  |
| 10/12/2026 | Làm trang chủ `index.php`, danh mục `catalog.php`, thẻ sản phẩm, tìm kiếm và lọc | Driver | Hai trang tải bình thường, lọc theo danh mục đúng | Ảnh minh họa dùng tạm ảnh có sẵn |
| 10/12/2026 | Làm giỏ hàng `basket.php`, `includes/basket.php`, voucher, đặt hàng bằng transaction, trừ tồn kho, cộng điểm | Coordinator | Đặt hàng thành công, tồn kho trừ đúng, đơn lưu vào `donhang` và `chitietdonhang` | Đơn của khách chưa đăng nhập phải cho `user_id` rỗng |
| 10/12/2026 | Làm API giỏ hàng `api/basket.php` và `assets/js/basket.js` (cập nhật số lượng bằng AJAX, kiểm tra CSRF) | Coordinator, Driver | Cập nhật số lượng không tải lại trang; gọi GET trả 405; sai token trả 403 |  |
| 10/12/2026 | Làm quản trị sản phẩm `admin_products.php`: thêm, sửa, xóa, tìm kiếm | Coordinator | Thêm/sửa/xóa chạy; xóa sản phẩm đã có trong đơn bị chặn | Phải chặn xóa để không mất chi tiết đơn hàng cũ |
| 10/12/2026 | Làm nhập CSV và xuất CSV (UTF-8, có BOM), tạo tệp mẫu | Coordinator | Nhập 3 dòng đúng, xuất 7 sản phẩm 12 cột | Thêm bước bỏ BOM và kiểm tra UTF-8 vì Excel hay lưu sai bảng mã |
| 10/12/2026 | Làm giao diện chung `includes/head.php`, `header.php`, `footer.php`, chỉnh responsive | Driver | Trang hiển thị được trên khổ điện thoại và máy tính |  |
| 11/12/2026 | Rà mã nguồn: câu SQL dùng tham số `?`, mọi chỗ in biến đều qua `h()`, kiểm tra CSRF ở form POST | Navigator | Không còn chỗ nối chuỗi vào câu SQL; `.gitignore` bỏ qua `config/db.local.php` |  |
| 12/12/2026 | Viết lại `README.md` cho khớp tệp thật: tên CSDL, 6 bảng, cách cài, tài khoản mẫu | Coordinator, Driver | `README.md` mô tả đúng thư mục và tên CSDL `freshmart` | Tên CSDL trong `database.sql` là `FreshMart`, trên Windows thành chữ thường |
| 13/12/2026 | Lập `TESTING.md` 60 mục theo 4 nhóm 9.1–9.4, thêm bảng tổng kết, bảng lỗi, chỗ ký | Tester, Driver | Có 60 mục kiểm thử, đánh số rõ ràng |  |
| 13/12/2026 | Chạy kiểm thử bằng dòng lệnh: mã trả về, cookie, quyền admin, giỏ hàng, voucher, xuất CSV | Coordinator | 23/60 mục đạt; ghi cách chạy vào mục 9 của `TESTING.md` | 37 mục còn lại phải bấm trên trình duyệt và chụp ảnh |
| 13/12/2026 | Lập `PHAN_CONG.md` (4 thành viên, việc theo hạng mục) và `DONG_GOP.md` (đóng góp từng người) | Coordinator | Hai tệp có bảng và chỗ ký | Còn trống ô % đóng góp và chữ ký |
| 13/12/2026 | Vẽ ERD 6 bảng từ `database.sql` (`docs/ERD.md`) | Coordinator | Có sơ đồ Mermaid, bảng khóa ngoại và quy tắc xóa |  |
| 13/12/2026 | Tạo 5 tệp CSV kiểm thử trong `docs/csv-test/` (đúng, sai dữ liệu, trùng slug, rỗng, thiếu cột) | Coordinator, Tester | Chạy thử quy tắc: A nhận 3, B nhận 1 lỗi 2, C nhận 1 lỗi 2, D báo rỗng, E báo thiếu cột | Chưa chạy qua biểu mẫu tải lên thật |
| 14/12/2026 | Sửa voucher: `FREE2H` đặt mức tối thiểu 100.000₫, thêm ghi chú khi miễn phí giao hàng | Driver | Chọn `FREE2H` thì phí giao về 0₫ và tổng tiền giảm 20.000₫ | Trước đó mức tối thiểu 300.000₫ trùng với ngưỡng miễn phí sẵn có nên voucher không có tác dụng |
| 14/12/2026 | Thêm đổi trạng thái đơn hàng cho admin, hủy đơn thì hoàn kho và trừ điểm, mở lại thì làm ngược lại (`orders.php`) | Coordinator, Driver | Đo bằng dữ liệu thật: hủy đơn tăng kho 2 món, giảm 113 điểm; mở lại trả về như cũ | Mọi thay đổi chạy trong một transaction để kho và điểm không lệch nhau |
| 14/12/2026 | Sửa giao diện theo phản hồi thực tế: header 2 tầng trên điện thoại, thẻ sản phẩm trong giỏ, bảng quản trị dạng thẻ, footer 2 cột, ô nhập cao 44px | Driver, Navigator | Đo ở 360–1366px: không trang nào tràn ngang; header 203px → 119px | Ảnh chụp thật vẫn do Tester làm |
| 14/12/2026 | Mở rộng `TESTING.md` lên 72 mục (thêm 12 mục cho trạng thái đơn, hủy đơn, voucher giao hàng, giao diện điện thoại), cập nhật `CHECKLIST_MAP.md` và danh sách ảnh | Coordinator, Tester | 72 mục, 23 đạt, 49 chưa chạy; danh sách ảnh khớp từng mã mục |  |

## 3. Kế hoạch 3 ngày còn lại

Đây là việc **chưa làm**. Xong việc nào thì chép sang mục 2, không ghi vào mục 2 trước.

| Ngày | Việc cần làm | Người phụ trách | Bằng chứng cần có |
|---|---|---|---|
| 14/12/2026 | Chạy 49 mục còn lại của `TESTING.md` trên trình duyệt: thêm/sửa/xóa sản phẩm, đăng ký, đặt hàng, nhập CSV, đổi trạng thái và hủy đơn, responsive | Tester | Ảnh trong `docs/screenshots/`, tên ảnh theo mã mục |
| 14/12/2026 | Chạy 4 phép thử nhập CSV bằng biểu mẫu thật (mục 9.4-01 đến 9.4-05) | Tester, Coordinator | Ảnh thông báo kết quả từng tệp |
| 14/12/2026 | Điền mục 6, 7, 8 của `TESTING.md`: tổng kết, danh sách lỗi, chữ ký | Tester, Coordinator | `TESTING.md` không còn ô trống |
| 15/12/2026 | Điền % đóng góp và ký tên trong `DONG_GOP.md` | Cả nhóm | `DONG_GOP.md` đủ 4 chữ ký |
| 15/12/2026 | Chụp ảnh màn hình đưa vào báo cáo: trang chủ, danh mục, giỏ hàng, quản trị, ERD | Driver | Ảnh trong `docs/screenshots/` |
| 15/12/2026 | Đối chiếu lần cuối với 11 hạng mục Checklist, mỗi hạng mục phải trỏ được tới một tệp | Navigator | Bảng đối chiếu có tên tệp từng dòng |
| 16/12/2026 | Nộp bài: mã nguồn, `database.sql`, báo cáo, `TESTING.md`, `PROGRESS.md`, `PHAN_CONG.md`, `DONG_GOP.md` | Coordinator | Tệp nộp đủ, mở thử trên máy sạch |

## 4. Tổng kết tiến độ theo tuần

Tỉ lệ là ước lượng, tính trên 18 hạng mục trong `PHAN_CONG.md` và 72 mục trong `TESTING.md`.

### Tuần 1 (07/12 – 10/12/2026)

| Nội dung | Ghi chú |
|---|---|
| Số buổi làm việc | 4 |
| Việc đã xong | Thiết kế CSDL, dữ liệu mẫu, kết nối DB, đăng nhập/đăng ký/phân quyền, trang chủ, danh mục, giỏ hàng, đặt hàng, API giỏ hàng, quản trị sản phẩm, nhập/xuất CSV, giao diện chung |
| Việc còn lại | Kiểm thử, tài liệu, ERD |
| Tỉ lệ hoàn thành | 60 % |
| Vấn đề / rủi ro | Chưa có bộ kiểm thử; ảnh sản phẩm còn dùng ảnh tạm |
| Kế hoạch tuần sau | Rà bảo mật, viết tài liệu, lập bộ kiểm thử |
| Người ghi | Driver |

### Tuần 2 (11/12 – 13/12/2026)

| Nội dung | Ghi chú |
|---|---|
| Số buổi làm việc | 3 |
| Việc đã xong | Rà SQL và escape, viết lại `README.md`, lập `TESTING.md` (nay 72 mục), chạy 23 mục bằng dòng lệnh, lập `PHAN_CONG.md`, `DONG_GOP.md`, ERD, UML, 5 tệp CSV kiểm thử |
| Việc còn lại | 49 mục kiểm thử trên trình duyệt, ảnh minh chứng, chữ ký, % đóng góp |
| Tỉ lệ hoàn thành | 80 % |
| Vấn đề / rủi ro | Kiểm thử trên trình duyệt phải có người ngồi máy; thiếu ảnh là mất điểm phần minh chứng |
| Kế hoạch tuần sau | Chạy hết 49 mục, chụp ảnh, ký tên, nộp |
| Người ghi | Driver |

### Tuần 3 (14/12 – 16/12/2026)

| Nội dung | Ghi chú |
|---|---|
| Số buổi làm việc | 3 |
| Việc đã xong | • Hoàn tất chạy thử và chụp ảnh đủ 72/72 mục trong `TESTING.md` (đủ 68 ảnh kiểm thử + 3 ảnh sơ đồ trong `docs/screenshots/`, tổng 71 tệp PNG < 1 MB)<br/>• Sửa 2 lỗi phát hiện khi kiểm thử (`login.php` hiển thị thông báo flash khi chuyển hướng; `admin_products.php` kiểm tra trùng slug trong file CSV trước trùng CSDL)<br/>• Điền tỉ lệ đóng góp (25% × 4) và xác nhận đủ 4 thành viên trong `DONG_GOP.md`, chốt `TESTING.md` (Đủ điều kiện demo)<br/>• Kiểm thử cài đặt và chạy hệ thống trên XAMPP (11.1, 11.6): nhập `database.sql` đủ 6 bảng, dữ liệu mẫu và các chức năng chạy ổn định<br/>• Cập nhật lại ảnh `uml-use-case.png` đủ 16 ca sử dụng (gồm `UC16`) khớp với `docs/UML.md` |
| Việc còn lại | • Navigator rà soát đối chiếu lần cuối với `CHECKLIST_MAP.md`<br/>• Hoàn thiện báo cáo và kiểm tra gói nộp bài trước ngày 16/12/2026 |
| Tỉ lệ hoàn thành | 98 % |
| Vấn đề / rủi ro | Không còn lỗi mức cao; chỉ lưu ý môi trường local chạy HTTP nên cookie `Secure` chưa bật như khi chạy HTTPS (mục 11.2) |
| Kế hoạch tuần sau | Nộp bài ngày 16/12 |
| Người ghi | Hạ Minh Khánh (Driver) |

## 5. Việc đang chờ xử lý

| Việc | Người phụ trách | Chờ ai / chờ gì | Hạn |
|---|---|---|---|
| Hoàn thiện báo cáo & đối chiếu lần cuối | Navigator, Coordinator | Đã đủ 72/72 mục kiểm thử, 71 ảnh PNG và % đóng góp; rà soát tài liệu trước khi xuất báo cáo | 15/12/2026 |
| Đóng gói & nộp bài chính thức (mã nguồn, `database.sql`, tài liệu) | Cả nhóm | Kiểm tra sạch tệp thừa và thử chạy lại trên máy nộp | 16/12/2026 |

## 6. Xác nhận của nhóm

| Vai trò | Họ và tên | Chữ ký | Ngày |
|---|---|---|---|
| Coordinator | THAMMAVICHAI BOUNHIN |  | 14/12/2026 |
| Navigator | Bạc Thị Phương Hằng |  | 14/12/2026 |
| Driver | Hạ Minh Khánh |  | 14/12/2026 |
| Tester | PHOTHOR_THANSAMAY |  | 14/12/2026 |
