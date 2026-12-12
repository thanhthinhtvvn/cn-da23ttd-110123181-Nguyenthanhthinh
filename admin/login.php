<?php
session_start();
require_once '../config/db.php';

// Nếu đã đăng nhập thì chuyển thẳng vào dashboard
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = trim($_POST['password'] ?? '');

    if ($username && $password) {
        $adminStatement = $conn->prepare(
            'SELECT id, username, password, full_name
             FROM admins
             WHERE username = ?
             LIMIT 1'
        );

        if (!$adminStatement) {
            error_log('Could not prepare admin login lookup: ' . $conn->error);
            $error = 'Không thể đăng nhập lúc này. Vui lòng thử lại sau.';
        } else {
            $adminStatement->bind_param('s', $username);

            if (!$adminStatement->execute()) {
                error_log('Could not query admin account: ' . $adminStatement->error);
                $error = 'Không thể đăng nhập lúc này. Vui lòng thử lại sau.';
            } else {
                $admin = $adminStatement->get_result()->fetch_assoc();

                if ($admin && password_verify($password, $admin['password'])) {
                    session_regenerate_id(true);
                    $_SESSION['admin_id']   = $admin['id'];
                    $_SESSION['admin_name'] = $admin['full_name'];
                    header('Location: index.php');
                    exit();
                } else {
                    $error = 'Tên đăng nhập hoặc mật khẩu không đúng.';
                }
            }

            $adminStatement->close();
        }
    } else {
        $error = 'Vui lòng nhập đầy đủ thông tin.';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Đăng nhập quản trị viên - Bảo tàng Văn hóa Dân tộc Khmer tỉnh Vĩnh long</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="../includes/page-transition.css">
    <style>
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
        .login-card {
            position: relative;
            overflow: hidden;
            background: linear-gradient(155deg, #1d1710, #100e0b 70%);
            color: #f8f5ed;
            border-radius: 16px;
            border: 1px solid rgba(240, 192, 64, .5);
            padding: 34px 40px;
            width: 100%;
            max-width: 470px;
            box-shadow: 0 24px 70px rgba(43, 26, 4, .45), inset 0 0 0 6px rgba(200, 150, 30, .07);
        }
        .login-card::before {
            position: absolute;
            inset: 12px;
            border: 1px solid rgba(240, 192, 64, .3);
            border-radius: 10px;
            pointer-events: none;
            content: "";
        }
        .login-logo {
            text-align: center;
            margin-bottom: 26px;
        }
        .chhan-mask {
            display: block;
            width: 108px;
            height: 108px;
            margin: 0 auto 12px;
            filter: drop-shadow(0 8px 12px rgba(0, 0, 0, .35));
            animation: chhan-mask-arrive .7s ease-out both;
        }
        .login-logo h4 {
            color: #f5dfa0;
            font-weight: 700;
            margin-top: 0;
            font-size: 17px;
            line-height: 1.45;
        }
        .login-logo p { color: #c8c8c8 !important; }
        .login-card .input-group-text,
        .login-card .form-control {
            border-color: #414141;
            background-color: #121212;
            color: #f8f5ed;
        }
        .login-card .input-group-text { color: #c8c8c8; }
        .login-card .form-control::placeholder { color: #aeb4bc; }
        .btn-login {
            background: linear-gradient(135deg, #b42323, #8f1717);
            border: 1px solid rgba(255, 220, 125, .35);
            color: white;
            width: 100%;
            padding: 12px;
            border-radius: 8px;
            font-size: 16px;
            font-weight: 600;
        }
        .btn-login:hover {
            background: linear-gradient(135deg, #c83227, #a51d1d);
            color: white;
        }
        .form-control:focus {
            border-color: #8B1A1A;
            box-shadow: 0 0 0 0.2rem rgba(139,26,26,0.25);
        }
        .back-link {
            text-align: center;
            margin-top: 20px;
        }
        .back-link a {
            color: #f5dfa0;
            text-decoration: none;
            font-size: 14px;
        }
        .login-card a[href="forgot_password.php"] { color: #f5dfa0 !important; }
        .login-card a:hover { color: #fff !important; }
        @keyframes chhan-mask-arrive {
            from { opacity: 0; transform: translateY(10px) scale(.86); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @media (prefers-reduced-motion: reduce) {
            .chhan-mask { animation: none; }
        }
        @media (max-width: 480px) {
            .login-card { padding: 30px 24px; }
            .login-card::before { inset: 8px; }
        }
    </style>
</head>
<body>
    <select class="form-select form-select-sm position-fixed top-0 end-0 m-3 w-auto" data-site-language aria-label="Chọn ngôn ngữ">
        <option value="vi">Tiếng Việt</option>
        <option value="en">English</option>
        <option value="km">ភាសាខ្មែរ</option>
    </select>
    <main class="login-card">
        <div class="login-logo">
            <img class="chhan-mask" src="../images/chhan-mask.svg" alt="Mặt nạ múa chằn Khmer">
            <h4>BẢO TÀNG VĂN HÓA DÂN TỘC KHMER<br>TỈNH VĨNH LONG</h4>
            <p class="small mb-0">Đăng nhập quản trị hệ thống</p>
        </div>

        <?php if ($error): ?>
            <div class="alert alert-danger py-2" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST" aria-label="Đăng nhập quản trị">
            <div class="mb-3">
                <label class="form-label fw-semibold" for="adminUsername">Tên đăng nhập</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user text-muted"></i></span>
                    <input id="adminUsername" type="text" name="username" class="form-control"
                           placeholder="Nhập tên đăng nhập"
                           value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                           required autofocus>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-semibold" for="adminPassword">Mật khẩu</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock text-muted"></i></span>
                    <input id="adminPassword" type="password" name="password" class="form-control"
                           placeholder="Nhập mật khẩu" required>
                </div>
            </div>
            <button type="submit" class="btn btn-login">
                <i class="fas fa-sign-in-alt me-2"></i>Đăng nhập
            </button>
            <div class="text-center mt-3">
                <a href="forgot_password.php" style="color:#8B1A1A;font-size:14px;text-decoration:none;">
                    <i class="fas fa-key me-1"></i>Quên mật khẩu?
                </a>
            </div>
        </form>

        <div class="back-link">
            <a href="../index.php"><i class="fas fa-arrow-left me-1"></i>Quay về trang chủ</a>
        </div>
    </main>
    <script src="../includes/page-transition.js"
            data-icon-src="../images/khmer-lotus.svg"
            data-label="Đang chuyển trang..." defer></script>
    <script src="../includes/language.js" defer></script>
</body>
</html>
