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
            } elseif (
                !preg_match(
                    '#^uploads/virtual-tour/[a-f0-9]{32}\.(?:jpg|png|webp)$#i',
                    trim((string) $dashboardSettings['virtual_tour_image'])
                )
                || !is_file(
                    dirname(__DIR__) . DIRECTORY_SEPARATOR
                    . str_replace('/', DIRECTORY_SEPARATOR, trim((string) $dashboardSettings['virtual_tour_image']))
                )
            ) {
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
$slides = $conn->query("SELECT content, url FROM media WHERE `table` = 'hero_slides' ORDER BY id ASC");
$museumIntro = [
    'intro_eyebrow' => 'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long',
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
    <link rel="manifest" href="../manifest.json">
    <link rel="apple-touch-icon" href="../icons/icon-192.png">
    <link rel="icon" type="image/png" sizes="192x192" href="../icons/icon-192.png">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Noto+Sans:wght@400;600;700&family=Roboto:wght@400;500;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../includes/page-transition.css">
    <style>
        :root { --gold: #c8961e; --gold-dark: #a07010; --page: #f7f4ec; --card: #fff; }
        body {
            min-height: 100vh;
            background: var(--page);
            color: #302817;
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
        }
        .admin-nav {
            position: sticky;
            top: 0;
            z-index: 1020;
            background: var(--gold);
        }
        .admin-nav .nav-link, .admin-nav .navbar-brand { color: #fff; }
        .admin-hero .carousel-bg {
            height: clamp(520px, 80vh, 760px);
            height: clamp(520px, 80svh, 760px);
        }
        .admin-hero .carousel-bg img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            object-position: center 45%;
        }
        .admin-hero .carousel-overlay {
            position: absolute;
            inset: 0;
            background:
                linear-gradient(90deg, rgba(5, 8, 15, .12) 0%, rgba(5, 8, 15, .24) 39%, rgba(5, 8, 15, .82) 100%),
                linear-gradient(180deg, rgba(3, 5, 10, .3) 0%, transparent 36%, rgba(3, 5, 10, .18) 100%);
        }
        .admin-hero .carousel-caption-custom {
            position: absolute;
            z-index: 5;
            top: 59%;
            right: clamp(3rem, 9vw, 9rem);
            bottom: auto;
            left: auto;
            width: min(34rem, 52vw);
            padding: 0;
            color: #fff;
            text-align: left;
            transform: translateY(-35%);
        }
        .admin-hero .carousel-caption-custom h1 {
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            max-width: none;
            margin: 0;
            font-size: clamp(.98rem, 1.4vw, 1.4rem);
            font-weight: 600;
            letter-spacing: .025em;
            text-shadow: 0 3px 22px rgba(0, 0, 0, .4);
            line-height: 1.08;
            color: #fff;
        }
        .admin-hero .carousel-caption-custom p {
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-style: normal;
            margin: 0 0 .6rem;
            color: #ffcf36;
            font-size: .66rem;
            font-weight: 700;
            letter-spacing: .14em;
            line-height: 1.5;
            text-shadow: 0 1px 5px rgba(0, 0, 0, .45);
            text-transform: uppercase;
        }
        .admin-hero { position: relative; }
        .admin-hero-indicators {
            bottom: 1.35rem;
            align-items: center;
            gap: 1.1rem;
            margin: 0 auto;
        }
        .admin-hero-indicators::before {
            position: absolute;
            z-index: 0;
            top: 50%;
            right: 0;
            left: 0;
            border-top: 2px dotted rgba(255,255,255,.82);
            content: "";
            pointer-events: none;
        }
        .admin-hero-indicators [data-bs-target] {
            position: relative;
            z-index: 1;
            width: 13px;
            height: 13px;
            flex: 0 0 13px;
            margin: 0;
            border: 2px solid rgba(255,255,255,.9);
            border-radius: 50%;
            background: rgba(255,255,255,.45);
            opacity: 1;
        }
        .admin-hero-indicators .active {
            width: 22px;
            height: 22px;
            flex-basis: 22px;
            border: 3px solid #fff;
            background: var(--gold);
            box-shadow: 0 0 0 3px rgba(200,150,30,.3);
        }
        .hero-manage-actions {
            position: absolute;
            right: 1rem;
            top: 1rem;
            z-index: 10;
            display: flex;
            flex-wrap: wrap;
            justify-content: flex-end;
            gap: .5rem;
        }
        .hero-manage-actions .btn { box-shadow: 0 3px 12px rgba(0,0,0,.35); }
        .admin-hero-empty { min-height: 420px; background: linear-gradient(135deg, #6b5215, #c8961e); }
        .section-heading {
            color: #302817;
            border-left: 4px solid var(--gold);
            padding-left: 12px;
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-size: clamp(1.35rem, 2vw, 1.65rem);
            font-weight: 800;
        }
        .content-section {
            position: relative;
            padding: clamp(1rem, 2.5vw, 2rem);
            border: 1px solid rgba(160,112,16,.22);
            border-radius: 20px;
            background: #fff;
            box-shadow: 0 12px 30px rgba(60,43,10,.10);
        }
        .content-section .section-heading { color: #302817; border-color: var(--gold); }
        .content-section .btn-outline-warning {
            color: var(--gold-dark);
            border-color: rgba(160,112,16,.62);
            background: #fff;
        }
        .content-section .btn-outline-warning:hover {
            color: #fff;
            background: var(--gold-dark);
            border-color: var(--gold-dark);
        }
        .empty-reviews {
            color: #756b58 !important;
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
        .admin-card {
            background: #fff;
            color: #302817;
            border: 1px solid rgba(160,112,16,.18);
            border-radius: 16px;
            overflow: hidden;
        }
        .content-section .admin-card {
            border: 1px solid rgba(160,112,16,.18);
            border-radius: 16px;
            box-shadow: 0 8px 22px rgba(60,43,10,.10) !important;
            transition: transform .2s ease, border-color .2s ease, box-shadow .2s ease;
        }
        .content-section .admin-card:hover {
            transform: translateY(-3px);
            border-color: rgba(200,150,30,.58);
            box-shadow: 0 14px 28px rgba(60,43,10,.16) !important;
        }
        .admin-card .card-body { background: #fff; }
        .admin-card .card-title { color: #302817; font-weight: 700; }
        .admin-card .card-text { color: #756b58 !important; }
        .artifact-card-image { height: 280px !important; object-fit: contain !important; background: #fdf6e3; }
        .artifact-card-title { font-size: 1rem; }
        .content-section .admin-card.artifact-condition-alert {
            border: 2px solid rgba(220, 53, 69, .72) !important;
            box-shadow: 0 6px 20px rgba(220, 53, 69, .12) !important;
        }
        .content-section .admin-card.artifact-condition-normal { border: 1px solid rgba(160,112,16,.18) !important; }
        .admin-artifact-search {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: .65rem;
            margin-bottom: .35rem;
        }
        .admin-artifact-search .input-group {
            min-width: min(100%, 300px);
            flex: 1 1 320px;
            overflow: hidden;
            border: 1px solid rgba(160,112,16,.35);
            border-radius: 999px;
            background: #fff;
        }
        .admin-artifact-search .form-control {
            border: 0;
            box-shadow: none;
        }
        .admin-artifact-search .btn-search {
            width: 48px;
            border: 0;
            background: #a07010;
            color: #fff;
        }
        .admin-artifact-search .btn-search:hover { background: #79550b; }
        .admin-artifact-search .form-select {
            width: auto;
            min-width: 150px;
            border-color: rgba(160,112,16,.35);
            border-radius: 999px;
            color: #79550b;
            font-weight: 700;
        }
        .admin-artifact-database-note {
            flex: 0 0 100%;
            color: #81745d;
            font-size: .78rem;
        }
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
            max-width: 1280px;
            margin: 0 auto;
            padding: clamp(1.25rem, 4vw, 3rem);
            border: 1px solid rgba(200,150,30,.3);
            border-top: 4px solid #c8961e;
            border-radius: 18px;
            background: linear-gradient(145deg, #fffdfa, #fff);
            color: #514735;
            box-shadow: 0 12px 28px rgba(60,43,10,.12);
        }
        .intro-preview-figure { margin: .65rem auto 0; text-align: center; }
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
        .intro-preview-edit { display: flex; justify-content: flex-end; margin-bottom: 1rem; }
        .intro-preview-edit .btn { border-radius: 999px; }
        .museum-intro-editor-frame {
            display: block;
            width: 100%;
            height: 600px;
            border: 0;
            border-radius: 16px;
            background: #f8f5ee;
        }
        .dashboard-quick-links {
            display: grid;
            grid-template-columns: repeat(5, minmax(0, 1fr));
            margin-bottom: 1.25rem;
            padding: .35rem .7rem;
            border-radius: 1rem;
            background: #fff;
            box-shadow: 0 8px 24px rgba(60,43,10,.08);
        }
        .dashboard-quick-link {
            display: flex;
            min-width: 0;
            align-items: center;
            justify-content: space-between;
            gap: .55rem;
            padding: 1.1rem .8rem;
            border-right: 1px solid #d5d2cc;
            color: #9b9892;
            text-decoration: none;
            transition: color .18s ease, background-color .18s ease;
        }
        .dashboard-quick-link:last-child { border-right: 0; }
        .dashboard-quick-link:hover,
        .dashboard-quick-link:focus-visible {
            color: #75530b;
            background: #fffaf0;
        }
        .dashboard-quick-link:focus-visible {
            outline: 2px solid var(--gold-dark);
            outline-offset: -2px;
        }
        .dashboard-quick-link-label {
            display: block;
            color: #89847d;
            font-size: clamp(1rem, 1.35vw, 1.45rem);
            font-weight: 900;
            letter-spacing: -.045em;
            line-height: 1.12;
        }
        .dashboard-quick-link:hover .dashboard-quick-link-label,
        .dashboard-quick-link:focus-visible .dashboard-quick-link-label { color: #75530b; }
        .dashboard-quick-link-value {
            display: block;
            margin-top: .3rem;
            color: #a07010;
            font-size: .9rem;
            font-weight: 800;
            line-height: 1.2;
            overflow-wrap: anywhere;
        }
        .dashboard-quick-link-arrow {
            display: grid;
            width: 2.1rem;
            height: 2.1rem;
            flex: 0 0 2.1rem;
            place-items: center;
            border: 2px solid currentColor;
            border-radius: 50%;
            color: #aaa7a1;
            font-size: .95rem;
            transition: transform .18s ease, color .18s ease;
        }
        .dashboard-quick-link:hover .dashboard-quick-link-arrow,
        .dashboard-quick-link:focus-visible .dashboard-quick-link-arrow {
            color: #a07010;
            transform: translateX(2px);
        }
        .dashboard-quick-link-badge {
            display: inline-grid;
            min-width: 1.25rem;
            height: 1.25rem;
            margin-left: .3rem;
            padding: 0 .25rem;
            place-items: center;
            border-radius: 999px;
            background: #dc3545;
            color: #fff;
            font-size: .7rem;
            font-weight: 800;
            vertical-align: middle;
        }
        @media (max-width: 1199.98px) {
            .dashboard-quick-links { grid-template-columns: repeat(3, minmax(0, 1fr)); }
            .dashboard-quick-link:nth-child(3n) { border-right: 0; }
            .dashboard-quick-link:nth-child(-n+3) { border-bottom: 1px solid #d5d2cc; }
        }
        @media (max-width: 767.98px) {
            .dashboard-quick-links { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .dashboard-quick-link,
            .dashboard-quick-link:nth-child(3n) { border-right: 1px solid #d5d2cc; }
            .dashboard-quick-link:nth-child(2n),
            .dashboard-quick-link:last-child { border-right: 0; }
            .dashboard-quick-link:nth-child(-n+4) { border-bottom: 1px solid #d5d2cc; }
            .dashboard-quick-link:last-child { grid-column: 1 / -1; }
        }
        @media (max-width: 575.98px) {
            .dashboard-quick-links { padding: .2rem .35rem; }
            .dashboard-quick-link { padding: .9rem .55rem; }
            .dashboard-quick-link-label { font-size: 1rem; }
            .dashboard-quick-link-arrow { width: 1.8rem; height: 1.8rem; flex-basis: 1.8rem; }
            .dashboard-disclosure-summary-title { font-size: 1.25rem; }
        }
        .dashboard-disclosure { display: block; }
        .dashboard-disclosure > summary {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 1rem;
            padding: 1.15rem 0;
            border-bottom: 1px solid rgba(48,40,23,.32);
            cursor: pointer;
            list-style: none;
        }
        .dashboard-disclosure > summary::-webkit-details-marker { display: none; }
        .dashboard-disclosure[open] > .card-body,
        .dashboard-disclosure[open] > .dashboard-intro-preview-body {
            padding: clamp(1.25rem, 3vw, 2rem) !important;
            background: #e9e3d5;
        }
        .dashboard-disclosure-summary-title {
            margin: 0;
            color: #302817;
            font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
            font-size: 1.5rem;
            font-weight: 800;
            letter-spacing: 0;
            line-height: 1.25;
        }
        .dashboard-disclosure-summary-description { margin: .25rem 0 0; color: #71634a; }
        .dashboard-disclosure-toggle {
            display: grid;
            width: 2.5rem;
            height: 2.5rem;
            flex: 0 0 2.5rem;
            place-items: center;
            border: 1px solid rgba(160,112,16,.4);
            border-radius: 50%;
            color: #8c650f;
            font-size: 1rem;
        }
        .dashboard-disclosure-toggle .fa-minus { display: none; }
        .dashboard-disclosure[open] .dashboard-disclosure-toggle .fa-plus { display: none; }
        .dashboard-disclosure[open] .dashboard-disclosure-toggle .fa-minus { display: block; }
        .dashboard-metric-card {
            min-height: 88px;
            padding: .25rem 0 !important;
            border: 0 !important;
            border-radius: 0 !important;
            background: transparent !important;
            box-shadow: none;
        }
        #visitorAnalytics .table thead th {
            border-bottom-color: #d8c28c;
            background: #f8f0dc;
            color: #403821;
        }
        #visitorAnalytics .table tbody tr:nth-child(even) td {
            background: #fffaf0;
        }
        .review-card { background: var(--card); color: #f8f5ed; border: 1px solid rgba(200,150,30,.25); }
        .btn-gold { background: var(--gold); border-color: var(--gold); color: #fff; }
        .btn-gold:hover { background: var(--gold-dark); border-color: var(--gold-dark); color: #fff; }
        @media (max-width: 991.98px) {
            .admin-hero .carousel-caption-custom {
                right: 8%;
                width: min(34rem, 84vw);
            }
        }
        @media (max-width: 575.98px) {
            .admin-hero .carousel-bg {
                height: 80vh;
                height: 80svh;
                min-height: 500px;
                max-height: 620px;
            }
            .admin-hero .carousel-caption-custom {
                top: auto;
                right: 4%;
                bottom: 10%;
                left: 4%;
                width: auto;
                transform: none;
                text-align: center;
            }
            .admin-hero .carousel-caption-custom h1 {
                font-size: clamp(.98rem, 3.6vw, 1.3rem);
            }
            .admin-hero .carousel-caption-custom p {
                margin-bottom: .5rem;
                font-size: .62rem;
                letter-spacing: .11em;
            }
            .admin-hero-indicators { gap: .7rem; }
            .admin-artifact-search .input-group { flex-basis: 100%; }
            .admin-artifact-search .form-select { width: 100%; }
        }
        @media print {
            @page { size: A4 landscape; margin: 10mm; }
            body * { visibility: hidden !important; }
            #buildingConditionPanel:not([open]) > .card-body { display: block !important; }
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
        .virtual-tour-preview {
            width: 100%;
            max-width: 760px;
            aspect-ratio: 2 / 1;
            overflow: hidden;
            border: 1px solid #d8d2c4;
            border-radius: .75rem;
            background: #171613;
        }
        .virtual-tour-preview img {
            display: block;
            width: 100%;
            height: 100%;
            object-fit: contain;
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg admin-nav">
        <div class="container">
            <a class="navbar-brand fw-bold" href="index.php" style="font-family:'Noto Sans','Segoe UI',Arial,sans-serif" data-machine-translate>Bảo tàng Văn hóa Dân tộc Khmer</a>
            <button class="navbar-toggler border-0 text-white" type="button" data-bs-toggle="collapse" data-bs-target="#adminNav" aria-controls="adminNav" aria-expanded="false" aria-label="Mở menu" data-machine-translate-attribute="aria-label">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="adminNav">
                <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                    <li class="nav-item dropdown">
                        <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="fas fa-user-shield me-1"></i><span data-machine-translate>Admin</span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><a class="dropdown-item" href="profile.php"><i class="fas fa-id-card me-2 text-warning"></i><span data-machine-translate>Thông tin tài khoản</span></a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="post" action="logout.php" class="m-0">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="dropdown-item" type="submit"><i class="fas fa-sign-out-alt me-2 text-warning"></i><span data-machine-translate>Đăng xuất</span></button>
                                </form>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item d-flex justify-content-end">
                        <label class="visually-hidden" for="adminSiteLanguage" data-machine-translate>Chọn ngôn ngữ</label>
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
                $slideTitle = trim((string) ($slide['content'] ?? ''));
                $slideEyebrow = trim((string) ($museumIntro['intro_eyebrow'] ?? ''));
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
                    <?php if ($slideTitle !== ''): ?>
                    <div class="carousel-caption-custom">
                        <?php if ($slideEyebrow !== ''): ?>
                            <p data-machine-translate><?= htmlspecialchars($slideEyebrow, ENT_QUOTES, 'UTF-8') ?></p>
                        <?php endif; ?>
                        <h1 data-machine-translate><?= htmlspecialchars($slideTitle, ENT_QUOTES, 'UTF-8') ?></h1>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
            <?php $slideIndex++; endwhile; ?>
        </div>
        <?php if ($slides->num_rows > 1): ?>
            <button class="carousel-control-prev" type="button" data-bs-target="#adminHero" data-bs-slide="prev" aria-label="Banner trước">
                <span class="carousel-control-prev-icon" aria-hidden="true"></span>
                <span class="visually-hidden" data-machine-translate>Banner trước</span>
            </button>
            <button class="carousel-control-next" type="button" data-bs-target="#adminHero" data-bs-slide="next" aria-label="Banner tiếp theo">
                <span class="carousel-control-next-icon" aria-hidden="true"></span>
                <span class="visually-hidden" data-machine-translate>Banner tiếp theo</span>
            </button>
            <div class="carousel-indicators admin-hero-indicators">
                <?php for ($indicatorIndex = 0; $indicatorIndex < $slides->num_rows; $indicatorIndex++): ?>
                    <button type="button" data-bs-target="#adminHero" data-bs-slide-to="<?= $indicatorIndex ?>"
                            class="<?= $indicatorIndex === 0 ? 'active' : '' ?>"
                            aria-current="<?= $indicatorIndex === 0 ? 'true' : 'false' ?>"
                            aria-label="Chuyển đến ảnh <?= $indicatorIndex + 1 ?>"
                            data-machine-translate-attribute="aria-label"></button>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
        <div class="hero-manage-actions">
            <a href="slides.php" class="btn btn-outline-light btn-sm">
                <i class="fas fa-images me-1"></i><span data-machine-translate>Quản lý banner</span>
            </a>
        </div>
    </div>
    <?php else: ?>
    <div class="admin-hero-empty d-flex flex-column justify-content-center align-items-center text-center text-white p-4">
        <h1 class="h3 fw-bold mb-3" data-machine-translate>Chưa có banner trang chủ</h1>
        <a href="slides.php" class="btn btn-light">
            <i class="fas fa-plus me-1"></i><span data-machine-translate>Thêm banner</span>
        </a>
    </div>
    <?php endif; ?>

    <main class="container py-4">
        <?php if ($dashboardMessage !== ''): ?>
            <div class="alert alert-<?= htmlspecialchars($dashboardMessageType, ENT_QUOTES, 'UTF-8') ?>" role="status">
                <span data-machine-translate><?= htmlspecialchars($dashboardMessage, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
        <?php endif; ?>
        <nav class="dashboard-quick-links" aria-label="Điều hướng nhanh trong quản trị" data-machine-translate-attribute="aria-label">
            <a class="dashboard-quick-link" href="manage_content.php?type=events">
                <span>
                    <span class="dashboard-quick-link-label" data-machine-translate>Sự kiện</span>
                    <span class="dashboard-quick-link-value"><?= (int) $event_count ?></span>
                </span>
                <span class="dashboard-quick-link-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a class="dashboard-quick-link" href="manage_content.php?type=artifacts">
                <span>
                    <span class="dashboard-quick-link-label" data-machine-translate>Hiện vật</span>
                    <span class="dashboard-quick-link-value"><?= (int) $artifact_count ?></span>
                </span>
                <span class="dashboard-quick-link-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a class="dashboard-quick-link" href="manage_content.php?type=reviews">
                <span>
                    <span class="dashboard-quick-link-label" data-machine-translate>Đánh giá</span>
                    <span class="dashboard-quick-link-value">
                        <?= (int) $review_count ?>
                        <?php if ($unreadReviewCount > 0): ?>
                            <span class="dashboard-quick-link-badge" aria-label="<?= $unreadReviewCount ?> đánh giá mới chưa xem" data-machine-translate-attribute="aria-label"><?= $unreadReviewCount ?></span>
                        <?php endif; ?>
                    </span>
                </span>
                <span class="dashboard-quick-link-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a class="dashboard-quick-link" href="visit_registrations.php">
                <span>
                    <span class="dashboard-quick-link-label" data-machine-translate>Đăng ký</span>
                    <span class="dashboard-quick-link-value">
                        <?= (int) $registration_count ?>
                        <?php if ($unreadRegistrationCount > 0): ?>
                            <span class="dashboard-quick-link-badge" aria-label="<?= $unreadRegistrationCount ?> đăng ký mới chưa xem" data-machine-translate-attribute="aria-label"><?= $unreadRegistrationCount ?></span>
                        <?php endif; ?>
                    </span>
                </span>
                <span class="dashboard-quick-link-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
            </a>
            <a class="dashboard-quick-link" href="footer_settings.php">
                <span>
                    <span class="dashboard-quick-link-label" data-machine-translate>Hotline bảo tàng</span>
                    <span class="dashboard-quick-link-value"><?= htmlspecialchars($adminHotline, ENT_QUOTES, 'UTF-8') ?></span>
                </span>
                <span class="dashboard-quick-link-arrow" aria-hidden="true"><i class="fas fa-arrow-right"></i></span>
            </a>
        </nav>
        <section class="mb-4">
            <details id="virtualTourManagement" class="dashboard-disclosure">
                <summary class="dashboard-disclosure-summary">
                    <h2 class="h4 fw-bold dashboard-disclosure-summary-title">
                        <span data-machine-translate>Quản lý tham quan ảo 360°</span>
                    </h2>
                    <span class="dashboard-disclosure-toggle" aria-hidden="true">
                        <i class="fas fa-plus"></i><i class="fas fa-minus"></i>
                    </span>
                </summary>
                <div class="card-body p-3 p-md-4">
                    <?php $virtualTourPreview = admin_image_src($dashboardSettings['virtual_tour_image'], 'virtual-tour'); ?>
                    <?php if ($virtualTourPreview): ?>
                        <div class="mb-3">
                            <p class="form-label fw-semibold" data-machine-translate>Ảnh panorama hiện tại</p>
                            <div class="virtual-tour-preview">
                                <img src="<?= htmlspecialchars($virtualTourPreview, ENT_QUOTES, 'UTF-8') ?>"
                                     alt="Ảnh panorama đang dùng cho tham quan ảo">
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-info" role="status">
                            <span data-machine-translate>Chưa có ảnh panorama 360°. Trang chủ đang dùng Google Maps thay thế. Tải ảnh panorama tỷ lệ 2:1 để bật tham quan 360°.</span>
                        </div>
                    <?php endif; ?>
                    <form method="post" enctype="multipart/form-data" class="d-grid gap-3">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="dashboard_action" value="save_virtual_tour">
                        <div>
                            <label class="form-label" for="virtualTourTitle" data-machine-translate>Tiêu đề tham quan</label>
                            <input class="form-control" id="virtualTourTitle" type="text" name="virtual_tour_title"
                                   maxlength="200" required
                                   value="<?= htmlspecialchars($dashboardSettings['virtual_tour_title'], ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div>
                            <label class="form-label" for="tourImageFile" data-machine-translate>Ảnh panorama 360°</label>
                            <input class="form-control" id="tourImageFile" type="file" name="tour_image_file"
                                   accept="image/jpeg,image/png,image/webp">
                            <div class="form-text" data-machine-translate>Chọn ảnh panorama ngang tỷ lệ 2:1 (ví dụ 4000 × 2000 px), JPG, PNG hoặc WEBP, tối đa 5 MB. Để trống nếu muốn giữ ảnh hiện tại.</div>
                        </div>
                        <div>
                            <button type="submit" class="btn btn-warning text-white">
                                <i class="fas fa-save me-1"></i><span data-machine-translate>Lưu tham quan ảo</span>
                            </button>
                        </div>
                    </form>
                </div>
            </details>
        </section>
        <details id="visitorAnalytics" class="dashboard-disclosure mb-5">
            <summary class="dashboard-disclosure-summary">
                <div>
                    <h2 class="h4 fw-bold dashboard-disclosure-summary-title">
                        <span data-machine-translate>Lượt truy cập website</span>
                    </h2>
                </div>
                <span class="dashboard-disclosure-toggle" aria-hidden="true">
                    <i class="fas fa-plus"></i><i class="fas fa-minus"></i>
                </span>
            </summary>
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-end mb-3">
                    <form method="get" action="index.php#visitorAnalytics" class="d-flex flex-nowrap gap-2">
                        <label class="visually-hidden" for="visitorPeriod" data-machine-translate>Chọn khoảng thời gian lượt truy cập</label>
                        <select class="form-select w-auto" id="visitorPeriod" name="visitor_period">
                            <?php foreach ($visitorPeriodLabels as $periodValue => $periodLabel): ?>
                                <option value="<?= htmlspecialchars($periodValue, ENT_QUOTES, 'UTF-8') ?>" data-machine-translate <?= $visitorPeriod === $periodValue ? 'selected' : '' ?>>
                                    <?= htmlspecialchars($periodLabel, ENT_QUOTES, 'UTF-8') ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                        <button type="submit" class="btn btn-outline-secondary" data-machine-translate>Xem</button>
                    </form>
                </div>
                <?php if (($_GET['visitor_deleted'] ?? '') === '1'): ?>
                    <div class="alert alert-success py-2" role="status"><span data-machine-translate>Đã xóa dữ liệu lượt truy cập trong <?= htmlspecialchars($visitorPeriodLabels[$visitorPeriod], ENT_QUOTES, 'UTF-8') ?>.</span></div>
                <?php elseif (($_GET['visitor_deleted'] ?? '') === '0'): ?>
                    <div class="alert alert-info py-2" role="status" data-machine-translate>Khoảng thời gian đã chọn không có dữ liệu lượt truy cập để xóa.</div>
                <?php endif; ?>
                <div class="row g-3 mb-4 dashboard-visitor-metrics">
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
                    <p class="small text-muted mb-0"><span data-machine-translate>Xóa dữ liệu của <?= htmlspecialchars($visitorPeriodLabels[$visitorPeriod], ENT_QUOTES, 'UTF-8') ?> sẽ làm giảm tổng lượt xem toàn thời gian.</span></p>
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
        </details>
        <section class="row g-4 mb-5">
            <div class="col-12">
                <details id="buildingConditionPanel" class="dashboard-disclosure">
                    <summary class="dashboard-disclosure-summary">
                        <h2 class="h4 fw-bold dashboard-disclosure-summary-title">
                            <span data-machine-translate>Tình trạng bảo tàng</span>
                        </h2>
                        <span class="dashboard-disclosure-toggle" aria-hidden="true">
                            <i class="fas fa-plus"></i><i class="fas fa-minus"></i>
                        </span>
                    </summary>
                    <div class="card-body p-3 p-md-4">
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
                </details>
            </div>
        </section>
        <section class="mb-5">
            <details id="museumIntroPreview" class="dashboard-disclosure">
                <summary class="dashboard-disclosure-summary">
                    <h2 class="h4 fw-bold dashboard-disclosure-summary-title">
                        <span data-machine-translate>Giới thiệu bảo tàng</span>
                    </h2>
                    <span class="dashboard-disclosure-toggle" aria-hidden="true">
                        <i class="fas fa-plus"></i><i class="fas fa-minus"></i>
                    </span>
                </summary>
                <div class="dashboard-intro-preview-body">
                    <iframe id="museumIntroEditorFrame"
                            class="museum-intro-editor-frame"
                            src="museum_intro.php?embed=1"
                            title="Chỉnh sửa không gian và thuyết minh bảo tàng"
                            data-machine-translate-attribute="title"></iframe>
                </div>
            </details>
        </section>
        <script>
        (() => {
            const editorFrame = document.getElementById('museumIntroEditorFrame');
            if (!editorFrame) return;

            window.addEventListener('message', event => {
                if (event.origin !== window.location.origin || event.source !== editorFrame.contentWindow
                    || !event.data || event.data.type !== 'museum-intro-editor-height'
                    || !Number.isFinite(event.data.height)) {
                    return;
                }
                editorFrame.style.height = Math.max(1, Math.ceil(event.data.height)) + 'px';
            });
        })();
        </script>
    </main>
<?php
$isAdminDashboard = true;
include '../includes/footer.php';
?>