<?php
session_start();
require_once '../config/db.php';

// Nếu đã đăng nhập thì chuyển thẳng vào dashboard
if (isset($_SESSION['admin_id'])) {
    header('Location: index.php');
    exit();
}

$error = '';
$loginFailed = false;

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
                    $loginFailed = true;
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
        :root {
            --login-red: #8b1a1a;
            --login-gold: #d8a63b;
            --login-ink: #24160f;
        }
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
        .login-shell {
            width: min(980px, 100%);
            min-height: 610px;
            display: grid;
            grid-template-columns: minmax(0, 1.05fr) minmax(360px, .95fr);
            overflow: hidden;
            border: 1px solid rgba(139, 26, 26, .14);
            border-radius: 28px;
            background: #fff;
            box-shadow: 0 24px 70px rgba(83, 48, 21, .18);
        }
        .login-visual {
            position: relative;
            overflow: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 54px 42px;
            background:
                linear-gradient(145deg, rgba(139, 26, 26, .95), rgba(84, 24, 20, .98)),
                #8b1a1a;
            color: #fff;
        }
        .login-visual::before,
        .login-visual::after {
            position: absolute;
            border-radius: 50%;
            content: "";
        }
        .login-visual::before {
            width: 330px;
            height: 330px;
            top: -145px;
            right: -95px;
            background: rgba(255, 213, 120, .15);
        }
        .login-visual::after {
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
            background: #d8a63b;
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
        .login-panel {
            display: flex;
            align-items: center;
            padding: 48px clamp(34px, 7vw, 70px);
            background: #fff;
        }
        .login-form-wrap {
            width: 100%;
            max-width: 390px;
            margin: 0 auto;
        }
        .login-heading {
            margin-bottom: 30px;
        }
        .login-heading h2 {
            margin: 0;
            color: var(--login-ink);
            font-size: 32px;
            font-weight: 800;
        }
        .login-form .form-label {
            color: #3e3029;
            font-size: 14px;
        }
        .login-form .input-group {
            border: 1px solid #ded8d1;
            border-radius: 12px;
            background: #fbfaf8;
            transition: border-color .2s ease, box-shadow .2s ease, background .2s ease;
        }
        .login-form .input-group:focus-within {
            border-color: var(--login-red);
            background: #fff;
            box-shadow: 0 0 0 4px rgba(139, 26, 26, .09);
        }
        .login-form .input-group-text,
        .login-form .form-control {
            border: 0;
            background: transparent;
            color: #493a32;
        }
        .login-form .input-group-text {
            padding-left: 16px;
            color: #9b8e86;
        }
        .login-form .form-control {
            min-height: 50px;
            padding: 12px 14px 12px 8px;
            box-shadow: none;
        }
        .login-form .form-control::placeholder { color: #aca19b; }
        .password-toggle {
            border: 0;
            background: transparent;
            color: #9b8e86;
            padding: 0 16px;
        }
        .password-toggle:hover,
        .password-toggle:focus { color: var(--login-red); }
        .login-slider {
            position: relative;
            width: 100%;
            min-height: 52px;
            overflow: hidden;
            border-radius: 12px;
            background: #f1ece6;
            box-shadow: 0 10px 24px rgba(139, 26, 26, .16);
        }
        .login-slider input {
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
        .login-slider input:active { cursor: grabbing; }
        .login-slider.is-dragging {
            box-shadow:
                0 10px 24px rgba(139, 26, 26, .16),
                0 0 0 4px rgba(216, 166, 59, .28);
        }
        .login-slider.is-dragging input::-webkit-slider-thumb {
            animation: slider-pulse .55s ease-in-out infinite alternate;
        }
        .login-slider.is-dragging input::-moz-range-thumb {
            animation: slider-pulse .55s ease-in-out infinite alternate;
        }
        .login-slider input:focus-visible {
            outline: 3px solid rgba(139, 26, 26, .28);
            outline-offset: 3px;
        }
        .login-slider input::-webkit-slider-runnable-track {
            height: 52px;
            border-radius: 12px;
            background: transparent;
        }
        .login-slider input::-webkit-slider-thumb {
            width: 52px;
            height: 52px;
            margin-top: 0;
            appearance: none;
            -webkit-appearance: none;
            border: 4px solid #fff;
            border-radius: 12px;
            background:
                #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M8 5l7 7-7 7' fill='none' stroke='%238b1a1a' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")
                center / 27px no-repeat;
            box-shadow: 0 4px 14px rgba(73, 20, 16, .28);
        }
        .login-slider input::-moz-range-track {
            height: 52px;
            border-radius: 12px;
            background: transparent;
        }
        .login-slider input::-moz-range-thumb {
            width: 44px;
            height: 44px;
            border: 4px solid #fff;
            border-radius: 12px;
            background:
                #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M8 5l7 7-7 7' fill='none' stroke='%238b1a1a' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")
                center / 27px no-repeat;
            box-shadow: 0 4px 14px rgba(73, 20, 16, .28);
        }
        .login-slider input.is-unlocked {
            background: #2f7657;
        }
        .login-slider input.is-unlocked::-webkit-slider-thumb {
            background:
                #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M5 12l4 4L19 6' fill='none' stroke='%232f7657' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")
                center / 27px no-repeat;
        }
        .login-slider input.is-unlocked::-moz-range-thumb {
            background:
                #fff url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24'%3E%3Cpath d='M5 12l4 4L19 6' fill='none' stroke='%232f7657' stroke-width='2.5' stroke-linecap='round' stroke-linejoin='round'/%3E%3C/svg%3E")
                center / 27px no-repeat;
        }
        @keyframes slider-pulse {
            from { box-shadow: 0 4px 14px rgba(73, 20, 16, .28); }
            to { box-shadow: 0 4px 22px rgba(216, 166, 59, .85); }
        }
        .forgot-link {
            color: var(--login-red);
            text-decoration: none;
            font-size: 14px;
            font-weight: 600;
        }
        .forgot-link:hover { color: #5f1010; }
        .back-link {
            margin-top: 26px;
            padding-top: 22px;
            border-top: 1px solid #eee8e2;
            text-align: center;
        }
        .back-link a {
            color: #746b65;
            text-decoration: none;
            font-size: 14px;
        }
        .back-link a:hover { color: var(--login-red); }
        @keyframes mask-arrive {
            from { opacity: 0; transform: translateY(14px) scale(.92); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }
        @media (prefers-reduced-motion: reduce) {
            .mask-stage { animation: none; }
        }
        @media (max-width: 820px) {
            body { padding: 4.5rem 1rem 1.5rem; }
            .login-shell {
                max-width: 540px;
                grid-template-columns: 1fr;
            }
            .login-visual {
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
            .login-panel { padding: 42px 28px; }
        }
        @media (max-width: 480px) {
            body { padding: 4.25rem .75rem 1rem; }
            .login-shell { border-radius: 20px; }
            .login-visual { min-height: 290px; padding: 28px 20px; }
            .mask-stage {
                width: 160px;
                height: 160px;
            }
            .chhan-mask {
                width: 108px;
                height: 108px;
            }
            .visual-content h1 { font-size: 24px; }
            .login-panel { padding: 34px 22px; }
            .login-heading h2 { font-size: 28px; }
        }
    </style>
</head>
<body>
    <select class="form-select form-select-sm position-fixed top-0 end-0 m-3 w-auto" data-site-language aria-label="Chọn ngôn ngữ">
        <option value="vi">Tiếng Việt</option>
        <option value="en">English</option>
        <option value="km">ភាសាខ្មែរ</option>
    </select>
    <main class="login-shell">
        <section class="login-visual" aria-label="Bảo tàng Văn hóa Dân tộc Khmer">
            <div class="visual-content">
                <div class="mask-stage">
                    <?php include '../includes/chhan-mask.php'; ?>
                </div>
                <h1>Bảo tàng Văn hóa<br>Dân tộc Khmer</h1>
            </div>
        </section>

        <section class="login-panel">
            <div class="login-form-wrap">
                <div class="login-heading">
                    <h2>Đăng nhập quản trị</h2>
                </div>

                <?php if ($error): ?>
                    <div class="alert alert-danger py-2" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i><?php echo $error; ?>
                    </div>
                <?php endif; ?>

                <form class="login-form" method="POST" aria-label="Đăng nhập quản trị">
                    <div class="mb-3">
                        <label class="form-label fw-semibold" for="adminUsername">Tên đăng nhập</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-user"></i></span>
                            <input id="adminUsername" type="text" name="username" class="form-control"
                                   placeholder="Nhập tên đăng nhập"
                                   value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>"
                                   autocomplete="username" required autofocus>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-semibold" for="adminPassword">Mật khẩu</label>
                        <div class="input-group">
                            <span class="input-group-text"><i class="fas fa-lock"></i></span>
                            <input id="adminPassword" type="password" name="password" class="form-control"
                                   placeholder="Nhập mật khẩu" autocomplete="current-password" required>
                            <button class="password-toggle" type="button" id="passwordToggle"
                                    aria-label="Hiện mật khẩu" aria-controls="adminPassword" aria-pressed="false">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    <div class="login-slider" id="loginSliderWrap">
                        <input id="loginSlider" type="range" min="0" max="100" value="0"
                               aria-label="Kéo để đăng nhập"
                               aria-valuetext="Kéo để đăng nhập">
                    </div>
                    <div class="text-center mt-3">
                        <a class="forgot-link" href="forgot_password.php">
                            <i class="fas fa-key me-1"></i>Quên mật khẩu?
                        </a>
                    </div>
                </form>

                <div class="back-link">
                    <a href="../index.php"><i class="fas fa-arrow-left me-1"></i>Quay về trang chủ</a>
                </div>
            </div>
        </section>
    </main>
    <script>
        const passwordInput = document.getElementById('adminPassword');
        const passwordToggle = document.getElementById('passwordToggle');

        passwordToggle.addEventListener('click', () => {
            const showPassword = passwordInput.type === 'password';
            passwordInput.type = showPassword ? 'text' : 'password';
            passwordToggle.setAttribute('aria-pressed', String(showPassword));
            passwordToggle.setAttribute('aria-label', showPassword ? 'Ẩn mật khẩu' : 'Hiện mật khẩu');
            passwordToggle.innerHTML = showPassword
                ? '<i class="fas fa-eye-slash"></i>'
                : '<i class="fas fa-eye"></i>';
        });

        const loginForm = document.querySelector('.login-form');
        const loginSlider = document.getElementById('loginSlider');
        const loginSliderWrap = document.getElementById('loginSliderWrap');
        const maskStage = document.querySelector('.mask-stage');
        let loginSubmitted = false;

        const resetLoginSlider = () => {
            loginSlider.value = '0';
            loginSlider.style.setProperty('--slide-progress', '0%');
            loginSlider.setAttribute('aria-valuetext', 'Kéo để đăng nhập');
            loginSlider.classList.remove('is-unlocked');
            loginSliderWrap.classList.remove('is-dragging');
        };

        loginSlider.addEventListener('input', () => {
            const progress = Number(loginSlider.value);
            loginSliderWrap.classList.toggle('is-dragging', progress > 0 && progress < 95);
            loginSlider.style.setProperty('--slide-progress', progress + '%');
            loginSlider.setAttribute(
                'aria-valuetext',
                progress === 100 ? 'Đã xác nhận đăng nhập' : progress + ' phần trăm'
            );

            if (progress >= 95 && !loginSubmitted) {
                if (!loginForm.checkValidity()) {
                    loginForm.reportValidity();
                    resetLoginSlider();
                    return;
                }

                loginSubmitted = true;
                loginSlider.value = '100';
                loginSlider.style.setProperty('--slide-progress', '100%');
                loginSlider.setAttribute('aria-valuetext', 'Đã xác nhận đăng nhập');
                loginSlider.classList.add('is-unlocked');
                loginForm.requestSubmit();
            }
        });

        loginSlider.addEventListener('change', () => {
            if (Number(loginSlider.value) < 95 && !loginSubmitted) {
                resetLoginSlider();
            }
        });

        if (<?php echo json_encode($loginFailed); ?>) {
            maskStage.classList.add('is-angry');
            window.setTimeout(() => maskStage.classList.remove('is-angry'), 2600);
        }
    </script>
    <script src="../includes/page-transition.js"
            data-icon-src="../images/khmer-lotus.svg"
            data-label="Đang chuyển trang..." defer></script>
    <script src="../includes/chhan-mask.js" defer></script>
    <script src="../includes/language.js" defer></script>
</body>
</html>
