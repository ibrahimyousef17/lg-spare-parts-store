<?php

declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$existingCustomer = current_customer();

if ($existingCustomer) {
    if (empty($existingCustomer['email_verified_at'])) {
        redirect(url('verify-email.php'));
    }

    redirect(url('account.php'));
}

$pageTitle = 'إنشاء حساب جديد';
$navActive = '';

$error = '';
$name = '';
$email = '';

if (is_post()) {
    csrf_check();

    $name = clean_text($_POST['name'] ?? '', 80);
    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $confirm = (string)($_POST['confirm_password'] ?? '');

    if (mb_strlen($name) < 2) {
        $error = 'الاسم يجب ألا يقل عن حرفين.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'اكتب بريدًا إلكترونيًا صحيحًا.';
    } elseif (strlen($password) < 10) {
        $error = 'كلمة المرور يجب ألا تقل عن 10 أحرف.';
    } elseif ($password !== $confirm) {
        $error = 'كلمتا المرور غير متطابقتين.';
    } else {
        $check = db()->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
        $check->execute([':email' => $email]);

        if ($check->fetch()) {
            $error = 'هذا البريد مسجل بالفعل. يمكنك تسجيل الدخول بدلًا من ذلك.';
        } else {
            try {
                db()->beginTransaction();

                $stmt = db()->prepare(
                    'INSERT INTO users
                        (name, email, password_hash, status)
                     VALUES
                        (:name, :email, :password_hash, "active")'
                );

                $stmt->execute([
                    ':name' => $name,
                    ':email' => $email,
                    ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
                ]);

                $userId = (int)db()->lastInsertId();

                db()->commit();

                customer_pending_verification_session($userId);

                $sent = customer_send_verification_email(
                    $userId,
                    $email,
                    $name
                );

                if ($sent) {
                    customer_set_notice('success', 'تم إنشاء حسابك. أرسلنا كود تحقق إلى بريدك الإلكتروني.');
                } else {
                    customer_set_notice('error', 'تم إنشاء الحساب، لكن تعذر إرسال كود التحقق. يمكنك إعادة المحاولة من صفحة التأكيد.');
                }

                redirect(url('verify-email.php'));
            } catch (Throwable $e) {
                if (db()->inTransaction()) {
                    db()->rollBack();
                }

                $error = 'حدث خطأ أثناء إنشاء الحساب. حاول مرة أخرى.';
            }
        }
    }
}

require __DIR__ . '/includes/header.php';
customer_auth_styles();
?>

<main class="auth-wrap">
    <section class="auth-card">
        <h1>إنشاء حساب جديد</h1>
        <p class="auth-subtitle">أنشئ حسابك لمتابعة طلباتك وحفظ منتجاتك المفضلة.</p>

        <?php if ($error !== ''): ?>
            <div class="auth-alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('register.php')) ?>">
            <?= csrf_field() ?>

            <div class="auth-field">
                <label for="name">الاسم بالكامل</label>
                <input id="name" name="name" type="text" maxlength="80"
                    value="<?= e($name) ?>" autocomplete="name" required>
            </div>

            <div class="auth-field">
                <label for="email">البريد الإلكتروني</label>
                <input id="email" name="email" type="email" maxlength="190"
                    value="<?= e($email) ?>" autocomplete="email" required>
            </div>

            <div class="auth-field">
                <label for="password">كلمة المرور</label>
                <input id="password" name="password" type="password"
                    minlength="10" autocomplete="new-password" required>
            </div>

            <div class="auth-field">
                <label for="confirm_password">تأكيد كلمة المرور</label>
                <input id="confirm_password" name="confirm_password" type="password"
                    minlength="10" autocomplete="new-password" required>
            </div>

            <button class="auth-btn" type="submit">إنشاء الحساب</button>
        </form>

        <div class="auth-links">
            <a href="<?= e(url('login.php')) ?>">لديك حساب؟ سجل الدخول</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>