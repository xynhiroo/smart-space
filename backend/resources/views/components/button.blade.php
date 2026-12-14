@props([
    'variant' => 'primary', // primary | secondary | danger | ghost
    'size' => 'md',        // sm | md | lg
    'type' => 'button',
    'loading' => false,
    'icon' => null,
])

@php
    $baseClasses = 'inline-flex items-center justify-center font-medium transition-all duration-150 motion-safe:active:scale-[0.98] rounded-[8px] focus:outline-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[#112250] disabled:opacity-50 disabled:cursor-not-allowed select-none';

    $sizeClasses = [
        'sm' => 'min-h-[44px] px-3 py-1.5 text-xs gap-1.5',
        'md' => 'min-h-[44px] px-4 py-2 text-sm gap-2', // Target sentuh minimal 44px (IMK/WCAG)
        'lg' => 'min-h-[48px] px-6 py-2.5 text-base gap-2.5',
    ][$size] ?? 'min-h-[44px] px-4 py-2 text-sm gap-2';

    // Map legacy variants for backward compatibility
    $normalizedVariant = match($variant) {
        'default', 'primary' => 'primary',
        'dark', 'secondary' => 'secondary',
        'danger' => 'danger',
        'ghost' => 'ghost',
        default => 'primary',
    };

    $variantClasses = [
        'primary' => 'bg-[#112250] text-white border border-[#E0C58F]/25 hover:bg-[#1B326E] active:bg-[#0B1635]',
        'secondary' => 'bg-surface text-ink border border-line hover:bg-paper hover:border-[#112250]/40 active:bg-line/40',
        'danger' => 'bg-error text-surface hover:bg-bad-text active:bg-bad-text',
        'ghost' => 'bg-transparent text-primary hover:bg-line/30 active:bg-line/50',
    ][$normalizedVariant];

    $classes = "{$baseClasses} {$sizeClasses} {$variantClasses}";
@endphp

<button
    type="{{ $type }}"
    {{ $attributes->merge(['class' => $classes]) }}
    @if($loading) disabled aria-busy="true" @endif
>
    @if ($loading)
        <svg class="animate-spin -ml-0.5 mr-2 h-4 w-4 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
        </svg>
    @elseif ($icon)
        <span class="inline-flex shrink-0 items-center justify-center text-current" aria-hidden="true">
            {!! $icon !!}
        </span>
    @endif

    <span>{{ $slot }}</span>
</button>
