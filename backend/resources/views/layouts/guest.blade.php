<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-paper">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ $title ?? 'Masuk' }} | {{ config('app.name', 'Smart Space') }}</title>

        <!-- Google Fonts: Bricolage Grotesque & Hanken Grotesk -->
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600&family=Hanken+Grotesk:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full flex flex-col bg-paper font-sans text-ink antialiased">
        <main class="flex flex-1 items-center justify-center px-4 py-10 sm:px-6 lg:px-8">
            <div class="w-full max-w-md space-y-6">
                <div class="text-center space-y-2">
                    <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center gap-2.5 mb-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-[8px] px-2">
                        <span class="flex h-9 w-9 items-center justify-center rounded-[6px] border border-ink bg-ink text-surface font-display text-base font-semibold">
                            S
                        </span>
                        <span class="font-display text-xl font-semibold tracking-tight text-ink">Smart Space</span>
                    </a>
                    @if (isset($portal))
                        <div>
                            <span class="inline-flex items-center rounded-[4px] border border-line bg-surface px-2.5 py-0.5 text-xs font-medium text-ink">
                                {{ $portal }}
                            </span>
                        </div>
                    @endif
                    <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                        {{ $title ?? 'Masuk' }}
                    </h1>
                    @if (isset($subtitle))
                        <p class="text-sm text-muted">{{ $subtitle }}</p>
                    @endif
                </div>

                <section class="rounded-[12px] border border-line bg-surface p-6 sm:p-8">
                    @yield('content')
                </section>

                <div class="text-center text-xs text-muted">
                    <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center px-3 hover:text-ink hover:underline focus:outline-none focus-visible:ring-2 focus-visible:ring-primary rounded-[8px]">
                        &larr; Kembali ke Beranda
                    </a>
                </div>
            </div>
        </main>

        <x-toast />
    </body>
</html>
