<x-app-layout title="Satuan">
    <div class="grid gap-6 max-w-3xl">
        <p class="text-sm text-stone-600">Satuan turunan dihitung dari satuan dasarnya. Contoh: <b>Gram</b> dasarnya <b>Kg</b> dengan nilai <b>0,001</b>, jadi resep boleh ditulis dalam gram walau stok dicatat dalam kg.</p>

        <form method="POST" action="{{ route('units.store') }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-36">
                <x-input-label for="new-unit" value="Satuan baru" />
                <x-text-input id="new-unit" name="name" class="mt-1 block w-full" required maxlength="30" placeholder="mis. Botol, Ons" />
            </div>
            <div class="min-w-36">
                <x-input-label for="new-base" value="Dasar (opsional)" />
                <select id="new-base" name="base_id" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="">Ini satuan dasar</option>
                    @foreach($bases as $base)<option value="{{ $base->id }}">{{ $base->name }}</option>@endforeach
                </select>
            </div>
            <div class="w-32">
                <x-input-label for="new-factor" value="1 satuan = ... dasar" />
                <x-text-input id="new-factor" name="factor" type="number" step="any" min="0" class="mt-1 block w-full" placeholder="mis. 0.1" />
            </div>
            <x-primary-button>Tambah</x-primary-button>
        </form>

        <div class="bg-white border border-stone-100 rounded-2xl shadow-card divide-y divide-stone-100">
            @foreach($units as $unit)
                <form method="POST" action="{{ route('units.update', $unit) }}" class="p-3 flex flex-wrap items-center gap-3">
                    @csrf
                    @method('put')
                    <label class="sr-only" for="unit-{{ $unit->id }}">Nama satuan</label>
                    <x-text-input id="unit-{{ $unit->id }}" name="name" class="w-32" required maxlength="30" :value="$unit->name" />
                    <label class="sr-only" for="base-{{ $unit->id }}">Dasar</label>
                    <select id="base-{{ $unit->id }}" name="base_id" class="rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Satuan dasar</option>
                        @foreach($bases as $base)
                            @if($base->id !== $unit->id)<option value="{{ $base->id }}" @selected($unit->base_id === $base->id)>{{ $base->name }}</option>@endif
                        @endforeach
                    </select>
                    <label class="sr-only" for="factor-{{ $unit->id }}">Nilai terhadap dasar</label>
                    <x-text-input id="factor-{{ $unit->id }}" name="factor" type="number" step="any" min="0" class="w-28" :value="$unit->base_id ? rtrim(rtrim(number_format($unit->factor, 6, '.', ''), '0'), '.') : ''" />
                    <span class="text-sm text-stone-500 flex-1">{{ $unit->base_id ? '1 ' . $unit->name . ' = ' . rtrim(rtrim(number_format($unit->factor, 6, ',', '.'), '0'), ',') . ' ' . $unit->base->name : '' }}</span>
                    <x-secondary-button type="submit">Simpan</x-secondary-button>
                </form>
            @endforeach
        </div>
    </div>
</x-app-layout>
