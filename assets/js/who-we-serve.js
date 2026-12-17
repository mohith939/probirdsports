/**
 * ProBird Sports - Who We Serve Interactive Split Showcase Controller
 *
 * - Viewport-triggered entrance (once: true)
 * - Smooth switching between 5 audience sectors (click + hover + keyboard)
 * - Gentle auto-advance every 5.5s until user interacts
 * - Respects prefers-reduced-motion
 */
(function () {
    'use strict';

    const sections = document.querySelectorAll('[data-pbs-serve]');
    if (!sections.length) return;

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    sections.forEach(function (section) {
        const tabs   = Array.from(section.querySelectorAll('[data-serve-tab]'));
        const panels = Array.from(section.querySelectorAll('[data-serve-panel]'));
        const slides = Array.from(section.querySelectorAll('[data-serve-bg]'));

        let activeIndex = 0;
        let autoTimer = null;

        function setActive(index) {
            if (index === activeIndex || !tabs[index]) return;
            activeIndex = index;

            tabs.forEach(function (tab, i) {
                const isAct = i === index;
                tab.classList.toggle('is-active', isAct);
                tab.setAttribute('aria-selected', isAct ? 'true' : 'false');
            });

            panels.forEach(function (panel, i) {
                const isAct = i === index;
                panel.classList.toggle('is-active', isAct);
                panel.setAttribute('aria-hidden', isAct ? 'false' : 'true');
            });

            slides.forEach(function (slide, i) {
                slide.classList.toggle('is-active', i === index);
            });
        }

        function stopAuto() {
            if (autoTimer) {
                window.clearInterval(autoTimer);
                autoTimer = null;
            }
        }

        tabs.forEach(function (tab, idx) {
            tab.addEventListener('click', function () {
                stopAuto();
                setActive(idx);
            });

            tab.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowDown' || e.key === 'ArrowRight') {
                    e.preventDefault();
                    stopAuto();
                    const next = (idx + 1) % tabs.length;
                    tabs[next].focus();
                    setActive(next);
                } else if (e.key === 'ArrowUp' || e.key === 'ArrowLeft') {
                    e.preventDefault();
                    stopAuto();
                    const prev = (idx - 1 + tabs.length) % tabs.length;
                    tabs[prev].focus();
                    setActive(prev);
                }
            });
        });

        if (prefersReducedMotion) {
            section.classList.add('is-inview');
            return;
        }

        const observer = new IntersectionObserver(
            function (entries) {
                entries.forEach(function (entry) {
                    if (!entry.isIntersecting) return;
                    section.classList.add('is-inview');
                    observer.disconnect();

                    if (tabs.length > 1 && !autoTimer) {
                        autoTimer = window.setInterval(function () {
                            setActive((activeIndex + 1) % tabs.length);
                        }, 5500);
                    }
                });
            },
            { threshold: 0.16 }
        );
        observer.observe(section);

        section._pbsServeCleanup = function () {
            stopAuto();
            observer.disconnect();
        };
    });
})();
