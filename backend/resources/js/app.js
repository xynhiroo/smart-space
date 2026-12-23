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

Alpine.start();
