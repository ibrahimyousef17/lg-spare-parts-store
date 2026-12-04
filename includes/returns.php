<?php
declare(strict_types=1);

/**
 * Shared return/refund helpers. Loaded after includes/functions.php.
 */
function returns_enabled(): bool
{
    return setting('returns_enabled', '1') === '1';
}

function returns_period_days(): int
{
    return max(1, min(90, (int) setting('return_period_days', '14')));
}

function return_status_label(string $status): string
{
    return [
        'pending_review' => 'قيد مراجعة الطلب',
        'approved' => 'تمت الموافقة',
        'rejected' => 'مرفوض',
        'awaiting_product' => 'في انتظار استلام المنتج',
        'received' => 'تم استلام المنتج ومراجعته',
        'refunded' => 'تم رد المبلغ',
    ][$status] ?? $status;
}

function return_reason_label(string $reason): string
{
    return [
        'changed_mind' => 'تغيير الرأي',
        'not_needed' => 'لم أعد بحاجة إليه',
        'damaged' => 'المنتج تالف',
        'wrong_item' => 'وصلني منتج مختلف',
        'defective' => 'المنتج به عيب',
        'not_as_described' => 'المنتج غير مطابق للوصف',
    ][$reason] ?? $reason;
}

function return_order_delivered_at(int $orderId): ?string
{
    $st = db()->prepare(
        "SELECT MIN(created_at) FROM order_status_history
         WHERE order_id = :id AND new_status = 'delivered'"
    );
    $st->execute([':id' => $orderId]);
    $value = $st->fetchColumn();
    return $value ? (string)$value : null;
}

function return_order_paid_amount(int $orderId): float
{
    $st = db()->prepare(
        "SELECT COALESCE(SUM(amount), 0) FROM payments
         WHERE order_id = :id AND status = 'approved'"
    );
    $st->execute([':id' => $orderId]);
    return (float)$st->fetchColumn();
}

function return_order_eligibility(array $order, int $userId): array
{
    if (!returns_enabled()) {
        return [false, 'طلبات الإرجاع غير مفعّلة حاليًا.', null];
    }
    if ((int)$order['user_id'] !== $userId) {
        return [false, 'هذا الطلب غير متاح لحسابك.', null];
    }
    if ($order['order_status'] !== 'delivered') {
        return [false, 'يمكن طلب الإرجاع بعد تسجيل استلام الطلب فقط.', null];
    }
    if ($order['payment_status'] !== 'paid') {
        return [false, 'لا يمكن إرجاع طلب لم يتم اعتماد دفعه.', null];
    }
    $deliveredAt = return_order_delivered_at((int)$order['id']);
    if (!$deliveredAt) {
        return [false, 'لا يوجد تاريخ تسليم مسجل لهذا الطلب. يرجى التواصل مع المتجر.', null];
    }
    $deadline = strtotime($deliveredAt . ' +' . returns_period_days() . ' days');
    if ($deadline === false || time() > $deadline) {
        return [false, 'انتهت مدة الإرجاع المحددة لهذا الطلب.', $deliveredAt];
    }
    return [true, '', $deliveredAt];
}

function return_remaining_item_quantity(int $orderItemId): int
{
    $st = db()->prepare(
        "SELECT oi.quantity - COALESCE((
            SELECT SUM(rii.quantity)
            FROM return_request_items rii
            INNER JOIN return_requests rr ON rr.id = rii.return_request_id
            WHERE rii.order_item_id = oi.id AND rr.status <> 'rejected'
        ), 0)
        FROM order_items oi WHERE oi.id = :id"
    );
    $st->execute([':id' => $orderItemId]);
    return max(0, (int)$st->fetchColumn());
}

function return_upload_image(array $file, string $directory, int $maxBytes = 5_000_000): ?string
{
    if (($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return null;
    }
    if (($file['error'] ?? UPLOAD_ERR_OK) !== UPLOAD_ERR_OK) {
        throw new RuntimeException('تعذر رفع الصورة. حاول مرة أخرى.');
    }
    if (($file['size'] ?? 0) < 1 || $file['size'] > $maxBytes || !is_uploaded_file($file['tmp_name'] ?? '')) {
        throw new RuntimeException('حجم الصورة غير صالح أو يتجاوز الحد المسموح (5 ميجابايت).');
    }
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $extensions = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($extensions[$mime])) {
        throw new RuntimeException('يسمح فقط بصور JPG أو PNG أو WebP.');
    }
    $dir = ROOT_PATH . '/storage/' . trim($directory, '/');
    if (!is_dir($dir) && !mkdir($dir, 0750, true) && !is_dir($dir)) {
        throw new RuntimeException('تعذر تجهيز مجلد حفظ الصور.');
    }
    $name = bin2hex(random_bytes(24)) . '.' . $extensions[$mime];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $name)) {
        throw new RuntimeException('تعذر حفظ الصورة المرفوعة.');
    }
    return trim($directory, '/') . '/' . $name;
}

function return_notify_customer(int $userId, string $subject, string $message, int $returnId = 0): void
{
    try {
        $st = db()->prepare('SELECT name, email FROM users WHERE id = :id LIMIT 1');
        $st->execute([':id' => $userId]);
        $user = $st->fetch();
        if (!$user || !filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
            return;
        }
        $safeName = e((string)$user['name']);
        $extraLink = '';
        if ($returnId > 0) {
            $orderSt = db()->prepare('SELECT order_id FROM return_requests WHERE id = :id AND user_id = :uid');
            $orderSt->execute([':id' => $returnId, ':uid' => $userId]);
            $orderId = (int)$orderSt->fetchColumn();
            if ($orderId > 0) {
                $detailsUrl = customer_absolute_url('order-details.php?id=' . $orderId);
                $extraLink = '<p><a href="' . e($detailsUrl) . '" style="display:inline-block;padding:11px 18px;background:#1565c0;color:#fff;text-decoration:none;border-radius:8px">متابعة طلب الإرجاع</a></p>';
                $proofSt = db()->prepare('SELECT 1 FROM refunds WHERE return_request_id = :id');
                $proofSt->execute([':id' => $returnId]);
                if ($proofSt->fetchColumn()) {
                    $proofUrl = customer_absolute_url('return-proof.php?id=' . $returnId);
                    $extraLink .= '<p><a href="' . e($proofUrl) . '">عرض صورة إثبات التحويل</a></p>';
                }
            }
        }
        $html = '<!doctype html><html lang="ar" dir="rtl"><meta charset="utf-8"><body style="font-family:Tahoma,Arial,sans-serif;color:#12305a;line-height:1.9">'
            . '<h2>مرحبًا ' . $safeName . '</h2><p>' . nl2br(e($message)) . '</p>'
            . $extraLink . '<p>شكرًا لاستخدامك متجر سنيور.</p></body></html>';
        customer_send_email((string)$user['email'], $subject, $html);
    } catch (Throwable $e) {
        error_log('Senior LG return notification failed: ' . $e->getMessage());
    }
}
