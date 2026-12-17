<?php
/**
 * ProBird Sports - The ProBird Equipment Edit (Section 5)
 *
 * Optional variable before including:
 * - $basePath (string): Prefix for relative URLs (e.g. '../' from subdirectories)
 */

$basePath = $basePath ?? '';

require_once __DIR__ . '/storefront-data.php';
$products = pbsGetStorefrontProducts();
if (empty($products)) {
    $products = [
    [
        'id'       => 1,
        'category' => 'cricket',
        'catLabel' => 'Cricket',
        'title'    => 'English Willow Cricket Bat',
        'rating'   => 5,
        'reviews'  => 248,
        'price'    => 3499,
        'bulkPrice'=> 2799,
        'image'    => 'Cricket.jpeg',
        'featured' => true,
    ],
    [
        'id'       => 2,
        'category' => 'football',
        'catLabel' => 'Football',
        'title'    => 'Match Football',
        'rating'   => 5,
        'reviews'  => 176,
        'price'    => 899,
        'bulkPrice'=> 699,
        'image'    => 'Football.jpeg',
        'featured' => true,
    ],
    [
        'id'       => 3,
        'category' => 'basketball',
        'catLabel' => 'Basketball',
        'title'    => 'Indoor Basketball',
        'rating'   => 5,
        'reviews'  => 132,
        'price'    => 1299,
        'bulkPrice'=> 999,
        'image'    => 'Basketball.jpeg',
        'featured' => true,
    ],
    [
        'id'       => 4,
        'category' => 'badminton',
        'catLabel' => 'Badminton',
        'title'    => 'Graphite Badminton Racket',
        'rating'   => 5,
        'reviews'  => 89,
        'price'    => 1899,
        'bulkPrice'=> 1499,
        'image'    => 'Badmintion.jpeg',
        'featured' => true,
    ],
    [
        'id'       => 5,
        'category' => 'tennis',
        'catLabel' => 'Tennis',
        'title'    => 'Pro Tour Tennis Racket',
        'rating'   => 5,
        'reviews'  => 94,
        'price'    => 2499,
        'bulkPrice'=> 1999,
        'image'    => 'Tennis.jpeg',
        'featured' => false,
    ],
    [
        'id'       => 6,
        'category' => 'fitness',
        'catLabel' => 'Fitness',
        'title'    => 'Cast Iron Kettlebell Set',
        'rating'   => 5,
        'reviews'  => 112,
        'price'    => 2199,
        'bulkPrice'=> 1749,
        'image'    => 'Fitness.jpeg',
        'featured' => false,
    ],
];
}
?>
<section class="pbs-edit" id="equipment-edit" aria-label="The ProBird Equipment Edit">
    <div class="pbs-edit__container">
        <!-- Header Row -->
        <div class="pbs-edit__top">
            <div>
                <div class="pbs-edit__eyebrow">
                    <span class="pbs-edit__eyebrow-line" aria-hidden="true"></span>
                    <span>The ProBird Equipment Edit</span>
                </div>
                <h2 class="pbs-edit__title">
                    Gear Up. <span class="pbs-edit__title-accent">Game On.</span>
                </h2>
                <p class="pbs-edit__subtitle">
                    Professional sports equipment for players, clubs, schools and institutions.
                </p>
            </div>

        </div>

        <!-- Filter & Search Toolbar -->
        <div class="pbs-edit__toolbar">
            <div class="pbs-edit__filters" role="tablist" aria-label="Filter equipment by sport">
                <button type="button" class="pbs-edit__filter-btn is-active" data-filter="all">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="7" height="7"></rect>
                        <rect x="14" y="3" width="7" height="7"></rect>
                        <rect x="14" y="14" width="7" height="7"></rect>
                        <rect x="3" y="14" width="7" height="7"></rect>
                    </svg>
                    <span>All Sports</span>
                </button>
                <button type="button" class="pbs-edit__filter-btn" data-filter="cricket">Cricket</button>
                <button type="button" class="pbs-edit__filter-btn" data-filter="football">Football</button>
                <button type="button" class="pbs-edit__filter-btn" data-filter="basketball">Basketball</button>
                <button type="button" class="pbs-edit__filter-btn" data-filter="badminton">Badminton</button>
                <button type="button" class="pbs-edit__filter-btn" data-filter="tennis">Tennis</button>
                <button type="button" class="pbs-edit__filter-btn" data-filter="fitness">Fitness</button>
            </div>

            <div class="pbs-edit__controls">
                <div class="pbs-edit__search">
                    <svg class="pbs-edit__search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"></circle>
                        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
                    </svg>
                    <input
                        type="search"
                        id="pbsEditSearch"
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
                    <select id="pbsEditSort" class="pbs-edit__sort" aria-label="Sort equipment">
                        <option value="featured">Sort</option>
                        <option value="price-asc">Price: Low to High</option>
                        <option value="price-desc">Price: High to Low</option>
                        <option value="reviews">Most Reviewed</option>
                    </select>
                </div>
            </div>
        </div>

        <!-- Product Grid -->
        <div class="pbs-edit__grid" id="pbsEditGrid">
            <?php foreach ($products as $product): ?>
                <article
                    class="pbs-product-card <?= !$product['featured'] ? 'is-hidden' : '' ?>"
                    data-product-id="<?= htmlspecialchars((string) $product['id'], ENT_QUOTES, 'UTF-8') ?>"
                    data-category="<?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>"
                    data-title="<?= htmlspecialchars(strtolower($product['title']), ENT_QUOTES, 'UTF-8') ?>"
                    data-price="<?= (int) $product['price'] ?>"
                    data-bulk-price="<?= (int) $product['bulkPrice'] ?>"
                    data-reviews="<?= (int) $product['reviews'] ?>"
                    data-featured="<?= $product['featured'] ? '1' : '0' ?>"
                >
                    <div class="pbs-product-card__media">
                        <a href="<?= htmlspecialchars($basePath . 'product/' . rawurlencode((string) ($product['slug'] ?: $product['id'])), ENT_QUOTES, 'UTF-8') ?>" style="display:block;width:100%;height:100%;">
                            <img
                                src="<?= htmlspecialchars($basePath . $product['image'], ENT_QUOTES, 'UTF-8') ?>"
                                alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>"
                                class="pbs-product-card__image"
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

                        <h3 class="pbs-product-card__title">
                            <a href="<?= htmlspecialchars($basePath . 'product/' . rawurlencode((string) ($product['slug'] ?: $product['id'])), ENT_QUOTES, 'UTF-8') ?>" style="color:inherit;text-decoration:none;">
                                <?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>
                            </a>
                        </h3>

                        <div class="pbs-product-card__rating">
                            <span class="pbs-product-card__stars" aria-label="<?= (int) $product['rating'] ?> out of 5 stars">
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

                        <button type="button" class="pbs-product-card__cart-btn" data-cart-btn>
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

                        <a href="<?= htmlspecialchars($basePath . 'bulk-quote?item=' . urlencode($product['title']), ENT_QUOTES, 'UTF-8') ?>" class="pbs-product-card__bulk-link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            </svg>
                            <span>Bulk quote &rarr;</span>
                        </a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>

        <!-- Bottom Team Banner -->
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

            <a href="<?= htmlspecialchars($basePath . 'bulk-quote', ENT_QUOTES, 'UTF-8') ?>" class="pbs-edit__team-cta">
                <span>Request a Bulk Quote</span>
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
    </div>
</section>

<script>
(function () {
    const grid = document.getElementById('pbsEditGrid');
    if (!grid) return;

    const cards = Array.from(grid.querySelectorAll('.pbs-product-card'));
    const filterBtns = document.querySelectorAll('.pbs-edit__filter-btn');
    const modeBtns = document.querySelectorAll('.pbs-edit__mode-btn');
    const searchInput = document.getElementById('pbsEditSearch');
    const sortSelect = document.getElementById('pbsEditSort');

    let activeFilter = 'all';
    let activeMode = 'retail';

    function renderGrid() {
        const query = (searchInput ? searchInput.value.trim().toLowerCase() : '');

        cards.forEach(function (card) {
            const cat = card.dataset.category;
            const title = card.dataset.title;
            const isFeatured = card.dataset.featured === '1';

            let visible = true;
            if (query) {
                visible = title.includes(query) || cat.includes(query);
            } else if (activeFilter === 'all') {
                visible = isFeatured;
            } else {
                visible = cat === activeFilter;
            }

            card.classList.toggle('is-hidden', !visible);

            const priceEl = card.querySelector('[data-price-el]');
            if (priceEl) {
                const rawPrice = activeMode === 'bulk' ? card.dataset.bulkPrice : card.dataset.price;
                priceEl.textContent = '\u20B9' + Number(rawPrice).toLocaleString('en-IN');
            }
        });
    }

    filterBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            filterBtns.forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            activeFilter = btn.dataset.filter;
            renderGrid();
        });
    });

    modeBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            modeBtns.forEach(function (b) { b.classList.remove('is-active'); });
            btn.classList.add('is-active');
            activeMode = btn.dataset.mode;
            renderGrid();
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', renderGrid);
    }

    if (sortSelect) {
        sortSelect.addEventListener('change', function () {
            const val = sortSelect.value;
            const sorted = cards.slice().sort(function (a, b) {
                if (val === 'price-asc') return Number(a.dataset.price) - Number(b.dataset.price);
                if (val === 'price-desc') return Number(b.dataset.price) - Number(a.dataset.price);
                if (val === 'reviews') return Number(b.dataset.reviews) - Number(a.dataset.reviews);
                return Number(b.dataset.featured) - Number(a.dataset.featured);
            });
            sorted.forEach(function (card) { grid.appendChild(card); });
        });
    }

    grid.querySelectorAll('.pbs-product-card__wishlist').forEach(function (btn) {
        btn.addEventListener('click', function () {
            btn.classList.toggle('is-liked');
        });
    });

    // Interactive cursor spotlight & magnetic CTA on Team Banner
    const teamBanner = document.querySelector('.pbs-edit__team-banner');
    const teamCta = document.querySelector('.pbs-edit__team-cta');
    if (teamBanner) {
        teamBanner.addEventListener('mousemove', function (e) {
            const rect = teamBanner.getBoundingClientRect();
            teamBanner.style.setProperty('--mx', (e.clientX - rect.left) + 'px');
            teamBanner.style.setProperty('--my', (e.clientY - rect.top) + 'px');
        });
    }
    if (teamCta) {
        teamCta.addEventListener('mousemove', function (e) {
            const rect = teamCta.getBoundingClientRect();
            const dx = (e.clientX - rect.left - rect.width / 2) * 0.18;
            const dy = (e.clientY - rect.top - rect.height / 2) * 0.25;
            teamCta.style.transform = 'translate(' + dx + 'px, ' + dy + 'px)';
        });
        teamCta.addEventListener('mouseleave', function () {
            teamCta.style.transform = '';
        });
    }
})();
</script>
