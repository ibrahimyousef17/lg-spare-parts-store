<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';

header('X-Robots-Tag: noindex, nofollow');
start_app_session();

if (admin_logged_in()) {
    redirect(url('admin/dashboard.php'));
}

const LOGIN_MAX_FAILS   = 5;
const LOGIN_LOCK_SECONDS = 600;

$error    = '';
$username = '';
$lockLeft = max(0, (int)($_SESSION['login_lock'] ?? 0) - time());

if (is_post()) {
    csrf_check();
    $username = clean_text($_POST['username'] ?? '', 60);
    $password = (string)($_POST['password'] ?? '');

    if ($lockLeft > 0) {
        $error = 'تم إيقاف المحاولات مؤقتًا. حاول مرة أخرى بعد ' . (int)ceil($lockLeft / 60) . ' دقيقة.';
    } elseif ($username === '' || $password === '') {
        $error = 'اكتب اسم المستخدم وكلمة المرور.';
    } else {
        $stmt = db()->prepare('SELECT id, username, password_hash FROM admins WHERE username = :u LIMIT 1');
        $stmt->execute([':u' => $username]);
        $row = $stmt->fetch();

        // تحقق ثابت الزمن تقريبًا حتى لو لم يوجد المستخدم
        $hash  = $row['password_hash'] ?? '$2y$10$bxg1Xn5zpc.7YPUXv5GEh.tXZOSxR7hhnuOaKAOUyGv8im.G3998S';
        $valid = password_verify($password, $hash) && $row;

        if ($valid) {
            session_regenerate_id(true);
            unset($_SESSION['login_fails'], $_SESSION['login_lock']);
            $_SESSION['admin_id']      = (int)$row['id'];
            $_SESSION['last_activity'] = time();
            $_SESSION['csrf']          = bin2hex(random_bytes(32));

            if (password_needs_rehash($hash, PASSWORD_DEFAULT)) {
                $up = db()->prepare('UPDATE admins SET password_hash = :h WHERE id = :id');
                $up->execute([':h' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int)$row['id']]);
            }
            redirect(url('admin/dashboard.php'));
        }

        $fails = (int)($_SESSION['login_fails'] ?? 0) + 1;
        $_SESSION['login_fails'] = $fails;
        if ($fails >= LOGIN_MAX_FAILS) {
            $_SESSION['login_lock']  = time() + LOGIN_LOCK_SECONDS;
            $_SESSION['login_fails'] = 0;
            $error = 'تكررت المحاولات الخاطئة. تم إيقاف تسجيل الدخول لمدة 10 دقائق.';
        } else {
            $error = 'اسم المستخدم أو كلمة المرور غير صحيحة.';
            usleep(400000);
        }
    }
}
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>تسجيل الدخول | لوحة تحكم سنيور</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="login-page">
    <div class="login-card">
        <div class="brand">
            <img src="<?= e(asset('images/logo.svg')) ?>" alt="" width="64" height="64">
        </div>
        <h1>لوحة تحكم سنيور</h1>
        <p class="sub">سجّل الدخول لإدارة المتجر</p>

        <?php if ($error !== ''): ?>
            <div class="adm-alert adm-alert-error"><?= e($error) ?></div>
        <?php endif; ?>

        <form class="adm-form" method="post" action="<?= e(url('admin/login.php')) ?>" autocomplete="on">
            <?= csrf_field() ?>
            <div class="adm-field">
                <label for="username">اسم المستخدم</label>
                <input id="username" name="username" type="text" value="<?= e($username) ?>" autocomplete="username" maxlength="60" required autofocus>
            </div>
            <div class="adm-field">
                <label for="password">كلمة المرور</label>
                <input id="password" name="password" type="password" autocomplete="current-password" required>
            </div>
            <button type="submit" class="adm-btn adm-btn-block">دخول</button>
        </form>
    </div>
</body>
</html>
