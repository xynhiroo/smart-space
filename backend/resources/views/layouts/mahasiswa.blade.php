<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#0B1633]">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Ketersediaan Ruangan' }} &middot; {{ config('app.name', 'Smart Space') }}</title>
        @include('partials.head-icons')

        <!-- Google Fonts: Bricolage Grotesque & Hanken Grotesk -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Hanken+Grotesk:ital,wght@0,400;0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full flex flex-col bg-paper font-sans text-ink antialiased overflow-x-hidden">
        <div
            id="top-nav-progress"
            aria-hidden="true"
            class="pointer-events-none fixed top-0 left-0 right-0 z-[60] h-[3px] origin-left scale-x-0 bg-gradient-to-r from-[#112250] via-[#3C507D] to-[#E0C58F] opacity-0 transition-[transform,opacity] duration-200 ease-out motion-reduce:transition-none"
        ></div>

        {{-- Header Mobile-First Royal Blue menyatu ke Hero Band --}}
        <header class="sticky top-0 z-30 border-b border-white/10 bg-[#0B1633] px-4 sm:px-6 lg:px-8">
            <div class="mx-auto flex max-w-6xl items-center justify-between gap-2.5 py-2.5 sm:py-3">
                <a
                    href="{{ route('mahasiswa.home') }}"
                    class="flex min-h-[44px] min-w-0 items-center gap-2.5 rounded-[8px] pr-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80 focus-visible:ring-offset-2 focus-visible:ring-offset-[#0B1633]"
                >
                    <img
                        src="{{ asset('images/smart-space-logo-badge.png') }}"
                        alt=""
                        aria-hidden="true"
                        width="36"
                        height="36"
                        decoding="async"
                        class="h-9 w-9 shrink-0 object-contain"
                    >
                    <div class="min-w-0 leading-tight">
                        <span class="block truncate font-display text-base font-semibold text-white">Smart Space</span>
                        <span class="hidden sm:block text-[11px] font-medium text-white/75">Ketersediaan Ruangan</span>
                    </div>
                </a>

                <div class="flex shrink-0 items-center gap-2 sm:gap-2.5">
                    @auth('mahasiswa')
                        <div class="inline-flex min-h-[36px] max-w-[116px] sm:max-w-none items-center gap-1.5 rounded-[8px] border border-white/15 bg-white/10 px-2.5 py-1 text-xs font-medium text-white">
                            <span class="hidden sm:inline text-white/70">NIM:</span>
                            <span class="truncate font-semibold tabular-nums">{{ auth('mahasiswa')->user()->nim }}</span>
                        </div>

                        <form method="POST" action="{{ route('mahasiswa.logout') }}" class="shrink-0">
                            @csrf
                            <button
                                type="submit"
                                class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-[8px] border border-white/20 bg-white/10 px-3 text-xs sm:text-sm font-medium text-white transition hover:bg-white/20 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80 focus-visible:ring-offset-2 focus-visible:ring-offset-[#0B1633] cursor-pointer"
                            >
                                Keluar
                            </button>
                        </form>
                    @else
                        <a
                            href="{{ route('mahasiswa.login') }}"
                            class="inline-flex min-h-[44px] items-center justify-center whitespace-nowrap rounded-[8px] bg-primary px-4 text-sm font-semibold text-white transition hover:bg-[#4B6399] focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80 focus-visible:ring-offset-2 focus-visible:ring-offset-[#0B1633]"
                        >
                            Masuk
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        {{-- Main Content (Hero full-width, isi dibatasi max-w-6xl) --}}
        <main class="flex-1 w-full bg-paper">
            @yield('content')
        </main>

        {{-- Footer Ringkas --}}
        <footer class="border-t border-line bg-paper py-5 text-center text-xs text-muted">
            <div class="mx-auto max-w-6xl px-4 sm:px-6 lg:px-8">
                <p>Smart Space Analytics Platform &middot; Teknik Informatika Politeknik Negeri Batam</p>
            </div>
        </footer>

        <x-toast />

        <script>
            window.addEventListener('pageshow', function (event) {
                if (event.persisted) {
                    window.location.reload();
                }
            });
        </script>
    </body>
</html>
