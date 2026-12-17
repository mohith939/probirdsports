<?php
/**
 * ProBird Sports - FAQ Section
 *
 * Backend-compatible template:
 * Pass $faqData (array) before including this file to supply
 * database/CMS values. Falls back to data/faq.php.
 */

$basePath = $basePath ?? '';

if (!isset($faqData) || !is_array($faqData)) {
    $faqData = require __DIR__ . '/../data/faq.php';
}

$badge       = (string) ($faqData['badge'] ?? 'Clarity & Policies');
$title       = (string) ($faqData['title'] ?? 'Frequently Asked');
$titleAccent = (string) ($faqData['title_accent'] ?? 'Questions.');
$subtitle    = (string) ($faqData['subtitle'] ?? '');
$items       = array_values($faqData['items'] ?? []);
$supportBox  = $faqData['support_box'] ?? [];
$supportUrl  = (string) ($supportBox['button_url'] ?? 'contact.php');
$supportHref = preg_match('/^https?:\/\//i', $supportUrl) ? $supportUrl : $basePath . ltrim($supportUrl, '/');
?>
<section class="pbs-faq" id="faq" data-pbs-faq aria-label="Frequently Asked Questions">
    <div class="pbs-faq__container">
        <!-- Header -->
        <header class="pbs-faq__header">
            <span class="pbs-faq__badge">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M9.09 9a3 3 0 0 1 5.83 1c0 2-3 3-3 3"/>
                    <line x1="12" y1="17" x2="12.01" y2="17"/>
                </svg>
                <span><?= htmlspecialchars($badge, ENT_QUOTES, 'UTF-8') ?></span>
            </span>

            <h2 class="pbs-faq__title">
                <?= htmlspecialchars($title, ENT_QUOTES, 'UTF-8') ?>
                <span><?= htmlspecialchars($titleAccent, ENT_QUOTES, 'UTF-8') ?></span>
            </h2>

            <?php if ($subtitle !== ''): ?>
                <p class="pbs-faq__subtitle">
                    <?= htmlspecialchars($subtitle, ENT_QUOTES, 'UTF-8') ?>
                </p>
            <?php endif; ?>
        </header>

        <!-- Accordion List -->
        <?php if (!empty($items)): ?>
            <div class="pbs-faq__list" role="region" aria-label="FAQ items">
                <?php foreach ($items as $index => $item): ?>
                    <?php
                    $isOpen = !empty($item['open']);
                    $panelId = 'pbsFaqPanel-' . ($index + 1);
                    $btnId   = 'pbsFaqBtn-' . ($index + 1);
                    ?>
                    <article class="pbs-faq__item <?= $isOpen ? 'is-open' : '' ?>" data-faq-item>
                        <h3 class="pbs-faq__question-wrap">
                            <button
                                type="button"
                                class="pbs-faq__trigger"
                                id="<?= $btnId ?>"
                                aria-expanded="<?= $isOpen ? 'true' : 'false' ?>"
                                aria-controls="<?= $panelId ?>"
                            >
                                <span class="pbs-faq__question">
                                    <?= htmlspecialchars((string) ($item['question'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </span>
                                <svg class="pbs-faq__chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <polyline points="6 9 12 15 18 9"/>
                                </svg>
                            </button>
                        </h3>

                        <div
                            class="pbs-faq__answer-wrap"
                            id="<?= $panelId ?>"
                            role="region"
                            aria-labelledby="<?= $btnId ?>"
                        >
                            <div class="pbs-faq__answer-inner">
                                <p class="pbs-faq__answer">
                                    <?= htmlspecialchars((string) ($item['answer'] ?? ''), ENT_QUOTES, 'UTF-8') ?>
                                </p>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Bottom Support Box -->
        <?php if (!empty($supportBox['heading'])): ?>
            <div class="pbs-faq__support">
                <h3 class="pbs-faq__support-title">
                    <?= htmlspecialchars((string) $supportBox['heading'], ENT_QUOTES, 'UTF-8') ?>
                </h3>
                <?php if (!empty($supportBox['description'])): ?>
                    <p class="pbs-faq__support-desc">
                        <?= htmlspecialchars((string) $supportBox['description'], ENT_QUOTES, 'UTF-8') ?>
                    </p>
                <?php endif; ?>
                <?php if (!empty($supportBox['button_label'])): ?>
                    <a href="<?= htmlspecialchars($supportHref, ENT_QUOTES, 'UTF-8') ?>" class="pbs-faq__support-btn">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                        </svg>
                        <span><?= htmlspecialchars((string) $supportBox['button_label'], ENT_QUOTES, 'UTF-8') ?></span>
                    </a>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</section>

<script>
(function () {
    const faqSection = document.querySelector('[data-pbs-faq]');
    if (!faqSection) return;

    const items = Array.from(faqSection.querySelectorAll('[data-faq-item]'));
    items.forEach(function (item) {
        const btn = item.querySelector('.pbs-faq__trigger');
        if (!btn) return;

        btn.addEventListener('click', function () {
            const willOpen = !item.classList.contains('is-open');

            items.forEach(function (other) {
                other.classList.remove('is-open');
                const otherBtn = other.querySelector('.pbs-faq__trigger');
                if (otherBtn) otherBtn.setAttribute('aria-expanded', 'false');
            });

            if (willOpen) {
                item.classList.add('is-open');
                btn.setAttribute('aria-expanded', 'true');
            }
        });
    });
})();
</script>
