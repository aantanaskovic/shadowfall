@props(['x', 'y'])

@php
    $x = (float) $x;
    $y = (float) $y;

    $tooltipHorizontal = match (true) {
        $x < 15 => 'right',
        $x > 85 => 'left',
        default => 'center',
    };

    $tooltipVertical = match (true) {
        $tooltipHorizontal !== 'center' && $y > 25 && $y < 75 => 'center',
        $y <= 25 => 'bottom',
        default => 'top',
    };
@endphp

<div
    {{ $attributes->class([
        'pointer-events-none absolute z-[1000] opacity-0 shadow-[0_6px_25px_rgba(0,0,0,0.85)] backdrop-blur-sm transition-opacity duration-150 group-hover:opacity-100',

        // Horizontal positioning
        'left-full ml-3' => $tooltipHorizontal === 'right',
        'right-full mr-3' => $tooltipHorizontal === 'left',
        'left-1/2 -translate-x-1/2' => $tooltipHorizontal === 'center',

        // Vertical positioning
        'top-1/2 -translate-y-1/2' => $tooltipVertical === 'center',
        'top-full mt-3' => $tooltipVertical === 'bottom',
        'bottom-full mb-3' => $tooltipVertical === 'top',
    ]) }}>
    {{ $slot }}
</div>
