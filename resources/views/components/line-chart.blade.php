@props([
    // [['label' => '09', 'value' => 3, 'tip' => '09.00: 3 transaksi'], ...]
    'points' => [],
    'color' => '#2d7a5e',
    'format' => null,
    'height' => 160,
    'caption' => '',
])
@php
    $format ??= fn ($v) => (string) round($v);
    $vals = array_map(fn ($p) => (float) $p['value'], $points);
    $n = count($vals);
    $maxV = max(1.0, ...($vals ?: [1.0]));
    $mag = 10 ** floor(log10($maxV));
    $top = collect([2, 4, 6, 8, 10])->map(fn ($m) => $m * max(1, $mag))->first(fn ($v) => $v >= $maxV) ?? 10 * $mag;
    $W = 600; $H = (int) $height; $l = 30; $r = 10; $t = 12; $b = 22;
    $x = fn ($i) => $l + ($n > 1 ? $i / ($n - 1) : 0.5) * ($W - $l - $r);
    $y = fn ($v) => $t + (1 - $v / $top) * ($H - $t - $b);
    $coords = [];
    foreach ($vals as $i => $v) { $coords[] = [$x($i), $y($v)]; }
    $d = $n ? 'M' . round($coords[0][0], 1) . ',' . round($coords[0][1], 1) : '';
    for ($i = 1; $i < $n; $i++) {
        $cx = ($coords[$i - 1][0] + $coords[$i][0]) / 2;
        $d .= ' C' . round($cx, 1) . ',' . round($coords[$i - 1][1], 1) . ' ' . round($cx, 1) . ',' . round($coords[$i][1], 1) . ' ' . round($coords[$i][0], 1) . ',' . round($coords[$i][1], 1);
    }
    $peak = $n ? array_search(max($vals), $vals) : null;
    $every = $n > 14 ? 2 : 1;
@endphp
<figure {{ $attributes->merge(['class' => 'w-full']) }}>
    <svg viewBox="0 0 {{ $W }} {{ $H }}" class="w-full h-auto" role="img" aria-label="{{ $caption }}">
        @foreach([0, 0.5, 1] as $g)
            @php $gy = $t + (1 - $g) * ($H - $t - $b); @endphp
            <line x1="{{ $l }}" x2="{{ $W - $r }}" y1="{{ $gy }}" y2="{{ $gy }}" stroke="{{ $g == 0 ? '#cfd8d3' : '#e3e9e5' }}" stroke-width="1" @if($g > 0) stroke-dasharray="3 4" @endif />
            <text x="{{ $l - 6 }}" y="{{ $gy + 3.5 }}" text-anchor="end" font-size="10.5" fill="#6b7a73">{{ $format($g * $top) }}</text>
        @endforeach
        @if($n)
            <path d="{{ $d }} L{{ round($coords[$n - 1][0], 1) }},{{ $H - $b }} L{{ round($coords[0][0], 1) }},{{ $H - $b }} Z" fill="{{ $color }}" fill-opacity="0.10" />
            <path d="{{ $d }}" fill="none" stroke="{{ $color }}" stroke-width="2.6" stroke-linecap="round" stroke-linejoin="round" />
            @foreach($points as $i => $p)
                <g tabindex="0" class="outline-none focus-visible:[&>circle]:stroke-[3]">
                    <title>{{ $p['tip'] }}</title>
                    <circle cx="{{ round($coords[$i][0], 1) }}" cy="{{ round($coords[$i][1], 1) }}" r="{{ $i === $peak ? 5 : 3.2 }}" fill="{{ $i === $peak ? $color : '#fff' }}" stroke="{{ $color }}" stroke-width="2" />
                    <circle cx="{{ round($coords[$i][0], 1) }}" cy="{{ round($coords[$i][1], 1) }}" r="11" fill="transparent" />
                </g>
                @if($i % $every === 0)
                    <text x="{{ round($coords[$i][0], 1) }}" y="{{ $H - 6 }}" text-anchor="middle" font-size="10.5" fill="#6b7a73">{{ $p['label'] }}</text>
                @endif
            @endforeach
        @endif
    </svg>
    @if($caption)<figcaption class="sr-only">{{ $caption }}</figcaption>@endif
</figure>
