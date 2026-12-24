@php
    $totalSesiTerjadwal = (int) ($ringkasan['total_sesi_terjadwal'] ?? 0);
    $jumlahSesuai = (int) $ringkasan[\App\Support\StatusRuangan::SESUAI_JADWAL];
    $jumlahKosong = (int) $ringkasan[\App\Support\StatusRuangan::KOSONG_MESKI_TERJADWAL];
    $jumlahLuar = (int) $ringkasan[\App\Support\StatusRuangan::DIPAKAI_DI_LUAR_JADWAL];
    $rataUtilisasi = $ringkasan['rata_rata_utilisasi_pct'] ?? null;
    $kategoriUtilisasiRata = $ringkasan['kategori_utilisasi_rata'] ?? null;
    $rentangLabelRata = match ($kategoriUtilisasiRata) {
        'rendah' => "Rendah ({$ambang['utilization_low_min']}–{$ambang['utilization_low_max']}%)",
        'sedang' => "Sedang ({$ambang['utilization_medium_min']}–{$ambang['utilization_medium_max']}%)",
        'tinggi' => "Tinggi ({$ambang['utilization_high_min']}–{$ambang['utilization_high_max']}%)",
        default => '—',
    };
    $badgeClassRata = match ($kategoriUtilisasiRata) {
        'rendah' => 'bg-bad-bg text-bad-text border border-bad-text/25',
        'sedang' => 'bg-warn-bg text-warn-text border border-warn-text/25',
        'tinggi' => 'bg-ok-bg text-ok-text border border-ok-text/25',
        default => 'bg-paper text-muted border border-line',
    };
@endphp

<div
    data-periode="{{ $periodeAktif }}"
    data-tanggal-mulai="{{ $tanggalMulai }}"
    data-tanggal-selesai="{{ $tanggalSelesai }}"
    class="space-y-6"
>
    {{-- Strip Ringkasan KPI 5 Kolom + Baris Footer --}}
    <section aria-label="Ringkasan status klasifikasi" class="overflow-hidden rounded-[12px] border border-[#D9CBC2] bg-surface">
        <dl class="grid grid-cols-2 divide-x divide-y divide-[#D9CBC2] lg:grid-cols-5 lg:divide-y-0">
            {{-- 1. Total Sesi Terjadwal --}}
            <div class="min-h-[44px] p-4 space-y-1">
                <dt class="text-xs font-medium text-muted">Total Sesi</dt>
                <dd
                    class="font-display text-2xl font-semibold text-ink tabular-nums"
                    x-init="window.smartCountUp?.($el, {{ $totalSesiTerjadwal }}, 0)"
                >
                    {{ number_format($totalSesiTerjadwal, 0, ',', '.') }}
                </dd>
                <p class="text-xs text-muted">Sesi terjadwal resmi</p>
            </div>

            {{-- 2. Sesuai jadwal --}}
            <div class="min-h-[44px] p-4 space-y-1">
                <dt class="text-xs font-medium text-muted">Sesuai jadwal</dt>
                <dd class="flex items-baseline gap-2">
                    <span
                        class="font-display text-2xl font-semibold text-ink tabular-nums"
                        x-init="window.smartCountUp?.($el, {{ $jumlahSesuai }}, 0)"
                    >
                        {{ number_format($jumlahSesuai, 0, ',', '.') }}
                    </span>
                    <span class="text-xs font-semibold text-ok-text tabular-nums">
                        @if ($persenSesuaiJadwal !== null)
                            {{ number_format($persenSesuaiJadwal, 1, ',', '.') }}%
                        @else
                            &mdash;
                        @endif
                    </span>
                </dd>
                <p class="text-xs text-muted">Berjalan memenuhi ambang</p>
            </div>

            {{-- 3. Kosong meski terjadwal --}}
            <div class="min-h-[44px] p-4 space-y-1">
                <dt class="text-xs font-medium text-muted">Kosong meski terjadwal</dt>
                <dd class="flex items-baseline gap-2">
                    <span
                        class="font-display text-2xl font-semibold text-ink tabular-nums"
                        x-init="window.smartCountUp?.($el, {{ $jumlahKosong }}, 0)"
                    >
                        {{ number_format($jumlahKosong, 0, ',', '.') }}
                    </span>
                    <span class="text-xs font-semibold text-warn-text tabular-nums">
                        @if ($persenKosongTerjadwal !== null)
                            {{ number_format($persenKosongTerjadwal, 1, ',', '.') }}%
                        @else
                            &mdash;
                        @endif
                    </span>
                </dd>
                <p class="text-xs text-muted">Di bawah ambang minimal</p>
            </div>

            {{-- 4. Dipakai di luar jadwal (episode, tanpa persentase) --}}
            <div class="min-h-[44px] p-4 space-y-1">
                <dt class="text-xs font-medium text-muted">Dipakai di luar jadwal</dt>
                <dd class="flex items-baseline gap-1.5">
                    <span
                        class="font-display text-2xl font-semibold text-ink tabular-nums"
                        x-init="window.smartCountUp?.($el, {{ $jumlahLuar }}, 0)"
                    >
                        {{ number_format($jumlahLuar, 0, ',', '.') }}
                    </span>
                    <span class="text-xs font-medium {{ $jumlahLuar > 0 ? 'text-[#B3261E]' : 'text-muted' }}">
                        episode
                    </span>
                </dd>
                <p class="text-xs text-muted">Di luar jadwal kuliah resmi</p>
            </div>

            {{-- 5. Rata-rata utilisasi (terbobot) --}}
            <div class="col-span-2 lg:col-span-1 min-h-[44px] p-4 space-y-1">
                <dt class="text-xs font-medium text-muted">Rata-rata utilisasi</dt>
                <dd class="flex items-baseline gap-2">
                    @if ($rataUtilisasi !== null)
                        <span
                            class="font-display text-2xl font-semibold text-ink tabular-nums"
                            x-init="window.smartCountUp?.($el, {{ (float) $rataUtilisasi }}, 1, '%')"
                        >
                            {{ number_format($rataUtilisasi, 1, ',', '.') }}%
                        </span>
                    @else
                        <span class="font-display text-2xl font-semibold text-muted tabular-nums">&mdash;</span>
                    @endif
                </dd>
                <p class="text-xs text-muted">Terbobot menit terpakai / terjadwal</p>
            </div>
        </dl>

        {{-- Baris Footer Strip KPI --}}
        <div class="flex flex-col gap-2 border-t border-[#D9CBC2] bg-paper/55 px-4 py-2.5 text-xs sm:flex-row sm:items-center sm:justify-between">
            <p class="text-muted">
                Angka status menunjukkan jumlah kejadian, bukan jumlah ruangan.
            </p>
            <div class="flex flex-wrap items-center gap-2">
                <span class="text-muted">Kategori rata-rata:</span>
                <span class="inline-flex items-center rounded-[4px] px-2 py-0.5 text-[11px] font-semibold tabular-nums {{ $badgeClassRata }}">
                    {{ $rentangLabelRata }}
                </span>
            </div>
        </div>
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
        {{-- Baris 1: Grid 2 Kolom (Jalur waktu Kiri 8 col, Perlu ditinjau Kanan 4 col dengan tinggi terkunci di desktop) --}}
        <div class="grid grid-cols-1 gap-6 lg:grid-cols-12 lg:items-stretch">
            {{-- Kolom Kiri Desktop: Jalur waktu (mobile: di bawah Perlu ditinjau) --}}
            <section
                id="jalur-waktu"
                aria-labelledby="heading-matriks"
                class="order-2 lg:order-1 lg:col-span-8 rounded-[12px] border border-line bg-surface p-4 sm:p-5 space-y-4 scroll-mt-20"
            >
                <div class="flex flex-col gap-2.5 sm:flex-row sm:items-start sm:justify-between">
                    <div>
                        <h2 id="heading-matriks" class="font-display text-lg font-semibold text-ink">
                            Jalur waktu
                        </h2>
                        <p class="text-xs text-muted">
                            Matriks status harian setiap ruangan pada periode terpilih. Geser ke samping bila jumlah hari melebihi lebar layar.
                        </p>
                    </div>

                    <div class="flex flex-wrap items-center gap-2 text-xs shrink-0">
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
                    Geser tabel ke samping untuk melihat jadwal 07.00–22.00 WIB &rarr;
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
                        class="grid min-w-max divide-y divide-line text-xs [--col-room:76px] sm:[--col-room:144px] lg:[--col-room:168px]"
                        style="grid-template-columns: var(--col-room) repeat({{ count($matriksTanggal) }}, minmax(112px, 1fr));"
                    >
                        {{-- Header Tanggal --}}
                        <div class="contents font-semibold text-ink">
                            <div
                                data-sticky-col
                                class="sticky left-0 z-10 w-[76px] min-w-[72px] max-w-[78px] sm:w-auto sm:min-w-0 sm:max-w-none border-r border-line bg-paper px-2 sm:px-3.5 py-2.5 text-[11px] sm:text-xs text-ink"
                            >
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
                                    class="sticky left-0 z-10 w-[76px] min-w-[72px] max-w-[78px] sm:w-auto sm:min-w-0 sm:max-w-none border-r border-line bg-surface px-2 sm:px-3.5 py-2.5 flex flex-col justify-center"
                                >
                                    <span class="font-semibold text-[11px] sm:text-xs text-ink leading-tight whitespace-nowrap">{{ $baris['nama_ruangan'] }}</span>
                                    @if ($baris['lokasi'])
                                        <span class="hidden sm:block truncate text-[11px] text-muted">{{ $baris['lokasi'] }}</span>
                                    @endif
                                </div>

                                @foreach ($matriksTanggal as $tgl)
                                    @php
                                        $sel = $baris['cells'][$tgl['date']] ?? [
                                            'status' => 'tanpa_sesi',
                                            'count' => 0,
                                            'detail' => 'Tidak ada sesi',
                                            'intervals' => [],
                                        ];
                                        $intervalsJson = json_encode($sel['intervals'] ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT);
                                    @endphp
                                    <div
                                        data-cell-room="{{ (int) $baris['room_id'] }}"
                                        data-cell-date="{{ $tgl['date'] }}"
                                        :data-highlight-active="isCellHighlighted({{ (int) $baris['room_id'] }}, '{{ $tgl['date'] }}', {{ $intervalsJson }}) ? 'true' : 'false'"
                                        :class="isCellHighlighted({{ (int) $baris['room_id'] }}, '{{ $tgl['date'] }}', {{ $intervalsJson }})
                                            ? (highlightFading
                                                ? 'bg-[#E0C58F]/0 ring-0 text-[#112250] transition-all duration-700 ease-out'
                                                : 'ring-2 ring-[#E0C58F] bg-[#E0C58F]/35 outline outline-1 outline-[#112250]/30 text-[#112250] z-10 relative transition-all duration-300 ease-out')
                                            : 'bg-surface transition-colors duration-300'"
                                        class="flex items-center justify-center border-r border-line/70 last:border-r-0 px-2 py-2 min-h-[44px]"
                                        title="{{ $sel['detail'] }}"
                                    >
                                        @if (in_array($sel['status'], \App\Support\StatusRuangan::semua(), true))
                                            <x-status-badge :status="$sel['status']" size="sm" />
                                        @else
                                            <span class="inline-flex items-center gap-1 rounded-[4px] border border-line bg-paper px-2 py-1 text-[11px] text-muted">
                                                <span aria-hidden="true">&ndash;</span>
                                                <span>Kosong</span>
                                            </span>
                                        @endif
                                    </div>
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Kolom Kanan Desktop: Perlu ditinjau (tinggi terkunci sejajar Jalur waktu) --}}
            <div class="order-1 lg:order-2 lg:col-span-4 lg:relative min-h-[360px]">
                {{-- Panel Perlu ditinjau --}}
                <section
                    aria-labelledby="heading-tinjau"
                    class="flex flex-col lg:absolute lg:inset-0 rounded-[12px] border {{ !empty($episodeLuarJadwal) ? 'border-[#B3261E]/60 bg-[#F9E1DF]/18' : 'border-line bg-surface' }} p-4 sm:p-5 overflow-hidden"
                    x-data="{ showAllEpisodes: false }"
                >
                    <div class="shrink-0 flex items-start justify-between gap-3 pb-4">
                        <div class="space-y-0.5">
                            <h2 id="heading-tinjau" class="font-display text-lg font-semibold text-[#112250]">
                                Perlu ditinjau
                            </h2>
                            <p class="text-xs font-medium {{ !empty($episodeLuarJadwal) ? 'text-[#B3261E]' : 'text-muted' }}">
                                Dipakai di luar jadwal resmi
                            </p>
                        </div>
                        <span class="inline-flex shrink-0 items-center rounded-[4px] border {{ !empty($episodeLuarJadwal) ? 'border-[#B3261E]/40 bg-white text-[#B3261E]' : 'border-line bg-paper text-ink' }} px-2.5 py-1 text-xs font-semibold tabular-nums">
                            {{ count($episodeLuarJadwal) }} episode
                        </span>
                    </div>

                    @if (empty($episodeLuarJadwal))
                        <div class="min-h-0 flex-1 flex items-center justify-center">
                            <div class="w-full rounded-[8px] border border-ok-text/20 bg-ok-bg/60 p-4 text-center space-y-1.5">
                                <div class="mx-auto flex h-9 w-9 items-center justify-center rounded-full bg-ok-bg text-ok-text" aria-hidden="true">
                                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                                    </svg>
                                </div>
                                <p class="font-display text-sm font-semibold text-ok-text">
                                    Tidak ada pemakaian di luar jadwal
                                </p>
                                <p class="text-xs text-ink/80">
                                    Pada periode ini tidak ditemukan episode yang memerlukan peninjauan admin.
                                </p>
                            </div>
                        </div>
                    @else
                        @php
                            $tanggalMatriksAktif = collect($matriksTanggal)->pluck('date')->all();
                            $totalEpisodes = count($episodeLuarJadwal);
                        @endphp
                        <div class="min-h-0 flex-1 overflow-y-auto pr-1 space-y-2.5 max-h-[420px] lg:max-h-none">
                            @foreach ($episodeLuarJadwal as $idx => $ep)
                                @php
                                    $adaDiMatriks = in_array($ep['tanggal'], $tanggalMatriksAktif, true);
                                @endphp
                                <article
                                    x-data="{ expanded: {{ $idx === 0 ? 'true' : 'false' }} }"
                                    @if ($idx >= 5) x-show="showAllEpisodes" style="display: none;" @endif
                                    class="rounded-[8px] border border-[#B3261E]/35 bg-white transition-colors hover:border-[#B3261E]/65"
                                >
                                    <button
                                        type="button"
                                        @click="expanded = !expanded"
                                        :aria-expanded="expanded.toString()"
                                        class="flex min-h-[44px] w-full items-center justify-between gap-2 p-3.5 text-left focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250] rounded-[8px]"
                                    >
                                        <div class="space-y-1 min-w-0">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <h3 class="font-display text-sm font-semibold text-[#112250]">
                                                    {{ $ep['nama_ruangan'] }}
                                                </h3>
                                                <span class="inline-flex items-center rounded-[4px] border border-line bg-paper px-1.5 py-0.5 text-[11px] font-semibold text-primary tabular-nums">
                                                    Rule {{ $ep['rule_id'] }}
                                                </span>
                                            </div>
                                            <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-xs text-muted tabular-nums">
                                                <span>{{ $ep['tanggal_label'] }}</span>
                                                <span aria-hidden="true">&bull;</span>
                                                <span>{{ $ep['waktu_mulai'] }}&ndash;{{ $ep['waktu_selesai'] }}</span>
                                                <span aria-hidden="true">&bull;</span>
                                                <strong class="text-[#112250]">{{ $ep['durasi_menit'] }} menit</strong>
                                            </div>
                                        </div>
                                        <svg
                                            class="h-4 w-4 shrink-0 text-muted transition-transform duration-200"
                                            :class="expanded ? 'rotate-180 text-[#112250]' : 'rotate-0'"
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
                                            <div class="border-t border-line/70 px-3.5 pb-3.5 pt-2.5 space-y-2.5">
                                                <p class="text-xs leading-relaxed text-[#112250]">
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

                                                <div class="pt-0.5">
                                                    @if ($adaDiMatriks)
                                                        <button
                                                            type="button"
                                                            @click="scrollToMatriks({{ (int) $ep['room_id'] }}, '{{ $ep['tanggal'] }}', '{{ $ep['waktu_mulai'] }}', '{{ $ep['waktu_selesai'] }}')"
                                                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[6px] border border-[#D9CBC2] bg-surface px-3 py-1.5 text-xs font-medium text-[#112250] transition hover:border-[#112250] hover:bg-paper focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                                                        >
                                                            <span>Lihat di Matriks</span>
                                                            <span aria-hidden="true">&larr;</span>
                                                        </button>
                                                    @else
                                                        <a
                                                            href="{{ route('admin.dashboard', ['periode' => 'kustom', 'tanggal_mulai' => $ep['tanggal'], 'tanggal_selesai' => $ep['tanggal'], 'tanggal_matriks' => $ep['tanggal'], 'sorot_ruang' => $ep['room_id'], 'sorot_mulai' => $ep['waktu_mulai'], 'sorot_selesai' => $ep['waktu_selesai']]) }}#jalur-waktu"
                                                            class="inline-flex min-h-[44px] items-center gap-1.5 rounded-[6px] border border-[#D9CBC2] bg-surface px-3 py-1.5 text-xs font-medium text-[#112250] transition hover:border-[#112250] hover:bg-paper focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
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

                        @if ($totalEpisodes > 5)
                            <div class="shrink-0 pt-3">
                                <button
                                    type="button"
                                    @click="showAllEpisodes = !showAllEpisodes"
                                    class="inline-flex min-h-[44px] w-full items-center justify-center rounded-[8px] border border-[#D9CBC2] bg-white px-3 py-2 text-xs font-semibold text-[#112250] transition hover:border-[#112250] hover:bg-paper focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                                    x-text="showAllEpisodes ? 'Ringkas daftar' : 'Tampilkan semua ({{ $totalEpisodes }})'"
                                >
                                    Tampilkan semua ({{ $totalEpisodes }})
                                </button>
                            </div>
                        @endif
                    @endif
                </section>
            </div>
        </div>

        {{-- Baris 2: Full-Width Tabel Utilisasi per Ruangan --}}
        <section
            aria-labelledby="heading-utilisasi"
            class="w-full rounded-[12px] border border-line bg-surface p-4 sm:p-5 space-y-4"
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
                class="overflow-x-auto rounded-[8px] border border-line focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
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
                            <th scope="col" class="px-4 py-2.5 text-right whitespace-nowrap">
                                <button type="button" @click="sortBy('selisih')" class="inline-flex min-h-[36px] items-center justify-end gap-1 hover:text-primary focus:outline-none focus-visible:underline">
                                    <span>Selisih</span>
                                    <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="sortKey === 'selisih' ? (sortAsc ? 'rotate-0 text-ink' : 'rotate-180 text-ink') : 'opacity-40'" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 15l7-7 7 7"/></svg>
                                </button>
                            </th>
                            <th scope="col" class="px-4 py-2.5 whitespace-nowrap">
                                <button type="button" @click="sortBy('utilisasi')" class="inline-flex min-h-[36px] items-center gap-1 hover:text-primary focus:outline-none focus-visible:underline">
                                    <span>Utilisasi %</span>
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
                                data-selisih="{{ $ruang['selisih_menit'] }}"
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

        {{-- Baris 3: Grid 2 Kolom Berdampingan (Insight Kiri 5 col, Grafik Peringkat Utilisasi Kanan 7 col) --}}
        @php
            $sortedChartRooms = collect($utilisasiRuangan)
                ->map(function (array $ruang): array {
                    $menitTerjadwal = (int) ($ruang['menit_terjadwal'] ?? 0);
                    $menitTerpakai = (int) ($ruang['menit_terpakai'] ?? 0);
                    $hasSchedule = $menitTerjadwal > 0 && $ruang['utilisasi_pct'] !== null;
                    $utilisasiPct = $hasSchedule ? round((float) $ruang['utilisasi_pct'], 1) : null;

                    return [
                        'room_id' => (int) $ruang['room_id'],
                        'nama_ruangan' => (string) $ruang['nama_ruangan'],
                        'menit_terjadwal' => $menitTerjadwal,
                        'menit_terpakai' => $menitTerpakai,
                        'jam_terjadwal' => round($menitTerjadwal / 60, 1),
                        'jam_terpakai' => round($menitTerpakai / 60, 1),
                        'utilisasi_pct' => $utilisasiPct,
                        'raw_pct' => $hasSchedule ? (float) $ruang['utilisasi_pct'] : null,
                        'kategori' => $hasSchedule ? ($ruang['kategori'] ?? null) : null,
                        'terjadwal' => $hasSchedule,
                    ];
                })
                ->sort(function (array $a, array $b): int {
                    if ($a['terjadwal'] !== $b['terjadwal']) {
                        return $a['terjadwal'] ? -1 : 1;
                    }
                    if ($a['terjadwal'] && $b['terjadwal']) {
                        $cmp = ($b['raw_pct'] ?? 0) <=> ($a['raw_pct'] ?? 0);
                        if ($cmp !== 0) {
                            return $cmp;
                        }
                    }

                    return strcmp($a['nama_ruangan'], $b['nama_ruangan']);
                })
                ->values();

            $scheduledRooms = $sortedChartRooms->where('terjadwal', true)->values();
            $highestRoom = $scheduledRooms->isNotEmpty() ? $scheduledRooms->first() : null;
            $lowestRoom = $scheduledRooms->isNotEmpty() ? $scheduledRooms->last() : null;
            $allScheduledIdentical = $scheduledRooms->count() <= 1
                || (
                    $highestRoom !== null
                    && $lowestRoom !== null
                    && round((float) $highestRoom['utilisasi_pct'], 1) === round((float) $lowestRoom['utilisasi_pct'], 1)
                );

            $maxPct = $highestRoom ? (float) $highestRoom['utilisasi_pct'] : null;
            $minPct = $lowestRoom ? (float) $lowestRoom['utilisasi_pct'] : null;

            $chartItems = $sortedChartRooms->map(function (array $item, int $index) use ($allScheduledIdentical, $maxPct, $minPct): array {
                $statusEkstrem = null;
                if (! $item['terjadwal']) {
                    $posisiLabel = 'Tidak ada jadwal';
                    $warna = '#D9CBC2';
                } elseif ($allScheduledIdentical) {
                    $posisiLabel = 'Peringkat ' . ($index + 1);
                    $warna = '#3C507D';
                } elseif ($maxPct !== null && (float) $item['utilisasi_pct'] === $maxPct) {
                    $statusEkstrem = 'tertinggi';
                    $posisiLabel = 'Tertinggi';
                    $warna = '#112250';
                } elseif ($minPct !== null && (float) $item['utilisasi_pct'] === $minPct) {
                    $statusEkstrem = 'terendah';
                    $posisiLabel = 'Terendah';
                    $warna = '#B45309';
                } else {
                    $posisiLabel = 'Peringkat ' . ($index + 1);
                    $warna = 'rgba(60, 80, 125, 0.72)';
                }

                $kategoriLabel = match ($item['kategori']) {
                    'tinggi' => 'Tinggi',
                    'sedang' => 'Sedang',
                    'rendah' => 'Rendah',
                    default => null,
                };

                return [
                    'room_id' => $item['room_id'],
                    'nama_ruangan' => $item['nama_ruangan'],
                    'utilisasi_pct' => $item['utilisasi_pct'],
                    'jam_terpakai' => $item['jam_terpakai'],
                    'jam_terjadwal' => $item['jam_terjadwal'],
                    'menit_terjadwal' => $item['menit_terjadwal'],
                    'menit_terpakai' => $item['menit_terpakai'],
                    'kategori' => $item['kategori'],
                    'kategori_label' => $kategoriLabel,
                    'terjadwal' => $item['terjadwal'],
                    'posisi_label' => $posisiLabel,
                    'status_ekstrem' => $statusEkstrem,
                    'warna' => $warna,
                ];
            })->all();

            $chartPayload = [
                'items' => $chartItems,
                'ambang' => [
                    'low_min' => (int) $ambang['utilization_low_min'],
                    'low_max' => (int) $ambang['utilization_low_max'],
                    'medium_min' => (int) $ambang['utilization_medium_min'],
                    'medium_max' => (int) $ambang['utilization_medium_max'],
                    'high_min' => (int) $ambang['utilization_high_min'],
                    'high_max' => (int) $ambang['utilization_high_max'],
                ],
                'periode_label' => $labelPeriode,
                'tertinggi' => $highestRoom ? [
                    'nama_ruangan' => $highestRoom['nama_ruangan'],
                    'utilisasi_pct' => $highestRoom['utilisasi_pct'],
                ] : null,
                'terendah' => $lowestRoom ? [
                    'nama_ruangan' => $lowestRoom['nama_ruangan'],
                    'utilisasi_pct' => $lowestRoom['utilisasi_pct'],
                ] : null,
                'semua_identik' => $allScheduledIdentical,
            ];

            $chartAriaLabel = 'Grafik batang horizontal peringkat utilisasi ruangan pada periode ' . $labelPeriode . '.';
            if ($highestRoom && $lowestRoom && ! $allScheduledIdentical) {
                $chartAriaLabel = sprintf(
                    'Grafik batang horizontal peringkat utilisasi ruangan periode %s. Tertinggi %s sebesar %s%%, terendah %s sebesar %s%%.',
                    $labelPeriode,
                    $highestRoom['nama_ruangan'],
                    number_format((float) $highestRoom['utilisasi_pct'], 1, ',', '.'),
                    $lowestRoom['nama_ruangan'],
                    number_format((float) $lowestRoom['utilisasi_pct'], 1, ',', '.')
                );
            } elseif ($highestRoom) {
                $chartAriaLabel = sprintf(
                    'Grafik batang horizontal peringkat utilisasi ruangan periode %s. Utilisasi ruangan terjadwal berada pada %s%%.',
                    $labelPeriode,
                    number_format((float) $highestRoom['utilisasi_pct'], 1, ',', '.')
                );
            }
            $chartHeightPx = max(260, count($chartItems) * 34 + 52);
        @endphp

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            {{-- Kolom Kiri: Kartu Insight / Kesimpulan Analisis --}}
            <section aria-labelledby="heading-insight" class="min-w-0 lg:col-span-5 h-full flex flex-col rounded-xl border border-line bg-white p-5 sm:p-6 space-y-3">
                <div class="flex items-center gap-2.5">
                    <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#3C507D]/12 text-[#112250]" aria-hidden="true">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </span>
                    <h2 id="heading-insight" class="font-display text-lg font-semibold text-ink">
                        Insight &middot; Kesimpulan Analisis
                    </h2>
                </div>

                <div class="space-y-2 text-sm leading-relaxed">
                    <p class="text-ink tabular-nums">
                        {{ $insight['ringkasan_utama'] }}
                    </p>
                    @if ($insight['sorotan_utilisasi'])
                        <p class="text-muted tabular-nums">
                            {{ $insight['sorotan_utilisasi'] }}
                        </p>
                    @endif
                    @if (! empty($insight['pola_sesi_kosong']))
                        <p class="text-ink/90 tabular-nums">
                            {{ $insight['pola_sesi_kosong'] }}
                        </p>
                    @endif
                    @if (! empty($insight['episode_luar_jadwal']))
                        <p class="text-ink/90 tabular-nums">
                            {{ $insight['episode_luar_jadwal'] }}
                        </p>
                    @endif
                </div>

                <div class="mt-auto rounded-[8px] border border-[#E0C58F]/60 border-l-4 border-l-[#E0C58F] bg-paper px-4 py-2.5 text-xs leading-relaxed text-[#112250]">
                    <strong class="font-semibold">Catatan:</strong> {{ $insight['catatan_keterbatasan'] }}
                </div>
            </section>

            {{-- Kolom Kanan: Grafik Horizontal Bar Chart Peringkat Utilisasi Ruangan --}}
            <section aria-labelledby="heading-grafik-utilisasi" class="min-w-0 lg:col-span-7 h-full flex flex-col rounded-xl border border-line bg-white p-5 sm:p-6 space-y-4">
                <div class="space-y-2.5">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between">
                        <div class="min-w-0">
                            <h2 id="heading-grafik-utilisasi" class="font-display text-lg font-semibold text-ink">
                                Peringkat Utilisasi Ruangan
                            </h2>
                            <p class="text-xs text-muted">
                                Periode <span class="font-medium text-ink">{{ $labelPeriode }}</span> &middot; Tertinggi ke terendah (%)
                            </p>
                        </div>

                        @if ($highestRoom && $lowestRoom && ! $allScheduledIdentical)
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold tabular-nums">
                                <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#112250]/25 bg-[#112250]/6 px-2 py-1 text-[#112250]">
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#112250]" aria-hidden="true"></span>
                                    <span>Tertinggi: {{ $highestRoom['nama_ruangan'] }} ({{ number_format((float) $highestRoom['utilisasi_pct'], 1, ',', '.') }}%)</span>
                                </span>
                                <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#B45309]/30 bg-[#FEF3C7]/70 px-2 py-1 text-[#92400E]">
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#B45309]" aria-hidden="true"></span>
                                    <span>Terendah: {{ $lowestRoom['nama_ruangan'] }} ({{ number_format((float) $lowestRoom['utilisasi_pct'], 1, ',', '.') }}%)</span>
                                </span>
                            </div>
                        @elseif ($highestRoom)
                            <div class="flex flex-wrap items-center gap-1.5 text-[11px] font-semibold tabular-nums">
                                <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-[#3C507D]/25 bg-[#3C507D]/8 px-2 py-1 text-[#112250]">
                                    <span class="h-2 w-2 shrink-0 rounded-full bg-[#3C507D]" aria-hidden="true"></span>
                                    <span>Semua terjadwal: {{ number_format((float) $highestRoom['utilisasi_pct'], 1, ',', '.') }}%</span>
                                </span>
                            </div>
                        @endif
                    </div>
                </div>

                @if (empty($chartItems))
                    <div class="flex-1 flex items-center justify-center rounded-[8px] border border-dashed border-line bg-paper/50 p-6 text-center">
                        <p class="text-sm text-muted">Belum ada data utilisasi pada periode ini</p>
                    </div>
                @else
                    <div class="relative w-full flex-1" style="min-height: {{ $chartHeightPx }}px;">
                        <canvas
                            data-utilization-chart-canvas
                            role="img"
                            aria-label="{{ $chartAriaLabel }}"
                            class="w-full h-full"
                        ></canvas>
                    </div>

                    <div class="mt-auto flex flex-wrap items-center justify-between gap-2 border-t border-line/70 pt-3 text-[11px] text-muted tabular-nums">
                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                            <span>Batas kategori:</span>
                            <span><strong class="font-semibold text-ink">Rendah</strong> {{ $ambang['utilization_low_min'] }}-{{ $ambang['utilization_low_max'] }}%</span>
                            <span><strong class="font-semibold text-ink">Sedang</strong> {{ $ambang['utilization_medium_min'] }}-{{ $ambang['utilization_medium_max'] }}%</span>
                            <span><strong class="font-semibold text-ink">Tinggi</strong> {{ $ambang['utilization_high_min'] }}-{{ $ambang['utilization_high_max'] }}%</span>
                        </div>
                        <span class="text-muted">Garis putus-putus menandai ambang kategori aktif</span>
                    </div>
                @endif

                <script type="application/json" data-utilization-chart>
                    {!! json_encode($chartPayload, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!}
                </script>
            </section>
        </div>
    @endif
</div>
