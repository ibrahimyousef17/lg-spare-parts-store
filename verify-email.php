<?php

declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$pageTitle = 'تأكيد البريد الإلكتروني';
$navActive = '';

$error = '';
$success = '';

/*
 * دعم روابط التأكيد القديمة فقط.
 */
$token = trim((string)($_GET['token'] ?? ''));

if ($token !== '') {
    if (customer_verify_email($token)) {
        $success = 'تم تأكيد بريدك الإلكتروني بنجاح.';

        if (customer_logged_in()) {
            customer_set_notice('success', $success);
            redirect(url('account.php'));
        }
    } else {
        $error = 'رابط التأكيد غير صالح أو انتهت صلاحيته.';
    }
}

/*
 * معالجة إدخال الكود وإعادة الإرسال.
 */
if (is_post()) {
    csrf_check();

    $customer = current_customer();
    $action = (string)($_POST['action'] ?? '');

    if (!$customer) {
        $error = 'سجل الدخول أولًا لتأكيد بريدك الإلكتروني.';
    } elseif (!empty($customer['email_verified_at'])) {
        customer_set_notice('success', 'بريدك الإلكتروني مؤكد بالفعل.');
        redirect(url('account.php'));
    } elseif ($action === 'verify') {
        $code = trim((string)($_POST['code'] ?? ''));

        if (!preg_match('/^[0-9]{6}$/', $code)) {
            $error = 'اكتب كود التحقق المكوّن من 6 أرقام.';
        } elseif (
            customer_verify_email_code((int)$customer['id'], $code)
        ) {
            customer_set_notice(
                'success',
                'تم تأكيد بريدك الإلكتروني بنجاح. يمكنك الآن استخدام حسابك.'
            );

            redirect(url('account.php'));
        } else {
            $error = 'الكود غير صحيح أو انتهت صلاحيته أو تجاوزت عدد المحاولات المسموحة.';
        }
    } elseif ($action === 'resend') {
        $wait = customer_verification_resend_wait((int)$customer['id']);

        if ($wait > 0) {
            $error = 'انتظر ' . $wait . ' ثانية قبل طلب كود جديد.';
        } else {
            $sent = customer_send_verification_email(
                (int)$customer['id'],
                $customer['email'],
                $customer['name']
            );

            if ($sent) {
                customer_set_notice(
                    'success',
                    'تم إرسال كود تحقق جديد إلى بريدك الإلكتروني.'
                );

                redirect(url('verify-email.php'));
            } else {
                $error = 'تعذر إرسال الكود حاليًا. حاول مرة أخرى بعد قليل.';
            }
        }
    }
}

$customer = current_customer();
$notice = customer_get_notice();

$resendWait = (
    $customer &&
    empty($customer['email_verified_at'])
) ? customer_verification_resend_wait((int)$customer['id']) : 0;

require __DIR__ . '/includes/header.php';
customer_auth_styles();
?>

<main class="auth-wrap">
    <section class="auth-card">

        <h1>تأكيد البريد الإلكتروني</h1>

        <p class="auth-subtitle">
            أدخل كود التحقق المكوّن من 6 أرقام الذي أرسلناه إلى بريدك الإلكتروني.
        </p>

        <?php if ($notice): ?>
            <div class="auth-alert <?= e($notice['type']) ?>">
                <?= e($notice['message']) ?>
            </div>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <div class="auth-alert error">
                <?= e($error) ?>
            </div>
        <?php endif; ?>

        <?php if ($success !== ''): ?>
            <div class="auth-alert success">
                <?= e($success) ?>
            </div>
        <?php endif; ?>

        <?php if ($customer && empty($customer['email_verified_at'])): ?>

            <p class="auth-muted">
                أرسلنا الكود إلى:
                <strong dir="ltr"><?= e($customer['email']) ?></strong>
            </p>

            <form method="post" action="<?= e(url('verify-email.php')) ?>">
                <?= csrf_field() ?>

                <input type="hidden" name="action" value="verify">

                <div class="auth-field">
                    <label for="code">كود التحقق</label>

                    <input
                        id="code"
                        name="code"
                        type="text"
                        inputmode="numeric"
                        autocomplete="one-time-code"
                        pattern="[0-9]{6}"
                        maxlength="6"
                        minlength="6"
                        placeholder="000000"
                        dir="ltr"
                        required
                        style="text-align:center;letter-spacing:10px;font-size:24px;font-weight:700;">
                </div>

                <button class="auth-btn" type="submit">
                    تأكيد البريد الإلكتروني
                </button>
            </form>

            <div style="margin-top:22px;text-align:center;">
                <p class="auth-muted">
                    لم يصلك الكود؟ يمكنك طلب كود جديد بعد 60 ثانية.
                </p>

                <p class="auth-muted" id="resend-countdown"
                    data-seconds="<?= (int)$resendWait ?>">
                    <?php if ($resendWait > 0): ?>
                        متاح إعادة الإرسال بعد
                        <strong id="resend-seconds"><?= (int)$resendWait ?></strong>
                        ثانية.
                    <?php else: ?>
                        يمكنك طلب كود تحقق جديد الآن.
                    <?php endif; ?>
                </p>

                <form method="post" action="<?= e(url('verify-email.php')) ?>">
                    <?= csrf_field() ?>

                    <input type="hidden" name="action" value="resend">

                    <button
                        class="auth-btn"
                        type="submit"
                        style="background:#667085;margin-top:5px;">
                        إعادة إرسال كود التحقق
                    </button>
                </form>
            </div>

        <?php elseif ($customer && !empty($customer['email_verified_at'])): ?>

            <a
                class="auth-btn"
                style="display:block;text-align:center;text-decoration:none;box-sizing:border-box"
                href="<?= e(url('account.php')) ?>">
                الذهاب إلى حسابي
            </a>

        <?php else: ?>

            <div class="auth-links">
                <a href="<?= e(url('login.php')) ?>">تسجيل الدخول</a>
                <a href="<?= e(url('register.php')) ?>">إنشاء حساب</a>
            </div>

        <?php endif; ?>

    </section>
</main>
<script>
document.addEventListener('DOMContentLoaded', function () {
    const countdown = document.getElementById('resend-countdown');
    const resendButton = document.querySelector(
        'form input[name="action"][value="resend"]'
    )?.closest('form')?.querySelector('button[type="submit"]');

    if (!countdown || !resendButton) return;

    let seconds = parseInt(countdown.dataset.seconds || '0', 10);
    const secondsElement = document.getElementById('resend-seconds');

    function updateCountdown() {
        if (seconds <= 0) {
            countdown.textContent = 'يمكنك طلب كود تحقق جديد الآن.';
            resendButton.disabled = false;
            resendButton.style.opacity = '1';
            resendButton.style.cursor = 'pointer';
            return;
        }

        countdown.innerHTML =
            'متاح إعادة الإرسال بعد <strong id="resend-seconds">' +
            seconds +
            '</strong> ثانية.';

        resendButton.disabled = true;
        resendButton.style.opacity = '0.6';
        resendButton.style.cursor = 'not-allowed';

        seconds--;

        setTimeout(updateCountdown, 1000);
    }

    if (seconds > 0) {
        updateCountdown();
    }
});
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>