<?php
/**
 * بطاقة منتج — تتوقع المتغير $p (صف من query_products).
 */
defined('SENIOR_APP') || exit;

$pcId = (int)$p['id'];

$pcFavoriteIds = customer_favorite_product_ids();
$pcIsFavorite = in_array($pcId, $pcFavoriteIds, true);

$pcStockQuantity = (
    array_key_exists('stock_quantity', $p) &&
    $p['stock_quantity'] !== null
) ? max(0, (int)$p['stock_quantity']) : null;

$pcInStock = (
    (int)$p['in_stock'] === 1 &&
    ($pcStockQuantity === null || $pcStockQuantity > 0)
);

$pcDiscount = discount_percent($p);
$pcImg = upload_url($p['image'] ?? null);
$pcLink = url('product.php?id=' . $pcId);

/*
 * تحديد حالة المخزون واللون.
 */
if ($pcStockQuantity === null) {
    $pcStockClass = 'pc-stock-undefined';
    $pcStockText = 'الكمية غير محددة';
} elseif ($pcStockQuantity === 0) {
    $pcStockClass = 'pc-stock-empty';
    $pcStockText = 'نفد المخزون';
} elseif ($pcStockQuantity < 5) {
    $pcStockClass = 'pc-stock-low';
    $pcStockText = 'متبقي ' . $pcStockQuantity . ' فقط';
} else {
    $pcStockClass = 'pc-stock-available';
    $pcStockText = 'متاح ' . $pcStockQuantity . ' قطعة';
}
?>

<article class="product-card">

    <form class="favorite-toggle-form"
          action="<?= e(url('favorite-toggle.php')) ?>"
          method="POST">

        <?= csrf_field() ?>

        <input type="hidden" name="product_id" value="<?= $pcId ?>">

        <button type="button"
                class="js-favorite-toggle <?= $pcIsFavorite ? 'is-active' : '' ?>"
                aria-label="<?= $pcIsFavorite ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة' ?>"
                aria-pressed="<?= $pcIsFavorite ? 'true' : 'false' ?>"
                title="<?= $pcIsFavorite ? 'إزالة من المفضلة' : 'إضافة إلى المفضلة' ?>">

            <svg viewBox="0 0 24 24" aria-hidden="true">
                <path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.7l-1.1-1.1a5.5 5.5 0 0 0-7.8 7.8l1.1 1.1L12 21l7.8-7.5 1.1-1.1a5.5 5.5 0 0 0-.1-7.8Z"/>
            </svg>

        </button>
    </form>

    <a class="pc-img" href="<?= e($pcLink) ?>">

        <img src="<?= e($pcImg) ?>"
             alt="<?= e($p['name']) ?>"
             loading="lazy"
             width="400"
             height="400">

        <?php if (isset($p['search_score'])): ?>
            <span class="badge badge-search-score">تشابه <?= (int)$p['search_score'] ?>%</span>
        <?php endif; ?>

        <?php if ($pcDiscount > 0 && $pcInStock): ?>
            <span class="badge badge-discount">
                خصم <?= $pcDiscount ?>%
            </span>
        <?php endif; ?>

        <?php if (!$pcInStock): ?>
            <span class="badge badge-out">غير متوفر</span>
        <?php elseif ((int)$p['is_featured'] === 1 && $pcDiscount === 0): ?>
            <span class="badge badge-featured">مميز</span>
        <?php endif; ?>

    </a>

    <div class="pc-body">

        <?php if (!empty($p['category_name'])): ?>
            <a class="pc-cat"
               href="<?= e(url('category.php?id=' . (int)$p['category_id'])) ?>">
                <?= e($p['category_name']) ?>
            </a>
        <?php endif; ?>

        <h3 class="pc-title">
            <a href="<?= e($pcLink) ?>">
                <?= e($p['name']) ?>
            </a>
        </h3>

        <?php if (!empty($p['sku'])): ?>
            <div class="pc-sku">
                كود:
                <span dir="ltr"><?= e($p['sku']) ?></span>
            </div>
        <?php endif; ?>

        <div class="pc-stock-status <?= e($pcStockClass) ?>">
            <span class="pc-stock-dot"></span>
            <span><?= e($pcStockText) ?></span>
        </div>

        <div class="pc-price">
            <span class="price-now">
                <?= e(money($p['price'])) ?>
            </span>

            <?php if ($pcDiscount > 0): ?>
                <span class="price-old">
                    <?= e(money($p['old_price'])) ?>
                </span>
            <?php endif; ?>
        </div>

        <div class="pc-actions">

            <?php if ($pcInStock): ?>

                <button type="button"
                        class="btn btn-primary btn-block js-add-cart"
                        data-id="<?= $pcId ?>"
                        data-name="<?= e($p['name']) ?>"
                        data-price="<?= e((string)(float)$p['price']) ?>"
                        data-sku="<?= e((string)($p['sku'] ?? '')) ?>"
                        data-image="<?= e($pcImg) ?>">
                    🛒 أضف للسلة
                </button>

            <?php else: ?>

                <a class="btn btn-wa btn-block"
                   target="_blank"
                   rel="noopener"
                   href="<?= e(wa_link(
                       'مرحباً، أستفسر عن توفر المنتج: ' .
                       $p['name'] .
                       (!empty($p['sku']) ? ' (كود: ' . $p['sku'] . ')' : '')
                   )) ?>">
                    اسأل عن التوفر
                </a>

            <?php endif; ?>

        </div>
    </div>
</article>
