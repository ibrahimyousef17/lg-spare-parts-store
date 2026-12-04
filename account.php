
<?php

require_once __DIR__ . '/includes/functions.php';

require_customer();

$customer = current_customer();

if (!$customer) {
    redirect(url('login.php'));
}

$pageTitle = 'حسابي';
$navActive = 'account';

$successMessage = '';
$errorMessage = '';

$notice = customer_get_notice();

if (is_array($notice)) {
    if (($notice['type'] ?? '') === 'success') {
        $successMessage = (string) ($notice['message'] ?? '');
    } elseif (($notice['type'] ?? '') === 'error') {
        $errorMessage = (string) ($notice['message'] ?? '');
    }
}

/*
|--------------------------------------------------------------------------
| Update customer profile
|--------------------------------------------------------------------------
*/

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!csrf_check()) {
        $errorMessage = 'انتهت صلاحية الطلب. يرجى تحديث الصفحة والمحاولة مرة أخرى.';
    } else {
        $name = trim((string) ($_POST['name'] ?? ''));

        if (mb_strlen($name) < 2 || mb_strlen($name) > 150) {
            $errorMessage = 'الاسم يجب أن يكون بين حرفين و150 حرفًا.';
        } else {
            $stmt = db()->prepare(
                'UPDATE users
                 SET name = :name, updated_at = CURRENT_TIMESTAMP
                 WHERE id = :id AND status = "active"
                 LIMIT 1'
            );

            $stmt->execute([
                ':name' => $name,
                ':id' => (int) $customer['id'],
            ]);

            customer_set_notice('success', 'تم تحديث بيانات حسابك بنجاح.');

            redirect(url('account.php'));
        }
    }
}

/*
|--------------------------------------------------------------------------
| Customer orders
|--------------------------------------------------------------------------
*/

$ordersStmt = db()->prepare(
    'SELECT
        id,
        order_number,
        order_status,
        payment_status,
        total,
        created_at
     FROM orders
     WHERE user_id = :user_id
     ORDER BY created_at DESC
     LIMIT 10'
);

$ordersStmt->execute([
    ':user_id' => (int) $customer['id'],
]);

$orders = $ordersStmt->fetchAll();

$countStmt = db()->prepare(
    'SELECT COUNT(*) FROM orders WHERE user_id = :user_id'
);

$countStmt->execute([
    ':user_id' => (int) $customer['id'],
]);

$totalOrders = (int) $countStmt->fetchColumn();

$orderStatusLabels = [
    'pending' => 'قيد المراجعة',
    'confirmed' => 'تم التأكيد',
    'processing' => 'قيد التجهيز',
    'shipped' => 'تم الشحن',
    'delivered' => 'تم التسليم',
    'cancelled' => 'ملغي',
    'returned' => 'مرتجع',
];

$paymentStatusLabels = [
    'unpaid' => 'غير مدفوع',
    'pending_review' => 'في انتظار مراجعة الدفع',
    'paid' => 'مدفوع',
    'rejected' => 'تم رفض الدفع',
    'refunded' => 'تم رد المبلغ',
];

require_once __DIR__ . '/includes/header.php';

?>


<main class="account-page">
    <div class="account-container">

        <div class="account-heading">
            <h1>حسابي</h1>
            <p>إدارة بياناتك ومتابعة مشترياتك وطلباتك.</p>
        </div>

        <?php if ($successMessage !== ''): ?>
            <div class="account-alert success">
                <?= e($successMessage) ?>
            </div>
        <?php endif; ?>

        <?php if ($errorMessage !== ''): ?>
            <div class="account-alert error">
                <?= e($errorMessage) ?>
            </div>
        <?php endif; ?>

        <div class="account-grid">

            <section class="account-card">

                <div class="account-avatar">
                    <?= e(mb_substr($customer['name'], 0, 1)) ?>
                </div>

                <div class="account-customer-name">
                    <?= e($customer['name']) ?>
                </div>

                <div class="account-customer-email">
                    <?= e($customer['email']) ?>
                </div>

                <?php if (!empty($customer['email_verified_at'])): ?>
                    <div class="account-verified">
                        ✓ البريد الإلكتروني موثّق
                    </div>
                <?php else: ?>
                    <div class="account-verified account-unverified">
                        البريد الإلكتروني غير موثّق
                    </div>
                    <a href="<?= e(url('verify-email.php')) ?>"
                       class="account-shop-link">
                        توثيق البريد الإلكتروني
                    </a>
                <?php endif; ?>

                <div class="account-stats">
                    <div class="account-stat">
                        <strong><?= $totalOrders ?></strong>
                        <span>إجمالي الطلبات</span>
                    </div>

                    <div class="account-stat">
                        <strong><?= e(date('Y', strtotime($customer['created_at']))) ?></strong>
                        <span>عضو منذ</span>
                    </div>
                </div>

                <form class="account-logout"
                      action="<?= e(url('logout.php')) ?>"
                      method="POST">
                    <?= csrf_field() ?>
                    <button type="submit">تسجيل الخروج</button>
                </form>

            </section>

            <section class="account-card">

                <h2 class="account-card-title">البيانات الشخصية</h2>

                <form class="account-form" method="POST" action="<?= e(url('account.php')) ?>">

                    <?= csrf_field() ?>

                    <div class="account-field">
                        <label for="account-name">الاسم بالكامل</label>
                        <input
                            type="text"
                            id="account-name"
                            name="name"
                            value="<?= e($customer['name']) ?>"
                            minlength="2"
                            maxlength="150"
                            required
                        >
                    </div>

                    <div class="account-field">
                        <label for="account-email">البريد الإلكتروني</label>
                        <input
                            type="email"
                            id="account-email"
                            value="<?= e($customer['email']) ?>"
                            readonly
                        >
                    </div>

                    <button type="submit" class="account-btn">
                        حفظ التغييرات
                    </button>

                </form>

            </section>

        </div>

        <section class="account-card account-orders-card">

            <h2 class="account-card-title">آخر طلباتي</h2>

            <?php if (!$orders): ?>

                <div class="account-empty">
                    <strong>لسه مفيش طلبات عندك</strong>
                    <p>لما تعمل أول طلب، هتقدر تتابع تفاصيله من هنا.</p>

                    <a href="<?= e(url('shop.php')) ?>" class="account-shop-link">
                        تصفح المنتجات
                    </a>
                </div>

            <?php else: ?>

                <div class="account-orders-list">

                    <?php foreach ($orders as $order): ?>

                        <article class="account-order">

                            <div>
                                <div class="account-order-number">
                                    طلب رقم #<?= e($order['order_number']) ?>
                                </div>

                                <div class="account-order-date">
                                    <?= e(date('Y-m-d', strtotime($order['created_at']))) ?>
                                </div>

                                <div class="account-order-meta">
                                    <span class="account-status">
                                        <?= e($orderStatusLabels[$order['order_status']] ?? $order['order_status']) ?>
                                    </span>

                                    <span class="account-status">
                                        <?= e($paymentStatusLabels[$order['payment_status']] ?? $order['payment_status']) ?>
                                    </span>
                                </div>
                            </div>

                            <div class="account-order-total">
                                <?= e(number_format((float) $order['total'], 2)) ?> ج.م
                                <a class="account-shop-link" href="<?= e(url('order-details.php?id=' . (int)$order['id'])) ?>">تفاصيل الطلب والإرجاع</a>
                            </div>

                        </article>

                    <?php endforeach; ?>

                </div>

                <?php if ($totalOrders > count($orders)): ?>
                    <div class="account-more-orders">
                        يتم عرض آخر <?= count($orders) ?> طلبات من إجمالي <?= $totalOrders ?> طلب.
                    </div>
                <?php endif; ?>

            <?php endif; ?>

        </section>

    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
