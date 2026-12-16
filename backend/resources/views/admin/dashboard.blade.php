@extends('layouts.admin', ['title' => 'Dashboard Analitik'])

@section('content')
    <div
        class="space-y-6"
        x-data="{
            periode: '{{ $periodeAktif }}',
            tanggalMulaiAktif: '{{ $tanggalMulai }}',
            tanggalSelesaiAktif: '{{ $tanggalSelesai }}',
            loadingData: false,
            reclassifying: false,
            ajaxError: '',
            indicatorStyle: 'opacity: 0;',
            tabObserver: null,
            highlightedRoomId: {{ $sorotRuang ? (int) $sorotRuang : 'null' }},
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
                        this.scrollToMatriks(this.highlightedRoomId);
                    }
                });
                window.addEventListener('popstate', () => {
                    this.muatPeriode(window.location.href, false);
                });
            },
            destroy() {
                this.tabObserver?.disconnect();
            },
            async muatPeriode(url, pushHistory = true) {
                this.loadingData = true;
                this.ajaxError = '';
                try {
                    const res = await fetch(url, {
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            'Accept': 'text/html, application/json',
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
                const url = new URL('{{ route('admin.dashboard') }}', window.location.origin);
                url.searchParams.set('periode', kode);
                this.muatPeriode(url.toString(), true);
            },
            terapkanKustom() {
                const form = this.$refs.filterForm;
                if (!form) return;
                const data = new FormData(form);
                const url = new URL('{{ route('admin.dashboard') }}', window.location.origin);
                url.searchParams.set('periode', 'kustom');
                if (data.get('tanggal_mulai')) url.searchParams.set('tanggal_mulai', String(data.get('tanggal_mulai')));
                if (data.get('tanggal_selesai')) url.searchParams.set('tanggal_selesai', String(data.get('tanggal_selesai')));
                this.muatPeriode(url.toString(), true);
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
                    <input type="hidden" name="periode" :value="periode" value="{{ $periodeAktif }}">
                    <input type="hidden" name="tanggal_mulai" :value="tanggalMulaiAktif" value="{{ $tanggalMulai }}">
                    <input type="hidden" name="tanggal_selesai" :value="tanggalSelesaiAktif" value="{{ $tanggalSelesai }}">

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
                x-ref="filterForm"
                method="GET"
                action="{{ route('admin.dashboard') }}"
                @submit.prevent="terapkanKustom()"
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
                                    type="button"
                                    data-periode="{{ $kode }}"
                                    @click="pilihPeriode('{{ $kode }}')"
                                    :class="periode === '{{ $kode }}' ? 'text-white' : 'text-ink hover:text-[#112250]'"
                                    class="relative z-10 inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-[8px] px-3.5 py-2 text-xs font-medium transition-colors duration-150 focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                                    :aria-current="periode === '{{ $kode }}' ? 'true' : null"
                                >
                                    {{ $nama }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    data-periode="kustom"
                                    @click="pilihPeriode('kustom')"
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
                        Rentang aktif: <span class="font-medium text-ink" x-text="tanggalMulaiAktif">{{ $tanggalMulai }}</span> s.d. <span class="font-medium text-ink" x-text="tanggalSelesaiAktif">{{ $tanggalSelesai }}</span>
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

        <div x-show="ajaxError" style="display: none;">
            <x-alert type="error">
                <span x-text="ajaxError"></span>
            </x-alert>
        </div>

        {{-- Konten Utama Dashboard (Partial Async + Contextual Skeleton) --}}
        <div class="relative space-y-6">
            <div x-show="loadingData || reclassifying" style="display: none;" aria-live="polite" aria-label="Memuat data analitik">
                <x-skeleton type="dashboard-analytics" />
            </div>
            <div id="dashboard-analytics-content" x-ref="analyticsContent" x-show="!loadingData && !reclassifying">
                @include('admin.partials.dashboard-analytics')
            </div>
        </div>
    </div>
@endsection
