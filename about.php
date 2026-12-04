<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$pageTitle = 'من نحن';
$navActive = 'about';
$metaDesc  = setting('description');
$cats      = active_categories();

require __DIR__ . '/includes/header.php';
?>
<main class="container section">
    <nav class="breadcrumb" aria-label="مسار التنقل">
        <a href="<?= e(url('index.php')) ?>">الرئيسية</a><span>›</span><span>من نحن</span>
    </nav>

    <div class="page-card">
        <h1><?= e(setting('store_name')) ?></h1>
        <p class="lead"><?= nl2br(e(setting('description'))) ?></p>

        <h2>ماذا نقدّم؟</h2>
        <p>نوفّر قطع غيار ومستلزمات لأجهزة LG المنزلية، ويمكنك تصفّح الأقسام التالية واختيار ما تحتاجه:</p>
        <ul class="check-list">
            <?php foreach ($cats as $c): ?>
                <li><a href="<?= e(url('category.php?id=' . (int)$c['id'])) ?>"><?= e($c['icon'] . ' ' . $c['name']) ?></a></li>
            <?php endforeach; ?>
        </ul>

        <h2>كيف تطلب؟</h2>
        <ol class="steps steps-inline">
            <li><b>1</b><span>تصفّح المنتجات أو ابحث بالاسم أو كود القطعة</span></li>
            <li><b>2</b><span>أضف ما تريد إلى السلة وعدّل الكميات</span></li>
            <li><b>3</b><span>اضغط إتمام الطلب وأدخل بياناتك</span></li>
            <li><b>4</b><span>يُفتح واتساب برسالة جاهزة بطلبك، فنتواصل معك لتأكيده</span></li>
        </ol>

        <p>لا يوجد دفع إلكتروني ولا حاجة لإنشاء حساب — الطلب والتأكيد يتمان عبر واتساب مباشرة.</p>

        <div class="page-actions">
            <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">تصفّح المنتجات</a>
            <a class="btn btn-wa" target="_blank" rel="noopener" href="<?= e(wa_link('مرحباً، أريد الاستفسار')) ?>">💬 تواصل عبر واتساب</a>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
