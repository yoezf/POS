@props([
    'percent' => 0,            // 0-100
    'label' => '',
    'color' => '#2d7a5e',
])
@php $p = max(0, min(100, (float) $percent)); @endphp
<div {{ $attributes->merge(['class' => 'relative h-32 w-32']) }}>
    <svg viewBox="0 0 42 42" class="h-full w-full" role="img" aria-label="{{ $label }}: {{ round($p) }} persen">
        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#e3ebe7" stroke-width="4.6" />
        <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $color }}" stroke-width="4.6" stroke-linecap="round"
                stroke-dasharray="{{ round($p, 2) }} {{ round(100 - $p, 2) }}" stroke-dashoffset="25" />
    </svg>
    <div class="absolute inset-0 grid place-content-center text-center leading-tight">
        <span class="text-2xl font-extrabold tabular-nums">{{ round($p) }}%</span>
    </div>
</div>
