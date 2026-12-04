<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

$pageTitle = 'سلة المشتريات';
$navActive = '';
$metaDesc  = 'راجع منتجاتك وكمياتها قبل الانتقال إلى إتمام الطلب.';

require __DIR__ . '/includes/header.php';
?>

<main class="container section" id="cart-page">
    <div class="section-head">
        <h1 class="section-title">🛒 سلة المشتريات</h1>
    </div>

    <noscript>
        <div class="alert alert-warning">
            يرجى تفعيل JavaScript لاستخدام السلة.
        </div>
    </noscript>

    <div id="cart-notices"></div>

    <!-- Empty Cart -->
    <div id="cart-empty" class="empty-state" hidden>
        <div class="empty-icon">🛒</div>
        <h2>السلة فارغة</h2>
        <p>لم تضف أي منتجات بعد. تصفّح المتجر واختر ما تحتاجه.</p>
        <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">
            تصفّح المنتجات
        </a>
    </div>

    <!-- Cart Content -->
    <div id="cart-content" class="cart-layout" hidden>
        <div class="cart-items-wrap">
            <div id="cart-items" class="cart-items"></div>

            <div class="cart-footer-actions">
                <a class="btn btn-outline" href="<?= e(url('products.php')) ?>">
                    ← متابعة التسوق
                </a>

                <button
                    type="button"
                    class="btn btn-outline btn-danger-outline"
                    id="cart-clear"
                >
                    تفريغ السلة
                </button>
            </div>
        </div>

        <!-- Order Summary -->
        <aside class="cart-summary">
            <h2>ملخص الطلب</h2>

            <div class="sum-row">
                <span>عدد القطع</span>
                <b id="sum-count">0</b>
            </div>

            <div class="sum-row sum-total">
                <span>الإجمالي</span>
                <b id="sum-total">0</b>
            </div>

            <p class="sum-note">
                مصاريف الشحن وأي تفاصيل إضافية ستظهر أثناء إتمام الطلب.
            </p>

            <a
                class="btn btn-primary btn-lg btn-block"
                id="checkout-link"
                href="<?= e(url('checkout.php')) ?>"
            >
                إتمام الطلب
            </a>
        </aside>
    </div>
</main>

<?php require __DIR__ . '/includes/footer.php'; ?>
