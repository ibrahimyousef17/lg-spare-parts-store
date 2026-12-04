<?php
declare(strict_types=1);

const PRODUCT_MEDIA_MAX_IMAGES = 12;
const PRODUCT_MEDIA_MAX_IMAGE_BYTES = 3 * 1024 * 1024;
const PRODUCT_MEDIA_MAX_VIDEO_BYTES = 30 * 1024 * 1024;

function product_media_dir(): string
{
    return UPLOAD_DIR . '/product-media';
}

function product_media_url(?string $filename): string
{
    $safe = $filename ? basename($filename) : '';
    if ($safe !== '' && is_file(product_media_dir() . '/' . $safe)) {
        return url('uploads/product-media/' . rawurlencode($safe));
    }
    return url('assets/images/placeholder.svg');
}

function product_media_store(array $file, string $kind, ?string &$error = null): ?string
{
    $error = null;
    $code = (int)($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($code === UPLOAD_ERR_NO_FILE) return null;
    if ($code === UPLOAD_ERR_INI_SIZE || $code === UPLOAD_ERR_FORM_SIZE) {
        $error = 'حجم الملف أكبر من الحد المسموح.';
        return null;
    }
    if ($code !== UPLOAD_ERR_OK || !is_uploaded_file((string)($file['tmp_name'] ?? ''))) {
        $error = 'تعذر رفع الملف أو أن الملف غير صالح.';
        return null;
    }

    $tmp = (string)$file['tmp_name'];
    $size = (int)($file['size'] ?? 0);
    $mime = '';
    if (class_exists('finfo')) {
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $detected = $finfo->file($tmp);
        $mime = is_string($detected) ? $detected : '';
    }

    if ($kind === 'image') {
        if ($size < 1 || $size > PRODUCT_MEDIA_MAX_IMAGE_BYTES) {
            $error = 'حجم كل صورة إضافية يجب ألا يتجاوز 3 ميجابايت.';
            return null;
        }
        $info = @getimagesize($tmp);
        $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'];
        if ($info === false || !isset($allowed[$mime]) || $info[0] < 10 || $info[1] < 10 || $info[0] > 8000 || $info[1] > 8000) {
            $error = 'صورة غير صالحة. الصيغ المسموحة JPG وPNG وWEBP وGIF.';
            return null;
        }
        $extension = $allowed[$mime];
        $prefix = 'g_';
    } else {
        if ($size < 1 || $size > PRODUCT_MEDIA_MAX_VIDEO_BYTES) {
            $error = 'حجم الفيديو يجب ألا يتجاوز 30 ميجابايت.';
            return null;
        }
        $allowed = ['video/mp4' => 'mp4', 'video/webm' => 'webm', 'video/quicktime' => 'mov'];
        if (!isset($allowed[$mime])) {
            $error = 'صيغة الفيديو غير مدعومة. استخدم MP4 أو WEBM أو MOV.';
            return null;
        }
        $extension = $allowed[$mime];
        $prefix = 'v_';
    }

    $dir = product_media_dir();
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
        $error = 'تعذر إنشاء مجلد وسائط المنتجات. تحقق من صلاحيات uploads.';
        return null;
    }
    $name = $prefix . bin2hex(random_bytes(12)) . '.' . $extension;
    if (!@move_uploaded_file($tmp, $dir . '/' . $name)) {
        $error = 'تعذر حفظ الملف المرفوع.';
        return null;
    }
    @chmod($dir . '/' . $name, 0644);
    return $name;
}

function product_media_upload_images(string $field, ?string &$error = null): array
{
    $error = null;
    $result = [];
    if (empty($_FILES[$field]) || !is_array($_FILES[$field])) return $result;
    $files = $_FILES[$field];
    $names = $files['name'] ?? [];
    if (!is_array($names)) {
        $error = 'بيانات الصور غير صالحة.';
        return $result;
    }
    $selected = 0;
    foreach ($names as $name) {
        if ((string)$name !== '') $selected++;
    }
    if ($selected > PRODUCT_MEDIA_MAX_IMAGES) {
        $error = 'يمكن إضافة 12 صورة إضافية كحد أقصى للمنتج.';
        return $result;
    }
    foreach (array_keys($names) as $index) {
        if ((int)($files['error'][$index] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) continue;
        $file = [
            'name' => $files['name'][$index] ?? '',
            'type' => $files['type'][$index] ?? '',
            'tmp_name' => $files['tmp_name'][$index] ?? '',
            'error' => $files['error'][$index] ?? UPLOAD_ERR_NO_FILE,
            'size' => $files['size'][$index] ?? 0,
        ];
        $stored = product_media_store($file, 'image', $error);
        if ($stored === null) {
            product_media_delete_files($result);
            return [];
        }
        $result[] = $stored;
    }
    return $result;
}

function product_media_delete_file(?string $filename): void
{
    $safe = $filename ? basename($filename) : '';
    if ($safe !== '' && preg_match('/^(g_[a-f0-9]{24}\.(jpg|png|webp|gif)|v_[a-f0-9]{24}\.(mp4|webm|mov))$/', $safe)) {
        $path = product_media_dir() . '/' . $safe;
        if (is_file($path)) @unlink($path);
    }
}

function product_media_delete_files(array $filenames): void
{
    foreach ($filenames as $filename) product_media_delete_file((string)$filename);
}

function product_media_delete_all_for_product(int $productId): void
{
    $stmt = db()->prepare('SELECT file_name FROM product_media WHERE product_id = :id');
    $stmt->execute([':id' => $productId]);
    $files = $stmt->fetchAll(PDO::FETCH_COLUMN);
    $delete = db()->prepare('DELETE FROM product_media WHERE product_id = :id');
    $delete->execute([':id' => $productId]);
    product_media_delete_files($files);
}
