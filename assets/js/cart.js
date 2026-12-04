/* سنيور — السلة وإرسال الطلب عبر واتساب (JavaScript Vanilla) */
(function () {
    'use strict';

    var CFG = window.SENIOR || {};
    var KEY = 'senior_cart_v1';
    var MAX_QTY = 99;
    var memoryStore = null; // احتياطي إذا كان localStorage غير متاح

    /* ---------- أدوات ---------- */
    function toLatinDigits(s) {
        return String(s).replace(/[٠-٩]/g, function (d) { return String(d.charCodeAt(0) - 1632); })
            .replace(/[۰-۹]/g, function (d) { return String(d.charCodeAt(0) - 1776); });
    }

    function money(n) {
        n = Number(n) || 0;
        var rounded = Math.round(n * 100) / 100;
        var txt = (rounded % 1 === 0)
            ? rounded.toLocaleString('en-US', { maximumFractionDigits: 0 })
            : rounded.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        return txt + ' ج.م';
    }

    function clampQty(q) {
        q = parseInt(toLatinDigits(q), 10);
        if (isNaN(q) || q < 1) { q = 1; }
        return q > MAX_QTY ? MAX_QTY : q;
    }

    function el(tag, attrs, children) {
        var node = document.createElement(tag);
        if (attrs) {
            Object.keys(attrs).forEach(function (k) {
                if (k === 'class') { node.className = attrs[k]; }
                else if (k === 'text') { node.textContent = attrs[k]; }
                else { node.setAttribute(k, attrs[k]); }
            });
        }
        (children || []).forEach(function (c) { if (c) { node.appendChild(c); } });
        return node;
    }

    /* ---------- التخزين ---------- */
    function sanitize(it) {
        return {
            id: parseInt(it.id, 10),
            name: String(it.name || '').slice(0, 200),
            sku: String(it.sku || '').slice(0, 60),
            price: Math.max(0, Number(it.price) || 0),
            image: String(it.image || ''),
            qty: clampQty(it.qty)
        };
    }

    function load() {
        var raw = null;
        try { raw = window.localStorage.getItem(KEY); } catch (e) { raw = memoryStore; }
        if (!raw) { return []; }
        try {
            var data = JSON.parse(raw);
            if (!Array.isArray(data)) { return []; }
            return data.filter(function (x) { return x && parseInt(x.id, 10) > 0; }).map(sanitize);
        } catch (e) { return []; }
    }

    function save(items) {
        var raw = JSON.stringify(items);
        try { window.localStorage.setItem(KEY, raw); } catch (e) { memoryStore = raw; }
        updateBadge();
    }

    function totals(items) {
        var count = 0, total = 0;
        items.forEach(function (i) { count += i.qty; total += i.qty * i.price; });
        return { count: count, total: total };
    }

    function updateBadge() {
        var t = totals(load());
        var nodes = document.querySelectorAll('[data-cart-count]');
        Array.prototype.forEach.call(nodes, function (n) {
            n.textContent = t.count;
            n.classList.toggle('has-items', t.count > 0);
        });
    }

    /* ---------- إشعار ---------- */
    var toastTimer = null;
    function toast(message, withLink) {
        var old = document.querySelector('.toast');
        if (old) { old.remove(); }
        var t = el('div', { class: 'toast', role: 'status' }, [el('span', { text: message })]);
        if (withLink) {
            t.appendChild(el('a', { href: CFG.cartUrl || 'cart.php', text: 'عرض السلة' }));
        }
        document.body.appendChild(t);
        requestAnimationFrame(function () { t.classList.add('show'); });
        clearTimeout(toastTimer);
        toastTimer = setTimeout(function () {
            t.classList.remove('show');
            setTimeout(function () { t.remove(); }, 300);
        }, 3200);
    }

    /* ---------- العمليات ---------- */
    function addItem(data, qty) {
        var items = load();
        var id = parseInt(data.id, 10);
        var found = items.filter(function (i) { return i.id === id; })[0];
        if (found) {
            found.qty = clampQty(found.qty + qty);
            found.price = Number(data.price) || found.price;
        } else {
            items.push(sanitize({
                id: id, name: data.name, sku: data.sku, price: data.price, image: data.image, qty: qty
            }));
        }
        save(items);
    }

    function setQty(id, qty) {
        var items = load();
        items.forEach(function (i) { if (i.id === id) { i.qty = clampQty(qty); } });
        save(items);
    }

    function removeItem(id) {
        save(load().filter(function (i) { return i.id !== id; }));
    }

    function clearCart() { save([]); }

    window.SeniorCart = { add: addItem, load: load, clear: clearCart, money: money };

    /* ---------- أزرار "أضف للسلة" ---------- */
    document.addEventListener('click', function (ev) {
        var btn = ev.target.closest ? ev.target.closest('.js-add-cart') : null;
        if (!btn) { return; }

        ev.preventDefault();

        var qty = 1;
        var sel = btn.getAttribute('data-qty-input');

        if (sel) {
            var input = document.querySelector(sel);
            if (input) {
                qty = clampQty(input.value);
                input.value = qty;
            }
        }

        var productData = {
            id: btn.getAttribute('data-id'),
            name: btn.getAttribute('data-name'),
            sku: btn.getAttribute('data-sku'),
            price: btn.getAttribute('data-price'),
            image: btn.getAttribute('data-image')
        };

        var config = window.SENIOR || {};

        if (!config.customerLoggedIn) {
            try {
                sessionStorage.setItem('senior_pending_cart_action_v1', JSON.stringify({
                    product: productData,
                    qty: qty
                }));
            } catch (error) {
                toast('Could not save your cart action.', false);
                return;
            }

            var currentPage = window.location.pathname + window.location.search;
            var loginUrl = config.loginUrl || 'login.php';

            window.location.assign(
                loginUrl + '?next=' + encodeURIComponent(currentPage)
            );

            return;
        }

        addItem(productData, qty);
        toast('تمت إضافة المنتج إلى السلة', true);
    });

    (function restorePendingCartAction() {
        var config = window.SENIOR || {};

        if (!config.customerLoggedIn) { return; }

        var pendingKey = 'senior_pending_cart_action_v1';
        var raw = null;

        try {
            raw = sessionStorage.getItem(pendingKey);
        } catch (error) {
            return;
        }

        if (!raw) { return; }

        try {
            var pending = JSON.parse(raw);

            if (
                !pending ||
                !pending.product ||
                !pending.product.id ||
                !pending.product.name
            ) {
                sessionStorage.removeItem(pendingKey);
                return;
            }

            addItem(pending.product, clampQty(pending.qty || 1));
            sessionStorage.removeItem(pendingKey);
            toast('تمت إضافة المنتج إلى السلة', true);

        } catch (error) {
            try {
                sessionStorage.removeItem(pendingKey);
            } catch (ignore) { }
        }
    })();

    /* ---------- صفحة السلة ---------- */
    function initCartPage() {
        var root = document.getElementById('cart-page');
        if (!root) { return; }

        var listEl = document.getElementById('cart-items');
        var emptyEl = document.getElementById('cart-empty');
        var contentEl = document.getElementById('cart-content');
        var noticesEl = document.getElementById('cart-notices');
        var sumCount = document.getElementById('sum-count');
        var sumTotal = document.getElementById('sum-total');

        function notice(type, text) {
            noticesEl.appendChild(el('div', { class: 'alert alert-' + type, text: text }));
        }

        function render() {
            var items = load();
            listEl.textContent = '';

            if (!items.length) {
                emptyEl.hidden = false;
                contentEl.hidden = true;
                return;
            }
            emptyEl.hidden = true;
            contentEl.hidden = false;

            items.forEach(function (it) {
                var row = el('div', { class: 'cart-row' });

                var img = el('img', { src: it.image || '', alt: '', width: '88', height: '88', loading: 'lazy' });
                var imgLink = el('a', { class: 'cr-img', href: (CFG.productUrl || 'product.php') + '?id=' + it.id }, [img]);

                var info = el('div', { class: 'cr-info' });
                info.appendChild(el('a', { class: 'cr-name', href: (CFG.productUrl || 'product.php') + '?id=' + it.id, text: it.name }));
                if (it.sku) { info.appendChild(el('span', { class: 'cr-sku', text: 'كود: ' + it.sku })); }
                info.appendChild(el('span', { class: 'cr-unit', text: 'سعر القطعة: ' + money(it.price) }));

                var minus = el('button', { type: 'button', 'aria-label': 'إنقاص', text: '−' });
                var plus = el('button', { type: 'button', 'aria-label': 'زيادة', text: '+' });
                var qty = el('input', { type: 'number', min: '1', max: String(MAX_QTY), value: String(it.qty), inputmode: 'numeric', 'aria-label': 'الكمية' });
                var qtyBox = el('div', { class: 'qty-control' }, [minus, qty, plus]);

                minus.addEventListener('click', function () { setQty(it.id, it.qty - 1); render(); });
                plus.addEventListener('click', function () { setQty(it.id, it.qty + 1); render(); });
                qty.addEventListener('change', function () { setQty(it.id, qty.value); render(); });

                var line = el('div', { class: 'cr-line', text: money(it.qty * it.price) });
                var del = el('button', { type: 'button', class: 'cr-remove', 'aria-label': 'حذف المنتج', title: 'حذف', text: '🗑' });
                del.addEventListener('click', function () { removeItem(it.id); render(); });

                row.appendChild(imgLink);
                row.appendChild(info);
                row.appendChild(qtyBox);
                row.appendChild(line);
                row.appendChild(del);
                listEl.appendChild(row);
            });

            var t = totals(items);
            sumCount.textContent = t.count;
            sumTotal.textContent = money(t.total);
        }

        /* تحديث الأسعار والتوفر من السيرفر قبل العرض */
        function refreshFromServer() {
            var items = load();
            if (!items.length || !window.fetch) { render(); return; }
            var ids = items.map(function (i) { return i.id; }).join(',');
            fetch((CFG.cartDataUrl || 'cart-data.php') + '?ids=' + encodeURIComponent(ids), { credentials: 'same-origin' })
                .then(function (r) { if (!r.ok) { throw new Error('bad'); } return r.json(); })
                .then(function (data) {
                    var fresh = (data && data.products) || {};
                    var kept = [];
                    var removed = [];
                    var changed = [];
                    items.forEach(function (it) {
                        var f = fresh[String(it.id)];
                        if (
                            !f ||
                            !f.in_stock ||
                            (
                                f.stock_quantity !== null &&
                                f.stock_quantity !== undefined &&
                                Number(f.stock_quantity) < 1
                            )
                        ) {
                            removed.push(it.name);
                            return;
                        }
                        if (Number(f.price) !== it.price) { changed.push(f.name); }
                        it.price = Number(f.price);
                        it.name = f.name;
                        it.sku = f.sku || '';
                        it.image = f.image || it.image;
                        if (
                            f.stock_quantity !== null &&
                            f.stock_quantity !== undefined
                        ) {
                            it.qty = Math.min(it.qty, Number(f.stock_quantity));
                        }
                        kept.push(it);
                    });
                    save(kept);
                    if (removed.length) {
                        notice('warning', 'تم حذف منتجات لم تعد متاحة من سلتك: ' + removed.join('، '));
                    }
                    if (changed.length) {
                        notice('info', 'تم تحديث سعر: ' + changed.join('، '));
                    }
                    render();
                })
                .catch(function () { render(); });
        }
        // تفريغ السلة بالكامل
        var clearButton = document.getElementById('cart-clear');

        if (clearButton) {
            clearButton.addEventListener('click', function () {
                if (window.confirm('هل تريد تفريغ السلة بالكامل؟')) {
                    clearCart();
                    render();
                    toast('تم تفريغ السلة بنجاح', false);
                }
            });
        }
        refreshFromServer();
    }

    /* ---------- تشغيل ---------- */
    function init() {
        updateBadge();
        initCartPage();
    }
    window.addEventListener('storage', function (e) { if (e.key === KEY) { updateBadge(); } });
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
