<?php
/**
 * سنيور لصيانة وقطع غيار LG
 * ملف الإعدادات العامة — عدّل بيانات قاعدة البيانات فقط.
 */
declare(strict_types=1);

if (!defined('SENIOR_APP')) {
    define('SENIOR_APP', true);
}

/* ===================== بيانات قاعدة البيانات ===================== */
/* ستجدها في لوحة Hostinger: Databases > MySQL Databases */
define('DB_HOST', 'localhost');
define('DB_NAME', 'your_database_name');
define('DB_USER', 'your_database_user');
define('DB_PASS', 'your_database_password');
define('DB_CHARSET', 'utf8mb4');

/* ===================== إعدادات عامة ===================== */
define('APP_DEBUG', false);              // اجعلها true مؤقتًا فقط لتشخيص الأخطاء
define('SITE_BASE_PATH', null);          // اتركها null (تلقائي). إذا كانت الروابط خاطئة ضع مثلًا '/senior-lg'
define('MAX_UPLOAD_BYTES', 3 * 1024 * 1024); // أقصى حجم لصورة المنتج (3 ميجا)
define('PER_PAGE', 12);                  // عدد المنتجات في الصفحة بالمتجر
define('ADMIN_PER_PAGE', 20);            // عدد الصفوف في صفحات الإدارة
define('SESSION_IDLE_SECONDS', 7200);    // انتهاء جلسة المدير بعد ساعتين من عدم النشاط

/* ===================== مسارات ===================== */
define('ROOT_PATH', dirname(__DIR__));
define('UPLOAD_DIR', ROOT_PATH . '/uploads');

if (is_string(SITE_BASE_PATH)) {
    define('BASE_PATH', rtrim(SITE_BASE_PATH, '/'));
} else {
    $__base = '';
    $__doc  = isset($_SERVER['DOCUMENT_ROOT']) ? realpath((string)$_SERVER['DOCUMENT_ROOT']) : false;
    $__app  = realpath(ROOT_PATH);
    if ($__doc !== false && $__app !== false) {
        $__d = str_replace('\\', '/', $__doc);
        $__a = str_replace('\\', '/', $__app);
        if (strpos($__a, $__d) === 0) {
            $__base = rtrim(substr($__a, strlen($__d)), '/');
        }
    }
    define('BASE_PATH', $__base);
    unset($__base, $__doc, $__app, $__d, $__a);
}

/* ===================== بيئة التشغيل ===================== */
date_default_timezone_set('Africa/Cairo');
mb_internal_encoding('UTF-8');

if (APP_DEBUG) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL);
}
ini_set('log_errors', '1');

ob_start();

if (!headers_sent()) {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: strict-origin-when-cross-origin');
}

set_exception_handler(function (Throwable $e): void {
    error_log('[senior-lg] ' . $e->getMessage() . ' @ ' . $e->getFile() . ':' . $e->getLine());
    while (ob_get_level() > 0) {
        ob_end_clean();
    }
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=utf-8');
    }
    echo '<!doctype html><html lang="ar" dir="rtl"><head><meta charset="utf-8">'
        . '<meta name="viewport" content="width=device-width,initial-scale=1"><title>خطأ مؤقت</title></head>'
        . '<body style="font-family:Tahoma,Arial,sans-serif;text-align:center;padding:60px 20px;color:#0b1f3a">'
        . '<h1>حدث خطأ مؤقت</h1><p>نعتذر عن الإزعاج، يرجى المحاولة مرة أخرى بعد قليل.</p>';
    if (APP_DEBUG) {
        echo '<pre dir="ltr" style="text-align:left;background:#f3f6fa;padding:15px;overflow:auto">'
            . htmlspecialchars((string)$e, ENT_QUOTES, 'UTF-8') . '</pre>';
    }
    echo '</body></html>';
});

/**
 * بدء الجلسة عند الحاجة فقط (لوحة الإدارة والنماذج المحمية).
 */
function start_app_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }
    $https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https');
    session_name('senior_sess');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'secure'   => $https,
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}
