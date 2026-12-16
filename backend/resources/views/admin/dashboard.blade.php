@extends('layouts.admin', ['title' => 'Dashboard Analitik'])

@section('content')
    <div
        class="space-y-6"
        x-data="{
            periode: '{{ $periodeAktif }}',
            loadingData: false,
            reclassifying: false,
            initialLoading: false,
            indicatorStyle: 'opacity: 0;',
            tabObserver: null,
            highlightedRoomId: {{ $sorotRuang ? (int) $sorotRuang : 'null' }},
            highlightTimer: null,
            matrixScrollHint: true,
            init() {
                if (!window.smartReducedMotion?.()) {
                    this.initialLoading = true;
                    setTimeout(() => { this.initialLoading = false; }, 220);
                }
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
                        this.scrollToMatriks(this.highlightedRoomId);
                    }
                });
            },
            destroy() {
                this.tabObserver?.disconnect();
            },
            scrollToMatriks(roomId) {
                if (this.highlightTimer) clearTimeout(this.highlightTimer);
                this.highlightedRoomId = roomId;
                const matriksEl = document.getElementById('matriks-jalur-waktu');
                if (matriksEl) {
                    matriksEl.scrollIntoView({
                        behavior: window.smartReducedMotion?.() ? 'auto' : 'smooth',
                        block: 'center',
                    });
                }
                this.highlightTimer = setTimeout(() => {
                    this.highlightedRoomId = null;
                }, 2500);
            },
            moveIndicator() {
                const container = this.$refs.filterTabs;
                if (!container) return;
                const activeBtn = container.querySelector(`[data-periode='${this.periode}']`);
                if (!activeBtn) return;
                this.indicatorStyle = `width: ${activeBtn.offsetWidth}px; height: ${activeBtn.offsetHeight}px; transform: translate(${activeBtn.offsetLeft}px, ${activeBtn.offsetTop}px); opacity: 1;`;
            }
        }"
        @resize.window="moveIndicator()"
    >
        {{-- Header Halaman & Aksi Klasifikasi Ulang --}}
        <div class="flex flex-col gap-4 border-b border-line pb-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                        Dashboard Admin
                    </h1>
                    <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#E0C58F] bg-[#E0C58F]/40 px-2.5 py-1 text-xs font-semibold text-[#112250]">
                        <svg class="h-3.5 w-3.5 shrink-0 text-[#112250]" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Data simulasi</span>
                    </span>
                    @if ($terakhirDiperbarui)
                        <span class="text-xs text-muted tabular-nums">
                            Diperbarui {{ \Carbon\Carbon::parse($terakhirDiperbarui)->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH.mm') }} WIB
                        </span>
                    @endif
                </div>
                <p class="text-sm text-muted max-w-2xl">
                    Selamat datang, <span class="font-semibold text-ink">{{ auth('admin')->user()?->nama ?? 'Admin' }}</span>. Evaluasi pemanfaatan ruang kuliah dan laboratorium berdasarkan hasil sistem pakar terhadap jadwal akademik resmi.
                </p>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-muted">
                    <span>
                        Periode aktif: <strong class="font-semibold text-ink tabular-nums">{{ $labelPeriode }}</strong>
                    </span>
                    @if ($terakhirKomputasi)
                        <span>
                            Klasifikasi terakhir:
                            <strong class="font-semibold text-ink tabular-nums">
                                {{ \Carbon\Carbon::parse($terakhirKomputasi)->locale('id')->isoFormat('D MMM YYYY, HH:mm') }}
                            </strong>
                        </span>
                    @endif
                </div>
            </div>

            <div class="flex flex-wrap items-center gap-3 shrink-0">
                <form
                    method="POST"
                    action="{{ route('admin.dashboard.klasifikasi-ulang') }}"
                    @submit="reclassifying = true"
                >
                    @csrf
                    <input type="hidden" name="periode" value="{{ $periodeAktif }}">
                    <input type="hidden" name="tanggal_mulai" value="{{ $tanggalMulai }}">
                    <input type="hidden" name="tanggal_selesai" value="{{ $tanggalSelesai }}">

                    <x-button
                        type="submit"
                        variant="primary"
                        size="md"
                        class="min-h-[44px] bg-[#112250] hover:bg-[#1B326E] text-white border-[#112250]"
                        ::disabled="reclassifying"
                    >
                        <span x-show="!reclassifying" class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15" />
                            </svg>
                            <span>Jalankan ulang klasifikasi</span>
                        </span>
                        <span x-show="reclassifying" style="display: none;" class="inline-flex items-center gap-2">
                            <svg class="h-4 w-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span>Memproses klasifikasi...</span>
                        </span>
                    </x-button>
                </form>

                <a href="{{ route('admin.rooms.index') }}">
                    <x-button variant="secondary" size="md" class="min-h-[44px]">
                        Kelola Ruangan
                    </x-button>
                </a>
            </div>
        </div>

        {{-- Bilah Filter Periode --}}
        <section aria-label="Filter periode analisis" class="rounded-[12px] border border-line bg-surface p-4 sm:p-5">
            <form
                method="GET"
                action="{{ route('admin.dashboard') }}"
                @submit="loadingData = true"
                class="space-y-4"
            >
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div
                        x-ref="filterTabs"
                        class="relative inline-flex flex-wrap items-center gap-1 rounded-[10px] border border-line bg-paper p-1"
                        role="group"
                        aria-label="Pilihan rentang periode"
                    >
                        <span
                            aria-hidden="true"
                            class="pointer-events-none absolute top-0 left-0 rounded-[8px] bg-[#112250] border border-[#E0C58F]/35 transition-[transform,width,height,opacity] duration-200 ease-out"
                            :style="indicatorStyle"
                        ></span>
                        @php
                            $pilihanPeriode = [
                                'hari_ini' => 'Hari Ini',
                                '7_hari' => '7 Hari',
                                'semester' => 'Semester Berjalan',
                                'kustom' => 'Rentang Kustom',
                            ];
                        @endphp

                        @foreach ($pilihanPeriode as $kode => $nama)
                            @if ($kode !== 'kustom')
                                <button
                                    type="submit"
                                    name="periode"
                                    value="{{ $kode }}"
                                    data-periode="{{ $kode }}"
                                    @click="periode = '{{ $kode }}'; $nextTick(() => moveIndicator())"
                                    :class="periode === '{{ $kode }}' ? 'text-white' : 'text-ink hover:text-[#112250]'"
                                    class="relative z-10 inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-[8px] px-3.5 py-2 text-xs font-medium transition-colors duration-150 focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                                    @if ($periodeAktif === $kode) aria-current="true" @endif
                                >
                                    {{ $nama }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    data-periode="kustom"
                                    @click="periode = 'kustom'; $nextTick(() => moveIndicator())"
                                    :class="periode === 'kustom' ? 'text-white' : 'text-ink hover:text-[#112250]'"
                                    class="relative z-10 inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-[8px] px-3.5 py-2 text-xs font-medium transition-colors duration-150 focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                                    :aria-expanded="(periode === 'kustom').toString()"
                                >
                                    {{ $nama }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    <p class="text-xs text-muted tabular-nums">
                        Rentang aktif: <span class="font-medium text-ink">{{ $tanggalMulai }}</span> s.d. <span class="font-medium text-ink">{{ $tanggalSelesai }}</span>
                    </p>
                </div>

                {{-- Form Rentang Kustom --}}
                <div
                    x-show="periode === 'kustom'"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-y-2"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 -translate-y-2"
                    @if ($periodeAktif !== 'kustom') style="display: none;" @endif
                    class="grid grid-cols-1 gap-3 border-t border-line pt-4 sm:grid-cols-3 sm:items-end"
                >
                    <input type="hidden" name="periode" value="kustom" :disabled="periode !== 'kustom'">

                    <x-input
                        label="Tanggal mulai"
                        name="tanggal_mulai"
                        type="date"
                        value="{{ old('tanggal_mulai', $tanggalMulai) }}"
                        required
                        class="tabular-nums"
                    />

                    <x-input
                        label="Tanggal selesai"
                        name="tanggal_selesai"
                        type="date"
                        value="{{ old('tanggal_selesai', $tanggalSelesai) }}"
                        required
                        class="tabular-nums"
                    />

                    <div>
                        <x-button type="submit" variant="primary" size="md" class="w-full sm:w-auto">
                            Terapkan Rentang
                        </x-button>
                    </div>
                </div>
            </form>
        </section>

        {{-- State Error / Peringatan Layanan AI atau Validasi --}}
        @if (session('ai_warning'))
            <x-error-state
                title="Layanan Analitik Tidak Tersedia"
                :message="session('ai_warning')"
            />
        @endif

        @if ($errors->any())
            <x-alert type="error">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- Konten Utama Dashboard + Overlay Skeleton Shimmer Halus --}}
        <div class="relative space-y-6">
            <div
                x-show="initialLoading || loadingData || reclassifying"
                x-transition:enter="transition-opacity duration-150 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity duration-200 ease-in"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                style="display: none;"
                aria-live="polite"
                aria-label="Memuat data analitik"
                class="absolute inset-0 z-20 rounded-[12px] bg-paper/90 backdrop-blur-[2px] p-1 space-y-4"
            >
                <x-skeleton type="summary-strip" />
                <div class="rounded-[12px] border border-line bg-surface p-5">
                    <x-skeleton type="text" />
                </div>
            </div>
            {{-- Strip Ringkasan Satu Baris (Grid 2 kolom di mobile, 4 kolom bersekat tipis di desktop) --}}
            <section aria-label="Ringkasan status klasifikasi" class="overflow-hidden rounded-[12px] border border-line bg-surface">
                <dl class="grid grid-cols-2 divide-x divide-y divide-line lg:grid-cols-4 lg:divide-y-0">
                    <div class="min-h-[44px] p-4 space-y-1">
                        <dt class="text-xs font-medium text-muted">Total Sesi</dt>
                        <dd
                            class="font-display text-2xl font-semibold text-ink tabular-nums"
                            x-init="window.smartCountUp?.($el, {{ (int) $ringkasan['total_sesi'] }}, 0)"
                        >
                            {{ number_format($ringkasan['total_sesi'], 0, ',', '.') }}
                        </dd>
                        <p class="text-xs text-muted">Seluruh sesi &amp; episode tercatat</p>
                    </div>

                    <div class="min-h-[44px] p-4 space-y-1">
                        <dt class="text-xs font-medium text-muted">Sesuai Jadwal</dt>
                        <dd class="flex items-baseline gap-2">
                            <span
                                class="font-display text-2xl font-semibold text-ink tabular-nums"
                                x-init="window.smartCountUp?.($el, {{ (float) $persenSesuaiJadwal }}, 1, '%')"
                            >
                                {{ number_format($persenSesuaiJadwal, 1, ',', '.') }}%
                            </span>
                        </dd>
                        <p class="text-xs text-muted tabular-nums">
                            {{ number_format($ringkasan[\App\Support\StatusRuangan::SESUAI_JADWAL], 0, ',', '.') }} sesi berjalan normal
                        </p>
                    </div>

                    <div class="min-h-[44px] p-4 space-y-1">
                        <dt class="text-xs font-medium text-muted">Kosong Meski Terjadwal</dt>
                        <dd class="flex items-baseline gap-2">
                            <span
                                class="font-display text-2xl font-semibold text-ink tabular-nums"
                                x-init="window.smartCountUp?.($el, {{ (int) $ringkasan[\App\Support\StatusRuangan::KOSONG_MESKI_TERJADWAL] }}, 0)"
                            >
                                {{ number_format($ringkasan[\App\Support\StatusRuangan::KOSONG_MESKI_TERJADWAL], 0, ',', '.') }}
                            </span>
                            @if ($ringkasan[\App\Support\StatusRuangan::KOSONG_MESKI_TERJADWAL] > 0)
                                <span class="text-xs font-medium text-warn-text tabular-nums">
                                    {{ number_format($persenKosongTerjadwal, 1, ',', '.') }}%
                                </span>
                            @endif
                        </dd>
                        <p class="text-xs text-muted">Terjadwal namun di bawah ambang</p>
                    </div>

                    <div class="min-h-[44px] p-4 space-y-1">
                        <dt class="text-xs font-medium text-muted">Dipakai di Luar Jadwal</dt>
                        <dd class="flex items-baseline gap-2">
                            <span
                                class="font-display text-2xl font-semibold text-ink tabular-nums"
                                x-init="window.smartCountUp?.($el, {{ (int) $ringkasan[\App\Support\StatusRuangan::DIPAKAI_DI_LUAR_JADWAL] }}, 0)"
                            >
                                {{ number_format($ringkasan[\App\Support\StatusRuangan::DIPAKAI_DI_LUAR_JADWAL], 0, ',', '.') }}
                            </span>
                            <span class="text-xs font-medium {{ $ringkasan[\App\Support\StatusRuangan::DIPAKAI_DI_LUAR_JADWAL] > 0 ? 'text-bad-text' : 'text-ok-text' }}">
                                {{ $ringkasan[\App\Support\StatusRuangan::DIPAKAI_DI_LUAR_JADWAL] > 0 ? 'Perlu ditinjau' : 'Bersih' }}
                            </span>
                        </dd>
                        <p class="text-xs text-muted">Episode di luar jadwal kuliah</p>
                    </div>
                </dl>
            </section>

            @if (! $hasData)
                {{-- State Kosong --}}
                <x-empty-state
                    title="Belum ada data pada periode ini"
                    description="Tidak ditemukan hasil klasifikasi antara {{ $tanggalMulai }} sampai {{ $tanggalSelesai }}. Pilih rentang Semester Berjalan atau jalankan ulang klasifikasi."
                    actionLabel="Lihat Semester Berjalan"
                    :actionUrl="route('admin.dashboard', ['periode' => 'semester'])"
                />
            @else
                {{-- Panel Jalur Waktu Matriks per Ruang per Hari (CSS Grid) --}}
                <section aria-labelledby="heading-matriks" class="rounded-[12px] border border-line bg-surface p-5 space-y-4">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="heading-matriks" class="font-display text-lg font-semibold text-ink">
                                Jalur Waktu Matriks per Ruangan per Hari
                            </h2>
                            <p class="text-xs text-muted">
                                Ringkasan status harian setiap ruangan pada periode terpilih. Geser ke samping bila jumlah hari melebihi lebar layar.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <x-status-badge :status="\App\Support\StatusRuangan::SESUAI_JADWAL" size="sm" />
                            <x-status-badge :status="\App\Support\StatusRuangan::KOSONG_MESKI_TERJADWAL" size="sm" />
                            <x-status-badge :status="\App\Support\StatusRuangan::DIPAKAI_DI_LUAR_JADWAL" size="sm" />
                        </div>
                    </div>

                    <p
                        class="md:hidden text-xs text-muted transition-opacity duration-200"
                        :class="matrixScrollHint ? 'opacity-100' : 'opacity-0 pointer-events-none'"
                        aria-hidden="true"
                    >
                        Geser tabel ke samping untuk melihat pukul 07.00–22.00 WIB &rarr;
                    </p>

                    <div
                        id="matriks-jalur-waktu"
                        tabindex="0"
                        role="region"
                        aria-labelledby="heading-matriks"
                        @scroll.passive="if ($el.scrollLeft > 8) matrixScrollHint = false"
                        class="overflow-x-auto rounded-[8px] border border-line focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                    >
                        <div
                            class="grid min-w-max divide-y divide-line text-xs"
                            style="grid-template-columns: minmax(160px, 200px) repeat({{ count($matriksTanggal) }}, minmax(118px, 1fr));"
                        >
                            {{-- Header Tanggal --}}
                            <div class="contents font-semibold text-ink">
                                <div class="sticky left-0 z-10 border-r border-line bg-paper px-3.5 py-2.5 text-ink">
                                    Ruangan
                                </div>
                                @foreach ($matriksTanggal as $tgl)
                                    <div class="bg-paper px-2.5 py-2.5 text-center border-r border-line/70 last:border-r-0">
                                        <span class="block text-[11px] font-medium text-muted">{{ $tgl['day'] }}</span>
                                        <span class="block font-semibold text-ink tabular-nums">{{ $tgl['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Baris Ruangan --}}
                            @foreach ($matriksBaris as $baris)
                                <div class="contents" data-room-row="{{ $baris['room_id'] }}">
                                    <div
                                        :class="highlightedRoomId === {{ (int) $baris['room_id'] }} ? 'bg-[#E0C58F]/25 ring-2 ring-inset ring-[#E0C58F]' : 'bg-surface'"
                                        class="sticky left-0 z-10 border-r border-line px-3.5 py-2.5 flex flex-col justify-center transition-colors duration-300"
                                    >
                                        <span class="font-semibold text-ink">{{ $baris['nama_ruangan'] }}</span>
                                        @if ($baris['lokasi'])
                                            <span class="text-[11px] text-muted">{{ $baris['lokasi'] }}</span>
                                        @endif
                                    </div>

                                    @foreach ($matriksTanggal as $tgl)
                                        @php
                                            $sel = $baris['cells'][$tgl['date']] ?? ['status' => 'tanpa_sesi', 'count' => 0, 'detail' => 'Tidak ada sesi'];
                                        @endphp
                                        <div
                                            :class="highlightedRoomId === {{ (int) $baris['room_id'] }} ? 'bg-[#E0C58F]/20' : 'bg-surface'"
                                            class="flex items-center justify-center border-r border-line/70 last:border-r-0 px-2 py-2 min-h-[44px] transition-colors duration-300"
                                            title="{{ $sel['detail'] }}"
                                        >
                                            @if (in_array($sel['status'], \App\Support\StatusRuangan::semua(), true))
                                                <x-status-badge :status="$sel['status']" size="sm" />
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-[4px] border border-line bg-paper px-2 py-1 text-[11px] text-muted">
                                                    <span aria-hidden="true">&ndash;</span>
                                                    <span>Libur/Kosong</span>
                                                </span>
                                            @endif
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    </div>
                </section>

                {{-- Grid 2 Kolom: Utilisasi per Ruang & Perlu Ditinjau --}}
                <div class="grid grid-cols-1 gap-6 xl:grid-cols-12">
                    {{-- Panel Utilisasi per Ruang (Tabel Rapat Gaya Linear + Animated Sorting) --}}
                    <section
                        aria-labelledby="heading-utilisasi"
                        class="xl:col-span-7 rounded-[12px] border border-line bg-surface p-5 space-y-4"
                        x-data="{
                            sortKey: null,
                            sortAsc: true,
                            sortBy(key) {
                                if (this.sortKey === key) {
                                    this.sortAsc = !this.sortAsc;
                                } else {
                                    this.sortKey = key;
                                    this.sortAsc = true;
                                }
                                const tbody = this.$refs.utilisasiBody;
                                if (!tbody) return;
                                const rows = Array.from(tbody.querySelectorAll('tr'));
                                rows.sort((a, b) => {
                                    const va = a.dataset[key] ?? '';
                                    const vb = b.dataset[key] ?? '';
                                    if (key === 'ruang') {
                                        return this.sortAsc ? va.localeCompare(vb) : vb.localeCompare(va);
                                    }
                                    const na = parseFloat(va) || 0;
                                    const nb = parseFloat(vb) || 0;
                                    return this.sortAsc ? na - nb : nb - na;
                                });
                                rows.forEach((row) => tbody.appendChild(row));
                            }
                        }"
                    >
                        <div>
                            <h2 id="heading-utilisasi" class="font-display text-lg font-semibold text-ink">
                                Utilisasi per Ruangan
                            </h2>
                            <p class="text-xs text-muted tabular-nums">
                                Perbandingan jam terjadwal dengan jam terpakai pada sesi resmi (Rendah {{ $ambang['utilization_low_min'] }}–{{ $ambang['utilization_low_max'] }}%, Sedang {{ $ambang['utilization_medium_min'] }}–{{ $ambang['utilization_medium_max'] }}%, Tinggi {{ $ambang['utilization_high_min'] }}–{{ $ambang['utilization_high_max'] }}%).
                            </p>
                        </div>

                        <div
                            tabindex="0"
                            role="region"
                            aria-labelledby="heading-utilisasi"
                            class="max-h-[420px] overflow-auto rounded-[8px] border border-line focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                        >
                            <table class="min-w-full divide-y divide-line text-left text-sm text-ink">
                                <thead class="sticky top-0 z-10 bg-paper border-b-2 border-[#112250] text-xs font-semibold text-ink">
                                    <tr>
                                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">
                                            <button type="button" @click="sortBy('ruang')" class="inline-flex min-h-[36px] items-center gap-1 hover:text-primary focus:outline-none focus-visible:underline">
                                                <span>Ruangan</span>
                                                <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="sortKey === 'ruang' ? (sortAsc ? 'rotate-0 text-ink' : 'rotate-180 text-ink') : 'opacity-40'" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                        </th>
                                        <th scope="col" class="px-4 py-2.5 text-right whitespace-nowrap">
                                            <button type="button" @click="sortBy('terjadwal')" class="inline-flex min-h-[36px] items-center justify-end gap-1 hover:text-primary focus:outline-none focus-visible:underline">
                                                <span>Terjadwal</span>
                                                <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="sortKey === 'terjadwal' ? (sortAsc ? 'rotate-0 text-ink' : 'rotate-180 text-ink') : 'opacity-40'" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                        </th>
                                        <th scope="col" class="px-4 py-2.5 text-right whitespace-nowrap">
                                            <button type="button" @click="sortBy('terpakai')" class="inline-flex min-h-[36px] items-center justify-end gap-1 hover:text-primary focus:outline-none focus-visible:underline">
                                                <span>Terpakai</span>
                                                <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="sortKey === 'terpakai' ? (sortAsc ? 'rotate-0 text-ink' : 'rotate-180 text-ink') : 'opacity-40'" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                        </th>
                                        <th scope="col" class="px-4 py-2.5 text-right whitespace-nowrap">Selisih</th>
                                        <th scope="col" class="px-4 py-2.5 whitespace-nowrap">
                                            <button type="button" @click="sortBy('utilisasi')" class="inline-flex min-h-[36px] items-center gap-1 hover:text-primary focus:outline-none focus-visible:underline">
                                                <span>Kategori</span>
                                                <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="sortKey === 'utilisasi' ? (sortAsc ? 'rotate-0 text-ink' : 'rotate-180 text-ink') : 'opacity-40'" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                            </button>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody x-ref="utilisasiBody" class="divide-y divide-line/80 bg-surface">
                                    @foreach ($utilisasiRuangan as $ruang)
                                        @php
                                            $jamTerjadwal = round($ruang['menit_terjadwal'] / 60, 1);
                                            $jamTerpakai = round($ruang['menit_terpakai'] / 60, 1);
                                            $selisihJam = round($ruang['selisih_menit'] / 60, 1);
                                        @endphp
                                        <tr
                                            class="h-11 hover:bg-paper/40 transition-colors"
                                            data-ruang="{{ strtolower($ruang['nama_ruangan']) }}"
                                            data-terjadwal="{{ $ruang['menit_terjadwal'] }}"
                                            data-terpakai="{{ $ruang['menit_terpakai'] }}"
                                            data-utilisasi="{{ $ruang['utilisasi_pct'] ?? -1 }}"
                                        >
                                            <td class="px-4 py-2 font-semibold text-ink whitespace-nowrap">
                                                {{ $ruang['nama_ruangan'] }}
                                            </td>
                                            <td class="px-4 py-2 text-right tabular-nums text-ink whitespace-nowrap">
                                                {{ number_format($jamTerjadwal, 1, ',', '.') }} jam
                                            </td>
                                            <td class="px-4 py-2 text-right tabular-nums text-ink whitespace-nowrap">
                                                {{ number_format($jamTerpakai, 1, ',', '.') }} jam
                                            </td>
                                            <td class="px-4 py-2 text-right tabular-nums whitespace-nowrap {{ $selisihJam > 0 ? 'text-warn-text font-medium' : 'text-muted' }}">
                                                {{ number_format($selisihJam, 1, ',', '.') }} jam
                                            </td>
                                            <td class="px-4 py-2 whitespace-nowrap">
                                                @if ($ruang['kategori'] !== null)
                                                    <x-utilization-badge :kategori="$ruang['kategori']" :pct="$ruang['utilisasi_pct']" />
                                                @else
                                                    <span class="inline-flex items-center rounded-[4px] border border-line bg-paper px-2 py-0.5 text-xs font-medium text-muted">
                                                        Belum Terjadwal
                                                    </span>
                                                @endif
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>

                    {{-- Panel 'Perlu Ditinjau' — Pemakaian di Luar Jadwal (FR-10) --}}
                    <section aria-labelledby="heading-tinjau" class="xl:col-span-5 rounded-[12px] border border-line bg-surface p-5 space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="heading-tinjau" class="font-display text-lg font-semibold text-ink">
                                    Perlu Ditinjau &mdash; Penggunaan di Luar Jadwal
                                </h2>
                                <p class="text-xs text-muted">
                                    Episode pemakaian ruangan yang terdeteksi di luar jadwal akademik resmi beserta pencocokan data PENRU.
                                </p>
                            </div>
                            <span class="inline-flex items-center rounded-[4px] bg-paper border border-line px-2.5 py-1 text-xs font-semibold text-ink tabular-nums">
                                {{ count($episodeLuarJadwal) }} episode
                            </span>
                        </div>

                        @if (empty($episodeLuarJadwal))
                            {{-- State Tanpa Item Luar Jadwal --}}
                            <div class="rounded-[8px] border border-ok-text/20 bg-ok-bg/60 p-5 text-center space-y-2">
                                <div class="mx-auto flex h-10 w-10 items-center justify-center rounded-full bg-ok-bg text-ok-text" aria-hidden="true">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <p class="font-display text-sm font-semibold text-ok-text">
                                    Tidak ada pemakaian di luar jadwal
                                </p>
                                <p class="text-xs text-ink/80">
                                    Pada periode ini tidak ditemukan episode pemakaian ruangan di luar jadwal resmi yang memerlukan peninjauan admin.
                                </p>
                            </div>
                        @else
                            @php
                                $tanggalMatriksAktif = collect($matriksTanggal)->pluck('date')->all();
                            @endphp
                            <div class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
                                @foreach ($episodeLuarJadwal as $idx => $ep)
                                    @php
                                        $adaDiMatriks = in_array($ep['tanggal'], $tanggalMatriksAktif, true);
                                    @endphp
                                    <article
                                        x-data="{ expanded: {{ $idx === 0 ? 'true' : 'false' }} }"
                                        class="rounded-[8px] border border-bad-text/25 bg-paper/60 transition-colors hover:border-bad-text/45"
                                    >
                                        <button
                                            type="button"
                                            @click="expanded = !expanded"
                                            :aria-expanded="expanded.toString()"
                                            class="flex min-h-[44px] w-full items-center justify-between gap-2 p-4 text-left focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250] rounded-[8px]"
                                        >
                                            <div class="space-y-1 min-w-0">
                                                <div class="flex flex-wrap items-center gap-2">
                                                    <h3 class="font-display text-sm font-semibold text-ink">
                                                        {{ $ep['nama_ruangan'] }}
                                                    </h3>
                                                    <span class="inline-flex items-center gap-1 rounded-[4px] border border-line bg-surface px-2 py-0.5 text-[11px] font-semibold text-primary tabular-nums">
                                                        Rule {{ $ep['rule_id'] }}
                                                    </span>
                                                </div>
                                                <div class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-xs text-muted tabular-nums">
                                                    <span>{{ $ep['tanggal_label'] }}</span>
                                                    <span aria-hidden="true">&bull;</span>
                                                    <span>{{ $ep['waktu_mulai'] }} &ndash; {{ $ep['waktu_selesai'] }}</span>
                                                    <span aria-hidden="true">&bull;</span>
                                                    <strong class="text-ink">{{ $ep['durasi_menit'] }} menit</strong>
                                                </div>
                                            </div>
                                            <svg
                                                class="h-4 w-4 shrink-0 text-muted transition-transform duration-200"
                                                :class="expanded ? 'rotate-180 text-ink' : 'rotate-0'"
                                                fill="none"
                                                viewBox="0 0 24 24"
                                                stroke="currentColor"
                                                aria-hidden="true"
                                            >
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                            </svg>
                                        </button>

                                        <div class="expand-grid" :data-open="expanded ? 'true' : 'false'">
                                            <div class="overflow-hidden">
                                                <div class="border-t border-line/70 px-4 pb-4 pt-3 space-y-2.5">
                                                    <p class="text-xs leading-relaxed text-ink">
                                                        {{ $ep['penjelasan'] }}
                                                    </p>

                                                    @if (! empty($ep['penru']))
                                                        <div class="inline-flex flex-wrap items-center gap-1.5 rounded-[6px] border border-ok-text/20 bg-ok-bg/60 px-2.5 py-1 text-xs font-medium text-ok-text">
                                                            <span aria-hidden="true">&#10003;</span>
                                                            <span>Terdaftar di PENRU: {{ $ep['penru']['keperluan'] }}</span>
                                                        </div>
                                                    @else
                                                        <div class="inline-flex flex-wrap items-center gap-1.5 rounded-[6px] border border-bad-text/25 bg-bad-bg/60 px-2.5 py-1 text-xs font-medium text-bad-text">
                                                            <span aria-hidden="true">!</span>
                                                            <span>Tidak tercatat di PENRU (penggunaan tanpa peminjaman)</span>
                                                        </div>
                                                    @endif

                                                    <div class="pt-1">
                                                        @if ($adaDiMatriks)
                                                            <button
                                                                type="button"
                                                                @click="scrollToMatriks({{ (int) $ep['room_id'] }})"
                                                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[6px] border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition hover:border-[#112250] hover:bg-paper focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                                                            >
                                                                <span>Lihat di Matriks</span>
                                                                <span aria-hidden="true">&uarr;</span>
                                                            </button>
                                                        @else
                                                            <a
                                                                href="{{ route('admin.dashboard', ['periode' => 'kustom', 'tanggal_mulai' => $ep['tanggal'], 'tanggal_selesai' => $ep['tanggal'], 'tanggal_matriks' => $ep['tanggal'], 'sorot_ruang' => $ep['room_id']]) }}"
                                                                class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[6px] border border-line bg-surface px-3 py-1.5 text-xs font-medium text-ink transition hover:border-[#112250] hover:bg-paper focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                                                            >
                                                                <span>Lihat di Matriks</span>
                                                                <span aria-hidden="true">&rarr;</span>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    </article>
                                @endforeach
                            </div>
                        @endif
                    </section>
                </div>
            @endif

            {{-- Panel Insight & Cara Membaca Hasil --}}
            <div class="grid grid-cols-1 gap-6 lg:grid-cols-12">
                {{-- Kesimpulan Analisis (Deterministik, siap disambung SS3-05) --}}
                <section aria-labelledby="heading-insight" class="lg:col-span-7 rounded-[12px] border border-line bg-surface p-5 space-y-3">
                    <h2 id="heading-insight" class="font-display text-lg font-semibold text-ink">
                        Kesimpulan Analisis
                    </h2>
                    <p class="text-sm leading-relaxed text-ink tabular-nums">
                        {{ $insight['ringkasan_utama'] }}
                    </p>
                    @if ($insight['sorotan_utilisasi'])
                        <p class="text-sm leading-relaxed text-muted tabular-nums">
                            {{ $insight['sorotan_utilisasi'] }}
                        </p>
                    @endif
                    <div class="border-l-4 border-[#E0C58F] bg-[#E0C58F]/18 px-4 py-3 text-xs leading-relaxed text-[#112250]">
                        <strong class="font-semibold">Catatan:</strong> {{ $insight['catatan_keterbatasan'] }}
                    </div>
                </section>

                {{-- Cara Membaca Hasil --}}
                <section aria-labelledby="heading-panduan" class="lg:col-span-5 rounded-[12px] border border-line bg-surface p-5 space-y-3">
                    <h2 id="heading-panduan" class="font-display text-lg font-semibold text-ink">
                        Cara Membaca Hasil
                    </h2>

                    <div class="space-y-2.5 text-xs text-ink">
                        <div>
                            <p class="font-semibold text-ink mb-1">Tiga Status Klasifikasi</p>
                            <ul class="space-y-1 tabular-nums">
                                <li><strong class="text-ok-text">Sesuai Jadwal:</strong> Ruang terjadwal dan tercatat terisi memenuhi ambang minimal ({{ $ambang['empty_min_occupied_minutes'] }} menit).</li>
                                <li><strong class="text-warn-text">Kosong Meski Terjadwal:</strong> Ruang terjadwal tetapi terisi kurang dari ambang minimal ({{ $ambang['empty_min_occupied_minutes'] }} menit).</li>
                                <li><strong class="text-bad-text">Dipakai di Luar Jadwal:</strong> Ruang terisi minimal {{ $ambang['outside_schedule_min_minutes'] }} menit tanpa jadwal akademik aktif.</li>
                            </ul>
                        </div>

                        <div class="border-t border-line pt-2.5">
                            <p class="font-semibold text-ink mb-1">Tiga Kategori Utilisasi</p>
                            <p class="tabular-nums">
                                <strong class="text-bad-text">Rendah ({{ $ambang['utilization_low_min'] }}–{{ $ambang['utilization_low_max'] }}%)</strong>,
                                <strong class="text-warn-text">Sedang ({{ $ambang['utilization_medium_min'] }}–{{ $ambang['utilization_medium_max'] }}%)</strong>,
                                <strong class="text-ok-text">Tinggi ({{ $ambang['utilization_high_min'] }}–{{ $ambang['utilization_high_max'] }}%)</strong> — dihitung dari total menit terpakai dibagi total menit terjadwal resmi.
                            </p>
                        </div>

                        <div class="border-t border-line pt-2.5">
                            <p class="font-semibold text-ink mb-1">Arti Label Data Simulasi</p>
                            <p>
                                Data okupansi dibangkitkan secara sintetis untuk menguji analitik ruangan berdasarkan perbandingan terhadap jadwal akademik resmi.
                            </p>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
