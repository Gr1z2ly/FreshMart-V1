# Tệp CSV dùng để kiểm thử

Thư mục này chứa các tệp CSV để chạy mục **9.4** trong `TESTING.md`.
Đừng sửa các tệp này trong lúc kiểm thử. Nếu cần chạy lại, chép ra tệp khác.

| Tệp | Dùng cho mục | Kết quả mong đợi |
|---|---|---|
| `A-du-lieu-dung.csv` | 9.4-01, 9.4-08 | 3 dòng thành công, 0 dòng lỗi. Bảng sản phẩm có thêm `orange-ninh-thuan`, `beef-tenderloin`, `yogurt-vinamilk` |
| `B-du-lieu-sai.csv` | 9.4-02 | 2 dòng lỗi, 1 dòng thành công. Lỗi ghi rõ: `price phải > 0` ở dòng 2; `thiếu name` ở dòng 3. Dòng `nuoc-mam-nam-ngu` vẫn được thêm |
| `C-trung-slug.csv` | 9.4-03 | 1 dòng thành công, 2 dòng lỗi. Dòng 3 báo trùng `sua-tuoi-100` trong file; dòng 4 báo `spinach` đã có trong CSDL |
| `D-rong.csv` | 9.4-04 | Báo `File CSV đang trống.` |
| `E-thieu-cot.csv` | 9.4-05 | Báo `File CSV thiếu cột bắt buộc: brand, stock_qty` |

## Cách chạy

1. Đăng nhập bằng tài khoản admin `0909999999` / `password123`.
2. Vào **Quản lý SP**.
3. Chọn tệp, bấm **Tải lên & Nhập CSV**.
4. Đọc thông báo kết quả và so với bảng trên.
5. Chụp ảnh màn hình, lưu vào `docs/screenshots/` với tên như `9.4-01-a-dung.png`.

## Lưu ý

- Tệp A, B và C **thêm dữ liệu thật** vào bảng `sanpham`. Chạy lại lần hai sẽ bị báo trùng slug. Đó là hành vi đúng.
- Muốn chạy lại từ đầu: vào phpMyAdmin, xóa các sản phẩm vừa thêm, hoặc nhập lại `database.sql`.
- Cột `category_slug` chỉ nhận 4 giá trị: `produce`, `meat`, `dairy`, `pantry`.
- Tệp `D-rong.csv` là tệp rỗng 0 byte. Đừng mở rồi lưu lại, vì trình soạn thảo có thể thêm ký tự xuống dòng.
