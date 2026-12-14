import gsap from 'gsap';
import { ScrollTrigger } from 'gsap/ScrollTrigger';
import Lenis from 'lenis';

gsap.registerPlugin(ScrollTrigger);

document.addEventListener('DOMContentLoaded', () => {
    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const matrixRoot = document.querySelector('[data-landing-matrix]');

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

    // Tautan jangkar halus untuk navigasi bagian landing (#tentang, #simulasi, #fitur, #pengembang)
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

    if (!matrixRoot) {
        return;
    }

    const rows = matrixRoot.querySelectorAll('[data-matrix-row]');
    const featuredR02 = matrixRoot.querySelector('[data-featured-r02]');
    const detailPanel = document.querySelector('[data-matrix-detail]');

    const tl = gsap.timeline({
        defaults: { ease: 'power3.out' },
    });

    // Satu urutan berdurasi ~2,4 detik: baris terisi lalu satu sel R02 menyorot dan menampilkan penjelasan, kemudian diam
    if (rows.length > 0) {
        tl.from(rows, {
            opacity: 0,
            y: 10,
            clipPath: 'inset(0 100% 0 0)',
            duration: 1.25,
            stagger: 0.06,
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
                duration: 0.55,
                clearProps: 'transform',
                onStart: () => {
                    matrixRoot.dispatchEvent(new CustomEvent('landing:reveal-r02', { bubbles: true }));
                },
            },
            '+=0.15',
        );
    }

    if (detailPanel) {
        tl.from(
            detailPanel,
            {
                opacity: 0,
                y: 8,
                duration: 0.45,
                clearProps: 'transform',
            },
            '<0.1',
        );
    }
});
