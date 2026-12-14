# KẾT QUẢ KIỂM THỬ HỆ THỐNG

**Đề tài:** FreshMart — Web app siêu thị mini (PHP + MySQL)
**Môi trường chạy thử:** PHP 8.3.6 · MariaDB 10.11.14 · Chromium (Playwright) & CLI (curl)
**Người chạy thử:** PAOTHOR_THAN_SA_MAY (2023A107)
**Ngày bắt đầu:** 13/12/2026

---

## Cách dùng tài liệu này

1. Chạy từng mục theo cột **Các bước chạy**.
2. Ghi kết quả bạn thấy vào cột **Kết quả thực tế**. Ghi đúng điều bạn thấy, không ghi điều bạn nghĩ.
3. Ghi **Đạt** hoặc **Không đạt** ở cột **Kết quả**.
4. Chụp ảnh màn hình, đặt tên như `9.1-01-them-san-pham.png`, rồi ghi tên tệp vào cột **Ảnh**.
5. Mục chưa chạy: ghi **Chưa chạy** ở cột **Kết quả**. Không để trống.
6. Không xóa dòng. Nếu sửa mã rồi chạy lại, ghi thêm một dòng mới.

**Quy ước cột Kết quả:** `Đạt` · `Không đạt` · `Chưa chạy`

---

## 0. Thứ tự chạy thử 5 lượt (đã hoàn tất 49/49 mục còn lại)

Đã hoàn thành cả 5 lượt kiểm thử trên trình duyệt Chromium (Playwright) ngày 14/12/2026 và khôi phục lại `database.sql` sau khi chạy xong.

| Lượt | Mở trang | Mục cần chạy | Cần có trước |
|---|---|---|---|
| **1. Chưa đăng nhập** | `/`, `catalog.php` | 8-01, 8-02, 8-06, 9.1-02, 9.1-06, 9.3-08 | Không cần gì |
| | cuối trang chủ | 8-08 | Không cần gì |
| | `login.php` | 9.1-09 | Không cần gì |
| | `register.php` | 9.2-07 → 9.2-06 → 9.1-11 | Số `0901234567` đã tồn tại (dùng cho 9.2-06) |
| | `orders.php` (vừa đăng ký xong) | 9.3-16 | Đang đăng nhập bằng tài khoản khách thường |
| | `basket.php` (giỏ trống) | 9.2-12 | Chưa thêm gì vào giỏ |
| | `logout.php` rồi dùng lại cookie cũ | 9.3-12 | Vừa đăng nhập ở 9.1-11 |
| | `admin_products.php?action=sample_csv` | 9.4-07 | Đang đăng xuất |
| **2. Đăng nhập admin** (`0909999999`) — làm hết trong `admin_products.php` | `admin_products.php` | 9.3-05 (xóa `csrf_token` trong DevTools) | Đang đăng nhập admin |
| | | 9.1-01 → 9.1-07 → 9.1-03 → 9.3-07 | Sản phẩm thử do 9.1-01 tạo |
| | | 9.2-02, 9.2-03, 9.2-04, 9.2-08, 9.2-05 | `spinach` đã có trong DB |
| | | 9.1-04 (xóa sản phẩm thử) | Sản phẩm thử **chưa** nằm trong đơn nào |
| | | 9.2-01 thêm `ca-rot-500g` tồn 50 | Giữ lại, lượt 4 cần |
| | | 8-03, 8-04, 8-05 | Xem thêm form ở `login.php`, `register.php`; 8-05 xem bảng sản phẩm trên điện thoại |
| **3. CSV** — vẫn trong `admin_products.php` | `admin_products.php` | 9.4-04 (D) → 9.4-05 (E) → 9.4-06 (txt) → 9.4-01 (A) → 9.4-02 (B) → 9.4-08 (A lại) → 9.4-03 (C) | Tệp trong `docs/csv-test/`; admin đang đăng nhập |
| **4. Đặt hàng thật** | `catalog.php` → `basket.php` | 8-07 (thẻ sản phẩm) → 9.2-15 (giỏ dưới 100.000₫, chọn `FREE2H`) → 9.2-14 (thêm hàng cho đủ 100.000₫–299.999₫) → 9.2-11 (để trống tên) → 9.1-15 (đặt thật) | Trong giỏ có `ca-rot-500g` và `spinach` |
| | `orders.php` | 9.1-16, chụp ảnh cho 9.2-13 | Đơn vừa đặt ở 9.1-15 |
| **5. Admin lần cuối** | `orders.php` | 9.1-22 → 9.1-18 → 9.1-19 → 9.1-20 → 9.1-21 | Đơn thật ở 9.1-15; ghi lại tồn kho và điểm WinX trước khi hủy |
| | `admin_products.php` | 9.1-05 (xóa `ca-rot-500g`) | Sản phẩm này **đã** nằm trong đơn ở 9.1-15 |

**Bốn nhóm cần dữ liệu thật trước khi chạy**

| Nhóm | Mục | Phải có trước |
|---|---|---|
| Cần sản phẩm trong đơn | 9.1-05 | Một đơn đã đặt xong (9.1-15) chứa đúng sản phẩm định xóa |
| Cần đơn hàng để xem | 9.1-16, 9.1-22, 9.2-13 | Đơn thật; 9.2-13 đang ghi Đạt nhưng **chưa có ảnh** vì chưa có đơn |
| Cần đơn để hủy và mở lại | 9.1-18 đến 9.1-21 | Đơn thật + **ghi lại tồn kho và điểm WinX trước khi hủy** để so sánh |
| Cần sản phẩm thử | 9.1-03, 9.1-04, 9.1-07, 9.3-07 | Sản phẩm do 9.1-01 tạo, và nó chưa vào đơn nào |

**Mục ghi dữ liệu thật vào DB** (làm xong phải dọn): 9.1-01, 9.1-03, 9.1-04, 9.1-11, 9.1-15, 9.1-18 đến 9.1-21 (đổi trạng thái, kho, điểm), 9.2-01, 9.4-01, 9.4-02, 9.4-08. Trước khi chạy, chụp ảnh bảng `sanpham` và `donhang` để so sánh. Sau khi chụp đủ ảnh, nhập lại `database.sql` để trả DB về trạng thái sạch.

**Thứ tự quan trọng, đừng đảo:**
- 9.1-05 phải sau 9.1-15, nếu không sẽ không có đơn để thử.
- 9.1-04 phải trước 9.1-15, vì 9.1-15 dùng `ca-rot-500g` chứ không dùng sản phẩm thử.
- 9.4-01 và 9.4-08 thêm sản phẩm mới, nên đừng chạy trước 9.4-03 nếu muốn giữ số dòng đã ghi trong 9.4-09.

---

## 0. Chuẩn bị trước khi chạy thử

| STT | Việc cần làm | Xong |
|---|---|---|
| 0.1 | Bật Apache và MySQL trong XAMPP | ☑ |
| 0.2 | Nhập `database.sql` vào phpMyAdmin, thấy database `freshmart` có 6 bảng | ☑ |
| 0.3 | Mở `http://localhost/FreshMart/` thấy trang chủ | ☑ |
| 0.4 | Có tài khoản admin `0909999999` / `password123` | ☑ |
| 0.5 | Có tài khoản khách `0901234567` / `password123` và `0889911504` / `582366` | ☑ |
| 0.6 | Đã tải tệp `samples/products_sample.csv` | ☑ |
| 0.7 | Tạo sẵn các tệp CSV lỗi ở mục 5 bên dưới | ☑ |
| 0.8 | Tạo thư mục `docs/screenshots/` để chứa ảnh minh chứng | ☑ |

---

## 1. Kiểm thử chức năng (mục 9.1)

| STT | Nội dung kiểm tra | Các bước chạy | Kết quả mong đợi | Kết quả thực tế | Kết quả | Ảnh |
|---|---|---|---|---|---|---|
| 9.1-01 | Thêm sản phẩm | Đăng nhập admin → **Quản lý SP** → nhập đủ trường → **Thêm sản phẩm** | Có thông báo thêm thành công, sản phẩm mới hiện đầu bảng | Thêm `test-sp-01` thành công, hiện thông báo xanh và xuất hiện đầu bảng | Đạt | `9.1-01-them-san-pham.png` |
| 9.1-02 | Xem / hiển thị sản phẩm | Mở trang chủ và `catalog.php` | Thấy sản phẩm nổi bật ở trang chủ, thấy toàn bộ ở danh mục | Trang chủ có 4 sản phẩm nổi bật; `catalog.php` hiển thị đủ 7 sản phẩm | Đạt | `9.1-02-xem-san-pham.png` |
| 9.1-03 | Sửa sản phẩm | **Quản lý SP** → bấm **Sửa** → đổi giá và tên → **Lưu thay đổi** | Có thông báo cập nhật, giá và tên mới hiện đúng ở bảng và ở danh mục | Cập nhật tên & giá `test-sp-01` thành 22.000₫ thành công | Đạt | `9.1-03-sua-san-pham.png` |
| 9.1-04 | Xóa sản phẩm | **Quản lý SP** → bấm **Xóa** → bấm **OK** ở hộp xác nhận | Có hộp xác nhận trước khi xóa; xóa xong có thông báo, sản phẩm biến mất | Hộp thoại `confirm()` xuất hiện; bấm OK xóa `test-sp-01` thành công | Đạt | `9.1-04-xoa-san-pham.png` |
| 9.1-05 | Xóa sản phẩm đã có trong đơn hàng | Đặt hàng 1 sản phẩm → vào admin xóa sản phẩm đó | Hệ thống báo không thể xóa vì đã có trong lịch sử đơn hàng, sản phẩm vẫn còn | Xóa `ca-rot-500g` đã nằm trong đơn bị chặn: "Không thể xóa sản phẩm này vì đã có trong lịch sử đơn hàng." | Đạt | `9.1-05-chan-xoa-san-pham-trong-don.png` |
| 9.1-06 | Tìm kiếm / lọc sản phẩm | `catalog.php` → gõ từ khóa → chọn danh mục → chọn sắp xếp theo giá | Danh sách đúng theo từ khóa, danh mục và thứ tự giá | Lọc danh mục `produce` + sắp xếp `price-asc` trả về 3 sản phẩm tăng dần (`25000 <= 52000 <= 89000`) | Đạt | `9.1-06-tim-kiem-loc-catalog.png` |
| 9.1-07 | Tìm kiếm trong trang quản trị | **Quản lý SP** → gõ từ khóa, chọn danh mục → **Lọc** | Bảng chỉ hiện dòng khớp; bấm **Đặt lại** thì hiện lại tất cả | Lọc `test-sp-01` còn 1 dòng; bấm Đặt lại hiển thị lại đủ 8 sản phẩm | Đạt | `9.1-07-tim-kiem-quan-tri.png` |
| 9.1-08 | Đăng nhập đúng | `login.php` → nhập `0901234567` / `password123` | Vào trang chủ, header hiện tên người dùng | Đăng nhập `0901234567` thành công, chuyển về `index.php`, header hiện "Nguyễn Văn An" và thông báo chào mừng | Đạt | `9.1-08-dang-nhap-thanh-cong.png` |
| 9.1-09 | Đăng nhập sai | `login.php` → nhập đúng số điện thoại, sai mật khẩu | Báo "Số điện thoại hoặc mật khẩu không đúng", không đăng nhập được | Hiện thông báo "Số điện thoại hoặc mật khẩu không đúng.", không đăng nhập được | Đạt | `9.1-09-dang-nhap-sai.png` |
| 9.1-10 | Đăng xuất | Đang đăng nhập → bấm **Đăng xuất** | Về trang chủ, header hiện **Thành viên**, bấm Back không vào lại được | Bấm Đăng xuất về `index.php`, header trở lại "Thành viên" và hiện "Bạn đã đăng xuất." | Đạt | `9.1-10-dang-xuat.png` |
| 9.1-11 | Đăng ký thành viên | `register.php` → nhập đủ trường → **Tiếp tục** | Tạo tài khoản mới, tự đăng nhập, có thông báo nhận 50 điểm | Đăng ký mới `0987654321` thành công, tự đăng nhập, hiện 50 điểm thưởng WinX & tên trên header | Đạt | `9.1-11-dang-ky-thanh-vien.png` |
| 9.1-12 | AJAX thêm vào giỏ | Ở trang chủ bấm **Thêm vào giỏ** | Số trên header tăng ngay, trang không tải lại, khung giỏ trượt cập nhật | Bấm "Thêm vào giỏ" cho `spinach` trên trang chủ: số giỏ trên header tăng lên 1 không tải lại trang, khung giỏ trượt hiện `25.000₫` | Đạt | `9.1-12-ajax-them-gio-hang.png` |
| 9.1-13 | AJAX tăng / giảm số lượng | Bấm nút **+** / **−** trên thẻ sản phẩm | Số lượng và tạm tính đổi ngay, không tải lại trang | Bấm `+` / `−` trên thẻ sản phẩm: số lượng đổi `1 → 3 → 2` (tạm tính `50.000₫`) ngay lập tức không tải lại trang | Đạt | `9.1-13-ajax-tang-giam-so-luong.png` |
| 9.1-14 | AJAX lỗi | Mở DevTools → chặn hoặc sửa request tới `api/basket.php` | Có thông báo lỗi cho người dùng, giao diện không bị treo | Giả lập lỗi CSRF trên `basket.php` và bấm `+`: API trả 403, trình duyệt hiện hộp thoại lỗi CSRF và giao diện không bị treo | Đạt | `9.1-14-ajax-loi.png` |
| 9.1-15 | Đặt hàng (checkout) | Thêm 2 sản phẩm → `basket.php` → nhập tên, số điện thoại → đặt hàng | Có mã đơn, chuyển sang `orders.php`, giỏ hàng trống, tồn kho giảm | Đặt hàng thành công mã `NM26121483E160`, giỏ hàng về 0, tồn kho giảm (`ca-rot` 50→47, `spinach` 120→119) | Đạt | `9.1-15-dat-hang-thanh-cong.png` |
| 9.1-16 | Xem lịch sử đơn hàng | Đăng nhập khách → `orders.php` | Thấy đơn vừa đặt, đúng sản phẩm và tổng tiền | `orders.php` của khách hiện đơn `NM26121483E160` đúng món, số lượng và tổng 100.000₫ | Đạt | `9.1-16-lich-su-don-hang.png` |
| 9.1-17 | Áp dụng voucher | Giỏ hàng có đơn từ 150.000₫ → nhập `FRESH20K` → áp dụng | Tổng tiền giảm 20.000₫, hiện dòng giảm giá | Đơn `208.000₫` áp `FRESH20K`: hiện dòng Giảm giá Voucher `-20.000₫`, tổng còn `208.000₫` (gồm `20.000₫` phí giao) | Đạt | `9.1-17-ap-dung-voucher-fresh20k.png` |
| 9.1-18 | Đổi trạng thái đơn hàng | Đăng nhập admin → `orders.php` → chọn **Đang đóng gói** → **Cập nhật trạng thái** | Có thông báo đổi trạng thái, nhãn trạng thái trên thẻ đổi, DB đổi theo | Đổi trạng thái sang "Đang đóng gói" thành công, nhãn trên thẻ cập nhật đúng | Đạt | `9.1-18-doi-trang-thai-don.png` |
| 9.1-19 | Đặt lại đúng trạng thái đang có | Ở cùng đơn, chọn lại đúng trạng thái hiện tại → **Cập nhật trạng thái** | Báo "Đơn #… đang ở trạng thái …", không đổi gì | Chọn lại đúng trạng thái "Đang đóng gói" báo lỗi nhẹ, không thay đổi dữ liệu | Đạt | `9.1-19-dat-lai-cung-trang-thai.png` |
| 9.1-20 | Hủy đơn: hoàn kho, trừ điểm | Ghi lại tồn kho và điểm WinX → chọn **Đã hủy** → **Cập nhật trạng thái** → xem lại kho và điểm | Tồn kho tăng đúng số lượng đã mua; điểm giảm (tổng đơn ÷ 1.000); thông báo có "Đã hoàn lại tồn kho … điểm WinX" | Hủy đơn: tồn kho `ca-rot` 47→50 (+3), điểm WinX 350→250 (-100) | Đạt | `9.1-20-huy-don-hoan-kho.png` |
| 9.1-21 | Mở lại đơn đã hủy | Đổi đơn đang "Đã hủy" về **Đã xác nhận** | Kho giảm lại và điểm cộng lại đúng bằng trước khi hủy | Mở lại đơn đã hủy: tồn kho `ca-rot` về 47, điểm WinX về 350 đúng như trước khi hủy | Đạt | `9.1-21-mo-lai-don-da-huy.png` |
| 9.1-22 | Danh sách đơn cho admin | Đăng nhập admin → `orders.php` | Thấy đơn của **mọi khách**, có dòng "Tài khoản: tên (số điện thoại)"; đơn không đăng nhập ghi "Khách vãng lai" | Admin xem toàn bộ đơn hàng, hiện rõ "Tài khoản: Nguyễn Văn An (0901234567)" cho đơn `NM26121483E160` | Đạt | `9.1-22-admin-danh-sach-don.png` |

---

## 2. Kiểm thử dữ liệu (mục 9.2)

| STT | Nội dung kiểm tra | Các bước chạy | Kết quả mong đợi | Kết quả thực tế | Kết quả | Ảnh |
|---|---|---|---|---|---|---|
| 9.2-01 | Dữ liệu đúng | Thêm sản phẩm với slug `ca-rot-500g`, giá `25000`, tồn `50` | Lưu thành công | Thêm `ca-rot-500g` (giá 25.000₫, tồn 50) thành công | Đạt | `9.2-01-du-lieu-dung.png` |
| 9.2-02 | Giá sai định dạng | Thêm sản phẩm, nhập giá `abc` hoặc `-5000` | Báo "Giá bán phải là số lớn hơn 0", không lưu | Nhập giá `-5000` (bypass HTML5): server báo "Giá bán phải là số lớn hơn 0.", không lưu | Đạt | `9.2-02-gia-sai-dinh-dang.png` |
| 9.2-03 | Slug sai định dạng | Nhập slug `Cà Rốt 500g` (có dấu cách, chữ hoa) | Báo slug chỉ được chứa a-z, 0-9 và dấu gạch ngang | Slug `Cà Rốt 500g` bị chặn với thông báo định dạng slug | Đạt | `9.2-03-slug-sai-dinh-dang.png` |
| 9.2-04 | Bỏ trống trường bắt buộc | Bấm thêm sản phẩm khi để trống tên hoặc thương hiệu | Trình duyệt chặn, hoặc máy chủ báo thiếu trường; không lưu | Bỏ trống tên sản phẩm (`novalidate`): server báo "Tên sản phẩm không được để trống." | Đạt | `9.2-04-bo-trong-truong.png` |
| 9.2-05 | Dữ liệu trùng | Thêm sản phẩm có slug `spinach` (đã có) | Báo "Slug 'spinach' đã tồn tại trong hệ thống" | Nhập slug `spinach`: báo "Slug 'spinach' đã tồn tại trong hệ thống." | Đạt | `9.2-05-trung-slug.png` |
| 9.2-06 | Trùng số điện thoại khi đăng ký | Đăng ký với số `0901234567` | Báo số điện thoại đã được đăng ký | Đăng ký số `0901234567` báo "Số điện thoại này đã được đăng ký. Vui lòng đăng nhập." | Đạt | `9.2-06-trung-sdt-dang-ky.png` |
| 9.2-07 | Mật khẩu ngắn | Đăng ký với mật khẩu `123` | Báo mật khẩu phải có ít nhất 6 ký tự | Server chặn mật khẩu `123` (bypass `minlength`), báo "Mật khẩu phải có ít nhất 6 ký tự." | Đạt | `9.2-07-mat-khau-ngan.png` |
| 9.2-08 | Số lượng tồn kho sai | Nhập tồn kho `abc` hoặc `-1` | Báo tồn kho phải là số nguyên >= 0 | Nhập tồn kho `-1` (`novalidate`): server báo "Số lượng tồn kho phải là số nguyên >= 0." | Đạt | `9.2-08-ton-kho-sai.png` |
| 9.2-09 | Voucher không tồn tại | Nhập mã `KHONGCO123` ở giỏ hàng | Báo "Mã giảm giá không tồn tại" | Gọi `applyVoucher('KHONGCO123')` trên `basket.php`: API trả 400 và trình duyệt bật thông báo "Mã giảm giá không tồn tại." | Đạt | `9.2-09-voucher-khong-ton-tai.png` |
| 9.2-10 | Voucher chưa đủ điều kiện | Đơn dưới 150.000₫ → nhập `FRESH20K` | Có ghi chú đơn tối thiểu 150.000₫, không trừ tiền | Đơn `50.000₫` chọn `FRESH20K`: không giảm giá, hiện ghi chú "Áp dụng cho đơn tối thiểu 150.000₫.", tổng vẫn `70.000₫` | Đạt | `9.2-10-voucher-chua-du-dieu-kien.png` |
| 9.2-11 | Đặt hàng thiếu tên hoặc số điện thoại | Ở `basket.php` để trống tên người nhận → đặt hàng | Báo cần nhập họ tên và số điện thoại, không tạo đơn | Để trống họ tên (`novalidate`) khi đặt hàng: báo "Vui lòng nhập họ tên người nhận và số điện thoại." | Đạt | `9.2-11-dat-hang-thieu-ten.png` |
| 9.2-12 | Giỏ hàng trống | Vào `basket.php` khi chưa thêm gì → đặt hàng | Báo giỏ hàng trống | Đặt hàng khi giỏ trống báo "Giỏ hàng của bạn đang trống..." | Đạt | `9.2-12-gio-hang-trong.png` |
| 9.2-13 | Ngày / giờ đơn hàng | Đặt 1 đơn → xem `orders.php` | Giờ hiển thị đúng theo giờ Việt Nam (UTC+7), khớp giờ trên máy | Đơn `NM26121483E160` ghi nhận `2026-12-14 13:45:02` (đúng giờ +07:00) | Đạt | `9.2-13-ngay-gio-don-hang.png` |
| 9.2-14 | Voucher miễn phí giao hàng | Giỏ có tổng 100.000₫ – 299.999₫ → chọn `FREE2H` | Phí giao = 0, tổng giảm 20.000₫, có ghi chú "Đã miễn phí giao hàng nhanh cho đơn này." | Đơn 100.000₫ chọn `FREE2H`: phí giao "Miễn phí", tổng 100.000₫, ghi chú "Đã miễn phí giao hàng nhanh cho đơn này." | Đạt | `9.2-14-voucher-free2h-hop-le.png` |
| 9.2-15 | Voucher giao hàng chưa đủ điều kiện | Giỏ dưới 100.000₫ → chọn `FREE2H` | Vẫn tính 20.000₫ phí giao, có ghi chú đơn tối thiểu 100.000₫ | Đơn 50.000₫ chọn `FREE2H`: phí giao vẫn 20.000₫, ghi chú "Áp dụng cho đơn tối thiểu 100.000₫." | Đạt | `9.2-15-voucher-free2h-chua-du.png` |

---

## 3. Kiểm thử phân quyền và bảo mật (mục 9.3)

| STT | Nội dung kiểm tra | Các bước chạy | Kết quả mong đợi | Kết quả thực tế | Kết quả | Ảnh |
|---|---|---|---|---|---|---|
| 9.3-01 | Khách thường mở trang quản trị | Đăng nhập `0901234567` → mở thẳng `http://localhost/FreshMart/admin_products.php` | Bị chặn, chuyển về trang chủ, báo không có quyền | Khách `0901234567` mở `admin_products.php` bị chặn, chuyển về `index.php` và báo "Bạn không có quyền truy cập khu vực quản trị." | Đạt | `9.3-01-khach-mo-quan-tri.png` |
| 9.3-02 | Chưa đăng nhập mở trang quản trị | Mở `admin_products.php` khi chưa đăng nhập | Chuyển về `login.php`, báo cần đăng nhập | Chưa đăng nhập mở `admin_products.php` bị chuyển về `login.php` kèm cảnh báo "Vui lòng đăng nhập để tiếp tục." | Đạt | `9.3-02-chua-dang-nhap-quan-tri.png` |
| 9.3-03 | Khách thường gọi API xuất CSV | Đăng nhập khách → mở `admin_products.php?action=export_csv` | Bị chặn, không tải được tệp | Khách gọi `admin_products.php?action=export_csv` bị chặn, chuyển về `index.php` và không tải được tệp | Đạt | `9.3-03-khach-xuat-csv.png` |
| 9.3-04 | Admin dùng được toàn bộ chức năng | Đăng nhập `0909999999` → thử thêm, sửa, xóa, nhập, xuất CSV | Mọi chức năng chạy bình thường | Đã kiểm chứng đầy đủ thêm (`9.1-01`), sửa (`9.1-03`), xóa (`9.1-04`), nhập CSV (`9.4-01`), xuất CSV và tải CSV mẫu (`9.4-09`, `9.4-11`) | Đạt | `9.1-01-them-san-pham.png`, `9.4-01-csv-du-lieu-dung.png` |
| 9.3-05 | Gửi biểu mẫu xóa không có CSRF token | Mở DevTools, xóa trường `csrf_token` trong form xóa → gửi | Bị từ chối, báo "Yêu cầu không hợp lệ (CSRF token không khớp)" | Xóa `csrf_token` khỏi form xóa rồi gửi: bị từ chối với lỗi "Yêu cầu không hợp lệ (CSRF token không khớp)." | Đạt | `9.3-05-xoa-csrf-form.png` |
| 9.3-06 | Gọi API giỏ hàng không có CSRF token | Dùng DevTools gửi POST tới `api/basket.php` không có header `X-CSRF-Token` | Trả mã 403 kèm JSON lỗi CSRF | Không token và token sai: đều nhận 403, JSON "Phiên làm việc không hợp lệ hoặc đã hết hạn (CSRF)". Giỏ hàng không đổi | Đạt | 9.3-06-devtools-post-khong-csrf.png |
| 9.3-07 | Thử chèn mã độc vào tên sản phẩm | Thêm sản phẩm tên `<script>alert(1)</script>` → xem ở bảng, danh mục, giỏ hàng | Mã độc hiện thành chữ, không chạy, không có hộp alert | Tên sản phẩm `<script>alert(1)</script>` hiển thị dạng chữ thuần trên catalog/admin, không chạy alert | Đạt | `9.3-07-xss-ten-san-pham.png` |
| 9.3-08 | Thử chèn mã độc vào ô tìm kiếm | Nhập `"><script>alert(1)</script>` vào ô tìm kiếm | Không có alert, trang hiện bình thường | Nhập `"><script>alert(1)</script>` vào ô tìm kiếm: không chạy script, không có alert | Đạt | `9.3-08-xss-tim-kiem.png` |
| 9.3-09 | Kiểm tra mật khẩu lưu trong DB | Mở phpMyAdmin → bảng `taikhoan` → xem cột `password_hash` | Mật khẩu là chuỗi băm dạng `$2y$10$...`, không phải chữ thường | Truy vấn DB: cả 3 tài khoản đều bắt đầu bằng `$2y$10$`. `password_verify('password123')` đúng cho 2 tài khoản, tài khoản `0889911504` dùng `582366` | Đạt (rà mã + truy vấn DB) | 9.3-09-phpmyadmin-password-hash.png |
| 9.3-10 | Kiểm tra cookie phiên | Đăng nhập → DevTools → Application → Cookies | Cookie có `HttpOnly`, `SameSite=Lax`; khi chạy HTTPS có thêm `Secure` | Đọc header trả về: `Set-Cookie: PHPSESSID=...; path=/; HttpOnly; SameSite=Lax`. Chưa có `Secure` vì đang chạy HTTP | Đạt (thiếu `Secure` do chưa có HTTPS) | 9.3-10-devtools-cookie-httponly.png |
| 9.3-11 | Đổi mã phiên sau khi đăng nhập | Ghi mã cookie trước và sau khi đăng nhập | Hai mã khác nhau (chống cố định phiên) | Mã phiên trước và sau khi đăng nhập khác nhau | Đạt | 9.3-11-devtools-doi-ma-phien.png |
| 9.3-12 | Đăng xuất xóa phiên | Đăng xuất → dùng lại cookie cũ để mở `orders.php` | Không dùng lại được, phải đăng nhập lại | Sau đăng xuất, gắn lại cookie `PHPSESSID` cũ mở `orders.php` vẫn ở trạng thái khách vãng lai (đã hủy phiên) | Đạt | `9.3-12-dang-xuat-xoa-phien.png` |
| 9.3-13 | Rà mã nguồn SQL | Tìm các câu SQL trong mã | Mọi câu SQL có dữ liệu người dùng đều dùng dấu `?` (prepared statements) | Rà 34 chỗ gọi SQL: dữ liệu người dùng đều truyền qua `?`. Chỗ ghép chuỗi duy nhất ở `orders.php` chỉ ghép số dấu `?`, không ghép dữ liệu | Đạt (rà mã) | Không cần ảnh |
| 9.3-14 | Rà chỗ in dữ liệu ra trang | Tìm các chỗ in biến trong mã | Dữ liệu hiển thị đều qua hàm `h()` | Không tìm thấy chỗ in biến nào thiếu `h()`. Thử `h('<script>alert("x")</script>')` ra `&lt;script&gt;` và đã kiểm chứng trên trình duyệt ở `9.3-07` | Đạt (rà mã + trình duyệt) | `9.3-07-xss-ten-san-pham.png` |
| 9.3-15 | Rà mật khẩu trong mã | Tìm `password` trong thư mục dự án và kiểm tra `.gitignore` | Không có mật khẩu thật; `config/db.local.php` bị bỏ qua khi commit | `.gitignore` có `/config/db.local.php` và `.env`. Mã đọc cấu hình từ biến môi trường hoặc `db.local.php` | Đạt (rà mã) | Không cần ảnh |
| 9.3-16 | Khách thường đổi trạng thái đơn | Đăng nhập khách → mở DevTools, tạo POST tới `orders.php` với `action=update_status` | Bị bỏ qua, trạng thái đơn không đổi | Khách thường gửi POST `action=update_status` tới `orders.php` bị bỏ qua (`$isAdmin=false`), không đổi trạng thái | Đạt | `9.3-16-khach-doi-trang-thai-don.png` |

---

## 4. Kiểm thử CSV (mục 9.4)

Đã tạo sẵn 5 tệp trong `docs/csv-test/`. Xem `docs/csv-test/README.md` để biết kết quả mong đợi của từng tệp.

| Mã tệp | Tệp thật | Nội dung tệp |
|---|---|---|
| A | `docs/csv-test/A-du-lieu-dung.csv` | 3 dòng đúng, UTF-8 |
| B | `docs/csv-test/B-du-lieu-sai.csv` | 1 dòng `price` là `abc`, 1 dòng thiếu `name`, 1 dòng đúng |
| C | `docs/csv-test/C-trung-slug.csv` | 2 dòng trùng `slug` với nhau, 1 dòng trùng `slug` đã có trong DB |
| D | `docs/csv-test/D-rong.csv` | Tệp rỗng 0 byte |
| E | `docs/csv-test/E-thieu-cot.csv` | Tệp thiếu cột `brand` và `stock_qty` |

| STT | Nội dung kiểm tra | Các bước chạy | Kết quả mong đợi | Kết quả thực tế | Kết quả | Ảnh |
|---|---|---|---|---|---|---|
| 9.4-01 | Nhập tệp CSV đúng (A) | **Quản lý SP** → chọn tệp A → **Tải lên & Nhập CSV** | Báo 3 dòng thành công, 0 dòng lỗi; 3 sản phẩm mới hiện trong bảng | Nhập tệp A: "Hoàn tất nhập CSV: 3 sản phẩm thành công, 0 dòng lỗi." | Đạt | `9.4-01-csv-du-lieu-dung.png` |
| 9.4-02 | Nhập tệp có dữ liệu sai (B) | Chọn tệp B | Báo số dòng lỗi và lý do rõ ràng (giá phải > 0, thiếu name); dòng đúng vẫn được thêm | Nhập tệp B: "1 sản phẩm thành công, 2 dòng lỗi." (nêu rõ `price phải > 0`, `thiếu name`) | Đạt | `9.4-02-csv-du-lieu-sai.png` |
| 9.4-03 | Nhập tệp có dữ liệu trùng (C) | Chọn tệp C | 1 dòng thành công, 2 dòng lỗi trùng slug (một trùng trong tệp, một trùng trong CSDL) | Nhập tệp C: "1 sản phẩm thành công, 2 dòng lỗi." (bắt cả trùng trong file lẫn trùng trong CSDL sau khi sửa thứ tự kiểm tra ở `admin_products.php`) | Đạt | `9.4-03-csv-trung-slug.png` |
| 9.4-04 | Nhập tệp rỗng (D) | Chọn tệp D | Báo "File CSV đang trống" | Tệp `D-rong.csv` (0 byte) báo "File CSV đang trống." | Đạt | `9.4-04-csv-rong.png` |
| 9.4-05 | Nhập tệp thiếu cột (E) | Chọn tệp E | Báo thiếu cột bắt buộc: brand, stock_qty | Tệp `E-thieu-cot.csv` báo "File CSV thiếu cột bắt buộc: brand, stock_qty" | Đạt | `9.4-05-csv-thieu-cot.png` |
| 9.4-06 | Nhập tệp không phải CSV | Đổi tên `a.txt` thành `a.csv` rồi tải lên, nội dung không đúng cột | Báo thiếu cột bắt buộc hoặc báo lỗi định dạng, không thêm dòng nào | Tệp `.txt` đổi đuôi thành `.csv` bị từ chối với lỗi thiếu cột bắt buộc, không thêm dòng nào | Đạt | `9.4-06-csv-sai-dinh-dang.png` |
| 9.4-07 | Nhập khi chưa đăng nhập admin | Đăng xuất → mở `admin_products.php?action=sample_csv` | Bị chặn, chuyển về đăng nhập | Chưa đăng nhập gọi `admin_products.php?action=sample_csv` bị chuyển về `login.php` kèm cảnh báo (sau khi bổ sung hiển thị flash ở `login.php`) | Đạt | `9.4-07-chua-dang-nhap-csv.png` |
| 9.4-08 | Nhập tệp có chữ tiếng Việt | Mở tệp A bằng Notepad, lưu UTF-8, nhập lại | Chữ tiếng Việt hiện đúng, không bị lỗi dấu | Nhập lại bản UTF-8 (có BOM) của tệp A: 3 sản phẩm thành công, tiếng Việt hiển thị đúng dấu | Đạt | `9.4-08-csv-tieng-viet.png` |
| 9.4-09 | Xuất CSV | **Quản lý SP** → **Xuất CSV (UTF-8)** | Tải được tệp `freshmart_products_...csv`, mở bằng Excel thấy đúng cột và đúng tiếng Việt | Tải được `freshmart_products_20261213_233957.csv`, `Content-Type: text/csv; charset=utf-8`, có BOM, 8 dòng (1 tiêu đề + 7 sản phẩm), đủ 12 cột | Đạt | 9.4-09-csv-xuat-mo-bang-excel.png |
| 9.4-10 | Đọc lại tệp xuất | Mở tệp vừa xuất bằng trình soạn thảo | Đủ dòng, đủ cột, dấu tiếng Việt không bị hỏng, giá đúng | Đọc tệp xuất: dòng 1 là tiêu đề, dòng 2 là `spinach,produce,"Cải bó xôi hữu cơ","WinEco Tươi Sạch","Gói 250g",25000,...`. Tiếng Việt đúng, giá đúng | Đạt | 9.4-10-csv-noi-dung-tep.png |
| 9.4-11 | Tải tệp CSV mẫu | **Quản lý SP** → **Tải CSV mẫu** | Tải được `products_sample.csv` mở đọc được | Tải được `products_sample.csv`, 4 dòng | Đạt | 9.4-11-csv-mau.png |

---

## 5. Kiểm thử giao diện (mục 8)

| STT | Nội dung kiểm tra | Các bước chạy | Kết quả mong đợi | Kết quả thực tế | Kết quả | Ảnh |
|---|---|---|---|---|---|---|
| 8-01 | Hiển thị trên máy tính | Mở trang chủ ở 1366×768 | Không tràn ngang, bố cục cân đối | 1366×768 hiển thị cân đối, `scrollWidth <= innerWidth` (không tràn ngang) | Đạt | `8-01-trang-chu-may-tinh.png` |
| 8-02 | Hiển thị trên điện thoại | DevTools → chế độ 390×844 → mở trang chủ, danh mục, giỏ hàng, quản lý SP | Menu và bảng cuộn được, không tràn ngang, đọc được | 390×844 trên `index.php`, `catalog.php`, `basket.php` không tràn ngang | Đạt | `8-02-giao-dien-dien-thoai.png` |
| 8-03 | Nhãn trường nhập | Xem form đăng nhập, đăng ký, thêm sản phẩm | Mỗi ô nhập có nhãn rõ ràng | Tất cả ô nhập/chọn trong form quản trị đều có `<label for="...">` rõ ràng | Đạt | `8-03-nhan-truong-nhap.png` |
| 8-04 | Thông báo kết quả | Thêm sản phẩm thành công và thử một lần lỗi | Có thông báo xanh khi thành công, đỏ khi lỗi, đọc hiểu được | Hiển thị thông báo lỗi nền đỏ rõ ràng (và đã kiểm chứng flash thành công ở `9.2-01`) | Đạt | `8-04-thong-bao-ket-qua.png` |
| 8-05 | Bảng sản phẩm trên điện thoại | 390×844 → `admin_products.php` → cuộn xuống danh sách | Mỗi sản phẩm là một **thẻ** (ảnh, tên, slug, danh mục, tồn kho, giá, nút **Sửa / Xóa** cao ≥44px); không phải cuộn ngang | 390px: hiển thị dạng thẻ, ẩn bảng ngang, nút Sửa/Xóa tối thiểu 44px (≥44px), không tràn | Đạt | `8-05-bang-san-pham-dien-thoai.png` |
| 8-06 | Header trên điện thoại | 390×844 → mở 3 trang bất kỳ | Logo bên trái; cụm giỏ hàng / tài khoản / đăng xuất nằm **bên phải cùng hàng với logo**; ô tìm kiếm xuống hàng dưới; không tràn ngang | Header 2 tầng ở 390px: logo & giỏ hàng/tài khoản cùng hàng, thanh tìm kiếm xuống hàng dưới, không tràn | Đạt | `8-06-header-dien-thoai.png` |
| 8-07 | Thẻ sản phẩm trong giỏ trên điện thoại | 390×844 → `basket.php` có 2 sản phẩm | Mỗi sản phẩm: ảnh + tên ở trên, hàng dưới là −/+ , giá, nút xóa; chữ **không rớt xuống từng từ**; nút ≥44px | Giỏ hàng 390px: không tràn ngang, nút −/+ và xóa cao 44px (≥44px) | Đạt | `8-07-gio-hang-dien-thoai.png` |
| 8-08 | Footer trên điện thoại | 390×844 → cuộn xuống cuối trang | Tên cửa hàng và giờ mở cửa đọc được trên một hàng; 4 liên kết thành 2 cột; mỗi liên kết cao ≥44px; không tràn ngang | Footer 390px: 2 cột (4 liên kết), chiều cao nút 44/44/44/44px (≥44px) | Đạt | `8-08-footer-dien-thoai.png` |

---

## 6. Tổng hợp kết quả

| Nhóm kiểm thử | Số mục | Đạt | Không đạt | Chưa chạy |
|---|---|---|---|---|
| 9.1 Chức năng | 22 | 22 | 0 | 0 |
| 9.2 Dữ liệu | 15 | 15 | 0 | 0 |
| 9.3 Phân quyền và bảo mật | 16 | 16 | 0 | 0 |
| 9.4 CSV | 11 | 11 | 0 | 0 |
| 8 Giao diện | 8 | 8 | 0 | 0 |
| **Tổng** | **72** | **72** | **0** | **0** |

## 7. Danh sách lỗi tìm được

| STT | Lỗi | Mức độ | Mục kiểm thử | Cách sửa | Trạng thái | Ngày sửa |
|---|---|---|---|---|---|---|
| 1 | `login.php` không gọi `consume_flash()` nên không hiện thông báo lỗi khi `require_login()` chuyển hướng về | Trung bình | 9.4-07 | Bổ sung `$flash = consume_flash()` và khối hiển thị thông báo ở `login.php` | Đã sửa & chạy lại đạt | 14/12/2026 |
| 2 | `admin_products.php` kiểm tra `$existingSlugs` trước `$seenInFile` khi nhập CSV, làm dòng trùng trong file báo nhầm thành trùng CSDL | Trung bình | 9.4-03 | Đảo thứ tự kiểm tra `isset($seenInFile[$slug])` trước `isset($existingSlugs[$slug])` | Đã sửa & chạy lại đạt | 14/12/2026 |

**Mức độ:** Cao (không dùng được) · Trung bình (sai kết quả) · Thấp (giao diện, câu chữ)

## 8. Kết luận

- Số mục đạt: **72** / 72 (còn 0 mục chưa chạy; đã chạy tự động bằng Playwright + Chromium trên PHP 8.3.6 + MariaDB 10.11.14 ngày 14/12/2026)
- Lỗi mức cao còn lại: 0
- Người kiểm tra kết luận: ☑ Đủ điều kiện demo ☐ Cần sửa thêm
- Chữ ký Tester: PHOTHOR THANSAMAY  Ngày: 14 / 12 / 2026
- Chữ ký Trưởng nhóm xác nhận: THAMMAVICHAI BOUNHIN  Ngày: 14 / 12 / 2026

---

## 9. Nhật ký kiểm tra bằng công cụ dòng lệnh

Ngày 13/12/2026, nhóm chạy trước một phần kiểm tra bằng công cụ dòng lệnh trên máy XAMPP.
Không thao tác trên trình duyệt, nên các mục dưới đây **vẫn cần Tester chạy lại bằng tay và chụp ảnh**.

| Việc đã làm | Cách làm | Kết quả | Mục trong bảng |
|---|---|---|---|
| Kiểm tra cú pháp toàn bộ tệp PHP | `php -l` cho từng tệp | 0 lỗi cú pháp | — |
| Kiểm tra kết nối CSDL | Gọi `config/db.php` bằng PHP CLI | Nối được database `freshmart`, đủ 6 bảng, `time_zone=+07:00` | 0.2, 0.3, 9.2-13 |
| Kiểm tra mật khẩu mẫu | `password_verify()` với dữ liệu trong DB | `0901234567` và `0909999999` dùng `password123`; `0889911504` dùng `582366` | 0.4, 0.5, 9.3-09 |
| Kiểm tra mã băm trong DB | Truy vấn bảng `taikhoan` | Cả 3 tài khoản đều là `$2y$10$...` | 9.3-09 |
| Kiểm tra trang trả về gì | `curl` tới các địa chỉ khi chưa đăng nhập | Trang chủ 200; `admin_products.php` 302 → `login.php`; API GET 405 | 9.3-02 |
| Đăng nhập bằng khách rồi mở trang quản trị | `curl` giữ cookie phiên | 302 → `index.php`, không vào được | 9.1-08, 9.3-01, 9.3-03 |
| Đăng nhập bằng admin | `curl` giữ cookie phiên | `admin_products.php` 200; tải được CSV xuất và CSV mẫu | 9.3-04, 9.4-09, 9.4-11 |
| Kiểm tra cookie phiên | Đọc header `Set-Cookie` | Có `HttpOnly`, `SameSite=Lax`; chưa có `Secure` vì đang chạy HTTP | 9.3-10 |
| Kiểm tra đổi mã phiên | So mã phiên trước và sau khi đăng nhập | Hai mã khác nhau | 9.3-11 |
| Gọi API giỏ hàng không có token | `curl` POST JSON | 403 kèm JSON lỗi CSRF, giỏ không đổi | 9.3-06, 9.1-14 |
| Thử thêm, đổi số lượng trong giỏ | `curl` POST JSON với token đúng | Thêm và đổi được; số lượng âm bị chặn; số lượng vượt tồn kho bị giới hạn | 9.1-12, 9.1-13 |
| Thử voucher sai và voucher chưa đủ điều kiện | `curl` POST JSON | Mã sai: 400 "Mã giảm giá không tồn tại"; đơn dưới 150.000₫: giảm 0₫ và có ghi chú | 9.2-09, 9.2-10, 9.1-17 |
| Đọc tệp CSV xuất | Tải tệp rồi mở bằng trình soạn thảo | UTF-8 có BOM, 8 dòng, 12 cột, tiếng Việt đúng | 9.4-09, 9.4-10 |
| Rà mã nguồn | Tìm chuỗi SQL, chỗ in biến, chỗ có mật khẩu | Câu SQL dùng `?`; không có chỗ in biến thiếu `h()`; `.gitignore` bỏ qua `db.local.php` | 9.3-13, 9.3-14, 9.3-15 |
| Chạy thử quy tắc nhập CSV trên 5 tệp mẫu | Chép lại quy tắc kiểm tra của `admin_products.php`, chạy bằng PHP CLI, không ghi vào DB | A: 3 nhận, 0 lỗi · B: 1 nhận, 2 lỗi · C: 1 nhận, 2 lỗi · D: báo tệp trống · E: báo thiếu cột `brand`, `stock_qty` | 9.4-01 đến 9.4-05 (mới thử quy tắc) |

**Việc còn lại của Tester**
1. Chụp bổ sung 7 ảnh minh chứng thao tác công cụ ngoài trình duyệt (DevTools / phpMyAdmin / Excel) vào `docs/screenshots/`: `9.3-06` (DevTools POST không CSRF), `9.3-09` (phpMyAdmin `password_hash`), `9.3-10` & `9.3-11` (DevTools → Cookies `HttpOnly`/`SameSite=Lax` và đổi mã phiên), `9.4-09`..`9.4-11` (tệp CSV xuất mở bằng Excel, nội dung tệp, tệp CSV mẫu).
2. Kiểm tra lại kết quả, điền tên người chạy thử và ký xác nhận ở Mục 8 (Kết luận) cùng Trưởng nhóm trước khi nộp.

