@extends('layouts.admin', ['title' => 'Kelola Jadwal'])

@php
    $activeViewMode = ($viewMode ?? 'tabel') === 'kalender' ? 'kalender' : 'tabel';
    $firstRoomId = ($roomsFilter ?? collect())->first()?->id;

    $reopenModalConfig = [
        'hasErrors' => $errors->any() && old('_modal_mode') !== null,
        'mode' => old('_modal_mode', 'create'),
        'action' => old('_modal_action', route('admin.schedules.store')),
        'form' => [
            'id' => old('_modal_schedule_id', ''),
            'room_id' => old('room_id', ''),
            'hari' => old('hari', ''),
            'jam_mulai' => old('jam_mulai', ''),
            'jam_selesai' => old('jam_selesai', ''),
            'mata_kuliah' => old('mata_kuliah', ''),
            'kelas' => old('kelas', ''),
            'shift' => old('shift', ''),
            'dosen' => old('dosen', ''),
        ],
    ];

    $scheduleManagerConfig = [
        'storeUrl' => route('admin.schedules.store'),
        'indexUrl' => route('admin.schedules.index'),
        'viewMode' => $activeViewMode,
        'firstRoomId' => $firstRoomId,
        'reopen' => $reopenModalConfig,
    ];

    $pratinjauImpor = session('impor_jadwal_pratinjau');
    $bukaDialogImpor = session('impor_open') || is_array($pratinjauImpor) || $errors->has('berkas_xlsx');
@endphp

@section('content')
    <div
        x-data="scheduleManagement({{ Js::from($scheduleManagerConfig) }})"
        class="space-y-5"
    >
        {{-- Header Selaras Hi-Fi Figma --}}
        <div class="flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="space-y-1">
                <h1 class="text-2xl font-semibold font-display text-ink tracking-tight sm:text-[28px]">Kelola jadwal</h1>
                <p class="text-sm text-ink/75">
                    Atur jadwal perkuliahan per ruangan dan hari.
                    <span class="text-muted">Politeknik Negeri Batam &middot; Data simulasi</span>
                </p>
            </div>
            <div class="flex flex-wrap items-center gap-2.5 shrink-0">
                <button
                    type="button"
                    onclick="document.getElementById('import-schedule-dialog').showModal()"
                    class="inline-flex items-center justify-center gap-2 rounded-kontrol border border-line bg-surface px-4 py-2.5 text-sm font-medium text-ink hover:bg-paper focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-2 transition-colors min-h-[44px]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/>
                    </svg>
                    <span>Impor XLSX</span>
                </button>
                <button
                    type="button"
                    @click="openCreate()"
                    class="inline-flex items-center justify-center gap-2 rounded-kontrol bg-[#112250] px-4 py-2.5 text-sm font-medium text-white hover:bg-[#1B326E] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-2 transition-colors min-h-[44px]"
                >
                    <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 4v16m8-8H4"/>
                    </svg>
                    <span>Tambah jadwal</span>
                </button>
            </div>
        </div>

        {{-- Banner Info Jujur --}}
        <div class="rounded-[10px] border border-[#D9CBC2] bg-surface px-4 py-3 text-xs text-ink/85 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex items-start gap-2.5">
                <svg class="h-4 w-4 shrink-0 text-primary mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.25 11.25l.041-.02a.75.75 0 011.063.852l-.708 2.836a.75.75 0 001.063.853l.041-.021M21 12a9 9 0 11-18 0 9 9 0 0118 0zm-9-3.75h.008v.008H12V8.25z" />
                </svg>
                <p class="leading-relaxed">
                    Perubahan manual oleh Admin ditandai <span class="font-semibold text-ink">Dikoreksi</span> agar tidak tertimpa otomatis saat impor ulang. Jalankan ulang klasifikasi di Dashboard setelah mengubah jadwal.
                </p>
            </div>
            @if (! empty($lastChangeAt))
                <p class="shrink-0 text-[11px] text-muted tabular-nums sm:pl-4">
                    Perubahan terakhir: <span class="font-medium text-ink">{{ $lastChangeAt }}</span>
                </p>
            @endif
        </div>

        @if (session('status'))
            <div role="status" class="rounded-kontrol border border-ok-text/30 bg-ok-bg px-4 py-3 text-sm text-ok-text flex items-center gap-3">
                <svg class="w-5 h-5 flex-shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                </svg>
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any() && old('_modal_mode') === null && ! $errors->has('berkas_xlsx'))
            <div>
                <x-alert>
                    <ul class="space-y-1">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </x-alert>
            </div>
        @endif

        {{-- Pencarian, Filter & Segmented Toggle Kalender | Tabel --}}
        <form
            method="GET"
            action="{{ route('admin.schedules.index') }}"
            data-live-filter="true"
            x-ref="filterForm"
            @submit.prevent="refreshResults()"
            class="rounded-panel border border-line bg-surface p-4 shadow-xs"
        >
            <input type="hidden" name="view" :value="viewMode" value="{{ $activeViewMode }}">

            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-[1fr_1fr_1.4fr_auto] lg:items-end">
                <div class="space-y-1.5">
                    <label for="filter-room-jadwal" class="block text-sm font-medium text-ink">Ruangan</label>
                    <select
                        id="filter-room-jadwal"
                        name="room_id"
                        @change="refreshResults()"
                        class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:border-primary focus:ring-primary/20"
                    >
                        <option value="" x-show="viewMode === 'tabel'">Semua Ruangan</option>
                        @foreach ($roomsFilter ?? [] as $rFilter)
                            <option value="{{ $rFilter->id }}" @selected(($roomIdFilter ?? null) === $rFilter->id)>{{ $rFilter->nama_ruangan }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="space-y-1.5">
                    <label for="filter-hari-jadwal" class="block text-sm font-medium text-ink">Hari</label>
                    <select
                        id="filter-hari-jadwal"
                        name="hari"
                        @change="refreshResults()"
                        class="block w-full min-h-[44px] rounded-[8px] border border-line bg-surface px-3.5 py-2.5 text-sm text-ink focus:outline-none focus:ring-2 focus:border-primary focus:ring-primary/20"
                    >
                        <option value="">Semua Hari</option>
                        @foreach ($hariPilihan ?? \App\Models\Schedule::HARI as $hPilihan)
                            <option value="{{ $hPilihan }}" @selected(($hariFilter ?? '') === $hPilihan)>{{ $hPilihan }}</option>
                        @endforeach
                    </select>
                </div>

                <x-input
                    label="Mata kuliah"
                    name="cari"
                    type="search"
                    :value="$cari ?? ''"
                    placeholder="Cari mata kuliah, kelas, atau dosen"
                    autocomplete="off"
                    @input.debounce.300ms="refreshResults()"
                />

                <div class="flex flex-wrap items-center justify-between gap-2 sm:col-span-2 lg:col-span-1 lg:justify-end">
                    {{-- Segmented Control Kalender | Tabel --}}
                    <div
                        role="tablist"
                        aria-label="Mode tampilan jadwal"
                        class="inline-flex rounded-[8px] border border-line bg-paper p-1"
                    >
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="viewMode === 'kalender' ? 'true' : 'false'"
                            @click="setViewMode('kalender')"
                            :class="viewMode === 'kalender' ? 'bg-[#112250] text-white shadow-xs' : 'text-ink hover:bg-surface'"
                            class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-[6px] px-3.5 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] whitespace-nowrap"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M6.75 3v2.25M17.25 3v2.25M3 18.75V7.5a2.25 2.25 0 012.25-2.25h13.5A2.25 2.25 0 0121 7.5v11.25m-18 0A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75m-18 0v-7.5A2.25 2.25 0 015.25 9h13.5A2.25 2.25 0 0121 11.25v7.5" />
                            </svg>
                            <span>Kalender</span>
                        </button>
                        <button
                            type="button"
                            role="tab"
                            :aria-selected="viewMode === 'tabel' ? 'true' : 'false'"
                            @click="setViewMode('tabel')"
                            :class="viewMode === 'tabel' ? 'bg-[#112250] text-white shadow-xs' : 'text-ink hover:bg-surface'"
                            class="inline-flex min-h-[44px] items-center justify-center gap-1.5 rounded-[6px] px-3.5 text-sm font-medium transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] whitespace-nowrap"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.375 19.5h17.25m-17.25 0a1.125 1.125 0 01-1.125-1.125M3.375 19.5h7.5c.621 0 1.125-.504 1.125-1.125m-9.75 0V5.625m0 12.75v-1.5c0-.621.504-1.125 1.125-1.125m18.375 2.625V5.625m0 12.75c0 .621-.504 1.125-1.125 1.125m1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125m0 3.75h-7.5A1.125 1.125 0 0112 18.375m9.75-12.75c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125m19.5 0v1.5c0 .621-.504 1.125-1.125 1.125M2.25 5.625v1.5c0 .621.504 1.125 1.125 1.125m0 0h17.25m-17.25 0h7.5c.621 0 1.125.504 1.125 1.125M3.375 8.25c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125m17.25-3.75h-7.5c-.621 0-1.125.504-1.125 1.125m8.625-1.125c.621 0 1.125.504 1.125 1.125v1.5c0 .621-.504 1.125-1.125 1.125" />
                            </svg>
                            <span>Tabel</span>
                        </button>
                    </div>

                    @if (($cari ?? '') !== '' || ($roomIdFilter ?? null) !== null || ($hariFilter ?? '') !== '')
                        <a
                            href="{{ route('admin.schedules.index') }}"
                            data-live-reset="true"
                            @click.prevent="resetFilters($el.href)"
                            class="inline-flex min-h-[44px] items-center rounded-kontrol px-3 text-sm font-medium text-primary hover:text-ink hover:underline"
                        >
                            Atur ulang
                        </a>
                    @endif
                </div>
            </div>
        </form>

        {{-- Area Hasil (Tabel atau Kalender) --}}
        <div id="schedules-results-wrapper" x-ref="resultsWrapper" class="relative">
            <div
                id="schedules-reload-skeleton"
                x-ref="skeleton"
                class="pointer-events-none absolute inset-0 z-20 rounded-panel bg-surface/90 p-1 opacity-0 transition-opacity duration-200"
                aria-hidden="true"
                hidden
            >
                <x-skeleton type="schedules-table" count="6" />
            </div>
            <div id="schedules-results" x-ref="results" @click="handlePaginationClick($event)">
                @if ($activeViewMode === 'kalender')
                    @include('admin.schedules._calendar')
                @else
                    @include('admin.schedules._table')
                @endif
            </div>
            <div
                id="schedules-error"
                x-ref="errorBox"
                class="mt-3 rounded-[8px] border border-error/30 bg-error/5 p-4 text-sm text-error"
                role="alert"
                hidden
            >
                <p>Data belum dapat dimuat. Periksa koneksi Anda, lalu coba lagi.</p>
                <button
                    type="button"
                    data-retry
                    @click="refreshResults(lastUrl)"
                    class="mt-2 inline-flex min-h-[44px] items-center rounded-[6px] border border-error/30 px-3 font-medium hover:bg-error/10"
                >
                    Coba lagi
                </button>
            </div>
        </div>

        {{-- Tooltip Melayang Gelap (#112250) di luar overflow-x-auto agar tidak terpotong --}}
        <div
            x-show="tooltip.visible"
            x-cloak
            role="tooltip"
            aria-hidden="true"
            class="pointer-events-none fixed z-[80] -translate-x-1/2 -translate-y-full rounded-[6px] bg-[#112250] px-2.5 py-1.5 text-xs font-medium text-white shadow-[0_8px_24px_rgba(17,34,80,0.2)] whitespace-nowrap"
            :style="`top: ${tooltip.y}px; left: ${tooltip.x}px;`"
            x-text="tooltip.text"
        ></div>

        @include('admin.schedules._form_modal')
        @include('admin.schedules._detail_modal')

        {{-- Dialog Impor XLSX (SS3-15) - Dipertahankan Utuh --}}
        <dialog
            id="import-schedule-dialog"
            aria-labelledby="import-schedule-title"
            class="w-full max-w-4xl p-0 rounded-panel border border-line bg-surface text-ink shadow-[var(--shadow-modal)] focus:outline-none backdrop:bg-ink/50"
            @if ($bukaDialogImpor) data-auto-open="true" @endif
        >
            <div class="p-6 space-y-6">
                <div class="flex items-start justify-between gap-4 border-b border-line pb-4">
                    <div>
                        <h2 id="import-schedule-title" class="font-display text-lg font-semibold text-ink">
                            Impor Jadwal dari Berkas XLSX
                        </h2>
                        <p class="text-sm text-ink/70 mt-1">
                            Unggah berkas .xlsx (maks. 2 MB), periksa hasil validasi per baris, lalu simpan jadwal yang valid.
                        </p>
                    </div>
                    <button
                        type="button"
                        onclick="document.getElementById('import-schedule-dialog').close()"
                        class="rounded-kontrol p-2 text-primary hover:bg-paper focus:outline-none focus:ring-2 focus:ring-primary min-h-[44px] min-w-[44px] flex items-center justify-center"
                        aria-label="Tutup dialog impor"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                @if ($errors->has('berkas_xlsx'))
                    <x-alert>
                        {{ $errors->first('berkas_xlsx') }}
                    </x-alert>
                @endif

                {{-- Langkah 1: Unggah Berkas XLSX (Zona Drag & Drop Interaktif) --}}
                <form
                    method="POST"
                    action="{{ route('admin.schedules.import.preview') }}"
                    enctype="multipart/form-data"
                    class="space-y-4"
                    x-data="{
                        fileName: '',
                        fileSizeLabel: '',
                        isDragging: false,
                        setFile(file) {
                            if (!file) {
                                this.fileName = '';
                                this.fileSizeLabel = '';
                                return;
                            }
                            this.fileName = file.name;
                            const kb = file.size / 1024;
                            this.fileSizeLabel = kb >= 1024 ? (kb / 1024).toFixed(2) + ' MB' : Math.max(1, Math.round(kb)) + ' KB';
                        },
                        handleDrop(event) {
                            this.isDragging = false;
                            const files = event.dataTransfer?.files;
                            if (!files || files.length === 0) return;
                            const input = this.$refs.fileInput;
                            const dt = new DataTransfer();
                            dt.items.add(files[0]);
                            input.files = dt.files;
                            this.setFile(files[0]);
                        },
                        clearFile() {
                            this.$refs.fileInput.value = '';
                            this.setFile(null);
                        }
                    }"
                >
                    @csrf
                    <div
                        @dragover.prevent="isDragging = true"
                        @dragleave.prevent="isDragging = false"
                        @drop.prevent="handleDrop($event)"
                        :class="isDragging ? 'border-[#112250] bg-[#E0C58F]/20 ring-2 ring-[#E0C58F]' : 'border-line bg-paper/60'"
                        class="rounded-kontrol border-2 border-dashed p-5 space-y-3 transition-colors duration-150"
                    >
                        <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                            <div>
                                <label for="berkas_xlsx" class="block text-sm font-semibold text-ink">
                                    Pilih atau seret berkas jadwal (.xlsx) ke sini
                                </label>
                                <p class="text-xs text-muted mt-0.5 leading-relaxed">
                                    Gunakan penulisan hari <code class="font-mono text-ink">Jum'at</code> memakai tanda petik, jam kelipatan <span class="tabular-nums font-medium text-ink">10</span> menit dalam rentang <span class="tabular-nums font-medium text-ink">07.00–23.00</span> WIB, serta tidak melewati jeda <span class="tabular-nums font-medium text-ink">17.00–17.10</span> WIB (maksimal 2 MB).
                                </p>
                            </div>
                            <a
                                href="{{ route('admin.schedules.import.template') }}"
                                class="inline-flex items-center gap-1.5 text-sm font-medium text-primary hover:text-ink underline underline-offset-4 min-h-[44px]"
                            >
                                Unduh contoh template .xlsx
                            </a>
                        </div>

                        <div class="flex flex-col sm:flex-row sm:items-center gap-3">
                            <input
                                x-ref="fileInput"
                                id="berkas_xlsx"
                                name="berkas_xlsx"
                                type="file"
                                accept=".xlsx,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet"
                                required
                                @change="setFile($event.target.files[0])"
                                class="block w-full text-sm text-ink file:mr-4 file:rounded-kontrol file:border file:border-line file:bg-surface file:px-4 file:py-2 file:text-sm file:font-medium file:text-ink hover:file:bg-paper file:min-h-[44px]"
                            >
                            <x-button type="submit" variant="primary" size="md" class="shrink-0">
                                Pratinjau Berkas
                            </x-button>
                        </div>

                        <div
                            x-show="fileName"
                            style="display: none;"
                            class="flex flex-wrap items-center justify-between gap-2 rounded-[6px] border border-line bg-surface px-3 py-2 text-xs"
                        >
                            <span class="font-medium text-ink tabular-nums">
                                <span x-text="fileName"></span>
                                <span class="text-muted" x-text="' (' + fileSizeLabel + ')'"></span>
                            </span>
                            <button
                                type="button"
                                @click="clearFile()"
                                class="inline-flex min-h-[44px] items-center rounded-[4px] px-2 text-xs font-medium text-error hover:bg-bad-bg focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                            >
                                Hapus berkas
                            </button>
                        </div>
                    </div>
                </form>

                {{-- Langkah 2 & 3: Pratinjau dan Konfirmasi Simpan --}}
                @if (is_array($pratinjauImpor))
                    <div
                        class="space-y-4 border-t border-line pt-4"
                        x-data="{
                            timpaOverride: false,
                            jumlahValid: {{ (int) ($pratinjauImpor['jumlah_valid'] ?? 0) }},
                            jumlahKonflik: {{ (int) ($pratinjauImpor['jumlah_konflik_override'] ?? 0) }}
                        }"
                    >
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-3">
                            <div class="rounded-kontrol border border-line bg-paper px-3.5 py-2.5">
                                <span class="block text-xs text-ink/70">Total Baris</span>
                                <span class="text-lg font-bold text-ink tabular-nums">{{ $pratinjauImpor['total_baris'] }}</span>
                            </div>
                            <div class="rounded-kontrol border border-ok-text/30 bg-ok-bg px-3.5 py-2.5">
                                <span class="block text-xs text-ok-text">Siap Simpan</span>
                                <span class="text-lg font-bold text-ok-text tabular-nums">{{ $pratinjauImpor['jumlah_valid'] }}</span>
                            </div>
                            <div class="rounded-kontrol border border-warn-text/30 bg-warn-bg px-3.5 py-2.5">
                                <span class="block text-xs text-warn-text">Bentrok dengan Jadwal Manual</span>
                                <span class="text-lg font-bold text-warn-text tabular-nums">{{ $pratinjauImpor['jumlah_konflik_override'] }}</span>
                            </div>
                            <div class="rounded-kontrol border border-bad-text/30 bg-bad-bg px-3.5 py-2.5">
                                <span class="block text-xs text-bad-text">Tidak Valid</span>
                                <span class="text-lg font-bold text-bad-text tabular-nums">{{ $pratinjauImpor['jumlah_tidak_valid'] }}</span>
                            </div>
                        </div>

                        <div
                            tabindex="0"
                            role="region"
                            aria-label="Tabel pratinjau hasil validasi berkas XLSX"
                            class="max-h-72 overflow-auto rounded-kontrol border border-line"
                        >
                            <table class="min-w-full text-left text-xs divide-y divide-line">
                                <thead class="bg-paper text-ink sticky top-0">
                                    <tr>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Baris</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Ruangan</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Hari</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Jam</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Mata Kuliah</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Status</th>
                                        <th scope="col" class="px-3 py-2.5 font-semibold">Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line bg-surface">
                                    @foreach ($pratinjauImpor['baris'] as $baris)
                                        @php
                                            $status = $baris['status'];
                                            $badgeClass = match ($status) {
                                                'tambah', 'perbarui' => 'bg-ok-bg text-ok-text border-ok-text/30',
                                                'konflik_override' => 'bg-warn-bg text-warn-text border-warn-text/30',
                                                default => 'bg-bad-bg text-bad-text border-bad-text/30',
                                            };
                                            $badgeLabel = match ($status) {
                                                'tambah' => 'Tambah',
                                                'perbarui' => 'Perbarui',
                                                'konflik_override' => 'Bentrok dengan Jadwal Manual',
                                                default => 'Tidak Valid',
                                            };
                                        @endphp
                                        <tr>
                                            <td class="px-3 py-2.5 font-medium tabular-nums text-ink">{{ $baris['baris'] }}</td>
                                            <td class="px-3 py-2.5 text-ink">{{ $baris['ruangan'] ?: '-' }}</td>
                                            <td class="px-3 py-2.5 text-ink">{{ $baris['hari'] ?: '-' }}</td>
                                            <td class="px-3 py-2.5 tabular-nums text-ink">{{ $baris['jam_mulai'] ?: '-' }} - {{ $baris['jam_selesai'] ?: '-' }}</td>
                                            <td class="px-3 py-2.5 text-ink">{{ $baris['mata_kuliah'] ?: '-' }}</td>
                                            <td class="px-3 py-2.5">
                                                <span class="inline-flex items-center rounded-[4px] border px-2 py-0.5 text-[11px] font-medium {{ $badgeClass }}">
                                                    {{ $badgeLabel }}
                                                </span>
                                            </td>
                                            <td class="px-3 py-2.5 text-ink font-medium">{{ $baris['pesan'] }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>

                        <form method="POST" action="{{ route('admin.schedules.import.store') }}" class="space-y-4">
                            @csrf
                            @if ($pratinjauImpor['jumlah_konflik_override'] > 0)
                                <label class="flex items-center gap-3 rounded-kontrol border border-warn-text/30 bg-warn-bg/60 px-4 py-3 text-sm text-ink cursor-pointer min-h-[44px]">
                                    <input
                                        type="checkbox"
                                        name="timpa_override"
                                        value="1"
                                        x-model="timpaOverride"
                                        class="h-4 w-4 rounded border-line text-primary focus:ring-primary"
                                    >
                                    <span>Timpa jadwal yang sudah diubah manual oleh Admin</span>
                                </label>
                            @endif

                            <div class="flex flex-wrap items-center justify-end gap-3 pt-2">
                                <button
                                    type="submit"
                                    form="cancel-import-form"
                                    class="inline-flex items-center justify-center rounded-kontrol border border-line bg-surface px-4 py-2 text-sm font-medium text-ink hover:bg-paper min-h-[44px]"
                                >
                                    Batalkan Pratinjau
                                </button>

                                <button
                                    type="submit"
                                    :disabled="jumlahValid === 0 && !(jumlahKonflik > 0 && timpaOverride)"
                                    class="inline-flex items-center justify-center rounded-kontrol bg-primary px-4 py-2 text-sm font-medium text-surface hover:bg-ink disabled:opacity-50 disabled:cursor-not-allowed min-h-[44px]"
                                >
                                    Simpan Jadwal Valid
                                </button>
                            </div>
                        </form>

                        <form id="cancel-import-form" method="POST" action="{{ route('admin.schedules.import.cancel') }}" class="hidden">
                            @csrf
                        </form>
                    </div>
                @endif
            </div>
        </dialog>
    </div>
@endsection
