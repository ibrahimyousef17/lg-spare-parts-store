<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$id = (int)($_GET['id'] ?? 0);
$stmt = db()->prepare('SELECT id, name, icon FROM categories WHERE id = :id AND is_active = 1 LIMIT 1');
$stmt->execute([':id' => $id]);
$category = $stmt->fetch();
if (!$category) {
    render_404('هذا القسم غير موجود أو غير متاح حاليًا.');
}

$pageTitle = $category['name'];
$navActive = 'cat-' . (int)$category['id'];
$metaDesc  = 'تصفّح ' . $category['name'] . ' من ' . setting('store_name') . '.';

$listBase    = 'category.php';
$listFixed   = ['id' => (int)$category['id']];
$listCatId   = (int)$category['id'];
$listHeading = $category['icon'] . ' ' . $category['name'];

require __DIR__ . '/includes/header.php';
?>
<main>
    <div class="container">
        <nav class="breadcrumb" aria-label="مسار التنقل">
            <a href="<?= e(url('index.php')) ?>">الرئيسية</a>
            <span>›</span>
            <a href="<?= e(url('products.php')) ?>">المنتجات</a>
            <span>›</span>
            <span><?= e($category['name']) ?></span>
        </nav>
    </div>
    <?php require __DIR__ . '/includes/listing.php'; ?>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
