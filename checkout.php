<?php
declare(strict_types=1);

require __DIR__ . '/includes/functions.php';

require_customer(true);

$customer = current_customer();

if (!$customer) {
    redirect(url('login.php'));
}

$pageTitle = 'إتمام الطلب';
$navActive = '';
$metaDesc = 'أكمل بيانات الشحن واختر وسيلة الدفع لإتمام طلبك.';

$paymentStmt = db()->query("
    SELECT
        id,
        method_type,
        display_name,
        account_name,
        account_number,
        instructions
    FROM payment_methods
    WHERE is_active = 1
    ORDER BY sort_order ASC, id ASC
");

$paymentMethods = $paymentStmt->fetchAll();

$shippingCost = (float)setting('shipping_cost', '0');

require __DIR__ . '/includes/header.php';
?>

<main
    class="container section checkout-page"
    id="checkout-page"
    data-shipping="<?= e((string)$shippingCost) ?>"
    data-cart-data-url="<?= e(url('cart-data.php')) ?>"
>
    <div class="section-head">
        <h1 class="section-title">إتمام الطلب</h1>
        <p>راجع طلبك وأكمل بيانات الشحن والدفع.</p>
    </div>

    <div id="checkout-notices"></div>

    <div id="checkout-empty" class="empty-state" hidden>
        <div class="empty-icon">🛒</div>
        <h2>السلة فارغة</h2>
        <p>أضف المنتجات التي تريد شراءها أولاً.</p>
        <a class="btn btn-primary" href="<?= e(url('products.php')) ?>">
            تصفح المنتجات
        </a>
    </div>

    <form
        id="checkout-form"
        class="checkout-layout"
        action="<?= e(url('checkout-submit.php')) ?>"
        method="post"
        enctype="multipart/form-data"
    >
        <?= csrf_field() ?>

        <input type="hidden" name="cart_items" id="checkout-cart-items">

        <div class="checkout-main">

            <!-- بيانات العميل -->
            <section class="checkout-card">
                <div class="checkout-card-head">
                    <span class="checkout-step">1</span>
                    <div>
                        <h2>بيانات الشحن</h2>
                        <p>أدخل بيانات استلام الطلب.</p>
                    </div>
                </div>

                <div class="form-grid">
                    <div class="form-field">
                        <label for="checkout-name">
                            الاسم الكامل <span class="req">*</span>
                        </label>

                        <input
                            id="checkout-name"
                            name="customer_name"
                            type="text"
                            maxlength="150"
                            autocomplete="name"
                            required
                            value="<?= e($customer['name'] ?? '') ?>"
                        >
                    </div>

                    <div class="form-field">
                        <label for="checkout-phone">
                            رقم الهاتف <span class="req">*</span>
                        </label>

                        <input
                            id="checkout-phone"
                            name="customer_phone"
                            type="tel"
                            dir="ltr"
                            inputmode="tel"
                            maxlength="40"
                            autocomplete="tel"
                            placeholder="01xxxxxxxxx"
                            required
                        >
                    </div>
                </div>

                <div class="form-field">
                    <label for="checkout-email">البريد الإلكتروني</label>

                    <input
                        id="checkout-email"
                        type="email"
                        value="<?= e($customer['email'] ?? '') ?>"
                        readonly
                        disabled
                    >

                    <small>سيتم استخدام البريد المرتبط بحسابك.</small>
                </div>

                <div class="form-field">
                    <label for="checkout-city">
                        المحافظة / المدينة <span class="req">*</span>
                    </label>

                    <input
                        id="checkout-city"
                        name="shipping_city"
                        type="text"
                        maxlength="120"
                        autocomplete="address-level2"
                        required
                        placeholder="مثال: كفر الشيخ"
                    >
                </div>

                <div class="form-field">
                    <label for="checkout-address">
                        العنوان بالتفصيل <span class="req">*</span>
                    </label>

                    <textarea
                        id="checkout-address"
                        name="shipping_address"
                        rows="3"
                        maxlength="2000"
                        autocomplete="street-address"
                        required
                        placeholder="المنطقة - الشارع - رقم العقار - الدور..."
                    ></textarea>
                </div>

                <div class="form-field">
                    <label for="checkout-notes">ملاحظات إضافية</label>

                    <textarea
                        id="checkout-notes"
                        name="customer_notes"
                        rows="2"
                        maxlength="2000"
                        placeholder="أي تفاصيل إضافية تساعدنا في تجهيز طلبك"
                    ></textarea>
                </div>
            </section>

            <!-- وسيلة الدفع -->
            <section class="checkout-card">
                <div class="checkout-card-head">
                    <span class="checkout-step">2</span>
                    <div>
                        <h2>وسيلة الدفع</h2>
                        <p>اختر وسيلة التحويل المناسبة لك.</p>
                    </div>
                </div>

                <?php if (!$paymentMethods): ?>

                    <div class="alert alert-warning">
                        لا توجد وسائل دفع متاحة حاليًا.
                        يرجى التواصل مع المتجر قبل إتمام الطلب.
                    </div>

                <?php else: ?>

                    <div class="checkout-payment-options">
                        <?php foreach ($paymentMethods as $index => $method): ?>
                            <label class="checkout-payment-option">

                                <input
                                    type="radio"
                                    name="payment_method_id"
                                    value="<?= (int)$method['id'] ?>"
                                    required
                                    <?= $index === 0 ? 'checked' : '' ?>
                                >

                                <span class="checkout-payment-option-content">
                                    <strong>
                                        <?= e($method['display_name']) ?>
                                    </strong>

                                    <small>
                                        <?= $method['method_type'] === 'ewallet'
                                            ? 'محفظة إلكترونية'
                                            : 'تحويل بنكي'
                                        ?>
                                    </small>
                                </span>

                            </label>
                        <?php endforeach; ?>
                    </div>

                    <div
                        class="checkout-payment-details"
                        id="checkout-payment-details"
                    >
                        <h3 id="payment-detail-name"></h3>

                        <div id="payment-detail-account"></div>

                        <div id="payment-detail-instructions"></div>
                    </div>

                    <div class="form-field">
                        <label for="transaction-reference">
                            رقم العملية / مرجع التحويل
                        </label>

                        <input
                            id="transaction-reference"
                            name="transaction_reference"
                            type="text"
                            maxlength="150"
                            placeholder="اختياري إذا كان متاحًا"
                        >
                    </div>

                <?php endif; ?>
            </section>

            <!-- إيصال الدفع -->
            <section class="checkout-card">
                <div class="checkout-card-head">
                    <span class="checkout-step">3</span>
                    <div>
                        <h2>إرفاق إيصال الدفع</h2>
                        <p>رفع الإيصال مطلوب لإرسال الطلب.</p>
                    </div>
                </div>

                <div class="checkout-receipt-box">
                    <label for="payment-receipt">
                        صورة أو ملف إيصال التحويل
                        <span class="req">*</span>
                    </label>

                    <input
                        id="payment-receipt"
                        name="receipt"
                        type="file"
                        accept=".jpg,.jpeg,.png,.webp,.pdf"
                        required
                    >

                    <small>
                        الصيغ المقبولة: JPG, PNG, WEBP, PDF.
                        الحد الأقصى 5 ميجابايت.
                    </small>

                    <div
                        id="receipt-file-name"
                        class="checkout-file-name"
                        aria-live="polite"
                    ></div>
                </div>
            </section>

        </div>

        <!-- ملخص الطلب -->
        <aside class="checkout-summary">
            <h2>ملخص طلبك</h2>

            <div id="checkout-products" class="checkout-products">
                <p class="checkout-loading">جارٍ تحميل المنتجات...</p>
            </div>

            <div class="checkout-summary-row">
                <span>عدد القطع</span>
                <strong id="checkout-count">0</strong>
            </div>

            <div class="checkout-summary-row">
                <span>إجمالي المنتجات</span>
                <strong id="checkout-subtotal">0 ج.م</strong>
            </div>

            <div class="checkout-summary-row">
                <span>الشحن</span>
                <strong id="checkout-shipping">0 ج.م</strong>
            </div>

            <div class="checkout-summary-row checkout-summary-total">
                <span>الإجمالي النهائي</span>
                <strong id="checkout-total">0 ج.م</strong>
            </div>

            <button
                type="submit"
                id="checkout-submit"
                class="btn btn-primary btn-lg btn-block"
                disabled
            >
                تأكيد الطلب وإرساله
            </button>

            <p class="checkout-summary-note">
                لن يتم إرسال طلبك إلا بعد التحقق من البيانات وإرفاق إيصال الدفع.
            </p>

            <a class="checkout-back-link" href="<?= e(url('cart.php')) ?>">
                العودة إلى السلة
            </a>
        </aside>

    </form>
</main>

<script>
window.checkoutPaymentMethods = <?= json_encode(
    array_reduce(
        $paymentMethods,
        function (array $result, array $method): array {
            $result[(string)$method['id']] = [
                'account_name' => $method['account_name'],
                'account_number' => $method['account_number'],
                'instructions' => $method['instructions'],
            ];

            return $result;
        },
        []
    ),
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT
) ?>;
</script>

<?php require __DIR__ . '/includes/footer.php'; ?>