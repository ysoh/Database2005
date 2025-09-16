<?php
// login.php

// 세션 시작
session_start();

// DB 설정 파일 포함
require_once 'conf/db_conf.php';

$message = '';

// 이미 로그인된 사용자인지 확인
if (isset($_SESSION['user_email'])) {
    // 로그인된 상태
    echo '
    <!DOCTYPE html>
    <html lang="ko">
    <head>
        <meta charset="UTF-8">
        <title>로그인</title>
        <link rel="stylesheet" href="css/style.css">
    </head>
    <body>
        <div class="container">
            <h2>로그인</h2>
            <p class="logged-in-message"><span class="logged-in-email">' . htmlspecialchars($_SESSION['user_email']) . '</span>님, 이미 로그인되어 있습니다.</p>
            <a href="logout.php" class="button">로그아웃</a>
        </div>
    </body>
    </html>';
    exit();
}

// 폼 제출 처리
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['email'])) {
        // 1단계: 이메일 유효성 검사 (실제 DB 확인)
        try {
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            $email = trim($_POST['email']);
            $stmt = $pdo->prepare('SELECT no FROM public.asu_admin WHERE email = :email');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($user) {
                // 이메일이 존재하면 세션에 이메일과 admin_no 저장 후 비밀번호 폼으로 리다이렉트
                $_SESSION['temp_email'] = $email;
                $_SESSION['temp_admin_no'] = $user['no'];
                header('Location: login.php?step=2');
                exit();
            } else {
                $message = '등록되지 않은 이메일입니다.';
            }
        } catch (PDOException $e) {
            $message = '데이터베이스 오류: ' . $e->getMessage();
        }
    } elseif (isset($_POST['password'])) {
        // 2단계: 비밀번호 확인 및 로그인 기록 저장
        if (!isset($_SESSION['temp_email']) || !isset($_SESSION['temp_admin_no'])) {
            header('Location: login.php'); // 세션이 없으면 첫 단계로 돌려보냄
            exit();
        }

        $email = $_SESSION['temp_email'];
        $admin_no = $_SESSION['temp_admin_no'];
        $password = $_POST['password'];
        $login_ip = $_SERVER['REMOTE_ADDR'];
        $session_id = null; // 초기값은 null

        try {
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            // 이메일에 해당하는 사용자 정보 가져오기
            $stmt = $pdo->prepare('SELECT password FROM public.asu_admin WHERE email = :email');
            $stmt->execute([':email' => $email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // 로그인 성공
                $message = '로그인에 성공했습니다!';
                $_SESSION['user_email'] = $email;
                $session_id = session_id(); // 로그인 성공 시 현재 세션 ID 저장

                // 임시 세션 제거 (로그인 성공 후 바로 제거)
                unset($_SESSION['temp_email']);
                unset($_SESSION['temp_admin_no']);

            } else {
                // 로그인 실패
                $message = '비밀번호가 올바르지 않습니다.';
                // 임시 세션은 유지 (재시도 가능성)
            }

            // 로그인 기록 저장 (성공/실패 모두)
            $log_sql = "INSERT INTO public.asu_admin_login_log (admin_no, login_timestamp, login_ip, session_id) VALUES (:admin_no, CURRENT_TIMESTAMP, :login_ip, :session_id)";
            $log_stmt = $pdo->prepare($log_sql);
            $log_stmt->execute([
                ':admin_no' => $admin_no,
                ':login_ip' => $login_ip,
                ':session_id' => $session_id
            ]);

            // 로그인 성공 시 페이지 리다이렉션
            if (isset($_SESSION['user_email'])) {
                header('Location: login.php');
                exit();
            }

        } catch (PDOException $e) {
            $message = '데이터베이스 오류: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ko">

<head>
    <meta charset="UTF-8">
    <title>로그인</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/login_form.js" defer></script>
</head>

<body>
    <div class="container">
        <h2>로그인</h2>
        <?php if (!empty($message)): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['step']) && $_GET['step'] === '2'): ?>
            <form id="loginForm" action="login.php" method="post">
                <div class="form-group">
                    <label for="password">비밀번호:</label>
                    <input type="password" id="password" name="password" required>
                </div>
                <button type="submit">로그인</button>
            </form>
        <?php else: ?>
            <form id="loginForm" action="login.php" method="post">
                <div class="form-group">
                    <label for="email">이메일:</label>
                    <input type="email" id="email" name="email" required>
                </div>
                <button type="submit">다음</button>
            </form>
        <?php endif; ?>
    </div>
</body>

</html>