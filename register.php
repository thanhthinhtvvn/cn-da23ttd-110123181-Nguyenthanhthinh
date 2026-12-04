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

<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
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
                <section id="registrationSuccessCard" class="card border-0 shadow-sm text-center">
                    <div class="card-header bg-success text-white py-3">
                        <h1 class="h4 mb-0"><i class="fas fa-circle-check me-2"></i>Đăng ký thành công</h1>
                    </div>
                    <div class="card-body p-4">
                        <p class="mb-1">Mã đăng ký của bạn</p>
                        <p class="fs-4 fw-bold text-warning mb-3"><?= htmlspecialchars($registrationCode, ENT_QUOTES, 'UTF-8') ?></p>
                        <div id="registrationQr" class="d-inline-block border rounded p-2 mb-3"
                             role="img" aria-label="Mã QR chứa thông tin đăng ký tham quan"></div>
                        <p id="registrationQrStatus" class="small text-muted mb-3" role="status" aria-live="polite">
                            Đang tạo mã QR...
                        </p>
                        <p class="text-muted mb-3">Khi quét mã sẽ hiện thông tin đăng ký. Chỉ chia sẻ mã này với nhân viên bảo tàng.</p>
                        <div class="d-flex flex-wrap justify-content-center gap-2">
                            <button id="downloadRegistrationCard" class="btn btn-outline-success" type="button" disabled>
                                <i class="fas fa-download me-1"></i>Tải ảnh đăng ký
                            </button>
                            <a class="btn btn-warning text-white" href="index.php">Về trang chủ</a>
                        </div>
                    </div>
                </section>
                <script src="includes/html2canvas.min.js"></script>
                <script src="includes/qrcodejs.js"></script>
                <script>
                    (() => {
                        const successCard = document.getElementById('registrationSuccessCard');
                        const qrContainer = document.getElementById('registrationQr');
                        const qrStatus = document.getElementById('registrationQrStatus');
                        const downloadButton = document.getElementById('downloadRegistrationCard');
                        const registrationCode = <?= json_encode($registrationCode, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
                        const qrPayload = <?= json_encode($registrationQrPayload, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;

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
                            downloadButton.disabled = false;
                            qrStatus.textContent = 'Quét mã để xem thông tin đăng ký.';
                        } catch (error) {
                            console.error('Could not generate visit registration QR:', error);
                            qrStatus.textContent = 'Không thể tạo mã QR lúc này. Vui lòng chụp màn hình mã đăng ký để lưu lại.';
                            return;
                        }

                        let downloadInProgress = false;
                        downloadButton.addEventListener('click', async () => {
                            if (downloadInProgress) {
                                return;
                            }
                            if (typeof html2canvas !== 'function') {
                                qrStatus.textContent = 'Không tải được công cụ tạo ảnh. Vui lòng tải lại trang và thử lại.';
                                return;
                            }

                            downloadInProgress = true;
                            if (document.activeElement === downloadButton) {
                                downloadButton.blur();
                            }

                            try {
                                const qrImage = qrContainer.querySelector('img');
                                if (qrImage && !qrImage.complete) {
                                    await new Promise((resolve, reject) => {
                                        qrImage.addEventListener('load', resolve, { once: true });
                                        qrImage.addEventListener('error', reject, { once: true });
                                    });
                                }
                                const cardCanvas = await html2canvas(successCard, {
                                    backgroundColor: '#ffffff',
                                    logging: false,
                                    scale: 2,
                                    useCORS: true
                                });
                                const downloadLink = document.createElement('a');
                                downloadLink.href = cardCanvas.toDataURL('image/png');
                                downloadLink.download = registrationCode + '-dang-ky-tham-quan.png';
                                downloadLink.click();
                            } catch (error) {
                                console.error('Could not capture visit registration card:', error);
                                qrStatus.textContent = 'Không thể tải ảnh khung đăng ký. Vui lòng thử lại.';
                            } finally {
                                downloadInProgress = false;
                            }
                        });
                    })();
                </script>
            <?php else: ?>
            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show">
                <i class="fas fa-exclamation-circle me-2"></i><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="card shadow-sm border-0">
                <div class="card-header bg-primary-custom text-white py-3">
                    <h5 class="mb-0"><i class="fas fa-edit me-2"></i>Thông tin đăng ký</h5>
                </div>
                <div class="card-body p-4">
                    <form method="POST">
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Họ và tên <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control"
                                       placeholder="Nguyễn Văn A"
                                       value="<?= htmlspecialchars($_POST['full_name'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Số điện thoại <span class="text-danger">*</span></label>
                                <input type="tel" name="phone" class="form-control"
                                       placeholder="0xxx xxx xxx"
                                       maxlength="10"
                                       pattern="[0-9]{10}"
                                       title="Số điện thoại gồm đúng 10 chữ số"
                                       oninput="this.value=this.value.replace(/[^0-9]/g,'').slice(0,10)"
                                       value="<?= htmlspecialchars($_POST['phone'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Số lượng người <span class="text-danger">*</span></label>
                                <input type="number" name="group_size" class="form-control"
                                       min="1" max="50"
                                       title="Tối đa 50 người"
                                       value="<?= (int)($_POST['group_size'] ?? 1) ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Ngày tham quan <span class="text-danger">*</span></label>
                                <input type="date" name="visit_date" class="form-control"
                                       min="<?= date('Y-m-d') ?>"
                                       value="<?= htmlspecialchars($_POST['visit_date'] ?? '') ?>" required>
                            </div>
                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold">Giờ tham quan <span class="text-danger">*</span></label>
                                <select name="visit_time" class="form-select" required>
                                    <option value="">-- Chọn giờ --</option>
                                    <option value="07:00 - 09:00" <?= (($_POST['visit_time'] ?? '') === '07:00 - 09:00') ? 'selected' : '' ?>>07:00 - 09:00</option>
                                    <option value="09:00 - 11:00" <?= (($_POST['visit_time'] ?? '') === '09:00 - 11:00') ? 'selected' : '' ?>>09:00 - 11:00</option>
                                    <option value="13:00 - 15:00" <?= (($_POST['visit_time'] ?? '') === '13:00 - 15:00') ? 'selected' : '' ?>>13:00 - 15:00</option>
                                    <option value="15:00 - 17:00" <?= (($_POST['visit_time'] ?? '') === '15:00 - 17:00') ? 'selected' : '' ?>>15:00 - 17:00</option>
                                </select>
                            </div>
                            <div class="col-12 mb-3">
                                <label class="form-label fw-semibold">Tỉnh/Thành phố</label>
                                <select name="organization" class="form-select">
                                    <option value="">-- Chọn tỉnh --</option>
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
                                        echo "<option value='$tinh' $sel>$tinh</option>";
                                    endforeach;
                                    ?>
                                </select>
                            </div>
                            <div class="col-12 mb-4">
                                <label class="form-label fw-semibold">Ghi chú</label>
                                <textarea name="notes" class="form-control" rows="3"
                                          placeholder="Yêu cầu đặc biệt..."><?= htmlspecialchars($_POST['notes'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-primary-custom px-5 py-2">
                            <i class="fas fa-paper-plane me-2"></i>Gửi đăng ký
                        </button>
                    </form>
                </div>
            </div>
            <?php endif; ?>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
