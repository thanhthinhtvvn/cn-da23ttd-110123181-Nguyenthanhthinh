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
            color-scheme: dark;
            --reset-gold: #f0c65e;
            --reset-gold-light: #f8e6ae;
            --reset-red: #b42323;
            --reset-ink: #17130e;
            --reset-muted: #c8c3b9;
        }
        * { box-sizing: border-box; }
        body {
            position: relative;
            isolation: isolate;
            background:
                radial-gradient(circle at 12% 18%, rgba(255, 231, 155, .65), transparent 25%),
                radial-gradient(circle at 88% 82%, rgba(119, 52, 18, .38), transparent 30%),
                linear-gradient(135deg, #c8961e, #8b5a16);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 5rem 1rem 2rem;
        }
        body::before {
            position: fixed;
            z-index: -1;
            inset: 0;
            background-image:
                repeating-linear-gradient(45deg, transparent 0 34px, rgba(255, 240, 190, .1) 35px 37px, transparent 38px 70px),
                repeating-linear-gradient(-45deg, transparent 0 34px, rgba(82, 45, 10, .09) 35px 37px, transparent 38px 70px);
            content: "";
        }
        .reset-card {
            position: relative;
            overflow: hidden;
            background: linear-gradient(155deg, #211a11, #100e0b 72%);
            color: #f8f5ed;
            border: 1px solid rgba(240, 192, 64, .5);
            border-radius: 18px;
            padding: 34px 42px 30px;
            width: 100%;
            max-width: 560px;
            box-shadow: 0 24px 70px rgba(43, 26, 4, .45), inset 0 0 0 6px rgba(200, 150, 30, .07);
        }
        .reset-card::before {
            position: absolute;
            inset: 12px;
            border: 1px solid rgba(240, 192, 64, .25);
            border-radius: 11px;
            pointer-events: none;
            content: "";
        }
        .reset-content { position: relative; z-index: 1; }
        .reset-brand {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 18px;
            margin-bottom: 27px;
            text-align: left;
        }
        .reset-brand img {
            width: 72px;
            height: 72px;
            object-fit: contain;
            filter: drop-shadow(0 6px 12px rgba(0, 0, 0, .35));
        }
        .brand-kicker {
            margin: 0 0 4px;
            color: var(--reset-gold);
            font-size: .68rem;
            font-weight: 800;
            letter-spacing: .14em;
        }
        .reset-brand h1 {
            margin: 0;
            color: #fff;
            font-size: 1.25rem;
            font-weight: 750;
            line-height: 1.25;
        }
        .reset-brand p:last-child {
            margin: 5px 0 0;
            color: var(--reset-muted);
            font-size: .84rem;
        }
        .reset-steps {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            margin: 0 0 25px;
            padding: 0;
            list-style: none;
        }
        .reset-steps li {
            position: relative;
            display: flex;
            align-items: center;
            gap: 9px;
            color: #a9a49a;
            font-size: .78rem;
            font-weight: 600;
        }
        .reset-steps li:not(:last-child)::after {
            position: absolute;
            z-index: 0;
            top: 16px;
            left: 37px;
            right: 9px;
            height: 1px;
            background: #514638;
            content: "";
        }
        .reset-steps li > span:last-child {
            position: relative;
            z-index: 1;
            padding-right: 5px;
            background: #17130e;
        }
        .step-number {
            position: relative;
            z-index: 1;
            display: grid;
            flex: 0 0 32px;
            width: 32px;
            height: 32px;
            place-items: center;
            border: 1px solid #625746;
            border-radius: 50%;
            background: #211c14;
            color: #d3ccbd;
            font-size: .8rem;
        }
        .reset-steps .active { color: var(--reset-gold-light); }
        .reset-steps .active .step-number {
            border-color: var(--reset-gold);
            background: var(--reset-gold);
            color: #261b08;
        }
        .reset-steps .done .step-number {
            border-color: #527b53;
            background: #527b53;
            color: #fff;
        }
        .section-heading { margin-bottom: 20px; }
        .section-heading .eyebrow {
            margin: 0 0 5px;
            color: var(--reset-gold);
            font-size: .7rem;
            font-weight: 800;
            letter-spacing: .12em;
            text-transform: uppercase;
        }
        .section-heading h2 {
            margin: 0;
            font-size: 1.35rem;
            font-weight: 700;
        }
        .section-heading p {
            margin: 7px 0 0;
            color: var(--reset-muted);
            font-size: .9rem;
            line-height: 1.55;
        }
        .reset-alert {
            display: flex;
            gap: 10px;
            align-items: flex-start;
            margin-bottom: 20px;
            padding: 13px 15px;
            border: 1px solid rgba(240, 198, 94, .36);
            border-radius: 10px;
            background: rgba(240, 198, 94, .09);
            color: #f3e4bc;
            font-size: .88rem;
            line-height: 1.5;
        }
        .reset-alert i { margin-top: 3px; color: var(--reset-gold); }
        .reset-alert.error {
            border-color: rgba(248, 113, 113, .45);
            background: rgba(127, 29, 29, .28);
            color: #ffe0e0;
        }
        .reset-alert.error i { color: #ff9a9a; }
        .reset-card .form-label {
            margin-bottom: 7px;
            color: #f2ead8;
            font-size: .88rem;
            font-weight: 650;
        }
        .reset-card .input-group-text,
        .reset-card .form-control {
            min-height: 47px;
            border-color: #514638;
            background: #17140f;
            color: #f8f5ed;
        }
        .reset-card .input-group-text { color: var(--reset-gold); }
        .reset-card .form-control::placeholder { color: #938b7d; }
        .reset-card .form-control:focus {
            border-color: var(--reset-gold);
            box-shadow: 0 0 0 .2rem rgba(240, 198, 94, .16);
        }
        .reset-card .form-text { color: #b6aa95; }
        .otp-code-input {
            max-width: 320px;
            height: 56px;
            margin: 0 auto;
            text-align: center;
            font-size: 1.35rem;
            font-weight: 750;
            letter-spacing: .35em;
        }
        .reset-card .btn-outline-secondary {
            border-color: #514638;
            color: #e5d7b8;
        }
        .reset-card .btn-outline-secondary:hover {
            background: #342b1e;
            color: #fff;
        }
        .btn-main {
            background: linear-gradient(135deg, #b42323, #c8961e);
            border: none; color: white;
            width: 100%; min-height: 48px; padding: 12px 16px;
            border-radius: 9px; font-weight: 700;
            box-shadow: 0 8px 20px rgba(133, 31, 24, .24);
            transition: transform .18s ease, filter .18s ease;
        }
        .btn-main:hover {
            filter: brightness(1.08);
            color: white;
            transform: translateY(-1px);
        }
        .back-link { margin-top: 22px; text-align: center; }
        .back-link a {
            color: var(--reset-gold-light);
            font-size: .88rem;
            text-decoration: none;
        }
        .back-link a:hover { color: #fff; text-decoration: underline; }
        .success-state { padding: 8px 0 2px; text-align: center; }
        .success-icon {
            display: grid;
            width: 72px;
            height: 72px;
            margin: 0 auto 15px;
            place-items: center;
            border: 1px solid rgba(134, 194, 131, .45);
            border-radius: 50%;
            background: rgba(69, 119, 70, .2);
            color: #a8d7a5;
            font-size: 2rem;
        }
        @media (max-width: 520px) {
            body { align-items: flex-start; padding: 4.5rem .75rem 1rem; }
            .reset-card { padding: 27px 24px 24px; }
            .reset-card::before { inset: 8px; }
            .reset-brand { flex-direction: column; gap: 8px; text-align: center; }
            .reset-brand img { width: 60px; height: 60px; }
            .reset-brand h1 { font-size: 1.12rem; }
            .reset-steps li { flex-direction: column; gap: 5px; font-size: .66rem; }
            .reset-steps li:not(:last-child)::after { top: 16px; left: calc(50% + 20px); right: calc(-50% + 20px); }
            .reset-steps li > span:last-child { padding-right: 0; }
            .section-heading h2 { font-size: 1.2rem; }
        }
        @media (prefers-reduced-motion: reduce) {
            .btn-main { transition: none; }
        }
    </style>
</head>
<body>
<select class="form-select form-select-sm position-fixed top-0 end-0 m-3 w-auto" data-site-language aria-label="Chọn ngôn ngữ">
    <option value="vi">Tiếng Việt</option>
    <option value="en">English</option>
    <option value="km">ភាសាខ្មែរ</option>
</select>
<main class="reset-card">
    <div class="reset-content">
        <header class="reset-brand">
            <img src="../images/chhan-mask.svg" alt="Mặt nạ múa chằn Khmer">
            <div>
                <p class="brand-kicker">CỔNG QUẢN TRỊ BẢO TÀNG</p>
                <h1>Khôi phục mật khẩu</h1>
                <p>Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh Long</p>
            </div>
        </header>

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
        <form method="POST">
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
            <button type="submit" name="request_reset" class="btn btn-main">
                <i class="fas fa-paper-plane me-2"></i>Gửi mã xác minh
            </button>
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
</script>
<script src="../includes/page-transition.js"
        data-icon-src="../images/khmer-lotus.svg"
        data-label="Đang chuyển trang..." defer></script>
<script src="../includes/language.js?v=<?php echo (int) filemtime(__DIR__ . '/../includes/language.js'); ?>" defer></script>
</body>
</html>
