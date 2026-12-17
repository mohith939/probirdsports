<?php
/**
 * ProBird Sports - Built for Bulk Buyers Section
 *
 * Optional variable before including:
 * - $basePath (string): Prefix for relative URLs (e.g. '../' from subdirectories)
 */

$basePath = $basePath ?? '';
?>
<section class="pbs-bulk" aria-label="Wholesale and Institutional Operations">
    <div class="pbs-bulk__container">
        <!-- Left Content Column -->
        <div class="pbs-bulk__content">
            <div class="pbs-bulk__eyebrow">
                <span class="pbs-bulk__eyebrow-line" aria-hidden="true"></span>
                <span>Wholesale &amp; Institutional Operations</span>
            </div>

            <h2 class="pbs-bulk__title">
                Built For
                <span class="pbs-bulk__title-accent">Bulk Buyers.</span>
            </h2>

            <p class="pbs-bulk__subtitle">
                Sports equipment for teams, institutions and businesses.<br>
                Quality gear. Reliable supply. Competitive wholesale pricing.
            </p>

            <div class="pbs-bulk__actions">
                <a href="<?= htmlspecialchars($basePath . 'bulk-quote', ENT_QUOTES, 'UTF-8') ?>" class="pbs-bulk__btn pbs-bulk__btn--primary">
                    <svg class="pbs-bulk__btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span>Enquire for Institutional Pricing</span>
                    <svg class="pbs-bulk__btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>

                <a href="<?= htmlspecialchars($basePath . 'about.php', ENT_QUOTES, 'UTF-8') ?>" class="pbs-bulk__btn pbs-bulk__btn--secondary">
                    <span>Learn Our Model</span>
                    <svg class="pbs-bulk__btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </div>

            <div class="pbs-bulk__features">
                <div class="pbs-bulk__feature">
                    <span class="pbs-bulk__feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        </svg>
                    </span>
                    <span class="pbs-bulk__feature-label">Reliable<br>Supply</span>
                </div>

                <div class="pbs-bulk__feature">
                    <span class="pbs-bulk__feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline>
                            <line x1="12" y1="22.08" x2="12" y2="12"></line>
                        </svg>
                    </span>
                    <span class="pbs-bulk__feature-label">Organizational<br>Purchasing</span>
                </div>

                <div class="pbs-bulk__feature">
                    <span class="pbs-bulk__feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </span>
                    <span class="pbs-bulk__feature-label">Multi-Sport<br>Coverage</span>
                </div>

                <div class="pbs-bulk__feature">
                    <span class="pbs-bulk__feature-icon" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M3 18v-6a9 9 0 0 1 18 0v6"></path>
                            <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"></path>
                        </svg>
                    </span>
                    <span class="pbs-bulk__feature-label">Dedicated<br>Support</span>
                </div>
            </div>
        </div>

        <!-- Separate Right Image Column -->
        <div class="pbs-bulk__media">
            <img
                src="<?= htmlspecialchars($basePath . 'section2bg.jpeg', ENT_QUOTES, 'UTF-8') ?>"
                alt="ProBird Sports wholesale facility and equipment racks"
                class="pbs-bulk__image"
            >
        </div>
    </div>
</section>
