# ẢNH MINH CHỨNG KIỂM THỬ

Đặt ảnh chụp màn hình vào thư mục này, rồi ghi tên tệp vào cột **Ảnh** của `TESTING.md`.

## Cách đặt tên

`<mã mục>-<mô tả ngắn>.png`

Ví dụ:

- `9.1-01-them-san-pham.png`
- `9.1-20-huy-don-hoan-kho.png`
- `9.4-02-csv-du-lieu-sai.png`
- `8-05-bang-san-pham-dien-thoai.png`

Dùng chữ thường, không dấu, không khoảng trắng. Ảnh PNG, dưới 1 MB mỗi ảnh.
Chụp cả thanh địa chỉ trình duyệt để thấy đúng trang đang chạy.

## Danh sách ảnh bắt buộc (49 mục đang "Chưa chạy")

### 9.1 Chức năng

| Mã | Chụp gì |
|---|---|
| 9.1-01 | Form thêm sản phẩm đã điền, trước khi bấm Lưu |
| 9.1-02 | Trang chủ có sản phẩm nổi bật + `catalog.php` có toàn bộ sản phẩm |
| 9.1-03 | Form sửa đã đổi giá, và bảng sau khi Lưu |
| 9.1-04 | Hộp thoại xác nhận xóa + thông báo xóa xong |
| 9.1-05 | Thông báo chặn xóa sản phẩm đã có trong đơn hàng |
| 9.1-06 | `catalog.php` đã lọc theo từ khóa + danh mục + sắp xếp giá |
| 9.1-07 | Bảng quản trị đã lọc, và sau khi bấm **Đặt lại** |
| 9.1-09 | Thông báo "Số điện thoại hoặc mật khẩu không đúng" |
| 9.1-11 | Đăng ký thành công, header hiện tên thành viên mới |
| 9.1-15 | Trang đơn hàng sau khi đặt: mã `NM…`, giỏ hàng trống |
| 9.1-16 | `orders.php` của khách: đơn vừa đặt, đúng sản phẩm và tổng tiền |
| 9.1-18 | Đổi trạng thái sang **Đang đóng gói**: thông báo + nhãn trên thẻ |
| 9.1-19 | Thông báo "Đơn #… đang ở trạng thái …" khi đặt lại đúng trạng thái |
| 9.1-20 | Trước/sau khi hủy: tồn kho tăng, điểm WinX giảm, thông báo có "hoàn lại tồn kho" |
| 9.1-21 | Sau khi mở lại đơn: tồn kho và điểm trở về như trước khi hủy |
| 9.1-22 | `orders.php` của admin: thấy đơn của nhiều khách, có dòng "Tài khoản: …" |

### 9.2 Dữ liệu

| Mã | Chụp gì |
|---|---|
| 9.2-01 | Sản phẩm `ca-rot-500g` đã thêm, giá 25.000₫, tồn 50 |
| 9.2-02 | Lỗi "Giá bán phải là số lớn hơn 0" |
| 9.2-03 | Lỗi slug sai định dạng |
| 9.2-04 | Lỗi thiếu trường bắt buộc |
| 9.2-05 | Lỗi "Slug 'spinach' đã tồn tại trong hệ thống" |
| 9.2-06 | Lỗi số điện thoại đã được đăng ký |
| 9.2-07 | Lỗi mật khẩu ít hơn 6 ký tự |
| 9.2-08 | Lỗi tồn kho phải là số nguyên ≥ 0 |
| 9.2-11 | Lỗi cần nhập họ tên và số điện thoại ở `basket.php` |
| 9.2-12 | Thông báo "Giỏ hàng của bạn đang trống…" |
| 9.2-14 | Chọn `FREE2H`: phí giao **Miễn phí**, tổng giảm 20.000₫, có ghi chú |
| 9.2-15 | Chọn `FREE2H` khi giỏ dưới 100.000₫: vẫn 20.000₫ phí giao + ghi chú |

### 9.3 Phân quyền và bảo mật

| Mã | Chụp gì |
|---|---|
| 9.3-05 | DevTools: đã xóa `csrf_token` trong form xóa, và thông báo CSRF |
| 9.3-07 | Sản phẩm tên `<script>alert(1)</script>` hiện thành chữ, không có alert |
| 9.3-08 | Ô tìm kiếm nhập mã độc, trang hiện bình thường, không có alert |
| 9.3-12 | Sau khi đăng xuất: dùng lại cookie cũ mở `orders.php` bị chặn |
| 9.3-16 | Khách thường gửi `action=update_status`: trạng thái không đổi |

### 9.4 CSV

| Mã | Chụp gì |
|---|---|
| 9.4-01 | Thông báo nhập tệp A: 3 dòng thành công, 0 lỗi |
| 9.4-02 | Thông báo nhập tệp B: 1 dòng thành công, 2 dòng lỗi kèm lý do |
| 9.4-03 | Thông báo nhập tệp C: 1 dòng thành công, 2 dòng lỗi trùng slug |
| 9.4-04 | Thông báo "File CSV đang trống." |
| 9.4-05 | Thông báo thiếu cột `brand`, `stock_qty` |
| 9.4-06 | Thông báo lỗi khi tải tệp `a.txt` đổi tên thành `a.csv` |
| 9.4-07 | Chưa đăng nhập mở `admin_products.php?action=sample_csv` bị chặn |
| 9.4-08 | Tệp A có tiếng Việt, nhập lại vẫn đúng dấu |

### 8 Giao diện

| Mã | Chụp gì |
|---|---|
| 8-01 | Trang chủ ở 1366×768, không tràn ngang |
| 8-02 | Trang chủ, danh mục, giỏ hàng, quản lý SP ở 390×844 |
| 8-03 | Form đăng nhập, đăng ký, thêm sản phẩm: mỗi ô có nhãn |
| 8-04 | Thông báo xanh khi thêm thành công và đỏ khi lỗi |
| 8-05 | `admin_products.php` ở 390px: mỗi sản phẩm là một thẻ, nút Sửa/Xóa to |
| 8-06 | Header ở 390px: logo trái, cụm giỏ hàng/tài khoản/đăng xuất bên phải cùng hàng, ô tìm kiếm ở hàng dưới |
| 8-07 | Giỏ hàng ở 390px: ảnh + tên ở trên, hàng dưới là −/+ , giá, nút xóa |
| 8-08 | Cuối trang ở 390px: footer 2 cột liên kết, giờ mở cửa một hàng |

## Ảnh nên có thêm (mục đã đạt bằng dòng lệnh nhưng vẫn cần ảnh)

| Mã | Chụp gì |
|---|---|
| 9.1-08, 9.1-10 | Đăng nhập thành công (header có tên), sau khi đăng xuất |
| 9.1-12, 9.1-13, 9.1-14 | Bấm thêm vào giỏ, bấm −/+ , và hộp lỗi khi API lỗi (DevTools) |
| 9.1-17, 9.2-09, 9.2-10 | Áp `FRESH20K` thành công, mã sai, voucher chưa đủ điều kiện |
| 9.2-13 | Giờ đơn hàng trên `orders.php` khớp giờ máy |
| 9.3-01 đến 9.3-04 | Khách mở trang quản trị bị chặn, khách tải CSV bị chặn, admin dùng được |
| 9.3-06 | DevTools gửi POST không token, nhận 403 |
| 9.3-09 | phpMyAdmin: cột `password_hash` bắt đầu bằng `$2y$10$` |
| 9.3-10, 9.3-11 | DevTools → Cookies: `HttpOnly`, `SameSite=Lax`; mã phiên đổi sau đăng nhập |
| 9.4-09 đến 9.4-11 | Tệp CSV xuất mở bằng Excel, nội dung tệp, tệp CSV mẫu |

## Không cần ảnh

`9.3-13`, `9.3-14`, `9.3-15` — là mục rà mã nguồn, kết quả ghi trong `TESTING.md` và `CHECKLIST_MAP.md`.

## Tổng kết

- Bắt buộc: **49** ảnh (đúng bằng số mục đang "Chưa chạy").
- Nên có: 20 ảnh.
- Sau khi chụp, nhập lại `database.sql` để trả dữ liệu về trạng thái sạch.
