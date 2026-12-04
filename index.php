<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$pageTitle = '';
$navActive = 'home';
$cats      = active_categories();
$counts    = category_counts();

$featured = query_products(['featured' => true, 'limit' => 8, 'sort' => 'newest'])['items'];
$offers   = query_products(['offers' => true, 'limit' => 8, 'sort' => 'newest'])['items'];
$latest   = query_products(['limit' => 8, 'sort' => 'newest'])['items'];

require __DIR__ . '/includes/header.php';
?>
<?php require __DIR__ . '/includes/hero-section.php'; ?>
<?php require __DIR__ . '/includes/experience-section.php'; 
?>

<main>


    <!-- الأقسام الرئيسية -->
<?php require __DIR__ . '/includes/category.php'; ?>


    <!-- المنتجات المميزة -->
    <?php if ($featured): ?>
    <section class="container section">
        <div class="section-head">
            <h2 class="section-title">⭐ المنتجات المميزة</h2>
            <a class="section-more" href="<?= e(url('products.php')) ?>">عرض الكل ←</a>
        </div>
        <div class="product-grid">
            <?php foreach ($featured as $p): ?>
                <?php require __DIR__ . '/includes/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- العروض والخصومات -->
    <?php if ($offers): ?>
    <section class="offers-wrap">
        <div class="container section">
            <div class="section-head">
                <h2 class="section-title">🔥 عروض وخصومات</h2>
                <a class="section-more" href="<?= e(url('products.php?offers=1')) ?>">كل العروض ←</a>
            </div>
            <div class="product-grid">
                <?php foreach ($offers as $p): ?>
                    <?php require __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <!-- أحدث المنتجات -->
    <section class="container section">
        <div class="section-head">
            <h2 class="section-title">🆕 أحدث المنتجات</h2>
            <a class="section-more" href="<?= e(url('products.php')) ?>">عرض الكل ←</a>
        </div>
        <?php if ($latest): ?>
            <div class="product-grid">
                <?php foreach ($latest as $p): ?>
                    <?php require __DIR__ . '/includes/product-card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <div class="empty-icon">📦</div>
                <h3>لم تتم إضافة منتجات بعد</h3>
                <p>سيتم عرض المنتجات هنا فور إضافتها من لوحة التحكم.</p>
            </div>
        <?php endif; ?>
    </section>

    <!-- نبذة -->
    <section class="about-strip">
        <div class="container about-strip-inner">
            <div>
                <h2>عن <?= e(setting('store_name')) ?></h2>
                <p><?= e(setting('description')) ?></p>
                <a class="btn btn-primary" href="<?= e(url('about.php')) ?>">اعرف المزيد</a>
            </div>
            <ol class="steps">
                <li><b>1</b><span>اختر المنتجات وأضفها إلى السلة</span></li>
                <li><b>2</b><span>أدخل بياناتك واضغط إتمام الطلب</span></li>
                <li><b>3</b><span>يصلنا طلبك على واتساب ونتواصل معك</span></li>
            </ol>
        </div>
    </section>

    <!-- طرق التواصل -->
    <section class="container section">
        <div class="section-head">
            <h2 class="section-title">طرق التواصل</h2>
        </div>
        <div class="contact-cards">
            <a class="contact-card" href="<?= e(tel_link()) ?>">
                <span class="cc-icon">📞</span>
                <strong>اتصل بنا</strong>
                <span dir="ltr"><?= e(setting('phone')) ?></span>
            </a>
            <a class="contact-card" target="_blank" rel="noopener" href="<?= e(wa_link('مرحباً، أريد الاستفسار')) ?>">
                <span class="cc-icon">💬</span>
                <strong>واتساب</strong>
                <span dir="ltr"><?= e(setting('whatsapp')) ?></span>
            </a>
            <?php if (setting('address') !== ''): ?>
            <div class="contact-card">
                <span class="cc-icon">📍</span>
                <strong>عنوان المحل</strong>
                <span><?= e(setting('address')) ?></span>
            </div>
            <?php endif; ?>
        </div>
    </section>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
