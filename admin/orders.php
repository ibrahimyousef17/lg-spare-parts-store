<?php
declare(strict_types=1);

require __DIR__ . '/../includes/functions.php';

$admin = require_admin();

header('X-Robots-Tag: noindex, nofollow');

$self = url('admin/orders.php');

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

$search = trim((string)($_GET['q'] ?? ''));
$statusFilter = (string)($_GET['status'] ?? '');
$paymentFilter = (string)($_GET['payment_status'] ?? '');

if (!array_key_exists($statusFilter, $orderStatuses)) {
    $statusFilter = '';
}

if (!array_key_exists($paymentFilter, $paymentStatuses)) {
    $paymentFilter = '';
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = defined('ADMIN_PER_PAGE') ? ADMIN_PER_PAGE : 20;

$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(
        o.order_number LIKE :search_order
        OR o.customer_name LIKE :search_name
        OR o.customer_email LIKE :search_email
        OR o.customer_phone LIKE :search_phone
    )';

    $searchValue = '%' . $search . '%';

    $params[':search_order'] = $searchValue;
    $params[':search_name'] = $searchValue;
    $params[':search_email'] = $searchValue;
    $params[':search_phone'] = $searchValue;
}

if ($statusFilter !== '') {
    $where[] = 'o.order_status = :order_status';
    $params[':order_status'] = $statusFilter;
}

if ($paymentFilter !== '') {
    $where[] = 'o.payment_status = :payment_status';
    $params[':payment_status'] = $paymentFilter;
}

$whereSql = $where ? 'WHERE ' . implode(' AND ', $where) : '';

$countStmt = db()->prepare("
    SELECT COUNT(*)
    FROM orders o
    $whereSql
");

$countStmt->execute($params);

$totalOrders = (int)$countStmt->fetchColumn();
$totalPages = max(1, (int)ceil($totalOrders / $perPage));
$page = min($page, $totalPages);
$offset = ($page - 1) * $perPage;

$ordersStmt = db()->prepare("
    SELECT
        o.id,
        o.order_number,
        o.customer_name,
        o.customer_email,
        o.customer_phone,
        o.order_status,
        o.payment_status,
        o.total,
        o.created_at
    FROM orders o
    $whereSql
    ORDER BY o.created_at DESC, o.id DESC
    LIMIT :limit OFFSET :offset
");

foreach ($params as $key => $value) {
    $ordersStmt->bindValue($key, $value);
}

$ordersStmt->bindValue(':limit', $perPage, PDO::PARAM_INT);
$ordersStmt->bindValue(':offset', $offset, PDO::PARAM_INT);

$ordersStmt->execute();

$orders = $ordersStmt->fetchAll();

$adminTitle = 'الطلبات';
$adminActive = 'orders';

require __DIR__ . '/../includes/admin-header.php';
?>

<div class="adm-top">
    <div>
        <h1 class="adm-title">إدارة الطلبات</h1>
        <p class="adm-muted">
            متابعة طلبات العملاء وحالات الدفع والشحن.
        </p>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>البحث والتصفية</h2>
        <span class="adm-muted">
            إجمالي النتائج: <?= number_format($totalOrders) ?>
        </span>
    </div>

    <form method="get" action="<?= e($self) ?>" class="adm-form">
        <div class="adm-grid-2">

            <div class="adm-field">
                <label for="q">بحث</label>
                <input
                    type="search"
                    id="q"
                    name="q"
                    value="<?= e($search) ?>"
                    placeholder="رقم الطلب أو اسم العميل أو البريد أو الهاتف"
                >
            </div>

            <div class="adm-field">
                <label for="status">حالة الطلب</label>
                <select id="status" name="status">
                    <option value="">كل الحالات</option>
                    <?php foreach ($orderStatuses as $value => $label): ?>
                        <option
                            value="<?= e($value) ?>"
                            <?= $statusFilter === $value ? 'selected' : '' ?>
                        >
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="adm-field">
                <label for="payment_status">حالة الدفع</label>
                <select id="payment_status" name="payment_status">
                    <option value="">كل حالات الدفع</option>
                    <?php foreach ($paymentStatuses as $value => $label): ?>
                        <option
                            value="<?= e($value) ?>"
                            <?= $paymentFilter === $value ? 'selected' : '' ?>
                        >
                            <?= e($label) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

        </div>

        <div class="adm-form-actions">
            <button type="submit" class="adm-btn">
                بحث وتصفية
            </button>

            <a href="<?= e($self) ?>" class="adm-btn adm-btn-light">
                إعادة تعيين
            </a>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>قائمة الطلبات</h2>
    </div>

    <div class="adm-table-wrap">
        <table class="adm-table">
            <thead>
                <tr>
                    <th>رقم الطلب</th>
                    <th>العميل</th>
                    <th>الهاتف</th>
                    <th>الإجمالي</th>
                    <th>حالة الطلب</th>
                    <th>حالة الدفع</th>
                    <th>التاريخ</th>
                    <th>التفاصيل</th>
                </tr>
            </thead>

            <tbody>
                <?php if (!$orders): ?>
                    <tr>
                        <td colspan="8" class="adm-muted" style="text-align:center;padding:30px">
                            لا توجد طلبات مطابقة للبحث.
                        </td>
                    </tr>
                <?php else: ?>

                    <?php foreach ($orders as $order): ?>
                        <?php
                        $orderStatus = (string)$order['order_status'];
                        $paymentStatus = (string)$order['payment_status'];
                        ?>

                        <tr>
                            <td>
                                <strong><?= e($order['order_number']) ?></strong>
                            </td>

                            <td>
                                <strong><?= e($order['customer_name']) ?></strong>
                                <div class="adm-muted">
                                    <?= e($order['customer_email']) ?>
                                </div>
                            </td>

                            <td dir="ltr">
                                <?= e($order['customer_phone']) ?>
                            </td>

                            <td>
                                <?= number_format((float)$order['total'], 2) ?>
                            </td>

                            <td>
                                <span class="adm-tag <?= e($statusClasses[$orderStatus] ?? 'adm-tag-gray') ?>">
                                    <?= e($orderStatuses[$orderStatus] ?? $orderStatus) ?>
                                </span>
                            </td>

                            <td>
                                <span class="adm-tag <?= e($paymentClasses[$paymentStatus] ?? 'adm-tag-gray') ?>">
                                    <?= e($paymentStatuses[$paymentStatus] ?? $paymentStatus) ?>
                                </span>
                            </td>

                            <td>
                                <?= e(date('Y-m-d H:i', strtotime((string)$order['created_at']))) ?>
                            </td>

                            <td>
                                <a
                                    href="<?= e(url('admin/order-details.php?id=' . (int)$order['id'])) ?>"
                                    class="adm-btn adm-btn-sm"
                                >
                                    عرض الطلب
                                </a>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <?php if ($totalPages > 1): ?>
        <div class="adm-form-actions" style="justify-content:center;margin-top:20px">

            <?php if ($page > 1): ?>
                <a
                    class="adm-btn adm-btn-light"
                    href="<?= e($self . '?' . http_build_query([
                        'q' => $search,
                        'status' => $statusFilter,
                        'payment_status' => $paymentFilter,
                        'page' => $page - 1,
                    ])) ?>"
                >
                    السابق
                </a>
            <?php endif; ?>

            <span class="adm-muted">
                صفحة <?= number_format($page) ?> من <?= number_format($totalPages) ?>
            </span>

            <?php if ($page < $totalPages): ?>
                <a
                    class="adm-btn adm-btn-light"
                    href="<?= e($self . '?' . http_build_query([
                        'q' => $search,
                        'status' => $statusFilter,
                        'payment_status' => $paymentFilter,
                        'page' => $page + 1,
                    ])) ?>"
                >
                    التالي
                </a>
            <?php endif; ?>

        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>