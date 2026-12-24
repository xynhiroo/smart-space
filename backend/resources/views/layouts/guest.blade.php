@php
    $bgCandidates = [
        'images/gedung-polibatam.jpg',
        'images/gedung-polibatam.webp',
        'images/gedung-polibatam.png',
    ];
    $bgImageUrl = null;
    foreach ($bgCandidates as $candidate) {
        if (file_exists(public_path($candidate))) {
            $bgImageUrl = asset($candidate);
            break;
        }
    }
    $bgStyle = $bgImageUrl
        ? "background-image: url('{$bgImageUrl}'); background-size: cover; background-position: center; background-repeat: no-repeat;"
        : 'background-image: linear-gradient(135deg, #0B1633 0%, #112250 55%, #243A6B 100%);';
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-[#0B1633]">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $pageTitle ?? $title ?? 'Masuk' }} | {{ config('app.name', 'Smart Space') }}</title>

        <!-- Google Fonts: Bricolage Grotesque & Hanken Grotesk -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600;12..96,700&family=Hanken+Grotesk:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        x-data="{ pageReady: false }"
        x-init="requestAnimationFrame(() => pageReady = true)"
        :class="pageReady ? 'opacity-100' : 'opacity-0'"
        class="min-h-dvh flex flex-col bg-[#0B1633] font-sans text-white antialiased transition-opacity duration-200 motion-reduce:transition-none"
    >
        <div
            id="top-nav-progress"
            aria-hidden="true"
            class="pointer-events-none fixed top-0 left-0 right-0 z-[60] h-[3px] origin-left scale-x-0 bg-gradient-to-r from-[#112250] via-[#3C507D] to-[#E0C58F] opacity-0 transition-[transform,opacity] duration-200 ease-out motion-reduce:transition-none"
        ></div>

        <main
            class="relative flex min-h-dvh flex-1 items-center justify-center p-4 sm:p-6 lg:p-10"
            style="{{ $bgStyle }}"
        >
            {{-- Lapisan gelap tipis di atas foto gedung agar kartu tengah menonjol --}}
            <div aria-hidden="true" class="pointer-events-none absolute inset-0 bg-[#0B1633]/50"></div>

            {{-- Kartu Split Kaca 2 Kolom --}}
            <div class="relative z-10 grid w-full max-w-5xl grid-cols-1 overflow-hidden rounded-xl border border-white/15 shadow-2xl md:grid-cols-2">
                {{-- Kolom Kiri: Kaca Transparan Buram Ringan --}}
                <div class="relative flex flex-col justify-between gap-8 bg-[#112250]/45 p-6 backdrop-blur-[3px] sm:p-10">
                    <div
                        aria-hidden="true"
                        class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#0B1633]/80 via-[#0B1633]/35 to-[#0B1633]/40"
                    ></div>

                    {{-- Identitas Brand Smart Space --}}
                    <div class="relative z-10">
                        <a
                            href="{{ url('/') }}"
                            class="inline-flex min-h-[44px] items-center gap-3 rounded-lg pr-2 py-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80 focus-visible:ring-offset-2 focus-visible:ring-offset-[#112250]"
                        >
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
                            <span class="text-left leading-tight">
                                <span class="block font-display text-lg font-semibold tracking-tight text-white">Smart Space</span>
                                <span class="block text-xs text-white/80">Politeknik Negeri Batam</span>
                            </span>
                        </a>
                    </div>

                    {{-- Judul & Deskripsi Portal --}}
                    <div class="relative z-10 space-y-3 py-2 md:py-10">
                        @hasSection('hero')
                            @yield('hero')
                        @else
                            <h1 class="font-display text-3xl font-bold tracking-tight text-white sm:text-4xl">
                                {{ $title ?? 'Masuk' }}
                            </h1>
                            @if (isset($subtitle))
                                <p class="max-w-md text-sm leading-relaxed text-white/85 sm:text-base">{{ $subtitle }}</p>
                            @endif
                        @endif
                    </div>

                    {{-- Tautan Kembali ke Beranda --}}
                    <div class="relative z-10">
                        <a
                            href="{{ url('/') }}"
                            class="inline-flex min-h-[44px] items-center rounded-lg pr-3 text-xs font-medium text-white/90 transition hover:text-white hover:underline hover:underline-offset-4 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/80 focus-visible:ring-offset-2 focus-visible:ring-offset-[#0B1633]"
                        >
                            &larr; Kembali ke Beranda
                        </a>
                    </div>
                </div>

                {{-- Kolom Kanan: Kaca Gelap Pekat --}}
                <section class="flex flex-col justify-center bg-[#0B1633]/88 p-6 backdrop-blur-md sm:p-10">
                    @hasSection('portal_badge')
                        <div class="mb-6">
                            @yield('portal_badge')
                        </div>
                    @elseif (isset($portal))
                        <div class="mb-6">
                            <span class="inline-flex items-center rounded-[6px] border border-white/20 bg-white/10 px-3 py-1 text-xs font-medium text-white">
                                {{ $portal }}
                            </span>
                        </div>
                    @endif

                    @yield('content')

                    @hasSection('portal_switch')
                        <div class="mt-6 border-t border-white/15 pt-4 text-center">
                            @yield('portal_switch')
                        </div>
                    @endif
                </section>
            </div>
        </main>

        <x-toast />
    </body>
</html>
