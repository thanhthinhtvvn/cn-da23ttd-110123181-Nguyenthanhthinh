<?php
require_once 'config/db.php';
if (session_status() === PHP_SESSION_NONE) session_start();
$page_title = 'Đánh giá - Bảo Tàng Văn Hóa Dân Tộc Khmer';

$success = $error = '';
$guestName = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $guestName = is_string($_POST['guest_name'] ?? null) ? trim($_POST['guest_name']) : '';
    $rating = (int)($_POST['rating'] ?? 0);
    $content = trim($_POST['content'] ?? '');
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
        $requiredQuestionIds = [];
        if ($questionsResult) {
            while ($question = $questionsResult->fetch_assoc()) {
                $requiredQuestionIds[] = (int) $question['id'];
            }
        }
        foreach ($requiredQuestionIds as $questionId) {
            $selected = strtoupper(trim((string) ($surveyAnswers[$questionId] ?? '')));
            if (!in_array($selected, ['A', 'B', 'C', 'D'], true)) {
                $error = 'Vui lòng hoàn thành đầy đủ khảo sát.';
                break;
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
                foreach ($surveyAnswers as $questionId => $selectedOption) {
                    $questionId = (int) $questionId;
                    $selectedOption = strtoupper(trim((string) $selectedOption));
                    if ($questionId > 0 && in_array($selectedOption, ['A', 'B', 'C', 'D'], true)) {
                        $answerStmt->bind_param('iis', $reviewId, $questionId, $selectedOption);
                        $answerStmt->execute();
                    }
                }
                $answerStmt->close();
                $success = 'Cảm ơn bạn đã hoàn thành khảo sát và gửi đánh giá!';
            } else {
                $error = 'Không thể lưu đánh giá. Vui lòng thử lại.';
            }
            $stmt->close();
        }
    }
}

$surveyQuestions = [];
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
}

// Thống kê
$stats = $conn->query("SELECT COUNT(*) as total, ROUND(AVG(rating),1) as avg_rating,
    SUM(rating=5) as s5, SUM(rating=4) as s4, SUM(rating=3) as s3,
    SUM(rating=2) as s2, SUM(rating=1) as s1 FROM reviews")->fetch_assoc();

// Danh sách đánh giá
$reviews = $conn->query("SELECT r.*, COALESCE(NULLIF(TRIM(r.guest_name), ''), 'Khách') AS display_name
                         FROM reviews r
                         ORDER BY r.created_at DESC");

include 'includes/header.php';
?>

<style>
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
        <div class="col-lg-4">

            <!-- Thống kê tổng quan -->
            <?php if ($stats['total'] > 0): ?>
            <div class="card border-0 shadow-sm mb-4 text-center">
                <div class="card-body p-4">
                    <h1 class="display-3 fw-bold" style="color:#C8961E"><?= $stats['avg_rating'] ?></h1>
                    <div class="mb-1" style="color:#C8961E;font-size:1.4rem;">
                        <?php for ($i=1;$i<=5;$i++): ?>
                            <i class="fas fa-star<?= $i <= round($stats['avg_rating']) ? '' : ' opacity-25' ?>"></i>
                        <?php endfor; ?>
                    </div>
                    <p class="text-muted mb-3"><?= $stats['total'] ?> đánh giá</p>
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
            <div class="card border-0 shadow-sm">
                <div class="card-header text-white py-3" style="background:#C8961E">
                    <h6 class="mb-0"><i class="fas fa-pen me-2"></i>Gửi đánh giá của bạn</h6>
                </div>
                <div class="card-body p-3">
                    <?php if ($success): ?>
                        <div class="alert alert-success py-2 small"><i class="fas fa-check-circle me-1"></i><?= $success ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger py-2 small"><i class="fas fa-exclamation-circle me-1"></i><?= $error ?></div>
                    <?php endif; ?>

                    <form method="POST" enctype="multipart/form-data">
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Tên hiển thị <span class="text-muted">(không bắt buộc)</span></label>
                            <input type="text" name="guest_name" class="form-control form-control-sm" maxlength="100"
                                   value="<?= htmlspecialchars($guestName, ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Email <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control form-control-sm" required
                                   value="<?= htmlspecialchars($_POST['email'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <!-- Chọn sao -->
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Đánh giá <span class="text-danger">*</span></label>
                            <div class="d-flex gap-1" id="starRow" role="radiogroup" aria-label="Chọn số sao đánh giá">
                                <?php for ($i=1;$i<=5;$i++): ?>
                                <button type="button" class="review-star star-btn" data-val="<?= $i ?>"
                                        role="radio" aria-checked="false" aria-label="<?= $i ?> sao">
                                    <i class="fas fa-star" aria-hidden="true"></i>
                                </button>
                                <?php endfor; ?>
                            </div>
                            <input type="hidden" name="rating" id="ratingInput" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Ý kiến thêm <span class="text-muted">(không bắt buộc)</span></label>
                            <textarea name="content" class="form-control form-control-sm" rows="4"
                                      placeholder="Chia sẻ ý kiến thêm (nếu có)..."><?= htmlspecialchars($_POST['content'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        </div>
                        <?php foreach ($surveyQuestions as $surveyIndex => $surveyQuestion): ?>
                            <fieldset class="mb-3 border rounded p-3">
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
                        <div class="mb-3">
                            <label class="form-label fw-semibold small">Ảnh/ảnh chụp camera</label>
                            <input type="file" name="review_image" class="form-control form-control-sm"
                                   accept="image/jpeg,image/png,image/gif,image/webp" capture="environment">
                            <div class="form-text">JPG, PNG, GIF hoặc WEBP; tối đa 5 MB.</div>
                        </div>
                        <button type="submit" class="btn btn-warning text-white btn-sm w-100">
                            <i class="fas fa-paper-plane me-1"></i>Gửi đánh giá
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <!-- Cột phải: Danh sách đánh giá -->
        <div class="col-lg-8">
            <h5 class="fw-bold mb-4" style="color:#C8961E;border-left:4px solid #C8961E;padding-left:10px;">
                <i class="fas fa-comments me-2"></i>Nhận xét từ khách tham quan
            </h5>

            <?php if ($reviews->num_rows === 0): ?>
                <div class="text-center py-5 text-muted">
                    <i class="fas fa-comment-slash fa-3x mb-3"></i>
                    <p>Chưa có đánh giá nào. Hãy là người đầu tiên!</p>
                </div>
            <?php else: ?>
                <?php while ($r = $reviews->fetch_assoc()): ?>
                <div class="card border-0 shadow-sm mb-3" style="border-left:3px solid #C8961E !important;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div class="d-flex align-items-center">
                                <div class="rounded-circle text-white d-flex align-items-center justify-content-center me-3 fw-bold"
                                     style="width:44px;height:44px;background:#C8961E;flex-shrink:0;font-size:18px;">
                                                <?= mb_strtoupper(mb_substr($r['display_name'] ?: 'K', 0, 1)) ?>
                                </div>
                                <div>
                                                <h6 class="mb-0 fw-bold"><?= htmlspecialchars($r['display_name'] ?: 'Khách') ?></h6>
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
                        $publicAnswerStmt->bind_param('i', $r['id']);
                        $publicAnswerStmt->execute();
                        $publicAnswers = $publicAnswerStmt->get_result();
                        ?>
                        <?php if ($publicAnswers->num_rows > 0): ?>
                            <div class="small text-muted mt-3">
                                <strong>Khảo sát:</strong>
                                <?php while ($answer = $publicAnswers->fetch_assoc()):
                                    $optionKey = 'option_' . strtolower($answer['selected_option']);
                                ?>
                                    <div>
                                        <span data-machine-translate><?= htmlspecialchars($answer['question'], ENT_QUOTES, 'UTF-8') ?></span>
                                        — <strong><span data-machine-translate><?= htmlspecialchars($answer['selected_option'] . '. ' . $answer[$optionKey], ENT_QUOTES, 'UTF-8') ?></span></strong>
                                    </div>
                                <?php endwhile; ?>
                            </div>
                        <?php endif; ?>
                        <?php $publicAnswerStmt->close(); ?>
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
