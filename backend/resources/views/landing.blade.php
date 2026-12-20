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
            'tipe' => 'Open Space / Lab',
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
            'tipe' => 'Open Space / Kelas',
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
            'tipe' => 'Open Space / Lab',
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
            'tipe' => 'Kelas / Riset',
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

    $btnMahasiswaClass = 'bg-[#3C507D] hover:bg-[#2C3D62] text-white font-medium rounded-lg h-11 px-5 inline-flex items-center justify-center gap-2 transition duration-200 motion-safe:active:scale-[0.98] focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]';
    $btnAdminClass = 'bg-[#112250] hover:bg-[#0B1635] text-white font-medium rounded-lg h-11 px-5 inline-flex items-center justify-center gap-2 border border-[#E0C58F]/20 transition duration-200 motion-safe:active:scale-[0.98] focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]';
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
            class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:rounded-lg focus:bg-ink focus:px-4 focus:py-2.5 focus:text-sm focus:font-medium focus:text-surface"
        >
            Langsung ke konten utama
        </a>

        {{-- 1. Header Navigasi (Sticky, Latar Paper + Scroll Progress Indicator Emas) --}}
        <header class="sticky top-0 z-40 border-b border-line bg-paper relative" x-data="{ mobileMenuOpen: false }">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3.5 sm:px-6 lg:px-8">
                <a href="{{ url('/') }}" class="flex min-h-[44px] items-center gap-3 rounded-lg focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]">
                    <svg class="h-10 w-10 shrink-0" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                        <polygon points="32,4 56,18 56,46 32,60 8,46 8,18" fill="#FFFFFF" stroke="#112250" stroke-width="2.5" stroke-linejoin="round" />
                        <path d="M32 4V14M8 18L18 24M56 18L46 24M8 46L18 40M56 46L46 40M32 60V50" stroke="#112250" stroke-width="1.6" stroke-linecap="round" />
                        <path d="M12 33L21 37L32 32L43 27L52 31" stroke="#3C507D" stroke-width="1.5" stroke-linecap="round" />
                        <circle cx="15" cy="34.5" r="2.1" fill="#3C507D" />
                        <circle cx="49" cy="29.5" r="2.1" fill="#3C507D" />
                        <path d="M32 13L45 20.5V26.5L32 19L23 24.2L45 36.8V45.5L32 53L19 45.5V39.5L32 47L41 41.8L19 29.2V20.5L32 13Z" fill="#3C507D" stroke="#112250" stroke-width="1.5" stroke-linejoin="round" />
                        <path d="M32 13L45 20.5M19 29.2L41 41.8M19 45.5L32 53" stroke="#E0C58F" stroke-width="2" stroke-linecap="round" />
                        <circle cx="24" cy="28" r="2.2" fill="#E0C58F" />
                        <circle cx="32" cy="33" r="2.4" fill="#E0C58F" />
                        <circle cx="40" cy="38" r="2.2" fill="#E0C58F" />
                    </svg>
                    <span class="leading-tight">
                        <span class="block font-editorial text-lg font-semibold tracking-tight text-ink">Smart Space</span>
                        <span class="block text-xs text-muted">Politeknik Negeri Batam</span>
                    </span>
                </a>

                {{-- Tautan Jangkar Halus (Desktop) --}}
                <nav aria-label="Navigasi Bagian Halaman" class="hidden lg:flex items-center gap-1 text-sm font-medium text-ink">
                    <a href="#tentang" class="inline-flex min-h-[44px] items-center rounded-lg px-3 hover:text-primary focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]">Tentang</a>
                    <a href="#simulasi" class="inline-flex min-h-[44px] items-center rounded-lg px-3 hover:text-primary focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]">Simulasi</a>
                    <a href="#fitur" class="inline-flex min-h-[44px] items-center rounded-lg px-3 hover:text-primary focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]">Fitur</a>
                    <a href="#pengembang" class="inline-flex min-h-[44px] items-center rounded-lg px-3 hover:text-primary focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]">Pengembang</a>
                </nav>

                {{-- Tombol Login Berpasangan (Desktop) --}}
                <div class="hidden lg:flex items-center gap-2.5">
                    <a href="{{ route('mahasiswa.login') }}" data-magnetic-btn class="{{ $btnMahasiswaClass }} text-sm px-5">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 12v5c3 2.5 9 2.5 12 0v-5" />
                        </svg>
                        <span>Masuk Portal Mahasiswa</span>
                    </a>
                    <a href="{{ route('admin.login') }}" data-magnetic-btn class="{{ $btnAdminClass }} text-sm px-5">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.5 12.5l1.8 1.8 3.5-3.8" />
                        </svg>
                        <span>Masuk Portal Admin</span>
                    </a>
                </div>

                {{-- Tombol Hamburger Menu (< lg) --}}
                <button
                    type="button"
                    class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-surface p-2 text-ink transition hover:border-[#112250] focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250] lg:hidden"
                    @click="mobileMenuOpen = !mobileMenuOpen"
                    :aria-expanded="mobileMenuOpen.toString()"
                    aria-controls="landing-mobile-menu"
                    aria-label="Buka menu navigasi"
                >
                    <svg
                        class="h-6 w-6 transition-transform duration-200"
                        :class="mobileMenuOpen ? 'rotate-90 scale-95' : 'rotate-0 scale-100'"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke="currentColor"
                        aria-hidden="true"
                    >
                        <path x-show="!mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                        <path x-show="mobileMenuOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" style="display: none;"/>
                    </svg>
                </button>
            </div>

            {{-- Panel Dropdown Mobile & Tablet (< lg) --}}
            <div
                id="landing-mobile-menu"
                x-show="mobileMenuOpen"
                x-transition:enter="transition ease-out duration-200"
                x-transition:enter-start="opacity-0 -translate-y-2"
                x-transition:enter-end="opacity-100 translate-y-0"
                x-transition:leave="transition ease-in duration-150"
                x-transition:leave-start="opacity-100 translate-y-0"
                x-transition:leave-end="opacity-0 -translate-y-2"
                @click.outside="mobileMenuOpen = false"
                style="display: none;"
                class="border-t border-line bg-surface px-4 py-4 shadow-md lg:hidden"
            >
                <nav aria-label="Navigasi Mobile" class="flex flex-col space-y-1 text-sm font-medium text-ink">
                    <a href="#tentang" @click="mobileMenuOpen = false" class="flex min-h-[44px] items-center rounded-[8px] px-3 hover:bg-paper hover:text-primary">Tentang</a>
                    <a href="#simulasi" @click="mobileMenuOpen = false" class="flex min-h-[44px] items-center rounded-[8px] px-3 hover:bg-paper hover:text-primary">Simulasi</a>
                    <a href="#fitur" @click="mobileMenuOpen = false" class="flex min-h-[44px] items-center rounded-[8px] px-3 hover:bg-paper hover:text-primary">Fitur</a>
                    <a href="#pengembang" @click="mobileMenuOpen = false" class="flex min-h-[44px] items-center rounded-[8px] px-3 hover:bg-paper hover:text-primary">Pengembang</a>
                </nav>
                <div class="mt-4 grid grid-cols-1 gap-2.5 border-t border-line pt-4 sm:grid-cols-2">
                    <a href="{{ route('mahasiswa.login') }}" class="{{ $btnMahasiswaClass }} w-full text-sm">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 12v5c3 2.5 9 2.5 12 0v-5" />
                        </svg>
                        <span>Masuk Portal Mahasiswa</span>
                    </a>
                    <a href="{{ route('admin.login') }}" class="{{ $btnAdminClass }} w-full text-sm">
                        <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.5 12.5l1.8 1.8 3.5-3.8" />
                        </svg>
                        <span>Masuk Portal Admin</span>
                    </a>
                </div>
            </div>

            {{-- Bilah Progres Baca ScrollTrigger --}}
            <div
                data-scroll-progress
                aria-hidden="true"
                class="pointer-events-none absolute bottom-0 left-0 right-0 h-[2.5px] origin-left scale-x-0 bg-[#E0C58F]"
            ></div>
        </header>

        <main id="konten-utama" class="flex-1">
            {{-- 1. Hero Section (Latar Paper) --}}
            <section class="bg-paper">
                <div class="mx-auto max-w-6xl px-4 pt-12 pb-14 sm:px-6 lg:px-8 lg:pt-16 lg:pb-16">
                    <div class="max-w-4xl space-y-6">
                        <h1 data-hero-stagger class="font-editorial text-4xl font-medium tracking-[-0.025em] text-ink leading-[1.08] sm:text-5xl lg:text-[3.5rem] text-balance">
                            Pemantauan Kesesuaian Jadwal dan Okupansi Ruang Kampus
                        </h1>

                        <div data-hero-stagger class="h-0.5 w-16 bg-[#E0C58F]" aria-hidden="true"></div>

                        <p data-hero-stagger class="max-w-[64ch] text-base leading-relaxed text-muted sm:text-lg">
                            Smart Space mencocokkan jadwal kuliah resmi Prodi Teknik Informatika dengan catatan okupansi harian per <span class="tabular-nums">10</span> menit untuk memetakan ruang yang terpakai sesuai jadwal, kosong saat terjadwal, atau terisi di luar jadwal.<sup class="ml-0.5 text-xs font-semibold text-primary"><a href="#catatan-1" class="underline decoration-line underline-offset-2 hover:text-ink">[1]</a></sup>
                        </p>

                        {{-- Pasangan Tombol Login Besar (Hero) --}}
                        <div data-hero-stagger class="flex flex-col gap-3 pt-1 sm:flex-row sm:items-center">
                            <a href="{{ route('mahasiswa.login') }}" data-magnetic-btn class="{{ $btnMahasiswaClass }} w-full sm:w-auto text-sm">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 12v5c3 2.5 9 2.5 12 0v-5" />
                                </svg>
                                <span>Masuk Portal Mahasiswa</span>
                            </a>
                            <a href="{{ route('admin.login') }}" data-magnetic-btn class="{{ $btnAdminClass }} w-full sm:w-auto text-sm">
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.5 12.5l1.8 1.8 3.5-3.8" />
                                </svg>
                                <span>Masuk Portal Admin</span>
                            </a>
                        </div>
                    </div>

                    {{-- Strip Fakta Kunci Tabular Bersekat Tipis + Number Counter --}}
                    <div data-hero-stagger class="mt-10 border border-line bg-surface">
                        <dl class="grid grid-cols-2 divide-x divide-y divide-line lg:grid-cols-4 lg:divide-y-0">
                            <div class="p-4 sm:p-5 space-y-1">
                                <dt class="text-xs text-muted">Ruangan Terpantau (Prodi IF)</dt>
                                <dd class="font-editorial text-2xl font-medium text-ink tabular-nums">
                                    <span data-count-target="10">10</span> Ruangan
                                </dd>
                            </div>
                            <div class="p-4 sm:p-5 space-y-1">
                                <dt class="text-xs text-muted">Jadwal Kuliah Resmi</dt>
                                <dd class="font-editorial text-2xl font-medium text-ink tabular-nums">
                                    <span data-count-target="102">102</span> Jadwal
                                </dd>
                            </div>
                            <div class="p-4 sm:p-5 space-y-1">
                                <dt class="text-xs text-muted">Slot Okupansi</dt>
                                <dd class="font-editorial text-2xl font-medium text-ink tabular-nums">
                                    <span data-count-target="10">10</span> Menit
                                </dd>
                            </div>
                            <div class="p-4 sm:p-5 space-y-1">
                                <dt class="text-xs text-muted">Klasifikasi Otomatis</dt>
                                <dd class="font-editorial text-2xl font-medium text-ink tabular-nums">
                                    <span data-count-target="3">3</span> Status
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </section>

            {{-- 2. Tentang Platform, Masalah, & Solusi (Latar Penuh Royal Blue #112250) --}}
            <section id="tentang" aria-labelledby="judul-tentang" class="scroll-mt-24 border-y border-white/15 bg-[#112250] text-white">
                <div data-reveal-section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                    <div class="mb-8 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div class="space-y-2">
                            <h2 id="judul-tentang" class="font-editorial text-2xl font-medium tracking-[-0.02em] text-white sm:text-3xl">
                                Tentang Platform, Masalah, dan Solusi
                            </h2>
                            <div class="h-0.5 w-14 bg-[#E0C58F]" aria-hidden="true"></div>
                            <p class="max-w-[65ch] text-sm text-white/85">
                                Konteks pengembangan sistem untuk audit pemanfaatan ruang kuliah dan laboratorium Program Studi Teknik Informatika.
                            </p>
                        </div>
                        <span class="inline-flex w-fit items-center rounded-[4px] bg-[#E0C58F] px-3 py-1 text-xs font-semibold text-[#112250]">
                            Sistem Pakar Forward Chaining
                        </span>
                    </div>

                    <div class="grid grid-cols-1 border border-white/15 bg-white/5 divide-y divide-white/15 lg:grid-cols-2 lg:divide-y-0 lg:divide-x">
                        <div class="p-6 sm:p-8 space-y-3">
                            <h3 class="font-editorial text-xl font-medium text-white">Latar Belakang &amp; Masalah</h3>
                            <p class="text-sm leading-relaxed text-white/85 max-w-[60ch]">
                                Dikembangkan sebagai kelanjutan dari inisiatif <strong class="font-semibold text-white">Eco-Light &amp; Space Optimizer</strong>. Pencatatan pemakaian ruang secara manual menyulitkan pengelola fasilitas membaca tingkat okupansi aktual, sehingga ruang terjadwal yang kosong berisiko menimbulkan pemborosan energi listrik dan pendingin ruangan (AC).
                            </p>
                        </div>

                        <div class="p-6 sm:p-8 space-y-3">
                            <h3 class="font-editorial text-xl font-medium text-white">Solusi Smart Space</h3>
                            <p class="text-sm leading-relaxed text-white/85 max-w-[60ch]">
                                Platform mencocokkan <span class="tabular-nums font-semibold text-white">102</span> jadwal resmi dengan log okupansi biner per <span class="tabular-nums font-semibold text-white">10</span> menit menggunakan mesin sistem pakar <em class="not-italic font-semibold text-white">forward chaining</em> (<code class="font-mono text-xs text-white">R01–R03</code>) tanpa perangkat keras pemantau/IoT tambahan maupun fitur reservasi ruang.
                            </p>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 3. Peta Jalur Waktu Harian (Latar Surface #FFFFFF) --}}
            <section
                id="simulasi"
                aria-labelledby="judul-jalur-waktu"
                class="scroll-mt-24 border-b border-line bg-surface"
                x-data="{
                    aktif: @js($defaultCell),
                    ruleExpanded: false,
                    pilihSel(data) {
                        this.aktif = data;
                        window.dispatchEvent(new CustomEvent('landing:cell-changed'));
                    }
                }"
                @landing:reveal-r02.window="pilihSel(@js($defaultCell))"
            >
                <div data-reveal-section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                    <div class="flex flex-col gap-4 pb-6 lg:flex-row lg:items-end lg:justify-between">
                        <div class="space-y-2">
                            <h2 id="judul-jalur-waktu" class="font-editorial text-2xl font-medium tracking-[-0.02em] text-ink sm:text-3xl">
                                Peta Jalur Waktu Harian
                            </h2>
                            <div class="h-0.5 w-14 bg-[#E0C58F]" aria-hidden="true"></div>
                            <p class="max-w-[62ch] text-sm text-muted">
                                Arahkan kursor, fokuskan papan ketik, atau ketuk sel berwarna pada kisi pukul <span class="tabular-nums">07.00–22.00</span> WIB untuk membaca aturan klasifikasi (<code class="font-mono text-xs text-ink">R01</code>, <code class="font-mono text-xs text-ink">R02</code>, <code class="font-mono text-xs text-ink">R03</code>).
                            </p>
                        </div>

                        {{-- Legenda ringkas 3 status + jeda --}}
                        <div class="flex flex-wrap items-center gap-2 text-xs">
                            <x-status-badge status="sesuai_jadwal" size="sm" />
                            <x-status-badge status="kosong_meski_terjadwal" size="sm" />
                            <x-status-badge status="dipakai_di_luar_jadwal" size="sm" />
                            <span class="inline-flex items-center gap-1.5 rounded-[4px] border border-line bg-jeda-hatch px-2 py-0.5 text-xs text-muted tabular-nums">
                                <span>17.00 Jeda</span>
                            </span>
                        </div>
                    </div>

                    {{-- Panel Penjelasan Sel Aktif (Live Region + Expanding Detail) --}}
                    <div
                        data-matrix-detail
                        aria-live="polite"
                        class="mb-4 border border-line bg-paper/50"
                    >
                        <div class="flex flex-col gap-2 px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex flex-wrap items-center gap-2.5 text-xs">
                                <span class="font-semibold text-ink tabular-nums" x-text="aktif.ruang + ' · ' + aktif.jam"></span>
                                <span class="rounded-[4px] border border-line bg-surface px-2 py-0.5 font-mono text-[11px] font-semibold text-ink tabular-nums" x-text="'Rule ' + aktif.rule"></span>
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
                            <div class="flex items-center gap-3">
                                <p class="text-xs leading-relaxed text-ink tabular-nums sm:text-right" x-text="aktif.teks"></p>
                                <button
                                    type="button"
                                    @click="ruleExpanded = !ruleExpanded"
                                    :aria-expanded="ruleExpanded.toString()"
                                    class="inline-flex min-h-[36px] shrink-0 items-center gap-1 rounded-[6px] border border-line bg-surface px-2.5 py-1 text-[11px] font-medium text-ink transition hover:border-primary focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                                >
                                    <span x-text="ruleExpanded ? 'Tutup aturan' : 'Detail aturan'"></span>
                                    <svg class="h-3.5 w-3.5 transition-transform duration-200" :class="ruleExpanded ? 'rotate-180' : 'rotate-0'" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                    </svg>
                                </button>
                            </div>
                        </div>

                        <div class="expand-grid" :data-open="ruleExpanded ? 'true' : 'false'">
                            <div class="overflow-hidden">
                                <div class="border-t border-line bg-surface px-4 py-3 text-xs text-muted leading-relaxed">
                                    <span x-show="aktif.rule === 'R01'">
                                        <strong class="text-ink">Aturan R01 (Sesuai Jadwal):</strong> Ruang memiliki jadwal kuliah aktif pada slot jam tersebut dan okupansi simulasi mencapai ambang minimal sesi (<span class="tabular-nums">&ge; 20 menit</span>).
                                    </span>
                                    <span x-show="aktif.rule === 'R02'" style="display: none;">
                                        <strong class="text-ink">Aturan R02 (Kosong Meski Terjadwal):</strong> Ruang terjadwal resmi tetapi okupansi berada di bawah ambang minimal (<span class="tabular-nums">&lt; 20 menit</span>), sehingga dapat dialihkan untuk kegiatan lain melalui Tata Usaha (TU).
                                    </span>
                                    <span x-show="aktif.rule === 'R03'" style="display: none;">
                                        <strong class="text-ink">Aturan R03 (Dipakai di Luar Jadwal):</strong> Terdeteksi okupansi berkelanjutan (<span class="tabular-nums">&ge; 30 menit</span>) di luar jadwal kuliah resmi; Admin akan mencocokkannya dengan catatan peminjaman PENRU.
                                    </span>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Matriks Jalur Waktu --}}
                    <div
                        data-landing-matrix
                        tabindex="0"
                        role="region"
                        aria-label="Matriks jalur waktu ilustratif 10 ruangan dari pukul 07.00 sampai 23.00 WIB"
                        class="overflow-x-auto border border-line bg-surface focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                    >
                        <div class="min-w-[920px] divide-y divide-line text-xs">
                            {{-- Header Jam 07-22 --}}
                            <div class="grid bg-paper font-medium text-ink" style="grid-template-columns: 140px repeat(16, minmax(48px, 1fr));">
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
                                    style="grid-template-columns: 140px repeat(16, minmax(48px, 1fr));"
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
                                                    class="flex min-h-[44px] w-full flex-col items-center justify-center gap-0.5 rounded-[4px] border px-1 py-1 text-[10px] font-semibold transition focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250] {{ $cellClasses }}"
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
                                                    <span class="leading-none font-mono tabular-nums">{{ $sel['rule'] }}</span>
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
                            Contoh ilustrasi mencakup 10 ruangan (GU 604, GU 701, GU 702, GU 704, GU 705, GU 706, GU 707, GU 805, TA 10.3, TA 11.5A) dari pukul 07.00 hingga 23.00 WIB dengan jeda pergantian sesi pada pukul 17.00. Sebagian besar sesi pagi dan malam berjalan sesuai jadwal (R01). Ruang GU 604, GU 702, GU 707, GU 805, dan TA 10.3 memiliki contoh slot kosong meski terjadwal (R02), sedangkan GU 704, GU 706, dan TA 11.5A menampilkan contoh pemakaian di luar jadwal resmi (R03) untuk ditinjau Admin.
                        </p>
                    </div>

                    <figure class="mt-3">
                        <figcaption class="text-xs text-muted">
                            Gambar 1. Contoh ilustrasi, data simulasi.
                        </figcaption>
                    </figure>
                </div>
            </section>

            {{-- 4. Fitur Utama Platform (Latar Paper #F5F0E9 + Panel Surface dengan Mouse Spotlight) --}}
            <section id="fitur" aria-labelledby="judul-fitur" class="scroll-mt-24 border-b border-line bg-paper">
                <div data-reveal-section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                    <div class="mb-6 space-y-2">
                        <h2 id="judul-fitur" class="font-editorial text-2xl font-medium tracking-[-0.02em] text-ink sm:text-3xl">
                            Fitur Utama Platform
                        </h2>
                        <div class="h-0.5 w-14 bg-[#E0C58F]" aria-hidden="true"></div>
                        <p class="max-w-[65ch] text-sm text-muted">
                            Kemampuan sistem dipisahkan sesuai peran operasional pengelola fasilitas dan kebutuhan informasi mahasiswa.
                        </p>
                    </div>

                    <div class="grid grid-cols-1 border border-line bg-surface divide-y divide-line lg:grid-cols-2 lg:divide-y-0 lg:divide-x">
                        {{-- Panel Admin & Pengelola (Mouse Spotlight) --}}
                        <div
                            data-spotlight-card
                            style="--spot-x: 50%; --spot-y: 50%; --spot-opacity: 0;"
                            class="relative overflow-hidden p-6 sm:p-8 space-y-4"
                        >
                            <div
                                aria-hidden="true"
                                class="pointer-events-none absolute inset-0 transition-opacity duration-300"
                                style="opacity: var(--spot-opacity); background: radial-gradient(360px circle at var(--spot-x) var(--spot-y), rgba(224, 197, 143, 0.16), transparent 65%);"
                            ></div>
                            <div class="relative z-10 space-y-4">
                                <div class="flex items-center justify-between border-b border-line pb-3">
                                    <h3 class="font-editorial text-xl font-medium text-ink">Admin &amp; Pengelola Fasilitas</h3>
                                    <span class="rounded-[4px] border border-[#E0C58F] bg-[#E0C58F]/35 px-2.5 py-0.5 text-xs font-semibold text-[#112250]">Portal Admin</span>
                                </div>
                                <ul class="divide-y divide-line text-sm text-ink">
                                    <li class="py-2.5">Klasifikasi otomatis status sesi (<code class="font-mono text-xs tabular-nums">R01–R03</code>) oleh sistem pakar.</li>
                                    <li class="py-2.5">Perhitungan tingkat utilisasi ruangan (Rendah <span class="tabular-nums">0–40%</span>, Sedang <span class="tabular-nums">41–80%</span>, Tinggi <span class="tabular-nums">81–100%</span>).</li>
                                    <li class="py-2.5">Dashboard analitik dengan matriks harian dan daftar sorotan pemakaian di luar jadwal (pencocokan PENRU).</li>
                                    <li class="py-2.5">Pengaturan ambang batas evaluasi, impor jadwal <code class="font-mono text-xs">.xlsx</code>, serta ekspor laporan PDF dan Excel.</li>
                                </ul>
                            </div>
                        </div>

                        {{-- Panel Mahasiswa (Mouse Spotlight) --}}
                        <div
                            data-spotlight-card
                            style="--spot-x: 50%; --spot-y: 50%; --spot-opacity: 0;"
                            class="relative overflow-hidden p-6 sm:p-8 space-y-4"
                        >
                            <div
                                aria-hidden="true"
                                class="pointer-events-none absolute inset-0 transition-opacity duration-300"
                                style="opacity: var(--spot-opacity); background: radial-gradient(360px circle at var(--spot-x) var(--spot-y), rgba(60, 80, 125, 0.09), transparent 65%);"
                            ></div>
                            <div class="relative z-10 space-y-4">
                                <div class="flex items-center justify-between border-b border-line pb-3">
                                    <h3 class="font-editorial text-xl font-medium text-ink">Mahasiswa</h3>
                                    <span class="rounded-[4px] border border-line bg-paper px-2.5 py-0.5 text-xs font-semibold text-[#112250]">Portal Mahasiswa</span>
                                </div>
                                <ul class="divide-y divide-line text-sm text-ink">
                                    <li class="py-2.5">Pengecekan cepat status ketersediaan ruang (<strong class="font-semibold">Kosong</strong> atau <strong class="font-semibold">Terisi</strong>) sebelum menuju lokasi.</li>
                                    <li class="py-2.5">Panduan akses langsung untuk ruang <em class="not-italic font-medium">open-space</em> (<span class="tabular-nums font-medium">GU 701</span>, <span class="tabular-nums font-medium">GU 705</span>, <span class="tabular-nums font-medium">GU 707</span>).</li>
                                    <li class="py-2.5">Arahan prosedur peminjaman ruang kelas reguler dan laboratorium melalui Tata Usaha (TU) dan PENRU.</li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- 5. Definisi Status, Kategori Utilisasi, & Catatan Keterbatasan Data (Latar Surface #FFFFFF) --}}
            <section aria-label="Definisi status dan kategori utilisasi" class="bg-surface">
                <div data-reveal-section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                    <div class="grid grid-cols-1 gap-10 lg:grid-cols-12 lg:gap-12">
                        {{-- Kolom Kiri: Tiga Status Klasifikasi --}}
                        <div class="lg:col-span-6 space-y-4">
                            <div class="space-y-2">
                                <h2 class="font-editorial text-2xl font-medium tracking-[-0.02em] text-ink">
                                    Tiga Status Klasifikasi
                                </h2>
                                <div class="h-0.5 w-12 bg-[#E0C58F]" aria-hidden="true"></div>
                            </div>

                            <dl class="divide-y divide-line border-y border-line">
                                <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                    <dt class="shrink-0">
                                        <x-status-badge status="sesuai_jadwal" size="sm" />
                                    </dt>
                                    <dd class="text-sm leading-relaxed text-ink sm:text-right max-w-sm">
                                        <span class="font-mono text-xs text-muted tabular-nums">R01 &middot;</span> Ruang terjadwal dan terisi memenuhi ambang minimal sesi.
                                    </dd>
                                </div>

                                <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                    <dt class="shrink-0">
                                        <x-status-badge status="kosong_meski_terjadwal" size="sm" />
                                    </dt>
                                    <dd class="text-sm leading-relaxed text-ink sm:text-right max-w-sm">
                                        <span class="font-mono text-xs text-muted tabular-nums">R02 &middot;</span> Ruang terjadwal tetapi okupansinya di bawah ambang minimal.
                                    </dd>
                                </div>

                                <div class="py-4 flex flex-col gap-2 sm:flex-row sm:items-start sm:justify-between sm:gap-4">
                                    <dt class="shrink-0">
                                        <x-status-badge status="dipakai_di_luar_jadwal" size="sm" />
                                    </dt>
                                    <dd class="text-sm leading-relaxed text-ink sm:text-right max-w-sm">
                                        <span class="font-mono text-xs text-muted tabular-nums">R03 &middot;</span> Ruang terisi tanpa jadwal kuliah resmi sehingga perlu ditinjau Admin.
                                    </dd>
                                </div>
                            </dl>
                        </div>

                        {{-- Kolom Kanan: Tiga Kategori Utilisasi + Skala Garis --}}
                        <div class="lg:col-span-6 space-y-4">
                            <div class="space-y-2">
                                <h2 class="font-editorial text-2xl font-medium tracking-[-0.02em] text-ink">
                                    Tiga Kategori Utilisasi
                                </h2>
                                <div class="h-0.5 w-12 bg-[#E0C58F]" aria-hidden="true"></div>
                            </div>

                            {{-- Bilah Skala Utilisasi Bergaris --}}
                            <div class="border border-line bg-paper/50 p-4 space-y-2" aria-hidden="true">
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

                    {{-- Catatan Keterbatasan Data Bernomor --}}
                    <div class="mt-10 border-l-4 border-[#E0C58F] bg-[#E0C58F]/18 px-5 py-4 text-[#112250]">
                        <h3 id="judul-catatan" class="text-sm font-semibold text-[#112250] mb-2.5">
                            Catatan Keterbatasan Data Simulasi
                        </h3>
                        <ol class="list-decimal pl-5 space-y-1.5 text-xs leading-relaxed text-[#112250] max-w-[75ch]">
                            <li id="catatan-1">
                                Data okupansi pada versi ini adalah <strong class="font-semibold text-[#112250]">data simulasi</strong> untuk pengujian perbandingan terhadap jadwal akademik resmi, tanpa perangkat keras lapangan atau kamera.
                            </li>
                            <li id="catatan-2">
                                Peminjaman ruangan insidental melalui Tata Usaha (TU) tidak terbedakan otomatis pada log mentah tanpa pencocokan data PENRU oleh Admin.
                            </li>
                        </ol>
                    </div>
                </div>
            </section>

            {{-- 6. Tim Pengembang & Identitas Akademik (Latar Penuh Sapphire #3C507D) --}}
            <section id="pengembang" aria-labelledby="judul-pengembang" class="scroll-mt-24 border-y border-[#E0C58F]/35 bg-[#3C507D] text-white">
                <div data-reveal-section class="mx-auto max-w-6xl px-4 py-14 sm:px-6 lg:px-8">
                    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div class="space-y-2">
                            <h2 id="judul-pengembang" class="font-editorial text-2xl font-medium tracking-[-0.02em] text-white sm:text-3xl">
                                Tim Pengembang &amp; Identitas Akademik
                            </h2>
                            <div class="h-0.5 w-14 bg-[#E0C58F]" aria-hidden="true"></div>
                            <p class="max-w-[65ch] text-sm text-white/85">
                                Pelaksana Proyek Berbasis Masalah (PBL) Program Studi Teknik Informatika, Politeknik Negeri Batam.
                            </p>
                        </div>
                        <span class="inline-flex w-fit items-center rounded-[4px] bg-[#E0C58F] px-3 py-1 font-mono text-xs font-semibold text-[#112250] tabular-nums">
                            PBLIF3-PD08
                        </span>
                    </div>

                    <div class="border border-[#E0C58F]/35 bg-[#112250]/35">
                        <dl class="divide-y divide-[#E0C58F]/35 text-sm">
                            <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-12 sm:gap-4">
                                <dt class="font-medium text-white/85 sm:col-span-4">Tim Pengembang</dt>
                                <dd class="text-white sm:col-span-8 space-y-1">
                                    <p>Rangga Surya Saputra (<span class="tabular-nums font-semibold">3312501036</span>)</p>
                                    <p>Muradika Laksamana Putra (<span class="tabular-nums font-semibold">3312501059</span>)</p>
                                </dd>
                            </div>
                            <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-12 sm:gap-4">
                                <dt class="font-medium text-white/85 sm:col-span-4">Manajer Proyek / Klien</dt>
                                <dd class="text-white sm:col-span-8">Yeni Rokhayati, S.Si., M.Sc.</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-12 sm:gap-4">
                                <dt class="font-medium text-white/85 sm:col-span-4">Dosen Pengampu Agile (IF314)</dt>
                                <dd class="text-white sm:col-span-8">Agung Riyadi, S.Si., M.Kom.</dd>
                            </div>
                            <div class="grid grid-cols-1 gap-1 px-5 py-4 sm:grid-cols-12 sm:gap-4">
                                <dt class="font-medium text-white/85 sm:col-span-4">Afiliasi &amp; Kode Proyek</dt>
                                <dd class="text-white sm:col-span-8 tabular-nums">
                                    Program Studi Teknik Informatika, Politeknik Negeri Batam &middot; <span class="font-semibold">PBLIF3-PD08</span> (Tahun Akademik 2026/2027)
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>
            </section>

            {{-- 7. CTA Penutup (Latar Quicksand #E0C58F) --}}
            <section aria-labelledby="judul-cta-penutup" class="bg-[#E0C58F] text-[#112250]">
                <div data-reveal-section class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8 flex flex-col gap-6 lg:flex-row lg:items-center lg:justify-between">
                    <div class="max-w-xl space-y-2">
                        <h2 id="judul-cta-penutup" class="font-editorial text-2xl font-medium tracking-[-0.02em] text-[#112250] sm:text-3xl text-balance">
                            Siap Memantau Ketersediaan dan Pemanfaatan Ruang Kampus?
                        </h2>
                        <p class="text-sm text-[#112250]/85">
                            Pilih portal sesuai peran Anda untuk melihat status ruang atau meninjau hasil klasifikasi analitik.
                        </p>
                    </div>

                    <div class="flex flex-col gap-3 sm:flex-row sm:items-center shrink-0">
                        <a href="{{ route('mahasiswa.login') }}" data-magnetic-btn class="{{ $btnMahasiswaClass }} w-full sm:w-auto text-sm">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 14l9-5-9-5-9 5 9 5z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 12v5c3 2.5 9 2.5 12 0v-5" />
                            </svg>
                            <span>Masuk Portal Mahasiswa</span>
                        </a>
                        <a href="{{ route('admin.login') }}" data-magnetic-btn class="{{ $btnAdminClass }} w-full sm:w-auto text-sm">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 3l7 4v5c0 4.5-3 8.2-7 9-4-.8-7-4.5-7-9V7l7-4z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9.5 12.5l1.8 1.8 3.5-3.8" />
                            </svg>
                            <span>Masuk Portal Admin</span>
                        </a>
                    </div>
                </div>
            </section>
        </main>

        {{-- 8. Footer Resmi 4 Kolom (Latar Royal Blue #112250) --}}
        <footer class="border-t border-[#E0C58F]/30 bg-[#112250] text-white">
            <div class="mx-auto max-w-6xl px-4 py-12 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-8 sm:grid-cols-2 lg:grid-cols-4">
                    {{-- Kolom 1: Identitas --}}
                    <div class="space-y-3">
                        <div class="flex items-center gap-2.5">
                            <svg class="h-9 w-9 shrink-0" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                                <polygon points="32,4 56,18 56,46 32,60 8,46 8,18" fill="#FFFFFF" stroke="#E0C58F" stroke-width="2.2" stroke-linejoin="round" />
                                <path d="M32 13L45 20.5V26.5L32 19L23 24.2L45 36.8V45.5L32 53L19 45.5V39.5L32 47L41 41.8L19 29.2V20.5L32 13Z" fill="#3C507D" stroke="#112250" stroke-width="1.5" stroke-linejoin="round" />
                                <path d="M32 13L45 20.5M19 29.2L41 41.8M19 45.5L32 53" stroke="#E0C58F" stroke-width="2" stroke-linecap="round" />
                            </svg>
                            <span class="font-editorial text-lg font-semibold text-white">Smart Space</span>
                        </div>
                        <p class="text-xs leading-relaxed text-white/80">
                            Platform analitik pemanfaatan ruang kuliah dan laboratorium Program Studi Teknik Informatika Politeknik Negeri Batam.
                        </p>
                        <span class="inline-flex items-center rounded-[4px] bg-[#E0C58F] px-2.5 py-0.5 font-mono text-[11px] font-semibold text-[#112250] tabular-nums">
                            PBLIF3-PD08
                        </span>
                    </div>

                    {{-- Kolom 2: Navigasi --}}
                    <div class="space-y-3">
                        <h3 class="text-xs font-semibold text-white">Navigasi</h3>
                        <ul class="space-y-2 text-xs text-white/80">
                            <li><a href="#tentang" class="hover:text-white hover:underline">Tentang Platform</a></li>
                            <li><a href="#simulasi" class="hover:text-white hover:underline">Simulasi Jalur Waktu</a></li>
                            <li><a href="#fitur" class="hover:text-white hover:underline">Fitur Utama</a></li>
                            <li><a href="#pengembang" class="hover:text-white hover:underline">Tim Pengembang</a></li>
                        </ul>
                    </div>

                    {{-- Kolom 3: Akses Portal --}}
                    <div class="space-y-3">
                        <h3 class="text-xs font-semibold text-white">Akses Portal</h3>
                        <ul class="space-y-2 text-xs text-white/80">
                            <li><a href="{{ route('mahasiswa.login') }}" class="hover:text-white hover:underline">Portal Mahasiswa</a></li>
                            <li><a href="{{ route('admin.login') }}" class="hover:text-white hover:underline">Portal Admin</a></li>
                            <li><a href="#fitur" class="hover:text-white hover:underline">Aturan Akses Ruang</a></li>
                        </ul>
                    </div>

                    {{-- Kolom 4: Institusi --}}
                    <div class="space-y-3">
                        <h3 class="text-xs font-semibold text-white">Institusi</h3>
                        <address class="not-italic text-xs leading-relaxed text-white/80 tabular-nums">
                            Program Studi Teknik Informatika<br>
                            Politeknik Negeri Batam<br>
                            Jl. Ahmad Yani, Batam Kota 29461
                        </address>
                    </div>
                </div>

                {{-- Baris Bawah --}}
                <div class="mt-10 flex flex-col items-start justify-between gap-2 border-t border-white/15 pt-6 text-xs text-white/80 sm:flex-row sm:items-center">
                    <p>&copy; 2026 Smart Space Analytics Platform &middot; <span class="tabular-nums">PBLIF3-PD08</span></p>
                    <p>Teknik Informatika &middot; Politeknik Negeri Batam</p>
                </div>
            </div>
        </footer>
    </body>
</html>
