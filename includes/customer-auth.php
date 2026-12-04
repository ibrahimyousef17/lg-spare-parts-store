<?php
declare(strict_types=1);

defined('SENIOR_APP') || exit;

const CUSTOMER_REMEMBER_COOKIE = 'senior_customer_remember';
const CUSTOMER_REMEMBER_DAYS = 30;

/* =========================================================
   SESSION & COOKIE
========================================================= */

function customer_is_https(): bool
{
    return (
        !empty($_SERVER['HTTPS']) &&
        $_SERVER['HTTPS'] !== 'off'
    ) || (
        ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https'
    );
}

function customer_set_remember_cookie(string $token, int $expires): void
{
    setcookie(CUSTOMER_REMEMBER_COOKIE, $token, [
        'expires'  => $expires,
        'path'     => '/',
        'secure'   => customer_is_https(),
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
}

function customer_clear_remember_cookie(): void
{
    customer_set_remember_cookie('', time() - 3600);
    unset($_COOKIE[CUSTOMER_REMEMBER_COOKIE]);
}

function customer_delete_remember_token(): void
{
    $token = (string)($_COOKIE[CUSTOMER_REMEMBER_COOKIE] ?? '');

    if (preg_match('/^[a-f0-9]{64}$/', $token)) {
        db()->prepare(
            'DELETE FROM customer_sessions WHERE token_hash = :hash'
        )->execute([
            ':hash' => hash('sha256', $token),
        ]);
    }

    customer_clear_remember_cookie();
}

/* =========================================================
   REMEMBER ME
========================================================= */

function customer_create_remember_token(int $userId): void
{
    start_app_session();

    $token = bin2hex(random_bytes(32));
    $expires = time() + (CUSTOMER_REMEMBER_DAYS * 86400);

    db()->prepare(
        'INSERT INTO customer_sessions
            (user_id, token_hash, expires_at, last_used_at)
         VALUES
            (:user_id, :token_hash, :expires_at, NOW())'
    )->execute([
        ':user_id'    => $userId,
        ':token_hash' => hash('sha256', $token),
        ':expires_at' => date('Y-m-d H:i:s', $expires),
    ]);

    customer_set_remember_cookie($token, $expires);
}

function customer_restore_remembered_session(): bool
{
    start_app_session();

    if (!empty($_SESSION['customer_id'])) {
        return true;
    }

    $token = (string)($_COOKIE[CUSTOMER_REMEMBER_COOKIE] ?? '');

    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return false;
    }

    $stmt = db()->prepare(
        'SELECT cs.id AS session_id, u.id AS user_id
FROM customer_sessions cs
INNER JOIN users u ON u.id = cs.user_id
WHERE cs.token_hash = :token_hash
  AND cs.expires_at > NOW()
  AND u.status = "active"
  AND u.email_verified_at IS NOT NULL
LIMIT 1'
    );

    $stmt->execute([
        ':token_hash' => hash('sha256', $token),
    ]);

    $row = $stmt->fetch();

    if (!$row) {
        customer_clear_remember_cookie();
        return false;
    }

    $newToken = bin2hex(random_bytes(32));
    $expires = time() + (CUSTOMER_REMEMBER_DAYS * 86400);

    db()->beginTransaction();

    try {
        db()->prepare(
            'DELETE FROM customer_sessions WHERE id = :id'
        )->execute([
            ':id' => (int)$row['session_id'],
        ]);

        db()->prepare(
            'INSERT INTO customer_sessions
                (user_id, token_hash, expires_at, last_used_at)
             VALUES
                (:user_id, :token_hash, :expires_at, NOW())'
        )->execute([
            ':user_id'    => (int)$row['user_id'],
            ':token_hash' => hash('sha256', $newToken),
            ':expires_at' => date('Y-m-d H:i:s', $expires),
        ]);

        db()->commit();
    } catch (Throwable $e) {
        db()->rollBack();
        customer_clear_remember_cookie();
        throw $e;
    }

    session_regenerate_id(true);
    $_SESSION['customer_id'] = (int)$row['user_id'];

    customer_set_remember_cookie($newToken, $expires);

    return true;
}

/* =========================================================
   CUSTOMER AUTHENTICATION
========================================================= */

function customer_logged_in(): bool
{
    $customer = current_customer();

    return $customer !== null
        && !empty($customer['email_verified_at']);
}

function current_customer(): ?array
{
    start_app_session();

    $userId = (int)($_SESSION['customer_id'] ?? 0);

    // استعادة جلسة Remember Me عند عدم وجود جلسة عادية.
    if ($userId <= 0) {
        if (!customer_restore_remembered_session()) {
            return null;
        }

        $userId = (int)($_SESSION['customer_id'] ?? 0);
    }

    if ($userId <= 0) {
        return null;
    }

    $stmt = db()->prepare(
        'SELECT id, name, email, email_verified_at, status, created_at
         FROM users
         WHERE id = :id
         LIMIT 1'
    );

    $stmt->execute([
        ':id' => $userId,
    ]);

    $customer = $stmt->fetch();

    if (!$customer || $customer['status'] !== 'active') {
        unset($_SESSION['customer_id']);

        customer_delete_remember_token();

        return null;
    }

    // نسمح بجلب بيانات المستخدم غير المؤكد
    // حتى يستطيع الوصول إلى صفحة إدخال كود التحقق.
    return $customer;
}

function customer_login_session(int $userId, bool $remember = false): void
{
    start_app_session();

    customer_delete_remember_token();

    session_regenerate_id(true);
    $_SESSION['customer_id'] = $userId;

    if ($remember) {
        customer_create_remember_token($userId);
    }
}

/**
 * إنشاء جلسة مؤقتة لمستخدم ينتظر تأكيد البريد الإلكتروني.
 * هذه الجلسة لا تعتبر تسجيل دخول فعليًا.
 */
function customer_pending_verification_session(int $userId): void
{
    start_app_session();

    customer_delete_remember_token();

    session_regenerate_id(true);

    $_SESSION['customer_id'] = $userId;
}

function customer_logout_session(): void
{
    start_app_session();

    customer_delete_remember_token();

    unset(
        $_SESSION['customer_id'],
        $_SESSION['customer_intended_url']
    );

    // لا نستخدم session_destroy هنا حتى لا تتأثر جلسة الأدمن.
}

function require_customer(bool $verifiedEmailRequired = false): void
{
    $customer = current_customer();

    if (!$customer) {
        $_SESSION['customer_intended_url'] =
            $_SERVER['REQUEST_URI'] ?? url('account.php');

        redirect(url('login.php'));
    }

    if (empty($customer['email_verified_at'])) {
        redirect(url('verify-email.php'));
    }
}

/* =========================================================
   EMAIL
========================================================= */

function customer_absolute_url(string $path): string
{
    $https = customer_is_https();
    $scheme = $https ? 'https' : 'http';
    $host = $_SERVER['HTTP_HOST'] ?? 'localhost';

    return $scheme . '://' . $host . url($path);
}


function customer_send_email(string $to, string $subject, string $message): bool
{
    $configPath = dirname(__DIR__) . '/config/mail.local.php';

    if (!is_file($configPath)) {
        error_log('Senior LG SMTP: mail configuration file is missing.');
        return false;
    }

    $mailConfig = require $configPath;

    if (!is_array($mailConfig)) {
        error_log('Senior LG SMTP: invalid mail configuration.');
        return false;
    }

    require_once dirname(__DIR__) . '/app/Services/MailService.php';

    return MailService::send(
        $mailConfig,
        $to,
        $subject,
        $message
    );
}

/* =========================================================
   EMAIL VERIFICATION
========================================================= */

function customer_create_verification_token(int $userId): string
{
    $token = bin2hex(random_bytes(32));

    db()->prepare(
        'DELETE FROM email_verifications
         WHERE user_id = :user_id AND used_at IS NULL'
    )->execute([
        ':user_id' => $userId,
    ]);

    db()->prepare(
        'INSERT INTO email_verifications
            (user_id, token_hash, expires_at)
         VALUES
            (:user_id, :token_hash, :expires_at)'
    )->execute([
        ':user_id'    => $userId,
        ':token_hash' => hash('sha256', $token),
        ':expires_at' => date('Y-m-d H:i:s', time() + 86400),
    ]);

    return $token;
}


/**
 * عدد الثواني المتبقية قبل السماح بإعادة إرسال كود التحقق.
 */
function customer_verification_resend_wait(int $userId): int
{
    $stmt = db()->prepare(
        'SELECT created_at
         FROM email_verifications
         WHERE user_id = :user_id
           AND used_at IS NULL
         ORDER BY id DESC
         LIMIT 1'
    );

    $stmt->execute([':user_id' => $userId]);
    $row = $stmt->fetch();

    if (!$row) {
        return 0;
    }

    $createdAt = strtotime((string)$row['created_at']);

    if ($createdAt === false) {
        return 0;
    }

    return max(0, 60 - (time() - $createdAt));
}

/**
 * إرسال كود تحقق مكوّن من 6 أرقام.
 */
function customer_send_verification_email(
    int $userId,
    string $email,
    string $name
): bool {
    if (customer_verification_resend_wait($userId) > 0) {
        return false;
    }

    $code = str_pad(
        (string)random_int(0, 999999),
        6,
        '0',
        STR_PAD_LEFT
    );

    // إلغاء أي أكواد سابقة لم تستخدم.
    db()->prepare(
        'DELETE FROM email_verifications
         WHERE user_id = :user_id AND used_at IS NULL'
    )->execute([
        ':user_id' => $userId,
    ]);

    // تخزين الكود بصورة آمنة.
    $hashedCode = password_hash($code, PASSWORD_DEFAULT);

    $stmt = db()->prepare(
        'INSERT INTO email_verifications
            (user_id, token_hash, expires_at, attempts)
         VALUES
            (:user_id, :token_hash, :expires_at, 0)'
    );

    $stmt->execute([
        ':user_id' => $userId,
        ':token_hash' => $hashedCode,
        ':expires_at' => date('Y-m-d H:i:s', time() + 600),
    ]);

    $verificationId = (int)db()->lastInsertId();

    $message =
        "مرحبًا {$name}\n\n" .
        "كود تأكيد بريدك الإلكتروني في متجر Senior LG هو:\n\n" .
        "{$code}\n\n" .
        "صلاحية الكود 10 دقائق فقط.\n" .
        "لأمان حسابك، لا تشارك هذا الكود مع أي شخص.\n\n" .
        "إذا لم تطلب إنشاء الحساب، يمكنك تجاهل هذه الرسالة.";

    $sent = customer_send_email(
        $email,
        'كود تأكيد البريد الإلكتروني - Senior LG',
        $message
    );

    if (!$sent) {
        // السماح بإعادة المحاولة فور فشل الإرسال.
        db()->prepare(
            'DELETE FROM email_verifications WHERE id = :id'
        )->execute([
            ':id' => $verificationId,
        ]);
    }

    return $sent;
}

/**
 * التحقق من كود البريد الإلكتروني.
 * الحد الأقصى 5 محاولات.
 */
function customer_verify_email_code(int $userId, string $code): bool
{
    if (!preg_match('/^[0-9]{6}$/', $code)) {
        return false;
    }

    db()->beginTransaction();

    try {
        $stmt = db()->prepare(
            'SELECT id, token_hash, attempts
             FROM email_verifications
             WHERE user_id = :user_id
               AND used_at IS NULL
               AND expires_at > NOW()
             ORDER BY id DESC
             LIMIT 1
             FOR UPDATE'
        );

        $stmt->execute([
            ':user_id' => $userId,
        ]);

        $verification = $stmt->fetch();

        if (!$verification || (int)$verification['attempts'] >= 5) {
            db()->commit();
            return false;
        }

        if (!password_verify($code, $verification['token_hash'])) {
            db()->prepare(
                'UPDATE email_verifications
                 SET attempts = attempts + 1
                 WHERE id = :id AND attempts < 5'
            )->execute([
                ':id' => (int)$verification['id'],
            ]);

            db()->commit();
            return false;
        }

        db()->prepare(
            'UPDATE users
             SET email_verified_at = NOW(), updated_at = NOW()
             WHERE id = :user_id'
        )->execute([
            ':user_id' => $userId,
        ]);

        // إبطال جميع أكواد التحقق السابقة لهذا الحساب.
        db()->prepare(
            'UPDATE email_verifications
             SET used_at = NOW()
             WHERE user_id = :user_id AND used_at IS NULL'
        )->execute([
            ':user_id' => $userId,
        ]);

        db()->commit();

        return true;

    } catch (Throwable $e) {
        if (db()->inTransaction()) {
            db()->rollBack();
        }

        throw $e;
    }
}


function customer_verify_email(string $token): bool
{
    if (!preg_match('/^[a-f0-9]{64}$/', $token)) {
        return false;
    }

    $stmt = db()->prepare(
        'SELECT id, user_id
         FROM email_verifications
         WHERE token_hash = :hash
           AND used_at IS NULL
           AND expires_at > NOW()
         LIMIT 1'
    );

    $stmt->execute([
        ':hash' => hash('sha256', $token),
    ]);

    $row = $stmt->fetch();

    if (!$row) {
        return false;
    }

    db()->beginTransaction();

    try {
        db()->prepare(
            'UPDATE users
             SET email_verified_at = NOW(), updated_at = NOW()
             WHERE id = :user_id'
        )->execute([
            ':user_id' => (int)$row['user_id'],
        ]);

        db()->prepare(
            'UPDATE email_verifications
             SET used_at = NOW()
             WHERE id = :id'
        )->execute([
            ':id' => (int)$row['id'],
        ]);

        db()->commit();
        return true;
    } catch (Throwable $e) {
        db()->rollBack();
        throw $e;
    }
}

/* =========================================================
   PASSWORD RESET
========================================================= */

function customer_create_password_reset_token(int $userId): string
{
    $token = bin2hex(random_bytes(32));

    db()->prepare(
        'DELETE FROM password_reset_tokens
         WHERE user_id = :user_id'
    )->execute([
        ':user_id' => $userId,
    ]);

    db()->prepare(
        'INSERT INTO password_reset_tokens
            (user_id, token_hash, expires_at)
         VALUES
            (:user_id, :token_hash, :expires_at)'
    )->execute([
        ':user_id'    => $userId,
        ':token_hash' => hash('sha256', $token),
        ':expires_at' => date('Y-m-d H:i:s', time() + 3600),
    ]);

    return $token;
}

function customer_send_password_reset_email(
    int $userId,
    string $email,
    string $name
): bool {
    $token = customer_create_password_reset_token($userId);

    $link = customer_absolute_url(
        'reset-password.php?token=' . urlencode($token)
    );

    $message =
        "مرحبًا {$name}\n\n" .
        "لإعادة تعيين كلمة المرور، افتح الرابط التالي:\n\n" .
        $link . "\n\n" .
        "صلاحية الرابط ساعة واحدة.\n\n" .
        "إذا لم تطلب إعادة تعيين كلمة المرور، تجاهل هذه الرسالة.";

    return customer_send_email(
        $email,
        'إعادة تعيين كلمة المرور - Senior LG',
        $message
    );
}

/* =========================================================
   CUSTOMER NOTICES & UI
========================================================= */

function customer_set_notice(string $type, string $message): void
{
    start_app_session();

    $_SESSION['customer_notice'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function customer_get_notice(): ?array
{
    start_app_session();

    $notice = $_SESSION['customer_notice'] ?? null;
    unset($_SESSION['customer_notice']);

    return is_array($notice) ? $notice : null;
}

function customer_auth_styles(): void
{
    ?>
    <style>
        .auth-wrap{max-width:520px;margin:55px auto;padding:0 16px}
        .auth-card{background:#fff;border:1px solid #e8e8e8;border-radius:18px;padding:30px;box-shadow:0 12px 35px rgba(0,0,0,.06)}
        .auth-card h1{font-size:25px;margin:0 0 10px;color:#222}
        .auth-subtitle{color:#777;line-height:1.8;margin:0 0 25px}
        .auth-field{margin-bottom:17px}
        .auth-field label{display:block;font-weight:700;margin-bottom:8px}
        .auth-field input{width:100%;height:48px;padding:0 13px;border:1px solid #ddd;border-radius:9px;font:inherit;box-sizing:border-box}
        .auth-field input:focus{outline:none;border-color:#315f38;box-shadow:0 0 0 3px rgba(49,95,56,.1)}
        .auth-btn{width:100%;border:0;border-radius:9px;padding:14px;background:#315f38;color:#fff;font:inherit;font-weight:700;cursor:pointer}
        .auth-btn:hover{background:#244b35}
        .auth-links{display:flex;flex-wrap:wrap;justify-content:space-between;gap:12px;margin-top:20px}
        .auth-links a{color:#315f38;text-decoration:none;font-weight:700}
        .auth-alert{padding:13px 15px;border-radius:9px;margin-bottom:18px;line-height:1.7}
        .auth-alert.error{background:#fff0f0;color:#a32626}
        .auth-alert.success{background:#edf8ef;color:#246333}
        .auth-check{display:flex;align-items:center;gap:9px;margin:15px 0}
        .auth-check input{width:17px;height:17px}
        .auth-muted{color:#777;font-size:14px;line-height:1.8}
        @media(max-width:520px){.auth-card{padding:22px 18px}.auth-wrap{margin:30px auto}}
    </style>
    <?php
}

function customer_favorite_product_ids(): array
{
    static $favoriteIds = null;

    if ($favoriteIds !== null) {
        return $favoriteIds;
    }

    $favoriteIds = [];

    if (!customer_logged_in()) {
        return $favoriteIds;
    }

    $customer = current_customer();

    if (!$customer) {
        return $favoriteIds;
    }

    $stmt = db()->prepare("
        SELECT product_id
        FROM favorites
        WHERE user_id = :user_id
    ");

    $stmt->execute([
        'user_id' => $customer['id'],
    ]);

    $favoriteIds = array_map(
        'intval',
        $stmt->fetchAll(PDO::FETCH_COLUMN)
    );

    return $favoriteIds;
}
