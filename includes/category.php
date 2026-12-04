<?php if (!empty($cats)): ?>
<section class="infinity-news" dir="rtl">

<style>
.infinity-news {
    --infinity-purple: #966cff;
    --infinity-blue: #42d5ff;
    position: relative;
    overflow: hidden;
    padding: 35px 0 40px;
    margin: 35px auto;
    background:
        radial-gradient(ellipse at 10% 50%, #7551df18, transparent 40%),
        radial-gradient(ellipse at 90% 50%, #25caff15, transparent 40%),
        #0b0d19;
    border-top: 1px solid #ffffff12;
    border-bottom: 1px solid #ffffff12;
    color: #fff;
    font-family: inherit;
}

.infinity-news * {
    box-sizing: border-box;
}

.infinity-news-head {
    max-width: 1400px;
    margin: 0 auto 25px;
    padding: 0 5%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 15px;
}

.infinity-news-title {
    display: flex;
    align-items: center;
    gap: 13px;
}

.infinity-news-icon {
    width: 48px;
    height: 48px;
    display: grid;
    place-items: center;
    border-radius: 15px;
    font-size: 23px;
    background: linear-gradient(135deg,#986cff,#37caff);
    box-shadow: 0 5px 25px #7955e955;
}

.infinity-news-title h2 {
    margin: 0 0 5px;
    font-size: 19px;
    font-weight: 900;
    color: #fff;
}

.infinity-news-title p {
    margin: 0;
    font-size: 11px;
    color: #9da3bb;
}

.infinity-live {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 9px 15px;
    border-radius: 30px;
    background: #ffffff0b;
    border: 1px solid #ffffff15;
    font-size: 11px;
    color: #c8c9d9;
}

.infinity-live i {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #55e6a5;
    box-shadow: 0 0 12px #55e6a5;
    animation: infinityPulse 1.5s infinite;
}

@keyframes infinityPulse {
    50% {
        opacity: .35;
        transform: scale(.65);
    }
}

.infinity-marquee {
    position: relative;
    overflow: hidden;
    width: 100%;
    padding: 12px 0 22px;
    -webkit-mask-image: linear-gradient(
        90deg,
        transparent,
        #000 8%,
        #000 92%,
        transparent
    );
    mask-image: linear-gradient(
        90deg,
        transparent,
        #000 8%,
        #000 92%,
        transparent
    );
}

.infinity-track {
    display: flex;
    width: max-content;
    direction: ltr;
    animation: infinityScroll 35s linear infinite;
}

.infinity-marquee:hover .infinity-track {
    animation-play-state: paused;
}

@keyframes infinityScroll {
    from {
        transform: translateX(0);
    }
    to {
        transform: translateX(-50%);
    }
}

.infinity-group {
    display: flex;
    align-items: center;
    gap: 16px;
    padding-left: 16px;
    flex-shrink: 0;
}

.infinity-category {
    direction: rtl;
    position: relative;
    min-width: 190px;
    min-height: 95px;
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 17px 19px;
    overflow: hidden;
    border-radius: 19px;
    text-decoration: none !important;
    color: #fff !important;
    background: linear-gradient(
        135deg,
        #ffffff12,
        #ffffff05
    );
    border: 1px solid #ffffff1c;
    box-shadow: 0 10px 30px #0002;
    transition: .4s ease;
}

.infinity-category::before {
    content: "";
    position: absolute;
    inset: 0;
    opacity: 0;
    background: linear-gradient(
        120deg,
        #956cff30,
        #37d2ff20
    );
    transition: .4s;
}

.infinity-category:hover {
    transform: translateY(-7px) scale(1.025);
    border-color: #a58aff90;
    box-shadow: 0 15px 35px #855aff30;
}

.infinity-category:hover::before {
    opacity: 1;
}

.infinity-category-icon {
    position: relative;
    z-index: 1;
    flex-shrink: 0;
    width: 52px;
    height: 52px;
    display: grid;
    place-items: center;
    border-radius: 16px;
    font-size: 25px;
    background: linear-gradient(135deg,#9268f0,#37bce9);
    box-shadow: 0 5px 20px #7955e944;
}

.infinity-category-info {
    position: relative;
    z-index: 1;
    min-width: 0;
}

.infinity-category-info strong {
    display: block;
    font-size: 13px;
    font-weight: 900;
    margin-bottom: 7px;
    white-space: nowrap;
}

.infinity-category-info small {
    display: block;
    font-size: 10px;
    color: #aeb3c9;
}

.infinity-category-arrow {
    position: relative;
    z-index: 1;
    margin-right: auto;
    color: #a997ff;
    font-size: 20px;
    transition: .3s;
}

.infinity-category:hover .infinity-category-arrow {
    transform: translateX(-5px);
    color: #fff;
}

.infinity-news-bottom {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    margin-top: 12px;
    color: #858ba3;
    font-size: 10px;
}

.infinity-news-bottom span {
    color: #b49aff;
}

@media(max-width:600px) {
    .infinity-news {
        margin: 22px 0;
        padding: 25px 0;
    }

    .infinity-news-head {
        padding: 0 17px;
        margin-bottom: 17px;
    }

    .infinity-news-icon {
        width: 41px;
        height: 41px;
        font-size: 19px;
        border-radius: 12px;
    }

    .infinity-news-title h2 {
        font-size: 15px;
    }

    .infinity-news-title p {
        font-size: 9px;
    }

    .infinity-live {
        padding: 7px 10px;
        font-size: 9px;
    }

    .infinity-category {
        min-width: 165px;
        min-height: 82px;
        padding: 13px;
        gap: 10px;
        border-radius: 15px;
    }

    .infinity-category-icon {
        width: 43px;
        height: 43px;
        font-size: 21px;
        border-radius: 13px;
    }

    .infinity-category-info strong {
        font-size: 11px;
    }

    .infinity-category-info small {
        font-size: 9px;
    }

    .infinity-group {
        gap: 11px;
        padding-left: 11px;
    }

    .infinity-track {
        animation-duration: 28s;
    }

    .infinity-news-bottom {
        font-size: 9px;
    }
}

@media(prefers-reduced-motion:reduce) {
    .infinity-track,
    .infinity-live i {
        animation: none !important;
    }

    .infinity-marquee {
        overflow-x: auto;
        mask-image: none;
    }
}
</style>

<div class="infinity-news-head">
    <div class="infinity-news-title">
        <div class="infinity-news-icon">∞</div>
        <div>
            <h2>اكتشف عالم إنفنتي فري</h2>
            <p>كل الأقسام اللي بتحبها في مكان واحد</p>
        </div>
    </div>

    <div class="infinity-live">
        <i></i>
        تصفح الأقسام
    </div>
</div>

<div class="infinity-marquee">
    <div class="infinity-track">

        <?php for ($copy = 0; $copy < 2; $copy++): ?>
        <div class="infinity-group">

            <?php foreach ($cats as $c): ?>
            <a class="infinity-category"
               href="<?= e(url('category.php?id=' . (int)$c['id'])) ?>">

                <span class="infinity-category-icon">
                    <?= e($c['icon'] ?? '🛍️') ?>
                </span>

                <span class="infinity-category-info">
                    <strong><?= e($c['name']) ?></strong>
                    <small>
                        <?= (int)($counts[(int)$c['id']] ?? 0) ?>
                        منتج متاح
                    </small>
                </span>

                <span class="infinity-category-arrow">←</span>

            </a>
            <?php endforeach; ?>

        </div>
        <?php endfor; ?>

    </div>
</div>

<div class="infinity-news-bottom">
    <span>✦</span>
    اختار قسمك واكتشف منتجات أكتر
    <span>✦</span>
</div>

</section>
<?php endif; ?>