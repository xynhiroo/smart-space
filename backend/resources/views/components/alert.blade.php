@props([
    'type' => 'error',
    'dark' => false,
])

@php
    if ($dark) {
        $classes = [
            'error' => 'border-[#F87171]/60 bg-[#450A0A]/85 text-[#FECACA]',
            'warning' => 'border-[#FBBF24]/50 bg-[#451A03]/85 text-[#FDE68A]',
            'success' => 'border-[#6EE7B7]/40 bg-[#064E3B]/85 text-[#D1FAE5]',
            'info' => 'border-[#93C5FD]/40 bg-[#1E3A8A]/45 text-white',
        ][$type] ?? 'border-white/20 bg-white/10 text-white';
        $iconClass = [
            'error' => 'text-[#F87171]',
            'warning' => 'text-[#FBBF24]',
            'success' => 'text-[#6EE7B7]',
            'info' => 'text-[#93C5FD]',
        ][$type] ?? 'text-white';
    } else {
        $classes = [
            'error' => 'border-error/30 bg-bad-bg text-bad-text',
            'warning' => 'border-warn-text/30 bg-warn-bg text-warn-text',
            'success' => 'border-ok-text/30 bg-ok-bg text-ok-text',
            'info' => 'border-primary/30 bg-primary/5 text-ink',
        ][$type] ?? 'border-line bg-white text-ink';
        $iconClass = 'text-error';
    }
@endphp

<div {{ $attributes->merge(['class' => 'rounded-kontrol border px-4 py-3 text-sm flex items-start gap-3 '.$classes, 'role' => 'alert']) }}>
    @if ($type === 'error')
        <svg class="w-5 h-5 flex-shrink-0 {{ $iconClass }} mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/>
        </svg>
    @endif
    <div class="flex-1">
        {{ $slot }}
    </div>
</div>
