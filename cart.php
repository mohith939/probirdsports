<?php
$activePage = 'shop';
$whatsappNumber = '919296810932';

require_once __DIR__ . '/includes/storefront-data.php';

$products = pbsGetStorefrontProducts();
$productCatalogMap = [];
foreach ($products as $p) {
    $productCatalogMap[$p['id']] = $p;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Cart | ProBird Sports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/cart.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            background-color: #08080a;
            color: #ffffff;
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;
            min-height: 100vh;
        }
    </style>
</head>
<body>

    <?php include __DIR__ . '/includes/navbar.php'; ?>

    <main>
        <section class="pbs-cart-hero" aria-label="Shopping Cart">
            <div class="pbs-cart-container">
                <span class="pbs-cart-hero__badge">Your Equipment Bag</span>
                <h1 class="pbs-cart-hero__title">
                    Shopping <span>Cart.</span>
                </h1>
            </div>
        </section>

        <section class="pbs-cart-main" aria-label="Cart Items and Summary">
            <div class="pbs-cart-container">
                <div class="pbs-cart-grid">
                    <!-- Left: Cart Items -->
                    <div>
                        <div class="pbs-cart-items" id="pbsCartItems"></div>

                        <div class="pbs-cart-empty" id="pbsCartEmpty">
                            <h2 class="pbs-cart-empty__title">Your cart is empty</h2>
                            <p class="pbs-cart-empty__desc">
                                Browse our pro-grade cricket, football, basketball, badminton, tennis and fitness gear.
                            </p>
                            <a href="shop.php" class="pbs-cart-empty__btn">
                                <span>Explore Shop &rarr;</span>
                            </a>
                        </div>
                    </div>

                    <!-- Right: Order Summary -->
                    <aside class="pbs-cart-summary" aria-label="Order Summary">
                        <h2 class="pbs-cart-summary__title">Order &amp; Quote Summary</h2>

                        <div class="pbs-cart-summary__row">
                            <span>Items (<span id="pbsSummaryCount">0</span>)</span>
                            <strong id="pbsSummarySubtotal">&#8377;0</strong>
                        </div>

                        <div class="pbs-cart-summary__row">
                            <span>Shipping (Free over &#8377;4,999)</span>
                            <strong id="pbsSummaryShipping">&#8377;0</strong>
                        </div>

                        <div class="pbs-cart-summary__total">
                            <span>Estimated Total</span>
                            <span id="pbsSummaryTotal">&#8377;0</span>
                        </div>

                        <div id="pbsSavedCouponNotice" style="display: none; align-items: center; justify-content: space-between; gap: 8px; margin-bottom: 12px; padding: 9px 12px; background: rgba(34, 197, 94, 0.12); border: 1px solid rgba(34, 197, 94, 0.3); border-radius: 8px; font-size: 12.5px; color: #4ade80;">
                            <span>Offer <strong id="pbsSavedCouponCode" style="font-family: monospace;"></strong> unlocked for checkout</span>
                            <button type="button" id="pbsClearSavedCouponBtn" style="background: none; border: none; color: #a1a1aa; font-size: 11px; text-decoration: underline; cursor: pointer;">Remove</button>
                        </div>

                        <button type="button" id="pbsCartCheckoutBtn" class="pbs-cart-summary__cta">
                            <span>Proceed to Checkout &rarr;</span>
                        </button>

                        <div class="pbs-cart-summary__actions">
                            <a href="/shop" class="pbs-cart-summary__link">&larr; Continue Shopping</a>
                            <button type="button" id="pbsClearCartBtn" class="pbs-cart-summary__link">Clear Cart</button>
                        </div>
                    </aside>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script>
    (function () {
        const CATALOG = <?= json_encode($productCatalogMap) ?>;
        const WA_NUMBER = <?= json_encode($whatsappNumber) ?>;
        const ITEMS_KEY = 'pbs_cart_items';
        const COUNT_KEY = 'pbs_cart_count';

        const listEl = document.getElementById('pbsCartItems');
        const emptyEl = document.getElementById('pbsCartEmpty');
        const countEl = document.getElementById('pbsSummaryCount');
        const subtotalEl = document.getElementById('pbsSummarySubtotal');
        const shippingEl = document.getElementById('pbsSummaryShipping');
        const totalEl = document.getElementById('pbsSummaryTotal');
        const checkoutBtn = document.getElementById('pbsCartCheckoutBtn');
        const clearBtn = document.getElementById('pbsClearCartBtn');

        function readCart() {
            try {
                const raw = window.localStorage.getItem(ITEMS_KEY);
                return raw ? JSON.parse(raw) : {};
            } catch (e) {
                return {};
            }
        }

        function saveCart(cart) {
            let totalQty = 0;
            Object.keys(cart).forEach(function (k) {
                const q = Number(cart[k]) || 0;
                if (q > 0 && CATALOG[k]) {
                    totalQty += q;
                } else {
                    delete cart[k];
                }
            });
            window.localStorage.setItem(ITEMS_KEY, JSON.stringify(cart));
            window.localStorage.setItem(COUNT_KEY, String(totalQty));
            window.dispatchEvent(new CustomEvent('pbs:cart-updated'));
            return totalQty;
        }

        function renderCart() {
            const cart = readCart();
            const keys = Object.keys(cart).filter(function (k) {
                return Number(cart[k]) > 0 && CATALOG[k];
            });

            listEl.innerHTML = '';

            if (!keys.length) {
                emptyEl.classList.add('is-visible');
                countEl.textContent = '0';
                subtotalEl.textContent = '\u20B90';
                shippingEl.textContent = '\u20B90';
                totalEl.textContent = '\u20B90';
                saveCart({});
                return;
            }

            emptyEl.classList.remove('is-visible');
            let totalQty = 0;
            let subtotal = 0;

            keys.forEach(function (id) {
                const item = CATALOG[id];
                const qty = Number(cart[id]);
                const lineTotal = item.price * qty;
                totalQty += qty;
                subtotal += lineTotal;

                const row = document.createElement('article');
                row.className = 'pbs-cart-row';
                row.innerHTML =
                    '<a href="/product/' + encodeURIComponent(item.slug || id) + '">' +
                        '<img src="' + item.image + '" alt="" class="pbs-cart-row__img">' +
                    '</a>' +
                    '<div>' +
                        '<div class="pbs-cart-row__cat">' + item.catLabel + '</div>' +
                        '<a href="/product/' + encodeURIComponent(item.slug || id) + '" class="pbs-cart-row__title">' + item.title + '</a>' +
                        '<div class="pbs-cart-row__unit">\u20B9' + Number(item.price).toLocaleString('en-IN') + ' each</div>' +
                    '</div>' +
                    '<div class="pbs-cart-row__right">' +
                        '<span class="pbs-cart-row__subtotal">\u20B9' + Number(lineTotal).toLocaleString('en-IN') + '</span>' +
                        '<div class="pbs-cart-row__controls">' +
                            '<div class="pbs-cart-stepper">' +
                                '<button type="button" data-dec="' + id + '" aria-label="Decrease">&minus;</button>' +
                                '<span>' + qty + '</span>' +
                                '<button type="button" data-inc="' + id + '" aria-label="Increase">+</button>' +
                            '</div>' +
                            '<button type="button" class="pbs-cart-remove" data-rem="' + id + '" aria-label="Remove item">&times;</button>' +
                        '</div>' +
                    '</div>';
                listEl.appendChild(row);
            });

            const shipping = subtotal >= 4999 ? 0 : 199;
            countEl.textContent = String(totalQty);
            subtotalEl.textContent = '\u20B9' + subtotal.toLocaleString('en-IN');
            shippingEl.textContent = shipping === 0 ? 'FREE' : '\u20B9' + shipping;
            totalEl.textContent = '\u20B9' + (subtotal + shipping).toLocaleString('en-IN');
        }

        listEl.addEventListener('click', function (e) {
            const dec = e.target.closest('[data-dec]');
            const inc = e.target.closest('[data-inc]');
            const rem = e.target.closest('[data-rem]');
            const cart = readCart();

            if (dec) {
                const id = dec.dataset.dec;
                cart[id] = Math.max(0, (Number(cart[id]) || 0) - 1);
                if (cart[id] === 0) delete cart[id];
                saveCart(cart);
                renderCart();
            } else if (inc) {
                const id = inc.dataset.inc;
                cart[id] = (Number(cart[id]) || 0) + 1;
                saveCart(cart);
                renderCart();
            } else if (rem) {
                const id = rem.dataset.rem;
                delete cart[id];
                saveCart(cart);
                renderCart();
            }
        });

        if (clearBtn) {
            clearBtn.addEventListener('click', function () {
                saveCart({});
                renderCart();
            });
        }

        if (checkoutBtn) {
            checkoutBtn.addEventListener('click', function () {
                const cart = readCart();
                const keys = Object.keys(cart).filter(function (k) {
                    return Number(cart[k]) > 0 && CATALOG[k];
                });
                if (!keys.length) return;
                window.location.href = '/checkout';
            });
        }

        renderCart();

        (function () {
            try {
                const qp = new URLSearchParams(window.location.search).get('coupon');
                let code = qp ? qp.trim().toUpperCase() : (window.localStorage.getItem('pbs_shared_coupon') || '').trim().toUpperCase();
                if (qp && code) window.localStorage.setItem('pbs_shared_coupon', code);
                const box = document.getElementById('pbsSavedCouponNotice');
                const codeSpan = document.getElementById('pbsSavedCouponCode');
                const clearCpnBtn = document.getElementById('pbsClearSavedCouponBtn');
                if (code && box && codeSpan) {
                    codeSpan.textContent = code;
                    box.style.display = 'flex';
                }
                if (clearCpnBtn) {
                    clearCpnBtn.addEventListener('click', function () {
                        window.localStorage.removeItem('pbs_shared_coupon');
                        if (box) box.style.display = 'none';
                    });
                }
            } catch (e) {}
        })();
    })();
    </script>

</body>
</html>
