@props([
    'headers' => [],
    'pagination' => null,
])

<div {{ $attributes->merge(['class' => 'overflow-hidden rounded-[12px] border border-line bg-surface']) }}>
    <div class="overflow-x-auto">
        <table class="min-w-full text-left text-sm text-ink divide-y divide-line">
            @if (!empty($headers))
                <thead class="sticky top-0 z-10 bg-paper border-b-2 border-[#112250] text-xs font-semibold text-ink">
                    <tr>
                        @foreach ($headers as $header)
                            <th scope="col" class="px-4 py-2.5 whitespace-nowrap">{{ $header }}</th>
                        @endforeach
                    </tr>
                </thead>
            @endif
            <tbody class="divide-y divide-line/80 bg-surface [&_td]:py-2.5 [&_td]:px-4">
                {{ $slot }}
            </tbody>
        </table>
    </div>

    @if ($pagination)
        <div class="border-t border-line bg-paper px-5 py-3.5">
            {{ $pagination }}
        </div>
    @endif
</div>
