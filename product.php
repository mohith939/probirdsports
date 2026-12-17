<?php
$activePage = 'shop';
$basePath = '/';

require_once __DIR__ . '/includes/storefront-data.php';

use Nutronyx\Services\ProductService;

$allProducts = pbsGetStorefrontProducts();
$requestedKey = trim((string) ($_GET['slug'] ?? $_GET['id'] ?? ''));

$rawProduct = $requestedKey !== '' ? pbsFindProductBySlugOrId($requestedKey) : null;
if (!$rawProduct && !empty($allProducts)) {
    $rawProduct = ProductService::getProduct($allProducts[0]['id'], false);
}

if ($rawProduct) {
    $variants = $rawProduct['variants'] ?? [];
    $firstVar = $variants[0] ?? null;
    $priceRupees = $firstVar ? (int) round(((int) $firstVar['price_amount']) / 100) : 999;
    $compareRupees = ($firstVar && !empty($firstVar['compare_at_amount']))
        ? (int) round(((int) $firstVar['compare_at_amount']) / 100)
        : (int) round($priceRupees * 1.18);

    $product = [
        'id'          => (string) $rawProduct['id'],
        'title'       => (string) $rawProduct['title'],
        'category'    => (string) ($rawProduct['category_name'] ?? 'Equipment'),
        'catSlug'     => strtolower(preg_replace('/[^a-z0-9]+/i', '-', (string) ($rawProduct['category_name'] ?? 'equipment'))),
        'description' => (string) ($rawProduct['description'] ?: 'Pro-grade equipment engineered for match play, academies, schools and institutional bulk supply.'),
        'image'       => (string) ($rawProduct['image_url'] ?: 'Cricket.jpeg'),
        'sku'         => (string) ($firstVar['sku'] ?? 'PBS-STD-01'),
        'price'       => $priceRupees,
        'compare'     => $compareRupees,
        'weight'      => (int) ($firstVar['weight_grams'] ?? 500),
        'variants'    => $variants,
    ];
} else {
    $product = [
        'id'          => 'prod_pbs_1',
        'title'       => 'English Willow Cricket Bat',
        'category'    => 'Cricket',
        'catSlug'     => 'cricket',
        'description' => 'Hand-selected Grade-A English willow bat built for match-level stroke play and institutional durability.',
        'image'       => 'Cricket.jpeg',
        'sku'         => 'PBS-CRI-01',
        'price'       => 3499,
        'compare'     => 3999,
        'weight'      => 1180,
        'variants'    => [],
    ];
}

$relatedProducts = array_slice(
    array_values(array_filter($allProducts, static fn(array $p): bool => $p['id'] !== $product['id'])),
    0,
    4
);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <base href="/">
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?> | ProBird Sports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/equipment-edit.css">
    <link rel="stylesheet" href="assets/css/product.css">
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

    <main class="pbs-product-page">
        <div class="pbs-product-container">
            <!-- Breadcrumb -->
            <nav class="pbs-breadcrumb" aria-label="Breadcrumb">
                <a href="index.php">Home</a>
                <span>/</span>
                <a href="shop.php">Shop</a>
                <span>/</span>
                <a href="shop.php?category=<?= urlencode($product['catSlug']) ?>">
                    <?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?>
                </a>
                <span>/</span>
                <span class="pbs-breadcrumb__current"><?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?></span>
            </nav>

            <!-- Product Split -->
            <div class="pbs-product-split pbs-product-card" data-product-id="<?= htmlspecialchars($product['id'], ENT_QUOTES, 'UTF-8') ?>" style="background: transparent; border: none; overflow: visible;">
                <div class="pbs-product-gallery">
                    <img
                        src="<?= htmlspecialchars($product['image'], ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>"
                        class="pbs-product-gallery__img"
                    >
                </div>

                <div>
                    <div class="pbs-product-info__eyebrow">
                        <span class="pbs-product-info__eyebrow-line" aria-hidden="true"></span>
                        <span><?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?></span>
                    </div>

                    <h1 class="pbs-product-info__title">
                        <?= htmlspecialchars($product['title'], ENT_QUOTES, 'UTF-8') ?>
                    </h1>

                    <div class="pbs-product-info__meta">
                        <span class="pbs-product-card__stars" aria-label="5 out of 5 stars">
                            <?php for ($i = 0; $i < 5; $i++): ?>
                                <svg viewBox="0 0 24 24"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon></svg>
                            <?php endfor; ?>
                        </span>
                        <span class="pbs-product-card__stock">
                            <span class="pbs-product-card__stock-dot" aria-hidden="true"></span>
                            <span>In Stock</span>
                        </span>
                    </div>

                    <div class="pbs-product-info__price-wrap">
                        <span class="pbs-product-info__price" id="pbsPriceDisplay">
                            &#8377;<?= number_format($product['price']) ?>
                        </span>
                        <?php if ($product['compare'] > $product['price']): ?>
                            <span class="pbs-product-info__compare">
                                &#8377;<?= number_format($product['compare']) ?>
                            </span>
                        <?php endif; ?>
                    </div>

                    <p class="pbs-product-info__desc">
                        <?= htmlspecialchars($product['description'], ENT_QUOTES, 'UTF-8') ?>
                    </p>

                    <?php if (!empty($product['variants'])): ?>
                        <div class="pbs-product-variants">
                            <span class="pbs-product-variants__label">Specification / Variant</span>
                            <div class="pbs-product-variants__list">
                                <?php foreach ($product['variants'] as $vIdx => $var): ?>
                                    <?php $vPrice = (int) round(((int) $var['price_amount']) / 100); ?>
                                    <button
                                        type="button"
                                        class="pbs-variant-pill <?= $vIdx === 0 ? 'is-active' : '' ?>"
                                        data-variant-price="<?= $vPrice ?>"
                                        data-variant-sku="<?= htmlspecialchars((string) $var['sku'], ENT_QUOTES, 'UTF-8') ?>"
                                    >
                                        <?= htmlspecialchars((string) $var['title'], ENT_QUOTES, 'UTF-8') ?>
                                    </button>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endif; ?>

                    <div class="pbs-product-actions">
                        <div>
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
                        </div>

                        <a href="/bulk-quote?item=<?= urlencode($product['title']) ?>" class="pbs-product-bulk-btn">
                            <span>Bulk Order &rarr;</span>
                        </a>
                    </div>

                    <div class="pbs-product-specs">
                        <div class="pbs-product-spec">
                            <span class="pbs-product-spec__k">Category</span>
                            <span class="pbs-product-spec__v"><?= htmlspecialchars($product['category'], ENT_QUOTES, 'UTF-8') ?></span>
                        </div>
                        <div class="pbs-product-spec">
                            <span class="pbs-product-spec__k">Weight</span>
                            <span class="pbs-product-spec__v"><?= (int) $product['weight'] ?>g</span>
                        </div>
                        <div class="pbs-product-spec">
                            <span class="pbs-product-spec__k">Supply Mode</span>
                            <span class="pbs-product-spec__v">Retail &amp; Bulk B2B</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Related Equipment -->
            <?php if (!empty($relatedProducts)): ?>
                <section aria-label="Related Equipment">
                    <h2 class="pbs-related__title">More <span>Equipment</span></h2>
                    <div class="pbs-edit__grid">
                        <?php foreach ($relatedProducts as $rel): ?>
                            <article class="pbs-product-card" data-product-id="<?= htmlspecialchars($rel['id'], ENT_QUOTES, 'UTF-8') ?>">
                                <a href="/product/<?= rawurlencode((string) ($rel['slug'] ?: $rel['id'])) ?>" class="pbs-product-card__media" style="display:block;">
                                    <img
                                        src="<?= htmlspecialchars($rel['image'], ENT_QUOTES, 'UTF-8') ?>"
                                        alt="<?= htmlspecialchars($rel['title'], ENT_QUOTES, 'UTF-8') ?>"
                                        class="pbs-product-card__image"
                                        loading="lazy"
                                        decoding="async"
                                    >
                                </a>
                                <div class="pbs-product-card__body">
                                    <div class="pbs-product-card__cat">
                                        <span class="pbs-product-card__cat-line" aria-hidden="true"></span>
                                        <span><?= htmlspecialchars($rel['catLabel'], ENT_QUOTES, 'UTF-8') ?></span>
                                    </div>
                                    <h3 class="pbs-product-card__title">
                                        <a href="/product/<?= rawurlencode((string) ($rel['slug'] ?: $rel['id'])) ?>" style="color:inherit;text-decoration:none;">
                                            <?= htmlspecialchars($rel['title'], ENT_QUOTES, 'UTF-8') ?>
                                        </a>
                                    </h3>
                                    <div class="pbs-product-card__price-row" style="margin-top:auto;">
                                        <span class="pbs-product-card__price">&#8377;<?= number_format($rel['price']) ?></span>
                                        <span class="pbs-product-card__stock">
                                            <span class="pbs-product-card__stock-dot" aria-hidden="true"></span>
                                            <span>In Stock</span>
                                        </span>
                                    </div>
                                    <button type="button" class="pbs-product-card__cart-btn" data-cart-btn>
                                        <span>Add to Cart</span>
                                    </button>
                                    <div class="pbs-qty-control" data-qty-control aria-label="Quantity selector">
                                        <button type="button" class="pbs-qty-control__btn" data-qty-dec aria-label="Decrease quantity">&minus;</button>
                                        <span class="pbs-qty-control__value" data-qty-value>1</span>
                                        <button type="button" class="pbs-qty-control__btn pbs-qty-control__btn--inc" data-qty-inc aria-label="Increase quantity">+</button>
                                    </div>
                                </div>
                            </article>
                        <?php endforeach; ?>
                    </div>
                </section>
            <?php endif; ?>
        </div>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/cart.js" defer></script>
    <script>
    (function () {
        const variantBtns = document.querySelectorAll('.pbs-variant-pill');
        const priceEl = document.getElementById('pbsPriceDisplay');

        variantBtns.forEach(function (btn) {
            btn.addEventListener('click', function () {
                variantBtns.forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                if (priceEl && btn.dataset.variantPrice) {
                    priceEl.textContent = '\u20B9' + Number(btn.dataset.variantPrice).toLocaleString('en-IN');
                }
            });
        });
    })();
    </script>

</body>
</html>
