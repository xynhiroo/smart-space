@props([
    'type' => 'card', // card | table-row | summary-strip | dashboard-analytics | rooms-table | schedules-table | thresholds-form | mahasiswa-cards | text
    'count' => 1,
])

@if ($type === 'summary-strip')
    <div {{ $attributes->merge(['class' => 'overflow-hidden rounded-[12px] border border-line bg-surface']) }}>
        <div class="grid grid-cols-2 divide-x divide-y divide-line lg:grid-cols-5 lg:divide-y-0">
            @for ($i = 0; $i < 5; $i++)
                <div class="p-4 space-y-2.5 {{ $i === 4 ? 'col-span-2 lg:col-span-1' : '' }}">
                    <div class="h-3.5 w-24 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-7 w-16 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-3 w-32 rounded-[4px] skeleton-shimmer"></div>
                </div>
            @endfor
        </div>
        <div class="border-t border-line bg-paper/50 px-4 py-2.5 flex items-center justify-between gap-3">
            <div class="h-3 w-64 max-w-full rounded-[4px] skeleton-shimmer"></div>
            <div class="h-5 w-28 rounded-[4px] skeleton-shimmer"></div>
        </div>
    </div>
@elseif ($type === 'dashboard-analytics')
    <div {{ $attributes->merge(['class' => 'space-y-6']) }}>
        <div class="overflow-hidden rounded-[12px] border border-line bg-surface">
            <div class="grid grid-cols-2 divide-x divide-y divide-line lg:grid-cols-5 lg:divide-y-0">
                @for ($i = 0; $i < 5; $i++)
                    <div class="p-4 space-y-2.5 {{ $i === 4 ? 'col-span-2 lg:col-span-1' : '' }}">
                        <div class="h-3.5 w-24 rounded-[4px] skeleton-shimmer"></div>
                        <div class="h-7 w-16 rounded-[4px] skeleton-shimmer"></div>
                        <div class="h-3 w-32 rounded-[4px] skeleton-shimmer"></div>
                    </div>
                @endfor
            </div>
            <div class="border-t border-line bg-paper/50 px-4 py-2.5 flex items-center justify-between gap-3">
                <div class="h-3 w-64 max-w-full rounded-[4px] skeleton-shimmer"></div>
                <div class="h-5 w-28 rounded-[4px] skeleton-shimmer"></div>
            </div>
        </div>

        <div class="rounded-[12px] border border-line bg-surface p-5 space-y-4">
            <div class="flex items-center justify-between">
                <div class="h-5 w-56 rounded-[4px] skeleton-shimmer"></div>
                <div class="h-4 w-36 rounded-[4px] skeleton-shimmer"></div>
            </div>
            <div class="grid grid-cols-6 gap-2">
                @for ($r = 0; $r < 18; $r++)
                    <div class="h-7 rounded-[4px] skeleton-shimmer"></div>
                @endfor
            </div>
        </div>

        <div class="rounded-[12px] border border-line bg-surface p-5 space-y-3">
            <div class="h-5 w-48 rounded-[4px] skeleton-shimmer"></div>
            @for ($i = 0; $i < 4; $i++)
                <div class="flex items-center justify-between gap-4 border-t border-line/60 pt-3">
                    <div class="h-4 w-28 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-4 w-20 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-6 w-24 rounded-[4px] skeleton-shimmer"></div>
                </div>
            @endfor
        </div>

        <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
            <div class="lg:col-span-5 rounded-xl border border-line bg-white p-5 sm:p-6 flex flex-col space-y-4">
                <div class="flex items-center gap-2.5">
                    <div class="h-7 w-7 rounded-full skeleton-shimmer"></div>
                    <div class="h-5 w-52 max-w-full rounded-[4px] skeleton-shimmer"></div>
                </div>
                <div class="space-y-2.5">
                    <div class="h-3.5 w-full rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-3.5 w-11/12 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-3.5 w-4/5 rounded-[4px] skeleton-shimmer"></div>
                </div>
                <div class="mt-auto h-12 w-full rounded-[8px] skeleton-shimmer"></div>
            </div>

            <div class="lg:col-span-7 rounded-xl border border-line bg-white p-5 sm:p-6 space-y-4">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="space-y-1.5">
                        <div class="h-5 w-52 max-w-full rounded-[4px] skeleton-shimmer"></div>
                        <div class="h-3 w-40 rounded-[4px] skeleton-shimmer"></div>
                    </div>
                    <div class="flex gap-2">
                        <div class="h-6 w-28 rounded-[4px] skeleton-shimmer"></div>
                        <div class="h-6 w-28 rounded-[4px] skeleton-shimmer"></div>
                    </div>
                </div>
                <div class="space-y-3 pt-1">
                    @foreach ([88, 76, 68, 54, 42, 30] as $barWidth)
                        <div class="flex items-center gap-3">
                            <div class="h-3.5 w-16 shrink-0 rounded-[4px] skeleton-shimmer"></div>
                            <div class="h-5 rounded-r-[4px] skeleton-shimmer" style="width: {{ $barWidth }}%;"></div>
                        </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
@elseif ($type === 'rooms-table')
    <div {{ $attributes->merge(['class' => 'overflow-hidden rounded-panel border border-line bg-surface shadow-xs']) }}>
        <div class="divide-y divide-line">
            @for ($i = 0; $i < max(3, (int) $count); $i++)
                <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                    <div class="h-4 w-24 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-4 w-16 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-4 w-36 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-6 w-20 rounded-[4px] skeleton-shimmer"></div>
                    <div class="flex gap-2">
                        <div class="h-8 w-16 rounded-[6px] skeleton-shimmer"></div>
                        <div class="h-8 w-14 rounded-[6px] skeleton-shimmer"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>
@elseif ($type === 'schedules-table')
    <div {{ $attributes->merge(['class' => 'overflow-hidden rounded-panel border border-line bg-surface shadow-xs']) }}>
        <div class="divide-y divide-line">
            @for ($i = 0; $i < max(4, (int) $count); $i++)
                <div class="flex flex-wrap items-center justify-between gap-4 px-5 py-4">
                    <div class="h-4 w-20 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-4 w-16 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-4 w-24 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-4 w-44 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-6 w-20 rounded-[4px] skeleton-shimmer"></div>
                    <div class="flex gap-2">
                        <div class="h-8 w-16 rounded-[6px] skeleton-shimmer"></div>
                        <div class="h-8 w-14 rounded-[6px] skeleton-shimmer"></div>
                    </div>
                </div>
            @endfor
        </div>
    </div>
@elseif ($type === 'thresholds-form')
    <div {{ $attributes->merge(['class' => 'space-y-6']) }}>
        @for ($group = 0; $group < 2; $group++)
            <div class="rounded-[12px] border border-line bg-surface p-5 sm:p-6 space-y-5">
                <div class="h-5 w-64 max-w-full rounded-[4px] skeleton-shimmer"></div>
                <div class="h-3 w-3/4 rounded-[4px] skeleton-shimmer"></div>
                <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                    @for ($field = 0; $field < 2; $field++)
                        <div class="space-y-2">
                            <div class="h-4 w-52 max-w-full rounded-[4px] skeleton-shimmer"></div>
                            <div class="h-11 w-full rounded-[8px] skeleton-shimmer"></div>
                            <div class="h-3 w-3/4 rounded-[4px] skeleton-shimmer"></div>
                        </div>
                    @endfor
                </div>
            </div>
        @endfor
        <div class="rounded-[12px] border border-line bg-surface p-5 space-y-3">
            <div class="h-4 w-44 rounded-[4px] skeleton-shimmer"></div>
            <div class="h-3 w-full rounded-[4px] skeleton-shimmer"></div>
            <div class="h-3 w-2/3 rounded-[4px] skeleton-shimmer"></div>
        </div>
        <div class="flex flex-wrap justify-end gap-3">
            <div class="h-11 w-36 rounded-[8px] skeleton-shimmer"></div>
            <div class="h-11 w-40 rounded-[8px] skeleton-shimmer"></div>
        </div>
    </div>
@elseif ($type === 'mahasiswa-cards')
    <div {{ $attributes->merge(['class' => 'space-y-5']) }}>
        <div class="space-y-3">
            <div class="flex items-center gap-2">
                <div class="h-5 w-32 rounded-[4px] skeleton-shimmer"></div>
                <div class="h-5 w-8 rounded-full skeleton-shimmer"></div>
            </div>
            <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 sm:gap-4 lg:grid-cols-4">
                @for ($i = 0; $i < max(4, (int) $count); $i++)
                    <div class="rounded-xl border border-line border-l-4 border-l-line bg-surface p-3.5 sm:p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="h-5 w-20 rounded-[4px] skeleton-shimmer"></div>
                            <div class="h-5 w-16 rounded-[4px] skeleton-shimmer"></div>
                        </div>
                        <div class="flex items-center gap-3">
                            <div class="h-3.5 w-28 rounded-[4px] skeleton-shimmer"></div>
                            <div class="h-3.5 w-12 rounded-[4px] skeleton-shimmer"></div>
                        </div>
                        <div class="border-t border-[#E8E0D8] pt-2.5">
                            <div class="h-3.5 w-4/5 rounded-[4px] skeleton-shimmer"></div>
                        </div>
                    </div>
                @endfor
            </div>
        </div>
    </div>
@elseif ($type === 'card')
    <div {{ $attributes->merge(['class' => 'rounded-[12px] border border-line bg-surface p-5 space-y-4']) }}>
        <div class="flex items-center justify-between">
            <div class="h-4 w-28 rounded-[4px] skeleton-shimmer"></div>
            <div class="h-6 w-16 rounded-[4px] skeleton-shimmer"></div>
        </div>
        <div class="space-y-2">
            <div class="h-3 w-3/4 rounded-[4px] skeleton-shimmer"></div>
            <div class="h-3 w-1/2 rounded-[4px] skeleton-shimmer"></div>
        </div>
    </div>
@elseif ($type === 'table-row')
    @for ($i = 0; $i < $count; $i++)
        <tr class="border-b border-line/60">
            <td class="px-4 py-3"><div class="h-4 w-24 rounded-[4px] skeleton-shimmer"></div></td>
            <td class="px-4 py-3"><div class="h-4 w-12 rounded-[4px] skeleton-shimmer"></div></td>
            <td class="px-4 py-3"><div class="h-4 w-32 rounded-[4px] skeleton-shimmer"></div></td>
            <td class="px-4 py-3"><div class="h-6 w-24 rounded-[4px] skeleton-shimmer"></div></td>
            <td class="px-4 py-3"><div class="h-4 w-16 rounded-[4px] skeleton-shimmer"></div></td>
        </tr>
    @endfor
@else
    <div {{ $attributes->merge(['class' => 'space-y-2']) }}>
        <div class="h-4 w-3/4 rounded-[4px] skeleton-shimmer"></div>
        <div class="h-4 w-1/2 rounded-[4px] skeleton-shimmer"></div>
    </div>
@endif
