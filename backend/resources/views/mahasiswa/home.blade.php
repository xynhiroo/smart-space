@extends('layouts.mahasiswa', ['title' => 'Status Ruangan'])

@section('content')
    @php
        $statusRuangConfig = [
            'urlDaftar' => route('mahasiswa.ruangan.daftar'),
            'urlHalaman' => route('mahasiswa.home'),
            'cari' => (string) ($filter['cari'] ?? ''),
            'lokasi' => (string) ($filter['lokasi'] ?? ''),
            'status' => (string) ($filter['status'] ?? ''),
            'slot' => $slot_terkini->format('H:i').' WIB',
            'ringkasan' => [
                'total' => (int) ($ringkasan['total'] ?? 0),
                'kosong' => (int) ($ringkasan['kosong'] ?? 0),
                'terisi' => (int) ($ringkasan['terisi'] ?? 0),
                'tidak_ada_data' => (int) ($ringkasan['tidak_ada_data'] ?? 0),
            ],
        ];
    @endphp

    <div
        id="status-ruang-root"
        x-data="statusRuang(@js($statusRuangConfig))"
        :data-view-mode="viewMode"
        data-view-mode="kartu"
        class="pb-10"
    >
        <script>
            (function () {
                try {
                    var mode = window.localStorage.getItem('smartspace.mahasiswa.viewMode');
                    if (mode === 'kartu' || mode === 'daftar') {
                        document.getElementById('status-ruang-root').setAttribute('data-view-mode', mode);
                    }
                } catch (_err) {}
            })();
        </script>
        {{-- Hero Band Royal Blue Ramping --}}
        <section class="bg-ink text-white pt-5 pb-12 sm:pt-7 sm:pb-14">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 space-y-2.5">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-display text-2xl sm:text-3xl font-bold tracking-tight text-white">Status Ruangan</h1>
                    <span class="inline-flex items-center rounded-[4px] bg-gold px-2.5 py-0.5 text-xs font-semibold text-ink">
                        Data simulasi
                    </span>
                </div>

                <p class="max-w-2xl text-sm leading-relaxed text-white/80">
                    Status dibaca dari slot okupansi 10 menit terkini. Informasi saja, peminjaman kunci seluruh ruangan dilakukan melalui PENRU atau TU.
                </p>

                <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-white/75 pt-0.5">
                    <span>
                        Data per
                        <strong class="font-semibold text-white tabular-nums" x-text="metaSlot">{{ $slot_terkini->format('H:i') }} WIB</strong>
                    </span>
                    <span aria-hidden="true">&middot;</span>
                    <span>
                        <strong class="font-semibold text-white tabular-nums" x-text="ringkasan.total">{{ $ringkasan['total'] }}</strong>
                        ruangan aktif
                    </span>
                </div>
            </div>
        </section>

        {{-- Strip 4 Kartu Filter KPI Interaktif (overlap halus ke area paper) --}}
        <section aria-label="Ringkasan dan filter status ruangan" class="relative z-10 -mt-8 mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-2 gap-2.5 sm:grid-cols-4 sm:gap-3">
                {{-- Semua --}}
                <button
                    type="button"
                    x-on:click="pilihStatus('')"
                    :aria-pressed="status === '' ? 'true' : 'false'"
                    :class="status === '' ? 'bg-ink text-white border-ink shadow-sm ring-2 ring-gold/60' : 'bg-surface text-ink border-line hover:border-primary/50'"
                    class="group flex min-h-[64px] w-full flex-col justify-between rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 focus-visible:ring-offset-paper cursor-pointer"
                >
                    <span class="flex items-center justify-between gap-2 text-xs font-medium" :class="status === '' ? 'text-white/80' : 'text-muted'">
                        <span>Semua</span>
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2V6zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2V6zM4 16a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2H6a2 2 0 01-2-2v-2zm10 0a2 2 0 012-2h2a2 2 0 012 2v2a2 2 0 01-2 2h-2a2 2 0 01-2-2v-2z" />
                        </svg>
                    </span>
                    <span class="mt-1 font-display text-2xl font-bold leading-none tabular-nums" x-text="ringkasan.total">{{ $ringkasan['total'] }}</span>
                </button>

                {{-- Kosong --}}
                <button
                    type="button"
                    x-on:click="pilihStatus('kosong')"
                    :aria-pressed="status === 'kosong' ? 'true' : 'false'"
                    :class="status === 'kosong' ? 'bg-[#1E5C42] text-white border-[#1E5C42] shadow-sm' : 'bg-surface text-ink border-line hover:border-[#1E5C42]/60'"
                    class="flex min-h-[64px] w-full flex-col justify-between rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#1E5C42] focus-visible:ring-offset-2 focus-visible:ring-offset-paper cursor-pointer"
                >
                    <span class="flex items-center justify-between gap-2 text-xs font-medium" :class="status === 'kosong' ? 'text-white/90' : 'text-[#1E5C42]'">
                        <span>Kosong</span>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <span class="mt-1 font-display text-2xl font-bold leading-none tabular-nums" x-text="ringkasan.kosong">{{ $ringkasan['kosong'] }}</span>
                </button>

                {{-- Terisi --}}
                <button
                    type="button"
                    x-on:click="pilihStatus('terisi')"
                    :aria-pressed="status === 'terisi' ? 'true' : 'false'"
                    :class="status === 'terisi' ? 'bg-[#92400E] text-white border-[#92400E] shadow-sm' : 'bg-surface text-ink border-line hover:border-[#B45309]/60'"
                    class="flex min-h-[64px] w-full flex-col justify-between rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#B45309] focus-visible:ring-offset-2 focus-visible:ring-offset-paper cursor-pointer"
                >
                    <span class="flex items-center justify-between gap-2 text-xs font-medium" :class="status === 'terisi' ? 'text-white/90' : 'text-[#7A4F0C]'">
                        <span>Terisi</span>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path d="M10 8a3 3 0 100-6 3 3 0 000 6zM3.465 14.493a1.23 1.23 0 00.41 1.412A9.957 9.957 0 0010 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 00-13.074.003z" />
                        </svg>
                    </span>
                    <span class="mt-1 font-display text-2xl font-bold leading-none tabular-nums" x-text="ringkasan.terisi">{{ $ringkasan['terisi'] }}</span>
                </button>

                {{-- Tidak ada data --}}
                <button
                    type="button"
                    x-on:click="pilihStatus('tidak_ada_data')"
                    :aria-pressed="status === 'tidak_ada_data' ? 'true' : 'false'"
                    :class="status === 'tidak_ada_data' ? 'bg-[#475569] text-white border-[#475569] shadow-sm' : 'bg-surface text-ink border-line hover:border-[#64748B]/60'"
                    class="flex min-h-[64px] w-full flex-col justify-between rounded-xl border px-3.5 py-2.5 text-left transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#475569] focus-visible:ring-offset-2 focus-visible:ring-offset-paper cursor-pointer"
                >
                    <span class="flex items-center justify-between gap-2 text-xs font-medium" :class="status === 'tidak_ada_data' ? 'text-white/90' : 'text-[#475569]'">
                        <span class="truncate">Tidak ada data</span>
                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" />
                        </svg>
                    </span>
                    <span class="mt-1 font-display text-2xl font-bold leading-none tabular-nums" x-text="ringkasan.tidak_ada_data">{{ $ringkasan['tidak_ada_data'] }}</span>
                </button>
            </div>
        </section>

        {{-- Area Konten Utama --}}
        <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8 mt-5 space-y-5">
            @if ($errors->any())
                <x-alert>
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            @endif

            {{-- Toolbar Cari, Filter Lokasi, Toggle Tampilan & Cara Baca --}}
            <form
                method="GET"
                action="{{ route('mahasiswa.home') }}"
                x-ref="form"
                x-on:submit.prevent="muat(true, true)"
                class="flex flex-col gap-2.5 lg:flex-row lg:items-center"
            >
                <input type="hidden" name="status" :value="status" value="{{ $filter['status'] }}">

                {{-- Baris 1: Input Cari Ruangan --}}
                <div class="relative flex-1 min-w-0">
                    <label for="cari" class="sr-only">Cari ruangan</label>
                    <svg class="pointer-events-none absolute left-3.5 top-1/2 h-4 w-4 -translate-y-1/2 text-muted" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11a6 6 0 11-12 0 6 6 0 0112 0z" />
                    </svg>
                    <input
                        id="cari"
                        name="cari"
                        type="search"
                        x-model="cari"
                        x-on:input.debounce.300ms="muat(true, true)"
                        value="{{ $filter['cari'] }}"
                        maxlength="50"
                        autocomplete="off"
                        enterkeyhint="search"
                        placeholder="Cari nama ruangan (misal: GU 701)"
                        class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface pl-10 pr-11 py-2 text-sm text-ink placeholder:text-muted/80 focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                    >
                    <button
                        type="button"
                        x-show="cari.length > 0"
                        style="display: none;"
                        x-on:click="bersihkanCari()"
                        aria-label="Hapus kata pencarian"
                        class="absolute right-0 top-0 flex h-[44px] w-[44px] items-center justify-center rounded-r-[8px] text-muted transition hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary cursor-pointer"
                    >
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>

                {{-- Baris 2: Filter Gedung/Lantai + Toggle Kartu/Daftar + Cara baca --}}
                <div class="flex flex-wrap items-center gap-2 sm:flex-nowrap">
                    <div class="flex-1 min-w-[140px] sm:flex-none sm:w-48">
                        <label for="lokasi" class="sr-only">Gedung atau lantai</label>
                        <select
                            id="lokasi"
                            name="lokasi"
                            x-model="lokasi"
                            x-on:change="muat(true, true)"
                            class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3 py-2 text-sm text-ink focus:border-primary focus:outline-none focus:ring-2 focus:ring-primary/20"
                        >
                            <option value="">Semua lokasi</option>
                            @foreach ($pilihan_lokasi as $kunci => $label)
                                <option value="{{ $kunci }}" @selected((string) $filter['lokasi'] === (string) $kunci)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>

                    {{-- Segmented Toggle Kartu / Daftar --}}
                    <div
                        role="group"
                        aria-label="Mode tampilan daftar ruangan"
                        class="inline-flex shrink-0 rounded-[8px] border border-line bg-surface p-0.5"
                    >
                        <button
                            type="button"
                            x-on:click="setViewMode('kartu')"
                            :aria-pressed="viewMode === 'kartu' ? 'true' : 'false'"
                            :class="viewMode === 'kartu' ? 'bg-ink text-white shadow-xs' : 'text-muted hover:text-ink'"
                            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-[6px] px-2.5 sm:px-3 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary cursor-pointer"
                            title="Tampilan kartu"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 5a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1V5zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1V5zM4 15a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1H5a1 1 0 01-1-1v-4zm10 0a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                            </svg>
                            <span>Kartu</span>
                        </button>
                        <button
                            type="button"
                            x-on:click="setViewMode('daftar')"
                            :aria-pressed="viewMode === 'daftar' ? 'true' : 'false'"
                            :class="viewMode === 'daftar' ? 'bg-ink text-white shadow-xs' : 'text-muted hover:text-ink'"
                            class="inline-flex min-h-[40px] items-center gap-1.5 rounded-[6px] px-2.5 sm:px-3 text-xs font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary cursor-pointer"
                            title="Tampilan daftar"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h16" />
                            </svg>
                            <span>Daftar</span>
                        </button>
                    </div>

                    {{-- Tombol Panduan Cara Baca --}}
                    <button
                        type="button"
                        x-on:click="bukaPanduan()"
                        class="inline-flex min-h-[44px] shrink-0 items-center gap-1.5 rounded-[8px] border border-line bg-surface px-3 text-xs sm:text-sm font-medium text-ink transition hover:border-primary/50 hover:bg-white focus:outline-none focus-visible:ring-2 focus-visible:ring-primary cursor-pointer"
                    >
                        <svg class="h-4 w-4 shrink-0 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Cara baca</span>
                    </button>
                </div>

                <noscript>
                    <button type="submit" class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] bg-primary px-4 text-sm font-semibold text-white">
                        Terapkan
                    </button>
                </noscript>
            </form>

            {{-- Error State AJAX --}}
            <div x-show="galat" style="display: none;">
                <x-error-state
                    title="Data tidak dapat dimuat"
                    message="Pembaruan gagal. Periksa koneksi Anda lalu coba lagi."
                >
                    <x-slot:action>
                        <button
                            type="button"
                            x-on:click="muat(true, false)"
                            class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] bg-error px-4 text-sm font-semibold text-white transition hover:bg-[#931F18] focus:outline-none focus-visible:ring-2 focus-visible:ring-error focus-visible:ring-offset-2 cursor-pointer"
                        >
                            Coba lagi
                        </button>
                    </x-slot:action>
                </x-error-state>
            </div>

            {{-- Skeleton Kontekstual --}}
            <div x-show="memuat" style="display: none;" aria-hidden="true">
                <x-skeleton type="mahasiswa-cards" />
            </div>

            {{-- Area Daftar Ruangan (Fragment AJAX) --}}
            <div x-ref="isi" aria-live="polite" :aria-busy="memuat ? 'true' : 'false'" x-show="!memuat">
                @include('mahasiswa.partials.daftar-ruang')
            </div>
        </div>

        {{-- Dialog Panduan Native ("Cara baca") --}}
        <dialog
            x-ref="dialogPanduan"
            x-on:click="if ($event.target === $refs.dialogPanduan) $refs.dialogPanduan.close()"
            aria-labelledby="judul-panduan-status"
            class="dialog-sheet-mobile w-full max-w-lg rounded-2xl border border-line bg-surface p-0 text-ink shadow-modal"
        >
            <div class="flex items-start justify-between gap-4 border-b border-line px-5 py-4">
                <div>
                    <h2 id="judul-panduan-status" class="font-display text-lg font-bold text-ink">Cara baca status ruangan</h2>
                    <p class="mt-0.5 text-xs text-muted">Ringkasan arti status dan aturan pencatatan.</p>
                </div>
                <button
                    type="button"
                    x-on:click="$refs.dialogPanduan.close()"
                    aria-label="Tutup panduan"
                    class="inline-flex h-[44px] w-[44px] -my-1 -mr-2 shrink-0 items-center justify-center rounded-[8px] text-muted transition hover:bg-paper hover:text-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary cursor-pointer"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <div class="space-y-4 overflow-y-auto px-5 py-4 text-sm leading-relaxed text-ink">
                <ul class="space-y-3">
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex shrink-0 items-center gap-1 rounded-[4px] border border-ok-text/20 bg-ok-bg px-2 py-0.5 text-xs font-semibold text-ok-text">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>
                            Kosong
                        </span>
                        <span class="text-xs sm:text-sm text-ink/85">Tidak ada aktivitas terdeteksi pada slot 10 menit terkini.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex shrink-0 items-center gap-1 rounded-[4px] border border-warn-text/20 bg-warn-bg px-2 py-0.5 text-xs font-semibold text-warn-text">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 8a3 3 0 100-6 3 3 0 000 6zM3.465 14.493a1.23 1.23 0 00.41 1.412A9.957 9.957 0 0010 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 00-13.074.003z" /></svg>
                            Terisi
                        </span>
                        <span class="text-xs sm:text-sm text-ink/85">Ada aktivitas terdeteksi pada slot 10 menit terkini.</span>
                    </li>
                    <li class="flex items-start gap-3">
                        <span class="mt-0.5 inline-flex shrink-0 items-center gap-1 rounded-[4px] border border-[#CBD5E1] bg-[#F1F5F9] px-2 py-0.5 text-xs font-semibold text-[#334155]">
                            <svg class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" /></svg>
                            Tidak ada data
                        </span>
                        <span class="text-xs sm:text-sm text-ink/85">Berbeda dari Kosong. Artinya data okupansi belum tersedia atau pencatatan sedang jeda.</span>
                    </li>
                </ul>

                <div class="space-y-2 border-t border-line pt-4 text-xs sm:text-sm text-ink/85">
                    <p><strong class="text-ink">Jam operasional:</strong> Pencatatan berjalan pukul <span class="tabular-nums font-medium">07.00-23.00 WIB</span> dengan jeda rutin pada pukul <span class="tabular-nums font-medium">17.00-17.10 WIB</span>.</p>
                    <p><strong class="text-ink">Data simulasi:</strong> Seluruh status okupansi pada halaman ini bersumber dari data simulasi akademik untuk pengujian sistem, bukan sensor fisik langsung.</p>
                    <p><strong class="text-ink">Peminjaman kunci:</strong> Halaman ini bersifat informasi saja. Peminjaman kunci untuk seluruh ruangan dilakukan melalui <strong>PENRU atau TU</strong>.</p>
                </div>
            </div>

            <div class="flex justify-end border-t border-line px-5 py-3">
                <button
                    type="button"
                    x-on:click="$refs.dialogPanduan.close()"
                    class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] bg-ink px-5 text-sm font-semibold text-white transition hover:bg-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary cursor-pointer"
                >
                    Mengerti
                </button>
            </div>
        </dialog>
    </div>
@endsection
