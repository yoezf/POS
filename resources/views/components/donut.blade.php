@props([
    // [['label' => 'Tunai', 'value' => 1200000, 'text' => 'Rp1.200.000'], ...]
    'segments' => [],
    'center' => '',            // big text in the middle
    'caption' => '',           // small text under it
    'empty' => 'Belum ada data.',
    'stack' => false,          // donut above its legend (narrow cards)
])
@php
    // One hue order for every donut (checked: each slice also has a legend row with its own label and value).
    $colors = ['#2d7a5e', '#f2a72c', '#a143b8', '#9696de', '#35b088', '#b86812'];
    $total = max(0.0, (float) collect($segments)->sum('value'));
    $cum = 0.0;
    $many = count($segments) > 1;
@endphp
@if($total <= 0)
    <p class="text-sm text-stone-500">{{ $empty }}</p>
@else
    <div {{ $attributes->merge(['class' => $stack ? 'flex flex-col items-center gap-5' : 'flex flex-col sm:flex-row items-center gap-5']) }}>
        <div class="relative h-36 w-36 shrink-0">
            <svg viewBox="0 0 42 42" class="h-full w-full -rotate-0" role="img" aria-label="{{ $caption }}: {{ collect($segments)->map(fn ($s) => $s['label'] . ' ' . $s['text'])->implode(', ') }}">
                <circle cx="21" cy="21" r="15.9155" fill="none" stroke="#eef1ee" stroke-width="5.2" />
                @foreach($segments as $i => $s)
                    @php
                        $len = $s['value'] / $total * 100;
                        $dash = $many ? max(0.4, $len - 1.2) : $len;   // a small surface gap between slices
                        $offset = 25 - $cum - ($many ? 0.6 : 0);
                        $cum += $len;
                    @endphp
                    <circle cx="21" cy="21" r="15.9155" fill="none" stroke="{{ $colors[$i % count($colors)] }}" stroke-width="5.2"
                            stroke-dasharray="{{ round($dash, 3) }} {{ round(100 - $dash, 3) }}" stroke-dashoffset="{{ round($offset, 3) }}" />
                @endforeach
            </svg>
            <div class="absolute inset-0 grid place-content-center text-center leading-tight">
                <span class="text-lg font-extrabold tabular-nums">{{ $center }}</span>
                <span class="text-[11px] text-stone-500">{{ $caption }}</span>
            </div>
        </div>
        <ul class="w-full space-y-2.5 text-sm" role="list">
            @foreach($segments as $i => $s)
                <li class="flex items-center gap-2.5">
                    <span class="h-2.5 w-2.5 shrink-0 rounded-full" style="background: {{ $colors[$i % count($colors)] }}" aria-hidden="true"></span>
                    <span class="flex-1 truncate text-stone-700">{{ $s['label'] }}</span>
                    <span class="tabular-nums font-semibold">{{ $s['text'] }}</span>
                </li>
            @endforeach
        </ul>
    </div>
@endif
