@if ($paginator->hasPages())
    @php
        $current = $paginator->currentPage();
        $last = $paginator->lastPage();
        $itemLabel = $label ?? 'data';

        // Susun jendela angka halaman ringkas agar muat rapi di layar 360px maupun 1280px
        $pages = [];
        if ($last <= 5) {
            for ($i = 1; $i <= $last; $i++) {
                $pages[] = $i;
            }
        } else {
            $pages[] = 1;
            $start = max(2, $current - 1);
            $end = min($last - 1, $current + 1);

            if ($current <= 2) {
                $end = min($last - 1, 3);
            } elseif ($current >= $last - 1) {
                $start = max(2, $last - 2);
            }

            if ($start > 2) {
                $pages[] = '...';
            }
            for ($i = $start; $i <= $end; $i++) {
                $pages[] = $i;
            }
            if ($end < $last - 1) {
                $pages[] = '...';
            }
            $pages[] = $last;
        }
    @endphp

    <nav
        role="navigation"
        aria-label="Navigasi halaman {{ $itemLabel }}"
        class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between"
    >
        <p class="text-xs text-muted tabular-nums">
            @if ($paginator->firstItem())
                Menampilkan
                <span class="font-semibold text-ink">{{ $paginator->firstItem() }}–{{ $paginator->lastItem() }}</span>
                dari
                <span class="font-semibold text-ink">{{ $paginator->total() }}</span>
                {{ $itemLabel }}
            @else
                Halaman <span class="font-semibold text-ink">{{ $current }}</span> dari <span class="font-semibold text-ink">{{ $last }}</span>
            @endif
        </p>

        <div class="inline-flex flex-wrap items-center gap-1.5">
            {{-- Tombol ikon panah kiri --}}
            @if ($paginator->onFirstPage())
                <span
                    aria-disabled="true"
                    aria-label="Halaman sebelumnya"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-paper/60 text-muted/50 cursor-not-allowed"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </span>
            @else
                <a
                    href="{{ $paginator->previousPageUrl() }}"
                    rel="prev"
                    aria-label="Halaman sebelumnya"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-surface text-ink hover:bg-paper hover:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] transition-colors"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                    </svg>
                </a>
            @endif

            {{-- Deretan angka halaman --}}
            @foreach ($pages as $page)
                @if ($page === '...')
                    <span
                        aria-hidden="true"
                        class="inline-flex min-h-[44px] min-w-[28px] items-center justify-center text-sm font-medium text-muted select-none"
                    >&hellip;</span>
                @elseif ($page === $current)
                    <span
                        aria-current="page"
                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-[#112250] bg-[#112250] px-2.5 text-sm font-semibold text-white tabular-nums"
                    >{{ $page }}</span>
                @else
                    <a
                        href="{{ $paginator->url($page) }}"
                        aria-label="Halaman {{ $page }}"
                        class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-surface px-2.5 text-sm font-medium text-ink hover:bg-paper hover:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] transition-colors tabular-nums"
                    >{{ $page }}</a>
                @endif
            @endforeach

            {{-- Tombol ikon panah kanan --}}
            @if ($paginator->hasMorePages())
                <a
                    href="{{ $paginator->nextPageUrl() }}"
                    rel="next"
                    aria-label="Halaman berikutnya"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-surface text-ink hover:bg-paper hover:border-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-[#112250] transition-colors"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </a>
            @else
                <span
                    aria-disabled="true"
                    aria-label="Halaman berikutnya"
                    class="inline-flex min-h-[44px] min-w-[44px] items-center justify-center rounded-[8px] border border-line bg-paper/60 text-muted/50 cursor-not-allowed"
                >
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </span>
            @endif
        </div>
    </nav>
@endif
