<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-paper">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $pageTitle ?? $title ?? 'Masuk' }} | {{ config('app.name', 'Smart Space') }}</title>

        <!-- Google Fonts: Bricolage Grotesque & Hanken Grotesk -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600&family=Hanken+Grotesk:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body
        x-data="{ pageReady: false }"
        x-init="requestAnimationFrame(() => pageReady = true)"
        :class="pageReady ? 'opacity-100' : 'opacity-0'"
        class="min-h-full flex flex-col bg-paper font-sans text-ink antialiased transition-opacity duration-200"
    >
        <div
            id="top-nav-progress"
            aria-hidden="true"
            class="pointer-events-none fixed top-0 left-0 right-0 z-[60] h-[3px] origin-left scale-x-0 bg-gradient-to-r from-[#112250] via-[#3C507D] to-[#E0C58F] opacity-0 transition-[transform,opacity] duration-200 ease-out"
        ></div>
        <div
            id="page-loading-overlay"
            aria-hidden="true"
            class="pointer-events-none fixed inset-0 z-40 hidden flex items-center justify-center bg-paper/90 px-4 backdrop-blur-[2px] transition-opacity duration-150"
        >
            <div class="w-full max-w-md rounded-[12px] border border-line bg-surface p-6 sm:p-8">
                <x-skeleton type="text" />
            </div>
        </div>
        <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
            <div class="w-full max-w-md space-y-6">
                {{-- Identitas Brand Smart Space --}}
                <div class="text-center space-y-3">
                    <a
                        href="{{ url('/') }}"
                        class="inline-flex min-h-[44px] items-center gap-3 rounded-lg px-2 py-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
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
                            <span class="block font-display text-lg font-semibold tracking-tight text-ink">Smart Space</span>
                            <span class="block text-xs text-muted">Politeknik Negeri Batam</span>
                        </span>
                    </a>

                    @hasSection('portal_badge')
                        <div>
                            @yield('portal_badge')
                        </div>
                    @elseif (isset($portal))
                        <div>
                            <span class="inline-flex items-center rounded-[4px] border border-line bg-surface px-2.5 py-0.5 text-xs font-medium text-ink">
                                {{ $portal }}
                            </span>
                        </div>
                    @endif

                    <div class="space-y-1.5">
                        <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                            {{ $title ?? 'Masuk' }}
                        </h1>
                        @if (isset($subtitle))
                            <p class="text-sm leading-relaxed text-muted">{{ $subtitle }}</p>
                        @endif
                    </div>
                </div>

                {{-- Panel Utama Berbingkai Garis Tipis --}}
                <section class="overflow-hidden rounded-[12px] border border-line bg-surface">
                    <div class="h-0.5 w-full bg-[#E0C58F]" aria-hidden="true"></div>
                    <div class="p-6 sm:p-8">
                        @yield('content')

                        @hasSection('portal_switch')
                            <div class="mt-6 border-t border-line pt-4 text-center">
                                @yield('portal_switch')
                            </div>
                        @endif
                    </div>
                </section>

                {{-- Tautan Kembali ke Beranda --}}
                <div class="text-center">
                    <a
                        href="{{ url('/') }}"
                        class="inline-flex min-h-[44px] items-center justify-center rounded-lg px-4 text-xs font-medium text-muted transition hover:text-ink hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary focus-visible:ring-offset-2"
                    >
                        &larr; Kembali ke Beranda
                    </a>
                </div>
            </div>
        </main>

        <x-toast />
    </body>
</html>
