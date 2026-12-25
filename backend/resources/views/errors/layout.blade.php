<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full bg-paper">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>@yield('title') &middot; {{ config('app.name', 'Smart Space') }}</title>
        @include('partials.head-icons')

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,600&family=Hanken+Grotesk:ital,wght@0,400;0,500;0,600;1,400&display=swap" rel="stylesheet">

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="min-h-full flex flex-col items-center justify-center bg-paper px-4 py-12 text-ink font-sans antialiased sm:px-6 lg:px-8">
        <div class="w-full max-w-lg text-center space-y-6">
            <a href="{{ url('/') }}" class="inline-flex min-h-[44px] items-center gap-3 rounded-lg px-2 py-1 focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250]">
                <img
                    src="{{ asset('images/smart-space-logo-mark.png') }}"
                    alt=""
                    aria-hidden="true"
                    width="40"
                    height="40"
                    decoding="async"
                    class="h-10 w-10 shrink-0 object-contain"
                >
                <span class="text-left leading-tight">
                    <span class="block font-display text-lg font-semibold tracking-tight text-ink">Smart Space</span>
                    <span class="block text-xs text-muted">Politeknik Negeri Batam</span>
                </span>
            </a>

            <div class="overflow-hidden rounded-[12px] border border-line bg-surface shadow-xs">
                <div class="h-0.5 w-full bg-[#E0C58F]" aria-hidden="true"></div>
                <div class="p-8 sm:p-10 space-y-5">
                    <div class="mx-auto flex h-14 w-14 items-center justify-center rounded-full bg-paper border border-line text-primary" aria-hidden="true">
                        @yield('icon')
                    </div>

                    <div class="space-y-2.5">
                        <span class="inline-flex items-center rounded-[6px] border border-[#112250]/20 bg-[#112250]/5 px-3 py-1 font-display text-xs font-semibold tracking-wider text-[#112250] tabular-nums">
                            KODE STATUS @yield('code')
                        </span>
                        <h1 class="font-display text-2xl font-semibold tracking-tight text-ink sm:text-3xl">
                            @yield('heading')
                        </h1>
                    </div>

                    <p class="text-sm text-muted leading-relaxed max-w-md mx-auto">
                        @yield('description')
                    </p>

                    <div class="pt-4 flex flex-col sm:flex-row items-center justify-center gap-3">
                        @yield('actions')
                    </div>
                </div>
            </div>

            <p class="text-xs text-muted">
                &copy; {{ date('Y') }} Smart Space Analytics Platform &middot; Politeknik Negeri Batam
            </p>
        </div>
    </body>
</html>
