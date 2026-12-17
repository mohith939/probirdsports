<?php
$activePage = 'home';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ProBird Sports | Play Strong. Fly High.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/hero.css">
    <link rel="stylesheet" href="assets/css/bulk-buyers.css">
    <link rel="stylesheet" href="assets/css/sports-catalogue.css">
    <link rel="stylesheet" href="assets/css/why-probird.css">
    <link rel="stylesheet" href="assets/css/who-we-serve.css">
    <link rel="stylesheet" href="assets/css/equipment-edit.css">
    <link rel="stylesheet" href="assets/css/faq.css">
    <link rel="stylesheet" href="assets/css/cta-banner.css">
    <link rel="stylesheet" href="assets/css/footer.css">
    <link rel="stylesheet" href="assets/css/section-reveal.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }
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

    <main>
        <?php include __DIR__ . '/includes/hero.php'; ?>
        <?php include __DIR__ . '/includes/bulk-buyers.php'; ?>
        <?php include __DIR__ . '/includes/sports-catalogue.php'; ?>
        <?php include __DIR__ . '/includes/why-probird.php'; ?>
        <?php include __DIR__ . '/includes/who-we-serve.php'; ?>
        <?php include __DIR__ . '/includes/equipment-edit.php'; ?>
        <?php include __DIR__ . '/includes/faq.php'; ?>
        <?php include __DIR__ . '/includes/cta-banner.php'; ?>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <noscript>
        <style>
            .pbs-serve__hero-bg, .pbs-serve__eyebrow-pill, .pbs-serve__title-line,
            .pbs-serve__desc, .pbs-serve__indicator, .pbs-serve-card,
            .pbs-serve-card__accent-line, .pbs-serve__bulk-cta,
            .pbs-trust__eyebrow, .pbs-trust__title-line, .pbs-pillar,
            .pbs-trust__cta-row {
                opacity: 1 !important;
                transform: none !important;
                clip-path: none !important;
            }
        </style>
    </noscript>
    <script src="assets/js/section-reveal.js" defer></script>
    <script src="assets/js/why-probird.js" defer></script>
    <script src="assets/js/who-we-serve.js" defer></script>
    <script src="assets/js/cart.js" defer></script>

</body>
</html>
