@props([
    'type' => 'card', // card | table-row | summary-strip | text
    'count' => 1,
])

@if ($type === 'summary-strip')
    <div {{ $attributes->merge(['class' => 'overflow-hidden rounded-[12px] border border-line bg-surface']) }}>
        <div class="grid grid-cols-2 divide-x divide-y divide-line lg:grid-cols-4 lg:divide-y-0">
            @for ($i = 0; $i < 4; $i++)
                <div class="p-4 space-y-2.5">
                    <div class="h-3.5 w-24 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-7 w-16 rounded-[4px] skeleton-shimmer"></div>
                    <div class="h-3 w-32 rounded-[4px] skeleton-shimmer"></div>
                </div>
            @endfor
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
