<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$pageTitle = 'استعادة كلمة المرور';
$navActive = '';

$error = '';
$success = '';
$email = '';

if (is_post()) {
    csrf_check();

    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'اكتب بريدًا إلكترونيًا صحيحًا.';
    } else {
        $stmt = db()->prepare(
            'SELECT id, name, email, email_verified_at, status
             FROM users
             WHERE email = :email
             LIMIT 1'
        );

        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        // رسالة عامة حتى لا نكشف هل البريد مسجل أم لا.
        $success = 'إذا كان البريد مسجلًا ومؤكدًا، فستصلك رسالة تحتوي على رابط إعادة التعيين.';

        if (
            $user &&
            $user['status'] === 'active' &&
            !empty($user['email_verified_at'])
        ) {
            customer_send_password_reset_email(
                (int)$user['id'],
                $user['email'],
                $user['name']
            );
        }
    }
}

require __DIR__ . '/includes/header.php';
customer_auth_styles();
?>

<main class="auth-wrap">
    <section class="auth-card">
        <h1>نسيت كلمة المرور؟</h1>
        <p class="auth-subtitle">
            اكتب بريدك الإلكتروني وسنرسل لك رابطًا لإعادة تعيين كلمة المرور.
        </p>

        <?php if ($error !== ''): ?>
            <div class="auth-alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="auth-alert success"><?= e($success) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('forgot-password.php')) ?>">
            <?= csrf_field() ?>

            <div class="auth-field">
                <label for="email">البريد الإلكتروني</label>
                <input id="email" name="email" type="email"
                       value="<?= e($email) ?>" autocomplete="email" required>
            </div>

            <button class="auth-btn" type="submit">إرسال رابط الاستعادة</button>
        </form>

        <div class="auth-links">
            <a href="<?= e(url('login.php')) ?>">العودة لتسجيل الدخول</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
