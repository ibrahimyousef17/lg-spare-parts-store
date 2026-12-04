<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/returns.php';
require_customer();
$customer = current_customer();
if (!is_post()) { redirect(url('account.php')); }
csrf_check();

$orderId = (int)($_POST['order_id'] ?? 0);
$reason = (string)($_POST['reason'] ?? '');
$allowedReasons = ['changed_mind','not_needed','damaged','wrong_item','defective','not_as_described'];
$method = (string)($_POST['refund_method'] ?? '');
$recipientName = clean_text($_POST['recipient_name'] ?? '', 190);
$phone = clean_text(to_latin_digits((string)($_POST['recipient_phone'] ?? '')), 40);
$bankName = clean_text($_POST['bank_name'] ?? '', 150);
$bankAccount = clean_text(to_latin_digits((string)($_POST['bank_account'] ?? '')), 190);
$note = trim((string)($_POST['customer_note'] ?? ''));
$note = mb_substr($note, 0, 2000);
if (!in_array($reason, $allowedReasons, true) || !in_array($method, ['vodafone_cash','bank_transfer'], true) || mb_strlen($recipientName) < 2) {
    customer_set_notice('error', 'راجع سبب الإرجاع وبيانات استلام المبلغ.');
    redirect(url('order-details.php?id=' . $orderId));
}
if (($method === 'vodafone_cash' && !preg_match('/^[0-9+]{10,15}$/', preg_replace('/[\s-]+/', '', $phone))) ||
    ($method === 'bank_transfer' && ($bankName === '' || $bankAccount === ''))) {
    customer_set_notice('error', 'بيانات استلام المبلغ غير مكتملة أو غير صحيحة.');
    redirect(url('order-details.php?id=' . $orderId));
}

$selected = $_POST['items'] ?? [];
if (!is_array($selected)) { $selected = []; }
$uploadedPaths = [];
try {
    $pdo = db();
    $pdo->beginTransaction();
    $orderSt = $pdo->prepare('SELECT * FROM orders WHERE id = :id AND user_id = :uid FOR UPDATE');
    $orderSt->execute([':id' => $orderId, ':uid' => (int)$customer['id']]);
    $order = $orderSt->fetch();
    if (!$order) { throw new RuntimeException('الطلب غير موجود.'); }
    [$eligible, $why] = return_order_eligibility($order, (int)$customer['id']);
    if (!$eligible) { throw new RuntimeException($why); }

    $itemSt = $pdo->prepare('SELECT * FROM order_items WHERE id = :id AND order_id = :oid FOR UPDATE');
    $availableSt = $pdo->prepare(
        "SELECT oi.quantity - COALESCE((
            SELECT SUM(rii.quantity) FROM return_request_items rii
            INNER JOIN return_requests rr ON rr.id=rii.return_request_id
            WHERE rii.order_item_id=oi.id AND rr.status <> 'rejected'
        ),0) AS remaining
        FROM order_items oi WHERE oi.id=:id"
    );
    $chosen = [];
    $requestedValue = 0.0;
    foreach ($selected as $itemId => $data) {
        if (!is_array($data) || empty($data['selected'])) { continue; }
        $itemId = (int)$itemId;
        $quantity = (int)($data['quantity'] ?? 0);
        if ($itemId < 1 || $quantity < 1) { throw new RuntimeException('حدد كمية صحيحة لكل منتج.'); }
        $itemSt->execute([':id' => $itemId, ':oid' => $orderId]);
        $item = $itemSt->fetch();
        if (!$item) { throw new RuntimeException('أحد المنتجات المحددة لا يتبع هذا الطلب.'); }
        $availableSt->execute([':id' => $itemId]);
        $remaining = (int)$availableSt->fetchColumn();
        if ($quantity > $remaining) { throw new RuntimeException('الكمية المطلوبة أكبر من الكمية المتاحة للإرجاع لأحد المنتجات.'); }
        $chosen[] = ['item' => $item, 'quantity' => $quantity];
        $requestedValue += (float)$item['unit_price'] * $quantity;
    }
    if (!$chosen) { throw new RuntimeException('اختر منتجًا واحدًا على الأقل للإرجاع.'); }

    $reservedSt = $pdo->prepare(
        "SELECT COALESCE(SUM(rii.line_total),0)
         FROM return_request_items rii INNER JOIN return_requests rr ON rr.id=rii.return_request_id
         WHERE rr.order_id=:id AND rr.status <> 'rejected'"
    );
    $reservedSt->execute([':id' => $orderId]);
    $reservedValue = (float)$reservedSt->fetchColumn();
    $paid = return_order_paid_amount($orderId);
    if ($requestedValue + $reservedValue > $paid + 0.009) {
        throw new RuntimeException('قيمة المنتجات المطلوب إرجاعها تتجاوز المبلغ المدفوع المتاح للاسترداد.');
    }

    $shippingPayer = in_array($reason, ['changed_mind','not_needed'], true) ? 'customer' : 'store';
    $insert = $pdo->prepare(
        'INSERT INTO return_requests
        (order_id,user_id,reason,customer_note,refund_method,recipient_name,recipient_phone,bank_name,bank_account,return_shipping_paid_by,status)
        VALUES (:order_id,:user_id,:reason,:note,:method,:recipient,:phone,:bank_name,:bank_account,:shipping,\'pending_review\')'
    );
    $insert->execute([
        ':order_id'=>$orderId, ':user_id'=>(int)$customer['id'], ':reason'=>$reason, ':note'=>$note,
        ':method'=>$method, ':recipient'=>$recipientName, ':phone'=>$method==='vodafone_cash'?$phone:null,
        ':bank_name'=>$method==='bank_transfer'?$bankName:null, ':bank_account'=>$method==='bank_transfer'?$bankAccount:null,
        ':shipping'=>$shippingPayer,
    ]);
    $returnId = (int)$pdo->lastInsertId();
    $insertItem = $pdo->prepare(
        'INSERT INTO return_request_items (return_request_id,order_item_id,product_name,unit_price,quantity,line_total)
         VALUES (:rid,:item,:name,:price,:qty,:total)'
    );
    foreach ($chosen as $entry) {
        $item=$entry['item']; $qty=$entry['quantity'];
        $insertItem->execute([
            ':rid'=>$returnId, ':item'=>(int)$item['id'], ':name'=>$item['product_name'],
            ':price'=>$item['unit_price'], ':qty'=>$qty, ':total'=>number_format((float)$item['unit_price']*$qty,2,'.',''),
        ]);
    }

    $files = $_FILES['attachments'] ?? null;
    if (is_array($files) && isset($files['name']) && is_array($files['name'])) {
        $count = count($files['name']);
        if ($count > 4) { throw new RuntimeException('يمكن إرفاق 4 صور كحد أقصى.'); }
        $attachmentInsert = $pdo->prepare('INSERT INTO return_attachments (return_request_id,file_path,original_name) VALUES (:rid,:path,:name)');
        for ($i=0; $i<$count; $i++) {
            if (($files['error'][$i] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { continue; }
            $one = ['name'=>$files['name'][$i], 'type'=>$files['type'][$i] ?? '', 'tmp_name'=>$files['tmp_name'][$i] ?? '', 'error'=>$files['error'][$i], 'size'=>$files['size'][$i] ?? 0];
            $path = return_upload_image($one, 'return-attachments');
            if ($path) {
                $uploadedPaths[] = $path;
                $attachmentInsert->execute([':rid'=>$returnId, ':path'=>$path, ':name'=>mb_substr(basename((string)$one['name']),0,190)]);
            }
        }
    }
    $pdo->commit();

    $adminEmail = trim(setting('order_notification_email',''));
    if ($adminEmail !== '' && filter_var($adminEmail,FILTER_VALIDATE_EMAIL)) {
        $subject = 'طلب إرجاع جديد #' . $returnId;
        $html = '<div dir="rtl" style="font-family:Tahoma,Arial"><h2>طلب إرجاع جديد</h2><p>رقم الطلب: '.e($order['order_number']).'</p><p>رقم الإرجاع: '.$returnId.'</p><p><a href="'.e(customer_absolute_url('admin/return-details.php?id='.$returnId)).'">مراجعة الطلب</a></p></div>';
        customer_send_email($adminEmail,$subject,$html);
    }
    customer_set_notice('success','تم إرسال طلب الإرجاع بنجاح. سيقوم فريق المتجر بمراجعته وإشعارك بالتحديثات.');
} catch (Throwable $e) {
    if (db()->inTransaction()) { db()->rollBack(); }
    foreach ($uploadedPaths as $path) { @unlink(ROOT_PATH.'/storage/'.$path); }
    customer_set_notice('error',$e instanceof RuntimeException ? $e->getMessage() : 'تعذر إرسال طلب الإرجاع حاليًا.');
    if (!($e instanceof RuntimeException)) { error_log('Senior LG return request error: '.$e->getMessage()); }
}
redirect(url('order-details.php?id='.$orderId));
