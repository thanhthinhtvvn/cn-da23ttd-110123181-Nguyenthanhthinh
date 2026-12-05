<?php
require_once 'config/db.php';

$page_title = 'Đăng ký tham quan - Bảo tàng Văn Hóa Dân tộc Khmer tỉnh Vĩnh Long';
$error   = '';
$registrationId = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $full_name    = trim(is_string($_POST['full_name'] ?? null) ? $_POST['full_name'] : '');
    $phone        = trim(is_string($_POST['phone'] ?? null) ? $_POST['phone'] : '');
    $visit_date   = trim(is_string($_POST['visit_date'] ?? null) ? $_POST['visit_date'] : '');
    $visit_time   = trim(is_string($_POST['visit_time'] ?? null) ? $_POST['visit_time'] : '');
    $groupSizeInput = is_string($_POST['group_size'] ?? null) ? $_POST['group_size'] : '';
    $group_size   = ctype_digit($groupSizeInput) ? (int) $groupSizeInput : 0;
    $organization = trim(is_string($_POST['organization'] ?? null) ? $_POST['organization'] : '');
    $notes        = trim(is_string($_POST['notes'] ?? null) ? $_POST['notes'] : '');

    if ($full_name && $phone && $visit_date && $visit_time) {
        $validVisitDate = DateTimeImmutable::createFromFormat('!Y-m-d', $visit_date);
        $allowedVisitTimes = ['07:00 - 09:00', '09:00 - 11:00', '13:00 - 15:00', '15:00 - 17:00'];
        if (!preg_match('/^[0-9]{10}$/', $phone)) {
            $error = 'Vui lòng kiểm tra lại số điện thoại.';
        } elseif ((int) $group_size < 1 || (int) $group_size > 50) {
            $error = 'Số lượng khách phải từ 1 đến 50 người.';
        } elseif (!$validVisitDate || $validVisitDate->format('Y-m-d') !== $visit_date) {
            $error = 'Vui lòng chọn ngày tham quan hợp lệ.';
        } elseif (!in_array($visit_time, $allowedVisitTimes, true)) {
            $error = 'Vui lòng chọn khung giờ tham quan hợp lệ.';
        } elseif ($visit_date < date('Y-m-d')) {
            $error = 'Ngày tham quan không được là ngày trong quá khứ.';
        } else {
            $duplicateStmt = $conn->prepare(
                'SELECT id FROM visit_registrations
                 WHERE visit_date = ? AND visit_time = ?
                   AND TRIM(phone) = ?
                 LIMIT 1'
            );
            if (!$duplicateStmt) {
                error_log('Could not prepare duplicate visit registration check: ' . $conn->error);
                $error = 'Không thể kiểm tra lịch đăng ký lúc này. Vui lòng thử lại.';
            } else {
                $duplicateStmt->bind_param('sss', $visit_date, $visit_time, $phone);
                if (!$duplicateStmt->execute()) {
                    error_log('Could not check duplicate visit registration: ' . $duplicateStmt->error);
                    $error = 'Không thể kiểm tra lịch đăng ký lúc này. Vui lòng thử lại.';
                } else {
                    $duplicate = $duplicateStmt->get_result()->fetch_assoc();
                    if ($duplicate) {
                        $error = 'Thông tin này đã đăng ký khung giờ đó. Vui lòng chọn lịch khác.';
                    }
                }
                $duplicateStmt->close();
            }

            if ($error === '') {
                $registrationStmt = $conn->prepare(
                    'INSERT INTO visit_registrations
                     (full_name, email, phone, visit_date, visit_time, group_size, organization, notes, admin_notification_seen)
                     VALUES (?, NULL, ?, ?, ?, ?, ?, ?, 0)'
                );
                if (!$registrationStmt) {
                    error_log('Could not prepare visit registration insert: ' . $conn->error);
                    $error = 'Không thể chuẩn bị lưu đăng ký tham quan.';
                } else {
                    $registrationStmt->bind_param(
                        'ssssiss',
                        $full_name,
                        $phone,
                        $visit_date,
                        $visit_time,
                        $group_size,
                        $organization,
                        $notes
                    );
                    if (!$registrationStmt->execute()) {
                        if ($registrationStmt->errno === 1062) {
                            $error = 'Thông tin này đã đăng ký khung giờ đó. Vui lòng chọn lịch khác.';
                        } else {
                            error_log('Could not save visit registration: ' . $registrationStmt->error);
                            $error = 'Không thể lưu đăng ký tham quan. Vui lòng thử lại.';
                        }
                    } else {
                        $registrationId = (int) $conn->insert_id;
                    }
                    $registrationStmt->close();
                }
            }

        }
    } else {
        $error = 'Vui lòng điền đầy đủ các trường bắt buộc (*).';
    }
}

include 'includes/header.php';
?>

<style>
    .visit-registration-card {
        overflow: hidden;
        border: 1px solid rgba(160,112,16,.25) !important;
        border-radius: 1.1rem !important;
        background: linear-gradient(145deg, #fffdf8, #fff);
        box-shadow: 0 12px 30px rgba(67,45,8,.12) !important;
    }
    .visit-registration-card .card-header {
        border: 0;
        border-bottom: 1px solid rgba(160,112,16,.2);
        background: linear-gradient(110deg, #c8961e, #a07010);
    }
    .visit-registration-card .card-body { padding: clamp(1rem, 3vw, 2rem) !important; }
    .visit-registration-card .form-control,
    .visit-registration-card .form-select {
        min-height: 46px;
        border-color: rgba(160,112,16,.3);
        border-radius: .7rem;
        background-color: #fffefa;
    }
    .visit-registration-card .form-control:focus,
    .visit-registration-card .form-select:focus {
        border-color: #c8961e;
        box-shadow: 0 0 0 .2rem rgba(200,150,30,.16);
    }
    .visit-registration-card .btn-submit-visit {
        min-height: 50px;
        border: 0;
        border-radius: .75rem;
        background: linear-gradient(120deg, #c8961e, #a07010);
        font-weight: 800;
    }
    .visit-registration-form-card {
        border: 0 !important;
        border-radius: 1.1rem !important;
        background: #fff;
        box-shadow: 0 1rem 2.5rem rgba(67,45,8,.1) !important;
    }
    .visit-registration-form-card .card-body { padding: clamp(1.25rem, 4vw, 3rem) !important; }
    .visit-registration-form-card .form-label { color: #665c49; font-weight: 600 !important; }
    .visit-registration-form-card .form-control,
    .visit-registration-form-card .form-select {
        min-height: 48px;
        border: 0;
        border-bottom: 1px solid #d9d3c7;
        border-radius: 0;
        background-color: #fff;
        padding-left: 0;
    }
    .visit-registration-form-card .form-control:focus,
    .visit-registration-form-card .form-select:focus {
        border-color: #c8961e;
        box-shadow: 0 1px 0 #c8961e;
    }
    .visit-registration-form-card textarea.form-control {
        min-height: auto;
        border: 1px solid #d9d3c7;
        border-radius: .65rem;
        padding: .8rem;
    }
    .visit-registration-form-card textarea.form-control:focus {
        border-color: #c8961e;
        box-shadow: 0 0 0 .2rem rgba(200,150,30,.16);
    }
</style>

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-10 col-xxl-8">
            <?php if ($registrationId !== null): ?>
                <?php
                    $registrationCode = 'VR-' . str_pad((string) $registrationId, 6, '0', STR_PAD_LEFT);
                    $museumAddress = 'Nguyễn Du, khóm 3, phường Nguyệt Hóa, tỉnh Vĩnh Long';
                    $registrationDateLabel = date('d/m/Y', strtotime($visit_date));
                    $registrationQrPayload = implode("\n", [
                        'ĐĂNG KÝ THAM QUAN BẢO TÀNG VĂN HÓA DÂN TỘC KHMER TỈNH VĨNH LONG',
                        'Mã đăng ký: ' . $registrationCode,
                        'Người đăng ký: ' . $full_name,
                        'Ngày tham quan: ' . $registrationDateLabel,
                        'Giờ tham quan: ' . $visit_time,
                        'Số người: ' . $group_size,
                        'Địa điểm: ' . $museumAddress,
                    ]);
                ?>
                <section id="registrationSuccessCard" class="card visit-registration-card border-0 shadow-sm text-center">
                    <div class="card-header text-white py-3">
                        <h1 class="h4 mb-0"><i class="fas fa-circle-check me-2"></i><span data-machine-translate>Đăng ký thành công</span></h1>
                    </div>
                    <div class="card-body p-4">
                        <p class="mb-1" data-machine-translate>Mã đăng ký của bạn</p>
                        <p class="fs-4 fw-bold text-warning mb-3"><?= htmlspecialchars($registrationCode, ENT_QUOTES, 'UTF-8') ?></p>
                        <div id="registrationQr" class="d-inline-block border rounded p-2 mb-3"
                             role="img" aria-label="Mã QR chứa thông tin đăng ký tham quan"></div>
                        <p id="registrationQrStatus" class="small text-muted mb-3" role="status" aria-live="polite">
                            Đang tạo mã QR...
                        </p>
                        <p class="text-muted mb-3" data-machine-translate>Khi quét mã sẽ hiện thông tin đăng ký. Chỉ chia sẻ mã này với nhân viên bảo tàng.</p>
                        <div class="d-flex flex-wrap justify-content-center gap-2" id="registrationActions">
                            <button id="downloadRegistrationCard" class="btn btn-outline-success" type="button" disabled>
                                <i class="fas fa-download me-1"></i><span data-machine-translate>Tải ảnh đăng ký</span>
                            </button>
                            <button id="addRegistrationToCalendar" class="btn btn-primary" type="button">
                                <i class="fas fa-calendar-plus me-1"></i><span data-machine-translate>Thêm vào lịch</span>
                            </button>
                            <a class="btn btn-warning text-white" href="index.php" data-machine-translate>Về trang chủ</a>
                        </div>
                    </div>
                </section>
                <div class="modal fade" id="calendarPromptModal" tabindex="-1" aria-labelledby="calendarPromptTitle" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered">
                        <div class="modal-content">
                            <div class="modal-header">
                                <h2 class="modal-title fs-5" id="calendarPromptTitle">
                                    <i class="fas fa-calendar-plus me-2 text-primary"></i><span data-machine-translate>Lưu vào lịch?</span>
                                </h2>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
                            </div>
                            <div class="modal-body" data-machine-translate>
                                Bạn có muốn thêm lịch tham quan ngày <?= htmlspecialchars($registrationDateLabel, ENT_QUOTES, 'UTF-8') ?> lúc <?= htmlspecialchars($visit_time, ENT_QUOTES, 'UTF-8') ?> vào lịch trên thiết bị không?
                            </div>
                            <div class="modal-footer">
                                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal" data-machine-translate>Không</button>
                                <button type="button" class="btn btn-primary" id="confirmAddToCalendar">
                                    <i class="fas fa-check me-1"></i><span data-machine-translate>Có, thêm vào lịch</span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <script src="includes/html2canvas.min.js"></script>
                <script src="includes/qrcodejs.js"></script>
                <script>
                    (() => {
                        const successCard = document.getElementById('registrationSuccessCard');
                        const qrContainer = document.getElementById('registrationQr');
                        const qrStatus = document.getElementById('registrationQrStatus');
                        const downloadButton = document.getElementById('downloadRegistrationCard');
                        const calendarButton = document.getElementById('addRegistrationToCalendar');
                        const confirmCalendarButton = document.getElementById('confirmAddToCalendar');
                        const calendarPromptModal = document.getElementById('calendarPromptModal');
                        const registrationCode = <?= json_encode($registrationCode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        const qrPayload = <?= json_encode($registrationQrPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        const visitDate = <?= json_encode($visit_date, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        const visitTime = <?= json_encode($visit_time, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

                        if (typeof QRCode !== 'function') {
                            qrStatus.textContent = 'Không thể tạo mã QR lúc này. Vui lòng chụp màn hình mã đăng ký để lưu lại.';
                            return;
                        }

                        try {
                            new QRCode(qrContainer, {
                                text: qrPayload,
                                width: 240,
                                height: 240,
                                colorDark: '#000000',
                                colorLight: '#ffffff',
                                correctLevel: QRCode.CorrectLevel.M
                            });
                            qrStatus.textContent = 'Quét mã để xem thông tin đăng ký.';
                        } catch (error) {
                            console.error('Could not generate visit registration QR:', error);
                            qrStatus.textContent = 'Không thể tạo mã QR lúc này. Vui lòng chụp màn hình mã đăng ký để lưu lại.';
                            return;
                        }

                        let downloadInProgress = false;
                        let downloadFile = null;
                        let downloadUrl = null;
                        const isMobileDevice = /Android|iPhone|iPad|iPod/i.test(navigator.userAgent)
                            || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);

                        const prepareDownloadCard = async () => {
                            if (typeof html2canvas !== 'function') {
                                return;
                            }

                            try {
                                const cardCanvas = await html2canvas(successCard, {
                                    backgroundColor: '#ffffff',
                                    logging: false,
                                    scale: 2,
                                    useCORS: true,
                                    onclone: (clonedDocument) => {
                                        const clonedActions = clonedDocument.getElementById('registrationActions');
                                        if (clonedActions) {
                                            clonedActions.remove();
                                        }
                                    }
                                });
                                const blob = await new Promise((resolve, reject) => {
                                    cardCanvas.toBlob(
                                        (result) => result ? resolve(result) : reject(new Error('Could not create PNG blob')),
                                        'image/png'
                                    );
                                });
                                downloadFile = new File([blob], registrationCode + '-dang-ky-tham-quan.png', {
                                    type: 'image/png'
                                });
                                downloadUrl = URL.createObjectURL(blob);
                                downloadButton.disabled = false;
                            } catch (error) {
                                console.error('Could not prepare visit registration card:', error);
                                qrStatus.textContent = 'Không thể chuẩn bị ảnh tải xuống. Vui lòng chụp màn hình mã đăng ký để lưu lại.';
                            }
                        };

                        downloadButton.addEventListener('click', async () => {
                            if (downloadInProgress) {
                                return;
                            }
                            if (!downloadFile || !downloadUrl) {
                                qrStatus.textContent = 'Ảnh đang được chuẩn bị. Vui lòng thử lại sau giây lát.';
                                return;
                            }

                            downloadInProgress = true;
                            downloadButton.blur();

                            try {
                                if (isMobileDevice && navigator.canShare && navigator.canShare({ files: [downloadFile] })) {
                                    await navigator.share({
                                        files: [downloadFile],
                                        title: 'Đăng ký tham quan',
                                        text: 'Phiếu đăng ký ' + registrationCode
                                    });
                                } else {
                                    const downloadLink = document.createElement('a');
                                    downloadLink.href = downloadUrl;
                                    downloadLink.download = downloadFile.name;
                                    document.body.appendChild(downloadLink);
                                    downloadLink.click();
                                    downloadLink.remove();
                                    qrStatus.textContent = 'Ảnh đăng ký đã được tải xuống.';
                                }
                            } catch (error) {
                                if (error && error.name !== 'AbortError') {
                                    console.error('Could not download visit registration card:', error);
                                    const downloadLink = document.createElement('a');
                                    downloadLink.href = downloadUrl;
                                    downloadLink.download = downloadFile.name;
                                    document.body.appendChild(downloadLink);
                                    downloadLink.click();
                                    downloadLink.remove();
                                    qrStatus.textContent = 'Đang mở ảnh đăng ký để bạn lưu.';
                                }
                            } finally {
                                downloadInProgress = false;
                            }
                        });

                        const escapeCalendarText = (value) => String(value)
                            .replace(/\\/g, '\\\\')
                            .replace(/\r?\n/g, '\\n')
                            .replace(/;/g, '\\;')
                            .replace(/,/g, '\\,');

                        const downloadCalendarEvent = () => {
                            const timeParts = visitTime.split(' - ');
                            const startClock = (timeParts[0] || '07:00').trim();
                            const endClock = (timeParts[1] || '09:00').trim();
                            const compactDate = visitDate.replace(/-/g, '');
                            const compactStart = startClock.replace(/:/g, '');
                            const compactEnd = endClock.replace(/:/g, '');
                            const stamp = new Date().toISOString().replace(/[-:]/g, '').replace(/\.\d{3}Z$/, 'Z');
                            const calendarContent = [
                                'BEGIN:VCALENDAR',
                                'VERSION:2.0',
                                'PRODID:-//Bao tang Khmer//Visit Registration//VI',
                                'CALSCALE:GREGORIAN',
                                'METHOD:PUBLISH',
                                'X-WR-TIMEZONE:Asia/Ho_Chi_Minh',
                                'BEGIN:VEVENT',
                                'UID:' + registrationCode + '@baotangkhmer.free.je',
                                'DTSTAMP:' + stamp,
                                'DTSTART;TZID=Asia/Ho_Chi_Minh:' + compactDate + 'T' + compactStart + '00',
                                'DTEND;TZID=Asia/Ho_Chi_Minh:' + compactDate + 'T' + compactEnd + '00',
                                'SUMMARY:' + escapeCalendarText('Tham quan Bảo tàng Văn hóa Dân tộc Khmer'),
                                'LOCATION:' + escapeCalendarText('Nguyễn Du, khóm 3, phường Nguyệt Hóa, tỉnh Vĩnh Long'),
                                'DESCRIPTION:' + escapeCalendarText('Mã đăng ký: ' + registrationCode + '\nGiờ tham quan: ' + visitTime),
                                'BEGIN:VALARM',
                                'TRIGGER:-PT30M',
                                'ACTION:DISPLAY',
                                'DESCRIPTION:' + escapeCalendarText('Sắp đến giờ tham quan bảo tàng'),
                                'END:VALARM',
                                'END:VEVENT',
                                'END:VCALENDAR',
                                ''
                            ].join('\r\n');

                            const calendarBlob = new Blob([calendarContent], { type: 'text/calendar;charset=utf-8' });
                            const calendarUrl = URL.createObjectURL(calendarBlob);
                            const calendarLink = document.createElement('a');
                            calendarLink.href = calendarUrl;
                            calendarLink.download = registrationCode + '-lich-tham-quan.ics';
                            document.body.appendChild(calendarLink);
                            calendarLink.click();
                            calendarLink.remove();
                            setTimeout(() => URL.revokeObjectURL(calendarUrl), 1000);
                            qrStatus.textContent = 'Đã tạo sự kiện lịch tham quan.';
                        };

                        const showCalendarPrompt = () => {
                            if (window.bootstrap && window.bootstrap.Modal) {
                                const modal = new window.bootstrap.Modal(calendarPromptModal);
                                modal.show();
                            } else if (window.confirm('Bạn có muốn thêm lịch tham quan vào lịch trên thiết bị không?')) {
                                downloadCalendarEvent();
                            }
                        };

                        calendarButton.addEventListener('click', downloadCalendarEvent);
                        confirmCalendarButton.addEventListener('click', () => {
                            downloadCalendarEvent();
                            if (window.bootstrap && window.bootstrap.Modal) {
                                window.bootstrap.Modal.getInstance(calendarPromptModal)?.hide();
                            }
                        });

                        prepareDownloadCard();
                        setTimeout(showCalendarPrompt, 350);
                    })();
                </script>
            <?php else: ?>
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><span data-machine-translate><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></span>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="card visit-registration-card visit-registration-form-card">
                <div class="card-body">
                    <div class="row g-4 g-xl-5">
                        <div class="col-12">
                            <div class="mb-4">
                                <p class="text-uppercase small fw-bold text-warning mb-2" data-machine-translate>Thông tin đăng ký</p>
                                <h2 class="h3 fw-bold mb-2" data-machine-translate>Đăng ký tham quan</h2>
                                <p class="text-muted mb-0" data-machine-translate>Vui lòng cung cấp thông tin để chúng tôi chuẩn bị đón tiếp.</p>
                            </div>
                            <form method="POST">
                        <div class="row g-2">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold"><span data-machine-translate>Họ và tên</span> <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control"
                                       placeholder="Nguyễn Văn A"
                                       data-machine-translate-attribute="placeholder"
                                       value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold"><span data-machine-translate>Số điện thoại</span> <span class="text-danger">*</span></label>
                                <input type="tel" name="phone" class="form-control"
                                       placeholder="0xxx xxx xxx"
                                       data-machine-translate-attribute="placeholder"
                                       maxlength="10"
                                       pattern="[0-9]{10}"
                                       title="Số điện thoại gồm đúng 10 chữ số"
                                       oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)"
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold"><span data-machine-translate>Số lượng người</span> <span class="text-danger">*</span></label>
                                <input type="number" name="group_size" class="form-control"
                                       min="1" max="50"
                                       title="Tối đa 50 người" data-machine-translate-attribute="title"
                                       value="<?= (int)($_POST['group_size'] ?? 1) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold"><span data-machine-translate>Ngày tham quan</span> <span class="text-danger">*</span></label>
                                <input type="date" name="visit_date" class="form-control"
                                       min="<?= date('Y-m-d') ?>"
                                       value="<?= htmlspecialchars($_POST['visit_date'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold"><span data-machine-translate>Giờ tham quan</span> <span class="text-danger">*</span></label>
                                <select name="visit_time" class="form-select" required>
                                    <option value="" data-machine-translate>-- Chọn giờ --</option>
                                    <option value="07:00 - 09:00" <?= (($_POST['visit_time'] ?? '') === '07:00 - 09:00') ? 'selected' : '' ?>>07:00 - 09:00</option>
                                    <option value="09:00 - 11:00" <?= (($_POST['visit_time'] ?? '') === '09:00 - 11:00') ? 'selected' : '' ?>>09:00 - 11:00</option>
                                    <option value="13:00 - 15:00" <?= (($_POST['visit_time'] ?? '') === '13:00 - 15:00') ? 'selected' : '' ?>>13:00 - 15:00</option>
                                    <option value="15:00 - 17:00" <?= (($_POST['visit_time'] ?? '') === '15:00 - 17:00') ? 'selected' : '' ?>>15:00 - 17:00</option>
                                </select>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold" data-machine-translate>Tỉnh/Thành phố</label>
                                <select name="organization" class="form-select">
                                    <option value="" data-machine-translate>-- Chọn tỉnh --</option>
                                    <?php
                                    $tinh_list = [
                                        'An Giang',
                                        'Cà Mau',
                                        'Cần Thơ',
                                        'Cao Bằng',
                                        'Đà Nẵng',
                                        'Đắk Lắk',
                                        'Điện Biên',
                                        'Đồng Nai',
                                        'Đồng Tháp',
                                        'Gia Lai',
                                        'Hà Nội',
                                        'Hải Phòng',
                                        'Khánh Hòa',
                                        'Lai Châu',
                                        'Lâm Đồng',
                                        'Lạng Sơn',
                                        'Lào Cai',
                                        'Nghệ An',
                                        'Ninh Bình',
                                        'Phú Thọ',
                                        'Quảng Ngãi',
                                        'Quảng Ninh',
                                        'Quảng Trị',
                                        'Sơn La',
                                        'Tây Ninh',
                                        'Thái Nguyên',
                                        'Thanh Hóa',
                                        'Thừa Thiên Huế',
                                        'TP. Hồ Chí Minh',
                                        'Tuyên Quang',
                                        'Vĩnh Long',
                                        'Bắc Ninh',
                                        'Hưng Yên',
                                    ];
                                    sort($tinh_list);
                                    foreach ($tinh_list as $tinh):
                                        $sel = (($_POST['organization'] ?? '') === $tinh) ? 'selected' : '';
                                        echo "<option value='$tinh' data-machine-translate $sel>$tinh</option>";
                                    endforeach;
                                    ?>
                                </select>
                            </div>
                            <div class="col-12 mb-4">
                                <label class="form-label fw-semibold" data-machine-translate>Ghi chú</label>
                                <textarea name="notes" class="form-control" rows="3"
                                          placeholder="Yêu cầu đặc biệt..." data-machine-translate-attribute="placeholder"><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-warning text-white btn-submit-visit px-5 py-2">
                            <i class="fas fa-paper-plane me-2"></i><span data-machine-translate>Gửi đăng ký</span>
                        </button>
                    </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
