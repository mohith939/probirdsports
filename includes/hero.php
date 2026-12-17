<?php
/**
 * ProBird Sports - Hero Section
 *
 * Optional variable before including:
 * - $basePath (string): Prefix for relative URLs (e.g. '../' from subdirectories)
 */

$basePath = $basePath ?? '';
?>
<section class="pbs-hero" aria-label="ProBird Sports Hero">
    <div class="pbs-hero__container">
        <div class="pbs-hero__content">
            <div class="pbs-hero__eyebrow">
                <span class="pbs-hero__eyebrow-line" aria-hidden="true"></span>
                <span class="pbs-hero__eyebrow-text">
                    Play Strong. Fly High.
                    <span class="pbs-hero__eyebrow-sep">/</span>
                    <span class="pbs-hero__eyebrow-accent">Bulk B2B Supply</span>
                </span>
            </div>

            <h1 class="pbs-hero__title">
                Equip Your
                <span class="pbs-hero__title-accent">Next Win.</span>
            </h1>

            <p class="pbs-hero__subtitle">
                Sports equipment for teams, institutions, and businesses.
                Request wholesale quotations across cricket, football, basketball,
                badminton, and athletic conditioning.
            </p>

            <div class="pbs-hero__actions">
                <a href="<?= htmlspecialchars($basePath . 'bulk-quote', ENT_QUOTES, 'UTF-8') ?>" class="pbs-hero__btn pbs-hero__btn--primary">
                    <svg class="pbs-hero__btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"></path>
                    </svg>
                    <span>Request a Bulk Quote</span>
                    <svg class="pbs-hero__btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>

                <a href="<?= htmlspecialchars($basePath . 'shop.php', ENT_QUOTES, 'UTF-8') ?>" class="pbs-hero__btn pbs-hero__btn--secondary">
                    <span>Explore Shop</span>
                    <svg class="pbs-hero__btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
            </div>
        </div>
    </div>
</section>
