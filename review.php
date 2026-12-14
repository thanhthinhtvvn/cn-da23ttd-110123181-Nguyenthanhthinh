<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$page_title = 'Đánh giá - Bảo Tàng Văn Hóa Dân Tộc Khmer';

$success = $error = '';
$email = $content = '';
$guestName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $emailValue = $_POST['email'] ?? '';
    $email = is_string($emailValue) ? trim($emailValue) : '';
    $guestName = is_string($_POST['guest_name'] ?? null) ? trim($_POST['guest_name']) : '';
    $rating = (int)($_POST['rating'] ?? 0);
    $contentValue = $_POST['content'] ?? '';
    $content = is_string($contentValue) ? trim($contentValue) : '';
    $surveyAnswers = is_array($_POST['survey_answer'] ?? null) ? $_POST['survey_answer'] : [];

    if (preg_match('/^.{0,100}$/us', $guestName) !== 1) {
        $error = 'Tên hiển thị tối đa 100 ký tự.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Vui lòng nhập email hợp lệ để gửi đánh giá.';
    } elseif ($rating < 1 || $rating > 5) {
        $error = 'Vui lòng chọn số sao đánh giá.';
    } else {
        $questionsResult = $conn->query(
            'SELECT id FROM survey_questions WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        );
        if (!$questionsResult) {
            error_log('Could not load active review survey questions: ' . $conn->error);
            $error = 'Không thể tải khảo sát lúc này.';
        } else {
            $requiredQuestionIds = [];
            while ($question = $questionsResult->fetch_assoc()) {
                $requiredQuestionIds[] = (int) $question['id'];
            }
            foreach ($requiredQuestionIds as $questionId) {
                $selected = strtoupper(trim((string) ($surveyAnswers[$questionId] ?? '')));
                if (!in_array($selected, ['A', 'B', 'C', 'D'], true)) {
                    $error = 'Vui lòng hoàn thành đầy đủ khảo sát.';
                    break;
                }
            }
        }
    }

    if ($error === '') {
        $imageName = null;
        if (isset($_FILES['review_image']) && $_FILES['review_image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upload = $_FILES['review_image'];
            $allowed = [
                'image/jpeg' => 'jpg',
                'image/png' => 'png',
                'image/gif' => 'gif',
                'image/webp' => 'webp',
            ];
            if ($upload['error'] !== UPLOAD_ERR_OK || $upload['size'] > 5 * 1024 * 1024) {
                $error = 'Ảnh không hợp lệ hoặc lớn hơn 5 MB.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($upload['tmp_name']);
                if (!isset($allowed[$mime])) {
                    $error = 'Chỉ chấp nhận ảnh JPG, PNG, GIF hoặc WEBP.';
                } else {
                    $directory = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'reviews';
                    if (!is_dir($directory)) {
                        mkdir($directory, 0755, true);
                    }
                    $imageName = bin2hex(random_bytes(16)) . '.' . $allowed[$mime];
                    if (!move_uploaded_file($upload['tmp_name'], $directory . DIRECTORY_SEPARATOR . $imageName)) {
                        $imageName = null;
                        $error = 'Không thể lưu ảnh đánh giá.';
                    }
                }
            }
        }

        if ($error === '') {
            $stmt = $conn->prepare(
                'INSERT INTO reviews
                 (guest_name, email, content, rating, image, admin_notification_seen)
                 VALUES (?, ?, ?, ?, ?, 0)'
            );
            if (!$stmt) {
                error_log('Could not prepare review insert: ' . $conn->error);
                $error = 'Không thể lưu đánh giá. Vui lòng thử lại.';
            } else {
                $stmt->bind_param(
                    'sssis',
                    $guestName,
                    $email,
                    $content,
                    $rating,
                    $imageName
                );
                if ($stmt->execute()) {
                    $reviewId = $stmt->insert_id;
                    $answerStmt = $conn->prepare(
                        'INSERT INTO survey_answers (review_id, question_id, selected_option) VALUES (?, ?, ?)'
                    );
                    if (!$answerStmt) {
                        error_log('Could not prepare review survey answers: ' . $conn->error);
                    } else {
                        foreach ($surveyAnswers as $questionId => $selectedOption) {
                            $questionId = (int) $questionId;
                            $selectedOption = strtoupper(trim((string) $selectedOption));
                            if ($questionId > 0 && in_array($selectedOption, ['A', 'B', 'C', 'D'], true)) {
                                $answerStmt->bind_param('iis', $reviewId, $questionId, $selectedOption);
                                if (!$answerStmt->execute()) {
                                    error_log('Could not save review survey answer: ' . $answerStmt->error);
                                }
                            }
                        }
                        $answerStmt->close();
                    }
                    $success = 'Cảm ơn bạn đã gửi đánh giá!';
                } else {
                    error_log('Could not save review: ' . $stmt->error);
                    $error = 'Không thể lưu đánh giá. Vui lòng thử lại.';
                }
                $stmt->close();
            }
        }
    }
}

$surveyQuestions = [];
$surveyQueryError = false;
$surveyResult = $conn->query(
    'SELECT id, question, option_a, option_b, option_c, option_d
     FROM survey_questions
     WHERE is_active = 1
     ORDER BY sort_order ASC, id ASC'
);
if ($surveyResult) {
    while ($surveyQuestion = $surveyResult->fetch_assoc()) {
        $surveyQuestions[] = $surveyQuestion;
    }
} else {
    error_log('Could not load active review survey questions: ' . $conn->error);
    $surveyQueryError = true;
}

// Thống kê
$stats = [
    'total' => 0,
    'avg_rating' => 0,
    's5' => 0,
    's4' => 0,
    's3' => 0,
    's2' => 0,
    's1' => 0,
];
$statsQueryError = false;
$statsResult = $conn->query("SELECT COUNT(*) as total, ROUND(AVG(rating),1) as avg_rating,
    SUM(rating=5) as s5, SUM(rating=4) as s4, SUM(rating=3) as s3,
    SUM(rating=2) as s2, SUM(rating=1) as s1 FROM reviews");
if ($statsResult) {
    $stats = array_merge($stats, $statsResult->fetch_assoc() ?: []);
} else {
    error_log('Could not load review statistics: ' . $conn->error);
    $statsQueryError = true;
}

// Danh sách đánh giá
$reviews = $conn->query("SELECT r.*, COALESCE(NULLIF(TRIM(r.guest_name), ''), 'Khách') AS display_name
                         FROM reviews r
                         ORDER BY r.created_at DESC");
if (!$reviews) {
    error_log('Could not load public reviews: ' . $conn->error);
}

include 'includes/header.php';
?>

<style>
    .review-form-card {
        overflow: hidden;
        border: 1px solid rgba(160,112,16,.25);
        border-radius: 1.1rem;
        background: linear-gradient(145deg, #fffdf8, #fff);
        box-shadow: 0 12px 30px rgba(67,45,8,.12);
    }
    .review-form-card .card-header {
        border: 0;
        border-bottom: 1px solid rgba(160,112,16,.2);
        background: #c8961e;
        color: #fff !important;
    }
    .review-form-card .card-body {
        padding: clamp(1rem, 2.5vw, 1.6rem) !important;
        background: linear-gradient(145deg, #fff8e8, #fffdf8);
    }
    .review-form-card .form-control,
    .review-form-card fieldset {
        border-color: rgba(160,112,16,.28) !important;
        border-radius: .7rem;
    }
    .review-form-card form {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: .85rem 1rem;
    }
    .review-form-card .review-grid-field,
    .review-form-card .review-upload-field,
    .review-form-card .review-survey-field {
        min-width: 0;
        margin: 0 !important;
    }
    .review-form-card .review-upload-field,
    .review-form-card .review-survey-field,
    .review-form-card .btn-submit-review {
        grid-column: 1 / -1;
    }
    .review-form-card .form-control { min-height: 46px; }
    .review-form-card textarea.form-control { min-height: 108px; }
    .review-form-card fieldset { background: rgba(255,255,255,.82); }
    .review-form-card .form-control:focus {
        border-color: #c8961e !important;
        box-shadow: 0 0 0 .2rem rgba(200,150,30,.16);
    }
    .review-form-card .btn-submit-review {
        min-height: 48px;
        border: 0;
        border-radius: .75rem;
        background: #c8961e;
        font-weight: 800;
        letter-spacing: .02em;
    }
    .review-success-panel {
        padding: 1.35rem;
        border: 1px solid rgba(47,118,87,.28);
        border-radius: .85rem;
        background: linear-gradient(145deg, #eff9f2, #fff);
        text-align: center;
    }
    .review-success-panel .success-icon {
        display: grid;
        width: 68px;
        height: 68px;
        margin: 0 auto 1rem;
        place-items: center;
        border-radius: 50%;
        background: #2f7657;
        color: #fff;
        font-size: 1.75rem;
    }
    .review-success-panel h3 {
        color: #245944;
        font-size: 1.25rem;
        font-weight: 800;
    }
    .review-success-panel p {
        margin: .55rem 0 1.1rem;
        color: #5d7168;
    }
    .review-success-panel .btn {
        min-width: 190px;
        border: 0;
        border-radius: .75rem;
        background: #c8961e;
        color: #fff;
        font-weight: 800;
    }
    @media (max-width: 575.98px) {
        .review-form-card form { grid-template-columns: 1fr; }
        .review-form-card .review-grid-field,
        .review-form-card .review-upload-field,
        .review-form-card .review-survey-field,
        .review-form-card .btn-submit-review { grid-column: 1; }
    }
    .review-star {
        border: 0;
        padding: 0;
        background: transparent;
        color: #aaa;
        font-size: 1.8rem;
        line-height: 1;
        cursor: pointer;
        transition: color .15s ease;
    }
    .review-star.is-active,
    .review-star.is-preview {
        color: #C8961E;
    }
</style>

<div class="container py-5">
    <div class="row g-4">

        <!-- Cột trái: Thống kê + Form -->
        <div class="col-lg-6">

            <!-- Thống kê tổng quan -->
            <?php if ($statsQueryError): ?>
                <div class="alert alert-warning" role="status" data-machine-translate>Không thể tải thống kê đánh giá lúc này.</div>
            <?php elseif ((int) $stats['total'] > 0): ?>
            <div class="card border-0 shadow-sm mb-4 text-center">
                <div class="card-body p-4">
                    <h1 class="display-3 fw-bold" style="color:#C8961E"><?= $stats['avg_rating'] ?></h1>
                    <div class="mb-1" style="color:#C8961E;font-size:1.4rem;">
                        <?php for ($i=1;$i<=5;$i++): ?>
                            <i class="fas fa-star<?= $i <= round($stats['avg_rating']) ? '' : ' opacity-25' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="text-muted mb-3"><span data-machine-translate><?= $stats['total'] ?> đánh giá</span></p>
                    <?php foreach ([5=>'s5',4=>'s4',3=>'s3',2=>'s2',1=>'s1'] as $star => $key):
                        $pct = $stats['total'] > 0 ? round(($stats[$key]/$stats['total'])*100) : 0; ?>
                    <div class="d-flex align-items-center mb-1">
                        <span class="small me-2"><?= $star ?><i class="fas fa-star ms-1" style="color:#C8961E"></i></span>
                        <div class="progress flex-grow-1" style="height:7px">
                            <div class="progress-bar" style="width:<?= $pct ?>%;background:#C8961E"></div>
                        </div>
                        <span class="small ms-2 text-muted"><?= $stats[$key] ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <!-- Form đánh giá -->
            <div class="card review-form-card">
                <div class="card-header py-3">
                    <h2 class="h5 mb-0"><i class="fas fa-pen me-2"></i><span data-machine-translate>Gửi đánh giá của bạn</span></h2>
                </div>
                <div class="card-body p-3">
                    <?php if ($success): ?>
                        <div class="review-success-panel" id="reviewSuccessPanel" role="status">
                            <span class="success-icon"><i class="fas fa-check"></i></span>
                            <h3 data-machine-translate><?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?></h3>
                            <p data-machine-translate>Ý kiến của bạn đã được ghi nhận. Cảm ơn bạn đã dành thời gian chia sẻ trải nghiệm.</p>
                            <button type="button" class="btn" id="continueReviewButton">
                                <i class="fas fa-pen me-2"></i><span data-machine-translate>Tiếp tục đánh giá</span>
                            </button>
                        </div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><i class="fas fa-exclamation-circle me-1"></i><span data-machine-translate><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span></div>
                    <?php endif; ?>
                    <?php if ($surveyQueryError): ?>
                        <div class="alert alert-warning py-2 small" role="status" data-machine-translate>Không thể tải khảo sát lúc này.</div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data" id="reviewForm"
                          <?php if ($success): ?>hidden<?php endif; ?>>
                        <div class="mb-3 review-grid-field">
                            <label class="form-label fw-semibold small"><span data-machine-translate>Tên hiển thị</span> <span class="text-muted" data-machine-translate>(không bắt buộc)</span></label>
                            <input type="text" name="guest_name" class="form-control form-control-sm" maxlength="100"
                                   value="<?= htmlspecialchars($guestName, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="mb-3 review-grid-field">
                            <label class="form-label fw-semibold small"><span data-machine-translate>Email</span> <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control form-control-sm" required
                                   value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <?php foreach ($surveyQuestions as $surveyIndex => $surveyQuestion): ?>
                            <fieldset class="mb-3 border rounded p-3 review-survey-field">
                                <legend class="float-none w-auto px-2 small fw-semibold">
                                    <span data-machine-translate>Câu <?= $surveyIndex + 1 ?>:</span>
                                    <span data-machine-translate><?= htmlspecialchars($surveyQuestion['question'], ENT_QUOTES, 'UTF-8') ?></span>
                                </legend>
                                <?php foreach (['A', 'B', 'C', 'D'] as $optionLetter): ?>
                                    <?php $optionKey = 'option_' . strtolower($optionLetter); ?>
                                    <div class="form-check small">
                                        <input class="form-check-input" type="radio"
                                               name="survey_answer[<?= (int) $surveyQuestion['id'] ?>]"
                                               id="survey-<?= (int) $surveyQuestion['id'] ?>-<?= $optionLetter ?>"
                                               value="<?= $optionLetter ?>" required
                                               <?= (($_POST['survey_answer'][$surveyQuestion['id']] ?? '') === $optionLetter) ? 'checked' : '' ?>>
                                        <label class="form-check-label"
                                               for="survey-<?= (int) $surveyQuestion['id'] ?>-<?= $optionLetter ?>">
                                            <?= $optionLetter ?>. <span data-machine-translate><?= htmlspecialchars($surveyQuestion[$optionKey], ENT_QUOTES, 'UTF-8') ?></span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </fieldset>
                        <?php endforeach; ?>
                        <div class="mb-3 review-upload-field">
                            <label class="form-label fw-semibold small" data-machine-translate>Ảnh/ảnh chụp camera</label>
                            <input type="file" name="review_image" class="form-control form-control-sm"
                                   accept="image/jpeg,image/png,image/gif,image/webp" capture="environment">
                            <div class="form-text" data-machine-translate>JPG, PNG, GIF hoặc WEBP; tối đa 5 MB.</div>
                        </div>
                        <div class="mb-3 review-grid-field">
                            <label class="form-label fw-semibold small"><span data-machine-translate>Đánh giá</span> <span class="text-danger">*</span></label>
                            <div class="d-flex gap-1" id="starRow" role="radiogroup" aria-label="Chọn số sao đánh giá" data-machine-translate-attribute="aria-label">
                                <?php for ($i=1;$i<=5;$i++): ?>
                                <button type="button" class="review-star star-btn" data-val="<?= $i ?>"
                                        role="radio" aria-checked="false" aria-label="<?= $i ?> sao" data-machine-translate-attribute="aria-label">
                                    <i class="fas fa-star" aria-hidden="true"></i>
                                </button>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="rating" id="ratingInput" required>
                        </div>
                        <div class="mb-3 review-grid-field">
                            <label class="form-label fw-semibold small"><span data-machine-translate>Ý kiến thêm</span> <span class="text-muted" data-machine-translate>(không bắt buộc)</span></label>
                            <textarea name="content" class="form-control form-control-sm" rows="4"
                                      placeholder="Chia sẻ ý kiến thêm (nếu có)..." data-machine-translate-attribute="placeholder"><?= htmlspecialchars($content, ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <button type="submit" class="btn btn-warning text-white btn-submit-review w-100">
                            <i class="fas fa-paper-plane me-1"></i><span data-machine-translate>Gửi đánh giá</span>
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Cột phải: Danh sách đánh giá -->
        <div class="col-lg-6">
            <h2 class="h5 fw-bold mb-4" style="color:#C8961E;border-left:4px solid #C8961E;padding-left:10px;">
                <i class="fas fa-comments me-2"></i><span data-machine-translate>Nhận xét từ khách tham quan</span>
            </h2>

            <?php if (!$reviews): ?>
                <div class="alert alert-warning" role="status" data-machine-translate>Không thể tải danh sách đánh giá lúc này.</div>
            <?php elseif ($reviews->num_rows === 0): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-comment-slash fa-3x mb-3"></i>
                    <p data-machine-translate>Chưa có đánh giá nào. Hãy là người đầu tiên!</p>
                </div>
            <?php else: ?>
                <?php while ($r = $reviews->fetch_assoc()): ?>
                <div class="card border-0 shadow-sm mb-3" style="border-left:3px solid #C8961E !important;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 fw-bold"
                                     style="width:44px;height:44px;background:#C8961E;flex-shrink:0;font-size:18px;text-transform:uppercase;">
                                                <?php
                                                $reviewDisplayName = (string) ($r['display_name'] ?: 'K');
                                                preg_match('/^./us', $reviewDisplayName, $reviewInitialMatch);
                                                echo htmlspecialchars($reviewInitialMatch[0] ?? substr($reviewDisplayName, 0, 1), ENT_QUOTES, 'UTF-8');
                                                ?>
                                </div>
                                <div>
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($r['display_name'] ?: 'Khách', ENT_QUOTES, 'UTF-8') ?></h6>
                                    <small class="text-muted"><i class="far fa-clock me-1"></i><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></small>
                                </div>
                            </div>
                            <div style="color:#C8961E;">
                                <?php for ($i=1;$i<=5;$i++): ?>
                                    <i class="fas fa-star<?= $i > $r['rating'] ? ' opacity-25' : '' ?>"></i>
                                <?php endfor; ?>
                            </div>
                        </div>
                        <p class="mb-0 text-muted ps-1"><?= nl2br(htmlspecialchars($r['content'])) ?></p>
                        <?php
                        $publicAnswerStmt = $conn->prepare(
                            'SELECT q.question, q.option_a, q.option_b, q.option_c, q.option_d, a.selected_option
                             FROM survey_answers a
                             JOIN survey_questions q ON q.id = a.question_id
                             WHERE a.review_id = ?
                             ORDER BY q.sort_order ASC, q.id ASC'
                        );
                        $publicAnswers = [];
                        if ($publicAnswerStmt) {
                            $publicAnswerStmt->bind_param('i', $r['id']);
                            if ($publicAnswerStmt->execute()) {
                                $publicAnswerStmt->bind_result(
                                    $answerQuestion,
                                    $answerOptionA,
                                    $answerOptionB,
                                    $answerOptionC,
                                    $answerOptionD,
                                    $answerSelectedOption
                                );
                                while ($publicAnswerStmt->fetch()) {
                                    $publicAnswers[] = [
                                        'question' => $answerQuestion,
                                        'option_a' => $answerOptionA,
                                        'option_b' => $answerOptionB,
                                        'option_c' => $answerOptionC,
                                        'option_d' => $answerOptionD,
                                        'selected_option' => $answerSelectedOption,
                                    ];
                                }
                            } else {
                                error_log('Could not load review survey answers: ' . $publicAnswerStmt->error);
                            }
                            $publicAnswerStmt->close();
                        } else {
                            error_log('Could not prepare review survey answers: ' . $conn->error);
                        }
                        ?>
                        <?php if (count($publicAnswers) > 0): ?>
                            <div class="small text-muted mt-3">
                                <strong data-machine-translate>Khảo sát:</strong>
                                <?php foreach ($publicAnswers as $answer):
                                    $optionKey = 'option_' . strtolower($answer['selected_option']);
                                ?>
                                    <div>
                                        <span data-machine-translate><?= htmlspecialchars($answer['question'], ENT_QUOTES, 'UTF-8') ?></span>
                                        — <strong><span data-machine-translate><?= htmlspecialchars($answer['selected_option'] . '. ' . $answer[$optionKey], ENT_QUOTES, 'UTF-8') ?></span></strong>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                        <?php if (!empty($r['image'])): ?>
                            <img class="rounded mt-3" src="uploads/reviews/<?= htmlspecialchars($r['image'], ENT_QUOTES, 'UTF-8') ?>"
                                 alt="Ảnh đánh giá" style="max-width:100%;max-height:260px;object-fit:cover;">
                        <?php endif; ?>
                    </div>
                </div>
                <?php endwhile; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<script>
const stars = document.querySelectorAll('.star-btn');
const input = document.getElementById('ratingInput');
const reviewForm = document.getElementById('reviewForm');
const reviewSuccessPanel = document.getElementById('reviewSuccessPanel');
const continueReviewButton = document.getElementById('continueReviewButton');

if (continueReviewButton && reviewForm && reviewSuccessPanel) {
    continueReviewButton.addEventListener('click', () => {
        reviewForm.reset();
        reviewForm.querySelectorAll('input[type="radio"]').forEach((radio) => {
            radio.checked = false;
        });
        reviewForm.querySelectorAll('input[type="text"], input[type="email"], textarea').forEach((field) => {
            field.value = '';
        });
        input.value = '';
        stars.forEach((star) => {
            star.classList.remove('is-active', 'is-preview');
            star.setAttribute('aria-checked', 'false');
        });
        reviewSuccessPanel.hidden = true;
        reviewForm.hidden = false;
        reviewForm.querySelector('[name="guest_name"]').focus();
    });
}

if (stars.length) {
    const paintStars = (count, className) => {
        stars.forEach((star, index) => star.classList.toggle(className, index < count));
    };

    stars.forEach((s, i) => {
        s.addEventListener('mouseover', () => paintStars(i + 1, 'is-preview'));
        s.addEventListener('mouseout', () => {
            paintStars(0, 'is-preview');
        });
        s.addEventListener('click', () => {
            input.value = i + 1;
            stars.forEach((star, index) => star.setAttribute('aria-checked', index === i ? 'true' : 'false'));
            paintStars(i + 1, 'is-active');
        });
    });
}
</script>

<?php include 'includes/footer.php'; ?>
