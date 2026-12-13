# Báo cáo cập nhật chức năng khôi phục mật khẩu quản trị

**Ngày cập nhật:** 13/12/2026

## 1. Mục tiêu

Hoàn thiện chức năng quên mật khẩu dành cho quản trị viên. Thay vì sử dụng liên
kết đặt lại mật khẩu, hệ thống gửi mã xác minh gồm 6 chữ số đến email đã đăng ký.
Quản trị viên nhập mã để xác minh, sau đó tạo mật khẩu mới.

## 2. Luồng hoạt động

1. Quản trị viên nhập tên đăng nhập và email.
2. Hệ thống kiểm tra email có khớp với email của tài khoản quản trị trong bảng
   `admins` hay không.
3. Nếu thông tin hợp lệ, hệ thống tạo mã OTP 6 chữ số và gửi đến email đã đăng ký
   bằng SMTP.
4. Quản trị viên nhập mã trên trang xác minh. Mã được kiểm tra về tính hợp lệ,
   thời hạn và số lần thử.
5. Sau khi xác minh thành công, quản trị viên được chuyển đến bước tạo mật khẩu
   mới.

## 3. Quy tắc mã xác minh

- Mã gồm 6 chữ số và có hiệu lực trong 10 phút.
- Mỗi yêu cầu chỉ lưu mã đã băm trong cơ sở dữ liệu, không lưu mã OTP dạng rõ.
- Cho phép tối đa 5 lần nhập sai.
- Giới hạn gửi lại mã: mỗi phút một lần.
- Email nhận mã là email khớp với tài khoản quản trị trong `admins.email`.

## 4. Giao diện nhập mã

- Hiển thị một ô nhập mã duy nhất, thuận tiện cho cả bàn phím và thiết bị di động.
- Ô chỉ nhận chữ số và giới hạn tối đa 6 ký tự; hệ thống yêu cầu đủ 6 chữ số
  trước khi gửi xác minh.
- Có thể nhập hoặc dán toàn bộ mã OTP vào cùng một ô.
- Sau lần xác minh không thành công, trang hiển thị lại ô nhập trống để người
  dùng nhập mã mới.

## 5. Cơ sở dữ liệu

Bảng `admin_password_reset_codes` lưu thông tin phục vụ xác minh:

| Cột | Mục đích |
| --- | --- |
| `admin_id` | Tài khoản quản trị yêu cầu khôi phục |
| `code_hash` | Mã OTP đã băm |
| `expires_at` | Thời điểm mã hết hạn |
| `attempts` | Số lần nhập mã sai |
| `created_at` | Thời điểm tạo mã |
| `last_sent_at` | Thời điểm gửi mã gần nhất |

**Kết luận về thay đổi database:** không có bảng hiện hữu nào bị sửa, và không
có cột nào được thêm, xóa hoặc đổi trong cập nhật OTP/giao diện gần đây. Bảng
`admin_password_reset_codes` đã có trong `database.sql` và được dùng để lưu OTP.
Nếu bảng này đã tồn tại trên hosting thì không cần migration hay import lại
`database.sql`. Nếu chưa có, trang khôi phục sẽ thử tạo bảng bằng
`CREATE TABLE IF NOT EXISTS`; tài khoản kết nối database cần có quyền tạo bảng.

Bảng `admin_password_resets` vẫn còn trong schema để tương thích với luồng liên
kết cũ, nhưng không được dùng trong luồng OTP hiện tại.

## 6. Ngôn ngữ và bộ nhớ đệm

Các nhãn, thông báo và nội dung liên quan đến xác minh mã được bổ sung cho giao
diện tiếng Anh và tiếng Khmer trong tệp ngôn ngữ. Trang khôi phục thêm phiên bản
theo thời gian sửa đổi của tệp ngôn ngữ để trình duyệt nhận bản cập nhật mới khi
tệp được triển khai.

## 7. Tệp liên quan

- [`admin/forgot_password.php`](./admin/forgot_password.php): xử lý yêu cầu mã,
  gửi email, xác minh OTP, nhập mã và đặt mật khẩu mới.
- [`includes/language.js`](./includes/language.js): bản dịch các nội dung của
  chức năng khôi phục mật khẩu.
- [`database.sql`](./database.sql): định nghĩa bảng `admin_password_reset_codes`;
  không cần thay đổi schema cho cập nhật giao diện gần đây.
- [`README.md`](./README.md): tài liệu cài đặt chung, cấu hình SMTP và cơ sở dữ
  liệu của dự án.

## 8. Cấu hình và triển khai

Để gửi email trên hosting, cần cấu hình SMTP hợp lệ trong cấu hình riêng của máy
chủ hoặc biến môi trường theo hướng dẫn tại [`README.md`](./README.md). Với Gmail,
cần dùng App Password được tạo riêng; không lưu mật khẩu SMTP trong mã nguồn
công khai.

Các tệp cần tải lên hosting để cập nhật chức năng và bản dịch:

- `admin/forgot_password.php`
- `includes/language.js`

Sau khi tải lên, làm mới trang bằng `Ctrl + F5` để loại bỏ nội dung cũ trong bộ
nhớ đệm trình duyệt. Không cần tải `database.sql` lên để chạy lại nếu bảng OTP
đã tồn tại trong cơ sở dữ liệu hosting.

## 9. Kiểm thử

- Đã chạy kiểm tra cú pháp PHP cho `admin/forgot_password.php`; kết quả không có
  lỗi cú pháp.
- Chưa thực hiện kiểm thử gửi email SMTP trực tiếp trên hosting. Việc nhận được
  email còn phụ thuộc vào cấu hình SMTP, quyền gửi thư và nhật ký lỗi PHP của
  hosting.
