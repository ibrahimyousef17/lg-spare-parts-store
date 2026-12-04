<?php
$cats = $cats ?? [];
$counts = $counts ?? [];
?>
<section class="if-hero" dir="rtl">
<style>
.if-hero{--a:#a78bfa;--b:#55d8ff;position:relative;isolation:isolate;overflow:hidden;margin:20px auto 45px;padding:65px 5%;min-height:590px;border-radius:30px;background:#090b16;color:#fff;font-family:inherit}
.if-hero *{box-sizing:border-box}
.if-bg{position:absolute;inset:0;z-index:-2;background:radial-gradient(ellipse at 75% 35%,#30205e 0,transparent 42%),radial-gradient(ellipse at 10% 90%,#102d4a 0,transparent 40%),#090b16}
.if-grid{position:absolute;inset:0;opacity:.13;background-image:linear-gradient(#aaa 1px,transparent 1px),linear-gradient(90deg,#aaa 1px,transparent 1px);background-size:45px 45px;mask-image:linear-gradient(90deg,transparent,#000,transparent)}
.if-light{position:absolute;width:350px;height:350px;border-radius:50%;filter:blur(90px);opacity:.3;pointer-events:none;background:#8157ff;top:-150px;right:35%;animation:ifLight 8s infinite alternate}
.if-light.two{background:#00bfff;top:auto;right:auto;bottom:-200px;left:5%;animation-delay:-4s}
@keyframes ifLight{to{transform:translate(70px,50px) scale(1.3)}}
.if-layout{position:relative;z-index:2;display:grid;grid-template-columns:1.05fr .95fr;align-items:center;gap:20px;max-width:1400px;margin:auto}
.if-content{padding:15px 0}
.if-kicker{display:inline-flex;align-items:center;gap:9px;padding:10px 17px;border:1px solid #ffffff25;border-radius:50px;background:#ffffff0c;color:#c5b4ff;font-size:12px;font-weight:800;letter-spacing:1px}
.if-kicker i{width:7px;height:7px;border-radius:50%;background:#6cf5ca;box-shadow:0 0 13px #6cf5ca}
.if-title{font-size:clamp(42px,5.5vw,75px);font-weight:1000;line-height:1.2;letter-spacing:-2px;margin:25px 0 18px;color:#fff}
.if-title span{display:block}
.if-gradient{background:linear-gradient(90deg,#a78bfa,#55d8ff,#fff);background-size:200% auto;background-clip:text;-webkit-background-clip:text;color:transparent;animation:ifText 5s linear infinite}
@keyframes ifText{to{background-position:200% center}}
.if-desc{max-width:510px;color:#b5b8cb;font-size:15px;line-height:2.1;margin-bottom:28px}
.if-actions{display:flex;flex-wrap:wrap;gap:12px}
.if-btn{display:inline-flex;align-items:center;justify-content:center;gap:12px;min-height:53px;padding:14px 23px;border-radius:13px;text-decoration:none;font-size:13px;font-weight:900;transition:.35s}
.if-btn-main{background:linear-gradient(110deg,#8c65ed,#4b9cf4);color:#fff;box-shadow:0 10px 30px #7954ed45}
.if-btn-main:hover{color:#fff;transform:translateY(-5px);box-shadow:0 15px 40px #7954ed70}
.if-btn-alt{border:1px solid #ffffff30;background:#ffffff0b;color:#fff}
.if-btn-alt:hover{background:#ffffff18;color:#fff;transform:translateY(-4px)}
.if-arrow{font-size:20px}
.if-trust{display:flex;gap:22px;flex-wrap:wrap;margin-top:32px;color:#c5c7d6;font-size:11px}
.if-trust span{display:flex;align-items:center;gap:7px}
.if-trust b{color:#7cebd0;font-size:15px}
.if-visual{position:relative;min-height:440px;display:grid;place-items:center;perspective:1000px}
.if-core{position:relative;z-index:2;width:225px;height:225px;border-radius:50%;display:grid;place-items:center;background:radial-gradient(circle at 35% 25%,#6651a7,#19172e 65%);border:1px solid #c7b4ff55;box-shadow:0 0 55px #875eff40,inset 0 0 35px #b9a1ff20;animation:ifCore 5s ease-in-out infinite}
@keyframes ifCore{50%{transform:translateY(-14px) rotate(4deg);box-shadow:0 0 90px #875eff70,inset 0 0 40px #b9a1ff30}}
.if-core-inner{text-align:center}
.if-logo{font-size:52px;font-weight:1000;line-height:1;background:linear-gradient(120deg,#fff,#a78bfa,#55d8ff);background-clip:text;-webkit-background-clip:text;color:transparent}
.if-core small{display:block;color:#d9d0ff;font-size:11px;letter-spacing:4px;margin-top:12px}
.if-ring{position:absolute;width:320px;height:320px;border:1px solid #9d8bff45;border-radius:50%;animation:ifRotate 22s linear infinite}
.if-ring:before{content:"";position:absolute;width:11px;height:11px;border-radius:50%;background:#63e4ff;box-shadow:0 0 20px #63e4ff;top:42px;left:48px}
.if-ring.r2{width:410px;height:410px;border-style:dashed;opacity:.55;animation-direction:reverse}
.if-ring.r3{width:470px;height:470px;border-color:#ffffff12;animation-duration:35s}
@keyframes ifRotate{to{transform:rotate(360deg)}}
.if-product{position:absolute;z-index:3;width:75px;height:75px;display:grid;place-items:center;border:1px solid #ffffff35;border-radius:22px;background:linear-gradient(145deg,#ffffff25,#ffffff08);backdrop-filter:blur(15px);font-size:32px;box-shadow:0 15px 40px #0005;animation:ifFloat 5s ease-in-out infinite}
@keyframes ifFloat{50%{translate:0 -18px;rotate:7deg}}
.if-p1{top:7%;right:13%}.if-p2{bottom:12%;right:8%;animation-delay:-1s}.if-p3{top:18%;left:8%;animation-delay:-2s}.if-p4{bottom:8%;left:16%;animation-delay:-3s}
.if-label{position:absolute;z-index:4;padding:10px 15px;border:1px solid #ffffff25;border-radius:12px;background:#14172ad9;backdrop-filter:blur(12px);color:#e6e5f7;font-size:11px;box-shadow:0 10px 30px #0004;animation:ifFloat 6s ease-in-out infinite}
.if-label.l1{top:14%;left:4%}.if-label.l2{bottom:16%;right:2%;animation-delay:-2s}
.if-cats{position:relative;z-index:3;max-width:1400px;margin:35px auto 0}
.if-cats-head{display:flex;align-items:center;justify-content:space-between;gap:15px;margin-bottom:14px}
.if-cats-head strong{font-size:14px;color:#fff}
.if-cats-head a{color:#bca9ff;text-decoration:none;font-size:12px}
.if-cat-list{display:flex;gap:10px;flex-wrap:wrap}
.if-cat-list a{display:inline-flex;align-items:center;gap:8px;padding:11px 15px;border:1px solid #ffffff20;border-radius:50px;background:#ffffff09;color:#e4e4f0;text-decoration:none;font-size:12px;transition:.3s}
.if-cat-list a:hover{background:#9b7aff25;border-color:#aa91ff;transform:translateY(-4px);color:#fff}
.if-cat-list em{font-style:normal;color:#a99aff;font-size:15px}
.if-hero .if-reveal{opacity:0;transform:translateY(25px)}
@media(max-width:850px){.if-layout{grid-template-columns:1fr}.if-content{text-align:center}.if-desc{margin-left:auto;margin-right:auto}.if-actions,.if-trust{justify-content:center}.if-visual{min-height:390px;grid-row:1}.if-content{grid-row:2}.if-title{font-size:clamp(42px,9vw,65px)}.if-cats{margin-top:25px}}
@media(max-width:500px){.if-hero{padding:35px 16px;margin:12px auto 30px;border-radius:20px}.if-visual{min-height:310px;transform:scale(.82);margin:-25px 0}.if-core{width:190px;height:190px}.if-ring{width:270px;height:270px}.if-ring.r2{width:340px;height:340px}.if-ring.r3{width:390px;height:390px}.if-product{width:60px;height:60px;font-size:25px;border-radius:17px}.if-label{font-size:9px}.if-title{letter-spacing:-1px}.if-desc{font-size:13px}.if-btn{flex:1;padding:12px 13px;font-size:11px}.if-trust{gap:12px;font-size:10px}.if-cat-list{flex-wrap:nowrap;overflow-x:auto;padding:5px 0 13px;scrollbar-width:none}.if-cat-list::-webkit-scrollbar{display:none}.if-cat-list a{white-space:nowrap}}
@media(prefers-reduced-motion:reduce){.if-hero *{animation:none!important;transition:none!important}}
</style>

<div class="if-bg"><div class="if-grid"></div><div class="if-light"></div><div class="if-light two"></div></div>

<div class="if-layout">
    <div class="if-content">
        <div class="if-kicker if-reveal"><i></i> عالم من الاختيارات.. في مكان واحد</div>
        <h1 class="if-title">
            <span class="if-title-line">كل اللي بتحبه</span>
            <span class="if-gradient if-title-line">هتلاقيه هنا</span>
        </h1>
        <p class="if-desc if-reveal">أهلاً بيك في إنفنتي فري! اكتشف عالم من المنتجات المتنوعة، اختار اللي يناسبك واستمتع بتجربة تسوق سهلة ومميزة.</p>
        <div class="if-actions if-reveal">
            <a class="if-btn if-btn-main" href="<?= e(url('products.php')) ?>">اكتشف المنتجات <span class="if-arrow">←</span></a>
            <a class="if-btn if-btn-alt" target="_blank" rel="noopener" href="<?= e(wa_link('مرحباً، أريد الاستفسار عن المنتجات')) ?>">💬 تواصل معانا</a>
        </div>
        <div class="if-trust if-reveal">
            <span><b>✦</b> اختيارات متنوعة</span>
            <span><b>✓</b> تجربة تسوق سهلة</span>
            <span><b>♡</b> كل احتياجاتك</span>
        </div>
    </div>

    <div class="if-visual">
        <div class="if-ring"></div><div class="if-ring r2"></div><div class="if-ring r3"></div>
        <div class="if-core"><div class="if-core-inner"><div class="if-logo">INFINITY</div><small>FREE STORE</small></div></div>
        <div class="if-product if-p1">🎧</div>
        <div class="if-product if-p2">⌚</div>
        <div class="if-product if-p3">👟</div>
        <div class="if-product if-p4">🎮</div>
        <div class="if-label l1">✦ اكتشف الجديد</div>
        <div class="if-label l2">∞ اختيارات بلا حدود</div>
    </div>
</div>

<div class="if-cats">
    <div class="if-cats-head"><strong>تسوق حسب القسم</strong><a href="<?= e(url('products.php')) ?>">عرض كل المنتجات ←</a></div>
    <div class="if-cat-list">
        <?php foreach ($cats as $c): ?>
        <a href="<?= e(url('category.php?id=' . (int)$c['id'])) ?>">
            <em><?= e($c['icon']) ?></em><?= e($c['name']) ?>
            <small><?= (int)($counts[(int)$c['id']] ?? 0) ?></small>
        </a>
        <?php endforeach; ?>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/gsap@3.13.0/dist/gsap.min.js"></script>
<script>
(()=>{const root=document.querySelector('.if-hero');if(!root)return;const q=s=>root.querySelectorAll(s);if(window.gsap&&!window.matchMedia('(prefers-reduced-motion: reduce)').matches){const g=window.gsap;const tl=g.timeline({defaults:{ease:'power3.out'}});tl.from(root.querySelector('.if-visual'),{scale:.65,opacity:0,rotate:-12,duration:1.3,ease:'back.out(1.5)'}).from(root.querySelectorAll('.if-title-line'),{y:65,opacity:0,rotateX:-30,stagger:.17,duration:.8},'-=.8').from(q('.if-reveal'),{y:25,opacity:0,stagger:.12,duration:.7},'-=.55').from(q('.if-product'),{scale:0,opacity:0,stagger:.1,duration:.6,ease:'back.out(2)'},'-=1');if(matchMedia('(hover:hover) and (pointer:fine)').matches){root.addEventListener('mousemove',e=>{const r=root.getBoundingClientRect(),x=(e.clientX-r.left)/r.width-.5,y=(e.clientY-r.top)/r.height-.5;g.to(root.querySelector('.if-visual'),{x:x*18,y:y*15,duration:.7,ease:'power2.out'})});root.addEventListener('mouseleave',()=>g.to(root.querySelector('.if-visual'),{x:0,y:0,duration:.8}))}}else{q('.if-reveal').forEach(e=>{e.style.opacity=1;e.style.transform='none'})}})();
</script>
</section>
