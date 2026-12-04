<?php

declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

start_app_session();

$validCustomerDestination = static function ($destination): string {
    if (
        !is_string($destination) ||
        $destination === '' ||
        !str_starts_with($destination, '/') ||
        str_starts_with($destination, '//') ||
        strpos($destination, chr(92)) !== false ||
        preg_match('/[\r\n]/', $destination)
    ) {
        return '';
    }

    $parts = parse_url($destination);

    if ($parts === false || isset($parts['host']) || isset($parts['scheme'])) {
        return '';
    }

    $path = (string)($parts['path'] ?? '');
    $base = rtrim(BASE_PATH, '/');

    if ($base !== '' && $path !== $base && !str_starts_with($path, $base . '/')) {
        return '';
    }

    return $destination;
};

if (!is_post() && isset($_GET['next'])) {
    $requestedDestination = $validCustomerDestination((string)$_GET['next']);

    if ($requestedDestination !== '') {
        $_SESSION['customer_intended_url'] = $requestedDestination;
    }
}

$existingCustomer = current_customer();

if ($existingCustomer) {
    if (empty($existingCustomer['email_verified_at'])) {
        redirect(url('verify-email.php'));
    }

    $destination = $validCustomerDestination(
        $_SESSION['customer_intended_url'] ?? ''
    );

    unset($_SESSION['customer_intended_url']);

    redirect(
        $destination !== ''
            ? $destination
            : url('account.php')
    );
}

$pageTitle = 'تسجيل الدخول';
$navActive = '';

$error = '';
$email = '';

start_app_session();

$lockedUntil = (int)($_SESSION['customer_login_lock'] ?? 0);
$lockLeft = max(0, $lockedUntil - time());

if (is_post()) {
    csrf_check();

    $email = mb_strtolower(trim((string)($_POST['email'] ?? '')));
    $password = (string)($_POST['password'] ?? '');
    $remember = isset($_POST['remember']);

    $lockedUntil = (int)($_SESSION['customer_login_lock'] ?? 0);
    $lockLeft = max(0, $lockedUntil - time());

    if ($lockLeft > 0) {
        $error = 'تم إيقاف محاولات الدخول مؤقتًا. حاول بعد ' . (int)ceil($lockLeft / 60) . ' دقيقة.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
        $error = 'تأكد من كتابة البريد الإلكتروني وكلمة المرور.';
    } else {
        $stmt = db()->prepare(
            'SELECT id, password_hash, status, email_verified_at
FROM users
WHERE email = :email
LIMIT 1'
        );

        $stmt->execute([':email' => $email]);
        $user = $stmt->fetch();

        $valid = $user
            && $user['status'] === 'active'
            && !empty($user['password_hash'])
            && password_verify($password, $user['password_hash']);

        if ($valid) {
    unset(
        $_SESSION['customer_login_fails'],
        $_SESSION['customer_login_lock']
    );

    $userId = (int)$user['id'];

    // تحديث تشفير كلمة المرور عند الحاجة.
    if (password_needs_rehash($user['password_hash'], PASSWORD_DEFAULT)) {
        db()->prepare(
            'UPDATE users SET password_hash = :hash WHERE id = :id'
        )->execute([
            ':hash' => password_hash($password, PASSWORD_DEFAULT),
            ':id' => $userId,
        ]);
    }

    // الحساب موجود لكن البريد لم يتم تأكيده.
    if (empty($user['email_verified_at'])) {
        customer_pending_verification_session($userId);

        customer_set_notice(
            'error',
            'حسابك لم يتم تأكيده بعد. أدخل كود التحقق المرسل إلى بريدك الإلكتروني.'
        );

        redirect(url('verify-email.php'));
    }

    // تسجيل دخول فعلي للحساب المؤكد فقط.
    customer_login_session($userId, $remember);

    $destination = $validCustomerDestination(
        $_SESSION['customer_intended_url'] ?? ''
    );

    unset($_SESSION['customer_intended_url']);

    redirect(
        $destination !== ''
            ? $destination
            : url('account.php')
    );
}

        $fails = (int)($_SESSION['customer_login_fails'] ?? 0) + 1;

        if ($fails >= 5) {
            $_SESSION['customer_login_fails'] = 0;
            $_SESSION['customer_login_lock'] = time() + 600;
            $error = 'محاولات الدخول غير صحيحة. تم إيقاف الدخول لمدة 10 دقائق.';
        } else {
            $_SESSION['customer_login_fails'] = $fails;
            $error = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';
            usleep(350000);
        }
    }
}

require __DIR__ . '/includes/header.php';
customer_auth_styles();
?>

<main class="auth-wrap">
    <section class="auth-card">
        <h1>تسجيل الدخول</h1>
        <p class="auth-subtitle">سجل الدخول للوصول إلى حسابك وطلباتك.</p>

        <?php if ($error !== ''): ?>
            <div class="auth-alert error"><?= e($error) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('login.php')) ?>">
            <?= csrf_field() ?>

            <div class="auth-field">
                <label for="email">البريد الإلكتروني</label>
                <input id="email" name="email" type="email"
                    value="<?= e($email) ?>" autocomplete="email" required>
            </div>

            <div class="auth-field">
                <label for="password">كلمة المرور</label>
                <input id="password" name="password" type="password"
                    autocomplete="current-password" required>
            </div>

            <label class="auth-check">
                <input type="checkbox" name="remember" value="1">
                <span>تذكرني على هذا الجهاز لمدة 30 يومًا</span>
            </label>

            <button class="auth-btn" type="submit">دخول</button>
        </form>

        <div class="auth-links">
            <a href="<?= e(url('forgot-password.php')) ?>">نسيت كلمة المرور؟</a>
            <a href="<?= e(url('register.php')) ?>">إنشاء حساب جديد</a>
        </div>
    </section>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>