<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';

$admin = require_admin();
header('X-Robots-Tag: noindex, nofollow');

$self = url('admin/payment-settings.php');
$errors = [];
$success = '';

/* ---------- معالجة الطلبات ---------- */

if (is_post()) {
    csrf_check();

    $op = (string)($_POST['op'] ?? '');

    /* إضافة أو تعديل طريقة دفع */
    if ($op === 'save') {
        $paymentId = (int)($_POST['payment_id'] ?? 0);
        $methodType = (string)($_POST['method_type'] ?? '');
        $displayName = clean_text($_POST['display_name'] ?? '', 120);
        $accountName = clean_text($_POST['account_name'] ?? '', 190);
        $accountNumber = clean_text($_POST['account_number'] ?? '', 190);
        $instructions = trim((string)($_POST['instructions'] ?? ''));
        $instructions = mb_substr($instructions, 0, 3000);
        $sortOrder = filter_var($_POST['sort_order'] ?? 0, FILTER_VALIDATE_INT);
        $isActive = isset($_POST['is_active']) ? 1 : 0;

        if (!in_array($methodType, ['bank_transfer', 'ewallet'], true)) {
            $errors[] = 'نوع طريقة الدفع غير صحيح.';
        }

        if (mb_strlen($displayName) < 2) {
            $errors[] = 'اكتب اسمًا واضحًا لطريقة الدفع.';
        }

        if ($accountNumber === '') {
            $errors[] = 'رقم الحساب أو المحفظة مطلوب.';
        }

        if ($sortOrder === false || $sortOrder < 0) {
            $errors[] = 'ترتيب الظهور يجب أن يكون رقمًا صحيحًا غير سالب.';
        }

        if ($paymentId < 0) {
            $errors[] = 'رقم طريقة الدفع غير صحيح.';
        }

        if ($paymentId > 0) {
            $check = db()->prepare(
                'SELECT id FROM payment_methods WHERE id = :id LIMIT 1'
            );
            $check->execute([':id' => $paymentId]);

            if (!$check->fetchColumn()) {
                $errors[] = 'طريقة الدفع المطلوبة غير موجودة.';
            }
        }

        if (!$errors) {
            $params = [
                ':method_type' => $methodType,
                ':display_name' => $displayName,
                ':account_name' => $accountName !== '' ? $accountName : null,
                ':account_number' => $accountNumber,
                ':instructions' => $instructions !== '' ? $instructions : null,
                ':is_active' => $isActive,
                ':sort_order' => $sortOrder,
            ];

            if ($paymentId > 0) {
                $params[':id'] = $paymentId;

                $stmt = db()->prepare(
                    'UPDATE payment_methods
                     SET method_type = :method_type,
                         display_name = :display_name,
                         account_name = :account_name,
                         account_number = :account_number,
                         instructions = :instructions,
                         is_active = :is_active,
                         sort_order = :sort_order
                     WHERE id = :id'
                );

                $stmt->execute($params);
                flash('success', 'تم تحديث طريقة الدفع بنجاح.');
            } else {
                $stmt = db()->prepare(
                    'INSERT INTO payment_methods
                    (
                        method_type,
                        display_name,
                        account_name,
                        account_number,
                        instructions,
                        is_active,
                        sort_order
                    )
                    VALUES
                    (
                        :method_type,
                        :display_name,
                        :account_name,
                        :account_number,
                        :instructions,
                        :is_active,
                        :sort_order
                    )'
                );

                $stmt->execute($params);
                flash('success', 'تمت إضافة طريقة الدفع بنجاح.');
            }

            redirect($self);
        }
    }

    /* تفعيل أو تعطيل */
    if ($op === 'toggle') {
        $paymentId = (int)($_POST['payment_id'] ?? 0);

        if ($paymentId > 0) {
            $stmt = db()->prepare(
                'UPDATE payment_methods
                 SET is_active = IF(is_active = 1, 0, 1)
                 WHERE id = :id'
            );
            $stmt->execute([':id' => $paymentId]);

            flash('success', 'تم تحديث حالة طريقة الدفع.');
        }

        redirect($self);
    }

    /* حذف طريقة دفع */
    if ($op === 'delete') {
        $paymentId = (int)($_POST['payment_id'] ?? 0);

        if ($paymentId > 0) {
            try {
                $stmt = db()->prepare(
                    'DELETE FROM payment_methods WHERE id = :id'
                );
                $stmt->execute([':id' => $paymentId]);

                flash(
                    'success',
                    $stmt->rowCount() > 0
                        ? 'تم حذف طريقة الدفع.'
                        : 'طريقة الدفع غير موجودة.'
                );
            } catch (PDOException $e) {
                flash(
                    'error',
                    'لا يمكن حذف طريقة الدفع لارتباطها بسجلات سابقة. يمكنك تعطيلها بدلًا من ذلك.'
                );
            }
        }

        redirect($self);
    }
}

/* ---------- تحميل البيانات ---------- */

$editId = (int)($_GET['edit'] ?? 0);
$editMethod = null;

if ($editId > 0) {
    $stmt = db()->prepare(
        'SELECT * FROM payment_methods WHERE id = :id LIMIT 1'
    );
    $stmt->execute([':id' => $editId]);
    $editMethod = $stmt->fetch() ?: null;

    if (!$editMethod) {
        flash('error', 'طريقة الدفع المطلوبة غير موجودة.');
        redirect($self);
    }
}

$paymentMethods = db()->query(
    'SELECT *
     FROM payment_methods
     ORDER BY sort_order ASC, id ASC'
)->fetchAll();

$adminTitle = 'إعدادات الدفع';
$adminActive = 'payment-settings';

require __DIR__ . '/../includes/admin-header.php';
?>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>
            <?= $editMethod ? 'تعديل طريقة الدفع' : 'إضافة طريقة دفع جديدة' ?>
        </h2>

        <?php if ($editMethod): ?>
            <a class="adm-btn adm-btn-light" href="<?= e($self) ?>">
                إلغاء التعديل
            </a>
        <?php endif; ?>
    </div>

    <?php foreach ($errors as $error): ?>
        <div class="adm-alert adm-alert-error">
            <?= e($error) ?>
        </div>
    <?php endforeach; ?>

    <form class="adm-form" method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?>

        <input type="hidden" name="op" value="save">
        <input
            type="hidden"
            name="payment_id"
            value="<?= (int)($editMethod['id'] ?? 0) ?>"
        >

        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="method_type">نوع الدفع *</label>
                <select id="method_type" name="method_type" required>
                    <option value="bank_transfer"
                        <?= ($editMethod['method_type'] ?? '') === 'bank_transfer' ? 'selected' : '' ?>>
                        تحويل بنكي
                    </option>
                    <option value="ewallet"
                        <?= ($editMethod['method_type'] ?? '') === 'ewallet' ? 'selected' : '' ?>>
                        محفظة إلكترونية
                    </option>
                </select>
            </div>

            <div class="adm-field">
                <label for="display_name">اسم طريقة الدفع *</label>
                <input
                    id="display_name"
                    name="display_name"
                    type="text"
                    maxlength="120"
                    value="<?= e($editMethod['display_name'] ?? '') ?>"
                    placeholder="مثال: تحويل بنكي - البنك الأهلي"
                    required
                >
            </div>
        </div>

        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="account_name">اسم صاحب الحساب</label>
                <input
                    id="account_name"
                    name="account_name"
                    type="text"
                    maxlength="190"
                    value="<?= e($editMethod['account_name'] ?? '') ?>"
                >
            </div>

            <div class="adm-field">
                <label for="account_number">رقم الحساب أو المحفظة *</label>
                <input
                    id="account_number"
                    name="account_number"
                    type="text"
                    maxlength="190"
                    dir="ltr"
                    value="<?= e($editMethod['account_number'] ?? '') ?>"
                    required
                >
            </div>
        </div>

        <div class="adm-field">
            <label for="instructions">تعليمات الدفع للعميل</label>
            <textarea
                id="instructions"
                name="instructions"
                rows="4"
                maxlength="3000"
            ><?= e($editMethod['instructions'] ?? '') ?></textarea>
            <small>اكتب أي تعليمات يحتاج العميل معرفتها قبل إتمام التحويل.</small>
        </div>

        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="sort_order">ترتيب الظهور</label>
                <input
                    id="sort_order"
                    name="sort_order"
                    type="number"
                    min="0"
                    step="1"
                    value="<?= (int)($editMethod['sort_order'] ?? 0) ?>"
                >
            </div>

            <div class="adm-field">
                <label class="adm-check">
                    <input
                        type="checkbox"
                        name="is_active"
                        value="1"
                        <?= !isset($editMethod) || (int)$editMethod['is_active'] === 1 ? 'checked' : '' ?>
                    >
                    تفعيل طريقة الدفع
                </label>
            </div>
        </div>

        <div class="adm-form-actions">
            <button type="submit" class="adm-btn">
                <?= $editMethod ? 'حفظ التعديلات' : 'إضافة طريقة الدفع' ?>
            </button>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>طرق الدفع المسجلة</h2>
        <span class="adm-tag adm-tag-blue">
            <?= count($paymentMethods) ?> طريقة
        </span>
    </div>

    <?php if (!$paymentMethods): ?>
        <p class="adm-muted">لا توجد طرق دفع مضافة حتى الآن.</p>
    <?php else: ?>

        <div class="adm-table-wrap">
            <table class="adm-table">
                <thead>
                    <tr>
                        <th>طريقة الدفع</th>
                        <th>النوع</th>
                        <th>بيانات الحساب</th>
                        <th>الترتيب</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($paymentMethods as $method): ?>
                        <tr>
                            <td>
                                <strong><?= e($method['display_name']) ?></strong>
                                <?php if (!empty($method['instructions'])): ?>
                                    <div class="adm-muted">
                                        <?= e(mb_strimwidth($method['instructions'], 0, 70, '...')) ?>
                                    </div>
                                <?php endif; ?>
                            </td>

                            <td>
                                <?= $method['method_type'] === 'bank_transfer'
                                    ? 'تحويل بنكي'
                                    : 'محفظة إلكترونية' ?>
                            </td>

                            <td>
                                <div><?= e($method['account_name'] ?? '') ?></div>
                                <div dir="ltr"><?= e($method['account_number']) ?></div>
                            </td>

                            <td><?= (int)$method['sort_order'] ?></td>

                            <td>
                                <?php if ((int)$method['is_active'] === 1): ?>
                                    <span class="adm-tag adm-tag-green">مفعّلة</span>
                                <?php else: ?>
                                    <span class="adm-tag adm-tag-gray">معطّلة</span>
                                <?php endif; ?>
                            </td>

                            <td>
                                <div class="adm-actions">
                                    <a
                                        class="adm-btn adm-btn-sm adm-btn-light"
                                        href="<?= e($self) ?>?edit=<?= (int)$method['id'] ?>"
                                    >
                                        تعديل
                                    </a>

                                    <form method="post" action="<?= e($self) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="op" value="toggle">
                                        <input
                                            type="hidden"
                                            name="payment_id"
                                            value="<?= (int)$method['id'] ?>"
                                        >
                                        <button
                                            type="submit"
                                            class="adm-btn adm-btn-sm adm-btn-light"
                                        >
                                            <?= (int)$method['is_active'] === 1 ? 'تعطيل' : 'تفعيل' ?>
                                        </button>
                                    </form>

                                    <form
                                        method="post"
                                        action="<?= e($self) ?>"
                                        onsubmit="return confirm('هل أنت متأكد من حذف طريقة الدفع؟');"
                                    >
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="op" value="delete">
                                        <input
                                            type="hidden"
                                            name="payment_id"
                                            value="<?= (int)$method['id'] ?>"
                                        >
                                        <button
                                            type="submit"
                                            class="adm-btn adm-btn-sm adm-btn-danger"
                                        >
                                            حذف
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
