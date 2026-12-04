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
$total_reviews   = $countTables($conn, 'reviews');
$total_events    = $countTables($conn, 'events');

// Sự kiện nổi bật có thể lọc theo lịch giống trang sự kiện.
$featuredEventStatusValue = $_GET['featured_event_status'] ?? 'all';
$featuredEventStatus = is_string($featuredEventStatusValue)
    && in_array($featuredEventStatusValue, ['upcoming', 'ongoing', 'past'], true)
    ? $featuredEventStatusValue
    : 'all';
$featuredEvents = [];
$eventResults = $conn->query('SELECT * FROM events ORDER BY created_at DESC, id DESC');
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
    error_log('Homepage featured events query failed: ' . $conn->error);
}

// Hiện vật nổi bật
$featuredArtifactSortValue = $_GET['featured_artifact_sort'] ?? 'newest';
$featuredArtifactSort = is_string($featuredArtifactSortValue)
    && in_array($featuredArtifactSortValue, ['newest', 'az', 'za'], true)
    ? $featuredArtifactSortValue
    : 'newest';
$featuredArtifactOrder = 'a.created_at DESC, a.id DESC';
if ($featuredArtifactSort === 'az') {
    $featuredArtifactOrder = 'a.name ASC, a.id ASC';
} elseif ($featuredArtifactSort === 'za') {
    $featuredArtifactOrder = 'a.name DESC, a.id DESC';
}
$artifacts = $conn->query('SELECT a.* FROM artifacts a ORDER BY ' . $featuredArtifactOrder . ' LIMIT 6');
if (!$artifacts) {
    $artifacts = $conn->query('SELECT 1 AS empty_result WHERE 1 = 0');
}

// Đánh giá mới nhất
$reviews = $conn->query("SELECT r.*, COALESCE(NULLIF(TRIM(r.guest_name), ''), 'Khách') AS full_name FROM reviews r
                         ORDER BY r.created_at DESC LIMIT 3");
if (!$reviews) {
    $reviews = $conn->query('SELECT 1 AS empty_result WHERE 1 = 0');
}

// Slides trang chủ
$mediaTable = $conn->query("SHOW COLUMNS FROM `media` LIKE 'table'");
if ($mediaTable && $mediaTable->num_rows > 0) {
    $slides = $conn->query("SELECT id, content, url FROM media WHERE `table` = 'hero_slides' ORDER BY id ASC");
} else {
    // Tương thích database cũ chưa có cột table: hiển thị các ảnh hiện có làm banner trang chủ.
    $slides = $conn->query("SELECT id, content, url FROM media ORDER BY id ASC LIMIT 5");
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
    'intro_image' => 'images/slide1.jpg',
    'intro_image_caption' => 'Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long',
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
    /* Cố định chiều cao khung slide và hiển thị ảnh nền sắc nét trên mọi thiết bị */
    #heroCarousel .carousel-item {
        height: 520px;
        background-color: #1a1612;
    }
    #heroCarousel .carousel-bg {
        width: 100%;
        height: 100%;
        background-size: cover;
        background-position: center center;
        background-repeat: no-repeat;
        position: relative;
    }
    #heroCarousel .carousel-overlay {
        position: absolute;
        top: 0; left: 0; right: 0; bottom: 0;
        background: rgba(0, 0, 0, 0.45);
    }
    .carousel-caption-custom {
        position: absolute;
        bottom: 25%;
        left: 10%;
        right: 10%;
        text-align: center;
        z-index: 5;
    }
    .homepage-highlight-heading {
        color: #8a620d !important;
        font-weight: 800 !important;
    }
    #heroCarousel .carousel-banner-image {
        object-fit: cover;
        object-position: center center;
    }
    @media (max-width: 991.98px) {
        #heroCarousel .carousel-item {
            height: 420px;
        }
    }
    @media (max-width: 575.98px) {
        #heroCarousel .carousel-item {
            height: 280px;
        }
        #heroCarousel .carousel-caption-custom h1 {
            font-size: 0.95rem !important;
        }
    }
</style>

<?php if (!empty($slides_arr)): ?>
<div id="heroCarousel" class="carousel slide carousel-fade" data-bs-ride="carousel" data-bs-interval="4000">
    <div class="carousel-indicators">
        <?php foreach ($slides_arr as $i => $s): ?>
        <button type="button" data-bs-target="#heroCarousel" data-bs-slide-to="<?= $i ?>"
            <?= $i === 0 ? 'class="active" aria-current="true"' : '' ?>></button>
        <?php endforeach; ?>
    </div>
    <div class="carousel-inner">
        <?php foreach ($slides_arr as $i => $slide): 
            $rawUrl = trim($slide['url']);
            $filename = basename($rawUrl);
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
        <div class="carousel-item <?= $i === 0 ? 'active' : '' ?>" style="position: relative; background: #111;">
            <img src="<?= htmlspecialchars($imgUrl, ENT_QUOTES, 'UTF-8') ?>" class="carousel-banner-image d-block w-100 h-100" alt="Banner slide">
            <div class="carousel-overlay" style="position: absolute; top:0; left:0; right:0; bottom:0; background: rgba(0,0,0,0.45);"></div>
            <div class="carousel-caption-custom" style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); text-align: center; width: 90%; z-index: 5;">
                <h1 class="fw-bold text-white mb-2 shadow-sm" data-machine-translate style="font-size: 1rem; text-shadow: 2px 2px 4px rgba(0,0,0,0.8);">
    			<?= htmlspecialchars($slide['content'] ?? '', ENT_QUOTES, 'UTF-8') ?>
				</h1>
                <?php if ($i === 0): ?>
     
                <?php endif; ?>
            </div>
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
<section class="museum-intro py-5">
    <div class="container">
        <div class="museum-intro-content mx-auto">
            <div class="text-center mb-4">
                <span class="museum-intro-eyebrow text-muted fw-bold" data-machine-translate><?= htmlspecialchars($museumIntroSettings['intro_eyebrow'], ENT_QUOTES, 'UTF-8') ?></span>
            <div class="d-flex flex-wrap justify-content-center align-items-center mt-2 mb-3">
                <h2 class="museum-intro-title fw-bold mb-0" data-machine-translate><?= htmlspecialchars($museumIntroSettings['intro_title'], ENT_QUOTES, 'UTF-8') ?></h2>
                <button type="button" class="btn btn-outline-warning rounded-circle museum-narration-button" id="museumNarrationButton"
                        data-mode="<?= htmlspecialchars($narrationMode, ENT_QUOTES, 'UTF-8') ?>"
                        data-audio-vi="<?= htmlspecialchars($narrationAudio['vi'], ENT_QUOTES, 'UTF-8') ?>"
                        data-audio-en="<?= htmlspecialchars($narrationAudio['en'], ENT_QUOTES, 'UTF-8') ?>"
                        data-audio-km="<?= htmlspecialchars($narrationAudio['km'], ENT_QUOTES, 'UTF-8') ?>"
                        aria-label="Nghe thuyết minh" title="Nghe thuyết minh">
                    <i class="fas fa-volume-high" aria-hidden="true"></i>
                </button>
            </div>
                <p class="museum-intro-lead" data-machine-translate style="white-space:pre-line;"><?= htmlspecialchars($museumIntroSettings['intro_lead'], ENT_QUOTES, 'UTF-8') ?></p>
            <audio id="museumNarrationAudio" preload="none"></audio>
            <div id="museumNarrationStatus" class="small text-muted text-center" role="status" aria-live="polite"></div>
            </div>

            <figure class="museum-intro-figure text-center">
                <?php if ($virtualTourImageSrc !== ''): ?>
                    <div id="museumTourViewer" class="rounded-4 overflow-hidden shadow"
                         data-panorama="<?= htmlspecialchars($virtualTourImageSrc, ENT_QUOTES, 'UTF-8') ?>"
                         style="height:clamp(280px, 55vw, 560px);background:#171613"
                         role="img" aria-label="Tham quan ảo 360 độ"></div>
                    <p id="museumTourStatus" class="small text-danger text-center mt-2 d-none" role="status" aria-live="polite"></p>
                <?php else: ?>
                    <div class="museum-tour-map-frame rounded-4 overflow-hidden shadow">
                        <iframe
                            src="<?= htmlspecialchars($googleMapsTourEmbedUrl, ENT_QUOTES, 'UTF-8') ?>"
                            title="Tham quan ảo 360 độ xung quanh Bảo tàng Văn hóa Dân tộc Khmer"
                            style="display:block;width:100%;height:clamp(280px, 55vw, 560px);border:0"
                            allowfullscreen
                            allow="accelerometer; gyroscope; xr-spatial-tracking"
                            loading="lazy"
                            referrerpolicy="strict-origin-when-cross-origin">
                        </iframe>
                        <a href="https://maps.app.goo.gl/WqVGrAo7fPkNi5PY6"
                           class="museum-tour-map-link btn btn-sm"
                           target="_blank" rel="noopener noreferrer" data-machine-translate>Mở trên Google Maps</a>
                    </div>
                <?php endif; ?>
                <figcaption class="museum-intro-caption text-muted mt-2 small" data-machine-translate><?= htmlspecialchars($museumIntroSettings['intro_image_caption'], ENT_QUOTES, 'UTF-8') ?></figcaption>
            </figure>
            <?php if ($virtualTourImageSrc !== ''): ?>
            <script src="https://cdn.jsdelivr.net/npm/pannellum@2.5.6/build/pannellum.js"></script>
            <script>
            (() => {
                const viewerElement = document.getElementById('museumTourViewer');
                const status = document.getElementById('museumTourStatus');
                if (!viewerElement || !status) return;
                if (!window.pannellum || typeof window.pannellum.viewer !== 'function') {
                    status.textContent = 'Không thể tải trình tham quan 360°. Vui lòng tải lại trang.';
                    status.classList.remove('d-none');
                    console.error('The 360-degree panorama viewer library did not load.');
                    return;
                }
                window.pannellum.viewer('museumTourViewer', {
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
            })();
            </script>
            <?php endif; ?>

            <div class="museum-intro-history mt-4">
                <h3 data-machine-translate><?= htmlspecialchars($museumIntroSettings['intro_history_title'], ENT_QUOTES, 'UTF-8') ?></h3>
                <p data-machine-translate style="white-space:pre-line;"><?= htmlspecialchars($museumIntroSettings['intro_history_first'], ENT_QUOTES, 'UTF-8') ?></p>
                <p class="mb-0" data-machine-translate style="white-space:pre-line;"><?= htmlspecialchars($museumIntroSettings['intro_history_second'], ENT_QUOTES, 'UTF-8') ?></p>
                
				</div>
            </div>
        </div>
</section>
<script>
(() => {
    const button = document.getElementById('museumNarrationButton');
    const audio = document.getElementById('museumNarrationAudio');
    const status = document.getElementById('museumNarrationStatus');
    const narrationParts = document.querySelectorAll(
        '.museum-intro-lead, .museum-intro-history h3, .museum-intro-history p'
    );
    if (!button || !audio || !status || narrationParts.length === 0) return;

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
    let languageTranslationsReady = Promise.resolve();
    const stopNarration = () => {
        narrationRun += 1;
        if ('speechSynthesis' in window) window.speechSynthesis.cancel();
        audio.pause();
        audio.currentTime = 0;
        updateButton(false);
    };
    const speakText = (keepStatus, run) => {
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
        utterance.onerror = () => {
            if (run !== narrationRun) return;
            status.textContent = messages[languageCode()].speechError;
            updateButton(false);
        };
        if (!keepStatus) status.textContent = '';
        updateButton(true);
        window.speechSynthesis.cancel();
        window.speechSynthesis.speak(utterance);
    };
    const startNarration = () => {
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
                }).catch(() => {
                    if (run !== narrationRun) return;
                    status.textContent = messages[language].audioError;
                    speakText(true, run);
                });
                return;
            }
            if (button.dataset.mode === 'audio') {
                status.textContent = messages[language].noRecording;
            }
            speakText(button.dataset.mode === 'audio', run);
        });
    };
    button.addEventListener('click', () => {
        if (button.classList.contains('btn-warning')) {
            stopNarration();
            return;
        }
        startNarration();
    });
    audio.addEventListener('ended', () => updateButton(false));
    window.addEventListener('museum-language-change', (event) => {
        languageTranslationsReady = Promise.resolve(event.detail.translationsReady);
        const wasPlaying = button.classList.contains('btn-warning');
        if (wasPlaying) {
            stopNarration();
            startNarration();
            return;
        }
        status.textContent = '';
        updateButton(false);
    });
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
        background-color: #f7f4ec;
    }
    .homepage-heritage-background::before {
        content: "";
        position: absolute;
        inset: -6px 0;
        z-index: -1;
        background-image:
            linear-gradient(rgba(255, 255, 255, .48), rgba(255, 255, 255, .58)),
            url("images/museum-intro-background.jpg");
        background-position: center, center 55%;
        background-size: 100% 100%, cover;
        background-repeat: no-repeat, no-repeat;
        background-attachment: scroll, fixed;
        filter: blur(3px);
        pointer-events: none;
    }
    @media (max-width: 767.98px) {
        .homepage-heritage-background::before {
            background-image:
                linear-gradient(rgba(255, 255, 255, .54), rgba(255, 255, 255, .62)),
                url("images/museum-intro-background.jpg");
            background-position: center, center 55%;
            background-size: 100% 100%, cover;
            filter: blur(2px);
        }
    }
    .homepage-featured-section {
        background: transparent;
    }
    .featured-event-card {
        position: relative;
        overflow: hidden;
        transition: transform .3s cubic-bezier(.2,.8,.2,1), box-shadow .3s ease, filter .3s ease;
    }
    .featured-event-card:hover,
    .featured-event-card:focus-within {
        transform: translateY(-9px) scale(1.035);
        box-shadow: 0 20px 36px rgba(200, 150, 30, .5), 0 0 0 2px rgba(255, 219, 126, .78);
        filter: brightness(1.12) saturate(1.08);
    }
    .featured-event-card .featured-event-image {
        transition: transform .55s cubic-bezier(.2,.8,.2,1), filter .55s ease;
    }
    .featured-event-card:hover .featured-event-image,
    .featured-event-card:focus-within .featured-event-image {
        transform: scale(1.09);
        filter: brightness(1.12) saturate(1.12);
    }
    .featured-event-card::after {
        position: absolute;
        top: -20%;
        bottom: -20%;
        left: -65%;
        width: 38%;
        background: linear-gradient(100deg, transparent, rgba(255, 244, 208, .48), transparent);
        content: "";
        pointer-events: none;
        transform: skewX(-18deg);
        transition: left .65s ease;
    }
    .featured-event-card:hover::after,
    .featured-event-card:focus-within::after {
        left: 135%;
    }
    .featured-event-modal-content {
        transform-origin: center top;
    }
    .featured-event-modal-content .modal-header .btn-close {
        min-width: 44px;
        min-height: 44px;
        background-size: 1.15rem;
    }
    .featured-event-modal-content .modal-footer [data-bs-dismiss="modal"] {
        min-width: 76px;
        min-height: 44px;
    }
    .modal.show .featured-event-modal-content {
        animation: featured-event-open .48s cubic-bezier(.2,.8,.2,1) both;
    }
    .featured-event-modal-image {
        transform-style: preserve-3d;
        backface-visibility: hidden;
    }
    .modal.show .featured-event-modal-image {
        animation: featured-event-image-flip .72s cubic-bezier(.2,.8,.2,1) .06s both;
    }
    .featured-event-description {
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
        .featured-event-card .featured-event-image {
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
    .museum-intro-eyebrow {
        display: inline-block;
        margin-bottom: .6rem;
        color: #a07010;
        font-size: .82rem;
        font-weight: 700;
        letter-spacing: .12em;
        text-transform: uppercase;
    }
    .museum-intro-title {
        margin-bottom: 1rem;
        color: #C8961E;
        font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
        font-size: clamp(1.8rem, 4vw, 2.6rem);
        font-weight: 700;
    }
    .museum-narration-button {
        width: 38px;
        height: 38px;
        margin-left: .75rem;
        padding: 0;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex: 0 0 auto;
    }
    .museum-intro-lead {
        width: min(100%, 1200px);
        margin: 0 auto;
        color: #24211c;
        font-size: 1.1rem;
        font-weight: 600;
        line-height: 2.3; /* Đã tăng khoảng cách dòng cho thoáng */
        margin-bottom: 1.5rem; /* Thêm khoảng hở dưới đoạn văn */
        text-align: justify;
        text-indent: 0;
        text-shadow: 0 1px 2px rgba(255,255,255,.85);
    }
    .museum-intro-lead::first-letter {
        float: left;
        margin: .08em .12em 0 0;
        color: #9a6808;
        font-family: Georgia, 'Times New Roman', serif;
        font-size: 2.35em;
        font-weight: 800;
        line-height: .76;
        text-shadow: 1px 2px 2px rgba(89, 61, 8, .24);
    }
    .museum-intro-figure {
        width: min(100%, 1200px);
        margin: 2rem auto 2.5rem;
        text-align: center;
    }
    .museum-tour-map-frame {
        position: relative;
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
    .museum-intro-history {
        width: min(100%, 1200px);
        margin: 0 auto;
        color: #24211c;
        font-size: 1.02rem;
        font-weight: 600;
        line-height: 2.3; /* Đã tăng khoảng cách dòng cho phần lịch sử */
        text-shadow: 0 1px 2px rgba(255,255,255,.85);
    }
    .museum-intro-history p {
        text-align: justify;
        font-weight: 600;
        margin-bottom: 1.5rem; /* Tăng khoảng cách giữa các đoạn văn */
    }
    .museum-intro-history h3 {
        margin-bottom: .8rem;
        color: #8a620d;
        font-family: 'Noto Sans', 'Segoe UI', Arial, sans-serif;
        font-size: 1.45rem;
        font-weight: 700;
    }
</style>

<!-- Sự kiện -->
<section class="homepage-featured-section py-5">
    <div class="container">
        <div class="d-flex justify-content-center align-items-center mb-4">
            <h3 class="text-primary-custom homepage-highlight-heading fw-bold text-center mb-0" data-machine-translate style="            font-family:'Noto Sans','Segoe UI',Arial,sans-serif;font-size:clamp(1.7rem,3vw,2.3rem);letter-spacing:.03em;border-left:0;padding-left:0;">
                Sự kiện nổi bật
            </h3>
        </div>
        <form method="get" action="index.php" class="d-flex flex-wrap justify-content-center justify-content-lg-end gap-2 mb-4">
            <?php if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['vi', 'en', 'km'], true)): ?>
                <input type="hidden" name="lang" value="<?= htmlspecialchars($_GET['lang'], ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <input type="hidden" name="featured_artifact_sort" value="<?= htmlspecialchars($featuredArtifactSort, ENT_QUOTES, 'UTF-8') ?>">
            <label class="visually-hidden" for="featuredEventStatus" data-machine-translate>Lọc sự kiện theo lịch</label>
            <select id="featuredEventStatus" name="featured_event_status" class="form-select border-warning" aria-label="Lọc sự kiện theo lịch" style="width:auto;min-width:220px;">
                <option value="all" data-machine-translate <?= $featuredEventStatus === 'all' ? 'selected' : '' ?>>Tất cả sự kiện</option>
                <option value="upcoming" data-machine-translate <?= $featuredEventStatus === 'upcoming' ? 'selected' : '' ?>>Sự kiện sắp diễn ra</option>
                <option value="ongoing" data-machine-translate <?= $featuredEventStatus === 'ongoing' ? 'selected' : '' ?>>Sự kiện đang diễn ra</option>
                <option value="past" data-machine-translate <?= $featuredEventStatus === 'past' ? 'selected' : '' ?>>Sự kiện đã qua</option>
            </select>
            <button type="submit" class="btn btn-warning text-white">
                <i class="fas fa-filter me-1"></i><span data-machine-translate>Lọc</span>
            </button>
        </form>
        <div class="row">
            <?php if (count($featuredEvents) > 0): ?>
                <?php foreach ($featuredEvents as $event): ?>
                <?php $event_image = event_image_src($event['image'] ?? ''); ?>
                <?php $event_description = event_description_without_time($event['description'] ?? null); ?>
                <div class="col-lg-3 col-md-6 mb-4">
                    <a href="#homeEventModal<?= (int) $event['id'] ?>" class="text-decoration-none text-dark"
                       data-bs-toggle="modal" role="button"
                       data-machine-translate-attribute="aria-label"
                       aria-label="Xem chi tiết <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>">
                    <div class="card h-100 shadow-sm card-hover featured-event-card" style="border:1px solid #C8961E;background-color:#C8961E;color:#fff;">
                        <?php if ($event_image !== null): ?>
                            <img src="<?= htmlspecialchars($event_image, ENT_QUOTES, 'UTF-8') ?>" class="card-img-top featured-event-image" style="height:240px;object-fit:cover" alt="">
                        <?php else: ?>
                            <div class="bg-secondary d-flex align-items-center justify-content-center" style="height:240px">
                                <i class="fas fa-calendar-star fa-3x text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body d-flex align-items-center justify-content-center">
                            <h5 class="card-title text-white text-center m-0" data-machine-translate><?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?></h5>
						</div>
                    </div>
                    </a>
                </div>
                <div class="modal fade" id="homeEventModal<?= (int) $event['id'] ?>" tabindex="-1"
                     aria-labelledby="homeEventModalTitle<?= (int) $event['id'] ?>" aria-hidden="true">
                    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable featured-event-dialog">
                        <div class="modal-content featured-event-modal-content" style="background:#171613;color:#f8f5ed;border:1px solid rgba(200,150,30,.45);border-radius:14px;overflow:hidden;">
                            <div class="modal-header text-white justify-content-center position-relative" style="background:#C8961E;">
                                <h5 class="modal-title fw-bold text-center" id="homeEventModalTitle<?= (int) $event['id'] ?>" data-machine-translate>
                                    <?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>
                                </h5>
                                <button type="button" class="btn-close btn-close-white position-absolute end-0 me-3" data-bs-dismiss="modal" aria-label="Đóng"></button>
                            </div>
                            <div class="modal-body p-4">
                                <?php if ($event_image !== null): ?>
                                    <div class="text-center mb-4">
                                        <img src="<?= htmlspecialchars($event_image, ENT_QUOTES, 'UTF-8') ?>"
                                             alt="<?= htmlspecialchars($event['title'], ENT_QUOTES, 'UTF-8') ?>"
                                             data-machine-translate-attribute="alt"
                                             class="featured-event-modal-image"
                                             style="max-width:100%;max-height:380px;object-fit:contain;border-radius:12px;">
                                    </div>
                                <?php endif; ?>
                                <div class="featured-event-description" style="padding:1.25rem 1.5rem;border:1px solid rgba(200,150,30,.2);border-left:3px solid #C8961E;border-radius:8px;background:rgba(255,255,255,.035);color:#e5e1d8;line-height:1.9;">
                                    <span data-machine-translate style="white-space:pre-line;"><?= htmlspecialchars(trim($event['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                            </div>
                            <div class="modal-footer border-0">
                                <button type="button" class="btn btn-sm text-white" style="background:#C8961E;" data-bs-dismiss="modal">Đóng</button>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted py-4">
                    <i class="fas fa-calendar-times fa-2x mb-2"></i>
                    <p data-machine-translate><?= $featuredEventStatus === 'all' ? 'Chưa có sự kiện nào.' : 'Không có sự kiện phù hợp với bộ lọc.' ?></p>
                </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-2">
            <a href="events.php" class="btn btn-warning btn-sm">Xem tất cả sự kiện</a>
        </div>
    </div>
</section>
<!-- Hiện vật nổi bật -->
<div class="homepage-featured-section py-5">
    <div class="container">
        <div class="d-flex justify-content-center align-items-center mb-4">
            <h3 class="text-primary-custom homepage-highlight-heading fw-bold text-center mb-0" style="font-family:'Noto Sans','Segoe UI',Arial,sans-serif;font-size:clamp(1.7rem,3vw,2.3rem);letter-spacing:.03em;border-left:0;padding-left:0;">
                Hiện vật nổi bật
            </h3>
        </div>
        <form method="get" action="index.php" class="d-flex flex-wrap justify-content-center justify-content-lg-end gap-2 mb-4">
            <?php if (isset($_GET['lang']) && is_string($_GET['lang']) && in_array($_GET['lang'], ['vi', 'en', 'km'], true)): ?>
                <input type="hidden" name="lang" value="<?= htmlspecialchars($_GET['lang'], ENT_QUOTES, 'UTF-8') ?>">
            <?php endif; ?>
            <input type="hidden" name="featured_event_status" value="<?= htmlspecialchars($featuredEventStatus, ENT_QUOTES, 'UTF-8') ?>">
            <label class="visually-hidden" for="featuredArtifactSort" data-machine-translate>Sắp xếp hiện vật</label>
            <select id="featuredArtifactSort" name="featured_artifact_sort" class="form-select border-warning" aria-label="Sắp xếp hiện vật" style="width:auto;min-width:220px;">
                <option value="newest" data-machine-translate <?= $featuredArtifactSort === 'newest' ? 'selected' : '' ?>>Mới nhất</option>
                <option value="az" data-machine-translate <?= $featuredArtifactSort === 'az' ? 'selected' : '' ?>>A đến Z</option>
                <option value="za" data-machine-translate <?= $featuredArtifactSort === 'za' ? 'selected' : '' ?>>Z đến A</option>
            </select>
            <button type="submit" class="btn btn-warning text-white">
                <i class="fas fa-filter me-1"></i><span data-machine-translate>Lọc</span>
            </button>
        </form>
        <div class="row">
            <?php if ($artifacts->num_rows > 0): ?>
                <?php while ($artifact = $artifacts->fetch_assoc()):
                    $artifactNeedsAttention = ($artifact['deterioration_status'] ?? 'normal') !== 'normal'
                        || trim((string) ($artifact['deterioration_note'] ?? '')) !== '';
                ?>
                <div class="col-md-4 col-6 mb-4">
                    <div class="card h-100 shadow-sm card-hover artifact-card-hover position-relative <?= $artifactNeedsAttention ? 'artifact-condition-alert' : 'artifact-condition-normal' ?>" style="background-color:#C8961E;color:#fff;">
                        <?php if (!empty($artifact['image'])): ?>
                            <a href="artifact_detail.php?id=<?= (int) $artifact['id'] ?>"
                               class="artifact-image-trigger"
                               data-artifact-detail-modal
                               aria-label="Xem chi tiết: <?= htmlspecialchars($artifact['name'], ENT_QUOTES, 'UTF-8') ?>"
                               data-machine-translate-attribute="aria-label">
                                <img src="uploads/artifacts/<?= htmlspecialchars($artifact['image'], ENT_QUOTES, 'UTF-8') ?>" class="artifact-img-home" alt="<?= htmlspecialchars($artifact['name'], ENT_QUOTES, 'UTF-8') ?>" data-machine-translate-attribute="alt">
                            </a>
                        <?php else: ?>
                            <div class="bg-secondary d-flex align-items-center justify-content-center artifact-img-home">
                                <i class="fas fa-image fa-2x text-white opacity-50"></i>
                            </div>
                        <?php endif; ?>
                        <div class="card-body text-center py-2">
                            <h5 class="card-title fw-bold mb-2 text-white" data-machine-translate style="font-size:clamp(1rem, 1.4vw, 1.2rem);">
                                <?= htmlspecialchars($artifact['name'], ENT_QUOTES, 'UTF-8') ?>
                            </h5>
                            <a href="artifact_detail.php?id=<?= (int) $artifact['id'] ?>"
                               class="btn btn-light btn-sm w-100" data-machine-translate data-artifact-detail-modal>Xem chi tiết</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted py-4">
                    <i class="fas fa-box-open fa-2x mb-2"></i>
                    <p>Chưa có hiện vật nào.</p>
                </div>
            <?php endif; ?>
        </div>
        <div class="text-center mt-2">
            <a href="artifacts.php" class="btn btn-warning btn-sm">Xem tất cả</a>
        </div>
    </div>
</div>

<!-- Kiểu hiển thị cho ảnh hiện vật nổi bật -->
<style>
    .artifact-image-trigger {
        position: relative;
        display: flex;
        width: 100%;
        height: 220px;
        align-items: center;
        justify-content: center;
        padding: .5rem;
        overflow: hidden;
        border: 0;
        background: #fdf6e3;
        cursor: pointer;
        text-decoration: none;
    }
    .artifact-image-trigger img {
        display: block;
        width: 100%;
        height: 100%;
        object-fit: contain;
        object-position: center;
        transition: transform .35s ease, filter .35s ease;
    }
    .artifact-image-trigger:hover img,
    .artifact-image-trigger:focus-visible img {
        transform: scale(1.035);
        filter: brightness(1.08);
    }
    .artifact-condition-alert {
        border: 5px solid #dc143c !important;
        box-shadow: 0 0 0 4px rgba(220, 20, 60, .28), 0 0 20px rgba(220, 20, 60, .8) !important;
    }
    .artifact-condition-normal { border: 2px solid #fff !important; }
    .artifact-img-home {
        height: 220px;
    }

    @media (min-width: 768px) {
        .artifact-image-trigger,
        .artifact-img-home {
            height: 320px;
        }
    }
</style>

<!-- Đánh giá nổi bật -->
<div class="container my-5">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 mb-4 w-100">
        <!-- Tiêu đề bên trái -->
        <h3 class="text-primary-custom homepage-highlight-heading fw-bold mb-0 text-center text-md-start" style="border-left:0;padding-left:0;">Đánh giá nổi bật</h3>
        
        <!-- Cụm hai nút nằm gọn gàng sát bên phải -->
        <div class="d-flex align-items-center justify-content-center gap-2 ms-md-auto flex-shrink-0">
            <a href="review.php" class="btn btn-warning btn-sm">Xem tất cả</a>
            <a href="review.php" class="btn btn-warning btn-sm">Viết đánh giá</a>
        </div>
    </div>
</div>
    <!-- Khung lớn bao trùm toàn bộ các đánh giá -->
<!-- Khung tổng gom các đánh giá sử dụng container để đồng bộ chiều ngang với phía trên -->
    <div class="card border-0 shadow-sm p-3 mb-4 container" style="border-radius: 16px; background-color: #ffffff;">
        <div class="row g-3">
            <?php if ($reviews->num_rows > 0): ?>
                <?php while ($review = $reviews->fetch_assoc()): ?>
                <div class="col-md-4">
                    <div class="p-3 h-100 border rounded-3 bg-light d-flex flex-column justify-content-between">
                        <div>
                            <div class="star-rating mb-1" style="color: var(--gold); font-size: 0.85rem;">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <i class="fas fa-star<?= $i > $review['rating'] ? ' text-muted' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                            
                            <!-- Nội dung đánh giá thu gọn 2 dòng -->
                            <p class="card-text fst-italic text-muted mb-2" style="white-space: pre-line; font-size: 0.9rem; line-height: 1.4; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; text-overflow: ellipsis;">
                                "<?= nl2br(htmlspecialchars($review['content'])) ?>"
                            </p>
                        </div>
                        
                        <div class="d-flex align-items-center mt-2 pt-2 border-top">
                            <i class="fas fa-user-circle fa-xl text-secondary me-2"></i>
                            <div>
                                <strong class="small text-dark" style="font-size: 0.85rem;"><?= htmlspecialchars($review['full_name'] ?? 'Ẩn danh') ?></strong><br>
                                <small class="text-muted" style="font-size: 0.7rem;"><?= date('d/m/Y', strtotime($review['created_at'])) ?></small>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php else: ?>
                <div class="col-12 text-center text-muted py-3">
                    <i class="fas fa-comment-slash fa-2x mb-2"></i>
                    <p class="mb-0">Chưa có đánh giá nào.</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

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