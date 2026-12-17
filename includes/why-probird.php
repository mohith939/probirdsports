<?php
/**
 * ProBird Sports - Cinematic Trust Section ("Why ProBird Sports")
 *
 * Backend-compatible template:
 * Pass $whyProbirdData (array) before including this file to supply
 * database/CMS values. Falls back to data/why-probird.php.
 */

$basePath = $basePath ?? '';

if (!isset($whyProbirdData) || !is_array($whyProbirdData)) {
    $whyProbirdData = require __DIR__ . '/../data/why-probird.php';
}

if (!function_exists('pbsWhyRenderPillarIcon')) {
    /**
     * Render a dual-tone sports SVG icon by backend key, inline SVG, or image URL.
     */
    function pbsWhyRenderPillarIcon(string $icon, string $basePath = ''): string
    {
        $trimmed = trim($icon);

        if (str_starts_with($trimmed, '<svg')) {
            return $trimmed;
        }
        if (preg_match('/\.(svg|png|jpe?g|webp|avif)$/i', $trimmed)) {
            $src = preg_match('/^https?:\/\//i', $trimmed) ? $trimmed : $basePath . ltrim($trimmed, '/');
            return '<img src="' . htmlspecialchars($src, ENT_QUOTES, 'UTF-8') . '" alt="" loading="lazy" decoding="async">';
        }

        return match ($trimmed) {
            'trophy' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M9 5h14v7a7 7 0 0 1-14 0V5Z" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                <path d="M9 7H5.5A2.5 2.5 0 0 0 3 9.5v.5A3.5 3.5 0 0 0 6.5 13.5H9" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M23 7h3.5A2.5 2.5 0 0 1 29 9.5v.5a3.5 3.5 0 0 1-3.5 3.5H23" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M16 19v5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M10.5 27h11l-1.2-3h-8.6l-1.2 3Z" fill="#E50920" stroke="#E50920" stroke-width="1.5" stroke-linejoin="round"/>
                <path d="M16 8.5l1 2 2.2.3-1.6 1.5.4 2.2-2-1-2 1 .4-2.2-1.6-1.5 2.2-.3 1-2Z" fill="#E50920"/>
            </svg>',

            'layers' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M16 4 4 10l12 6 12-6-12-6Z" fill="rgba(229,9,32,0.22)" stroke="#E50920" stroke-width="2" stroke-linejoin="round"/>
                <path d="M4 16l12 6 12-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M4 22l12 6 12-6" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>',

            'shield-check' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M16 3 5 7.5v8.2c0 6.8 4.7 11.7 11 13.3 6.3-1.6 11-6.5 11-13.3V7.5L16 3Z" fill="rgba(229,9,32,0.14)" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                <path d="M11.2 16.2 14.5 19.5 21.2 12.5" stroke="#E50920" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>',

            'bolt' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <circle cx="16" cy="16" r="12" stroke="currentColor" stroke-width="1.6" stroke-dasharray="4 3" opacity="0.5"/>
                <path d="M17.5 4 8 17.5h7.2L14 28l10-13.5h-7.2L17.5 4Z" fill="rgba(229,9,32,0.22)" stroke="#E50920" stroke-width="2" stroke-linejoin="round"/>
            </svg>',

            'whatsapp' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M16 4a11.5 11.5 0 0 0-9.9 17.4L4.5 27.5l6.3-1.6A11.5 11.5 0 1 0 16 4Z" fill="rgba(229,9,32,0.14)" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                <path d="M12.2 11.5c.3 2.5 2.4 5.2 5.4 6.4l1.7-1.1c.4-.2.9-.1 1.2.2l1.4 1.4c.3.4.3.9-.1 1.2-.9.8-2.2 1.2-3.4 1-3.9-.8-7.2-4.1-8-8-.2-1.2.2-2.5 1-3.4.3-.4.8-.4 1.2-.1l1.4 1.4c.3.3.4.8.2 1.2l-1 1.8Z" fill="#E50920"/>
                <circle cx="25" cy="7" r="3" fill="#E50920"/>
            </svg>',

            'cube' => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <path d="M16 3.5 27 9.8v12.4L16 28.5 5 22.2V9.8L16 3.5Z" fill="rgba(255,255,255,0.04)" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                <path d="M5 9.8 16 16l11-6.2" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/>
                <path d="M16 16v12.5" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
                <path d="M10.5 6.6 21.5 12.9" stroke="#E50920" stroke-width="2.4" stroke-linecap="round"/>
            </svg>',

            default => '<svg viewBox="0 0 32 32" fill="none" aria-hidden="true">
                <circle cx="16" cy="16" r="11" stroke="currentColor" stroke-width="2"/>
                <polyline points="16 10 16 16 20 18" stroke="#E50920" stroke-width="2.2" stroke-linecap="round"/>
            </svg>',
        };
    }
}

$eyebrow      = (string) ($whyProbirdData['eyebrow'] ?? 'Why ProBird Sports');
$headingLines = $whyProbirdData['heading_lines'] ?? [];
$heroImage    = $whyProbirdData['hero_image'] ?? [];
$pillars      = array_values($whyProbirdData['pillars'] ?? []);
$cta          = $whyProbirdData['cta'] ?? ['label' => 'Talk to Our Team', 'url' => 'contact.php'];

$imgSrc  = $basePath . ltrim((string) ($heroImage['src'] ?? 'section4bg.jpeg'), '/');
$imgWebp = !empty($heroImage['webp']) ? $basePath . ltrim((string) $heroImage['webp'], '/') : null;
$imgAvif = !empty($heroImage['avif']) ? $basePath . ltrim((string) $heroImage['avif'], '/') : null;
$imgAlt  = (string) ($heroImage['alt'] ?? 'ProBird Sports warehouse');

$totalPillars = count($pillars);
$ctaUrl       = (string) ($cta['url'] ?? 'contact.php');
$ctaHref      = preg_match('/^https?:\/\//i', $ctaUrl) ? $ctaUrl : $basePath . ltrim($ctaUrl, '/');
?>
<section class="pbs-trust" id="why-probird" data-pbs-trust aria-label="<?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?>">
    <!-- Background Warehouse Photograph -->
    <div class="pbs-trust__media" data-trust-media aria-hidden="true">
        <picture class="pbs-trust__picture">
            <?php if ($imgAvif): ?>
                <source srcset="<?= htmlspecialchars($imgAvif, ENT_QUOTES, 'UTF-8') ?>" type="image/avif">
            <?php endif; ?>
            <?php if ($imgWebp): ?>
                <source srcset="<?= htmlspecialchars($imgWebp, ENT_QUOTES, 'UTF-8') ?>" type="image/webp">
            <?php endif; ?>
            <img
                src="<?= htmlspecialchars($imgSrc, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($imgAlt, ENT_QUOTES, 'UTF-8') ?>"
                class="pbs-trust__bg-img"
                loading="lazy"
                decoding="async"
            >
        </picture>
    </div>

    <!-- Editorial Lighting Scrims -->
    <div class="pbs-trust__scrim" aria-hidden="true"></div>

    <div class="pbs-trust__container">
        <!-- A. Cinematic Hero Headline -->
        <header class="pbs-trust__header">
            <div class="pbs-trust__eyebrow" data-trust-eyebrow>
                <span class="pbs-trust__eyebrow-line" aria-hidden="true"></span>
                <span><?= htmlspecialchars($eyebrow, ENT_QUOTES, 'UTF-8') ?></span>
            </div>

            <h2 class="pbs-trust__title">
                <?php foreach ($headingLines as $lIdx => $line): ?>
                    <?php $isAccent = !empty($line['accent']); ?>
                    <span class="pbs-trust__title-mask">
                        <span
                            class="pbs-trust__title-line <?= $isAccent ? 'pbs-trust__title-line--accent' : '' ?>"
                            style="--line-delay: <?= $lIdx * 110 ?>ms;"
                            data-trust-headline
                        >
                            <?= htmlspecialchars((string) ($line['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </span>
                <?php endforeach; ?>
            </h2>

            <!-- Red Accent Underline SVG -->
            <svg class="pbs-trust__swoosh" viewBox="0 0 320 18" fill="none" aria-hidden="true">
                <path
                    data-trust-swoosh
                    d="M2 13C78 5 186 2 318 6"
                    stroke="#E50920"
                    stroke-width="3"
                    stroke-linecap="round"
                />
            </svg>
        </header>

        <!-- B. Six Trust Pillars + C. Signature Red Connection Path -->
        <?php if ($totalPillars > 0): ?>
            <div class="pbs-trust__pillars-wrap" data-trust-pillars-wrap>
                <!-- Mobile Vertical Connection Path -->
                <svg class="pbs-trust__vpath" viewBox="0 0 12 400" preserveAspectRatio="none" aria-hidden="true">
                    <line x1="6" y1="0" x2="6" y2="400" class="pbs-trust__vpath-base" />
                    <line x1="6" y1="0" x2="6" y2="400" class="pbs-trust__vpath-active" data-trust-vpath />
                </svg>

                <div class="pbs-trust__grid" style="--pillar-count: <?= $totalPillars ?>;">
                    <?php foreach ($pillars as $index => $pillar): ?>
                        <?php
                        $num  = (string) ($pillar['number'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT));
                        $icon = (string) ($pillar['icon'] ?? 'trophy');
                        ?>
                        <article
                            class="pbs-pillar"
                            data-trust-pillar
                            data-pillar-index="<?= (int) $index ?>"
                            data-icon-type="<?= htmlspecialchars($icon, ENT_QUOTES, 'UTF-8') ?>"
                            tabindex="0"
                        >
                            <div class="pbs-pillar__badge-wrap">
                                <span class="pbs-pillar__badge" data-trust-badge>
                                    <?= htmlspecialchars($num, ENT_QUOTES, 'UTF-8') ?>
                                </span>
                            </div>

                            <div class="pbs-pillar__inner">
                                <span class="pbs-pillar__edge" aria-hidden="true"></span>

                                <div class="pbs-pillar__icon-ring" data-trust-icon aria-hidden="true">
                                    <?= pbsWhyRenderPillarIcon($icon, $basePath) ?>
                                </div>

                                <h3 class="pbs-pillar__title">
                                    <?= htmlspecialchars((string) ($pillar['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </h3>

                                <span class="pbs-pillar__dash" aria-hidden="true"></span>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- Signature Curved SVG Connection Path (Desktop) -->
                <div class="pbs-trust__arc-wrap" aria-hidden="true">
                    <svg class="pbs-trust__arc" viewBox="0 0 1200 64" fill="none" preserveAspectRatio="none">
                        <defs>
                            <filter id="pbsScanGlow" x="-20%" y="-80%" width="140%" height="260%">
                                <feGaussianBlur stdDeviation="2.5" result="blur"/>
                                <feMerge>
                                    <feMergeNode in="blur"/>
                                    <feMergeNode in="SourceGraphic"/>
                                </feMerge>
                            </filter>
                        </defs>
                        <!-- Base subtle dark-red track -->
                        <path
                            d="M 40 48 Q 600 -4 1160 48"
                            class="pbs-trust__arc-base"
                        />
                        <!-- Progressive reveal red path -->
                        <path
                            d="M 40 48 Q 600 -4 1160 48"
                            class="pbs-trust__arc-active"
                            data-trust-arc-active
                        />
                        <!-- Traveling scanning highlight -->
                        <path
                            d="M 40 48 Q 600 -4 1160 48"
                            class="pbs-trust__arc-scan"
                            filter="url(#pbsScanGlow)"
                            data-trust-arc-scan
                        />
                        <!-- Node markers aligned under each pillar -->
                        <?php for ($i = 0; $i < $totalPillars; $i++): ?>
                            <?php
                            $t  = $totalPillars > 1 ? ($i + 0.5) / $totalPillars : 0.5;
                            $mt = 1 - $t;
                            $nx = $mt * $mt * 40 + 2 * $mt * $t * 600 + $t * $t * 1160;
                            $ny = $mt * $mt * 48 + 2 * $mt * $t * (-4) + $t * $t * 48;
                            ?>
                            <circle
                                cx="<?= round($nx, 2) ?>"
                                cy="<?= round($ny, 2) ?>"
                                r="5"
                                class="pbs-trust__arc-node"
                                data-trust-node="<?= $i ?>"
                            />
                        <?php endfor; ?>
                    </svg>
                </div>
            </div>
        <?php endif; ?>

        <!-- D. Final CTA -->
        <?php if (!empty($cta['label'])): ?>
            <div class="pbs-trust__cta-row" data-trust-cta-wrap>
                <span class="pbs-trust__cta-slashes" aria-hidden="true">//</span>
                <a href="<?= htmlspecialchars($ctaHref, ENT_QUOTES, 'UTF-8') ?>" class="pbs-trust__cta" data-trust-cta>
                    <span class="pbs-trust__cta-text">
                        <?= htmlspecialchars((string) $cta['label'], ENT_QUOTES, 'UTF-8') ?>
                    </span>
                    <svg class="pbs-trust__cta-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"></line>
                        <polyline points="12 5 19 12 12 19"></polyline>
                    </svg>
                </a>
                <span class="pbs-trust__cta-slashes" aria-hidden="true">//</span>
            </div>
        <?php endif; ?>
    </div>
</section>
