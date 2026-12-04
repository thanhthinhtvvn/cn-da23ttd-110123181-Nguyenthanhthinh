<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
check_admin_login();
date_default_timezone_set('Asia/Ho_Chi_Minh');

$type = is_string($_GET['type'] ?? null) ? $_GET['type'] : 'events';
$sections = [
    'events' => ['title' => 'Quản lý sự kiện', 'table' => 'events', 'folder' => 'events'],
    'artifacts' => ['title' => 'Quản lý hiện vật', 'table' => 'artifacts', 'folder' => 'artifacts'],
    'reviews' => ['title' => 'Quản lý đánh giá', 'table' => 'reviews', 'folder' => null],
];
$conditionStatusLabels = [
    'normal' => 'Bình thường',
    'monitoring' => 'Cần theo dõi',
    'damaged' => 'Bị hư hỏng',
    'restoring' => 'Đang phục hồi',
    'danger' => 'Nguy cơ xuống cấp',
];
if (!isset($sections[$type])) {
    http_response_code(404);
    exit('Không tìm thấy mục quản lý.');
}
$section = $sections[$type];
$message = '';
$messageType = 'success';
$edit = null;
$bannerEdit = null;
$surveyEdit = null;

function event_banner_preview_src(string $url): string
{
    if (filter_var($url, FILTER_VALIDATE_URL)) {
        $scheme = strtolower((string) parse_url($url, PHP_URL_SCHEME));
        return in_array($scheme, ['http', 'https'], true) ? $url : '';
    }

    $path = str_replace('\\', '/', $url);
    if ($path === '' || str_starts_with($path, '//')
        || preg_match('/^[a-z][a-z0-9+.-]*:/i', $path)
        || in_array('..', explode('/', $path), true)) {
        return '';
    }

    return '../' . implode('/', array_map('rawurlencode', explode('/', ltrim($path, '/'))));
}

function event_datetime_from_parts(string $date, string $hour, string $minute): ?string
{
    $date = trim($date);
    $hour = trim($hour);
    $minute = trim($minute);

    if ($date === '' && $hour === '' && $minute === '') {
        return null;
    }

    $parsedDate = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
    if (!$parsedDate || $parsedDate->format('Y-m-d') !== $date
        || !ctype_digit($hour) || (int) $hour > 23
        || !ctype_digit($minute) || (int) $minute > 59) {
        throw new RuntimeException('Vui lòng chọn đầy đủ ngày, giờ và phút hợp lệ.');
    }

    return sprintf('%s %02d:%02d:00', $date, (int) $hour, (int) $minute);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    if (!$id || $id < 0) {
        $id = 0;
    }

    try {
        if ($type === 'reviews' && $action === 'mark_reviews_seen') {
            if (!$conn->query('UPDATE reviews SET admin_notification_seen = 1 WHERE admin_notification_seen = 0')) {
                throw new RuntimeException('Không thể đánh dấu đánh giá mới là đã xem.');
            }
            header('Location: manage_content.php?type=reviews&msg=reviews_seen');
            exit();
        }

        if ($type === 'reviews' && $action === 'survey_save') {
            $questionId = filter_var($_POST['question_id'] ?? 0, FILTER_VALIDATE_INT);
            $questionId = $questionId && $questionId > 0 ? $questionId : 0;
            $question = trim(is_string($_POST['question'] ?? null) ? $_POST['question'] : '');
            $optionA = trim(is_string($_POST['option_a'] ?? null) ? $_POST['option_a'] : '');
            $optionB = trim(is_string($_POST['option_b'] ?? null) ? $_POST['option_b'] : '');
            $optionC = trim(is_string($_POST['option_c'] ?? null) ? $_POST['option_c'] : '');
            $optionD = trim(is_string($_POST['option_d'] ?? null) ? $_POST['option_d'] : '');
            $sortOrder = filter_var($_POST['sort_order'] ?? 0, FILTER_VALIDATE_INT);
            $sortOrder = $sortOrder !== false && $sortOrder >= 0 ? $sortOrder : 0;
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if ($question === '' || $optionA === '' || $optionB === '' || $optionC === '' || $optionD === '') {
                throw new RuntimeException('Vui lòng nhập câu hỏi và đầy đủ 4 đáp án A, B, C, D.');
            }

            if ($questionId > 0) {
                $stmt = $conn->prepare(
                    'UPDATE survey_questions
                     SET question = ?, option_a = ?, option_b = ?, option_c = ?, option_d = ?, is_active = ?, sort_order = ?
                     WHERE id = ?'
                );
                $stmt->bind_param('sssssiii', $question, $optionA, $optionB, $optionC, $optionD, $isActive, $sortOrder, $questionId);
            } else {
                $stmt = $conn->prepare(
                    'INSERT INTO survey_questions
                     (question, option_a, option_b, option_c, option_d, is_active, sort_order)
                     VALUES (?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->bind_param('sssssii', $question, $optionA, $optionB, $optionC, $optionD, $isActive, $sortOrder);
            }
            if (!$stmt->execute()) {
                throw new RuntimeException('Không thể lưu câu hỏi khảo sát.');
            }
            $stmt->close();
            header('Location: manage_content.php?type=reviews&msg=survey_saved');
            exit();
        }

        if ($type === 'reviews' && $action === 'survey_delete') {
            $questionId = filter_var($_POST['question_id'] ?? 0, FILTER_VALIDATE_INT);
            if (!$questionId || $questionId < 1) {
                throw new RuntimeException('Câu hỏi khảo sát không hợp lệ.');
            }
            $deleteAnswers = $conn->prepare('DELETE FROM survey_answers WHERE question_id = ?');
            $deleteAnswers->bind_param('i', $questionId);
            $deleteAnswers->execute();
            $deleteAnswers->close();
            $deleteQuestion = $conn->prepare('DELETE FROM survey_questions WHERE id = ?');
            $deleteQuestion->bind_param('i', $questionId);
            $deleteQuestion->execute();
            $deleteQuestion->close();
            header('Location: manage_content.php?type=reviews&msg=survey_deleted');
            exit();
        }

        if ($type === 'events' && $action === 'banner_delete' && $id > 0) {
            $stmt = $conn->prepare("DELETE FROM media WHERE id = ? AND `table` = 'event_slides'");
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            header('Location: manage_content.php?type=events&msg=banner_deleted');
            exit();
        }

        if ($type === 'events' && $action === 'banner_save') {
            $content = trim(is_string($_POST['content'] ?? null) ? $_POST['content'] : '');
            $uploadedBanner = admin_upload_image('banner_file', 'slides');
            if ($uploadedBanner !== null) {
                $url = 'uploads/slides/' . $uploadedBanner;
            } elseif ($id > 0) {
                $existingBannerQuery = $conn->prepare(
                    "SELECT url FROM media WHERE id = ? AND `table` = 'event_slides'"
                );
                if (!$existingBannerQuery) {
                    throw new RuntimeException('Không thể tải banner hiện tại.');
                }
                $existingBannerQuery->bind_param('i', $id);
                if (!$existingBannerQuery->execute()) {
                    $existingBannerQuery->close();
                    throw new RuntimeException('Không thể tải banner hiện tại.');
                }
                $existingBanner = $existingBannerQuery->get_result()->fetch_assoc();
                $existingBannerQuery->close();
                if (!$existingBanner) {
                    throw new RuntimeException('Không tìm thấy banner sự kiện cần sửa.');
                }
                $url = $existingBanner['url'];
            } else {
                throw new RuntimeException('Vui lòng chọn tệp ảnh banner hợp lệ.');
            }
            $bannerEdit = ['id' => $id, 'content' => $content, 'url' => $url];

            if ($id > 0) {
                $stmt = $conn->prepare("UPDATE media SET content = ?, url = ? WHERE id = ? AND `table` = 'event_slides'");
                $stmt->bind_param('ssi', $content, $url, $id);
                $stmt->execute();
                $updated = $stmt->affected_rows;
                $stmt->close();
                if ($updated === 0) {
                    $check = $conn->prepare("SELECT id FROM media WHERE id = ? AND `table` = 'event_slides'");
                    $check->bind_param('i', $id);
                    $check->execute();
                    $exists = $check->get_result()->num_rows > 0;
                    $check->close();
                    if (!$exists) {
                        throw new RuntimeException('Không tìm thấy banner sự kiện cần sửa.');
                    }
                }
                header('Location: manage_content.php?type=events&msg=banner_saved');
                exit();
            }

            $stmt = $conn->prepare("INSERT INTO media (`table`, content, url) VALUES ('event_slides', ?, ?)");
            $stmt->bind_param('ss', $content, $url);
            $stmt->execute();
            $stmt->close();
            header('Location: manage_content.php?type=events&msg=banner_added');
            exit();
        }

        if ($type === 'reviews' && $action === 'delete' && $id > 0) {
            $stmt = $conn->prepare('DELETE FROM reviews WHERE id = ?');
            $stmt->bind_param('i', $id);
            $stmt->execute();
            $stmt->close();
            header('Location: manage_content.php?type=reviews&msg=deleted');
            exit();
        }

        if ($type !== 'reviews' && in_array($action, ['save', 'delete'], true)) {
            if ($action === 'delete' && $id > 0) {
                $stmt = $conn->prepare("DELETE FROM {$section['table']} WHERE id = ?");
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $stmt->close();
                header('Location: manage_content.php?type=' . $type . '&msg=deleted');
                exit();
            }

            if ($action === 'save') {
                $image = '';
                if ($id > 0) {
                    $imageStmt = $conn->prepare("SELECT image FROM {$section['table']} WHERE id = ?");
                    $imageStmt->bind_param('i', $id);
                    $imageStmt->execute();
                    $existingImage = $imageStmt->get_result()->fetch_assoc();
                    $imageStmt->close();
                    if (!$existingImage) {
                        throw new RuntimeException('Không tìm thấy nội dung cần chỉnh sửa.');
                    }
                    $image = $existingImage['image'] ?? '';
                }

                if ($type === 'events') {
                    $title = trim($_POST['title'] ?? '');
                    $description = trim($_POST['description'] ?? '');
                    $startAt = event_datetime_from_parts(
                        (string) ($_POST['start_date'] ?? ''),
                        (string) ($_POST['start_hour'] ?? ''),
                        (string) ($_POST['start_minute'] ?? '')
                    );
                    $endAt = event_datetime_from_parts(
                        (string) ($_POST['end_date'] ?? ''),
                        (string) ($_POST['end_hour'] ?? ''),
                        (string) ($_POST['end_minute'] ?? '')
                    );
                    if ($title === '') {
                        throw new RuntimeException('Vui lòng nhập tên sự kiện.');
                    }
                    if ($startAt !== null && $endAt !== null && strtotime($endAt) < strtotime($startAt)) {
                        throw new RuntimeException('Thời gian kết thúc không được trước thời gian bắt đầu.');
                    }

                    if ($id > 0) {
                        $stmt = $conn->prepare('UPDATE events SET title = ?, description = ?, image = ?, start_at = ?, end_at = ? WHERE id = ?');
                        $stmt->bind_param('sssssi', $title, $description, $image, $startAt, $endAt, $id);
                    } else {
                        $adminId = (int) $_SESSION['admin_id'];
                        $stmt = $conn->prepare('INSERT INTO events (title, description, image, start_at, end_at, admin_id) VALUES (?, ?, ?, ?, ?, ?)');
                        $stmt->bind_param('sssssi', $title, $description, $image, $startAt, $endAt, $adminId);
                    }
                } else {
                    $name = trim($_POST['name'] ?? '');
                    $description = trim($_POST['description'] ?? '');
                    if ($name === '') {
                        throw new RuntimeException('Vui lòng nhập tên hiện vật.');
                    }
                    $deteriorationStatus = trim($_POST['deterioration_status'] ?? '');
                    $deteriorationNote = trim($_POST['deterioration_note'] ?? '');
                    $allowedStatuses = ['normal', 'monitoring', 'damaged', 'restoring', 'danger'];
                    if (!in_array($deteriorationStatus, $allowedStatuses, true)) {
                        $deteriorationStatus = 'normal';
                    }
                }

                $uploadedImage = admin_upload_image('image_file', $section['folder']);
                if ($uploadedImage !== null) {
                    $image = $uploadedImage;
                }

                if ($type === 'artifacts') {
                    if ($id > 0) {
                        $stmt = $conn->prepare('UPDATE artifacts SET name = ?, description = ?, image = ?, deterioration_status = ?, deterioration_note = ? WHERE id = ?');
                        $stmt->bind_param('sssssi', $name, $description, $image, $deteriorationStatus, $deteriorationNote, $id);
                    } else {
                        $adminId = (int) $_SESSION['admin_id'];
                        $stmt = $conn->prepare('INSERT INTO artifacts (name, description, image, deterioration_status, deterioration_note, admin_id) VALUES (?, ?, ?, ?, ?, ?)');
                        $stmt->bind_param('sssssi', $name, $description, $image, $deteriorationStatus, $deteriorationNote, $adminId);
                    }
                }

                if (!$stmt->execute()) {
                    throw new RuntimeException('Không thể lưu dữ liệu: ' . $stmt->error);
                }
                $stmt->close();
                header('Location: manage_content.php?type=' . $type . '&msg=saved');
                exit();
            }
        }
    } catch (RuntimeException $exception) {
        $message = $exception->getMessage();
        $messageType = 'danger';
    }
}

if ($type !== 'reviews' && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId) {
        $stmt = $conn->prepare("SELECT * FROM {$section['table']} WHERE id = ?");
        $stmt->bind_param('i', $editId);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
        $stmt->close();
    }
}

if ($type === 'events' && isset($_GET['banner_edit'])) {
    $bannerEditId = filter_var($_GET['banner_edit'], FILTER_VALIDATE_INT);
    if ($bannerEditId && $bannerEditId > 0) {
        $stmt = $conn->prepare("SELECT id, content, url FROM media WHERE id = ? AND `table` = 'event_slides'");
        $stmt->bind_param('i', $bannerEditId);
        $stmt->execute();
        $bannerEdit = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$bannerEdit) {
            $message = 'Không tìm thấy banner sự kiện cần sửa.';
            $messageType = 'danger';
        }
    }
}

if (isset($_GET['msg'])) {
    if ($_GET['msg'] === 'saved') {
        $message = 'Đã lưu nội dung thành công.';
    } elseif ($_GET['msg'] === 'deleted') {
        $message = 'Đã xóa nội dung thành công.';
    } elseif ($_GET['msg'] === 'banner_added') {
        $message = 'Đã thêm banner sự kiện thành công.';
    } elseif ($_GET['msg'] === 'banner_saved') {
        $message = 'Đã cập nhật banner sự kiện thành công.';
    } elseif ($_GET['msg'] === 'banner_deleted') {
        $message = 'Đã xóa banner sự kiện.';
    } elseif ($_GET['msg'] === 'survey_saved') {
        $message = 'Đã lưu câu hỏi khảo sát.';
    } elseif ($_GET['msg'] === 'survey_deleted') {
        $message = 'Đã xóa câu hỏi khảo sát.';
    } elseif ($_GET['msg'] === 'reviews_seen') {
        $message = 'Đã đánh dấu các đánh giá mới là đã xem.';
    }
}

if ($type === 'reviews' && isset($_GET['survey_edit'])) {
    $surveyEditId = filter_var($_GET['survey_edit'], FILTER_VALIDATE_INT);
    if ($surveyEditId && $surveyEditId > 0) {
        $surveyEditStmt = $conn->prepare(
            'SELECT id, question, option_a, option_b, option_c, option_d, is_active, sort_order
             FROM survey_questions WHERE id = ?'
        );
        $surveyEditStmt->bind_param('i', $surveyEditId);
        $surveyEditStmt->execute();
        $surveyEdit = $surveyEditStmt->get_result()->fetch_assoc();
        $surveyEditStmt->close();
    }
}

if ($type === 'events') {
    $rows = $conn->query('SELECT id, title, description, image FROM events ORDER BY created_at DESC, id DESC');
    $eventBanners = $conn->query("SELECT id, content, url FROM media WHERE `table` = 'event_slides' ORDER BY id ASC");
} elseif ($type === 'artifacts') {
    $rows = $conn->query(
        'SELECT id, name, description, image, deterioration_status, deterioration_note
         FROM artifacts ORDER BY created_at DESC'
    );
    if ($edit) {
        $conditionReportQuery = $conn->prepare(
            'SELECT id, name, deterioration_status, deterioration_note
             FROM artifacts WHERE id = ?'
        );
        if (!$conditionReportQuery) {
            error_log('Could not prepare artifact condition report: ' . $conn->error);
            http_response_code(500);
            exit('Không thể tải báo cáo tình trạng hiện vật lúc này.');
        }
        $conditionReportQuery->bind_param('i', $edit['id']);
        if (!$conditionReportQuery->execute()) {
            error_log('Could not load artifact condition report: ' . $conditionReportQuery->error);
            $conditionReportQuery->close();
            http_response_code(500);
            exit('Không thể tải báo cáo tình trạng hiện vật lúc này.');
        }
        $conditionReportRows = $conditionReportQuery->get_result();
        $conditionReportQuery->close();
    } else {
        $conditionReportRows = $conn->query(
            'SELECT id, name, deterioration_status, deterioration_note
             FROM artifacts ORDER BY name ASC, id ASC'
        );
    }
    if (!$conditionReportRows) {
        error_log('Could not load artifact condition report: ' . $conn->error);
        http_response_code(500);
        exit('Không thể tải báo cáo tình trạng hiện vật lúc này.');
    }
} else {
    $rows = $conn->query(
        'SELECT r.id, r.content, r.rating, r.created_at, r.email, r.image
         FROM reviews r
         ORDER BY r.created_at DESC'
    );
    $surveyQuestions = $conn->query(
        'SELECT id, question, option_a, option_b, option_c, option_d, is_active, sort_order
         FROM survey_questions
         ORDER BY sort_order ASC, id ASC'
    );
    $unreadReviewCountResult = $conn->query(
        'SELECT COUNT(*) AS total FROM reviews WHERE admin_notification_seen = 0'
    );
    if (!$unreadReviewCountResult) {
        error_log('Could not count unread reviews: ' . $conn->error);
        http_response_code(500);
        exit('Không thể tải thông báo đánh giá mới lúc này.');
    }
    $unreadReviewCount = (int) $unreadReviewCountResult->fetch_assoc()['total'];
}

admin_page_start($section['title']);
?>
<style>
    .event-banner-manager { width: 100%; margin: 0 0 1.5rem; }
    .event-banner-manager .card-header { padding: .65rem 1rem; }
    .event-banner-manager .card-body { padding: 1rem; }
    .event-banner-form { padding: 0; }
    .artifact-condition-row > td {
        border-top: 3px solid #dc143c !important;
        border-bottom: 3px solid #dc143c !important;
    }
    .artifact-condition-row > td:first-child { border-left: 3px solid #dc143c !important; }
    .artifact-condition-row > td:last-child { border-right: 3px solid #dc143c !important; }
    .artifact-condition-print-report { display: none; }
    .artifact-qr-print-area {
        display: none;
        position: fixed;
        top: 0;
        left: -10000px;
        visibility: hidden;
    }
    .artifact-qr-print-card {
        width: min(100%, 960px);
        margin: 0 auto;
        padding: 1.5rem;
        border: 2px solid #C8961E;
        border-radius: 12px;
        background: #fff;
        text-align: center;
    }
    .artifact-qr-print-languages {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 10rem;
    }
    .artifact-qr-print-language {
        min-width: 0;
        padding: .75rem .5rem;
        border: 1px solid #dee2e6;
        border-radius: .5rem;
    }
    .artifact-qr-print-image {
        display: block;
        width: 180px;
        max-width: 100%;
        height: auto;
        margin: .75rem auto;
        image-rendering: pixelated;
    }
    @media print {
        @page { margin: 12mm; }
        body { min-height: 0 !important; background: #fff !important; }
        body * { visibility: hidden !important; }
        .artifact-condition-print-report,
        .artifact-condition-print-report *,
        .artifact-qr-print-area,
        .artifact-qr-print-area * { visibility: visible !important; }
        body.printing-artifact-qr > * { display: none !important; }
        body.printing-artifact-qr > #artifactQrPrintArea {
            display: block !important;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
        }
        .artifact-condition-print-report {
            display: block !important;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            color: #212529;
            background: #fff;
        }
        body.printing-artifact-qr .artifact-condition-print-report { display: none !important; }
        body.printing-artifact-qr .artifact-qr-print-area {
            display: block !important;
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            color: #212529;
            background: #fff;
        }
        body.printing-artifact-qr .artifact-qr-print-card { break-inside: avoid; }
        .artifact-condition-print-report tr { break-inside: avoid; }
    }
    .event-banner-item { display: flex; align-items: center; gap: .85rem; padding: .65rem; }
    .event-banner-item img,
    .event-banner-item .banner-placeholder { flex: 0 0 112px; width: 112px; height: 70px; object-fit: cover; border-radius: .375rem; }
    .event-banner-item .banner-placeholder { display: grid; place-items: center; background: #f8f9fa; color: #6c757d; }
    .event-banner-item .banner-details { min-width: 0; flex: 1; }
    @media (max-width: 576px) {
        .event-banner-item { align-items: flex-start; gap: .6rem; }
        .event-banner-item img,
        .event-banner-item .banner-placeholder { flex-basis: 82px; width: 82px; height: 60px; }
    }
    .review-list-card { width: 100%; max-width: 1280px; margin: 0 auto; }
    .review-table { table-layout: fixed; }
    .review-table th,
    .review-table td { vertical-align: middle; }
    .review-table th:nth-child(1),
    .review-table td:nth-child(1) { width: 55px; text-align: center; }
    .review-table th:nth-child(2),
    .review-table td:nth-child(2) { width: 260px; overflow-wrap: anywhere; }
    .review-table th:nth-child(3),
    .review-table td:nth-child(3) { width: 42%; }
    .review-table th:nth-child(4),
    .review-table td:nth-child(4) { width: 140px; text-align: center; }
    .review-table th:nth-child(5),
    .review-table td:nth-child(5) { width: 90px; text-align: center; white-space: nowrap; }
    .review-table th:nth-child(6),
    .review-table td:nth-child(6) { width: 110px; white-space: nowrap; }
    .review-table th:nth-child(7),
    .review-table td:nth-child(7) { width: 70px; text-align: center; }
    .review-content {
        max-height: 150px;
        overflow-y: auto;
        white-space: normal;
        overflow-wrap: anywhere;
        line-height: 1.45;
    }
    .review-image {
        width: 84px;
        height: 84px;
        object-fit: cover;
    }
    @media (max-width: 991.98px) {
        .review-table th:nth-child(2),
        .review-table td:nth-child(2) { width: 220px; }
        .review-table th:nth-child(3),
        .review-table td:nth-child(3) { width: 32%; }
    }
    @media (max-width: 767.98px) {
        .review-table { display: block; }
        .review-table thead { display: none; }
        .review-table tbody,
        .review-table tr,
        .review-table td { display: block; width: 100% !important; }
        .review-table tbody { padding: 10px; }
        .review-table tr {
            margin-bottom: 12px;
            border: 1px solid #e6e2d8;
            border-radius: 10px;
            background: #fff;
            padding: 8px 10px;
        }
        .review-table td {
            border: 0;
            text-align: left !important;
            padding: 7px 4px;
        }
        .review-table td::before {
            content: attr(data-label);
            display: inline-block;
            min-width: 72px;
            font-weight: 700;
            color: #6c757d;
        }
        .review-content { max-height: none; }
    }
</style>
<main class="container-fluid admin-main py-4">
    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= $messageType ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <?php if ($type === 'reviews'): ?>
    <?php if ($unreadReviewCount > 0): ?>
        <section class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-3" role="status" aria-live="polite">
            <span><i class="fas fa-bell me-1"></i>Có <?= $unreadReviewCount ?> đánh giá mới chưa xem.</span>
            <form method="post" class="ms-auto">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="mark_reviews_seen">
                <button class="btn btn-sm btn-outline-primary" type="submit">
                    <i class="fas fa-check me-1"></i>Đã xem
                </button>
            </form>
        </section>
    <?php endif; ?>
    <section class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white fw-bold">
            <i class="fas fa-list-check text-warning me-2"></i><span data-machine-translate>Quản lý câu hỏi khảo sát</span>
        </div>
        <div class="card-body">
            <form method="post" class="row g-3 mb-4">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="survey_save">
                <input type="hidden" name="question_id" value="<?= (int) ($surveyEdit['id'] ?? 0) ?>">
                <div class="col-12">
                    <p class="form-text text-info mb-0" data-machine-translate data-admin-localized-content-notice hidden>
                        Câu hỏi và đáp án được dịch để xem. Chuyển về Tiếng Việt để chỉnh sửa và lưu nội dung gốc.
                    </p>
                </div>

                <div class="col-12">
                    <label class="form-label fw-semibold" for="survey-question">Câu hỏi khảo sát</label>
                    <input class="form-control" id="survey-question" name="question" maxlength="500" required
                           data-admin-localized-content data-machine-translate-attribute="value"
                           value="<?= htmlspecialchars($surveyEdit['question'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Ví dụ: Bạn đánh giá không gian trưng bày thế nào?">
                </div>
                <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $letter => $optionName): ?>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold" for="survey-option-<?= strtolower($letter) ?>">Đáp án <?= $letter ?></label>
                        <input class="form-control" id="survey-option-<?= strtolower($letter) ?>" name="<?= $optionName ?>" maxlength="200" required
                               data-admin-localized-content data-machine-translate-attribute="value"
                               value="<?= htmlspecialchars($surveyEdit[$optionName] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                    </div>
                <?php endforeach; ?>
                <div class="col-md-4">
                    <label class="form-label" for="survey-sort-order">Thứ tự hiển thị</label>
                    <input class="form-control" id="survey-sort-order" type="number" name="sort_order" min="0"
                           value="<?= (int) ($surveyEdit['sort_order'] ?? 0) ?>">
                </div>
                <div class="col-md-8 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="survey-active" name="is_active"
                               <?= ($surveyEdit['is_active'] ?? 1) ? 'checked' : '' ?>>
                        <label class="form-check-label" for="survey-active">Cho phép hiển thị câu hỏi này</label>
                    </div>
                </div>
                <div class="col-12 d-flex gap-2">
                    <button class="btn btn-warning text-white" type="submit">
                        <i class="fas fa-save me-1"></i><?= $surveyEdit ? 'Lưu câu hỏi' : 'Thêm câu hỏi' ?>
                    </button>
                    <?php if ($surveyEdit): ?>
                        <a class="btn btn-outline-secondary" href="manage_content.php?type=reviews">Hủy sửa</a>
                    <?php endif; ?>
                </div>
            </form>

            <?php if ($surveyQuestions && $surveyQuestions->num_rows > 0): ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Thứ tự</th>
                                <th>Câu hỏi</th>
                                <th>4 đáp án</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php while ($surveyQuestion = $surveyQuestions->fetch_assoc()):
                            $options = [
                                'A' => $surveyQuestion['option_a'],
                                'B' => $surveyQuestion['option_b'],
                                'C' => $surveyQuestion['option_c'],
                                'D' => $surveyQuestion['option_d'],
                            ];
                        ?>
                            <tr>
                                <td><?= (int) $surveyQuestion['sort_order'] ?></td>
                                <td class="fw-semibold" data-machine-translate><?= htmlspecialchars($surveyQuestion['question'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="small">
                                    <?php foreach ($options as $letter => $optionText): ?>
                                        <div><strong><?= $letter ?>.</strong> <span data-machine-translate><?= htmlspecialchars($optionText, ENT_QUOTES, 'UTF-8') ?></span></div>
                                    <?php endforeach; ?>
                                </td>
                                <td>
                                    <?php if ((int) $surveyQuestion['is_active'] === 1): ?>
                                        <span class="badge bg-success">Đang hiển thị</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary">Đã tắt</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary"
                                       href="manage_content.php?type=reviews&survey_edit=<?= (int) $surveyQuestion['id'] ?>">
                                        Sửa
                                    </a>
                                    <form class="d-inline" method="post"
                                          data-confirm-message="Bạn có chắc muốn xóa câu hỏi khảo sát này?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="survey_delete">
                                        <input type="hidden" name="question_id" value="<?= (int) $surveyQuestion['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                        </tbody>
                    </table>
                </div>
            <?php else: ?>
                <div class="text-center text-muted py-3">Chưa có câu hỏi khảo sát nào.</div>
            <?php endif; ?>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($type === 'events'): ?>
    <section id="event-banners" class="card border-0 shadow-sm mb-4 event-banner-manager">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
            <span class="fw-bold"><i class="fas fa-images text-warning me-2"></i><span data-machine-translate>Quản lý banner sự kiện</span></span>
            <span class="badge text-bg-warning"><?= (int) $eventBanners->num_rows ?> banner</span>
        </div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12">
                    <form method="post" enctype="multipart/form-data" class="event-banner-form">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="banner_save">
                        <input type="hidden" name="id" value="<?= (int) ($bannerEdit['id'] ?? 0) ?>">
                        <div class="row g-2 align-items-end">
                        <div class="col-md-4">
                            <label class="form-label" for="event-banner-content" data-machine-translate>Tiêu đề / nội dung</label>
                            <input class="form-control" id="event-banner-content" name="content" maxlength="255"
                                data-admin-localized-content data-machine-translate-attribute="value"
                                value="<?= htmlspecialchars($bannerEdit['content'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label" for="event-banner-file"><span data-machine-translate>Chọn tệp ảnh</span> <?= $bannerEdit ? '' : '<span class="text-danger">*</span>' ?></label>
                            <input class="form-control" type="file" id="event-banner-file" name="banner_file"
                                accept="image/jpeg,image/png,image/gif,image/webp" <?= $bannerEdit ? '' : 'required' ?>>
                            <?php if ($bannerEdit): ?>
                                <div class="form-text" data-machine-translate>Để trống nếu muốn giữ ảnh hiện tại.</div>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-3 d-flex flex-wrap gap-2">
                            <button class="btn btn-warning text-white" type="submit"><i class="fas fa-save me-1"></i><?= $bannerEdit ? 'Lưu' : 'Thêm banner' ?></button>
                            <?php if ($bannerEdit): ?><a class="btn btn-outline-secondary" href="manage_content.php?type=events">Hủy</a><?php endif; ?>
                        </div>
                        </div>
                        <div class="form-text mt-2" data-machine-translate>JPG, PNG, GIF hoặc WEBP; dung lượng tối đa 5 MB.</div>
                    </form>
                </div>
                <div class="col-12">
                    <?php if ($eventBanners->num_rows > 0): ?>
                    <div class="row g-2">
                        <?php while ($banner = $eventBanners->fetch_assoc()): $preview = event_banner_preview_src($banner['url']); ?>
                        <div class="col-12">
                            <article class="border rounded event-banner-item">
                                <?php if ($preview !== ''): ?>
                                    <img src="<?= htmlspecialchars($preview, ENT_QUOTES, 'UTF-8') ?>" alt=""
                                        >
                                <?php else: ?>
                                    <div class="banner-placeholder">
                                        <i class="fas fa-image"></i>
                                    </div>
                                <?php endif; ?>
                                <div class="banner-details">
                                    <h3 class="small fw-bold mb-1 text-truncate" data-machine-translate><?= htmlspecialchars($banner['content'] ?: 'Banner chưa có tiêu đề', ENT_QUOTES, 'UTF-8') ?></h3>
                                    <div class="small text-muted text-truncate" data-no-translate><?= htmlspecialchars($banner['url'], ENT_QUOTES, 'UTF-8') ?></div>
                                </div>
                                <div class="d-flex gap-1">
                                    <a class="btn btn-sm btn-outline-primary" href="manage_content.php?type=events&banner_edit=<?= (int) $banner['id'] ?>">Sửa</a>
                                    <form method="post" data-confirm-message="Bạn có chắc muốn xóa banner này?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="banner_delete">
                                        <input type="hidden" name="id" value="<?= (int) $banner['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                    </form>
                                </div>
                            </article>
                        </div>
                        <?php endwhile; ?>
                    </div>
                    <?php else: ?>
                        <div class="h-100 d-flex flex-column justify-content-center align-items-center text-center text-muted p-4 border rounded">
                            <i class="fas fa-images fa-2x text-warning mb-3"></i>
                            <p class="mb-0" data-machine-translate>Chưa có banner sự kiện. Thêm banner bằng biểu mẫu bên cạnh.</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <?php if ($type !== 'reviews'): ?>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 fw-bold">
            <span><?= $edit ? 'Chỉnh sửa' : ($type === 'events' ? 'Thêm sự kiện mới' : 'Thêm hiện vật mới') ?></span>
            <?php if ($type === 'events'): ?>
            <a class="btn btn-sm btn-danger" href="slides.php?section=event_video">
                <i class="fas fa-video me-1"></i>Chỉnh sửa video sự kiện
            </a>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <form method="post" enctype="multipart/form-data" class="row g-3">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="save">
                <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                <div class="col-12">
                    <p class="form-text text-info mb-0" data-machine-translate data-admin-localized-content-notice hidden>
                        Tên và mô tả được dịch để xem. Chuyển về Tiếng Việt để chỉnh sửa và lưu nội dung gốc.
                    </p>
                </div>

                <?php if ($type === 'events'): ?>
                <div class="col-md-6">
                    <label class="form-label">Tên sự kiện</label>
                    <input class="form-control" name="title" maxlength="200" required
                           data-admin-localized-content data-machine-translate-attribute="value"
                           value="<?= htmlspecialchars($edit['title'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Ngày giờ bắt đầu</label>
                    <?php $startTimestamp = !empty($edit['start_at']) ? strtotime($edit['start_at']) : false; ?>
                    <input class="form-control" type="date" name="start_date"
                           value="<?= $startTimestamp ? date('Y-m-d', $startTimestamp) : '' ?>">
                    <div class="input-group input-group-sm mt-2">
                        <select class="form-select" name="start_hour" aria-label="Giờ bắt đầu">
                            <option value="">Giờ</option>
                            <?php for ($hour = 0; $hour <= 23; $hour++): $hourValue = sprintf('%02d', $hour); ?>
                                <option value="<?= $hourValue ?>" <?= $startTimestamp && date('H', $startTimestamp) === $hourValue ? 'selected' : '' ?>><?= $hourValue ?></option>
                            <?php endfor; ?>
                        </select>
                        <select class="form-select" name="start_minute" aria-label="Phút bắt đầu">
                            <option value="">Phút</option>
                            <?php for ($minute = 0; $minute < 60; $minute++): $minuteValue = sprintf('%02d', $minute); ?>
                                <option value="<?= $minuteValue ?>" <?= $startTimestamp && date('i', $startTimestamp) === $minuteValue ? 'selected' : '' ?>><?= $minuteValue ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Ngày giờ kết thúc</label>
                    <?php $endTimestamp = !empty($edit['end_at']) ? strtotime($edit['end_at']) : false; ?>
                    <input class="form-control" type="date" name="end_date"
                           value="<?= $endTimestamp ? date('Y-m-d', $endTimestamp) : '' ?>">
                    <div class="input-group input-group-sm mt-2">
                        <select class="form-select" name="end_hour" aria-label="Giờ kết thúc">
                            <option value="">Giờ</option>
                            <?php for ($hour = 0; $hour <= 23; $hour++): $hourValue = sprintf('%02d', $hour); ?>
                                <option value="<?= $hourValue ?>" <?= $endTimestamp && date('H', $endTimestamp) === $hourValue ? 'selected' : '' ?>><?= $hourValue ?></option>
                            <?php endfor; ?>
                        </select>
                        <select class="form-select" name="end_minute" aria-label="Phút kết thúc">
                            <option value="">Phút</option>
                            <?php for ($minute = 0; $minute < 60; $minute++): $minuteValue = sprintf('%02d', $minute); ?>
                                <option value="<?= $minuteValue ?>" <?= $endTimestamp && date('i', $endTimestamp) === $minuteValue ? 'selected' : '' ?>><?= $minuteValue ?></option>
                            <?php endfor; ?>
                        </select>
                    </div>
                </div>
                <?php else: ?>
                <div class="col-md-6">
                    <label class="form-label">Tên hiện vật</label>
                    <input class="form-control" name="name" maxlength="200" required
                           data-admin-localized-content data-machine-translate-attribute="value"
                           value="<?= htmlspecialchars($edit['name'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tình trạng hiện vật</label>
                    <select class="form-select" name="deterioration_status">
                        <?php foreach ($conditionStatusLabels as $statusValue => $statusLabel): ?>
                            <option value="<?= $statusValue ?>" <?= (($edit['deterioration_status'] ?? 'normal') === $statusValue) ? 'selected' : '' ?>>
                                <?= $statusLabel ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Ghi chú tình trạng</label>
                    <input class="form-control" name="deterioration_note" maxlength="500"
                           data-admin-localized-content data-machine-translate-attribute="value"
                           value="<?= htmlspecialchars($edit['deterioration_note'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                           placeholder="Ví dụ: cần bảo quản tránh độ ẩm">
                </div>
                <?php endif; ?>

                <div class="col-12">
                    <label class="form-label">Mô tả</label>
                    <textarea class="form-control" name="description" rows="4"
                              data-admin-localized-content data-machine-translate><?= htmlspecialchars($edit['description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                </div>
                <div class="col-md-8">
                    <label class="form-label"><span data-machine-translate>Ảnh</span> <span data-machine-translate><?= $edit ? '(để trống nếu giữ ảnh hiện tại)' : '(không bắt buộc)' ?></span></label>
                    <input class="form-control" type="file" name="image_file" accept="image/jpeg,image/png,image/gif,image/webp">
                    <div class="form-text" data-machine-translate>JPG, PNG, GIF hoặc WEBP, tối đa 5 MB.</div>
                    <div id="crop-preview-wrap" class="mt-3 d-none">
                        <canvas id="image-crop-preview" class="border rounded w-100" style="max-height:280px;object-fit:contain"></canvas>
                        <button id="apply-image-crop" type="button" class="btn btn-sm btn-warning text-white mt-2">
                            <span data-machine-translate>Cắt ảnh theo khung 16:10</span>
                        </button>
                    </div>
                    <?php if (!empty($edit['image'])): ?>
                        <div class="small text-muted mt-1"><span data-machine-translate>Ảnh hiện tại:</span> <span data-no-translate><?= htmlspecialchars($edit['image'], ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                </div>
                <div class="col-12">
                    <button class="btn btn-warning text-white" type="submit">
                        <i class="fas fa-save me-1"></i><?= $edit ? 'Lưu thay đổi' : 'Thêm mới' ?>
                    </button>
                    <?php if ($type === 'artifacts' && $edit): ?>
                        <button class="btn btn-outline-secondary" type="button" onclick="window.print()">
                            <i class="fas fa-print me-1"></i>In tình trạng hiện vật này
                        </button>
                        <div class="form-text">Lưu thay đổi trước khi in để báo cáo có thông tin mới nhất.</div>
                    <?php endif; ?>
                    <?php if ($edit): ?><a class="btn btn-outline-secondary" href="manage_content.php?type=<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>">Hủy</a><?php endif; ?>
                </div>
            </form>
        </div>
    </div>
    <?php else: ?>
    <p class="text-muted">Chọn xóa để gỡ một đánh giá khỏi website. Thao tác này không thể hoàn tác.</p>
    <?php endif; ?>

    <div class="card border-0 shadow-sm <?= $type === 'reviews' ? 'review-list-card' : '' ?>">
        <?php if ($type === 'artifacts'): ?>
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <span class="fw-bold"><i class="fas fa-clipboard-check text-warning me-2"></i>Danh sách hiện vật</span>
                <button class="btn btn-sm btn-outline-secondary" type="button" onclick="window.print()">
                    <i class="fas fa-print me-1"></i>In tình trạng hiện vật
                </button>
            </div>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0 <?= $type === 'reviews' ? 'review-table' : '' ?>">
                <thead class="table-light">
                    <tr>
                        <th>ID</th>
                        <?php if ($type === 'reviews'): ?>
                            <th>Email</th><th>Câu hỏi khảo sát / nội dung</th><th>Hình ảnh</th><th>Số sao</th><th>Ngày gửi</th><th></th>
                        <?php else: ?>
                            <th>Ảnh</th><th>Mô tả</th><th>Thao tác</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php while ($row = $rows->fetch_assoc()):
                    $artifactNeedsAttention = $type === 'artifacts'
                        && (($row['deterioration_status'] ?? 'normal') !== 'normal'
                            || trim((string) ($row['deterioration_note'] ?? '')) !== '');
                ?>
                    <tr class="<?= $artifactNeedsAttention ? 'artifact-condition-row' : '' ?>">
                        <?php if ($type === 'reviews'): ?>
                            <td data-label="ID"><?= (int) $row['id'] ?></td>
                            <td data-label="Email"><?= htmlspecialchars($row['email'] ?? '', ENT_QUOTES, 'UTF-8') ?: '<span class="text-muted">Không có email</span>' ?></td>
                            <td data-label="Câu hỏi / nội dung">
                                <div class="review-content">
                                    <?php
                                    $answersStmt = $conn->prepare(
                                        'SELECT q.question, q.option_a, q.option_b, q.option_c, q.option_d, a.selected_option
                                         FROM survey_answers a
                                         JOIN survey_questions q ON q.id = a.question_id
                                         WHERE a.review_id = ?
                                         ORDER BY q.sort_order ASC, q.id ASC'
                                    );
                                    $answersStmt->bind_param('i', $row['id']);
                                    $answersStmt->execute();
                                    $answerRows = $answersStmt->get_result();
                                    ?>
                                    <?php if ($answerRows->num_rows > 0): ?>
                                        <?php while ($answer = $answerRows->fetch_assoc()):
                                            $optionKey = 'option_' . strtolower($answer['selected_option']);
                                        ?>
                                            <div class="mb-2">
                                                <div class="fw-semibold" data-machine-translate><?= htmlspecialchars($answer['question'], ENT_QUOTES, 'UTF-8') ?></div>
                                                <div class="small text-muted">
                                                    <span data-machine-translate><?= htmlspecialchars($answer['selected_option'] . '. ' . $answer[$optionKey], ENT_QUOTES, 'UTF-8') ?></span>
                                                </div>
                                            </div>
                                        <?php endwhile; ?>
                                    <?php endif; ?>
                                    <?php $answersStmt->close(); ?>
                                    <?php if (trim((string) ($row['content'] ?? '')) !== ''): ?>
                                        <div class="<?= $answerRows->num_rows > 0 ? 'border-top pt-2 mt-2' : '' ?>">
                                            <?php if ($answerRows->num_rows > 0): ?>
                                                <div class="fw-semibold small">Ý kiến thêm</div>
                                            <?php endif; ?>
                                            <?= nl2br(htmlspecialchars($row['content'], ENT_QUOTES, 'UTF-8')) ?>
                                        </div>
                                    <?php elseif ($answerRows->num_rows > 0): ?>
                                        <div class="border-top pt-2 mt-2 text-muted small">Không có ý kiến thêm.</div>
                                    <?php else: ?>
                                        <span class="text-muted">Chưa có nội dung.</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td data-label="Hình ảnh">
                                <?php if (!empty($row['image'])): ?>
                                    <img class="rounded review-image" src="../uploads/reviews/<?= htmlspecialchars($row['image'], ENT_QUOTES, 'UTF-8') ?>"
                                         alt="Ảnh đánh giá">
                                <?php else: ?>
                                    <span class="text-muted small">Không có</span>
                                <?php endif; ?>
                            </td>
                            <td data-label="Số sao" class="text-warning"><?= str_repeat('★', (int) $row['rating']) ?></td>
                            <td data-label="Ngày gửi">
                                <?= htmlspecialchars(date('d/m/Y', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8') ?><br>
                                <?= htmlspecialchars(date('H:i', strtotime($row['created_at'])), ENT_QUOTES, 'UTF-8') ?>
                            </td>
                            <td data-label="">
                                <form method="post" data-confirm-message="Bạn có chắc muốn xóa đánh giá này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                </form>
                            </td>
                        <?php else: ?>
                            <?php $rowImage = admin_image_src($row['image'] ?? null, $section['folder']); ?>
                            <td><?= (int) $row['id'] ?></td>
                            <td><?php if ($rowImage !== null): ?><img src="<?= htmlspecialchars($rowImage, ENT_QUOTES, 'UTF-8') ?>" alt=""><?php else: ?><span class="text-muted">Chưa có ảnh</span><?php endif; ?></td>
                            <td style="min-width:220px">
                                <div class="fw-semibold" data-machine-translate><?= htmlspecialchars($row[$type === 'events' ? 'title' : 'name'], ENT_QUOTES, 'UTF-8') ?></div>
                                <div data-machine-translate><?= htmlspecialchars(mb_substr($row['description'] ?? '', 0, 140), ENT_QUOTES, 'UTF-8') ?></div>
                            </td>
                            <td class="text-nowrap">
                                <a class="btn btn-sm btn-outline-primary" href="manage_content.php?type=<?= htmlspecialchars($type, ENT_QUOTES, 'UTF-8') ?>&edit=<?= (int) $row['id'] ?>">Sửa</a>
                                <?php if ($type === 'artifacts'): ?>
                                    <button class="btn btn-sm btn-outline-success" type="button"
                                            data-artifact-qr-print
                                            data-artifact-id="<?= (int) $row['id'] ?>"
                                            data-artifact-name="<?= htmlspecialchars($row['name'], ENT_QUOTES, 'UTF-8') ?>">
                                        <i class="fas fa-qrcode me-1"></i>In QR
                                    </button>
                                <?php endif; ?>
                                <form class="d-inline" method="post" data-confirm-message="Bạn có chắc muốn xóa mục này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $row['id'] ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit">Xóa</button>
                                </form>
                            </td>
                        <?php endif; ?>
                    </tr>
                <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
    <?php if ($type === 'artifacts'): ?>
        <section class="artifact-condition-print-report" aria-label="Báo cáo tình trạng hiện vật">
            <h1 class="h3 fw-bold">BÁO CÁO TÌNH TRẠNG HIỆN VẬT</h1>
            <p>Ngày in: <?= htmlspecialchars(date('d/m/Y H:i'), ENT_QUOTES, 'UTF-8') ?></p>
            <table class="table table-bordered table-sm">
                <thead>
                    <tr>
                        <th>Mã</th>
                        <th>Tên hiện vật</th>
                        <th>Tình trạng</th>
                        <th>Ghi chú tình trạng</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while ($conditionReport = $conditionReportRows->fetch_assoc()): ?>
                        <?php
                        $conditionStatus = $conditionReport['deterioration_status'] ?? 'normal';
                        $conditionLabel = $conditionStatusLabels[$conditionStatus] ?? 'Chưa xác định';
                        $conditionNote = trim((string) ($conditionReport['deterioration_note'] ?? ''));
                        ?>
                        <tr>
                            <td><?= (int) $conditionReport['id'] ?></td>
                            <td><?= htmlspecialchars($conditionReport['name'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($conditionLabel, ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($conditionNote !== '' ? $conditionNote : 'Không có ghi chú', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </section>
    <?php endif; ?>
</main>
<section class="artifact-qr-print-area" id="artifactQrPrintArea" aria-hidden="true">
    <article class="artifact-qr-print-card">
        <h1 class="h4 fw-bold" id="artifactQrPrintName"></h1>
        <div class="artifact-qr-print-languages">
            <div class="artifact-qr-print-language">
                <strong>Tiếng Việt</strong>
                <img class="artifact-qr-print-image" data-qr-language="vi" alt="Mã QR tiếng Việt">
            </div>
            <div class="artifact-qr-print-language">
                <strong>English</strong>
                <img class="artifact-qr-print-image" data-qr-language="en" alt="English QR code">
            </div>
            <div class="artifact-qr-print-language">
                <strong>ភាសាខ្មែរ</strong>
                <img class="artifact-qr-print-image" data-qr-language="km" alt="កូដ QR ភាសាខ្មែរ">
            </div>
        </div>
    </article>
</section>
<script>
const cropInput = document.querySelector('input[name="image_file"]');
const cropWrap = document.getElementById('crop-preview-wrap');
const cropCanvas = document.getElementById('image-crop-preview');
const applyCropButton = document.getElementById('apply-image-crop');
let cropObjectUrl = '';
let cropImage = null;

if (cropInput && cropCanvas && cropWrap && applyCropButton) {
    cropInput.addEventListener('change', () => {
        const file = cropInput.files && cropInput.files[0];
        if (!file || !file.type.startsWith('image/')) {
            cropWrap.classList.add('d-none');
            return;
        }
        if (cropObjectUrl) URL.revokeObjectURL(cropObjectUrl);
        cropObjectUrl = URL.createObjectURL(file);
        cropImage = new Image();
        cropImage.addEventListener('load', () => {
            const targetWidth = cropCanvas.clientWidth || 640;
            const targetHeight = Math.round(targetWidth * 10 / 16);
            cropCanvas.width = targetWidth;
            cropCanvas.height = targetHeight;
            const sourceRatio = cropImage.width / cropImage.height;
            const targetRatio = 16 / 10;
            let sx = 0;
            let sy = 0;
            let sw = cropImage.width;
            let sh = cropImage.height;
            if (sourceRatio > targetRatio) {
                sw = cropImage.height * targetRatio;
                sx = (cropImage.width - sw) / 2;
            } else {
                sh = cropImage.width / targetRatio;
                sy = (cropImage.height - sh) / 2;
            }
            cropCanvas.getContext('2d').drawImage(cropImage, sx, sy, sw, sh, 0, 0, targetWidth, targetHeight);
            cropWrap.classList.remove('d-none');
        });
        cropImage.src = cropObjectUrl;
    });

    applyCropButton.addEventListener('click', () => {
        if (!cropCanvas || cropCanvas.width === 0) return;
        cropCanvas.toBlob((blob) => {
            if (!blob) return;
            const croppedFile = new File([blob], 'cropped-banner.jpg', { type: 'image/jpeg' });
            const transfer = new DataTransfer();
            transfer.items.add(croppedFile);
            cropInput.files = transfer.files;
            applyCropButton.textContent = 'Đã cắt ảnh';
            applyCropButton.classList.remove('btn-warning');
            applyCropButton.classList.add('btn-success');
        }, 'image/jpeg', 0.92);
    });
}

document.querySelectorAll('[data-artifact-qr-print]').forEach(button => {
    button.addEventListener('click', async () => {
        if (button.disabled) return;
        button.disabled = true;

        const printArea = document.getElementById('artifactQrPrintArea');
        const printName = document.getElementById('artifactQrPrintName');
        const printImages = Array.from(printArea.querySelectorAll('[data-qr-language]'));
        printName.textContent = button.dataset.artifactName || '';
        printArea.style.display = 'block';

        try {
            const imageLoads = printImages.map(printImage => {
                const artifactUrl = new URL('../artifact_detail.php', window.location.href);
                artifactUrl.searchParams.set('id', button.dataset.artifactId);
                artifactUrl.searchParams.set('lang', printImage.dataset.qrLanguage);

                const qrServiceUrl = new URL('https://api.qrserver.com/v1/create-qr-code/');
                qrServiceUrl.searchParams.set('size', '240x240');
                qrServiceUrl.searchParams.set('format', 'png');
                qrServiceUrl.searchParams.set('data', artifactUrl.toString());

                const imageReady = new Promise((resolve, reject) => {
                    printImage.addEventListener('load', resolve, { once: true });
                    printImage.addEventListener('error', () => reject(new Error('QR image could not be loaded.')), { once: true });
                });
                printImage.src = qrServiceUrl.toString();
                return imageReady;
            });
            await Promise.all(imageLoads);

            document.body.classList.add('printing-artifact-qr');
            window.print();
        } catch (error) {
            console.error('Could not prepare artifact QR for printing:', error);
            window.alert('Không thể tải mã QR để in. Vui lòng kiểm tra kết nối mạng và thử lại.');
        } finally {
            document.body.classList.remove('printing-artifact-qr');
            printArea.style.display = 'none';
            printImages.forEach(printImage => printImage.removeAttribute('src'));
            button.disabled = false;
        }
    });
});
</script>
<?php admin_page_end(); ?>
