/* سنيور — سلوك الواجهة العام */
(function () {
    'use strict';

    function toLatinDigits(s) {
        return String(s).replace(/[٠-٩]/g, function (d) { return String(d.charCodeAt(0) - 1632); });
    }

    function ready(fn) {
        if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', fn); }
        else { fn(); }
    }

    ready(function () {
        /* قائمة الموبايل */
        var toggle = document.querySelector('[data-menu-toggle]');
        var nav = document.getElementById('main-nav');
        if (toggle && nav) {
            toggle.addEventListener('click', function () {
                var open = nav.classList.toggle('open');
                toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            });
            nav.addEventListener('click', function (e) {
                if (e.target.closest && e.target.closest('a')) {
                    nav.classList.remove('open');
                    toggle.setAttribute('aria-expanded', 'false');
                }
            });
        }

        /* أزرار الكمية في صفحة المنتج */
        var qtyButtons = document.querySelectorAll('.pd-buy [data-qty-step]');
        Array.prototype.forEach.call(qtyButtons, function (btn) {
            btn.addEventListener('click', function () {
                var input = btn.parentNode.querySelector('input');
                var v = parseInt(toLatinDigits(input.value), 10) || 1;
                v += parseInt(btn.getAttribute('data-qty-step'), 10);
                input.value = Math.min(99, Math.max(1, v));
            });
        });
        var pdQty = document.getElementById('qty');
        if (pdQty) {
            pdQty.addEventListener('change', function () {
                var v = parseInt(toLatinDigits(pdQty.value), 10) || 1;
                pdQty.value = Math.min(99, Math.max(1, v));
            });
        }

        /* نموذج التواصل -> واتساب */
        var cf = document.getElementById('contact-form');
        if (cf) {
            cf.addEventListener('submit', function (ev) {
                ev.preventDefault();
                var name = cf.elements.name.value.trim();
                var msg = cf.elements.message.value.trim();
                var ok = true;
                var errName = cf.querySelector('[data-error-for="name"]');
                var errMsg = cf.querySelector('[data-error-for="message"]');
                errName.textContent = '';
                errMsg.textContent = '';
                if (name.length < 2) { errName.textContent = 'من فضلك اكتب اسمك.'; ok = false; }
                if (msg.length < 3) { errMsg.textContent = 'من فضلك اكتب رسالتك.'; ok = false; }
                if (!ok) { return; }

                var cfg = window.SENIOR || {};
                var text = 'مرحباً، أنا ' + name + '\n' + msg;
                var link = 'https://wa.me/' + (cfg.waNumber || '201025509311') + '?text=' + encodeURIComponent(text);
                var a = document.createElement('a');
                a.href = link;
                a.target = '_blank';
                a.rel = 'noopener';
                document.body.appendChild(a);
                a.click();
                a.remove();
            });
        }
    });
})();
