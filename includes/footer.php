<?php
defined('SENIOR_APP') || exit;

$storeName = setting('store_name', 'سنيور لصيانة وقطع غيار LG');
$addr = setting('address');
$cats = active_categories();
?>
<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-col footer-about">
            <div class="footer-logo">
                <img src="<?= e(asset('images/logo.svg')) ?>" alt="" width="42" height="42">
                <strong><?= e($storeName) ?></strong>
            </div>
            <p><?= e(setting('description')) ?></p>
        </div>

        <div class="footer-col">
            <h4>روابط سريعة</h4>
            <ul>
                <li><a href="<?= e(url('index.php')) ?>">الرئيسية</a></li>
                <li><a href="<?= e(url('products.php')) ?>">كل المنتجات</a></li>
                <li><a href="<?= e(url('products.php?offers=1')) ?>">العروض والخصومات</a></li>
                <li><a href="<?= e(url('cart.php')) ?>">السلة</a></li>
                <li><a href="<?= e(url('about.php')) ?>">من نحن</a></li>
                <li><a href="<?= e(url('contact.php')) ?>">اتصل بنا</a></li>
            </ul>
        </div>

        <div class="footer-col">
            <h4>الأقسام</h4>
            <ul>
                <?php foreach ($cats as $c): ?>
                    <li><a href="<?= e(url('category.php?id=' . (int)$c['id'])) ?>"><?= e($c['name']) ?></a></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="footer-col">
            <h4>تواصل معنا</h4>
            <ul class="footer-contact">
                <li>📞 <a href="<?= e(tel_link()) ?>" dir="ltr"><?= e(setting('phone')) ?></a></li>
                <li>💬 <a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">واتساب: <span dir="ltr"><?= e(setting('whatsapp')) ?></span></a></li>
                <?php if ($addr !== ''): ?>
                    <li>📍 <?= e($addr) ?></li>
                <?php endif; ?>
            </ul>
            <a class="btn btn-wa btn-sm" href="<?= e(wa_link('مرحباً، أريد الاستفسار عن قطع غيار LG')) ?>" target="_blank" rel="noopener">تواصل عبر واتساب</a>
        </div>
    </div>
    <div class="footer-bottom">
        <div class="container">© <?= date('Y') ?> <?= e($storeName) ?> — جميع الحقوق محفوظة</div>
    </div>
</footer>

<a class="wa-float" href="<?= e(wa_link('مرحباً، أريد الاستفسار عن قطع غيار LG')) ?>" target="_blank" rel="noopener" aria-label="واتساب">
    <svg viewBox="0 0 32 32" width="30" height="30" aria-hidden="true"><path fill="#fff" d="M16.003 3C8.83 3 3 8.83 3 16c0 2.29.6 4.52 1.74 6.49L3 29l6.7-1.71A12.94 12.94 0 0 0 16.003 29C23.17 29 29 23.17 29 16S23.17 3 16.003 3zm0 23.7a10.7 10.7 0 0 1-5.46-1.5l-.39-.23-3.98 1.02 1.06-3.88-.25-.4A10.7 10.7 0 1 1 16.003 26.7zm5.87-8c-.32-.16-1.9-.94-2.2-1.05-.3-.11-.51-.16-.73.16-.21.32-.84 1.05-1.03 1.27-.19.21-.38.24-.7.08-.32-.16-1.36-.5-2.59-1.6-.96-.85-1.6-1.9-1.79-2.22-.19-.32-.02-.5.14-.66.14-.14.32-.38.48-.57.16-.19.21-.32.32-.54.11-.21.05-.4-.03-.56-.08-.16-.73-1.76-1-2.4-.26-.63-.53-.54-.73-.55h-.62c-.21 0-.56.08-.85.4-.29.32-1.12 1.09-1.12 2.66s1.15 3.09 1.31 3.3c.16.21 2.26 3.45 5.47 4.84.76.33 1.36.53 1.82.68.77.24 1.46.21 2.01.13.61-.09 1.9-.78 2.17-1.53.27-.75.27-1.4.19-1.53-.08-.13-.29-.21-.61-.37z"/></svg>
</a>

<script src="<?= e(asset('js/cart.js')) ?>" defer></script>
<?php if (basename($_SERVER['SCRIPT_NAME'] ?? '') === 'checkout.php'): ?>
<script src="<?= e(asset('js/checkout.js')) ?>" defer></script>
<?php endif; ?>
<script src="<?= e(asset('js/favorites.js')) ?>" defer></script>
<script src="<?= e(asset('js/main.js')) ?>" defer></script>
<!-- GSAP -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>

<!-- ScrollTrigger -->
<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/ScrollTrigger.min.js"></script>


</body>
</html>
