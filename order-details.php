<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/returns.php';
require_customer();
$customer = current_customer();
$orderId = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM orders WHERE id = :id AND user_id = :uid LIMIT 1');
$st->execute([':id' => $orderId, ':uid' => (int)$customer['id']]);
$order = $st->fetch();
if (!$order) { http_response_code(404); exit('الطلب غير موجود.'); }

$itemsSt = db()->prepare('SELECT * FROM order_items WHERE order_id = :id ORDER BY id');
$itemsSt->execute([':id' => $orderId]);
$items = $itemsSt->fetchAll();

$returnSt = db()->prepare(
    'SELECT rr.*, rf.amount AS refund_amount, rf.transaction_reference, rf.proof_path
     FROM return_requests rr LEFT JOIN refunds rf ON rf.return_request_id = rr.id
     WHERE rr.order_id = :id AND rr.user_id = :uid ORDER BY rr.created_at DESC'
);
$returnSt->execute([':id' => $orderId, ':uid' => (int)$customer['id']]);
$returns = $returnSt->fetchAll();

[$eligible, $eligibilityMessage, $deliveredAt] = return_order_eligibility($order, (int)$customer['id']);
$paidAmount = return_order_paid_amount($orderId);
$pageTitle = 'تفاصيل الطلب ' . $order['order_number'];
$navActive = 'account';
require __DIR__ . '/includes/header.php';
?>
<main class="account-page">
<div class="account-container">
    <div class="account-heading">
        <h1>تفاصيل الطلب</h1>
        <p>رقم الطلب: <?= e($order['order_number']) ?></p>
    </div>
    <section class="account-card">
        <div class="return-detail-grid">
            <div><strong>حالة الطلب</strong><span><?= e($order['order_status']) ?></span></div>
            <div><strong>حالة الدفع</strong><span><?= e($order['payment_status']) ?></span></div>
            <div><strong>تاريخ الطلب</strong><span><?= e(date('Y-m-d', strtotime($order['created_at']))) ?></span></div>
            <div><strong>إجمالي الطلب</strong><span><?= e(number_format((float)$order['total'], 2)) ?> ج.م</span></div>
            <div><strong>المبلغ المدفوع المعتمد</strong><span><?= e(number_format($paidAmount, 2)) ?> ج.م</span></div>
            <?php if ($deliveredAt): ?><div><strong>تاريخ التسليم</strong><span><?= e(date('Y-m-d', strtotime($deliveredAt))) ?></span></div><?php endif; ?>
        </div>
        <h2 class="account-card-title">المنتجات</h2>
        <div class="return-items-list">
        <?php foreach ($items as $item): ?>
            <div class="return-item-row">
                <div><strong><?= e($item['product_name']) ?></strong><small>الكمية: <?= (int)$item['quantity'] ?> × <?= e(number_format((float)$item['unit_price'],2)) ?> ج.م</small></div>
                <strong><?= e(number_format((float)$item['line_total'],2)) ?> ج.م</strong>
            </div>
        <?php endforeach; ?>
        </div>
        <p><a class="account-shop-link" href="<?= e(url('account.php')) ?>">العودة إلى حسابي</a></p>
    </section>

    <?php if ($returns): ?>
    <section class="account-card">
        <h2 class="account-card-title">طلبات الإرجاع السابقة</h2>
        <?php foreach ($returns as $rr): ?>
            <article class="return-request-card">
                <div class="return-request-head">
                    <strong>طلب إرجاع #<?= (int)$rr['id'] ?></strong>
                    <span class="account-status"><?= e(return_status_label($rr['status'])) ?></span>
                </div>
                <p>السبب: <?= e(return_reason_label($rr['reason'])) ?></p>
                <p>تاريخ التقديم: <?= e(date('Y-m-d H:i', strtotime($rr['created_at']))) ?></p>
                <?php if ($rr['admin_note']): ?><p>ملاحظة المتجر: <?= nl2br(e($rr['admin_note'])) ?></p><?php endif; ?>
                <?php if ($rr['status'] === 'refunded' && $rr['refund_amount'] !== null): ?>
                    <div class="return-refund-proof">
                        <strong>تم رد مبلغ <?= e(number_format((float)$rr['refund_amount'],2)) ?> ج.م</strong>
                        <p>رقم العملية: <?= e($rr['transaction_reference']) ?></p>
                        <a href="<?= e(url('return-proof.php?id=' . (int)$rr['id'])) ?>" target="_blank" rel="noopener">عرض صورة إثبات التحويل</a>
                    </div>
                <?php endif; ?>
            </article>
        <?php endforeach; ?>
    </section>
    <?php endif; ?>

    <?php if ($eligible): ?>
    <section class="account-card">
        <h2 class="account-card-title">تقديم طلب إرجاع</h2>
        <p class="return-policy-note">يمكنك تقديم طلب الإرجاع خلال <?= returns_period_days() ?> يومًا من تاريخ استلام الطلب. لا يتم تنفيذ التحويل إلا بعد استلام المنتجات ومراجعتها وموافقة المتجر.</p>
        <?php if (trim(setting('return_policy_text', '')) !== ''): ?>
            <p class="return-policy-note"><?= nl2br(e(setting('return_policy_text', ''))) ?></p>
        <?php endif; ?>
        <form class="account-form" method="post" action="<?= e(url('return-request.php')) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="order_id" value="<?= $orderId ?>">
            <h3>حدد المنتجات والكميات المطلوب إرجاعها</h3>
            <?php foreach ($items as $item): $remaining = return_remaining_item_quantity((int)$item['id']); ?>
                <div class="return-select-item">
                    <label>
                        <input type="checkbox" name="items[<?= (int)$item['id'] ?>][selected]" value="1" <?= $remaining < 1 ? 'disabled' : '' ?>>
                        <strong><?= e($item['product_name']) ?></strong>
                    </label>
                    <span>المتاح للإرجاع: <?= $remaining ?> من <?= (int)$item['quantity'] ?></span>
                    <input type="number" name="items[<?= (int)$item['id'] ?>][quantity]" min="1" max="<?= $remaining ?>" value="1" <?= $remaining < 1 ? 'disabled' : '' ?>>
                </div>
            <?php endforeach; ?>
            <div class="account-field">
                <label for="return-reason">سبب الإرجاع</label>
                <select id="return-reason" name="reason" required>
                    <option value="">اختر السبب</option>
                    <option value="changed_mind">تغيير الرأي</option>
                    <option value="not_needed">لم أعد بحاجة إليه</option>
                    <option value="damaged">المنتج تالف</option>
                    <option value="wrong_item">وصلني منتج مختلف</option>
                    <option value="defective">المنتج به عيب</option>
                    <option value="not_as_described">غير مطابق للوصف</option>
                </select>
            </div>
            <div class="account-field">
                <label for="return-note">تفاصيل إضافية (اختياري)</label>
                <textarea id="return-note" name="customer_note" rows="4" maxlength="2000"></textarea>
            </div>
            <div class="account-field">
                <label for="return-images">صور توضح حالة المنتج (اختياري - حتى 4 صور، 5 ميجابايت للصورة)</label>
                <input id="return-images" type="file" name="attachments[]" accept="image/jpeg,image/png,image/webp" multiple>
            </div>
            <h3>طريقة استلام مبلغ الاسترداد</h3>
            <div class="account-field">
                <label for="refund-method">طريقة الاسترداد</label>
                <select id="refund-method" name="refund_method" required>
                    <option value="vodafone_cash">فودافون كاش</option>
                    <option value="bank_transfer">تحويل بنكي</option>
                </select>
            </div>
            <div class="account-field">
                <label for="recipient-name">اسم صاحب وسيلة الاستلام</label>
                <input id="recipient-name" name="recipient_name" maxlength="190" required>
            </div>
            <div class="account-field" id="refund-phone-wrap">
                <label for="recipient-phone">رقم محفظة فودافون كاش</label>
                <input id="recipient-phone" name="recipient_phone" inputmode="tel" maxlength="40">
            </div>
            <div id="refund-bank-wrap" hidden>
                <div class="account-field"><label for="bank-name">اسم البنك</label><input id="bank-name" name="bank_name" maxlength="150"></div>
                <div class="account-field"><label for="bank-account">رقم الحساب أو IBAN</label><input id="bank-account" name="bank_account" maxlength="190"></div>
            </div>
            <p class="return-policy-note">مصاريف شحن الإرجاع يتحملها العميل إذا كان السبب تغيير الرأي أو عدم الحاجة للمنتج، ويتحملها المتجر إذا وصل المنتج تالفًا أو خاطئًا أو معيبًا أو غير مطابق للوصف. رسوم الشحن الأصلية غير مشمولة تلقائيًا في حساب الاسترداد.</p>
            <button class="account-btn" type="submit">إرسال طلب الإرجاع</button>
        </form>
    </section>
    <?php else: ?>
    <section class="account-card"><h2 class="account-card-title">الإرجاع غير متاح لهذا الطلب</h2><p><?= e($eligibilityMessage) ?></p></section>
    <?php endif; ?>
</div>
</main>
<script>
(() => {
 const method=document.getElementById('refund-method');
 if(!method)return;
 const phone=document.getElementById('refund-phone-wrap');
 const bank=document.getElementById('refund-bank-wrap');
 const phoneInput=document.getElementById('recipient-phone');
 const bankName=document.getElementById('bank-name');
 const bankAccount=document.getElementById('bank-account');
 const update=()=>{
  const isBank=method.value==='bank_transfer';
  phone.hidden=isBank; bank.hidden=!isBank;
  phoneInput.required=!isBank; bankName.required=isBank; bankAccount.required=isBank;
 };
 method.addEventListener('change',update); update();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
