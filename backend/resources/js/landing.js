import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isFinePointer = window.matchMedia('(pointer: fine)').matches;
    const matrixRoot = document.querySelector('[data-landing-matrix]');

    // Mouse Spotlight & Magnetic Buttons hanya aktif bila reduced-motion nonaktif dan perangkat pointer halus
    if (!prefersReducedMotion && isFinePointer) {
        document.querySelectorAll('[data-spotlight-card]').forEach((card) => {
            card.addEventListener('mousemove', (event) => {
                const rect = card.getBoundingClientRect();
                card.style.setProperty('--spot-x', `${event.clientX - rect.left}px`);
                card.style.setProperty('--spot-y', `${event.clientY - rect.top}px`);
                card.style.setProperty('--spot-opacity', '1');
            });
            card.addEventListener('mouseleave', () => {
                card.style.setProperty('--spot-opacity', '0');
            });
        });

        document.querySelectorAll('[data-magnetic-btn]').forEach((btn) => {
            const xTo = gsap.quickTo(btn, 'x', { duration: 0.25, ease: 'power3.out' });
            const yTo = gsap.quickTo(btn, 'y', { duration: 0.25, ease: 'power3.out' });

            btn.addEventListener('mousemove', (event) => {
                const rect = btn.getBoundingClientRect();
                const relX = (event.clientX - rect.left) / rect.width - 0.5;
                const relY = (event.clientY - rect.top) / rect.height - 0.5;
                xTo(Math.max(-6, Math.min(6, relX * 12)));
                yTo(Math.max(-6, Math.min(6, relY * 12)));
            });

            btn.addEventListener('mouseleave', () => {
                xTo(0);
                yTo(0);
            });
        });
    }

    if (prefersReducedMotion) {
        if (matrixRoot) {
            matrixRoot.dispatchEvent(new CustomEvent('landing:reveal-r02', { bubbles: true }));
        }
        return;
    }

    // Inisialisasi smooth scroll Lenis khusus landing page
    const lenis = new Lenis({
        duration: 1.05,
        easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
        smoothWheel: true,
    });

    lenis.on('scroll', ScrollTrigger.update);
    gsap.ticker.add((time) => {
        lenis.raf(time * 1000);
    });
    gsap.ticker.lagSmoothing(0);

    // Tautan jangkar halus untuk navigasi bagian landing
    document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
        anchor.addEventListener('click', (event) => {
            const targetId = anchor.getAttribute('href');
            if (!targetId || targetId === '#') {
                return;
            }
            const targetEl = document.querySelector(targetId);
            if (!targetEl) {
                return;
            }
            event.preventDefault();
            lenis.scrollTo(targetEl, {
                offset: -84,
                duration: 0.9,
            });
            if (typeof targetEl.focus === 'function') {
                targetEl.setAttribute('tabindex', '-1');
                targetEl.focus({ preventScroll: true });
            }
        });
    });

    // 1. Scroll Progress Indicator pada header sticky
    const progressBar = document.querySelector('[data-scroll-progress]');
    if (progressBar) {
        gsap.to(progressBar, {
            scaleX: 1,
            ease: 'none',
            scrollTrigger: {
                trigger: document.documentElement,
                start: 'top top',
                end: 'bottom bottom',
                scrub: true,
            },
        });
    }

    // 2. Hero Entrance ringan
    const heroItems = document.querySelectorAll('[data-hero-stagger]');
    if (heroItems.length > 0) {
        gsap.from(heroItems, {
            y: 16,
            opacity: 0,
            duration: 0.55,
            stagger: 0.08,
            ease: 'power3.out',
            clearProps: 'transform',
        });
    }

    // 3. Staggered Section Reveals (once: true)
    document.querySelectorAll('[data-reveal-section]').forEach((section) => {
        gsap.from(section, {
            y: 24,
            opacity: 0,
            duration: 0.6,
            ease: 'power3.out',
            clearProps: 'transform',
            scrollTrigger: {
                trigger: section,
                start: 'top 86%',
                once: true,
            },
        });
    });

    // 4. Number Counter Fakta Kunci di Hero
    document.querySelectorAll('[data-count-target]').forEach((el) => {
        const target = parseInt(el.dataset.countTarget || '0', 10);
        const state = { val: 0 };
        gsap.to(state, {
            val: target,
            duration: 0.75,
            ease: 'power2.out',
            scrollTrigger: {
                trigger: el,
                start: 'top 92%',
                once: true,
            },
            onUpdate: () => {
                el.textContent = Math.round(state.val).toString();
            },
        });
    });

    // 5. Transisi geser halus pada panel penjelasan sel matriks
    const detailPanel = document.querySelector('[data-matrix-detail]');
    if (detailPanel) {
        window.addEventListener('landing:cell-changed', () => {
            gsap.fromTo(
                detailPanel,
                { opacity: 0.65, x: 8 },
                { opacity: 1, x: 0, duration: 0.22, ease: 'power2.out', clearProps: 'transform' },
            );
        });
    }

    // 6. Urutan muat matriks 2-3 detik lalu diam
    if (matrixRoot) {
        const rows = matrixRoot.querySelectorAll('[data-matrix-row]');
        const featuredR02 = matrixRoot.querySelector('[data-featured-r02]');

        const tl = gsap.timeline({
            defaults: { ease: 'power3.out' },
            scrollTrigger: {
                trigger: matrixRoot,
                start: 'top 85%',
                once: true,
            },
        });

        if (rows.length > 0) {
            tl.from(rows, {
                opacity: 0,
                y: 10,
                clipPath: 'inset(0 100% 0 0)',
                duration: 1.15,
                stagger: 0.055,
                clearProps: 'clipPath,transform',
            });
        }

        if (featuredR02) {
            tl.fromTo(
                featuredR02,
                { scale: 0.94, opacity: 0.7 },
                {
                    scale: 1,
                    opacity: 1,
                    duration: 0.5,
                    clearProps: 'transform',
                    onStart: () => {
                        matrixRoot.dispatchEvent(new CustomEvent('landing:reveal-r02', { bubbles: true }));
                    },
                },
                '+=0.12',
            );
        }
    }
});
