<?php
$activePage = 'about';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | ProBird Sports</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/navbar.css">
    <link rel="stylesheet" href="assets/css/about.css">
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
        <!-- 1. Hero Header -->
        <section class="pbs-about-hero" aria-label="Brand Heritage and Supply Philosophy">
            <div class="pbs-about-container">
                <span class="pbs-about-hero__badge">Brand Heritage &amp; Supply Philosophy</span>
                <h1 class="pbs-about-hero__title">
                    Play Strong.
                    <span>Fly High.</span>
                </h1>
                <p class="pbs-about-hero__desc">
                    ProBird Sports is an athletic sporting-goods supplier focused exclusively on bulk orders,
                    institutional outfitting, and competitive equipment sourcing.
                </p>
            </div>
        </section>

        <!-- 2. Story & The Eagle Standard -->
        <section class="pbs-about-story" aria-label="Engineered for Organizations">
            <div class="pbs-about-container">
                <div class="pbs-about-story__grid">
                    <div>
                        <h2 class="pbs-about-story__title">
                            Engineered For <span>Organizations Ready to Play Bigger</span>
                        </h2>
                        <p class="pbs-about-story__text">
                            Conventional sporting goods stores are designed for single-item retail consumers. They carry
                            consumer markups, limited batch availability, and fragmented category selections.
                        </p>
                        <p class="pbs-about-story__text">
                            ProBird Sports was established to solve this specific procurement challenge. We partner with
                            sports academies, collegiate athletic boards, schools, coaching centres, and sports retailers
                            who need dependable volume supply across cricket, football, basketball, badminton,
                            volleyball, and fitness conditioning.
                        </p>

                        <div class="pbs-about-pillars">
                            <div class="pbs-about-pillar">
                                <h3 class="pbs-about-pillar__title">Product Integrity</h3>
                                <p class="pbs-about-pillar__desc">
                                    Transparent specification sheets disclosing willow grades, leather origins,
                                    polyurethane thicknesses, and testing benchmarks.
                                </p>
                            </div>

                            <div class="pbs-about-pillar">
                                <h3 class="pbs-about-pillar__title">Consolidated Orders</h3>
                                <p class="pbs-about-pillar__desc">
                                    Combine gear for multiple sports into a single quotation, single invoice, and
                                    synchronized seasonal delivery.
                                </p>
                            </div>
                        </div>
                    </div>

                    <aside class="pbs-eagle-card" aria-label="The Eagle Standard">
                        <img
                            src="Probirdsports%20logo.png"
                            alt="ProBird Sports"
                            class="pbs-eagle-card__logo"
                            loading="lazy"
                            decoding="async"
                        >
                        <h3 class="pbs-eagle-card__title">The Eagle Standard</h3>
                        <p class="pbs-eagle-card__desc">
                            The ProBird eagle symbolizes power, aggressive aerodynamics, and unwavering focus. Every
                            product in our catalogue is chosen to help athletes train with confidence and win decisively.
                        </p>

                        <ul class="pbs-eagle-card__list">
                            <li class="pbs-eagle-card__item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="9 12 11 14 15 10"/>
                                </svg>
                                <span>Quote-First B2B Wholesale Pricing</span>
                            </li>
                            <li class="pbs-eagle-card__item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="9 12 11 14 15 10"/>
                                </svg>
                                <span>Direct Specification Matching</span>
                            </li>
                            <li class="pbs-eagle-card__item">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="9 12 11 14 15 10"/>
                                </svg>
                                <span>Dedicated Institutional Procurement Desk</span>
                            </li>
                        </ul>
                    </aside>
                </div>
            </div>
        </section>

        <!-- 3. Who We Partner With -->
        <section class="pbs-about-partners" aria-label="Who We Partner With">
            <div class="pbs-about-container">
                <header class="pbs-about-partners__header">
                    <h2 class="pbs-about-partners__title">
                        Who We <span>Partner With</span>
                    </h2>
                    <p class="pbs-about-partners__desc">
                        Our operational processes are tuned to the exact requirements of institutional and trade buyers.
                    </p>
                </header>

                <div class="pbs-about-partners__grid">
                    <article class="pbs-partner-card">
                        <div class="pbs-partner-card__media">
                            <img src="Cricket.jpeg" alt="Schools and Universities Cricket Equipment" loading="lazy" decoding="async">
                        </div>
                        <div class="pbs-partner-card__body">
                            <h3 class="pbs-partner-card__title">Schools &amp; Universities</h3>
                            <p class="pbs-partner-card__desc">
                                We provide durable, high-impact equipment packs for physical education departments and
                                inter-school varsity tournaments, backed by itemized quotations for institutional accounting.
                            </p>
                        </div>
                    </article>

                    <article class="pbs-partner-card">
                        <div class="pbs-partner-card__media">
                            <img src="Football.jpeg" alt="Sports Academies and Clubs Football Gear" loading="lazy" decoding="async">
                        </div>
                        <div class="pbs-partner-card__body">
                            <h3 class="pbs-partner-card__title">Sports Academies &amp; Clubs</h3>
                            <p class="pbs-partner-card__desc">
                                Coaches require balls and equipment that withstand hundreds of hours of drills without
                                premature wear. We supply master boxes of balls, tournament shuttlecocks, and training markers.
                            </p>
                        </div>
                    </article>

                    <article class="pbs-partner-card">
                        <div class="pbs-partner-card__media">
                            <img src="Basketball.jpeg" alt="Retailers and Resellers Basketball Equipment" loading="lazy" decoding="async">
                        </div>
                        <div class="pbs-partner-card__body">
                            <h3 class="pbs-partner-card__title">Retailers &amp; Resellers</h3>
                            <p class="pbs-partner-card__desc">
                                Commercial sports shops access wholesale volume tiers and carton packaging to expand their
                                shelf offerings with premium-grade athletic gear.
                            </p>
                        </div>
                    </article>
                </div>

                <div class="pbs-about-partners__cta-wrap">
                    <a href="/shop" class="pbs-about-partners__cta">
                        <span>Explore the Catalogue</span>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <line x1="5" y1="12" x2="19" y2="12"/>
                            <polyline points="12 5 19 12 12 19"/>
                        </svg>
                    </a>
                </div>
            </div>
        </section>
    </main>

    <?php include __DIR__ . '/includes/footer.php'; ?>

    <script src="assets/js/section-reveal.js" defer></script>
</body>
</html>
