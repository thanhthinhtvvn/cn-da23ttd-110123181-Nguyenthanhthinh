<?php
session_start();
require_once '../config/db.php';
require_once '../config/mail.php';
require_once '../phpmailer/PHPMailer.php';
require_once '../phpmailer/SMTP.php';
require_once '../phpmailer/Exception.php';

if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');

$storageReady = $conn->query(
    "CREATE TABLE IF NOT EXISTS admin_password_reset_codes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        admin_id INT NOT NULL UNIQUE,
        code_hash VARCHAR(255) NOT NULL,
        expires_at DATETIME NOT NULL,
        attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        last_sent_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        CONSTRAINT fk_admin_password_reset_codes_admin
            FOREIGN KEY (admin_id) REFERENCES admins(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$step = 1;
$error = '';
$message = '';

if (!is_string($_SESSION['admin_reset_csrf'] ?? null)) {
    $_SESSION['admin_reset_csrf'] = bin2hex(random_bytes(32));
}

if (isset($_GET['restart'])) {
    unset(
        $_SESSION['admin_reset_token_hash'],
        $_SESSION['admin_reset_cancel_token_hash'],
        $_SESSION['admin_reset_pending_admin_id'],
        $_SESSION['admin_reset_verified_admin_id'],
        $_SESSION['admin_reset_verified_at']
    );
    $_SESSION['admin_reset_csrf'] = bin2hex(random_bytes(32));
}

$pendingAdminId = filter_var(
    $_SESSION['admin_reset_pending_admin_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$verifiedAdminId = filter_var(
    $_SESSION['admin_reset_verified_admin_id'] ?? null,
    FILTER_VALIDATE_INT,
    ['options' => ['min_range' => 1]]
);
$verifiedAt = filter_var($_SESSION['admin_reset_verified_at'] ?? null, FILTER_VALIDATE_INT);

if ($verifiedAdminId !== false && $verifiedAt !== false && $verifiedAt >= time() - 600) {
    $step = 3;
} elseif ($pendingAdminId !== false) {
    $step = 2;
} else {
    unset(
        $_SESSION['admin_reset_token_hash'],
        $_SESSION['admin_reset_cancel_token_hash'],
        $_SESSION['admin_reset_pending_admin_id'],
        $_SESSION['admin_reset_verified_admin_id'],
        $_SESSION['admin_reset_verified_at']
    );
}

if (!$storageReady) {
    error_log('Could not initialize admin password reset code storage: ' . $conn->error);
    $error = 'Chức năng khôi phục mật khẩu hiện chưa khả dụng. Vui lòng liên hệ quản trị hệ thống.';
}

if ($storageReady && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['request_reset'])) {
    $username = is_string($_POST['username'] ?? null) ? trim($_POST['username']) : '';
    $email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    $step = 2;
    $message = 'Nếu tên đăng nhập và email khớp tài khoản quản trị, mã xác minh sẽ được gửi đến email đó.';
    unset(
        $_SESSION['admin_reset_pending_admin_id'],
        $_SESSION['admin_reset_verified_admin_id'],
        $_SESSION['admin_reset_verified_at']
    );

    if (!is_string($csrfToken) || !hash_equals($_SESSION['admin_reset_csrf'], $csrfToken)) {
        $error = 'Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.';
        $message = '';
        $step = 1;
    } elseif ($username === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Vui lòng nhập tên đăng nhập và địa chỉ email hợp lệ.';
        $message = '';
        $step = 1;
    } else {
        try {
            $adminQuery = $conn->prepare('SELECT id, full_name, email FROM admins WHERE username = ? LIMIT 1');
            if (!$adminQuery) {
                throw new mysqli_sql_exception($conn->error);
            }
            $adminQuery->bind_param('s', $username);
            $adminQuery->execute();
            $admin = $adminQuery->get_result()->fetch_assoc();
            $adminQuery->close();

            $adminEmail = is_string($admin['email'] ?? null) ? trim($admin['email']) : '';
            if ($admin && filter_var($adminEmail, FILTER_VALIDATE_EMAIL)
                && strcasecmp($adminEmail, $email) === 0) {
                $adminId = (int) $admin['id'];
                $rateLimitQuery = $conn->prepare(
                    'SELECT id FROM admin_password_reset_codes
                     WHERE admin_id = ? AND last_sent_at >= DATE_SUB(NOW(), INTERVAL 1 MINUTE)
                     LIMIT 1'
                );
                if (!$rateLimitQuery) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $rateLimitQuery->bind_param('i', $adminId);
                $rateLimitQuery->execute();
                $recentRequest = $rateLimitQuery->get_result()->num_rows > 0;
                $rateLimitQuery->close();

                if (!$recentRequest) {
                    $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
                    $codeHash = password_hash($code, PASSWORD_DEFAULT);
                    if ($codeHash === false) {
                        throw new RuntimeException('Could not hash the admin password reset code.');
                    }

                    $saveCodeQuery = $conn->prepare(
                        'INSERT INTO admin_password_reset_codes
                            (admin_id, code_hash, expires_at, attempts, created_at, last_sent_at)
                         VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 10 MINUTE), 0, NOW(), NOW())
                         ON DUPLICATE KEY UPDATE
                            code_hash = VALUES(code_hash),
                            expires_at = VALUES(expires_at),
                            attempts = 0,
                            created_at = NOW(),
                            last_sent_at = NOW()'
                    );
                    if (!$saveCodeQuery) {
                        throw new mysqli_sql_exception($conn->error);
                    }
                    $saveCodeQuery->bind_param('is', $adminId, $codeHash);
                    $saveCodeQuery->execute();
                    $saveCodeQuery->close();

                    try {
                        $mail = new \PHPMailer\PHPMailer\PHPMailer(true);
                        $mail->isSMTP();
                        $mail->Host = MAIL_HOST;
                        $mail->SMTPAuth = true;
                        $mail->Username = MAIL_USERNAME;
                        $mail->Password = MAIL_PASSWORD;
                        $mail->SMTPSecure = \PHPMailer\PHPMailer\PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = MAIL_PORT;
                        $mail->CharSet = 'UTF-8';
                        $mail->setFrom(MAIL_USERNAME, MAIL_FROM_NAME);
                        $mail->addAddress($adminEmail, $admin['full_name']);
                        $mail->Subject = 'Mã xác minh đặt lại mật khẩu - Bảo tàng Khmer';
                        $safeName = htmlspecialchars((string) $admin['full_name'], ENT_QUOTES, 'UTF-8');
                        $safeCode = htmlspecialchars($code, ENT_QUOTES, 'UTF-8');
                        $mail->isHTML(true);
                        $mail->Body = "<p>Xin chào {$safeName},</p>"
                            . '<p>Bạn vừa yêu cầu đặt lại mật khẩu quản trị. Mã xác minh của bạn là:</p>'
                            . '<p style="font-size:28px;font-weight:bold;letter-spacing:8px;color:#8b1a1a;">' . $safeCode . '</p>'
                            . '<p>Mã có hiệu lực trong 10 phút và tối đa 5 lần nhập. Nếu bạn không yêu cầu, hãy bỏ qua email này.</p>';
                        $mail->AltBody = "Xin chào {$admin['full_name']},\n\n"
                            . "Bạn vừa yêu cầu đặt lại mật khẩu quản trị. Mã xác minh của bạn là: {$code}\n\n"
                            . "Mã có hiệu lực trong 10 phút và tối đa 5 lần nhập. Nếu bạn không yêu cầu, hãy bỏ qua email này.";
                        $mail->send();
                        $_SESSION['admin_reset_pending_admin_id'] = $adminId;
                    } catch (\PHPMailer\PHPMailer\Exception $mailError) {
                        $deleteCodeQuery = $conn->prepare(
                            'DELETE FROM admin_password_reset_codes WHERE admin_id = ? AND code_hash = ?'
                        );
                        if ($deleteCodeQuery) {
                            $deleteCodeQuery->bind_param('is', $adminId, $codeHash);
                            $deleteCodeQuery->execute();
                            $deleteCodeQuery->close();
                        } else {
                            error_log('Could not remove unsent admin password reset code: ' . $conn->error);
                        }
                        error_log('Admin password reset code email failed: ' . $mailError->getMessage());
                    }
                } else {
                    $_SESSION['admin_reset_pending_admin_id'] = $adminId;
                }
            }
        } catch (mysqli_sql_exception $databaseError) {
            error_log('Admin password reset request failed: ' . $databaseError->getMessage());
            $error = 'Không thể xử lý yêu cầu lúc này. Vui lòng thử lại sau.';
            $message = '';
            $step = 1;
        } catch (RuntimeException $runtimeError) {
            error_log('Admin password reset code could not be created: ' . $runtimeError->getMessage());
            $error = 'Không thể tạo mã xác minh lúc này. Vui lòng liên hệ quản trị hệ thống.';
            $message = '';
            $step = 1;
        }
    }
}

if ($storageReady && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['verify_code'])) {
    $code = is_string($_POST['verification_code'] ?? null)
        ? trim($_POST['verification_code'])
        : '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    $pendingAdminId = filter_var(
        $_SESSION['admin_reset_pending_admin_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $step = 2;

    if (!is_string($csrfToken) || !hash_equals($_SESSION['admin_reset_csrf'], $csrfToken)) {
        $error = 'Yêu cầu không hợp lệ. Vui lòng tải lại trang và thử lại.';
        $step = 1;
    } elseif (!preg_match('/\A\d{6}\z/', $code)) {
        $error = 'Vui lòng nhập mã xác minh gồm 6 chữ số.';
    } elseif ($pendingAdminId === false) {
        $error = 'Mã xác minh không hợp lệ hoặc đã hết hạn. Vui lòng gửi yêu cầu mới.';
    } else {
        try {
            $conn->begin_transaction();
            $codeQuery = $conn->prepare(
                'SELECT code_hash, attempts, expires_at > NOW() AS is_unexpired
                 FROM admin_password_reset_codes
                 WHERE admin_id = ? LIMIT 1 FOR UPDATE'
            );
            if (!$codeQuery) {
                throw new mysqli_sql_exception($conn->error);
            }
            $codeQuery->bind_param('i', $pendingAdminId);
            $codeQuery->execute();
            $resetCode = $codeQuery->get_result()->fetch_assoc();
            $codeQuery->close();

            if (!$resetCode || (int) $resetCode['is_unexpired'] !== 1
                || (int) $resetCode['attempts'] >= 5) {
                $conn->rollback();
                $error = 'Mã xác minh không hợp lệ, đã hết hạn hoặc hết lượt thử. Vui lòng gửi yêu cầu mới.';
            } elseif (!password_verify($code, $resetCode['code_hash'])) {
                $attemptQuery = $conn->prepare(
                    'UPDATE admin_password_reset_codes
                     SET attempts = attempts + 1
                     WHERE admin_id = ? AND attempts < 5'
                );
                if (!$attemptQuery) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $attemptQuery->bind_param('i', $pendingAdminId);
                $attemptQuery->execute();
                $attemptQuery->close();
                $conn->commit();
                $error = 'Mã xác minh không đúng. Vui lòng kiểm tra email và thử lại.';
            } else {
                $consumeQuery = $conn->prepare(
                    'UPDATE admin_password_reset_codes SET attempts = 5 WHERE admin_id = ?'
                );
                if (!$consumeQuery) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $consumeQuery->bind_param('i', $pendingAdminId);
                $consumeQuery->execute();
                $consumeQuery->close();
                $conn->commit();

                session_regenerate_id(true);
                $_SESSION['admin_reset_verified_admin_id'] = (int) $pendingAdminId;
                $_SESSION['admin_reset_verified_at'] = time();
                unset($_SESSION['admin_reset_pending_admin_id']);
                $_SESSION['admin_reset_csrf'] = bin2hex(random_bytes(32));
                $step = 3;
            }
        } catch (mysqli_sql_exception $databaseError) {
            $conn->rollback();
            error_log('Admin password reset code verification failed: ' . $databaseError->getMessage());
            $error = 'Không thể xác minh mã lúc này. Vui lòng thử lại sau.';
        }
    }
}

if ($storageReady && $_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reset'])) {
    $newPass = is_string($_POST['new_password'] ?? null) ? $_POST['new_password'] : '';
    $confirmPass = is_string($_POST['confirm_password'] ?? null) ? $_POST['confirm_password'] : '';
    $csrfToken = $_POST['csrf_token'] ?? '';
    $verifiedAdminId = filter_var(
        $_SESSION['admin_reset_verified_admin_id'] ?? null,
        FILTER_VALIDATE_INT,
        ['options' => ['min_range' => 1]]
    );
    $verifiedAt = filter_var($_SESSION['admin_reset_verified_at'] ?? null, FILTER_VALIDATE_INT);
    $step = 3;

    if (!is_string($csrfToken) || !hash_equals($_SESSION['admin_reset_csrf'], $csrfToken)) {
        $error = 'Yêu cầu không hợp lệ. Vui lòng gửi lại mã xác minh.';
        unset($_SESSION['admin_reset_verified_admin_id'], $_SESSION['admin_reset_verified_at']);
        $step = 1;
    } elseif (strlen($newPass) < 6) {
        $error = 'Mật khẩu tối thiểu 6 ký tự.';
    } elseif ($newPass !== $confirmPass) {
        $error = 'Mật khẩu xác nhận không khớp.';
    } elseif ($verifiedAdminId === false || $verifiedAt === false || $verifiedAt < time() - 600) {
        $error = 'Phiên xác minh hết hạn. Vui lòng gửi yêu cầu mã mới.';
        unset($_SESSION['admin_reset_verified_admin_id'], $_SESSION['admin_reset_verified_at']);
        $step = 1;
    } else {
        try {
            $conn->begin_transaction();
            $adminQuery = $conn->prepare('SELECT id FROM admins WHERE id = ? LIMIT 1 FOR UPDATE');
            if (!$adminQuery) {
                throw new mysqli_sql_exception($conn->error);
            }
            $adminQuery->bind_param('i', $verifiedAdminId);
            $adminQuery->execute();
            $admin = $adminQuery->get_result()->fetch_assoc();
            $adminQuery->close();

            if (!$admin) {
                $conn->rollback();
                unset($_SESSION['admin_reset_verified_admin_id'], $_SESSION['admin_reset_verified_at']);
                $error = 'Tài khoản không còn tồn tại. Vui lòng liên hệ quản trị hệ thống.';
                $step = 1;
            } else {
                $hashedPassword = password_hash($newPass, PASSWORD_DEFAULT);
                if ($hashedPassword === false) {
                    throw new RuntimeException('Could not hash the new admin password.');
                }

                $passwordQuery = $conn->prepare('UPDATE admins SET password = ? WHERE id = ?');
                if (!$passwordQuery) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $passwordQuery->bind_param('si', $hashedPassword, $verifiedAdminId);
                $passwordQuery->execute();
                $passwordQuery->close();

                $deleteQuery = $conn->prepare('DELETE FROM admin_password_reset_codes WHERE admin_id = ?');
                if (!$deleteQuery) {
                    throw new mysqli_sql_exception($conn->error);
                }
                $deleteQuery->bind_param('i', $verifiedAdminId);
                $deleteQuery->execute();
                $deleteQuery->close();
                $conn->commit();

                unset(
                    $_SESSION['admin_reset_verified_admin_id'],
                    $_SESSION['admin_reset_verified_at'],
                    $_SESSION['admin_reset_pending_admin_id'],
                    $_SESSION['admin_reset_csrf']
                );
                session_regenerate_id(true);
                $step = 4;
            }
        } catch (mysqli_sql_exception $databaseError) {
            $conn->rollback();
            error_log('Admin password reset failed: ' . $databaseError->getMessage());
            $error = 'Không thể đặt lại mật khẩu lúc này. Vui lòng thử lại sau.';
            $step = 3;
        } catch (RuntimeException $runtimeError) {
            $conn->rollback();
            error_log('Admin password reset password hashing failed: ' . $runtimeError->getMessage());
            $error = 'Không thể đặt lại mật khẩu lúc này. Vui lòng thử lại sau.';
            $step = 3;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quên mật khẩu - Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../includes/page-transition.css">
    <style>
        :root {
            color-scheme: light;
            --reset-red: #8b1a1a;
            --reset-gold: #d8a63b;
            --reset-ink: #24160f;
        }
        * { box-sizing: border-box; }
        body {
            position: relative;
            isolation: isolate;
            min-height: 100vh;
            margin: 0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            background:
                radial-gradient(circle at 10% 15%, rgba(255, 225, 146, .7), transparent 28%),
                radial-gradient(circle at 88% 85%, rgba(139, 26, 26, .22), transparent 32%),
                #f6efe2;
            padding: 5rem 1.25rem 2rem;
        }
        body::before,
        body::after {
            position: fixed;
            z-index: -1;
            width: 280px;
            height: 280px;
            border: 1px solid rgba(139, 26, 26, .12);
            border-radius: 50%;
            content: "";
        }
        body::before { top: -150px; left: -90px; }
        body::after { right: -120px; bottom: -170px; }
        .reset-shell {
            width: min(980px, 100%);
            min-height: 630px;
            display: grid;
            grid-template-columns: minmax(0, 1fr) minmax(390px, 1fr);
            overflow: hidden;
            border: 1px solid rgba(139, 26, 26, .14);
            border-radius: 28px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(83, 48, 21, .18);
        }
        .reset-visual {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 54px 42px;
            background: linear-gradient(145deg, rgba(139, 26, 26, .95), rgba(84, 24, 20, .98));
            color: #fff;
        }
        .reset-visual::before,
        .reset-visual::after {
            position: absolute;
            border-radius: 50%;
            content: "";
        }
        .reset-visual::before {
            width: 330px;
            height: 330px;
            top: -145px;
            right: -95px;
            background: rgba(255, 213, 120, .15);
        }
        .reset-visual::after {
            width: 230px;
            height: 230px;
            left: -100px;
            bottom: -120px;
            border: 42px solid rgba(255, 255, 255, .06);
        }
        .visual-content {
            position: relative;
            z-index: 1;
            width: min(360px, 100%);
            text-align: center;
        }
        .mask-stage {
            position: relative;
            width: 270px;
            height: 270px;
            margin: 0 auto 24px;
            display: grid;
            place-items: center;
            border-radius: 38% 62% 51% 49% / 45% 43% 57% 55%;
            background: rgba(255, 246, 223, .97);
            box-shadow: 0 24px 50px rgba(53, 17, 13, .28);
            animation: mask-arrive .7s ease-out both;
        }
        .mask-stage::before,
        .mask-stage::after {
            position: absolute;
            width: 38px;
            height: 38px;
            border-radius: 10px;
            content: "";
        }
        .mask-stage::before {
            top: 28px;
            left: 30px;
            background: var(--reset-gold);
            transform: rotate(18deg);
        }
        .mask-stage::after {
            right: 24px;
            bottom: 32px;
            background: #2f7657;
            transform: rotate(-22deg);
        }
        .chhan-mask {
            width: 178px;
            height: 178px;
            filter: drop-shadow(0 14px 16px rgba(64, 27, 12, .25));
        }
        .chhan-mask [data-chhan-angry-eyebrows],
        .chhan-mask [data-chhan-angry-mouth] {
            opacity: 0;
            transition: opacity .2s ease;
        }
        .mask-stage.is-angry .chhan-mask [data-chhan-angry-eyebrows],
        .mask-stage.is-angry .chhan-mask [data-chhan-angry-mouth] {
            opacity: 1;
        }
        .mask-stage.is-angry .chhan-mask [data-chhan-normal-mouth] {
            opacity: 0;
        }
        .mask-stage.is-angry .chhan-mask {
            animation: angry-shake .18s ease-in-out 3;
        }
        @keyframes angry-shake {
            0%, 100% { transform: translateX(0); }
            50% { transform: translateX(4px); }
        }
        .visual-content h1 {
            margin: 0;
            font-size: clamp(26px, 4vw, 34px);
            line-height: 1.25;
            font-weight: 800;
        }
        .visual-content p {
            max-width: 340px;
            margin: 14px auto 0;
            color: rgba(255, 255, 255, .78);
            line-height: 1.65;
        }
        .reset-panel {
            display: flex;
            align-items: center;
            padding: 42px clamp(32px, 6vw, 62px);
            background: #fff;
        }
        .reset-content {
            width: 100%;
            max-width: 390px;
            margin: 0 auto;
        }
        .reset-steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            margin: 0 0 26px;
            padding: 0;
            list-style: none;
        }
        .reset-steps li {
            position: relative;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 6px;
            color: #9b918b;
            font-size: .66rem;
            font-weight: 600;
            text-align: center;
        }
        .reset-steps li:not(:last-child)::after {
            position: absolute;
            z-index: 0;
            top: 16px;
            left: calc(50% + 20px);
            right: calc(-50% + 20px);
            height: 1px;
            background: #ded8d1;
            content: "";
        }
        .step-number {
            position: relative;
            z-index: 1;
            display: grid;
            width: 32px;
            height: 32px;
            place-items: center;
            border: 1px solid #ded8d1;
            border-radius: 50%;
            background: #fff;
            color: #786d66;
            font-size: .78rem;
        }
        .reset-steps .active { color: var(--reset-red); }
        .reset-steps .active .step-number {
            border-color: var(--reset-red);
            background: var(--reset-red);
            color: #fff;
        }
        .reset-steps .done .step-number {
            border-color: #2f7657;
            background: #2f7657;
            color: #fff;
        }
        .section-heading { margin-bottom: 20px; }
        .section-heading .eyebrow {
            margin: 0 0 5px;
            color: var(--reset-red);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .section-heading h2 {
            margin: 0;
            color: var(--reset-ink);
            font-size: 1.55rem;
            font-weight: 800;
        }
        .section-heading p {
            margin: 8px 0 0;
            color: #746b65;
            font-size: .9rem;
            line-height: 1.55;
        }
        .reset-alert {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            margin-bottom: 20px;
            padding: 13px 15px;
            border: 1px solid #ecd8a7;
            border-radius: 10px;
            background: #fff8e8;
            color: #705e34;
            font-size: .88rem;
            line-height: 1.5;
        }
        .reset-alert i { margin-top: 3px; color: #b17a16; }
        .reset-alert.error {
            border-color: #efc1c1;
            background: #fff3f3;
            color: #812929;
        }
        .reset-alert.error i { color: #b42323; }
        .reset-content .form-label {
            margin-bottom: 7px;
            color: #3e3029;
            font-size: .88rem;
            font-weight: 650;
        }
        .reset-content .input-group {
            border: 1px solid #ded8d1;
            border-radius: 12px;
            background: #fbfaf8;
            transition: border-color .2s ease, box-shadow .2s ease;
        }
        .reset-content .input-group:focus-within {
            border-color: var(--reset-red);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(139, 26, 26, .09);
        }
        .reset-content .input-group-text,
        .reset-content .form-control {
            min-height: 50px;
            border: 0;
            background: transparent;
            color: #493a32;
            box-shadow: none;
        }
        .reset-content .input-group-text {
            padding-left: 16px;
            color: #9b8e86;
        }
        .reset-content .form-control {
            padding: 12px 14px 12px 8px;
        }
        .reset-content .form-control::placeholder { color: #aca19b; }
        .reset-content .form-text { color: #857a73; }
        .otp-code-input {
            max-width: 320px;
            height: 56px;
            margin: 0 auto;
            border: 1px solid #ded8d1 !important;
            border-radius: 12px;
            text-align: center;
            font-size: 1.35rem;
            font-weight: 750;
            letter-spacing: .35em;
        }
        .otp-code-input:focus {
            border-color: var(--reset-red) !important;
            box-shadow: 0 0 0 4px rgba(139, 26, 26, .09);
        }
        .reset-content .btn-outline-secondary {
            border: 0;
            background: transparent;
            color: #9b8e86;
        }
        .reset-content .btn-outline-secondary:hover { color: var(--reset-red); }
        .btn-main {
            width: 100%;
            min-height: 52px;
            border: 0;
            border-radius: 12px;
            background: linear-gradient(135deg, #9d2722, #741414);
            color: #fff;
            font-weight: 700;
            box-shadow: 0 10px 24px rgba(139, 26, 26, .22);
            transition: transform .2s ease, box-shadow .2s ease;
        }
        .btn-main:hover {
            transform: translateY(-2px);
            box-shadow: 0 14px 28px rgba(139, 26, 26, .28);
            color: #fff;
        }
        .reset-slider {
            position: relative;
            width: 100%;
            min-height: 52px;
            overflow: hidden;
            border-radius: 12px;
            background: #f1ece6;
            box-shadow: 0 10px 24px rgba(139, 26, 26, .16);
        }
        .reset-slider input {
            width: 100%;
            height: 52px;
            margin: 0;
            appearance: none;
            -webkit-appearance: none;
            cursor: grab;
            border: 0;
            border-radius: 12px;
            background:
                linear-gradient(
                    to right,
                    #741414 0 var(--slide-progress, 0%),
                    #9d2722 var(--slide-progress, 0%) 100%
                );
            touch-action: pan-y;
        }
        .reset-slider input:active { cursor: grabbing; }
        .reset-slider input:focus-visible {
            outline: 3px solid rgba(139, 26, 26, .28);
            outline-offset: 3px;
        }
        .reset-slider input::-webkit-slider-runnable-track {
            height: 52px;
            border-radius: 12px;
            background: transparent;
        }
        .reset-slider input::-webkit-slider-thumb {
            width: 52px;
            height: 52px;
            margin-top: 0;
            appearance: none;
            -webkit-appearance: none;
            border: 4px solid #fff;
            border-radius: 12px;
            background:
                #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M3 11l18-8-7 18-4-7-7-3Zm7 3l5-5' fill='none' stroke='%238b1a1a' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")
                center / 27px no-repeat;
            box-shadow: 0 4px 14px rgba(73, 20, 16, .28);
        }
        .reset-slider input::-moz-range-track {
            height: 52px;
            border-radius: 12px;
            background: transparent;
        }
        .reset-slider input::-moz-range-thumb {
            width: 44px;
            height: 44px;
            border: 4px solid #fff;
            border-radius: 12px;
            background:
                #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M3 11l18-8-7 18-4-7-7-3Zm7 3l5-5' fill='none' stroke='%238b1a1a' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")
                center / 27px no-repeat;
            box-shadow: 0 4px 14px rgba(73, 20, 16, .28);
        }
        .reset-slider.is-dragging {
            box-shadow:
                0 10px 24px rgba(139, 26, 26, .16),
                0 0 0 4px rgba(216, 166, 59, .28);
        }
        .reset-slider input.is-unlocked {
            background: #2f7657;
        }
        .reset-slider input.is-unlocked::-webkit-slider-thumb {
            background:
                #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M5 12l4 4L19 6' fill='none' stroke='%232f7657' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")
                center / 27px no-repeat;
        }
        .reset-slider input.is-unlocked::-moz-range-thumb {
            background:
                #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M5 12l4 4L19 6' fill='none' stroke='%232f7657' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")
                center / 27px no-repeat;
        }
        .back-link {
            margin-top: 24px;
            padding-top: 20px;
            border-top: 1px solid #eee8e2;
            text-align: center;
        }
        .back-link a {
            color: #746b65;
            font-size: .88rem;
            text-decoration: none;
        }
        .back-link a:hover { color: var(--reset-red); }
        .success-state { padding: 8px 0 2px; text-align: center; }
        .success-icon {
            display: grid;
            width: 72px;
            height: 72px;
            margin: 0 auto 15px;
            place-items: center;
            border: 1px solid #b9d9bd;
            border-radius: 50%;
            background: #edf8ef;
            color: #2f7657;
            font-size: 2rem;
        }
        @keyframes mask-arrive {
            from { opacity: 0; transform: translateY(14px) scale(.92); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @media (max-width: 820px) {
            body { padding: 4.5rem 1rem 1.5rem; }
            .reset-shell {
                max-width: 540px;
                grid-template-columns: 1fr;
            }
            .reset-visual {
                min-height: 330px;
                padding: 38px 28px;
            }
            .mask-stage {
                width: 190px;
                height: 190px;
                margin-bottom: 18px;
            }
            .chhan-mask {
                width: 128px;
                height: 128px;
            }
            .visual-content p { display: none; }
            .reset-panel { padding: 42px 28px; }
        }
        @media (max-width: 480px) {
            body { padding: 4.25rem .75rem 1rem; }
            .reset-shell { border-radius: 20px; }
            .reset-visual { min-height: 290px; padding: 28px 20px; }
            .mask-stage {
                width: 160px;
                height: 160px;
            }
            .chhan-mask {
                width: 108px;
                height: 108px;
            }
            .visual-content h1 { font-size: 24px; }
            .reset-panel { padding: 34px 22px; }
            .section-heading h2 { font-size: 1.35rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .mask-stage,
            .btn-main { animation: none; transition: none; }
        }
    </style>
</head>
<body>
<select class="form-select form-select-sm position-fixed top-0 end-0 m-3 w-auto" data-site-language aria-label="Chọn ngôn ngữ">
    <option value="vi">Tiếng Việt</option>
    <option value="en">English</option>
    <option value="km">ភាសាខ្មែរ</option>
</select>
<main class="reset-shell">
    <section class="reset-visual" aria-label="Khôi phục mật khẩu quản trị">
        <div class="visual-content">
            <div class="mask-stage">
                <?php include '../includes/chhan-mask.php'; ?>
            </div>
            <h1>Khôi phục mật khẩu</h1>
        </div>
    </section>

    <section class="reset-panel">
        <div class="reset-content">

        <ol class="reset-steps" aria-label="Các bước khôi phục mật khẩu">
            <li class="<?php echo $step === 1 ? 'active' : ($step > 1 ? 'done' : ''); ?>">
                <span class="step-number"><?php echo $step > 1 ? '<i class="fas fa-check"></i>' : '1'; ?></span>
                <span>Tài khoản</span>
            </li>
            <li class="<?php echo $step === 2 ? 'active' : ($step > 2 ? 'done' : ''); ?>">
                <span class="step-number"><?php echo $step > 2 ? '<i class="fas fa-check"></i>' : '2'; ?></span>
                <span>Mã xác minh</span>
            </li>
            <li class="<?php echo $step === 3 ? 'active' : ($step > 3 ? 'done' : ''); ?>">
                <span class="step-number"><?php echo $step > 3 ? '<i class="fas fa-check"></i>' : '3'; ?></span>
                <span>Mật khẩu</span>
            </li>
            <li class="<?php echo $step === 4 ? 'active' : ''; ?>">
                <span class="step-number"><?php echo $step >= 4 ? '<i class="fas fa-check"></i>' : '4'; ?></span>
                <span>Hoàn tất</span>
            </li>
        </ol>

    <?php if (!empty($error)): ?>
        <div class="reset-alert error" role="alert">
            <i class="fas fa-circle-exclamation"></i>
            <span><?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>
    <?php if ($message !== ''): ?>
        <div class="reset-alert" role="status">
            <i class="fas fa-envelope"></i>
            <span><?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></span>
        </div>
    <?php endif; ?>

    <?php if ($step === 1): ?>
        <!-- Bước 1: Gửi mã xác minh -->
        <div class="section-heading">
            <p class="eyebrow">Bước 1 / 4</p>
            <h2>Bạn quên mật khẩu?</h2>
            <p>Nhập tên đăng nhập và email hiện lưu trong hồ sơ quản trị. Nếu thông tin khớp, mã xác minh sẽ được gửi đến email đó.</p>
        </div>
        <form id="resetRequestForm" method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION['admin_reset_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="mb-3">
                <label class="form-label" for="resetUsername">Tên đăng nhập</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                    <input id="resetUsername" type="text" name="username" class="form-control"
                           placeholder="Nhập tên đăng nhập"
                           value="<?php echo htmlspecialchars(is_string($_POST['username'] ?? null) ? $_POST['username'] : '', ENT_QUOTES, 'UTF-8'); ?>"
                           required>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="resetEmail">Email đã đăng ký</label>
                <input id="resetEmail" type="email" name="email" class="form-control"
                       placeholder="Nhập email trong hồ sơ quản trị"
                       value="<?php echo htmlspecialchars(is_string($_POST['email'] ?? null) ? $_POST['email'] : '', ENT_QUOTES, 'UTF-8'); ?>"
                       required autofocus>
            </div>
            <input type="hidden" name="request_reset" value="1">
            <div class="reset-slider" id="resetSliderWrap">
                <input id="resetSlider" type="range" min="0" max="100" value="0"
                       aria-label="Kéo để gửi mã xác minh"
                       aria-valuetext="Kéo để gửi mã xác minh">
            </div>
        </form>

    <?php elseif ($step === 2): ?>
        <div class="section-heading">
            <p class="eyebrow">Bước 2 / 4</p>
            <h2>Nhập mã xác minh</h2>
            <p>Nếu tên đăng nhập và email khớp, mã gồm 6 chữ số sẽ được gửi đến email đã đăng ký. Mã có hiệu lực trong 10 phút.</p>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION['admin_reset_csrf'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="mb-4">
                <label class="form-label" id="verificationCodeLabel" for="verification_code">Mã xác minh gồm 6 số</label>
                <input id="verification_code" name="verification_code" type="text"
                       class="form-control otp-code-input" inputmode="numeric"
                       pattern="[0-9]{6}" maxlength="6" autocomplete="off"
                       autocapitalize="off" spellcheck="false" required autofocus
                       aria-describedby="verificationCodeHelp">
                <div id="verificationCodeHelp" class="form-text text-center mt-2">
                    Nhập đúng 6 chữ số trong email.
                </div>
            </div>
            <button type="submit" name="verify_code" class="btn btn-main">
                <i class="fas fa-check me-2"></i>Xác minh mã
            </button>
        </form>
        <div class="back-link">
            <a href="forgot_password.php?restart=1">Quay lại nhập thông tin</a>
        </div>

    <?php elseif ($step === 3): ?>
        <!-- Bước 3: Đặt mật khẩu mới -->
        <div class="section-heading">
            <p class="eyebrow">Bước 3 / 4</p>
            <h2>Tạo mật khẩu mới</h2>
            <p>Chọn mật khẩu mới có ít nhất 6 ký tự cho tài khoản quản trị.</p>
        </div>
        <form method="POST">
            <input type="hidden" name="csrf_token"
                   value="<?php echo htmlspecialchars($_SESSION['admin_reset_csrf'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
            <div class="mb-3">
                <label class="form-label" for="new_password">Mật khẩu mới</label>
                <div class="input-group">
                    <input type="password" name="new_password" id="new_password"
                           class="form-control" placeholder="Tối thiểu 6 ký tự" minlength="6" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePass('new_password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="confirm_password">Xác nhận mật khẩu</label>
                <div class="input-group">
                    <input type="password" name="confirm_password" id="confirm_password"
                           class="form-control" placeholder="Nhập lại mật khẩu" required>
                    <button type="button" class="btn btn-outline-secondary" onclick="togglePass('confirm_password')">
                        <i class="fas fa-eye"></i>
                    </button>
                </div>
            </div>
            <button type="submit" name="reset" class="btn btn-main">
                <i class="fas fa-save me-2"></i>Đặt mật khẩu mới
            </button>
        </form>

    <?php elseif ($step === 4): ?>
        <!-- Bước 4: Thành công -->
        <div class="success-state">
            <span class="success-icon"><i class="fas fa-check"></i></span>
            <div class="section-heading">
                <p class="eyebrow">Bước 4 / 4</p>
                <h2>Đặt lại thành công</h2>
                <p>Mật khẩu đã được cập nhật. Bạn có thể đăng nhập bằng mật khẩu mới.</p>
            </div>
            <a href="login.php" class="btn btn-main">
                <i class="fas fa-sign-in-alt me-2"></i>Đăng nhập ngay
            </a>
        </div>
    <?php endif; ?>

    <div class="back-link">
        <a href="login.php"><i class="fas fa-arrow-left me-1"></i>Quay lại đăng nhập</a>
    </div>
        </div>
    </section>
</main>

<script>
function togglePass(id) {
    const input = document.getElementById(id);
    input.type = input.type === 'password' ? 'text' : 'password';
}

(function () {
    const codeInput = document.getElementById('verification_code');
    if (!codeInput) {
        return;
    }

    codeInput.addEventListener('input', function () {
        codeInput.value = codeInput.value.replace(/\D/g, '').slice(0, 6);
    });
})();

(function () {
    const resetForm = document.getElementById('resetRequestForm');
    const resetSlider = document.getElementById('resetSlider');
    const resetSliderWrap = document.getElementById('resetSliderWrap');
    const maskStage = document.querySelector('.mask-stage');

    if (!resetForm || !resetSlider || !resetSliderWrap) {
        return;
    }

    let resetSubmitted = false;

    const resetSliderPosition = () => {
        resetSlider.value = '0';
        resetSlider.style.setProperty('--slide-progress', '0%');
        resetSlider.setAttribute('aria-valuetext', 'Kéo để gửi mã xác minh');
        resetSlider.classList.remove('is-unlocked');
        resetSliderWrap.classList.remove('is-dragging');
    };

    resetSlider.addEventListener('input', () => {
        const progress = Number(resetSlider.value);
        resetSliderWrap.classList.toggle('is-dragging', progress > 0 && progress < 95);
        resetSlider.style.setProperty('--slide-progress', progress + '%');
        resetSlider.setAttribute(
            'aria-valuetext',
            progress === 100 ? 'Đã xác nhận gửi mã' : progress + ' phần trăm'
        );

        if (progress >= 95 && !resetSubmitted) {
            if (!resetForm.checkValidity()) {
                resetForm.reportValidity();
                resetSliderPosition();
                return;
            }

            resetSubmitted = true;
            resetSlider.value = '100';
            resetSlider.style.setProperty('--slide-progress', '100%');
            resetSlider.setAttribute('aria-valuetext', 'Đã xác nhận gửi mã');
            resetSlider.classList.add('is-unlocked');
            resetForm.requestSubmit();
        }
    });

    resetSlider.addEventListener('change', () => {
        if (Number(resetSlider.value) < 95 && !resetSubmitted) {
            resetSliderPosition();
        }
    });

    if (<?php echo json_encode(!empty($error)); ?>) {
        maskStage.classList.add('is-angry');
        window.setTimeout(() => maskStage.classList.remove('is-angry'), 2600);
    }
})();
</script>
<script src="../includes/page-transition.js"
        data-icon-src="../images/khmer-lotus.svg"
        data-label="Đang chuyển trang..." defer></script>
<script src="../includes/chhan-mask.js" defer></script>
<script src="../includes/language.js?v=<?php echo (int) filemtime(__DIR__ . '/../includes/language.js'); ?>" defer></script>
</body>
</html>
