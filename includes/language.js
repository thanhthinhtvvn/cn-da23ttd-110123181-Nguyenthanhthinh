(function () {
    'use strict';

    const languageLabels = {
        vi: 'Tiếng Việt',
        en: 'English',
        km: 'ភាសាខ្មែរ'
    };

    const translations = {
        vi: {
            'Vinh Long Khmer Ethnic Culture Museum': 'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long',
            'About the Museum': 'Giới thiệu về bảo tàng',
            'History and Significance': 'Lịch sử hình thành và ý nghĩa'
        },
        en: {
            'Bảo tàng Văn hóa Dân tộc Khmer': 'Khmer Ethnic Culture Museum',
            'Bảo Tàng Văn Hóa Dân Tộc Khmer': 'Khmer Ethnic Culture Museum',
            'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long': 'Vinh Long Khmer Ethnic Culture Museum',
            'BẢO TÀNG VĂN HÓA DÂN TỘC KHMER': 'KHMER ETHNIC CULTURE MUSEUM',
            'TỈNH VĨNH LONG': 'VINH LONG PROVINCE',
            'Trang chủ': 'Home',
            'Giới thiệu': 'Introduction',
            'Giới thiệu về bảo tàng': 'About the Museum',
            'Lịch sử hình thành và ý nghĩa': 'History and Mission',
            'Lịch sử hình thành và sứ mệnh': 'History and Mission',
            'Sự kiện': 'Events',
            'Sự Kiện': 'Events',
            'Sự kiện nổi bật': 'Featured Events',
            'Xem theo:': 'View by:',
            'Video': 'Video',
            'Xem sự kiện theo ngày hoặc tháng': 'View events by day or month',
            'Điều hướng tháng sự kiện': 'Navigate event months',
            'Chọn ngày trong tháng': 'Choose a day of the month',
            'Chọn ngày': 'Choose a date',
            'Tất cả ngày': 'All dates',
            'Cả tháng': 'Whole month',
            'Chọn tháng': 'Choose month',
            'Chọn ngày sự kiện': 'Choose an event date',
            'Ngày trước': 'Previous day',
            'Ngày tiếp theo': 'Next day',
            'Tháng trước': 'Previous month',
            'Tháng tiếp theo': 'Next month',
            'Không có sự kiện trong tháng': 'No events this month',
            'T2': 'Mon',
            'T3': 'Tue',
            'T4': 'Wed',
            'T5': 'Thu',
            'T6': 'Fri',
            'T7': 'Sat',
            'CN': 'Sun',
            'Tất cả tháng': 'All months',
            'Tất cả năm': 'All years',
            'Tháng': 'Month',
            'Năm': 'Year',
            'Tháng 1': 'January',
            'Tháng 2': 'February',
            'Tháng 3': 'March',
            'Tháng 4': 'April',
            'Tháng 5': 'May',
            'Tháng 6': 'June',
            'Tháng 7': 'July',
            'Tháng 8': 'August',
            'Tháng 9': 'September',
            'Tháng 10': 'October',
            'Tháng 11': 'November',
            'Tháng 12': 'December',
            'Sự Kiện & Lễ Hội': 'Events & Festivals',
            'Sự kiện văn hóa đặc sắc tại Bảo tàng Văn hóa Dân tộc Khmer': 'Cultural events at the Khmer Ethnic Culture Museum',
            'Lễ Chôl Vôsa': 'Chôl Vôsa Ceremony',
            'Chôl Chnăm Thmây': 'Khmer New Year (Chôl Chnăm Thmây)',
            'Sen Đôn Ta': 'Sen Đôn Ta Festival',
            'Hiện vật': 'Artifacts',
            'Hiện Vật': 'Artifacts',
            'Hiện vật nổi bật': 'Featured Artifacts',
            'Bộ sưu tập hiện vật': 'Artifact Collection',
            'Khám phá những hiện vật tiêu biểu, lưu giữ dấu ấn đời sống, nghệ thuật và bản sắc văn hóa Khmer.': 'Explore remarkable artifacts that preserve traces of Khmer life, art, and cultural identity.',
            'Khám phá bộ sưu tập': 'Explore the collection',
            'Cần kiểm tra': 'Needs attention',
            'Sắp xếp:': 'Sort:',
            'Tham quan ảo 360°': '360° Virtual Tour',
            'Tham quan ảo': 'Virtual Tour',
            'Ảnh tư liệu': 'Reference Photo',
            'Chế độ hiển thị': 'Display mode',
            'Mở trên Google Maps': 'Open in Google Maps',
            'Đang chuyển trang...': 'Opening the next page...',
            'Kéo để xoay không gian; dùng điều khiển để khám phá bảo tàng.': 'Drag to look around; use the controls to explore the museum.',
            'Tham quan ảo 360 độ': '360-degree virtual tour',
            'Không thể tải trình tham quan 360°. Vui lòng tải lại trang.': 'The 360° tour could not be loaded. Please reload the page.',
            'Lượt truy cập website': 'Website Traffic',
            'Lượt xem trang trong 30 ngày gần nhất.': 'Page views in the last 30 days.',
            'Chưa có dữ liệu lượt truy cập.': 'No visitor data available.',
            'Tình trạng công trình bảo tàng': 'Museum Building Condition',
            'Tải ảnh panorama 360° dạng equirectangular, tỷ lệ ngang 2:1, để hiển thị trình xem tương tác ở đầu trang chủ.': 'Upload an equirectangular 360° panorama in a 2:1 aspect ratio for the interactive viewer at the top of the homepage.',
            'Chọn tệp ảnh panorama 360°': 'Choose a 360° panorama image',
            'Ảnh khu vực hư hỏng': 'Photo of damaged area',
            'Lưu tình trạng công trình': 'Save Building Condition',
            'Lưu tham quan 360°': 'Save 360° Tour',
            'Tình trạng hiện tại': 'Current condition',
            'Ghi chú / khu vực cần xử lý': 'Notes / area requiring attention',
            'ĐÀN CÒ BA DÂY': 'Three-string fiddle',
            'ĐÀN CÁN DÀI': 'Long-necked lute',
            'XUỒNG TRE': 'Bamboo boat',
            'GIỎ ĐỰNG CÁ': 'Fish basket',
            'LU ĐỰNG NƯỚC': 'Water jar',
            'BỘ SƯU TẬP HŨ GIA VỊ': 'Spice jar collection',
            'SA QUẠT NƯỚC': 'Water-drawing tool',
            'Đánh giá': 'Reviews',
            'Đánh giá nổi bật': 'Featured Reviews',
            'Đăng ký tham quan': 'Plan a Visit',
            'Hotline': 'Hotline',
            'Quét QR hiện vật': 'Scan Artifact QR',
            'Xem tất cả': 'View All',
            'Xem tất cả sự kiện': 'View All Events',
            'Xem chi tiết': 'View Details',
            'Phóng to ảnh': 'Enlarge Image',
            'Phóng to ảnh hiện vật': 'Enlarge Artifact Image',
            'Kéo ảnh để nghiêng góc nhìn thôi': 'Drag the photo to tilt the view',
            'Điều khiển kích thước ảnh': 'Image zoom controls',
            'Thu nhỏ ảnh': 'Zoom out',
            'Kích thước gốc': 'Reset image size',
            'Đóng': 'Close',
            'Quay lại': 'Back',
            'Quay lại danh sách': 'Back to List',
            'Quay lại trang chủ': 'Back to Home',
            'Quay về trang chủ': 'Back to Home',
            'Chia sẻ:': 'Share:',
            'Chia sẻ lên Facebook': 'Share on Facebook',
            'Chia sẻ lên TikTok': 'Share on TikTok',
            'Đăng nhập quản trị': 'Administrator Login',
            'Admin': 'Admin',
            'Viết đánh giá': 'Write a Review',
            'Ảnh trước': 'Previous Image',
            'Ảnh tiếp theo': 'Next Image',
            'Video sự kiện nổi bật': 'Featured Event Videos',
            'Video nổi bật của sự kiện': 'Featured event video',
            'Hình ảnh sự kiện nổi bật': 'Featured Event Images',
            'Trình duyệt của bạn không hỗ trợ phát video.': 'Your browser does not support video playback.',
            'Chưa có video. Bạn có thể thêm video trong phần quản lý nội dung.': 'No video is available. You can add one in content management.',
            'Chưa có video hợp lệ. Hãy tải video MP4, WEBM hoặc OGV trong phần quản lý nội dung.': 'No valid video is available. Upload an MP4, WEBM, or OGV video in content management.',
            'Chưa có sự kiện phù hợp được cập nhật ngày giờ. Một số sự kiện chưa có lịch nên chưa thể xếp vào trạng thái này.': 'No matching events have been scheduled. Some events have no date or time and cannot be assigned to this status yet.',
            'Chưa có sự kiện nào.': 'There are no events yet.',
            'Chưa có hiện vật nào.': 'There are no artifacts yet.',
            'Không có sự kiện vào ngày': 'No events on',
            'Không có sự kiện phù hợp vào ngày': 'No matching events on',
            'Không có sự kiện phù hợp với bộ lọc.': 'No events match this filter.',
            'Không tìm thấy hiện vật nào.': 'No artifacts found.',
            'Chưa cập nhật lịch': 'Schedule not yet available',
            'Chưa diễn ra': 'Not started',
            'Sắp diễn ra': 'Coming soon',
            'Đang diễn ra': 'Ongoing',
            'Đã diễn ra': 'Ended',
            'Ngày diễn ra': 'Event date',
            'Tình trạng': 'Condition',
            'Tình trạng bảo quản': 'Preservation condition',
            'Mô tả chi tiết': 'Detailed Description',
            'Nguồn gốc': 'Origin',
            'Thời kỳ': 'Period',
            'Bình thường': 'Normal',
            'Cần theo dõi': 'Needs monitoring',
            'Bị hư hỏng': 'Damaged',
            'Đang phục hồi': 'Under restoration',
            'Nguy cơ xuống cấp': 'At risk of deterioration',
            'Giờ mở cửa': 'Opening Hours',
            'Liên hệ': 'Contact',
            'Vị trí Google Maps': 'Google Maps Location',
            'Chỉnh sửa footer': 'Edit Footer',
            'Giới thiệu ngắn': 'Short Introduction',
            'Nội dung giới thiệu bảo tàng': 'Museum Introduction',
            'Thông tin giới thiệu': 'Introduction Information',
            'Dòng tên / nhãn nhỏ': 'Eyebrow / Small Label',
            'Tiêu đề giới thiệu': 'Introduction Title',
            'Nội dung giới thiệu ngắn': 'Short Introduction Text',
            'Ảnh giới thiệu': 'Introduction Image',
            'Chú thích ảnh': 'Image Caption',
            'Tiêu đề phần lịch sử': 'History Section Title',
            'Đoạn lịch sử thứ nhất': 'First History Paragraph',
            'Đoạn lịch sử thứ hai': 'Second History Paragraph',
            'Lưu thay đổi': 'Save Changes',
            'Tên bảo tàng': 'Museum Name',
            'Ngày mở cửa': 'Opening Days',
            'Liên kết Facebook': 'Facebook Link',
            'Liên kết YouTube': 'YouTube Link',
            'Quản trị': 'Administration',
            'Bảo tàng Khmer': 'Khmer Museum',
            'Quản trị bảo tàng': 'Museum Administration',
            'Quay lại quản trị': 'Back to Admin',
            'Quản lý': 'Manage',
            'Quản lý sự kiện': 'Manage Events',
            'Quản lý hiện vật': 'Manage Artifacts',
            'Quản lý đánh giá': 'Manage Reviews',
            'Quản lý câu hỏi khảo sát': 'Manage Survey Questions',
            'Quản lý đăng ký': 'Manage Registrations',
            'Quản lý đăng ký tham quan': 'Manage Visit Registrations',
            'Quản lý banner': 'Manage Banners',
            'Quản lý tất cả': 'Manage All',
            'Quản lý lượt truy cập': 'Visitor Analytics',
            'Thông tin truy cập': 'Website Traffic',
            'Lượt khách ước tính hôm nay': 'Estimated Visitors Today',
            'Tổng lượt khách theo ngày': 'Daily Visitors (Total)',
            'Tổng khách ước tính': 'Estimated Unique Visitors',
            'Lượt xem trang hôm nay': 'Page Views Today',
            'Tổng lượt xem trang': 'Total Page Views',
            'Lượt khách ước tính': 'Estimated Visitors',
            'Lượt xem trang': 'Page Views',
            'Ngày': 'Date',
            'Sự kiện nổi bật': 'Featured Events',
            'Đăng ký tham quan': 'Plan a Visit',
            'Đánh giá': 'Reviews',
            'Thêm sự kiện': 'Add Event',
            'Thêm hiện vật': 'Add Artifact',
            'Sửa': 'Edit',
            'Xóa': 'Delete',
            'Hotline bảo tàng:': 'Museum Hotline:',
            'Đổi số hotline': 'Change Hotline',
            'Chỉnh sửa giới thiệu': 'Edit Introduction',
            'Chỉnh sửa giới thiệu bảo tàng': 'Edit Museum Introduction',
            'Đăng nhập': 'Sign In',
            'Đăng nhập quản trị hệ thống': 'Administrator Sign In',
            'Tên đăng nhập': 'Username',
            'Mật khẩu': 'Password',
            'Mật khẩu hiện tại': 'Current Password',
            'Mật khẩu mới': 'New Password',
            'Xác nhận mật khẩu mới': 'Confirm New Password',
            'Xác nhận mật khẩu': 'Confirm Password',
            'Nhập tên đăng nhập': 'Enter username',
            'Nhập mật khẩu': 'Enter password',
            'Quên mật khẩu?': 'Forgot password?',
            'Quên mật khẩu': 'Forgot Password',
            'Khôi phục mật khẩu': 'Recover Password',
            'CỔNG QUẢN TRỊ BẢO TÀNG': 'MUSEUM ADMIN PORTAL',
            'Tài khoản': 'Account',
            'Hoàn tất': 'Complete',
            'Gửi mã xác minh': 'Send Verification Code',
            'Xác minh mã': 'Verify Code',
            'Nhập mã xác minh': 'Enter Verification Code',
            'Mã xác minh gồm 6 số': '6-digit verification code',
            'Nhập mã 6 số': 'Enter 6-digit code',
            'Nhập đúng 6 chữ số trong email.': 'Enter the 6-digit code from your email.',
            'Chữ số 1 của mã xác minh': 'Digit 1 of the verification code',
            'Chữ số 2 của mã xác minh': 'Digit 2 of the verification code',
            'Chữ số 3 của mã xác minh': 'Digit 3 of the verification code',
            'Chữ số 4 của mã xác minh': 'Digit 4 of the verification code',
            'Chữ số 5 của mã xác minh': 'Digit 5 of the verification code',
            'Chữ số 6 của mã xác minh': 'Digit 6 of the verification code',
            'Nếu tên đăng nhập và email khớp tài khoản quản trị, mã xác minh sẽ được gửi đến email đó.': 'If the username and email match an administrator account, a verification code will be sent to that email.',
            'Nhập tên đăng nhập và email hiện lưu trong hồ sơ quản trị. Nếu thông tin khớp, mã xác minh sẽ được gửi đến email đó.': 'Enter the username and email saved in the administrator profile. If they match, a verification code will be sent to that email.',
            'Nếu tên đăng nhập và email khớp, mã gồm 6 chữ số sẽ được gửi đến email đã đăng ký. Mã có hiệu lực trong 10 phút.': 'If the username and email match, a 6-digit code will be sent to the registered email. The code is valid for 10 minutes.',
            'Vui lòng nhập mã xác minh gồm 6 chữ số.': 'Enter the 6-digit verification code.',
            'Mã xác minh không hợp lệ hoặc đã hết hạn. Vui lòng gửi yêu cầu mới.': 'The verification code is invalid or expired. Please request a new code.',
            'Mã xác minh không hợp lệ, đã hết hạn hoặc hết lượt thử. Vui lòng gửi yêu cầu mới.': 'The verification code is invalid, expired, or has reached the attempt limit. Please request a new code.',
            'Mật khẩu đã được cập nhật. Bạn có thể đăng nhập bằng mật khẩu mới.': 'Your password has been updated. You can sign in with your new password.',
            'Quay lại nhập thông tin': 'Go back and edit your details',
            'Quay lại đăng nhập': 'Back to sign in',
            'Bạn quên mật khẩu?': 'Forgot your password?',
            'Bước 1 / 4': 'Step 1 / 4',
            'Bước 2 / 4': 'Step 2 / 4',
            'Bước 3 / 4': 'Step 3 / 4',
            'Bước 4 / 4': 'Step 4 / 4',
            'Đặt lại thành công': 'Password Reset Successful',
            'Đổi mật khẩu': 'Change Password',
            'Cập nhật mật khẩu': 'Update Password',
            'Đặt mật khẩu mới': 'Set New Password',
            'Đăng xuất': 'Sign Out',
            'Thông tin tài khoản': 'Account Information',
            'Tìm kiếm': 'Search',
            'Tiêu đề / nội dung': 'Title / Content',
            'Chọn video sự kiện': 'Choose Event Video',
            'Chọn tệp banner': 'Choose Banner File',
            'Chọn tệp ảnh': 'Choose Image File',
            'Danh sách': 'List',
            'Video chưa có tiêu đề': 'Untitled Video',
            'Banner chưa có tiêu đề': 'Untitled Banner',
            'Nội dung footer': 'Footer Content',
            'Chỉnh sửa thông tin hiển thị ở chân trang website.': 'Edit information shown in the website footer.',
            'Địa chỉ': 'Address',
            'Dòng bản quyền': 'Copyright Notice',
            'Họ và tên': 'Full Name',
            'Email quản trị': 'Administrator Email',
            'Lưu thông tin': 'Save Information',
            'Câu hỏi khảo sát': 'Survey Question',
            'Câu hỏi khảo sát / nội dung': 'Survey Question / Content',
            'Câu hỏi / nội dung': 'Question / Content',
            'Câu hỏi': 'Question',
            'Số sao': 'Rating',
            'Khu trưng bày có sạch sẽ và thoáng mát không?': 'Is the exhibition area clean and well ventilated?',
            'Rất hài lòng': 'Very satisfied',
            'Hài lòng': 'Satisfied',
            'Cần cải thiện': 'Needs improvement',
            'Không hài lòng': 'Dissatisfied',
            'Thái độ và sự hỗ trợ của nhân viên như thế nào?': "How would you rate the staff's attitude and support?",
            'Rất thân thiện': 'Very friendly',
            'Thân thiện': 'Friendly',
            'Trung bình': 'Average',
            'Bạn đánh giá trải nghiệm tham quan tổng thể thế nào?': 'How would you rate your overall visiting experience?',
            'Rất thú vị': 'Very enjoyable',
            'Thú vị': 'Enjoyable',
            'Thứ tự': 'Order',
            '4 đáp án': '4 Answers',
            'Đang hiển thị': 'Visible',
            'Đã tắt': 'Disabled',
            'Chưa có câu hỏi khảo sát nào.': 'No survey questions yet.',
            'Thêm câu hỏi': 'Add Question',
            'Lưu câu hỏi': 'Save Question',
            'Hủy sửa': 'Cancel Edit',
            'Bạn có chắc muốn xóa câu hỏi khảo sát này?': 'Are you sure you want to delete this survey question?',
            'Câu hỏi và đáp án được dịch để xem. Chuyển về Tiếng Việt để chỉnh sửa và lưu nội dung gốc.': 'Questions and answers are translated for viewing. Switch to Vietnamese to edit and save the original content.',
            'Ví dụ: Bạn đánh giá không gian trưng bày thế nào?': 'Example: How would you rate the exhibition space?',
            'Thứ tự hiển thị': 'Display Order',
            'Cho phép hiển thị câu hỏi này': 'Show this question',
            'Đáp án A': 'Answer A',
            'Đáp án B': 'Answer B',
            'Đáp án C': 'Answer C',
            'Đáp án D': 'Answer D',
            'Tên sự kiện': 'Event Name',
            'Ngày giờ bắt đầu': 'Start Date and Time',
            'Ngày giờ kết thúc': 'End Date and Time',
            'Tên hiện vật': 'Artifact Name',
            'Tình trạng hiện vật': 'Artifact Condition',
            'Ghi chú tình trạng': 'Condition Notes',
            'Mô tả': 'Description',
            'Ảnh': 'Image',
            'Giờ': 'Hour',
            'Phút': 'Minute',
            'Tìm đăng ký': 'Search Registrations',
            'Tìm theo tên, email hoặc số điện thoại': 'Search by name, email, or phone number',
            'Nhập ghi chú': 'Enter a note',
            'Số lượng người': 'Number of Visitors',
            'Tỉnh/Thành phố': 'Province/City',
            'Giờ tham quan': 'Visit Time',
            '-- Chọn giờ --': '-- Select a time --',
            '-- Chọn tỉnh --': '-- Select a province --',
            'Yêu cầu đặc biệt...': 'Special requests...',
            'Đăng ký tham quan thành công': 'Visit Registration Successful',
            'Có đăng ký tham quan mới!': 'New Visit Registration',
            'Thông tin đăng ký': 'Registration Information',
            'Gửi đăng ký tham quan': 'Submit Visit Registration',
            'Tạo tài khoản mới': 'Create a New Account',
            'Đăng ký thành công': 'Registration Successful',
            'Mã xác nhận gồm 6 chữ số': '6-digit verification code',
            'Xác nhận và tạo tài khoản': 'Verify and Create Account',
            'Gửi lại mã xác nhận': 'Resend Verification Code',
            'Tối thiểu 6 ký tự': 'At least 6 characters',
            'Gửi mã xác nhận qua email': 'Send Verification Code by Email',
            'Đăng nhập tài khoản': 'Sign In to Your Account',
            'Quét mã QR hiện vật': 'Scan Artifact QR Code',
            'Bắt đầu quét': 'Start Scanning',
            'Đóng thông tin, quét tiếp': 'Close details and scan again',
            'Dừng quét': 'Stop Scanning',
            'Đang chuẩn bị camera...': 'Preparing the camera...',
            'Đang mở camera...': 'Opening the camera...',
            'Đang tải thông tin hiện vật...': 'Loading artifact information...',
            'Đã hiển thị thông tin hiện vật. Đóng thông tin để quét tiếp.': 'Artifact information is displayed. Close it to scan again.',
            'Không thể tải thông tin hiện vật. Hãy thử quét lại.': 'Could not load artifact information. Please scan again.',
            'Hướng camera vào mã QR của hiện vật...': 'Point the camera at the artifact QR code...',
            'Trình duyệt này chưa hỗ trợ quét QR bằng camera.': 'This browser does not support QR scanning with the camera.',
            'Không thể mở camera. Hãy dùng kết nối HTTPS và cho phép quyền camera.': 'Could not open the camera. Use HTTPS and allow camera access.',
            'Không thể mở camera. Hãy cho phép quyền truy cập camera và sử dụng HTTPS.': 'Could not open the camera. Allow camera access and use HTTPS.',
            'Mã QR này không dẫn đến hiện vật của bảo tàng.': 'This QR code does not point to a museum artifact.',
            'Không thể đọc mã QR. Hãy giữ mã trong khung hình và thử lại.': 'Could not read the QR code. Keep it in the frame and try again.',
            'Đã dừng quét mã QR.': 'QR scanning stopped.',
            'Nhấn nút bên dưới để bắt đầu quét.': 'Press the button below to start scanning.',
            'Chỉ đường đến bảo tàng': 'Directions to the Museum',
            'Cho phép sử dụng vị trí của bạn?': 'Allow access to your location?',
            'Vị trí chỉ được dùng tạm thời để tạo chỉ đường. Bảo tàng không lưu vị trí của bạn; Google Maps chỉ nhận vị trí khi bạn chọn mở chỉ đường.': 'Your location is used temporarily to create directions. The museum does not store it; Google Maps receives it only if you choose to open directions.',
            'Đang xác định vị trí của bạn...': 'Getting your location...',
            'Đã sẵn sàng tạo chỉ đường. Vị trí chưa được gửi đi cho đến khi bạn mở Google Maps.': 'Directions are ready. Your location is not shared until you open Google Maps.',
            'Bạn chưa cho phép truy cập vị trí. Bạn vẫn có thể xem bản đồ bảo tàng ở cuối trang.': 'You have not allowed location access. You can still view the museum map at the bottom of the page.',
            'Không thể xác định vị trí. Hãy kiểm tra quyền vị trí và thử lại.': 'Could not get your location. Check location permissions and try again.',
            'Trình duyệt không hỗ trợ xác định vị trí.': 'This browser does not support location access.',
            'Để sau': 'Not now',
            'Cho phép sử dụng vị trí': 'Allow location access',
            'Mở chỉ đường đến bảo tàng': 'Open directions to the Museum',
            'Gửi đánh giá của bạn': 'Share Your Review',
            'Ý kiến thêm': 'Additional Comments',
            '(không bắt buộc)': '(optional)',
            'Chia sẻ ý kiến thêm (nếu có)...': 'Share any additional comments...',
            'Ảnh/ảnh chụp camera': 'Image / Camera Photo',
            'Mở camera': 'Open Camera',
            'Chụp ảnh': 'Take Photo',
            'Chạm vào ô muốn chụp, nhấn Chụp ảnh để mở camera. Cần đủ 4 ảnh để tạo dải photobooth.': 'Tap a photo slot, then select Take Photo to open the camera. Four photos are required to create your photobooth strip.',
            'Ảnh photobooth 1': 'Photobooth photo 1',
            'Ảnh photobooth 2': 'Photobooth photo 2',
            'Ảnh photobooth 3': 'Photobooth photo 3',
            'Ảnh photobooth 4': 'Photobooth photo 4',
            'Dải photobooth check-in gồm bốn ảnh': 'Check-in photobooth strip with four photos',
            'Chọn ảnh (tối đa 4)': 'Choose Photos (up to 4)',
            'Dải photobooth của bạn': 'Your Photobooth Strip',
            'Tải ảnh về': 'Download Photo',
            'Chia sẻ': 'Share',
            'Sửa 1 ảnh': 'Replace a Photo',
            'Làm lại 4 ảnh': 'Retake All 4 Photos',
            'Ô ảnh cần sửa': 'Photo Slot to Replace',
            'Ảnh thay thế': 'Replacement Photo',
            'Chọn khung ảnh': 'Choose a Photo Frame',
            'Chọn mẫu photobooth cho dải ảnh gồm 4 khoảnh khắc.': 'Choose a photobooth design for your four-photo strip.',
            'Múa Chằn': 'Chằn Dance',
            'Nghệ thuật Âm nhạc': 'Khmer Music',
            'Đua Ghe Ngo': 'Ghe Ngo Boat Race',
            'Múa Rom Vong': 'Rom Vong Dance',
            'Mã xác nhận': 'Verification Code',
            'Mã xác minh': 'Verification Code',
            'Email đã đăng ký': 'Registered Email',
            'Nhập email quản trị': 'Enter administrator email',
            'Nhập email trong hồ sơ quản trị': 'Enter the email in the administrator profile',
            'Mã xác minh không đúng. Vui lòng kiểm tra email và thử lại.': 'The verification code is incorrect. Check your email and try again.',
            'Chọn mật khẩu mới có ít nhất 6 ký tự cho tài khoản quản trị.': 'Choose a new password of at least 6 characters for the administrator account.',
            'Đặt lại thành công!': 'Password Reset Successful!',
            'Đăng nhập ngay': 'Sign In Now',
            'Quản lý thông tin truy cập': 'Manage Website Traffic',
            'Giọng đọc có sẵn trên thiết bị': 'Use device speech',
            'Tệp ghi âm do quản trị tải lên': 'Use an audio recording uploaded by an administrator',
            'Phương thức thuyết minh': 'Narration Method',
            'Bản ghi thuyết minh': 'Narration Recording',
            'Tệp thuyết minh': 'Narration File',
            'Ảnh đầu trang & thuyết minh': 'Homepage Image & Narration',
            'Chỉnh sửa ảnh đầu trang và thuyết minh': 'Edit Homepage Image & Narration',
            'Ảnh và thuyết minh bảo tàng': 'Museum Image & Narration',
            'Cập nhật ảnh giới thiệu và bản ghi thuyết minh. Trang chủ sẽ phát bản ghi tương ứng với ngôn ngữ khách đang chọn.': 'Update the introduction image and narration recordings. The homepage will play the recording that matches the visitor\'s selected language.',
            'Đã cập nhật ảnh và thuyết minh đầu trang.': 'Homepage image and narration updated.',
            'Ảnh giới thiệu bảo tàng': 'Museum Introduction Image',
            'Ảnh đầu trang': 'Homepage Image',
            'Chỉ chấp nhận JPG, PNG, GIF hoặc WEBP, tối đa 5 MB. Để trống để giữ ảnh hiện tại.': 'Only JPG, PNG, GIF, or WEBP up to 5 MB. Leave empty to keep the current image.',
            'Hình thức thuyết minh': 'Narration Mode',
            'Giọng đọc tự động theo ngôn ngữ trang': 'Automatic speech in the selected page language',
            'Tệp ghi âm riêng theo từng ngôn ngữ': 'Separate audio recordings for each language',
            'Khi chọn tệp ghi âm, trang chủ phát bản ghi theo ngôn ngữ khách chọn; nếu chưa có bản ghi, trang sẽ dùng giọng đọc tự động.': 'When audio recordings are selected, the homepage plays the recording for the visitor\'s chosen language; if none exists, it uses automatic speech.',
            'MP3, M4A, WAV hoặc OGG, tối đa 20 MB. Để trống để giữ bản ghi hiện tại.': 'MP3, M4A, WAV, or OGG, up to 20 MB. Leave empty to keep the current recording.',
            'Chưa có bản ghi cho ngôn ngữ này.': 'No recording for this language yet.',
            'Tiêu đề trang chủ': 'Homepage Title',
            'Đồng ý': 'Confirm',
            'Bạn có chắc muốn xóa sự kiện này?': 'Are you sure you want to delete this event?',
            'Bạn có chắc muốn xóa hiện vật này?': 'Are you sure you want to delete this artifact?',
            'Bạn có chắc muốn xóa banner này?': 'Are you sure you want to delete this banner?',
            'Bạn có chắc muốn xóa mục này?': 'Are you sure you want to delete this item?',
            'Bạn có chắc muốn xóa đăng ký tham quan này?': 'Are you sure you want to delete this visit registration?',
            'Tìm kiếm hiện vật': 'Search Artifacts',
            'Tìm theo tên, nguồn gốc...': 'Search by name, origin...',
            'Lọc': 'Filter',
            'Tất cả': 'All',
            'Tất cả sự kiện': 'All Events',
            'Sự kiện sắp diễn ra': 'Upcoming Events',
            'Sự kiện đang diễn ra': 'Ongoing Events',
            'Sự kiện đã qua': 'Past Events',
            'Lọc sự kiện theo lịch': 'Filter events by schedule',
            'Chọn tệp': 'Choose File',
            'Chưa chọn tệp nào': 'No file selected',
            'Chỉnh sửa': 'Edit',
            'Chỉnh sửa video sự kiện': 'Edit Event Video',
            'Thêm sự kiện mới': 'Add New Event',
            'Thêm hiện vật mới': 'Add New Artifact',
            'Để trống nếu muốn giữ ảnh hiện tại.': 'Leave empty to keep the current image.',
            '(để trống nếu giữ ảnh hiện tại)': '(leave blank to keep the current image)',
            'Ảnh hiện tại:': 'Current image:',
            'Cắt ảnh theo khung 16:10': 'Crop image to a 16:10 frame',
            'Đã cắt ảnh': 'Image cropped',
            'Hủy': 'Cancel',
            'JPG, PNG, GIF hoặc WEBP, tối đa 5 MB.': 'JPG, PNG, GIF, or WEBP; maximum 5 MB.',
            'JPG, PNG, GIF hoặc WEBP; dung lượng tối đa 5 MB.': 'JPG, PNG, GIF, or WEBP; maximum 5 MB.',
            'JPG, PNG, GIF hoặc WEBP; tối đa 5 MB.': 'JPG, PNG, GIF, or WEBP; maximum 5 MB.',
            'Chưa có banner sự kiện. Thêm banner bằng biểu mẫu bên cạnh.': 'There are no event banners yet. Add one using the form beside this list.',
            'Tên và mô tả được dịch để xem. Chuyển về Tiếng Việt để chỉnh sửa và lưu nội dung gốc.': 'Names and descriptions are translated for viewing. Switch to Vietnamese to edit and save the original content.',
            'Chọn ngôn ngữ': 'Select language',
            'Tiếng Việt': 'Vietnamese',
            'English': 'English',
            'ភាសាខ្មែរ': 'Khmer',
            'Nghe thuyết minh': 'Listen to narration',
            'Dừng thuyết minh': 'Stop narration',
            'Chưa có bản ghi âm cho ngôn ngữ này; đang dùng giọng đọc trên thiết bị.': 'No recording is available for this language; using device speech.',
            'Không thể phát bản ghi âm. Đang thử giọng đọc trên thiết bị.': 'Could not play the recording. Trying device speech.',
            'Trình duyệt này không hỗ trợ phát giọng đọc.': 'Speech is not supported by this browser.',
            'Không thể phát giọng đọc.': 'Unable to play narration.',
            'Chưa có banner trang chủ': 'No homepage banner yet',
            'Thêm banner': 'Add Banner',
            'Đăng ký tham quan': 'Plan a Visit',
            'Tên khách tham quan': 'Visitor Name',
            'Email': 'Email',
            'Số điện thoại': 'Phone Number',
            'Số người': 'Number of Visitors',
            'Ngày tham quan': 'Visit Date',
            'Ghi chú': 'Notes',
            'Gửi đăng ký': 'Submit Registration',
            'Gửi đánh giá': 'Submit Review',
            'Nội dung đánh giá': 'Review',
            'Cảm ơn bạn đã gửi đánh giá.': 'Thank you for your review.',
            'Cảm ơn bạn đã gửi đánh giá!': 'Thank you for sharing your review!',
            'Ý kiến của bạn đã được ghi nhận. Cảm ơn bạn đã dành thời gian chia sẻ trải nghiệm.': 'Your feedback has been recorded. Thank you for taking the time to share your experience.',
            'Tiếp tục đánh giá': 'Continue Review',
            'Không thể tải khảo sát lúc này.': 'The survey could not be loaded right now.',
            'Không thể tải thống kê đánh giá lúc này.': 'Review statistics could not be loaded right now.',
            'Không thể tải danh sách đánh giá lúc này.': 'The review list could not be loaded right now.',
            'Không tìm thấy hiện vật.': 'Artifact not found.',
            'Không có kết quả phù hợp.': 'No matching results.',
            'Không có gợi ý phù hợp.': 'No matching suggestions.',
            'Không thể tải gợi ý. Bạn vẫn có thể nhấn Tìm kiếm.': 'Suggestions could not be loaded. You can still press Search.',
            'Đang tải...': 'Loading...',
            'Đã cập nhật': 'Updated',
            'Ngày gửi': 'Submitted Date',
            'Không có email': 'No email',
            'Không có': 'None',
            'Không có ý kiến thêm.': 'No additional comments.',
            'Chưa có nội dung.': 'No content yet.',
            'Khảo sát:': 'Survey:',
            'Ảnh đánh giá': 'Review image',
            'Chọn xóa để gỡ một đánh giá khỏi website. Thao tác này không thể hoàn tác.': 'Choose Delete to remove a review from the website. This action cannot be undone.',
            'Bạn có chắc muốn xóa đánh giá này?': 'Are you sure you want to delete this review?',
            'Thao tác': 'Actions',
            'Trạng thái': 'Status',
            'Phân công': 'Assignment',
            'Lịch': 'Schedule',
            'Chất liệu': 'Material',
            'Niên đại': 'Period',
            'Danh mục': 'Category',
            'Tất cả danh mục': 'All Categories',
            '-- Tất cả danh mục --': '-- All Categories --',
            'hiện vật': 'artifacts',
            'Sắp xếp hiện vật': 'Sort artifacts',
            'Mới nhất': 'Newest',
            'A đến Z': 'A to Z',
            'Z đến A': 'Z to A',
            'Không thể đọc kết quả tìm hiện vật từ CSDL.': 'Could not read artifact search results from the database.',
            'Không thể tìm hiện vật trong CSDL lúc này.': 'Artifacts cannot be searched in the database right now.',
            'Không thể tải danh sách hiện vật từ CSDL lúc này.': 'The artifact list cannot be loaded from the database right now.',
            'Thông tin hiện vật': 'Artifact Information',
            'Danh sách hiện vật': 'Artifact List',
            'Danh sách sự kiện': 'Event List',
            'Đăng ký': 'Registrations',
            'Tìm kiếm sự kiện': 'Search Events',
            'Tìm kiếm sự kiện...': 'Search events...',
            'Tìm kiếm hiện vật...': 'Search artifacts...',
            'Xóa tìm kiếm': 'Clear search',
            'Không tìm thấy kết quả.': 'No results found.',
            'Không thể tìm dữ liệu lúc này.': 'Unable to search data right now.',
            'Không thể tải dữ liệu lúc này.': 'Unable to load data right now.',
            'Vui lòng cung cấp thông tin để chúng tôi chuẩn bị đón tiếp.': 'Please provide your details so we can prepare for your visit.',
            'Banner trang chủ': 'Homepage Banner',
            'Banner sự kiện': 'Event Banner',
            'Tải ảnh lên': 'Upload Image',
            'Tải tệp lên': 'Upload File',
            'Thêm mới': 'Add New',
            'Lưu': 'Save',
            'Cập nhật': 'Update',
            'Hình ảnh': 'Image',
            'Chọn danh mục': 'Choose a Category',
            'Chọn tình trạng': 'Choose Condition',
            'Ngày tham quan không được là ngày trong quá khứ.': 'The visit date cannot be in the past.',
            'Vui lòng điền đầy đủ các trường bắt buộc (*).': 'Please complete all required fields (*).',
            'Vui lòng nhập đầy đủ thông tin.': 'Please enter all required information.',
            'Không thể lưu đăng ký tham quan. Vui lòng thử lại.': 'Could not save the visit registration. Please try again.',
            'Chưa có sự kiện nào.': 'There are no events yet.',
            'Chưa có hiện vật nào.': 'There are no artifacts yet.',
            'Chưa có dữ liệu.': 'No data available.',
            'Không có dữ liệu truy cập.': 'No traffic data is available.',
            'Số liệu ước tính dựa trên cookie ẩn danh của trình duyệt; website không lưu tên, email hoặc địa chỉ IP.': 'Estimates use an anonymous browser cookie. The website does not store names, email addresses, or IP addresses.',
            'Khoảng 30 ngày gần nhất': 'Last 30 days',
            'Bảo tàng được hình thành với mong muốn gìn giữ, nghiên cứu và giới thiệu di sản văn hóa Khmer Nam Bộ, để những giá trị truyền thống được trân trọng và tiếp nối qua các thế hệ.': 'The museum was founded to preserve, study, and share the cultural heritage of Southern Khmer communities so that these traditions may be valued and passed on to future generations.',
            'Thông qua các hiện vật và không gian trưng bày, khách tham quan có dịp tìm hiểu về đời sống, phong tục, tín ngưỡng, nghệ thuật và sự sáng tạo của cộng đồng Khmer. Bảo tàng cũng là điểm gặp gỡ giữa di sản với công chúng, góp phần lan tỏa tình yêu và ý thức gìn giữ bản sắc văn hóa dân tộc.': 'Through its artifacts and exhibitions, visitors can learn about Khmer life, customs, beliefs, arts, and creativity. The museum connects heritage with the public and encourages appreciation and preservation of cultural identity.',
            'Lịch sử hình thành và ý nghĩa': 'History and Significance',
            'Lịch sử hình thành và sứ mệnh': 'History and Mission',
            'Hotline bảo tàng': 'Museum Hotline',
            'Điều hướng nhanh trong quản trị': 'Quick admin navigation',
            'Xem': 'View',
            'Mở menu': 'Open menu',
            'Banner trước': 'Previous banner',
            'Banner tiếp theo': 'Next banner',
            'Tìm hiện vật nổi bật': 'Search Featured Artifacts',
            'Tìm hiện vật...': 'Search artifacts...',
            'Tìm trong CSDL hiện vật...': 'Search the artifact database...',
            'Lọc theo danh mục': 'Filter by category',
            'Danh sách được cập nhật trực tiếp từ CSDL.': 'The list is updated directly from the database.',
            'Danh sách được cập nhật trực tiếp từ CSDL hiện tại.': 'This list is updated directly from the current database.',
            'Bộ sưu tập bảo tàng': 'Museum Collection',
            'Bảo tàng Văn hóa Khmer': 'Khmer Cultural Museum',
            'Bạn đang tìm hiện vật nào?': 'What are you looking for?',
            'Tên hiển thị': 'Display Name',
            'Tên hiển thị (không bắt buộc)': 'Display Name (optional)',
            'Nhận xét từ khách tham quan': 'Visitor Reviews',
            'Chưa có đánh giá nào. Hãy là người đầu tiên!': 'No reviews yet. Be the first!',
            'Cảm ơn bạn đã hoàn thành khảo sát và gửi đánh giá!': 'Thank you for completing the survey and sharing your review!',
            'Bạn đã sẵn sàng cho chuyến tham quan?': 'Ready to plan your visit?',
            'Điền thông tin để bảo tàng chuẩn bị đón tiếp bạn.': 'Share a few details so the museum can prepare for your visit.',
            'Mã đăng ký của bạn': 'Your Registration Code',
            'Khi quét mã sẽ hiện thông tin đăng ký. Chỉ chia sẻ mã này với nhân viên bảo tàng.': 'Scanning this code shows your registration details. Share it only with museum staff.',
            'Tải ảnh đăng ký': 'Download Registration Image',
            'Thêm vào lịch': 'Add to Calendar',
            'Về trang chủ': 'Back to Home',
            'Lưu vào lịch?': 'Add to calendar?',
            'Không': 'No',
            'Có, thêm vào lịch': 'Yes, add to calendar',
            'Số điện thoại gồm đúng 10 chữ số': 'Enter exactly 10 digits for the phone number',
            'Tối đa 50 người': 'Maximum 50 visitors',
            'Vui lòng kiểm tra lại số điện thoại.': 'Please check the phone number.',
            'Số lượng khách phải từ 1 đến 50 người.': 'The group size must be between 1 and 50 visitors.',
            'Vui lòng chọn ngày tham quan hợp lệ.': 'Please choose a valid visit date.',
            'Vui lòng chọn khung giờ tham quan hợp lệ.': 'Please choose a valid visit time.',
            'Thông tin này đã đăng ký khung giờ đó. Vui lòng chọn lịch khác.': 'This phone number already has a booking for that time. Please choose another time.',
            'Không thể kiểm tra lịch đăng ký lúc này. Vui lòng thử lại.': 'Could not check the visit schedule. Please try again.',
            'Không thể chuẩn bị lưu đăng ký tham quan.': 'Could not prepare the visit registration. Please try again.',
            'Tên hiển thị tối đa 100 ký tự.': 'Display names can be up to 100 characters.',
            'Vui lòng nhập email hợp lệ để gửi đánh giá.': 'Please enter a valid email address to submit your review.',
            'Vui lòng chọn số sao đánh giá.': 'Please select a star rating.',
            'Vui lòng hoàn thành đầy đủ khảo sát.': 'Please complete all survey questions.',
            'Ảnh không hợp lệ hoặc lớn hơn 5 MB.': 'The image is invalid or larger than 5 MB.',
            'Chỉ chấp nhận ảnh JPG, PNG, GIF hoặc WEBP.': 'Only JPG, PNG, GIF, or WEBP images are accepted.',
            'Không thể lưu ảnh đánh giá.': 'Could not save the review image.',
            'Không thể lưu đánh giá. Vui lòng thử lại.': 'Could not save the review. Please try again.',
            'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long tựa như một cuốn sử thi sống động, gìn giữ trọn vẹn tinh hoa của đồng bào Khmer Nam Bộ. Nơi đây cất giữ cả một bầu trời ký ức từ tiếng nhạc ngũ âm ngân vang, cho đến những trang kinh cổ khắc trên lá buông nhuốm màu thời gian. Không chỉ là nhịp cầu kết nối quá khứ với hiện tại, bảo tàng còn là niềm tự hào sâu sắc, nơi bồi đắp tình yêu quê hương và lan tỏa nét đẹp văn hóa độc đáo.': 'The Vinh Long Khmer Ethnic Culture Museum is a living chronicle that preserves the heritage of Southern Khmer communities. It holds a world of memories, from the resonant sounds of the five-tone orchestra to ancient scriptures inscribed on palm leaves. Connecting past and present, the museum is a source of pride that nurtures love for our homeland and shares a distinctive culture.',
            'Vĩnh Long là một trong những địa phương có đông đảo đồng bào dân tộc Khmer sinh sống nhất tại khu vực Đồng bằng sông Cửu Long với những ngôi chùa Nam tông mang kiến trúc độc đáo và một kho tàng di sản văn hóa phi vật thể vô cùng phong phú. Để bảo tồn, gìn giữ và phát huy những giá trị truyền thống tốt đẹp đó, Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long đã được thành lập. Nằm tọa lạc trong danh thắng Ao Bà Om, bảo tàng gây ấn tượng mạnh mẽ với du khách ngay từ cái nhìn đầu tiên nhờ lối kiến trúc hài hòa truyền thống của đồng bào Khmer. Nơi đây không chỉ là điểm tham quan du lịch, văn hóa mà còn là trung tâm nghiên cứu, giáo dục truyền thống lịch sử, giúp các thế hệ hôm nay và mai sau thêm tự hào về bản sắc văn hóa của dân tộc mình.': 'Vinh Long is home to one of the largest Khmer communities in the Mekong Delta, with distinctive Theravada Buddhist temples and a rich intangible cultural heritage. The Vinh Long Khmer Ethnic Culture Museum was established to preserve and promote these traditions. Located in the Ao Ba Om scenic area, the museum welcomes visitors with architecture inspired by Khmer traditions. It is both a cultural destination and a center for research and history education, helping present and future generations take pride in their heritage.',
            'Được khởi công và khánh thành vào ngày 26 tháng 8 năm 1995 từ tâm huyết bảo tồn di sản của Đảng bộ, chính quyền và đồng bào Khmer. Bảo tàng Văn hóa Dân tộc Khmer đã trải qua một hành trình phát triển đầy ý nghĩa, từ những ngày đầu sưu tầm các hiện vật sinh hoạt, trang phục, nhạc cụ hay tư liệu chữ viết cổ trên lá buông, bảo tàng nay đã khoác lên mình một diện mạo khang trang nhưng vẫn gìn giữ trọn vẹn giá trị truyền thống. Trải qua thời gian, nơi đây không chỉ đón tiếp hàng triệu lượt khách tham quan và đóng góp lớn cho du lịch văn hóa, mà còn đóng vai trò là nhịp cầu thắt chặt khối đoàn kết các dân tộc Kinh - Khmer - Hoa.': 'Built and opened on August 26, 1995, the museum reflects the commitment of local leaders and the Khmer community to preserving their heritage. From its earliest collections of household objects, clothing, musical instruments, and ancient palm-leaf writings, it has grown into a welcoming museum that safeguards traditional values. It has welcomed millions of visitors, supported cultural tourism, and helped strengthen solidarity among the Kinh, Khmer, and Hoa communities.',
            'Bảo tàng được hình thành với mong muốn gìn giữ, nghiên cứu và giới thiệu di sản văn hóa Khmer Nam Bộ, để những giá trị truyền thống được trân trọng và tiếp nối qua các thế hệ.': 'The museum was founded to preserve, study, and share the cultural heritage of Southern Khmer communities so that these traditions may be valued and passed on to future generations.',
            'Thông qua các hiện vật và không gian trưng bày, khách tham quan có dịp tìm hiểu về đời sống, phong tục, tín ngưỡng, nghệ thuật và sự sáng tạo của cộng đồng Khmer. Bảo tàng cũng là điểm gặp gỡ giữa di sản với công chúng, góp phần lan tỏa tình yêu và ý thức gìn giữ bản sắc văn hóa dân tộc.': 'Through its artifacts and exhibitions, visitors can learn about Khmer life, customs, beliefs, arts, and creativity. The museum connects heritage with the public and encourages appreciation and preservation of cultural identity.'
        },
        km: {
            'Vinh Long Khmer Ethnic Culture Museum': 'សារមន្ទីរវប្បធម៌ជនជាតិខ្មែរខេត្តវិញឡុង',
            'About the Museum': 'ណែនាំអំពីសារមន្ទីរ',
            'History and Significance': 'ប្រវត្តិ និងអត្ថន័យ',
            'Bảo tàng Văn hóa Dân tộc Khmer': 'សារមន្ទីរវប្បធម៌ជនជាតិខ្មែរ',
            'Bảo Tàng Văn Hóa Dân Tộc Khmer': 'សារមន្ទីរវប្បធម៌ជនជាតិខ្មែរ',
            'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long': 'សារមន្ទីរវប្បធម៌ជនជាតិខ្មែរខេត្តវិញឡុង',
            'BẢO TÀNG VĂN HÓA DÂN TỘC KHMER': 'សារមន្ទីរវប្បធម៌ជនជាតិខ្មែរ',
            'TỈNH VĨNH LONG': 'ខេត្តវិញឡុង',
            'Trang chủ': 'ទំព័រដើម',
            'Giới thiệu': 'ការណែនាំ',
            'Giới thiệu về bảo tàng': 'ណែនាំអំពីសារមន្ទីរ',
            'Lịch sử hình thành và ý nghĩa': 'ប្រវត្តិ និងអត្ថន័យ',
            'Lịch sử hình thành và sứ mệnh': 'ប្រវត្តិ និងបេសកកម្ម',
            'Hotline bảo tàng': 'ទូរស័ព្ទទំនាក់ទំនងសារមន្ទីរ',
            'Điều hướng nhanh trong quản trị': 'ការរុករករហ័សសម្រាប់អ្នកគ្រប់គ្រង',
            'Xem': 'មើល',
            'Mở menu': 'បើកម៉ឺនុយ',
            'Banner trước': 'បដាមុន',
            'Banner tiếp theo': 'បដាបន្ទាប់',
            'Tìm hiện vật nổi bật': 'ស្វែងរកវត្ថុតាំងពិព័រណ៍សំខាន់ៗ',
            'Tìm hiện vật...': 'ស្វែងរកវត្ថុតាំងពិព័រណ៍...',
            'Tìm trong CSDL hiện vật...': 'ស្វែងរកក្នុងមូលដ្ឋានទិន្នន័យវត្ថុតាំង...',
            'Lọc theo danh mục': 'ត្រងតាមប្រភេទ',
            'Danh sách được cập nhật trực tiếp từ CSDL.': 'បញ្ជីនេះត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយផ្ទាល់ពីមូលដ្ឋានទិន្នន័យ។',
            'Danh sách được cập nhật trực tiếp từ CSDL hiện tại.': 'បញ្ជីនេះត្រូវបានធ្វើបច្ចុប្បន្នភាពដោយផ្ទាល់ពីមូលដ្ឋានទិន្នន័យបច្ចុប្បន្ន។',
            'Bộ sưu tập bảo tàng': 'បណ្តុំវត្ថុតាំងសារមន្ទីរ',
            'Bảo tàng Văn hóa Khmer': 'សារមន្ទីរវប្បធម៌ខ្មែរ',
            'Bạn đang tìm hiện vật nào?': 'តើអ្នកកំពុងស្វែងរកវត្ថុតាំងណា?',
            'Tên hiển thị': 'ឈ្មោះបង្ហាញ',
            'Tên hiển thị (không bắt buộc)': 'ឈ្មោះបង្ហាញ (មិនចាំបាច់)',
            'Nhận xét từ khách tham quan': 'មតិយោបល់ពីអ្នកទស្សនា',
            'Chưa có đánh giá nào. Hãy là người đầu tiên!': 'មិនទាន់មានមតិយោបល់ទេ។ សូមក្លាយជាមនុស្សដំបូង!',
            'Cảm ơn bạn đã hoàn thành khảo sát và gửi đánh giá!': 'សូមអរគុណដែលបានបំពេញការស្ទង់មតិ និងផ្ញើមតិយោបល់របស់អ្នក!',
            'Cảm ơn bạn đã gửi đánh giá!': 'សូមអរគុណដែលបានផ្ញើមតិយោបល់របស់អ្នក!',
            'Ý kiến của bạn đã được ghi nhận. Cảm ơn bạn đã dành thời gian chia sẻ trải nghiệm.': 'មតិរបស់អ្នកត្រូវបានកត់ត្រា។ សូមអរគុណដែលបានចំណាយពេលចែករំលែកបទពិសោធន៍របស់អ្នក។',
            'Tiếp tục đánh giá': 'បន្តការវាយតម្លៃ',
            'Không thể tải khảo sát lúc này.': 'មិនអាចផ្ទុកការស្ទង់មតិបានទេនៅពេលនេះ។',
            'Không thể tải thống kê đánh giá lúc này.': 'មិនអាចផ្ទុកស្ថិតិមតិយោបល់បានទេនៅពេលនេះ។',
            'Không thể tải danh sách đánh giá lúc này.': 'មិនអាចផ្ទុកបញ្ជីមតិយោបល់បានទេនៅពេលនេះ។',
            'Bạn đã sẵn sàng cho chuyến tham quan?': 'តើអ្នកត្រៀមខ្លួនសម្រាប់ដំណើរទស្សនាហើយឬនៅ?',
            'Điền thông tin để bảo tàng chuẩn bị đón tiếp bạn.': 'សូមបំពេញព័ត៌មាន ដើម្បីឱ្យសារមន្ទីររៀបចំទទួលអ្នក។',
            'Mã đăng ký của bạn': 'លេខកូដចុះឈ្មោះរបស់អ្នក',
            'Khi quét mã sẽ hiện thông tin đăng ký. Chỉ chia sẻ mã này với nhân viên bảo tàng.': 'ការស្កេនកូដនេះនឹងបង្ហាញព័ត៌មានចុះឈ្មោះ។ សូមចែករំលែកជាមួយបុគ្គលិកសារមន្ទីរប៉ុណ្ណោះ។',
            'Tải ảnh đăng ký': 'ទាញយករូបភាពចុះឈ្មោះ',
            'Thêm vào lịch': 'បន្ថែមទៅប្រតិទិន',
            'Về trang chủ': 'ត្រឡប់ទៅទំព័រដើម',
            'Lưu vào lịch?': 'បន្ថែមទៅប្រតិទិនឬ?',
            'Không': 'ទេ',
            'Có, thêm vào lịch': 'បាទ/ចាស បន្ថែមទៅប្រតិទិន',
            'Số điện thoại gồm đúng 10 chữ số': 'លេខទូរស័ព្ទត្រូវមាន ១០ ខ្ទង់',
            'Tối đa 50 người': 'អតិបរមា ៥០ នាក់',
            'Vui lòng kiểm tra lại số điện thoại.': 'សូមពិនិត្យលេខទូរស័ព្ទម្តងទៀត។',
            'Số lượng khách phải từ 1 đến 50 người.': 'ចំនួនអ្នកទស្សនាត្រូវមានពី ១ ដល់ ៥០ នាក់។',
            'Vui lòng chọn ngày tham quan hợp lệ.': 'សូមជ្រើសរើសថ្ងៃទស្សនាដែលត្រឹមត្រូវ។',
            'Vui lòng chọn khung giờ tham quan hợp lệ.': 'សូមជ្រើសរើសម៉ោងទស្សនាដែលត្រឹមត្រូវ។',
            'Thông tin này đã đăng ký khung giờ đó. Vui lòng chọn lịch khác.': 'លេខទូរស័ព្ទនេះបានចុះឈ្មោះសម្រាប់ម៉ោងនោះរួចហើយ។ សូមជ្រើសរើសម៉ោងផ្សេង។',
            'Không thể kiểm tra lịch đăng ký lúc này. Vui lòng thử lại.': 'មិនអាចពិនិត្យកាលវិភាគចុះឈ្មោះបានទេ។ សូមព្យាយាមម្តងទៀត។',
            'Không thể chuẩn bị lưu đăng ký tham quan.': 'មិនអាចរៀបចំរក្សាទុកការចុះឈ្មោះទស្សនាបានទេ។',
            'Tên hiển thị tối đa 100 ký tự.': 'ឈ្មោះបង្ហាញអាចមានប្រវែងរហូតដល់ ១០០ តួអក្សរ។',
            'Vui lòng nhập email hợp lệ để gửi đánh giá.': 'សូមបញ្ចូលអាសយដ្ឋានអ៊ីមែលត្រឹមត្រូវ ដើម្បីផ្ញើមតិយោបល់។',
            'Vui lòng chọn số sao đánh giá.': 'សូមជ្រើសរើសចំនួនផ្កាយសម្រាប់ការវាយតម្លៃ។',
            'Vui lòng hoàn thành đầy đủ khảo sát.': 'សូមបំពេញសំណួរស្ទង់មតិទាំងអស់។',
            'Ảnh không hợp lệ hoặc lớn hơn 5 MB.': 'រូបភាពមិនត្រឹមត្រូវ ឬមានទំហំលើស ៥ MB។',
            'Chỉ chấp nhận ảnh JPG, PNG, GIF hoặc WEBP.': 'ទទួលយកតែរូបភាព JPG, PNG, GIF ឬ WEBP ប៉ុណ្ណោះ។',
            'Không thể lưu ảnh đánh giá.': 'មិនអាចរក្សាទុករូបភាពមតិយោបល់បានទេ។',
            'Không thể lưu đánh giá. Vui lòng thử lại.': 'មិនអាចរក្សាទុកមតិយោបល់បានទេ។ សូមព្យាយាមម្តងទៀត។',
            'Sự kiện': 'ព្រឹត្តិការណ៍',
            'Sự Kiện': 'ព្រឹត្តិការណ៍',
            'Sự kiện nổi bật': 'ព្រឹត្តិការណ៍សំខាន់ៗ',
            'Xem sự kiện theo ngày hoặc tháng': 'មើលព្រឹត្តិការណ៍តាមថ្ងៃ ឬខែ',
            'Điều hướng tháng sự kiện': 'រុករកខែព្រឹត្តិការណ៍',
            'Chọn ngày trong tháng': 'ជ្រើសរើសថ្ងៃក្នុងខែ',
            'Tất cả ngày': 'គ្រប់ថ្ងៃ',
            'Cả tháng': 'ពេញមួយខែ',
            'Chọn tháng': 'ជ្រើសរើសខែ',
            'Chọn ngày': 'ជ្រើសរើសកាលបរិច្ឆេទ',
            'Chọn ngày sự kiện': 'ជ្រើសរើសថ្ងៃព្រឹត្តិការណ៍',
            'Ngày trước': 'ថ្ងៃមុន',
            'Ngày tiếp theo': 'ថ្ងៃបន្ទាប់',
            'Video': 'វីដេអូ',
            'Tháng trước': 'ខែមុន',
            'Tháng tiếp theo': 'ខែបន្ទាប់',
            'Không có sự kiện trong tháng': 'មិនមានព្រឹត្តិការណ៍ក្នុងខែនេះទេ',
            'T2': 'ចន្ទ',
            'T3': 'អង្គារ',
            'T4': 'ពុធ',
            'T5': 'ព្រហស្បតិ៍',
            'T6': 'សុក្រ',
            'T7': 'សៅរ៍',
            'CN': 'អាទិត្យ',
            'Chưa có video. Bạn có thể thêm video trong phần quản lý nội dung.': 'មិនទាន់មានវីដេអូទេ។ អ្នកអាចបន្ថែមវីដេអូនៅក្នុងផ្នែកគ្រប់គ្រងមាតិកា។',
            'Chưa có video hợp lệ. Hãy tải video MP4, WEBM hoặc OGV trong phần quản lý nội dung.': 'មិនទាន់មានវីដេអូត្រឹមត្រូវទេ។ សូមបង្ហោះវីដេអូ MP4, WEBM ឬ OGV នៅក្នុងផ្នែកគ្រប់គ្រងមាតិកា។',
            'Chưa có sự kiện phù hợp được cập nhật ngày giờ. Một số sự kiện chưa có lịch nên chưa thể xếp vào trạng thái này.': 'មិនទាន់មានព្រឹត្តិការណ៍ដែលបានកំណត់ថ្ងៃ និងម៉ោងត្រូវគ្នាទេ។ ព្រឹត្តិការណ៍ខ្លះមិនទាន់មានកាលវិភាគ ដូច្នេះមិនអាចចាត់ថ្នាក់បាននៅឡើយទេ។',
            'Xem theo:': 'មើលតាម៖',
            'Tất cả tháng': 'គ្រប់ខែ',
            'Tất cả năm': 'គ្រប់ឆ្នាំ',
            'Tháng': 'ខែ',
            'Năm': 'ឆ្នាំ',
            'Tháng 1': 'ខែមករា',
            'Tháng 2': 'ខែកុម្ភៈ',
            'Tháng 3': 'ខែមីនា',
            'Tháng 4': 'ខែមេសា',
            'Tháng 5': 'ខែឧសភា',
            'Tháng 6': 'ខែមិថុនា',
            'Tháng 7': 'ខែកក្កដា',
            'Tháng 8': 'ខែសីហា',
            'Tháng 9': 'ខែកញ្ញា',
            'Tháng 10': 'ខែតុលា',
            'Tháng 11': 'ខែវិច្ឆិកា',
            'Tháng 12': 'ខែធ្នូ',
            'Sự Kiện & Lễ Hội': 'ព្រឹត្តិការណ៍ និងពិធីបុណ្យ',
            'Sự kiện văn hóa đặc sắc tại Bảo tàng Văn hóa Dân tộc Khmer': 'ព្រឹត្តិការណ៍វប្បធម៌នៅសារមន្ទីរវប្បធម៌ជនជាតិខ្មែរ',
            'Lễ Chôl Vôsa': 'ពិធីបុណ្យចូលវស្សា (ចុលវស្សា)',
            'Chôl Chnăm Thmây': 'បុណ្យចូលឆ្នាំថ្មីខ្មែរ',
            'Sen Đôn Ta': 'បុណ្យសែនដូនតា',
            'Hiện vật': 'វត្ថុតាំងពិព័រណ៍',
            'Hiện Vật': 'វត្ថុតាំងពិព័រណ៍',
            'Hiện vật nổi bật': 'វត្ថុតាំងពិព័រណ៍សំខាន់ៗ',
            'Bộ sưu tập hiện vật': 'បណ្តុំវត្ថុតាំងពិព័រណ៍',
            'Khám phá những hiện vật tiêu biểu, lưu giữ dấu ấn đời sống, nghệ thuật và bản sắc văn hóa Khmer.': 'ស្វែងយល់ពីវត្ថុតាំងពិព័រណ៍សំខាន់ៗ ដែលរក្សាទុកស្នាមដាននៃជីវិត សិល្បៈ និងអត្តសញ្ញាណវប្បធម៌ខ្មែរ។',
            'Khám phá bộ sưu tập': 'ស្វែងយល់ពីបណ្តុំវត្ថុតាំងពិព័រណ៍',
            'Cần kiểm tra': 'ត្រូវការត្រួតពិនិត្យ',
            'Sắp xếp:': 'តម្រៀប៖',
            'Tham quan ảo 360°': 'ទស្សនាសារមន្ទីរនិម្មិត ៣៦០°',
            'Tham quan ảo': 'ទស្សនានិម្មិត',
            'Ảnh tư liệu': 'រូបថតឯកសារយោង',
            'Chế độ hiển thị': 'របៀបបង្ហាញ',
            'Mở trên Google Maps': 'បើកក្នុង Google Maps',
            'Đang chuyển trang...': 'កំពុងបើកទំព័របន្ទាប់...',
            'Kéo để xoay không gian; dùng điều khiển để khám phá bảo tàng.': 'អូសដើម្បីមើលជុំវិញ ហើយប្រើប៊ូតុងបញ្ជាដើម្បីស្វែងយល់ពីសារមន្ទីរ។',
            'Tham quan ảo 360 độ': 'ទស្សនាសារមន្ទីរនិម្មិត ៣៦០ ដឺក្រេ',
            'Không thể tải trình tham quan 360°. Vui lòng tải lại trang.': 'មិនអាចផ្ទុកការទស្សនា ៣៦០° បានទេ។ សូមផ្ទុកទំព័រឡើងវិញ។',
            'Lượt truy cập website': 'ចំនួនចូលមើលគេហទំព័រ',
            'Lượt xem trang trong 30 ngày gần nhất.': 'ចំនួនមើលទំព័រក្នុងរយៈពេល ៣០ ថ្ងៃចុងក្រោយ។',
            'Chưa có dữ liệu lượt truy cập.': 'មិនទាន់មានទិន្នន័យចូលមើលទេ។',
            'Tình trạng công trình bảo tàng': 'ស្ថានភាពអគារសារមន្ទីរ',
            'Tải ảnh panorama 360° dạng equirectangular, tỷ lệ ngang 2:1, để hiển thị trình xem tương tác ở đầu trang chủ.': 'បង្ហោះរូបភាពប៉ាណូរ៉ាមា ៣៦០° សមាមាត្រ ២:១ ដើម្បីបង្ហាញកម្មវិធីមើលនៅផ្នែកខាងលើនៃទំព័រដើម។',
            'Chọn tệp ảnh panorama 360°': 'ជ្រើសរើសរូបភាពប៉ាណូរ៉ាមា ៣៦០°',
            'Ảnh khu vực hư hỏng': 'រូបថតតំបន់ដែលខូចខាត',
            'Lưu tình trạng công trình': 'រក្សាទុកស្ថានភាពអគារ',
            'Lưu tham quan 360°': 'រក្សាទុកដំណើរទស្សនា ៣៦០°',
            'Tình trạng hiện tại': 'ស្ថានភាពបច្ចុប្បន្ន',
            'Ghi chú / khu vực cần xử lý': 'កំណត់ចំណាំ / តំបន់ដែលត្រូវការជួសជុល',
            'ĐÀN CÒ BA DÂY': 'ឧបករណ៍ភ្លេងខ្សែបី',
            'ĐÀN CÁN DÀI': 'ឧបករណ៍ភ្លេងដងវែង',
            'XUỒNG TRE': 'ទូកឫស្សី',
            'GIỎ ĐỰNG CÁ': 'កន្ត្រកដាក់ត្រី',
            'LU ĐỰNG NƯỚC': 'ពាងដាក់ទឹក',
            'BỘ SƯU TẬP HŨ GIA VỊ': 'សំណុំក្រឡគ្រឿងទេស',
            'SA QUẠT NƯỚC': 'ឧបករណ៍ដងទឹក',
            'Đánh giá': 'មតិយោបល់',
            'Đánh giá nổi bật': 'មតិយោបល់លេចធ្លោ',
            'Đăng ký tham quan': 'ចុះឈ្មោះចូលទស្សនា',
            'Hotline': 'ទូរស័ព្ទបន្ទាន់',
            'Quét QR hiện vật': 'ស្កេន QR វត្ថុតាំងពិព័រណ៍',
            'Xem tất cả': 'មើលទាំងអស់',
            'Xem tất cả sự kiện': 'មើលព្រឹត្តិការណ៍ទាំងអស់',
            'Xem chi tiết': 'មើលព័ត៌មានលម្អិត',
            'Phóng to ảnh': 'ពង្រីករូបភាព',
            'Phóng to ảnh hiện vật': 'ពង្រីករូបភាពវត្ថុតាំង',
            'Kéo ảnh để nghiêng góc nhìn thôi': 'អូសរូបភាពដើម្បីផ្អៀងទិដ្ឋភាព',
            'Điều khiển kích thước ảnh': 'ការគ្រប់គ្រងទំហំរូបភាព',
            'Thu nhỏ ảnh': 'បង្រួមរូបភាព',
            'Kích thước gốc': 'កំណត់ទំហំរូបភាពដើម',
            'Đóng': 'បិទ',
            'Quay lại': 'ត្រឡប់ក្រោយ',
            'Quay lại danh sách': 'ត្រឡប់ទៅបញ្ជី',
            'Quay lại trang chủ': 'ត្រឡប់ទៅទំព័រដើម',
            'Quay về trang chủ': 'ត្រឡប់ទៅទំព័រដើម',
            'Chia sẻ:': 'ចែករំលែក៖',
            'Chia sẻ lên Facebook': 'ចែករំលែកនៅលើ Facebook',
            'Chia sẻ lên TikTok': 'ចែករំលែកនៅលើ TikTok',
            'Đăng nhập quản trị': 'ចូលប្រព័ន្ធអ្នកគ្រប់គ្រង',
            'Admin': 'អ្នកគ្រប់គ្រង',
            'Viết đánh giá': 'សរសេរមតិយោបល់',
            'Ảnh trước': 'រូបភាពមុន',
            'Ảnh tiếp theo': 'រូបភាពបន្ទាប់',
            'Video sự kiện nổi bật': 'វីដេអូព្រឹត្តិការណ៍សំខាន់ៗ',
            'Video nổi bật của sự kiện': 'វីដេអូព្រឹត្តិការណ៍សំខាន់ៗ',
            'Hình ảnh sự kiện nổi bật': 'រូបភាពព្រឹត្តិការណ៍សំខាន់ៗ',
            'Trình duyệt của bạn không hỗ trợ phát video.': 'កម្មវិធីរុករករបស់អ្នកមិនគាំទ្រការចាក់វីដេអូទេ។',
            'Chưa có sự kiện nào.': 'មិនទាន់មានព្រឹត្តិការណ៍ទេ។',
            'Chưa có hiện vật nào.': 'មិនទាន់មានវត្ថុតាំងពិព័រណ៍ទេ។',
            'Không có sự kiện vào ngày': 'គ្មានព្រឹត្តិការណ៍នៅថ្ងៃទី',
            'Không có sự kiện phù hợp vào ngày': 'គ្មានព្រឹត្តិការណ៍ដែលត្រូវគ្នានៅថ្ងៃទី',
            'Không có sự kiện phù hợp với bộ lọc.': 'មិនមានព្រឹត្តិការណ៍ដែលត្រូវនឹងតម្រងទេ។',
            'Không tìm thấy hiện vật nào.': 'រកមិនឃើញវត្ថុតាំងពិព័រណ៍ទេ។',
            'Chưa cập nhật lịch': 'មិនទាន់មានកាលវិភាគទេ',
            'Chưa diễn ra': 'មិនទាន់ចាប់ផ្តើម',
            'Sắp diễn ra': 'ជិតចាប់ផ្តើម',
            'Đang diễn ra': 'កំពុងប្រព្រឹត្តទៅ',
            'Đã diễn ra': 'បានបញ្ចប់',
            'Ngày diễn ra': 'កាលបរិច្ឆេទព្រឹត្តិការណ៍',
            'Tình trạng': 'ស្ថានភាព',
            'Tình trạng bảo quản': 'ស្ថានភាពរក្សាទុក',
            'Mô tả chi tiết': 'ការពិពណ៌នាលម្អិត',
            'Nguồn gốc': 'ប្រភពដើម',
            'Thời kỳ': 'សម័យកាល',
            'Bình thường': 'ធម្មតា',
            'Cần theo dõi': 'ត្រូវតាមដាន',
            'Bị hư hỏng': 'ខូចខាត',
            'Đang phục hồi': 'កំពុងជួសជុល',
            'Nguy cơ xuống cấp': 'ប្រឈមនឹងការខូចខាត',
            'Giờ mở cửa': 'ម៉ោងបើក',
            'Liên hệ': 'ទំនាក់ទំនង',
            'Vị trí Google Maps': 'ទីតាំង Google Maps',
            'Chỉnh sửa footer': 'កែសម្រួលបាតទំព័រ',
            'Giới thiệu ngắn': 'សេចក្តីណែនាំខ្លី',
            'Nội dung giới thiệu bảo tàng': 'ខ្លឹមសារណែនាំអំពីសារមន្ទីរ',
            'Thông tin giới thiệu': 'ព័ត៌មានណែនាំ',
            'Dòng tên / nhãn nhỏ': 'ចំណងជើងតូច',
            'Tiêu đề giới thiệu': 'ចំណងជើងណែនាំ',
            'Nội dung giới thiệu ngắn': 'ខ្លឹមសារណែនាំខ្លី',
            'Ảnh giới thiệu': 'រូបភាពណែនាំ',
            'Chú thích ảnh': 'ចំណងជើងរូបភាព',
            'Tiêu đề phần lịch sử': 'ចំណងជើងប្រវត្តិសាស្ត្រ',
            'Đoạn lịch sử thứ nhất': 'កថាខណ្ឌប្រវត្តិសាស្ត្រទីមួយ',
            'Đoạn lịch sử thứ hai': 'កថាខណ្ឌប្រវត្តិសាស្ត្រទីពីរ',
            'Lưu thay đổi': 'រក្សាទុកការផ្លាស់ប្តូរ',
            'Tên bảo tàng': 'ឈ្មោះសារមន្ទីរ',
            'Ngày mở cửa': 'ថ្ងៃបើក',
            'Liên kết Facebook': 'តំណ Facebook',
            'Liên kết YouTube': 'តំណ YouTube',
            'Quản trị': 'ការគ្រប់គ្រង',
            'Bảo tàng Khmer': 'សារមន្ទីរខ្មែរ',
            'Quản trị bảo tàng': 'ការគ្រប់គ្រងសារមន្ទីរ',
            'Quay lại quản trị': 'ត្រឡប់ទៅការគ្រប់គ្រង',
            'Quản lý': 'គ្រប់គ្រង',
            'Quản lý sự kiện': 'គ្រប់គ្រងព្រឹត្តិការណ៍',
            'Quản lý hiện vật': 'គ្រប់គ្រងវត្ថុតាំងពិព័រណ៍',
            'Quản lý đánh giá': 'គ្រប់គ្រងមតិយោបល់',
            'Quản lý câu hỏi khảo sát': 'គ្រប់គ្រងសំណួរស្ទង់មតិ',
            'Quản lý đăng ký': 'គ្រប់គ្រងការចុះឈ្មោះ',
            'Quản lý đăng ký tham quan': 'គ្រប់គ្រងការចុះឈ្មោះទស្សនា',
            'Quản lý banner': 'គ្រប់គ្រងបដា',
            'Quản lý tất cả': 'គ្រប់គ្រងទាំងអស់',
            'Quản lý lượt truy cập': 'ស្ថិតិអ្នកចូលមើល',
            'Thông tin truy cập': 'ទិន្នន័យចូលមើលគេហទំព័រ',
            'Lượt khách ước tính hôm nay': 'ចំនួនអ្នកទស្សនាប៉ាន់ស្មានថ្ងៃនេះ',
            'Tổng lượt khách theo ngày': 'ចំនួនអ្នកទស្សនាប្រចាំថ្ងៃសរុប',
            'Tổng khách ước tính': 'អ្នកទស្សនាប៉ាន់ស្មានសរុប',
            'Lượt xem trang hôm nay': 'ចំនួនមើលទំព័រថ្ងៃនេះ',
            'Tổng lượt xem trang': 'ចំនួនមើលទំព័រសរុប',
            'Lượt khách ước tính': 'អ្នកទស្សនាប៉ាន់ស្មាន',
            'Lượt xem trang': 'ចំនួនមើលទំព័រ',
            'Ngày': 'កាលបរិច្ឆេទ',
            'Thêm sự kiện': 'បន្ថែមព្រឹត្តិការណ៍',
            'Thêm hiện vật': 'បន្ថែមវត្ថុតាំងពិព័រណ៍',
            'Sửa': 'កែសម្រួល',
            'Xóa': 'លុប',
            'Hotline bảo tàng:': 'ទូរស័ព្ទសារមន្ទីរ៖',
            'Đổi số hotline': 'ប្តូរលេខទូរស័ព្ទ',
            'Chỉnh sửa giới thiệu': 'កែសម្រួលសេចក្តីណែនាំ',
            'Chỉnh sửa giới thiệu bảo tàng': 'កែសម្រួលសេចក្តីណែនាំសារមន្ទីរ',
            'Đăng nhập': 'ចូលប្រព័ន្ធ',
            'Đăng nhập quản trị hệ thống': 'ចូលប្រព័ន្ធគ្រប់គ្រង',
            'Tên đăng nhập': 'ឈ្មោះអ្នកប្រើ',
            'Mật khẩu': 'ពាក្យសម្ងាត់',
            'Mật khẩu hiện tại': 'ពាក្យសម្ងាត់បច្ចុប្បន្ន',
            'Mật khẩu mới': 'ពាក្យសម្ងាត់ថ្មី',
            'Xác nhận mật khẩu mới': 'បញ្ជាក់ពាក្យសម្ងាត់ថ្មី',
            'Xác nhận mật khẩu': 'បញ្ជាក់ពាក្យសម្ងាត់',
            'Nhập tên đăng nhập': 'បញ្ចូលឈ្មោះអ្នកប្រើ',
            'Nhập mật khẩu': 'បញ្ចូលពាក្យសម្ងាត់',
            'Quên mật khẩu?': 'ភ្លេចពាក្យសម្ងាត់?',
            'Quên mật khẩu': 'ភ្លេចពាក្យសម្ងាត់',
            'Khôi phục mật khẩu': 'ស្តារពាក្យសម្ងាត់',
            'CỔNG QUẢN TRỊ BẢO TÀNG': 'វិបផតថលគ្រប់គ្រងសារមន្ទីរ',
            'Tài khoản': 'គណនី',
            'Hoàn tất': 'បញ្ចប់',
            'Gửi mã xác minh': 'ផ្ញើលេខកូដផ្ទៀងផ្ទាត់',
            'Xác minh mã': 'ផ្ទៀងផ្ទាត់លេខកូដ',
            'Nhập mã xác minh': 'បញ្ចូលលេខកូដផ្ទៀងផ្ទាត់',
            'Mã xác minh gồm 6 số': 'លេខកូដផ្ទៀងផ្ទាត់ ៦ ខ្ទង់',
            'Nhập mã 6 số': 'បញ្ចូលលេខកូដ ៦ ខ្ទង់',
            'Nhập đúng 6 chữ số trong email.': 'សូមបញ្ចូលលេខកូដ ៦ ខ្ទង់ពីអ៊ីមែលរបស់អ្នក។',
            'Chữ số 1 của mã xác minh': 'ខ្ទង់ទី ១ នៃលេខកូដផ្ទៀងផ្ទាត់',
            'Chữ số 2 của mã xác minh': 'ខ្ទង់ទី ២ នៃលេខកូដផ្ទៀងផ្ទាត់',
            'Chữ số 3 của mã xác minh': 'ខ្ទង់ទី ៣ នៃលេខកូដផ្ទៀងផ្ទាត់',
            'Chữ số 4 của mã xác minh': 'ខ្ទង់ទី ៤ នៃលេខកូដផ្ទៀងផ្ទាត់',
            'Chữ số 5 của mã xác minh': 'ខ្ទង់ទី ៥ នៃលេខកូដផ្ទៀងផ្ទាត់',
            'Chữ số 6 của mã xác minh': 'ខ្ទង់ទី ៦ នៃលេខកូដផ្ទៀងផ្ទាត់',
            'Nếu tên đăng nhập và email khớp tài khoản quản trị, mã xác minh sẽ được gửi đến email đó.': 'ប្រសិនបើឈ្មោះអ្នកប្រើ និងអ៊ីមែលត្រូវគ្នានឹងគណនីអ្នកគ្រប់គ្រង លេខកូដផ្ទៀងផ្ទាត់នឹងត្រូវបានផ្ញើទៅអ៊ីមែលនោះ។',
            'Nhập tên đăng nhập và email hiện lưu trong hồ sơ quản trị. Nếu thông tin khớp, mã xác minh sẽ được gửi đến email đó.': 'បញ្ចូលឈ្មោះអ្នកប្រើ និងអ៊ីមែលដែលបានរក្សាទុកក្នុងប្រវត្តិរូបអ្នកគ្រប់គ្រង។ ប្រសិនបើព័ត៌មានត្រូវគ្នា លេខកូដផ្ទៀងផ្ទាត់នឹងត្រូវបានផ្ញើទៅអ៊ីមែលនោះ។',
            'Nếu tên đăng nhập và email khớp, mã gồm 6 chữ số sẽ được gửi đến email đã đăng ký. Mã có hiệu lực trong 10 phút.': 'ប្រសិនបើឈ្មោះអ្នកប្រើ និងអ៊ីមែលត្រូវគ្នា លេខកូដ ៦ ខ្ទង់នឹងត្រូវបានផ្ញើទៅអ៊ីមែលដែលបានចុះឈ្មោះ។ លេខកូដមានសុពលភាព ១០ នាទី។',
            'Vui lòng nhập mã xác minh gồm 6 chữ số.': 'សូមបញ្ចូលលេខកូដផ្ទៀងផ្ទាត់ ៦ ខ្ទង់។',
            'Mã xác minh không hợp lệ hoặc đã hết hạn. Vui lòng gửi yêu cầu mới.': 'លេខកូដផ្ទៀងផ្ទាត់មិនត្រឹមត្រូវ ឬផុតកំណត់ហើយ។ សូមស្នើសុំលេខកូដថ្មី។',
            'Mã xác minh không hợp lệ, đã hết hạn hoặc hết lượt thử. Vui lòng gửi yêu cầu mới.': 'លេខកូដផ្ទៀងផ្ទាត់មិនត្រឹមត្រូវ ផុតកំណត់ ឬបានប្រើអស់ចំនួនដងកំណត់ហើយ។ សូមស្នើសុំលេខកូដថ្មី។',
            'Mật khẩu đã được cập nhật. Bạn có thể đăng nhập bằng mật khẩu mới.': 'ពាក្យសម្ងាត់របស់អ្នកត្រូវបានធ្វើបច្ចុប្បន្នភាព។ អ្នកអាចចូលប្រព័ន្ធដោយប្រើពាក្យសម្ងាត់ថ្មី។',
            'Quay lại nhập thông tin': 'ត្រឡប់ទៅកែព័ត៌មាន',
            'Quay lại đăng nhập': 'ត្រឡប់ទៅចូលប្រព័ន្ធ',
            'Bạn quên mật khẩu?': 'ភ្លេចពាក្យសម្ងាត់មែនទេ?',
            'Bước 1 / 4': 'ជំហាន ១ / ៤',
            'Bước 2 / 4': 'ជំហាន ២ / ៤',
            'Bước 3 / 4': 'ជំហាន ៣ / ៤',
            'Bước 4 / 4': 'ជំហាន ៤ / ៤',
            'Đặt lại thành công': 'កំណត់ពាក្យសម្ងាត់ឡើងវិញបានជោគជ័យ',
            'Đổi mật khẩu': 'ប្តូរពាក្យសម្ងាត់',
            'Cập nhật mật khẩu': 'ធ្វើបច្ចុប្បន្នភាពពាក្យសម្ងាត់',
            'Đặt mật khẩu mới': 'កំណត់ពាក្យសម្ងាត់ថ្មី',
            'Đăng xuất': 'ចាកចេញ',
            'Thông tin tài khoản': 'ព័ត៌មានគណនី',
            'Tìm kiếm': 'ស្វែងរក',
            'Tiêu đề / nội dung': 'ចំណងជើង / ខ្លឹមសារ',
            'Chọn video sự kiện': 'ជ្រើសរើសវីដេអូព្រឹត្តិការណ៍',
            'Chọn tệp banner': 'ជ្រើសរើសឯកសារបដា',
            'Chọn tệp ảnh': 'ជ្រើសរើសឯកសាររូបភាព',
            'Danh sách': 'បញ្ជី',
            'Video chưa có tiêu đề': 'វីដេអូមិនទាន់មានចំណងជើង',
            'Banner chưa có tiêu đề': 'បដាមិនទាន់មានចំណងជើង',
            'Nội dung footer': 'ខ្លឹមសារបាតទំព័រ',
            'Chỉnh sửa thông tin hiển thị ở chân trang website.': 'កែសម្រួលព័ត៌មានដែលបង្ហាញនៅបាតគេហទំព័រ។',
            'Địa chỉ': 'អាសយដ្ឋាន',
            'Dòng bản quyền': 'សេចក្តីជូនដំណឹងអំពីសិទ្ធិ',
            'Họ và tên': 'នាមត្រកូល និងនាមខ្លួន',
            'Email quản trị': 'អ៊ីមែលអ្នកគ្រប់គ្រង',
            'Lưu thông tin': 'រក្សាទុកព័ត៌មាន',
            'Câu hỏi khảo sát': 'សំណួរស្ទង់មតិ',
            'Câu hỏi khảo sát / nội dung': 'សំណួរស្ទង់មតិ / ខ្លឹមសារ',
            'Câu hỏi / nội dung': 'សំណួរ / ខ្លឹមសារ',
            'Câu hỏi': 'សំណួរ',
            'Số sao': 'ចំនួនផ្កាយ',
            'Khu trưng bày có sạch sẽ và thoáng mát không?': 'តើតំបន់តាំងពិព័រណ៍ស្អាត និងមានខ្យល់ចេញចូលល្អឬទេ?',
            'Rất hài lòng': 'ពេញចិត្តខ្លាំង',
            'Hài lòng': 'ពេញចិត្ត',
            'Cần cải thiện': 'ត្រូវការកែលម្អ',
            'Không hài lòng': 'មិនពេញចិត្ត',
            'Thái độ và sự hỗ trợ của nhân viên như thế nào?': 'តើអ្នកវាយតម្លៃអាកប្បកិរិយា និងការជួយគាំទ្ររបស់បុគ្គលិកយ៉ាងដូចម្តេច?',
            'Rất thân thiện': 'រួសរាយរាក់ទាក់ខ្លាំង',
            'Thân thiện': 'រួសរាយរាក់ទាក់',
            'Trung bình': 'មធ្យម',
            'Bạn đánh giá trải nghiệm tham quan tổng thể thế nào?': 'តើអ្នកវាយតម្លៃបទពិសោធន៍ទស្សនកិច្ចជារួមយ៉ាងដូចម្តេច?',
            'Rất thú vị': 'រីករាយខ្លាំង',
            'Thú vị': 'រីករាយ',
            'Thứ tự': 'លំដាប់',
            '4 đáp án': 'ចម្លើយ ៤',
            'Đang hiển thị': 'កំពុងបង្ហាញ',
            'Đã tắt': 'បានបិទ',
            'Chưa có câu hỏi khảo sát nào.': 'មិនទាន់មានសំណួរស្ទង់មតិទេ។',
            'Thêm câu hỏi': 'បន្ថែមសំណួរ',
            'Lưu câu hỏi': 'រក្សាទុកសំណួរ',
            'Hủy sửa': 'បោះបង់ការកែសម្រួល',
            'Bạn có chắc muốn xóa câu hỏi khảo sát này?': 'តើអ្នកប្រាកដថាចង់លុបសំណួរស្ទង់មតិនេះឬទេ?',
            'Câu hỏi và đáp án được dịch để xem. Chuyển về Tiếng Việt để chỉnh sửa và lưu nội dung gốc.': 'សំណួរ និងចម្លើយត្រូវបានបកប្រែសម្រាប់មើលប៉ុណ្ណោះ។ សូមប្តូរទៅភាសាវៀតណាម ដើម្បីកែសម្រួល និងរក្សាទុកខ្លឹមសារដើម។',
            'Ví dụ: Bạn đánh giá không gian trưng bày thế nào?': 'ឧទាហរណ៍៖ អ្នកវាយតម្លៃកន្លែងតាំងបង្ហាញយ៉ាងដូចម្តេច?',
            'Thứ tự hiển thị': 'លំដាប់បង្ហាញ',
            'Cho phép hiển thị câu hỏi này': 'បង្ហាញសំណួរនេះ',
            'Đáp án A': 'ចម្លើយ A',
            'Đáp án B': 'ចម្លើយ B',
            'Đáp án C': 'ចម្លើយ C',
            'Đáp án D': 'ចម្លើយ D',
            'Tên sự kiện': 'ឈ្មោះព្រឹត្តិការណ៍',
            'Ngày giờ bắt đầu': 'ថ្ងៃ និងម៉ោងចាប់ផ្តើម',
            'Ngày giờ kết thúc': 'ថ្ងៃ និងម៉ោងបញ្ចប់',
            'Tên hiện vật': 'ឈ្មោះវត្ថុតាំងពិព័រណ៍',
            'Tình trạng hiện vật': 'ស្ថានភាពវត្ថុតាំងពិព័រណ៍',
            'Ghi chú tình trạng': 'កំណត់ចំណាំស្ថានភាព',
            'Mô tả': 'ការពិពណ៌នា',
            'Ảnh': 'រូបភាព',
            'Giờ': 'ម៉ោង',
            'Phút': 'នាទី',
            'Tìm đăng ký': 'ស្វែងរកការចុះឈ្មោះ',
            'Tìm theo tên, email hoặc số điện thoại': 'ស្វែងរកតាមឈ្មោះ អ៊ីមែល ឬលេខទូរស័ព្ទ',
            'Nhập ghi chú': 'បញ្ចូលកំណត់ចំណាំ',
            'Số lượng người': 'ចំនួនអ្នកទស្សនា',
            'Tỉnh/Thành phố': 'ខេត្ត/ក្រុង',
            'Giờ tham quan': 'ម៉ោងទស្សនា',
            '-- Chọn giờ --': '-- ជ្រើសរើសម៉ោង --',
            '-- Chọn tỉnh --': '-- ជ្រើសរើសខេត្ត --',
            'Yêu cầu đặc biệt...': 'សំណើពិសេស...',
            'Đăng ký tham quan thành công': 'ចុះឈ្មោះទស្សនាបានជោគជ័យ',
            'Có đăng ký tham quan mới!': 'មានការចុះឈ្មោះទស្សនាថ្មី!',
            'Thông tin đăng ký': 'ព័ត៌មានចុះឈ្មោះ',
            'Gửi đăng ký tham quan': 'ដាក់ស្នើការចុះឈ្មោះទស្សនា',
            'Tạo tài khoản mới': 'បង្កើតគណនីថ្មី',
            'Đăng ký thành công': 'ចុះឈ្មោះបានជោគជ័យ',
            'Mã xác nhận gồm 6 chữ số': 'លេខកូដផ្ទៀងផ្ទាត់ ៦ ខ្ទង់',
            'Xác nhận và tạo tài khoản': 'ផ្ទៀងផ្ទាត់ និងបង្កើតគណនី',
            'Gửi lại mã xác nhận': 'ផ្ញើលេខកូដផ្ទៀងផ្ទាត់ម្តងទៀត',
            'Tối thiểu 6 ký tự': 'យ៉ាងតិច ៦ តួអក្សរ',
            'Gửi mã xác nhận qua email': 'ផ្ញើលេខកូដផ្ទៀងផ្ទាត់តាមអ៊ីមែល',
            'Đăng nhập tài khoản': 'ចូលគណនី',
            'Quét mã QR hiện vật': 'ស្កេនកូដ QR វត្ថុតាំងពិព័រណ៍',
            'Bắt đầu quét': 'ចាប់ផ្តើមស្កេន',
            'Đóng thông tin, quét tiếp': 'បិទព័ត៌មាន ហើយស្កេនបន្ត',
            'Dừng quét': 'បញ្ឈប់ការស្កេន',
            'Đang chuẩn bị camera...': 'កំពុងរៀបចំកាមេរ៉ា...',
            'Đang mở camera...': 'កំពុងបើកកាមេរ៉ា...',
            'Đang tải thông tin hiện vật...': 'កំពុងផ្ទុកព័ត៌មានវត្ថុតាំង...',
            'Đã hiển thị thông tin hiện vật. Đóng thông tin để quét tiếp.': 'ព័ត៌មានវត្ថុតាំងត្រូវបានបង្ហាញ។ សូមបិទព័ត៌មានដើម្បីស្កេនបន្ត។',
            'Không thể tải thông tin hiện vật. Hãy thử quét lại.': 'មិនអាចផ្ទុកព័ត៌មានវត្ថុតាំងបានទេ។ សូមស្កេនម្តងទៀត។',
            'Hướng camera vào mã QR của hiện vật...': 'សូមតម្រង់កាមេរ៉ាទៅកូដ QR របស់វត្ថុតាំង...',
            'Trình duyệt này chưa hỗ trợ quét QR bằng camera.': 'កម្មវិធីរុករកនេះមិនគាំទ្រការស្កេន QR ដោយកាមេរ៉ាទេ។',
            'Không thể mở camera. Hãy dùng kết nối HTTPS và cho phép quyền camera.': 'មិនអាចបើកកាមេរ៉ាបានទេ។ សូមប្រើ HTTPS និងអនុញ្ញាតសិទ្ធិប្រើកាមេរ៉ា។',
            'Không thể mở camera. Hãy cho phép quyền truy cập camera và sử dụng HTTPS.': 'មិនអាចបើកកាមេរ៉ាបានទេ។ សូមអនុញ្ញាតសិទ្ធិប្រើកាមេរ៉ា និងប្រើ HTTPS។',
            'Mã QR này không dẫn đến hiện vật của bảo tàng.': 'កូដ QR នេះមិននាំទៅកាន់វត្ថុតាំងរបស់សារមន្ទីរទេ។',
            'Không thể đọc mã QR. Hãy giữ mã trong khung hình và thử lại.': 'មិនអាចអានកូដ QR បានទេ។ សូមដាក់កូដក្នុងស៊ុម ហើយព្យាយាមម្តងទៀត។',
            'Đã dừng quét mã QR.': 'បានបញ្ឈប់ការស្កេន QR។',
            'Nhấn nút bên dưới để bắt đầu quét.': 'ចុចប៊ូតុងខាងក្រោមដើម្បីចាប់ផ្តើមស្កេន។',
            'Chỉ đường đến bảo tàng': 'ផ្លូវទៅកាន់សារមន្ទីរ',
            'Cho phép sử dụng vị trí của bạn?': 'តើអ្នកអនុញ្ញាតឱ្យប្រើទីតាំងរបស់អ្នកទេ?',
            'Vị trí chỉ được dùng tạm thời để tạo chỉ đường. Bảo tàng không lưu vị trí của bạn; Google Maps chỉ nhận vị trí khi bạn chọn mở chỉ đường.': 'ទីតាំងរបស់អ្នកប្រើជាបណ្តោះអាសន្នសម្រាប់បង្កើតផ្លូវប៉ុណ្ណោះ។ សារមន្ទីរមិនរក្សាទុកទីតាំងរបស់អ្នកទេ។ Google Maps ទទួលទីតាំងតែនៅពេលអ្នកជ្រើសរើសបើកផ្លូវប៉ុណ្ណោះ។',
            'Đang xác định vị trí của bạn...': 'កំពុងកំណត់ទីតាំងរបស់អ្នក...',
            'Đã sẵn sàng tạo chỉ đường. Vị trí chưa được gửi đi cho đến khi bạn mở Google Maps.': 'ផ្លូវរួចរាល់ហើយ។ ទីតាំងរបស់អ្នកមិនត្រូវបានចែករំលែកទេ រហូតដល់អ្នកបើក Google Maps។',
            'Bạn chưa cho phép truy cập vị trí. Bạn vẫn có thể xem bản đồ bảo tàng ở cuối trang.': 'អ្នកមិនទាន់អនុញ្ញាតឱ្យចូលប្រើទីតាំងទេ។ អ្នកនៅតែអាចមើលផែនទីសារមន្ទីរនៅខាងក្រោមទំព័រ។',
            'Không thể xác định vị trí. Hãy kiểm tra quyền vị trí và thử lại.': 'មិនអាចកំណត់ទីតាំងបានទេ។ សូមពិនិត្យសិទ្ធិទីតាំង ហើយព្យាយាមម្តងទៀត។',
            'Trình duyệt không hỗ trợ xác định vị trí.': 'កម្មវិធីរុករកនេះមិនគាំទ្រការកំណត់ទីតាំងទេ។',
            'Để sau': 'ពេលក្រោយ',
            'Cho phép sử dụng vị trí': 'អនុញ្ញាតឱ្យប្រើទីតាំង',
            'Mở chỉ đường đến bảo tàng': 'បើកផ្លូវទៅកាន់សារមន្ទីរ',
            'Gửi đánh giá của bạn': 'ចែករំលែកមតិយោបល់របស់អ្នក',
            'Ý kiến thêm': 'មតិបន្ថែម',
            '(không bắt buộc)': '(មិនតម្រូវ)',
            'Chia sẻ ý kiến thêm (nếu có)...': 'ចែករំលែកមតិបន្ថែម (បើមាន)...',
            'Ảnh/ảnh chụp camera': 'រូបភាព / រូបថតកាមេរ៉ា',
            'Mở camera': 'បើកកាមេរ៉ា',
            'Chụp ảnh': 'ថតរូប',
            'Chạm vào ô muốn chụp, nhấn Chụp ảnh để mở camera. Cần đủ 4 ảnh để tạo dải photobooth.': 'ចុចលើប្រអប់រូបថតដែលអ្នកចង់ថត រួចចុច ថតរូប ដើម្បីបើកកាមេរ៉ា។ ត្រូវការរូបថត ៤ សន្លឹកដើម្បីបង្កើតរូបថត photobooth។',
            'Ảnh photobooth 1': 'រូបថត photobooth ១',
            'Ảnh photobooth 2': 'រូបថត photobooth ២',
            'Ảnh photobooth 3': 'រូបថត photobooth ៣',
            'Ảnh photobooth 4': 'រូបថត photobooth ៤',
            'Dải photobooth check-in gồm bốn ảnh': 'ស៊ុមរូបថត check-in photobooth មានរូបថត ៤ សន្លឹក',
            'Chọn ảnh (tối đa 4)': 'ជ្រើសរើសរូបភាព (អតិបរមា ៤)',
            'Dải photobooth của bạn': 'ស៊ុមរូបថត photobooth របស់អ្នក',
            'Tải ảnh về': 'ទាញយករូបភាព',
            'Chia sẻ': 'ចែករំលែក',
            'Sửa 1 ảnh': 'ជំនួសរូបថតមួយសន្លឹក',
            'Làm lại 4 ảnh': 'ថតរូបទាំង ៤ សន្លឹកឡើងវិញ',
            'Ô ảnh cần sửa': 'ជ្រើសរើសរូបថតដែលត្រូវជំនួស',
            'Ảnh thay thế': 'រូបភាពជំនួស',
            'Chọn khung ảnh': 'ជ្រើសរើសស៊ុមរូបថត',
            'Chọn mẫu photobooth cho dải ảnh gồm 4 khoảnh khắc.': 'ជ្រើសរើសរចនាប័ទ្ម photobooth សម្រាប់រូបថត ៤ សន្លឹក។',
            'Múa Chằn': 'របាំយក្ស',
            'Nghệ thuật Âm nhạc': 'សិល្បៈតន្ត្រី',
            'Đua Ghe Ngo': 'ការប្រណាំងទូកង',
            'Múa Rom Vong': 'របាំរាំវង់',
            'Mã xác nhận': 'លេខកូដផ្ទៀងផ្ទាត់',
            'Mã xác minh': 'លេខកូដផ្ទៀងផ្ទាត់',
            'Email đã đăng ký': 'អ៊ីមែលដែលបានចុះឈ្មោះ',
            'Nhập email quản trị': 'បញ្ចូលអ៊ីមែលអ្នកគ្រប់គ្រង',
            'Nhập email trong hồ sơ quản trị': 'បញ្ចូលអ៊ីមែលនៅក្នុងប្រវត្តិរូបអ្នកគ្រប់គ្រង',
            'Mã xác minh không đúng. Vui lòng kiểm tra email và thử lại.': 'លេខកូដផ្ទៀងផ្ទាត់មិនត្រឹមត្រូវទេ។ សូមពិនិត្យអ៊ីមែល ហើយព្យាយាមម្តងទៀត។',
            'Chọn mật khẩu mới có ít nhất 6 ký tự cho tài khoản quản trị.': 'ជ្រើសរើសពាក្យសម្ងាត់ថ្មីដែលមានយ៉ាងតិច ៦ តួអក្សរសម្រាប់គណនីអ្នកគ្រប់គ្រង។',
            'Đặt lại thành công!': 'កំណត់ឡើងវិញបានជោគជ័យ!',
            'Đăng nhập ngay': 'ចូលប្រព័ន្ធឥឡូវនេះ',
            'Quản lý thông tin truy cập': 'គ្រប់គ្រងទិន្នន័យចូលមើល',
            'Giọng đọc có sẵn trên thiết bị': 'ប្រើសំឡេងអានដែលមានក្នុងឧបករណ៍',
            'Tệp ghi âm do quản trị tải lên': 'ប្រើឯកសារសំឡេងដែលអ្នកគ្រប់គ្រងបានផ្ទុកឡើង',
            'Phương thức thuyết minh': 'វិធីសាស្ត្រពន្យល់',
            'Bản ghi thuyết minh': 'ឯកសារថតសំឡេងពន្យល់',
            'Tệp thuyết minh': 'ឯកសារសំឡេងពន្យល់',
            'Ảnh đầu trang & thuyết minh': 'រូបភាពទំព័រដើម និងសំឡេងពន្យល់',
            'Chỉnh sửa ảnh đầu trang và thuyết minh': 'កែសម្រួលរូបភាព និងសំឡេងពន្យល់ទំព័រដើម',
            'Ảnh và thuyết minh bảo tàng': 'រូបភាព និងសំឡេងពន្យល់សារមន្ទីរ',
            'Cập nhật ảnh giới thiệu và bản ghi thuyết minh. Trang chủ sẽ phát bản ghi tương ứng với ngôn ngữ khách đang chọn.': 'ធ្វើបច្ចុប្បន្នភាពរូបភាពណែនាំ និងឯកសារថតសំឡេងពន្យល់។ ទំព័រដើមនឹងចាក់ឯកសារដែលត្រូវនឹងភាសាដែលអ្នកទស្សនាបានជ្រើសរើស។',
            'Đã cập nhật ảnh và thuyết minh đầu trang.': 'បានធ្វើបច្ចុប្បន្នភាពរូបភាព និងសំឡេងពន្យល់ទំព័រដើម។',
            'Ảnh giới thiệu bảo tàng': 'រូបភាពណែនាំសារមន្ទីរ',
            'Ảnh đầu trang': 'រូបភាពទំព័រដើម',
            'Chỉ chấp nhận JPG, PNG, GIF hoặc WEBP, tối đa 5 MB. Để trống để giữ ảnh hiện tại.': 'ទទួលយកតែ JPG, PNG, GIF ឬ WEBP ទំហំអតិបរមា 5 MB។ ទុកចោលដើម្បីរក្សារូបភាពបច្ចុប្បន្ន។',
            'Hình thức thuyết minh': 'របៀបសំឡេងពន្យល់',
            'Giọng đọc tự động theo ngôn ngữ trang': 'សំឡេងអានស្វ័យប្រវត្តិតាមភាសាដែលបានជ្រើសរើស',
            'Tệp ghi âm riêng theo từng ngôn ngữ': 'ឯកសារថតសំឡេងដាច់ដោយឡែកសម្រាប់ភាសានីមួយៗ',
            'Khi chọn tệp ghi âm, trang chủ phát bản ghi theo ngôn ngữ khách chọn; nếu chưa có bản ghi, trang sẽ dùng giọng đọc tự động.': 'នៅពេលជ្រើសរើសឯកសារថតសំឡេង ទំព័រដើមនឹងចាក់ឯកសារតាមភាសាដែលអ្នកទស្សនាបានជ្រើសរើស។ ប្រសិនបើមិនទាន់មានឯកសារទេ វានឹងប្រើសំឡេងអានស្វ័យប្រវត្តិ។',
            'MP3, M4A, WAV hoặc OGG, tối đa 20 MB. Để trống để giữ bản ghi hiện tại.': 'MP3, M4A, WAV ឬ OGG ទំហំអតិបរមា 20 MB។ ទុកចោលដើម្បីរក្សាឯកសារថតសំឡេងបច្ចុប្បន្ន។',
            'Chưa có bản ghi cho ngôn ngữ này.': 'មិនទាន់មានឯកសារថតសំឡេងសម្រាប់ភាសានេះទេ។',
            'Đồng ý': 'បញ្ជាក់',
            'Bạn có chắc muốn xóa sự kiện này?': 'តើអ្នកប្រាកដថាចង់លុបព្រឹត្តិការណ៍នេះមែនទេ?',
            'Bạn có chắc muốn xóa hiện vật này?': 'តើអ្នកប្រាកដថាចង់លុបវត្ថុតាំងនេះមែនទេ?',
            'Bạn có chắc muốn xóa banner này?': 'តើអ្នកប្រាកដថាចង់លុបបដានេះមែនទេ?',
            'Bạn có chắc muốn xóa mục này?': 'តើអ្នកប្រាកដថាចង់លុបធាតុនេះមែនទេ?',
            'Bạn có chắc muốn xóa đăng ký tham quan này?': 'តើអ្នកប្រាកដថាចង់លុបការចុះឈ្មោះទស្សនានេះមែនទេ?',
            'Tìm kiếm hiện vật': 'ស្វែងរកវត្ថុតាំងពិព័រណ៍',
            'Tìm theo tên, nguồn gốc...': 'ស្វែងរកតាមឈ្មោះ និងប្រភពដើម...',
            'Lọc': 'តម្រង',
            'Tất cả': 'ទាំងអស់',
            'Tất cả sự kiện': 'ព្រឹត្តិការណ៍ទាំងអស់',
            'Sự kiện sắp diễn ra': 'ព្រឹត្តិការណ៍ជិតមកដល់',
            'Sự kiện đang diễn ra': 'ព្រឹត្តិការណ៍កំពុងប្រព្រឹត្តទៅ',
            'Sự kiện đã qua': 'ព្រឹត្តិការណ៍ដែលបានកន្លងផុត',
            'Lọc sự kiện theo lịch': 'ត្រងព្រឹត្តិការណ៍តាមកាលវិភាគ',
            'Chọn tệp': 'ជ្រើសរើសឯកសារ',
            'Chưa chọn tệp nào': 'មិនទាន់ជ្រើសរើសឯកសារទេ',
            'Chỉnh sửa': 'កែសម្រួល',
            'Chỉnh sửa video sự kiện': 'កែសម្រួលវីដេអូព្រឹត្តិការណ៍',
            'Thêm sự kiện mới': 'បន្ថែមព្រឹត្តិការណ៍ថ្មី',
            'Thêm hiện vật mới': 'បន្ថែមវត្ថុតាំងថ្មី',
            'Để trống nếu muốn giữ ảnh hiện tại.': 'ទុកទំនេរប្រសិនបើចង់រក្សារូបភាពបច្ចុប្បន្ន។',
            '(để trống nếu giữ ảnh hiện tại)': '(ទុកទំនេរ ប្រសិនបើរក្សារូបភាពបច្ចុប្បន្ន)',
            'Ảnh hiện tại:': 'រូបភាពបច្ចុប្បន្ន៖',
            'Cắt ảnh theo khung 16:10': 'កាត់រូបភាពតាមស៊ុម 16:10',
            'Đã cắt ảnh': 'បានកាត់រូបភាពរួចហើយ',
            'Hủy': 'បោះបង់',
            'JPG, PNG, GIF hoặc WEBP, tối đa 5 MB.': 'JPG, PNG, GIF ឬ WEBP; ទំហំអតិបរមា 5 MB។',
            'JPG, PNG, GIF hoặc WEBP; dung lượng tối đa 5 MB.': 'JPG, PNG, GIF ឬ WEBP; ទំហំអតិបរមា 5 MB។',
            'JPG, PNG, GIF hoặc WEBP; tối đa 5 MB.': 'JPG, PNG, GIF ឬ WEBP; ទំហំអតិបរមា 5 MB។',
            'Chưa có banner sự kiện. Thêm banner bằng biểu mẫu bên cạnh.': 'មិនទាន់មានបដាព្រឹត្តិការណ៍ទេ។ បន្ថែមបដាតាមរយៈទម្រង់នៅក្បែរនេះ។',
            'Tên và mô tả được dịch để xem. Chuyển về Tiếng Việt để chỉnh sửa và lưu nội dung gốc.': 'ឈ្មោះ និងសេចក្តីពិពណ៌នាត្រូវបានបកប្រែសម្រាប់មើល។ ប្តូរទៅភាសាវៀតណាម ដើម្បីកែសម្រួល និងរក្សាទុកខ្លឹមសារដើម។',
            'Chọn ngôn ngữ': 'ជ្រើសរើសភាសា',
            'Tiếng Việt': 'Tiếng Việt',
            'English': 'English',
            'ភាសាខ្មែរ': 'ភាសាខ្មែរ',
            'Nghe thuyết minh': 'ស្តាប់ការពន្យល់',
            'Dừng thuyết minh': 'បញ្ឈប់ការពន្យល់',
            'Chưa có bản ghi âm cho ngôn ngữ này; đang dùng giọng đọc trên thiết bị.': 'មិនទាន់មានសំឡេងថតជាភាសានេះទេ កំពុងប្រើសំឡេងឧបករណ៍។',
            'Không thể phát bản ghi âm. Đang thử giọng đọc trên thiết bị.': 'មិនអាចចាក់សំឡេងថតបានទេ កំពុងសាកល្បងសំឡេងឧបករណ៍។',
            'Trình duyệt này không hỗ trợ phát giọng đọc.': 'កម្មវិធីរុករកនេះមិនគាំទ្រការអានសំឡេងទេ។',
            'Không thể phát giọng đọc.': 'មិនអាចចាក់សំឡេងពន្យល់បានទេ។',
            'Chưa có banner trang chủ': 'មិនទាន់មានបដាទំព័រដើមទេ',
            'Thêm banner': 'បន្ថែមបដា',
            'Tên khách tham quan': 'ឈ្មោះអ្នកទស្សនា',
            'Email': 'អ៊ីមែល',
            'Số điện thoại': 'លេខទូរស័ព្ទ',
            'Số người': 'ចំនួនមនុស្ស',
            'Ngày tham quan': 'កាលបរិច្ឆេទទស្សនា',
            'Ghi chú': 'កំណត់ចំណាំ',
            'Gửi đăng ký': 'ដាក់ស្នើការចុះឈ្មោះ',
            'Gửi đánh giá': 'ផ្ញើមតិយោបល់',
            'Nội dung đánh giá': 'ខ្លឹមសារមតិយោបល់',
            'Cảm ơn bạn đã gửi đánh giá.': 'សូមអរគុណដែលបានផ្ញើមតិយោបល់។',
            'Không tìm thấy hiện vật.': 'រកមិនឃើញវត្ថុតាំងពិព័រណ៍ទេ។',
            'Không có kết quả phù hợp.': 'មិនមានលទ្ធផលដែលត្រូវគ្នាទេ។',
            'Không có gợi ý phù hợp.': 'មិនមានការណែនាំដែលត្រូវគ្នាទេ។',
            'Không thể tải gợi ý. Bạn vẫn có thể nhấn Tìm kiếm.': 'មិនអាចផ្ទុកការណែនាំបានទេ។ អ្នកនៅតែអាចចុចស្វែងរកបាន។',
            'Đang tải...': 'កំពុងផ្ទុក...',
            'Đã cập nhật': 'បានធ្វើបច្ចុប្បន្នភាព',
            'Ngày gửi': 'កាលបរិច្ឆេទផ្ញើ',
            'Không có email': 'គ្មានអ៊ីមែល',
            'Không có': 'គ្មាន',
            'Không có ý kiến thêm.': 'គ្មានមតិបន្ថែមទេ។',
            'Chưa có nội dung.': 'មិនទាន់មានខ្លឹមសារទេ។',
            'Khảo sát:': 'ស្ទង់មតិ៖',
            'Ảnh đánh giá': 'រូបភាពមតិយោបល់',
            'Chọn xóa để gỡ một đánh giá khỏi website. Thao tác này không thể hoàn tác.': 'ជ្រើសរើសលុប ដើម្បីយកមតិយោបល់ចេញពីគេហទំព័រ។ សកម្មភាពនេះមិនអាចត្រឡប់វិញបានទេ។',
            'Bạn có chắc muốn xóa đánh giá này?': 'តើអ្នកប្រាកដថាចង់លុបមតិយោបល់នេះឬទេ?',
            'Thao tác': 'សកម្មភាព',
            'Trạng thái': 'ស្ថានភាព',
            'Phân công': 'ការបែងចែក',
            'Lịch': 'កាលវិភាគ',
            'Chất liệu': 'សម្ភារៈ',
            'Niên đại': 'កាលសម័យ',
            'Danh mục': 'ប្រភេទ',
            'Tất cả danh mục': 'គ្រប់ប្រភេទ',
            '-- Tất cả danh mục --': '-- គ្រប់ប្រភេទ --',
            'hiện vật': 'វត្ថុតាំងពិព័រណ៍',
            'Sắp xếp hiện vật': 'តម្រៀបវត្ថុតាំងពិព័រណ៍',
            'Mới nhất': 'ថ្មីបំផុត',
            'A đến Z': 'A ដល់ Z',
            'Z đến A': 'Z ដល់ A',
            'Không thể đọc kết quả tìm hiện vật từ CSDL.': 'មិនអាចអានលទ្ធផលស្វែងរកវត្ថុតាំងពីមូលដ្ឋានទិន្នន័យបានទេ។',
            'Không thể tìm hiện vật trong CSDL lúc này.': 'មិនអាចស្វែងរកវត្ថុតាំងក្នុងមូលដ្ឋានទិន្នន័យបានទេនៅពេលនេះ។',
            'Không thể tải danh sách hiện vật từ CSDL lúc này.': 'មិនអាចផ្ទុកបញ្ជីវត្ថុតាំងពីមូលដ្ឋានទិន្នន័យបានទេនៅពេលនេះ។',
            'Thông tin hiện vật': 'ព័ត៌មានវត្ថុតាំងពិព័រណ៍',
            'Danh sách hiện vật': 'បញ្ជីវត្ថុតាំងពិព័រណ៍',
            'Danh sách sự kiện': 'បញ្ជីព្រឹត្តិការណ៍',
            'Đăng ký': 'ការចុះឈ្មោះ',
            'Tìm kiếm sự kiện': 'ស្វែងរកព្រឹត្តិការណ៍',
            'Tìm kiếm sự kiện...': 'ស្វែងរកព្រឹត្តិការណ៍...',
            'Tìm kiếm hiện vật...': 'ស្វែងរកវត្ថុតាំង...',
            'Xóa tìm kiếm': 'សម្អាតការស្វែងរក',
            'Không tìm thấy kết quả.': 'រកមិនឃើញលទ្ធផលទេ។',
            'Không thể tìm dữ liệu lúc này.': 'មិនអាចស្វែងរកទិន្នន័យបានទេនៅពេលនេះ។',
            'Không thể tải dữ liệu lúc này.': 'មិនអាចផ្ទុកទិន្នន័យបានទេនៅពេលនេះ។',
            'Vui lòng cung cấp thông tin để chúng tôi chuẩn bị đón tiếp.': 'សូមផ្តល់ព័ត៌មានរបស់អ្នក ដើម្បីឱ្យយើងខ្ញុំអាចរៀបចំទទួលស្វាគមន៍។',
            'Banner trang chủ': 'បដាទំព័រដើម',
            'Banner sự kiện': 'បដាព្រឹត្តិការណ៍',
            'Tải ảnh lên': 'ផ្ទុករូបភាពឡើង',
            'Tải tệp lên': 'ផ្ទុកឯកសារឡើង',
            'Thêm mới': 'បន្ថែមថ្មី',
            'Lưu': 'រក្សាទុក',
            'Cập nhật': 'ធ្វើបច្ចុប្បន្នភាព',
            'Hình ảnh': 'រូបភាព',
            'Chọn danh mục': 'ជ្រើសរើសប្រភេទ',
            'Chọn tình trạng': 'ជ្រើសរើសស្ថានភាព',
            'Ngày tham quan không được là ngày trong quá khứ.': 'កាលបរិច្ឆេទទស្សនាមិនអាចជាថ្ងៃកន្លងមកបានទេ។',
            'Vui lòng điền đầy đủ các trường bắt buộc (*).': 'សូមបំពេញវាលដែលត្រូវការ (*) ឱ្យបានគ្រប់គ្រាន់។',
            'Vui lòng nhập đầy đủ thông tin.': 'សូមបញ្ចូលព័ត៌មានឱ្យបានពេញលេញ។',
            'Không thể lưu đăng ký tham quan. Vui lòng thử lại.': 'មិនអាចរក្សាទុកការចុះឈ្មោះទស្សនាបានទេ។ សូមព្យាយាមម្តងទៀត។',
            'Chưa có dữ liệu.': 'មិនមានទិន្នន័យទេ។',
            'Không có dữ liệu truy cập.': 'មិនមានទិន្នន័យចូលមើលទេ។',
            'Số liệu ước tính dựa trên cookie ẩn danh của trình duyệt; website không lưu tên, email hoặc địa chỉ IP.': 'ទិន្នន័យប៉ាន់ស្មានប្រើ cookie អនាមិករបស់កម្មវិធីរុករក។ គេហទំព័រមិនរក្សាទុកឈ្មោះ អ៊ីមែល ឬអាសយដ្ឋាន IP ទេ។',
            'Khoảng 30 ngày gần nhất': 'ប្រហែល ៣០ ថ្ងៃចុងក្រោយ',
            'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long tựa như một cuốn sử thi sống động, gìn giữ trọn vẹn tinh hoa của đồng bào Khmer Nam Bộ. Nơi đây cất giữ cả một bầu trời ký ức từ tiếng nhạc ngũ âm ngân vang, cho đến những trang kinh cổ khắc trên lá buông nhuốm màu thời gian. Không chỉ là nhịp cầu kết nối quá khứ với hiện tại, bảo tàng còn là niềm tự hào sâu sắc, nơi bồi đắp tình yêu quê hương và lan tỏa nét đẹp văn hóa độc đáo.': 'សារមន្ទីរវប្បធម៌ជនជាតិខ្មែរខេត្តវិញឡុងប្រៀបដូចជាប្រវត្តិសាស្ត្ររស់ ដែលថែរក្សាសម្បត្តិដ៏មានតម្លៃរបស់សហគមន៍ខ្មែរភាគខាងត្បូង។ ទីនេះរក្សាទុកអនុស្សាវរីយ៍ជាច្រើន ចាប់ពីសំឡេងភ្លេងពិណពាទ្យប្រាំសូរដ៏ពិរោះ រហូតដល់គម្ពីរបុរាណចារលើស្លឹករឹត។ សារមន្ទីរភ្ជាប់អតីតកាលនិងបច្ចុប្បន្ន ជាប្រភពមោទនភាព បណ្តុះសេចក្តីស្រឡាញ់ចំពោះមាតុភូមិ និងផ្សព្វផ្សាយវប្បធម៌ដ៏ពិសេស។',
            'Thông qua các hiện vật và không gian trưng bày, khách tham quan có dịp tìm hiểu về đời sống, phong tục, tín ngưỡng, nghệ thuật và sự sáng tạo của cộng đồng Khmer. Bảo tàng cũng là điểm gặp gỡ giữa di sản với công chúng, góp phần lan tỏa tình yêu và ý thức gìn giữ bản sắc văn hóa dân tộc.': 'តាមរយៈវត្ថុតាំង និងសាលពិព័រណ៍ អ្នកទស្សនាអាចស្វែងយល់ពីជីវិត ទំនៀមទម្លាប់ ជំនឿ សិល្បៈ និងភាពច្នៃប្រឌិតរបស់សហគមន៍ខ្មែរ។ សារមន្ទីរភ្ជាប់បេតិកភណ្ឌជាមួយសាធារណជន និងលើកទឹកចិត្តឱ្យថែរក្សាអត្តសញ្ញាណវប្បធម៌។',
            'Được khởi công và khánh thành vào ngày 26 tháng 8 năm 1995 từ tâm huyết bảo tồn di sản của Đảng bộ, chính quyền và đồng bào Khmer. Bảo tàng Văn hóa Dân tộc Khmer đã trải qua một hành trình phát triển đầy ý nghĩa, từ những ngày đầu sưu tầm các hiện vật sinh hoạt, trang phục, nhạc cụ hay tư liệu chữ viết cổ trên lá buông, bảo tàng nay đã khoác lên mình một diện mạo khang trang nhưng vẫn gìn giữ trọn vẹn giá trị truyền thống. Trải qua thời gian, nơi đây không chỉ đón tiếp hàng triệu lượt khách tham quan và đóng góp lớn cho du lịch văn hóa, mà còn đóng vai trò là nhịp cầu thắt chặt khối đoàn kết các dân tộc Kinh - Khmer - Hoa.': 'សារមន្ទីរបានបើកសម្ពោធនៅថ្ងៃទី២៦ ខែសីហា ឆ្នាំ១៩៩៥ ដោយមានបំណងថែរក្សាបេតិកភណ្ឌរបស់ប្រជាជនខ្មែរ។ ចាប់ពីការប្រមូលវត្ថុប្រើប្រាស់ សម្លៀកបំពាក់ ឧបករណ៍តន្ត្រី និងឯកសារស្លឹករឹតបុរាណ សារមន្ទីរបានរីកចម្រើន និងបន្តរក្សាតម្លៃប្រពៃណី។ សារមន្ទីរបានទទួលភ្ញៀវទេសចររាប់លាននាក់ ជួយលើកស្ទួយទេសចរណ៍វប្បធម៌ និងពង្រឹងសាមគ្គីភាពរវាងសហគមន៍កិញ ខ្មែរ និងចិន។',
            'Bảo tàng được hình thành với mong muốn gìn giữ, nghiên cứu và giới thiệu di sản văn hóa Khmer Nam Bộ, để những giá trị truyền thống được trân trọng và tiếp nối qua các thế hệ.': 'សារមន្ទីរត្រូវបានបង្កើតឡើងដើម្បីថែរក្សា សិក្សា និងផ្សព្វផ្សាយបេតិកភណ្ឌវប្បធម៌ខ្មែរភាគខាងត្បូង ដើម្បីឱ្យតម្លៃប្រពៃណីត្រូវបានគោរព និងបន្តទៅជំនាន់ក្រោយ។',
            'Thông qua các hiện vật và không gian trưng bày, khách tham quan có dịp tìm hiểu về đời sống, phong tục, tín ngឹម ngưỡng, nghệ thuật và sự sáng tạo của cộng đồng Khmer. Bảo tàng cũng là điểm gặp gỡ giữa di sản với công chúng, góp phần lan tỏa tình yêu và ý thức gìn giữ bản sắc văn hóa dân tộc.': 'តាមរយៈវត្ថុតាំង និងសាលពិព័រណ៍ អ្នកទស្សនាអាចស្វែងយល់ពីជីវិត ទំនៀមទម្លាប់ ជំនឿ សិល្បៈ និងភាពច្នៃប្រឌិតរបស់សហគមន៍ខ្មែរ។ សារមន្ទីរភ្ជាប់បេតិកភណ្ឌជាមួយសាធារណជន និងលើកទឹកចិត្តឱ្យថែរក្សាអត្តសញ្ញាណវប្បធម៌។',
            'Vĩnh Long là một trong những địa phương có đông đảo đồng bào dân tộc Khmer sinh sống nhất tại khu vực Đồng bằng sông Cửu Long với những ngôi chùa Nam tông mang kiến trúc độc đáo và một kho tàng di sản văn hóa phi vật thể vô cùng phong phú. Để bảo tồn, gìn giữ và phát huy những giá trị truyền thống tốt đẹp đó, Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long đã được thành lập. Nằm tọa lạc trong danh thắng Ao Bà Om, bảo tàng gây ấn tượng mạnh mẽ với du khách ngay từ cái nhìn đầu tiên nhờ lối kiến trúc hài hòa truyền thống của đồng bào Khmer. Nơi đây không chỉ là điểm tham quan du lịch, văn hóa mà còn là trung tâm nghiên cứu, giáo dục truyền thống lịch sử, giúp các thế hệ hôm nay và mai sau thêm tự hào về bản sắc văn hóa của dân tộc mình.': 'ខេត្តវិញឡុងមានសហគមន៍ជនជាតិខ្មែររស់នៅយ៉ាងច្រើនក្នុងតំបន់ដីសណ្ដទន្លេមេគង្គ មានវត្តព្រះពុទ្ធសាសនាថេរវាទដែលមានស្ថាបត្យកម្មពិសេស និងបេតិកភណ្ឌវប្បធម៌អរូបីដ៏សម្បូរបែប។ សារមន្ទីរវប្បធម៌ជនជាតិខ្មែរខេត្តវិញឡុងត្រូវបានបង្កើតឡើងដើម្បីថែរក្សា និងលើកតម្កើងប្រពៃណីទាំងនេះ។ សារមន្ទីរស្ថិតនៅតំបន់ទេសភាពអូរបាអូម និងមានស្ថាបត្យកម្មតាមប្រពៃណីខ្មែរ។ ទីនេះជាកន្លែងទេសចរណ៍វប្បធម៌ និងជាមជ្ឈមណ្ឌលសិក្សាស្រាវជ្រាវ ដែលជួយឱ្យជំនាន់បច្ចុប្បន្ន និងអនាគតមានមោទនភាពចំពោះអត្តសញ្ញាណរបស់ខ្លួន។'
        }
    };

    const eventDescriptionTranslations = [
        {
            source: '- Thời gian: Vào rằm tháng 10 âm lịch hoặc đầu tháng 12 dương lịch. - Ý nghĩa: Tạ ơn thần mặt trăng đã bảo vệ mùa màng, đem lại thời tiết tốt và cây trái tươi tốt cho người nông dân. - Hoạt động: Đêm rằm, mọi người bày mâm cỗ gồm lễ vật chính là cốm dẹp, dừa tươi, khoai, chuối... Để hướng về mặt trăng làm lễ cúng, người lớn sẽ đút cốm dẹp cho trẻ em và hỏi ước nguyện của chúng. Lễ hội vô cùng rực rỡ với các hoạt động như đua ghe Ngo trên sông, thả đèn nước và thả đèn gió lên bầu trời.',
            en: '- Time: On the full moon of the tenth lunar month or in early December in the Gregorian calendar.\n\n- Significance: The festival gives thanks to the Moon deity for protecting crops, bringing favorable weather, and helping farmers’ fruit trees flourish.\n\n- Activities: On the full-moon night, families prepare offerings, especially flattened rice, fresh coconut, potatoes, and bananas. During the moon ceremony, adults feed flattened rice to children and ask about their wishes. The festival features Ngo boat races, floating lanterns on the river, and sky lanterns.',
            km: '- ពេលវេលា៖ ប្រារព្ធនៅថ្ងៃពេញបូណ៌មីនៃខែទី១០ តាមចន្ទគតិ ឬនៅដើមខែធ្នូ តាមប្រតិទិនសកល។\n\n- អត្ថន័យ៖ ពិធីបុណ្យនេះធ្វើឡើងដើម្បីថ្លែងអំណរគុណដល់ព្រះចន្ទ ដែលបានការពារដំណាំ នាំមកនូវអាកាសធាតុល្អ និងជួយឱ្យដំណាំហូបផ្លែរបស់កសិករលូតលាស់ល្អ។\n\n- សកម្មភាព៖ នៅយប់ពេញបូណ៌មី គ្រួសារនានារៀបចំគ្រឿងសក្ការៈ ជាពិសេសអង្ករបុក ដូងស្រស់ ដំឡូង និងចេក។ ក្នុងពិធីសែនព្រះចន្ទ មនុស្សចាស់បញ្ចុកអង្ករបុកដល់ក្មេងៗ ហើយសួរអំពីបំណងប្រាថ្នារបស់ពួកគេ។ ពិធីបុណ្យមានការប្រណាំងទូកង លែងប្រទីបលើទឹក និងបង្ហោះគោមឡើងលើមេឃ។'
        },
        {
            source: '- Thời gian: Với đồng bào Khmer Nam Bộ, Lễ Chôl Vôsa (Lễ Nhập hạ) vô cùng quan trọng diễn ra ngày 15 tháng 6 âm lịch hằng năm (thường kéo dài trong 3 tháng mùa mưa, từ rằm tháng 6 đến rằm tháng 9 âm lịch). Hằng năm bà con lại tổ chức Lễ Nhập hạ, cầu cho mưa thuận gió hòa, gia đình yên vui hạnh phúc. - Ý nghĩa: Đây là nghi lễ tôn giáo quan trọng trong Phật giáo Nam tông của người Khmer, đánh dấu thời điểm bắt đầu mùa an cư kiết hạ của các vị chư tăng (sư sãi). Trong 3 tháng mùa mưa, các vị sư sẽ tập trung tại chùa để tịnh tu, trau dồi kinh luật, không đi lại hay ngủ nghỉ ở bên ngoài nhằm tránh dẫm đạp lên côn trùng và lúa mạ của người dân. Đây cũng là dịp để đồng bào Phật tử dâng cúng vật phẩm, nến lớn, thực phẩm để hỗ trợ các sư. - Hoạt động: Lễ Nhập hạ gồm 2 ngày chính. Ngày thứ nhất diễn ra vào buổi chiều, bà con sẽ đem lễ vật đến chùa để làm lễ. Người ta thắp những cây nến rất lớn trong chùa, những ngôi chùa trở nên lung linh huyền ảo. Ngày thứ hai, bà con đem cơm, nước, gạo đến chùa dâng lên sư sãi để cầu siêu cho người quá cố và cầu bình an, hạnh phúc cho phum sóc.',
            en: '- Time: For Khmer communities in southern Vietnam, Chôl Vôsa (the Buddhist Retreat Ceremony) is an important annual celebration held on the 15th day of the sixth lunar month. It marks the start of the three-month rainy-season retreat, from the full moon of the sixth to the full moon of the ninth lunar month. Families pray for favorable rain and wind, and for peace and happiness at home.\n\n- Significance: This important Theravada Buddhist rite marks the beginning of the monks’ three-month retreat. During this period, monks stay at the pagoda to study and deepen their practice, avoiding travel and overnight stays elsewhere so they do not harm insects or villagers’ rice seedlings. Buddhist families also offer supplies, large candles, and food to support the monks.\n\n- Activities: The ceremony takes place over two main days. On the first afternoon, families bring offerings to the pagoda, where large candles are lit and the temple glows. On the second day, they bring cooked rice, water, and rice to the monks to dedicate merit to the deceased and pray for peace and happiness for their communities.',
            km: '- ពេលវេលា៖ សម្រាប់សហគមន៍ខ្មែរភាគខាងត្បូងនៃប្រទេសវៀតណាម ពិធីចូលវស្សា (ចុលវស្សា) ជាពិធីបុណ្យប្រចាំឆ្នាំដ៏សំខាន់ ដែលប្រារព្ធនៅថ្ងៃទី១៥ ខែទី៦ តាមចន្ទគតិ។ ពិធីនេះចាប់ផ្តើមរដូវចូលវស្សារយៈពេលបីខែ ចាប់ពីថ្ងៃពេញបូណ៌មីខែទី៦ ដល់ថ្ងៃពេញបូណ៌មីខែទី៩។ ប្រជាជនបួងសួងសុំឱ្យមានភ្លៀងខ្យល់អំណោយផល និងសុខសាន្តសុភមង្គលក្នុងគ្រួសារ។\n\n- អត្ថន័យ៖ ពិធីសាសនាដ៏សំខាន់នេះក្នុងព្រះពុទ្ធសាសនាថេរវាទ សម្គាល់ការចាប់ផ្តើមរដូវគង់ចាំព្រះវស្សារយៈពេលបីខែរបស់ព្រះសង្ឃ។ ក្នុងអំឡុងពេលនេះ ព្រះសង្ឃគង់នៅវត្ត ដើម្បីសិក្សាព្រះធម៌ និងបំពេញការប្រតិបត្តិ ដោយមិនធ្វើដំណើរ ឬស្នាក់នៅខាងក្រៅ ដើម្បីកុំឱ្យប៉ះពាល់ដល់សត្វល្អិត និងសំណាបស្រូវរបស់ប្រជាជន។ ពុទ្ធបរិស័ទក៏នាំយកសម្ភារៈ ទៀនធំៗ និងអាហារទៅប្រគេនព្រះសង្ឃផងដែរ។\n\n- សកម្មភាព៖ ពិធីមានពីរថ្ងៃសំខាន់។ នៅរសៀលថ្ងៃដំបូង ប្រជាជននាំគ្រឿងសក្ការៈទៅវត្ត ហើយដុតទៀនធំៗ ធ្វើឱ្យវត្តមានពន្លឺស្រស់ស្អាត។ នៅថ្ងៃទីពីរ ប្រជាជននាំបាយ ទឹក និងអង្ករទៅប្រគេនព្រះសង្ឃ ដើម្បីឧទ្ទិសកុសលដល់អ្នកស្លាប់ និងបួងសួងសុំសេចក្តីសុខ សុភមង្គលដល់សហគមន៍។'
        },
        {
            source: '- Thời gian: Khoảng giữa tháng 4 dương lịch hằng năm thường diễn ra trong 3 ngày. - Ý nghĩa: Là tết cổ truyền lớn nhất của người Khmer, mừng năm mới theo lịch cổ truyền, tưởng nhớ tổ tiên và đánh dấu thời điểm chuyển giao giữa mùa nắng, mùa mưa, cầu cho mưa thuận gió hòa và đón chào năm mới may mắn. - Hoạt động: Lễ tắm Phật (dùng nước thơm vẩy lên tượng Phật), đắp núi cát tại chùa để tích phước và cầu bình an, tụng kinh chúc phúc và các trò chơi dân gian tại chùa và các phum sóc.',
            en: '- Time: Usually held for three days around mid-April each year.\n\n- Significance: The Khmer New Year is the community’s largest traditional holiday. It welcomes the new year according to the traditional calendar, honors ancestors, and marks the transition between the dry and rainy seasons. People pray for favorable weather and a fortunate year ahead.\n\n- Activities: Ceremonies include bathing Buddha images with fragrant water, building sand mounds at pagodas to gain merit and pray for peace, chanting blessings, and playing folk games at pagodas and in local communities.',
            km: '- ពេលវេលា៖ ជាទូទៅប្រារព្ធរយៈពេលបីថ្ងៃ នៅប្រហែលពាក់កណ្តាលខែមេសា ជារៀងរាល់ឆ្នាំ។\n\n- អត្ថន័យ៖ បុណ្យចូលឆ្នាំថ្មីខ្មែរគឺជាពិធីបុណ្យប្រពៃណីដ៏ធំបំផុតរបស់ជនជាតិខ្មែរ។ ពិធីនេះអបអរឆ្នាំថ្មីតាមប្រតិទិនប្រពៃណី រំឭកដល់បុព្វបុរស និងសម្គាល់ការផ្លាស់ប្តូររដូវប្រាំងទៅរដូវវស្សា។ ប្រជាជនបួងសួងសុំអាកាសធាតុអំណោយផល និងសំណាងល្អក្នុងឆ្នាំថ្មី។\n\n- សកម្មភាព៖ មានពិធីស្រង់ព្រះដោយទឹកក្រអូប កសាងភ្នំខ្សាច់នៅវត្តដើម្បីកុសល និងសុំសេចក្តីសុខ សូត្រមន្តជូនពរ និងលេងល្បែងប្រជាប្រិយនៅតាមវត្ត និងសហគមន៍។'
        },
        {
            source: '- Thời gian: Thường diễn ra trong tháng 8 hoặc tháng 9 âm lịch kéo dài khoảng 15 ngày. - Ý nghĩa: Là lễ hội mang đậm đạo lý \"uống nước nhớ nguồn\", tưởng nhớ công ơn cha mẹ, tổ tiên và hương linh những người đã khuất (tương tự như lễ Vu Lan của người Kinh). - Hoạt động: Con cháu quây quần chuẩn bị mâm cơm cúng gia tiên tại nhà, sau đó mang lễ vật đặc biệt là bánh gừng, bánh tét lên chùa dâng sãi để cầu siêu cho người thân quá cố. Ở một số nơi như An Giang, lễ hội này còn gắn liền với hội đua bò Bảy Núi rất náo nhiệt.',
            en: '- Time: Usually held for about 15 days in the eighth or ninth lunar month.\n\n- Significance: This festival reflects the value of remembering and honoring one’s roots. It pays tribute to parents and ancestors and remembers the spirits of the departed, similar to the Vu Lan festival observed by the Kinh people.\n\n- Activities: Families gather at home to prepare offerings for their ancestors, then bring offerings—especially ginger cakes and sticky-rice cakes—to the pagoda for the monks to dedicate merit to deceased relatives. In places such as An Giang, the festival also coincides with the lively Bay Nui ox-racing event.',
            km: '- ពេលវេលា៖ ជាទូទៅប្រារព្ធប្រហែល១៥ថ្ងៃ ក្នុងខែទី៨ ឬខែទី៩ តាមចន្ទគតិ។\n\n- អត្ថន័យ៖ ពិធីបុណ្យនេះបង្ហាញពីគុណធម៌នៃការដឹងគុណ និងនឹករឭកដល់ប្រភពដើម។ ប្រជាជនគោរពដឹងគុណចំពោះមាតាបិតា បុព្វបុរស និងឧទ្ទិសកុសលដល់វិញ្ញាណក្ខន្ធអ្នកដែលបានចែកឋាន ស្រដៀងនឹងពិធីបុណ្យវូឡានរបស់ជនជាតិកិញ។\n\n- សកម្មភាព៖ កូនចៅជួបជុំគ្នារៀបចំម្ហូបសែនបុព្វបុរសនៅផ្ទះ បន្ទាប់មកនាំគ្រឿងសក្ការៈ ជាពិសេសនំខ្ញី និងនំបាញ់តែត ទៅវត្តប្រគេនព្រះសង្ឃ ដើម្បីឧទ្ទិសកុសលដល់សាច់ញាតិដែលបានស្លាប់។ នៅតំបន់ខ្លះដូចជាអានយ៉ាង ពិធីបុណ្យនេះក៏ភ្ជាប់ជាមួយការប្រណាំងគោបៃនូយដ៏អ៊ូអរផងដែរ។'
        }
    ];

    const originalText = new WeakMap();
    const originalAttributes = new WeakMap();
    const machineTextState = new WeakMap();
    const normalizedTranslationDictionaries = new WeakMap();
    const machineTranslationCache = new Map();
    const pendingMachineTranslations = new Map();
    const machineTranslationQueue = [];
    const originalDocumentTitle = document.title;
    let activeLanguage = 'vi';
    let activeMachineRequests = 0;
    let machineNoticeTimer = null;
    const machineTranslationNotice = {
        vi: 'Một số nội dung chưa dịch được. Vui lòng thử lại sau.',
        en: 'Some content could not be translated. Please try again later.',
        km: 'មិនអាចបកប្រែខ្លឹមសារមួយចំនួនបានទេ។ សូមព្យាយាមម្តងទៀតនៅពេលក្រោយ។'
    };

    function normalize(value) {
        return value.normalize('NFC').replace(/[\u200B-\u200D\uFEFF]/g, '').replace(/\s+/g, ' ').trim();
    }

    function getDictionaryTranslation(dictionary, value) {
        const normalizedValue = normalize(value);
        if (Object.prototype.hasOwnProperty.call(dictionary, normalizedValue)) {
            return dictionary[normalizedValue];
        }

        let normalizedDictionary = normalizedTranslationDictionaries.get(dictionary);
        if (!normalizedDictionary) {
            normalizedDictionary = new Map();
            Object.keys(dictionary).forEach(function (key) {
                normalizedDictionary.set(normalize(key).toLocaleLowerCase(), dictionary[key]);
            });
            normalizedTranslationDictionaries.set(dictionary, normalizedDictionary);
        }
        return normalizedDictionary.get(normalizedValue.toLocaleLowerCase());
    }

    function translateArtifactPeriod(value, language) {
        if (language === 'vi') {
            return null;
        }
        const period = value.trim().match(/^(Đầu|Giữa|Cuối)?\s*thế k(?:ỷ|ỉ)\s+(VIII|XX|XIX|XVIII|X|IX|IV|V|I|\d+)$/i);
        if (!period) {
            return null;
        }
        const century = {
            I: '1',
            IV: '4',
            V: '5',
            IX: '9',
            X: '10',
            XVIII: '18',
            XIX: '19',
            XX: '20',
            VIII: '8'
        }[period[2].toUpperCase()] || period[2];
        const qualifier = (period[1] || '').toLowerCase();
        if (language === 'en') {
            const lastTwoDigits = Number(century) % 100;
            const lastDigit = Number(century) % 10;
            const suffix = lastTwoDigits >= 11 && lastTwoDigits <= 13
                ? 'th'
                : (lastDigit === 1 ? 'st' : (lastDigit === 2 ? 'nd' : (lastDigit === 3 ? 'rd' : 'th')));
            const translatedQualifier = qualifier === 'đầu' ? 'Early ' : (qualifier === 'giữa' ? 'Mid-' : (qualifier === 'cuối' ? 'Late ' : ''));
            return translatedQualifier + century + suffix + ' century';
        }
        const translatedQualifier = qualifier === 'đầu' ? 'ដើម' : (qualifier === 'giữa' ? 'ពាក់កណ្តាល' : (qualifier === 'cuối' ? 'ចុង' : ''));
        return translatedQualifier + 'សតវត្សទី ' + century;
    }

    function translateArtifactMetadata(value, language) {
        if (language === 'vi') {
            return null;
        }
        const normalized = normalize(value);
        const metadataLabels = ['Chất liệu:', 'Chât liệu:', 'Niên đại:', 'Nguồn gốc:', 'Họa sĩ:'];
        if (!metadataLabels.some(label => normalized.includes(label))) {
            return null;
        }

        const materials = language === 'en'
            ? {
                'Đá sa thạch': 'Sandstone',
                'Gỗ da': 'Wood and animal hide',
                'Đá': 'Stone',
                'Gỗ': 'Wood',
                'Tre': 'Bamboo',
                'Giấy': 'Paper',
                'Đồng': 'Bronze',
                'Lá buông': 'Palm leaf'
            }
            : {
                'Đá sa thạch': 'ថ្មភក់',
                'Gỗ da': 'ឈើ និងស្បែកសត្វ',
                'Đá': 'ថ្ម',
                'Gỗ': 'ឈើ',
                'Tre': 'ឫស្សី',
                'Giấy': 'ក្រដាស',
                'Đồng': 'សំរឹទ្ធ',
                'Lá buông': 'ស្លឹករឹត'
            };
        const labels = language === 'en'
            ? {
                'Chất liệu': 'Material',
                'Chât liệu': 'Material',
                'Niên đại': 'Period',
                'Nguồn gốc': 'Origin',
                'Họa sĩ': 'Artist'
            }
            : {
                'Chất liệu': 'សម្ភារៈ',
                'Chât liệu': 'សម្ភារៈ',
                'Niên đại': 'កាលសម័យ',
                'Nguồn gốc': 'ប្រភពដើម',
                'Họa sĩ': 'សិល្បករ'
            };
        const originTerms = language === 'en'
            ? [
                [/(^|[\s,])(thị trấn)(?=[\s,])/giu, 'township'],
                [/(^|[\s,])(nay là)(?=[\s,])/giu, 'now in'],
                [/(^|[\s,])(ấp)(?=[\s,])/giu, 'hamlet'],
                [/(^|[\s,])(xã)(?=[\s,])/giu, 'commune'],
                [/(^|[\s,])(huyện)(?=[\s,])/giu, 'district'],
                [/(^|[\s,])(tỉnh)(?=[\s,])/giu, 'province'],
                [/(^|[\s,])(khóm)(?=[\s,])/giu, 'neighborhood'],
                [/(^|[\s,])(phường)(?=[\s,])/giu, 'ward'],
                [/(^|[\s,])(chùa)(?=[\s,])/giu, 'pagoda'],
                [/(^|[\s,])(của ông)(?=[\s,])/giu, 'donated by Mr.'],
                [/(^|[\s,])(của bà)(?=[\s,])/giu, 'donated by Ms.'],
                [/(^|[\s,])(của)(?=[\s,])/giu, 'from'],
            ]
            : [
                [/(^|[\s,])(thị trấn)(?=[\s,])/giu, 'ក្រុង'],
                [/(^|[\s,])(nay là)(?=[\s,])/giu, 'បច្ចុប្បន្នជា'],
                [/(^|[\s,])(ấp)(?=[\s,])/giu, 'ភូមិ'],
                [/(^|[\s,])(xã)(?=[\s,])/giu, 'ឃុំ'],
                [/(^|[\s,])(huyện)(?=[\s,])/giu, 'ស្រុក'],
                [/(^|[\s,])(tỉnh)(?=[\s,])/giu, 'ខេត្ត'],
                [/(^|[\s,])(khóm)(?=[\s,])/giu, 'ភូមិ'],
                [/(^|[\s,])(phường)(?=[\s,])/giu, 'សង្កាត់'],
                [/(^|[\s,])(chùa)(?=[\s,])/giu, 'វត្ត'],
                [/(^|[\s,])(của ông)(?=[\s,])/giu, 'របស់លោក'],
                [/(^|[\s,])(của bà)(?=[\s,])/giu, 'របស់លោកស្រី'],
                [/(^|[\s,])(của)(?=[\s,])/giu, 'របស់'],
            ];
        let translated = value.replace(
            /(^|\r?\n)(Chất liệu|Chât liệu|Niên đại|Nguồn gốc|Họa sĩ):\s*([^\r\n]*)/g,
            function (match, lineStart, label, content) {
                const translatedLabel = labels[label] || label;
                let translatedContent = content;
                if (label === 'Chất liệu' || label === 'Chât liệu') {
                    translatedContent = materials[content.trim()] || content;
                } else if (label === 'Niên đại') {
                    translatedContent = translateArtifactPeriod(content, language) || content;
                } else if (label === 'Nguồn gốc') {
                    originTerms.forEach(function (term) {
                        translatedContent = translatedContent.replace(term[0], function (source, prefix, matchedTerm) {
                            const translatedTerm = term[1];
                            const capitalized = matchedTerm[0] === matchedTerm[0].toUpperCase();
                            return prefix + (capitalized
                                ? translatedTerm[0].toUpperCase() + translatedTerm.slice(1)
                                : translatedTerm);
                        });
                    });
                }
                return lineStart + translatedLabel + (language === 'en' ? ': ' : '៖ ') + translatedContent;
            }
        );
        translated = translated
            .replace(/(^|\s)Hiện vật phục chế(?=$|\s)/g, function (match, prefix) {
                return prefix + (language === 'en' ? 'Restored artifact' : 'វត្ថុតាំងដែលបានជួសជុល');
            });
        return translated;
    }

    function getMachineTextState(element) {
        let state = machineTextState.get(element);
        if (state) {
            return state;
        }

        const attribute = element.getAttribute('data-machine-translate-attribute');
        const isTextArea = element instanceof HTMLTextAreaElement;
        const isValueAttribute = attribute === 'value';
        const textNode = !attribute
            && !isTextArea
            && element.childNodes.length === 1
            && element.firstChild.nodeType === Node.TEXT_NODE
            ? element.firstChild
            : null;
        const originalText = isTextArea || isValueAttribute
            ? (element.value || '').trim()
            : (attribute
                ? (element.getAttribute(attribute) || '').trim()
                : (textNode ? textNode.nodeValue : (element.innerText || element.textContent || '')).trim());
        state = {
            attribute: attribute || '',
            originalHtml: element.innerHTML,
            originalText: originalText,
            originalValue: isTextArea || isValueAttribute ? element.value : '',
            originalNodeValue: textNode ? textNode.nodeValue : '',
            textNode: textNode,
            translations: {}
        };
        machineTextState.set(element, state);
        return state;
    }

    function setMachineText(element, state, value) {
        if (state.attribute) {
            element.setAttribute(state.attribute, value);
            if (state.attribute === 'value') {
                element.value = value;
            }
            return;
        }
        if (element instanceof HTMLTextAreaElement) {
            element.value = value;
            return;
        }
        if (state.textNode && state.textNode.parentNode === element) {
            state.textNode.nodeValue = value;
            return;
        }
        element.textContent = value;
        state.textNode = element.firstChild && element.firstChild.nodeType === Node.TEXT_NODE
            ? element.firstChild
            : null;
    }

    function restoreMachineText(element, state) {
        if (state.attribute) {
            element.setAttribute(state.attribute, state.attribute === 'value' ? state.originalValue : state.originalText);
            if (state.attribute === 'value') {
                element.value = state.originalValue;
            }
        } else if (element instanceof HTMLTextAreaElement) {
            element.value = state.originalValue;
        } else if (state.textNode && state.textNode.parentNode === element) {
            state.textNode.nodeValue = state.originalNodeValue;
        } else if (element.innerHTML !== state.originalHtml) {
            element.innerHTML = state.originalHtml;
        }
    }

    function isMachineTextVisible(element) {
        return !element.closest('.modal:not(.show)');
    }

    function splitMachineText(text) {
        const maxBytes = 430;
        const encoder = new TextEncoder();
        const parts = text.split(/(\r?\n+)/);
        const chunks = [];

        parts.forEach(function (part) {
            if (/^\r?\n+$/.test(part)) {
                chunks.push({ text: part, lineBreak: true });
                return;
            }

            let remaining = part.trim();
            while (remaining) {
                const characters = Array.from(remaining);
                let byteLength = 0;
                let limit = characters.length;
                for (let index = 0; index < characters.length; index += 1) {
                    byteLength += encoder.encode(characters[index]).length;
                    if (byteLength > maxBytes) {
                        limit = index;
                        break;
                    }
                }

                if (limit === characters.length) {
                    chunks.push({ text: remaining, lineBreak: false });
                    break;
                }

                let cut = limit;
                for (let index = limit - 1; index > Math.floor(limit / 2); index -= 1) {
                    if (/\s/u.test(characters[index])) {
                        cut = index;
                        break;
                    }
                }
                if (cut < 1) {
                    cut = limit;
                }
                const chunk = characters.slice(0, cut).join('').trim();
                if (chunk) {
                    chunks.push({ text: chunk, lineBreak: false });
                }
                remaining = characters.slice(cut).join('').trim();
            }
        });
        return chunks;
    }

    function decodeTranslation(value) {
        const decoder = document.createElement('textarea');
        decoder.innerHTML = value;
        return decoder.value;
    }

    function drainMachineTranslationQueue() {
        while (activeMachineRequests < 3 && machineTranslationQueue.length > 0) {
            const request = machineTranslationQueue.shift();
            if (request.language !== activeLanguage) {
                request.reject(Object.assign(new Error('Language changed'), { name: 'AbortError' }));
                continue;
            }

            activeMachineRequests += 1;
            const url = new URL('https://api.mymemory.translated.net/get');
            url.searchParams.set('q', request.text);
            url.searchParams.set('langpair', 'vi|' + request.language);
            url.searchParams.set('mt', '1');
            const controller = new AbortController();
            const timeout = window.setTimeout(() => controller.abort(), 12000);

            fetch(url.toString(), { signal: controller.signal, mode: 'cors' })
                .then(function (response) {
                    if (!response.ok) {
                        throw new Error('Translation service returned HTTP ' + response.status);
                    }
                    return response.json();
                })
                .then(function (result) {
                    if (Number(result.responseStatus) !== 200
                        || !result.responseData
                        || typeof result.responseData.translatedText !== 'string') {
                        throw new Error(result.responseDetails || 'Translation service returned no translation');
                    }
                    request.resolve(decodeTranslation(result.responseData.translatedText));
                })
                .catch(request.reject)
                .finally(function () {
                    window.clearTimeout(timeout);
                    activeMachineRequests -= 1;
                    drainMachineTranslationQueue();
                });
        }
    }

    function requestMachineTranslation(text, language) {
        return new Promise(function (resolve, reject) {
            machineTranslationQueue.push({ text: text, language: language, resolve: resolve, reject: reject });
            drainMachineTranslationQueue();
        });
    }

    async function persistentMachineCacheKey(text, language) {
        if (!window.crypto || !window.crypto.subtle || !window.TextEncoder) {
            return null;
        }
        const bytes = new TextEncoder().encode(language + '\u0000' + text);
        const digest = await window.crypto.subtle.digest('SHA-256', bytes);
        return 'museum-machine-translation-v1:' + Array.from(new Uint8Array(digest))
            .map(byte => byte.toString(16).padStart(2, '0'))
            .join('');
    }

    async function translateMachineText(text, language) {
        const memoryKey = language + '\u0000' + text;
        if (machineTranslationCache.has(memoryKey)) {
            return machineTranslationCache.get(memoryKey);
        }
        if (pendingMachineTranslations.has(memoryKey)) {
            return pendingMachineTranslations.get(memoryKey);
        }

        const translationPromise = (async function () {
            const storageKey = await persistentMachineCacheKey(text, language);
            if (storageKey) {
                try {
                    const savedTranslation = localStorage.getItem(storageKey);
                    if (savedTranslation !== null) {
                        machineTranslationCache.set(memoryKey, savedTranslation);
                        return savedTranslation;
                    }
                } catch (error) {
                    console.warn('Could not read the machine translation cache:', error);
                }
            }

            const chunks = splitMachineText(text);
            const translatedParts = [];
            for (const chunk of chunks) {
                if (chunk.lineBreak) {
                    translatedParts.push(chunk.text);
                } else {
                    translatedParts.push(await requestMachineTranslation(chunk.text, language));
                }
            }
            const translatedText = translatedParts.reduce(function (output, part, index) {
                if (index > 0 && !chunks[index].lineBreak && !chunks[index - 1].lineBreak) {
                    return output + ' ' + part;
                }
                return output + part;
            }, '');
            machineTranslationCache.set(memoryKey, translatedText);
            if (storageKey) {
                try {
                    localStorage.setItem(storageKey, translatedText);
                } catch (error) {
                    console.warn('Could not save the machine translation cache:', error);
                }
            }
            return translatedText;
        })();
        pendingMachineTranslations.set(memoryKey, translationPromise);
        try {
            return await translationPromise;
        } finally {
            pendingMachineTranslations.delete(memoryKey);
        }
    }

    function showMachineTranslationNotice() {
        const notice = document.getElementById('machineTranslationNotice');
        if (!notice) {
            return;
        }
        if (notice.firstChild) {
            notice.firstChild.nodeValue = machineTranslationNotice[activeLanguage];
        } else {
            notice.textContent = machineTranslationNotice[activeLanguage];
        }
        notice.classList.remove('d-none');
        window.clearTimeout(machineNoticeTimer);
        machineNoticeTimer = window.setTimeout(() => notice.classList.add('d-none'), 8000);
    }

    function applyMachineTranslations(language) {
        const pendingTranslations = [];
        document.querySelectorAll('[data-machine-translate],[data-machine-translate-attribute]').forEach(
            function (element) {
                const state = getMachineTextState(element);
                if (language === 'vi') {
                    restoreMachineText(element, state);
                    const vietnameseTranslation = translate(state.originalText, language);
                    if (vietnameseTranslation !== state.originalText) {
                        state.translations[language] = vietnameseTranslation;
                        setMachineText(element, state, vietnameseTranslation);
                    }
                    return;
                }
                if (!state.originalText || !isMachineTextVisible(element)) {
                    return;
                }
                const staticTranslation = translate(state.originalText, language);
                if (staticTranslation !== state.originalText) {
                    state.translations[language] = staticTranslation;
                    setMachineText(element, state, staticTranslation);
                    return;
                }
                if (language === 'en' && translations.vi[state.originalText]) {
                    state.translations[language] = state.originalText;
                    setMachineText(element, state, state.originalText);
                    return;
                }
                if (state.translations[language]) {
                    setMachineText(element, state, state.translations[language]);
                    return;
                }

                const pendingTranslation = translateMachineText(state.originalText, language).then(function (translatedText) {
                    if (activeLanguage !== language || !translatedText) {
                        return;
                    }
                    state.translations[language] = translatedText;
                    setMachineText(element, state, translatedText);
                }).catch(function (error) {
                    if (error.name !== 'AbortError' && activeLanguage === language) {
                        console.warn('Could not translate public content:', error);
                        showMachineTranslationNotice();
                    }
                });
                pendingTranslations.push(pendingTranslation);
            }
        );
        return Promise.all(pendingTranslations);
    }

    function translate(value, language) {
        const dictionary = translations[language];
        if (!dictionary) {
            return value;
        }
        const normalized = normalize(value);
        const dictionaryTranslation = getDictionaryTranslation(dictionary, normalized);
        if (dictionaryTranslation) {
            return dictionaryTranslation;
        }
        const eventDescription = eventDescriptionTranslations.find(entry => entry.source === normalized);
        if (eventDescription) {
            return language === 'vi' ? value : (eventDescription[language] || value);
        }
        const artifactPeriod = translateArtifactPeriod(normalized, language);
        if (artifactPeriod !== null) {
            return artifactPeriod;
        }
        const artifactMetadata = translateArtifactMetadata(value, language);
        if (artifactMetadata !== null) {
            return artifactMetadata;
        }
        const carouselLabel = normalized.match(/^Chuyển đến ảnh (\d+)$/);
        if (carouselLabel) {
            if (language === 'vi') {
                return value;
            }
            return language === 'en'
                ? 'Go to image ' + carouselLabel[1]
                : 'ទៅកាន់រូបភាព ' + carouselLabel[1];
        }
        const surveyQuestionLabel = normalized.match(/^Câu (\d+):$/);
        if (surveyQuestionLabel) {
            if (language === 'vi') {
                return value;
            }
            return language === 'en'
                ? 'Question ' + surveyQuestionLabel[1] + ':'
                : 'សំណួរ ' + surveyQuestionLabel[1] + ':';
        }
        const surveyAnswer = normalized.match(/^([A-D])\.\s*(.+)$/);
        const surveyAnswerTranslation = surveyAnswer
            ? getDictionaryTranslation(dictionary, surveyAnswer[2])
            : null;
        if (surveyAnswer && surveyAnswerTranslation) {
            return surveyAnswer[1] + '. ' + surveyAnswerTranslation;
        }
        const hotlineLabel = normalized.match(/^Hotline:\s*(.+)$/);
        if (hotlineLabel) {
            return language === 'en'
                ? 'Museum hotline: ' + hotlineLabel[1]
                : language === 'km'
                    ? 'ទូរស័ព្ទទំនាក់ទំនងសារមន្ទីរ៖ ' + hotlineLabel[1]
                    : 'Hotline: ' + hotlineLabel[1];
        }
        const captureButtonLabel = normalized.match(/^Chụp ảnh (\d+)\/4$/);
        if (captureButtonLabel) {
            if (language === 'vi') {
                return value;
            }
            return language === 'en'
                ? 'Take Photo ' + captureButtonLabel[1] + '/4'
                : 'ថតរូប ' + captureButtonLabel[1] + '/4';
        }
        const retakeButtonLabel = normalized.match(/^Chụp lại ô (\d+)\/4$/);
        if (retakeButtonLabel) {
            if (language === 'vi') {
                return value;
            }
            return language === 'en'
                ? 'Retake Slot ' + retakeButtonLabel[1] + '/4'
                : 'ថតប្រអប់រូបថត ' + retakeButtonLabel[1] + '/4 ឡើងវិញ';
        }
        const photoSlotLabel = normalized.match(/^Ô ảnh (\d+)$/);
        if (photoSlotLabel) {
            if (language === 'vi') {
                return value;
            }
            return language === 'en'
                ? 'Photo Slot ' + photoSlotLabel[1]
                : 'ប្រអប់រូបថត ' + photoSlotLabel[1];
        }
        const photoSlotActionLabel = normalized.match(/^Ô ảnh (\d+), (.+)$/);
        if (photoSlotActionLabel && language === 'en') {
            const action = {
                'chọn để chụp hoặc thay ảnh': 'select to take or replace a photo',
                'đã có ảnh, chạm để chọn ô cần sửa': 'has a photo; tap to select this slot for editing',
                'chạm để chọn ô': 'tap to select this slot'
            }[photoSlotActionLabel[2]];
            if (action) {
                return 'Photo Slot ' + photoSlotActionLabel[1] + ', ' + action;
            }
        }
        if (photoSlotActionLabel && language === 'km') {
            const action = {
                'chọn để chụp hoặc thay ảnh': 'ចុចដើម្បីថត ឬជំនួសរូបភាព',
                'đã có ảnh, chạm để chọn ô cần sửa': 'មានរូបភាពហើយ ចុចដើម្បីជ្រើសរើសប្រអប់នេះកែសម្រួល',
                'chạm để chọn ô': 'ចុចដើម្បីជ្រើសរើសប្រអប់នេះ'
            }[photoSlotActionLabel[2]];
            if (action) {
                return 'ប្រអប់រូបថត ' + photoSlotActionLabel[1] + ', ' + action;
            }
        }
        return value;
    }

    function rememberAttribute(element, attribute) {
        let attributes = originalAttributes.get(element);
        if (!attributes) {
            attributes = {};
            originalAttributes.set(element, attributes);
        }
        if (!(attribute in attributes)) {
            attributes[attribute] = element.getAttribute(attribute);
        }
        return attributes[attribute];
    }

    function applyLanguage(language) {
        activeLanguage = Object.prototype.hasOwnProperty.call(languageLabels, language) ? language : 'vi';
        document.documentElement.lang = activeLanguage === 'km' ? 'km-KH' : (activeLanguage === 'en' ? 'en' : 'vi');
        if (activeLanguage === 'km') {
            document.body.style.fontFamily = '"Noto Sans Khmer", "Khmer OS System", "Noto Sans", sans-serif';
        } else {
            document.body.style.removeProperty('font-family');
        }
        document.querySelectorAll('[data-site-language]').forEach(function (selector) {
            selector.value = activeLanguage;
        });

        const walker = document.createTreeWalker(document.body, NodeFilter.SHOW_TEXT, {
            acceptNode: function (node) {
                if (!node.nodeValue || !node.nodeValue.trim()) {
                    return NodeFilter.FILTER_REJECT;
                }
                const parent = node.parentElement;
                if (!parent || parent.closest('script,style,textarea,[data-no-translate],[data-machine-translate]')) {
                    return NodeFilter.FILTER_REJECT;
                }
                return NodeFilter.FILTER_ACCEPT;
            }
        });
        let node;
        while ((node = walker.nextNode())) {
            if (!originalText.has(node)) {
                originalText.set(node, node.nodeValue);
            }
            const source = originalText.get(node);
            const normalized = normalize(source);
            const leading = source.match(/^\s*/)[0];
            const trailing = source.match(/\s*$/)[0];
            const translated = translate(source, activeLanguage);
            node.nodeValue = translated === source ? source : leading + translated.trim() + trailing;
        }

        document.querySelectorAll('[placeholder],[aria-label],[alt],[title],input[value]').forEach(function (element) {
            ['placeholder', 'aria-label', 'alt', 'title', 'value'].forEach(function (attribute) {
                if (!element.hasAttribute(attribute)) {
                    return;
                }
                if (element.getAttribute('data-machine-translate-attribute') === attribute) {
                    return;
                }
                const source = rememberAttribute(element, attribute);
                element.setAttribute(attribute, translate(source, activeLanguage));
            });
        });
        document.title = originalDocumentTitle.split(' - ').map(function (part) {
            return translate(part, activeLanguage);
        }).join(' - ');
        const translationsReady = applyMachineTranslations(activeLanguage);
        window.dispatchEvent(new CustomEvent('museum-language-change', {
            detail: { language: activeLanguage, translationsReady: translationsReady }
        }));
    }

    document.addEventListener('submit', function (event) {
        const form = event.target;
        if (!(form instanceof HTMLFormElement)) {
            return;
        }
        const message = form.getAttribute('data-confirm-message');
        if (message && !window.confirm(translate(message, activeLanguage))) {
            event.preventDefault();
        }
    }, true);

    document.addEventListener('change', function (event) {
        if (event.target.matches('[data-site-language]')) {
            activeLanguage = event.target.value;
            try {
                localStorage.setItem('museum-site-language', activeLanguage);
            } catch (error) {
                console.warn('Could not save language preference:', error);
            }
            applyLanguage(activeLanguage);
        }
    });

    document.addEventListener('input', function (event) {
        const element = event.target;
        if (activeLanguage !== 'vi'
            || !(element.matches('[data-machine-translate-attribute="value"], textarea[data-machine-translate]'))) {
            return;
        }

        const state = machineTextState.get(element);
        if (!state) {
            return;
        }
        state.originalText = element.value.trim();
        state.originalValue = element.value;
        state.translations = {};
    });

    function initialize() {
        const requestedLanguage = new URLSearchParams(window.location.search).get('lang');
        let preferredLanguage = ['vi', 'en', 'km'].includes(requestedLanguage) ? requestedLanguage : '';
        if (!preferredLanguage) {
            try {
                preferredLanguage = localStorage.getItem('museum-site-language') || 'vi';
            } catch (error) {
                console.warn('Could not read language preference:', error);
            }
        } else {
            try {
                localStorage.setItem('museum-site-language', preferredLanguage);
            } catch (error) {
                console.warn('Could not save language preference:', error);
            }
        }
        applyLanguage(preferredLanguage);

        const observer = new MutationObserver(function () {
            applyLanguage(activeLanguage);
        });
        observer.observe(document.body, { childList: true, subtree: true });
    }

    document.addEventListener('shown.bs.modal', function () {
        applyMachineTranslations(activeLanguage);
    });

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initialize, { once: true });
    } else {
        initialize();
    }
})();
