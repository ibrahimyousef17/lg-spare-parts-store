<?php
/**
 * عرض قائمة منتجات مع بحث وفلترة وترتيب وترقيم.
 * المتغيرات المطلوبة قبل التضمين:
 *   $listBase      اسم الصفحة (products.php أو category.php)
 *   $listFixed     معاملات ثابتة في الرابط (مثل ['id' => 3])
 *   $listCatId     رقم القسم المفروض (أو null للسماح بالاختيار)
 *   $listHeading   عنوان القائمة
 */
defined('SENIOR_APP') || exit;

$q          = clean_text($_GET['q'] ?? '', 100);
$sort       = (string)($_GET['sort'] ?? 'newest');
$sort       = in_array($sort, ['newest', 'price_asc', 'price_desc', 'name'], true) ? $sort : 'newest';
$page       = max(1, (int)($_GET['page'] ?? 1));
$offersOnly = ($listCatId === null) && (($_GET['offers'] ?? '') === '1');
$catId      = $listCatId !== null ? (int)$listCatId : (int)($_GET['cat'] ?? 0);
$catId      = $catId > 0 ? $catId : null;

$result = query_products([
    'q'           => $q,
    'category_id' => $catId,
    'offers'      => $offersOnly,
    'sort'        => $sort,
    'limit'       => PER_PAGE,
    'offset'      => ($page - 1) * PER_PAGE,
]);

$pages = (int)ceil($result['total'] / PER_PAGE);
if ($pages > 0 && $page > $pages) {
    $page   = $pages;
    $result = query_products([
        'q' => $q, 'category_id' => $catId, 'offers' => $offersOnly, 'sort' => $sort,
        'limit' => PER_PAGE, 'offset' => ($page - 1) * PER_PAGE,
    ]);
}

$pageParams = $listFixed;
if ($q !== '') {
    $pageParams['q'] = $q;
}
if ($listCatId === null && $catId) {
    $pageParams['cat'] = $catId;
}
if ($sort !== 'newest') {
    $pageParams['sort'] = $sort;
}
if ($offersOnly) {
    $pageParams['offers'] = '1';
}
$hasFilters = $q !== '' || ($listCatId === null && $catId) || $sort !== 'newest' || $offersOnly;
$cats = active_categories();
?>
<section class="container section">
    <div class="section-head">
        <h1 class="section-title"><?= e($listHeading) ?></h1>
        <span class="results-count"><?= (int)$result['total'] ?> منتج</span>
    </div>
    <?php if ($q !== '' && $result['total'] > 0): ?>
        <p class="search-match-note">نتائج البحث مرتبة حسب درجة التشابه، مع عرض النتائج التي تبلغ نسبة تطابقها 50% فأكثر.</p>
    <?php endif; ?>

    <form class="filter-bar" action="<?= e(url($listBase)) ?>" method="get">
        <?php foreach ($listFixed as $k => $v): ?>
            <input type="hidden" name="<?= e((string)$k) ?>" value="<?= e((string)$v) ?>">
        <?php endforeach; ?>
        <?php if ($offersOnly): ?><input type="hidden" name="offers" value="1"><?php endif; ?>

        <div class="filter-field filter-grow">
            <label for="f-q">بحث</label>
            <input id="f-q" type="search" name="q" value="<?= e($q) ?>" placeholder="اسم المنتج أو الكود (حتى مع خطأ إملائي)" maxlength="100">
        </div>

        <?php if ($listCatId === null): ?>
            <div class="filter-field">
                <label for="f-cat">القسم</label>
                <select id="f-cat" name="cat">
                    <option value="0">كل الأقسام</option>
                    <?php foreach ($cats as $c): ?>
                        <option value="<?= (int)$c['id'] ?>" <?= $catId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
        <?php endif; ?>

        <div class="filter-field">
            <label for="f-sort">الترتيب</label>
            <select id="f-sort" name="sort">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>الأحدث</option>
                <option value="price_asc" <?= $sort === 'price_asc' ? 'selected' : '' ?>>السعر: الأقل أولًا</option>
                <option value="price_desc" <?= $sort === 'price_desc' ? 'selected' : '' ?>>السعر: الأعلى أولًا</option>
                <option value="name" <?= $sort === 'name' ? 'selected' : '' ?>>الاسم</option>
            </select>
        </div>

        <div class="filter-actions">
            <button type="submit" class="btn btn-primary">تطبيق</button>
            <?php if ($hasFilters): ?>
                <a class="btn btn-outline" href="<?= e(url($listBase) . ($listFixed ? '?' . http_build_query($listFixed) : '')) ?>">مسح الفلاتر</a>
            <?php endif; ?>
        </div>
    </form>

    <?php if ($listCatId === null): ?>
        <div class="chips">
            <a class="chip <?= (!$catId && !$offersOnly) ? 'active' : '' ?>" href="<?= e(url('products.php')) ?>">الكل</a>
            <a class="chip <?= $offersOnly ? 'active' : '' ?>" href="<?= e(url('products.php?offers=1')) ?>">🔥 العروض</a>
            <?php foreach ($cats as $c): ?>
                <a class="chip <?= ($catId === (int)$c['id']) ? 'active' : '' ?>" href="<?= e(url('products.php?cat=' . (int)$c['id'])) ?>"><?= e($c['name']) ?></a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <?php if (!$result['items']): ?>
        <div class="empty-state">
            <div class="empty-icon">📦</div>
            <h2>لا توجد منتجات مطابقة</h2>
            <p>جرّب كلمة بحث أخرى أو تصفّح كل المنتجات، أو تواصل معنا عبر واتساب وسنساعدك في إيجاد القطعة المناسبة.</p>
            <div class="empty-actions">
                <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">كل المنتجات</a>
                <a class="btn btn-wa" target="_blank" rel="noopener" href="<?= e(wa_link('مرحباً، أبحث عن قطعة غيار LG' . ($q !== '' ? ': ' . $q : ''))) ?>">اسألنا عبر واتساب</a>
            </div>
        </div>
    <?php else: ?>
        <div class="product-grid">
            <?php foreach ($result['items'] as $p): ?>
                <?php require __DIR__ . '/product-card.php'; ?>
            <?php endforeach; ?>
        </div>
        <?= pagination($result['total'], PER_PAGE, $page, url($listBase), $pageParams) ?>
    <?php endif; ?>
</section>
