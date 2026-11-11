<x-app-layout title="Pengeluaran">
    @php $rp = fn ($v) => 'Rp' . number_format((float) $v, 0, ',', '.'); $prev = $month->copy()->subMonthNoOverflow(); $next = $month->copy()->addMonthNoOverflow(); @endphp
    <div class="grid gap-5 max-w-4xl">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <form method="GET" class="flex items-center gap-2">
                @if($outlets->count() > 1)
                    <label for="outlet" class="sr-only">Outlet</label>
                    <select id="outlet" name="outlet" onchange="this.form.submit()" class="rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($outlet->id === $o->id)>{{ $o->name }}</option>@endforeach
                    </select>
                @endif
                <input type="hidden" name="bulan" value="{{ $month->format('Y-m') }}">
            </form>
            <div class="flex items-center gap-2 text-sm">
                <a href="{{ route('expenses.index', ['outlet' => $outlet->id, 'bulan' => $prev->format('Y-m')]) }}" class="rounded-lg border border-stone-300 bg-white p-2 hover:bg-stone-50" aria-label="Bulan sebelumnya"><x-heroicon-o-chevron-left class="h-4 w-4" aria-hidden="true" /></a>
                <span class="min-w-32 text-center font-semibold">{{ $month->translatedFormat('F Y') }}</span>
                <a href="{{ route('expenses.index', ['outlet' => $outlet->id, 'bulan' => $next->format('Y-m')]) }}" class="rounded-lg border border-stone-300 bg-white p-2 hover:bg-stone-50" aria-label="Bulan berikutnya"><x-heroicon-o-chevron-right class="h-4 w-4" aria-hidden="true" /></a>
            </div>
        </div>

        <form method="POST" action="{{ route('expenses.store', ['outlet' => $outlet->id]) }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-4 space-y-3">
            @csrf
            <h2 class="font-semibold">Catat pengeluaran</h2>
            <div class="grid sm:grid-cols-4 gap-3">
                <div>
                    <x-input-label for="category_id" value="Kategori *" />
                    <select id="category_id" name="category_id" required class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        @foreach($categories as $c)<option value="{{ $c->id }}" @selected((string) old('category_id') === (string) $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="spent_on" value="Tanggal *" />
                    <x-text-input id="spent_on" name="spent_on" type="date" class="mt-1 block w-full" :value="old('spent_on', today()->format('Y-m-d'))" :max="today()->format('Y-m-d')" required />
                    <x-input-error :messages="$errors->get('spent_on')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="amount" value="Nominal (Rp) *" />
                    <x-text-input id="amount" name="amount" type="number" min="0" step="any" inputmode="numeric" class="mt-1 block w-full" :value="old('amount')" required />
                    <x-input-error :messages="$errors->get('amount')" class="mt-1" />
                </div>
                <div>
                    <x-input-label for="note" value="Catatan" />
                    <x-text-input id="note" name="note" class="mt-1 block w-full" maxlength="255" :value="old('note')" placeholder="mis. token listrik" />
                </div>
            </div>
            <label class="flex items-center gap-2 text-sm">
                <input type="checkbox" name="from_drawer" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('from_drawer'))>
                Diambil dari laci kasir <span class="text-stone-500">(mengurangi uang tunai yang seharusnya ada di shift yang sedang buka)</span>
            </label>
            <x-input-error :messages="$errors->get('from_drawer')" />
            <x-primary-button class="gap-2"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Simpan</x-primary-button>
            <p class="text-xs text-stone-500">Beli bahan baku dicatat di menu Pembelian, bukan di sini, agar tidak terhitung dua kali di laba rugi.</p>
        </form>

        <div class="grid lg:grid-cols-3 gap-5">
            <div class="lg:col-span-2 bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-stone-50 text-left text-stone-600"><tr><th class="px-4 py-3">Tanggal</th><th class="px-4 py-3">Kategori</th><th class="px-4 py-3">Catatan</th><th class="px-4 py-3 text-right">Nominal</th><th class="px-4 py-3"><span class="sr-only">Hapus</span></th></tr></thead>
                    <tbody class="divide-y divide-stone-100">
                        @forelse($rows as $e)
                            <tr>
                                <td class="px-4 py-2.5 whitespace-nowrap">{{ $e->spent_on->format('d/m') }}</td>
                                <td class="px-4 py-2.5">{{ $e->category->name }}@if($e->from_drawer)<span class="ml-1 rounded bg-kunyit-100 px-1.5 py-0.5 text-xs text-kunyit-800">laci</span>@endif</td>
                                <td class="px-4 py-2.5 text-stone-600">{{ $e->note }}<span class="block text-xs text-stone-400">{{ $e->user->name ?? '-' }}</span></td>
                                <td class="px-4 py-2.5 text-right tabular-nums">{{ $rp($e->amount) }}</td>
                                <td class="px-2 py-2.5 text-right">
                                    <form method="POST" action="{{ route('expenses.destroy', $e) }}" onsubmit="return confirm('Hapus pengeluaran ini?')">
                                        @csrf @method('delete')
                                        <button class="rounded-lg p-1.5 text-stone-500 hover:bg-red-50 hover:text-red-700" aria-label="Hapus pengeluaran"><x-heroicon-o-trash class="h-4 w-4" aria-hidden="true" /></button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="px-4 py-6 text-center text-stone-500">Belum ada pengeluaran bulan ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="space-y-4">
                <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-4" aria-label="Total per kategori">
                    <p class="text-sm text-stone-600">Total bulan ini</p>
                    <p class="text-2xl font-bold tabular-nums">{{ $rp($rows->sum('amount')) }}</p>
                    <ul class="mt-3 space-y-1.5 text-sm">
                        @foreach($byCategory as $c)<li class="flex justify-between gap-2"><span>{{ $c->name }}</span><span class="tabular-nums">{{ $rp($c->total) }}</span></li>@endforeach
                    </ul>
                </section>
                <form method="POST" action="{{ route('expenses.categories.store') }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-4 space-y-2">
                    @csrf
                    <x-input-label for="cat-name" value="Kategori baru" />
                    <div class="flex gap-2">
                        <x-text-input id="cat-name" name="name" class="flex-1" maxlength="50" required placeholder="mis. Internet" />
                        <x-secondary-button type="submit">Tambah</x-secondary-button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
