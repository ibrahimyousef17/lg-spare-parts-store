<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

require_customer(true);

$customer = current_customer();

if (!$customer) {
    redirect(url('login.php'));
}

$orderNumber = clean_text(
    (string)($_GET['number'] ?? ''),
    40
);

if ($orderNumber === '') {
    redirect(url('account.php'));
}

$stmt = db()->prepare("
    SELECT
        o.id,
        o.order_number,
        o.order_status,
        o.payment_status,
        o.customer_name,
        o.total,
        o.created_at,
        pm.display_name AS payment_method_name
    FROM orders o
    LEFT JOIN payment_methods pm ON pm.id = o.payment_method_id
    WHERE
        o.order_number = :order_number
        AND o.user_id = :user_id
    LIMIT 1
");

$stmt->execute([
    ':order_number' => $orderNumber,
    ':user_id' => (int)$customer['id'],
]);

$order = $stmt->fetch();

if (!$order) {
    redirect(url('account.php'));
}

$pageTitle = 'تم استلام طلبك';
$navActive = '';
$metaDesc = 'تم استلام طلبك بنجاح.';

require __DIR__ . '/includes/header.php';
?>

<main class="container section order-success-page">

    <div class="order-success-card">

        <div class="order-success-icon">✓</div>

        <h1>تم استلام طلبك بنجاح</h1>

        <p>
            شكرًا لثقتك في متجرنا.
            استلمنا طلبك وإيصال الدفع، وسيتم مراجعته من فريق المتجر.
        </p>

        <div class="order-success-number">
            <span>رقم الطلب</span>
            <strong><?= e($order['order_number']) ?></strong>
        </div>

        <div class="order-success-details">

            <div>
                <span>إجمالي الطلب</span>
                <strong>
                    <?= e(number_format((float)$order['total'], 2)) ?> ج.م
                </strong>
            </div>

            <div>
                <span>وسيلة الدفع</span>
                <strong>
                    <?= e($order['payment_method_name'] ?? 'غير متاحة') ?>
                </strong>
            </div>

            <div>
                <span>حالة الطلب</span>
                <strong>قيد المراجعة</strong>
            </div>

            <div>
                <span>حالة الدفع</span>
                <strong>الإيصال قيد المراجعة</strong>
            </div>

        </div>

        <p class="order-success-note">
            يمكنك متابعة حالة طلبك من صفحة حسابي.
        </p>

        <div class="order-success-actions">
            <a class="btn btn-primary" href="<?= e(url('account.php')) ?>">
                متابعة طلباتي
            </a>

            <a class="btn btn-outline" href="<?= e(url('products.php')) ?>">
                مواصلة التسوق
            </a>
        </div>

    </div>

</main>

<script>
document.addEventListener('DOMContentLoaded', function () {
    if (window.SeniorCart && typeof window.SeniorCart.clear === 'function') {
        window.SeniorCart.clear();
    }
});
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>