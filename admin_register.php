<?php
// admin_register.php

// DB 설정 파일 포함
require_once 'conf/db_conf.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $family_name = trim($_POST['family_name']);
    $given_name = trim($_POST['given_name']);

    // admin_level을 폼에서 받지 않고 고정값 '9'로 설정
    $admin_level = '9';

    // 폼 유효성 검사
    if (empty($email) || empty($password) || empty($family_name) || empty($given_name)) {
        $message = '모든 필수 정보를 입력해 주세요.';
    } elseif ($password !== $confirm_password) {
        $message = '비밀번호와 비밀번호 확인이 일치하지 않습니다.';
    } else {
        try {
            // DSN (Data Source Name) 구성
            $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            $pdo = new PDO($dsn, DB_USER, DB_PASSWORD, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);

            // 이메일 중복 확인
            $stmt = $pdo->prepare('SELECT email FROM public.asu_admin WHERE email = :email');
            $stmt->execute([':email' => $email]);
            if ($stmt->fetch()) {
                $message = '이미 사용 중인 이메일 주소입니다.';
            } else {
                // 비밀번호 해싱
                $hashed_password = password_hash($password, PASSWORD_BCRYPT);

                // SQL 삽입 쿼리
                $sql = "INSERT INTO public.asu_admin (email, password, family_name, given_name, admin_level) VALUES (:email, :password, :family_name, :given_name, :admin_level)";
                $stmt = $pdo->prepare($sql);

                // 파라미터 바인딩
                $stmt->execute([
                    ':email' => $email,
                    ':password' => $hashed_password,
                    ':family_name' => $family_name,
                    ':given_name' => $given_name,
                    ':admin_level' => $admin_level
                ]);

                $message = '관리자 계정이 성공적으로 등록되었습니다.';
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
    <title>관리자 등록</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/admin_form.js" defer></script>
</head>

<body>
    <div class="container">
        <h2>관리자 등록</h2>
        <?php if (!empty($message)): ?>
            <div class="message"><?= htmlspecialchars($message) ?></div>
        <?php endif; ?>
        <form action="admin_register.php" method="post" onsubmit="return validateForm()">
            <div class="form-group">
                <label for="email">이메일:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div class="form-group">
                <label for="password">비밀번호:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div class="form-group">
                <label for="confirm_password">비밀번호 확인:</label>
                <input type="password" id="confirm_password" name="confirm_password" required>
                <span id="password_match_message"></span>
            </div>
            <div class="form-group">
                <label for="family_name">성:</label>
                <input type="text" id="family_name" name="family_name" required>
            </div>
            <div class="form-group">
                <label for="given_name">이름:</label>
                <input type="text" id="given_name" name="given_name" required>
            </div>
            <button type="submit">등록</button>
        </form>
    </div>
</body>

</html>