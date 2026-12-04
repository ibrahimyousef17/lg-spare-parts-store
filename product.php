<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/product-media.php';

$id = (int)($_GET['id'] ?? 0);

$stmt = db()->prepare(
    'SELECT p.*, c.name AS category_name
       FROM products p
       INNER JOIN categories c ON c.id = p.category_id
      WHERE p.id = :id AND p.is_active = 1 AND c.is_active = 1
      LIMIT 1'
);

$stmt->execute([':id' => $id]);
$p = $stmt->fetch();

if (!$p) {
    render_404('هذا المنتج غير موجود أو لم يعد متاحًا.');
}

/*
 * Stock availability
 */
$stockQuantity = (
    array_key_exists('stock_quantity', $p) &&
    $p['stock_quantity'] !== null
) ? max(0, (int)$p['stock_quantity']) : null;

$manualInStock = (int)$p['in_stock'] === 1;

$inStock = $manualInStock &&
    ($stockQuantity === null || $stockQuantity > 0);

/*
 * Stock status and colors
 */
if (!$manualInStock) {
    $stockClass = 'pc-stock-empty';
    $stockText = 'غير متاح حاليًا';
} elseif ($stockQuantity === null) {
    $stockClass = 'pc-stock-undefined';
    $stockText = 'الكمية غير محددة';
} elseif ($stockQuantity === 0) {
    $stockClass = 'pc-stock-empty';
    $stockText = 'نفد المخزون';
} elseif ($stockQuantity < 5) {
    $stockClass = 'pc-stock-low';
    $stockText = 'متبقي ' . $stockQuantity . ' فقط';
} else {
    $stockClass = 'pc-stock-available';
    $stockText = 'متاح ' . $stockQuantity . ' قطعة';
}

$discount = discount_percent($p);
$img = upload_url($p['image'] ?? null);

$mediaStmt = db()->prepare(
    'SELECT id, media_type, file_name, sort_order
       FROM product_media
      WHERE product_id = :id
      ORDER BY media_type ASC, sort_order ASC, id ASC'
);
$mediaStmt->execute([':id' => (int)$p['id']]);
$galleryImages = [];
$productVideo = null;
foreach ($mediaStmt->fetchAll() as $mediaRow) {
    if ($mediaRow['media_type'] === 'video') $productVideo = $mediaRow;
    else $galleryImages[] = $mediaRow;
}
$hasProductGallery = !empty($galleryImages) || $productVideo !== null;

$related = query_products([
    'category_id' => (int)$p['category_id'],
    'exclude_id'  => (int)$p['id'],
    'limit'       => 4,
])['items'];

$scheme = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    ? 'https'
    : 'http';

$host = $_SERVER['HTTP_HOST'] ?? '';

$pageUrl = $host !== ''
    ? $scheme . '://' . $host . url('product.php?id=' . (int)$p['id'])
    : '';

$inquiry = 'مرحباً، أستفسر عن المنتج: ' . $p['name']
    . (!empty($p['sku']) ? "\nكود المنتج: " . $p['sku'] : '')
    . "\nالسعر: " . money($p['price'])
    . ($pageUrl !== '' ? "\nالرابط: " . $pageUrl : '');

$pageTitle = $p['name'];
$navActive = 'cat-' . (int)$p['category_id'];

$metaDesc = !empty($p['description'])
    ? mb_substr(trim(preg_replace('/\s+/u', ' ', (string)$p['description'])), 0, 160)
    : $p['name'];

require __DIR__ . '/includes/header.php';
?>

<main class="container">

    <nav class="breadcrumb" aria-label="مسار التنقل">
        <a href="<?= e(url('index.php')) ?>">الرئيسية</a>
        <span>›</span>
        <a href="<?= e(url('category.php?id=' . (int)$p['category_id'])) ?>">
            <?= e($p['category_name']) ?>
        </a>
        <span>›</span>
        <span><?= e($p['name']) ?></span>
    </nav>

    <section class="product-detail">

        <div class="pd-gallery">
            <?php if ($hasProductGallery): ?>
                <div class="pd-media-viewer" data-product-gallery>
                    <div class="pd-media-slides">
                        <div class="pd-media-slide is-active" data-gallery-slide>
                            <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" width="800" height="800">
                        </div>
                        <?php foreach ($galleryImages as $index => $media): ?>
                            <div class="pd-media-slide" data-gallery-slide>
                                <img src="<?= e(product_media_url($media['file_name'])) ?>"
                                     alt="<?= e($p['name'] . ' - صورة ' . ($index + 2)) ?>"
                                     width="800" height="800" loading="lazy">
                            </div>
                        <?php endforeach; ?>
                        <?php if ($productVideo): ?>
                            <div class="pd-media-slide pd-video-slide" data-gallery-slide>
                                <video controls playsinline preload="metadata"
                                       poster="<?= e($img) ?>">
                                    <source src="<?= e(product_media_url($productVideo['file_name'])) ?>">
                                    متصفحك لا يدعم تشغيل الفيديو.
                                </video>
                            </div>
                        <?php endif; ?>
                    </div>

                    <?php if ($discount > 0 && $inStock): ?>
                        <span class="badge badge-discount pd-gallery-discount">خصم <?= $discount ?>%</span>
                    <?php endif; ?>

                    <button type="button" class="pd-gallery-arrow pd-gallery-prev" data-gallery-prev aria-label="الصورة السابقة">&#10094;</button>
                    <button type="button" class="pd-gallery-arrow pd-gallery-next" data-gallery-next aria-label="الصورة التالية">&#10095;</button>
                    <div class="pd-gallery-counter" data-gallery-counter aria-live="polite"></div>
                </div>
                <div class="pd-gallery-thumbs" aria-label="صور وفيديو المنتج">
                    <button type="button" class="pd-gallery-thumb is-active" data-gallery-thumb="0" aria-label="الصورة الرئيسية">
                        <img src="<?= e($img) ?>" alt="">
                    </button>
                    <?php foreach ($galleryImages as $index => $media): ?>
                        <button type="button" class="pd-gallery-thumb" data-gallery-thumb="<?= $index + 1 ?>" aria-label="عرض الصورة <?= $index + 2 ?>">
                            <img src="<?= e(product_media_url($media['file_name'])) ?>" alt="" loading="lazy">
                        </button>
                    <?php endforeach; ?>
                    <?php if ($productVideo): ?>
                        <button type="button" class="pd-gallery-thumb pd-video-thumb" data-gallery-thumb="<?= count($galleryImages) + 1 ?>" aria-label="تشغيل فيديو المنتج">
                            <span aria-hidden="true">▶</span><small>فيديو</small>
                        </button>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="pd-image">
                    <img src="<?= e($img) ?>" alt="<?= e($p['name']) ?>" width="800" height="800">
                    <?php if ($discount > 0 && $inStock): ?>
                        <span class="badge badge-discount">خصم <?= $discount ?>%</span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <div class="pd-info">

            <a class="pc-cat"
               href="<?= e(url('category.php?id=' . (int)$p['category_id'])) ?>">
                <?= e($p['category_name']) ?>
            </a>

            <h1 class="pd-title"><?= e($p['name']) ?></h1>

            <div class="pd-meta">

                <?php if (!empty($p['sku'])): ?>
                    <span>
                        كود المنتج:
                        <b dir="ltr"><?= e($p['sku']) ?></b>
                    </span>
                <?php endif; ?>

                <?php if ((int)$p['is_featured'] === 1): ?>
                    <span class="badge badge-featured static">
                        منتج مميز
                    </span>
                <?php endif; ?>

            </div>

            <div class="pc-stock-status pd-stock-status <?= e($stockClass) ?>">
                <span class="pc-stock-dot"></span>
                <span><?= e($stockText) ?></span>
            </div>

            <div class="pd-price">

                <span class="price-now">
                    <?= e(money($p['price'])) ?>
                </span>

                <?php if ($discount > 0): ?>

                    <span class="price-old">
                        <?= e(money($p['old_price'])) ?>
                    </span>

                    <span class="price-save">
                        وفّر <?= e(money((float)$p['old_price'] - (float)$p['price'])) ?>
                    </span>

                <?php endif; ?>

            </div>

            <?php if ($inStock): ?>

                <div class="pd-buy">

                    <div class="qty-control" aria-label="الكمية">

                        <button type="button"
                                data-qty-step="-1"
                                aria-label="إنقاص">
                            −
                        </button>

                        <input type="number"
                               id="qty"
                               value="1"
                               min="1"
                               max="<?= $stockQuantity !== null ? min(99, $stockQuantity) : 99 ?>"
                               inputmode="numeric"
                               aria-label="الكمية">

                        <button type="button"
                                data-qty-step="1"
                                aria-label="زيادة">
                            +
                        </button>

                    </div>

                    <button type="button"
                            class="btn btn-primary btn-lg js-add-cart"
                            data-qty-input="#qty"
                            data-id="<?= (int)$p['id'] ?>"
                            data-name="<?= e($p['name']) ?>"
                            data-price="<?= e((string)(float)$p['price']) ?>"
                            data-sku="<?= e((string)($p['sku'] ?? '')) ?>"
                            data-image="<?= e($img) ?>">
                        🛒 إضافة إلى السلة
                    </button>

                </div>

            <?php else: ?>

                <div class="alert alert-warning">
                    هذا المنتج غير متوفر حاليًا. تواصل معنا لمعرفة موعد توفره.
                </div>

            <?php endif; ?>

            <a class="btn btn-wa btn-lg btn-block"
               target="_blank"
               rel="noopener"
               href="<?= e(wa_link($inquiry)) ?>">
                💬 استفسر عن المنتج عبر واتساب
            </a>

            <?php if (!empty($p['description'])): ?>

                <div class="pd-desc">

                    <h2>وصف المنتج</h2>

                    <p>
                        <?= nl2br(e((string)$p['description'])) ?>
                    </p>

                </div>

            <?php endif; ?>

        </div>

    </section>

    <?php if ($related): ?>

        <section class="section">

            <div class="section-head">

                <h2 class="section-title">منتجات مشابهة</h2>

                <a class="section-more"
                   href="<?= e(url('category.php?id=' . (int)$p['category_id'])) ?>">
                    عرض القسم ←
                </a>

            </div>

            <div class="product-grid">

                <?php foreach ($related as $p): ?>
                    <?php require __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>

            </div>

        </section>

    <?php endif; ?>

</main>

<script src="<?= e(asset('js/product-gallery.js')) ?>" defer></script>
<?php require __DIR__ . '/includes/footer.php'; ?>
