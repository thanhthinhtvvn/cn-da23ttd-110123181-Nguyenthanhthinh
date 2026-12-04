<?php
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
check_admin_login();

$message = '';
$messageType = 'success';
$edit = null;
$sectionNames = [
    'hero_slides' => 'Banner trang chủ',
    'event_slides' => 'Banner sự kiện',
    'event_video' => 'Video sự kiện',
];
$selectedSection = in_array($_GET['section'] ?? '', array_keys($sectionNames), true)
    ? $_GET['section']
    : 'hero_slides';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = $_POST['action'] ?? '';
    $id = filter_var($_POST['id'] ?? 0, FILTER_VALIDATE_INT);
    $id = $id && $id > 0 ? $id : 0;
    $section = in_array($_POST['section'] ?? '', array_keys($sectionNames), true)
        ? $_POST['section']
        : 'hero_slides';
    $selectedSection = $section;

    if ($action === 'delete' && $id > 0) {
        $stmt = $conn->prepare('DELETE FROM media WHERE id = ? AND `table` = ?');
        $stmt->bind_param('is', $id, $section);
        $stmt->execute();
        $stmt->close();
        header('Location: slides.php?section=' . rawurlencode($section) . '&msg=deleted');
        exit();
    }

    if ($action === 'save') {
        $content = trim(is_string($_POST['content'] ?? null) ? $_POST['content'] : '');
        $url = '';
        $saveError = '';

        if ($id > 0) {
            $existingStmt = $conn->prepare('SELECT url FROM media WHERE id = ? AND `table` = ?');
            $existingStmt->bind_param('is', $id, $section);
            $existingStmt->execute();
            $existing = $existingStmt->get_result()->fetch_assoc();
            $existingStmt->close();
            if (!$existing) {
                $saveError = 'Không tìm thấy nội dung cần sửa.';
            } else {
                $url = $existing['url'];
            }
        }

        if ($saveError === '' && $section === 'event_video') {
            try {
                $uploadedVideo = admin_upload_video('slide_file');
                if ($uploadedVideo !== null) {
                    $url = $uploadedVideo;
                }
            } catch (RuntimeException $exception) {
                $saveError = $exception->getMessage();
            }
            if ($saveError === '' && $url === '') {
                $saveError = 'Vui lòng chọn tệp video hợp lệ.';
            }
        } elseif ($saveError === '') {
            try {
                $uploadedImage = admin_upload_image('slide_file', 'slides');
                if ($uploadedImage !== null) {
                    $url = 'uploads/slides/' . $uploadedImage;
                }
            } catch (RuntimeException $exception) {
                $saveError = $exception->getMessage();
            }
            if ($saveError === '' && $url === '') {
                $saveError = 'Vui lòng chọn tệp ảnh banner hợp lệ.';
            }
        }

        if ($saveError !== '') {
            $message = $saveError;
            $messageType = 'danger';
            $edit = ['id' => $id, 'table' => $section, 'content' => $content, 'url' => $url];
        } elseif ($id > 0) {
            $stmt = $conn->prepare('UPDATE media SET content = ?, url = ? WHERE id = ? AND `table` = ?');
            $stmt->bind_param('ssis', $content, $url, $id, $section);
            $stmt->execute();
            $stmt->close();
            header('Location: slides.php?section=' . rawurlencode($section) . '&msg=saved');
            exit();
        } else {
            $stmt = $conn->prepare('INSERT INTO media (`table`, content, url) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $section, $content, $url);
            $stmt->execute();
            $stmt->close();
            header('Location: slides.php?section=' . rawurlencode($section) . '&msg=added');
            exit();
        }
    } else {
        if ($action !== 'delete') {
            $message = 'Thao tác không hợp lệ.';
            $messageType = 'danger';
        }
    }
}

if ($message === '' && isset($_GET['msg'])) {
    $message = match ($_GET['msg']) {
        'added' => 'Đã thêm nội dung thành công.',
        'saved' => 'Đã cập nhật nội dung thành công.',
        'deleted' => 'Đã xóa nội dung.',
        default => '',
    };
    $messageType = $_GET['msg'] === 'deleted' ? 'warning' : 'success';
}

if ($edit === null && isset($_GET['edit'])) {
    $editId = filter_var($_GET['edit'], FILTER_VALIDATE_INT);
    if ($editId && $editId > 0) {
        $stmt = $conn->prepare('SELECT id, `table`, content, url FROM media WHERE id = ? AND `table` = ?');
        $stmt->bind_param('is', $editId, $selectedSection);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
        $stmt->close();
        if (!$edit) {
            $message = 'Không tìm thấy nội dung cần sửa.';
            $messageType = 'danger';
        }
    }
}

$slidesStmt = $conn->prepare('SELECT id, `table`, content, url FROM media WHERE `table` = ? ORDER BY id ASC');
$slidesStmt->bind_param('s', $selectedSection);
$slidesStmt->execute();
$slides = $slidesStmt->get_result();

function slide_preview_src(string $url): string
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

admin_page_start('Quản lý ' . $sectionNames[$selectedSection]);
?>
<style>
    .slides-main { max-width: 1440px; }
    .slides-card { border: 0; border-radius: 14px; overflow: hidden; }
    .slides-card .card-header { background: linear-gradient(135deg, #c8961e, #a07010); }
    .slide-preview { width: 100%; height: 190px; object-fit: cover; background: #211d16; }
    .slide-empty-preview { height: 190px; background: linear-gradient(135deg, #6b5215, #c8961e); }
    .slide-url { overflow-wrap: anywhere; }
</style>
<main class="container-fluid admin-main slides-main py-4">
    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></div>
    <?php endif; ?>

    <div class="row g-4">
        <div class="col-lg-4">
            <section class="card slides-card shadow-sm">
                <div class="card-header text-white fw-bold py-3">
                    <i class="fas fa-<?= $edit ? 'edit' : 'plus-circle' ?> me-2"></i><?= $edit ? 'Chỉnh sửa' : 'Thêm' ?> <?= htmlspecialchars($sectionNames[$selectedSection], ENT_QUOTES, 'UTF-8') ?>
                </div>
                <div class="card-body p-4">
                    <form method="post" enctype="multipart/form-data">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                        <input type="hidden" name="action" value="save">
                        <input type="hidden" name="id" value="<?= (int) ($edit['id'] ?? 0) ?>">
                        <input type="hidden" name="section" value="<?= htmlspecialchars($selectedSection, ENT_QUOTES, 'UTF-8') ?>">
                        <div class="mb-3">
                            <label class="form-label fw-semibold" for="slide-content">Tiêu đề / nội dung</label>
                            <input class="form-control" id="slide-content" name="content" maxlength="255"
                                placeholder="<?= $selectedSection === 'event_video' ? 'Ví dụ: Video lễ hội Ok Om Bok' : 'Ví dụ: Khám phá văn hóa Khmer' ?>"
                                value="<?= htmlspecialchars($edit['content'] ?? '', ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                        <?php $editPreview = slide_preview_src($edit['url'] ?? ''); ?>
                        <?php if ($selectedSection === 'event_video'): ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="slide-file">Chọn video sự kiện <?= $edit ? '' : '<span class="text-danger">*</span>' ?></label>
                                <input class="form-control" type="file" id="slide-file" name="slide_file"
                                    accept="video/mp4,video/webm,video/ogg" <?= $edit ? '' : 'required' ?>>
                                <div class="form-text">MP4, WEBM hoặc OGV; dung lượng tối đa 50 MB. Khi sửa, có thể bỏ trống nếu giữ video hiện tại.</div>
                                <?php if ($editPreview !== ''): ?>
                                    <video class="w-100 rounded mt-3" controls>
                                        <source src="<?= htmlspecialchars($editPreview, ENT_QUOTES, 'UTF-8') ?>">
                                    </video>
                                <?php endif; ?>
                            </div>
                        <?php else: ?>
                            <div class="mb-3">
                                <label class="form-label fw-semibold" for="slide-file">Chọn tệp banner <?= $edit ? '' : '<span class="text-danger">*</span>' ?></label>
                                <input class="form-control" type="file" id="slide-file" name="slide_file"
                                    accept="image/jpeg,image/png,image/gif,image/webp" <?= $edit ? '' : 'required' ?>>
                                <div class="form-text">JPG, PNG, GIF hoặc WEBP; dung lượng tối đa 5 MB. Khi sửa, có thể bỏ trống để giữ ảnh hiện tại.</div>
                                <img id="slide-preview" class="img-fluid rounded mt-3 <?= $editPreview === '' ? 'd-none' : '' ?>"
                                    src="<?= htmlspecialchars($editPreview, ENT_QUOTES, 'UTF-8') ?>" alt="Xem trước banner">
                            </div>
                        <?php endif; ?>
                        <div class="d-flex flex-wrap gap-2">
                            <button class="btn btn-warning text-white" type="submit">
                                <i class="fas fa-save me-1"></i><?= $edit ? 'Lưu thay đổi' : 'Thêm' ?>
                            </button>
                            <?php if ($edit): ?><a href="slides.php?section=<?= rawurlencode($selectedSection) ?>" class="btn btn-outline-secondary">Hủy sửa</a><?php endif; ?>
                        </div>
                    </form>
                </div>
            </section>
            <div class="alert alert-light border mt-3 small">
                <i class="fas fa-lightbulb text-warning me-1"></i>
                <?php if ($selectedSection === 'event_video'): ?>
                    Video được lưu riêng trong mục sự kiện; chỉ tệp video MP4, WEBM hoặc OGV được chấp nhận.
                <?php else: ?>
                    <?= $selectedSection === 'hero_slides' ? 'Banner hiển thị trên trang chủ.' : 'Banner hiển thị tại trang sự kiện.' ?> Dùng ảnh ngang, khuyến nghị chiều rộng từ 1280 px trở lên.
                <?php endif; ?>
            </div>
        </div>

        <div class="col-lg-8">
            <ul class="nav nav-pills gap-2 mb-3">
                <?php foreach ($sectionNames as $sectionKey => $sectionLabel): ?>
                    <li class="nav-item">
                        <a class="nav-link <?= $selectedSection === $sectionKey ? 'active bg-warning text-white' : 'border border-warning text-warning' ?>"
                            href="slides.php?section=<?= rawurlencode($sectionKey) ?>">
                            <?= htmlspecialchars($sectionLabel, ENT_QUOTES, 'UTF-8') ?>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Danh sách <?= htmlspecialchars($sectionNames[$selectedSection], ENT_QUOTES, 'UTF-8') ?></h2>
                <span class="badge text-bg-warning"><?= (int) $slides->num_rows ?> mục</span>
            </div>
            <?php if ($slides->num_rows > 0): ?>
            <div class="row g-3">
                <?php while ($slide = $slides->fetch_assoc()): $preview = slide_preview_src($slide['url']); ?>
                <div class="col-xl-6">
                    <article class="card slides-card shadow-sm h-100">
                        <?php if ($selectedSection === 'event_video' && $preview !== ''): ?>
                            <video class="slide-preview" controls>
                                <source src="<?= htmlspecialchars($preview, ENT_QUOTES, 'UTF-8') ?>">
                            </video>
                        <?php elseif ($preview !== ''): ?>
                            <img class="slide-preview" src="<?= htmlspecialchars($preview, ENT_QUOTES, 'UTF-8') ?>" alt="">
                        <?php else: ?>
                            <div class="slide-empty-preview d-flex align-items-center justify-content-center text-white"><i class="fas fa-<?= $selectedSection === 'event_video' ? 'video' : 'image' ?> fa-3x opacity-50"></i></div>
                        <?php endif; ?>
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <h3 class="h6 fw-bold mb-0"><?= htmlspecialchars($slide['content'] ?: ($selectedSection === 'event_video' ? 'Video chưa có tiêu đề' : 'Banner chưa có tiêu đề'), ENT_QUOTES, 'UTF-8') ?></h3>
                                <span class="badge text-bg-light">#<?= (int) $slide['id'] ?></span>
                            </div>
                            <div class="small text-muted slide-url mb-3"><?= htmlspecialchars($slide['url'], ENT_QUOTES, 'UTF-8') ?></div>
                            <div class="d-flex gap-2">
                                <a href="slides.php?section=<?= rawurlencode($selectedSection) ?>&edit=<?= (int) $slide['id'] ?>" class="btn btn-sm btn-outline-warning">
                                    <i class="fas fa-edit me-1"></i>Sửa
                                </a>
                                <form method="post" data-confirm-message="Bạn có chắc muốn xóa banner này?">
                                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="id" value="<?= (int) $slide['id'] ?>">
                                    <input type="hidden" name="section" value="<?= htmlspecialchars($selectedSection, ENT_QUOTES, 'UTF-8') ?>">
                                    <button class="btn btn-sm btn-outline-danger" type="submit"><i class="fas fa-trash me-1"></i>Xóa</button>
                                </form>
                            </div>
                        </div>
                    </article>
                </div>
                <?php endwhile; ?>
            </div>
            <?php else: ?>
                <div class="card slides-card shadow-sm"><div class="card-body text-center py-5 text-muted">
                    <i class="fas fa-<?= $selectedSection === 'event_video' ? 'video' : 'images' ?> fa-3x mb-3 text-warning"></i>
                    <p class="mb-0">Chưa có mục nào. Hãy dùng biểu mẫu để thêm nội dung đầu tiên.</p>
                </div></div>
            <?php endif; ?>
        </div>
    </div>
</main>
<script>
const slideFileInput = document.getElementById('slide-file');
const slidePreview = document.getElementById('slide-preview');
if (slideFileInput && slidePreview) {
    slideFileInput.addEventListener('change', () => {
        const file = slideFileInput.files && slideFileInput.files[0];
        if (file) {
            const reader = new FileReader();
            reader.addEventListener('load', () => {
                if (typeof reader.result === 'string') {
                    slidePreview.src = reader.result;
                    slidePreview.classList.remove('d-none');
                }
            });
            reader.readAsDataURL(file);
        }
    });
    slidePreview.addEventListener('error', () => slidePreview.classList.add('d-none'));
}
</script>
<?php admin_page_end(); ?>
