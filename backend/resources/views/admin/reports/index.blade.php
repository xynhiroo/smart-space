@extends('layouts.admin', ['title' => 'Laporan'])

@section('content')
    @php
        $reportConfig = [
            'previewUrl' => route('admin.reports.preview'),
            'downloadUrl' => route('admin.reports.download'),
            'presetRanges' => $presetRanges,
            'rooms' => $ruang->map(fn ($r) => ['id' => $r->id, 'nama_ruangan' => $r->nama_ruangan])->values()->all(),
            'totalRooms' => $totalRuang,
            'initialPeriode' => $initialPeriode,
            'initialStart' => $initialStart,
            'initialEnd' => $initialEnd,
            'initialRoomIds' => $initialRoomIds,
            'initialIsi' => $initialIsi,
        ];
    @endphp

    <div class="space-y-6" x-data="reportPage(@js($reportConfig))">
        {{-- Header Halaman --}}
        <div class="flex flex-col gap-2 border-b border-line pb-5 sm:flex-row sm:items-end sm:justify-between">
            <div class="space-y-1.5">
                <h1 class="font-display text-2xl font-semibold tracking-tight text-[#112250] sm:text-3xl">
                    Laporan pemanfaatan ruang
                </h1>
                <p class="text-sm text-muted">
                    Unduh ringkasan untuk rapat atau arsip.
                </p>
            </div>
            <p class="text-xs font-medium text-muted">
                Politeknik Negeri Batam &middot; Data simulasi
            </p>
        </div>

        @if ($errors->any())
            <x-alert type="error">
                <ul class="space-y-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </x-alert>
        @endif

        {{-- Tata Letak 2 Kolom Hi-Fi Figma --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-start">
            {{-- Panel Kiri: Atur laporan --}}
            <aside class="lg:col-span-5 xl:col-span-4 rounded-[12px] border border-[#D9CBC2] bg-white p-5 space-y-5">
                <div class="flex items-center justify-between gap-2 border-b border-[#D9CBC2]/70 pb-3">
                    <h2 class="font-display text-base font-semibold text-[#112250]">Atur laporan</h2>
                    <span class="inline-flex items-center rounded-[4px] border border-[#E0C58F] bg-[#E0C58F]/35 px-2 py-0.5 text-[11px] font-semibold text-[#112250]">
                        Data simulasi
                    </span>
                </div>

                <form method="GET" action="{{ route('admin.reports.download') }}" @submit.prevent="unduh('pdf')" class="space-y-5">
                    {{-- Periode: Segmented Control 4 Opsi --}}
                    <div class="space-y-2">
                        <span class="block text-sm font-medium text-[#112250]">Periode</span>
                        <div class="grid grid-cols-2 gap-1 rounded-[8px] border border-[#D9CBC2] bg-[#F5F0E9] p-1 sm:grid-cols-4" role="tablist" aria-label="Pilih periode laporan">
                            @foreach ([
                                'hari_ini' => 'Hari ini',
                                '7_hari' => 'Minggu ini',
                                'semester' => 'Semester',
                                'kustom' => 'Kustom',
                            ] as $kode => $label)
                                <button
                                    type="button"
                                    role="tab"
                                    :aria-selected="periode === '{{ $kode }}'"
                                    @click="pilihPeriode('{{ $kode }}')"
                                    class="min-h-[44px] rounded-[6px] px-2 text-xs font-medium transition-colors focus:outline-none focus:ring-2 focus:ring-[#3C507D]/30"
                                    :class="periode === '{{ $kode }}' ? 'bg-[#112250] text-white shadow-xs' : 'text-[#112250] hover:bg-white/70'"
                                >
                                    {{ $label }}
                                </button>
                            @endforeach
                        </div>
                        <p x-show="periode !== 'kustom'" class="text-xs text-muted tabular-nums">
                            Rentang aktif: <strong class="font-semibold text-[#112250]" x-text="rangeSummary"></strong>
                        </p>
                        <p class="text-[11px] text-muted">Rentang maksimal satu semester.</p>
                    </div>

                    {{-- Panel Rentang Kustom & Kalender Inline (hanya terbuka saat mode Kustom aktif) --}}
                    <div
                        x-show="periode === 'kustom'"
                        x-cloak
                        x-transition:enter="motion-safe:transition motion-safe:duration-200 motion-safe:ease-out"
                        x-transition:enter-start="opacity-0 -translate-y-1"
                        x-transition:enter-end="opacity-100 translate-y-0"
                        x-transition:leave="motion-safe:transition motion-safe:duration-150 motion-safe:ease-in"
                        x-transition:leave-start="opacity-100 translate-y-0"
                        x-transition:leave-end="opacity-0 -translate-y-1"
                        class="space-y-4"
                    >
                        {{-- Input Tanggal Mulai & Selesai (Teks DD/MM/YYYY tanpa date picker bawaan browser) --}}
                        <div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
                            <div class="space-y-1">
                                <label for="tanggal_mulai" class="block text-xs font-medium text-[#112250]">Tanggal mulai</label>
                                <input
                                    id="tanggal_mulai"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="10"
                                    placeholder="HH/BB/TTTT"
                                    autocomplete="off"
                                    x-model="tanggalMulaiDisplay"
                                    @change="commitDateInput('start')"
                                    @blur="commitDateInput('start')"
                                    @keydown.enter.prevent="commitDateInput('start')"
                                    :aria-invalid="Boolean(tanggalMulaiError || dateRangeInvalid)"
                                    :aria-describedby="tanggalMulaiError ? 'tanggal_mulai_error' : (dateRangeInvalid ? 'report_validation_error' : null)"
                                    class="block min-h-[44px] w-full rounded-[8px] border bg-white px-2.5 py-2 text-xs text-[#112250] tabular-nums focus:outline-none focus:ring-2"
                                    :class="tanggalMulaiError || dateRangeInvalid ? 'border-[#B3261E] focus:border-[#B3261E] focus:ring-[#B3261E]/20' : 'border-[#D9CBC2] focus:border-[#3C507D] focus:ring-[#3C507D]/20'"
                                >
                                <input type="hidden" name="tanggal_mulai" :value="tanggalMulai">
                                <p id="tanggal_mulai_error" x-show="tanggalMulaiError" style="display: none;" class="text-[11px] font-medium text-[#B3261E]" x-text="tanggalMulaiError"></p>
                            </div>
                            <div class="space-y-1">
                                <label for="tanggal_selesai" class="block text-xs font-medium text-[#112250]">Tanggal selesai</label>
                                <input
                                    id="tanggal_selesai"
                                    type="text"
                                    inputmode="numeric"
                                    maxlength="10"
                                    placeholder="HH/BB/TTTT"
                                    autocomplete="off"
                                    x-model="tanggalSelesaiDisplay"
                                    @change="commitDateInput('end')"
                                    @blur="commitDateInput('end')"
                                    @keydown.enter.prevent="commitDateInput('end')"
                                    :aria-invalid="Boolean(tanggalSelesaiError || dateRangeInvalid)"
                                    :aria-describedby="tanggalSelesaiError ? 'tanggal_selesai_error' : (dateRangeInvalid ? 'report_validation_error' : null)"
                                    class="block min-h-[44px] w-full rounded-[8px] border bg-white px-2.5 py-2 text-xs text-[#112250] tabular-nums focus:outline-none focus:ring-2"
                                    :class="tanggalSelesaiError || dateRangeInvalid ? 'border-[#B3261E] focus:border-[#B3261E] focus:ring-[#B3261E]/20' : 'border-[#D9CBC2] focus:border-[#3C507D] focus:ring-[#3C507D]/20'"
                                >
                                <input type="hidden" name="tanggal_selesai" :value="tanggalSelesai">
                                <p id="tanggal_selesai_error" x-show="tanggalSelesaiError" style="display: none;" class="text-[11px] font-medium text-[#B3261E]" x-text="tanggalSelesaiError"></p>
                            </div>
                        </div>

                        {{-- Kalender Rentang Tanggal Inline (Murni Alpine.js) --}}
                        <div class="rounded-[8px] border border-[#D9CBC2] bg-white p-3 space-y-2.5">
                            <div class="flex items-center justify-between gap-2">
                                <button
                                    type="button"
                                    @click="prevMonth()"
                                    aria-label="Bulan sebelumnya"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#D9CBC2] text-[#112250] hover:bg-[#F5F0E9] focus:outline-none focus:ring-2 focus:ring-[#3C507D]/25"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
                                    </svg>
                                </button>
                                <span class="font-display text-sm font-semibold text-[#112250] tabular-nums" x-text="monthYearLabel"></span>
                                <button
                                    type="button"
                                    @click="nextMonth()"
                                    aria-label="Bulan berikutnya"
                                    class="inline-flex h-9 w-9 items-center justify-center rounded-[6px] border border-[#D9CBC2] text-[#112250] hover:bg-[#F5F0E9] focus:outline-none focus:ring-2 focus:ring-[#3C507D]/25"
                                >
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"/>
                                    </svg>
                                </button>
                            </div>

                            <div class="grid grid-cols-7 text-center text-[11px] font-medium text-muted">
                                <span>Sen</span>
                                <span>Sel</span>
                                <span>Rab</span>
                                <span>Kam</span>
                                <span>Jum</span>
                                <span>Sab</span>
                                <span>Min</span>
                            </div>

                            <div class="grid grid-cols-7 gap-y-1 text-center text-xs tabular-nums" role="grid" aria-label="Kalender rentang tanggal">
                                <template x-for="cell in calendarDays" :key="cell.iso">
                                    <button
                                        type="button"
                                        @click="selectDay(cell.iso)"
                                        :aria-label="cell.iso"
                                        :aria-pressed="cell.isStart || cell.isEnd || cell.inRange"
                                        class="flex h-8 w-full items-center justify-center transition-colors focus:outline-none focus:ring-2 focus:ring-[#3C507D]/30"
                                        :class="[
                                            cell.isStart && cell.isEnd ? 'rounded-[6px] bg-[#112250] font-semibold text-white' : '',
                                            cell.isStart && !cell.isEnd ? 'rounded-l-[6px] bg-[#112250] font-semibold text-white' : '',
                                            cell.isEnd && !cell.isStart ? 'rounded-r-[6px] bg-[#112250] font-semibold text-white' : '',
                                            cell.inRange ? 'bg-[#3C507D] text-white' : '',
                                            !cell.isStart && !cell.isEnd && !cell.inRange && cell.inMonth ? 'rounded-[6px] text-[#112250] hover:bg-[#F5F0E9]' : '',
                                            !cell.isStart && !cell.isEnd && !cell.inRange && !cell.inMonth ? 'rounded-[6px] text-muted/55 hover:bg-[#F5F0E9]' : '',
                                            cell.isToday && !cell.isStart && !cell.isEnd && !cell.inRange ? 'font-semibold ring-1 ring-inset ring-[#3C507D]' : '',
                                        ]"
                                        x-text="cell.day"
                                    ></button>
                                </template>
                            </div>

                            <div class="flex items-center justify-between gap-2 border-t border-[#D9CBC2]/70 pt-2.5 text-xs">
                                <span class="text-muted">Rentang:</span>
                                <strong class="font-semibold text-[#112250] tabular-nums text-right" x-text="rangeSummary"></strong>
                            </div>

                            <button
                                type="button"
                                @click="terapkanPeriode()"
                                :disabled="loadingPreview"
                                class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-[8px] bg-[#112250] px-4 py-2 text-xs font-semibold text-white transition-colors hover:bg-[#3C507D] focus:outline-none focus:ring-2 focus:ring-[#112250]/30 disabled:cursor-not-allowed disabled:opacity-60"
                            >
                                <span x-show="!loadingPreview">Terapkan periode</span>
                                <span x-show="loadingPreview" style="display: none;">Memperbarui pratinjau...</span>
                            </button>
                        </div>
                    </div>

                    {{-- Filter Ruangan Multi-pilih --}}
                    <div class="space-y-1.5" @click.outside="roomDropdownOpen = false">
                        <span class="block text-sm font-medium text-[#112250]">Ruangan</span>
                        <div class="relative">
                            <button
                                type="button"
                                @click="roomDropdownOpen = !roomDropdownOpen"
                                :aria-expanded="roomDropdownOpen"
                                class="flex min-h-[44px] w-full items-center justify-between gap-2 rounded-[8px] border border-[#D9CBC2] bg-white px-3.5 py-2 text-left text-sm text-[#112250] focus:border-[#3C507D] focus:outline-none focus:ring-2 focus:ring-[#3C507D]/20"
                            >
                                <span class="truncate" x-text="roomSummaryLabel"></span>
                                <svg class="h-4 w-4 shrink-0 text-muted transition-transform" :class="roomDropdownOpen ? 'rotate-180' : ''" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            <div
                                x-show="roomDropdownOpen"
                                style="display: none;"
                                class="absolute left-0 right-0 z-20 mt-1 max-h-56 overflow-y-auto rounded-[8px] border border-[#D9CBC2] bg-white p-2 shadow-md space-y-1"
                            >
                                <label class="flex min-h-[38px] cursor-pointer items-center gap-2.5 rounded-[6px] px-2.5 py-1.5 text-xs font-semibold text-[#112250] hover:bg-[#F5F0E9]">
                                    <input
                                        type="checkbox"
                                        class="h-4 w-4 rounded border-[#D9CBC2] text-[#112250] focus:ring-[#3C507D]"
                                        :checked="allRoomsSelected"
                                        @change="allRoomsSelected = $event.target.checked; if (allRoomsSelected) { selectedRoomIds = []; muatPratinjau(); }"
                                    >
                                    <span>Semua {{ $totalRuang }} ruangan</span>
                                </label>
                                <div class="border-t border-[#D9CBC2]/70 pt-1 space-y-0.5">
                                    @foreach ($ruang as $item)
                                        <label class="flex min-h-[36px] cursor-pointer items-center gap-2.5 rounded-[6px] px-2.5 py-1 text-xs text-[#112250] hover:bg-[#F5F0E9]">
                                            <input
                                                type="checkbox"
                                                name="room_ids[]"
                                                value="{{ $item->id }}"
                                                class="h-4 w-4 rounded border-[#D9CBC2] text-[#112250] focus:ring-[#3C507D]"
                                                :checked="allRoomsSelected || selectedRoomIds.includes('{{ $item->id }}')"
                                                @change="toggleRoom('{{ $item->id }}')"
                                            >
                                            <span>{{ $item->nama_ruangan }}</span>
                                        </label>
                                    @endforeach
                                </div>
                            </div>
                        </div>
                        <p class="text-[11px] text-muted">Pilih satu atau beberapa ruangan.</p>
                    </div>

                    {{-- Checklist Isi Laporan --}}
                    <fieldset class="space-y-2">
                        <legend class="text-sm font-medium text-[#112250]">Isi laporan</legend>
                        <div class="space-y-1.5 rounded-[8px] border border-[#D9CBC2] bg-[#F5F0E9]/35 p-3">
                            @foreach ([
                                'ringkasan_utilisasi' => 'Ringkasan utilisasi',
                                'status_per_ruang' => 'Status per ruang',
                                'pemakaian_luar_jadwal' => 'Pemakaian di luar jadwal',
                                'insight' => 'Insight',
                            ] as $key => $label)
                                <label class="flex min-h-[36px] cursor-pointer items-center gap-2.5 text-xs font-medium text-[#112250]">
                                    <input
                                        type="checkbox"
                                        name="isi[]"
                                        value="{{ $key }}"
                                        x-model="isi"
                                        @change="onIsiChange()"
                                        class="h-4 w-4 rounded border-[#D9CBC2] text-[#112250] focus:ring-[#3C507D]"
                                    >
                                    <span>{{ $label }}</span>
                                </label>
                            @endforeach
                        </div>
                    </fieldset>

                    {{-- Validasi & Status Inline --}}
                    <div aria-live="polite" class="space-y-2">
                        <p id="report_validation_error" x-show="validationError" style="display: none;" role="alert" class="rounded-[8px] border border-[#B3261E]/30 bg-[#F9E1DF] px-3 py-2 text-xs font-medium text-[#B3261E]" x-text="validationError"></p>
                        <p x-show="statusMessage" style="display: none;" class="rounded-[8px] border border-[#1E5C42]/25 bg-[#E3F1EA] px-3 py-2 text-xs font-medium text-[#1E5C42]" x-text="statusMessage"></p>
                    </div>

                    {{-- Tombol Unduh --}}
                    <div class="space-y-2.5 border-t border-[#D9CBC2]/70 pt-4">
                        <button
                            type="button"
                            @click="unduh('pdf')"
                            :disabled="Boolean(downloadingFormat)"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-[8px] bg-[#112250] px-4 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-[#3C507D] focus:outline-none focus:ring-2 focus:ring-[#112250]/30 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg x-show="downloadingFormat === 'pdf'" style="display: none;" class="h-4 w-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="downloadingFormat === 'pdf' ? 'Menyiapkan PDF...' : 'Unduh PDF'">Unduh PDF</span>
                        </button>

                        <button
                            type="button"
                            @click="unduh('xlsx')"
                            :disabled="Boolean(downloadingFormat)"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-[8px] border border-[#D9CBC2] bg-white px-4 py-2.5 text-sm font-semibold text-[#112250] transition-colors hover:bg-[#F5F0E9] focus:outline-none focus:ring-2 focus:ring-[#3C507D]/25 disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            <svg x-show="downloadingFormat === 'xlsx'" style="display: none;" class="h-4 w-4 animate-spin shrink-0" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path>
                            </svg>
                            <span x-text="downloadingFormat === 'xlsx' ? 'Menyiapkan Excel...' : 'Unduh Excel'">Unduh Excel</span>
                        </button>

                        <p class="text-center text-[11px] text-muted">
                            Laporan mengikuti periode, ruangan, dan isi yang dipilih.
                        </p>
                    </div>
                </form>
            </aside>

            {{-- Panel Kanan: Pratinjau laporan --}}
            <section class="lg:col-span-7 xl:col-span-8 space-y-3" aria-labelledby="preview-panel-heading">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <h2 id="preview-panel-heading" class="font-display text-sm font-semibold text-[#112250]">
                        Pratinjau laporan
                    </h2>
                    <span class="text-xs font-medium text-muted">A4 &middot; Pratinjau</span>
                </div>

                <p x-show="previewError" style="display: none;" role="alert" class="rounded-[8px] border border-[#B3261E]/30 bg-[#F9E1DF] px-4 py-3 text-xs font-medium text-[#8C1D18]" x-text="previewError"></p>

                <div class="relative">
                    {{-- Skeleton saat memuat ulang pratinjau --}}
                    <div
                        x-show="loadingPreview"
                        style="display: none;"
                        aria-live="polite"
                        aria-label="Memuat pratinjau laporan"
                        class="absolute inset-0 z-10 rounded-[12px] bg-[#F5F0E9]/85 p-4"
                    >
                        <div class="rounded-[12px] border border-[#D9CBC2] bg-white p-6 space-y-5">
                            <div class="flex justify-between gap-4 border-b border-[#D9CBC2] pb-4">
                                <div class="space-y-2 w-2/3">
                                    <div class="h-3 w-32 rounded-[4px] skeleton-shimmer"></div>
                                    <div class="h-6 w-56 rounded-[4px] skeleton-shimmer"></div>
                                    <div class="h-3.5 w-44 rounded-[4px] skeleton-shimmer"></div>
                                </div>
                                <div class="h-6 w-24 rounded-[4px] skeleton-shimmer"></div>
                            </div>
                            <div class="grid grid-cols-2 gap-3 sm:grid-cols-4">
                                @for ($i = 0; $i < 4; $i++)
                                    <div class="h-16 rounded-[8px] skeleton-shimmer"></div>
                                @endfor
                            </div>
                            <div class="space-y-2">
                                @for ($i = 0; $i < 4; $i++)
                                    <div class="h-8 rounded-[4px] skeleton-shimmer"></div>
                                @endfor
                            </div>
                        </div>
                    </div>

                    <div x-ref="previewContainer" :class="loadingPreview ? 'opacity-40 pointer-events-none' : ''">
                        @if ($previewError)
                            <div class="rounded-[12px] border border-[#B3261E]/30 bg-[#F9E1DF] px-5 py-4 text-sm text-[#8C1D18]">
                                {{ $previewError }}
                            </div>
                        @elseif ($laporan)
                            @include('admin.reports._preview', ['laporan' => $laporan])
                        @endif
                    </div>
                </div>
            </section>
        </div>
    </div>
@endsection
