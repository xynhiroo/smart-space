@extends('layouts.admin', ['title' => 'Dashboard Analitik'])

@section('content')
    <div
        class="space-y-6"
        x-data="{
            periode: '{{ $periodeAktif }}',
            loadingData: false,
            reclassifying: false
        }"
    >
        {{-- Header Halaman & Aksi Klasifikasi Ulang --}}
        <div class="flex flex-col gap-4 border-b border-line pb-5 lg:flex-row lg:items-start lg:justify-between">
            <div class="space-y-2">
                <div class="flex flex-wrap items-center gap-2.5">
                    <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                        Dashboard Admin
                    </h1>
                    <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-gold bg-gold/45 px-2.5 py-1 text-xs font-semibold text-ink">
                        <svg class="h-3.5 w-3.5 shrink-0 text-ink" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Data simulasi</span>
                    </span>
                </div>
                <p class="text-sm text-primary/85 max-w-2xl">
                    Selamat datang, <span class="font-semibold text-ink">{{ auth('admin')->user()?->nama ?? 'Admin' }}</span>. Evaluasi pemanfaatan ruang kuliah dan laboratorium berdasarkan hasil sistem pakar terhadap jadwal akademik resmi.
                </p>
                <div class="flex flex-wrap items-center gap-x-4 gap-y-1 text-xs text-primary/75">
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
                    <x-button variant="secondary" size="md">
                        Kelola Ruangan
                    </x-button>
                </a>
            </div>
        </div>

        {{-- Bilah Filter Periode --}}
        <section aria-label="Filter periode analisis" class="rounded-[12px] border border-line bg-surface p-4 shadow-xs sm:p-5">
            <form
                method="GET"
                action="{{ route('admin.dashboard') }}"
                @submit="loadingData = true"
                class="space-y-4"
            >
                <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between">
                    <div class="flex flex-wrap items-center gap-2" role="group" aria-label="Pilihan rentang periode">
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
                                    @click="periode = '{{ $kode }}'"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 {{ $periodeAktif === $kode ? 'bg-primary text-surface shadow-xs' : 'border border-line bg-paper text-ink hover:bg-line/40' }}"
                                    @if ($periodeAktif === $kode) aria-current="true" @endif
                                >
                                    {{ $nama }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    @click="periode = 'kustom'"
                                    :class="periode === 'kustom' ? 'bg-primary text-surface shadow-xs' : 'border border-line bg-paper text-ink hover:bg-line/40'"
                                    class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] px-3.5 py-2 text-sm font-medium transition focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                                    :aria-expanded="(periode === 'kustom').toString()"
                                >
                                    {{ $nama }}
                                </button>
                            @endif
                        @endforeach
                    </div>

                    <p class="text-xs text-primary/75 tabular-nums">
                        Rentang aktif: <span class="font-medium text-ink">{{ $tanggalMulai }}</span> s.d. <span class="font-medium text-ink">{{ $tanggalSelesai }}</span>
                    </p>
                </div>

                {{-- Form Rentang Kustom --}}
                <div
                    x-show="periode === 'kustom'"
                    x-transition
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

        {{-- Indikator Loading (Skeleton) saat filter atau klasifikasi ulang sedang dikirim --}}
        <div
            x-show="loadingData || reclassifying"
            style="display: none;"
            aria-live="polite"
            aria-label="Memuat data analitik"
            class="space-y-4"
        >
            <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                <x-skeleton type="card" />
                <x-skeleton type="card" />
                <x-skeleton type="card" />
                <x-skeleton type="card" />
            </div>
            <div class="rounded-[12px] border border-line bg-surface p-5">
                <x-skeleton type="text" />
            </div>
        </div>

        {{-- Konten Utama Dashboard --}}
        <div x-show="!loadingData && !reclassifying" class="space-y-6">
            {{-- 4 Kartu Ringkasan Status --}}
            <section aria-label="Ringkasan status klasifikasi">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <x-stat-card
                        title="Total Sesi"
                        :value="number_format($ringkasan['total_sesi'], 0, ',', '.')"
                        subtitle="Seluruh sesi & episode tercatat"
                    />
                    <x-stat-card
                        title="Sesuai Jadwal"
                        :value="number_format($persenSesuaiJadwal, 1, ',', '.') . '%'"
                        :subtitle="number_format($ringkasan['sesuai_jadwal'], 0, ',', '.') . ' sesi berjalan normal'"
                        :trend="$hasData ? ['label' => $ringkasan['sesuai_jadwal'] . ' sesi', 'positive' => true] : null"
                    />
                    <x-stat-card
                        title="Kosong Meski Terjadwal"
                        :value="number_format($ringkasan['kosong_meski_terjadwal'], 0, ',', '.')"
                        :subtitle="number_format($persenKosongTerjadwal, 1, ',', '.') . '% dari total sesi tercatat'"
                        :trend="$ringkasan['kosong_meski_terjadwal'] > 0 ? ['label' => number_format($persenKosongTerjadwal, 1, ',', '.') . '%', 'positive' => false] : null"
                    />
                    <x-stat-card
                        title="Dipakai di Luar Jadwal"
                        :value="number_format($ringkasan['dipakai_di_luar_jadwal'], 0, ',', '.')"
                        subtitle="Episode perlu ditinjau admin"
                        :trend="$ringkasan['dipakai_di_luar_jadwal'] > 0 ? ['label' => 'Perlu ditinjau', 'positive' => false] : ['label' => 'Bersih', 'positive' => true]"
                    />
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
                {{-- Panel Jalur Waktu Matriks per Ruang per Hari (CSS Grid) --}}
                <section aria-labelledby="heading-matriks" class="rounded-[12px] border border-line bg-surface p-5 shadow-xs space-y-4">
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 id="heading-matriks" class="font-display text-lg font-semibold text-ink">
                                Jalur Waktu Matriks per Ruang per Hari
                            </h2>
                            <p class="text-xs text-primary/80">
                                Ringkasan status harian setiap ruangan pada periode terpilih. Geser ke samping bila jumlah hari melebihi lebar layar.
                            </p>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <x-status-badge status="sesuai_jadwal" size="sm" />
                            <x-status-badge status="kosong_meski_terjadwal" size="sm" />
                            <x-status-badge status="dipakai_di_luar_jadwal" size="sm" />
                        </div>
                    </div>

                    <div
                        tabindex="0"
                        role="region"
                        aria-labelledby="heading-matriks"
                        class="overflow-x-auto rounded-[8px] border border-line focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                    >
                        <div
                            class="grid min-w-max divide-y divide-line text-xs"
                            style="grid-template-columns: minmax(160px, 200px) repeat({{ count($matriksTanggal) }}, minmax(118px, 1fr));"
                        >
                            {{-- Header Tanggal --}}
                            <div class="contents font-semibold text-ink">
                                <div class="sticky left-0 z-10 border-r border-line bg-paper px-3.5 py-2.5 uppercase tracking-wider text-primary">
                                    Ruangan
                                </div>
                                @foreach ($matriksTanggal as $tgl)
                                    <div class="bg-paper px-2.5 py-2.5 text-center border-r border-line/60 last:border-r-0">
                                        <span class="block text-[11px] font-medium text-primary/75">{{ $tgl['day'] }}</span>
                                        <span class="block font-semibold text-ink tabular-nums">{{ $tgl['label'] }}</span>
                                    </div>
                                @endforeach
                            </div>

                            {{-- Baris Ruangan --}}
                            @foreach ($matriksBaris as $baris)
                                <div class="contents">
                                    <div class="sticky left-0 z-10 border-r border-line bg-surface px-3.5 py-3 flex flex-col justify-center">
                                        <span class="font-semibold text-ink">{{ $baris['nama_ruangan'] }}</span>
                                        @if ($baris['lokasi'])
                                            <span class="text-[11px] text-primary/70">{{ $baris['lokasi'] }}</span>
                                        @endif
                                    </div>

                                    @foreach ($matriksTanggal as $tgl)
                                        @php
                                            $sel = $baris['cells'][$tgl['date']] ?? ['status' => 'tanpa_sesi', 'count' => 0, 'detail' => 'Tidak ada sesi'];
                                        @endphp
                                        <div
                                            class="flex items-center justify-center border-r border-line/60 last:border-r-0 px-2 py-2.5 bg-surface"
                                            title="{{ $sel['detail'] }}"
                                        >
                                            @if ($sel['status'] === 'sesuai_jadwal')
                                                <span class="inline-flex items-center gap-1 rounded-[4px] border border-ok-text/20 bg-ok-bg px-2 py-1 text-[11px] font-medium text-ok-text">
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.857-9.809a.75.75 0 00-1.214-.882l-3.483 4.79-1.88-1.88a.75.75 0 10-1.06 1.061l2.5 2.5a.75.75 0 001.137-.089l4-5.5z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span>Sesuai</span>
                                                </span>
                                            @elseif ($sel['status'] === 'kosong_meski_terjadwal')
                                                <span class="inline-flex items-center gap-1 rounded-[4px] border border-warn-text/20 bg-warn-bg px-2 py-1 text-[11px] font-medium text-warn-text">
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span>Kosong</span>
                                                </span>
                                            @elseif ($sel['status'] === 'dipakai_di_luar_jadwal')
                                                <span class="inline-flex items-center gap-1 rounded-[4px] border border-bad-text/20 bg-bad-bg px-2 py-1 text-[11px] font-medium text-bad-text">
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" />
                                                    </svg>
                                                    <span>Luar Jadwal</span>
                                                </span>
                                            @else
                                                <span class="inline-flex items-center gap-1 rounded-[4px] border border-line bg-paper px-2 py-1 text-[11px] text-primary/65">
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
                    {{-- Panel Utilisasi per Ruang --}}
                    <section aria-labelledby="heading-utilisasi" class="xl:col-span-7 rounded-[12px] border border-line bg-surface p-5 shadow-xs space-y-4">
                        <div>
                            <h2 id="heading-utilisasi" class="font-display text-lg font-semibold text-ink">
                                Utilisasi per Ruang
                            </h2>
                            <p class="text-xs text-primary/80">
                                Perbandingan jam terjadwal dengan jam terpakai pada sesi resmi (Rendah 0–40%, Sedang 41–80%, Tinggi 81–100%).
                            </p>
                        </div>

                        <div
                            tabindex="0"
                            role="region"
                            aria-labelledby="heading-utilisasi"
                            class="overflow-x-auto rounded-[8px] border border-line focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                        >
                            <table class="min-w-full divide-y divide-line text-left text-sm text-ink">
                                <thead class="bg-paper text-xs font-semibold uppercase tracking-wider text-primary/90">
                                    <tr>
                                        <th scope="col" class="px-4 py-3">Ruangan</th>
                                        <th scope="col" class="px-4 py-3 text-right">Terjadwal</th>
                                        <th scope="col" class="px-4 py-3 text-right">Terpakai</th>
                                        <th scope="col" class="px-4 py-3 text-right">Selisih</th>
                                        <th scope="col" class="px-4 py-3">Kategori</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-line/70 bg-surface">
                                    @foreach ($utilisasiRuangan as $ruang)
                                        @php
                                            $jamTerjadwal = round($ruang['menit_terjadwal'] / 60, 1);
                                            $jamTerpakai = round($ruang['menit_terpakai'] / 60, 1);
                                            $selisihJam = round($ruang['selisih_menit'] / 60, 1);
                                        @endphp
                                        <tr class="hover:bg-paper/40 transition-colors">
                                            <td class="px-4 py-3 font-semibold text-ink">
                                                {{ $ruang['nama_ruangan'] }}
                                            </td>
                                            <td class="px-4 py-3 text-right tabular-nums text-ink/85">
                                                {{ number_format($jamTerjadwal, 1, ',', '.') }} jam
                                            </td>
                                            <td class="px-4 py-3 text-right tabular-nums text-ink">
                                                {{ number_format($jamTerpakai, 1, ',', '.') }} jam
                                            </td>
                                            <td class="px-4 py-3 text-right tabular-nums {{ $selisihJam > 0 ? 'text-warn-text font-medium' : 'text-ink/80' }}">
                                                {{ number_format($selisihJam, 1, ',', '.') }} jam
                                            </td>
                                            <td class="px-4 py-3">
                                                @if ($ruang['kategori'] !== null)
                                                    <x-utilization-badge :kategori="$ruang['kategori']" :pct="$ruang['utilisasi_pct']" />
                                                @else
                                                    <span class="inline-flex items-center rounded-[4px] border border-line bg-paper px-2.5 py-1 text-xs font-medium text-primary/70">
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
                    <section aria-labelledby="heading-tinjau" class="xl:col-span-5 rounded-[12px] border border-line bg-surface p-5 shadow-xs space-y-4">
                        <div class="flex items-start justify-between gap-3">
                            <div>
                                <h2 id="heading-tinjau" class="font-display text-lg font-semibold text-ink">
                                    Perlu Ditinjau
                                </h2>
                                <p class="text-xs text-primary/80">
                                    Episode pemakaian ruangan yang terdeteksi di luar jadwal akademik resmi.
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
                            <div class="space-y-3 max-h-[420px] overflow-y-auto pr-1">
                                @foreach ($episodeLuarJadwal as $ep)
                                    <article class="rounded-[8px] border border-bad-text/25 bg-paper/60 p-4 space-y-2">
                                        <div class="flex flex-wrap items-center justify-between gap-2">
                                            <h3 class="font-display text-sm font-semibold text-ink">
                                                {{ $ep['nama_ruangan'] }}
                                            </h3>
                                            <span class="inline-flex items-center gap-1 rounded-[4px] border border-line bg-surface px-2 py-0.5 text-[11px] font-semibold text-primary tabular-nums">
                                                Rule {{ $ep['rule_id'] }}
                                            </span>
                                        </div>

                                        <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-primary/85 tabular-nums">
                                            <span>{{ $ep['tanggal_label'] }}</span>
                                            <span aria-hidden="true">&bull;</span>
                                            <span>{{ $ep['waktu_mulai'] }} &ndash; {{ $ep['waktu_selesai'] }}</span>
                                            <span aria-hidden="true">&bull;</span>
                                            <strong class="text-ink">{{ $ep['durasi_menit'] }} menit</strong>
                                        </div>

                                        <p class="text-xs leading-relaxed text-ink/90">
                                            {{ $ep['penjelasan'] }}
                                        </p>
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
                <section aria-labelledby="heading-insight" class="lg:col-span-7 rounded-[12px] border border-line bg-surface p-5 shadow-xs space-y-3">
                    <h2 id="heading-insight" class="font-display text-lg font-semibold text-ink">
                        Kesimpulan Analisis
                    </h2>
                    <p class="text-sm leading-relaxed text-ink/90 tabular-nums">
                        {{ $insight['ringkasan_utama'] }}
                    </p>
                    @if ($insight['sorotan_utilisasi'])
                        <p class="text-sm leading-relaxed text-ink/85 tabular-nums">
                            {{ $insight['sorotan_utilisasi'] }}
                        </p>
                    @endif
                    <div class="rounded-[8px] border border-gold bg-gold/30 px-4 py-3 text-xs leading-relaxed text-ink">
                        <strong class="font-semibold">Catatan:</strong> {{ $insight['catatan_keterbatasan'] }}
                    </div>
                </section>

                {{-- Cara Membaca Hasil --}}
                <section aria-labelledby="heading-panduan" class="lg:col-span-5 rounded-[12px] border border-line bg-surface p-5 shadow-xs space-y-3">
                    <h2 id="heading-panduan" class="font-display text-lg font-semibold text-ink">
                        Cara Membaca Hasil
                    </h2>

                    <div class="space-y-2.5 text-xs text-ink/85">
                        <div>
                            <p class="font-semibold text-ink mb-1">Tiga Status Klasifikasi</p>
                            <ul class="space-y-1">
                                <li><strong class="text-ok-text">Sesuai Jadwal:</strong> Ruang terjadwal dan tercatat terisi memenuhi ambang minimal.</li>
                                <li><strong class="text-warn-text">Kosong Meski Terjadwal:</strong> Ruang terjadwal tetapi terisi kurang dari ambang minimal (20 menit).</li>
                                <li><strong class="text-bad-text">Dipakai di Luar Jadwal:</strong> Ruang terisi minimal 30 menit tanpa jadwal akademik aktif.</li>
                            </ul>
                        </div>

                        <div class="border-t border-line pt-2.5">
                            <p class="font-semibold text-ink mb-1">Tiga Kategori Utilisasi</p>
                            <p class="tabular-nums">
                                <strong class="text-bad-text">Rendah (0–40%)</strong>,
                                <strong class="text-warn-text">Sedang (41–80%)</strong>,
                                <strong class="text-ok-text">Tinggi (81–100%)</strong> — dihitung dari total menit terpakai dibagi total menit terjadwal resmi.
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
