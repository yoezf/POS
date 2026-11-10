@props([
    // [['label' => 'Tunai', 'value' => 1200000, 'text' => 'Rp1.200.000'], ...]
    'rows' => [],
    'tone' => 'bg-telang-500',
    'empty' => 'Belum ada data.',
])
@php $max = max(1, collect($rows)->max('value')); @endphp
@if(empty($rows))
    <p class="text-sm text-stone-500">{{ $empty }}</p>
@else
    <ul {{ $attributes->merge(['class' => 'space-y-3']) }} role="list">
        @foreach($rows as $r)
            <li>
                <div class="flex items-baseline justify-between gap-3 text-sm">
                    <span class="truncate text-stone-700">{{ $r['label'] }}</span>
                    <span class="tabular-nums font-semibold text-stone-900">{{ $r['text'] }}</span>
                </div>
                <div class="mt-1 h-2 rounded-full bg-stone-100" aria-hidden="true">
                    <div class="h-2 rounded-full {{ $tone }}" style="width: {{ max(2, $r['value'] / $max * 100) }}%"></div>
                </div>
            </li>
        @endforeach
    </ul>
@endif
