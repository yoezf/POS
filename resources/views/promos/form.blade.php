<x-app-layout :title="$promo->exists ? 'Ubah promo' : 'Promo baru'">
    @php $dayName = [1 => 'Sen', 2 => 'Sel', 3 => 'Rab', 4 => 'Kam', 5 => 'Jum', 6 => 'Sab', 7 => 'Min']; $chosen = old('days', $promo->days ?? []); @endphp
    <form method="POST" action="{{ $promo->exists ? route('promos.update', $promo) : route('promos.store') }}" x-data="{ type: @js(old('type', $promo->type)) }"
          class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-4 max-w-xl">
        @csrf
        @if($promo->exists) @method('put') @endif
        <div>
            <x-input-label for="name" value="Nama promo *" />
            <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $promo->name)" required maxlength="60" placeholder="mis. Happy Hour 20%" />
            <x-input-error :messages="$errors->get('name')" class="mt-1" />
        </div>
        <div class="grid sm:grid-cols-3 gap-4">
            <div>
                <x-input-label for="type" value="Jenis *" />
                <select id="type" name="type" x-model="type" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    <option value="percent">Persen (%)</option>
                    <option value="amount">Rupiah (Rp)</option>
                </select>
            </div>
            <div>
                <x-input-label for="value" value="Besar diskon *" />
                <x-text-input id="value" name="value" type="number" step="any" min="0" class="mt-1 block w-full" :value="old('value', $promo->value)" required />
                <x-input-error :messages="$errors->get('value')" class="mt-1" />
            </div>
            <div x-show="type === 'percent'">
                <x-input-label for="max_discount" value="Maksimal diskon (Rp)" />
                <x-text-input id="max_discount" name="max_discount" type="number" step="any" min="0" class="mt-1 block w-full" :value="old('max_discount', $promo->max_discount)" placeholder="tanpa batas" />
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="min_spend" value="Minimal belanja (Rp)" />
                <x-text-input id="min_spend" name="min_spend" type="number" step="any" min="0" class="mt-1 block w-full" :value="old('min_spend', $promo->min_spend)" />
            </div>
            <div>
                <x-input-label for="code" value="Kode voucher (opsional)" />
                <x-text-input id="code" name="code" class="mt-1 block w-full font-mono" :value="old('code', $promo->code)" maxlength="30" autocapitalize="none" placeholder="mis. HEMAT5" />
                <x-input-error :messages="$errors->get('code')" class="mt-1" />
                <p class="text-xs text-stone-500 mt-1">Kasir bisa mengetik kode ini untuk mencari promo.</p>
            </div>
        </div>
        <fieldset class="space-y-2">
            <legend class="text-sm font-medium">Hari berlaku</legend>
            <div class="flex flex-wrap gap-2">
                @foreach($dayName as $n => $label)
                    <label class="inline-flex items-center gap-1.5 rounded-full border border-stone-300 px-3 py-1.5 text-sm has-[:checked]:bg-brand-700 has-[:checked]:text-white has-[:checked]:border-brand-700">
                        <input type="checkbox" name="days[]" value="{{ $n }}" class="sr-only" @checked(in_array($n, array_map('intval', $chosen)))> {{ $label }}
                    </label>
                @endforeach
            </div>
            <p class="text-xs text-stone-500">Tidak ada yang dipilih berarti berlaku setiap hari.</p>
        </fieldset>
        <div class="grid sm:grid-cols-2 gap-4">
            <div>
                <x-input-label for="time_from" value="Jam mulai" />
                <x-text-input id="time_from" name="time_from" type="time" class="mt-1 block w-full" :value="old('time_from', $promo->time_from)" />
                <x-input-error :messages="$errors->get('time_from')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="time_to" value="Jam selesai" />
                <x-text-input id="time_to" name="time_to" type="time" class="mt-1 block w-full" :value="old('time_to', $promo->time_to)" />
                <x-input-error :messages="$errors->get('time_to')" class="mt-1" />
            </div>
            <div>
                <x-input-label for="starts_on" value="Mulai tanggal" />
                <x-text-input id="starts_on" name="starts_on" type="date" class="mt-1 block w-full" :value="old('starts_on', $promo->starts_on?->format('Y-m-d'))" />
            </div>
            <div>
                <x-input-label for="ends_on" value="Sampai tanggal" />
                <x-text-input id="ends_on" name="ends_on" type="date" class="mt-1 block w-full" :value="old('ends_on', $promo->ends_on?->format('Y-m-d'))" />
                <x-input-error :messages="$errors->get('ends_on')" class="mt-1" />
            </div>
        </div>
        <div>
            <x-input-label for="outlet_id" value="Outlet" />
            <select id="outlet_id" name="outlet_id" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                <option value="">Semua outlet</option>
                @foreach($outlets as $o)
                    <option value="{{ $o->id }}" @selected((string) old('outlet_id', $promo->outlet_id) === (string) $o->id)>{{ $o->name }}</option>
                @endforeach
            </select>
        </div>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('is_active', $promo->is_active))>
            Promo aktif (tampil di kasir)
        </label>
        <div class="flex gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <a href="{{ route('promos.index') }}" class="px-4 py-2 text-sm text-stone-600 hover:underline">Batal</a>
        </div>
    </form>
</x-app-layout>
