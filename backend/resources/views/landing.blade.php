@php
    $jamSlots = range(7, 22);

    // Data ilustratif deterministik (10 ruang asli x jam 07.00-22.00; 17.00 = jeda)
    $ruangIlustrasi = [
        [
            'nama' => 'GU 604',
            'tipe' => 'Kelas',
            'sel' => [
                8 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 52 dari 60 menit terjadwal.'],
                9 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 55 dari 60 menit terjadwal.'],
                10 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 50 dari 60 menit terjadwal.'],
                13 => ['rule' => 'R02', 'status' => 'kosong_meski_terjadwal', 'label' => 'Kosong', 'teks' => 'Ruang terisi hanya 8 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.'],
                14 => ['rule' => 'R02', 'status' => 'kosong_meski_terjadwal', 'label' => 'Kosong', 'teks' => 'Ruang terisi hanya 10 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.'],
            ],
        ],
        [
            'nama' => 'GU 701',
            'tipe' => 'Lab Komputer',
            'sel' => [
                8 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 58 dari 60 menit terjadwal.'],
                9 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 56 dari 60 menit terjadwal.'],
                10 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 54 dari 60 menit terjadwal.'],
                11 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 50 dari 60 menit terjadwal.'],
                19 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 48 dari 60 menit terjadwal.'],
                20 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 46 dari 60 menit terjadwal.'],
            ],
        ],
        [
            'nama' => 'GU 702',
            'tipe' => 'Lab Komputer',
            'sel' => [
                9 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 51 dari 60 menit terjadwal.'],
                10 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 53 dari 60 menit terjadwal.'],
                14 => ['rule' => 'R02', 'status' => 'kosong_meski_terjadwal', 'label' => 'Kosong', 'featured' => true, 'teks' => 'Ruang terisi hanya 6 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.'],
                15 => ['rule' => 'R02', 'status' => 'kosong_meski_terjadwal', 'label' => 'Kosong', 'teks' => 'Ruang terisi hanya 5 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.'],
            ],
        ],
        [
            'nama' => 'GU 704',
            'tipe' => 'Kelas',
            'sel' => [
                7 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 45 dari 60 menit terjadwal.'],
                8 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 52 dari 60 menit terjadwal.'],
                15 => ['rule' => 'R03', 'status' => 'dipakai_di_luar_jadwal', 'label' => 'Luar Jadwal', 'teks' => 'Ruang terisi 42 menit di luar jadwal (15.05 sampai 15.47). Perlu ditinjau Admin.'],
                16 => ['rule' => 'R03', 'status' => 'dipakai_di_luar_jadwal', 'label' => 'Luar Jadwal', 'teks' => 'Ruang terisi 35 menit di luar jadwal (16.00 sampai 16.35). Perlu ditinjau Admin.'],
            ],
        ],
        [
            'nama' => 'GU 705',
            'tipe' => 'Kelas',
            'sel' => [
                10 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 54 dari 60 menit terjadwal.'],
                11 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 50 dari 60 menit terjadwal.'],
                18 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 49 dari 60 menit terjadwal.'],
                19 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 47 dari 60 menit terjadwal.'],
            ],
        ],
        [
            'nama' => 'GU 706',
            'tipe' => 'Lab Jaringan',
            'sel' => [
                8 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 57 dari 60 menit terjadwal.'],
                9 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 55 dari 60 menit terjadwal.'],
                13 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 48 dari 60 menit terjadwal.'],
                20 => ['rule' => 'R03', 'status' => 'dipakai_di_luar_jadwal', 'label' => 'Luar Jadwal', 'teks' => 'Ruang terisi 38 menit di luar jadwal (20.10 sampai 20.48). Perlu ditinjau Admin.'],
            ],
        ],
        [
            'nama' => 'GU 707',
            'tipe' => 'Lab Multimedia',
            'sel' => [
                11 => ['rule' => 'R02', 'status' => 'kosong_meski_terjadwal', 'label' => 'Kosong', 'teks' => 'Ruang terisi hanya 9 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.'],
                14 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 52 dari 60 menit terjadwal.'],
                15 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 51 dari 60 menit terjadwal.'],
                21 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 44 dari 60 menit terjadwal.'],
            ],
        ],
        [
            'nama' => 'GU 805',
            'tipe' => 'Studio',
            'sel' => [
                9 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 50 dari 60 menit terjadwal.'],
                10 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 49 dari 60 menit terjadwal.'],
                18 => ['rule' => 'R02', 'status' => 'kosong_meski_terjadwal', 'label' => 'Kosong', 'teks' => 'Ruang terisi hanya 7 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.'],
                19 => ['rule' => 'R02', 'status' => 'kosong_meski_terjadwal', 'label' => 'Kosong', 'teks' => 'Ruang terisi hanya 4 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.'],
            ],
        ],
        [
            'nama' => 'TA 10.3',
            'tipe' => 'Kelas',
            'sel' => [
                8 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 53 dari 60 menit terjadwal.'],
                13 => ['rule' => 'R02', 'status' => 'kosong_meski_terjadwal', 'label' => 'Kosong', 'teks' => 'Ruang terisi hanya 11 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.'],
                14 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 46 dari 60 menit terjadwal.'],
                19 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 48 dari 60 menit terjadwal.'],
            ],
        ],
        [
            'nama' => 'TA 11.5A',
            'tipe' => 'Open Space',
            'sel' => [
                10 => ['rule' => 'R03', 'status' => 'dipakai_di_luar_jadwal', 'label' => 'Luar Jadwal', 'teks' => 'Ruang terisi 45 menit di luar jadwal (10.05 sampai 10.50). Perlu ditinjau Admin.'],
                11 => ['rule' => 'R03', 'status' => 'dipakai_di_luar_jadwal', 'label' => 'Luar Jadwal', 'teks' => 'Ruang terisi 40 menit di luar jadwal (11.00 sampai 11.40). Perlu ditinjau Admin.'],
                15 => ['rule' => 'R01', 'status' => 'sesuai_jadwal', 'label' => 'Sesuai', 'teks' => 'Ruang terisi 50 dari 60 menit terjadwal.'],
                22 => ['rule' => 'R03', 'status' => 'dipakai_di_luar_jadwal', 'label' => 'Luar Jadwal', 'teks' => 'Ruang terisi 32 menit di luar jadwal (22.05 sampai 22.37). Perlu ditinjau Admin.'],
            ],
        ],
    ];

    $defaultCell = [
        'ruang' => 'GU 702',
        'jam' => '14.00–15.00',
        'rule' => 'R02',
        'status' => 'kosong_meski_terjadwal',
        'statusLabel' => 'Kosong Meski Terjadwal',
        'teks' => 'Ruang terisi hanya 6 menit dari 60 menit terjadwal. Ruang ini berpotensi dimanfaatkan kegiatan lain lewat peminjaman di TU.',
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-paper">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Smart Space &middot; Platform Analitik Pemanfaatan Ruang Bersama</title>

        <!-- Google Fonts: Newsreader (Landing Display) & Hanken Grotesk -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Hanken+Grotesk:ital,wght@0,400;0,500;0,600;1,400&family=Newsreader:ital,opsz,wght@0,6..72,400;0,6..72,500;0,6..72,600;1,6..72,400&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/landing.js'])
    </head>
    <body class="min-h-full flex flex-col bg-paper font-sans text-ink antialiased">
        {{-- Skip link aksesibilitas --}}
        <a
            href="#konten-utama"
            class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-[8px] focus:bg-ink focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-surface"
        >
            Langsung ke konten utama
        </a>

        {{-- Navigasi Atas --}}
        <header class="border-b border-line bg-paper">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="flex min-h-[44px] items-center gap-3 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-[8px]">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-[6px] border border-ink bg-ink text-surface font-editorial text-lg font-medium">
                        S
                    </span>
                    <span class="leading-tight">
                        <span class="block font-editorial text-lg font-medium tracking-tight text-ink">Smart Space</span>
                        <span class="block text-xs text-muted">Politeknik Negeri Batam</span>
                    </span>
                </a>

                <nav aria-label="Akses Portal" class="flex items-center gap-2.5 sm:gap-3">
                    <a
                        href="{{ route('mahasiswa.login') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] border border-line bg-surface px-3.5 py-2 text-sm font-medium text-ink transition hover:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Masuk Mahasiswa
                    </a>
                    <a
                        href="{{ route('admin.login') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-[8px] border border-primary bg-primary px-3.5 py-2 text-sm font-medium text-surface transition hover:bg-ink hover:border-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        Portal Admin
                    </a>
                </nav>
            </div>
        </header>

        <main id="konten-utama" class="flex-1">
            {{-- Bagian 1: Pembuka Editorial --}}
            <section class="mx-auto max-w-6xl px-4 pt-12 pb-10 sm:px-6 lg:px-8 lg:pt-16 lg:pb-12">
                <div class="max-w-4xl space-y-6">
                    <h1 class="font-editorial text-4xl font-medium tracking-[-0.025em] text-ink leading-[1.08] sm:text-5xl lg:text-[3.5rem] text-balance">
                        Pemantauan Kesesuaian Jadwal dan Okupansi Ruang Kampus
                    </h1>

                    <p class="max-w-[60ch] text-base leading-relaxed text-muted sm:text-lg">
                        Smart Space mencocokkan jadwal kuliah resmi dengan catatan okupansi harian untuk memetakan ruang yang terpakai sesuai jadwal, kosong saat terjadwal, atau terisi di luar jadwal.<sup class="ml-0.5 text-xs font-semibold text-primary"><a href="#catatan-1" class="underline decoration-line underline-offset-2 hover:text-ink">[1]</a></sup>
                    </p>

                    <div class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center">
                        <a
                            href="{{ route('mahasiswa.login') }}"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-[8px] border border-primary bg-primary px-5 py-2.5 text-sm font-medium text-surface transition hover:bg-ink hover:border-ink focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 sm:w-auto"
                        >
                            Masuk Mahasiswa
                        </a>
                        <a
                            href="{{ route('admin.login') }}"
                            class="inline-flex min-h-[44px] w-full items-center justify-center rounded-[8px] border border-line bg-surface px-5 py-2.5 text-sm font-medium text-ink transition hover:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2 sm:w-auto"
                        >
                            Portal Admin
                        </a>
                    </div>
                </div>
            </section>

            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <x-hairline-divider />
            </div>

            {{-- Bagian 2: Hero Jalur Waktu 10 Ruang x Jam 07-22 --}}
            <section
                aria-labelledby="judul-jalur-waktu"
                class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12"
                x-data="{
                    aktif: @js($defaultCell),
                    pilihSel(data) {
                        this.aktif = data;
                    }
                }"
                @landing:reveal-r02.window="pilihSel(@js($defaultCell))"
            >
                <div class="flex flex-col gap-4 pb-6 lg:flex-row lg:items-end lg:justify-between">
                    <div class="space-y-1.5">
                        <h2 id="judul-jalur-waktu" class="font-editorial text-2xl font-medium tracking-[-0.02em] text-ink sm:text-3xl">
                            Peta Jalur Waktu Harian
                        </h2>
                        <p class="max-w-[62ch] text-sm text-muted">
                            Arahkan kursor, fokuskan papan ketik, atau ketuk sel berwarna pada kisi untuk membaca aturan klasifikasi (<code class="font-mono text-xs text-ink">R01</code>, <code class="font-mono text-xs text-ink">R02</code>, <code class="font-mono text-xs text-ink">R03</code>).
                        </p>
                    </div>

                    {{-- Legenda ringkas 3 status + jeda --}}
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        <x-status-badge status="sesuai_jadwal" size="sm" />
                        <x-status-badge status="kosong_meski_terjadwal" size="sm" />
                        <x-status-badge status="dipakai_di_luar_jadwal" size="sm" />
                        <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-line bg-jeda-hatch px-2 py-0.5 text-xs text-muted">
                            <span>17.00 Jeda</span>
                        </span>
                    </div>
                </div>

                {{-- Panel Penjelasan Sel Aktif (Live Region) --}}
                <div
                    data-matrix-detail
                    aria-live="polite"
                    class="mb-4 flex flex-col gap-2 border border-line bg-surface px-4 py-3 sm:flex-row sm:items-center sm:justify-between"
                >
                    <div class="flex flex-wrap items-center gap-2.5 text-xs">
                        <span class="font-semibold text-ink tabular-nums" x-text="aktif.ruang + ' · ' + aktif.jam"></span>
                        <span class="rounded-[4px] border border-line bg-paper px-2 py-0.5 font-mono text-[11px] font-semibold text-ink" x-text="'Rule ' + aktif.rule"></span>
                        <span
                            class="rounded-[4px] px-2 py-0.5 font-medium"
                            :class="{
                                'bg-ok-bg text-ok-text border border-ok-text/20': aktif.status === 'sesuai_jadwal',
                                'bg-warn-bg text-warn-text border border-warn-text/25': aktif.status === 'kosong_meski_terjadwal',
                                'bg-bad-bg text-bad-text border border-bad-text/25': aktif.status === 'dipakai_di_luar_jadwal'
                            }"
                            x-text="aktif.statusLabel"
                        ></span>
                    </div>
                    <p class="text-xs leading-relaxed text-ink tabular-nums sm:text-right" x-text="aktif.teks"></p>
                </div>

                {{-- Matriks Jalur Waktu --}}
                <div
                    data-landing-matrix
                    tabindex="0"
                    role="region"
                    aria-label="Matriks jalur waktu ilustratif 10 ruangan dari pukul 07.00 sampai 23.00"
                    class="overflow-x-auto border border-line bg-surface focus:outline-none focus-visible:ring-2 focus-visible:ring-primary"
                >
                    <div class="min-w-[920px] divide-y divide-line text-xs">
                        {{-- Header Jam 07-22 --}}
                        <div class="grid bg-paper font-medium text-ink" style="grid-template-columns: 128px repeat(16, minmax(48px, 1fr));">
                            <div class="sticky left-0 z-10 border-r border-line bg-paper px-3 py-2.5 text-left font-semibold text-ink">
                                Ruang
                            </div>
                            @foreach ($jamSlots as $jam)
                                @php
                                    $jamLabel = str_pad((string) $jam, 2, '0', STR_PAD_LEFT);
                                    $isJeda = $jam === 17;
                                @endphp
                                <div class="border-r border-line/70 last:border-r-0 px-1 py-2.5 text-center tabular-nums {{ $isJeda ? 'bg-jeda-hatch text-muted font-semibold' : 'text-muted' }}">
                                    <span>{{ $jamLabel }}</span>
                                    @if ($isJeda)
                                        <span class="block text-[10px] font-medium text-muted">Jeda</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>

                        {{-- 10 Baris Ruangan --}}
                        @foreach ($ruangIlustrasi as $ruang)
                            <div
                                data-matrix-row
                                class="grid divide-x divide-line/70"
                                style="grid-template-columns: 128px repeat(16, minmax(48px, 1fr));"
                            >
                                <div class="sticky left-0 z-10 flex flex-col justify-center border-r border-line bg-surface px-3 py-2">
                                    <span class="font-semibold text-ink tabular-nums">{{ $ruang['nama'] }}</span>
                                    <span class="text-[11px] text-muted">{{ $ruang['tipe'] }}</span>
                                </div>

                                @foreach ($jamSlots as $jam)
                                    @php
                                        $jamMulai = str_pad((string) $jam, 2, '0', STR_PAD_LEFT) . '.00';
                                        $jamAkhir = str_pad((string) ($jam + 1), 2, '0', STR_PAD_LEFT) . '.00';
                                        $rentangJam = "{$jamMulai}–{$jamAkhir}";
                                        $sel = $ruang['sel'][$jam] ?? null;
                                        $isJeda = $jam === 17;
                                    @endphp

                                    @if ($isJeda)
                                        <div class="bg-jeda-hatch min-h-[44px]" aria-label="{{ $ruang['nama'] }} pukul 17.00 jeda pergantian sesi"></div>
                                    @elseif ($sel)
                                        @php
                                            $statusLabel = match ($sel['status']) {
                                                'sesuai_jadwal' => 'Sesuai Jadwal',
                                                'kosong_meski_terjadwal' => 'Kosong Meski Terjadwal',
                                                'dipakai_di_luar_jadwal' => 'Dipakai di Luar Jadwal',
                                            };
                                            $cellClasses = match ($sel['status']) {
                                                'sesuai_jadwal' => 'bg-ok-bg text-ok-text border-ok-text/30 hover:border-ok-text',
                                                'kosong_meski_terjadwal' => 'bg-warn-bg text-warn-text border-warn-text/35 pattern-r02-dots hover:border-warn-text',
                                                'dipakai_di_luar_jadwal' => 'bg-bad-bg text-bad-text border-bad-text/35 pattern-r03-hatch hover:border-bad-text',
                                            };
                                            $payload = [
                                                'ruang' => $ruang['nama'],
                                                'jam' => $rentangJam,
                                                'rule' => $sel['rule'],
                                                'status' => $sel['status'],
                                                'statusLabel' => $statusLabel,
                                                'teks' => $sel['teks'],
                                            ];
                                        @endphp
                                        <div class="p-1 flex items-stretch">
                                            <button
                                                type="button"
                                                @if (! empty($sel['featured'])) data-featured-r02 @endif
                                                @mouseenter="pilihSel(@js($payload))"
                                                @focus="pilihSel(@js($payload))"
                                                @click="pilihSel(@js($payload))"
                                                :class="aktif.ruang === '{{ $ruang['nama'] }}' && aktif.jam === '{{ $rentangJam }}' ? 'ring-2 ring-ink ring-offset-1' : ''"
                                                class="flex min-h-[44px] w-full flex-col items-center justify-center gap-0.5 rounded-[4px] border px-1 py-1 text-[10px] font-semibold transition focus:outline-none focus-visible:ring-2 focus-visible:ring-ink {{ $cellClasses }}"
                                                aria-label="{{ $ruang['nama'] }} pukul {{ $rentangJam }}, {{ $statusLabel }} ({{ $sel['rule'] }}): {{ $sel['teks'] }}"
                                            >
                                                @if ($sel['status'] === 'sesuai_jadwal')
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd" />
                                                    </svg>
                                                @elseif ($sel['status'] === 'kosong_meski_terjadwal')
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                                                    </svg>
                                                @else
                                                    <svg class="h-3.5 w-3.5 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm.75-13a.75.75 0 00-1.5 0v5c0 .414.336.75.75.75h4a.75.75 0 000-1.5h-3.25V5z" clip-rule="evenodd" />
                                                    </svg>
                                                @endif
                                                <span class="leading-none font-mono">{{ $sel['rule'] }}</span>
                                            </button>
                                        </div>
                                    @else
                                        <div class="min-h-[44px] bg-surface"></div>
                                    @endif
                                @endforeach
                            </div>
                        @endforeach
                    </div>
                </div>

                {{-- Alternatif teks untuk pembaca layar --}}
                <div class="sr-only">
                    <h3>Ringkasan Teks Peta Jalur Waktu Ilustratif</h3>
                    <p>
                        Contoh ilustrasi mencakup 10 ruangan (GU 604, GU 701, GU 702, GU 704, GU 705, GU 706, GU 707, GU 805, TA 10.3, TA 11.5A) dari pukul 07.00 hingga 23.00 dengan jeda pergantian sesi pada pukul 17.00. Sebagian besar sesi pagi dan malam berjalan sesuai jadwal (R01). Ruang GU 604, GU 702, GU 707, GU 805, dan TA 10.3 memiliki contoh slot kosong meski terjadwal (R02), sedangkan GU 704, GU 706, dan TA 11.5A menampilkan contoh pemakaian di luar jadwal resmi (R03) untuk ditinjau Admin.
                    </p>
                </div>

                <figure class="mt-3">
                    <figcaption class="text-xs text-muted">
                        Gambar 1. Contoh ilustrasi, data simulasi.
                    </figcaption>
                </figure>
            </section>

            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <x-hairline-divider />
            </div>

            {{-- Bagian 3: Daftar Definisi Status & Kategori Utilisasi --}}
            <section aria-label="Definisi status dan kategori utilisasi" class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8 lg:py-12">
                <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12">
                    {{-- Kolom Kiri: Tiga Status Klasifikasi --}}
                    <div class="lg:col-span-6 space-y-4">
                        <h2 class="font-editorial text-2xl font-medium tracking-[-0.02em] text-ink">
                            Tiga Status Klasifikasi
                        </h2>

                        <dl class="divide-y divide-line border-y border-line">
                            <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                <dt class="shrink-0">
                                    <x-status-badge status="sesuai_jadwal" size="sm" />
                                </dt>
                                <dd class="text-sm leading-relaxed text-ink sm:text-right max-w-sm">
                                    <span class="font-mono text-xs text-muted">R01 &middot;</span> Ruang terjadwal dan terisi memenuhi ambang minimal sesi.
                                </dd>
                            </div>

                            <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                <dt class="shrink-0">
                                    <x-status-badge status="kosong_meski_terjadwal" size="sm" />
                                </dt>
                                <dd class="text-sm leading-relaxed text-ink sm:text-right max-w-sm">
                                    <span class="font-mono text-xs text-muted">R02 &middot;</span> Ruang terjadwal tetapi okupansinya di bawah ambang minimal.
                                </dd>
                            </div>

                            <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                <dt class="shrink-0">
                                    <x-status-badge status="dipakai_di_luar_jadwal" size="sm" />
                                </dt>
                                <dd class="text-sm leading-relaxed text-ink sm:text-right max-w-sm">
                                    <span class="font-mono text-xs text-muted">R03 &middot;</span> Ruang terisi tanpa jadwal kuliah resmi sehingga perlu ditinjau Admin.
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Kolom Kanan: Tiga Kategori Utilisasi + Skala Garis --}}
                    <div class="lg:col-span-6 space-y-4">
                        <h2 class="font-editorial text-2xl font-medium tracking-[-0.02em] text-ink">
                            Tiga Kategori Utilisasi
                        </h2>

                        {{-- Skala Utilisasi Bergaris --}}
                        <div class="border border-line bg-surface p-4 space-y-2" aria-hidden="true">
                            <div class="grid grid-cols-10 h-2.5 border border-line overflow-hidden">
                                <div class="col-span-4 bg-bad-bg border-r border-line"></div>
                                <div class="col-span-4 bg-warn-bg border-r border-line"></div>
                                <div class="col-span-2 bg-ok-bg"></div>
                            </div>
                            <div class="flex justify-between text-[11px] font-medium text-muted tabular-nums">
                                <span>0%</span>
                                <span>40%</span>
                                <span>80%</span>
                                <span>100%</span>
                            </div>
                        </div>

                        <dl class="divide-y divide-line border-y border-line">
                            <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                <dt class="shrink-0">
                                    <x-utilization-badge kategori="rendah" />
                                </dt>
                                <dd class="text-sm text-ink tabular-nums sm:text-right">
                                    <strong class="font-semibold">0–40%</strong> &middot; Jam terpakai masih jauh di bawah kapasitas jadwal resmi.
                                </dd>
                            </div>

                            <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                <dt class="shrink-0">
                                    <x-utilization-badge kategori="sedang" />
                                </dt>
                                <dd class="text-sm text-ink tabular-nums sm:text-right">
                                    <strong class="font-semibold">41–80%</strong> &middot; Pemanfaatan ruang cukup aktif dengan celah jam kosong.
                                </dd>
                            </div>

                            <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between sm:gap-4">
                                <dt class="shrink-0">
                                    <x-utilization-badge kategori="tinggi" />
                                </dt>
                                <dd class="text-sm text-ink tabular-nums sm:text-right">
                                    <strong class="font-semibold">81–100%</strong> &middot; Ruang terpakai mendekati penuh sesuai jadwal akademik.
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </section>

            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <x-hairline-divider />
            </div>

            {{-- Bagian 4: Catatan Kaki Keterbatasan Data --}}
            <section aria-labelledby="judul-catatan" class="mx-auto max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
                <h2 id="judul-catatan" class="text-sm font-semibold text-ink mb-3">
                    Catatan Keterbatasan Data
                </h2>
                <ol class="list-decimal pl-5 space-y-2 text-xs leading-relaxed text-muted max-w-[75ch]">
                    <li id="catatan-1">
                        Data okupansi pada versi ini adalah <strong class="font-semibold text-ink">data simulasi</strong> untuk menguji perbandingan terhadap jadwal akademik resmi, tanpa perangkat keras lapangan atau kamera.
                    </li>
                    <li id="catatan-2">
                        Peminjaman ruangan insidental melalui Tata Usaha (TU) tidak selalu terbedakan langsung dari pemakaian tanpa izin sebelum dicocokkan dengan catatan PENRU oleh Admin.
                    </li>
                </ol>
            </section>
        </main>

        {{-- Footer --}}
        <footer class="border-t border-line bg-paper py-6 text-xs text-muted">
            <div class="mx-auto flex max-w-6xl flex-col items-start justify-between gap-2 px-4 sm:flex-row sm:items-center sm:px-6 lg:px-8">
                <p>&copy; 2026 Smart Space Analytics Platform &middot; PBLIF3-PD08</p>
                <p>Teknik Informatika &middot; Politeknik Negeri Batam</p>
            </div>
        </footer>
    </body>
</html>
