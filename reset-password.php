<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$pageTitle = 'تعيين كلمة مرور جديدة';
$navActive = '';

$error = '';
$success = '';

$token = trim((string)($_GET['token'] ?? $_POST['token'] ?? ''));

$reset = null;

if (preg_match('/^[a-f0-9]{64}$/', $token)) {
    $stmt = db()->prepare(
        'SELECT id, user_id
         FROM password_reset_tokens
         WHERE token_hash = :hash
           AND used_at IS NULL
           AND expires_at > NOW()
         LIMIT 1'
    );

    $stmt->execute([
        ':hash' => hash('sha256', $token),
    ]);

    $reset = $stmt->fetch();
}

if (is_post()) {
    csrf_check();

    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (!$reset) {
        $error = 'رابط إعادة التعيين غير صالح أو انتهت صلاحيته.';
    } elseif (strlen($password) < 10) {
        $error = 'كلمة المرور يجب ألا تقل عن 10 أحرف.';
    } elseif ($password !== $confirm) {
        $error = 'كلمتا المرور غير متطابقتين.';
    } else {
        db()->beginTransaction();

        try {
            db()->prepare(
                'UPDATE users
                 SET password_hash = :password_hash, updated_at = NOW()
                 WHERE id = :user_id'
            )->execute([
                ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ':user_id' => (int)$reset['user_id'],
            ]);

            db()->prepare(
                'UPDATE password_reset_tokens
                 SET used_at = NOW()
                 WHERE id = :id'
            )->execute([
                ':id' => (int)$reset['id'],
            ]);

            // إلغاء جلسات التذكر السابقة للحساب بعد تغيير كلمة المرور.
            db()->prepare(
                'DELETE FROM customer_sessions WHERE user_id = :user_id'
            )->execute([
                ':user_id' => (int)$reset['user_id'],
            ]);

            db()->commit();

            $reset = null;
            customer_clear_remember_cookie();

            $success = 'تم تغيير كلمة المرور بنجاح. يمكنك تسجيل الدخول الآن.';
        } catch (Throwable $e) {
            db()->rollBack();
            $error = 'حدث خطأ أثناء تغيير كلمة المرور. حاول مرة أخرى.';
        }
    }
}

require __DIR__ . '/includes/header.php';
customer_auth_styles();
?>

<main class="auth-wrap">
    <section class="auth-card">
        <h1>تعيين كلمة مرور جديدة</h1>
        <p class="auth-subtitle">اختر كلمة مرور جديدة وآمنة لحسابك.</p>

        <?php if ($error !== ''): ?>
            <div class="auth-alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="auth-alert success"><?= e($success) ?></div>
            <a class="auth-btn" style="display:block;text-align:center;text-decoration:none;box-sizing:border-box"
               href="<?= e(url('login.php')) ?>">تسجيل الدخول</a>
        <?php elseif ($reset): ?>
            <form method="post" action="<?= e(url('reset-password.php')) ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="token" value="<?= e($token) ?>">

                <div class="auth-field">
                    <label for="password">كلمة المرور الجديدة</label>
                    <input id="password" name="password" type="password"
                           minlength="10" autocomplete="new-password" required>
                </div>

                <div class="auth-field">
                    <label for="confirm_password">تأكيد كلمة المرور</label>
                    <input id="confirm_password" name="confirm_password" type="password"
                           minlength="10" autocomplete="new-password" required>
                </div>

                <button class="auth-btn" type="submit">حفظ كلمة المرور الجديدة</button>
            </form>
        <?php else: ?>
            <div class="auth-alert error">
                رابط إعادة التعيين غير صالح أو انتهت صلاحيته. اطلب رابطًا جديدًا.
            </div>
            <a href="<?= e(url('forgot-password.php')) ?>">طلب رابط جديد</a>
        <?php endif; ?>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
