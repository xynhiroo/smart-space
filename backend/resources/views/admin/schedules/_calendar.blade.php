@php
    $daysToShow = $visibleDays ?? \App\Models\Schedule::HARI;
    $dayCount = max(1, count($daysToShow));
    $startMinute = 7 * 60; // 07.00 WIB
    $endMinute = 23 * 60;  // 23.00 WIB
    $totalHeightPx = $endMinute - $startMinute; // 960px (1px per menit, 60px per jam)
    $breakTopPx = (17 * 60) - $startMinute;     // 600px
    $breakHeightPx = 10;                        // 17.00-17.10 WIB

    $byDay = [];
    foreach ($daysToShow as $d) {
        $byDay[$d] = [];
    }
    foreach ($schedules as $s) {
        $normal = \App\Models\Schedule::normalisasiHari($s->hari) ?? $s->hari;
        if (array_key_exists($normal, $byDay)) {
            $byDay[$normal][] = $s;
        }
    }

    $hours = range(7, 23);
@endphp

<div class="overflow-hidden rounded-panel border border-line bg-surface shadow-xs">
    {{-- Header Kalender: Nama Ruangan & Rentang Waktu --}}
    <div class="flex flex-col gap-2 border-b border-line bg-surface px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="min-w-0">
            <h2 class="font-display text-lg font-semibold text-ink tracking-tight">
                {{ $selectedRoom?->nama_ruangan ?? 'Belum ada ruangan' }}
            </h2>
            @if ($selectedRoom)
                <p class="text-xs text-muted mt-0.5 tabular-nums">
                    {{ $selectedRoom->lokasi ?: 'Lokasi belum diisi' }}
                    &middot;
                    {{ $selectedRoom->kapasitas ? $selectedRoom->kapasitas . ' kursi' : 'Kapasitas belum diisi' }}
                </p>
            @endif
        </div>
        <p class="text-xs font-medium text-muted tabular-nums whitespace-nowrap">
            {{ count($daysToShow) === 1 ? $daysToShow[0] : "Senin–Jum'at" }} &middot; 07.00–23.00 WIB
        </p>
    </div>

    @if (! $selectedRoom)
        <div class="px-5 py-12 text-center">
            <p class="text-sm font-medium text-ink">Belum ada ruangan tersedia.</p>
            <p class="text-xs text-muted mt-1">Tambahkan data ruangan terlebih dahulu untuk menampilkan kalender jadwal mingguan.</p>
        </div>
    @else
        {{-- Petunjuk geser horizontal di mobile --}}
        @if ($dayCount > 1)
            <div class="flex items-center gap-1.5 border-b border-line bg-paper/60 px-4 py-2 text-[11px] font-medium text-muted md:hidden">
                <svg class="h-3.5 w-3.5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M7.5 21L3 16.5m0 0L7.5 12M3 16.5h13.5m0-13.5L21 7.5m0 0L16.5 12M21 7.5H7.5" />
                </svg>
                <span>Geser ke samping untuk melihat seluruh hari</span>
            </div>
        @endif

        {{-- Empty state bila filter pencarian tidak menemukan jadwal di ruangan ini --}}
        @if ($schedules->isEmpty())
            <div class="border-b border-line bg-paper/40 px-5 py-4 text-center text-sm text-ink">
                <span class="font-medium">Tidak ada jadwal yang cocok</span>
                <span class="text-muted"> untuk {{ $selectedRoom->nama_ruangan }}{{ ($hariFilter ?? '') !== '' ? ' pada hari '.$hariFilter : '' }}{{ ($cari ?? '') !== '' ? ' dengan kata kunci "'.$cari.'"' : '' }}.</span>
            </div>
        @endif

        {{-- Area Grid Kalender Mingguan --}}
        <div class="overflow-x-auto" role="region" aria-label="Kalender jadwal mingguan {{ $selectedRoom->nama_ruangan }}">
            <div
                class="relative"
                style="min-width: {{ $dayCount === 1 ? '100%' : (68 + ($dayCount * 155)).'px' }};"
            >
                {{-- Header Kolom Hari --}}
                <div
                    class="grid border-b border-line bg-paper sticky top-0 z-10"
                    style="grid-template-columns: 68px repeat({{ $dayCount }}, minmax(145px, 1fr));"
                >
                    <div class="sticky left-0 z-20 flex items-center justify-center border-r border-line bg-paper px-2 py-3 text-[11px] font-semibold uppercase tracking-wider text-muted">
                        WIB
                    </div>
                    @foreach ($daysToShow as $dayName)
                        <div class="border-r border-line last:border-r-0 px-3 py-3 text-center text-xs font-semibold uppercase tracking-wider text-ink">
                            {{ $dayName }}
                            <span class="ml-1 inline-flex items-center rounded-[4px] bg-surface border border-line px-1.5 py-0.5 text-[10px] font-medium text-muted tabular-nums">
                                {{ count($byDay[$dayName]) }}
                            </span>
                        </div>
                    @endforeach
                </div>

                {{-- Body Timeline Proporsional (1px = 1 menit, 07.00 - 23.00 WIB) --}}
                <div
                    class="relative grid"
                    style="grid-template-columns: 68px repeat({{ $dayCount }}, minmax(145px, 1fr)); height: {{ $totalHeightPx + 16 }}px;"
                >
                    {{-- Sumbu Jam Kiri (Sticky) --}}
                    <div class="sticky left-0 z-20 relative border-r border-line bg-surface select-none">
                        @foreach ($hours as $h)
                            @php $topPx = ($h - 7) * 60; @endphp
                            <div
                                class="absolute right-2 text-[11px] font-medium text-muted tabular-nums leading-none"
                                style="top: {{ $topPx }}px; transform: translateY({{ $h === 7 ? '4px' : ($h === 23 ? '-10px' : '-50%') }});"
                            >
                                {{ sprintf('%02d.00', $h) }}
                            </div>
                        @endforeach
                    </div>

                    {{-- Kolom Hari --}}
                    @foreach ($daysToShow as $dayName)
                        <div class="relative border-r border-line last:border-r-0 bg-surface">
                            {{-- Garis horizontal setiap 60 menit --}}
                            @foreach ($hours as $h)
                                @php $topPx = ($h - 7) * 60; @endphp
                                <div
                                    class="pointer-events-none absolute inset-x-0 border-t border-line/60"
                                    style="top: {{ $topPx }}px;"
                                    aria-hidden="true"
                                ></div>
                            @endforeach

                            {{-- Pita arsir diagonal jeda 17.00–17.10 WIB --}}
                            <div
                                class="pointer-events-none absolute inset-x-0 z-[5] bg-jeda-hatch border-y border-line"
                                style="top: {{ $breakTopPx }}px; height: {{ $breakHeightPx }}px;"
                                title="Jeda 17.00–17.10 WIB"
                                aria-hidden="true"
                            ></div>

                            {{-- Blok Jadwal Mata Kuliah --}}
                            @foreach ($byDay[$dayName] as $item)
                                @php
                                    [$hM, $mM] = array_map('intval', explode(':', substr($item->jam_mulai, 0, 5)));
                                    [$hS, $mS] = array_map('intval', explode(':', substr($item->jam_selesai, 0, 5)));
                                    $itemStartMin = ($hM * 60) + $mM;
                                    $itemEndMin = ($hS * 60) + $mS;

                                    $clampedStart = max($startMinute, min($endMinute, $itemStartMin));
                                    $clampedEnd = max($clampedStart + 10, min($endMinute, $itemEndMin));

                                    $blockTop = $clampedStart - $startMinute;
                                    $blockHeight = max(28, $clampedEnd - $clampedStart);
                                    $durationMin = max(0, $itemEndMin - $itemStartMin);
                                    $isShort = $durationMin <= 60;
                                    $isTiny = $durationMin <= 40;

                                    $jamLabel = sprintf('%02d.%02d–%02d.%02d', $hM, $mM, $hS, $mS);
                                    $sumberBadgeLabel = match ($item->sumber) {
                                        \App\Models\Schedule::SUMBER_OVERRIDE => 'Dikoreksi',
                                        'impor_xlsx' => 'Impor XLSX',
                                        default => 'Seed',
                                    };
                                @endphp
                                <button
                                    type="button"
                                    @click="openDetailById({{ $item->id }})"
                                    aria-label="Lihat detail jadwal {{ $item->mata_kuliah }}, {{ $item->hari }} {{ $jamLabel }} WIB"
                                    style="top: {{ $blockTop + 1 }}px; height: {{ max(26, $blockHeight - 2) }}px;"
                                    class="absolute inset-x-1.5 z-10 flex flex-col justify-start overflow-hidden rounded-[8px] border border-[#3C507D] bg-white text-left shadow-xs transition-colors hover:border-[#112250] hover:bg-[#F5F0E9]/80 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] focus-visible:ring-offset-1 {{ $isShort ? 'px-2 py-1' : 'px-2.5 py-2' }}"
                                >
                                    <span class="block text-xs font-semibold leading-tight text-[#112250] {{ $isShort ? 'line-clamp-1' : 'line-clamp-2' }}">
                                        {{ $item->mata_kuliah }}
                                    </span>

                                    @if (! $isTiny)
                                        <span class="mt-0.5 block text-[11px] leading-tight text-muted tabular-nums line-clamp-1">
                                            Kelas {{ $item->kelas ?: '-' }} &middot; {{ $jamLabel }}
                                        </span>
                                    @endif

                                    @if (! $isShort)
                                        <span class="mt-auto pt-1 inline-flex w-fit items-center rounded-[4px] border px-1.5 py-0.5 text-[10px] font-medium leading-none {{ $item->isOverride() ? 'border-warn-text/30 bg-warn-bg text-warn-text' : 'border-line bg-paper text-ink/80' }}">
                                            {{ $sumberBadgeLabel }}
                                        </span>
                                    @endif
                                </button>
                            @endforeach
                        </div>
                    @endforeach
                </div>
            </div>
        </div>

        {{-- Catatan Kaki Kalender --}}
        <footer class="flex flex-col gap-2 border-t border-line bg-paper/60 px-5 py-3 text-xs text-muted sm:flex-row sm:items-center sm:justify-between">
            <p class="leading-relaxed">
                Garis arsir: jeda 17.00–17.10 WIB. Blok berbingkai: jadwal mata kuliah. Klik blok untuk melihat detail, mengubah, atau menghapus jadwal.
            </p>
            <p class="shrink-0 font-medium text-ink tabular-nums whitespace-nowrap">
                Senin–Jum'at &middot; 07.00–23.00 WIB &middot; Interval 10 menit
            </p>
        </footer>
    @endif
</div>

@include('admin.schedules._data_json')
