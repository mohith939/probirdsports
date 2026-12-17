/**
 * ProBird Sports - Cinematic Trust Section Motion Engine
 *
 * Self-contained (zero external CDN dependency) so animations are guaranteed
 * to run reliably on every visit:
 * - Hero camera push-in, eyebrow line draw, masked headline & red swoosh draw
 * - Curved red connection path progressive draw + traveling scanning highlight
 * - Synchronized 6-pillar stagger, badge illumination & SVG icon stroke draw
 * - Subtle periodic scanning pulse along the curved path after entrance
 * - Restrained scroll parallax on desktop/tablet; full prefers-reduced-motion fallback
 */
(function () {
    'use strict';

    const sections = document.querySelectorAll('[data-pbs-trust]');
    if (!sections.length) return;

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function prepStroke(el) {
        if (!el || typeof el.getTotalLength !== 'function') return 0;
        const len = Math.ceil(el.getTotalLength()) || 80;
        el.style.strokeDasharray = String(len);
        el.style.strokeDashoffset = String(len);
        return len;
    }

    function animateStroke(el, durationMs, delayMs) {
        if (!el) return;
        el.style.transition = 'stroke-dashoffset ' + durationMs + 'ms cubic-bezier(0.22, 1, 0.36, 1) ' + delayMs + 'ms';
        // Force style flush on next frame
        window.requestAnimationFrame(function () {
            el.style.strokeDashoffset = '0';
        });
    }

    function showStaticState(section) {
        section.classList.add('is-entered');
        const pillars = section.querySelectorAll('[data-trust-pillar]');
        const nodes = section.querySelectorAll('[data-trust-node]');
        const ctaWrap = section.querySelector('[data-trust-cta-wrap]');
        pillars.forEach(function (p) {
            p.classList.add('is-settled');
        });
        nodes.forEach(function (n) {
            n.classList.add('is-settled');
        });
        if (ctaWrap) ctaWrap.classList.add('is-visible');
    }

    sections.forEach(function (section) {
        const swoosh    = section.querySelector('[data-trust-swoosh]');
        const pillars   = Array.from(section.querySelectorAll('[data-trust-pillar]'));
        const arcActive = section.querySelector('[data-trust-arc-active]');
        const arcScan   = section.querySelector('[data-trust-arc-scan]');
        const vPath     = section.querySelector('[data-trust-vpath]');
        const nodes     = Array.from(section.querySelectorAll('[data-trust-node]'));
        const ctaWrap   = section.querySelector('[data-trust-cta-wrap]');

        // Hover interaction: subtly illuminate background warehouse photo
        pillars.forEach(function (pillar) {
            pillar.addEventListener('mouseenter', function () {
                section.classList.add('has-card-hover');
            });
            pillar.addEventListener('mouseleave', function () {
                section.classList.remove('has-card-hover');
            });
        });

        if (prefersReducedMotion) {
            showStaticState(section);
            return;
        }

        const isMobile = window.matchMedia('(max-width: 768px)').matches;

        // Prepare SVG stroke lengths
        prepStroke(swoosh);
        const arcLen   = prepStroke(arcActive);
        const vPathLen = prepStroke(vPath);

        const pillarShapes = pillars.map(function (pillar) {
            const shapes = Array.from(
                pillar.querySelectorAll('[data-trust-icon] path, [data-trust-icon] circle, [data-trust-icon] polyline, [data-trust-icon] rect')
            );
            shapes.forEach(prepStroke);
            return shapes;
        });

        let hasPlayed = false;
        let timers = [];
        let scanInterval = null;
        let rafId = null;

        function runScanPulse() {
            if (!arcScan || arcLen <= 0 || isMobile) return;
            const segLen = Math.round(arcLen * 0.16);
            arcScan.style.transition = 'none';
            arcScan.style.strokeDasharray = segLen + ' ' + arcLen;
            arcScan.style.strokeDashoffset = String(segLen);
            arcScan.style.opacity = '0.95';

            window.requestAnimationFrame(function () {
                window.requestAnimationFrame(function () {
                    arcScan.style.transition =
                        'stroke-dashoffset 1350ms cubic-bezier(0.4, 0, 0.2, 1), opacity 250ms ease 1100ms';
                    arcScan.style.strokeDashoffset = String(-(arcLen + segLen));
                    arcScan.style.opacity = '0';
                });
            });
        }

        function playEntrance() {
            if (hasPlayed) return;
            hasPlayed = true;

            // 1. Hero push-in, eyebrow, masked headlines
            section.classList.add('is-entered');
            animateStroke(swoosh, 750, 420);

            // 2. Curved path + scanning highlight
            const pathStart = 520;
            const pathDuration = 1400;

            if (!isMobile && arcActive && arcLen > 0) {
                animateStroke(arcActive, pathDuration, pathStart);
                timers.push(window.setTimeout(runScanPulse, pathStart));
            } else if (isMobile && vPath && vPathLen > 0) {
                animateStroke(vPath, pathDuration, pathStart);
            }

            // 3. Synchronized pillar stagger + badge illumination + SVG icon stroke draw
            const total = pillars.length;
            pillars.forEach(function (pillar, idx) {
                const delay = pathStart + (total > 1 ? Math.round((idx / (total - 1)) * (pathDuration * 0.78)) : 0);
                const node = nodes[idx];
                const shapes = pillarShapes[idx] || [];

                timers.push(window.setTimeout(function () {
                    pillar.classList.add('is-illuminated');
                    if (node) node.classList.add('is-active');

                    shapes.forEach(function (shape, sIdx) {
                        animateStroke(shape, 620, 80 + sIdx * 45);
                    });

                    // Settle into permanent red accent after brief illumination
                    timers.push(window.setTimeout(function () {
                        pillar.classList.remove('is-illuminated');
                        pillar.classList.add('is-settled');
                        if (node) {
                            node.classList.remove('is-active');
                            node.classList.add('is-settled');
                        }
                    }, 650));
                }, delay));
            });

            // 4. Reveal CTA after pillars
            timers.push(window.setTimeout(function () {
                if (ctaWrap) ctaWrap.classList.add('is-visible');
            }, pathStart + pathDuration - 120));

            // 5. Subtle periodic radar scan along the curved path (desktop only)
            if (!isMobile && arcScan && arcLen > 0) {
                scanInterval = window.setInterval(runScanPulse, 4800);
            }
        }

        const observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (entry.isIntersecting) {
                        playEntrance();
                        observer.disconnect();
                    }
                });
            },
            { threshold: 0.16 }
        );
        observer.observe(section);

        // Restrained scroll parallax on desktop/tablet
        function updateParallax() {
            rafId = null;
            if (isMobile) return;
            const rect = section.getBoundingClientRect();
            const vh = window.innerHeight || 1;
            if (rect.bottom < 0 || rect.top > vh) return;

            const ratio = (vh - rect.top) / (vh + rect.height);
            const offset = (ratio - 0.5) * 26;
            section.style.setProperty('--pbs-trust-parallax', offset.toFixed(2) + 'px');
        }

        function onScroll() {
            if (rafId === null) {
                rafId = window.requestAnimationFrame(updateParallax);
            }
        }

        window.addEventListener('scroll', onScroll, { passive: true });
        updateParallax();

        section._pbsTrustCleanup = function () {
            timers.forEach(function (id) { window.clearTimeout(id); });
            if (scanInterval) window.clearInterval(scanInterval);
            observer.disconnect();
            window.removeEventListener('scroll', onScroll);
            if (rafId !== null) window.cancelAnimationFrame(rafId);
        };
    });
})();
