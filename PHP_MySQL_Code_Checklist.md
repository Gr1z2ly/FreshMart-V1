# Checklist yêu cầu phát triển ứng dụng web PHP/MySQL

Tài liệu này chỉ trích các yêu cầu liên quan đến thiết kế, phát triển, kiểm thử
và bàn giao mã nguồn của dự án. Dùng làm prompt/checklist để AI
kiểm tra phần việc chịu trách nhiệm đã đạt các điều kiện của giảng viên hay chưa.

> **Cách dùng:** Yêu cầu AI kiểm tra từ mã nguồn và tệp thật trong dự án, không suy đoán từ phần mô tả.
> Nếu không có bằng chứng, ghi rõ "chưa kiểm tra được" và nêu tệp/dữ liệu cần bổ sung.

------------------------------------------------------------------------

## 1. Công nghệ và phạm vi hệ thống

-   [ ] Phát triển một ứng dụng web bằng **PHP và MySQL**
-   [ ] Đủ các chức năng chính theo chủ đề/bài toán nhóm được giao
-   [ ] Chỉ dùng dữ liệu kiểm thử giả định (không dùng dữ liệu cá nhân hoặc dữ liệu thật)
-   [ ] Cấu trúc mã nguồn dễ hiểu và dễ bảo trì
-   [ ] Có thể dùng MVC, RESTful API hoặc kỹ thuật bổ sung, nhưng **không bắt buộc**

## 2. Chức năng dữ liệu chính (CRUD)

Với ít nhất một loại dữ liệu chính, phải hỗ trợ:

-   [ ] Thêm dữ liệu (Create)
-   [ ] Hiển thị/xem dữ liệu (Read)
-   [ ] Sửa dữ liệu (Update)
-   [ ] Xóa dữ liệu (Delete)
-   [ ] Tìm kiếm và/hoặc lọc dữ liệu
-   [ ] Kiểm tra tính hợp lệ của dữ liệu trước khi lưu
-   [ ] Hiển thị thông báo thành công và lỗi
-   [ ] Có bước xác nhận trước khi xóa dữ liệu

## 3. Tài khoản người dùng và quyền

-   [ ] Có hệ thống đăng nhập (Login)
-   [ ] Có hệ thống đăng xuất (Logout)
-   [ ] Có người dùng với ít nhất **2 vai trò**
-   [ ] Kiểm tra quyền truy cập ở máy chủ tại mọi điểm cần thiết
-   [ ] Người dùng không có quyền phải không thể gọi URL, endpoint hoặc gửi request
    để thực hiện thao tác không được phép, kể cả khi không qua giao diện UI
-   [ ] Lưu mật khẩu bằng phương pháp băm an toàn, không lưu dạng văn bản thường
-   [ ] Quản lý session an toàn

## 4. Bảo mật mã nguồn

-   [ ] Dùng **Prepared Statements** cho các câu SQL
    nhận giá trị từ người dùng hoặc dữ liệu bên ngoài
-   [ ] Escape dữ liệu trước khi hiển thị lên trang web để phòng chống XSS
-   [ ] Dùng **CSRF Token** với các request làm thay đổi dữ liệu như thêm, sửa, xóa
-   [ ] Dùng băm mật khẩu phù hợp (ví dụ `password_hash()`
    và kiểm tra bằng `password_verify()` trong PHP)
-   [ ] Cấu hình session an toàn và hủy session khi đăng xuất
-   [ ] Luôn kiểm tra dữ liệu ở máy chủ, không chỉ dựa vào kiểm tra từ JavaScript hoặc HTML
    ở phía client
-   [ ] Không nhúng mật khẩu cơ sở dữ liệu, API key hoặc secret vào repository
-   [ ] Có tệp cấu hình mẫu không chứa dữ liệu bí mật, ví dụ `.env.example`
    hoặc tệp mẫu theo cấu trúc dự án

## 5. Ngày, giờ và AJAX

-   [ ] Quản lý ngày và giờ đúng và nhất quán
-   [ ] Xác định/quản lý timezone rõ ràng theo nhu cầu của hệ thống
-   [ ] Có tương tác **AJAX ở ít nhất 1 điểm**
-   [ ] AJAX phải xử lý cả trường hợp thành công và lỗi, và hiển thị cho người dùng hiểu được
-   [ ] Endpoint được gọi qua AJAX phải kiểm tra quyền và dữ liệu ở máy chủ giống như
    request thông thường

## 6. Nhập và xuất CSV

Ít nhất một loại dữ liệu chính phải hỗ trợ cả Import và Export:

-   [ ] Nhập dữ liệu từ tệp **CSV dạng UTF-8**
-   [ ] Xuất dữ liệu thành tệp **CSV dạng UTF-8**
-   [ ] Có tệp CSV mẫu để tải xuống hoặc tham chiếu
-   [ ] Kiểm tra định dạng và tính hợp lệ của từng dòng/từng cột trước khi nhập
-   [ ] Phát hiện dữ liệu sai định dạng hoặc không đạt kiểm tra hợp lệ
-   [ ] Phát hiện dữ liệu trùng theo quy tắc của hệ thống
-   [ ] Thông báo kết quả nhập, ví dụ số mục thành công và số mục lỗi
    kèm lý do dễ hiểu
-   [ ] Xác định quyền Import/Export và kiểm tra quyền ở máy chủ
-   [ ] Hỗ trợ ký tự UTF-8 mà không làm hỏng ký tự tiếng Việt hoặc ký tự đặc biệt

## 7. Cơ sở dữ liệu và mô hình hệ thống

-   [ ] Thiết kế cơ sở dữ liệu hỗ trợ các chức năng của hệ thống
-   [ ] Xác định bảng, cột, kiểu dữ liệu và Primary Key phù hợp
-   [ ] Xác định Foreign Key và quan hệ giữa các bảng theo nhu cầu
-   [ ] Xác định ràng buộc dữ liệu như `NOT NULL`, `UNIQUE`
    và giá trị mặc định phù hợp
-   [ ] Có tệp `database.sql` để tạo cơ sở dữ liệu
-   [ ] Có dữ liệu mẫu (seed/sample data) là dữ liệu giả định
-   [ ] Cập nhật/bàn giao sơ đồ cơ sở dữ liệu khớp với cấu trúc thật
-   [ ] Có UML liên quan đến hệ thống và cập nhật khớp với hoạt động thật

## 8. Giao diện người dùng liên quan đến chức năng

-   [ ] Trang web dùng được trên cả máy tính và điện thoại (Responsive)
-   [ ] Ô nhập liệu có nhãn rõ ràng
-   [ ] Hiển thị thông báo thành công, lỗi và kiểm tra hợp lệ phù hợp
-   [ ] Có xác nhận trước khi xóa
-   [ ] UI không phải là cơ chế kiểm soát quyền duy nhất, phải kiểm tra quyền lại ở máy chủ

## 9. Kiểm thử

Phải có kết quả kiểm thử và bằng chứng kiểm tra được, bao quát ít nhất:

### 9.1 Kiểm thử chức năng

-   [ ] Thêm được dữ liệu
-   [ ] Xem/hiển thị được dữ liệu
-   [ ] Sửa được dữ liệu
-   [ ] Xóa được dữ liệu
-   [ ] Tìm kiếm/lọc được dữ liệu
-   [ ] Đăng nhập và đăng xuất hoạt động được
-   [ ] AJAX hoạt động được

### 9.2 Kiểm thử dữ liệu

-   [ ] Dữ liệu hợp lệ
-   [ ] Dữ liệu sai định dạng/không hợp lệ
-   [ ] Dữ liệu trống hoặc thiếu trường bắt buộc
-   [ ] Dữ liệu trùng lặp
-   [ ] Dữ liệu ngày/giờ trong các trường hợp liên quan

### 9.3 Kiểm thử quyền và bảo mật

-   [ ] Kiểm thử mỗi vai trò chỉ thực hiện được các thao tác được phép
-   [ ] Kiểm thử truy cập trực tiếp URL/endpoint khi không có quyền
-   [ ] Kiểm thử Import/Export theo quyền của từng vai trò
-   [ ] Kiểm tra việc dùng Prepared Statements, output escaping và CSRF Token
-   [ ] Kiểm tra việc lưu mật khẩu và quản lý session

### 9.4 Kiểm thử CSV

-   [ ] Tệp CSV UTF-8 hợp lệ
-   [ ] Tệp có dữ liệu sai định dạng
-   [ ] Tệp có dữ liệu trùng lặp
-   [ ] Tệp trống hoặc thiếu cột bắt buộc
-   [ ] Kiểm tra tệp Export mở đọc được và ký tự không bị hỏng

## 10. Tệp và tài liệu kỹ thuật trong Repository

Repository nên có các mục sau:

-   [ ] Mã nguồn của hệ thống
-   [ ] `database.sql`
-   [ ] Dữ liệu mẫu là dữ liệu giả định
-   [ ] Tệp CSV mẫu
-   [ ] Tệp cấu hình mẫu không chứa secret
-   [ ] `README.md` mô tả cách cài đặt, cấu hình cơ sở dữ liệu và cách chạy hệ thống
-   [ ] `PHAN_CONG.md` nêu phân công việc của các thành viên
-   [ ] `DONG_GOP.md` nêu sản phẩm/sự đóng góp của các thành viên
-   [ ] Kết quả kiểm thử và bằng chứng kiểm thử
-   [ ] Tuyên bố nguồn tham khảo, việc dùng AI và cách kiểm tra tính đúng đắn của công việc

## 11. Chuẩn bị hệ thống cho Demo/Hosting

-   [ ] Hệ thống có thể cài đặt và chạy trên Hosting hỗ trợ PHP và MySQL
-   [ ] Sử dụng qua HTTPS
-   [ ] Có tài khoản dùng thử cho từng vai trò
-   [ ] Dùng dữ liệu giả định cho tài khoản và dữ liệu Demo
-   [ ] Không có mật khẩu hoặc dữ liệu bí mật trong mã nguồn, GitHub hoặc tệp tài liệu công khai
-   [ ] Kiểm tra rằng cấu hình trên Hosting
    không khiến hệ thống bỏ qua việc kiểm tra quyền hoặc các biện pháp bảo mật

------------------------------------------------------------------------

# Mẫu biểu để AI kiểm tra công việc của tôi

Sao chép đoạn này gửi cho AI kèm repository hoặc tệp mã nguồn của phần chịu trách nhiệm:

> Bạn là người kiểm tra mã nguồn cho dự án môn ứng dụng web PHP/MySQL.
> Hãy kiểm tra mã nguồn và tệp thật đối chiếu với Checklist trong tài liệu này.
>
> **Quy tắc kiểm tra** 1. Không kết luận đạt nếu chưa có bằng chứng từ mã nguồn hoặc kết quả kiểm thử. 2.
> Tách kết quả thành "đạt", "không đạt", "chưa kiểm tra được" và "không liên quan đến phần việc này". 3.
> Mỗi mục phải nêu tệp, vị trí mã nguồn hoặc bước kiểm thử làm bằng chứng. 4. Nếu phát hiện vấn đề,
> hãy giải thích rủi ro, tác động và hướng khắc phục rõ ràng. 5.
> Kiểm tra cả hoạt động bình thường và việc cố gắng gọi endpoint trực tiếp/gửi dữ liệu không hợp lệ. 6.
> Không tự tạo bằng chứng hoặc nói đã kiểm thử nếu chưa chạy kiểm thử thật.
>
> **Định dạng báo cáo** - Tóm tắt tổng quan: đạt bao nhiêu mục / không đạt bao nhiêu mục / chưa kiểm tra được bao nhiêu mục -
> Bảng kết quả kiểm tra: hạng mục \| yêu cầu \| trạng thái \| bằng chứng (tệp/dòng) \| vấn đề phát hiện
> \| cách sửa - Danh sách vấn đề quan trọng, sắp xếp theo mức rủi ro - Danh sách kiểm thử nên chạy thêm
> kèm các bước và kết quả mong đợi - Kết luận phần việc này đã sẵn sàng nộp hay chưa, và cần sửa gì trước khi nộp.
>
> Nếu chỉ kiểm tra phần việc của một thành viên, hãy tách rõ mục nào là trách nhiệm của phần này
> và mục nào phải kiểm tra cùng toàn bộ hệ thống nhóm. Đừng phán đoán yêu cầu cấp hệ thống từ một tệp lẻ.

------------------------------------------------------------------------

## Ghi chú

-   Tài liệu này là Checklist về mã nguồn và bàn giao kỹ thuật, không gồm tiêu chí điểm T/I,
    quy trình tự đánh giá/đánh giá bạn bè, việc làm báo cáo DOCX/PDF, slide, video,
    hoặc quy trình nộp bài LMS/Google Drive.
-   Các yêu cầu ghi "ít nhất một loại" hoặc "ít nhất một điểm"
    không cần lặp lại với mọi bảng/mọi trang, nhưng phải có bằng chứng làm đủ số tối thiểu.
-   Đạt Checklist không bảo đảm điểm số hoặc kết quả vấn đáp.
    Giảng viên vẫn xét chất lượng sản phẩm, bằng chứng, kiểm thử Demo
    và sự hiểu biết của từng thành viên.
