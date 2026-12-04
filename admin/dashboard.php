<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
require_admin();
header('X-Robots-Tag: noindex, nofollow');

$stats = db()->query(
    'SELECT
        (SELECT COUNT(*) FROM products) AS products_total,
        (SELECT COUNT(*) FROM products WHERE is_active = 1) AS products_published,
        (SELECT COUNT(*) FROM products WHERE is_featured = 1) AS products_featured,
        (SELECT COUNT(*) FROM products WHERE in_stock = 0) AS products_out,
        (SELECT COUNT(*) FROM categories) AS categories_total,
        (SELECT COUNT(*) FROM categories WHERE is_active = 1) AS categories_active,
        (SELECT COUNT(*) FROM orders) AS orders_total,
        (SELECT COUNT(*) FROM orders WHERE order_status = \'pending\') AS orders_pending'
)->fetch();

$latest = db()->query(
    'SELECT p.id, p.name, p.price, p.image, p.is_active, p.in_stock, c.name AS category_name
       FROM products p INNER JOIN categories c ON c.id = p.category_id
      ORDER BY p.id DESC LIMIT 6'
)->fetchAll();

$adminTitle  = 'لوحة التحكم';
$adminActive = 'dashboard';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="adm-stats">
    <div class="adm-stat"><b><?= (int)$stats['orders_total'] ?></b><span>إجمالي الطلبات</span></div>
    <div class="adm-stat"><b><?= (int)$stats['products_total'] ?></b><span>عدد المنتجات</span></div>
    <div class="adm-stat"><b><?= (int)$stats['products_published'] ?></b><span>المنتجات المنشورة</span></div>
    <div class="adm-stat"><b><?= (int)$stats['categories_total'] ?></b><span>عدد الأقسام (<?= (int)$stats['categories_active'] ?> ظاهرة)</span></div>
    <div class="adm-stat"><b><?= (int)$stats['products_featured'] ?></b><span>منتجات مميزة</span></div>
    <div class="adm-stat"><b><?= (int)$stats['products_out'] ?></b><span>غير متوفرة</span></div>
    <div class="adm-stat">
    <b><?= (int)$stats['orders_pending'] ?></b>
    <span>طلبات في انتظار التأكيد</span>
</div>
</div>

<div class="adm-card">
    <div class="adm-card-head"><h2>روابط سريعة</h2></div>
    <div class="adm-quick">
        <a class="adm-btn" href="<?= e(url('admin/products.php?action=add')) ?>">➕ إضافة منتج</a>
        <a class="adm-btn adm-btn-light" href="<?= e(url('admin/products.php')) ?>">📦 إدارة المنتجات</a>
        <a class="adm-btn adm-btn-light" href="<?= e(url('admin/categories.php')) ?>">🗂️ إدارة الأقسام</a>
        <a class="adm-btn adm-btn-light" href="<?= e(url('admin/settings.php')) ?>">⚙️ إعدادات المتجر</a>
        <a class="adm-btn adm-btn-light" href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">🌐 عرض المتجر</a>
    </div>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>آخر المنتجات المضافة</h2>
        <a href="<?= e(url('admin/products.php')) ?>">عرض الكل</a>
    </div>
    <?php if (!$latest): ?>
        <p class="adm-muted">لا توجد منتجات بعد. ابدأ بإضافة أول منتج.</p>
    <?php else: ?>
        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead><tr><th>الصورة</th><th>المنتج</th><th>القسم</th><th>السعر</th><th>الحالة</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($latest as $r): ?>
                    <tr>
                        <td><img class="adm-thumb" src="<?= e(upload_url($r['image'])) ?>" alt="" width="52" height="52"></td>
                        <td><?= e($r['name']) ?></td>
                        <td><?= e($r['category_name']) ?></td>
                        <td><?= e(money($r['price'])) ?></td>
                        <td>
                            <span class="adm-tag <?= (int)$r['is_active'] ? 'adm-tag-green' : 'adm-tag-gray' ?>"><?= (int)$r['is_active'] ? 'منشور' : 'مخفي' ?></span>
                            <?php if (!(int)$r['in_stock']): ?><span class="adm-tag adm-tag-red">غير متوفر</span><?php endif; ?>
                        </td>
                        <td><a href="<?= e(url('admin/products.php?action=edit&id=' . (int)$r['id'])) ?>">تعديل</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
