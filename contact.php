<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$pageTitle = 'اتصل بنا';
$navActive = 'contact';
$metaDesc  = 'تواصل مع ' . setting('store_name') . ' عبر الهاتف أو واتساب.';
$addr      = setting('address');

require __DIR__ . '/includes/header.php';
?>
<main class="container section">
    <nav class="breadcrumb" aria-label="مسار التنقل">
        <a href="<?= e(url('index.php')) ?>">الرئيسية</a><span>›</span><span>اتصل بنا</span>
    </nav>

    <div class="section-head">
        <h1 class="section-title">اتصل بنا</h1>
    </div>

    <div class="contact-layout">
        <div class="contact-cards contact-cards-col">
            <a class="contact-card" href="<?= e(tel_link()) ?>">
                <span class="cc-icon">📞</span>
                <strong>اتصال هاتفي</strong>
                <span dir="ltr"><?= e(setting('phone')) ?></span>
            </a>
            <a class="contact-card" target="_blank" rel="noopener" href="<?= e(wa_link('مرحباً، أريد الاستفسار')) ?>">
                <span class="cc-icon">💬</span>
                <strong>واتساب</strong>
                <span dir="ltr"><?= e(setting('whatsapp')) ?></span>
            </a>
            <?php if ($addr !== ''): ?>
                <div class="contact-card">
                    <span class="cc-icon">📍</span>
                    <strong>عنوان المحل</strong>
                    <span><?= e($addr) ?></span>
                </div>
            <?php endif; ?>
        </div>

        <div class="page-card">
            <h2>أرسل لنا رسالة عبر واتساب</h2>
            <p>اكتب استفسارك وسيُفتح واتساب برسالة جاهزة للإرسال.</p>
            <form id="contact-form" novalidate>
                <div class="form-field">
                    <label for="ct-name">الاسم <span class="req">*</span></label>
                    <input id="ct-name" name="name" type="text" maxlength="80" required>
                    <small class="field-error" data-error-for="name"></small>
                </div>
                <div class="form-field">
                    <label for="ct-msg">رسالتك <span class="req">*</span></label>
                    <textarea id="ct-msg" name="message" rows="5" maxlength="800" required placeholder="مثال: أبحث عن مضخة تصريف لغسالة LG موديل..."></textarea>
                    <small class="field-error" data-error-for="message"></small>
                </div>
                <button type="submit" class="btn btn-wa btn-lg">💬 إرسال عبر واتساب</button>
            </form>
        </div>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
