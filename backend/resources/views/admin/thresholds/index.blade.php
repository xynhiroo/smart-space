@extends('layouts.admin', ['title' => 'Pengaturan Ambang Batas'])

@section('content')
    @php
        $emptyMinValue = (int) old('empty_min_occupied_minutes', $values['empty_min_occupied_minutes']);
        $outsideMinValue = (int) old('outside_schedule_min_minutes', $values['outside_schedule_min_minutes']);
        $lowMaxValue = (int) old('utilization_low_max', $values['utilization_low_max']);
        $mediumMaxValue = (int) old('utilization_medium_max', $values['utilization_medium_max']);
    @endphp

    <div
        class="space-y-6 max-w-4xl"
        x-data="{
            initialEmptyMin: {{ (int) $values['empty_min_occupied_minutes'] }},
            initialOutsideMin: {{ (int) $values['outside_schedule_min_minutes'] }},
            initialLowMax: {{ (int) $values['utilization_low_max'] }},
            initialMediumMax: {{ (int) $values['utilization_medium_max'] }},
            emptyMin: {{ $emptyMinValue }},
            outsideMin: {{ $outsideMinValue }},
            lowMax: {{ $lowMaxValue }},
            mediumMax: {{ $mediumMaxValue }},
            saving: false,
            initialLoading: false,
            undoHighlight: false,
            prevValues: null,
            pendingHref: '',
            init() {
                if (!window.smartReducedMotion?.()) {
                    this.initialLoading = true;
                    setTimeout(() => { this.initialLoading = false; }, 260);
                }
                document.addEventListener('click', (event) => {
                    if (!this.isEdited || this.saving) return;
                    const link = event.target.closest('aside a[href], header a[href]');
                    if (!link) return;
                    const href = link.getAttribute('href') || '';
                    if (!href || href.startsWith('#')) return;
                    event.preventDefault();
                    this.pendingHref = link.href;
                    document.getElementById('confirm-leave-thresholds')?.showModal();
                });
            },
            get isEdited() {
                return Number(this.emptyMin) !== this.initialEmptyMin
                    || Number(this.outsideMin) !== this.initialOutsideMin
                    || Number(this.lowMax) !== this.initialLowMax
                    || Number(this.mediumMax) !== this.initialMediumMax;
            },
            restoreDefaults() {
                this.prevValues = {
                    emptyMin: this.emptyMin,
                    outsideMin: this.outsideMin,
                    lowMax: this.lowMax,
                    mediumMax: this.mediumMax,
                };
                this.emptyMin = {{ $defaults['empty_min_occupied_minutes'] }};
                this.outsideMin = {{ $defaults['outside_schedule_min_minutes'] }};
                this.lowMax = {{ $defaults['utilization_low_max'] }};
                this.mediumMax = {{ $defaults['utilization_medium_max'] }};
                this.flashHighlight();
                window.dispatchEvent(new CustomEvent('smart-toast', {
                    detail: {
                        type: 'warning',
                        important: true,
                        duration: 6000,
                        message: 'Nilai acuan awal diterapkan pada formulir. Anda dapat membatalkan dalam 6 detik.',
                        undoLabel: 'Batalkan (Undo)',
                        undoEvent: 'undo-threshold-restore',
                    },
                }));
            },
            undoRestore() {
                if (!this.prevValues) return;
                this.emptyMin = this.prevValues.emptyMin;
                this.outsideMin = this.prevValues.outsideMin;
                this.lowMax = this.prevValues.lowMax;
                this.mediumMax = this.prevValues.mediumMax;
                this.prevValues = null;
                this.flashHighlight();
            },
            flashHighlight() {
                this.undoHighlight = true;
                setTimeout(() => { this.undoHighlight = false; }, 900);
            },
            get mediumMin() {
                const v = Number(this.lowMax);
                return Number.isFinite(v) ? Math.min(99, Math.max(1, v + 1)) : 41;
            },
            get highMin() {
                const v = Number(this.mediumMax);
                return Number.isFinite(v) ? Math.min(100, Math.max(2, v + 1)) : 81;
            },
            get rangeInvalid() {
                return Number(this.mediumMax) <= Number(this.lowMax);
            }
        }"
        @restore-threshold-defaults.window="restoreDefaults()"
        @undo-threshold-restore.window="undoRestore()"
    >
        {{-- Header & Konteks Halaman --}}
        <div class="flex flex-col gap-3 border-b border-line pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-1.5">
                <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                    Pengaturan Ambang Batas
                </h1>
                <p class="text-sm text-muted max-w-2xl">
                    Atur parameter sistem pakar untuk klasifikasi status sesi perkuliahan dan batas kategori utilisasi ruangan.
                </p>
            </div>

            @if ($lastUpdated)
                <p class="text-xs text-muted text-left sm:text-right max-w-xs">
                    Terakhir diperbarui
                    @if ($lastUpdatedBy)
                        oleh <strong class="font-semibold text-ink">{{ $lastUpdatedBy }}</strong>
                    @endif
                    pada
                    <strong class="font-semibold text-ink tabular-nums">
                        {{ \Carbon\Carbon::parse($lastUpdated)->timezone('Asia/Jakarta')->locale('id')->isoFormat('D MMM YYYY, HH:mm') }} WIB
                    </strong>
                </p>
            @endif
        </div>

        {{-- Pemberitahuan Efek Perubahan --}}
        <div class="border-l-4 border-[#E0C58F] bg-[#E0C58F]/18 px-4 py-3.5 text-xs leading-relaxed text-[#112250]">
            <strong class="font-semibold">Catatan:</strong> Menyimpan ambang batas baru tidak mengubah atau menghapus data historis klasifikasi yang sudah tersimpan. Jalankan ulang klasifikasi di <a href="{{ route('admin.dashboard') }}" class="font-semibold underline hover:text-primary">Dashboard Admin</a> bila ingin menghitung ulang hasil analisis dengan aturan baru.
        </div>

        {{-- State Edited (Perubahan Belum Disimpan) --}}
        <div
            x-show="isEdited && !saving"
            x-transition
            style="display: none;"
            role="status"
            aria-live="polite"
            class="flex items-center gap-2.5 rounded-[8px] border border-warn-text/30 bg-warn-bg px-4 py-3 text-xs font-medium text-warn-text"
        >
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
            </svg>
            <span>Terdapat perubahan nilai yang belum disimpan. Klik <strong>Simpan Perubahan</strong> untuk menerapkan.</span>
        </div>

        {{-- Feedback Sukses & Validasi --}}
        @if (session('status'))
            <x-alert type="success">
                {{ session('status') }}
            </x-alert>
        @endif

        @if ($errors->any())
            <x-alert type="error">
                <div class="space-y-1">
                    <p class="font-semibold">Periksa kembali nilai yang dimasukkan:</p>
                    <ul class="list-disc pl-4 space-y-0.5">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            </x-alert>
        @endif

        {{-- Skeleton kontekstual di dalam area formulir, tanpa menutupi navigasi halaman --}}
        <div class="relative">
            <div
                x-show="initialLoading || saving"
                x-transition:enter="motion-safe:transition-opacity duration-150 ease-out"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="motion-safe:transition-opacity duration-200 ease-in"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                style="display: none;"
                aria-live="polite"
                aria-label="Memuat pengaturan ambang batas"
                class="pointer-events-none absolute inset-0 z-10 rounded-[12px] bg-paper/90 p-1"
            >
                <x-skeleton type="thresholds-form" />
            </div>

        {{-- Form Konfigurasi Terstruktur --}}
        <form
            x-show="!saving"
            method="POST"
            action="{{ route('admin.thresholds.update') }}"
            aria-labelledby="form-thresholds-heading"
            @submit="saving = true"
            class="space-y-6"
        >
            @csrf
            @method('PUT')
            <h2 id="form-thresholds-heading" class="sr-only">Formulir Pengaturan Ambang Batas</h2>

            {{-- Kelompok 1: Ambang Klasifikasi Status Sesi (Menit) --}}
            <fieldset
                class="rounded-[12px] border border-line bg-surface p-5 sm:p-6 space-y-5 transition-all duration-300"
                :class="undoHighlight ? 'ring-2 ring-[#E0C58F] border-[#112250]' : ''"
            >
                <legend class="sr-only">
                    1. Ambang Klasifikasi Status Sesi (Menit)
                </legend>
                <div class="flex items-center gap-3 rounded-[10px] border border-[#D9CBC2] bg-[#F5F0E9] px-4 py-3">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[6px] bg-[#112250] font-display text-sm font-semibold text-white tabular-nums" aria-hidden="true">1</span>
                    <span class="font-display text-base font-semibold text-[#112250]">Ambang Klasifikasi Status Sesi (Menit)</span>
                </div>
                <p class="text-xs text-muted -mt-2">
                    Parameter durasi kelipatan 10 menit yang digunakan sistem pakar saat membandingkan estimasi okupansi dengan jadwal resmi ruangan.
                </p>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    {{-- Input empty_min_occupied_minutes --}}
                    <div class="space-y-1.5">
                        <label for="empty_min_occupied_minutes" class="block text-sm font-medium text-ink">
                            Batas minimum terisi sesi terjadwal
                            <span class="text-error" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib diisi)</span>
                        </label>
                        <div class="relative flex items-center">
                            <input
                                id="empty_min_occupied_minutes"
                                name="empty_min_occupied_minutes"
                                type="number"
                                inputmode="numeric"
                                step="10"
                                min="10"
                                max="120"
                                required
                                x-model.number="emptyMin"
                                aria-invalid="{{ $errors->has('empty_min_occupied_minutes') ? 'true' : 'false' }}"
                                aria-describedby="{{ $errors->has('empty_min_occupied_minutes') ? 'empty_min_occupied_minutes-error empty_min_occupied_minutes-helper' : 'empty_min_occupied_minutes-helper' }}"
                                class="block w-full min-h-[44px] rounded-[8px] border bg-surface px-3.5 py-2.5 pr-16 text-sm text-ink tabular-nums transition duration-150 focus:outline-none focus:ring-2 {{ $errors->has('empty_min_occupied_minutes') ? 'border-error text-error focus:border-error focus:ring-error/20' : 'border-line focus:border-primary focus:ring-primary/20' }}"
                            >
                            <span class="pointer-events-none absolute right-3.5 text-xs font-medium text-muted">menit</span>
                        </div>
                        <p id="empty_min_occupied_minutes-helper" class="text-xs text-muted leading-relaxed">
                            Acuan awal sistem: <strong class="text-ink tabular-nums">{{ $defaults['empty_min_occupied_minutes'] }} menit</strong> (kelipatan <span class="tabular-nums">10</span>, rentang <span class="tabular-nums">10–120</span>; <em>asumsi tim, menunggu validasi manpro</em>). Sesi terjadwal dengan total durasi terisi di bawah angka ini ditandai sebagai <strong class="text-warn-text">Kosong Meski Terjadwal</strong>.
                        </p>
                        @error('empty_min_occupied_minutes')
                            <p id="empty_min_occupied_minutes-error" class="text-xs font-medium text-error flex items-center gap-1" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Input outside_schedule_min_minutes --}}
                    <div class="space-y-1.5">
                        <label for="outside_schedule_min_minutes" class="block text-sm font-medium text-ink">
                            Durasi minimum pemakaian di luar jadwal
                            <span class="text-error" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib diisi)</span>
                        </label>
                        <div class="relative flex items-center">
                            <input
                                id="outside_schedule_min_minutes"
                                name="outside_schedule_min_minutes"
                                type="number"
                                inputmode="numeric"
                                step="10"
                                min="10"
                                max="180"
                                required
                                x-model.number="outsideMin"
                                aria-invalid="{{ $errors->has('outside_schedule_min_minutes') ? 'true' : 'false' }}"
                                aria-describedby="{{ $errors->has('outside_schedule_min_minutes') ? 'outside_schedule_min_minutes-error outside_schedule_min_minutes-helper' : 'outside_schedule_min_minutes-helper' }}"
                                class="block w-full min-h-[44px] rounded-[8px] border bg-surface px-3.5 py-2.5 pr-16 text-sm text-ink tabular-nums transition duration-150 focus:outline-none focus:ring-2 {{ $errors->has('outside_schedule_min_minutes') ? 'border-error text-error focus:border-error focus:ring-error/20' : 'border-line focus:border-primary focus:ring-primary/20' }}"
                            >
                            <span class="pointer-events-none absolute right-3.5 text-xs font-medium text-muted">menit</span>
                        </div>
                        <p id="outside_schedule_min_minutes-helper" class="text-xs text-muted leading-relaxed">
                            Acuan awal sistem: <strong class="text-ink tabular-nums">{{ $defaults['outside_schedule_min_minutes'] }} menit</strong> (kelipatan <span class="tabular-nums">10</span>, rentang <span class="tabular-nums">10–180</span>; <em>asumsi tim, menunggu validasi manpro</em>). Menyaring jeda singkat atau noise pembacaan sesaat agar hanya pemakaian berkelanjutan yang muncul sebagai <strong class="text-bad-text">Dipakai di Luar Jadwal</strong>.
                        </p>
                        @error('outside_schedule_min_minutes')
                            <p id="outside_schedule_min_minutes-error" class="text-xs font-medium text-error flex items-center gap-1" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                </div>
            </fieldset>

            {{-- Kelompok 2: Batas Kategori Utilisasi Ruangan (%) --}}
            <fieldset
                class="rounded-[12px] border border-line bg-surface p-5 sm:p-6 space-y-5 transition-all duration-300"
                :class="undoHighlight ? 'ring-2 ring-[#E0C58F] border-[#112250]' : ''"
            >
                <legend class="sr-only">
                    2. Batas Kategori Utilisasi Ruangan (%)
                </legend>
                <div class="flex items-center gap-3 rounded-[10px] border border-[#D9CBC2] bg-[#F5F0E9] px-4 py-3">
                    <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-[6px] bg-[#112250] font-display text-sm font-semibold text-white tabular-nums" aria-hidden="true">2</span>
                    <span class="font-display text-base font-semibold text-[#112250]">Batas Kategori Utilisasi Ruangan (%)</span>
                </div>
                <p class="text-xs text-muted -mt-2">
                    Menentukan pembagian kategori utilisasi dari rasio total menit terpakai terhadap total menit terjadwal resmi.
                </p>

                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    {{-- Input utilization_low_max --}}
                    <div class="space-y-1.5">
                        <label for="utilization_low_max" class="block text-sm font-medium text-ink">
                            Batas atas kategori Rendah
                            <span class="text-error" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib diisi)</span>
                        </label>
                        <div class="relative flex items-center">
                            <input
                                id="utilization_low_max"
                                name="utilization_low_max"
                                type="number"
                                inputmode="numeric"
                                step="1"
                                min="1"
                                max="98"
                                required
                                x-model.number="lowMax"
                                aria-invalid="{{ $errors->has('utilization_low_max') ? 'true' : 'false' }}"
                                aria-describedby="{{ $errors->has('utilization_low_max') ? 'utilization_low_max-error utilization_low_max-helper' : 'utilization_low_max-helper' }}"
                                class="block w-full min-h-[44px] rounded-[8px] border bg-surface px-3.5 py-2.5 pr-12 text-sm text-ink tabular-nums transition duration-150 focus:outline-none focus:ring-2 {{ $errors->has('utilization_low_max') ? 'border-error text-error focus:border-error focus:ring-error/20' : 'border-line focus:border-primary focus:ring-primary/20' }}"
                            >
                            <span class="pointer-events-none absolute right-3.5 text-xs font-medium text-muted">%</span>
                        </div>
                        <p id="utilization_low_max-helper" class="text-xs text-muted">
                            Acuan awal: <strong class="text-ink tabular-nums">{{ $defaults['utilization_low_max'] }}%</strong> (rentang <span class="tabular-nums">1–98%</span>). Kategori Rendah berlaku untuk <span class="tabular-nums">0%</span> sampai angka ini.
                        </p>
                        @error('utilization_low_max')
                            <p id="utilization_low_max-error" class="text-xs font-medium text-error flex items-center gap-1" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>

                    {{-- Input utilization_medium_max --}}
                    <div class="space-y-1.5">
                        <label for="utilization_medium_max" class="block text-sm font-medium text-ink">
                            Batas atas kategori Sedang
                            <span class="text-error" aria-hidden="true">*</span>
                            <span class="sr-only">(wajib diisi)</span>
                        </label>
                        <div class="relative flex items-center">
                            <input
                                id="utilization_medium_max"
                                name="utilization_medium_max"
                                type="number"
                                inputmode="numeric"
                                step="1"
                                min="2"
                                max="99"
                                required
                                x-model.number="mediumMax"
                                aria-invalid="{{ $errors->has('utilization_medium_max') ? 'true' : 'false' }}"
                                aria-describedby="{{ $errors->has('utilization_medium_max') ? 'utilization_medium_max-error utilization_medium_max-helper' : 'utilization_medium_max-helper' }}"
                                class="block w-full min-h-[44px] rounded-[8px] border bg-surface px-3.5 py-2.5 pr-12 text-sm text-ink tabular-nums transition duration-150 focus:outline-none focus:ring-2 {{ $errors->has('utilization_medium_max') ? 'border-error text-error focus:border-error focus:ring-error/20' : 'border-line focus:border-primary focus:ring-primary/20' }}"
                            >
                            <span class="pointer-events-none absolute right-3.5 text-xs font-medium text-muted">%</span>
                        </div>
                        <p id="utilization_medium_max-helper" class="text-xs text-muted">
                            Acuan awal: <strong class="text-ink tabular-nums">{{ $defaults['utilization_medium_max'] }}%</strong> (harus lebih besar dari batas Rendah, maksimal <span class="tabular-nums">99%</span>).
                        </p>
                        @error('utilization_medium_max')
                            <p id="utilization_medium_max-error" class="text-xs font-medium text-error flex items-center gap-1" role="alert">
                                {{ $message }}
                            </p>
                        @enderror
                    </div>
                </div>

                {{-- Pratinjau Rentang Dinamis --}}
                <div class="rounded-[8px] border border-line bg-paper/70 p-4 space-y-3" aria-live="polite">
                    <p class="text-xs font-semibold text-ink">
                        Pratinjau Rentang Kategori Utilisasi
                    </p>

                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="flex items-center justify-between rounded-[8px] border border-line bg-surface px-3 py-2.5">
                            <x-utilization-badge kategori="rendah" />
                            <span class="text-xs font-semibold text-ink tabular-nums">
                                0% &ndash; <span x-text="lowMax">{{ $lowMaxValue }}</span>%
                            </span>
                        </div>

                        <div class="flex items-center justify-between rounded-[8px] border border-line bg-surface px-3 py-2.5">
                            <x-utilization-badge kategori="sedang" />
                            <span class="text-xs font-semibold text-ink tabular-nums">
                                <span x-text="mediumMin">{{ $lowMaxValue + 1 }}</span>% &ndash; <span x-text="mediumMax">{{ $mediumMaxValue }}</span>%
                            </span>
                        </div>

                        <div class="flex items-center justify-between rounded-[8px] border border-line bg-surface px-3 py-2.5">
                            <x-utilization-badge kategori="tinggi" />
                            <span class="text-xs font-semibold text-ink tabular-nums">
                                <span x-text="highMin">{{ $mediumMaxValue + 1 }}</span>% &ndash; 100%
                            </span>
                        </div>
                    </div>

                    <p
                        x-show="rangeInvalid"
                        style="display: none;"
                        class="text-xs font-medium text-error"
                        role="status"
                    >
                        Batas atas kategori Sedang harus lebih besar dari batas atas kategori Rendah sebelum disimpan.
                    </p>
                </div>
            </fieldset>

            {{-- Tombol Aksi --}}
            <div class="flex flex-col-reverse gap-3 sm:flex-row sm:items-center sm:justify-between pt-2">
                <x-button
                    type="button"
                    variant="secondary"
                    size="md"
                    onclick="document.getElementById('confirm-restore-defaults').showModal()"
                >
                    Kembalikan Nilai Acuan Awal
                </x-button>

                <x-button
                    type="submit"
                    variant="primary"
                    size="md"
                    ::disabled="saving || rangeInvalid"
                >
                    <span x-show="!saving">Simpan Perubahan</span>
                    <span x-show="saving" style="display: none;" class="inline-flex items-center gap-2">
                        <svg class="h-4 w-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                        </svg>
                        <span>Menyimpan perubahan...</span>
                    </span>
                </x-button>
            </div>
        </form>
        </div>

        {{-- Dialog Konfirmasi Native <dialog> --}}
        <x-confirm-dialog
            id="confirm-restore-defaults"
            title="Kembalikan Nilai Acuan Awal?"
            message="Kolom form akan diisi ulang ke nilai acuan sistem (20 menit, 30 menit, 40%, dan 80%). Perubahan baru berlaku setelah Anda menekan Simpan Perubahan."
            type="normal"
            confirmLabel="Ya, Kembalikan Nilai"
            cancelLabel="Batal"
            onConfirm="window.dispatchEvent(new CustomEvent('restore-threshold-defaults'))"
        />

        {{-- Dialog Konfirmasi Tinggalkan Halaman Saat Ada Perubahan Belum Disimpan --}}
        <dialog
            id="confirm-leave-thresholds"
            aria-labelledby="confirm-leave-thresholds-title"
            aria-describedby="confirm-leave-thresholds-desc"
            class="w-full max-w-md p-0 rounded-[12px] border border-line bg-surface text-ink shadow-[var(--shadow-modal)] focus:outline-none"
        >
            <div class="h-0.5 w-full bg-[#E0C58F]" aria-hidden="true"></div>
            <div class="p-6 space-y-4">
                <div class="space-y-1.5">
                    <h3 id="confirm-leave-thresholds-title" class="font-display text-lg font-semibold text-ink">
                        Perubahan Belum Disimpan
                    </h3>
                    <p id="confirm-leave-thresholds-desc" class="text-sm text-muted">
                        Yakin ingin meninggalkan halaman ini tanpa menyimpan? Perubahan nilai ambang batas yang belum disimpan akan hilang.
                    </p>
                </div>

                <div class="flex items-center justify-end gap-3 pt-4 border-t border-line">
                    <x-button
                        type="button"
                        variant="primary"
                        size="md"
                        autofocus
                        onclick="document.getElementById('confirm-leave-thresholds').close()"
                    >
                        Tetap di Halaman
                    </x-button>
                    <x-button
                        type="button"
                        variant="secondary"
                        size="md"
                        @click="document.getElementById('confirm-leave-thresholds').close(); if (pendingHref) window.location.href = pendingHref;"
                    >
                        Tinggalkan Halaman
                    </x-button>
                </div>
            </div>
        </dialog>
    </div>
@endsection
