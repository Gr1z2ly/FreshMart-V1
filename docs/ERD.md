# SƠ ĐỒ CƠ SỞ DỮ LIỆU (ERD) — FreshMart

Tài liệu này vẽ từ file `database.sql` thật của nhóm.
Cơ sở dữ liệu: `FreshMart` (trên Windows thành `freshmart`) · utf8mb4 · UTC+7.

## 1. Sơ đồ quan hệ

```mermaid
erDiagram
    taikhoan ||--o{ donhang : "đặt hàng"
    danhmuc  ||--o{ sanpham : "chứa"
    sanpham  ||--o{ chitietdonhang : "được mua trong"
    donhang  ||--|{ chitietdonhang : "gồm"
    vouchers ||..o{ donhang : "áp dụng (không có khóa ngoại)"

    taikhoan {
        int      id PK "AUTO_INCREMENT"
        varchar  phone UK "số điện thoại, NOT NULL"
        varchar  password_hash "bcrypt"
        varchar  full_name
        date     date_of_birth
        enum     gender "male, female"
        enum     role "customer, admin"
        varchar  referral_code "cho phép NULL"
        int      points "điểm tích lũy"
        timestamp created_at
    }

    danhmuc {
        int     id PK "AUTO_INCREMENT"
        varchar slug UK
        varchar name
        int     sort_order "thứ tự hiển thị"
    }

    sanpham {
        int     id PK "AUTO_INCREMENT"
        varchar slug UK
        int     category_id FK "→ danhmuc.id"
        varchar name
        varchar brand
        varchar unit "đơn vị bán"
        decimal price "VND, 12,0"
        decimal old_price "cho phép NULL"
        varchar badge "nhãn hiển thị"
        enum    badge_type "success, warning"
        text    image_url
        tinyint is_featured "0 hoặc 1"
        int     stock_qty
        timestamp created_at
    }

    vouchers {
        int     id PK "AUTO_INCREMENT"
        varchar code UK
        varchar title
        varchar description
        enum    discount_type "fixed, free_delivery, percent_category"
        decimal discount_value
        decimal min_subtotal "đơn tối thiểu"
        varchar target_category_slug "cho phép NULL"
        varchar icon_name
        enum    badge_style "primary, secondary, tertiary"
    }

    donhang {
        int     id PK "AUTO_INCREMENT"
        varchar order_code UK "mã đơn, ví dụ NM261213AB12CD"
        int     user_id FK "→ taikhoan.id, cho phép NULL"
        varchar customer_name
        varchar customer_phone
        varchar delivery_address
        varchar delivery_slot
        varchar voucher_code "mã giảm giá đã dùng, cho phép NULL"
        decimal subtotal
        decimal deal_savings
        decimal voucher_discount
        decimal delivery_fee
        decimal total_amount
        enum    status "confirmed, packing, delivering, completed, cancelled"
        timestamp created_at
    }

    chitietdonhang {
        int     id PK "AUTO_INCREMENT"
        int     order_id FK "→ donhang.id"
        int     product_id FK "→ sanpham.id"
        varchar product_name "lưu lại tên lúc mua"
        decimal unit_price "lưu lại giá lúc mua"
        int     quantity
        decimal line_total
    }
```

## 2. Khóa ngoại và quy tắc xóa

| Khóa ngoại | Từ bảng | Đến bảng | Khi xóa bản ghi cha | Khi sửa khóa chính |
|---|---|---|---|---|
| `fk_sanpham_danhmuc` | `sanpham.category_id` | `danhmuc.id` | `RESTRICT` — không xóa danh mục đang có sản phẩm | `CASCADE` |
| `fk_donhang_taikhoan` | `donhang.user_id` | `taikhoan.id` | `SET NULL` — đơn hàng vẫn còn, chỉ mất liên kết tài khoản | `CASCADE` |
| `fk_chitiet_donhang` | `chitietdonhang.order_id` | `donhang.id` | `CASCADE` — xóa đơn thì xóa luôn chi tiết | `CASCADE` |
| `fk_chitiet_sanpham` | `chitietdonhang.product_id` | `sanpham.id` | `RESTRICT` — không xóa sản phẩm đã có trong đơn | `CASCADE` |

## 3. Khóa duy nhất (UNIQUE)

| Bảng | Cột | Ý nghĩa |
|---|---|---|
| `taikhoan` | `phone` | Mỗi số điện thoại chỉ có một tài khoản |
| `danhmuc` | `slug` | Mỗi đường dẫn danh mục là duy nhất |
| `sanpham` | `slug` | Mỗi đường dẫn sản phẩm là duy nhất |
| `vouchers` | `code` | Mỗi mã giảm giá dùng một lần trong hệ thống |
| `donhang` | `order_code` | Mỗi mã đơn là duy nhất |

## 4. Quan hệ giữa các bảng

1. **`taikhoan` 1 — N `donhang`**: một tài khoản có nhiều đơn hàng. `user_id` cho phép NULL để đơn của khách không đăng nhập vẫn lưu được.
2. **`danhmuc` 1 — N `sanpham`**: một danh mục có nhiều sản phẩm. Mỗi sản phẩm thuộc đúng một danh mục.
3. **`donhang` 1 — N `chitietdonhang`**: một đơn có nhiều dòng sản phẩm. Đây là quan hệ bắt buộc, mỗi đơn phải có ít nhất một dòng.
4. **`sanpham` 1 — N `chitietdonhang`**: một sản phẩm xuất hiện trong nhiều dòng của nhiều đơn.
5. **`vouchers` — `donhang`**: liên kết bằng giá trị `voucher_code`, **không có khóa ngoại**. Lý do: đơn hàng phải giữ được mã giảm giá đã dùng kể cả khi bảng `vouchers` thay đổi.
6. **`chitietdonhang` lưu lại `product_name` và `unit_price`**: để hóa đơn cũ không đổi khi sản phẩm được sửa tên hoặc đổi giá sau này.

## 5. Ghi chú thiết kế

- **Tiền tệ:** `DECIMAL(12,0)` — đơn vị VND, không dùng số thực để tránh sai số làm tròn.
- **Giờ:** mọi bảng dùng `TIMESTAMP` với `CURRENT_TIMESTAMP`. Kết nối đặt `time_zone = '+07:00'`.
- **Mã hóa:** `utf8mb4` và `utf8mb4_unicode_ci` để lưu đúng tiếng Việt và emoji.
- **Tồn kho:** `sanpham.stock_qty` bị trừ khi đặt hàng, dùng `GREATEST(0, stock_qty - ?)` nên không xuống dưới 0.
- **Điểm thành viên:** `taikhoan.points` tăng 1 điểm cho mỗi 1.000₫ của đơn hàng.
- **Tên database:** file `database.sql` tạo `FreshMart`, nhưng MySQL trên Windows không phân biệt hoa thường nên trong máy XAMPP hiện là `freshmart`. Câu truy vấn trong mã không phụ thuộc tên này.

## 6. Cách xem sơ đồ

- **VS Code:** mở file này, bấm chuột phải → *Open Preview* (cần extension Markdown Preview Mermaid Support).
- **Trình duyệt:** mở https://mermaid.live, dán phần trong khối ```mermaid``` ở mục 1.
- **Xuất ảnh:** trong mermaid.live bấm *Actions* → *PNG* để lấy ảnh chèn vào báo cáo.
