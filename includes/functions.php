<?php
/**
 * الدوال المشتركة — يتم تضمين هذا الملف في كل صفحة.
 */
declare(strict_types=1);

require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../config/database.php';

/* ============================================================
 * أدوات عامة
 * ============================================================ */

function e(?string $value): string
{
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $path = ''): string
{
    return BASE_PATH . '/' . ltrim($path, '/');
}

function asset(string $path): string
{
    $file    = ROOT_PATH . '/assets/' . $path;
    $version = is_file($file) ? (string)filemtime($file) : '1';
    return url('assets/' . $path) . '?v=' . $version;
}

function upload_url(?string $name): string
{
    if ($name) {
        $safe = basename($name);
        if ($safe !== '' && is_file(UPLOAD_DIR . '/' . $safe)) {
            return url('uploads/' . rawurlencode($safe));
        }
    }
    return url('assets/images/placeholder.svg');
}

function redirect(string $to): never
{
    header('Location: ' . $to);
    exit;
}

function to_latin_digits(string $value): string
{
    return strtr($value, [
        '٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4',
        '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9',
        '۰' => '0', '۱' => '1', '۲' => '2', '۳' => '3', '۴' => '4',
        '۵' => '5', '۶' => '6', '۷' => '7', '۸' => '8', '۹' => '9',
        '٫' => '.', '،' => ',',
    ]);
}

function format_price(float|int|string|null $amount): string
{
    $n = (float)$amount;
    if (abs($n - round($n)) < 0.005) {
        return number_format($n, 0, '.', ',');
    }
    return number_format($n, 2, '.', ',');
}

function money(float|int|string|null $amount): string
{
    return format_price($amount) . ' ج.م';
}

function discount_percent(array $product): int
{
    $price = (float)($product['price'] ?? 0);
    $old   = (float)($product['old_price'] ?? 0);
    if ($old > 0 && $old > $price) {
        return (int)round((($old - $price) / $old) * 100);
    }
    return 0;
}

/* ============================================================
 * الإعدادات
 * ============================================================ */

function settings(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [
            'store_name'  => 'سنيور لصيانة وقطع غيار LG',
            'phone'       => '01025509311',
            'whatsapp'    => '01025509311',
            'address'     => '',
            'description' => 'متخصصون في قطع غيار ومستلزمات أجهزة LG.',
        ];
        $rows = db()->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $row) {
            $val = (string)($row['setting_value'] ?? '');
            if ($val !== '' || $row['setting_key'] === 'address') {
                $cache[$row['setting_key']] = $val;
            }
        }
    }
    return $cache;
}

function setting(string $key, string $default = ''): string
{
    $all = settings();
    return isset($all[$key]) ? (string)$all[$key] : $default;
}

/** تحويل رقم هاتف مصري/دولي إلى صيغة واتساب الدولية (بدون +). */
function wa_number(string $number): string
{
    $digits = preg_replace('/\D+/', '', to_latin_digits($number)) ?? '';
    if (str_starts_with($digits, '00')) {
        $digits = substr($digits, 2);
    } elseif (str_starts_with($digits, '0')) {
        $digits = '20' . substr($digits, 1);
    }
    return $digits;
}

function wa_link(string $text = ''): string
{
    $link = 'https://wa.me/' . wa_number(setting('whatsapp', '01025509311'));
    if ($text !== '') {
        $link .= '?text=' . rawurlencode($text);
    }
    return $link;
}

function tel_link(): string
{
    $digits = preg_replace('/[^0-9+]/', '', to_latin_digits(setting('phone', '01025509311'))) ?? '';
    return 'tel:' . $digits;
}

/* ============================================================
 * الأقسام والمنتجات (الواجهة)
 * ============================================================ */

function active_categories(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = db()->query(
            'SELECT id, name, icon FROM categories WHERE is_active = 1 ORDER BY sort_order ASC, id ASC'
        )->fetchAll();
    }
    return $cache;
}

function category_counts(): array
{
    static $cache = null;
    if ($cache === null) {
        $cache = [];
        $rows = db()->query(
            'SELECT category_id, COUNT(*) AS c FROM products WHERE is_active = 1 GROUP BY category_id'
        )->fetchAll();
        foreach ($rows as $r) {
            $cache[(int)$r['category_id']] = (int)$r['c'];
        }
    }
    return $cache;
}

/**
 * تطبيع كلمات البحث العربية والإنجليزية لتقليل اختلافات الكتابة.
 */
function normalize_product_search(string $value): string
{
    $value = to_latin_digits(mb_strtolower(trim($value), 'UTF-8'));
    $value = strtr($value, [
        'أ' => 'ا', 'إ' => 'ا', 'آ' => 'ا', 'ٱ' => 'ا',
        'ى' => 'ي', 'ئ' => 'ي', 'ؤ' => 'و', 'ة' => 'ه',
        'ـ' => '',
    ]);
    $value = preg_replace('/[\x{064B}-\x{065F}\x{0670}]/u', '', $value) ?? $value;
    $value = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $value) ?? $value;
    $value = preg_replace('/\s+/u', ' ', $value) ?? $value;
    return trim($value);
}

/** مسافة تحرير Unicode لأن levenshtein() المدمجة تقارن بايتات UTF-8. */
function unicode_edit_distance(string $a, string $b): int
{
    $aa = preg_split('//u', $a, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $bb = preg_split('//u', $b, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $n = count($aa);
    $m = count($bb);

    if ($n === 0) return $m;
    if ($m === 0) return $n;
    if ($m > $n) return unicode_edit_distance($b, $a);

    $previous = range(0, $m);
    for ($i = 1; $i <= $n; $i++) {
        $current = [$i];
        for ($j = 1; $j <= $m; $j++) {
            $cost = ($aa[$i - 1] === $bb[$j - 1]) ? 0 : 1;
            $current[$j] = min(
                $current[$j - 1] + 1,
                $previous[$j] + 1,
                $previous[$j - 1] + $cost
            );
        }
        $previous = $current;
    }
    return $previous[$m];
}

function product_text_similarity(string $query, string $text): int
{
    $query = normalize_product_search($query);
    $text = normalize_product_search($text);
    if ($query === '' || $text === '') return 0;
    if ($query === $text || str_contains($text, $query)) return 100;
    if (str_contains($query, $text)) return 90;

    $queryWords = preg_split('/\s+/u', $query, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    $textWords = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
    if (!$queryWords || !$textWords) return 0;

    $wordScores = [];
    foreach ($queryWords as $queryWord) {
        $best = 0;
        foreach ($textWords as $textWord) {
            if ($queryWord === $textWord) {
                $best = 100;
                break;
            }
            if (str_contains($textWord, $queryWord) || str_contains($queryWord, $textWord)) {
                $short = min(mb_strlen($queryWord, 'UTF-8'), mb_strlen($textWord, 'UTF-8'));
                $long = max(mb_strlen($queryWord, 'UTF-8'), mb_strlen($textWord, 'UTF-8'));
                $score = $long > 0 ? (int)round(($short / $long) * 100) : 0;
            } else {
                $maxLength = max(mb_strlen($queryWord, 'UTF-8'), mb_strlen($textWord, 'UTF-8'));
                $distance = unicode_edit_distance($queryWord, $textWord);
                $score = $maxLength > 0 ? (int)round((1 - ($distance / $maxLength)) * 100) : 0;
            }
            $best = max($best, $score);
        }
        $wordScores[] = $best;
    }

    $tokenScore = array_sum($wordScores) / count($wordScores);
    $maxLength = max(mb_strlen($query, 'UTF-8'), mb_strlen($text, 'UTF-8'));
    $fullDistance = unicode_edit_distance($query, $text);
    $fullScore = $maxLength > 0 ? (1 - ($fullDistance / $maxLength)) * 100 : 0;

    return (int)round(($tokenScore * 0.75) + ($fullScore * 0.25));
}

function product_search_score(string $query, array $product): int
{
    $nameScore = product_text_similarity($query, (string)($product['name'] ?? ''));
    $sku = trim((string)($product['sku'] ?? ''));
    $skuScore = $sku !== '' ? product_text_similarity($query, $sku) : 0;
    return max($nameScore, $skuScore);
}

/**
 * جلب المنتجات المنشورة مع البحث الضبابي والفلترة والترتيب.
 * عند البحث: تُعرض النتائج ذات التشابه 50% فأكثر، والأقرب أولاً.
 * @return array{items: array<int, array>, total: int}
 */
function query_products(array $o = []): array
{
    $where  = ['p.is_active = 1', 'c.is_active = 1'];
    $params = [];

    $q = trim((string)($o['q'] ?? ''));
    if (!empty($o['category_id'])) {
        $where[] = 'p.category_id = :cat';
        $params[':cat'] = (int)$o['category_id'];
    }
    if (!empty($o['featured'])) {
        $where[] = 'p.is_featured = 1';
    }
    if (!empty($o['offers'])) {
        $where[] = 'p.old_price IS NOT NULL AND p.old_price > p.price';
    }
    if (!empty($o['exclude_id'])) {
        $where[] = 'p.id <> :ex';
        $params[':ex'] = (int)$o['exclude_id'];
    }

    $orderMap = [
        'newest'     => 'p.created_at DESC, p.id DESC',
        'price_asc'  => 'p.price ASC, p.id DESC',
        'price_desc' => 'p.price DESC, p.id DESC',
        'name'       => 'p.name ASC',
    ];
    $sort = (string)($o['sort'] ?? 'newest');
    $order = $orderMap[$sort] ?? $orderMap['newest'];
    $whereSql = implode(' AND ', $where);
    $from = 'FROM products p INNER JOIN categories c ON c.id = p.category_id';

    $limit = max(1, (int)($o['limit'] ?? 12));
    $offset = max(0, (int)($o['offset'] ?? 0));

    if ($q !== '') {
        // لا نستخدم LIKE وحده هنا حتى لا نفقد المنتجات التي بها أخطاء إملائية.
        $stmt = db()->prepare("SELECT p.*, c.name AS category_name $from WHERE $whereSql");
        $stmt->execute($params);
        $products = $stmt->fetchAll();
        $matched = [];

        foreach ($products as $product) {
            $score = product_search_score($q, $product);
            if ($score >= 50) {
                $product['search_score'] = $score;
                $matched[] = $product;
            }
        }

        usort($matched, static function (array $a, array $b) use ($sort): int {
            $scoreCompare = ((int)$b['search_score']) <=> ((int)$a['search_score']);
            if ($scoreCompare !== 0) return $scoreCompare;
            return match ($sort) {
                'price_asc' => ((float)$a['price'] <=> (float)$b['price']) ?: ((int)$b['id'] <=> (int)$a['id']),
                'price_desc' => ((float)$b['price'] <=> (float)$a['price']) ?: ((int)$b['id'] <=> (int)$a['id']),
                'name' => strcasecmp((string)$a['name'], (string)$b['name']),
                default => strcmp((string)$b['created_at'], (string)$a['created_at']) ?: ((int)$b['id'] <=> (int)$a['id']),
            };
        });

        $total = count($matched);
        return ['items' => array_slice($matched, $offset, $limit), 'total' => $total];
    }

    $countStmt = db()->prepare("SELECT COUNT(*) $from WHERE $whereSql");
    $countStmt->execute($params);
    $total = (int)$countStmt->fetchColumn();

    $sql = "SELECT p.*, c.name AS category_name $from WHERE $whereSql ORDER BY $order LIMIT :lim OFFSET :off";
    $stmt = db()->prepare($sql);
    foreach ($params as $k => $v) {
        $stmt->bindValue($k, $v, is_int($v) ? PDO::PARAM_INT : PDO::PARAM_STR);
    }
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->bindValue(':off', $offset, PDO::PARAM_INT);
    $stmt->execute();

    return ['items' => $stmt->fetchAll(), 'total' => $total];
}

function render_404(string $message = 'الصفحة المطلوبة غير موجودة.'): never
{
    http_response_code(404);
    $pageTitle = 'الصفحة غير موجودة';
    $navActive = '';
    require ROOT_PATH . '/includes/header.php';
    echo '<main class="container section"><div class="empty-state">'
        . '<div class="empty-icon">🔍</div><h1>404</h1><p>' . e($message) . '</p>'
        . '<a class="btn btn-primary" href="' . e(url('index.php')) . '">العودة للرئيسية</a></div></main>';
    require ROOT_PATH . '/includes/footer.php';
    exit;
}

/**
 * روابط الترقيم.
 */
function pagination(int $total, int $perPage, int $page, string $baseUrl, array $params = []): string
{
    $pages = (int)ceil($total / max(1, $perPage));
    if ($pages <= 1) {
        return '';
    }
    $link = function (int $n) use ($baseUrl, $params): string {
        $p = $params;
        if ($n > 1) {
            $p['page'] = $n;
        } else {
            unset($p['page']);
        }
        return $baseUrl . ($p ? '?' . http_build_query($p) : '');
    };

    $html = '<nav class="pagination" aria-label="التنقل بين الصفحات">';
    if ($page > 1) {
        $html .= '<a class="page-link" href="' . e($link($page - 1)) . '" rel="prev">السابق</a>';
    }
    $shown = [];
    for ($i = 1; $i <= $pages; $i++) {
        if ($i === 1 || $i === $pages || abs($i - $page) <= 2) {
            $shown[] = $i;
        }
    }
    $prev = 0;
    foreach ($shown as $i) {
        if ($prev && $i - $prev > 1) {
            $html .= '<span class="page-gap">…</span>';
        }
        $html .= $i === $page
            ? '<span class="page-link active" aria-current="page">' . $i . '</span>'
            : '<a class="page-link" href="' . e($link($i)) . '">' . $i . '</a>';
        $prev = $i;
    }
    if ($page < $pages) {
        $html .= '<a class="page-link" href="' . e($link($page + 1)) . '" rel="next">التالي</a>';
    }
    return $html . '</nav>';
}

/* ============================================================
 * الجلسات والحماية (CSRF + المدير)
 * ============================================================ */

function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_check(): void
{
    start_app_session();
    $sent = (string)($_POST['csrf_token'] ?? '');
    $real = (string)($_SESSION['csrf'] ?? '');
    if ($real === '' || $sent === '' || !hash_equals($real, $sent)) {
        http_response_code(419);
        while (ob_get_level() > 0) {
            ob_end_clean();
        }
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><title>انتهت الجلسة</title>'
            . '<body style="font-family:Tahoma,Arial,sans-serif;text-align:center;padding:60px 20px">'
            . '<h1>انتهت صلاحية الصفحة</h1><p>يرجى العودة للخلف وتحديث الصفحة ثم إعادة المحاولة.</p></body></html>';
        exit;
    }
}

function is_post(): bool
{
    return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST';
}

function flash(string $type, string $message): void
{
    start_app_session();
    $_SESSION['flash'][] = [$type, $message];
}

function flashes(): array
{
    start_app_session();
    $f = $_SESSION['flash'] ?? [];
    unset($_SESSION['flash']);
    return $f;
}

function admin_logged_in(): bool
{
    start_app_session();
    if (empty($_SESSION['admin_id'])) {
        return false;
    }
    $last = (int)($_SESSION['last_activity'] ?? 0);
    if ($last > 0 && (time() - $last) > SESSION_IDLE_SECONDS) {
        admin_logout_session();
        return false;
    }
    $_SESSION['last_activity'] = time();
    return true;
}

function current_admin(): ?array
{
    static $admin = false;
    if ($admin === false) {
        $admin = null;
        if (admin_logged_in()) {
            $stmt = db()->prepare('SELECT id, username FROM admins WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => (int)$_SESSION['admin_id']]);
            $row = $stmt->fetch();
            $admin = $row ?: null;
        }
    }
    return $admin;
}

function require_admin(): array
{
    $admin = current_admin();
    if ($admin === null) {
        if (!empty($_SESSION['admin_id'])) {
            admin_logout_session();
        }
        redirect(url('admin/login.php'));
    }
    return $admin;
}

function admin_logout_session(): void
{
    start_app_session();
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $p = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires'  => time() - 42000,
            'path'     => $p['path'],
            'domain'   => $p['domain'],
            'secure'   => $p['secure'],
            'httponly' => $p['httponly'],
            'samesite' => 'Lax',
        ]);
    }
    session_destroy();
}

/* ============================================================
 * رفع الصور
 * ============================================================ */

/**
 * رفع صورة منتج بعد التحقق من النوع والحجم والأبعاد.
 * يعيد اسم الملف الجديد، أو null إن لم يُرفع شيء. عند الخطأ يضع الرسالة في $error.
 */
function handle_image_upload(string $field, ?string &$error = null): ?string
{
    $error = null;
    if (empty($_FILES[$field]) || !is_array($_FILES[$field])) {
        return null;
    }
    $f = $_FILES[$field];
    $code = (int)($f['error'] ?? UPLOAD_ERR_NO_FILE);

    if ($code === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        $error = 'حجم الصورة أكبر من الحد المسموح به (3 ميجابايت).';
        return null;
    }
    if ($code !== UPLOAD_ERR_OK) {
        $error = 'تعذر رفع الصورة، حاول مرة أخرى.';
        return null;
    }
    if (!is_uploaded_file((string)$f['tmp_name'])) {
        $error = 'ملف غير صالح.';
        return null;
    }
    if ((int)$f['size'] > MAX_UPLOAD_BYTES) {
        $error = 'حجم الصورة أكبر من 3 ميجابايت.';
        return null;
    }

    $info = @getimagesize((string)$f['tmp_name']);
    if ($info === false) {
        $error = 'الملف المرفوع ليس صورة صالحة.';
        return null;
    }
    $mime = (string)($info['mime'] ?? '');
    if (class_exists('finfo')) {
        $real = (new finfo(FILEINFO_MIME_TYPE))->file((string)$f['tmp_name']);
        if (is_string($real)) {
            $mime = $real;
        }
    }
    $allowed = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif',
    ];
    if (!isset($allowed[$mime])) {
        $error = 'الصيغ المسموحة: JPG, PNG, WEBP, GIF فقط.';
        return null;
    }
    if ($info[0] > 8000 || $info[1] > 8000 || $info[0] < 10 || $info[1] < 10) {
        $error = 'أبعاد الصورة غير مناسبة.';
        return null;
    }

    if (!is_dir(UPLOAD_DIR) && !@mkdir(UPLOAD_DIR, 0755, true)) {
        $error = 'تعذر إنشاء مجلد الرفع، تحقق من صلاحيات المجلد uploads.';
        return null;
    }
    $name = 'p_' . bin2hex(random_bytes(10)) . '.' . $allowed[$mime];
    if (!@move_uploaded_file((string)$f['tmp_name'], UPLOAD_DIR . '/' . $name)) {
        $error = 'تعذر حفظ الصورة، تحقق من صلاحيات المجلد uploads.';
        return null;
    }
    @chmod(UPLOAD_DIR . '/' . $name, 0644);
    return $name;
}

function delete_upload(?string $name): void
{
    if (!$name) {
        return;
    }
    $safe = basename($name);
    $path = UPLOAD_DIR . '/' . $safe;
    if ($safe !== '' && preg_match('/^p_[a-f0-9]{20}\.(jpg|png|webp|gif)$/', $safe) && is_file($path)) {
        @unlink($path);
    }
}

/* ============================================================
 * تحقق من المدخلات
 * ============================================================ */

/** تحويل نص رقمي (يدعم الأرقام العربية) إلى float أو null إن لم يكن صالحًا. */
function parse_decimal(string $value): ?float
{
    $v = trim(to_latin_digits($value));
    $v = str_replace([',', ' '], ['', ''], $v);
    if ($v === '' || !is_numeric($v)) {
        return null;
    }
    return (float)$v;
}

function clean_text(?string $value, int $max): string
{
    $v = trim((string)$value);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $v) ?? '';
    return mb_substr($v, 0, $max);
}


// Customer authentication layer.
require_once __DIR__ . '/customer-auth.php';
