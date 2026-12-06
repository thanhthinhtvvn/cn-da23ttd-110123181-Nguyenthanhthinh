# Website quản lý Bảo tàng Văn hóa Dân tộc Khmer

Đề tài tập trung xây dựng website giới thiệu và quản lý hoạt động của Bảo tàng
Văn hóa Dân tộc Khmer tỉnh Vĩnh Long. Website cung cấp thông tin về bảo tàng,
hiện vật và sự kiện; hỗ trợ đăng ký tham quan, đánh giá trải nghiệm và quản lý
nội dung qua trang quản trị.

## Chức năng

### Dành cho khách tham quan

- Trang chủ có banner trình chiếu, nội dung giới thiệu, hiện vật nổi bật và
  hoạt động/sự kiện.
- Xem danh mục hiện vật; tìm kiếm, nhận gợi ý, lọc theo danh mục hoặc chữ cái
  A–Z, sắp xếp tên và mở chi tiết hiện vật.
- Xem thông tin sự kiện và nội dung chi tiết ngay trên trang.
- Đăng ký tham quan theo ngày/giờ, cung cấp thông tin đoàn và ghi chú.
- Gửi đánh giá, xếp hạng và trả lời khảo sát; có thể gửi dưới tên khách mà
  không cần tạo tài khoản.
- Chụp ảnh check-in bằng camera, ghép ảnh với khung có sẵn và tải/chia sẻ ảnh.
- Xem tham quan ảo 360° khi đã cấu hình ảnh panorama; nếu chưa có ảnh, trang
  có thể hiển thị bản đồ Google Maps.
- Chuyển đổi giao diện giữa tiếng Việt, tiếng Anh và tiếng Khmer; sử dụng
  chức năng thuyết minh bằng giọng đọc hoặc tệp âm thanh đã cấu hình.
- Khám phá ảnh giới thiệu và tham quan ảo 360° theo từng trang bằng thao tác
  vuốt ngang hoặc nút chuyển.

### Dành cho quản trị viên

- Đăng nhập, đổi mật khẩu, quản lý hồ sơ và khôi phục mật khẩu.
- Quản lý hiện vật, tình trạng bảo quản, hình ảnh, mã QR và nội dung sự kiện.
- Quản lý ảnh thư viện cho sự kiện; ảnh đại diện hiện có vẫn được giữ và ảnh
  bổ sung hiển thị trong carousel chi tiết sự kiện.
- Quản lý banner trang chủ, ảnh không gian bảo tàng, thuyết minh, ảnh panorama
  tham quan ảo 360° và thông tin chân trang ngay trên trang quản trị.
- Tải nhiều ảnh không gian bảo tàng cùng lúc; ảnh được hiển thị thành từng
  trang trong carousel ngang trên trang chủ.
- Xem, phân công và cập nhật trạng thái đăng ký tham quan.
- Quản lý đánh giá, câu trả lời khảo sát và câu hỏi khảo sát.
- Xem thống kê khách truy cập theo ngày và quản lý các nội dung trang web.

## Công nghệ

- **Máy chủ:** PHP 8.x, Apache hoặc máy chủ web tương thích.
- **Cơ sở dữ liệu:** MySQL/MariaDB, kết nối bằng tiện ích PHP `mysqli`.
- **Giao diện:** HTML5, CSS3 và JavaScript; Bootstrap 5.3.0, Font Awesome
  6.4.0 và Google Fonts được tải từ CDN.
- **Thư viện chức năng:** PHPMailer (gửi email), Pannellum 2.5.6 (tham quan
  panorama 360°), jsQR (đọc QR) và html2canvas (tạo ảnh).
- Không cần Node.js hoặc Composer để chạy các chức năng hiện có.
- PHP cần bật tối thiểu `mysqli`, `mbstring`, session và khả năng tải tệp.

Phiên bản từng được chạy thử tại máy phát triển: PHP 8.0.30 và MariaDB 10.4.32.
Hãy kiểm tra tương thích với phiên bản trên hosting trước khi triển khai.

## Cài đặt với XAMPP

1. Đặt dự án trong thư mục `htdocs`, ví dụ:
   `C:\xampp\htdocs\museum_khmer`.
2. Khởi động Apache và MySQL trong XAMPP.
3. Tạo một database trống, ví dụ `museum_khmer`, rồi import
   [`database.sql`](./database.sql) bằng phpMyAdmin. Tệp này tạo cấu trúc bảng
   và dữ liệu nội dung bảo tàng ban đầu; chỉ import vào database trống.
4. Cấu hình database bằng các biến môi trường:

   - `MUSEUM_DB_HOST`
   - `MUSEUM_DB_USER`
   - `MUSEUM_DB_PASS`
   - `MUSEUM_DB_NAME`

   Với XAMPP mặc định, thường dùng `localhost`, `root`, mật khẩu trống và tên
   database vừa tạo. Có thể đặt biến môi trường trong cấu hình Apache/VirtualHost.

   Hoặc tạo tệp cục bộ `config/db.local.php` (không đưa lên Git) trả về:

   ```php
   <?php
   return [
       'host' => 'localhost',
       'user' => 'root',
       'password' => '',
       'name' => 'museum_khmer',
   ];
   ```

5. Mở `http://localhost/museum_khmer/`.

Database mẫu **không tạo tài khoản quản trị**. Hãy tạo tài khoản riêng bằng
quy trình bảo mật của máy chủ và đặt mật khẩu bằng hàm băm `password_hash()`.
Không dùng hoặc công khai thông tin đăng nhập/mật khẩu quản trị trong mã nguồn.

### Cấu hình email (tùy chọn)

Để gửi thông báo đăng ký và hỗ trợ khôi phục mật khẩu quản trị, cấu hình trong
Apache/VirtualHost:

- `MUSEUM_MAIL_USERNAME`: tài khoản gửi thư.
- `MUSEUM_MAIL_PASSWORD`: mật khẩu xác thực SMTP.
- `MUSEUM_MAIL_ADMIN`: địa chỉ nhận thông báo.

Nếu chưa cấu hình SMTP, các chức năng chính vẫn chạy nhưng email không được
gửi. Có thể dùng `config/mail.local.php` cho cấu hình riêng tại máy; không chia
sẻ tệp này hoặc thông tin SMTP lên GitHub.

## Cơ sở dữ liệu

### Cách hoạt động

- [`database.sql`](./database.sql) là schema đầy đủ để cài mới và dữ liệu mẫu
  công khai. Tệp không chứa tài khoản quản trị, đánh giá cá nhân, đăng ký tham
  quan hay mã định danh khách truy cập.
- Ảnh chụp hosting hiện có 13 bảng. Ba bảng `admin_api_tokens`,
  `admin_api_login_attempts` và `api_public_rate_limits` có trong schema cài mới
  nhưng không có trong ảnh chụp; chúng chỉ cần khi triển khai các chức năng API
  tương ứng.
- `config/db.php` đọc cấu hình kết nối từ biến môi trường, có thể ghi đè bằng
  `config/db.local.php`, thiết lập charset `utf8mb4` và múi giờ `+07:00`.
- Khi kết nối, website có thể tự bổ sung một số bảng/cột cho tính năng khảo
  sát, thống kê truy cập, ảnh sự kiện và tương thích database cũ. Việc tự tạo
  bảng không tự bổ sung khóa ngoại vào bảng đã tồn tại; hãy sao lưu trước khi
  chạy migration nâng cấp.
- Ảnh/video được lưu thành tệp trong `images/` hoặc `uploads/`; database lưu
  đường dẫn hoặc URL tham chiếu đến các tệp này.
- Dữ liệu đánh giá, đăng ký, tài khoản và tệp do người dùng tải lên là dữ liệu
  vận hành riêng, không phải dữ liệu seed để chia sẻ.

### Các bảng chính

Danh sách dưới đây khớp với 13 bảng trong ảnh chụp phpMyAdmin:

| Bảng | Mục đích |
| --- | --- |
| `admins` | Tài khoản quản trị; mật khẩu được lưu dưới dạng hash. |
| `admin_password_reset_codes` | Mã xác minh khôi phục mật khẩu, thời hạn và số lần thử. |
| `admin_password_resets` | Token khôi phục mật khẩu đã băm và thời hạn sử dụng. |
| `artifacts` | Hiện vật, mô tả, ảnh và tình trạng bảo quản. |
| `events` | Sự kiện, mô tả, ảnh đại diện và thời gian diễn ra. |
| `event_images` | Ảnh bổ sung và thứ tự hiển thị trong từng sự kiện. |
| `media` | Banner và media khác; `table` phân loại loại nội dung, `url` lưu đường dẫn. |
| `site_settings` | Cài đặt dạng khóa–giá trị: giới thiệu, liên hệ, chân trang, thuyết minh, v.v. |
| `visit_registrations` | Đăng ký tham quan, lịch, quy mô đoàn và admin được phân công. |
| `reviews` | Đánh giá, xếp hạng, thông tin khách và các trường khảo sát cũ/tổng hợp. |
| `survey_questions` | Câu hỏi khảo sát và bốn lựa chọn trả lời. |
| `survey_answers` | Lựa chọn của khách cho từng câu hỏi trong một đánh giá. |
| `site_visitor_daily` | Số lượt xem theo ngày và mã khách đã băm; khóa chính gồm ngày và mã băm. |

Schema `database.sql` cho cài đặt mới có thêm ba bảng API nêu trên, tổng cộng 16
bảng. Nếu không triển khai API quản trị/mobile, ba bảng này không bắt buộc phải
có trên hosting.

### Quan hệ giữa các bảng

Sơ đồ phpMyAdmin trên hosting sau khi cập nhật xác nhận các quan hệ sau:

- `admin_password_reset_codes.admin_id` → `admins.id` (tối đa một bản ghi mã
  cho mỗi quản trị viên; xóa quản trị viên thì mã bị xóa theo).
- `admin_password_resets.admin_id` → `admins.id` (xóa quản trị viên thì token
  khôi phục bị xóa theo).
- `artifacts.admin_id` → `admins.id` và `events.admin_id` → `admins.id`
  (quản trị viên tạo nội dung; khi xóa quản trị viên, nội dung được giữ và
  `admin_id` chuyển thành `NULL`).
- `event_images.event_id` → `events.id` (xóa sự kiện thì các bản ghi ảnh thư
  viện của sự kiện đó cũng được xóa).
- `survey_answers.review_id` → `reviews.id`
  (`ON DELETE CASCADE`, `ON UPDATE CASCADE`): câu trả lời khảo sát thuộc về
  một đánh giá; xóa đánh giá thì các câu trả lời liên quan bị xóa.
- `survey_answers.question_id` → `survey_questions.id`
  (`ON DELETE CASCADE`, `ON UPDATE CASCADE`): xóa câu hỏi thì các câu trả lời
  cho câu hỏi đó bị xóa.
- `visit_registrations.assigned_admin_id` → `admins.id`
  (`ON DELETE SET NULL`, `ON UPDATE CASCADE`): xóa admin thì đăng ký tham quan
  vẫn được giữ, nhưng trường phân công được đặt thành `NULL`.

Ba quan hệ trên đã được thêm bằng migration và được xác nhận trên sơ đồ
phpMyAdmin sau khi chạy thành công. Trước khi thêm khóa ngoại, cả ba truy vấn
kiểm tra dữ liệu mồ côi đều trả về `0`.

`media.table` là nhãn phân loại nội dung, không phải khóa ngoại.
`site_settings` là bảng khóa–giá trị độc lập. `site_visitor_daily` dùng khóa
ghép `(visit_date, visitor_hash)` và không liên kết tới tài khoản khách.

### Cập nhật database hiện có

- Sao lưu và kiểm tra bản sao lưu trước khi chạy migration.
- Không import lại `database.sql` vào database đang sử dụng.
- [`database_migration_visit_registrations.sql`](./database_migration_visit_registrations.sql)
  cập nhật email tùy chọn và cờ thông báo trên database cũ.
- [`database_migration_remove_public_accounts.sql`](./database_migration_remove_public_accounts.sql)
  xóa các bảng tài khoản khách cũ; chỉ chạy khi đã xác nhận muốn loại bỏ chúng.
- [`database_migration_event_images.sql`](./database_migration_event_images.sql)
  tạo bảng ảnh thư viện cho sự kiện; trên database đang dùng, sao lưu trước khi
  chạy. Website cũng tự tạo bảng này khi kết nối nếu tài khoản database có quyền
  tạo bảng.
- [`database_migration_relationships.sql`](./database_migration_relationships.sql)
  bổ sung khóa ngoại cho câu trả lời khảo sát và admin được phân công. Migration
  này đã chạy thành công trên database hosting hiện tại; không chạy lại trên
  database đó. Khi nâng cấp một database khác, hãy sao lưu trước, chạy riêng ba
  truy vấn kiểm tra trong tệp và chỉ thêm khóa ngoại khi cả ba kết quả đều là
  `0` và các khóa tương ứng chưa tồn tại. Các câu `SELECT` không tự dừng những
  câu `ALTER TABLE` phía sau, vì vậy không chạy toàn bộ tệp trước khi kiểm tra.
- [`database_migration_mobile_api.sql`](./database_migration_mobile_api.sql)
  tạo ba bảng bảo vệ API; chỉ chạy nếu triển khai các chức năng API cần những
  bảng này.

Đọc chú thích trong từng tệp SQL và xác nhận đúng phiên bản database trước khi
chạy trên môi trường thật.

## Cấu trúc mã nguồn

- `index.php`: trang chủ, banner và các nội dung giới thiệu.
- `artifacts.php`, `artifact_detail.php`: danh mục và chi tiết hiện vật.
- `register.php`, `review.php`, `scan_artifact.php`: đăng ký, đánh giá và
  photobooth/check-in.
- `search_suggestions.php`: gợi ý tìm kiếm.
- `admin/`: trang quản trị, đăng nhập, quản lý nội dung, banner, cài đặt,
  đăng ký, khảo sát và thống kê.
- `includes/`: header/footer, xác thực, ngôn ngữ và các thành phần dùng chung.
- `config/`: kết nối database và cấu hình email; các tệp `*.local.php` chỉ dành
  cho môi trường cá nhân.
- `icons/`: biểu tượng website trên tab trình duyệt.
- `database.sql`: schema và dữ liệu bảo tàng dùng khi tạo database mới.
- `database_migration_*.sql`: cập nhật database cũ; xem chú thích từng tệp
  trước khi chạy.
- `images/`, `uploads/`: ảnh/video cần sao lưu cùng database khi di chuyển hệ thống.
- `phpmailer/`, `khung/`: thư viện và tài nguyên đi kèm.

## Lưu ý bảo mật và sao lưu

- Không commit `.env`, `config/db.local.php`, `config/mail.local.php`, mật khẩu,
  password hash, token hoặc dữ liệu cá nhân.
- Không đưa ảnh/video tải lên, hồ sơ đánh giá hoặc đăng ký của khách lên GitHub.
- Giữ quyền ghi của PHP trong `uploads/` ở mức cần thiết; sao lưu tệp media và
  database riêng biệt.
- Camera trên trình duyệt thường cần HTTPS (localhost được trình duyệt cho phép).
