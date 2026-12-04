
<section class="lg-experience" dir="rtl">
    <div class="lg-exp-heading">
        <span>تسوق بثقة معانا</span>
        <h2>كل اللي تحتاجه.. في تجربة واحدة</h2>
        <p>جودة، سرعة، وسهولة في كل خطوة من طلبك</p>
    </div>

    <div class="lg-exp-grid">

        <article class="lg-exp-card">
            <video autoplay muted loop playsinline preload="none">
                <source src="https://videos.pexels.com/video-files/7835657/7835657-hd_1920_1080_25fps.mp4" type="video/mp4">
            </video>
            <div class="lg-exp-shade"></div>
            <div class="lg-exp-info">
                <span class="lg-exp-label">01 / DELIVERY</span>
                <h3>شحن سريع لباب بيتك</h3>
                <p>استلم طلبك بسهولة وفي أسرع وقت</p>
                <span class="lg-exp-icon">🚚</span>
            </div>
        </article>

        <article class="lg-exp-card">
            <video autoplay muted loop playsinline preload="none">
                <source src="https://videos.pexels.com/video-files/6994840/6994840-hd_1920_1080_30fps.mp4" type="video/mp4">
            </video>
            <div class="lg-exp-shade"></div>
            <div class="lg-exp-info">
                <span class="lg-exp-label">02 / PAYMENT</span>
                <h3>الدفع بكل سهولة</h3>
                <p>طرق دفع مريحة وآمنة لطلبك</p>
                <span class="lg-exp-icon">💳</span>
            </div>
        </article>

        <article class="lg-exp-card">
            <video autoplay muted loop playsinline preload="none">
                <source src="https://videos.pexels.com/video-files/6994758/6994758-hd_1920_1080_30fps.mp4" type="video/mp4">
            </video>
            <div class="lg-exp-shade"></div>
            <div class="lg-exp-info">
                <span class="lg-exp-label">03 / QUALITY</span>
                <h3>منتجات بجودة عالية</h3>
                <p>اختيارات مميزة تناسب احتياجاتك</p>
                <span class="lg-exp-icon">✨</span>
            </div>
        </article>

        <article class="lg-exp-card">
            <video autoplay muted loop playsinline preload="none">
                <source src="https://videos.pexels.com/video-files/7855142/7855142-hd_1920_1080_25fps.mp4" type="video/mp4">
            </video>
            <div class="lg-exp-shade"></div>
            <div class="lg-exp-info">
                <span class="lg-exp-label">04 / PACKAGING</span>
                <h3>تغليف واهتمام بالتفاصيل</h3>
                <p>طلبك بيتجهز بعناية قبل الشحن</p>
                <span class="lg-exp-icon">📦</span>
            </div>
        </article>

    </div>
</section>
<style>
    
/* =====================================
   LG EXPERIENCE SECTION
===================================== */

.lg-experience {
    position: relative;
    padding: 100px 4%;
    background:
        radial-gradient(circle at 10% 20%, rgba(0, 190, 220, .07), transparent 35%),
        #f7fafb;
    overflow: hidden;
    isolation: isolate;
}

.lg-experience::before {
    content: "";
    position: absolute;
    width: 450px;
    height: 450px;
    border-radius: 50%;
    border: 1px solid rgba(0, 170, 200, .10);
    top: -220px;
    right: -150px;
    z-index: -1;
}

.lg-experience::after {
    content: "";
    position: absolute;
    width: 350px;
    height: 350px;
    border-radius: 50%;
    background: rgba(0, 190, 220, .04);
    bottom: -200px;
    left: -100px;
    filter: blur(30px);
    z-index: -1;
}

/* Heading */

.lg-exp-heading {
    text-align: center;
    margin: 0 auto 50px;
    max-width: 700px;
    position: relative;
}

.lg-exp-heading > span {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 9px 20px;
    border-radius: 50px;
    background: rgba(0, 175, 205, .09);
    color: #079bb8;
    font-size: 13px;
    font-weight: 900;
}

.lg-exp-heading h2 {
    color: #172d38;
    font-size: clamp(27px, 3.5vw, 42px);
    font-weight: 950;
    margin: 20px 0 12px;
    line-height: 1.5;
}

.lg-exp-heading p {
    color: #7c8b91;
    font-size: 15px;
    line-height: 1.9;
}

/* Grid */

.lg-exp-grid {
    max-width: 1500px;
    margin: auto;
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 20px;
}

/* Cards */

.lg-exp-card {
    position: relative;
    height: 420px;
    border-radius: 24px;
    overflow: hidden;
    background: #102832;
    isolation: isolate;
    transform-style: preserve-3d;
    box-shadow: 0 15px 40px rgba(15, 45, 55, .10);
    cursor: pointer;
    will-change: transform;
}

.lg-exp-card video {
    position: absolute;
    inset: 0;
    z-index: -2;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transform: scale(1.01);
    transition: transform 1s cubic-bezier(.2,.8,.2,1);
}

.lg-exp-card:hover video {
    transform: scale(1.15);
}

.lg-exp-shade {
    position: absolute;
    inset: 0;
    z-index: -1;
    background:
        linear-gradient(
            180deg,
            rgba(0,0,0,.03) 0%,
            rgba(0,0,0,.10) 35%,
            rgba(0,0,0,.88) 100%
        );
    transition: background .5s ease;
}

.lg-exp-card:hover .lg-exp-shade {
    background:
        linear-gradient(
            180deg,
            rgba(0, 130, 160, .05) 0%,
            rgba(0,0,0,.18) 35%,
            rgba(0,0,0,.94) 100%
        );
}

/* Card Content */

.lg-exp-info {
    position: absolute;
    inset: auto 0 0;
    padding: 25px;
    color: white;
    transform: translateZ(30px);
}

.lg-exp-label {
    display: inline-block;
    font-size: 10px;
    letter-spacing: 2px;
    font-weight: 900;
    color: #70e9fa;
    margin-bottom: 14px;
}

.lg-exp-info h3 {
    color: #fff;
    font-size: 20px;
    font-weight: 950;
    margin: 0 0 10px;
    line-height: 1.5;
}

.lg-exp-info p {
    color: rgba(255,255,255,.78);
    font-size: 13px;
    line-height: 1.9;
    margin: 0;
}

.lg-exp-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 48px;
    height: 48px;
    border-radius: 15px;
    background: rgba(255,255,255,.15);
    backdrop-filter: blur(10px);
    font-size: 25px;
    margin-top: 18px;
    border: 1px solid rgba(255,255,255,.18);
    transition: .4s ease;
}

.lg-exp-card:hover .lg-exp-icon {
    background: #08a9c6;
    transform: translateY(-5px) rotate(-8deg);
}

/* Animated border */

.lg-exp-card::after {
    content: "";
    position: absolute;
    inset: 0;
    border: 1px solid rgba(255,255,255,.15);
    border-radius: inherit;
    pointer-events: none;
    transition: .4s ease;
}

.lg-exp-card:hover::after {
    border-color: rgba(90, 225, 245, .85);
    inset: 7px;
}

/* Responsive */

@media(max-width: 1100px) {
    .lg-exp-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 600px) {
    .lg-experience {
        padding: 65px 15px;
    }

    .lg-exp-heading {
        margin-bottom: 30px;
    }

    .lg-exp-grid {
        gap: 12px;
    }

    .lg-exp-card {
        height: 290px;
        border-radius: 16px;
    }

    .lg-exp-info {
        padding: 13px;
    }

    .lg-exp-info h3 {
        font-size: 14px;
    }

    .lg-exp-info p {
        font-size: 10px;
    }

    .lg-exp-icon {
        width: 36px;
        height: 36px;
        font-size: 20px;
        margin-top: 12px;
    }

    .lg-exp-label {
        font-size: 8px;
    }
}

@media(prefers-reduced-motion: reduce) {
    .lg-exp-card,
    .lg-exp-card video,
    .lg-exp-icon {
        transition: none !important;
    }
}

</style>

<script>
    
document.addEventListener("DOMContentLoaded", function () {

    const section = document.querySelector(".lg-experience");

    if (!section) return;

    const cards = section.querySelectorAll(".lg-exp-card");
    const heading = section.querySelector(".lg-exp-heading");
    const videos = section.querySelectorAll("video");

    // تشغيل وإيقاف الفيديو حسب ظهوره على الشاشة
    const videoObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            const video = entry.target;

            if (entry.isIntersecting) {
                video.play().catch(() => {});
            } else {
                video.pause();
            }
        });
    }, {
        threshold: 0.15
    });

    videos.forEach(video => videoObserver.observe(video));

    // GSAP Animations
    if (typeof gsap !== "undefined") {

        gsap.registerPlugin(ScrollTrigger);

        // عنوان السكشن
        gsap.from(heading.children, {
            scrollTrigger: {
                trigger: section,
                start: "top 80%",
                once: true
            },
            y: 45,
            opacity: 0,
            duration: 1,
            stagger: 0.18,
            ease: "power4.out"
        });

        // دخول الكروت بالتتابع
        gsap.from(cards, {
            scrollTrigger: {
                trigger: ".lg-exp-grid",
                start: "top 85%",
                once: true
            },
            y: 100,
            opacity: 0,
            scale: 0.92,
            rotationX: 12,
            duration: 1.1,
            stagger: 0.17,
            ease: "power4.out",
            onComplete: () => {
                cards.forEach(card => {
                    gsap.set(card, {
                        clearProps: "transform,opacity"
                    });
                });
            }
        });

        // حركة بسيطة للفيديو مع التمرير
        cards.forEach(card => {

            const video = card.querySelector("video");

            gsap.fromTo(video,
                { scale: 1.15 },
                {
                    scale: 1,
                    ease: "none",
                    scrollTrigger: {
                        trigger: card,
                        start: "top bottom",
                        end: "bottom top",
                        scrub: 1
                    }
                }
            );

            // Hover animation
            card.addEventListener("mouseenter", () => {
                gsap.to(card, {
                    y: -10,
                    duration: 0.4,
                    ease: "power2.out"
                });
            });

            card.addEventListener("mouseleave", () => {
                gsap.to(card, {
                    y: 0,
                    duration: 0.5,
                    ease: "power3.out"
                });
            });

        });

    } else {
        // بديل لو المكتبة لم يتم تحميلها
        cards.forEach(card => card.style.opacity = "1");
        cards.forEach(card => card.style.transform = "none");
        heading.style.opacity = "1";
    }

});

</script>