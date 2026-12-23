<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-paper">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Admin' }} | {{ config('app.name', 'Smart Space') }}</title>

        <!-- Google Fonts: Bricolage Grotesque (SemiBold) & Hanken Grotesk -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600&family=Hanken+Grotesk:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        class="h-full bg-paper font-sans text-ink antialiased"
        x-data="{ sidebarOpen: false }"
        @keydown.escape.window="sidebarOpen = false"
    >
        {{-- Bilah Progres Navigasi Atas --}}
        <div
            id="top-nav-progress"
            aria-hidden="true"
            class="pointer-events-none fixed top-0 left-0 right-0 z-[60] h-[3px] origin-left scale-x-0 bg-gradient-to-r from-[#112250] via-[#3C507D] to-[#E0C58F] opacity-0 transition-[transform,opacity] duration-200 ease-out"
        ></div>
        <div class="min-h-full flex flex-col">
            {{-- Mobile Sidebar Backdrop --}}
            <div
                x-show="sidebarOpen"
                x-transition:enter="transition-opacity ease-linear duration-200"
                x-transition:enter-start="opacity-0"
                x-transition:enter-end="opacity-100"
                x-transition:leave="transition-opacity ease-linear duration-200"
                x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="fixed inset-0 z-40 bg-[#112250]/60 lg:hidden"
                @click="sidebarOpen = false"
                style="display: none;"
                aria-hidden="true"
            ></div>

            {{-- Sidebar Fixed (Royal Blue #112250) dengan 3 Zona Vertikal --}}
            <aside
                :class="sidebarOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'"
                class="fixed inset-y-0 left-0 z-50 flex h-screen w-64 flex-col justify-between border-r border-white/15 bg-[#112250] text-white transition-transform duration-200 ease-in-out"
                aria-label="Navigasi Utama Admin"
            >
                {{-- Zona 1: Header Brand (Tetap di Atas) --}}
                <div class="shrink-0 flex items-center justify-between border-b border-white/15 px-5 py-4">
                    <a
                        href="{{ route('admin.dashboard') }}"
                        class="flex min-h-[44px] items-center gap-3 rounded-[8px] focus:outline-none focus-visible:ring-2 focus-visible:ring-[#E0C58F]"
                    >
                        <svg class="h-9 w-9 shrink-0" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                            <polygon points="32,4 56,18 56,46 32,60 8,46 8,18" fill="#FFFFFF" stroke="#E0C58F" stroke-width="2.2" stroke-linejoin="round" />
                            <path d="M32 4V14M8 18L18 24M56 18L46 24M8 46L18 40M56 46L46 40M32 60V50" stroke="#112250" stroke-width="1.6" stroke-linecap="round" />
                            <path d="M32 13L45 20.5V26.5L32 19L23 24.2L45 36.8V45.5L32 53L19 45.5V39.5L32 47L41 41.8L19 29.2V20.5L32 13Z" fill="#3C507D" stroke="#112250" stroke-width="1.5" stroke-linejoin="round" />
                            <path d="M32 13L45 20.5M19 29.2L41 41.8M19 45.5L32 53" stroke="#E0C58F" stroke-width="2" stroke-linecap="round" />
                        </svg>
                        <div class="leading-tight">
                            <span class="block font-display text-lg font-semibold tracking-tight text-white">Smart Space</span>
                            <span class="block text-xs font-medium text-white/75">Panel Admin</span>
                        </div>
                    </a>

                    <button
                        type="button"
                        class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] p-2 text-white/85 transition hover:bg-white/10 hover:text-white focus:outline-none focus-visible:ring-2 focus-visible:ring-[#E0C58F] lg:hidden"
                        @click="sidebarOpen = false"
                        aria-label="Tutup menu navigasi"
                    >
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/>
                        </svg>
                    </button>
                </div>

                {{-- Zona 2: Daftar Menu (Dapat Digulir Jika Layar Pendek) --}}
                <nav class="flex-1 overflow-y-auto px-3 py-4 space-y-1" aria-label="Menu Admin">
                    @php
                        $menus = [
                            [
                                'name' => 'Dashboard',
                                'route' => 'admin.dashboard',
                                'active' => request()->routeIs('admin.dashboard*'),
                                'icon' => 'dashboard',
                            ],
                            [
                                'name' => 'Kelola Ruangan',
                                'route' => 'admin.rooms.index',
                                'active' => request()->routeIs('admin.rooms*'),
                                'icon' => 'rooms',
                            ],
                            [
                                'name' => 'Kelola Jadwal',
                                'route' => 'admin.schedules.index',
                                'active' => request()->routeIs('admin.schedules*'),
                                'icon' => 'schedules',
                            ],
                            [
                                'name' => 'Ambang Batas',
                                'route' => 'admin.thresholds.index',
                                'active' => request()->routeIs('admin.thresholds*'),
                                'icon' => 'thresholds',
                            ],
                            [
                                'name' => 'Laporan',
                                'route' => 'admin.reports.index',
                                'active' => request()->routeIs('admin.reports*'),
                                'icon' => 'reports',
                            ],
                            [
                                'name' => 'Akun',
                                'route' => 'admin.accounts.index',
                                'active' => request()->routeIs('admin.accounts*'),
                                'icon' => 'accounts',
                            ],
                        ];
                    @endphp

                    @foreach ($menus as $item)
                        @php
                            $routeExists = Route::has($item['route']);
                        @endphp
                        @if ($routeExists)
                            <a
                                href="{{ route($item['route']) }}"
                                class="flex min-h-[44px] items-center justify-between rounded-[8px] px-3.5 py-2.5 text-sm transition focus:outline-none focus-visible:ring-2 focus-visible:ring-[#E0C58F] {{ $item['active'] ? 'bg-[#3C507D] text-white font-semibold border border-[#E0C58F]/35' : 'font-medium text-white/85 hover:bg-white/10 hover:text-white' }}"
                                @if($item['active']) aria-current="page" @endif
                            >
                                <span class="flex items-center gap-3">
                                    <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0 {{ $item['active'] ? 'text-white' : 'text-white/75' }}" />
                                    <span>{{ $item['name'] }}</span>
                                </span>
                                @if ($item['active'])
                                    <span class="h-2 w-2 rounded-full bg-[#E0C58F]" aria-hidden="true"></span>
                                @endif
                            </a>
                        @else
                            <span
                                aria-disabled="true"
                                class="flex min-h-[44px] cursor-not-allowed items-center justify-between rounded-[8px] px-3.5 py-2.5 text-sm font-medium text-white/50"
                            >
                                <span class="flex items-center gap-3">
                                    <x-icon :name="$item['icon']" class="h-5 w-5 shrink-0 text-white/45" />
                                    <span>{{ $item['name'] }}</span>
                                </span>
                                <span class="rounded-[4px] bg-[#E0C58F] px-2 py-0.5 text-[10px] font-semibold text-[#112250]">
                                    Segera hadir
                                </span>
                            </span>
                        @endif
                    @endforeach
                </nav>

                {{-- Zona 3: Footer Akun & Tombol Keluar (Menempel di Bawah) --}}
                <div class="shrink-0 border-t border-white/15 bg-[#0D1B40]/60 p-4 space-y-3">
                    @php
                        $adminUser = auth('admin')->user();
                        $adminName = $adminUser->nama ?? $adminUser->name ?? 'Administrator';
                        $adminEmail = $adminUser->email ?? 'admin@smartspace';
                    @endphp
                    <div class="flex items-center gap-3 px-1">
                        <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full border border-white/20 bg-[#3C507D] text-sm font-semibold text-white">
                            {{ mb_strtoupper(mb_substr($adminName, 0, 1)) }}
                        </div>
                        <div class="min-w-0 flex-1">
                            <p class="truncate text-xs font-semibold text-white">{{ $adminName }}</p>
                            <p class="truncate text-[11px] text-white/75">{{ $adminEmail }}</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button
                            type="submit"
                            class="inline-flex min-h-[44px] w-full items-center justify-center gap-2 rounded-[8px] border border-white/20 bg-white/10 px-4 py-2.5 text-sm font-medium text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-[#E0C58F]"
                        >
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                            </svg>
                            <span>Keluar</span>
                        </button>
                    </form>
                </div>
            </aside>

            {{-- Main Content Column (Offset Sidebar Fixed pada lg:) --}}
            <div class="flex flex-1 flex-col min-w-0 lg:pl-64">
                {{-- Top Bar --}}
                <header class="sticky top-0 z-30 flex min-h-[64px] items-center justify-between border-b border-line bg-surface px-4 sm:px-6 lg:px-8">
                    <div class="flex items-center gap-3">
                        <button
                            type="button"
                            class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] p-2 text-ink transition hover:bg-paper focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250] lg:hidden"
                            @click="sidebarOpen = !sidebarOpen"
                            :aria-expanded="sidebarOpen.toString()"
                            aria-label="Buka menu navigasi"
                        >
                            <svg
                                class="h-6 w-6 transition-transform duration-200"
                                :class="sidebarOpen ? 'rotate-90 scale-95' : 'rotate-0 scale-100'"
                                fill="none"
                                viewBox="0 0 24 24"
                                stroke="currentColor"
                                aria-hidden="true"
                            >
                                <path x-show="!sidebarOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
                                <path x-show="sidebarOpen" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" style="display: none;"/>
                            </svg>
                        </button>
                        <h1 class="font-display text-xl font-semibold text-ink sm:text-2xl">
                            {{ $title ?? 'Smart Space Admin' }}
                        </h1>
                    </div>

                    <button
                        type="button"
                        onclick="document.getElementById('admin-quick-guide-dialog').showModal()"
                        aria-label="Buka panduan singkat sistem"
                        title="Panduan Cepat Smart Space"
                        class="flex min-h-[44px] min-w-[44px] items-center justify-center rounded-full border border-line bg-paper text-sm font-semibold text-[#112250] transition hover:border-[#112250] hover:bg-[#E0C58F]/35 focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]"
                    >
                        ?
                    </button>
                </header>

                {{-- Page Main Content --}}
                <main class="flex-1 p-4 sm:p-6 lg:p-8">
                    <div class="mx-auto max-w-7xl space-y-6">
                        @yield('content')
                    </div>
                </main>
            </div>
        </div>

        {{-- Modal Panduan Cepat Smart Space (?) --}}
        @php
            $guideEmptyMin = $ambang['empty_min_occupied_minutes'] ?? 20;
            $guideOutsideMin = $ambang['outside_schedule_min_minutes'] ?? 30;
            $guideLowMin = $ambang['utilization_low_min'] ?? 0;
            $guideLowMax = $ambang['utilization_low_max'] ?? 40;
            $guideMedMin = $ambang['utilization_medium_min'] ?? 41;
            $guideMedMax = $ambang['utilization_medium_max'] ?? 80;
            $guideHighMin = $ambang['utilization_high_min'] ?? 81;
            $guideHighMax = $ambang['utilization_high_max'] ?? 100;
        @endphp
        <x-modal id="admin-quick-guide-dialog" title="Panduan Cepat Smart Space" maxWidth="xl">
            <div class="divide-y divide-line text-sm">
                <section class="pb-4 space-y-2">
                    <h3 class="font-display text-sm font-semibold text-ink">1. Arti Tiga Status Klasifikasi</h3>
                    <ul class="space-y-1.5 text-xs text-muted leading-relaxed tabular-nums">
                        <li><strong class="font-mono text-ink">R01</strong> &middot; <strong class="text-ok-text">Sesuai jadwal:</strong> Ruang terjadwal resmi dan terisi memenuhi ambang minimal ({{ $guideEmptyMin }} menit).</li>
                        <li><strong class="font-mono text-ink">R02</strong> &middot; <strong class="text-warn-text">Kosong meski terjadwal:</strong> Ruang terjadwal tetapi terisi kurang dari ambang minimal ({{ $guideEmptyMin }} menit).</li>
                        <li><strong class="font-mono text-ink">R03</strong> &middot; <strong class="text-bad-text">Dipakai di luar jadwal:</strong> Ruang terisi minimal {{ $guideOutsideMin }} menit tanpa jadwal kuliah aktif dan perlu ditinjau terhadap data PENRU.</li>
                    </ul>
                </section>

                <section class="py-4 space-y-2">
                    <h3 class="font-display text-sm font-semibold text-ink">2. Kategori Utilisasi &amp; Data Simulasi</h3>
                    <p class="text-xs text-muted leading-relaxed tabular-nums">
                        Kategori utilisasi dibagi menjadi <strong class="text-bad-text">Rendah ({{ $guideLowMin }}–{{ $guideLowMax }}%)</strong>, <strong class="text-warn-text">Sedang ({{ $guideMedMin }}–{{ $guideMedMax }}%)</strong>, dan <strong class="text-ok-text">Tinggi ({{ $guideHighMin }}–{{ $guideHighMax }}%)</strong>, dihitung secara terbobot dari total menit terpakai dibagi total menit terjadwal resmi (<span class="font-mono text-ink">schedule_id IS NOT NULL</span>).
                    </p>
                    <p class="text-xs text-muted leading-relaxed">
                        Label <strong class="text-ink">Data simulasi</strong> menandakan okupansi dibangkitkan secara sintetis per slot 10 menit untuk menguji analitik kesesuaian jadwal terhadap aturan sistem pakar.
                    </p>
                </section>

                <section class="pt-4 space-y-2">
                    <h3 class="font-display text-sm font-semibold text-ink">3. Akses Ruang Kampus &amp; Navigasi Singkat</h3>
                    <p class="text-xs text-muted leading-relaxed">
                        Ruang <em class="not-italic font-medium text-ink">open-space</em> (<span class="tabular-nums font-medium text-ink">GU 701</span>, <span class="tabular-nums font-medium text-ink">GU 705</span>, <span class="tabular-nums font-medium text-ink">GU 707</span>) dapat diakses untuk belajar mandiri sesuai ketersediaan, sedangkan ruang reguler dicatat peminjamannya melalui PENRU atau Tata Usaha (TU).
                    </p>
                    <p class="text-xs text-muted leading-relaxed">
                        Gunakan filter periode di bilah atas untuk mengganti rentang analisis, lalu periksa panel <strong class="text-ink">Perlu ditinjau</strong> dan klik <strong class="text-ink">Lihat di Matriks</strong> untuk menyorot kejadian pada jalur waktu.
                    </p>
                </section>
            </div>
            <x-slot:footer>
                <x-button
                    type="button"
                    variant="primary"
                    size="md"
                    autofocus
                    class="min-h-[44px] bg-[#112250] hover:bg-[#1B326E] text-white border-[#112250]"
                    onclick="localStorage.setItem('smart_space_admin_guide_seen_v1', '1'); document.getElementById('admin-quick-guide-dialog').close()"
                >
                    Mengerti, mulai gunakan
                </x-button>
            </x-slot:footer>
        </x-modal>

        {{-- Toast notification flash --}}
        <x-toast />

        {{-- Persistensi Panduan Cepat (auto-tampil pertama kali di Dashboard) & prevent-back reload --}}
        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const guideKey = 'smart_space_admin_guide_seen_v1';
                const guideDialog = document.getElementById('admin-quick-guide-dialog');
                if (!guideDialog) return;

                guideDialog.addEventListener('close', function () {
                    try {
                        localStorage.setItem(guideKey, '1');
                    } catch (_e) {}
                });

                @if (request()->routeIs('admin.dashboard'))
                    try {
                        if (!localStorage.getItem(guideKey) && typeof guideDialog.showModal === 'function' && !guideDialog.open) {
                            guideDialog.showModal();
                        }
                    } catch (_e) {}
                @endif
            });

            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });
        </script>
    </body>
</html>
