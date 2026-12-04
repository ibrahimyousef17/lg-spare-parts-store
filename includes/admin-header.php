<?php
defined('SENIOR_APP') || exit;

$adminTitle  = $adminTitle ?? 'لوحة التحكم';
$adminActive = $adminActive ?? '';
$adminUser   = current_admin();
$navItems = [
    'dashboard'  => ['لوحة التحكم', 'admin/dashboard.php', '📊'],
    'categories' => ['الأقسام', 'admin/categories.php', '🗂️'],
    'products'   => ['المنتجات', 'admin/products.php', '📦'],
    'orders' => ['الطلبات', 'admin/orders.php', '🧾'],
    'returns' => ['الإرجاع والاسترداد', 'admin/returns.php', '↩️'],
    'payment-settings' => ['إعدادات الدفع', 'admin/payment-settings.php', '💳'],
    'settings'   => ['الإعدادات', 'admin/settings.php', '⚙️'],
];
?>
<!doctype html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title><?= e($adminTitle) ?> | لوحة تحكم سنيور</title>
    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/logo.svg')) ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body>
<header class="adm-top">
    <div class="adm-wrap adm-top-inner">
        <a class="adm-brand" href="<?= e(url('admin/dashboard.php')) ?>">
            <img src="<?= e(asset('images/logo.svg')) ?>" alt="" width="34" height="34">
            <span>لوحة تحكم سنيور</span>
        </a>
        <nav class="adm-nav" aria-label="قائمة الإدارة">
            <?php foreach ($navItems as $key => [$label, $path, $icon]): ?>
                <a class="<?= $adminActive === $key ? 'active' : '' ?>" href="<?= e(url($path)) ?>"><?= $icon ?> <?= e($label) ?></a>
            <?php endforeach; ?>
            <a href="<?= e(url('index.php')) ?>" target="_blank" rel="noopener">🌐 عرض المتجر</a>
        </nav>
        <form class="adm-logout" action="<?= e(url('admin/logout.php')) ?>" method="post">
            <?= csrf_field() ?>
            <span class="adm-user">👤 <?= e($adminUser['username'] ?? '') ?></span>
            <button type="submit" class="adm-btn adm-btn-sm adm-btn-ghost">خروج</button>
        </form>
    </div>
</header>

<main class="adm-wrap adm-main">
    <h1 class="adm-title"><?= e($adminTitle) ?></h1>
    <?php foreach (flashes() as [$ftype, $fmsg]): ?>
        <div class="adm-alert adm-alert-<?= e($ftype) ?>"><?= e($fmsg) ?></div>
    <?php endforeach; ?>
