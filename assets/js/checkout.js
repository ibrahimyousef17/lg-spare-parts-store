(function () {
    'use strict';

    var page = document.getElementById('checkout-page');

    if (!page) {
        return;
    }

    var form = document.getElementById('checkout-form');
    var submitButton = document.getElementById('checkout-submit');
    var cartInput = document.getElementById('checkout-cart-items');
    var productsBox = document.getElementById('checkout-products');
    var emptyBox = document.getElementById('checkout-empty');
    var notices = document.getElementById('checkout-notices');

    var shipping = Number(page.dataset.shipping) || 0;
    var money = window.SeniorCart
        ? window.SeniorCart.money
        : function (value) {
            return Number(value || 0).toLocaleString('en-US') + ' ج.م';
        };

    function showNotice(message, type) {
        notices.textContent = '';

        var box = document.createElement('div');
        box.className = 'alert alert-' + (type || 'warning');
        box.textContent = message;

        notices.appendChild(box);
    }

    function createElement(tag, className, text) {
        var node = document.createElement(tag);

        if (className) {
            node.className = className;
        }

        if (text !== undefined) {
            node.textContent = text;
        }

        return node;
    }

    function getCart() {
        if (!window.SeniorCart) {
            return [];
        }

        return window.SeniorCart.load();
    }

    function renderProducts(products, cart) {
        productsBox.textContent = '';

        var subtotal = 0;
        var count = 0;

        cart.forEach(function (item) {
            var product = products[String(item.id)];

            if (!product || !product.in_stock) {
                return;
            }

            var qty = Number(item.qty) || 0;
            var price = Number(product.price) || 0;
            var lineTotal = qty * price;

            subtotal += lineTotal;
            count += qty;

            var row = createElement('div', 'checkout-product');

            var info = createElement('div', 'checkout-product-info');
            info.appendChild(
                createElement('strong', '', product.name)
            );
            info.appendChild(
                createElement(
                    'small',
                    '',
                    'الكمية: ' + qty + ' × ' + money(price)
                )
            );

            var total = createElement(
                'strong',
                'checkout-product-total',
                money(lineTotal)
            );

            row.appendChild(info);
            row.appendChild(total);

            productsBox.appendChild(row);
        });

        var total = subtotal + shipping;

        document.getElementById('checkout-count').textContent = count;
        document.getElementById('checkout-subtotal').textContent = money(subtotal);
        document.getElementById('checkout-shipping').textContent = money(shipping);
        document.getElementById('checkout-total').textContent = money(total);

        return {
            subtotal: subtotal,
            count: count
        };
    }

    function loadProducts() {
        var cart = getCart();

        if (!cart.length) {
            form.hidden = true;
            emptyBox.hidden = false;
            productsBox.textContent = 'لا توجد منتجات في السلة.';
            return;
        }

        var ids = cart.map(function (item) {
            return item.id;
        }).join(',');

        var endpoint = page.dataset.cartDataUrl;

        fetch(
            endpoint + '?ids=' + encodeURIComponent(ids),
            { credentials: 'same-origin' }
        )
            .then(function (response) {
                if (!response.ok) {
                    throw new Error('تعذر تحميل المنتجات.');
                }

                return response.json();
            })
            .then(function (data) {
                var products = data.products || {};
                var valid = [];

                cart.forEach(function (item) {
                    var product = products[String(item.id)];

                    if (
                        product &&
                        product.in_stock &&
                        (
                            product.stock_quantity === null ||
                            product.stock_quantity === undefined ||
                            Number(product.stock_quantity) >= item.qty
                        )
                    ) {
                        valid.push(item);
                    }
                });

                if (!valid.length) {
                    form.hidden = true;
                    emptyBox.hidden = false;
                    productsBox.textContent = 'لا توجد منتجات متاحة في السلة.';
                    showNotice(
                        'المنتجات الموجودة في السلة لم تعد متاحة. ارجع إلى المتجر لمراجعتها.',
                        'warning'
                    );
                    return;
                }

                if (valid.length !== cart.length) {
                    showNotice(
                        'بعض المنتجات لم تعد متاحة أو أن الكمية المطلوبة تجاوزت المخزون. راجع السلة قبل المتابعة.',
                        'warning'
                    );

                    form.hidden = true;
                    emptyBox.hidden = false;
                    return;
                }

                renderProducts(products, cart);

                cartInput.value = JSON.stringify(
                    cart.map(function (item) {
                        return {
                            id: Number(item.id),
                            qty: Number(item.qty)
                        };
                    })
                );

                submitButton.disabled = false;
            })
            .catch(function () {
                productsBox.textContent = 'تعذر تحميل المنتجات. أعد تحميل الصفحة.';
                showNotice('حدث خطأ أثناء تحميل السلة.', 'error');
            });
    }

    // عرض تفاصيل وسيلة الدفع المختارة
    function updatePaymentDetails() {
        var selected = form.querySelector(
            'input[name="payment_method_id"]:checked'
        );

        if (!selected) {
            return;
        }

        var option = selected.closest('.checkout-payment-option');
        var name = option.querySelector('strong').textContent.trim();

        var methods = window.checkoutPaymentMethods || {};

        var details = methods[selected.value];

        document.getElementById('payment-detail-name').textContent = name;

        var account = document.getElementById('payment-detail-account');
        var instructions = document.getElementById('payment-detail-instructions');

        account.textContent = '';

        if (details && details.account_name) {
            account.appendChild(
                createElement('p', '', 'اسم صاحب الحساب: ' + details.account_name)
            );
        }

        if (details && details.account_number) {
            account.appendChild(
                createElement('p', '', 'رقم الحساب: ' + details.account_number)
            );
        }

        instructions.textContent = details
            ? details.instructions
            : '';
    }

    form.addEventListener('change', function (event) {
        if (event.target.name === 'payment_method_id') {
            updatePaymentDetails();
        }
    });

    var receipt = document.getElementById('payment-receipt');

    receipt.addEventListener('change', function () {
        var file = receipt.files && receipt.files[0];

        document.getElementById('receipt-file-name').textContent =
            file ? 'الملف المختار: ' + file.name : '';
    });

    form.addEventListener('submit', function (event) {
        var cart = getCart();

        if (!cart.length || !cartInput.value) {
            event.preventDefault();
            showNotice('السلة فارغة أو لم يتم تحميل المنتجات.', 'warning');
            return;
        }

        if (!form.checkValidity()) {
            event.preventDefault();
            form.reportValidity();
            return;
        }

        var file = receipt.files && receipt.files[0];

        if (!file) {
            event.preventDefault();
            showNotice('يجب إرفاق إيصال الدفع.', 'warning');
            receipt.focus();
            return;
        }

        if (file.size > 5 * 1024 * 1024) {
            event.preventDefault();
            showNotice('حجم الإيصال يجب ألا يتجاوز 5 ميجابايت.', 'warning');
            receipt.value = '';
            return;
        }

        submitButton.disabled = true;
        submitButton.textContent = 'جارٍ إرسال الطلب...';
    });

    // بيانات وسائل الدفع من PHP
    updatePaymentDetails();
    loadProducts();

})();