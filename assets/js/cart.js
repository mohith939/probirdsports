/**
 * ProBird Sports - Cart & Per-Product Quantity Controller
 *
 * Persists per-product quantities in localStorage ('pbs_cart_items')
 * and total count in 'pbs_cart_count', syncing across Home, Shop, and Navbar.
 */
(function () {
    'use strict';

    const ITEMS_KEY = 'pbs_cart_items';
    const COUNT_KEY = 'pbs_cart_count';

    function readCart() {
        try {
            const raw = window.localStorage.getItem(ITEMS_KEY);
            return raw ? JSON.parse(raw) : {};
        } catch (e) {
            return {};
        }
    }

    function writeCart(cart) {
        let total = 0;
        Object.keys(cart).forEach(function (k) {
            const qty = Number(cart[k]) || 0;
            if (qty > 0) {
                total += qty;
            } else {
                delete cart[k];
            }
        });
        try {
            window.localStorage.setItem(ITEMS_KEY, JSON.stringify(cart));
            window.localStorage.setItem(COUNT_KEY, String(total));
        } catch (e) {
            // Ignore storage quota errors
        }
        const shopCountEl = document.getElementById('pbsShopCartCount');
        if (shopCountEl) shopCountEl.textContent = String(total);
        window.dispatchEvent(new CustomEvent('pbs:cart-updated'));
    }

    function initCartCards() {
        const cards = document.querySelectorAll('.pbs-product-card[data-product-id]');
        if (!cards.length) return;

        function renderCard(card, cart) {
            const id = card.dataset.productId;
            const qty = Number(cart[id]) || 0;
            const addBtn = card.querySelector('[data-cart-btn], [data-add-cart]');
            const qtyBox = card.querySelector('[data-qty-control]');
            const qtyVal = card.querySelector('[data-qty-value]');

            if (qty > 0) {
                if (addBtn) addBtn.classList.add('is-hidden');
                if (qtyBox) qtyBox.classList.add('is-visible');
                if (qtyVal) qtyVal.textContent = String(qty);
            } else {
                if (addBtn) addBtn.classList.remove('is-hidden');
                if (qtyBox) qtyBox.classList.remove('is-visible');
            }
        }

        const initialCart = readCart();
        writeCart(initialCart);

        cards.forEach(function (card) {
            const id = card.dataset.productId;
            const addBtn = card.querySelector('[data-cart-btn], [data-add-cart]');
            const decBtn = card.querySelector('[data-qty-dec]');
            const incBtn = card.querySelector('[data-qty-inc]');

            renderCard(card, initialCart);

            if (addBtn) {
                addBtn.addEventListener('click', function () {
                    const cart = readCart();
                    cart[id] = (Number(cart[id]) || 0) + 1;
                    writeCart(cart);
                    renderCard(card, cart);
                });
            }

            if (incBtn) {
                incBtn.addEventListener('click', function () {
                    const cart = readCart();
                    cart[id] = (Number(cart[id]) || 0) + 1;
                    writeCart(cart);
                    renderCard(card, cart);
                });
            }

            if (decBtn) {
                decBtn.addEventListener('click', function () {
                    const cart = readCart();
                    const next = Math.max(0, (Number(cart[id]) || 0) - 1);
                    if (next === 0) {
                        delete cart[id];
                    } else {
                        cart[id] = next;
                    }
                    writeCart(cart);
                    renderCard(card, cart);
                });
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initCartCards);
    } else {
        initCartCards();
    }
})();
