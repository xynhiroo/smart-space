import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

// Helper utilitas prefers-reduced-motion
window.smartReducedMotion = () =>
    window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

// Helper animasi hitung naik angka KPI (interruptible & menghormati reduced-motion)
window.smartCountUp = (el, target, decimals = 0, suffix = '') => {
    if (!el) return;
    const formatNum = (val) => {
        const fixed = val.toFixed(decimals);
        const [intPart, decPart] = fixed.split('.');
        const formattedInt = intPart.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
        return decimals > 0 ? `${formattedInt},${decPart}${suffix}` : `${formattedInt}${suffix}`;
    };

    if (window.smartReducedMotion() || target === 0) {
        el.textContent = formatNum(target);
        return;
    }

    const duration = 480;
    const start = performance.now();
    const step = (now) => {
        const progress = Math.min(1, (now - start) / duration);
        const eased = 1 - Math.pow(1 - progress, 3);
        el.textContent = formatNum(target * eased);
        if (progress < 1) {
            requestAnimationFrame(step);
        } else {
            el.textContent = formatNum(target);
        }
    };
    requestAnimationFrame(step);
};

// Bilah progres navigasi atas global + overlay skeleton halus
document.addEventListener('DOMContentLoaded', () => {
    const bar = document.getElementById('top-nav-progress');
    const overlay = document.getElementById('page-loading-overlay');

    const showOverlay = () => {
        if (!overlay || window.smartReducedMotion()) return;
        overlay.classList.remove('hidden', 'opacity-0');
        overlay.classList.add('opacity-100');
    };

    const hideOverlay = () => {
        if (!overlay) return;
        overlay.classList.add('hidden');
        overlay.classList.remove('opacity-100');
    };

    window.addEventListener('pageshow', hideOverlay);
    hideOverlay();

    if (!bar) return;

    const startProgress = () => {
        if (window.smartReducedMotion()) return;
        bar.style.opacity = '1';
        bar.style.transform = 'scaleX(0.35)';
        requestAnimationFrame(() => {
            bar.style.transform = 'scaleX(0.78)';
        });
        showOverlay();
    };

    const finishProgress = () => {
        if (window.smartReducedMotion()) {
            bar.style.opacity = '0';
            return;
        }
        bar.style.opacity = '1';
        bar.style.transform = 'scaleX(1)';
        setTimeout(() => {
            bar.style.opacity = '0';
            setTimeout(() => {
                bar.style.transform = 'scaleX(0)';
            }, 180);
        }, 160);
    };

    // Selesaikan sapuan awal saat muat/refresh
    if (!window.smartReducedMotion()) {
        bar.style.opacity = '1';
        bar.style.transform = 'scaleX(0.6)';
        requestAnimationFrame(() => finishProgress());
    }

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        const href = link.getAttribute('href') || '';
        if (
            href.startsWith('#') ||
            href.startsWith('javascript:') ||
            link.target === '_blank' ||
            link.hasAttribute('download')
        ) {
            return;
        }
        startProgress();
    });

    document.addEventListener('submit', () => {
        startProgress();
    });

    window.addEventListener('pageshow', () => {
        finishProgress();
    });
});

Alpine.start();
