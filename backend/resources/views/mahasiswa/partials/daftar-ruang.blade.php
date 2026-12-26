@php
    $adaFilter = filled($filter['cari']) || filled($filter['lokasi']) || filled($filter['status']);

    $keteranganUnik = $ruang
        ->pluck('keterangan')
        ->filter(fn ($nilai) => filled($nilai))
        ->unique()
        ->values();

    $semuaTidakAdaData = $ruang->isNotEmpty()
        && $ruang->every(fn ($item) => $item['status'] === \App\Services\StatusRuangService::TIDAK_ADA_DATA);

    $alasanBanner = null;
    if ($alasan) {
        $alasanBanner = $alasan;
    } elseif ($semuaTidakAdaData && $keteranganUnik->count() === 1) {
        $alasanBanner = $keteranganUnik->first();
    }

    $tampilkanKeteranganPerKartu = $alasanBanner === null;

    $grupGedung = collect([
        'GU' => ['label' => 'Gedung Utama', 'grid' => 'grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4', 'items' => collect()],
        'TA' => ['label' => 'Tower A', 'grid' => 'grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4', 'items' => collect()],
        'LAIN' => ['label' => 'Gedung Lainnya', 'grid' => 'grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4', 'items' => collect()],
    ]);

    foreach ($ruang as $item) {
        $namaUpper = strtoupper(ltrim((string) $item['nama']));
        if (str_starts_with($namaUpper, 'GU')) {
            $kode = 'GU';
        } elseif (str_starts_with($namaUpper, 'TA')) {
            $kode = 'TA';
        } else {
            $kode = 'LAIN';
        }

        $grup = $grupGedung->get($kode);
        $grup['items']->push($item);
        $grupGedung->put($kode, $grup);
    }

    $grupTampil = $grupGedung->filter(fn (array $grup) => $grup['items']->isNotEmpty());

    $styleStatus = function (string $status): array {
        return match ($status) {
            'kosong' => [
                'label' => 'Kosong',
                'border' => 'border-l-[#1E5C42]',
                'badge' => 'bg-ok-bg text-ok-text border border-ok-text/20',
                'icon' => '<svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" /></svg>',
            ],
            'terisi' => [
                'label' => 'Terisi',
                'border' => 'border-l-[#B45309]',
                'badge' => 'bg-warn-bg text-warn-text border border-warn-text/20',
                'icon' => '<svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M10 8a3 3 0 100-6 3 3 0 000 6zM3.465 14.493a1.23 1.23 0 00.41 1.412A9.957 9.957 0 0010 18c2.31 0 4.438-.784 6.131-2.1.43-.333.604-.903.408-1.41a7.002 7.002 0 00-13.074.003z" /></svg>',
            ],
            default => [
                'label' => 'Tidak ada data',
                'border' => 'border-l-[#64748B]',
                'badge' => 'bg-[#F1F5F9] text-[#334155] border border-[#CBD5E1]',
                'icon' => '<svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z" clip-rule="evenodd" /></svg>',
            ],
        };
    };

    $konteksHari = $konteks_hari ?? ['tipe' => 'normal', 'judul' => null, 'pesan' => null, 'keterangan' => null];
    $tipeKonteks = $konteksHari['tipe'] ?? 'normal';
    $adaBannerKonteks = $tipeKonteks !== \App\Services\StatusRuangService::HARI_NORMAL && filled($konteksHari['judul'] ?? null);
    $konteksTipis = in_array($tipeKonteks, [\App\Services\StatusRuangService::HARI_UJIAN, \App\Services\StatusRuangService::HARI_KEGIATAN_KHUSUS], true);
    $teksTanpaJadwal = match ($tipeKonteks) {
        \App\Services\StatusRuangService::HARI_LIBUR => 'Tidak ada jadwal kuliah (hari libur)',
        \App\Services\StatusRuangService::HARI_AKHIR_PEKAN => 'Tidak ada jadwal kuliah (akhir pekan)',
        default => 'Tidak ada jadwal lagi hari ini',
    };

    $hintWaktuKembali = null;
    if ($alasanBanner && str_contains($alasanBanner, '17.00')) {
        $hintWaktuKembali = 'Pencatatan kembali aktif pukul 17.10 WIB.';
    } elseif ($alasanBanner && str_contains($alasanBanner, '07.00-23.00')) {
        $hintWaktuKembali = 'Status okupansi tampil kembali saat jam operasional 07.00-23.00 WIB.';
    }
@endphp

<div
    class="space-y-5"
    data-slot="{{ $slot_terkini->format('H:i') }}"
    data-total="{{ $ringkasan['total'] }}"
    data-kosong="{{ $ringkasan['kosong'] }}"
    data-terisi="{{ $ringkasan['terisi'] }}"
    data-tidak-ada-data="{{ $ringkasan['tidak_ada_data'] }}"
>
    {{-- Banner Kontekstual & Operasional Tunggal --}}
    @if ($adaBannerKonteks)
        <div
            role="status"
            class="flex items-start gap-3 rounded-r-xl border border-line border-l-4 {{ $konteksTipis ? 'border-l-[#64748B] bg-[#F8FAFC] py-2.5' : 'border-l-primary bg-[#EEF2F8] py-3' }} px-4 text-sm text-ink"
        >
            <svg class="mt-0.5 h-5 w-5 shrink-0 {{ $konteksTipis ? 'text-[#475569]' : 'text-primary' }}" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="space-y-0.5">
                <p class="font-medium text-ink">
                    {{ $konteksHari['judul'] }}
                </p>
                @if (filled($konteksHari['pesan'] ?? null))
                    <p class="text-xs text-muted">{{ $konteksHari['pesan'] }}</p>
                @endif
                @if ($alasanBanner)
                    <p class="text-xs text-[#334155]">
                        <span class="font-medium text-ink">Status okupansi:</span> Tidak ada data pada slot ini. {{ $alasanBanner }}@if ($hintWaktuKembali) {{ $hintWaktuKembali }}@endif
                    </p>
                @endif
            </div>
        </div>
    @elseif ($alasanBanner)
        <div
            role="status"
            class="flex items-start gap-3 rounded-r-xl border border-line border-l-4 border-l-primary bg-[#EEF2F8] px-4 py-3 text-sm text-ink"
        >
            <svg class="mt-0.5 h-5 w-5 shrink-0 text-primary" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div class="space-y-0.5">
                <p class="font-medium text-ink">
                    Tidak ada data pada slot ini. {{ $alasanBanner }}
                </p>
                @if ($hintWaktuKembali)
                    <p class="text-xs text-muted">{{ $hintWaktuKembali }}</p>
                @endif
            </div>
        </div>
    @endif

    @if ($ruang->isEmpty())
        @if (filled($filter['cari']))
            <x-empty-state
                title="Ruang tidak ditemukan"
                description="Tidak ada ruang yang cocok dengan kata pencarian. Periksa ejaan atau coba kata lain."
            >
                <x-slot:action>
                    <a
                        href="{{ route('mahasiswa.home') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] border border-line bg-surface px-4 text-sm font-semibold text-ink transition hover:border-primary/50"
                    >
                        Atur ulang filter
                    </a>
                </x-slot:action>
            </x-empty-state>
        @elseif ($adaFilter)
            <x-empty-state
                title="Tidak ada ruang dengan filter ini"
                description="Ubah atau atur ulang filter untuk melihat ruang lain."
            >
                <x-slot:action>
                    <a
                        href="{{ route('mahasiswa.home') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] border border-line bg-surface px-4 text-sm font-semibold text-ink transition hover:border-primary/50"
                    >
                        Atur ulang filter
                    </a>
                </x-slot:action>
            </x-empty-state>
        @else
            <x-empty-state
                title="Belum ada ruangan"
                description="Data ruangan belum tersedia."
            />
        @endif
    @else
        <div class="space-y-6">
            @foreach ($grupTampil as $grup)
                <section class="space-y-3" aria-label="{{ $grup['label'] }}">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <h2 class="font-display text-base sm:text-lg font-semibold text-ink">{{ $grup['label'] }}</h2>
                            <span class="inline-flex items-center rounded-full bg-[#E8E0D8]/70 px-2 py-0.5 text-xs font-medium text-ink tabular-nums">
                                {{ $grup['items']->count() }}
                            </span>
                        </div>
                    </div>

                    {{-- Mode Kartu --}}
                    <ul data-ruang-view="kartu" class="grid {{ $grup['grid'] }}">
                        @foreach ($grup['items'] as $item)
                            @php
                                $gaya = $styleStatus($item['status']);
                                $jadwal = $item['jadwal'];
                                $teksJadwal = $jadwal
                                    ? ($jadwal['berlangsung'] ? 'Sedang berlangsung, ' : 'Berikutnya, ')
                                        .$jadwal['mulai'].'-'.$jadwal['selesai'].', '.$jadwal['mata_kuliah']
                                    : null;
                                $tidakTersedia = ($item['status_master'] ?? 'tersedia') === 'tidak_tersedia';
                            @endphp
                            <li>
                                <article class="flex h-full flex-col justify-between gap-3 rounded-xl border border-line border-l-4 {{ $gaya['border'] }} bg-surface p-3.5 sm:p-4 transition hover:border-primary/40">
                                    <div class="space-y-2">
                                        {{-- Baris atas: Nama ruang + Badge status --}}
                                        <div class="flex items-start justify-between gap-2">
                                            <h3 class="font-display text-lg font-bold leading-tight text-ink">
                                                {{ $item['nama'] }}
                                            </h3>
                                            <span class="inline-flex shrink-0 items-center gap-1 rounded-[4px] px-2 py-0.5 text-xs font-semibold {{ $gaya['badge'] }}">
                                                {!! $gaya['icon'] !!}
                                                <span>{{ $gaya['label'] }}</span>
                                            </span>
                                        </div>

                                        {{-- Baris tengah: Lokasi & Kapasitas satu baris hemat ruang --}}
                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted">
                                            @if ($item['lokasi'])
                                                <span class="inline-flex items-center gap-1 min-w-0">
                                                    <svg class="h-3.5 w-3.5 shrink-0 text-muted/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    <span class="truncate">{{ $item['lokasi'] }}</span>
                                                </span>
                                            @endif
                                            @if ($item['kapasitas'])
                                                <span class="inline-flex shrink-0 items-center gap-1 tabular-nums">
                                                    <svg class="h-3.5 w-3.5 shrink-0 text-muted/80" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                                                    </svg>
                                                    <span>{{ $item['kapasitas'] }} orang</span>
                                                </span>
                                            @endif
                                            @if ($tidakTersedia)
                                                <span class="inline-flex shrink-0 items-center rounded-[4px] border border-bad-text/20 bg-bad-bg px-1.5 py-0.5 text-[11px] font-semibold text-bad-text">
                                                    Tidak Tersedia
                                                </span>
                                            @endif
                                        </div>
                                    </div>

                                    {{-- Baris bawah: Jadwal dipisah garis tipis (tanpa kotak krem berlapis) --}}
                                    <div class="border-t border-[#E8E0D8] pt-2.5 text-xs space-y-1">
                                        @if ($jadwal)
                                            <p class="{{ $jadwal['berlangsung'] ? 'text-ink font-medium' : 'text-muted' }} leading-snug">
                                                @if ($jadwal['berlangsung'])
                                                    <span class="inline-block h-1.5 w-1.5 rounded-full bg-primary align-middle mr-1" aria-hidden="true"></span>
                                                @endif
                                                <span class="tabular-nums">{{ $teksJadwal }}</span>
                                            </p>
                                        @else
                                            <p class="text-muted/85">{{ $teksTanpaJadwal }}</p>
                                        @endif

                                        @if ($tampilkanKeteranganPerKartu && $item['keterangan'])
                                            <p class="text-[11px] text-[#475569]">{{ $item['keterangan'] }}</p>
                                        @endif
                                    </div>
                                </article>
                            </li>
                        @endforeach
                    </ul>

                    {{-- Mode Daftar (Status Board Padat) --}}
                    <div data-ruang-view="daftar" class="overflow-hidden rounded-xl border border-line bg-surface">
                        <div class="hidden md:grid md:grid-cols-12 md:gap-4 border-b border-[#E8E0D8] bg-[#FAF8F5] px-4 py-2 text-[11px] font-semibold uppercase tracking-wide text-muted">
                            <div class="col-span-2">Ruangan</div>
                            <div class="col-span-3">Lokasi &amp; Kapasitas</div>
                            <div class="col-span-5">Jadwal Terkini / Berikutnya</div>
                            <div class="col-span-2 text-right">Status</div>
                        </div>

                        <ul class="divide-y divide-[#E8E0D8]">
                            @foreach ($grup['items'] as $item)
                                @php
                                    $gaya = $styleStatus($item['status']);
                                    $jadwal = $item['jadwal'];
                                    $teksJadwal = $jadwal
                                        ? ($jadwal['berlangsung'] ? 'Sedang berlangsung, ' : 'Berikutnya, ')
                                            .$jadwal['mulai'].'-'.$jadwal['selesai'].', '.$jadwal['mata_kuliah']
                                        : $teksTanpaJadwal;
                                    $tidakTersedia = ($item['status_master'] ?? 'tersedia') === 'tidak_tersedia';
                                @endphp
                                <li class="border-l-4 {{ $gaya['border'] }} px-3.5 py-2.5 sm:px-4 md:grid md:grid-cols-12 md:items-center md:gap-4">
                                    {{-- Nama + Status (mobile baris 1) --}}
                                    <div class="flex items-center justify-between gap-2 md:col-span-2">
                                        <div class="flex items-center gap-2 min-w-0">
                                            <span class="font-display text-sm sm:text-base font-bold text-ink truncate">{{ $item['nama'] }}</span>
                                            @if ($tidakTersedia)
                                                <span class="hidden md:inline-flex shrink-0 items-center rounded-[4px] border border-bad-text/20 bg-bad-bg px-1.5 py-0.5 text-[10px] font-semibold text-bad-text">
                                                    Tidak Tersedia
                                                </span>
                                            @endif
                                        </div>
                                        <span class="inline-flex md:hidden shrink-0 items-center gap-1 rounded-[4px] px-2 py-0.5 text-[11px] font-semibold {{ $gaya['badge'] }}">
                                            {!! $gaya['icon'] !!}
                                            <span>{{ $gaya['label'] }}</span>
                                        </span>
                                    </div>

                                    {{-- Lokasi & Kapasitas --}}
                                    <div class="mt-0.5 flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted md:col-span-3 md:mt-0">
                                        <span>{{ $item['lokasi'] }}</span>
                                        <span aria-hidden="true">&middot;</span>
                                        <span class="tabular-nums">{{ $item['kapasitas'] }} orang</span>
                                        @if ($tidakTersedia)
                                            <span class="md:hidden inline-flex items-center rounded-[4px] border border-bad-text/20 bg-bad-bg px-1.5 py-0.5 text-[10px] font-semibold text-bad-text">
                                                Tidak Tersedia
                                            </span>
                                        @endif
                                    </div>

                                    {{-- Jadwal --}}
                                    <div class="mt-0.5 text-xs md:col-span-5 md:mt-0">
                                        <p class="{{ $jadwal && $jadwal['berlangsung'] ? 'text-ink font-medium' : 'text-muted' }} truncate tabular-nums">
                                            {{ $teksJadwal }}
                                        </p>
                                        @if ($tampilkanKeteranganPerKartu && $item['keterangan'])
                                            <p class="text-[11px] text-[#475569]">{{ $item['keterangan'] }}</p>
                                        @endif
                                    </div>

                                    {{-- Status (desktop kolom kanan) --}}
                                    <div class="hidden md:flex md:col-span-2 md:justify-end">
                                        <span class="inline-flex shrink-0 items-center gap-1 rounded-[4px] px-2 py-0.5 text-xs font-semibold {{ $gaya['badge'] }}">
                                            {!! $gaya['icon'] !!}
                                            <span>{{ $gaya['label'] }}</span>
                                        </span>
                                    </div>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </section>
            @endforeach
        </div>
    @endif
</div>
