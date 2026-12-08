<?php
session_start();
require_once '../config/db.php';
require_once '../includes/auth.php';
require_once 'admin_helpers.php';
check_admin_login();

$message = '';
$messageType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    admin_verify_csrf();
    $action = $_POST['action'] ?? '';

    if ($action === 'mark_notifications_seen') {
        $notificationMaxId = filter_var($_POST['notification_max_id'] ?? null, FILTER_VALIDATE_INT);
        if (!$notificationMaxId || $notificationMaxId < 1) {
            http_response_code(400);
            exit('Thông tin thông báo không hợp lệ.');
        }
        $markNotificationsSeen = $conn->prepare(
            'UPDATE visit_registrations
             SET admin_notification_seen = 1
             WHERE admin_notification_seen = 0 AND id <= ?'
        );
        if (!$markNotificationsSeen) {
            error_log('Could not prepare visit registration notification update: ' . $conn->error);
            http_response_code(500);
            exit('Không thể cập nhật thông báo đăng ký lúc này.');
        }
        $markNotificationsSeen->bind_param('i', $notificationMaxId);
        if (!$markNotificationsSeen->execute()) {
            error_log('Could not mark visit registration notifications as seen: ' . $markNotificationsSeen->error);
            $markNotificationsSeen->close();
            http_response_code(500);
            exit('Không thể cập nhật thông báo đăng ký lúc này.');
        }
        $markNotificationsSeen->close();
        header('Location: visit_registrations.php?msg=notifications_seen');
        exit();
    }

    $registrationId = filter_var($_POST['registration_id'] ?? null, FILTER_VALIDATE_INT);

    if (!$registrationId || $registrationId < 1) {
        http_response_code(400);
        exit('Thông tin đăng ký không hợp lệ.');
    }

    if (($_POST['action'] ?? '') === 'assign') {
        $assignmentNote = trim($_POST['assignment_note'] ?? '');

        $assignQuery = $conn->prepare(
            'UPDATE visit_registrations
             SET assignment_note = ?
             WHERE id = ?'
        );
        $assignQuery->bind_param('si', $assignmentNote, $registrationId);
        if (!$assignQuery->execute()) {
            error_log('Could not save visit registration note: ' . $assignQuery->error);
            $assignQuery->close();
            http_response_code(500);
            exit('Không thể lưu ghi chú lúc này.');
        }
        $assignQuery->close();
        header('Location: visit_registrations.php?msg=assigned');
        exit();
    }

    $deleteRegistration = $conn->prepare('DELETE FROM visit_registrations WHERE id = ?');
    if (!$deleteRegistration) {
        error_log('Could not prepare visit registration deletion: ' . $conn->error);
        http_response_code(500);
        exit('Không thể xóa đăng ký lúc này. Vui lòng thử lại sau.');
    }
    $deleteRegistration->bind_param('i', $registrationId);
    if (!$deleteRegistration->execute()) {
        error_log('Could not delete visit registration: ' . $deleteRegistration->error);
        $deleteRegistration->close();
        http_response_code(500);
        exit('Không thể xóa đăng ký lúc này. Vui lòng thử lại sau.');
    }
    $deleted = $deleteRegistration->affected_rows > 0;
    $deleteRegistration->close();

    header('Location: visit_registrations.php?msg=' . ($deleted ? 'deleted' : 'not_found'));
    exit();
}

if (($_GET['msg'] ?? '') === 'deleted') {
    $message = 'Đã xóa đăng ký tham quan.';
} elseif (($_GET['msg'] ?? '') === 'assigned') {
    $message = 'Đã lưu ghi chú xử lý đăng ký.';
} elseif (($_GET['msg'] ?? '') === 'notifications_seen') {
    $message = 'Đã đánh dấu các thông báo đăng ký mới là đã xem.';
} elseif (($_GET['msg'] ?? '') === 'not_found') {
    $message = 'Không tìm thấy đăng ký cần xóa.';
    $messageType = 'warning';
}

$search = trim((string) ($_GET['search'] ?? ''));
$page = filter_var($_GET['page'] ?? 1, FILTER_VALIDATE_INT);
$page = $page && $page > 0 ? $page : 1;
$perPage = 25;
$searchPattern = '%' . $search . '%';
$registrationIdSearch = 0;
if (preg_match('/^VR-0*(\d+)$/i', $search, $registrationCodeMatch)
    || ctype_digit($search)) {
    $registrationIdSearch = (int) (isset($registrationCodeMatch[1]) ? $registrationCodeMatch[1] : $search);
}

$newRegistrationCountResult = $conn->query(
    'SELECT COUNT(*) AS total FROM visit_registrations WHERE admin_notification_seen = 0'
);
if (!$newRegistrationCountResult) {
    error_log('Could not count unread visit registration notifications: ' . $conn->error);
    http_response_code(500);
    exit('Không thể tải thông báo đăng ký mới lúc này.');
}
$newRegistrationCount = (int) $newRegistrationCountResult->fetch_assoc()['total'];
$newRegistrations = [];
$newRegistrationMaxId = 0;
if ($newRegistrationCount > 0) {
    $newRegistrationsResult = $conn->query(
        'SELECT id, full_name, phone, visit_date, visit_time, created_at
         FROM visit_registrations
         WHERE admin_notification_seen = 0
         ORDER BY created_at DESC, id DESC'
    );
    if (!$newRegistrationsResult) {
        error_log('Could not load unread visit registration notifications: ' . $conn->error);
        http_response_code(500);
        exit('Không thể tải thông báo đăng ký mới lúc này.');
    }
    while ($newRegistration = $newRegistrationsResult->fetch_assoc()) {
        $newRegistrations[] = $newRegistration;
        $newRegistrationMaxId = max($newRegistrationMaxId, (int) $newRegistration['id']);
    }
}

$countQuery = $conn->prepare(
    'SELECT COUNT(*) AS total
     FROM visit_registrations
     WHERE id = ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?'
);
if (!$countQuery) {
    error_log('Could not prepare visit registration count: ' . $conn->error);
    http_response_code(500);
    exit('Không thể tải danh sách đăng ký lúc này.');
}
$countQuery->bind_param('isss', $registrationIdSearch, $searchPattern, $searchPattern, $searchPattern);
if (!$countQuery->execute()) {
    error_log('Could not count visit registrations: ' . $countQuery->error);
    $countQuery->close();
    http_response_code(500);
    exit('Không thể tải danh sách đăng ký lúc này.');
}
$totalRegistrations = (int) $countQuery->get_result()->fetch_assoc()['total'];
$countQuery->close();

$totalPages = max(1, (int) ceil($totalRegistrations / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;
$registrationsQuery = $conn->prepare(
    'SELECT id, full_name, email, phone, visit_date, visit_time, group_size,
            organization, notes, assignment_note, created_at
     FROM visit_registrations
     WHERE id = ? OR full_name LIKE ? OR email LIKE ? OR phone LIKE ?
     ORDER BY created_at DESC, id DESC
     LIMIT ? OFFSET ?'
);
if (!$registrationsQuery) {
    error_log('Could not prepare visit registration list: ' . $conn->error);
    http_response_code(500);
    exit('Không thể tải danh sách đăng ký lúc này.');
}
$registrationsQuery->bind_param(
    'isssii',
    $registrationIdSearch,
    $searchPattern,
    $searchPattern,
    $searchPattern,
    $perPage,
    $offset
);
if (!$registrationsQuery->execute()) {
    error_log('Could not load visit registrations: ' . $registrationsQuery->error);
    $registrationsQuery->close();
    http_response_code(500);
    exit('Không thể tải danh sách đăng ký lúc này.');
}
$registrations = $registrationsQuery->get_result();

admin_page_start('Quản lý đăng ký tham quan');
?>
<style>
    .visit-registrations-main { max-width: none; }
    .registration-search-control { position: relative; }
    .registration-search-suggestions {
        position: absolute;
        z-index: 20;
        top: calc(100% + .3rem);
        right: 0;
        left: 0;
        max-height: 18rem;
        overflow-y: auto;
        padding: .3rem;
        border: 1px solid rgba(200,150,30,.45);
        border-radius: .65rem;
        background: #fff;
        box-shadow: 0 .75rem 1.75rem rgba(40,30,12,.18);
    }
    .registration-search-suggestions[hidden] { display: none; }
    .registration-search-suggestion {
        display: flex;
        width: 100%;
        flex-direction: column;
        align-items: flex-start;
        gap: .12rem;
        padding: .6rem .75rem;
        border: 0;
        border-radius: .4rem;
        background: transparent;
        color: #302817;
        text-align: left;
    }
    .registration-search-suggestion:hover,
    .registration-search-suggestion:focus-visible,
    .registration-search-suggestion[aria-selected="true"] { outline: 0; background: #fff5d8; }
    .registration-search-suggestion small { color: #756b58; }
</style>
<main class="container-fluid admin-main visit-registrations-main py-4">
    <?php if ($message !== ''): ?>
        <div class="alert alert-<?= htmlspecialchars($messageType, ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
        </div>
    <?php endif; ?>

    <?php if ($newRegistrations): ?>
        <section class="alert alert-info shadow-sm" role="status" aria-live="polite">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <h2 class="h5 fw-bold mb-2">
                        <i class="fas fa-bell me-1"></i>Có <?= $newRegistrationCount ?> đăng ký tham quan mới
                    </h2>
                    <ul class="mb-0">
                        <?php foreach ($newRegistrations as $newRegistration): ?>
                            <?php $newRegistrationCode = 'VR-' . str_pad((string) $newRegistration['id'], 6, '0', STR_PAD_LEFT); ?>
                            <li>
                                <?= htmlspecialchars($newRegistrationCode, ENT_QUOTES, 'UTF-8') ?> —
                                <?= htmlspecialchars($newRegistration['full_name'], ENT_QUOTES, 'UTF-8') ?>,
                                <?= htmlspecialchars($newRegistration['phone'], ENT_QUOTES, 'UTF-8') ?>,
                                <?= htmlspecialchars(date('d/m/Y', strtotime($newRegistration['visit_date'])), ENT_QUOTES, 'UTF-8') ?>
                                <?= htmlspecialchars($newRegistration['visit_time'], ENT_QUOTES, 'UTF-8') ?>
                                <span class="text-muted">(<?= htmlspecialchars(date('d/m/Y H:i', strtotime($newRegistration['created_at'])), ENT_QUOTES, 'UTF-8') ?>)</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                <form method="post" class="ms-auto">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="mark_notifications_seen">
                    <input type="hidden" name="notification_max_id" value="<?= $newRegistrationMaxId ?>">
                    <button class="btn btn-sm btn-outline-primary" type="submit">
                        <i class="fas fa-check me-1"></i>Đã xem
                    </button>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body">
            <form method="get" class="row g-2 align-items-center">
                <div class="col-sm">
                    <label class="visually-hidden" for="registration-search">Tìm đăng ký</label>
                    <div class="registration-search-control">
                        <input id="registration-search" class="form-control" type="search" name="search"
                               value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>"
                               placeholder="Tìm theo mã đăng ký, tên, email hoặc số điện thoại"
                               autocomplete="off" role="combobox" aria-autocomplete="list"
                               aria-expanded="false" aria-controls="registration-search-suggestions">
                        <div id="registration-search-suggestions" class="registration-search-suggestions"
                             role="listbox" aria-live="polite" hidden></div>
                    </div>
                </div>
                <div class="col-sm-auto">
                    <button class="btn btn-warning" type="submit"><i class="fas fa-search me-1"></i>Tìm kiếm</button>
                    <?php if ($search !== ''): ?>
                        <a class="btn btn-outline-secondary" href="visit_registrations.php">Xóa bộ lọc</a>
                    <?php endif; ?>
                </div>
            </form>
            <div class="text-muted small mt-3">Tổng số: <?= $totalRegistrations ?> đăng ký</div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle text-center mb-0">
                <thead class="table-light text-center align-middle">
                    <tr>
                        <th>ID</th>
                        <th>Khách đăng ký</th>
                        <th>Liên hệ</th>
                        <th>Lịch</th>
                        <th>Số người</th>
                        <th>Tỉnh</th>
                        <th>Ghi chú</th>
                        <th>Phân công</th>
                        <th>Ngày gửi</th>
                        <th>Xóa</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($registrations->num_rows === 0): ?>
                        <tr><td colspan="10" class="text-center text-muted py-4">Chưa có đăng ký tham quan nào.</td></tr>
                    <?php else: ?>
                        <?php while ($registration = $registrations->fetch_assoc()): ?>
                            <tr>
                                <td><?= htmlspecialchars('VR-' . str_pad((string) $registration['id'], 6, '0', STR_PAD_LEFT), ENT_QUOTES, 'UTF-8') ?></td>
                                <td><?= htmlspecialchars($registration['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <?php if (!empty($registration['email'])): ?>
                                        <div><?= htmlspecialchars($registration['email'], ENT_QUOTES, 'UTF-8') ?></div>
                                    <?php endif; ?>
                                    <div><?= htmlspecialchars($registration['phone'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td>
                                    <div><?= htmlspecialchars(date('d/m/Y', strtotime($registration['visit_date'])), ENT_QUOTES, 'UTF-8') ?></div>
                                    <div><?= htmlspecialchars($registration['visit_time'], ENT_QUOTES, 'UTF-8') ?></div>
                                </td>
                                <td class="text-center"><?= (int) $registration['group_size'] ?></td>
                                <td><?= htmlspecialchars($registration['organization'] ?? '', ENT_QUOTES, 'UTF-8') ?></td>
                                <td class="text-break"><?= nl2br(htmlspecialchars($registration['notes'] ?? '', ENT_QUOTES, 'UTF-8')) ?></td>
                                <td style="min-width:200px">
                                    <form method="post" class="d-grid gap-2">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="assign">
                                        <input type="hidden" name="registration_id" value="<?= (int) $registration['id'] ?>">
                                        <textarea class="form-control form-control-sm" name="assignment_note" rows="1"
                                                  placeholder="Nhập ghi chú"><?= htmlspecialchars($registration['assignment_note'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                                        <button class="btn btn-sm btn-outline-warning" type="submit">
                                            <i class="fas fa-save me-1"></i>Lưu ghi chú
                                        </button>
                                    </form>
                                </td>
                                <td><?= htmlspecialchars(date('d/m/Y H:i', strtotime($registration['created_at'])), ENT_QUOTES, 'UTF-8') ?></td>
                                <td>
                                    <form method="post" data-confirm-message="Bạn có chắc muốn xóa đăng ký tham quan này?">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="registration_id" value="<?= (int) $registration['id'] ?>">
                                        <button class="btn btn-sm btn-outline-danger" type="submit">
                                            <i class="fas fa-trash me-1"></i>Xóa
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($totalPages > 1): ?>
        <nav class="mt-4" aria-label="Phân trang đăng ký tham quan">
            <ul class="pagination justify-content-center">
                <?php for ($pageNumber = 1; $pageNumber <= $totalPages; $pageNumber++): ?>
                    <li class="page-item <?= $pageNumber === $page ? 'active' : '' ?>">
                        <a class="page-link" href="?<?= http_build_query(['search' => $search, 'page' => $pageNumber]) ?>">
                            <?= $pageNumber ?>
                        </a>
                    </li>
                <?php endfor; ?>
            </ul>
        </nav>
    <?php endif; ?>
</main>
<script>
(() => {
    const searchControl = document.querySelector('.registration-search-control');
    const form = searchControl ? searchControl.closest('form') : null;
    const input = document.getElementById('registration-search');
    const listbox = document.getElementById('registration-search-suggestions');
    if (!form || !input || !listbox) return;

    let debounceTimer = 0;
    let requestController = null;
    let activeIndex = -1;

    const closeSuggestions = () => {
        listbox.hidden = true;
        listbox.replaceChildren();
        input.setAttribute('aria-expanded', 'false');
        input.removeAttribute('aria-activedescendant');
        activeIndex = -1;
    };

    const showMessage = (message) => {
        const option = document.createElement('div');
        option.className = 'registration-search-suggestion';
        option.setAttribute('role', 'option');
        option.setAttribute('aria-disabled', 'true');
        option.setAttribute('data-machine-translate', '');
        option.textContent = message;
        listbox.replaceChildren(option);
        listbox.hidden = false;
        input.setAttribute('aria-expanded', 'true');
        activeIndex = -1;
    };

    const submitSuggestion = (value) => {
        input.value = value;
        closeSuggestions();
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    const renderSuggestions = (suggestions) => {
        listbox.replaceChildren();
        activeIndex = -1;
        if (suggestions.length === 0) {
            showMessage('Không có gợi ý phù hợp.');
            return;
        }

        suggestions.forEach((suggestion, index) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'registration-search-suggestion';
            option.id = 'registrationSearchSuggestion' + index;
            option.setAttribute('role', 'option');
            option.setAttribute('aria-selected', 'false');
            option.dataset.value = suggestion.value || suggestion.name;

            const name = document.createElement('span');
            name.setAttribute('data-machine-translate', '');
            name.textContent = suggestion.name;
            option.appendChild(name);
            if (suggestion.description) {
                const description = document.createElement('small');
                description.setAttribute('data-machine-translate', '');
                description.textContent = suggestion.description;
                option.appendChild(description);
            }

            option.addEventListener('click', () => submitSuggestion(option.dataset.value));
            listbox.appendChild(option);
        });
        listbox.hidden = false;
        input.setAttribute('aria-expanded', 'true');
    };

    const loadSuggestions = async (query) => {
        if (requestController) requestController.abort();
        requestController = new AbortController();
        const endpoint = new URL('registration_suggestions.php', window.location.href);
        endpoint.searchParams.set('q', query);

        try {
            const response = await fetch(endpoint.href, { signal: requestController.signal });
            if (!response.ok) {
                throw new Error('Registration suggestion request failed with HTTP ' + response.status);
            }
            const suggestions = await response.json();
            if (!Array.isArray(suggestions)) {
                throw new Error('Registration suggestion response was invalid.');
            }
            if (input.value.trim() === query) renderSuggestions(suggestions);
        } catch (error) {
            if (error.name === 'AbortError') return;
            console.error('Could not load registration suggestions:', error);
            showMessage('Không thể tải gợi ý. Bạn vẫn có thể nhấn Tìm kiếm.');
        }
    };

    input.addEventListener('input', () => {
        window.clearTimeout(debounceTimer);
        if (requestController) requestController.abort();
        const query = input.value.trim();
        closeSuggestions();
        if (query.length === 0) return;
        debounceTimer = window.setTimeout(() => loadSuggestions(query), 180);
    });

    input.addEventListener('keydown', (event) => {
        const options = Array.from(listbox.querySelectorAll('button[role="option"]'));
        if (event.key === 'Escape') {
            closeSuggestions();
            return;
        }
        if (options.length === 0) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            activeIndex = event.key === 'ArrowDown'
                ? (activeIndex + 1) % options.length
                : (activeIndex < 0 ? options.length - 1 : (activeIndex - 1 + options.length) % options.length);
            options.forEach((option, index) => {
                option.setAttribute('aria-selected', index === activeIndex ? 'true' : 'false');
            });
            input.setAttribute('aria-activedescendant', options[activeIndex].id);
            options[activeIndex].scrollIntoView({ block: 'nearest' });
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            submitSuggestion(options[activeIndex].dataset.value);
        }
    });

    document.addEventListener('click', (event) => {
        if (!event.target.closest('.registration-search-control')) closeSuggestions();
    });
    form.addEventListener('submit', closeSuggestions);
})();
</script>
<?php
$registrationsQuery->close();
admin_page_end();
?>
