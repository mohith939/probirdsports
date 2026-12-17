<?php
/**
 * ProBird Sports - Closing CTA Banner ("Let's Build Your Next Win.")
 *
 * Optional variable before including:
 * - $basePath (string): Prefix for relative URLs (e.g. '../' from subdirectories)
 */

$basePath = $basePath ?? '';
?>
<section class="pbs-cta-banner" id="cta-banner" data-pbs-cta-banner aria-label="Request a Bulk Quote">
    <div class="pbs-cta-banner__container">
        <div class="pbs-cta-banner__content">
            <div class="pbs-cta-banner__eyebrow">
                <span class="pbs-cta-banner__eyebrow-line" aria-hidden="true"></span>
                <span>Ready to Gear Up Your Organization?</span>
            </div>

            <h2 class="pbs-cta-banner__title">
                Let's Build Your
                <span class="pbs-cta-banner__title-accent">Next Win.</span>
            </h2>

            <span class="pbs-cta-banner__dash" aria-hidden="true"></span>

            <p class="pbs-cta-banner__subtitle">
                Bulk sports equipment for teams, academies, schools and retailers.
            </p>

            <div class="pbs-cta-banner__actions">
                <a href="<?= htmlspecialchars($basePath . 'bulk-quote', ENT_QUOTES, 'UTF-8') ?>" class="pbs-cta-banner__btn pbs-cta-banner__btn--primary">
                    <span>Request a Bulk Quote</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                </a>

                <a href="<?= htmlspecialchars($basePath . 'shop.php', ENT_QUOTES, 'UTF-8') ?>" class="pbs-cta-banner__btn pbs-cta-banner__btn--secondary">
                    <span>Explore Catalogue</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                </a>
            </div>

            <div class="pbs-cta-banner__trust">
                <span class="pbs-cta-banner__trust-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                        <polyline points="9 12 11 14 15 10"/>
                    </svg>
                    <span>Clear specifications</span>
                </span>

                <span class="pbs-cta-banner__trust-sep" aria-hidden="true"></span>

                <span class="pbs-cta-banner__trust-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <polygon points="12 2 2 7 12 12 22 7 12 2"/>
                        <polyline points="2 17 12 22 22 17"/>
                        <polyline points="2 12 12 17 22 12"/>
                    </svg>
                    <span>Tailored quantities</span>
                </span>

                <span class="pbs-cta-banner__trust-sep" aria-hidden="true"></span>

                <span class="pbs-cta-banner__trust-item">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 18v-6a9 9 0 0 1 18 0v6"/>
                        <path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/>
                    </svg>
                    <span>Direct enquiry</span>
                </span>
            </div>
        </div>
    </div>
</section>

<script>
(function () {
    const banner = document.querySelector('[data-pbs-cta-banner]');
    if (!banner) return;
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        banner.classList.add('is-inview');
        return;
    }
    const obs = new IntersectionObserver(function (entries) {
        entries.forEach(function (entry) {
            if (entry.isIntersecting) {
                banner.classList.add('is-inview');
                obs.disconnect();
            }
        });
    }, { threshold: 0.2 });
    obs.observe(banner);
})();
</script>
