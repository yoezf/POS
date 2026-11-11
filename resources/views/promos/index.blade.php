<x-app-layout title="Promo & voucher">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); $dayName = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min']; @endphp
    <div class="max-w-4xl space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <p class="text-sm text-stone-600 max-w-xl">Promo yang kamu buat tampil sebagai tombol di kasir. Kasir tinggal mengetuk, tanpa perlu izin diskon. Server tetap memeriksa jadwal dan minimal belanja.</p>
            <a href="{{ route('promos.create') }}" class="inline-flex items-center gap-2 rounded-xl bg-brand-700 px-4 py-2 text-sm font-semibold text-white hover:bg-brand-800"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Promo baru</a>
        </div>
        <div class="bg-white border border-stone-100 rounded-2xl shadow-card divide-y divide-stone-100">
            @forelse($promos as $p)
                <a href="{{ route('promos.edit', $p) }}" class="flex flex-wrap items-center gap-3 p-4 hover:bg-stone-50">
                    <span class="grid h-10 w-10 shrink-0 place-items-center rounded-xl bg-kunyit-100 text-kunyit-700"><x-heroicon-o-ticket class="h-5 w-5" aria-hidden="true" /></span>
                    <span class="min-w-0 flex-1">
                        <span class="block font-semibold">{{ $p->name }} @unless($p->is_active)<span class="text-xs font-normal text-stone-500">(nonaktif)</span>@endunless</span>
                        <span class="block text-sm text-stone-600">
                            {{ $p->describe() }}
                            @if($p->days) · {{ collect($p->days)->map(fn ($d) => $dayName[$d])->implode(', ') }}@endif
                            @if($p->time_from) · {{ $p->time_from }}-{{ $p->time_to }}@endif
                            @if($p->starts_on || $p->ends_on) · {{ $p->starts_on?->format('d/m/Y') ?? '...' }} - {{ $p->ends_on?->format('d/m/Y') ?? '...' }}@endif
                            @if($p->code) · kode <span class="font-mono">{{ $p->code }}</span>@endif
                        </span>
                    </span>
                    <span class="text-right text-sm tabular-nums">
                        <span class="block font-semibold">{{ $used[$p->id]->n ?? 0 }}x dipakai</span>
                        <span class="block text-stone-500">{{ $rp($used[$p->id]->total ?? 0) }} dalam 30 hari</span>
                    </span>
                </a>
            @empty
                <p class="p-6 text-center text-sm text-stone-500">Belum ada promo. Contoh: "Happy Hour 20%" jam 14.00-17.00, atau "Voucher Rp5.000".</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
