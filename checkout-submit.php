<?php

declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

require_customer(true);

if (!is_post()) {
    redirect(url('checkout.php'));
}

csrf_check();

$pdo = db();
$receiptPath = null;

try {
    $customer = current_customer();

    if (!$customer) {
        throw new RuntimeException('يجب تسجيل الدخول لإتمام الطلب.');
    }

    $customerName = clean_text(
        (string)($_POST['customer_name'] ?? ''),
        150
    );

    $customerPhone = to_latin_digits(
        clean_text((string)($_POST['customer_phone'] ?? ''), 40)
    );

    $shippingCity = clean_text(
        (string)($_POST['shipping_city'] ?? ''),
        120
    );

    $shippingAddress = clean_text(
        (string)($_POST['shipping_address'] ?? ''),
        2000
    );

    $customerNotes = clean_text(
        (string)($_POST['customer_notes'] ?? ''),
        2000
    );

    $transactionReference = clean_text(
        (string)($_POST['transaction_reference'] ?? ''),
        150
    );

    $paymentMethodId = (int)($_POST['payment_method_id'] ?? 0);

    if (mb_strlen($customerName) < 2) {
        throw new RuntimeException('يرجى كتابة اسم العميل بشكل صحيح.');
    }

    $phoneDigits = preg_replace('/\D+/', '', $customerPhone);

    if (
        !preg_match('/^[0-9+\s\-()]+$/', $customerPhone) ||
        strlen($phoneDigits) < 8 ||
        strlen($phoneDigits) > 15
    ) {
        throw new RuntimeException('رقم الهاتف غير صحيح.');
    }

    if (mb_strlen($shippingCity) < 2) {
        throw new RuntimeException('يرجى إدخال المحافظة أو المدينة.');
    }

    if (mb_strlen($shippingAddress) < 5) {
        throw new RuntimeException('يرجى إدخال عنوان الشحن بالتفصيل.');
    }

    if ($paymentMethodId < 1) {
        throw new RuntimeException('يرجى اختيار وسيلة الدفع.');
    }

    // قراءة عناصر السلة: نقبل فقط معرف المنتج والكمية
    $cartJson = (string)($_POST['cart_items'] ?? '');
    $cartData = json_decode($cartJson, true);

    if (!is_array($cartData) || !$cartData || count($cartData) > 60) {
        throw new RuntimeException('السلة فارغة أو بياناتها غير صحيحة.');
    }

    $items = [];

    foreach ($cartData as $item) {
        if (!is_array($item)) {
            throw new RuntimeException('بيانات أحد المنتجات غير صحيحة.');
        }

        $productId = (int)($item['id'] ?? 0);
        $quantity = (int)($item['qty'] ?? 0);

        if (
            $productId < 1 ||
            $quantity < 1 ||
            $quantity > 99 ||
            isset($items[$productId])
        ) {
            throw new RuntimeException('بيانات المنتجات أو الكميات غير صحيحة.');
        }

        $items[$productId] = $quantity;
    }

    if (!$items) {
        throw new RuntimeException('السلة فارغة.');
    }

    // التحقق من إيصال الدفع
    if (
        !isset($_FILES['receipt']) ||
        !is_array($_FILES['receipt']) ||
        (int)$_FILES['receipt']['error'] !== UPLOAD_ERR_OK
    ) {
        throw new RuntimeException('يجب إرفاق إيصال الدفع بنجاح.');
    }

    $receipt = $_FILES['receipt'];

    if (
        !is_uploaded_file($receipt['tmp_name']) ||
        (int)$receipt['size'] < 1 ||
        (int)$receipt['size'] > 5 * 1024 * 1024
    ) {
        throw new RuntimeException('ملف الإيصال غير صالح أو يتجاوز 5 ميجابايت.');
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $finfo->file($receipt['tmp_name']);

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    if (!isset($allowedMimes[$mime])) {
        throw new RuntimeException('صيغة الإيصال غير مسموح بها.');
    }

    $shippingCost = (float)setting('shipping_cost', '0');

    if (!is_finite($shippingCost) || $shippingCost < 0) {
        throw new RuntimeException('إعدادات تكلفة الشحن غير صحيحة.');
    }

    $pdo->beginTransaction();

    // جلب المنتجات من قاعدة البيانات وقفل سجلاتها أثناء التحقق
    $ids = array_keys($items);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $productStmt = $pdo->prepare("
        SELECT
            p.id,
            p.name,
            p.sku,
            p.price,
            p.image,
            p.in_stock,
            p.stock_quantity
        FROM products p
        INNER JOIN categories c ON c.id = p.category_id
        WHERE
            p.is_active = 1
            AND c.is_active = 1
            AND p.id IN ($placeholders)
        FOR UPDATE
    ");

    $productStmt->execute($ids);
    $products = $productStmt->fetchAll();

    if (count($products) !== count($items)) {
        throw new RuntimeException('بعض المنتجات لم تعد متاحة. راجع السلة.');
    }

    $subtotal = 0.0;
    $orderItems = [];

    foreach ($products as $product) {
        $productId = (int)$product['id'];
        $quantity = $items[$productId];

        if ((int)$product['in_stock'] !== 1) {
            throw new RuntimeException(
                'المنتج "' . $product['name'] . '" غير متاح حاليًا.'
            );
        }

        if (
            $product['stock_quantity'] !== null &&
            $quantity > (int)$product['stock_quantity']
        ) {
            throw new RuntimeException(
                'الكمية المطلوبة من "' . $product['name'] . '" غير متوفرة.'
            );
        }

        $unitPrice = (float)$product['price'];
        $lineTotal = round($unitPrice * $quantity, 2);

        $subtotal += $lineTotal;

        $orderItems[] = [
            'id' => $productId,
            'name' => $product['name'],
            'sku' => $product['sku'],
            'image' => $product['image'],
            'price' => $unitPrice,
            'quantity' => $quantity,
            'line_total' => $lineTotal,
        ];
    }

    $subtotal = round($subtotal, 2);
    $total = round($subtotal + $shippingCost, 2);

    // التأكد من أن وسيلة الدفع ما زالت مفعلة
    $methodStmt = $pdo->prepare("
        SELECT id, display_name
FROM payment_methods
WHERE id = :id AND is_active = 1
LIMIT 1
FOR UPDATE
    ");

    $methodStmt->execute([':id' => $paymentMethodId]);

    $paymentMethod = $methodStmt->fetch();

    if (!$paymentMethod) {
        throw new RuntimeException('وسيلة الدفع المحددة غير متاحة.');
    }

    // حفظ الإيصال داخل مجلد التخزين المحمي
    $receiptDirectory = __DIR__ . '/storage/payment-receipts';

    if (
        !is_dir($receiptDirectory) &&
        !mkdir($receiptDirectory, 0750, true) &&
        !is_dir($receiptDirectory)
    ) {
        throw new RuntimeException('تعذر تجهيز مجلد حفظ الإيصالات.');
    }

    if (!is_writable($receiptDirectory)) {
        throw new RuntimeException('مجلد الإيصالات غير قابل للكتابة.');
    }

    $receiptPath = bin2hex(random_bytes(20))
        . '.'
        . $allowedMimes[$mime];

    if (!move_uploaded_file(
        $receipt['tmp_name'],
        $receiptDirectory . DIRECTORY_SEPARATOR . $receiptPath
    )) {
        $receiptPath = null;
        throw new RuntimeException('تعذر حفظ إيصال الدفع.');
    }

    // رقم طلب فريد
    $orderNumber = 'SLG-'
        . date('Ymd')
        . '-'
        . strtoupper(bin2hex(random_bytes(4)));

    // إنشاء الطلب
    $orderStmt = $pdo->prepare("
        INSERT INTO orders (
            order_number,
            user_id,
            payment_method_id,
            order_status,
            payment_status,
            customer_name,
            customer_email,
            customer_phone,
            shipping_address,
            shipping_city,
            customer_notes,
            subtotal,
            shipping_cost,
            total
        ) VALUES (
            :order_number,
            :user_id,
            :payment_method_id,
            'pending',
            'pending_review',
            :customer_name,
            :customer_email,
            :customer_phone,
            :shipping_address,
            :shipping_city,
            :customer_notes,
            :subtotal,
            :shipping_cost,
            :total
        )
    ");

    $orderStmt->execute([
        ':order_number' => $orderNumber,
        ':user_id' => (int)$customer['id'],
        ':payment_method_id' => $paymentMethodId,
        ':customer_name' => $customerName,
        ':customer_email' => $customer['email'],
        ':customer_phone' => $customerPhone,
        ':shipping_address' => $shippingAddress,
        ':shipping_city' => $shippingCity,
        ':customer_notes' => $customerNotes !== '' ? $customerNotes : null,
        ':subtotal' => $subtotal,
        ':shipping_cost' => $shippingCost,
        ':total' => $total,
    ]);

    $orderId = (int)$pdo->lastInsertId();

    // حفظ نسخة بيانات المنتجات وقت الطلب
    $itemStmt = $pdo->prepare("
        INSERT INTO order_items (
            order_id,
            product_id,
            product_name,
            product_sku,
            product_image,
            unit_price,
            quantity,
            line_total
        ) VALUES (
            :order_id,
            :product_id,
            :product_name,
            :product_sku,
            :product_image,
            :unit_price,
            :quantity,
            :line_total
        )
    ");

    foreach ($orderItems as $item) {
        $itemStmt->execute([
            ':order_id' => $orderId,
            ':product_id' => $item['id'],
            ':product_name' => $item['name'],
            ':product_sku' => $item['sku'] ?: null,
            ':product_image' => $item['image'] ?: null,
            ':unit_price' => $item['price'],
            ':quantity' => $item['quantity'],
            ':line_total' => $item['line_total'],
        ]);
    }

    // تسجيل عملية الدفع وإيصالها
    $paymentStmt = $pdo->prepare("
        INSERT INTO payments (
            order_id,
            payment_method_id,
            amount,
            receipt_path,
            transaction_reference,
            status
        ) VALUES (
            :order_id,
            :payment_method_id,
            :amount,
            :receipt_path,
            :transaction_reference,
            'pending'
        )
    ");

    $paymentStmt->execute([
        ':order_id' => $orderId,
        ':payment_method_id' => $paymentMethodId,
        ':amount' => $total,
        ':receipt_path' => $receiptPath,
        ':transaction_reference' => $transactionReference !== ''
            ? $transactionReference
            : null,
    ]);

    // تسجيل أول حالة للطلب
    $historyStmt = $pdo->prepare("
        INSERT INTO order_status_history (
            order_id,
            old_status,
            new_status,
            changed_by_admin_id,
            note
        ) VALUES (
            :order_id,
            NULL,
            'pending',
            NULL,
            :note
        )
    ");

    $historyStmt->execute([
        ':order_id' => $orderId,
        ':note' => 'تم إنشاء الطلب بواسطة العميل.',
    ]);


    $pdo->commit();

    /*
 * إرسال إشعار الطلب الجديد إلى بريد الأدمن.
 * فشل البريد لا يؤثر على الطلب بعد حفظه.
 */
    $notificationEmail = trim((string)setting('order_notification_email', ''));

    if (
        $notificationEmail !== '' &&
        filter_var($notificationEmail, FILTER_VALIDATE_EMAIL)
    ) {
        try {
            $scheme = (
                !empty($_SERVER['HTTPS']) &&
                $_SERVER['HTTPS'] !== 'off'
            ) ? 'https' : 'http';

            $host = preg_replace(
                '/[^a-zA-Z0-9.\-:]/',
                '',
                (string)($_SERVER['HTTP_HOST'] ?? '')
            );

            $adminOrderUrl = $host !== ''
                ? $scheme . '://' . $host . url('admin/order-details.php?id=' . $orderId)
                : url('admin/order-details.php?id=' . $orderId);

            $itemsHtml = '';

            foreach ($orderItems as $item) {
                $itemsHtml .= '
                <tr>
                    <td style="padding:12px;border-bottom:1px solid #eee;text-align:right;">
                        ' . e($item['name']) . '
                        ' . (!empty($item['sku'])
                    ? '<br><small style="color:#777;">كود: ' . e($item['sku']) . '</small>'
                    : '') . '
                    </td>
                    <td style="padding:12px;border-bottom:1px solid #eee;text-align:center;">
                        ' . (int)$item['quantity'] . '
                    </td>
                    <td style="padding:12px;border-bottom:1px solid #eee;text-align:left;">
                        ' . e(money($item['line_total'])) . '
                    </td>
                </tr>
            ';
            }

            $emailHtml = '
        <!DOCTYPE html>
        <html lang="ar" dir="rtl">
        <head>
            <meta charset="UTF-8">
            <meta name="viewport" content="width=device-width, initial-scale=1">
            <title>طلب جديد</title>
        </head>

        <body style="margin:0;padding:25px;background:#f4f6f5;font-family:Arial,Tahoma,sans-serif;color:#26332b;">

            <div style="max-width:700px;margin:0 auto;background:#fff;border-radius:12px;overflow:hidden;">

                <div style="background:#244b35;color:#fff;padding:25px;text-align:center;">
                    <h1 style="margin:0;font-size:24px;">طلب جديد من المتجر</h1>
                    <p style="margin:10px 0 0;color:#e5f3e9;">
                        تم استلام طلب شراء جديد بنجاح
                    </p>
                </div>

                <div style="padding:25px;">

                    <div style="background:#f0f7f2;border:1px solid #d5e8da;border-radius:8px;padding:15px;margin-bottom:22px;">
                        <strong>رقم الطلب:</strong>
                        <span dir="ltr">' . e($orderNumber) . '</span>
                    </div>

                    <h2 style="font-size:18px;margin:0 0 15px;">بيانات العميل</h2>

                    <table style="width:100%;border-collapse:collapse;margin-bottom:25px;">
                        <tr>
                            <td style="padding:9px;border-bottom:1px solid #eee;"><strong>الاسم</strong></td>
                            <td style="padding:9px;border-bottom:1px solid #eee;">' . e($customerName) . '</td>
                        </tr>
                        <tr>
                            <td style="padding:9px;border-bottom:1px solid #eee;"><strong>البريد الإلكتروني</strong></td>
                            <td style="padding:9px;border-bottom:1px solid #eee;" dir="ltr">' . e((string)$customer['email']) . '</td>
                        </tr>
                        <tr>
                            <td style="padding:9px;border-bottom:1px solid #eee;"><strong>الهاتف</strong></td>
                            <td style="padding:9px;border-bottom:1px solid #eee;" dir="ltr">' . e($customerPhone) . '</td>
                        </tr>
                        <tr>
                            <td style="padding:9px;border-bottom:1px solid #eee;"><strong>المدينة</strong></td>
                            <td style="padding:9px;border-bottom:1px solid #eee;">' . e($shippingCity) . '</td>
                        </tr>
                        <tr>
                            <td style="padding:9px;border-bottom:1px solid #eee;"><strong>العنوان</strong></td>
                            <td style="padding:9px;border-bottom:1px solid #eee;">' . e($shippingAddress) . '</td>
                        </tr>
                    </table>

                    <h2 style="font-size:18px;margin:0 0 15px;">المنتجات المطلوبة</h2>

                    <table style="width:100%;border-collapse:collapse;margin-bottom:25px;">
                        <thead>
                            <tr style="background:#f4f6f5;">
                                <th style="padding:12px;text-align:right;">المنتج</th>
                                <th style="padding:12px;text-align:center;">الكمية</th>
                                <th style="padding:12px;text-align:left;">الإجمالي</th>
                            </tr>
                        </thead>
                        <tbody>
                            ' . $itemsHtml . '
                        </tbody>
                    </table>

                    <h2 style="font-size:18px;margin:0 0 15px;">ملخص الدفع</h2>

                    <table style="width:100%;border-collapse:collapse;margin-bottom:20px;">
                        <tr>
                            <td style="padding:9px;">قيمة المنتجات</td>
                            <td style="padding:9px;text-align:left;">' . e(money($subtotal)) . '</td>
                        </tr>
                        <tr>
                            <td style="padding:9px;">الشحن</td>
                            <td style="padding:9px;text-align:left;">' . e(money($shippingCost)) . '</td>
                        </tr>
                        <tr style="background:#f0f7f2;font-weight:bold;">
                            <td style="padding:13px;">الإجمالي</td>
                            <td style="padding:13px;text-align:left;">' . e(money($total)) . '</td>
                        </tr>
                    </table>

                    <p>
                        <strong>وسيلة الدفع:</strong>
                        ' . e($paymentMethod['display_name']) . '
                    </p>

                    <p>
                        <strong>حالة الطلب:</strong>
                        طلب جديد - في انتظار المراجعة
                    </p>

                    ' . ($transactionReference !== ''
                ? '<p><strong>رقم العملية:</strong> ' . e($transactionReference) . '</p>'
                : '') . '

                    ' . ($customerNotes !== ''
                ? '<p><strong>ملاحظات العميل:</strong><br>' . nl2br(e($customerNotes)) . '</p>'
                : '') . '

                    <div style="text-align:center;margin-top:30px;">
                        <a href="' . e($adminOrderUrl) . '"
                           style="display:inline-block;background:#244b35;color:#fff;text-decoration:none;padding:14px 28px;border-radius:7px;font-weight:bold;">
                            عرض تفاصيل الطلب في لوحة التحكم
                        </a>
                    </div>

                </div>

                <div style="background:#f4f6f5;padding:15px;text-align:center;color:#777;font-size:12px;">
                    إشعار تلقائي من متجر ' . e((string)setting('store_name', 'Senior LG')) . '
                </div>

            </div>

        </body>
        </html>';

            $sent = customer_send_email(
                $notificationEmail,
                'طلب جديد ' . $orderNumber,
                $emailHtml
            );

            if (!$sent) {
                error_log('Senior LG: Failed to send order notification for order ' . $orderNumber);
            }
        } catch (Throwable $mailException) {
            error_log(
                'Senior LG order notification error for ' .
                    $orderNumber . ': ' . $mailException->getMessage()
            );
        }
    }

    redirect(
        url('order-success.php?number=' . rawurlencode($orderNumber))
    );
} catch (Throwable $exception) {

    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    // حذف الإيصال إذا فشلت عملية إنشاء الطلب
    if ($receiptPath !== null) {
        $savedFile = __DIR__
            . '/storage/payment-receipts/'
            . $receiptPath;

        if (is_file($savedFile)) {
            @unlink($savedFile);
        }
    }

    flash('error', $exception->getMessage());

    redirect(url('checkout.php'));
}
