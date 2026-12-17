<?php
/**
 * ProBird Sports - Sports Catalogue (Section 3)
 *
 * Optional variable before including:
 * - $basePath (string): Prefix for relative URLs (e.g. '../' from subdirectories)
 */

$basePath = $basePath ?? '';

$sports = [
    [
        'name'  => 'Football',
        'slug'  => 'football',
        'image' => 'Football.jpeg',
    ],
    [
        'name'  => 'Cricket',
        'slug'  => 'cricket',
        'image' => 'Cricket.jpeg',
    ],
    [
        'name'  => 'Basketball',
        'slug'  => 'basketball',
        'image' => 'Basketball.jpeg',
    ],
    [
        'name'  => 'Badminton',
        'slug'  => 'badminton',
        'image' => 'Badmintion.jpeg',
    ],
    [
        'name'  => 'Tennis',
        'slug'  => 'tennis',
        'image' => 'Tennis.jpeg',
    ],
    [
        'name'  => 'Fitness',
        'slug'  => 'fitness',
        'image' => 'Fitness.jpeg',
    ],
];
?>
<section class="pbs-catalogue" aria-label="Sports Catalogue">
    <div class="pbs-catalogue__container">
        <div class="pbs-catalogue__header">
            <span class="pbs-catalogue__badge">Sports Catalogue</span>
            <h2 class="pbs-catalogue__title">
                Find Your <span class="pbs-catalogue__title-accent">Game.</span>
            </h2>
            <p class="pbs-catalogue__subtitle">
                Explore equipment by sport. Built for teams, schools and bulk buyers.
            </p>
        </div>

        <div class="pbs-catalogue__grid">
            <?php foreach ($sports as $sport): ?>
                <a
                    href="<?= htmlspecialchars($basePath . 'shop.php?category=' . $sport['slug'], ENT_QUOTES, 'UTF-8') ?>"
                    class="pbs-sport-card"
                >
                    <div class="pbs-sport-card__media">
                        <img
                            src="<?= htmlspecialchars($basePath . $sport['image'], ENT_QUOTES, 'UTF-8') ?>"
                            alt="<?= htmlspecialchars($sport['name'], ENT_QUOTES, 'UTF-8') ?> Equipment"
                            class="pbs-sport-card__image"
                        >
                    </div>
                    <div class="pbs-sport-card__footer">
                        <span class="pbs-sport-card__name"><?= htmlspecialchars($sport['name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <svg class="pbs-sport-card__arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </div>
                </a>
            <?php endforeach; ?>
        </div>

        <div class="pbs-catalogue__footer">
            <a href="<?= htmlspecialchars($basePath . 'shop.php', ENT_QUOTES, 'UTF-8') ?>" class="pbs-catalogue__view-all">
                <span>View All Sports</span>
                <svg class="pbs-catalogue__view-all-arrow" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <line x1="5" y1="12" x2="19" y2="12"></line>
                    <polyline points="12 5 19 12 12 19"></polyline>
                </svg>
            </a>
        </div>
    </div>
</section>
