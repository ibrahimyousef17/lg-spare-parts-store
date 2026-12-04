(() => {
    const pendingKey = 'senior_pending_favorite_action_v1';

    async function toggleFavorite(form) {
        const button = form.querySelector('.js-favorite-toggle');

        if (!button || button.disabled) {
            return false;
        }

        button.disabled = true;

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                credentials: 'same-origin',
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });

            const result = await response.json();

            if (!response.ok || !result.success) {
                throw new Error(result.message || 'Favorite request failed.');
            }

            button.classList.toggle('is-active', result.is_favorite);

            button.setAttribute(
                'aria-pressed',
                result.is_favorite ? 'true' : 'false'
            );

            const label = result.is_favorite
                ? 'إزالة من المفضلة'
                : 'إضافة إلى المفضلة';

            button.setAttribute('aria-label', label);
            button.setAttribute('title', label);

            // Remove the card immediately when unfavoriting on favorites page.
            if (!result.is_favorite && window.location.pathname.endsWith('/favorites.php')) {
                const item = form.closest('.favorite-item');

                if (item) {
                    item.remove();
                }

                const count = document.querySelector('.favorites-count');

                if (count) {
                    const remaining = document.querySelectorAll('.favorites-grid .favorite-item').length;
                    count.textContent = `${remaining} منتج`;
                }

                if (!document.querySelector('.favorites-grid .favorite-item')) {
                    window.location.reload();
                }
            }

            return true;

        } catch (error) {
            console.error('Favorite error:', error);
            alert('تعذر تحديث المفضلة. حاول مرة أخرى.');
            return false;

        } finally {
            button.disabled = false;
        }
    }

    document.addEventListener('click', async (event) => {
        const button = event.target.closest('.js-favorite-toggle');

        if (!button) {
            return;
        }

        const form = button.closest('.favorite-toggle-form');

        if (!form) {
            return;
        }

        // Guests must log in before using favorites.
        if (!window.SENIOR || !window.SENIOR.customerLoggedIn) {
            const pendingAction = {
                productId: form.querySelector('[name="product_id"]').value,
                returnUrl: window.location.pathname + window.location.search + window.location.hash
            };

            sessionStorage.setItem(pendingKey, JSON.stringify(pendingAction));

            const loginUrl = new URL(
                window.SENIOR.loginUrl,
                window.location.origin
            );

            loginUrl.searchParams.set('next', pendingAction.returnUrl);

            window.location.href = loginUrl.toString();
            return;
        }

        await toggleFavorite(form);
    });

    // Resume a favorite action after successful login.
    document.addEventListener('DOMContentLoaded', async () => {
        if (!window.SENIOR || !window.SENIOR.customerLoggedIn) {
            return;
        }

        const pendingValue = sessionStorage.getItem(pendingKey);

        if (!pendingValue) {
            return;
        }

        let pendingAction;

        try {
            pendingAction = JSON.parse(pendingValue);
        } catch {
            sessionStorage.removeItem(pendingKey);
            return;
        }

        const form = document.querySelector(
            `.favorite-toggle-form [name="product_id"][value="${CSS.escape(String(pendingAction.productId))}"]`
        )?.closest('.favorite-toggle-form');

        if (!form) {
            return;
        }

        const success = await toggleFavorite(form);

        if (success) {
            sessionStorage.removeItem(pendingKey);
        }
    });
})();