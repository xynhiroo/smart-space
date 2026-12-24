import './bootstrap';

import Alpine from 'alpinejs';
import {
    Chart,
    BarController,
    BarElement,
    CategoryScale,
    LinearScale,
    Tooltip,
} from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, LinearScale, Tooltip);

window.Alpine = Alpine;

let utilisasiChartInstance = null;

const formatAngkaId = (value, decimals = 1) => {
    const num = Number(value);
    if (!Number.isFinite(num)) return '-';
    return num.toLocaleString('id-ID', {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
    });
};

const utilisasiBarPlugin = {
    id: 'utilisasiBarDecorations',
    afterDatasetsDraw(chart, _args, options) {
        const { ctx, chartArea, scales } = chart;
        if (!chartArea || !scales?.x || !scales?.y) return;

        const items = options?.items || [];
        const ambang = options?.ambang || null;

        // Garis acuan tipis batas kategori dari threshold_settings
        if (ambang) {
            const guides = [Number(ambang.low_max), Number(ambang.medium_max)].filter(
                (v) => Number.isFinite(v) && v > 0 && v < 100
            );
            ctx.save();
            ctx.strokeStyle = 'rgba(17, 34, 80, 0.16)';
            ctx.lineWidth = 1;
            ctx.setLineDash([3, 3]);
            guides.forEach((value) => {
                const xPos = Math.round(scales.x.getPixelForValue(value)) + 0.5;
                ctx.beginPath();
                ctx.moveTo(xPos, chartArea.top);
                ctx.lineTo(xPos, chartArea.bottom);
                ctx.stroke();
            });
            ctx.restore();
        }

        // Label persentase koma Indonesia di ujung kanan bar
        const meta = chart.getDatasetMeta(0);
        if (!meta?.data?.length) return;

        ctx.save();
        ctx.font = '600 11px "Hanken Grotesk", ui-sans-serif, system-ui, sans-serif';
        ctx.textBaseline = 'middle';
        ctx.textAlign = 'left';

        meta.data.forEach((bar, index) => {
            const item = items[index];
            if (!item) return;

            const isScheduled = Boolean(item.terjadwal && item.utilisasi_pct !== null);
            const label = isScheduled
                ? `${formatAngkaId(item.utilisasi_pct, 1)}%`
                : 'Tidak ada jadwal';

            const baseX = isScheduled ? bar.x + 8 : scales.x.getPixelForValue(0) + 8;
            ctx.fillStyle = isScheduled
                ? (item.status_ekstrem === 'terendah' ? '#92400E' : '#112250')
                : '#6B7280';
            ctx.fillText(label, baseX, bar.y);
        });

        ctx.restore();
    },
};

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
            this.renderUtilisasiChart();
        });
        window.addEventListener('popstate', () => {
            this.muatPeriode(window.location.href, false);
        });
    },
    destroy() {
        this.tabObserver?.disconnect();
        if (this.highlightFadeTimer) clearTimeout(this.highlightFadeTimer);
        if (this.highlightTimer) clearTimeout(this.highlightTimer);
        if (utilisasiChartInstance) {
            utilisasiChartInstance.destroy();
            utilisasiChartInstance = null;
        }
    },
    renderUtilisasiChart() {
        if (utilisasiChartInstance) {
            utilisasiChartInstance.destroy();
            utilisasiChartInstance = null;
        }

        const container = this.$refs.analyticsContent || document.getElementById('dashboard-analytics-content');
        if (!container) return;

        const scriptEl = container.querySelector('script[data-utilization-chart]');
        const canvas = container.querySelector('[data-utilization-chart-canvas]');
        if (!scriptEl || !canvas) return;

        let payload = null;
        try {
            payload = JSON.parse(scriptEl.textContent || '{}');
        } catch (_err) {
            return;
        }

        const items = Array.isArray(payload?.items) ? payload.items : [];
        if (items.length === 0) return;

        const reduced = Boolean(window.smartReducedMotion?.());
        const fontFamily = '"Hanken Grotesk", ui-sans-serif, system-ui, sans-serif';
        const hasUnscheduled = items.some((item) => !item.terjadwal);
        const rightPadding = hasUnscheduled ? 104 : 58;

        utilisasiChartInstance = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: items.map((item) => item.nama_ruangan),
                datasets: [
                    {
                        label: 'Utilisasi (%)',
                        data: items.map((item) => (item.terjadwal && item.utilisasi_pct !== null ? Number(item.utilisasi_pct) : 0)),
                        backgroundColor: items.map((item) => item.warna || 'rgba(60, 80, 125, 0.72)'),
                        borderRadius: { topRight: 4, bottomRight: 4, topLeft: 0, bottomLeft: 0 },
                        borderSkipped: 'left',
                        barThickness: items.length > 10 ? 16 : 20,
                        maxBarThickness: 24,
                    },
                ],
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                animation: reduced ? false : { duration: 320 },
                layout: {
                    padding: {
                        top: 4,
                        right: rightPadding,
                        bottom: 4,
                        left: 0,
                    },
                },
                scales: {
                    x: {
                        min: 0,
                        max: 100,
                        grid: {
                            color: 'rgba(217, 203, 194, 0.45)',
                            drawTicks: false,
                        },
                        border: {
                            display: false,
                        },
                        ticks: {
                            stepSize: 20,
                            padding: 6,
                            color: '#5C6470',
                            font: {
                                family: fontFamily,
                                size: 11,
                            },
                            callback: (value) => `${value}%`,
                        },
                    },
                    y: {
                        grid: {
                            display: false,
                        },
                        border: {
                            display: false,
                        },
                        ticks: {
                            color: '#112250',
                            padding: 8,
                            font: {
                                family: fontFamily,
                                size: 12,
                                weight: '500',
                            },
                        },
                    },
                },
                plugins: {
                    legend: {
                        display: false,
                    },
                    tooltip: {
                        enabled: true,
                        backgroundColor: '#112250',
                        titleColor: '#FFFFFF',
                        bodyColor: '#F6F3EE',
                        borderColor: '#3C507D',
                        borderWidth: 1,
                        padding: 10,
                        cornerRadius: 8,
                        displayColors: false,
                        titleFont: {
                            family: fontFamily,
                            size: 12,
                            weight: '600',
                        },
                        bodyFont: {
                            family: fontFamily,
                            size: 11,
                            weight: '400',
                        },
                        callbacks: {
                            title: (tooltipItems) => {
                                const idx = tooltipItems?.[0]?.dataIndex ?? 0;
                                const item = items[idx];
                                if (!item) return '';
                                return `${item.nama_ruangan} (${item.posisi_label})`;
                            },
                            label: (context) => {
                                const item = items[context.dataIndex];
                                if (!item) return '';
                                if (!item.terjadwal || item.utilisasi_pct === null) {
                                    return 'Utilisasi: Tidak ada jadwal';
                                }
                                const kategoriText = item.kategori_label ? ` (Kategori: ${item.kategori_label})` : '';
                                return `Utilisasi: ${formatAngkaId(item.utilisasi_pct, 1)}%${kategoriText}`;
                            },
                            afterLabel: (context) => {
                                const item = items[context.dataIndex];
                                if (!item || !item.terjadwal) {
                                    return 'Volume jam: 0,0 jam terjadwal';
                                }
                                return `Volume jam: ${formatAngkaId(item.jam_terpakai, 1)} jam terpakai dari ${formatAngkaId(item.jam_terjadwal, 1)} jam terjadwal`;
                            },
                        },
                    },
                    utilisasiBarDecorations: {
                        items,
                        ambang: payload?.ambang || null,
                    },
                },
            },
            plugins: [utilisasiBarPlugin],
        });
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
            this.$nextTick(() => this.renderUtilisasiChart());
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

// Registrasi komponen Alpine untuk Kelola Ruangan & Modal Detail SS3-14
Alpine.data('roomManagement', (config = {}) => ({
    storeUrl: config.storeUrl || '/admin/rooms',
    indexUrl: config.indexUrl || '/admin/rooms',
    requestController: null,
    detailController: null,
    lastUrl: null,
    submitting: false,

    // State Tooltip Melayang (posisi fixed agar tidak terpotong overflow-x-auto)
    tooltip: {
        visible: false,
        text: '',
        x: 0,
        y: 0,
    },

    // State Modal Form Tambah / Ubah Ruangan
    formMode: 'create',
    formAction: config.storeUrl || '/admin/rooms',
    formData: {
        id: '',
        nama_ruangan: '',
        kapasitas: '',
        lokasi: '',
        status: 'tersedia',
    },

    // Cache data ruangan dari <script type="application/json" id="rooms-data-json">
    roomsMap: {},

    // State Modal Detail Ruangan (SS3-14)
    detailRoomId: null,
    detailRoomName: '',
    detailBaseUrl: '',
    detailPeriod: 'semester',
    detailStatus: '',
    detailPage: 1,
    detailLoading: false,
    detailError: '',
    detailData: null,

    init() {
        this.lastUrl = new URL(window.location.href);
        this.loadRoomsMap();

        if (config.reopen?.hasErrors) {
            this.formMode = config.reopen.mode || 'create';
            this.formAction = config.reopen.action || this.storeUrl;
            this.formData = {
                id: String(config.reopen.form?.id ?? ''),
                nama_ruangan: String(config.reopen.form?.nama_ruangan ?? ''),
                kapasitas: config.reopen.form?.kapasitas ?? '',
                lokasi: String(config.reopen.form?.lokasi ?? ''),
                status: String(config.reopen.form?.status ?? 'tersedia'),
            };
            this.$nextTick(() => {
                const dialog = this.getFormDialog();
                if (dialog?.showModal && !dialog.open) {
                    dialog.showModal();
                }
            });
        }

        window.addEventListener('scroll', () => this.hideTooltip(), { passive: true, capture: true });
        window.addEventListener('resize', () => this.hideTooltip(), { passive: true });
    },

    loadRoomsMap() {
        const scriptEl = document.getElementById('rooms-data-json');
        if (!scriptEl) {
            this.roomsMap = {};
            return;
        }
        try {
            const parsed = JSON.parse(scriptEl.textContent || '{}');
            this.roomsMap = parsed && typeof parsed === 'object' ? parsed : {};
        } catch (_err) {
            this.roomsMap = {};
        }
    },

    getFormDialog() {
        return this.$refs.formModal || document.getElementById('room-form-modal');
    },

    getDetailDialog() {
        return this.$refs.detailModal || document.getElementById('room-detail-modal');
    },

    // Tooltip Helper
    showTooltip(event, text) {
        const target = event?.currentTarget;
        if (!target || !text) return;
        const rect = target.getBoundingClientRect();
        const halfEst = Math.min(72, Math.max(40, text.length * 4));
        const rawX = rect.left + rect.width / 2;
        const clampedX = Math.max(halfEst + 8, Math.min(window.innerWidth - halfEst - 8, rawX));
        const topY = Math.max(36, rect.top - 8);
        this.tooltip = {
            visible: true,
            text,
            x: Math.round(clampedX),
            y: Math.round(topY),
        };
    },
    hideTooltip() {
        this.tooltip.visible = false;
    },

    // Aksi Baris & Modal Form
    openCreate() {
        this.hideTooltip();
        this.submitting = false;
        this.formMode = 'create';
        this.formAction = this.storeUrl;
        this.formData = {
            id: '',
            nama_ruangan: '',
            kapasitas: '',
            lokasi: '',
            status: 'tersedia',
        };
        const dialog = this.getFormDialog();
        if (dialog?.showModal) {
            if (!dialog.open) dialog.showModal();
            this.$nextTick(() => {
                document.getElementById('modal-nama-ruangan')?.focus();
            });
        }
    },
    openEditById(roomId) {
        this.loadRoomsMap();
        const room = this.roomsMap[String(roomId)] || this.roomsMap[roomId];
        if (!room) return;
        this.openEdit(room);
    },
    openEdit(room = {}) {
        this.hideTooltip();
        this.submitting = false;
        this.formMode = 'edit';
        this.formAction = room.update_url || `${this.storeUrl}/${room.id}`;
        this.formData = {
            id: String(room.id ?? ''),
            nama_ruangan: String(room.nama_ruangan ?? ''),
            kapasitas: room.kapasitas !== null && room.kapasitas !== undefined ? String(room.kapasitas) : '',
            lokasi: String(room.lokasi ?? ''),
            status: room.status === 'tidak_tersedia' || room.status === 'tidak tersedia' ? 'tidak tersedia' : 'tersedia',
        };
        const dialog = this.getFormDialog();
        if (dialog?.showModal) {
            if (!dialog.open) dialog.showModal();
            this.$nextTick(() => {
                document.getElementById('modal-nama-ruangan')?.focus();
            });
        }
    },
    closeForm() {
        this.submitting = false;
        const dialog = this.getFormDialog();
        if (dialog?.open) {
            dialog.close();
        }
    },
    openDeleteConfirm(roomId) {
        this.hideTooltip();
        const dialog = document.getElementById(`delete-room-${roomId}`);
        if (dialog?.showModal && !dialog.open) {
            dialog.showModal();
        }
    },
    handleRowClick(event, rowEl) {
        if (event.target.closest('button, a, [data-row-actions]')) {
            return;
        }
        const roomId = rowEl?.dataset?.roomRow;
        if (roomId) {
            this.openDetailById(Number(roomId));
        }
    },

    // Modal Detail Ruangan (SS3-14)
    openDetailById(roomId) {
        this.loadRoomsMap();
        const room = this.roomsMap[String(roomId)] || this.roomsMap[roomId];
        if (!room) {
            this.openDetail(roomId, '', `${this.storeUrl}/${roomId}/detail`);
            return;
        }
        this.openDetail(room.id, room.nama_ruangan || '', room.detail_url || `${this.storeUrl}/${room.id}/detail`);
    },
    openDetail(roomId, roomName = '', detailUrl = '') {
        this.hideTooltip();
        this.detailRoomId = roomId;
        this.detailRoomName = roomName;
        this.detailBaseUrl = detailUrl || `${this.storeUrl}/${roomId}/detail`;
        this.detailPeriod = 'semester';
        this.detailStatus = '';
        this.detailPage = 1;
        this.detailData = null;
        this.detailError = '';

        const dialog = this.getDetailDialog();
        if (dialog?.showModal && !dialog.open) {
            dialog.showModal();
        }
        this.fetchDetail();
    },
    closeDetail() {
        if (this.detailController) {
            this.detailController.abort();
            this.detailController = null;
        }
        const dialog = this.getDetailDialog();
        if (dialog?.open) {
            dialog.close();
        }
    },
    setDetailPeriod(periode) {
        if (this.detailPeriod === periode && !this.detailError) return;
        this.detailPeriod = periode;
        this.detailPage = 1;
        this.fetchDetail();
    },
    setDetailStatus(status) {
        if (this.detailStatus === status) return;
        this.detailStatus = status;
        this.detailPage = 1;
        this.fetchDetail();
    },
    goToDetailPage(page) {
        const lastPage = this.detailData?.history?.pagination?.last_page ?? 1;
        if (page < 1 || page > lastPage || page === this.detailPage) return;
        this.detailPage = page;
        this.fetchDetail();
    },
    async fetchDetail() {
        if (!this.detailBaseUrl) return;
        if (this.detailController) {
            this.detailController.abort();
        }
        this.detailController = new AbortController();
        const activeController = this.detailController;

        this.detailLoading = true;
        this.detailError = '';

        const url = new URL(this.detailBaseUrl, window.location.origin);
        url.searchParams.set('periode', this.detailPeriod);
        if (this.detailStatus) {
            url.searchParams.set('status', this.detailStatus);
        }
        url.searchParams.set('page', String(this.detailPage));

        try {
            const response = await fetch(url.toString(), {
                signal: activeController.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'application/json',
                },
            });
            if (!response.ok) {
                throw new Error('Gagal memuat detail ruangan.');
            }
            const data = await response.json();
            this.detailData = data;
            if (data?.room?.nama_ruangan) {
                this.detailRoomName = data.room.nama_ruangan;
            }
        } catch (err) {
            if (err.name !== 'AbortError') {
                this.detailError = 'Detail ruangan belum dapat dimuat. Silakan coba beberapa saat lagi.';
            }
        } finally {
            if (this.detailController === activeController) {
                this.detailController = null;
                this.detailLoading = false;
            }
        }
    },

    // Formatters & Class Helpers untuk Detail Modal
    formatDecimal(value) {
        if (value === null || value === undefined || Number.isNaN(Number(value))) return '-';
        return Number(value).toLocaleString('id-ID', {
            minimumFractionDigits: 1,
            maximumFractionDigits: 1,
        });
    },
    utilizationSummaryText() {
        const u = this.detailData?.utilisasi;
        if (!u || !u.menit_terjadwal) {
            return 'Belum ada sesi terjadwal pada periode ini';
        }
        return `Terpakai ${this.formatDecimal(u.jam_terpakai)} dari ${this.formatDecimal(u.jam_terjadwal)} jam terjadwal`;
    },
    formatMinutesPair(terpakai, terjadwal) {
        const a = terpakai !== null && terpakai !== undefined ? Number(terpakai) : null;
        const b = terjadwal !== null && terjadwal !== undefined ? Number(terjadwal) : null;
        if (a === null && b === null) return '-';
        const aText = a !== null ? a.toLocaleString('id-ID') : '-';
        const bText = b !== null && b > 0 ? b.toLocaleString('id-ID') : '-';
        return `${aText} / ${bText}`;
    },
    utilizationBadgeClass(kategori) {
        if (kategori === 'tinggi') return 'border-ok-text/20 bg-ok-bg text-ok-text';
        if (kategori === 'sedang') return 'border-warn-text/20 bg-warn-bg text-warn-text';
        if (kategori === 'rendah') return 'border-bad-text/20 bg-bad-bg text-bad-text';
        return 'border-line bg-paper text-muted';
    },
    statusBadgeClass(status) {
        if (status === 'sesuai_jadwal') return 'border-ok-text/20 bg-ok-bg text-ok-text';
        if (status === 'kosong_meski_terjadwal') return 'border-warn-text/20 bg-warn-bg text-warn-text';
        if (status === 'dipakai_di_luar_jadwal') return 'border-bad-text/20 bg-bad-bg text-bad-text';
        return 'border-line bg-paper text-ink';
    },
    timelineSegmentClass(status) {
        if (status === 'sesuai_jadwal') return 'border-ok-text/30 bg-ok-bg';
        if (status === 'kosong_meski_terjadwal') return 'border-warn-text/35 bg-warn-bg pattern-r02-dots';
        if (status === 'dipakai_di_luar_jadwal') return 'border-bad-text/35 bg-bad-bg pattern-r03-hatch';
        return 'border-line bg-paper';
    },

    // Live Filter & Pagination Tabel
    makeFilterUrl() {
        const form = this.$refs.filterForm;
        const url = new URL(form?.action || this.indexUrl, window.location.origin);
        if (form) {
            const data = new FormData(form);
            for (const [key, value] of data.entries()) {
                const normalized = String(value).trim();
                if (normalized) url.searchParams.set(key, normalized);
            }
        }
        url.searchParams.delete('page');
        return url;
    },
    showTableSkeleton() {
        const skeleton = this.$refs.skeleton;
        const results = this.$refs.results;
        if (!skeleton || !results) return;
        const reduce = Boolean(window.smartReducedMotion?.());
        skeleton.hidden = false;
        skeleton.classList.toggle('transition-none', reduce);
        if (reduce) skeleton.classList.remove('opacity-0');
        else requestAnimationFrame(() => skeleton.classList.remove('opacity-0'));
        results.setAttribute('aria-busy', 'true');
    },
    hideTableSkeleton() {
        const skeleton = this.$refs.skeleton;
        const results = this.$refs.results;
        if (!skeleton || !results) return;
        const reduce = Boolean(window.smartReducedMotion?.());
        skeleton.classList.toggle('transition-none', reduce);
        skeleton.classList.add('opacity-0');
        results.removeAttribute('aria-busy');
        window.setTimeout(() => {
            skeleton.hidden = true;
        }, reduce ? 0 : 220);
    },
    async refreshTable(url = null) {
        const targetUrl = url instanceof URL ? url : this.makeFilterUrl();
        if (this.requestController) this.requestController.abort();
        this.requestController = new AbortController();
        const activeController = this.requestController;
        this.lastUrl = new URL(targetUrl.toString(), window.location.origin);
        if (this.$refs.errorBox) this.$refs.errorBox.hidden = true;
        this.showTableSkeleton();
        this.hideTooltip();

        try {
            const response = await fetch(this.lastUrl, {
                signal: activeController.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
                },
            });
            if (!response.ok) throw new Error('Permintaan gagal');
            if (this.$refs.results) {
                this.$refs.results.innerHTML = await response.text();
                window.Alpine?.initTree(this.$refs.results);
                this.loadRoomsMap();
            }
            window.history.replaceState({}, '', this.lastUrl);
            if (this.$refs.errorBox) this.$refs.errorBox.hidden = true;
        } catch (error) {
            if (error.name !== 'AbortError' && this.$refs.errorBox) {
                this.$refs.errorBox.hidden = false;
            }
        } finally {
            if (this.requestController === activeController) {
                this.requestController = null;
                this.hideTableSkeleton();
            }
        }
    },
    resetFilters(href) {
        const form = this.$refs.filterForm;
        if (form) {
            const cari = form.querySelector('[name="cari"]');
            if (cari) cari.value = '';
            form.querySelectorAll('select').forEach((select) => {
                select.value = '';
            });
        }
        this.refreshTable(new URL(href || this.indexUrl, window.location.origin));
    },
    handlePaginationClick(event) {
        const pageLink = event.target.closest('nav a[href], .pagination a[href]');
        if (!pageLink) return;
        event.preventDefault();
        this.refreshTable(new URL(pageLink.href, window.location.origin));
    },
}));

// Registrasi komponen Alpine untuk Kelola Jadwal (Tabel, Kalender Mingguan & Modal <dialog>)
Alpine.data('scheduleManagement', (config = {}) => ({
    storeUrl: config.storeUrl || '/admin/schedules',
    indexUrl: config.indexUrl || '/admin/schedules',
    viewMode: config.viewMode === 'kalender' ? 'kalender' : 'tabel',
    firstRoomId: config.firstRoomId ? String(config.firstRoomId) : '',
    requestController: null,
    debounceTimer: null,
    lastUrl: null,
    submitting: false,

    // State Tooltip Melayang (posisi fixed agar tidak terpotong overflow-x-auto)
    tooltip: {
        visible: false,
        text: '',
        x: 0,
        y: 0,
    },

    // State Modal Form Tambah / Ubah Jadwal
    formMode: 'create',
    formAction: config.storeUrl || '/admin/schedules',
    formData: {
        id: '',
        room_id: '',
        hari: '',
        jam_mulai: '',
        jam_selesai: '',
        mata_kuliah: '',
        kelas: '',
        shift: '',
        dosen: '',
    },

    // Cache data jadwal dari <script type="application/json" id="schedules-data-json">
    schedulesMap: {},

    // State Modal Detail Jadwal
    detailSchedule: null,

    init() {
        this.lastUrl = new URL(window.location.href);
        this.loadSchedulesMap();

        if (config.reopen?.hasErrors) {
            this.formMode = config.reopen.mode || 'create';
            this.formAction = config.reopen.action || this.storeUrl;
            this.formData = {
                id: String(config.reopen.form?.id ?? ''),
                room_id: String(config.reopen.form?.room_id ?? ''),
                hari: String(config.reopen.form?.hari ?? ''),
                jam_mulai: String(config.reopen.form?.jam_mulai ?? ''),
                jam_selesai: String(config.reopen.form?.jam_selesai ?? ''),
                mata_kuliah: String(config.reopen.form?.mata_kuliah ?? ''),
                kelas: String(config.reopen.form?.kelas ?? ''),
                shift: String(config.reopen.form?.shift ?? ''),
                dosen: String(config.reopen.form?.dosen ?? ''),
            };
            this.$nextTick(() => {
                const dialog = this.getFormDialog();
                if (dialog?.showModal && !dialog.open) {
                    dialog.showModal();
                }
            });
        }

        const importDialog = document.getElementById('import-schedule-dialog');
        if (importDialog && importDialog.dataset.autoOpen === 'true' && typeof importDialog.showModal === 'function' && !importDialog.open) {
            importDialog.showModal();
        }

        window.addEventListener('scroll', () => this.hideTooltip(), { passive: true, capture: true });
        window.addEventListener('resize', () => this.hideTooltip(), { passive: true });
    },

    loadSchedulesMap() {
        const scriptEl = document.getElementById('schedules-data-json');
        if (!scriptEl) {
            this.schedulesMap = {};
            return;
        }
        try {
            const parsed = JSON.parse(scriptEl.textContent || '{}');
            this.schedulesMap = parsed && typeof parsed === 'object' ? parsed : {};
        } catch (_err) {
            this.schedulesMap = {};
        }
    },

    getFormDialog() {
        return this.$refs.formModal || document.getElementById('schedule-form-modal');
    },

    getDetailDialog() {
        return this.$refs.detailModal || document.getElementById('schedule-detail-modal');
    },

    // Tooltip Helper
    showTooltip(event, text) {
        const target = event?.currentTarget;
        if (!target || !text) return;
        const rect = target.getBoundingClientRect();
        const halfEst = Math.min(84, Math.max(40, text.length * 4));
        const rawX = rect.left + rect.width / 2;
        const clampedX = Math.max(halfEst + 8, Math.min(window.innerWidth - halfEst - 8, rawX));
        const topY = Math.max(36, rect.top - 8);
        this.tooltip = {
            visible: true,
            text,
            x: Math.round(clampedX),
            y: Math.round(topY),
        };
    },
    hideTooltip() {
        this.tooltip.visible = false;
    },

    // Aksi Baris, Kartu, Blok Kalender & Modal Form
    openCreate() {
        this.hideTooltip();
        this.submitting = false;
        this.formMode = 'create';
        this.formAction = this.storeUrl;

        const roomSelect = this.$refs.filterForm?.querySelector('[name="room_id"]');
        const activeRoomId = this.viewMode === 'kalender' && roomSelect?.value ? roomSelect.value : '';

        this.formData = {
            id: '',
            room_id: activeRoomId,
            hari: '',
            jam_mulai: '',
            jam_selesai: '',
            mata_kuliah: '',
            kelas: '',
            shift: '',
            dosen: '',
        };
        const dialog = this.getFormDialog();
        if (dialog?.showModal) {
            if (!dialog.open) dialog.showModal();
            this.$nextTick(() => {
                document.getElementById('modal-schedule-room-id')?.focus();
            });
        }
    },
    openEditById(scheduleId) {
        this.loadSchedulesMap();
        const schedule = this.schedulesMap[String(scheduleId)] || this.schedulesMap[scheduleId];
        if (!schedule) return;
        this.openEdit(schedule);
    },
    openEdit(schedule = {}) {
        this.hideTooltip();
        this.closeDetail();
        this.submitting = false;
        this.formMode = 'edit';
        this.formAction = schedule.update_url || `${this.storeUrl}/${schedule.id}`;
        this.formData = {
            id: String(schedule.id ?? ''),
            room_id: String(schedule.room_id ?? ''),
            hari: String(schedule.hari ?? ''),
            jam_mulai: String(schedule.jam_mulai ?? ''),
            jam_selesai: String(schedule.jam_selesai ?? ''),
            mata_kuliah: String(schedule.mata_kuliah ?? ''),
            kelas: String(schedule.kelas ?? ''),
            shift: String(schedule.shift ?? ''),
            dosen: String(schedule.dosen ?? ''),
        };
        const dialog = this.getFormDialog();
        if (dialog?.showModal) {
            if (!dialog.open) dialog.showModal();
            this.$nextTick(() => {
                document.getElementById('modal-schedule-room-id')?.focus();
            });
        }
    },
    closeForm() {
        this.submitting = false;
        const dialog = this.getFormDialog();
        if (dialog?.open) {
            dialog.close();
        }
    },
    openDetailById(scheduleId) {
        this.hideTooltip();
        this.loadSchedulesMap();
        const schedule = this.schedulesMap[String(scheduleId)] || this.schedulesMap[scheduleId];
        if (!schedule) return;
        this.detailSchedule = schedule;
        const dialog = this.getDetailDialog();
        if (dialog?.showModal && !dialog.open) {
            dialog.showModal();
        }
    },
    closeDetail() {
        const dialog = this.getDetailDialog();
        if (dialog?.open) {
            dialog.close();
        }
    },
    openDeleteConfirm(scheduleId) {
        this.hideTooltip();
        this.closeDetail();
        const dialog = document.getElementById(`delete-schedule-${scheduleId}`);
        if (dialog?.showModal && !dialog.open) {
            dialog.showModal();
        }
    },
    handleRowClick(event, rowEl) {
        if (event.target.closest('button, a, [data-row-actions]')) {
            return;
        }
        const scheduleId = rowEl?.dataset?.scheduleRow;
        if (scheduleId) {
            this.openDetailById(Number(scheduleId));
        }
    },

    // Segmented Control Kalender | Tabel
    setViewMode(mode) {
        const target = mode === 'kalender' ? 'kalender' : 'tabel';
        if (this.viewMode === target) return;
        this.viewMode = target;

        const form = this.$refs.filterForm;
        if (form) {
            const viewInput = form.querySelector('[name="view"]');
            if (viewInput) viewInput.value = target;

            if (target === 'kalender') {
                const roomSelect = form.querySelector('[name="room_id"]');
                if (roomSelect && !roomSelect.value && this.firstRoomId) {
                    roomSelect.value = this.firstRoomId;
                }
            }
        }
        this.refreshResults();
    },

    // Live Filter & Pagination
    makeFilterUrl() {
        const form = this.$refs.filterForm;
        const url = new URL(form?.action || this.indexUrl, window.location.origin);
        if (form) {
            const data = new FormData(form);
            for (const [key, value] of data.entries()) {
                const normalized = String(value).trim();
                if (normalized) url.searchParams.set(key, normalized);
            }
        }
        url.searchParams.set('view', this.viewMode);
        url.searchParams.delete('page');
        return url;
    },
    showSkeleton() {
        const skeleton = this.$refs.skeleton;
        const results = this.$refs.results;
        if (!skeleton || !results) return;
        const reduce = Boolean(window.smartReducedMotion?.());
        skeleton.hidden = false;
        skeleton.classList.toggle('transition-none', reduce);
        if (reduce) skeleton.classList.remove('opacity-0');
        else requestAnimationFrame(() => skeleton.classList.remove('opacity-0'));
        results.setAttribute('aria-busy', 'true');
    },
    hideSkeleton() {
        const skeleton = this.$refs.skeleton;
        const results = this.$refs.results;
        if (!skeleton || !results) return;
        const reduce = Boolean(window.smartReducedMotion?.());
        skeleton.classList.toggle('transition-none', reduce);
        skeleton.classList.add('opacity-0');
        results.removeAttribute('aria-busy');
        window.setTimeout(() => {
            skeleton.hidden = true;
        }, reduce ? 0 : 220);
    },
    async refreshResults(url = null) {
        const targetUrl = url instanceof URL ? url : this.makeFilterUrl();
        if (this.requestController) this.requestController.abort();
        this.requestController = new AbortController();
        const activeController = this.requestController;
        this.lastUrl = new URL(targetUrl.toString(), window.location.origin);
        if (this.$refs.errorBox) this.$refs.errorBox.hidden = true;
        this.showSkeleton();
        this.hideTooltip();

        try {
            const response = await fetch(this.lastUrl, {
                signal: activeController.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
                },
            });
            if (!response.ok) throw new Error('Permintaan gagal');
            if (this.$refs.results) {
                this.$refs.results.innerHTML = await response.text();
                window.Alpine?.initTree(this.$refs.results);
                this.loadSchedulesMap();
            }
            window.history.replaceState({}, '', this.lastUrl);
            if (this.$refs.errorBox) this.$refs.errorBox.hidden = true;
        } catch (error) {
            if (error.name !== 'AbortError' && this.$refs.errorBox) {
                this.$refs.errorBox.hidden = false;
            }
        } finally {
            if (this.requestController === activeController) {
                this.requestController = null;
                this.hideSkeleton();
            }
        }
    },
    resetFilters(href) {
        const form = this.$refs.filterForm;
        if (form) {
            const cari = form.querySelector('[name="cari"]');
            if (cari) cari.value = '';
            const hari = form.querySelector('[name="hari"]');
            if (hari) hari.value = '';
            const room = form.querySelector('[name="room_id"]');
            if (room) {
                room.value = this.viewMode === 'kalender' ? this.firstRoomId : '';
            }
        }
        const target = new URL(href || this.indexUrl, window.location.origin);
        target.searchParams.set('view', this.viewMode);
        if (this.viewMode === 'kalender' && this.firstRoomId) {
            target.searchParams.set('room_id', this.firstRoomId);
        }
        this.refreshResults(target);
    },
    handlePaginationClick(event) {
        const pageLink = event.target.closest('nav a[href], .pagination a[href]');
        if (!pageLink) return;
        event.preventDefault();
        this.refreshResults(new URL(pageLink.href, window.location.origin));
    },
}));

// Registrasi komponen Alpine untuk Laporan Pemanfaatan Ruang (SS3-07) & Kalender Rentang Tanggal Inline
Alpine.data('reportPage', (config = {}) => {
    const NAMA_BULAN = [
        'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    const isoToday = () => {
        const now = new Date();
        const y = now.getFullYear();
        const m = String(now.getMonth() + 1).padStart(2, '0');
        const d = String(now.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };
    const parseIso = (iso) => {
        if (!iso || !/^\d{4}-\d{2}-\d{2}$/.test(iso)) return null;
        const [y, m, d] = iso.split('-').map(Number);
        const dt = new Date(y, m - 1, d);
        if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) return null;
        return dt;
    };
    const toIso = (date) => {
        const y = date.getFullYear();
        const m = String(date.getMonth() + 1).padStart(2, '0');
        const d = String(date.getDate()).padStart(2, '0');
        return `${y}-${m}-${d}`;
    };
    const formatIdDate = (iso) => {
        const dt = parseIso(iso);
        if (!dt) return '';
        const d = String(dt.getDate()).padStart(2, '0');
        const m = String(dt.getMonth() + 1).padStart(2, '0');
        const y = dt.getFullYear();
        return `${d}/${m}/${y}`;
    };
    const parseIdOrIsoDate = (raw) => {
        const text = String(raw || '').trim();
        let y;
        let m;
        let d;
        const idMatch = /^(\d{2})\/(\d{2})\/(\d{4})$/.exec(text);
        const isoMatch = /^(\d{4})-(\d{2})-(\d{2})$/.exec(text);
        if (idMatch) {
            d = Number(idMatch[1]);
            m = Number(idMatch[2]);
            y = Number(idMatch[3]);
        } else if (isoMatch) {
            y = Number(isoMatch[1]);
            m = Number(isoMatch[2]);
            d = Number(isoMatch[3]);
        } else {
            return null;
        }
        const dt = new Date(y, m - 1, d);
        if (dt.getFullYear() !== y || dt.getMonth() !== m - 1 || dt.getDate() !== d) {
            return null;
        }
        return toIso(dt);
    };

    const initialStart = config.initialStart || isoToday();
    const initialEnd = config.initialEnd || initialStart;
    const initialDate = parseIso(initialStart) || new Date();
    const initialRoomIds = Array.isArray(config.initialRoomIds)
        ? config.initialRoomIds.map((id) => String(id))
        : [];

    return {
        previewUrl: config.previewUrl || '/admin/reports/pratinjau',
        downloadBaseUrl: config.downloadUrl || '/admin/reports/unduh',
        presetRanges: config.presetRanges || {},
        rooms: Array.isArray(config.rooms) ? config.rooms : [],
        totalRooms: Number(config.totalRooms ?? 0),

        periode: config.initialPeriode || 'semester',
        tanggalMulai: initialStart,
        tanggalSelesai: initialEnd,
        tanggalMulaiDisplay: formatIdDate(initialStart),
        tanggalSelesaiDisplay: formatIdDate(initialEnd),
        tanggalMulaiError: '',
        tanggalSelesaiError: '',
        calYear: initialDate.getFullYear(),
        calMonth: initialDate.getMonth(),
        rangePickStage: 'start',
        todayIso: isoToday(),

        roomDropdownOpen: false,
        allRoomsSelected: initialRoomIds.length === 0,
        selectedRoomIds: initialRoomIds,
        isi: Array.isArray(config.initialIsi) && config.initialIsi.length > 0
            ? [...config.initialIsi]
            : ['ringkasan_utilisasi', 'status_per_ruang', 'pemakaian_luar_jadwal', 'insight'],

        loadingPreview: false,
        downloadingFormat: '',
        validationError: '',
        previewError: '',
        statusMessage: '',
        previewController: null,

        init() {
            this.tanggalMulaiDisplay = formatIdDate(this.tanggalMulai);
            this.tanggalSelesaiDisplay = formatIdDate(this.tanggalSelesai);
        },

        get monthYearLabel() {
            return `${NAMA_BULAN[this.calMonth]} ${this.calYear}`;
        },

        get dateRangeInvalid() {
            return Boolean(this.tanggalMulai && this.tanggalSelesai && this.tanggalMulai > this.tanggalSelesai);
        },

        get isiInvalid() {
            return this.isi.length === 0;
        },

        get roomSummaryLabel() {
            if (this.allRoomsSelected || this.selectedRoomIds.length === 0) {
                return `Semua ${this.totalRooms} ruangan`;
            }
            if (this.selectedRoomIds.length === 1) {
                const found = this.rooms.find((r) => String(r.id) === String(this.selectedRoomIds[0]));
                return found ? found.nama_ruangan : '1 ruangan dipilih';
            }
            return `${this.selectedRoomIds.length} ruangan dipilih`;
        },

        get rangeSummary() {
            const start = parseIso(this.tanggalMulai);
            const end = parseIso(this.tanggalSelesai);
            if (!start && !end) return 'Pilih tanggal mulai dan selesai';
            if (start && !end) return `${start.getDate()} ${NAMA_BULAN[start.getMonth()]} ${start.getFullYear()}`;
            if (!start && end) return `${end.getDate()} ${NAMA_BULAN[end.getMonth()]} ${end.getFullYear()}`;
            if (this.tanggalMulai > this.tanggalSelesai) {
                return 'Tanggal mulai melewati tanggal selesai';
            }
            if (this.tanggalMulai === this.tanggalSelesai) {
                return `${start.getDate()} ${NAMA_BULAN[start.getMonth()]} ${start.getFullYear()}`;
            }
            if (start.getFullYear() === end.getFullYear()) {
                return `${start.getDate()} ${NAMA_BULAN[start.getMonth()]} - ${end.getDate()} ${NAMA_BULAN[end.getMonth()]} ${end.getFullYear()}`;
            }
            return `${start.getDate()} ${NAMA_BULAN[start.getMonth()]} ${start.getFullYear()} - ${end.getDate()} ${NAMA_BULAN[end.getMonth()]} ${end.getFullYear()}`;
        },

        get calendarDays() {
            const firstOfMonth = new Date(this.calYear, this.calMonth, 1);
            // Monday-first offset: JS Sunday=0 -> 6, Monday=1 -> 0
            const offset = (firstOfMonth.getDay() + 6) % 7;
            const startCell = new Date(this.calYear, this.calMonth, 1 - offset);
            const days = [];
            const hasValidRange = Boolean(this.tanggalMulai && this.tanggalSelesai && this.tanggalMulai <= this.tanggalSelesai);

            for (let i = 0; i < 42; i++) {
                const cellDate = new Date(startCell.getFullYear(), startCell.getMonth(), startCell.getDate() + i);
                const iso = toIso(cellDate);
                const inMonth = cellDate.getMonth() === this.calMonth;
                const isStart = Boolean(this.tanggalMulai && iso === this.tanggalMulai);
                const isEnd = Boolean(this.tanggalSelesai && iso === this.tanggalSelesai);
                const inRange = hasValidRange && iso > this.tanggalMulai && iso < this.tanggalSelesai;
                days.push({
                    iso,
                    day: cellDate.getDate(),
                    inMonth,
                    isStart,
                    isEnd,
                    inRange,
                    isToday: iso === this.todayIso,
                });
            }
            return days;
        },

        prevMonth() {
            if (this.calMonth === 0) {
                this.calMonth = 11;
                this.calYear -= 1;
            } else {
                this.calMonth -= 1;
            }
        },

        nextMonth() {
            if (this.calMonth === 11) {
                this.calMonth = 0;
                this.calYear += 1;
            } else {
                this.calMonth += 1;
            }
        },

        pilihPeriode(kode) {
            this.periode = kode;
            this.validationError = '';
            this.tanggalMulaiError = '';
            this.tanggalSelesaiError = '';
            this.statusMessage = '';
            if (kode !== 'kustom' && this.presetRanges[kode]) {
                this.tanggalMulai = this.presetRanges[kode].mulai;
                this.tanggalSelesai = this.presetRanges[kode].selesai;
                this.tanggalMulaiDisplay = formatIdDate(this.tanggalMulai);
                this.tanggalSelesaiDisplay = formatIdDate(this.tanggalSelesai);
                this.rangePickStage = 'start';
                const parsed = parseIso(this.tanggalMulai);
                if (parsed) {
                    this.calYear = parsed.getFullYear();
                    this.calMonth = parsed.getMonth();
                }
                this.muatPratinjau();
            }
        },

        selectDay(iso) {
            if (this.periode !== 'kustom') {
                this.periode = 'kustom';
            }
            this.validationError = '';
            this.tanggalMulaiError = '';
            this.tanggalSelesaiError = '';
            this.statusMessage = '';

            if (this.rangePickStage === 'start') {
                this.tanggalMulai = iso;
                this.tanggalSelesai = iso;
                this.rangePickStage = 'end';
            } else {
                if (iso < this.tanggalMulai) {
                    this.tanggalSelesai = this.tanggalMulai;
                    this.tanggalMulai = iso;
                } else {
                    this.tanggalSelesai = iso;
                }
                this.rangePickStage = 'start';
            }

            this.tanggalMulaiDisplay = formatIdDate(this.tanggalMulai);
            this.tanggalSelesaiDisplay = formatIdDate(this.tanggalSelesai);

            const clicked = parseIso(iso);
            if (clicked && clicked.getMonth() !== this.calMonth) {
                this.calYear = clicked.getFullYear();
                this.calMonth = clicked.getMonth();
            }
        },

        commitDateInput(which) {
            this.periode = 'kustom';
            this.statusMessage = '';

            const isStart = which === 'start';
            const raw = isStart ? this.tanggalMulaiDisplay : this.tanggalSelesaiDisplay;
            const parsedIso = parseIdOrIsoDate(raw);

            if (!parsedIso) {
                const msg = 'Format tanggal tidak valid. Gunakan HH/BB/TTTT.';
                if (isStart) {
                    this.tanggalMulaiError = msg;
                } else {
                    this.tanggalSelesaiError = msg;
                }
                return;
            }

            if (isStart) {
                this.tanggalMulai = parsedIso;
                this.tanggalMulaiDisplay = formatIdDate(parsedIso);
                this.tanggalMulaiError = '';
            } else {
                this.tanggalSelesai = parsedIso;
                this.tanggalSelesaiDisplay = formatIdDate(parsedIso);
                this.tanggalSelesaiError = '';
            }

            const targetDate = parseIso(parsedIso);
            if (targetDate) {
                this.calYear = targetDate.getFullYear();
                this.calMonth = targetDate.getMonth();
            }

            if (this.dateRangeInvalid) {
                this.validationError = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
            } else if (!this.isiInvalid) {
                this.validationError = '';
            }
        },

        toggleAllRooms() {
            if (this.allRoomsSelected) {
                this.selectedRoomIds = [];
            } else if (this.selectedRoomIds.length === 0 && this.rooms.length > 0) {
                this.selectedRoomIds = this.rooms.map((r) => String(r.id));
                this.allRoomsSelected = true;
                return;
            }
            this.muatPratinjau();
        },

        toggleRoom(roomId) {
            const idStr = String(roomId);
            if (this.allRoomsSelected) {
                this.allRoomsSelected = false;
                this.selectedRoomIds = [idStr];
            } else {
                const idx = this.selectedRoomIds.indexOf(idStr);
                if (idx >= 0) {
                    this.selectedRoomIds.splice(idx, 1);
                } else {
                    this.selectedRoomIds.push(idStr);
                }
                if (this.selectedRoomIds.length === 0 || this.selectedRoomIds.length === this.rooms.length) {
                    this.allRoomsSelected = true;
                    this.selectedRoomIds = [];
                }
            }
            this.muatPratinjau();
        },

        onIsiChange() {
            this.statusMessage = '';
            if (this.isi.length === 0) {
                this.validationError = 'Pilih minimal satu isi laporan untuk ditampilkan atau diunduh.';
                return;
            }
            this.validationError = '';
            this.muatPratinjau();
        },

        buildParams(format = null) {
            const params = new URLSearchParams();
            params.set('periode', this.periode);
            if (this.periode === 'kustom' || this.tanggalMulai) {
                params.set('tanggal_mulai', this.tanggalMulai);
            }
            if (this.periode === 'kustom' || this.tanggalSelesai) {
                params.set('tanggal_selesai', this.tanggalSelesai);
            }
            if (!this.allRoomsSelected && this.selectedRoomIds.length > 0) {
                this.selectedRoomIds.forEach((id) => params.append('room_ids[]', String(id)));
            }
            params.set('isi_submitted', '1');
            this.isi.forEach((key) => params.append('isi[]', key));
            if (format) {
                params.set('format', format);
            }
            return params;
        },

        getDownloadHref(format) {
            return `${this.downloadBaseUrl}?${this.buildParams(format).toString()}`;
        },

        validateBeforeRequest() {
            if (this.tanggalMulaiError || this.tanggalSelesaiError) {
                this.validationError = this.tanggalMulaiError || this.tanggalSelesaiError;
                return false;
            }
            if (this.dateRangeInvalid) {
                this.validationError = 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.';
                return false;
            }
            if (this.isiInvalid) {
                this.validationError = 'Pilih minimal satu isi laporan untuk ditampilkan atau diunduh.';
                return false;
            }
            this.validationError = '';
            return true;
        },

        terapkanPeriode() {
            if (!this.validateBeforeRequest()) return;
            this.muatPratinjau();
        },

        async muatPratinjau() {
            if (!this.validateBeforeRequest()) return;

            if (this.previewController) {
                this.previewController.abort();
            }
            this.previewController = new AbortController();
            const activeController = this.previewController;

            this.loadingPreview = true;
            this.previewError = '';

            const url = `${this.previewUrl}?${this.buildParams().toString()}`;

            try {
                const res = await fetch(url, {
                    signal: activeController.signal,
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        Accept: 'text/html, application/json',
                    },
                    credentials: 'same-origin',
                });

                if (res.status === 422) {
                    const errJson = await res.json();
                    const msgs = Object.values(errJson.errors || {}).flat();
                    this.validationError = msgs.join(' ') || 'Parameter laporan tidak valid.';
                    return;
                }

                if (!res.ok) {
                    throw new Error('Gagal memuat pratinjau laporan.');
                }

                const html = await res.text();
                if (this.$refs.previewContainer) {
                    this.$refs.previewContainer.innerHTML = html;
                    window.Alpine?.initTree(this.$refs.previewContainer);
                }
            } catch (err) {
                if (err.name !== 'AbortError') {
                    this.previewError = 'Pratinjau laporan gagal dimuat. Periksa koneksi lalu coba lagi.';
                }
            } finally {
                if (this.previewController === activeController) {
                    this.previewController = null;
                    this.loadingPreview = false;
                }
            }
        },

        async unduh(format) {
            if (this.downloadingFormat) return;
            if (!this.validateBeforeRequest()) return;

            this.downloadingFormat = format;
            this.validationError = '';
            this.previewError = '';
            this.statusMessage = '';

            try {
                const res = await fetch(this.getDownloadHref(format), {
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    credentials: 'same-origin',
                });

                if (res.status === 422) {
                    const errJson = await res.json();
                    const msgs = Object.values(errJson.errors || {}).flat();
                    this.validationError = msgs.join(' ') || 'Parameter laporan tidak valid.';
                    return;
                }

                if (!res.ok) {
                    throw new Error('Gagal mengunduh laporan.');
                }

                const disposition = res.headers.get('Content-Disposition') || '';
                const match = /filename="?([^";]+)"?/.exec(disposition);
                const filename = match ? match[1] : `laporan-smart-space.${format}`;
                const blob = await res.blob();
                const blobUrl = URL.createObjectURL(blob);
                const link = document.createElement('a');
                link.href = blobUrl;
                link.download = filename;
                document.body.appendChild(link);
                link.click();
                link.remove();
                URL.revokeObjectURL(blobUrl);

                this.statusMessage = format === 'pdf'
                    ? 'Laporan PDF siap. Unduhan dimulai.'
                    : 'Laporan Excel siap. Unduhan dimulai.';
            } catch (_err) {
                this.validationError = 'Laporan gagal dibuat. Periksa koneksi lalu coba lagi.';
            } finally {
                this.downloadingFormat = '';
            }
        },
    };
});

// Registrasi komponen Alpine untuk halaman Status Ruangan Mahasiswa (/ruangan)
Alpine.data('statusRuang', (config = {}) => ({
    urlDaftar: config.urlDaftar || '/ruangan/daftar',
    urlHalaman: config.urlHalaman || '/ruangan',
    cari: config.cari || '',
    lokasi: config.lokasi || '',
    status: config.status || '',
    metaSlot: config.slot || '',
    ringkasan: {
        total: Number(config.ringkasan?.total ?? 0),
        kosong: Number(config.ringkasan?.kosong ?? 0),
        terisi: Number(config.ringkasan?.terisi ?? 0),
        tidak_ada_data: Number(config.ringkasan?.tidak_ada_data ?? 0),
    },
    viewMode: 'kartu',
    memuat: false,
    galat: false,
    abortCtrl: null,
    refreshTimer: null,
    popStateHandler: null,

    init() {
        try {
            const savedMode = window.localStorage.getItem('smartspace.mahasiswa.viewMode');
            if (savedMode === 'kartu' || savedMode === 'daftar') {
                this.viewMode = savedMode;
            }
        } catch (_err) {
            // abaikan jika localStorage diblokir
        }

        this.popStateHandler = () => {
            const params = new URLSearchParams(window.location.search);
            this.cari = params.get('cari') || '';
            this.lokasi = params.get('lokasi') || '';
            this.status = params.get('status') || '';
            this.muat(true, false);
        };
        window.addEventListener('popstate', this.popStateHandler);

        this.refreshTimer = window.setInterval(() => {
            if (!document.hidden) {
                this.muat(false, false);
            }
        }, 30000);
    },

    destroy() {
        if (this.refreshTimer) {
            window.clearInterval(this.refreshTimer);
            this.refreshTimer = null;
        }
        if (this.popStateHandler) {
            window.removeEventListener('popstate', this.popStateHandler);
            this.popStateHandler = null;
        }
        if (this.abortCtrl) {
            this.abortCtrl.abort();
            this.abortCtrl = null;
        }
    },

    setViewMode(mode) {
        if (mode !== 'kartu' && mode !== 'daftar') return;
        this.viewMode = mode;
        try {
            window.localStorage.setItem('smartspace.mahasiswa.viewMode', mode);
        } catch (_err) {
            // abaikan
        }
    },

    pilihStatus(nilai) {
        this.status = nilai;
        this.muat(true, true);
    },

    bersihkanCari() {
        this.cari = '';
        this.$nextTick(() => document.getElementById('cari')?.focus());
        this.muat(true, true);
    },

    aturUlang() {
        this.cari = '';
        this.lokasi = '';
        this.status = '';
        this.muat(true, true);
    },

    bukaPanduan() {
        const dialog = this.$refs.dialogPanduan;
        if (dialog?.showModal && !dialog.open) {
            dialog.showModal();
        }
    },

    setProgress(aktif) {
        const bar = document.getElementById('top-nav-progress');
        if (!bar || window.smartReducedMotion?.()) {
            if (bar && !aktif) bar.style.opacity = '0';
            return;
        }
        if (aktif) {
            bar.style.opacity = '1';
            bar.style.transform = 'scaleX(0.6)';
        } else {
            bar.style.transform = 'scaleX(1)';
            window.setTimeout(() => {
                bar.style.opacity = '0';
                window.setTimeout(() => {
                    bar.style.transform = 'scaleX(0)';
                }, 180);
            }, 140);
        }
    },

    syncMetaDariFragment() {
        const root = this.$refs.isi?.firstElementChild;
        if (!root) return;
        if (root.dataset.slot) {
            this.metaSlot = `${root.dataset.slot} WIB`;
        }
        this.ringkasan = {
            total: Number(root.dataset.total ?? this.ringkasan.total),
            kosong: Number(root.dataset.kosong ?? this.ringkasan.kosong),
            terisi: Number(root.dataset.terisi ?? this.ringkasan.terisi),
            tidak_ada_data: Number(root.dataset.tidakAdaData ?? this.ringkasan.tidak_ada_data),
        };
    },

    async muat(tampilkanMemuat = true, pushHistory = false) {
        if (this.abortCtrl) {
            this.abortCtrl.abort();
        }
        const controller = new AbortController();
        this.abortCtrl = controller;

        const params = new URLSearchParams();
        if (this.cari.trim() !== '') params.set('cari', this.cari.trim());
        if (this.lokasi !== '') params.set('lokasi', this.lokasi);
        if (this.status !== '') params.set('status', this.status);
        const kueri = params.toString() ? '?' + params.toString() : '';

        this.memuat = tampilkanMemuat;
        if (tampilkanMemuat) {
            this.setProgress(true);
        }

        try {
            const respons = await fetch(this.urlDaftar + kueri, {
                signal: controller.signal,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    Accept: 'text/html',
                },
                credentials: 'same-origin',
            });

            if (!respons.ok || respons.redirected) {
                throw new Error('Pembaruan gagal');
            }

            const html = await respons.text();
            if (controller.signal.aborted) return;

            this.$refs.isi.innerHTML = html;
            this.syncMetaDariFragment();
            this.galat = false;

            const targetUrl = window.location.pathname + kueri;
            if (pushHistory && window.location.pathname + window.location.search !== targetUrl) {
                window.history.pushState({}, '', targetUrl);
            } else if (!pushHistory) {
                window.history.replaceState({}, '', targetUrl);
            }
        } catch (err) {
            if (err?.name !== 'AbortError') {
                this.galat = true;
            }
        } finally {
            if (this.abortCtrl === controller) {
                this.abortCtrl = null;
                this.memuat = false;
                if (tampilkanMemuat) {
                    this.setProgress(false);
                }
            }
        }
    },
}));

Alpine.start();
