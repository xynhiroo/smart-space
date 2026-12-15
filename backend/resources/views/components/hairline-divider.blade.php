@props([
    'spacing' => 'my-0',
])

<hr {{ $attributes->merge(['class' => "border-0 border-t border-line {$spacing}"]) }} aria-hidden="true">
