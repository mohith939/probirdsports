<?php
/**
 * ProBird Sports - Reusable Navbar Component
 *
 * Optional variables before including:
 * - $activePage (string): 'home' | 'products' | 'about' | 'contact'
 * - $basePath   (string): Prefix for relative URLs (e.g. '../' from subdirectories)
 */

$basePath = $basePath ?? '';

if (!isset($activePage)) {
    $currentScript = basename($_SERVER['PHP_SELF'] ?? 'index.php', '.php');
    $activePage = match ($currentScript) {
        'index', 'home' => 'home',
        'shop', 'products' => 'shop',
        'about', 'about-us' => 'about',
        'contact'       => 'contact',
        default         => 'home',
    };
}
?>
<header class="pbs-navbar">
    <div class="pbs-navbar__container">
        <!-- Brand Logo -->
        <a href="<?= htmlspecialchars($basePath ?: '/', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__brand" aria-label="ProBird Sports Home">
            <img
                src="<?= htmlspecialchars($basePath . 'Probirdsports%20logo.png', ENT_QUOTES, 'UTF-8') ?>"
                alt="ProBird Sports"
                class="pbs-navbar__logo"
            >
        </a>

        <!-- Mobile Menu Toggle -->
        <button
            type="button"
            class="pbs-navbar__toggle"
            aria-label="Toggle navigation menu"
            aria-expanded="false"
            id="pbsNavToggle"
        >
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="3" y1="6" x2="21" y2="6"></line>
                <line x1="3" y1="12" x2="21" y2="12"></line>
                <line x1="3" y1="18" x2="21" y2="18"></line>
            </svg>
        </button>

        <!-- Navigation + CTA Wrapper -->
        <div class="pbs-navbar__menu" id="pbsNavMenu">
            <nav aria-label="Primary Navigation">
                <ul class="pbs-navbar__nav">
                    <li class="pbs-navbar__item">
                        <a
                            href="<?= htmlspecialchars($basePath ?: '/', ENT_QUOTES, 'UTF-8') ?>"
                            class="pbs-navbar__link <?= $activePage === 'home' ? 'is-active' : '' ?>"
                        >
                            Home
                        </a>
                    </li>

                    <li class="pbs-navbar__item pbs-navbar__item--dropdown" id="pbsProductsDropdown">
                        <button
                            type="button"
                            class="pbs-navbar__link <?= ($activePage === 'shop' || $activePage === 'products') ? 'is-active' : '' ?>"
                            aria-expanded="false"
                            aria-haspopup="true"
                        >
                            <span>Shop</span>
                            <svg class="pbs-navbar__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                                <polyline points="6 9 12 15 18 9"></polyline>
                            </svg>
                        </button>
                        <ul class="pbs-navbar__dropdown" role="menu">
                            <li><a href="<?= htmlspecialchars($basePath . 'shop', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__dropdown-link">All Equipment</a></li>
                            <li><a href="<?= htmlspecialchars($basePath . 'shop?category=cricket', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__dropdown-link">Cricket</a></li>
                            <li><a href="<?= htmlspecialchars($basePath . 'shop?category=football', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__dropdown-link">Football</a></li>
                            <li><a href="<?= htmlspecialchars($basePath . 'shop?category=basketball', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__dropdown-link">Basketball</a></li>
                            <li><a href="<?= htmlspecialchars($basePath . 'shop?category=badminton', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__dropdown-link">Badminton</a></li>
                            <li><a href="<?= htmlspecialchars($basePath . 'shop?category=tennis', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__dropdown-link">Tennis</a></li>
                            <li><a href="<?= htmlspecialchars($basePath . 'shop?category=fitness', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__dropdown-link">Fitness</a></li>
                        </ul>
                    </li>

                    <li class="pbs-navbar__item">
                        <a
                            href="<?= htmlspecialchars($basePath . 'about', ENT_QUOTES, 'UTF-8') ?>"
                            class="pbs-navbar__link <?= $activePage === 'about' ? 'is-active' : '' ?>"
                        >
                            About Us
                        </a>
                    </li>

                    <li class="pbs-navbar__item">
                        <a
                            href="<?= htmlspecialchars($basePath . 'contact', ENT_QUOTES, 'UTF-8') ?>"
                            class="pbs-navbar__link <?= $activePage === 'contact' ? 'is-active' : '' ?>"
                        >
                            Contact
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Right CTA & Cart Icon -->
            <div class="pbs-navbar__actions">
                <a href="<?= htmlspecialchars($basePath . 'contact', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__cta">
                    <svg class="pbs-navbar__cta-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span>Request a Bulk Quote</span>
                </a>

                <a href="<?= htmlspecialchars($basePath . 'cart', ENT_QUOTES, 'UTF-8') ?>" class="pbs-navbar__cart" aria-label="View shopping cart">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <circle cx="9" cy="21" r="1"></circle>
                        <circle cx="20" cy="21" r="1"></circle>
                        <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"></path>
                    </svg>
                    <span class="pbs-navbar__cart-badge" id="pbsNavCartCount">0</span>
                </a>
            </div>
        </div>
    </div>
</header>

<script>
(function () {
    const navToggle = document.getElementById('pbsNavToggle');
    const navMenu = document.getElementById('pbsNavMenu');
    const productsDropdown = document.getElementById('pbsProductsDropdown');

    if (navToggle && navMenu) {
        navToggle.addEventListener('click', function () {
            const isOpen = navMenu.classList.toggle('is-open');
            navToggle.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });
    }

    if (productsDropdown) {
        const trigger = productsDropdown.querySelector('button');
        trigger.addEventListener('click', function (e) {
            e.stopPropagation();
            const isOpen = productsDropdown.classList.toggle('is-open');
            trigger.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        });

        document.addEventListener('click', function (e) {
            if (!productsDropdown.contains(e.target)) {
                productsDropdown.classList.remove('is-open');
                trigger.setAttribute('aria-expanded', 'false');
            }
        });
    }

    const navCartCount = document.getElementById('pbsNavCartCount');
    function syncNavCart() {
        if (!navCartCount) return;
        const count = Number(window.localStorage.getItem('pbs_cart_count') || 0);
        navCartCount.textContent = String(count);
    }
    syncNavCart();
    window.addEventListener('pbs:cart-updated', syncNavCart);
})();
</script>
