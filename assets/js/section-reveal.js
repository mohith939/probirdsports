/**
 * ProBird Sports - Unified Landing Page Section Reveal Engine
 * Applies staggered viewport-triggered entrance animations to every
 * landing page section that does not already have a custom motion engine.
 */
(function () {
    'use strict';

    var prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    if (prefersReducedMotion) return;

    document.documentElement.classList.add('pbs-reveal-ready');

    var sectionConfigs = [
        {
            section: '.pbs-hero',
            groups: [
                ['.pbs-hero__eyebrow', 0],
                ['.pbs-hero__title', 90],
                ['.pbs-hero__subtitle', 180],
                ['.pbs-hero__actions', 260]
            ],
            immediate: true
        },
        {
            section: '.pbs-bulk',
            groups: [
                ['.pbs-bulk__eyebrow', 0],
                ['.pbs-bulk__title', 80],
                ['.pbs-bulk__subtitle', 160],
                ['.pbs-bulk__actions', 240],
                ['.pbs-bulk__feature', 300, 75],
                ['.pbs-bulk__visual, .pbs-bulk__media, .pbs-bulk__card', 180]
            ]
        },
        {
            section: '.pbs-catalogue',
            groups: [
                ['.pbs-catalogue__badge', 0],
                ['.pbs-catalogue__title', 80],
                ['.pbs-catalogue__subtitle', 150],
                ['.pbs-sport-card', 200, 70]
            ]
        },
        {
            section: '.pbs-edit',
            groups: [
                ['.pbs-edit__eyebrow', 0],
                ['.pbs-edit__title', 80],
                ['.pbs-edit__subtitle', 150],
                ['.pbs-edit__mode-toggle', 180],
                ['.pbs-edit__toolbar', 220],
                ['.pbs-product-card', 260, 65]
            ]
        },
        {
            section: '.pbs-faq',
            groups: [
                ['.pbs-faq__badge', 0],
                ['.pbs-faq__title', 80],
                ['.pbs-faq__subtitle', 150],
                ['.pbs-faq__item', 200, 65],
                ['.pbs-faq__support', 360]
            ]
        },
        {
            section: '.pbs-cta-banner',
            groups: [
                ['.pbs-cta-banner__eyebrow', 0],
                ['.pbs-cta-banner__title', 90],
                ['.pbs-cta-banner__dash', 150],
                ['.pbs-cta-banner__subtitle', 210],
                ['.pbs-cta-banner__actions', 280],
                ['.pbs-cta-banner__trust', 350]
            ]
        },
        {
            section: '.pbs-about-hero',
            groups: [
                ['.pbs-about-hero__badge', 0],
                ['.pbs-about-hero__title', 90],
                ['.pbs-about-hero__desc', 180]
            ],
            immediate: true
        },
        {
            section: '.pbs-about-story',
            groups: [
                ['.pbs-about-story__title', 0],
                ['.pbs-about-story__text', 90, 70],
                ['.pbs-about-pillar', 200, 80],
                ['.pbs-eagle-card', 160]
            ]
        },
        {
            section: '.pbs-about-partners',
            groups: [
                ['.pbs-about-partners__title', 0],
                ['.pbs-about-partners__desc', 80],
                ['.pbs-partner-card', 160, 80],
                ['.pbs-about-partners__cta-wrap', 340]
            ]
        },
        {
            section: '.pbs-contact-minimal',
            groups: [
                ['.pbs-contact-status', 0],
                ['.pbs-contact-headline', 80],
                ['.pbs-contact-lead', 150],
                ['.pbs-dir-row', 210, 55],
                ['.pbs-contact-form-panel', 140]
            ],
            immediate: true
        }
    ];

    function prepSection(cfg) {
        var sectionEl = document.querySelector(cfg.section);
        if (!sectionEl) return null;

        var items = [];
        cfg.groups.forEach(function (group) {
            var selector = group[0];
            var baseDelay = group[1] || 0;
            var stepDelay = group[2] || 0;
            var matched = sectionEl.querySelectorAll(selector);
            matched.forEach(function (el, idx) {
                var delay = baseDelay + idx * stepDelay;
                el.classList.add('pbs-reveal-item');
                el.style.setProperty('--pbs-reveal-delay', delay + 'ms');
                items.push({ el: el, delay: delay });
            });
        });

        return { sectionEl: sectionEl, items: items, immediate: !!cfg.immediate };
    }

    function revealSection(entry) {
        if (!entry || !entry.items.length) return;
        window.requestAnimationFrame(function () {
            entry.items.forEach(function (item) {
                item.el.classList.add('is-revealed');
                window.setTimeout(function () {
                    item.el.classList.add('is-reveal-settled');
                }, item.delay + 700);
            });
        });
    }

    function init() {
        var prepared = sectionConfigs.map(prepSection).filter(Boolean);
        if (!prepared.length) return;

        if (!('IntersectionObserver' in window)) {
            prepared.forEach(revealSection);
            return;
        }

        var observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (ioEntry) {
                    if (!ioEntry.isIntersecting) return;
                    var target = ioEntry.target;
                    var match = prepared.find(function (p) {
                        return p.sectionEl === target;
                    });
                    if (match) {
                        revealSection(match);
                    }
                    observer.unobserve(target);
                });
            },
            { threshold: 0.12, rootMargin: '0px 0px -40px 0px' }
        );

        prepared.forEach(function (entry) {
            if (entry.immediate) {
                revealSection(entry);
            } else {
                observer.observe(entry.sectionEl);
            }
        });
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
