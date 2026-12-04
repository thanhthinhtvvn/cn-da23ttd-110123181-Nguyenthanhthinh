<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
check_admin_login();
date_default_timezone_set('Asia/Ho_Chi_Minh');

$dashboardSettingsDefaults = [
    'virtual_tour_image' => '',
    'virtual_tour_title' => 'Tham quan ảo 360°',
    'building_condition_status' => 'normal',
    'building_condition_note' => '',
    'building_condition_image' => '',
];
$conditionStatusLabels = [
    'normal' => 'Bình thường',
    'monitoring' => 'Cần theo dõi',
    'damaged' => 'Bị hư hỏng',
    'restoring' => 'Đang phục hồi',
    'danger' => 'Nguy cơ xuống cấp',
];
$visitorPeriodDays = [
    'week' => 7,
    'month' => 30,
    'year' => 365,
];
$visitorPeriodLabels = [
    'week' => 'Tuần (7 ngày gần nhất)',
    'month' => 'Tháng (30 ngày gần nhất)',
    'year' => 'Năm (365 ngày gần nhất)',
];
$dashboardSettings = $dashboardSettingsDefaults;
if (!$conn->query(
    "CREATE TABLE IF NOT EXISTS site_settings (
        setting_key VARCHAR(100) NOT NULL PRIMARY KEY,
        setting_value TEXT NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
)) {
    throw new RuntimeException('Không thể tải cài đặt quản trị: ' . $conn->error);
}
$dashboardSettingsResult = $conn->query('SELECT setting_key, setting_value FROM site_settings');
if (!$dashboardSettingsResult) {
    throw new RuntimeException('Không thể tải cài đặt quản trị: ' . $conn->error);
}
while ($setting = $dashboardSettingsResult->fetch_assoc()) {
    if (array_key_exists($setting['setting_key'], $dashboardSettings)) {
        $dashboardSettings[$setting['setting_key']] = $setting['setting_value'];
    }
}

$dashboardMessage = '';
$dashboardMessageType = 'success';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $dashboardTransactionStarted = false;
    try {
        $dashboardAction = $_POST['dashboard_action'] ?? '';
        if ($dashboardAction === 'delete_visitor_period') {
            $period = $_POST['visitor_period'] ?? '';
            if (!is_string($period) || !array_key_exists($period, $visitorPeriodDays)) {
                throw new RuntimeException('Vui lòng chọn khoảng thời gian lượt truy cập hợp lệ.');
            }
            $periodEnd = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
            $periodStart = $periodEnd->modify('-' . ($visitorPeriodDays[$period] - 1) . ' days');
            $periodStartValue = $periodStart->format('Y-m-d');
            $periodEndValue = $periodEnd->format('Y-m-d');
            $deleteVisitors = $conn->prepare(
                'DELETE FROM site_visitor_daily WHERE visit_date >= ? AND visit_date <= ?'
            );
            if (!$deleteVisitors) {
                throw new RuntimeException('Không thể chuẩn bị xóa thống kê lượt truy cập: ' . $conn->error);
            }
            $deleteVisitors->bind_param('ss', $periodStartValue, $periodEndValue);
            if (!$deleteVisitors->execute()) {
                $deleteError = $deleteVisitors->error;
                $deleteVisitors->close();
                throw new RuntimeException('Không thể xóa thống kê lượt truy cập: ' . $deleteError);
            }
            $deletedVisitorRows = $deleteVisitors->affected_rows;
            $deleteVisitors->close();
            $deleteStatus = $deletedVisitorRows > 0 ? '1' : '0';
            header('Location: index.php?visitor_period=' . rawurlencode($period) . '&visitor_deleted=' . $deleteStatus . '#visitorAnalytics');
            exit();
        } elseif ($dashboardAction === 'delete_building_condition_image') {
            $conditionImageFilename = null;
            if (preg_match(
                '#^uploads/museum-condition/([a-f0-9]{32}\.(?:jpg|png|gif|webp))$#i',
                trim((string) $dashboardSettings['building_condition_image']),
                $conditionImageMatch
            )) {
                $conditionImageFilename = $conditionImageMatch[1];
            }

            if (!$conn->begin_transaction()) {
                throw new RuntimeException('Không thể bắt đầu xóa ảnh hiện trạng: ' . $conn->error);
            }
            $dashboardTransactionStarted = true;
            $emptyImagePath = '';
            $imageSettingKey = 'building_condition_image';
            $clearImageSetting = $conn->prepare(
                'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            if (!$clearImageSetting) {
                throw new RuntimeException('Không thể chuẩn bị xóa ảnh hiện trạng: ' . $conn->error);
            }
            $clearImageSetting->bind_param('ss', $imageSettingKey, $emptyImagePath);
            if (!$clearImageSetting->execute()) {
                $clearImageError = $clearImageSetting->error;
                $clearImageSetting->close();
                throw new RuntimeException('Không thể xóa ảnh hiện trạng: ' . $clearImageError);
            }
            $clearImageSetting->close();
            if (!$conn->commit()) {
                throw new RuntimeException('Không thể hoàn tất xóa ảnh hiện trạng: ' . $conn->error);
            }
            $dashboardTransactionStarted = false;
            $dashboardSettings['building_condition_image'] = '';

            if ($conditionImageFilename !== null) {
                $conditionImagePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'uploads'
                    . DIRECTORY_SEPARATOR . 'museum-condition'
                    . DIRECTORY_SEPARATOR . $conditionImageFilename;
                if (is_file($conditionImagePath) && !unlink($conditionImagePath)) {
                    throw new RuntimeException('Đã xóa ảnh khỏi trang quản trị nhưng không thể xóa tệp khỏi máy chủ.');
                }
            }

            header('Location: index.php?dashboard_saved=condition_image_deleted');
            exit();
        } elseif ($dashboardAction === 'save_virtual_tour') {
            $tourTitle = trim(is_string($_POST['virtual_tour_title'] ?? null) ? $_POST['virtual_tour_title'] : '');
            if ($tourTitle === '' || mb_strlen($tourTitle) > 200) {
                throw new RuntimeException('Vui lòng nhập tiêu đề tham quan 360° (tối đa 200 ký tự).');
            }
            $dashboardSettings['virtual_tour_title'] = $tourTitle;

            if (isset($_FILES['tour_image_file']) && $_FILES['tour_image_file']['error'] !== UPLOAD_ERR_NO_FILE) {
                $temporaryImage = $_FILES['tour_image_file']['tmp_name'] ?? '';
                $imageSize = is_string($temporaryImage) && is_uploaded_file($temporaryImage)
                    ? getimagesize($temporaryImage)
                    : false;
                if (!$imageSize || $imageSize[1] < 1 || abs(($imageSize[0] / $imageSize[1]) - 2) > 0.1) {
                    throw new RuntimeException('Ảnh tham quan 360° phải là ảnh panorama ngang tỷ lệ 2:1.');
                }
                $tourFilename = admin_upload_image('tour_image_file', 'virtual-tour');
                if ($tourFilename === null) {
                    throw new RuntimeException('Vui lòng chọn ảnh panorama 360° hợp lệ.');
                }
                $dashboardSettings['virtual_tour_image'] = 'uploads/virtual-tour/' . $tourFilename;
            } elseif ($dashboardSettings['virtual_tour_image'] === '') {
                throw new RuntimeException('Vui lòng chọn ảnh panorama 360° để hiển thị tham quan ảo.');
            }
            $dashboardMessage = 'Đã cập nhật tham quan ảo 360°.';
        } elseif ($dashboardAction === 'save_building_condition') {
            $conditionStatus = $_POST['building_condition_status'] ?? '';
            $conditionNote = trim(is_string($_POST['building_condition_note'] ?? null) ? $_POST['building_condition_note'] : '');
            $allowedConditionStatuses = ['normal', 'monitoring', 'damaged', 'restoring', 'danger'];
            if (!is_string($conditionStatus) || !in_array($conditionStatus, $allowedConditionStatuses, true)) {
                throw new RuntimeException('Vui lòng chọn tình trạng công trình hợp lệ.');
            }
            if (mb_strlen($conditionNote) > 1000) {
                throw new RuntimeException('Ghi chú tình trạng không được vượt quá 1.000 ký tự.');
            }

            $dashboardSettings['building_condition_status'] = $conditionStatus;
            $dashboardSettings['building_condition_note'] = $conditionNote;
            $conditionFilename = admin_upload_image('building_condition_image_file', 'museum-condition');
            if ($conditionFilename !== null) {
                $dashboardSettings['building_condition_image'] = 'uploads/museum-condition/' . $conditionFilename;
            }
            $dashboardMessage = 'Đã cập nhật tình trạng công trình bảo tàng.';
        } else {
            throw new RuntimeException('Yêu cầu quản lý không hợp lệ.');
        }

        if (!$conn->begin_transaction()) {
            throw new RuntimeException('Không thể bắt đầu lưu cài đặt: ' . $conn->error);
        }
        $dashboardTransactionStarted = true;
        $saveSetting = $conn->prepare(
            'INSERT INTO site_settings (setting_key, setting_value) VALUES (?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        if (!$saveSetting) {
            throw new RuntimeException('Không thể chuẩn bị lưu cài đặt: ' . $conn->error);
        }
        $settingKeys = $dashboardAction === 'save_virtual_tour'
            ? ['virtual_tour_image', 'virtual_tour_title']
            : ['building_condition_status', 'building_condition_note', 'building_condition_image'];
        foreach ($settingKeys as $settingKey) {
            $settingValue = $dashboardSettings[$settingKey];
            $saveSetting->bind_param('ss', $settingKey, $settingValue);
            if (!$saveSetting->execute()) {
                $saveError = $saveSetting->error;
                $saveSetting->close();
                throw new RuntimeException('Không thể lưu cài đặt: ' . $saveError);
            }
        }
        $saveSetting->close();
        if (!$conn->commit()) {
            throw new RuntimeException('Không thể hoàn tất lưu cài đặt: ' . $conn->error);
        }
        $dashboardTransactionStarted = false;
        $savedAction = $dashboardAction === 'save_virtual_tour' ? 'tour' : 'condition';
        header('Location: index.php?dashboard_saved=' . $savedAction);
        exit();
    } catch (RuntimeException $error) {
        if ($dashboardTransactionStarted) {
            $conn->rollback();
        }
        $dashboardMessage = $error->getMessage();
        $dashboardMessageType = 'danger';
    }
}
if (($_GET['dashboard_saved'] ?? '') === 'tour') {
    $dashboardMessage = 'Đã cập nhật tham quan ảo 360°.';
} elseif (($_GET['dashboard_saved'] ?? '') === 'condition') {
    $dashboardMessage = 'Đã cập nhật tình trạng công trình bảo tàng.';
} elseif (($_GET['dashboard_saved'] ?? '') === 'condition_image_deleted') {
    $dashboardMessage = 'Đã xóa ảnh hiện trạng công trình.';
}

$event_count = $conn->query("SELECT COUNT(*) AS total FROM events")->fetch_assoc()['total'];
$artifact_count = $conn->query("SELECT COUNT(*) AS total FROM artifacts")->fetch_assoc()['total'];
$review_count = $conn->query("SELECT COUNT(*) AS total FROM reviews")->fetch_assoc()['total'];
$registration_count = $conn->query("SELECT COUNT(*) AS total FROM visit_registrations")->fetch_assoc()['total'];
$unreadReviewCountResult = $conn->query(
    'SELECT COUNT(*) AS total FROM reviews WHERE admin_notification_seen = 0'
);
if (!$unreadReviewCountResult) {
    error_log('Could not count unread reviews: ' . $conn->error);
    http_response_code(500);
    exit('Không thể tải số đánh giá mới lúc này.');
}
$unreadReviewCount = (int) $unreadReviewCountResult->fetch_assoc()['total'];
$unreadRegistrationCountResult = $conn->query(
    'SELECT COUNT(*) AS total FROM visit_registrations WHERE admin_notification_seen = 0'
);
if (!$unreadRegistrationCountResult) {
    error_log('Could not count unread visit registrations: ' . $conn->error);
    http_response_code(500);
    exit('Không thể tải số đăng ký mới lúc này.');
}
$unreadRegistrationCount = (int) $unreadRegistrationCountResult->fetch_assoc()['total'];
$visitorPeriodInput = $_GET['visitor_period'] ?? 'month';
$visitorPeriod = is_string($visitorPeriodInput) && array_key_exists($visitorPeriodInput, $visitorPeriodDays)
    ? $visitorPeriodInput
    : 'month';
$visitorToday = new DateTimeImmutable('today', new DateTimeZone('Asia/Ho_Chi_Minh'));
$todayValue = $visitorToday->format('Y-m-d');
$firstDayValue = $visitorToday->modify('-' . ($visitorPeriodDays[$visitorPeriod] - 1) . ' days')->format('Y-m-d');
$visitorTodayStatement = $conn->prepare(
    'SELECT COALESCE(SUM(page_views), 0) AS page_views
     FROM site_visitor_daily WHERE visit_date = ?'
);
if (!$visitorTodayStatement) {
    throw new RuntimeException('Không thể tải lượt truy cập hôm nay: ' . $conn->error);
}
$visitorTodayStatement->bind_param('s', $todayValue);
if (!$visitorTodayStatement->execute()) {
    throw new RuntimeException('Không thể tải lượt truy cập hôm nay: ' . $visitorTodayStatement->error);
}
$visitorToday = $visitorTodayStatement->get_result()->fetch_assoc();
$visitorTodayStatement->close();
$visitorTotalResult = $conn->query(
    'SELECT COALESCE(SUM(page_views), 0) AS page_views
     FROM site_visitor_daily'
);
if (!$visitorTotalResult) {
    throw new RuntimeException('Không thể tải tổng lượt truy cập: ' . $conn->error);
}
$visitorTotal = $visitorTotalResult->fetch_assoc();
$visitorDailyStatement = $conn->prepare(
    'SELECT visit_date, COALESCE(SUM(page_views), 0) AS page_views
     FROM site_visitor_daily WHERE visit_date >= ? AND visit_date <= ?
     GROUP BY visit_date ORDER BY visit_date DESC'
);
if (!$visitorDailyStatement) {
    throw new RuntimeException('Không thể tải thống kê theo ngày: ' . $conn->error);
}
$visitorDailyStatement->bind_param('ss', $firstDayValue, $todayValue);
if (!$visitorDailyStatement->execute()) {
    throw new RuntimeException('Không thể tải thống kê theo ngày: ' . $visitorDailyStatement->error);
}
$visitorDailyResult = $visitorDailyStatement->get_result();
$visitorDailyRows = [];
while ($visitorDay = $visitorDailyResult->fetch_assoc()) {
    $visitorDailyRows[] = $visitorDay;
}
$visitorDailyStatement->close();
$featuredEventStatusValue = $_GET['featured_event_status'] ?? 'all';
$featuredEventStatus = is_string($featuredEventStatusValue)
    && in_array($featuredEventStatusValue, ['upcoming', 'ongoing', 'past'], true)
    ? $featuredEventStatusValue
    : 'all';
$featuredEvents = [];
$eventResults = $conn->query('SELECT id, title, description, image, start_at, end_at FROM events ORDER BY created_at DESC, id DESC');
if ($eventResults) {
    $nowTimestamp = time();
    while ($event = $eventResults->fetch_assoc()) {
        $startTimestamp = !empty($event['start_at']) ? strtotime($event['start_at']) : false;
        $endTimestamp = !empty($event['end_at']) ? strtotime($event['end_at']) : false;
        $eventStatus = null;
        if ($startTimestamp !== false) {
            if ($startTimestamp > $nowTimestamp) {
                $eventStatus = 'upcoming';
            } elseif ($endTimestamp !== false && $endTimestamp < $nowTimestamp) {
                $eventStatus = 'past';
            } else {
                $eventStatus = 'ongoing';
            }
        }
        if ($featuredEventStatus === 'all' || $eventStatus === $featuredEventStatus) {
            $featuredEvents[] = $event;
        }
    }
    $featuredEvents = array_slice($featuredEvents, 0, 4);
} else {
    error_log('Admin dashboard featured events query failed: ' . $conn->error);
}
$featuredArtifactSortValue = $_GET['featured_artifact_sort'] ?? 'newest';
$featuredArtifactSort = is_string($featuredArtifactSortValue)
    && in_array($featuredArtifactSortValue, ['newest', 'az', 'za'], true)
    ? $featuredArtifactSortValue
    : 'newest';
$featuredArtifactOrder = 'created_at DESC, id DESC';
if ($featuredArtifactSort === 'az') {
    $featuredArtifactOrder = 'name ASC, id ASC';
} elseif ($featuredArtifactSort === 'za') {
    $featuredArtifactOrder = 'name DESC, id DESC';
}
$artifacts = $conn->query(
    'SELECT id, name, image, deterioration_status, deterioration_note
     FROM artifacts ORDER BY ' . $featuredArtifactOrder . ' LIMIT 8'
);
$slides = $conn->query("SELECT content, url FROM media WHERE `table` = 'hero_slides' ORDER BY id ASC");
$museumIntro = [
    'intro_eyebrow' => 'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long',
    'intro_title' => 'Giới thiệu về bảo tàng',
    'intro_lead' => 'Nơi lưu giữ và giới thiệu những giá trị văn hóa đặc sắc của đồng bào Khmer.',
    'intro_image' => 'images/slide1.jpg',
    'intro_image_caption' => 'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long',
    'intro_history_title' => 'Lịch sử hình thành và sứ mệnh',
    'intro_history_first' => 'Bảo tàng được hình thành với mong muốn gìn giữ, nghiên cứu và giới thiệu di sản văn hóa Khmer Nam Bộ, để những giá trị truyền thống được trân trọng và tiếp nối qua các thế hệ.',
    'intro_history_second' => 'Thông qua các hiện vật và không gian trưng bày, khách tham quan có dịp tìm hiểu về đời sống, phong tục, tín ngưỡng, nghệ thuật và sự sáng tạo của cộng đồng Khmer. Bảo tàng cũng là điểm gặp gỡ giữa di sản với công chúng, góp phần lan tỏa tình yêu và ý thức gìn giữ bản sắc văn hóa dân tộc.',
];
$adminHotline = '0294.3842.188';
$settingsTable = $conn->query("SHOW TABLES LIKE 'site_settings'");
if ($settingsTable && $settingsTable->num_rows > 0) {
    $introSettingsResult = $conn->query('SELECT setting_key, setting_value FROM site_settings');
    if ($introSettingsResult) {
        while ($setting = $introSettingsResult->fetch_assoc()) {
            if ($setting['setting_key'] === 'phone' && trim($setting['setting_value']) !== '') {
                $adminHotline = trim($setting['setting_value']);
            }
            if (array_key_exists($setting['setting_key'], $museumIntro)) {
                $museumIntro[$setting['setting_key']] = $setting['setting_value'];
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quản trị - Bảo tàng Khmer</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../includes/page-transition.css">
    <style>
        :root { --gold: #c8961e; --gold-dark: #a07010; --page: #fff; --card: #121212; }
        body { min-height: 100vh; background: var(--page); color: var(--gold-dark); }
        .admin-nav { background: var(--gold); }
        .admin-nav .nav-link, .admin-nav .navbar-brand { color: #fff; }
        .admin-hero .carousel-bg { height: 400px; }
        .admin-hero .carousel-bg img { width: 100%; height: 100%; object-fit: cover; }
        .admin-hero .carousel-overlay {
            position: absolute;
            inset: 0;
            background: linear-gradient(to bottom, rgba(0,0,0,0.05) 40%, rgba(0,0,0,0.65) 100%);
        }
        .admin-hero .carousel-caption-custom {
            position: absolute;
            z-index: 2;
            top: 50%;
            transform: translateY(-50%);
            left: 0;
            right: 0;
            text-align: center;
            color: white;
            padding: 0 30px;
        }
        .admin-hero .carousel-caption-custom h1 {
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-shadow: 1px 2px 8px rgba(0,0,0,0.95);
            margin-bottom: 6px;
            color: #f5dfa0;
        }
        .admin-hero .carousel-caption-custom p {
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-style: normal;
            font-size: 0.92rem;
            letter-spacing: 0.06em;
            text-shadow: 1px 1px 4px rgba(0,0,0,0.9);
            margin-bottom: 0;
            color: #e8d08a;
        }
        .admin-hero { position: relative; }
        .hero-manage-actions {
            position: absolute;
            right: 1rem;
            bottom: 1rem;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: .5rem;
        }
        .hero-manage-actions .btn { box-shadow: 0 3px 12px rgba(0,0,0,.35); }
        .admin-hero-empty { min-height: 240px; background: linear-gradient(135deg, #6b5215, #c8961e); }
        .section-heading { color: var(--gold); border-left: 4px solid var(--gold); padding-left: 10px; }
        .content-section {
            position: relative;
            padding: clamp(1rem, 2.5vw, 2rem);
            border: 1px solid #a07010;
            border-radius: 18px;
            background: #c8961e;
            box-shadow: 0 14px 36px rgba(0,0,0,.24);
        }
        .content-section .section-heading { color: #fff; border-color: rgba(255,255,255,.8); }
        .content-section .btn-outline-warning {
            color: #fff;
            border-color: rgba(255,255,255,.75);
        }
        .content-section .btn-outline-warning:hover {
            color: #8a620d;
            background: #fff;
            border-color: #fff;
        }
        .empty-reviews {
            color: #fff !important;
            font-weight: 600;
            margin: 0;
        }
        .admin-site-footer {
            margin-top: 3rem;
            padding: 2.5rem 0 1rem;
            background: var(--gold);
            color: #fff;
            border-top: 3px solid var(--gold);
        }
        .admin-site-footer h5,
        .admin-site-footer h6 { color: #fff; }
        .admin-site-footer .footer-muted { color: #fff; }
        .admin-site-footer hr { border-color: rgba(255,255,255,.5); }
        .admin-site-footer a { color: #fff; }
        .admin-site-footer a:hover { color: #fff; }
        .admin-card { background: #fff; color: #212529; border: 0; border-radius: 8px; overflow: hidden; }
        .content-section .admin-card {
            border: 1px solid rgba(200,150,30,.2);
            border-radius: 12px;
            box-shadow: 0 8px 22px rgba(0,0,0,.24) !important;
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }
        .content-section .admin-card:hover {
            transform: translateY(-4px);
            border-color: rgba(240,192,64,.65);
            box-shadow: 0 14px 28px rgba(0,0,0,.34) !important;
        }
        .admin-card .card-body { background: #fff; }
        .admin-card .card-title { color: #212529; }
        .admin-card .card-text { color: #212529 !important; }
        .artifact-card-image { height: 280px !important; object-fit: contain !important; background: #fdf6e3; }
        .artifact-card-title { font-size: 1rem; }
        .content-section .admin-card.artifact-condition-alert {
            border: 4px solid #dc143c !important;
            box-shadow: 0 0 0 3px rgba(220, 20, 60, .24), 0 0 18px rgba(220, 20, 60, .7) !important;
        }
        .content-section .admin-card.artifact-condition-normal { border: 2px solid #fff !important; }
        .content-section .admin-card .btn-outline-warning {
            color: var(--gold-dark);
            border-color: var(--gold-dark);
        }
        .content-section .admin-card .btn-outline-warning:hover {
            color: #fff;
            background: var(--gold-dark);
            border-color: var(--gold-dark);
        }
        .admin-card .card-img-top { height: 180px; object-fit: cover; }
        .intro-preview-surface {
            padding: clamp(1.25rem, 4vw, 3rem);
            border-radius: 12px;
            background: #fff;
            color: #514735;
        }
        .intro-preview-eyebrow {
            display: inline-block;
            margin-bottom: .6rem;
            color: #a07010;
            font-size: .82rem;
            font-weight: 700;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .intro-preview-title {
            margin-bottom: 1rem;
            color: #c8961e;
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-size: clamp(1.8rem, 4vw, 2.6rem);
            font-weight: 700;
        }
        .intro-preview-lead {
            margin: 0 auto;
            color: #514735;
            font-size: 1.1rem;
            line-height: 1.8;
            text-align: justify;
            text-indent: 0;
        }
        .intro-preview-lead::first-letter {
            float: left;
            margin: .08em .12em 0 0;
            color: #a07010;
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-size: 1.7em;
            font-weight: 700;
            line-height: .78;
        }
        .intro-preview-figure { margin: 2rem auto 2.5rem; text-align: center; }
        .intro-preview-image {
            display: block;
            width: min(100%, 880px);
            height: clamp(240px, 38vw, 440px);
            margin: 0 auto;
            border-radius: 14px;
            object-fit: cover;
            object-position: center 56%;
            box-shadow: 0 12px 30px rgba(50, 37, 12, .18);
        }
        .intro-preview-caption { margin-top: .75rem; color: #756b58; font-size: .9rem; font-style: italic; }
        .intro-preview-history {
            width: min(100%, 1200px);
            margin: 0 auto;
            color: #514735;
            font-size: 1.02rem;
            line-height: 1.9;
        }
        .intro-preview-history h4 {
            margin-bottom: .8rem;
            color: #8a620d;
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-size: 1.45rem;
            font-weight: 700;
        }
        .intro-preview-history p { text-align: justify; }
        .intro-preview-edit { display: flex; justify-content: flex-end; margin-bottom: 1rem; }
        .stat-card { background: var(--gold); color: #fff; border: 0; border-left: 4px solid var(--gold-dark); }
        .stat-card .text-secondary { color: #fff !important; }
        .stat-card .btn-outline-warning { color: #fff; border-color: #fff; }
        .stat-card .btn-outline-warning:hover { color: var(--gold-dark); background: #fff; border-color: #fff; }
        .stat-notification-badge {
            position: absolute;
            top: -.55rem;
            right: -.55rem;
            z-index: 2;
            display: grid;
            min-width: 1.8rem;
            height: 1.8rem;
            padding: 0 .35rem;
            place-items: center;
            border: 2px solid #fff;
            border-radius: 999px;
            background: #dc3545;
            color: #fff;
            font-size: .8rem;
            font-weight: 700;
            box-shadow: 0 2px 6px rgba(0,0,0,.2);
        }
        .dashboard-panel {
            border: 1px solid rgba(160,112,16,.38) !important;
            border-top: 4px solid var(--gold) !important;
            border-radius: 14px !important;
            background: linear-gradient(145deg, #fff, #fffdf6) !important;
            box-shadow: 0 8px 24px rgba(60,43,10,.14) !important;
        }
        .dashboard-metric-card {
            border: 1px solid rgba(160,112,16,.35) !important;
            border-left: 4px solid var(--gold) !important;
            border-radius: 12px !important;
            background: linear-gradient(135deg, #fffdf7, #f8f0dc) !important;
            box-shadow: 0 4px 14px rgba(60,43,10,.1);
        }
        .review-card { background: var(--card); color: #f8f5ed; border: 1px solid rgba(200,150,30,.25); }
        .btn-gold { background: var(--gold); border-color: var(--gold); color: #fff; }
        .btn-gold:hover { background: var(--gold-dark); border-color: var(--gold-dark); color: #fff; }
        @media (max-width: 576px) {
            .admin-hero .carousel-bg { height: 250px; }
            .admin-hero .carousel-caption-custom h1 { font-size: 1.2rem; }
        }
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body * { visibility: hidden !important; }
            #buildingConditionPrintReport,
            #buildingConditionPrintReport * { visibility: visible !important; }
            #buildingConditionPrintReport {
                display: block !important;
                position: fixed;
                inset: 0;
                z-index: 9999;
                padding: 24px;
                background: #fff;
                color: #111;
                font-family: Arial, sans-serif;
                box-sizing: border-box;
                max-height: 190mm;
                overflow: hidden;
                break-inside: avoid;
                page-break-inside: avoid;
            }
            #buildingConditionPrintReport img {
                display: block;
                width: 125mm;
                height: 100mm;
                max-width: 100%;
                max-height: 100mm;
                margin-top: 16px;
                object-fit: contain;
                object-position: left top;
            }
        }
        .building-condition-preview {
            display: block;
            width: 100%;
            max-width: 560px;
            height: 320px;
            object-fit: contain;
            object-position: left center;
            background: #f8f9fa;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg admin-nav">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php" style="font-family:'Noto Sans','Segoe UI',Arial,sans-serif">Bảo tàng Văn hóa Dân tộc Khmer</a>
            <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-controls="adminNav" aria-expanded="false" aria-label="Mở menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="adminNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-shield me-1"></i>Admin
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card me-2 text-warning"></i>Thông tin tài khoản</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="logout.php" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="dropdown-item" type="submit"><i class="fas fa-sign-out-alt me-2 text-warning"></i>Đăng xuất</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item d-flex justify-content-end">
                        <label class="visually-hidden" for="adminSiteLanguage">Chọn ngôn ngữ</label>
                        <select id="adminSiteLanguage" class="form-select form-select-sm w-auto" data-site-language aria-label="Chọn ngôn ngữ">
                            <option value="vi">Tiếng Việt</option>
                            <option value="en">English</option>
                            <option value="km">ភាសាខ្មែរ</option>
                        </select>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
<?php if ($slides && $slides->num_rows > 0): ?>
    <div id="adminHero" class="carousel slide carousel-fade admin-hero" data-bs-ride="carousel" data-bs-interval="4000">
        <div class="carousel-inner">
            <?php 
            $slideIndex = 0; 
            while ($slide = $slides->fetch_assoc()): 
                $rawUrl = trim($slide['url']);
                $filename = basename($rawUrl);
                $slideImage = '../images/' . $filename;
                if ($rawUrl !== '' && filter_var($rawUrl, FILTER_VALIDATE_URL)) {
                    $slideImage = $rawUrl;
                } else {
                    if (is_file(dirname(__DIR__) . '/images/' . $filename)) {
                        $slideImage = '../images/' . $filename;
                    } elseif (is_file(dirname(__DIR__) . '/uploads/' . $filename)) {
                        $slideImage = '../uploads/' . $filename;
                    } elseif (is_file(dirname(__DIR__) . '/' . ltrim($rawUrl, '/'))) {
                        $slideImage = '../' . ltrim($rawUrl, '/');
                    }
                }
            ?>
            <div class="carousel-item <?= $slideIndex === 0 ? 'active' : '' ?>">
                <div class="carousel-bg position-relative">
                    <?php if ($slideImage): ?><img class="position-absolute top-0 start-0 w-100 h-100 object-fit-cover" src="<?= htmlspecialchars($slideImage, ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><div class="position-absolute top-0 start-0 w-100 h-100" style="background:linear-gradient(135deg,#6b5215,#c8961e)"></div><?php endif; ?>
                    <div class="carousel-overlay"></div>
                    <div class="carousel-caption-custom">
                        <h1 class="fw-bold text-white mb-2 shadow-sm" data-machine-translate style="font-size: 1rem; text-shadow: 2px 2px 4px rgba(0,0,0,0.8);">
    					<?= htmlspecialchars($slide['content'] ?? '', ENT_QUOTES, 'UTF-8') ?>
						</h1>
                        <?php if ($slideIndex === 0): ?>
                      
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php $slideIndex++; endwhile; ?>
        </div>
        <?php if ($slides->num_rows > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#adminHero" data-bs-slide="prev" aria-label="Banner trước">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Banner trước</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#adminHero" data-bs-slide="next" aria-label="Banner tiếp theo">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden">Banner tiếp theo</span>
            </button>
        <?php endif; ?>
        <div class="hero-manage-actions">
            <a href="slides.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-images me-1"></i>Quản lý banner
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="admin-hero-empty d-flex flex-column justify-content-center align-items-center text-center text-white p-4">
        <h1 class="h3 fw-bold mb-3">Chưa có banner trang chủ</h1>
        <a href="slides.php" class="btn btn-light">
            <i class="fas fa-plus me-1"></i>Thêm banner
        </a>
    </div>
    <?php endif; ?>

    <main class="container py-4">
        <?php if ($dashboardMessage !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($dashboardMessageType, ENT_QUOTES, 'UTF-8') ?>" role="status">
                <?= htmlspecialchars($dashboardMessage, ENT_QUOTES, 'UTF-8') ?>
            </div>
        <?php endif; ?>
        <div class="row g-3 mb-5">
            <div class="col-6 col-xl-3"><div class="card stat-card h-100"><div class="card-body"><div class="small text-secondary">Sự kiện</div><div class="fs-3 fw-bold"><?= (int) $event_count ?></div></div></div></div>
            <div class="col-6 col-xl-3"><div class="card stat-card h-100"><div class="card-body"><div class="small text-secondary">Hiện vật</div><div class="fs-3 fw-bold"><?= (int) $artifact_count ?></div></div></div></div>
            <div class="col-6 col-xl-3">
                <div class="card stat-card h-100 position-relative">
                    <?php if ($unreadReviewCount > 0): ?>
                        <span class="stat-notification-badge" aria-label="<?= $unreadReviewCount ?> đánh giá mới chưa xem"><?= $unreadReviewCount ?></span>
                    <?php endif; ?>
                    <div class="card-body">
                        <div class="small text-secondary">Đánh giá</div>
                        <div class="fs-3 fw-bold"><?= (int) $review_count ?></div>
                        <div class="d-flex justify-content-end">
                            <a class="btn btn-sm btn-outline-warning mt-2 small" href="manage_content.php?type=reviews">
                                <i class="fas fa-star me-1"></i>Quản lý đánh giá
                            </a>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="card stat-card h-100 position-relative">
                    <?php if ($unreadRegistrationCount > 0): ?>
                        <span class="stat-notification-badge" aria-label="<?= $unreadRegistrationCount ?> đăng ký mới chưa xem"><?= $unreadRegistrationCount ?></span>
                    <?php endif; ?>
                    <div class="card-body">
                        <div class="small text-secondary">Đăng ký tham quan</div>
                        <div class="fs-3 fw-bold"><?= (int) $registration_count ?></div>
                        <div class="d-flex justify-content-end">
                            <a class="btn btn-sm btn-outline-warning mt-2 small" href="visit_registrations.php">
                                <i class="fas fa-clipboard-list me-1"></i>Quản lý đăng ký
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="dashboard-panel d-flex flex-wrap align-items-center justify-content-between gap-2 p-3 mb-4">
            <div>
                <i class="fas fa-phone text-warning me-1"></i>
                <span class="fw-semibold">Hotline bảo tàng:</span>
                <a class="ms-1" href="tel:<?= htmlspecialchars(preg_replace('/[^0-9+]/', '', $adminHotline), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars($adminHotline, ENT_QUOTES, 'UTF-8') ?>
                </a>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-sm btn-outline-warning" href="footer_settings.php">
                    <i class="fas fa-pen me-1"></i>Đổi số hotline
                </a>
            </div>
        </div>
        <section id="visitorAnalytics" class="card dashboard-panel mb-5">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <div>
                        <h2 class="h4 fw-bold mb-1" data-machine-translate>Lượt truy cập website</h2>
                        <p class="text-muted mb-0">Lượt xem trang trong <?= htmlspecialchars($visitorPeriodLabels[$visitorPeriod], ENT_QUOTES, 'UTF-8') ?>.</p>
                    </div>
                    <form method="get" action="index.php#visitorAnalytics" class="d-flex flex-nowrap gap-2">
                        <label class="visually-hidden" for="visitorPeriod">Chọn khoảng thời gian lượt truy cập</label>
                        <select class="form-select w-auto" id="visitorPeriod" name="visitor_period">
                            <?php foreach ($visitorPeriodLabels as $periodValue => $periodLabel): ?>
                                <option value="<?= htmlspecialchars($periodValue, ENT_QUOTES, 'UTF-8') ?>" <?= $visitorPeriod === $periodValue ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-outline-secondary">Xem</button>
                    </form>
                </div>
                <?php if (($_GET['visitor_deleted'] ?? '') === '1'): ?>
                    <div class="alert alert-success py-2" role="status">Đã xóa dữ liệu lượt truy cập trong <?= htmlspecialchars($visitorPeriodLabels[$visitorPeriod], ENT_QUOTES, 'UTF-8') ?>.</div>
                <?php elseif (($_GET['visitor_deleted'] ?? '') === '0'): ?>
                    <div class="alert alert-info py-2" role="status">Khoảng thời gian đã chọn không có dữ liệu lượt truy cập để xóa.</div>
                <?php endif; ?>
                <div class="row g-3 mb-4">
                    <?php foreach ([
                        ['Lượt xem trang hôm nay', (int) ($visitorToday['page_views'] ?? 0)],
                        ['Tổng lượt xem trang', (int) ($visitorTotal['page_views'] ?? 0)],
                    ] as [$visitorLabel, $visitorNumber]): ?>
                        <div class="col-12 col-md-6">
                            <div class="dashboard-metric-card p-3 h-100">
                                <div class="small text-muted" data-machine-translate><?= htmlspecialchars($visitorLabel, ENT_QUOTES, 'UTF-8') ?></div>
                                <div class="fs-3 fw-bold text-dark"><?= $visitorNumber ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                    <p class="small text-muted mb-0">Xóa dữ liệu của <?= htmlspecialchars($visitorPeriodLabels[$visitorPeriod], ENT_QUOTES, 'UTF-8') ?> sẽ làm giảm tổng lượt xem toàn thời gian.</p>
                    <form method="post" action="index.php#visitorAnalytics"
                          onsubmit="return confirm('Bạn chắc chắn muốn xóa vĩnh viễn dữ liệu lượt truy cập trong <?= htmlspecialchars($visitorPeriodLabels[$visitorPeriod], ENT_QUOTES, 'UTF-8') ?>? Thao tác này không thể hoàn tác.');">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="dashboard_action" value="delete_visitor_period">
                        <input type="hidden" name="visitor_period" value="<?= htmlspecialchars($visitorPeriod, ENT_QUOTES, 'UTF-8') ?>">
                        <button type="submit" class="btn btn-outline-danger">
                            <i class="fas fa-trash-alt me-1"></i>Xóa lượt xem trong khoảng đã chọn
                        </button>
                    </form>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped table-hover align-middle mb-0">
                        <thead><tr><th data-machine-translate>Ngày</th><th class="text-center" data-machine-translate>Lượt xem trang</th></tr></thead>
                        <tbody>
                            <?php if ($visitorDailyRows): ?>
                                <?php foreach ($visitorDailyRows as $visitorDay): ?>
                                    <tr>
                                        <td><?= htmlspecialchars(date('d/m/Y', strtotime($visitorDay['visit_date'])), ENT_QUOTES, 'UTF-8') ?></td>
                                        <td class="text-center"><?= (int) $visitorDay['page_views'] ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="2" class="text-center text-muted py-4" data-machine-translate>Chưa có dữ liệu lượt truy cập.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
        <section class="row g-4 mb-5">
            <div class="col-12">
                <div class="card dashboard-panel h-100">
                    <div class="card-body p-3 p-md-4">
                        <h2 class="h5 fw-bold"><i class="fas fa-building-circle-exclamation text-warning me-2"></i><span data-machine-translate>Tình trạng công trình bảo tàng</span></h2>
                        <?php $conditionPreview = admin_image_src($dashboardSettings['building_condition_image'], 'museum-condition'); ?>
                        <?php if ($conditionPreview): ?>
                            <div class="mb-3">
                                <img src="<?= htmlspecialchars($conditionPreview, ENT_QUOTES, 'UTF-8') ?>" class="building-condition-preview rounded border" alt="Ảnh khu vực công trình bảo tàng cần theo dõi">
                                <form method="post" class="mt-2"
                                      onsubmit="return confirm('Bạn có chắc muốn xóa ảnh hiện trạng đang lưu? Ghi chú và tình trạng công trình sẽ được giữ lại.');">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="dashboard_action" value="delete_building_condition_image">
                                    <button type="submit" class="btn btn-outline-danger">
                                        <i class="fas fa-trash-alt me-1"></i><span data-machine-translate>Xóa ảnh hiện tại</span>
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                        <form method="post" enctype="multipart/form-data" class="d-grid gap-3">
                            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                            <input type="hidden" name="dashboard_action" value="save_building_condition">
                            <div>
                                <label class="form-label" for="buildingConditionStatus" data-machine-translate>Tình trạng hiện tại</label>
                                <select class="form-select" id="buildingConditionStatus" name="building_condition_status">
                                    <?php foreach ($conditionStatusLabels as $statusValue => $statusLabel): ?>
                                        <option value="<?= $statusValue ?>" data-machine-translate <?= $dashboardSettings['building_condition_status'] === $statusValue ? 'selected' : '' ?>><?= $statusLabel ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div>
                                <label class="form-label" for="buildingConditionNote" data-machine-translate>Ghi chú / khu vực cần xử lý</label>
                                <textarea class="form-control" id="buildingConditionNote" name="building_condition_note" rows="2" maxlength="1000"><?= htmlspecialchars($dashboardSettings['building_condition_note'], ENT_QUOTES, 'UTF-8') ?></textarea>
                            </div>
                            <div>
                                <label class="form-label" for="buildingConditionImage" data-machine-translate>Ảnh khu vực hư hỏng</label>
                                <input class="form-control" id="buildingConditionImage" type="file" name="building_condition_image_file" accept="image/jpeg,image/png,image/gif,image/webp">
                                <div class="form-text" data-machine-translate>JPG, PNG, GIF hoặc WEBP, tối đa 5 MB. Để trống nếu muốn giữ ảnh hiện tại.</div>
                            </div>
                            <div class="d-grid gap-2">
                                <button type="submit" class="btn btn-warning text-white"><i class="fas fa-save me-1"></i><span data-machine-translate>Lưu tình trạng công trình</span></button>
                                <button type="button" class="btn btn-outline-secondary" onclick="window.print()"><i class="fas fa-print me-1"></i><span data-machine-translate>In báo cáo tình trạng</span></button>
                            </div>
                            <div class="form-text" data-machine-translate>Lưu trước khi in để báo cáo có thông tin mới nhất.</div>
                        </form>
                        <div id="buildingConditionPrintReport" class="d-none">
                            <h1 class="h3 fw-bold">Báo cáo tình trạng công trình bảo tàng</h1>
                            <p>Ngày in: <?= htmlspecialchars(date('d/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?></p>
                            <table class="table table-bordered">
                                <tbody>
                                    <tr>
                                        <th>Tình trạng hiện tại</th>
                                        <td><?= htmlspecialchars($conditionStatusLabels[$dashboardSettings['building_condition_status']] ?? 'Không xác định', ENT_QUOTES, 'UTF-8') ?></td>
                                    </tr>
                                    <tr>
                                        <th>Ghi chú / khu vực cần xử lý</th>
                                        <td><?= nl2br(htmlspecialchars($dashboardSettings['building_condition_note'], ENT_QUOTES, 'UTF-8')) ?: 'Không có ghi chú' ?></td>
                                    </tr>
                                </tbody>
                            </table>
                            <?php if ($conditionPreview): ?>
                                <img src="<?= htmlspecialchars($conditionPreview, ENT_QUOTES, 'UTF-8') ?>" alt="Ảnh hiện trạng công trình">
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        <section class="content-section mb-5">
            <div class="intro-preview-edit">
                <a href="museum_intro.php" class="btn btn-outline-light btn-sm">
                    <i class="fas fa-pen-to-square me-1"></i>Chỉnh sửa giới thiệu
                </a>
            </div>
            <div class="intro-preview-surface">
                <div class="text-center mb-4">
                    <div class="intro-preview-eyebrow" data-machine-translate><?= htmlspecialchars($museumIntro['intro_eyebrow'], ENT_QUOTES, 'UTF-8') ?></div>
                    <h3 class="intro-preview-title" data-machine-translate><?= htmlspecialchars($museumIntro['intro_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p class="intro-preview-lead" data-machine-translate><?= nl2br(htmlspecialchars($museumIntro['intro_lead'], ENT_QUOTES, 'UTF-8')) ?></p>
                </div>

                <figure class="intro-preview-figure">
                    <?php $introImage = admin_image_src($museumIntro['intro_image'], 'museum-intro'); ?>
                    <?php if ($introImage): ?>
                        <img class="intro-preview-image" src="<?= htmlspecialchars($introImage, ENT_QUOTES, 'UTF-8') ?>"
                             alt="<?= htmlspecialchars($museumIntro['intro_image_caption'], ENT_QUOTES, 'UTF-8') ?>">
                    <?php else: ?>
                        <div class="intro-preview-image d-flex align-items-center justify-content-center text-white"
                             style="background:linear-gradient(135deg,#6b5215,#c8961e)">
                            <i class="fas fa-landmark fa-3x opacity-50"></i>
                        </div>
                    <?php endif; ?>
                    <figcaption class="intro-preview-caption" data-machine-translate><?= htmlspecialchars($museumIntro['intro_image_caption'], ENT_QUOTES, 'UTF-8') ?></figcaption>
                </figure>

                <div class="intro-preview-history">
                    <h4 data-machine-translate><?= htmlspecialchars($museumIntro['intro_history_title'], ENT_QUOTES, 'UTF-8') ?></h4>
                    <p data-machine-translate><?= nl2br(htmlspecialchars($museumIntro['intro_history_first'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <p class="mb-0" data-machine-translate><?= nl2br(htmlspecialchars($museumIntro['intro_history_second'], ENT_QUOTES, 'UTF-8')) ?></p>
                </div>
            </div>
          
        </section>

        <section class="content-section mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <h2 class="h4 section-heading fw-bold mb-0" data-machine-translate>Sự kiện nổi bật</h2>
                <div class="d-flex gap-2">
                    <a href="manage_content.php?type=events" class="btn btn-outline-warning btn-sm">Quản lý tất cả</a>
                    <a href="manage_content.php?type=events" class="btn btn-gold btn-sm"><i class="fas fa-plus me-1"></i>Thêm sự kiện</a>
                </div>
            </div>
            <form method="get" action="index.php" class="d-flex flex-wrap justify-content-end gap-2 mb-3">
                <?php if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['vi', 'en', 'km'], true)): ?>
                    <input type="hidden" name="lang" value="<?= htmlspecialchars($_GET['lang'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <input type="hidden" name="featured_artifact_sort" value="<?= htmlspecialchars($featuredArtifactSort, ENT_QUOTES, 'UTF-8') ?>">
                <label class="visually-hidden" for="adminFeaturedEventStatus" data-machine-translate>Lọc sự kiện theo lịch</label>
                <select id="adminFeaturedEventStatus" name="featured_event_status" class="form-select border-warning" aria-label="Lọc sự kiện theo lịch" style="width:auto;min-width:220px;">
                    <option value="all" data-machine-translate <?= $featuredEventStatus === 'all' ? 'selected' : '' ?>>Tất cả sự kiện</option>
                    <option value="upcoming" data-machine-translate <?= $featuredEventStatus === 'upcoming' ? 'selected' : '' ?>>Sự kiện sắp diễn ra</option>
                    <option value="ongoing" data-machine-translate <?= $featuredEventStatus === 'ongoing' ? 'selected' : '' ?>>Sự kiện đang diễn ra</option>
                    <option value="past" data-machine-translate <?= $featuredEventStatus === 'past' ? 'selected' : '' ?>>Sự kiện đã qua</option>
                </select>
                <button type="submit" class="btn btn-warning text-white">
                    <i class="fas fa-filter me-1"></i><span data-machine-translate>Lọc</span>
                </button>
            </form>
            <div class="row g-4">
                <?php if (!$featuredEvents): ?>
                    <div class="col-12 text-center text-muted py-4">
                        <p data-machine-translate><?= (int) $event_count === 0 ? 'Chưa có sự kiện nào.' : 'Không có sự kiện phù hợp với bộ lọc.' ?></p>
                    </div>
                <?php endif; ?>
                <?php foreach ($featuredEvents as $event): $eventImage = admin_image_src($event['image'] ?? null, 'events'); ?>
                <div class="col-lg-3 col-md-6">
                    <div class="card admin-card h-100 shadow-sm">
                        <?php if ($eventImage): ?><img class="card-img-top" src="<?= htmlspecialchars($eventImage, ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><div class="d-flex align-items-center justify-content-center" style="height:180px;background:linear-gradient(135deg,#6b5215,#c8961e)"><i class="fas fa-calendar-star fa-3x text-white opacity-50"></i></div><?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <h3 class="h5 card-title" data-machine-translate><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                           
                            <div class="d-flex gap-2">
                                <a href="manage_content.php?type=events&edit=<?= (int) $event['id'] ?>" class="btn btn-outline-warning btn-sm flex-grow-1"><i class="fas fa-edit me-1"></i>Sửa</a>
                                <form method="post" action="manage_content.php?type=events" data-confirm-message="Bạn có chắc muốn xóa sự kiện này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $event['id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit" aria-label="Xóa sự kiện"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </section>

        <section class="content-section mb-5">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
                <h2 class="h4 section-heading fw-bold mb-0" data-machine-translate>Hiện vật nổi bật</h2>
                <div class="d-flex gap-2">
                    <a href="manage_content.php?type=artifacts" class="btn btn-outline-warning btn-sm">Quản lý tất cả</a>
                    <a href="manage_content.php?type=artifacts" class="btn btn-gold btn-sm"><i class="fas fa-plus me-1"></i>Thêm hiện vật</a>
                </div>
            </div>
            <form method="get" action="index.php" class="d-flex flex-wrap justify-content-end gap-2 mb-3">
                <?php if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['vi', 'en', 'km'], true)): ?>
                    <input type="hidden" name="lang" value="<?= htmlspecialchars($_GET['lang'], ENT_QUOTES, 'UTF-8') ?>">
                <?php endif; ?>
                <input type="hidden" name="featured_event_status" value="<?= htmlspecialchars($featuredEventStatus, ENT_QUOTES, 'UTF-8') ?>">
                <label class="visually-hidden" for="adminFeaturedArtifactSort" data-machine-translate>Sắp xếp hiện vật</label>
                <select id="adminFeaturedArtifactSort" name="featured_artifact_sort" class="form-select border-warning" aria-label="Sắp xếp hiện vật" style="width:auto;min-width:220px;">
                    <option value="newest" data-machine-translate <?= $featuredArtifactSort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                    <option value="az" data-machine-translate <?= $featuredArtifactSort === 'az' ? 'selected' : '' ?>>A đến Z</option>
                    <option value="za" data-machine-translate <?= $featuredArtifactSort === 'za' ? 'selected' : '' ?>>Z đến A</option>
                </select>
                <button type="submit" class="btn btn-warning text-white">
                    <i class="fas fa-filter me-1"></i><span data-machine-translate>Lọc</span>
                </button>
            </form>
            <div class="row g-4">
                <?php while ($artifact = $artifacts->fetch_assoc()):
                    $artifactImage = admin_image_src($artifact['image'] ?? null, 'artifacts');
                    $artifactNeedsAttention = ($artifact['deterioration_status'] ?? 'normal') !== 'normal'
                        || trim((string) ($artifact['deterioration_note'] ?? '')) !== '';
                ?>
                <div class="col-lg-3 col-md-6">
                    <div class="card admin-card h-100 shadow-sm <?= $artifactNeedsAttention ? 'artifact-condition-alert' : 'artifact-condition-normal' ?>">
                        <?php if ($artifactImage): ?>
                            <img class="card-img-top artifact-card-image" src="<?= htmlspecialchars($artifactImage, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($artifact['name'], ENT_QUOTES, 'UTF-8') ?>" data-machine-translate-attribute="alt">
                        <?php else: ?>
                            <div class="d-flex align-items-center justify-content-center" style="height:280px;background:linear-gradient(135deg,#6b5215,#c8961e)">
                                <i class="fas fa-image fa-3x text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column justify-content-between">
                            <h3 class="h6 card-title artifact-card-title text-center" data-machine-translate><?= htmlspecialchars($artifact['name'], ENT_QUOTES, 'UTF-8') ?></h3>
                            <div class="d-flex gap-2">
                                <a href="manage_content.php?type=artifacts&edit=<?= (int) $artifact['id'] ?>" class="btn btn-outline-warning btn-sm flex-grow-1"><i class="fas fa-edit me-1"></i>Sửa</a>
                                <form method="post" action="manage_content.php?type=artifacts" data-confirm-message="Bạn có chắc muốn xóa hiện vật này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?= (int) $artifact['id'] ?>">
                                    <button class="btn btn-outline-danger btn-sm" type="submit" aria-label="Xóa hiện vật"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </section>

    </main>
<?php
$isAdminDashboard = true;
include '../includes/footer.php';
?>