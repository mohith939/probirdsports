<?php
$activePage = 'shop';

require_once __DIR__ . '/includes/storefront-data.php';

$allowedCategories = ['all', 'cricket', 'football', 'basketball', 'badminton', 'tennis', 'fitness'];
$initialCategory = strtolower(trim((string) ($_GET['category'] ?? 'all')));
if (!in_array($initialCategory, $allowedCategories, true)) {
    $initialCategory = 'all';
}

$shopProducts = pbsGetStorefrontProducts();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shop | ProBird Sports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/equipment-edit.css">
    <link rel="stylesheet" href="assets/css/shop.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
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
        <!-- Shop Hero -->
        <section class="pbs-shop-hero" aria-label="ProBird Sports Shop">
            <div class="pbs-shop-container">
                <div class="pbs-shop-hero__row">
                    <div>
                        <span class="pbs-shop-hero__badge">Pro-Grade Equipment Catalogue</span>
                        <h1 class="pbs-shop-hero__title">
                            ProBird Sports <span>Shop.</span>
                        </h1>
                        <p class="pbs-shop-hero__desc">
                            Browse match-ready equipment across cricket, football, basketball, badminton, tennis, and
                            conditioning. Switch between retail pricing and institutional bulk rates anytime.
                        </p>
                    </div>
                </div>
            </div>
        </section>

        <!-- Shop Catalogue -->
        <section class="pbs-shop-main" aria-label="Equipment Grid">
            <div class="pbs-shop-container">
                <div class="pbs-edit__toolbar">
                    <div class="pbs-edit__filters" role="tablist" aria-label="Filter equipment by sport">
                        <?php
                        $filterLabels = [
                            'all'        => 'All Sports',
                            'cricket'    => 'Cricket',
                            'football'   => 'Football',
                            'basketball' => 'Basketball',
                            'badminton'  => 'Badminton',
                            'tennis'     => 'Tennis',
                            'fitness'    => 'Fitness',
                        ];
                        foreach ($filterLabels as $slug => $label):
                            $isAct = ($initialCategory === $slug);
                        ?>
                            <button
                                type="button"
                                class="pbs-edit__filter-btn <?= $isAct ? 'is-active' : '' ?>"
                                data-shop-filter="<?= htmlspecialchars($slug, ENT_QUOTES, 'UTF-8') ?>"
                            >
                                <?= htmlspecialchars($label, ENT_QUOTES, 'UTF-8') ?>
                            </button>
                        <?php endforeach; ?>
                    </div>

                    <div class="pbs-edit__controls">
                        <div class="pbs-edit__search">
                            <svg class="pbs-edit__search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <circle cx="11" cy="11" r="8"></circle>
                                <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                            </svg>
                            <input
                                type="search"
                                id="pbsShopSearch"
                                class="pbs-edit__search-input"
                                placeholder="Search equipment..."
                                aria-label="Search equipment"
                            >
                        </div>

                        <div class="pbs-edit__sort-wrap">
                            <svg class="pbs-edit__sort-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M7 15l5 5 5-5"></path>
                                <path d="M7 9l5-5 5 5"></path>
                            </svg>
                            <select id="pbsShopSort" class="pbs-edit__sort" aria-label="Sort equipment">
                                <option value="featured">Sort</option>
                                <option value="price-asc">Price: Low to High</option>
                                <option value="price-desc">Price: High to Low</option>
                                <option value="reviews">Most Reviewed</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="pbs-edit__grid" id="pbsShopGrid">
                    <?php foreach ($shopProducts as $product): ?>
                        <article
                            class="pbs-product-card <?= ($initialCategory !== 'all' && $product['category'] !== $initialCategory) ? 'is-hidden' : '' ?>"
                            data-product-id="<?= htmlspecialchars((string) $product['id'], ENT_QUOTES, 'UTF-8') ?>"
                            data-category="<?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>"
                            data-title="<?= htmlspecialchars(strtolower($product['title']), ENT_QUOTES, 'UTF-8') ?>"
                            data-price="<?= (int) $product['price'] ?>"
                            data-bulk-price="<?= (int) $product['bulkPrice'] ?>"
                            data-reviews="<?= (int) $product['reviews'] ?>"
                        >
                            <div class="pbs-product-card__media">
                                <a href="/product/<?= rawurlencode((string) ($product['slug'] ?: $product['id'])) ?>" style="display:block;width:100%;height:100%;">
                                    <img
                                        src="<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="pbs-product-card__image"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                </a>
                                <button type="button" class="pbs-product-card__wishlist" aria-label="Add to wishlist">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M20.84 4.61a5.5 5.5 0 0 0-7.78 0L12 5.67l-1.06-1.06a5.5 5.5 0 0 0-7.78 7.78l1.06 1.06L12 21.23l7.78-7.78 1.06-1.06a5.5 5.5 0 0 0 0-7.78z"></path>
                                    </svg>
                                </button>
                            </div>

                            <div class="pbs-product-card__body">
                                <div class="pbs-product-card__cat">
                                    <span class="pbs-product-card__cat-line" aria-hidden="true"></span>
                                    <span><?= htmlspecialchars($product['catLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                </div>

                                <h2 class="pbs-product-card__title">
                                    <a href="/product/<?= rawurlencode((string) ($product['slug'] ?: $product['id'])) ?>" style="color:inherit;text-decoration:none;">
                                        <?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </a>
                                </h2>

                                <div class="pbs-product-card__rating">
                                    <span class="pbs-product-card__stars" aria-label="5 out of 5 stars">
                                        <?php for ($i = 0; $i < 5; $i++): ?>
                                            <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                                        <?php endfor; ?>
                                    </span>
                                    <span class="pbs-product-card__reviews">(<?= (int) $product['reviews'] ?> reviews)</span>
                                </div>

                                <div class="pbs-product-card__price-row">
                                    <span class="pbs-product-card__price" data-price-el>
                                        &#8377;<?= number_format($product['price']) ?>
                                    </span>
                                    <span class="pbs-product-card__stock">
                                        <span class="pbs-product-card__stock-dot" aria-hidden="true"></span>
                                        <span>In Stock</span>
                                    </span>
                                </div>

                                <button type="button" class="pbs-product-card__cart-btn" data-add-cart>
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <circle cx="9" cy="21" r="1"></circle>
                                        <circle cx="20" cy="21" r="1"></circle>
                                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                                    </svg>
                                    <span>Add to Cart</span>
                                </button>

                                <div class="pbs-qty-control" data-qty-control aria-label="Quantity selector">
                                    <button type="button" class="pbs-qty-control__btn" data-qty-dec aria-label="Decrease quantity">&minus;</button>
                                    <span class="pbs-qty-control__value" data-qty-value>1</span>
                                    <button type="button" class="pbs-qty-control__btn pbs-qty-control__btn--inc" data-qty-inc aria-label="Increase quantity">+</button>
                                </div>

                                <a href="/bulk-quote?item=<?= urlencode($product['title']) ?>" class="pbs-product-card__bulk-link">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                        <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                                    </svg>
                                    <span>Bulk quote &rarr;</span>
                                </a>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <div class="pbs-shop-empty" id="pbsShopEmpty">
                    No equipment matched your search. Try another sport category or keyword.
                </div>

                <!-- Team Banner -->
                <div class="pbs-edit__team-banner">
                    <div class="pbs-edit__team-left">
                        <svg class="pbs-edit__team-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                        <span class="pbs-edit__team-divider" aria-hidden="true"></span>
                        <h3 class="pbs-edit__team-title">
                            Buying For <span>A Team?</span>
                        </h3>
                    </div>

                    <p class="pbs-edit__team-desc">
                        Get special pricing, bulk availability and custom support for clubs, schools and institutions.
                    </p>

                    <a href="/bulk-quote" class="pbs-edit__team-cta">
                        <span>Request a Bulk Quote</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/cart.js" defer></script>
    <script>
    (function () {
        const grid = document.getElementById('pbsShopGrid');
        if (!grid) return;

        const cards = Array.from(grid.querySelectorAll('.pbs-product-card'));
        const filterBtns = document.querySelectorAll('[data-shop-filter]');
        const modeBtns = document.querySelectorAll('[data-shop-mode]');
        const searchInput = document.getElementById('pbsShopSearch');
        const sortSelect = document.getElementById('pbsShopSort');
        const emptyState = document.getElementById('pbsShopEmpty');
        const cartCountEl = document.getElementById('pbsShopCartCount');

        let activeFilter = <?= json_encode($initialCategory) ?>;
        let activeMode = 'retail';
        if (cartCountEl) {
            cartCountEl.textContent = String(Number(window.localStorage.getItem('pbs_cart_count') || 0));
        }

        function renderShop() {
            const query = searchInput ? searchInput.value.trim().toLowerCase() : '';
            let visibleCount = 0;

            cards.forEach(function (card) {
                const cat = card.dataset.category;
                const title = card.dataset.title;

                const matchesCat = activeFilter === 'all' || cat === activeFilter;
                const matchesSearch = !query || title.includes(query) || cat.includes(query);
                const visible = matchesCat && matchesSearch;

                card.classList.toggle('is-hidden', !visible);
                if (visible) visibleCount++;

                const priceEl = card.querySelector('[data-price-el]');
                if (priceEl) {
                    const raw = activeMode === 'bulk' ? card.dataset.bulkPrice : card.dataset.price;
                    priceEl.textContent = '\u20B9' + Number(raw).toLocaleString('en-IN');
                }
            });

            if (emptyState) {
                emptyState.classList.toggle('is-visible', visibleCount === 0);
            }
        }

        filterBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                filterBtns.forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                activeFilter = btn.dataset.shopFilter;
                renderShop();
            });
        });

        modeBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                modeBtns.forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                activeMode = btn.dataset.shopMode;
                renderShop();
            });
        });

        if (searchInput) {
            searchInput.addEventListener('input', renderShop);
        }

        if (sortSelect) {
            sortSelect.addEventListener('change', function () {
                const val = sortSelect.value;
                const sorted = cards.slice().sort(function (a, b) {
                    if (val === 'price-asc') return Number(a.dataset.price) - Number(b.dataset.price);
                    if (val === 'price-desc') return Number(b.dataset.price) - Number(a.dataset.price);
                    if (val === 'reviews') return Number(b.dataset.reviews) - Number(a.dataset.reviews);
                    return 0;
                });
                sorted.forEach(function (card) { grid.appendChild(card); });
            });
        }

        grid.querySelectorAll('.pbs-product-card__wishlist').forEach(function (btn) {
            btn.addEventListener('click', function () {
                btn.classList.toggle('is-liked');
            });
        });
    })();
    </script>

</body>
</html>
