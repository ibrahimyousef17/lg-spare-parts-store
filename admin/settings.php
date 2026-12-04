<?php
declare(strict_types=1);
require __DIR__ . '/../includes/functions.php';
$admin = require_admin();
header('X-Robots-Tag: noindex, nofollow');

$self   = url('admin/settings.php');
$errors = [];
$values = settings();

if (is_post()) {
    csrf_check();
    $op = (string)($_POST['op'] ?? '');

    /* ---------- إعدادات المتجر ---------- */
    if ($op === 'store') {
        $values = [
            'store_name'  => clean_text($_POST['store_name'] ?? '', 120),
            'phone'       => clean_text(to_latin_digits((string)($_POST['phone'] ?? '')), 30),
            'whatsapp'    => clean_text(to_latin_digits((string)($_POST['whatsapp'] ?? '')), 30),
            'address'     => clean_text($_POST['address'] ?? '', 255),
            'description' => mb_substr(trim((string)($_POST['description'] ?? '')), 0, 1000),
        ];

        if (mb_strlen($values['store_name']) < 2) {
            $errors['store_name'] = 'اكتب اسم المتجر.';
        }
        $phoneDigits = preg_replace('/\D+/', '', $values['phone']) ?? '';
        if ($values['phone'] === '' || !preg_match('/^[0-9+\s\-()]+$/', $values['phone']) || strlen($phoneDigits) < 8 || strlen($phoneDigits) > 15) {
            $errors['phone'] = 'اكتب رقم هاتف صحيحًا.';
        }
        $waDigits = wa_number($values['whatsapp']);
        if ($values['whatsapp'] === '' || !preg_match('/^[0-9+\s\-()]+$/', $values['whatsapp']) || strlen($waDigits) < 10 || strlen($waDigits) > 15) {
            $errors['whatsapp'] = 'اكتب رقم واتساب صحيحًا (مثال: 01025509311).';
        }

        if (!$errors) {
            $st = db()->prepare(
                'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            foreach ($values as $k => $v) {
                $st->execute([':k' => $k, ':v' => $v]);
            }
            flash('success', 'تم حفظ إعدادات المتجر.');
            redirect($self);
        }
    }

    
    /* ---------- بريد استقبال إشعارات الطلبات ---------- */
    if ($op === 'notification_email') {
        $notificationEmail = trim((string)($_POST['order_notification_email'] ?? ''));

        if (
            $notificationEmail !== '' &&
            (
                mb_strlen($notificationEmail) > 190 ||
                !filter_var($notificationEmail, FILTER_VALIDATE_EMAIL)
            )
        ) {
            $errors['order_notification_email'] = 'اكتب بريدًا إلكترونيًا صحيحًا.';
        }

        if (!$errors) {
            $st = db()->prepare(
                'INSERT INTO settings (setting_key, setting_value)
                 VALUES (:k, :v)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );

            $st->execute([
                ':k' => 'order_notification_email',
                ':v' => $notificationEmail,
            ]);

            flash('success', 'تم حفظ بريد استقبال إشعارات الطلبات.');
            redirect($self);
        }
    }

    /* ---------- إعدادات الإرجاع والاسترداد ---------- */
    if ($op === 'returns') {
        $enabled = isset($_POST['returns_enabled']) ? '1' : '0';
        $days = (int)($_POST['return_period_days'] ?? 14);
        $policyText = trim(mb_substr((string)($_POST['return_policy_text'] ?? ''), 0, 2000));
        if ($days < 1 || $days > 90) {
            $errors['return_period_days'] = 'مدة الإرجاع يجب أن تكون بين يوم و90 يومًا.';
        }
        if (!$errors) {
            $st = db()->prepare(
                'INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
                 ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
            );
            $st->execute([':k' => 'returns_enabled', ':v' => $enabled]);
            $st->execute([':k' => 'return_period_days', ':v' => (string)$days]);
            $st->execute([':k' => 'return_policy_text', ':v' => $policyText]);
            flash('success', 'تم حفظ إعدادات الإرجاع والاسترداد.');
            redirect($self);
        }
    }

    /* ---------- تغيير كلمة المرور ---------- */
    if ($op === 'password') {
        $current = (string)($_POST['current_password'] ?? '');
        $new     = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $st = db()->prepare('SELECT password_hash FROM admins WHERE id = :id');
        $st->execute([':id' => (int)$admin['id']]);
        $hash = (string)$st->fetchColumn();

        if (!password_verify($current, $hash)) {
            $errors['current_password'] = 'كلمة المرور الحالية غير صحيحة.';
        }
        if (mb_strlen($new) < 8) {
            $errors['new_password'] = 'كلمة المرور الجديدة يجب ألا تقل عن 8 أحرف.';
        } elseif (!hash_equals($new, $confirm)) {
            $errors['confirm_password'] = 'تأكيد كلمة المرور غير مطابق.';
        }

        if (!$errors) {
            $up = db()->prepare('UPDATE admins SET password_hash = :h WHERE id = :id');
            $up->execute([':h' => password_hash($new, PASSWORD_DEFAULT), ':id' => (int)$admin['id']]);
            session_regenerate_id(true);
            flash('success', 'تم تغيير كلمة المرور بنجاح.');
            redirect($self);
        }
    }
    
}

$adminTitle  = 'إعدادات المتجر';
$adminActive = 'settings';
require __DIR__ . '/../includes/admin-header.php';
?>
<div class="adm-card">
    <div class="adm-card-head"><h2>بيانات المتجر</h2></div>
    <form class="adm-form" method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="store">

        <div class="adm-field">
            <label for="store_name">اسم المتجر *</label>
            <input id="store_name" name="store_name" type="text" maxlength="120" value="<?= e((string)$values['store_name']) ?>" required>
            <?php if (isset($errors['store_name'])): ?><span class="adm-err"><?= e($errors['store_name']) ?></span><?php endif; ?>
        </div>

        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="phone">رقم الهاتف *</label>
                <input id="phone" name="phone" type="tel" dir="ltr" maxlength="30" value="<?= e((string)$values['phone']) ?>" required>
                <?php if (isset($errors['phone'])): ?><span class="adm-err"><?= e($errors['phone']) ?></span><?php endif; ?>
            </div>
            <div class="adm-field">
                <label for="whatsapp">رقم واتساب (لاستقبال الطلبات) *</label>
                <input id="whatsapp" name="whatsapp" type="tel" dir="ltr" maxlength="30" value="<?= e((string)$values['whatsapp']) ?>" required>
                <?php if (isset($errors['whatsapp'])): ?><span class="adm-err"><?= e($errors['whatsapp']) ?></span><?php endif; ?>
                <small>اكتبه بالصيغة المحلية (01xxxxxxxxx) وسيتحول تلقائيًا للصيغة الدولية (20...).</small>
            </div>
        </div>

        <div class="adm-field">
            <label for="address">عنوان المحل</label>
            <input id="address" name="address" type="text" maxlength="255" value="<?= e((string)$values['address']) ?>">
        </div>

        <div class="adm-field">
            <label for="description">وصف المتجر</label>
            <textarea id="description" name="description" rows="4" maxlength="1000"><?= e((string)$values['description']) ?></textarea>
        </div>

        <div class="adm-form-actions">
            <button type="submit" class="adm-btn">حفظ الإعدادات</button>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-card-head">
        <h2>بريد استقبال إشعارات الطلبات</h2>
    </div>

    <p class="adm-muted">
        سيتم إرسال رسالة تلقائية إلى هذا البريد عند تسجيل طلب جديد من أحد العملاء.
        اترك الحقل فارغًا لإيقاف إشعارات الطلبات.
    </p>

    <form class="adm-form" method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?>

        <input type="hidden" name="op" value="notification_email">

        <div class="adm-field">
            <label for="order_notification_email">
                البريد الإلكتروني لاستقبال الإشعارات
            </label>

            <input
                id="order_notification_email"
                name="order_notification_email"
                type="email"
                dir="ltr"
                maxlength="190"
                value="<?= e((string)setting('order_notification_email', '')) ?>"
                placeholder="admin@example.com"
                autocomplete="email"
            >

            <?php if (isset($errors['order_notification_email'])): ?>
                <span class="adm-err">
                    <?= e($errors['order_notification_email']) ?>
                </span>
            <?php endif; ?>

            <small>
                هذا البريد مخصص لاستقبال الإشعارات، ولا يشترط أن يكون نفس بريد إرسال الرسائل.
            </small>
        </div>

        <div class="adm-form-actions">
            <button type="submit" class="adm-btn">
                حفظ بريد الإشعارات
            </button>
        </div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-card-head"><h2>سياسة الإرجاع والاسترداد</h2></div>
    <p class="adm-muted">يمكن للعميل تقديم طلب الإرجاع بعد تسجيل استلام الطلب، بشرط اعتماد الدفع وداخل المدة المحددة.</p>
    <form class="adm-form" method="post" action="<?= e($self) ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="returns">
        <div class="adm-field">
            <label><input type="checkbox" name="returns_enabled" value="1" <?= setting('returns_enabled', '1') === '1' ? 'checked' : '' ?>> تفعيل طلبات الإرجاع</label>
        </div>
        <div class="adm-field">
            <label for="return_period_days">مدة الإرجاع من تاريخ الاستلام (بالأيام)</label>
            <input id="return_period_days" name="return_period_days" type="number" min="1" max="90" value="<?= e(setting('return_period_days', '14')) ?>" required>
            <?php if (isset($errors['return_period_days'])): ?><span class="adm-err"><?= e($errors['return_period_days']) ?></span><?php endif; ?>
            <small>القيمة الافتراضية 14 يومًا. يسمح النظام بالإرجاع الجزئي تلقائيًا.</small>
        </div>
        <div class="adm-field">
            <label for="return_policy_text">شروط وتعليمات الإرجاع الإضافية</label>
            <textarea id="return_policy_text" name="return_policy_text" rows="4" maxlength="2000"><?= e(setting('return_policy_text', '')) ?></textarea>
            <small>ستظهر هذه التعليمات للعميل بجوار نموذج طلب الإرجاع.</small>
        </div>
        <div class="adm-form-actions"><button type="submit" class="adm-btn">حفظ سياسة الإرجاع</button></div>
    </form>
</div>

<div class="adm-card">
    <div class="adm-card-head"><h2>تغيير كلمة المرور</h2></div>
    <p class="adm-muted">المستخدم الحالي: <strong><?= e($admin['username']) ?></strong></p>
    <form class="adm-form" method="post" action="<?= e($self) ?>" autocomplete="off">
        <?= csrf_field() ?>
        <input type="hidden" name="op" value="password">

        <div class="adm-field">
            <label for="current_password">كلمة المرور الحالية</label>
            <input id="current_password" name="current_password" type="password" autocomplete="current-password" required>
            <?php if (isset($errors['current_password'])): ?><span class="adm-err"><?= e($errors['current_password']) ?></span><?php endif; ?>
        </div>
        <div class="adm-grid-2">
            <div class="adm-field">
                <label for="new_password">كلمة المرور الجديدة</label>
                <input id="new_password" name="new_password" type="password" autocomplete="new-password" minlength="8" required>
                <?php if (isset($errors['new_password'])): ?><span class="adm-err"><?= e($errors['new_password']) ?></span><?php endif; ?>
                <small>8 أحرف على الأقل.</small>
            </div>
            <div class="adm-field">
                <label for="confirm_password">تأكيد كلمة المرور الجديدة</label>
                <input id="confirm_password" name="confirm_password" type="password" autocomplete="new-password" minlength="8" required>
                <?php if (isset($errors['confirm_password'])): ?><span class="adm-err"><?= e($errors['confirm_password']) ?></span><?php endif; ?>
            </div>
        </div>
        <div class="adm-form-actions">
            <button type="submit" class="adm-btn">تغيير كلمة المرور</button>
        </div>
    </form>
</div>
<?php require __DIR__ . '/../includes/admin-footer.php'; ?>
