<?php
/**
 * ProBird Sports - "Who We Serve" Interactive Split Showcase
 *
 * Backend-compatible template:
 * Pass $whoWeServeData (array) before including this file to supply
 * database/CMS values. Falls back to data/who-we-serve.php.
 */

$basePath = $basePath ?? '';

if (!isset($whoWeServeData) || !is_array($whoWeServeData)) {
    $whoWeServeData = require __DIR__ . '/../data/who-we-serve.php';
}

if (!function_exists('pbsServeRenderIcon')) {
    function pbsServeRenderIcon(string $icon, string $basePath = ''): string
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
            'school' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M22 10v6M2 10l10-5 10 5-10 5z"/>
                <path d="M6 12v5c3 3 9 3 12 0v-5"/>
            </svg>',
            'whistle' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="10" cy="14" r="5"/>
                <path d="M10 9h10l-1.5 4H14"/>
                <path d="M12 5V3M16 6l1.5-1.5M8 6 6.5 4.5"/>
            </svg>',
            'retail' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="9" cy="21" r="1"/>
                <circle cx="20" cy="21" r="1"/>
                <path d="M1 1h4l2.68 13.39a2 2 0 0 0 2 1.61h9.72a2 2 0 0 0 2-1.61L23 6H6"/>
            </svg>',
            'club' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                <circle cx="9" cy="7" r="4"/>
                <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
            </svg>',
            'corporate' => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <rect x="4" y="2" width="16" height="20" rx="2" ry="2"/>
                <path d="M9 22v-4h6v4"/>
                <path d="M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>
            </svg>',
            default => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                <circle cx="12" cy="12" r="9"/>
                <polyline points="12 7 12 12 15 15"/>
            </svg>',
        };
    }
}

$hero  = $whoWeServeData['hero'] ?? [];
$cards = array_values(array_filter(
    $whoWeServeData['cards'] ?? [],
    static fn(array $card): bool => !isset($card['enabled']) || (bool) $card['enabled']
));
$cta   = $whoWeServeData['cta'] ?? [];

$ctaBtnUrl  = (string) ($cta['button_url'] ?? 'bulk-quote');
$ctaBtnHref = preg_match('/^https?:\/\//i', $ctaBtnUrl) ? $ctaBtnUrl : $basePath . ltrim($ctaBtnUrl, '/');
?>
<section
    class="pbs-serve"
    id="who-we-serve"
    data-pbs-serve
    aria-label="<?= htmlspecialchars((string) ($hero['eyebrow'] ?? 'Who We Serve'), ENT_QUOTES, 'UTF-8') ?>"
>
    <!-- Dynamic Background Photography Layer (cross-fades with active sector) -->
    <div class="pbs-serve__stage-bg" aria-hidden="true">
        <?php foreach ($cards as $idx => $card): ?>
            <?php
            $bgSrc   = $basePath . ltrim((string) ($card['image'] ?? 'Football.jpeg'), '/');
            $bgAlt   = (string) ($card['image_alt'] ?? '');
            $bgFocal = (string) ($card['focal_position'] ?? 'center center');
            ?>
            <img
                src="<?= htmlspecialchars($bgSrc, ENT_QUOTES, 'UTF-8') ?>"
                alt="<?= htmlspecialchars($bgAlt, ENT_QUOTES, 'UTF-8') ?>"
                class="pbs-serve__bg-slide <?= $idx === 0 ? 'is-active' : '' ?>"
                style="object-position: <?= htmlspecialchars($bgFocal, ENT_QUOTES, 'UTF-8') ?>;"
                data-serve-bg="<?= (int) $idx ?>"
                loading="lazy"
                decoding="async"
            >
        <?php endforeach; ?>
        <div class="pbs-serve__stage-scrim"></div>
    </div>

    <div class="pbs-serve__container">
        <!-- Header -->
        <header class="pbs-serve__header">
            <div class="pbs-serve__eyebrow">
                <span class="pbs-serve__eyebrow-pill">
                    <?= htmlspecialchars((string) ($hero['eyebrow'] ?? 'Who We Serve'), ENT_QUOTES, 'UTF-8') ?>
                </span>
            </div>

            <h2 class="pbs-serve__title">
                <?php foreach (($hero['heading_lines'] ?? []) as $lIdx => $line): ?>
                    <?php $isAccent = !empty($line['accent']); ?>
                    <span class="pbs-serve__title-mask">
                        <span
                            class="pbs-serve__title-line <?= $isAccent ? 'pbs-serve__title-line--accent' : '' ?>"
                            style="--serve-line-delay: <?= $lIdx * 110 ?>ms;"
                        >
                            <?= htmlspecialchars((string) ($line['text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    </span>
                <?php endforeach; ?>
            </h2>

            <?php if (!empty($hero['description'])): ?>
                <p class="pbs-serve__desc">
                    <?= htmlspecialchars((string) $hero['description'], ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>
        </header>

        <!-- Split Layout: Left Interactive Selector + Right Editorial Spotlight -->
        <?php if (!empty($cards)): ?>
            <div class="pbs-serve__split">
                <!-- Left Selector List -->
                <div class="pbs-serve__tabs" role="tablist" aria-label="Audience sectors">
                    <?php foreach ($cards as $index => $card): ?>
                        <?php
                        $num   = (string) ($card['number'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT));
                        $title = (string) ($card['title'] ?? '');
                        $icon  = (string) ($card['icon'] ?? 'school');
                        ?>
                        <button
                            type="button"
                            role="tab"
                            class="pbs-serve__tab <?= $index === 0 ? 'is-active' : '' ?>"
                            aria-selected="<?= $index === 0 ? 'true' : 'false' ?>"
                            data-serve-tab="<?= (int) $index ?>"
                            style="--tab-delay: <?= $index * 70 ?>ms;"
                        >
                            <span class="pbs-serve__tab-num"><?= htmlspecialchars($num, ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="pbs-serve__tab-divider" aria-hidden="true"></span>
                            <span class="pbs-serve__tab-icon" aria-hidden="true">
                                <?= pbsServeRenderIcon($icon, $basePath) ?>
                            </span>
                            <span class="pbs-serve__tab-title"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></span>
                            <svg class="pbs-serve__tab-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="9 18 15 12 9 6"/>
                            </svg>
                        </button>
                    <?php endforeach; ?>
                </div>

                <!-- Right Editorial Spotlight Panel -->
                <div class="pbs-serve__spotlight">
                    <?php foreach ($cards as $index => $card): ?>
                        <?php
                        $num      = (string) ($card['number'] ?? str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT));
                        $title    = (string) ($card['title'] ?? '');
                        $headline = (string) ($card['headline'] ?? $title);
                        $tagline  = (string) ($card['tagline'] ?? '');
                        $ctaLabel = (string) ($card['cta_label'] ?? 'Explore Solutions');
                        $cardUrl  = (string) ($card['cta_url'] ?? 'shop.php');
                        $cardHref = preg_match('/^https?:\/\//i', $cardUrl) ? $cardUrl : $basePath . ltrim($cardUrl, '/');
                        ?>
                        <div
                            class="pbs-serve__panel <?= $index === 0 ? 'is-active' : '' ?>"
                            role="tabpanel"
                            data-serve-panel="<?= (int) $index ?>"
                            aria-hidden="<?= $index === 0 ? 'false' : 'true' ?>"
                        >
                            <div class="pbs-serve__panel-eyebrow">
                                <span class="pbs-serve__panel-num"><?= htmlspecialchars($num, ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="pbs-serve__panel-slash">/</span>
                                <span class="pbs-serve__panel-cat"><?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?></span>
                            </div>

                            <h3 class="pbs-serve__panel-heading">
                                <?= htmlspecialchars($headline, ENT_QUOTES, 'UTF-8') ?>
                            </h3>

                            <span class="pbs-serve__panel-dash" aria-hidden="true"></span>

                            <?php if ($tagline !== ''): ?>
                                <p class="pbs-serve__panel-desc">
                                    <?= htmlspecialchars($tagline, ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            <?php endif; ?>

                            <a href="<?= htmlspecialchars($cardHref, ENT_QUOTES, 'UTF-8') ?>" class="pbs-serve__panel-cta">
                                <span><?= htmlspecialchars($ctaLabel, ENT_QUOTES, 'UTF-8') ?></span>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <line x1="5" y1="12" x2="19" y2="12"/>
                                    <polyline points="12 5 19 12 12 19"/>
                                </svg>
                            </a>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Bottom Bulk Order CTA -->
        <?php if (!empty($cta['button_label'])): ?>
            <div class="pbs-serve__bulk-cta" data-serve-cta>
                <div class="pbs-serve__bulk-left">
                    <?php if (!empty($cta['eyebrow'])): ?>
                        <span class="pbs-serve__bulk-eyebrow">
                            <?= htmlspecialchars((string) $cta['eyebrow'], ENT_QUOTES, 'UTF-8') ?>
                        </span>
                    <?php endif; ?>
                    <h3 class="pbs-serve__bulk-title">
                        <?= htmlspecialchars((string) ($cta['heading'] ?? 'Buying for a'), ENT_QUOTES, 'UTF-8') ?>
                        <span><?= htmlspecialchars((string) ($cta['heading_accent'] ?? 'Team or Institution?'), ENT_QUOTES, 'UTF-8') ?></span>
                    </h3>
                    <?php if (!empty($cta['description'])): ?>
                        <p class="pbs-serve__bulk-desc">
                            <?= htmlspecialchars((string) $cta['description'], ENT_QUOTES, 'UTF-8') ?>
                        </p>
                    <?php endif; ?>
                </div>

                <a href="<?= htmlspecialchars($ctaBtnHref, ENT_QUOTES, 'UTF-8') ?>" class="pbs-serve__bulk-btn">
                    <svg class="pbs-serve__bulk-btn-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/>
                        <polyline points="14 2 14 8 20 8"/>
                        <line x1="8" y1="13" x2="16" y2="13"/>
                        <line x1="8" y1="17" x2="12" y2="17"/>
                    </svg>
                    <span><?= htmlspecialchars((string) $cta['button_label'], ENT_QUOTES, 'UTF-8') ?></span>
                    <svg class="pbs-serve__bulk-btn-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                </a>
            </div>
        <?php endif; ?>
    </div>
</section>
