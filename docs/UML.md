# SƠ ĐỒ UML — FreshMart

Tài liệu này vẽ từ mã nguồn thật của nhóm. Mỗi bước đều có ghi chú tệp và số dòng.
Cách xem: mở bằng VS Code (Open Preview) hoặc dán khối ```mermaid``` vào https://mermaid.live để xuất ảnh PNG cho báo cáo.

## 1. Biểu đồ ca sử dụng (Use Case Diagram)

Mermaid không có loại sơ đồ use case riêng, nên nhóm dùng `flowchart` với hình bầu dục cho ca sử dụng và hình chữ nhật cho tác nhân. Cách này vẽ đúng nội dung, chỉ khác hình thức so với UML chuẩn.

```mermaid
flowchart LR
    Khach["👤 Khách<br/>(chưa đăng nhập)"]
    ThanhVien["👤 Thành viên<br/>(customer)"]
    Admin["👤 Quản trị viên<br/>(admin)"]

    subgraph HETHONG["Hệ thống FreshMart"]
        UC1(["Xem trang chủ và sản phẩm nổi bật"])
        UC2(["Xem danh mục, tìm kiếm, lọc, sắp xếp"])
        UC3(["Thêm, sửa, xóa sản phẩm trong giỏ"])
        UC4(["Áp dụng mã giảm giá"])
        UC5(["Đặt hàng"])
        UC6(["Đăng ký tài khoản"])
        UC7(["Đăng nhập"])
        UC8(["Đăng xuất"])
        UC9(["Xem đơn hàng gần đây"])
        UC10(["Quản lý sản phẩm: thêm, sửa, xóa"])
        UC11(["Tìm kiếm và lọc sản phẩm trong trang quản trị"])
        UC12(["Nhập sản phẩm từ tệp CSV"])
        UC13(["Xuất danh sách sản phẩm ra CSV"])
        UC14(["Tải tệp CSV mẫu"])
        UC15(["Kiểm tra quyền ở máy chủ"])
        UC16(["Quản lý trạng thái đơn hàng<br/>(hoàn kho, trừ điểm)"])
    end

    Khach --> UC1
    Khach --> UC2
    Khach --> UC3
    Khach --> UC4
    Khach --> UC5
    Khach --> UC6
    Khach --> UC7

    ThanhVien --> UC1
    ThanhVien --> UC2
    ThanhVien --> UC3
    ThanhVien --> UC4
    ThanhVien --> UC5
    ThanhVien --> UC7
    ThanhVien --> UC8
    ThanhVien --> UC9

    Admin --> UC7
    Admin --> UC8
    Admin --> UC10
    Admin --> UC11
    Admin --> UC12
    Admin --> UC13
    Admin --> UC14
    Admin --> UC16

    UC10 -.->|include| UC15
    UC12 -.->|include| UC15
    UC13 -.->|include| UC15
    UC16 -.->|include| UC15
```

**Ghi chú cho từng ca sử dụng**

| Ca sử dụng | Tệp thực hiện | Ghi chú |
|---|---|---|
| UC1, UC2 | `index.php`, `catalog.php` | Tìm kiếm theo tên và hãng ở `catalog.php:42` |
| UC3, UC4 | `api/basket.php`, `includes/basket.php`, `assets/js/basket.js` | Giỏ hàng lưu trong session, không cần đăng nhập |
| UC5 | `basket.php:12-103` | Khách chưa đăng nhập vẫn đặt được, `user_id` để rỗng |
| UC6 | `register.php` | Mật khẩu băm bằng `password_hash` ở `register.php:33` |
| UC7, UC8 | `login.php`, `logout.php`, `includes/auth.php` | `session_regenerate_id(true)` ở `includes/auth.php:19,49` |
| UC9 | `orders.php` | Lấy mã đơn từ `$_SESSION['recent_orders']` |
| UC10, UC11 | `admin_products.php:335,353,378,419` | Có xác nhận trước khi xóa ở dòng `657` (mobile) và `707` (desktop) |
| UC12, UC13, UC14 | `admin_products.php:144,97,314` | CSV UTF-8, có BOM khi xuất |
| UC15 | `includes/auth.php:52,70` | `require_login` và `require_admin`, chặn ở máy chủ |
| UC16 | `orders.php:26-122` | Admin xem toàn bộ đơn, đổi trạng thái trong transaction (`SELECT ... FOR UPDATE`), hủy đơn hoàn kho + trừ điểm WinX |

## 2. Biểu đồ tuần tự — Đặt hàng (Checkout)

Luồng này bám theo `basket.php` dòng 12 đến 100, `includes/basket.php` và `includes/auth.php`.

```mermaid
sequenceDiagram
    autonumber
    actor KH as Khách hàng
    participant TR as Trình duyệt, trang basket.php
    participant AUTH as includes/auth.php
    participant BAS as includes/basket.php
    participant DB as MySQL, 6 bảng

    KH->>TR: Nhập họ tên, số điện thoại, địa chỉ<br/>rồi bấm "Đặt hàng"
    TR->>AUTH: require_csrf()
    alt Mã CSRF sai hoặc thiếu
        AUTH-->>TR: Trả 403, lưu thông báo lỗi CSRF
        TR-->>KH: Chuyển về trang trước, không tạo đơn
    else Mã CSRF đúng
        AUTH-->>TR: Cho đi tiếp
        TR->>BAS: calculate_basket_summary(pdo)
        BAS->>DB: SELECT sản phẩm, danh mục, voucher
        DB-->>BAS: Danh sách sản phẩm trong giỏ
        BAS-->>TR: Tạm tính, giảm giá, phí giao, tổng tiền

        alt Giỏ hàng rỗng
            TR-->>KH: "Giỏ hàng của bạn đang trống..."
        else Thiếu họ tên hoặc số điện thoại
            TR-->>KH: "Vui lòng nhập họ tên người nhận và số điện thoại."
        else Dữ liệu hợp lệ
            TR->>DB: beginTransaction()
            TR->>TR: Sinh mã đơn NM + yymmdd + 6 ký tự hex
            TR->>DB: INSERT INTO donhang (trạng thái confirmed)
            DB-->>TR: lastInsertId() = order_id
            loop Mỗi sản phẩm trong giỏ
                TR->>DB: INSERT INTO chitietdonhang
                TR->>DB: UPDATE sanpham SET stock_qty = GREATEST(0, stock_qty - ?)
            end
            opt Khách đã đăng nhập
                TR->>DB: UPDATE taikhoan SET points = points + floor(tổng/1000)
            end
            TR->>DB: commit()
            TR->>TR: Lưu mã đơn vào $_SESSION['recent_orders']
            TR->>TR: clear_basket() xóa giỏ và voucher
            TR-->>KH: Chuyển tới orders.php?placed=NM...
        end
    end

    alt Có lỗi khi ghi cơ sở dữ liệu
        TR->>DB: rollBack()
        TR-->>KH: "Không thể hoàn tất đơn hàng lúc này..."
    end
```

**Đối chiếu với mã**

| Bước trong sơ đồ | Dòng mã |
|---|---|
| Kiểm tra CSRF | `basket.php:13` gọi `require_csrf()`, hàm ở `includes/auth.php:110`; sai mã thì trả 403, lưu thông báo, chuyển về trang trước (`includes/auth.php:125-126`) |
| Tính tiền giỏ hàng | `basket.php:14`, hàm `calculate_basket_summary` trong `includes/basket.php` |
| Kiểm tra giỏ rỗng | `basket.php:15-16` |
| Kiểm tra họ tên, số điện thoại | `basket.php:23-24` |
| Mở transaction | `basket.php:27` (cùng dòng `beginTransaction`) |
| Sinh mã đơn | `basket.php:29` (`'NM' . date('ymd') . strtoupper(bin2hex(random_bytes(3)))`) |
| Ghi bảng `donhang` | `basket.php:32-52` |
| Ghi `chitietdonhang` và trừ tồn kho | `basket.php:55-74` |
| Cộng điểm | `basket.php:76-83` |
| Commit | `basket.php:85` |
| Lưu `recent_orders`, xóa giỏ, chuyển trang | `basket.php:87-94` |
| Rollback khi lỗi | `basket.php:95-99` |

## 3. Ghi chú thiết kế rút ra từ sơ đồ

- **Khách chưa đăng nhập vẫn đặt được hàng.** Đây là lựa chọn có chủ ý, giống siêu thị thật. Nhờ vậy `donhang.user_id` phải cho phép `NULL`.
- **Không dùng khóa ngoại cho voucher.** Đơn hàng giữ `voucher_code` dạng chuỗi để hóa đơn cũ không đổi khi bảng `vouchers` sửa.
- **Tồn kho giảm trong cùng transaction.** Nếu một dòng lỗi, toàn bộ đơn bị hủy, không có chuyện trừ kho mà không có đơn.
- **Kiểm tra quyền luôn ở máy chủ.** Ca sử dụng UC15 là bước bắt buộc của mọi ca sử dụng quản trị, không phụ thuộc việc ẩn nút trên giao diện.

## 4. Cách xuất ảnh để chèn báo cáo

1. Mở https://mermaid.live.
2. Dán từng khối ```mermaid``` ở mục 1 và mục 2.
3. Bấm **Actions** → **PNG**.
4. Lưu vào `docs/screenshots/` với tên `uml-use-case.png` và `uml-checkout.png`.
