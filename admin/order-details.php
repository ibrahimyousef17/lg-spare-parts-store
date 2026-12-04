<?php

declare(strict_types=1);

require __DIR__ . '/../includes/functions.php';

$admin = require_admin();

header('X-Robots-Tag: noindex, nofollow');

$id = max(0, (int)($_GET['id'] ?? 0));

if ($id < 1) {
    redirect(url('admin/orders.php'));
}

$self = url('admin/order-details.php?id=' . $id);

$orderStatuses = [
    'pending'    => 'بانتظار التأكيد',
    'confirmed'  => 'تم التأكيد',
    'processing' => 'قيد التجهيز',
    'shipped'    => 'تم الشحن',
    'delivered'  => 'تم التسليم',
    'cancelled'  => 'ملغي',
    'returned'   => 'مرتجع',
];

$paymentStatuses = [
    'unpaid'         => 'غير مدفوع',
    'pending_review' => 'بانتظار المراجعة',
    'paid'           => 'مدفوع',
    'rejected'       => 'مرفوض',
    'refunded'       => 'مسترد',
];

$statusClasses = [
    'pending'    => 'adm-tag-gray',
    'confirmed'  => 'adm-tag-blue',
    'processing' => 'adm-tag-blue',
    'shipped'    => 'adm-tag-blue',
    'delivered'  => 'adm-tag-green',
    'cancelled'  => 'adm-tag-red',
    'returned'   => 'adm-tag-red',
];

$paymentClasses = [
    'unpaid'         => 'adm-tag-gray',
    'pending_review' => 'adm-tag-blue',
    'paid'           => 'adm-tag-green',
    'rejected'       => 'adm-tag-red',
    'refunded'       => 'adm-tag-gray',
];

$orderStmt = db()->prepare("
    SELECT
        o.*,
        pm.display_name AS payment_method_name
    FROM orders o
    LEFT JOIN payment_methods pm
        ON pm.id = o.payment_method_id
    WHERE o.id = :id
    LIMIT 1
");

$orderStmt->execute([':id' => $id]);
$order = $orderStmt->fetch();

if (!$order) {
    flash('error', 'الطلب غير موجود.');
    redirect(url('admin/orders.php'));
}

/*
|--------------------------------------------------------------------------
| POST actions
|--------------------------------------------------------------------------
*/

if (is_post()) {
    csrf_check();

    $action = (string)($_POST['action'] ?? '');

    try {
        if ($action === 'update_order') {
            $newStatus = (string)($_POST['order_status'] ?? '');

            if (!array_key_exists($newStatus, $orderStatuses)) {
                throw new RuntimeException('حالة الطلب المحددة غير صحيحة.');
            }

            $trackingNumber = clean_text(
                (string)($_POST['tracking_number'] ?? ''),
                120
            );

            $adminNotes = clean_text(
                (string)($_POST['admin_notes'] ?? ''),
                5000
            );

            $pdo = db();
            $pdo->beginTransaction();

            // قفل الطلب أثناء التحديث لمنع تعارض التعديلات
            $currentStmt = $pdo->prepare("
        SELECT order_status
        FROM orders
        WHERE id = :id
        LIMIT 1
        FOR UPDATE
    ");

            $currentStmt->execute([':id' => $id]);
            $currentOrder = $currentStmt->fetch();

            if (!$currentOrder) {
                throw new RuntimeException('الطلب غير موجود.');
            }

            $oldStatus = (string)$currentOrder['order_status'];

            // تحديث بيانات الطلب
            $updateStmt = $pdo->prepare("
        UPDATE orders
        SET
            order_status = :order_status,
            tracking_number = :tracking_number,
            admin_notes = :admin_notes
        WHERE id = :id
        LIMIT 1
    ");

            $updateStmt->execute([
                ':order_status' => $newStatus,
                ':tracking_number' => $trackingNumber !== '' ? $trackingNumber : null,
                ':admin_notes' => $adminNotes !== '' ? $adminNotes : null,
                ':id' => $id,
            ]);

            // تسجيل تاريخ الحالة فقط عند حدوث تغيير فعلي
            if ($oldStatus !== $newStatus) {
                $historyStmt = $pdo->prepare("
            INSERT INTO order_status_history (
                order_id,
                old_status,
                new_status,
                changed_by_admin_id,
                note
            ) VALUES (
                :order_id,
                :old_status,
                :new_status,
                :admin_id,
                :note
            )
        ");

                $historyStmt->execute([
                    ':order_id' => $id,
                    ':old_status' => $oldStatus,
                    ':new_status' => $newStatus,
                    ':admin_id' => (int)$admin['id'],
                    ':note' => $adminNotes !== '' ? $adminNotes : null,
                ]);
            }

            $pdo->commit();

            flash('success', 'تم تحديث بيانات الطلب بنجاح.');
            redirect($self);
        }

        
if ($action === 'review_payment') {
    $paymentId = (int)($_POST['payment_id'] ?? 0);
    $decision = (string)($_POST['decision'] ?? '');

    if ($paymentId < 1 || !in_array($decision, ['approved', 'rejected'], true)) {
        throw new RuntimeException('بيانات مراجعة الدفع غير صحيحة.');
    }

    $pdo = db();
    $pdo->beginTransaction();

    try {
        /*
         * قفل الطلب أولاً لمنع مراجعة عمليتي دفع
         * لنفس الطلب في نفس الوقت.
         */
        $orderLockStmt = $pdo->prepare("
            SELECT id, payment_status
            FROM orders
            WHERE id = :order_id
            LIMIT 1
            FOR UPDATE
        ");

        $orderLockStmt->execute([':order_id' => $id]);
        $lockedOrder = $orderLockStmt->fetch();

        if (!$lockedOrder) {
            throw new RuntimeException('الطلب غير موجود.');
        }

        /*
         * قفل عملية الدفع والتحقق من أنها لم تراجع سابقاً.
         */
        $paymentStmt = $pdo->prepare("
            SELECT id, status
            FROM payments
            WHERE id = :payment_id
              AND order_id = :order_id
            LIMIT 1
            FOR UPDATE
        ");

        $paymentStmt->execute([
            ':payment_id' => $paymentId,
            ':order_id' => $id,
        ]);

        $payment = $paymentStmt->fetch();

        if (!$payment) {
            throw new RuntimeException('عملية الدفع غير موجودة لهذا الطلب.');
        }

        if ($payment['status'] !== 'pending') {
            throw new RuntimeException('تمت مراجعة عملية الدفع هذه من قبل.');
        }

        /*
         * عند قبول الدفع:
         * نخصم المخزون مرة واحدة فقط لكل طلب.
         */
        if (
            $decision === 'approved' &&
            $lockedOrder['payment_status'] !== 'paid'
        ) {
            /*
             * تجميع كميات كل منتج داخل الطلب.
             * المنتجات المحذوفة سابقاً (product_id = NULL) يتم تجاهلها.
             */
            $itemsStmt = $pdo->prepare("
                SELECT
                    product_id,
                    SUM(quantity) AS total_quantity
                FROM order_items
                WHERE order_id = :order_id
                  AND product_id IS NOT NULL
                GROUP BY product_id
                ORDER BY product_id
            ");

            $itemsStmt->execute([':order_id' => $id]);
            $orderItems = $itemsStmt->fetchAll();

            /*
             * فحص المخزون أولاً لكل المنتجات قبل إجراء أي خصم.
             */
            $stockItems = [];

            $productStmt = $pdo->prepare("
                SELECT id, name, stock_quantity
                FROM products
                WHERE id = :product_id
                LIMIT 1
                FOR UPDATE
            ");

            foreach ($orderItems as $item) {
                $productId = (int)$item['product_id'];
                $quantity = (int)$item['total_quantity'];

                $productStmt->execute([
                    ':product_id' => $productId,
                ]);

                $product = $productStmt->fetch();

                if (!$product) {
                    throw new RuntimeException(
                        'تعذر العثور على أحد منتجات الطلب.'
                    );
                }

                /*
                 * NULL تعني أن المنتج غير خاضع لتتبع الكمية.
                 */
                if ($product['stock_quantity'] === null) {
                    continue;
                }

                $availableStock = (int)$product['stock_quantity'];

                if ($availableStock < $quantity) {
                    throw new RuntimeException(
                        'الكمية المتاحة من المنتج "' .
                        $product['name'] .
                        '" غير كافية. المتاح: ' .
                        $availableStock .
                        ' والمطلوب: ' .
                        $quantity
                    );
                }

                $stockItems[] = [
                    'id' => $productId,
                    'quantity' => $quantity,
                ];
            }

            /*
             * بعد التأكد من كفاية جميع الكميات،
             * نخصم المخزون داخل نفس المعاملة.
             */
            $decreaseStockStmt = $pdo->prepare("
                UPDATE products
                SET stock_quantity = stock_quantity - :quantity
                WHERE id = :product_id
                  AND stock_quantity IS NOT NULL
                  AND stock_quantity >= :quantity_check
                LIMIT 1
            ");

            foreach ($stockItems as $stockItem) {
                $decreaseStockStmt->execute([
                    ':quantity' => $stockItem['quantity'],
                    ':product_id' => $stockItem['id'],
                    ':quantity_check' => $stockItem['quantity'],
                ]);

                if ($decreaseStockStmt->rowCount() !== 1) {
                    throw new RuntimeException(
                        'تعذر خصم كمية أحد المنتجات من المخزون.'
                    );
                }
            }
        }

        /*
         * تحديث نتيجة مراجعة عملية الدفع.
         */
        $reviewStmt = $pdo->prepare("
            UPDATE payments
            SET
                status = :status,
                reviewed_by_admin_id = :admin_id,
                reviewed_at = NOW()
            WHERE id = :payment_id
              AND order_id = :order_id
              AND status = 'pending'
            LIMIT 1
        ");

        $reviewStmt->execute([
            ':status' => $decision,
            ':admin_id' => (int)$admin['id'],
            ':payment_id' => $paymentId,
            ':order_id' => $id,
        ]);

        if ($reviewStmt->rowCount() !== 1) {
            throw new RuntimeException(
                'تعذر تحديث عملية الدفع. ربما تمت مراجعتها بالفعل.'
            );
        }

        /*
         * تحديد حالة الدفع للطلب بناءً على كل عمليات الدفع.
         */
        $paymentCountsStmt = $pdo->prepare("
            SELECT
                SUM(status = 'approved') AS approved_count,
                SUM(status = 'pending') AS pending_count
            FROM payments
            WHERE order_id = :order_id
        ");

        $paymentCountsStmt->execute([':order_id' => $id]);
        $counts = $paymentCountsStmt->fetch() ?: [];

        $approvedCount = (int)($counts['approved_count'] ?? 0);
        $pendingCount = (int)($counts['pending_count'] ?? 0);

        if ($approvedCount > 0) {
            $newPaymentStatus = 'paid';
        } elseif ($pendingCount > 0) {
            $newPaymentStatus = 'pending_review';
        } else {
            $newPaymentStatus = 'rejected';
        }

        $updateOrderPayment = $pdo->prepare("
            UPDATE orders
            SET payment_status = :payment_status
            WHERE id = :id
            LIMIT 1
        ");

        $updateOrderPayment->execute([
            ':payment_status' => $newPaymentStatus,
            ':id' => $id,
        ]);

        $pdo->commit();

        flash(
            'success',
            $decision === 'approved'
                ? 'تم قبول الدفع وخصم الكميات المطلوبة من المخزون.'
                : 'تم رفض عملية الدفع، ولم يتم خصم أي كمية من المخزون.'
        );

        redirect($self);

    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        throw $exception;
    }
}


        throw new RuntimeException('الإجراء المطلوب غير معروف.');
    } catch (Throwable $exception) {
        if (isset($pdo) && $pdo instanceof PDO && $pdo->inTransaction()) {
            $pdo->rollBack();
        }

        flash('error', $exception->getMessage());
        redirect($self);
    }
}

/*
|--------------------------------------------------------------------------
| Load order items and payment records
|--------------------------------------------------------------------------
*/

$itemsStmt = db()->prepare("
    SELECT
        product_name,
        product_sku,
        product_image,
        unit_price,
        quantity,
        line_total
    FROM order_items
    WHERE order_id = :order_id
    ORDER BY id ASC
");

$itemsStmt->execute([':order_id' => $id]);
$items = $itemsStmt->fetchAll();

$paymentsStmt = db()->prepare("
    SELECT
        p.*,
        pm.display_name AS payment_method_name,
        a.username AS reviewed_by_username
    FROM payments p
    LEFT JOIN payment_methods pm
        ON pm.id = p.payment_method_id
    LEFT JOIN admins a
        ON a.id = p.reviewed_by_admin_id
    WHERE p.order_id = :order_id
    ORDER BY p.created_at DESC, p.id DESC
");

$paymentsStmt->execute([':order_id' => $id]);
$payments = $paymentsStmt->fetchAll();

$orderStatus = (string)$order['order_status'];
$paymentStatus = (string)$order['payment_status'];

$adminTitle = 'تفاصيل الطلب';
$adminActive = 'orders';

require __DIR__ . '/../includes/admin-header.php';
?>

<div class="adm-top">
    <div>
        <h1 class="adm-title">
            تفاصيل الطلب <?= e($order['order_number']) ?>
        </h1>

        <p class="adm-muted">
            تاريخ الطلب:
            <?= e(date('Y-m-d H:i', strtotime((string)$order['created_at']))) ?>
        </p>
    </div>

    <a href="<?= e(url('admin/orders.php')) ?>" class="adm-btn adm-btn-light">
        العودة للطلبات
    </a>
</div>

<div class="adm-grid-2">

    <div class="adm-card">
        <div class="adm-card-head">
            <h2>بيانات العميل</h2>
        </div>

        <div class="adm-field">
            <label>اسم العميل</label>
            <p><?= e($order['customer_name']) ?></p>
        </div>

        <div class="adm-field">
            <label>البريد الإلكتروني</label>
            <p><?= e($order['customer_email']) ?></p>
        </div>

        <div class="adm-field">
            <label>رقم الهاتف</label>
            <p dir="ltr" style="text-align:right">
                <?= e($order['customer_phone']) ?>
            </p>
        </div>

        <div class="adm-field">
            <label>عنوان الشحن</label>
            <p><?= nl2br(e($order['shipping_address'])) ?></p>
        </div>

        <div class="adm-field">
            <label>المدينة</label>
            <p><?= e($order['shipping_city']) ?></p>
        </div>

        <div class="adm-field">
            <label>ملاحظات العميل</label>
            <p>
                <?= $order['customer_notes']
                    ? nl2br(e($order['customer_notes']))
                    : '<span class="adm-muted">لا توجد ملاحظات</span>' ?>
            </p>
        </div>
    </div>

    <div class="adm-card">
        <div class="adm-card-head">
            <h2>ملخص الطلب</h2>
        </div>

        <div class="adm-field">
            <label>حالة الطلب</label>
            <p>
                <span class="adm-tag <?= e($statusClasses[$orderStatus] ?? 'adm-tag-gray') ?>">
                    <?= e($orderStatuses[$orderStatus] ?? $orderStatus) ?>
                </span>
            </p>
        </div>

        <div class="adm-field">
            <label>حالة الدفع</label>
            <p>
                <span class="adm-tag <?= e($paymentClasses[$paymentStatus] ?? 'adm-tag-gray') ?>">
                    <?= e($paymentStatuses[$paymentStatus] ?? $paymentStatus) ?>
                </span>
            </p>
        </div>

        <div class="adm-field">
            <label>طريقة الدفع</label>
            <p>
                <?= e($order['payment_method_name'] ?: 'غير محددة') ?>
            </p>
        </div>

        <div class="adm-field">
            <label>المجموع الفرعي</label>
            <p><?= number_format((float)$order['subtotal'], 2) ?></p>
        </div>

        <div class="adm-field">
            <label>تكلفة الشحن</label>
            <p><?= number_format((float)$order['shipping_cost'], 2) ?></p>
        </div>

        <div class="adm-field">
            <label>الإجمالي النهائي</label>
            <p>
                <strong>
                    <?= number_format((float)$order['total'], 2) ?>
                </strong>
            </p>
        </div>
    </div>

</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>المنتجات المطلوبة</h2>
    </div>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>المنتج</th>
                    <th>كود المنتج</th>
                    <th>سعر الوحدة</th>
                    <th>الكمية</th>
                    <th>الإجمالي</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$items): ?>
                    <tr>
                        <td colspan="5" class="adm-muted" style="text-align:center">
                            لا توجد منتجات مسجلة لهذا الطلب.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($items as $item): ?>
                        <tr>
                            <td>
                                <?= e($item['product_name']) ?>
                            </td>

                            <td>
                                <?= e($item['product_sku'] ?: '—') ?>
                            </td>

                            <td>
                                <?= number_format((float)$item['unit_price'], 2) ?>
                            </td>

                            <td>
                                <?= number_format((int)$item['quantity']) ?>
                            </td>

                            <td>
                                <strong>
                                    <?= number_format((float)$item['line_total'], 2) ?>
                                </strong>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>تحديث الطلب والشحن</h2>
    </div>

    <form method="post" action="<?= e($self) ?>" class="adm-form">
        <?= csrf_field() ?>

        <input type="hidden" name="action" value="update_order">

        <div class="adm-grid-2">

            <div class="adm-field">
                <label for="order_status">حالة الطلب</label>

                <select name="order_status" id="order_status" required>
                    <?php foreach ($orderStatuses as $value => $label): ?>
                        <option
                            value="<?= e($value) ?>"
                            <?= $orderStatus === $value ? 'selected' : '' ?>>
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="adm-field">
                <label for="tracking_number">رقم التتبع</label>

                <input
                    type="text"
                    name="tracking_number"
                    id="tracking_number"
                    maxlength="120"
                    value="<?= e($order['tracking_number'] ?? '') ?>"
                    placeholder="رقم تتبع الشحنة">
            </div>

        </div>

        <div class="adm-field">
            <label for="admin_notes">ملاحظات الإدارة</label>

            <textarea
                name="admin_notes"
                id="admin_notes"
                rows="4"
                maxlength="5000"><?= e($order['admin_notes'] ?? '') ?></textarea>
        </div>

        <div class="adm-form-actions">
            <button type="submit" class="adm-btn">
                حفظ التعديلات
            </button>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>مراجعة عمليات الدفع</h2>
    </div>

    <?php if (!$payments): ?>

        <p class="adm-muted">
            لا توجد عمليات دفع مسجلة لهذا الطلب حتى الآن.
        </p>

    <?php else: ?>

        <?php foreach ($payments as $payment): ?>

            <div style="padding:18px 0;border-bottom:1px solid var(--line)">

                <div class="adm-grid-2">

                    <div>
                        <div class="adm-field">
                            <label>طريقة الدفع</label>
                            <p>
                                <?= e($payment['payment_method_name'] ?: 'غير محددة') ?>
                            </p>
                        </div>

                        <div class="adm-field">
                            <label>المبلغ</label>
                            <p>
                                <?= number_format((float)$payment['amount'], 2) ?>
                            </p>
                        </div>

                        <div class="adm-field">
                            <label>الرقم المرجعي للعملية</label>
                            <p>
                                <?= e($payment['transaction_reference'] ?: 'غير متوفر') ?>
                            </p>
                        </div>
                    </div>

                    <div>
                        <div class="adm-field">
                            <label>حالة العملية</label>
                            <p>
                                <?php
                                $currentPaymentStatus = (string)$payment['status'];
                                $currentPaymentLabel = match ($currentPaymentStatus) {
                                    'pending' => 'بانتظار المراجعة',
                                    'approved' => 'مقبول',
                                    'rejected' => 'مرفوض',
                                    default => $currentPaymentStatus,
                                };

                                $currentPaymentClass = match ($currentPaymentStatus) {
                                    'approved' => 'adm-tag-green',
                                    'rejected' => 'adm-tag-red',
                                    default => 'adm-tag-blue',
                                };
                                ?>

                                <span class="adm-tag <?= e($currentPaymentClass) ?>">
                                    <?= e($currentPaymentLabel) ?>
                                </span>
                            </p>
                        </div>

                        <div class="adm-field">
                            <label>تاريخ العملية</label>
                            <p>
                                <?= e(date('Y-m-d H:i', strtotime((string)$payment['created_at']))) ?>
                            </p>
                        </div>

                        <?php if ($payment['reviewed_at']): ?>
                            <div class="adm-field">
                                <label>تمت المراجعة بواسطة</label>
                                <p>
                                    <?= e($payment['reviewed_by_username'] ?: 'أدمن غير معروف') ?>
                                </p>
                            </div>

                            <div class="adm-field">
                                <label>تاريخ المراجعة</label>
                                <p>
                                    <?= e(date('Y-m-d H:i', strtotime((string)$payment['reviewed_at']))) ?>
                                </p>
                            </div>
                        <?php endif; ?>
                    </div>

                </div>

                <div class="adm-field">
                    <label>إيصال الدفع</label>

                    <?php if (!empty($payment['receipt_path'])): ?>

                        <a
                            href="<?= e(url('admin/payment-receipt.php?id=' . (int)$payment['id'])) ?>"
                            class="adm-btn adm-btn-sm"
                            target="_blank"
                            rel="noopener">
                            عرض إيصال الدفع
                        </a>

                    <?php else: ?>

                        <p class="adm-muted">
                            لم يتم رفع إيصال لهذه العملية.
                        </p>

                    <?php endif; ?>
                </div>

                <?php if (!empty($payment['admin_note'])): ?>
                    <div class="adm-field">
                        <label>ملاحظة المراجعة</label>
                        <p><?= nl2br(e($payment['admin_note'])) ?></p>
                    </div>
                <?php endif; ?>

                <?php if ($currentPaymentStatus === 'pending'): ?>

                    <div class="adm-form-actions">

                        <form method="post" action="<?= e($self) ?>">
                            <?= csrf_field() ?>

                            <input type="hidden" name="action" value="review_payment">
                            <input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>">
                            <input type="hidden" name="decision" value="approved">

                            <button
                                type="submit"
                                class="adm-btn"
                                onclick="return confirm('هل تريد قبول عملية الدفع؟')">
                                قبول الدفع
                            </button>
                        </form>

                        <form method="post" action="<?= e($self) ?>">
                            <?= csrf_field() ?>

                            <input type="hidden" name="action" value="review_payment">
                            <input type="hidden" name="payment_id" value="<?= (int)$payment['id'] ?>">
                            <input type="hidden" name="decision" value="rejected">

                            <button
                                type="submit"
                                class="adm-btn adm-btn-danger"
                                onclick="return confirm('هل تريد رفض عملية الدفع؟')">
                                رفض الدفع
                            </button>
                        </form>

                    </div>

                <?php endif; ?>

            </div>

        <?php endforeach; ?>

    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>