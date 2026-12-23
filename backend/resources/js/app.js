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

// Bilah progres navigasi atas global
document.addEventListener('DOMContentLoaded', () => {
    const bar = document.getElementById('top-nav-progress');
    if (!bar) return;

    const startProgress = () => {
        if (window.smartReducedMotion()) return;
        bar.style.opacity = '1';
        bar.style.transform = 'scaleX(0.35)';
        requestAnimationFrame(() => {
            bar.style.transform = 'scaleX(0.78)';
        });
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

// Registrasi komponen Alpine untuk Dashboard Admin (bebas inline JS di atribut HTML)
Alpine.data('adminDashboard', (config = {}) => ({
    periode: config.periode || 'semester',
    tanggalMulaiAktif: config.tanggalMulai || '',
    tanggalSelesaiAktif: config.tanggalSelesai || '',
    dashboardUrl: config.dashboardUrl || '/admin/dashboard',
    loadingData: false,
    reclassifying: false,
    ajaxError: '',
    indicatorStyle: 'opacity: 0;',
    tabObserver: null,
    highlightedRoomId: config.highlightedRoomId ? Number(config.highlightedRoomId) : null,
    highlightedDate: config.highlightedDate || null,
    highlightedStart: config.highlightedStart || null,
    highlightedEnd: config.highlightedEnd || null,
    highlightFading: false,
    highlightFadeTimer: null,
    highlightTimer: null,
    matrixScrollHint: true,
    init() {
        this.$nextTick(() => {
            this.moveIndicator();
            if (document.fonts?.ready) {
                document.fonts.ready.then(() => this.moveIndicator());
            }
            if (typeof ResizeObserver !== 'undefined' && this.$refs.filterTabs) {
                this.tabObserver = new ResizeObserver(() => this.moveIndicator());
                this.tabObserver.observe(this.$refs.filterTabs);
            }
            if (this.highlightedRoomId) {
                this.scrollToMatriks(
                    this.highlightedRoomId,
                    this.highlightedDate,
                    this.highlightedStart,
                    this.highlightedEnd
                );
            } else if (window.location.hash === '#jalur-waktu') {
                const jalurEl = document.getElementById('jalur-waktu');
                jalurEl?.scrollIntoView({
                    behavior: window.smartReducedMotion?.() ? 'auto' : 'smooth',
                    block: 'start',
                });
            }
        });
        window.addEventListener('popstate', () => {
            this.muatPeriode(window.location.href, false);
        });
    },
    destroy() {
        this.tabObserver?.disconnect();
        if (this.highlightFadeTimer) clearTimeout(this.highlightFadeTimer);
        if (this.highlightTimer) clearTimeout(this.highlightTimer);
    },
    async muatPeriode(url, pushHistory = true) {
        this.loadingData = true;
        this.ajaxError = '';
        try {
            const res = await fetch(url, {
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html, application/json',
                },
            });
            if (!res.ok) {
                if (res.status === 422) {
                    const errJson = await res.json();
                    this.ajaxError = errJson.message || 'Rentang tanggal tidak valid.';
                    return;
                }
                throw new Error('Gagal memuat data dashboard.');
            }
            const html = await res.text();
            const container = this.$refs.analyticsContent;
            if (container) {
                container.innerHTML = html;
                const meta = container.firstElementChild;
                if (meta) {
                    this.periode = meta.dataset.periode || this.periode;
                    this.tanggalMulaiAktif = meta.dataset.tanggalMulai || this.tanggalMulaiAktif;
                    this.tanggalSelesaiAktif = meta.dataset.tanggalSelesai || this.tanggalSelesaiAktif;
                }
                window.Alpine?.initTree(container);
            }
            if (pushHistory) {
                window.history.pushState({}, '', url);
            }
            this.$nextTick(() => this.moveIndicator());
        } catch (_err) {
            this.ajaxError = 'Gagal memuat data untuk periode terpilih. Silakan coba lagi.';
        } finally {
            this.loadingData = false;
        }
    },
    pilihPeriode(kode) {
        this.periode = kode;
        this.$nextTick(() => this.moveIndicator());
        if (kode === 'kustom') return;
        const url = new URL(this.dashboardUrl, window.location.origin);
        url.searchParams.set('periode', kode);
        this.muatPeriode(url.toString(), true);
    },
    terapkanKustom() {
        const form = this.$refs.filterForm;
        if (!form) return;
        const data = new FormData(form);
        const url = new URL(this.dashboardUrl, window.location.origin);
        url.searchParams.set('periode', 'kustom');
        if (data.get('tanggal_mulai')) url.searchParams.set('tanggal_mulai', String(data.get('tanggal_mulai')));
        if (data.get('tanggal_selesai')) url.searchParams.set('tanggal_selesai', String(data.get('tanggal_selesai')));
        this.muatPeriode(url.toString(), true);
    },
    isCellHighlighted(roomId, date, intervals = []) {
        if (this.highlightedRoomId === null || Number(this.highlightedRoomId) !== Number(roomId)) {
            return false;
        }
        if (this.highlightedDate && this.highlightedDate !== date) {
            return false;
        }
        if (this.highlightedStart && this.highlightedEnd) {
            if (!Array.isArray(intervals) || intervals.length === 0) {
                return false;
            }
            return intervals.some((iv) => this.highlightedStart < iv.selesai && iv.mulai < this.highlightedEnd);
        }
        return true;
    },
    scrollToMatriks(roomId, date = null, mulai = null, selesai = null) {
        if (this.highlightFadeTimer) clearTimeout(this.highlightFadeTimer);
        if (this.highlightTimer) clearTimeout(this.highlightTimer);

        this.highlightedRoomId = Number(roomId);
        this.highlightedDate = date;
        this.highlightedStart = mulai;
        this.highlightedEnd = selesai;
        this.highlightFading = false;

        const reduced = Boolean(window.smartReducedMotion?.());
        const behavior = reduced ? 'auto' : 'smooth';

        this.$nextTick(() => {
            const sectionEl = document.getElementById('jalur-waktu') || document.getElementById('matriks-jalur-waktu');
            const scrollBox = document.getElementById('matriks-jalur-waktu');

            if (sectionEl) {
                sectionEl.scrollIntoView({ behavior, block: 'start' });
            }

            if (scrollBox) {
                const targetCell =
                    scrollBox.querySelector('[data-highlight-active="true"]') ||
                    (date ? scrollBox.querySelector(`[data-cell-room="${roomId}"][data-cell-date="${date}"]`) : null) ||
                    scrollBox.querySelector(`[data-cell-room="${roomId}"]`);

                if (targetCell) {
                    const stickyCol = scrollBox.querySelector('[data-sticky-col]');
                    const stickyWidth = stickyCol ? stickyCol.offsetWidth : 78;
                    const targetLeft = Math.max(
                        0,
                        targetCell.offsetLeft -
                            stickyWidth -
                            Math.max(0, (scrollBox.clientWidth - stickyWidth - targetCell.offsetWidth) / 2)
                    );
                    scrollBox.scrollTo({ left: targetLeft, behavior });
                    if (targetLeft > 8) this.matrixScrollHint = false;
                }
            }
        });

        const clearHighlight = () => {
            this.highlightedRoomId = null;
            this.highlightedDate = null;
            this.highlightedStart = null;
            this.highlightedEnd = null;
            this.highlightFading = false;
        };

        if (reduced) {
            this.highlightTimer = setTimeout(clearHighlight, 4500);
        } else {
            this.highlightFadeTimer = setTimeout(() => {
                this.highlightFading = true;
            }, 3800);
            this.highlightTimer = setTimeout(clearHighlight, 4500);
        }
    },
    moveIndicator() {
        const container = this.$refs.filterTabs;
        if (!container) return;
        const activeBtn = container.querySelector(`[data-periode='${this.periode}']`);
        if (!activeBtn) return;
        this.indicatorStyle = `width: ${activeBtn.offsetWidth}px; height: ${activeBtn.offsetHeight}px; transform: translate(${activeBtn.offsetLeft}px, ${activeBtn.offsetTop}px); opacity: 1;`;
    },
}));

Alpine.start();
