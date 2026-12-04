<?php
declare(strict_types=1);
require __DIR__ . '/includes/functions.php';

$navActive = 'products';
$isOffers  = (($_GET['offers'] ?? '') === '1');
$pageTitle = $isOffers ? 'العروض والخصومات' : 'كل المنتجات';
$metaDesc  = 'تصفّح قطع غيار ومستلزمات أجهزة LG في ' . setting('store_name') . '.';

$listBase    = 'products.php';
$listFixed   = [];
$listCatId   = null;
$listHeading = $isOffers ? '🔥 العروض والخصومات' : 'كل المنتجات';

require __DIR__ . '/includes/header.php';
echo '<main>';
require __DIR__ . '/includes/listing.php';
echo '</main>';
require __DIR__ . '/includes/footer.php';
