<?php
defined('SENIOR_APP') || exit;

$storeName = setting('store_name', 'INFINITY FREE');
$fullTitle = (!empty($pageTitle) ? $pageTitle . ' | ' : '') . $storeName;
$metaDesc  = !empty($metaDesc) ? $metaDesc : setting('description');
$navActive = $navActive ?? '';
$headerCustomer = current_customer();

$customerLoggedIn = (
    $headerCustomer !== null &&
    !empty($headerCustomer['email_verified_at'])
);

$customerPendingVerification = (
    $headerCustomer !== null &&
    empty($headerCustomer['email_verified_at'])
);
$cats      = active_categories();

$navCats = array_slice($cats, 0, 5);

$selectedCat = isset($_GET['cat']) ? (int)$_GET['cat'] : 0;
$searchValue = isset($_GET['q']) ? (string)$_GET['q'] : '';
$addr = setting('address');
?>

<!doctype html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e($fullTitle) ?></title>
    <meta name="description" content="<?= e(mb_substr($metaDesc, 0, 160)) ?>">
    <meta name="theme-color" content="#090b16">
    <meta property="og:title" content="<?= e($fullTitle) ?>">
    <meta property="og:description" content="<?= e(mb_substr($metaDesc, 0, 160)) ?>">
    <meta property="og:type" content="website">
    <meta property="og:locale" content="ar_AR">

    <link rel="icon" type="image/svg+xml" href="<?= e(asset('images/logo.svg')) ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800;900&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= e(asset('css/style.css')) ?>">

    <style>
        :root {
            --if-bg: #090b16;
            --if-surface: #111426;
            --if-purple: #986cff;
            --if-cyan: #48d8ff;
            --if-text: #fff;
            --if-muted: #a5abc2;
            --if-border: rgba(255, 255, 255, .09)
        }

        * {
            box-sizing: border-box
        }

        body {
            font-family: 'Cairo', sans-serif
        }

        .if-topbar {
            position: relative;
            z-index: 1002;
            background: #080a13;
            border-bottom: 1px solid rgba(255, 255, 255, .07);
            color: var(--if-muted);
            font-size: 11px
        }

        .if-topbar-inner {
            max-width: 1450px;
            margin: auto;
            padding: 9px 25px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 15px
        }

        .if-top-info,
        .if-top-contact {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 22px
        }

        .if-topbar a {
            color: #c8cce0;
            text-decoration: none;
            transition: .3s
        }

        .if-topbar a:hover {
            color: var(--if-cyan)
        }

        .if-top-item {
            display: inline-flex;
            align-items: center;
            gap: 7px
        }

        .if-top-dot {
            width: 7px;
            height: 7px;
            background: #53e5a8;
            border-radius: 50%;
            box-shadow: 0 0 12px #53e5a8;
            animation: ifPulse 1.8s infinite
        }

        @keyframes ifPulse {
            50% {
                opacity: .35;
                transform: scale(.7)
            }
        }

        .if-header {
            position: sticky;
            top: 0;
            z-index: 1000;
            background: rgba(10, 12, 25, .92);
            backdrop-filter: blur(22px);
            -webkit-backdrop-filter: blur(22px);
            border-bottom: 1px solid var(--if-border);
            transition: .3s ease
        }

        .if-header.if-scrolled {
            background: rgba(8, 10, 20, .97);
            box-shadow: 0 12px 40px rgba(0, 0, 0, .28)
        }

        .if-header-main {
            max-width: 1450px;
            min-height: 91px;
            margin: auto;
            padding: 13px 25px;
            display: grid;
            grid-template-columns: auto minmax(200px, 1fr) auto;
            align-items: center;
            gap: 30px
        }

        .if-brand {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            text-decoration: none !important;
            color: #fff !important;
            min-width: 220px
        }

        .if-brand-logo {
            position: relative;
            width: 53px;
            height: 53px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            border-radius: 17px;
            background: radial-gradient(circle at 50% 45%, rgba(72, 216, 255, .16), rgba(152, 108, 255, .13) 58%, rgba(10, 12, 25, .5));
            border: 1px solid rgba(160, 139, 255, .42);
            box-shadow: 0 0 18px rgba(125, 91, 255, .24), inset 0 0 15px rgba(72, 216, 255, .08);
            overflow: hidden;
            transition: .35s ease;
        }

        .if-atom-svg {
            position: relative;
            z-index: 1;
            display: block;
            width: 48px;
            height: 48px;
            overflow: visible;
        }

        .if-atom-orbit {
            transform-box: view-box;
            transform-origin: 32px 32px;
            animation: ifAtomOrbit 3.8s linear infinite;
        }

        .if-atom-orbit.if-orbit-two {
            animation-duration: 4.8s;
            animation-direction: reverse;
        }

        .if-atom-orbit.if-orbit-three {
            animation-duration: 5.6s;
        }

        @keyframes ifAtomOrbit {
            from { transform: rotate(var(--orbit-tilt)); }
            to { transform: rotate(calc(var(--orbit-tilt) + 360deg)); }
        }

        .if-brand:hover .if-brand-logo {
            transform: scale(1.07);
            border-color: rgba(72, 216, 255, .75);
            box-shadow: 0 0 25px rgba(125, 91, 255, .42), 0 0 18px rgba(72, 216, 255, .2), inset 0 0 18px rgba(72, 216, 255, .12);
        }

        .if-brand-text strong {
            display: block;
            font-size: 20px;
            font-weight: 900;
            letter-spacing: .7px;
            line-height: 1.4;
            background: linear-gradient(105deg, #ffffff 8%, #bba4ff 32%, #62dfff 52%, #a98aff 72%, #ffffff 94%);
            background-size: 230% 100%;
            background-clip: text;
            -webkit-background-clip: text;
            color: transparent;
            animation: ifBrandTextFlow 4.2s ease-in-out infinite;
            filter: drop-shadow(0 0 8px rgba(139, 111, 255, .16));
        }

        @keyframes ifBrandTextFlow {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }

        .if-brand-text small {
            display: block;
            color: #9da5c1;
            font-size: 10px;
            font-weight: 600
        }

        .if-search {
            position: relative;
            height: 53px;
            max-width: 620px;
            width: 100%;
            margin: auto;
            display: flex;
            align-items: center;
            gap: 5px;
            padding: 5px;
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 15px;
            background: rgba(255, 255, 255, .045);
            transition: .3s
        }

        .if-search:focus-within {
            border-color: rgba(151, 111, 255, .8);
            background: rgba(255, 255, 255, .075);
            box-shadow: 0 0 0 4px rgba(151, 111, 255, .09), 0 8px 30px #7654df16
        }

        .if-search select {
            width: 125px;
            max-width: 30%;
            height: 100%;
            padding: 0 10px;
            border: 0;
            outline: 0;
            background: transparent;
            color: #c9cce0;
            font-family: inherit;
            font-size: 11px;
            cursor: pointer;
            border-left: 1px solid var(--if-border)
        }

        .if-search select option {
            background: #111426;
            color: #fff
        }

        .if-search input[type=search] {
            min-width: 0;
            flex: 1;
            height: 100%;
            padding: 0 12px;
            color: #fff;
            background: transparent;
            border: 0;
            outline: 0;
            font-family: inherit;
            font-size: 12px
        }

        .if-search input[type=search]::placeholder {
            color: #8289a4
        }

        .if-camera-btn {
            width: 40px;
            height: 40px;
            flex-shrink: 0;
            display: grid;
            place-items: center;
            margin: 0 3px;
            border-radius: 11px;
            cursor: pointer;
            color: #bda2ff;
            background: linear-gradient(135deg, rgba(152, 108, 255, .18), rgba(72, 216, 255, .12));
            border: 1px solid rgba(152, 108, 255, .4);
            transition: .3s ease
        }

        .if-camera-btn svg {
            width: 21px;
            height: 21px
        }

        .if-camera-btn:hover {
            color: #fff;
            background: linear-gradient(120deg, #986cff, #48bfff);
            border-color: transparent;
            box-shadow: 0 0 20px rgba(152, 108, 255, .45);
            transform: scale(1.06)
        }

        .if-camera-btn:active {
            transform: scale(.94)
        }

        .if-search button {
            height: 40px;
            min-width: 68px;
            flex-shrink: 0;
            margin: 0 2px;
            padding: 0 15px;
            border: 0;
            border-radius: 10px;
            color: #fff;
            background: linear-gradient(110deg, #9165ee, #479ff4);
            font-family: inherit;
            font-size: 12px;
            font-weight: 900;
            cursor: pointer;
            transition: .3s
        }

        .if-search button:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px #7955e955
        }

        .if-header-actions {
            display: flex;
            align-items: center;
            gap: 12px
        }

        .if-cart {
            position: relative;
            min-width: 112px;
            height: 53px;
            padding: 0 13px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            border: 1px solid rgba(255, 255, 255, .12);
            border-radius: 15px;
            background: rgba(255, 255, 255, .05);
            color: #fff !important;
            text-decoration: none !important;
            transition: .3s
        }

        .if-cart:hover {
            background: rgba(151, 111, 255, .15);
            border-color: #986cff88;
            transform: translateY(-3px)
        }

        .if-cart-icon {
            font-size: 21px
        }

        .if-cart-label {
            font-size: 11px;
            font-weight: 800
        }

        .if-cart-count {
            position: absolute;
            top: -8px;
            right: -7px;
            min-width: 20px;
            height: 20px;
            padding: 0 5px;
            display: grid;
            place-items: center;
            border: 2px solid #0b0d19;
            border-radius: 30px;
            background: linear-gradient(135deg, #a16dff, #45caff);
            color: #fff;
            font-size: 9px;
            font-weight: 900
        }

        .if-navigation {
            border-top: 1px solid rgba(255, 255, 255, .055);
            background: rgba(255, 255, 255, .018)
        }

        .if-nav-inner {
            max-width: 1450px;
            min-height: 51px;
            margin: auto;
            padding: 0 25px;
            display: flex;
            align-items: center;
            gap: 5px
        }

        .if-nav-link {
            position: relative;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 7px;
            min-height: 51px;
            padding: 0 16px;
            color: #b9bfd4 !important;
            text-decoration: none !important;
            font-size: 11px;
            font-weight: 700;
            white-space: nowrap;
            transition: .3s
        }

        .if-nav-link:after {
            content: "";
            position: absolute;
            right: 16px;
            left: 16px;
            bottom: 0;
            height: 2px;
            border-radius: 10px;
            background: linear-gradient(90deg, #986cff, #48d8ff);
            transform: scaleX(0);
            transition: .3s
        }

        .if-nav-link:hover,
        .if-nav-link.active {
            color: #fff !important
        }

        .if-nav-link:hover:after,
        .if-nav-link.active:after {
            transform: scaleX(1)
        }

        .if-nav-link.if-offers {
            color: #ffbd78 !important
        }

        .if-nav-link.if-offers:after {
            background: linear-gradient(90deg, #ff9c50, #ffdb70)
        }

        .if-menu-toggle {
            display: none;
            width: 46px;
            height: 46px;
            flex-shrink: 0;
            border: 1px solid var(--if-border);
            border-radius: 13px;
            background: rgba(255, 255, 255, .05);
            cursor: pointer
        }

        .if-menu-toggle span {
            display: block;
            width: 19px;
            height: 2px;
            margin: 5px auto;
            border-radius: 5px;
            background: #fff;
            transition: .3s
        }

        .if-menu-toggle[aria-expanded=true] span:first-child {
            transform: translateY(7px) rotate(45deg)
        }

        .if-menu-toggle[aria-expanded=true] span:nth-child(2) {
            opacity: 0
        }

        .if-menu-toggle[aria-expanded=true] span:last-child {
            transform: translateY(-7px) rotate(-45deg)
        }

        @media(max-width:1050px) {
            .if-header-main {
                gap: 15px;
                grid-template-columns: auto minmax(150px, 1fr) auto
            }

            .if-brand {
                min-width: 190px
            }

            .if-brand-text strong {
                font-size: 17px
            }

            .if-search select {
                width: 105px
            }

            .if-nav-link {
                padding: 0 11px;
                font-size: 10px
            }
        }

        @media(max-width:760px) {
            .if-topbar-inner {
                padding: 8px 15px
            }

            .if-top-addr {
                display: none
            }

            .if-header-main {
                min-height: auto;
                padding: 12px 15px;
                display: grid;
                grid-template-columns: 43px minmax(0, 1fr) auto;
                gap: 10px
            }

            .if-menu-toggle {
                display: block;
                grid-column: 1;
                grid-row: 1
            }

            .if-brand {
                grid-column: 2;
                grid-row: 1;
                min-width: 0;
                gap: 9px
            }

            .if-brand-logo {
                width: 43px;
                height: 43px;
                border-radius: 13px
            }

            .if-brand-logo img {
                width: 33px;
                height: 33px
            }

            .if-brand-text strong {
                font-size: 15px
            }

            .if-brand-text small {
                font-size: 8px
            }

            .if-header-actions {
                grid-column: 3;
                grid-row: 1;
                gap: 0
            }

            .if-cart {
                min-width: 44px;
                width: 44px;
                height: 44px;
                padding: 0;
                border-radius: 13px
            }

            .if-cart-label {
                display: none
            }

            .if-cart-icon {
                font-size: 19px
            }

            .if-search {
                grid-column: 1/-1;
                grid-row: 2;
                max-width: none;
                height: 46px;
                min-height: 46px;
                gap: 3px;
                padding: 4px;
                border-radius: 12px;
                background: #171526;
                border-color: rgba(152, 108, 255, .3)
            }

            .if-search select {
                width: 85px;
                max-width: 85px;
                height: 35px;
                padding: 0 5px;
                font-size: 10px;
                background: #242139;
                border-radius: 8px
            }

            .if-search input[type=search] {
                height: 35px;
                padding: 0 5px;
                font-size: 12px
            }

            .if-camera-btn {
                width: 35px;
                height: 35px;
                margin: 0 2px;
                border-radius: 9px
            }

            .if-camera-btn svg {
                width: 19px;
                height: 19px
            }

            .if-search button {
                height: 35px;
                min-width: 55px;
                padding: 0 10px;
                font-size: 11px
            }

            .if-navigation {
                display: none;
                border-top: 1px solid var(--if-border);
                background: #0d1020
            }

            .if-navigation.if-menu-open {
                display: block;
                animation: ifMenuIn .25s ease both
            }

            @keyframes ifMenuIn {
                from {
                    opacity: 0;
                    transform: translateY(-8px)
                }

                to {
                    opacity: 1;
                    transform: translateY(0)
                }
            }

            .if-nav-inner {
                padding: 12px 15px 18px;
                display: grid;
                grid-template-columns: repeat(2, minmax(0, 1fr));
                gap: 7px
            }

            .if-nav-link {
                min-height: 44px;
                justify-content: flex-start;
                padding: 0 13px;
                border: 1px solid rgba(255, 255, 255, .07);
                border-radius: 11px;
                background: rgba(255, 255, 255, .035);
                font-size: 11px
            }

            .if-nav-link:after {
                display: none
            }

            .if-nav-link.active {
                background: rgba(151, 111, 255, .15);
                border-color: #986cff77
            }
        }

        @media(max-width:380px) {
            .if-brand-text strong {
                font-size: 13px
            }

            .if-brand-text small {
                font-size: 7px
            }

            .if-search select {
                width: 75px;
                max-width: 75px
            }

            .if-search button {
                min-width: 48px;
                padding: 0 7px;
                font-size: 10px
            }

            .if-nav-inner {
                grid-template-columns: 1fr
            }
        }

        @media(prefers-reduced-motion:reduce) {

            .if-header *,
            .if-header *:before,
            .if-header *:after,
            .if-top-dot,
            .if-atom-orbit,
            .if-brand-text strong {
                animation: none !important;
                transition: none !important
            }
        }
    </style>
</head>

<body data-wa="<?= e(wa_number(setting('whatsapp', ''))) ?>">

    <script>
        window.SENIOR = {
            waNumber: <?= json_encode(wa_number(setting('whatsapp', '')), JSON_UNESCAPED_UNICODE) ?>,
            storeName: <?= json_encode($storeName, JSON_UNESCAPED_UNICODE) ?>,
            cartUrl: <?= json_encode(url('cart.php'), JSON_UNESCAPED_UNICODE) ?>,
            productUrl: <?= json_encode(url('product.php'), JSON_UNESCAPED_UNICODE) ?>,
            cartDataUrl: <?= json_encode(url('cart-data.php'), JSON_UNESCAPED_UNICODE) ?>,
            customerLoggedIn: <?= $customerLoggedIn ? 'true' : 'false' ?>,
            loginUrl: <?= json_encode(url('login.php'), JSON_UNESCAPED_UNICODE) ?>
        };
    </script>

    <div class="if-topbar">
        <div class="if-topbar-inner">

            <div class="if-top-info">
                <span class="if-top-item">
                    <i class="if-top-dot"></i>
                    أهلاً بيك في INFINITY FREE
                </span>

                <?php if ($addr !== ''): ?>
                    <span class="if-top-item if-top-addr">
                        📍 <?= e($addr) ?>
                    </span>
                <?php endif; ?>
            </div>

            <div class="if-top-contact">
                <span class="if-top-item">
                    📞
                    <a href="<?= e(tel_link()) ?>" dir="ltr">
                        <?= e(setting('phone')) ?>
                    </a>
                </span>

                <span class="if-top-item">
                    💬
                    <a href="<?= e(wa_link()) ?>" target="_blank" rel="noopener">
                        تواصل معنا عبر واتساب
                    </a>
                </span>
            </div>

        </div>
    </div>

    <header class="if-header" id="ifHeader">

        <div class="if-header-main">

            <button
                class="if-menu-toggle"
                type="button"
                aria-label="فتح القائمة"
                aria-expanded="false"
                aria-controls="ifNavigation"
                id="ifMenuToggle">
                <span></span>
                <span></span>
                <span></span>
            </button>

            <a class="if-brand" href="<?= e(url('index.php')) ?>" aria-label="<?= e($storeName) ?>">

                <span class="if-brand-logo" aria-hidden="true">
                    <svg class="if-atom-svg" viewBox="0 0 64 64" role="presentation" focusable="false">
                        <defs>
                            <linearGradient id="ifAtomGradientA" x1="0" y1="0" x2="1" y2="1">
                                <stop offset="0" stop-color="#b99aff" />
                                <stop offset="1" stop-color="#42dcff" />
                            </linearGradient>
                            <linearGradient id="ifAtomGradientB" x1="1" y1="0" x2="0" y2="1">
                                <stop offset="0" stop-color="#55e4ff" />
                                <stop offset="1" stop-color="#9b70ff" />
                            </linearGradient>
                            <filter id="ifAtomGlow" x="-100%" y="-100%" width="300%" height="300%">
                                <feGaussianBlur stdDeviation="2.2" result="blur" />
                                <feMerge><feMergeNode in="blur" /><feMergeNode in="SourceGraphic" /></feMerge>
                            </filter>
                        </defs>
                        <g class="if-atom-orbit if-orbit-one" style="--orbit-tilt: 0deg" filter="url(#ifAtomGlow)">
                            <ellipse cx="32" cy="32" rx="25" ry="9.5" fill="none" stroke="url(#ifAtomGradientA)" stroke-width="1.65" />
                            <circle cx="57" cy="32" r="3.3" fill="#62e6ff" />
                        </g>
                        <g class="if-atom-orbit if-orbit-two" style="--orbit-tilt: 60deg" filter="url(#ifAtomGlow)">
                            <ellipse cx="32" cy="32" rx="25" ry="9.5" fill="none" stroke="url(#ifAtomGradientB)" stroke-width="1.55" />
                            <circle cx="57" cy="32" r="3.1" fill="#b99aff" />
                        </g>
                        <g class="if-atom-orbit if-orbit-three" style="--orbit-tilt: -60deg" filter="url(#ifAtomGlow)">
                            <ellipse cx="32" cy="32" rx="25" ry="9.5" fill="none" stroke="#8b83ff" stroke-opacity=".9" stroke-width="1.35" />
                            <circle cx="57" cy="32" r="2.8" fill="#55dcff" />
                        </g>
                        <circle cx="32" cy="32" r="5.2" fill="url(#ifAtomGradientA)" filter="url(#ifAtomGlow)" />
                        <circle cx="30.4" cy="30.2" r="1.45" fill="#fff" fill-opacity=".9" />
                    </svg>
                </span>

                <span class="if-brand-text">
                    <strong>INFINITY FREE</strong>
                    <small>متجرك المميز | تسوق بلا حدود</small>
                </span>

            </a>
            <form class="if-search"
                action="<?= e(url('products.php')) ?>"
                method="get"
                role="search">

                <select name="cat" aria-label="القسم">
                    <option value="0">كل الأقسام</option>
                    <?php foreach ($cats as $c): ?>
                        <option
                            value="<?= (int)$c['id'] ?>"
                            <?= $selectedCat === (int)$c['id'] ? 'selected' : '' ?>>
                            <?= e($c['name']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <input
                    type="search"
                    name="q"
                    value="<?= e($searchValue) ?>"
                    placeholder="ابحث عن أي منتج..."
                    aria-label="بحث"
                    maxlength="100">

                <label for="ifImageSearch"
                    class="if-camera-btn"
                    title="البحث بالصورة"
                    aria-label="اختيار صورة">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor"
                        stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M14 4H10L8.5 6H5a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V8a2 2 0 0 0-2-2h-3.5L14 4Z" />
                        <circle cx="12" cy="13" r="3.5" />
                    </svg>
                </label>

                <input type="file" id="ifImageSearch" accept="image/*"
                    capture="environment" hidden>

                <button type="submit">
                    <span>⌕</span>
                    بحث
                </button>
            </form>


            <div class="if-header-actions">

                <a class="if-cart" href="<?= e(url('cart.php')) ?>" aria-label="سلة التسوق">

                    <span class="if-cart-icon">🛒</span>
                    <span class="if-cart-label">سلة التسوق</span>

                    <span class="if-cart-count" data-cart-count>0</span>

                </a>

            </div>

        </div>

        <nav class="if-navigation" id="ifNavigation" aria-label="القائمة الرئيسية">

            <div class="if-nav-inner">

                <a
                    class="if-nav-link <?= $navActive === 'home' ? 'active' : '' ?>"
                    href="<?= e(url('index.php')) ?>">
                    🏠 الرئيسية
                </a>

                <a
                    class="if-nav-link <?= $navActive === 'products' ? 'active' : '' ?>"
                    href="<?= e(url('products.php')) ?>">
                    🛍️ كل المنتجات
                </a>

                <?php foreach ($navCats as $c): ?>

                    <a
                        class="if-nav-link <?= $navActive === 'cat-' . (int)$c['id'] ? 'active' : '' ?>"
                        href="<?= e(url('category.php?id=' . (int)$c['id'])) ?>">
                        <?= e($c['icon'] ?? '◈') ?>
                        <?= e($c['name']) ?>
                    </a>

                <?php endforeach; ?>

                <a
                    class="if-nav-link if-offers"
                    href="<?= e(url('products.php?offers=1')) ?>">
                    🔥 العروض
                </a>

                <a
                    class="if-nav-link <?= $navActive === 'about' ? 'active' : '' ?>"
                    href="<?= e(url('about.php')) ?>">
                    ✦ من نحن
                </a>

                <a
                    class="if-nav-link <?= $navActive === 'contact' ? 'active' : '' ?>"
                    href="<?= e(url('contact.php')) ?>">
                    ☎ اتصل بنا
                </a>

                <?php if ($customerLoggedIn): ?>

                    <a class="if-nav-link <?= $navActive === 'account' ? 'active' : '' ?>"
                        href="<?= e(url('account.php')) ?>">
                        حسابي
                    </a>

                <?php elseif ($customerPendingVerification): ?>

                    <a class="if-nav-link"
                        href="<?= e(url('verify-email.php')) ?>">
                        تأكيد البريد الإلكتروني
                    </a>

                <?php else: ?>

                    <a class="if-nav-link <?= $navActive === 'login' ? 'active' : '' ?>"
                        href="<?= e(url('login.php')) ?>">
                        تسجيل الدخول
                    </a>

                <?php endif; ?>
                <a class="if-nav-link <?= $navActive === 'favorites' ? 'active' : '' ?>"
                    href="<?= e(url('favorites.php')) ?>">
                    <i class="fa-regular fa-heart"></i>
                    المفضلة
                </a>
            </div>

        </nav>

    </header>

    <script>
        (() => {
            const header = document.getElementById('ifHeader');
            const toggle = document.getElementById('ifMenuToggle');
            const nav = document.getElementById('ifNavigation');

            if (!header || !toggle || !nav) return;

            const closeMenu = () => {
                toggle.setAttribute('aria-expanded', 'false');
                nav.classList.remove('if-menu-open');
            };

            toggle.addEventListener('click', () => {
                const opened = toggle.getAttribute('aria-expanded') === 'true';

                toggle.setAttribute('aria-expanded', String(!opened));
                nav.classList.toggle('if-menu-open', !opened);
            });

            nav.querySelectorAll('a').forEach(link => {
                link.addEventListener('click', closeMenu);
            });

            document.addEventListener('click', event => {
                if (!header.contains(event.target)) closeMenu();
            });

            let lastScroll = false;

            window.addEventListener('scroll', () => {
                const current = window.scrollY > 20;

                if (current !== lastScroll) {
                    header.classList.toggle('if-scrolled', current);
                    lastScroll = current;
                }
            }, {
                passive: true
            });

        })();
        document.addEventListener('DOMContentLoaded', function() {

            const imageInput = document.getElementById('ifImageSearch');

            if (!imageInput) return;

            imageInput.addEventListener('change', function() {

                const file = this.files?.[0];

                if (!file) return;

                if (!file.type.startsWith('image/')) {
                    alert('من فضلك اختار صورة صحيحة');
                    this.value = '';
                    return;
                }

                const cameraLabel = document.querySelector('.if-camera-btn');
                if (cameraLabel) {
                    cameraLabel.setAttribute('title', 'تم اختيار: ' + file.name);
                    cameraLabel.setAttribute('aria-label', 'تم اختيار الصورة: ' + file.name);
                }
                alert('تم اختيار الصورة بنجاح. البحث بالصورة يحتاج ربطه بخدمة أو API مخصصة.');

            });

        });
    </script>