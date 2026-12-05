# Website Bảo tàng Văn hóa Dân tộc Khmer

Website giới thiệu Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long và hỗ trợ
quản lý nội dung bảo tàng, hiện vật, sự kiện, đăng ký tham quan và đánh giá.

## Chức năng chính

### Khách tham quan

- Xem thông tin bảo tàng, hiện vật, sự kiện và bộ sưu tập.
- Tìm kiếm hiện vật, xem gợi ý, lọc danh mục và sắp xếp theo tên A–Z hoặc Z–A.
- Gửi đăng ký tham quan và đánh giá mà không cần tạo tài khoản khách.
- Dùng photobooth tạo dải ảnh 4 khung ngay trên thiết bị.
- Xem giao diện bằng tiếng Việt, tiếng Anh hoặc tiếng Khmer.

### Quản trị

- Đăng nhập khu vực quản trị tại `admin/login.php`.
- Quản lý hiện vật, sự kiện, hình ảnh, slide trang chủ và nội dung giới thiệu.
- Theo dõi đăng ký tham quan, đánh giá, câu trả lời khảo sát và lượt truy cập.
- Cấu hình thuyết minh, thông tin liên hệ và các nội dung trang web.

## Công nghệ và yêu cầu

- PHP 8.x, MySQL hoặc MariaDB.
- Apache hoặc máy chủ web hỗ trợ PHP.
- Bật các tiện ích PHP `mysqli`, `mbstring`, session và tải tệp.
- PHPMailer được cung cấp trong thư mục `phpmailer/`; không cần Composer hoặc
  Node.js để chạy website.

Phiên bản từng được chạy thử tại máy phát triển: PHP 8.0.30 và MariaDB 10.4.32.
Hãy kiểm tra tương thích với phiên bản PHP và MySQL/MariaDB của hosting trước
khi triển khai.

## Cài đặt trên XAMPP

1. Đặt hoặc clone thư mục dự án vào thư mục `htdocs`, ví dụ:
   `C:\xampp\htdocs\museum_khmer`.
2. Khởi động **Apache** và **MySQL** trong XAMPP.
3. Tạo một database trống, ví dụ `museum_khmer`, rồi import
   [`database.sql`](./database.sql) bằng phpMyAdmin. Tệp này tạo cấu trúc bảng
   và dữ liệu nội dung bảo tàng ban đầu; chỉ import vào database trống.
4. Cấu hình kết nối database bằng các biến môi trường:

   - `MUSEUM_DB_HOST`
   - `MUSEUM_DB_USER`
   - `MUSEUM_DB_PASS`
   - `MUSEUM_DB_NAME`

   Với XAMPP mặc định, thường dùng `localhost`, `root`, mật khẩu trống và tên
   database đã tạo. Có thể đặt các biến này trong cấu hình Apache/VirtualHost.

   Thay vào đó, có thể tự tạo `config/db.local.php` (tệp này được Git bỏ qua)
   để trả về cấu hình:

   ```php
   <?php
   return [
       'host' => 'localhost',
       'user' => 'root',
       'password' => '',
       'name' => 'museum_khmer',
   ];
   ```

5. Mở `http://localhost/museum_khmer/`. Nếu đặt dự án trong thư mục con khác,
   cập nhật đường dẫn URL tương ứng.

`database.sql` không tạo sẵn tài khoản quản trị. Hãy tạo hoặc cấp tài khoản
quản trị bằng quy trình an toàn của máy chủ; không chia sẻ mật khẩu mặc định
hoặc đưa thông tin đăng nhập vào GitHub.

## Cấu hình gửi email (tùy chọn)

Để gửi thông báo đăng ký và hỗ trợ khôi phục mật khẩu quản trị, cấu hình các
biến môi trường sau trong Apache/VirtualHost:

- `MUSEUM_MAIL_USERNAME`: tài khoản Gmail gửi thư.
- `MUSEUM_MAIL_PASSWORD`: mật khẩu ứng dụng Gmail.
- `MUSEUM_MAIL_ADMIN`: địa chỉ nhận thông báo của bảo tàng.

Nếu chưa cấu hình SMTP, website vẫn có thể chạy nhưng email thông báo sẽ không
được gửi. Không lưu mật khẩu thật trong mã nguồn. Các tệp cấu hình riêng như
`config/db.local.php` và `config/mail.local.php` không được đưa lên GitHub.

## Cập nhật database hiện có

- Sao lưu database trước khi chạy bất kỳ migration nào.
- Không import lại `database.sql` vào database đang sử dụng.
- [`database_migration_visit_registrations.sql`](./database_migration_visit_registrations.sql)
  dành cho một số database cũ cần cập nhật cấu trúc đăng ký tham quan và cờ
  thông báo.
- [`database_migration_remove_public_accounts.sql`](./database_migration_remove_public_accounts.sql)
  xóa các bảng tài khoản khách cũ. Đây là thao tác không thể tự khôi phục; chỉ
  chạy nếu thực sự muốn loại bỏ hệ thống tài khoản khách.

Đọc chú thích trong từng tệp SQL và xác nhận đúng phiên bản database trước khi
chạy. Không chạy migration trên môi trường thật nếu chưa có bản sao lưu đã
kiểm tra.

## Tệp tải lên

Database lưu đường dẫn đến ảnh và video; nội dung tệp được lưu riêng trong
`uploads/`. Khi chuyển website sang máy chủ khác, sao chép các tệp cần thiết
trong thư mục này và bảo đảm PHP có quyền đọc/ghi phù hợp. Hãy sao lưu media
riêng với database.
