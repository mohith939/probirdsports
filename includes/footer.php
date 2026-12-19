<?php
/**
 * ProBird Sports - Reusable Footer Component
 *
 * Optional variable before including:
 * - $basePath (string): Prefix for relative URLs (e.g. '../' from subdirectories)
 */

$basePath = $basePath ?? '';
$year = date('Y');
?>
<footer class="pbs-footer" aria-label="ProBird Sports Footer">
    <div class="pbs-footer__container">
        <div class="pbs-footer__grid">
            <!-- Column 1: Brand & Trust Badges -->
            <div class="pbs-footer__brand">
                <a href="<?= htmlspecialchars($basePath ?: '/', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__logo-link" aria-label="ProBird Sports Home">
                    <img
                        src="<?= htmlspecialchars($basePath . 'Probirdsports%20logo.png', ENT_QUOTES, 'UTF-8') ?>"
                        alt="ProBird Sports"
                        class="pbs-footer__logo"
                        loading="lazy"
                        decoding="async"
                    >
                </a>

                <p class="pbs-footer__desc">
                    Your trusted B2B partner for quality sports equipment, institution supplies, and large-volume orders across multiple sports.
                </p>

                <div class="pbs-footer__trust">
                    <div class="pbs-footer__trust-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                            <polyline points="9 12 11 14 15 10"/>
                        </svg>
                        <span>Trusted<br>Quality</span>
                    </div>

                    <div class="pbs-footer__trust-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
                            <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
                            <line x1="12" y1="22.08" x2="12" y2="12"/>
                        </svg>
                        <span>Bulk<br>Supply</span>
                    </div>

                    <div class="pbs-footer__trust-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.9" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/>
                            <circle cx="9" cy="7" r="4"/>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"/>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"/>
                        </svg>
                        <span>Institution<br>Focused</span>
                    </div>
                </div>
            </div>

            <!-- Column 2: Quick Links -->
            <div>
                <h3 class="pbs-footer__heading">Quick Links</h3>
                <span class="pbs-footer__underline" aria-hidden="true"></span>
                <ul class="pbs-footer__list">
                    <li><a href="<?= htmlspecialchars($basePath ?: '/', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">Home</a></li>
                    <li><a href="<?= htmlspecialchars($basePath . 'about', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">About Us</a></li>
                    <li><a href="<?= htmlspecialchars($basePath . 'shop', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">Shop All</a></li>
                    <li><a href="<?= htmlspecialchars($basePath . '#who-we-serve', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">Who We Serve</a></li>
                    <li><a href="<?= htmlspecialchars($basePath . 'bulk-quote', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">Bulk Orders</a></li>
                    <li><a href="<?= htmlspecialchars($basePath . '#faq', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">Support &amp; FAQs</a></li>
                </ul>
            </div>

            <!-- Column 3: Sports Categories -->
            <div>
                <h3 class="pbs-footer__heading">Sports Categories</h3>
                <span class="pbs-footer__underline" aria-hidden="true"></span>
                <ul class="pbs-footer__list">
                    <li>
                        <a href="<?= htmlspecialchars($basePath . 'shop?category=cricket', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="17" cy="17" r="2.5"/></svg>
                            <span>Cricket</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($basePath . 'shop?category=football', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><polygon points="12 7 15.5 10 14 14.5 10 14.5 8.5 10"/></svg>
                            <span>Football</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($basePath . 'shop?category=basketball', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><path d="M5.6 5.6l12.8 12.8M18.4 5.6 5.6 18.4"/></svg>
                            <span>Basketball</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($basePath . 'shop?category=badminton', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="15" cy="9" r="5"/><line x1="11.5" y1="12.5" x2="4" y2="20"/></svg>
                            <span>Badminton</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($basePath . 'shop?category=fitness', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M6 7v10M18 7v10M2 9v6M22 9v6M6 12h12"/></svg>
                            <span>Athletics</span>
                        </a>
                    </li>
                    <li>
                        <a href="<?= htmlspecialchars($basePath . 'shop', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__link">
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg>
                            <span>More Sports</span>
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Column 4: Get in Touch -->
            <div>
                <h3 class="pbs-footer__heading">Get in Touch</h3>
                <span class="pbs-footer__underline" aria-hidden="true"></span>
                <ul class="pbs-footer__contact-list">
                    <li class="pbs-footer__contact-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 21h18"/><path d="M5 21V7l8-4v18"/><path d="M19 21V11l-6-4"/><path d="M9 9h.01"/><path d="M9 13h.01"/><path d="M9 17h.01"/></svg>
                        <span><strong>GENVORIX PRIVATE LIMITED</strong><br>Patna, Bihar, India</span>
                    </li>
                    <li class="pbs-footer__contact-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72c.127.96.361 1.903.7 2.81a2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45c.907.339 1.85.573 2.81.7A2 2 0 0 1 22 16.92z"/></svg>
                        <a href="tel:+919296810932">+91 92968 10932</a>
                    </li>
                    <li class="pbs-footer__contact-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>
                        <a href="mailto:inferno@sportstv.co.in">inferno@sportstv.co.in</a>
                    </li>
                    <li class="pbs-footer__contact-item">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 11.5a8.38 8.38 0 0 1-.9 3.8 8.5 8.5 0 0 1-7.6 4.7 8.38 8.38 0 0 1-3.8-.9L3 21l1.9-5.7a8.38 8.38 0 0 1-.9-3.8 8.5 8.5 0 0 1 4.7-7.6 8.38 8.38 0 0 1 3.8-.9h.5a8.48 8.48 0 0 1 8 8v.5z"/></svg>
                        <a href="<?= htmlspecialchars($basePath . 'contact', ENT_QUOTES, 'UTF-8') ?>">Chat on WhatsApp</a>
                    </li>
                </ul>
            </div>

            <!-- Column 5: Bulk Quote CTA Box -->
            <div class="pbs-footer__quote-card">
                <h3 class="pbs-footer__quote-title">
                    Need a Bulk Quote<br>or Institutional Supply?
                </h3>
                <a href="<?= htmlspecialchars($basePath . 'bulk-quote', ENT_QUOTES, 'UTF-8') ?>" class="pbs-footer__quote-btn">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
                    </svg>
                    <span>Request a Quote</span>
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <line x1="5" y1="12" x2="19" y2="12"/>
                        <polyline points="12 5 19 12 12 19"/>
                    </svg>
                </a>
            </div>
        </div>

        <!-- Bottom Bar -->
        <div class="pbs-footer__bottom">
            <p class="pbs-footer__copy">
                &copy; <?= htmlspecialchars((string) $year, ENT_QUOTES, 'UTF-8') ?> ProBird Sports &mdash; Operated by GENVORIX PRIVATE LIMITED. All rights reserved.
            </p>

            <div class="pbs-footer__credit-wrap">
                <span class="pbs-footer__credit-line" aria-hidden="true"></span>
                <div class="pbs-footer__credit">
                    <span class="pbs-footer__credit-text">Designed &amp; Developed by</span>
                    <span class="pbs-footer__credit-sep" aria-hidden="true"></span>
                    <span class="pbs-footer__finstics-badge">
                        <img
                            src="<?= htmlspecialchars($basePath . 'finstics-logo.png', ENT_QUOTES, 'UTF-8') ?>"
                            alt="Finstics"
                            class="pbs-footer__finstics-logo"
                            loading="lazy"
                            decoding="async"
                        >
                    </span>
                </div>
                <span class="pbs-footer__credit-line pbs-footer__credit-line--right" aria-hidden="true"></span>
            </div>

            <nav class="pbs-footer__legal" aria-label="Legal">
                <a href="<?= htmlspecialchars($basePath . 'privacy-policy', ENT_QUOTES, 'UTF-8') ?>">Privacy Policy</a>
                <span class="pbs-footer__legal-sep" aria-hidden="true">|</span>
                <a href="<?= htmlspecialchars($basePath . 'terms.php', ENT_QUOTES, 'UTF-8') ?>">Terms &amp; Conditions</a>
                <span class="pbs-footer__legal-sep" aria-hidden="true">|</span>
                <a href="<?= htmlspecialchars($basePath . 'refund-policy.php', ENT_QUOTES, 'UTF-8') ?>">Return &amp; Refund</a>
            </nav>
        </div>
    </div>
</footer>
