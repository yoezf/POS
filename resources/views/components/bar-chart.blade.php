@props([
    // [['label' => '10', 'value' => 1200000, 'tip' => 'Sel 10 Nov: Rp1.200.000', 'partial' => false], ...]
    'bars' => [],
    'tone' => 'bg-brand-600',
    'pale' => 'bg-brand-100',   // bars below the average line when one is shown
    'avg' => null,             // a value: draws a dashed amber line at it and pales the bars under it
    'avgLabel' => '',
    'height' => 'h-48',
    'format' => null,     // fn (float) => axis label
    'caption' => '',
    'whole' => false,     // counts: gridlines on whole numbers only
])
@php
    // One scale for bars and gridlines: round the top up to a 1-2-5 step so the labels are values the chart reaches.
    $max = max(1, collect($bars)->max('value'));
    $mag = 10 ** floor(log10($max));
    $steps = $whole ? [2, 4, 6, 8, 10] : [1, 2, 2.5, 5, 10];
    $top = collect($steps)->map(fn ($m) => $m * max($whole ? 1 : 0, $mag))->first(fn ($v) => $v >= $max) ?? 10 * $mag;
    $ticks = [$top, $top / 2, 0];
    $format ??= fn ($v) => $v >= 1e6 ? rtrim(rtrim(number_format($v / 1e6, 1, ',', '.'), '0'), ',') . ' jt' : ($v >= 1e3 ? round($v / 1e3) . ' rb' : (string) round($v));
    $every = count($bars) > 16 ? 2 : 1;
@endphp
<figure {{ $attributes->merge(['class' => 'w-full']) }}>
    <div class="flex gap-2">
        <div class="relative w-11 shrink-0 text-[11px] leading-none text-stone-500 tabular-nums {{ $height }}" aria-hidden="true">
            @foreach($ticks as $i => $t)<span class="absolute right-0 -translate-y-1/2" style="top: {{ $i * 50 }}%">{{ $format($t) }}</span>@endforeach
        </div>
        <div class="relative flex-1 {{ $height }}">
            <div class="absolute inset-0 flex flex-col justify-between pointer-events-none" aria-hidden="true">
                <div class="border-t border-dashed border-stone-200"></div>
                <div class="border-t border-dashed border-stone-200"></div>
                <div class="border-t border-stone-300"></div>
            </div>
            <ul class="absolute inset-0 flex items-end gap-[2px] sm:gap-1" role="list">
                @foreach($bars as $b)
                    <li class="group relative flex-1 h-full flex items-end justify-center rounded-sm outline-none focus-visible:bg-stone-100" tabindex="0" aria-label="{{ $b['tip'] }}">
                        <span class="relative w-full max-w-9" style="height: {{ $b['value'] > 0 ? max(1.5, $b['value'] / $top * 100) : 0 }}%">
                            <span @class(['block h-full w-full rounded-t-[5px] group-hover:opacity-80', $tone => !($b['partial'] ?? false) && ($avg === null || ($b['hi'] ?? false)), $pale => !($b['partial'] ?? false) && $avg !== null && !($b['hi'] ?? false), 'bar-partial' => $b['partial'] ?? false])></span>
                            <span class="pointer-events-none absolute bottom-full mb-1.5 left-1/2 -translate-x-1/2 z-10 hidden group-hover:block group-focus:block whitespace-nowrap rounded-md bg-kecap-900 px-2 py-1 text-xs text-white shadow-lg">{{ $b['tip'] }}</span>
                        </span>
                    </li>
                @endforeach
            </ul>
            @if($avg !== null && $avg > 0)
                <div class="absolute left-0 right-0 pointer-events-none border-t-2 border-dashed border-kunyit-400" style="bottom: {{ min(100, $avg / $top * 100) }}%" aria-hidden="true">
                    @if($avgLabel)<span class="absolute right-0 -top-5 rounded-full bg-kunyit-400 px-2 py-0.5 text-[10px] font-bold text-kecap-950">{{ $avgLabel }}</span>@endif
                </div>
            @endif
        </div>
    </div>
    <div class="flex gap-2 mt-1.5" aria-hidden="true">
        <div class="w-11 shrink-0"></div>
        <div class="flex-1 flex gap-[2px] sm:gap-1 text-[11px] text-stone-500 tabular-nums">
            @foreach($bars as $i => $b)<span class="flex-1 text-center truncate">{{ $i % $every === 0 ? $b['label'] : '' }}</span>@endforeach
        </div>
    </div>
    @if($caption)<figcaption class="sr-only">{{ $caption }}</figcaption>@endif
</figure>
