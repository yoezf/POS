@props([
    'values' => [],            // numbers, oldest first
    'stroke' => '#2d7a5e',
    'area' => true,
])
@php
    // Decoration next to a number that already says the same thing, so it is hidden from screen readers.
    $vals = array_values(array_map('floatval', $values));
    $n = count($vals);
    if ($n < 2) { $vals = [0, 0]; $n = 2; }
    $min = min($vals); $max = max($vals); $range = max(1e-9, $max - $min);
    $w = 100; $h = 32; $pad = 3;
    $pts = [];
    foreach ($vals as $i => $v) {
        $pts[] = [$i / ($n - 1) * $w, $h - $pad - ($max == $min ? 0.5 : ($v - $min) / $range) * ($h - 2 * $pad)];
    }
    $d = 'M' . round($pts[0][0], 2) . ',' . round($pts[0][1], 2);
    for ($i = 1; $i < $n; $i++) {
        $cx = ($pts[$i - 1][0] + $pts[$i][0]) / 2;
        $d .= ' C' . round($cx, 2) . ',' . round($pts[$i - 1][1], 2) . ' ' . round($cx, 2) . ',' . round($pts[$i][1], 2) . ' ' . round($pts[$i][0], 2) . ',' . round($pts[$i][1], 2);
    }
    $last = $pts[$n - 1];
@endphp
<svg viewBox="0 0 100 32" preserveAspectRatio="none" {{ $attributes->merge(['class' => 'w-full h-9 overflow-visible']) }} aria-hidden="true">
    @if($area)<path d="{{ $d }} L{{ $w }},{{ $h }} L0,{{ $h }} Z" fill="{{ $stroke }}" fill-opacity="0.12" />@endif
    <path d="{{ $d }}" fill="none" stroke="{{ $stroke }}" stroke-width="2" stroke-linecap="round" vector-effect="non-scaling-stroke" />
</svg>
