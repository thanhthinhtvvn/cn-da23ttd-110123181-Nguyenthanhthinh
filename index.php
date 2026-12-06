<?php
require_once 'config/db.php';
require_once 'includes/event_image.php';
require_once 'includes/event_description.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

$page_title = 'Trang chủ - Bảo tàng Văn hóa Dân tộc Khmer';

// 1. Chỉ gọi include header MỘT LẦN DUY NHẤT ở đây
include 'includes/header.php';

// Thống kê (kiểm tra bảng dữ liệu để không làm trang chủ lỗi khi database còn thiếu bảng cũ)
$countTables = static function (mysqli $database, string $table, string $fallbackTable = ''): int {
    $hasTable = $database->query("SHOW TABLES LIKE '" . $database->real_escape_string($table) . "'");
    if ($hasTable && $hasTable->num_rows > 0) {
        $countResult = $database->query("SELECT COUNT(*) AS total FROM `" . str_replace('`', '', $table) . '`');
        if (!$countResult) {
            error_log("Homepage table count failed for {$table}: " . $database->error);
            return 0;
        }
        $row = $countResult->fetch_assoc();
        return (int) ($row['total'] ?? 0);
    }
    if ($fallbackTable !== '') {
        $hasFallback = $database->query("SHOW TABLES LIKE '" . $database->real_escape_string($fallbackTable) . "'");
        if ($hasFallback && $hasFallback->num_rows > 0) {
            $countResult = $database->query("SELECT COUNT(*) AS total FROM `" . str_replace('`', '', $fallbackTable) . '`');
            if (!$countResult) {
                error_log("Homepage table count failed for {$fallbackTable}: " . $database->error);
                return 0;
            }
            $row = $countResult->fetch_assoc();
            return (int) ($row['total'] ?? 0);
        }
    }
    return 0;
};
$total_artifacts = $countTables($conn, 'artifacts');
$total_visits    = $countTables($conn, 'visit_registrations');
$total_events    = $countTables($conn, 'events');

// Sự kiện trên trang chủ có thể lọc theo trạng thái và ngày.
$featuredEventStatusValue = $_GET['featured_event_status'] ?? 'all';
$featuredEventStatus = is_string($featuredEventStatusValue)
    && in_array($featuredEventStatusValue, ['upcoming', 'ongoing', 'past', 'video'], true)
    ? $featuredEventStatusValue
    : 'all';
$featuredEventCalendarViewValue = $_GET['featured_event_view'] ?? 'day';
$featuredEventCalendarView = is_string($featuredEventCalendarViewValue)
    && in_array($featuredEventCalendarViewValue, ['day', 'month'], true)
    ? $featuredEventCalendarViewValue
    : 'day';
$featuredEventDateValue = $_GET['featured_event_date'] ?? date('Y-m-d');
$featuredEventDate = false;
if (is_string($featuredEventDateValue) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $featuredEventDateValue)) {
    $parsedFeaturedEventDate = DateTimeImmutable::createFromFormat('!Y-m-d', $featuredEventDateValue);
    if ($parsedFeaturedEventDate && $parsedFeaturedEventDate->format('Y-m-d') === $featuredEventDateValue) {
        $featuredEventDate = $parsedFeaturedEventDate;
    }
}
$featuredEventDateActiveValue = $_GET['featured_event_date_active'] ?? '0';
$featuredEventDateActive = is_string($featuredEventDateActiveValue)
    && $featuredEventDateActiveValue === '1'
    && $featuredEventDate instanceof DateTimeImmutable;
if (!($featuredEventDate instanceof DateTimeImmutable)) {
    $featuredEventDate = new DateTimeImmutable('today');
}
$featuredEventDateValue = $featuredEventDate->format('Y-m-d');
$featuredEventMonthValue = $_GET['featured_event_month'] ?? $featuredEventDate->format('Y-m');
$featuredEventMonth = false;
if (is_string($featuredEventMonthValue) && preg_match('/^\d{4}-\d{2}$/', $featuredEventMonthValue)) {
    $parsedFeaturedEventMonth = DateTimeImmutable::createFromFormat('!Y-m', $featuredEventMonthValue);
    if ($parsedFeaturedEventMonth && $parsedFeaturedEventMonth->format('Y-m') === $featuredEventMonthValue) {
        $featuredEventMonth = $parsedFeaturedEventMonth;
    }
}
if (!($featuredEventMonth instanceof DateTimeImmutable)) {
    $featuredEventMonth = $featuredEventDate->modify('first day of this month');
}
$featuredEventMonthValue = $featuredEventMonth->format('Y-m');
$featuredEventMonthStart = $featuredEventMonth->modify('first day of this month')->setTime(0, 0);
$featuredEventMonthEnd = $featuredEventMonthStart->modify('+1 month');
$featuredEventDayStart = $featuredEventDate->getTimestamp();
$featuredEventDayEnd = $featuredEventDate->modify('+1 day')->getTimestamp();
$featuredEvents = [];
$featuredUnscheduledEventCount = 0;
$eventResults = $conn->query('SELECT * FROM events ORDER BY created_at DESC, id DESC');
if ($eventResults) {
    $nowTimestamp = time();
    $todayStartTimestamp = strtotime('today');
    while ($event = $eventResults->fetch_assoc()) {
        $startTimestamp = !empty($event['start_at']) ? strtotime($event['start_at']) : false;
        $endTimestamp = !empty($event['end_at']) ? strtotime($event['end_at']) : false;
        $eventStatus = null;
        if ($startTimestamp !== false) {
            if ($startTimestamp > $nowTimestamp) {
                $eventStatus = 'upcoming';
            } elseif (($endTimestamp !== false && $endTimestamp < $nowTimestamp)
                || ($endTimestamp === false && $startTimestamp < $todayStartTimestamp)) {
                $eventStatus = 'past';
            } else {
                $eventStatus = 'ongoing';
            }
        } else {
            $featuredUnscheduledEventCount++;
        }
        $eventMatchesDateRange = true;
        if ($featuredEventDateActive) {
            $eventMatchesDateRange = $startTimestamp !== false
                && $startTimestamp < $featuredEventDayEnd
                && ($endTimestamp !== false
                    ? $endTimestamp >= $featuredEventDayStart
                    : $startTimestamp >= $featuredEventDayStart);
        } elseif ($featuredEventCalendarView === 'month') {
            $eventMatchesDateRange = $startTimestamp !== false
                && $startTimestamp < $featuredEventMonthEnd->getTimestamp()
                && ($endTimestamp !== false
                    ? $endTimestamp >= $featuredEventMonthStart->getTimestamp()
                    : $startTimestamp >= $featuredEventMonthStart->getTimestamp());
        }
        if ($eventMatchesDateRange
            && ($featuredEventStatus === 'all' || $eventStatus === $featuredEventStatus)) {
            $featuredEvents[] = $event;
        }
    }
    if ($featuredEventDateActive) {
        usort($featuredEvents, static function (array $left, array $right): int {
            return (strtotime($left['start_at']) ?: 0) <=> (strtotime($right['start_at']) ?: 0);
        });
    }
} else {
    error_log('Homepage featured events query failed: ' . $conn->error);
}
$featuredEventGalleryImages = [];
$featuredEventGalleryError = '';
foreach ($featuredEvents as $featuredEvent) {
    $featuredEventId = (int) $featuredEvent['id'];
    $featuredEventGalleryImages[$featuredEventId] = [];
    $featuredImage = event_image_src($featuredEvent['image'] ?? '');
    if ($featuredImage !== null) {
        $featuredEventGalleryImages[$featuredEventId][] = $featuredImage;
    }
}
if (count($featuredEventGalleryImages) > 0) {
    $eventIds = implode(',', array_map('intval', array_keys($featuredEventGalleryImages)));
    $eventGalleryResult = $conn->query(
        'SELECT event_id, image FROM event_images WHERE event_id IN (' . $eventIds . ')
         ORDER BY sort_order ASC, id ASC'
    );
    if (!$eventGalleryResult) {
        error_log('Homepage event gallery query failed: ' . $conn->error);
        $featuredEventGalleryError = 'Không thể tải toàn bộ ảnh sự kiện lúc này.';
    } else {
        while ($galleryImage = $eventGalleryResult->fetch_assoc()) {
            $eventId = (int) $galleryImage['event_id'];
            $galleryImageSrc = event_image_src($galleryImage['image'] ?? '');
            if ($galleryImageSrc !== null
                && !in_array($galleryImageSrc, $featuredEventGalleryImages[$eventId], true)) {
                $featuredEventGalleryImages[$eventId][] = $galleryImageSrc;
            }
        }
    }
}

// Hiện vật nổi bật
$featuredArtifactQueryError = '';
$featuredEventNavigationParams = [
    'featured_event_status' => $featuredEventStatus,
    'featured_event_view' => $featuredEventCalendarView,
    'featured_event_month' => $featuredEventMonthValue,
];
if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['vi', 'en', 'km'], true)) {
    $featuredEventNavigationParams['lang'] = $_GET['lang'];
}
$featuredEventDayUrl = static function (DateTimeImmutable $day) use ($featuredEventNavigationParams): string {
    $params = $featuredEventNavigationParams;
    $params['featured_event_date'] = $day->format('Y-m-d');
    $params['featured_event_date_active'] = '1';
    $params['featured_event_view'] = 'day';
    $params['featured_event_month'] = $day->format('Y-m');
    return 'index.php?' . http_build_query($params) . '#featured-events';
};
$featuredEventAllDaysUrl = static function () use ($featuredEventNavigationParams): string {
    $params = $featuredEventNavigationParams;
    $params['featured_event_date'] = date('Y-m-d');
    $params['featured_event_date_active'] = '0';
    $params['featured_event_view'] = 'day';
    return 'index.php?' . http_build_query($params) . '#featured-events';
};
$featuredEventMonthUrl = static function (DateTimeImmutable $month) use ($featuredEventNavigationParams): string {
    $params = $featuredEventNavigationParams;
    $params['featured_event_month'] = $month->format('Y-m');
    $params['featured_event_date'] = $month->format('Y-m-01');
    $params['featured_event_date_active'] = '0';
    $params['featured_event_view'] = 'month';
    return 'index.php?' . http_build_query($params) . '#featured-events';
};
$featuredEventAllMonthDaysUrl = static function () use ($featuredEventNavigationParams, $featuredEventMonthStart): string {
    $params = $featuredEventNavigationParams;
    $params['featured_event_date'] = $featuredEventMonthStart->format('Y-m-d');
    $params['featured_event_date_active'] = '0';
    $params['featured_event_view'] = 'month';
    return 'index.php?' . http_build_query($params) . '#featured-events';
};
$featuredEventDayOptions = [];
for ($dayOffset = 0; $dayOffset < 7; $dayOffset++) {
    $featuredEventDayOptions[] = $featuredEventDate->modify('+' . $dayOffset . ' day');
}
$featuredEventMonthOptions = [];
for ($monthOffset = 0; $monthOffset < 5; $monthOffset++) {
    $featuredEventMonthOptions[] = $featuredEventMonth->modify('+' . $monthOffset . ' month');
}
$artifactQuery = 'SELECT a.* FROM artifacts a ORDER BY a.created_at DESC, a.id DESC LIMIT 3';
$artifacts = $conn->query($artifactQuery);
if (!$artifacts) {
    error_log('Homepage featured artifacts query failed: ' . $conn->error);
    $featuredArtifactQueryError = 'Không thể tải danh sách hiện vật từ CSDL lúc này.';
}
$featuredArtifactItems = [];
if ($artifacts) {
    while ($artifact = $artifacts->fetch_assoc()) {
        $featuredArtifactItems[] = $artifact;
    }
}

// Slides trang chủ
$mediaTable = $conn->query("SHOW COLUMNS FROM `media` LIKE 'table'");
if ($mediaTable && $mediaTable->num_rows > 0) {
    $slides = $conn->query("SELECT id, content, url FROM media WHERE `table` = 'hero_slides' ORDER BY id ASC");
} else {
    // Tương thích database cũ chưa có cột table: hiển thị các ảnh hiện có làm banner trang chủ.
    $slides = $conn->query("SELECT id, content, url FROM media ORDER BY id ASC LIMIT 5");
}
$featuredEventVideos = [];
if ($mediaTable && $mediaTable->num_rows > 0) {
    $eventVideoResult = $conn->query(
        "SELECT content, url FROM media WHERE `table` = 'event_video' ORDER BY id DESC"
    );
    if (!$eventVideoResult) {
        error_log('Homepage featured event video query failed: ' . $conn->error);
    } else {
        while ($videoRow = $eventVideoResult->fetch_assoc()) {
            $rawVideoUrl = trim((string) ($videoRow['url'] ?? ''));
            $videoSource = '';
            if (filter_var($rawVideoUrl, FILTER_VALIDATE_URL)) {
                $videoScheme = strtolower((string) parse_url($rawVideoUrl, PHP_URL_SCHEME));
                if (in_array($videoScheme, ['http', 'https'], true)) {
                    $videoSource = $rawVideoUrl;
                }
            } else {
                $videoPath = ltrim(str_replace('\\', '/', $rawVideoUrl), '/');
                if (preg_match('#^uploads/videos/[A-Za-z0-9._-]+\.(?:mp4|webm|ogv)$#i', $videoPath)
                    && is_file(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $videoPath))) {
                    $videoSource = $videoPath;
                }
            }
            if ($videoSource !== '') {
                $featuredEventVideos[] = [
                    'content' => trim((string) ($videoRow['content'] ?? '')),
                    'video_src' => $videoSource,
                ];
            }
        }
    }
}
$slides_arr = [];
if ($slides && $slides->num_rows > 0) {
    while ($s = $slides->fetch_assoc()) {
        $slides_arr[] = $s;
    }
}

$museumIntroSettings = [
    'intro_eyebrow' => 'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long',
    'intro_title' => 'Giới thiệu về bảo tàng',
    'intro_lead' => 'Nơi lưu giữ và giới thiệu những giá trị văn hóa đặc sắc của đồng bào Khmer.',
    'history_image' => '',
    'intro_history_title' => 'Lịch sử hình thành và sứ mệnh',
    'intro_history_first' => 'Bảo tàng được hình thành với mong muốn gìn giữ, nghiên cứu và giới thiệu di sản văn hóa Khmer Nam Bộ...',
    'intro_history_second' => 'Thông qua các hiện vật và không gian trưng bày...',
    'intro_narration_mode' => 'speech',
    'intro_audio_vi' => '',
    'intro_audio_en' => '',
    'intro_audio_km' => '',
    'virtual_tour_image' => '',
    'virtual_tour_title' => 'Tham quan ảo 360°',
];
$settingsTable = $conn->query("SHOW TABLES LIKE 'site_settings'");
if ($settingsTable && $settingsTable->num_rows > 0) {
    $introSettingsResult = $conn->query('SELECT setting_key, setting_value FROM site_settings');
    if ($introSettingsResult) {
        while ($setting = $introSettingsResult->fetch_assoc()) {
            if (array_key_exists($setting['setting_key'], $museumIntroSettings)) {
                $museumIntroSettings[$setting['setting_key']] = $setting['setting_value'];
            }
        }
    }
}
$museumSpaceImages = [];
$museumSpaceImagesError = '';
if ($mediaTable && $mediaTable->num_rows > 0) {
    $spaceImagesResult = $conn->query(
        "SELECT content, url FROM media WHERE `table` = 'museum_spaces' ORDER BY id ASC"
    );
    if (!$spaceImagesResult) {
        error_log('Homepage museum space image query failed: ' . $conn->error);
        $museumSpaceImagesError = 'Không thể tải ảnh không gian bảo tàng lúc này.';
    } else {
        while ($spaceImage = $spaceImagesResult->fetch_assoc()) {
            $spaceImagePath = str_replace('\\', '/', trim((string) ($spaceImage['url'] ?? '')));
            if (!preg_match('#^uploads/museum-spaces/[a-f0-9]{32}\.(?:jpg|png|gif|webp)$#i', $spaceImagePath)
                || !is_file(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $spaceImagePath))) {
                continue;
            }
            $spaceImageCaption = trim((string) ($spaceImage['content'] ?? ''));
            $museumSpaceImages[] = [
                'src' => $spaceImagePath,
                'caption' => $spaceImageCaption !== '' ? $spaceImageCaption : 'Không gian tại bảo tàng',
            ];
        }
    }
}
$museumSpacePhotoCount = max(1, count($museumSpaceImages));
$storedHistoryImage = str_replace('\\', '/', trim((string) $museumIntroSettings['history_image']));
$museumHistoryImageSrc = '';
if (preg_match('#^(?:images|uploads/museum-intro)/[A-Za-z0-9._-]+\.(?:jpg|jpeg|png|gif|webp)$#i', $storedHistoryImage)
    && is_file(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storedHistoryImage))) {
    $museumHistoryImageSrc = $storedHistoryImage;
}
$virtualTourImageSrc = '';
$googleMapsTourEmbedUrl = 'https://www.google.com/maps?layer=c&cbll=9.9161858,106.3050168&cbp=12,348.48,,0,0&output=svembed';
$storedTourImage = trim((string) $museumIntroSettings['virtual_tour_image']);
if (preg_match('#^uploads/virtual-tour/[a-f0-9]{32}\.(jpg|png|webp)$#i', $storedTourImage)
    && is_file(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storedTourImage))) {
    $virtualTourImageSrc = $storedTourImage;
}

$narrationAudio = [];
foreach (['vi', 'en', 'km'] as $languageCode) {
    $storedAudioPath = trim((string) $museumIntroSettings['intro_audio_' . $languageCode]);
    if (preg_match('#^uploads/narration/[a-f0-9]{32}\.(mp3|m4a|wav|ogg)$#i', $storedAudioPath)
        && is_file(__DIR__ . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $storedAudioPath))) {
        $narrationAudio[$languageCode] = $storedAudioPath;
    } else {
        $narrationAudio[$languageCode] = '';
    }
}
$narrationMode = in_array($museumIntroSettings['intro_narration_mode'], ['speech', 'audio'], true)
    ? $museumIntroSettings['intro_narration_mode']
    : 'speech';
?>

<style>
    .museum-homepage .navbar-custom {
        position: fixed;
        top: 0;
        right: 0;
        left: 0;
        z-index: 1030;
        width: 100%;
        border-bottom: 1px solid rgba(255, 255, 255, .16);
        background: linear-gradient(180deg, rgba(5, 9, 20, .78), rgba(5, 9, 20, .08));
    }
    .museum-homepage .navbar-custom .navbar-brand,
    .museum-homepage .navbar-custom .nav-link {
        color: #fff !important;
        text-shadow: 0 1px 5px rgba(0, 0, 0, .45);
    }
    .museum-homepage .navbar-custom .navbar-brand {
        font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
        font-size: .95rem;
        font-weight: 700 !important;
        letter-spacing: .01em;
        white-space: nowrap;
    }
    .museum-homepage .navbar-custom .navbar-brand span {
        display: block;
        min-width: 0;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .museum-homepage .navbar-custom .nav-link.is-active::after {
        transform: scaleX(1);
    }
    .museum-homepage .navbar-custom .nav-link:hover:not(.is-active),
    .museum-homepage .navbar-custom .nav-link:focus-visible:not(.is-active) {
        color: #ffcf36 !important;
    }
    .museum-homepage .navbar-custom .nav-link::after {
        background: #ffcf36;
    }
    .museum-homepage .navbar-custom .language-picker {
        border-color: rgba(255, 255, 255, .58);
        background: rgba(10, 14, 24, .28);
        color: #fff;
    }
    .museum-homepage .navbar-custom .language-picker .form-select {
        color: #fff;
    }
    .museum-homepage .navbar-custom .navbar-toggler {
        border-color: rgba(255, 255, 255, .55);
    }
    .museum-homepage .navbar-custom .navbar-toggler-icon {
        filter: brightness(0) invert(1);
    }

    #heroCarousel .carousel-item {
        height: 86vh;
        height: 86svh;
        min-height: 580px;
        max-height: 820px;
        background-color: #1a1612;
    }
    #heroCarousel .carousel-overlay {
        position: absolute;
        inset: 0;
        background:
            linear-gradient(90deg, rgba(5, 8, 15, .12) 0%, rgba(5, 8, 15, .24) 39%, rgba(5, 8, 15, .82) 100%),
            linear-gradient(180deg, rgba(3, 5, 10, .3) 0%, transparent 36%, rgba(3, 5, 10, .18) 100%);
        pointer-events: none;
    }
    #heroCarousel .carousel-banner-image {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center 45%;
    }
    #heroCarousel .carousel-caption-custom {
        position: absolute;
        top: 59%;
        right: clamp(3rem, 9vw, 9rem);
        bottom: auto;
        left: auto;
        width: min(46rem, 52vw);
        padding: 0;
        color: #fff;
        text-align: left;
        transform: translateY(-35%);
        z-index: 5;
    }
    #heroCarousel .hero-kicker {
        margin-bottom: .6rem;
        color: #ffcf36;
        font-size: .66rem;
        font-weight: 700;
        letter-spacing: .14em;
        line-height: 1.5;
        text-transform: uppercase;
    }
    #heroCarousel .hero-title {
        max-width: none;
        margin-bottom: 0;
        color: #fff;
        font-size: clamp(.98rem, 1.4vw, 1.4rem);
        font-weight: 600;
        letter-spacing: .025em;
        line-height: 1.08;
        text-shadow: 0 3px 22px rgba(0, 0, 0, .4);
    }
    .homepage-highlight-heading {
        color: #8a620d !important;
        font-weight: 800 !important;
    }
    #heroCarousel .carousel-control-prev,
    #heroCarousel .carousel-control-next {
        width: 7%;
        opacity: .8;
    }
    #heroCarousel .carousel-control-prev:hover,
    #heroCarousel .carousel-control-next:hover {
        opacity: 1;
    }
    #heroCarousel .hero-timeline-indicators {
        right: 0;
        bottom: 1rem;
        left: 0;
        z-index: 6;
        display: flex;
        width: min(78%, 620px);
        justify-content: center;
        margin: 0 auto;
        padding: 0;
    }
    #heroCarousel .hero-timeline-indicators [data-bs-target] {
        position: relative;
        flex: 1 1 80px;
        width: auto;
        height: 34px;
        margin: 0;
        border: 0;
        background: transparent;
        opacity: 1;
        text-indent: 0;
    }
    #heroCarousel .hero-timeline-indicators [data-bs-target]::before {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 100%;
        border-top: 2px dotted rgba(255, 255, 255, .9);
        content: "";
        transform: translateY(-50%);
    }
    #heroCarousel .hero-timeline-indicators [data-bs-target]:last-child::before {
        display: none;
    }
    #heroCarousel .hero-timeline-indicators [data-bs-target]::after {
        position: absolute;
        top: 50%;
        left: 50%;
        width: 11px;
        height: 11px;
        border: 2px solid #fff;
        border-radius: 50%;
        background: rgba(255, 255, 255, .55);
        content: "";
        transform: translate(-50%, -50%);
        transition: width .2s ease, height .2s ease, background .2s ease, box-shadow .2s ease;
    }
    #heroCarousel .hero-timeline-indicators [data-bs-target].active::after {
        width: 16px;
        height: 16px;
        background: #C8961E;
        box-shadow: 0 0 0 4px rgba(255, 255, 255, .25);
    }
    #heroCarousel .hero-timeline-indicators [data-bs-target]:focus-visible {
        outline: 2px solid #fff;
        outline-offset: 2px;
    }
    @media (max-width: 1199.98px) {
        .museum-homepage .navbar-custom .navbar-collapse {
            border: 1px solid rgba(255, 255, 255, .16);
            background: rgba(7, 11, 22, .96);
            backdrop-filter: blur(12px);
        }
        .museum-homepage .navbar-custom .nav-link {
            color: #fff !important;
        }
        .museum-homepage .navbar-custom .nav-link:hover,
        .museum-homepage .navbar-custom .nav-link:focus-visible,
        .museum-homepage .navbar-custom .nav-link:active,
        .museum-homepage .navbar-custom .nav-link.is-active {
            color: #212529 !important;
            background: #fff !important;
            text-shadow: none;
        }
        .museum-homepage .navbar-custom .nav-link.is-active::after {
            display: block;
            right: 20px;
            bottom: 0;
            left: 20px;
        }
    }
    @media (max-width: 991.98px) {
        #heroCarousel .carousel-item {
            height: 68vh;
            height: 68svh;
            min-height: 480px;
            max-height: 640px;
        }
        #heroCarousel .carousel-caption-custom {
            right: 8%;
            width: min(50rem, 84vw);
        }
    }
    @media (max-width: 575.98px) {
        #heroCarousel .carousel-item {
            height: 58vh;
            height: 58svh;
            min-height: 360px;
            max-height: 480px;
        }
        #heroCarousel .carousel-overlay {
            background:
                linear-gradient(180deg, rgba(5, 8, 15, .26) 0%, rgba(5, 8, 15, .1) 28%, rgba(5, 8, 15, .84) 100%);
        }
        #heroCarousel .carousel-banner-image {
            object-position: 42% center;
        }
        #heroCarousel .carousel-caption-custom {
            top: auto;
            right: 4%;
            bottom: 10%;
            left: 4%;
            width: auto;
            transform: none;
            text-align: center;
        }
        #heroCarousel .hero-kicker {
            margin-bottom: .5rem;
            font-size: .62rem;
            letter-spacing: .11em;
        }
        #heroCarousel .hero-title {
            margin-bottom: 0;
            font-size: clamp(.98rem, 3.6vw, 1.3rem);
        }
        #heroCarousel .hero-timeline-indicators {
            bottom: .6rem;
            width: min(82%, 420px);
        }
        #heroCarousel .hero-timeline-indicators [data-bs-target] {
            flex-basis: 54px;
            height: 30px;
        }
    }
</style>

<?php if (!empty($slides_arr)): ?>
<div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="4000">
    <div class="carousel-indicators hero-timeline-indicators">
        <?php foreach ($slides_arr as $i => $s): ?>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>"
            aria-label="Chuyển đến banner <?= $i + 1 ?>"
            <?= $i === 0 ? 'class="active" aria-current="true"' : '' ?>></button>
        <?php endforeach; ?>
    </div>
    <div class="carousel-inner">
        <?php foreach ($slides_arr as $i => $slide): 
            $rawUrl = trim($slide['url']);
            $filename = basename($rawUrl);
            $slideTitle = trim((string) ($slide['content'] ?? ''));
            $slideEyebrow = trim((string) $museumIntroSettings['intro_eyebrow']);
            $imgUrl = 'images/' . $filename;
            if ($rawUrl !== '' && filter_var($rawUrl, FILTER_VALIDATE_URL)) {
                $imgUrl = $rawUrl;
            } else {
                if (is_file(__DIR__ . '/images/' . $filename)) {
                    $imgUrl = 'images/' . $filename;
                } elseif (is_file(__DIR__ . '/uploads/' . $filename)) {
                    $imgUrl = 'uploads/' . $filename;
                } elseif (is_file(__DIR__ . '/' . ltrim($rawUrl, '/'))) {
                    $imgUrl = ltrim($rawUrl, '/');
                }
            }
        ?>
        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>">
            <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>"
                 class="carousel-banner-image" alt="" aria-hidden="true">
            <div class="carousel-overlay" aria-hidden="true"></div>
            <?php if ($slideTitle !== ''): ?>
            <div class="carousel-caption-custom">
                <?php if ($slideEyebrow !== ''): ?>
                    <p class="hero-kicker" data-machine-translate>
                        <?= htmlspecialchars($slideEyebrow, ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
                <h1 class="hero-title" data-machine-translate>
                    <?= htmlspecialchars($slideTitle, ENT_QUOTES, 'UTF-8') ?>
                </h1>
            </div>
            <?php endif; ?>
        </div>
        <?php endforeach; ?>
    </div>
    <button class="carousel-control-prev" type="button" data-bs-target="#heroCarousel" data-bs-slide="prev">
        <span class="carousel-control-prev-icon"></span>
    </button>
    <button class="carousel-control-next" type="button" data-bs-target="#heroCarousel" data-bs-slide="next">
        <span class="carousel-control-next-icon"></span>
    </button>
</div>
<?php endif; ?>

<?php if ($virtualTourImageSrc !== ''): ?>
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.css">
<?php endif; ?>

<div class="homepage-heritage-background">
<section class="museum-intro py-5" id="museum-intro">
    <div class="container">
        <div class="museum-intro-content mx-auto">
            <div id="museumNarrationControls" class="museum-narration-controls d-none">
                <button type="button" class="btn btn-outline-warning rounded-circle museum-narration-button" id="museumNarrationButton"
                        data-mode="<?= htmlspecialchars($narrationMode, ENT_QUOTES, 'UTF-8') ?>"
                        data-audio-vi="<?= htmlspecialchars($narrationAudio['vi'], ENT_QUOTES, 'UTF-8') ?>"
                        data-audio-en="<?= htmlspecialchars($narrationAudio['en'], ENT_QUOTES, 'UTF-8') ?>"
                        data-audio-km="<?= htmlspecialchars($narrationAudio['km'], ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="Nghe thuyết minh" title="Nghe thuyết minh">
                    <i class="fas fa-volume-high" aria-hidden="true"></i>
                </button>
                <div id="museumNarrationStatus" class="museum-narration-status small text-muted"
                     role="status" aria-live="polite"></div>
            </div>
            <?php if ($museumSpaceImagesError !== ''): ?>
                <p class="text-danger text-center" role="status">
                    <?= htmlspecialchars($museumSpaceImagesError, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>
            <div class="museum-spaces-layout">
            <div class="museum-spaces-heading">
                <h2 data-machine-translate>Không gian bảo tàng</h2>
            </div>
            <div class="museum-spaces-frame">
            <div id="museumSpacesCarousel" class="carousel slide museum-spaces-carousel"
                 data-bs-touch="true" data-bs-interval="false"
                 role="region" aria-label="Không gian bảo tàng"
                 data-machine-translate-attribute="aria-label">
                <div class="carousel-inner">
                    <div class="carousel-item active" role="group" aria-roledescription="slide"
                         aria-label="Tham quan ảo 360 độ">
                        <div class="museum-intro-gallery-item">
                            <figure class="museum-history-photo museum-tour-card mb-0">
                                <div id="museumTourVirtualPanel" class="museum-tour-visual">
                                <?php if ($virtualTourImageSrc !== ''): ?>
                                    <div id="museumTourViewer" class="museum-tour-viewer"
                                         data-panorama="<?= htmlspecialchars($virtualTourImageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                         role="img" aria-label="Tham quan ảo 360 độ"></div>
                                    <p id="museumTourStatus" class="museum-tour-status small text-danger text-center d-none" role="status" aria-live="polite"></p>
                                <?php else: ?>
                                    <div class="museum-tour-map-frame">
                                        <iframe
                                            src="<?= htmlspecialchars($googleMapsTourEmbedUrl, ENT_QUOTES, 'UTF-8') ?>"
                                            title="Tham quan ảo 360 độ xung quanh Bảo tàng Văn hóa Dân tộc Khmer"
                                            allowfullscreen
                                            allow="accelerometer; gyroscope; xr-spatial-tracking"
                                            loading="eager"
                                            referrerpolicy="strict-origin-when-cross-origin">
                                        </iframe>
                                        <a href="https://maps.app.goo.gl/WqVGrAo7fPkNi5PY6"
                                           class="museum-tour-map-link btn btn-sm"
                                           target="_blank" rel="noopener noreferrer" data-machine-translate>Mở trên Google Maps</a>
                                    </div>
                                <?php endif; ?>
                                </div>
                                <?php if ($museumHistoryImageSrc !== ''): ?>
                                    <div id="museumTourHistoryPanel" class="museum-tour-visual d-none">
                                        <img class="museum-tour-history-image"
                                             src="<?= htmlspecialchars($museumHistoryImageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars($museumIntroSettings['intro_history_title'], ENT_QUOTES, 'UTF-8') ?>"
                                             data-machine-translate-attribute="alt">
                                    </div>
                                    <div class="museum-tour-view-switch" role="group" aria-label="Chế độ hiển thị" data-machine-translate-attribute="aria-label">
                                        <button type="button" class="is-active" data-museum-tour-mode="virtual" aria-pressed="true" data-machine-translate>Tham quan ảo</button>
                                        <button type="button" data-museum-tour-mode="history" aria-pressed="false" data-machine-translate>Ảnh tư liệu</button>
                                    </div>
                                <?php endif; ?>
                            </figure>
                        </div>
                    </div>
                    <?php if ($museumSpaceImages !== []): ?>
                        <?php foreach ($museumSpaceImages as $spaceImageIndex => $spaceImage): ?>
                            <div class="carousel-item"
                                 role="group" aria-roledescription="slide"
                                 aria-label="Ảnh không gian <?= $spaceImageIndex + 1 ?>">
                                <div class="museum-intro-gallery-item">
                                <figure class="museum-intro-photo mb-0">
                                    <img src="<?= htmlspecialchars($spaceImage['src'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($spaceImage['caption'], ENT_QUOTES, 'UTF-8') ?>"
                                         data-machine-translate-attribute="alt">
                                </figure>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="carousel-item" role="group" aria-roledescription="slide"
                             aria-label="Ảnh không gian bảo tàng">
                            <div class="museum-intro-gallery-item">
                                <div class="museum-intro-photo-placeholder" role="img" aria-label="Ảnh giới thiệu bảo tàng chưa được tải lên">
                                    <i class="fas fa-image" aria-hidden="true"></i>
                                    <span data-machine-translate>Ảnh giới thiệu bảo tàng chưa được tải lên</span>
                                </div>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="museum-spaces-slider">
                <input id="museumSpacesSlider" type="range" min="0" max="<?= $museumSpacePhotoCount ?>"
                       value="0" step="1" aria-label="Điều hướng không gian bảo tàng"
                       data-machine-translate-attribute="aria-label">
                <output class="museum-spaces-slider-count" aria-live="polite">
                    <span id="museumSpacesCurrentSlide">01</span>
                    <span>/ <?= str_pad((string) ($museumSpacePhotoCount + 1), 2, '0', STR_PAD_LEFT) ?></span>
                </output>
            </div>
            </div>
            </div>
            <script>
            (() => {
                const carouselElement = document.getElementById('museumSpacesCarousel');
                const slider = document.getElementById('museumSpacesSlider');
                const currentSlide = document.getElementById('museumSpacesCurrentSlide');
                if (!carouselElement || !slider || !currentSlide) return;

                const maxSlide = Number(slider.max);
                const updateSlider = (slideIndex) => {
                    const index = Math.max(0, Math.min(maxSlide, slideIndex));
                    slider.value = String(index);
                    slider.style.setProperty(
                        '--museum-space-progress',
                        `${maxSlide === 0 ? 0 : (index / maxSlide) * 100}%`
                    );
                    slider.setAttribute('aria-valuetext', `${index + 1} / ${maxSlide + 1}`);
                    currentSlide.textContent = String(index + 1).padStart(2, '0');
                };

                slider.addEventListener('input', () => updateSlider(Number(slider.value)));
                slider.addEventListener('change', () => {
                    if (!window.bootstrap || !window.bootstrap.Carousel) {
                        console.error('Bootstrap carousel is unavailable for the museum spaces slider.');
                        return;
                    }
                    window.bootstrap.Carousel.getOrCreateInstance(carouselElement).to(Number(slider.value));
                });
                carouselElement.addEventListener('slid.bs.carousel', (event) => updateSlider(event.to));
                updateSlider(0);
            })();
            </script>
            <?php if ($virtualTourImageSrc !== ''): ?>
            <script src="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js"></script>
            <script>
            (() => {
                const viewerElement = document.getElementById('museumTourViewer');
                const status = document.getElementById('museumTourStatus');
                if (!viewerElement || !status) return;
                const carousel = document.getElementById('museumSpacesCarousel');
                let tourViewer = null;
                const initializeTourViewer = () => {
                    if (tourViewer) {
                        tourViewer.resize();
                        return;
                    }
                    if (!window.pannellum || typeof window.pannellum.viewer !== 'function') {
                        status.textContent = 'Không thể tải trình tham quan 360°. Vui lòng tải lại trang.';
                        status.classList.remove('d-none');
                        console.error('The 360-degree panorama viewer library did not load.');
                        return;
                    }
                    tourViewer = window.pannellum.viewer('museumTourViewer', {
                        type: 'equirectangular',
                        panorama: viewerElement.dataset.panorama,
                        autoLoad: true,
                        showZoomCtrl: true,
                        showFullscreenCtrl: true,
                        mouseZoom: true,
                        hfov: 100,
                        pitch: 0,
                        yaw: 0
                    });
                };
                const tourSlide = viewerElement.closest('.carousel-item');
                if (carousel && tourSlide && !tourSlide.classList.contains('active')) {
                    carousel.addEventListener('slid.bs.carousel', () => {
                        if (tourSlide.classList.contains('active')) initializeTourViewer();
                    });
                } else {
                    initializeTourViewer();
                }
            })();
            </script>
            <?php endif; ?>
            <?php if ($museumHistoryImageSrc !== ''): ?>
            <script>
            (() => {
                const virtualPanel = document.getElementById('museumTourVirtualPanel');
                const historyPanel = document.getElementById('museumTourHistoryPanel');
                const modeButtons = document.querySelectorAll('[data-museum-tour-mode]');
                if (!virtualPanel || !historyPanel) return;
                modeButtons.forEach((button) => {
                    button.addEventListener('click', () => {
                        const showHistory = button.dataset.museumTourMode === 'history';
                        virtualPanel.classList.toggle('d-none', showHistory);
                        historyPanel.classList.toggle('d-none', !showHistory);
                        if (!showHistory) window.dispatchEvent(new Event('resize'));
                        modeButtons.forEach((modeButton) => {
                            const isActive = modeButton === button;
                            modeButton.classList.toggle('is-active', isActive);
                            modeButton.setAttribute('aria-pressed', isActive ? 'true' : 'false');
                        });
                    });
                });
            })();
            </script>
            <?php endif; ?>

            <div class="visually-hidden" aria-hidden="true">
                <p class="museum-intro-lead" data-machine-translate><?= htmlspecialchars($museumIntroSettings['intro_lead'], ENT_QUOTES, 'UTF-8') ?></p>
                <div class="museum-intro-history">
                    <h3 data-machine-translate><?= htmlspecialchars($museumIntroSettings['intro_history_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                    <p data-machine-translate><?= htmlspecialchars($museumIntroSettings['intro_history_first'], ENT_QUOTES, 'UTF-8') ?></p>
                    <p data-machine-translate><?= htmlspecialchars($museumIntroSettings['intro_history_second'], ENT_QUOTES, 'UTF-8') ?></p>
                </div>
            </div>
            </div>
        </div>
</section>
</div>
<script>
(() => {
    if (window.museumNarrationControllerInitialized) return;

    const narrationControls = document.getElementById('museumNarrationControls');
    const languagePicker = document.querySelector('.museum-homepage .navbar-custom .language-picker');
    if (narrationControls && languagePicker) {
        languagePicker.parentNode.insertBefore(narrationControls, languagePicker);
        narrationControls.classList.remove('d-none');
    }
    const button = document.getElementById('museumNarrationButton');
    const audio = document.getElementById('museumNarrationAudio');
    const status = document.getElementById('museumNarrationStatus');
    const narrationParts = document.querySelectorAll(
        '.museum-intro-lead, .museum-intro-history h3, .museum-intro-history p'
    );
    if (!button || !audio || !status || narrationParts.length === 0) return;
    window.museumNarrationControllerInitialized = true;

    const messages = {
        vi: {
            listen: 'Nghe thuyết minh',
            stop: 'Dừng thuyết minh',
            noRecording: 'Chưa có bản ghi âm cho ngôn ngữ này; đang dùng giọng đọc trên thiết bị.',
            audioError: 'Không thể phát bản ghi âm. Đang thử giọng đọc trên thiết bị.',
            unsupported: 'Trình duyệt này không hỗ trợ phát giọng đọc.',
            speechError: 'Không thể phát giọng đọc.'
        },
        en: {
            listen: 'Listen to narration',
            stop: 'Stop narration',
            noRecording: 'No recording is available for this language; using device speech.',
            audioError: 'Could not play the recording. Trying device speech.',
            unsupported: 'Speech is not supported by this browser.',
            speechError: 'Unable to play narration.'
        },
        km: {
            listen: 'ស្តាប់ការពន្យល់',
            stop: 'បញ្ឈប់ការពន្យល់',
            noRecording: 'មិនទាន់មានសំឡេងថតជាភាសានេះទេ កំពុងប្រើសំឡេងឧបករណ៍។',
            audioError: 'មិនអាចចាក់សំឡេងថតបានទេ កំពុងសាកល្បងសំឡេងឧបករណ៍។',
            unsupported: 'កម្មវិធីរុករកនេះមិនគាំទ្រការអានសំឡេងទេ។',
            speechError: 'មិនអាចចាក់សំឡេងពន្យល់បានទេ។'
        }
    };
    const languageCode = () => {
        const language = document.documentElement.lang.toLowerCase();
        return language.startsWith('en') ? 'en' : (language.startsWith('km') ? 'km' : 'vi');
    };
    const updateButton = (isPlaying) => {
        const text = messages[languageCode()][isPlaying ? 'stop' : 'listen'];
        button.setAttribute('aria-label', text);
        button.title = text;
        button.classList.toggle('btn-warning', isPlaying);
        button.classList.toggle('btn-outline-warning', !isPlaying);
    };
    let narrationRun = 0;
    let currentNarrationLanguage = languageCode();
    let languageTranslationsReady = Promise.resolve();
    const stopNarration = () => {
        narrationRun += 1;
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        audio.pause();
        audio.currentTime = 0;
        updateButton(false);
    };
    const speakText = (keepStatus, run, isAutomatic = false) => {
        if (!('speechSynthesis' in window)) {
            status.textContent = messages[languageCode()].unsupported;
            updateButton(false);
            return;
        }
        const locale = languageCode() === 'en' ? 'en-US' : (languageCode() === 'km' ? 'km-KH' : 'vi-VN');
        const narration = Array.from(narrationParts)
            .map(part => part.innerText.trim())
            .filter(Boolean)
            .join('\n\n');
        const utterance = new SpeechSynthesisUtterance(narration);
        utterance.lang = locale;
        utterance.rate = 0.94;
        utterance.pitch = 1.03;
        const languagePrefix = locale.split('-')[0].toLowerCase();
        const matchingVoices = window.speechSynthesis.getVoices().filter(
            voice => voice.lang.toLowerCase().startsWith(languagePrefix)
        );
        const femaleVoice = matchingVoices.find(
            voice => /female|woman|hoai[\s_-]?my|huy[eề]n|zira|samantha|aria|jenny|ava/i.test(voice.name)
        );
        const matchingVoice = femaleVoice || matchingVoices.find(voice => voice.localService);
        if (matchingVoice) utterance.voice = matchingVoice;
        utterance.onend = () => {
            if (run === narrationRun) updateButton(false);
        };
        utterance.onerror = (event) => {
            if (run !== narrationRun) return;
            status.textContent = isAutomatic && event.error === 'not-allowed'
                ? ''
                : messages[languageCode()].speechError;
            updateButton(false);
        };
        if (!keepStatus) status.textContent = '';
        updateButton(true);
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    };
    const startNarration = (isAutomatic = false) => {
        const run = ++narrationRun;
        updateButton(true);
        languageTranslationsReady.then(() => {
            if (run !== narrationRun) return;
            const language = languageCode();
            const audioPath = button.getAttribute('data-audio-' + language);
            if (button.dataset.mode === 'audio' && audioPath) {
                audio.pause();
                audio.currentTime = 0;
                audio.src = audioPath;
                audio.play().then(() => {
                    if (run !== narrationRun) return;
                    status.textContent = '';
                    updateButton(true);
                }).catch((error) => {
                    if (run !== narrationRun) return;
                    if (isAutomatic && error.name === 'NotAllowedError') {
                        status.textContent = '';
                        updateButton(false);
                        return;
                    }
                    status.textContent = messages[language].audioError;
                    speakText(true, run, isAutomatic);
                });
                return;
            }
            if (button.dataset.mode === 'audio') {
                status.textContent = messages[language].noRecording;
            }
            speakText(button.dataset.mode === 'audio', run, isAutomatic);
        });
    };
    const resumeNarration = () => {
        if (!button.classList.contains('btn-warning')) return;

        const speech = 'speechSynthesis' in window ? window.speechSynthesis : null;
        if (speech && speech.paused) {
            speech.resume();
            return;
        }

        if (audio.currentSrc) {
            if (!audio.paused || (speech && (speech.speaking || speech.pending))) return;
            if (audio.ended) {
                updateButton(false);
                return;
            }
            const run = narrationRun;
            audio.play().then(() => {
                if (run === narrationRun) status.textContent = '';
            }).catch(() => {
                if (run !== narrationRun) return;
                status.textContent = messages[languageCode()].audioError;
                updateButton(false);
            });
            return;
        }
    };
    button.addEventListener('click', () => {
        if (button.classList.contains('btn-warning')) {
            stopNarration();
            return;
        }
        startNarration();
    });
    document.addEventListener('shown.bs.modal', resumeNarration);
    audio.addEventListener('ended', () => updateButton(false));
    let initialLanguageReady = false;
    window.addEventListener('museum-language-change', (event) => {
        languageTranslationsReady = Promise.resolve(event.detail.translationsReady);
        const nextLanguage = event.detail.language;
        if (!initialLanguageReady) {
            initialLanguageReady = true;
            currentNarrationLanguage = nextLanguage;
            languageTranslationsReady.then(() => {
                if (!button.classList.contains('btn-warning')) startNarration(true);
            });
            return;
        }
        if (nextLanguage === currentNarrationLanguage) return;
        currentNarrationLanguage = nextLanguage;

        const wasPlaying = button.classList.contains('btn-warning');
        if (wasPlaying) {
            stopNarration();
            startNarration();
            return;
        }
        status.textContent = '';
        updateButton(false);
    });
    window.addEventListener('load', () => {
        if (initialLanguageReady || button.classList.contains('btn-warning')) return;
        startNarration(true);
    }, { once: true });
    updateButton(false);
})();
</script>
<style>
    /* Tăng khoảng cách giữa các chữ và các từ cho thoáng, dễ đọc */
.carousel-caption p, .banner-caption p, .hero-text p {
    letter-spacing: 1.5px !important; /* Khoảng cách giữa các chữ cái */
    word-spacing: 3px !important;     /* Khoảng cách giữa các từ */
}
    .homepage-heritage-background {
        position: relative;
        isolation: isolate;
        background-color: #fff;
    }
    .homepage-heritage-background::before {
        display: none;
    }
    .homepage-featured-section {
        background: #f7f1df;
        border-top: 1px solid rgba(200, 150, 30, .18);
        border-bottom: 1px solid rgba(200, 150, 30, .18);
    }
    .featured-events-heading {
        position: relative;
        display: inline-block;
        padding-bottom: 0;
    }
    .featured-events-heading::after {
        content: none;
    }
    .featured-section-heading {
        color: #302817 !important;
        font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
        font-size: clamp(2.1rem, 4vw, 3.35rem) !important;
        font-weight: 800 !important;
        letter-spacing: normal;
        line-height: 1.08;
    }
    .featured-calendar-controls {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 1.25rem;
        max-width: 1120px;
        margin: 0 auto 2.6rem;
        padding: 0 0 .45rem;
        border-bottom: 1px solid rgba(23, 22, 19, .45);
    }
    .featured-calendar-status-filter,
    .featured-calendar-period-filter {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .65rem;
        min-height: 46px;
        color: #96938c;
        font-size: 1rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .featured-calendar-select-wrap {
        position: relative;
        display: inline-flex;
        min-width: 180px;
        border-bottom: 4px solid #171613;
    }
    .featured-calendar-select-wrap::after {
        position: absolute;
        top: 50%;
        right: .35rem;
        width: 11px;
        height: 11px;
        border-right: 2px solid #171613;
        border-bottom: 2px solid #171613;
        content: "";
        pointer-events: none;
        transform: translateY(-70%) rotate(45deg);
    }
    .featured-calendar-select-wrap select {
        width: 100%;
        padding: .25rem 2rem .45rem .45rem;
        appearance: none;
        border: 0;
        border-radius: 0;
        outline-offset: 3px;
        background: transparent;
        color: #171613;
        cursor: pointer;
        font-size: 1rem;
        font-weight: 800;
    }
    .featured-calendar-view-mode {
        min-height: 40px;
        padding: .25rem .45rem .45rem;
        border: 0;
        border-bottom: 4px solid #171613;
        border-radius: 0;
        outline-offset: 3px;
        background: transparent;
        color: #171613;
        font-size: 1rem;
        font-weight: 800;
    }
    .featured-calendar-view-mode {
        padding-right: 1.8rem;
        cursor: pointer;
    }
    .featured-calendar-reset {
        color: #8a620d;
        font-size: .88rem;
        font-weight: 700;
        text-decoration: underline;
        text-underline-offset: .2em;
    }
    .featured-calendar-day-nav {
        display: flex;
        align-items: center;
        gap: clamp(.5rem, 1.5vw, 1.25rem);
        max-width: 1240px;
        margin: 0 auto 2.25rem;
    }
    .featured-calendar-arrow {
        display: inline-flex;
        width: 42px;
        height: 42px;
        flex: 0 0 auto;
        align-items: center;
        justify-content: center;
        border: 2px solid #171613;
        border-radius: 50%;
        color: #171613;
        text-decoration: none;
        transition: background .2s ease, border-color .2s ease, color .2s ease;
    }
    .featured-calendar-arrow:hover,
    .featured-calendar-arrow:focus-visible {
        border-color: #C8961E;
        background: #C8961E;
        color: #fff;
    }
    .featured-calendar-day-track {
        display: flex;
        flex: 1 1 auto;
        gap: clamp(.65rem, 1.4vw, 1.25rem);
        overflow-x: auto;
        padding: .35rem .15rem .65rem;
        scrollbar-width: none;
    }
    .featured-calendar-day-track::-webkit-scrollbar {
        display: none;
    }
    .featured-calendar-day {
        display: flex;
        min-width: 0;
        flex: 1 0 0;
        flex-direction: column;
        align-items: center;
        gap: .45rem;
        color: #b7b7b7;
        text-decoration: none;
    }
    .featured-calendar-day-month {
        color: #96938c;
        font-size: clamp(.72rem, 1vw, .9rem);
        font-weight: 700;
        line-height: 1.2;
        white-space: nowrap;
    }
    .featured-calendar-day-number {
        font-size: clamp(1.5rem, 2.6vw, 2.2rem);
        font-weight: 900;
        line-height: 1;
        white-space: nowrap;
        transition: color .2s ease;
    }
    .featured-calendar-day-bar {
        position: relative;
        width: 100%;
        height: 8px;
        flex: 0 0 auto;
        margin-top: 1.25rem;
        background: #171613;
        transition: background .2s ease;
    }
    .featured-calendar-day.is-selected {
        color: #C8961E;
    }
    .featured-calendar-day.is-selected .featured-calendar-day-month {
        color: #8a620d;
    }
    .featured-calendar-day.is-selected .featured-calendar-day-bar {
        background: #C8961E;
    }
    .featured-calendar-day.is-selected .featured-calendar-day-bar::before {
        position: absolute;
        top: -12px;
        left: 50%;
        width: 0;
        height: 0;
        border-right: 14px solid transparent;
        border-bottom: 12px solid #C8961E;
        border-left: 14px solid transparent;
        content: "";
        transform: translateX(-50%);
    }
    .featured-calendar-day:not(.is-selected):hover {
        color: #8a620d;
    }
    .featured-calendar-day:focus-visible {
        border-radius: 2px;
        outline: 2px solid #8a620d;
        outline-offset: 5px;
    }
    .featured-calendar-month-nav {
        display: flex;
        align-items: center;
        gap: clamp(.5rem, 1.5vw, 1.25rem);
        max-width: 1240px;
        margin: 0 auto 2.25rem;
    }
    .featured-calendar-month-track {
        display: flex;
        min-width: 0;
        flex: 1 1 auto;
        gap: clamp(.65rem, 1.4vw, 1.25rem);
        overflow-x: auto;
        padding: .35rem .15rem .65rem;
        scrollbar-width: none;
    }
    .featured-calendar-month-track::-webkit-scrollbar {
        display: none;
    }
    .featured-calendar-month {
        display: flex;
        min-width: 0;
        flex: 1 0 0;
        flex-direction: column;
        align-items: center;
        gap: .45rem;
        color: #b7b7b7;
        text-decoration: none;
    }
    .featured-calendar-month-label {
        color: #96938c;
        font-size: clamp(1.1rem, 2.8vw, 2.5rem);
        font-weight: 900;
        line-height: 1.2;
        white-space: nowrap;
    }
    .featured-calendar-month-bar {
        width: 100%;
        height: 8px;
        flex: 0 0 auto;
        margin-top: 1.25rem;
        background: #171613;
        transition: background .2s ease;
    }
    .featured-calendar-month.is-selected {
        color: #C8961E;
    }
    .featured-calendar-month.is-selected .featured-calendar-month-label {
        color: #8a620d;
    }
    .featured-calendar-month.is-selected .featured-calendar-month-bar {
        position: relative;
        background: #C8961E;
    }
    .featured-calendar-month.is-selected .featured-calendar-month-bar::before {
        position: absolute;
        top: -12px;
        left: 50%;
        width: 0;
        height: 0;
        border-right: 14px solid transparent;
        border-bottom: 12px solid #C8961E;
        border-left: 14px solid transparent;
        content: "";
        transform: translateX(-50%);
    }
    .featured-calendar-month:not(.is-selected):hover {
        color: #8a620d;
    }
    .featured-calendar-month:focus-visible {
        outline: 2px solid #8a620d;
        outline-offset: 5px;
    }
    .featured-events-grid {
        row-gap: 2rem;
    }
    .featured-event-card {
        position: relative;
        height: 100%;
        overflow: hidden;
        border: 0 !important;
        border-radius: 4px !important;
        background: #fff;
        box-shadow: 0 8px 26px rgba(67, 45, 8, .10);
        transition: transform .3s cubic-bezier(.2,.8,.2,1), box-shadow .3s ease;
    }
    .featured-event-card:hover,
    .featured-event-card:focus-within {
        transform: translateY(-8px);
        box-shadow: 0 18px 38px rgba(67, 45, 8, .20);
    }
    .featured-event-card .featured-event-image {
        width: 100%;
        aspect-ratio: 4 / 3;
        object-fit: cover;
        transition: transform .55s cubic-bezier(.2,.8,.2,1), filter .55s ease;
    }
    .featured-event-card:hover .featured-event-image,
    .featured-event-card:focus-within .featured-event-image {
        transform: scale(1.055);
        filter: saturate(1.08);
    }
    .featured-event-card .card-body {
        min-height: 150px;
        align-items: stretch !important;
        border-top: 3px solid #C8961E;
        text-align: left;
    }
    .featured-event-card .card-title {
        color: #302817;
        font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
        font-size: clamp(1.05rem, 1.5vw, 1.28rem);
        line-height: 1.35;
        text-align: left;
    }
    .featured-event-status {
        display: inline-flex;
        align-items: center;
        min-height: 28px;
        padding: .28rem .68rem;
        border-radius: 999px;
        background: #C8961E;
        color: #fff;
        font-size: .78rem;
        font-weight: 700;
    }
    .featured-event-meta {
        color: #77705f;
        font-size: .88rem;
        line-height: 1.55;
    }
    .featured-video-panel {
        width: min(100%, 900px);
        margin: 0 auto 2rem;
        padding: 1.1rem;
        border: 1px solid rgba(200, 150, 30, .24);
        border-radius: .75rem;
        background: rgba(255, 255, 255, .76);
        box-shadow: 0 8px 26px rgba(67, 45, 8, .10);
    }
    .featured-video-list {
        display: grid;
        gap: 1.5rem;
    }
    .featured-video-item + .featured-video-item {
        padding-top: 1.5rem;
        border-top: 1px solid rgba(200, 150, 30, .24);
    }
    .featured-video-heading {
        margin: 0 0 1rem;
        color: #8a620d;
        font-family: 'Lobster', 'Noto Sans', 'Segoe UI', cursive;
        font-size: 1.8rem;
        font-weight: 400;
        text-align: center;
    }
    .featured-video-title {
        margin: 0 0 .75rem;
        color: #302817;
        font-size: 1rem;
        font-weight: 700;
        text-align: center;
    }
    .featured-video-player {
        display: block;
        width: 100%;
        max-height: 72vh;
        aspect-ratio: 16 / 9;
        border-radius: .45rem;
        background: #171613;
        object-fit: contain;
    }
    .featured-video-empty {
        display: grid;
        min-height: 190px;
        place-items: center;
        padding: 1rem;
        border-radius: .45rem;
        background: #eee6d4;
        color: #756b58;
        text-align: center;
    }
    .featured-event-fallback {
        aspect-ratio: 4 / 3;
        background: linear-gradient(135deg, #e5c977, #b28627);
    }
    .featured-events-view-all {
        min-width: 190px;
        min-height: 44px;
        border: 1px solid #C8961E;
        border-radius: 2px;
        background: #C8961E;
        color: #fff;
        line-height: 32px;
    }
    .featured-events-view-all:hover {
        background: #a07010;
        border-color: #a07010;
        color: #fff;
    }
    @media (max-width: 991.98px) {
        .featured-event-card .card-body {
            min-height: 138px;
        }
    }
    @media (max-width: 575.98px) {
        .featured-calendar-controls {
            flex-wrap: wrap;
            gap: .6rem 1rem;
            margin-bottom: 2rem;
        }
        .featured-calendar-status-filter {
            width: 100%;
            justify-content: space-between;
        }
        .featured-calendar-select-wrap {
            min-width: 0;
            flex: 1 1 auto;
        }
        .featured-calendar-period-filter {
            width: 100%;
            justify-content: flex-end;
            margin-left: 0;
        }
        .featured-calendar-day-nav {
            gap: .4rem;
            margin-bottom: 1.8rem;
        }
        .featured-calendar-arrow {
            width: 34px;
            height: 34px;
        }
        .featured-calendar-day-track {
            gap: .75rem;
        }
        .featured-calendar-day {
            min-width: 66px;
            flex: 0 0 66px;
        }
        .featured-calendar-day-month {
            font-size: .68rem;
        }
        .featured-calendar-day-number {
            font-size: 1.45rem;
        }
        .featured-calendar-day-bar {
            margin-top: 1rem;
        }
        .featured-calendar-month-nav {
            gap: .4rem;
            margin-bottom: 1.8rem;
        }
        .featured-calendar-month-track {
            gap: .75rem;
        }
        .featured-calendar-month {
            min-width: 66px;
            flex: 0 0 66px;
        }
        .featured-calendar-month-label {
            font-size: .68rem;
        }
        .featured-calendar-month-bar {
            height: 6px;
            margin-top: .9rem;
        }
        .featured-event-card .card-body {
            min-height: 128px;
        }
    }
    .featured-event-dialog {
        width: calc(100vw - 2rem);
        max-width: 1180px;
        margin: .75rem auto;
    }
    .featured-event-modal-content {
        position: relative;
        max-height: calc(100vh - 1.5rem);
        overflow: hidden;
        border: 0;
        border-radius: 1rem;
        background: #fff;
        color: #302817;
        transform-origin: center top;
    }
    .featured-event-modal-content .modal-body {
        max-height: calc(100vh - 1.5rem);
        overflow: auto;
    }
    .featured-event-modal-close {
        position: absolute;
        z-index: 5;
        top: .8rem;
        right: .8rem;
        padding: .8rem;
        border-radius: 50%;
        background-color: rgba(255, 255, 255, .92);
        opacity: .9;
    }
    .featured-event-detail-layout {
        display: grid;
        grid-template-columns: minmax(0, .92fr) minmax(0, 1.08fr);
        align-items: stretch;
        min-height: min(76vh, 700px);
    }
    .featured-event-detail-copy {
        align-self: center;
        padding: clamp(1.5rem, 4vw, 3rem);
    }
    .featured-event-modal-title {
        margin: 0;
        color: #302817;
        font-size: clamp(1.8rem, 3vw, 2.8rem);
        font-weight: 850;
        line-height: 1.15;
    }
    .featured-event-detail-accent {
        width: 3.5rem;
        height: 3px;
        margin: 1.25rem 0 1.75rem;
        border-radius: 3px;
        background: #c8961e;
    }
    .featured-event-detail-visual {
        display: grid;
        min-height: min(76vh, 700px);
        place-items: center;
        padding: 1.25rem;
        background: #f7f1df;
    }
    .featured-event-gallery {
        width: 100%;
    }
    .featured-event-gallery .carousel-indicators {
        gap: .35rem;
        margin-bottom: .75rem;
    }
    .featured-event-gallery .carousel-indicators [data-bs-target] {
        width: .55rem;
        height: .55rem;
        margin: 0;
        border: 0;
        border-radius: 50%;
        background-color: #fff;
        opacity: .65;
    }
    .featured-event-gallery .carousel-indicators .active {
        opacity: 1;
    }
    .featured-event-modal-image {
        display: block;
        width: 100%;
        max-height: min(72vh, 660px);
        object-fit: contain;
        border-radius: .6rem;
        transform-style: preserve-3d;
        backface-visibility: hidden;
    }
    .featured-event-gallery-control-icon {
        width: 2.5rem;
        height: 2.5rem;
        border-radius: 50%;
        background-color: rgba(48, 40, 23, .62);
        background-size: 45%;
    }
    .featured-event-gallery-counter {
        position: absolute;
        z-index: 2;
        right: .8rem;
        bottom: .8rem;
        padding: .3rem .65rem;
        border-radius: 999px;
        background: rgba(48, 40, 23, .72);
        color: #fff;
        font-size: .85rem;
        line-height: 1.2;
    }
    .featured-event-image-fallback {
        color: rgba(160, 112, 16, .45);
        font-size: 4rem;
    }
    @media (max-width: 767.98px) {
        .featured-event-dialog {
            width: calc(100vw - 1rem);
            margin: .5rem auto;
        }
        .featured-event-detail-layout {
            grid-template-columns: 1fr;
        }
        .featured-event-detail-copy {
            padding: 3.5rem 1.25rem 1.5rem;
        }
        .featured-event-detail-visual {
            min-height: min(45vh, 360px);
        }
        .featured-event-modal-image {
            max-height: 45vh;
        }
    }
    .modal.show .featured-event-modal-content {
        animation: featured-event-open .48s cubic-bezier(.2,.8,.2,1) both;
    }
    .modal.show .featured-event-modal-image {
        animation: featured-event-image-flip .72s cubic-bezier(.2,.8,.2,1) .06s both;
    }
    .featured-event-description {
        padding: 1.25rem 1.4rem;
        border: 1px solid rgba(160, 112, 16, .18);
        border-left: 3px solid #c8961e;
        border-radius: .65rem;
        background: #fbf8f2;
        color: #514a3e;
        line-height: 1.85;
        opacity: 0;
        transform: translateY(14px);
    }
    .modal.show .featured-event-description {
        animation: featured-event-details-reveal .4s ease .38s both;
    }
    @keyframes featured-event-open {
        from { opacity: 0; transform: translateY(18px) scale(.975); }
        to { opacity: 1; transform: translateY(0) scale(1); }
    }
    @keyframes featured-event-image-flip {
        0% { opacity: 0; transform: perspective(900px) rotateY(-76deg) scale(.94); }
        70% { opacity: 1; transform: perspective(900px) rotateY(8deg) scale(1.01); }
        100% { opacity: 1; transform: perspective(900px) rotateY(0) scale(1); }
    }
    @keyframes featured-event-details-reveal {
        to { opacity: 1; transform: translateY(0); }
    }
    @media (prefers-reduced-motion: reduce) {
        .featured-event-card,
        .featured-event-card .featured-event-image,
        .featured-calendar-arrow,
        .featured-calendar-day-number,
        .featured-calendar-day-bar {
            transition: none;
        }
        .modal.show .featured-event-modal-content,
        .modal.show .featured-event-modal-image,
        .modal.show .featured-event-description {
            animation: none;
            opacity: 1;
            transform: none;
        }
    }
    .museum-intro {
        padding: clamp(3rem, 7vw, 5.5rem) 0;
        background: transparent;
    }
    .museum-intro > .container {
        position: relative;
        z-index: 1;
        max-width: 100%;
        padding-right: clamp(1rem, 4vw, 4rem);
        padding-left: clamp(1rem, 4vw, 4rem);
    }
    .museum-intro-content {
        max-width: 100%;
    }
    .museum-spaces-layout {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(280px, .42fr);
        grid-template-areas: "image heading";
        align-items: stretch;
        gap: clamp(1.5rem, 3vw, 3.25rem);
        max-width: 1400px;
        margin: 0 auto;
    }
    .museum-spaces-heading {
        grid-area: heading;
        display: flex;
        flex-direction: column;
        justify-content: center;
        width: 100%;
        margin: 0;
        padding: 1.1rem 0 1.1rem clamp(1.25rem, 2.5vw, 2rem);
        border-left: 4px solid #c8961e;
        text-align: left;
    }
    .museum-spaces-heading h2 {
        width: 100%;
        max-width: 12ch;
        margin-bottom: 0;
        color: #294631;
        font-size: clamp(2.2rem, 4.6vw, 4rem);
        font-weight: 800;
        letter-spacing: -.035em;
        line-height: 1.18;
        text-wrap: balance;
    }
    .museum-spaces-heading p {
        margin: 0;
        color: #756b58;
        font-size: .9rem;
    }
    .museum-spaces-frame {
        grid-area: image;
        position: relative;
        width: 100%;
        max-width: 1400px;
        margin: 0 auto;
        overflow: hidden;
        border: 1px solid rgba(200, 150, 30, .32);
        border-radius: 1.25rem;
        background: #fffdfa;
        box-shadow: 0 1rem 2.5rem rgba(67, 45, 8, .2);
    }
    .museum-spaces-carousel {
        width: 100%;
        margin: 0;
    }
    .museum-spaces-carousel .carousel-inner {
        overflow: hidden;
        border-radius: 1.25rem 1.25rem 0 0;
        background: #fdf6e3;
        box-shadow: none;
    }
    .museum-spaces-slider {
        position: absolute;
        right: auto;
        bottom: clamp(.65rem, 2vw, 1.25rem);
        left: 50%;
        z-index: 5;
        display: grid;
        grid-template-columns: minmax(0, 1fr) auto;
        align-items: center;
        gap: .65rem;
        width: min(72%, 560px);
        margin: 0;
        padding: .3rem .5rem .3rem .9rem;
        transform: translateX(-50%);
        border: 1px solid rgba(255, 255, 255, .72);
        border-radius: 999px;
        background: rgba(255, 253, 250, .9);
        box-shadow: 0 .45rem 1.4rem rgba(20, 18, 12, .28);
        backdrop-filter: blur(8px);
    }
    @media (max-width: 991.98px) {
        .museum-spaces-layout {
            grid-template-columns: minmax(0, 1fr);
            grid-template-areas:
                "heading"
                "image";
            gap: 1rem;
        }
        .museum-spaces-heading {
            display: block;
            padding: 0;
            border-left: 0;
            text-align: center;
        }
        .museum-spaces-heading h2 {
            max-width: none;
            font-size: clamp(1.7rem, 5vw, 2.4rem);
        }
    }
    .museum-spaces-slider input[type="range"] {
        --museum-space-progress: 0%;
        width: 100%;
        height: 1.6rem;
        margin: 0;
        appearance: none;
        background: transparent;
        cursor: ew-resize;
    }
    .museum-spaces-slider input[type="range"]::-webkit-slider-runnable-track {
        height: 5px;
        border-radius: 999px;
        background: linear-gradient(
            to right,
            #a07010 0,
            #d2aa4c var(--museum-space-progress),
            rgba(112, 99, 72, .2) var(--museum-space-progress),
            rgba(112, 99, 72, .2) 100%
        );
    }
    .museum-spaces-slider input[type="range"]::-webkit-slider-thumb {
        width: 17px;
        height: 17px;
        margin-top: -6px;
        appearance: none;
        border: 3px solid #fff;
        border-radius: 50%;
        background: #a07010;
        box-shadow: 0 0 0 3px rgba(160, 112, 16, .2), 0 2px 6px rgba(48, 40, 23, .25);
    }
    .museum-spaces-slider input[type="range"]::-moz-range-track {
        height: 5px;
        border-radius: 999px;
        background: rgba(112, 99, 72, .2);
    }
    .museum-spaces-slider input[type="range"]::-moz-range-progress {
        height: 5px;
        border-radius: 999px;
        background: linear-gradient(90deg, #a07010, #d2aa4c);
    }
    .museum-spaces-slider input[type="range"]::-moz-range-thumb {
        width: 11px;
        height: 11px;
        border: 3px solid #fff;
        border-radius: 50%;
        background: #a07010;
        box-shadow: 0 0 0 3px rgba(160, 112, 16, .2), 0 2px 6px rgba(48, 40, 23, .25);
    }
    .museum-spaces-slider input[type="range"]:focus-visible {
        outline: 2px solid #294631;
        outline-offset: 3px;
        border-radius: 999px;
    }
    .museum-spaces-slider-count {
        display: inline-flex;
        align-items: center;
        gap: .25rem;
        min-width: 4.1rem;
        justify-content: center;
        padding: .35rem .65rem;
        border-radius: 999px;
        background: #294631;
        color: #fff;
        font-size: .75rem;
        font-variant-numeric: tabular-nums;
        font-weight: 700;
    }
    .museum-spaces-slider-count span:last-child {
        color: rgba(255, 255, 255, .68);
    }
    .museum-intro-gallery-item {
        width: 100%;
        min-width: 0;
    }
    .museum-intro-photo {
        position: relative;
        overflow: hidden;
        height: auto;
        aspect-ratio: 16 / 9;
        border: 1px solid rgba(200, 150, 30, .32);
        border-radius: 1.25rem;
        background: #fdf6e3;
        box-shadow: 0 1rem 2.5rem rgba(67, 45, 8, .2);
    }
    .museum-intro-photo img {
        display: block;
        width: 100%;
        height: 100%;
        aspect-ratio: 16 / 9;
        object-fit: cover;
        object-position: center;
    }
    .museum-intro-photo .museum-intro-caption {
        position: absolute;
        right: 0;
        bottom: 0;
        left: 0;
        padding: .65rem .9rem .75rem;
        margin: 0 !important;
        background: rgba(255, 255, 255, .9);
        text-align: center;
    }
    .museum-narration-controls {
        display: flex;
        align-items: center;
        gap: .4rem;
        margin-left: .5rem;
    }
    .museum-narration-button {
        width: 38px;
        height: 38px;
        margin: 0;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }
    .museum-narration-status {
        max-width: 12rem;
        margin: 0;
        font-size: .72rem;
        line-height: 1.2;
    }
    .museum-homepage .navbar-custom .museum-narration-status {
        color: rgba(255, 255, 255, .82) !important;
    }
    @media (max-width: 1199.98px) {
        .museum-homepage .navbar-custom .museum-narration-controls {
            order: 2;
            margin-left: .5rem;
        }
        .museum-homepage .navbar-custom .navbar-brand {
            flex: 0 0 100%;
            max-width: 100%;
            white-space: normal;
        }
        .museum-homepage .navbar-custom .navbar-brand span {
            overflow: visible;
            text-overflow: clip;
            white-space: normal;
        }
        .museum-homepage .navbar-custom .navbar-toggler {
            order: 1;
            margin-left: 0;
        }
        .museum-homepage .navbar-custom .language-picker {
            order: 3;
            margin-left: auto;
        }
        .museum-homepage .navbar-custom .navbar-collapse {
            order: 4;
        }
    }
    @media (max-width: 575.98px) {
        .museum-homepage .navbar-custom > .container {
            gap: .35rem;
        }
        .museum-homepage .navbar-custom .museum-narration-controls {
            gap: 0;
        }
        .museum-homepage .navbar-custom .museum-narration-button {
            width: 32px;
            height: 32px;
        }
        .museum-homepage .navbar-custom .language-picker .form-select {
            width: 80px;
            min-width: 80px;
        }
        .museum-homepage .navbar-custom .museum-narration-status {
            max-width: 5rem;
        }
    }
    .museum-tour-map-frame {
        position: absolute;
        inset: 0;
    }
    .museum-history-photo.museum-tour-card {
        display: block;
        position: relative;
        width: 100%;
        height: auto;
        min-height: 280px;
        aspect-ratio: 16 / 9;
    }
    .museum-tour-visual {
        position: absolute;
        inset: 0;
    }
    .museum-tour-map-frame iframe,
    .museum-tour-viewer,
    .museum-tour-history-image {
        display: block;
        width: 100%;
        height: 100%;
        border: 0;
        background: #171613;
    }
    .museum-tour-card .museum-tour-map-link {
        top: .75rem;
    }
    .museum-tour-history-image {
        object-fit: cover;
    }
    .museum-tour-view-switch {
        position: absolute;
        top: .75rem;
        right: .75rem;
        z-index: 4;
        display: flex;
        gap: .2rem;
        padding: .2rem;
        border: 1px solid rgba(255, 255, 255, .7);
        border-radius: 999px;
        background: rgba(23, 22, 19, .76);
        box-shadow: 0 .25rem .75rem rgba(0, 0, 0, .2);
    }
    .museum-tour-view-switch button {
        padding: .35rem .65rem;
        border: 0;
        border-radius: 999px;
        background: transparent;
        color: #fff;
        font-size: .75rem;
        font-weight: 700;
        white-space: nowrap;
    }
    .museum-tour-view-switch button.is-active,
    .museum-tour-view-switch button:hover,
    .museum-tour-view-switch button:focus-visible {
        background: #C8961E;
        color: #fff;
    }
    .museum-tour-view-switch button:focus-visible {
        outline: 2px solid #fff;
        outline-offset: 2px;
    }
    .museum-tour-status {
        position: absolute;
        right: .5rem;
        bottom: 3rem;
        left: .5rem;
        z-index: 2;
    }
    .museum-tour-map-link {
        position: absolute;
        top: 3.25rem;
        left: .75rem;
        z-index: 2;
        border-color: rgba(255, 255, 255, .75);
        background: rgba(138, 98, 13, .94);
        color: #fff;
        font-weight: 700;
    }
    .museum-tour-map-link:hover,
    .museum-tour-map-link:focus-visible {
        border-color: #fff;
        background: #6f4d0a;
        color: #fff;
    }
    .museum-intro-caption {
        margin-top: .75rem;
        color: #756b58;
        font-size: .9rem;
        font-style: italic;
    }
    .museum-history-photo,
    .museum-history-photo-placeholder,
    .museum-intro-photo-placeholder {
        overflow: hidden;
        height: 100%;
        aspect-ratio: 4 / 3;
        border: 1px solid rgba(200, 150, 30, .32);
        border-radius: 1.25rem;
        background: #fdf6e3;
        box-shadow: 0 1rem 2.5rem rgba(67, 45, 8, .16);
    }
    .museum-history-photo img {
        display: block;
        width: 100%;
        aspect-ratio: 4 / 3;
        object-fit: cover;
        object-position: center;
    }
    .museum-history-photo-placeholder {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        padding: 2rem;
        color: #8a620d;
        text-align: center;
    }
    .museum-intro-photo-placeholder {
        display: flex;
        height: auto;
        aspect-ratio: 16 / 9;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 1rem;
        padding: 2rem;
        color: #8a620d;
        text-align: center;
    }
    .museum-history-photo-placeholder i,
    .museum-intro-photo-placeholder i {
        font-size: 3rem;
        opacity: .6;
    }
    @media (max-width: 991.98px) {
    }
    @media (max-width: 575.98px) {
        .museum-intro-photo,
        .museum-history-photo.museum-tour-card {
            min-height: 240px;
            aspect-ratio: 4 / 3;
        }
        .museum-intro-photo img {
            aspect-ratio: 4 / 3;
        }
        .museum-intro-photo-placeholder {
            aspect-ratio: 4 / 3;
        }
        .museum-spaces-slider {
            gap: .6rem;
            width: min(88%, 560px);
            padding-left: .7rem;
        }
        .museum-history-photo-placeholder,
        .museum-intro-photo-placeholder {
            gap: .5rem;
            padding: .75rem;
            font-size: .75rem;
        }
        .museum-tour-view-switch {
            top: .4rem;
            right: .4rem;
            left: .4rem;
            flex-wrap: wrap;
            justify-content: flex-end;
        }
        .museum-tour-view-switch button {
            padding: .25rem .4rem;
            font-size: .62rem;
        }
        .museum-tour-card .museum-tour-map-link {
            top: auto;
            bottom: 3rem;
            left: .4rem;
        }
        .museum-history-photo-placeholder i,
        .museum-intro-photo-placeholder i {
            font-size: 1.75rem;
        }
    }
</style>

<!-- Sự kiện -->
<section id="featured-events" class="homepage-featured-section py-5">
    <div class="container">
        <div class="d-flex justify-content-center align-items-center mb-4">
            <h3 class="text-primary-custom homepage-highlight-heading featured-events-heading featured-section-heading fw-bold text-center mb-0" data-machine-translate>
                Sự kiện
            </h3>
        </div>
        <form method="get" action="index.php#featured-events" class="featured-calendar-controls">
            <?php if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['vi', 'en', 'km'], true)): ?>
                <input type="hidden" name="lang" value="<?= htmlspecialchars($_GET['lang'], ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <input type="hidden" id="featuredEventDateValue" name="featured_event_date" value="<?= htmlspecialchars($featuredEventDateValue, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" id="featuredEventDateActive" name="featured_event_date_active" value="<?= $featuredEventDateActive ? '1' : '0' ?>">
            <input type="hidden" name="featured_event_month" value="<?= htmlspecialchars($featuredEventMonthValue, ENT_QUOTES, 'UTF-8') ?>">
            <div class="featured-calendar-status-filter">
                <label for="featuredEventStatus" data-machine-translate>Hiển thị:</label>
                <span class="featured-calendar-select-wrap">
                    <select id="featuredEventStatus" name="featured_event_status" aria-label="Lọc sự kiện theo lịch" data-machine-translate-attribute="aria-label">
                        <option value="all" data-machine-translate <?= $featuredEventStatus === 'all' ? 'selected' : '' ?>>Tất cả sự kiện</option>
                        <option value="video" data-machine-translate <?= $featuredEventStatus === 'video' ? 'selected' : '' ?>>Video</option>
                        <option value="upcoming" data-machine-translate <?= $featuredEventStatus === 'upcoming' ? 'selected' : '' ?>>Sự kiện sắp diễn ra</option>
                        <option value="ongoing" data-machine-translate <?= $featuredEventStatus === 'ongoing' ? 'selected' : '' ?>>Sự kiện đang diễn ra</option>
                        <option value="past" data-machine-translate <?= $featuredEventStatus === 'past' ? 'selected' : '' ?>>Sự kiện đã qua</option>
                    </select>
                </span>
            </div>
            <?php if ($featuredEventStatus !== 'video'): ?>
                <div class="featured-calendar-period-filter">
                    <label for="featuredEventCalendarView" data-machine-translate>Xem theo:</label>
                    <select id="featuredEventCalendarView" name="featured_event_view" class="featured-calendar-view-mode" aria-label="Xem sự kiện theo ngày hoặc tháng" data-machine-translate-attribute="aria-label">
                        <option value="day" data-machine-translate <?= $featuredEventCalendarView === 'day' ? 'selected' : '' ?>>Ngày</option>
                        <option value="month" data-machine-translate <?= $featuredEventCalendarView === 'month' ? 'selected' : '' ?>>Tháng</option>
                    </select>
                    <?php if ($featuredEventDateActive): ?>
                        <a class="featured-calendar-reset"
                           href="<?= htmlspecialchars($featuredEventCalendarView === 'month' ? $featuredEventAllMonthDaysUrl() : $featuredEventAllDaysUrl(), ENT_QUOTES, 'UTF-8') ?>"
                           data-machine-translate><?= $featuredEventCalendarView === 'month' ? 'Cả tháng' : 'Tất cả ngày' ?></a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <input type="hidden" name="featured_event_view" value="<?= htmlspecialchars($featuredEventCalendarView, ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <noscript><button type="submit" class="btn btn-warning btn-sm" data-machine-translate>Lọc</button></noscript>
        </form>
        <?php if ($featuredEventStatus !== 'video' && $featuredEventCalendarView === 'day'): ?>
            <nav class="featured-calendar-day-nav" aria-label="Chọn ngày sự kiện" data-machine-translate-attribute="aria-label">
                <a class="featured-calendar-arrow" href="<?= htmlspecialchars($featuredEventDayUrl($featuredEventDate->modify('-1 day')), ENT_QUOTES, 'UTF-8') ?>"
                   aria-label="Ngày trước" data-machine-translate-attribute="aria-label">
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                </a>
                <div class="featured-calendar-day-track">
                    <?php foreach ($featuredEventDayOptions as $dayOption): ?>
                        <?php
                        $isSelectedDay = $featuredEventDateActive
                            && $dayOption->format('Y-m-d') === $featuredEventDateValue;
                        $dayAccessibleLabel = 'Ngày ' . $dayOption->format('d')
                            . ' tháng ' . $dayOption->format('n')
                            . ' năm ' . $dayOption->format('Y');
                        ?>
                        <a class="featured-calendar-day <?= $isSelectedDay ? 'is-selected' : '' ?>"
                           href="<?= htmlspecialchars($featuredEventDayUrl($dayOption), ENT_QUOTES, 'UTF-8') ?>"
                           aria-label="<?= htmlspecialchars($dayAccessibleLabel, ENT_QUOTES, 'UTF-8') ?>"
                           <?= $isSelectedDay ? 'aria-current="date"' : '' ?>>
                            <span class="featured-calendar-day-month" data-machine-translate>Tháng <?= $dayOption->format('n') ?></span>
                            <span class="featured-calendar-day-number"><?= $dayOption->format('d') ?></span>
                            <span class="featured-calendar-day-bar" aria-hidden="true"></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <a class="featured-calendar-arrow" href="<?= htmlspecialchars($featuredEventDayUrl($featuredEventDate->modify('+1 day')), ENT_QUOTES, 'UTF-8') ?>"
                   aria-label="Ngày tiếp theo" data-machine-translate-attribute="aria-label">
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
            </nav>
        <?php elseif ($featuredEventStatus !== 'video'): ?>
            <nav class="featured-calendar-month-nav" aria-label="Chọn tháng sự kiện" data-machine-translate-attribute="aria-label">
                <a class="featured-calendar-arrow" href="<?= htmlspecialchars($featuredEventMonthUrl($featuredEventMonth->modify('-1 month')), ENT_QUOTES, 'UTF-8') ?>"
                   aria-label="Tháng trước" data-machine-translate-attribute="aria-label">
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                </a>
                <div class="featured-calendar-month-track">
                    <?php foreach ($featuredEventMonthOptions as $monthOption): ?>
                        <?php
                        $isSelectedMonth = $monthOption->format('Y-m') === $featuredEventMonthValue;
                        $monthAccessibleLabel = 'Tháng ' . $monthOption->format('n')
                            . ' năm ' . $monthOption->format('Y');
                        ?>
                        <a class="featured-calendar-month <?= $isSelectedMonth ? 'is-selected' : '' ?>"
                           href="<?= htmlspecialchars($featuredEventMonthUrl($monthOption), ENT_QUOTES, 'UTF-8') ?>"
                           aria-label="<?= htmlspecialchars($monthAccessibleLabel, ENT_QUOTES, 'UTF-8') ?>"
                           <?= $isSelectedMonth ? 'aria-current="date"' : '' ?>>
                            <span class="featured-calendar-month-label"><?= strtoupper($monthOption->format('M')) . "'" . $monthOption->format('y') ?></span>
                            <span class="featured-calendar-month-bar" aria-hidden="true"></span>
                        </a>
                    <?php endforeach; ?>
                </div>
                <a class="featured-calendar-arrow" href="<?= htmlspecialchars($featuredEventMonthUrl($featuredEventMonth->modify('+1 month')), ENT_QUOTES, 'UTF-8') ?>"
                   aria-label="Tháng tiếp theo" data-machine-translate-attribute="aria-label">
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </a>
            </nav>
        <?php endif; ?>
        <?php if ($featuredEventStatus === 'video'): ?>
            <section class="featured-video-panel" aria-labelledby="featuredVideoHeading">
                <h4 class="featured-video-heading" id="featuredVideoHeading" data-machine-translate>Video</h4>
                <?php if ($featuredEventVideos !== []): ?>
                    <div class="featured-video-list">
                        <?php foreach ($featuredEventVideos as $featuredEventVideo): ?>
                            <article class="featured-video-item">
                                <?php if ($featuredEventVideo['content'] !== ''): ?>
                                    <h5 class="featured-video-title" data-machine-translate><?= htmlspecialchars($featuredEventVideo['content'], ENT_QUOTES, 'UTF-8') ?></h5>
                                <?php endif; ?>
                                <video class="featured-video-player" controls preload="none" playsinline>
                                    <source src="<?= htmlspecialchars($featuredEventVideo['video_src'], ENT_QUOTES, 'UTF-8') ?>">
                                    Trình duyệt của bạn không hỗ trợ phát video.
                                </video>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="featured-video-empty" data-machine-translate>Chưa có video hợp lệ. Hãy tải video MP4, WEBM hoặc OGV trong phần quản lý nội dung.</div>
                <?php endif; ?>
            </section>
        <?php else: ?>
        <div class="row g-4 align-items-start">
            <div class="col-12">
        <div class="row featured-events-grid">
            <?php if ($featuredEventGalleryError !== ''): ?>
                <div class="col-12">
                    <div class="alert alert-warning" role="status" data-machine-translate><?= htmlspecialchars($featuredEventGalleryError, ENT_QUOTES, 'UTF-8') ?></div>
                </div>
            <?php endif; ?>
            <?php if (count($featuredEvents) > 0): ?>
                <?php foreach ($featuredEvents as $event): ?>
                <?php $eventGallery = $featuredEventGalleryImages[(int) $event['id']] ?? []; ?>
                <?php $event_image = $eventGallery[0] ?? null; ?>
                <?php $event_description = event_description_without_time($event['description'] ?? null); ?>
                <?php
                    $featuredStart = !empty($event['start_at']) ? strtotime($event['start_at']) : false;
                    $featuredEnd = !empty($event['end_at']) ? strtotime($event['end_at']) : false;
                    $featuredStatus = 'Chưa cập nhật lịch';
                    if ($featuredStart !== false) {
                        $featuredNow = time();
                        $featuredTodayStart = strtotime('today');
                        if ($featuredStart > $featuredNow) {
                            $featuredStatus = 'Sắp diễn ra';
                        } elseif (($featuredEnd !== false && $featuredEnd < $featuredNow)
                            || ($featuredEnd === false && $featuredStart < $featuredTodayStart)) {
                            $featuredStatus = 'Đã diễn ra';
                        } else {
                            $featuredStatus = 'Đang diễn ra';
                        }
                    }
                ?>
                <div class="col-lg-4 col-md-6">
                    <a href="#homeEventModal<?= (int) $event['id'] ?>" class="text-decoration-none text-dark"
                       data-bs-toggle="modal" role="button"
                       data-machine-translate-attribute="aria-label"
                       aria-label="Xem chi tiết <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>">
                    <article class="card featured-event-card">
                        <?php if ($event_image !== null): ?>
                            <img src="<?= htmlspecialchars($event_image, ENT_QUOTES, 'UTF-8') ?>" class="card-img-top featured-event-image"
                                 alt="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>"
                                 data-machine-translate-attribute="alt">
                        <?php else: ?>
                            <div class="featured-event-fallback d-flex align-items-center justify-content-center">
                                <i class="fas fa-calendar-star fa-3x text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex flex-column">
                            <span class="featured-event-status align-self-start mb-3" data-machine-translate><?= $featuredStatus ?></span>
                            <h5 class="card-title fw-bold mb-2" data-machine-translate><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h5>
                            <?php if ($featuredStart !== false): ?>
                                <p class="featured-event-meta mb-0">
                                    <i class="far fa-calendar me-1" aria-hidden="true"></i>
                                    <span data-no-translate><?= date('d/m/Y H:i', $featuredStart) ?>
                                        <?php if ($featuredEnd !== false): ?> - <?= date('d/m/Y H:i', $featuredEnd) ?><?php endif; ?>
                                    </span>
                                </p>
                            <?php else: ?>
                                <p class="featured-event-meta mb-0">Lịch sự kiện đang được cập nhật</p>
                            <?php endif; ?>
                        </div>
                    </article>
                    </a>
                </div>
                <div class="modal fade" id="homeEventModal<?= (int) $event['id'] ?>" tabindex="-1"
                     aria-labelledby="homeEventModalTitle<?= (int) $event['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable featured-event-dialog">
                        <div class="modal-content featured-event-modal-content">
                            <button type="button" class="btn-close featured-event-modal-close"
                                    data-bs-dismiss="modal" aria-label="Đóng"
                                    data-machine-translate-attribute="aria-label"></button>
                            <div class="modal-body p-0">
                                <div class="featured-event-detail-layout">
                                    <section class="featured-event-detail-copy">
                                        <h2 class="featured-event-modal-title" id="homeEventModalTitle<?= (int) $event['id'] ?>" data-machine-translate>
                                            <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </h2>
                                        <div class="featured-event-detail-accent" aria-hidden="true"></div>
                                        <div class="featured-event-description">
                                            <span data-machine-translate style="white-space:pre-line;"><?= htmlspecialchars(trim($event['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                        </div>
                                    </section>
                                    <div class="featured-event-detail-visual">
                                <?php if (count($eventGallery) > 0): ?>
                                        <div id="featuredEventGallery<?= (int) $event['id'] ?>" class="carousel slide featured-event-gallery">
                                            <div class="carousel-inner">
                                                <?php foreach ($eventGallery as $galleryIndex => $galleryImageSrc): ?>
                                                    <div class="carousel-item <?= $galleryIndex === 0 ? 'active' : '' ?>">
                                                        <img src="<?= htmlspecialchars($galleryImageSrc, ENT_QUOTES, 'UTF-8') ?>"
                                                             alt="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>"
                                                             data-machine-translate-attribute="alt"
                                                             class="featured-event-modal-image">
                                                    </div>
                                                <?php endforeach; ?>
                                            </div>
                                            <?php if (count($eventGallery) > 1): ?>
                                                <div class="carousel-indicators">
                                                    <?php foreach ($eventGallery as $galleryIndex => $galleryImageSrc): ?>
                                                        <button type="button"
                                                                data-bs-target="#featuredEventGallery<?= (int) $event['id'] ?>"
                                                                data-bs-slide-to="<?= $galleryIndex ?>"
                                                                class="<?= $galleryIndex === 0 ? 'active' : '' ?>"
                                                                <?= $galleryIndex === 0 ? 'aria-current="true"' : '' ?>
                                                                aria-label="Ảnh <?= $galleryIndex + 1 ?>"
                                                                data-machine-translate-attribute="aria-label"></button>
                                                    <?php endforeach; ?>
                                                </div>
                                                <button class="carousel-control-prev" type="button"
                                                        data-bs-target="#featuredEventGallery<?= (int) $event['id'] ?>" data-bs-slide="prev"
                                                        aria-label="Ảnh trước" data-machine-translate-attribute="aria-label">
                                                    <span class="carousel-control-prev-icon featured-event-gallery-control-icon" aria-hidden="true"></span>
                                                    <span class="visually-hidden">Ảnh trước</span>
                                                </button>
                                                <button class="carousel-control-next" type="button"
                                                        data-bs-target="#featuredEventGallery<?= (int) $event['id'] ?>" data-bs-slide="next"
                                                        aria-label="Ảnh tiếp theo" data-machine-translate-attribute="aria-label">
                                                    <span class="carousel-control-next-icon featured-event-gallery-control-icon" aria-hidden="true"></span>
                                                    <span class="visually-hidden">Ảnh tiếp theo</span>
                                                </button>
                                                <span class="featured-event-gallery-counter" aria-live="polite">
                                                    <span data-gallery-current>1</span> / <?= count($eventGallery) ?>
                                                </span>
                                            <?php endif; ?>
                                        </div>
                                <?php else: ?>
                                        <i class="fas fa-calendar-star featured-event-image-fallback" aria-hidden="true"></i>
                                <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted py-4">
                    <i class="fas fa-calendar-times fa-2x mb-2"></i>
                    <p>
                        <?php if ($featuredUnscheduledEventCount > 0 && in_array($featuredEventStatus, ['upcoming', 'ongoing', 'past'], true)): ?>
                            <span data-machine-translate>Chưa có sự kiện phù hợp được cập nhật ngày giờ. Một số sự kiện chưa có lịch nên chưa thể xếp vào trạng thái này.</span>
                        <?php elseif ($featuredEventDateActive): ?>
                            <span data-machine-translate><?= $featuredEventStatus === 'all' ? 'Không có sự kiện vào ngày' : 'Không có sự kiện phù hợp vào ngày' ?></span>
                            <?= htmlspecialchars($featuredEventDate->format('d/m/Y'), ENT_QUOTES, 'UTF-8') ?>.
                        <?php elseif ($featuredEventCalendarView === 'month'): ?>
                            <span data-machine-translate>Không có sự kiện trong tháng</span>
                            <?= htmlspecialchars($featuredEventMonth->format('m/Y'), ENT_QUOTES, 'UTF-8') ?>.
                        <?php else: ?>
                            <span data-machine-translate><?= $featuredEventStatus === 'all' ? 'Chưa có sự kiện nào.' : 'Không có sự kiện phù hợp với bộ lọc.' ?></span>
                        <?php endif; ?>
                    </p>
                </div>
            <?php endif; ?>
        </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</section>
<script>
(() => {
    const filters = document.querySelectorAll('#featuredEventStatus, #featuredEventCalendarView');
    filters.forEach((filter) => {
        if (!filter.form) return;
        filter.addEventListener('change', () => {
            const dateActive = document.getElementById('featuredEventDateActive');
            if (dateActive) dateActive.value = '0';
            filter.form.submit();
        });
    });

    document.querySelectorAll('.featured-event-gallery').forEach((gallery) => {
        const currentImage = gallery.querySelector('[data-gallery-current]');
        if (!currentImage) return;
        gallery.addEventListener('slide.bs.carousel', (event) => {
            currentImage.textContent = String(event.to + 1);
        });
    });
})();
</script>
<!-- Hiện vật -->
<section id="featured-artifacts" class="homepage-featured-section artifact-collection-section py-5">
    <div class="container">
        <div class="row align-items-center g-4 g-lg-5">
            <div class="col-lg-4 artifact-collection-copy">
                <p class="artifact-collection-eyebrow" data-machine-translate>Bộ sưu tập hiện vật</p>
                <h2 class="artifact-collection-heading" data-machine-translate>Hiện vật</h2>
                <p class="artifact-collection-description" data-machine-translate>
                    Khám phá những hiện vật tiêu biểu, lưu giữ dấu ấn đời sống, nghệ thuật và bản sắc văn hóa Khmer.
                </p>
                <a href="artifacts.php" class="artifact-collection-cta" data-machine-translate>
                    Khám phá bộ sưu tập
                    <i class="fas fa-arrow-right ms-2" aria-hidden="true"></i>
                </a>
            </div>
            <div class="col-lg-8">
                <?php if ($featuredArtifactQueryError !== ''): ?>
                    <div class="alert alert-danger mt-3" role="alert" data-machine-translate><?= htmlspecialchars($featuredArtifactQueryError, ENT_QUOTES, 'UTF-8') ?></div>
                <?php elseif (count($featuredArtifactItems) > 0): ?>
                    <div class="artifact-collection-mosaic <?= count($featuredArtifactItems) === 1 ? 'has-one' : (count($featuredArtifactItems) === 2 ? 'has-two' : '') ?>">
                        <?php foreach ($featuredArtifactItems as $artifact): ?>
                            <?php
                            $artifactNeedsAttention = ($artifact['deterioration_status'] ?? 'normal') !== 'normal'
                                || trim((string) ($artifact['deterioration_note'] ?? '')) !== '';
                            $artifactName = trim((string) ($artifact['name'] ?? ''));
                            ?>
                            <a href="artifact_detail.php?id=<?= (int) $artifact['id'] ?>"
                               class="artifact-collection-tile"
                               data-artifact-detail-modal
                               aria-label="Xem chi tiết: <?= htmlspecialchars($artifactName, ENT_QUOTES, 'UTF-8') ?>"
                               data-machine-translate-attribute="aria-label">
                                <?php if (!empty($artifact['image'])): ?>
                                    <img src="uploads/artifacts/<?= htmlspecialchars($artifact['image'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="<?= htmlspecialchars($artifactName, ENT_QUOTES, 'UTF-8') ?>"
                                         data-machine-translate-attribute="alt">
                                <?php else: ?>
                                    <span class="artifact-collection-placeholder" aria-hidden="true">
                                        <i class="fas fa-image"></i>
                                    </span>
                                <?php endif; ?>
                                <?php if ($artifactNeedsAttention): ?>
                                    <span class="artifact-condition-badge" data-machine-translate>Cần kiểm tra</span>
                                <?php endif; ?>
                                <span class="artifact-collection-tile-caption">
                                    <strong data-machine-translate><?= htmlspecialchars($artifactName, ENT_QUOTES, 'UTF-8') ?></strong>
                                    <span><span data-machine-translate>Xem chi tiết</span><i class="fas fa-arrow-right" aria-hidden="true"></i></span>
                                </span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="artifact-collection-empty">
                        <i class="fas fa-box-open" aria-hidden="true"></i>
                        <p data-machine-translate>Chưa có hiện vật nào.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</section>

<!-- Kiểu hiển thị bộ sưu tập hiện vật nổi bật -->
<style>
    .artifact-collection-section {
        background: #fbf8f2;
    }
    .artifact-collection-copy {
        padding-right: clamp(1rem, 3vw, 3rem);
    }
    .artifact-collection-eyebrow {
        margin-bottom: .65rem;
        color: #a07010;
        font-size: .82rem;
        font-weight: 800;
        letter-spacing: .14em;
        text-transform: uppercase;
    }
    .artifact-collection-heading {
        margin-bottom: 1.15rem;
        color: #302817;
        font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
        font-size: clamp(2.1rem, 4vw, 3.35rem);
        font-weight: 800;
        line-height: 1.08;
    }
    .artifact-collection-description {
        max-width: 32rem;
        margin-bottom: 1.5rem;
        color: #69645a;
        font-size: 1.02rem;
        line-height: 1.85;
    }
    .artifact-collection-cta {
        display: inline-flex;
        min-height: 48px;
        align-items: center;
        padding: .7rem 1.2rem;
        border: 1px solid #a07010;
        border-radius: 999px;
        color: #76530c;
        font-weight: 700;
        text-decoration: none;
        transition: color .2s ease, background .2s ease, transform .2s ease;
    }
    .artifact-collection-cta:hover,
    .artifact-collection-cta:focus-visible {
        background: #a07010;
        color: #fff;
        transform: translateY(-2px);
    }
    .artifact-collection-mosaic {
        display: grid;
        min-height: 470px;
        grid-template-columns: minmax(0, 1.18fr) minmax(0, .82fr);
        grid-template-rows: repeat(2, minmax(0, 1fr));
        gap: .85rem;
    }
    .artifact-collection-tile {
        position: relative;
        display: block;
        min-height: 0;
        overflow: hidden;
        border-radius: 1.15rem;
        background: #e8dfcd;
        box-shadow: 0 1rem 2.2rem rgba(67, 45, 8, .14);
        color: #fff;
        text-decoration: none;
    }
    .artifact-collection-tile:first-child {
        grid-column: 1;
        grid-row: 1 / span 2;
    }
    .artifact-collection-tile:nth-child(2) {
        grid-column: 2;
        grid-row: 1;
    }
    .artifact-collection-tile:nth-child(3) {
        grid-column: 2;
        grid-row: 2;
    }
    .artifact-collection-mosaic.has-one .artifact-collection-tile:first-child {
        grid-column: 1 / -1;
    }
    .artifact-collection-mosaic.has-two .artifact-collection-tile:nth-child(2) {
        grid-row: 1 / span 2;
    }
    .artifact-collection-tile img,
    .artifact-collection-placeholder {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: center;
        transition: transform .45s ease, filter .35s ease;
    }
    .artifact-collection-placeholder {
        display: flex;
        align-items: center;
        justify-content: center;
        background: linear-gradient(135deg, #d9c58f, #a9822a);
        color: rgba(255, 255, 255, .78);
        font-size: 3rem;
    }
    .artifact-collection-tile::after {
        position: absolute;
        inset: 30% 0 0;
        background: linear-gradient(180deg, transparent, rgba(20, 17, 12, .78));
        content: "";
        pointer-events: none;
    }
    .artifact-collection-tile:hover img,
    .artifact-collection-tile:focus-visible img {
        filter: saturate(1.08);
        transform: scale(1.045);
    }
    .artifact-collection-tile:focus-visible {
        outline: 3px solid #a07010;
        outline-offset: 3px;
    }
    .artifact-collection-tile-caption {
        position: absolute;
        z-index: 1;
        right: 1rem;
        bottom: 1rem;
        left: 1rem;
        display: flex;
        align-items: flex-end;
        justify-content: space-between;
        gap: .8rem;
    }
    .artifact-collection-tile-caption strong {
        font-size: clamp(.95rem, 1.5vw, 1.2rem);
        line-height: 1.3;
    }
    .artifact-collection-tile-caption > span {
        display: inline-flex;
        flex: 0 0 auto;
        align-items: center;
        gap: .4rem;
        font-size: .8rem;
        font-weight: 700;
    }
    .artifact-condition-badge {
        position: absolute;
        z-index: 2;
        top: .8rem;
        left: .8rem;
        padding: .35rem .65rem;
        border-radius: 999px;
        background: #b42332;
        color: #fff;
        font-size: .75rem;
        font-weight: 700;
    }
    .artifact-collection-empty {
        display: grid;
        min-height: 300px;
        place-content: center;
        gap: .7rem;
        border: 1px dashed rgba(48, 40, 23, .25);
        border-radius: 1rem;
        color: #777166;
        text-align: center;
    }
    .artifact-collection-empty i {
        font-size: 2rem;
    }
    .artifact-collection-empty p {
        margin: 0;
    }
    @media (max-width: 991.98px) {
        .artifact-collection-copy {
            padding-right: 1rem;
        }
        .artifact-collection-mosaic {
            min-height: 420px;
        }
    }
    @media (max-width: 575.98px) {
        .artifact-collection-mosaic {
            min-height: 380px;
            grid-template-columns: minmax(0, 1fr) minmax(0, .85fr);
            gap: .55rem;
        }
        .artifact-collection-tile {
            border-radius: .8rem;
        }
        .artifact-collection-tile-caption {
            right: .65rem;
            bottom: .65rem;
            left: .65rem;
            align-items: flex-start;
            flex-direction: column;
            gap: .3rem;
        }
        .artifact-collection-tile-caption strong {
            font-size: .88rem;
        }
        .artifact-collection-tile-caption > span {
            font-size: .72rem;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .artifact-collection-cta,
        .artifact-collection-tile img {
            transition: none;
        }
    }
</style>

<?php
if (!defined('MUSEUM_PHOTOBOOTH_EMBEDDED')) {
    define('MUSEUM_PHOTOBOOTH_EMBEDDED', true);
}
include 'scan_artifact.php';
?>

<script>
document.querySelectorAll('.featured-event-dialog').forEach(dialogElement => {
    const modalElement = dialogElement.closest('.modal');
    if (!modalElement) return;
    document.body.appendChild(modalElement);
    modalElement.addEventListener('click', event => {
        const closeButton = event.target instanceof Element
            ? event.target.closest('[data-bs-dismiss="modal"]')
            : null;
        if (!closeButton) return;
        event.preventDefault();
        event.stopPropagation();
        bootstrap.Modal.getOrCreateInstance(modalElement).hide();
    });
});
</script>

<?php include 'includes/artifact-detail-modal.php'; ?>
<?php include 'includes/footer.php'; ?>