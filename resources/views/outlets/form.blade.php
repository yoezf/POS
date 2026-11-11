<x-app-layout :title="$outlet->exists ? 'Ubah outlet' : 'Tambah outlet'">
    <form method="POST" action="{{ $outlet->exists ? route('outlets.update', $outlet) : route('outlets.store') }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-4 max-w-xl">
        @csrf
        @if($outlet->exists) @method('put') @endif
        <div>
            <x-input-label for="name" value="Nama outlet *" />
            <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $outlet->name)" required maxlength="100" />
        </div>
        <div>
            <x-input-label for="address" value="Alamat (tercetak di struk)" />
            <x-text-input id="address" name="address" class="mt-1 block w-full" :value="old('address', $outlet->address)" maxlength="255" />
        </div>
        <div>
            <x-input-label for="phone" value="Telepon / WhatsApp (tercetak di struk)" />
            <x-text-input id="phone" name="phone" class="mt-1 block w-full" inputmode="tel" :value="old('phone', $outlet->phone)" maxlength="30" />
        </div>
        @php $taxOn = \App\Support\Plan::has('tax'); @endphp
        <fieldset class="border-t border-stone-200 pt-4 space-y-4" @disabled(!$taxOn)>
            <legend class="font-semibold pe-2">Pajak &amp; service charge</legend>
            @unless($taxOn)
                <p class="text-sm rounded-lg bg-amber-50 text-amber-900 px-3 py-2">Pajak &amp; service charge ada di paket Usaha. <a href="{{ route('plan.show', ['fitur' => 'tax']) }}" class="font-semibold underline">Lihat paket</a></p>
            @endunless
            <p class="text-sm text-stone-600">Isi 0 kalau tidak dipungut. Service dihitung dari total setelah diskon, pajak dari total + service.</p>
            <div class="grid sm:grid-cols-3 gap-3">
                <div>
                    <x-input-label for="tax_name" value="Nama pajak" />
                    <x-text-input id="tax_name" name="tax_name" class="mt-1 block w-full" maxlength="20" :value="old('tax_name', $outlet->tax_name ?? 'PB1')" placeholder="PB1" />
                </div>
                <div>
                    <x-input-label for="tax_rate" value="Pajak (%)" />
                    <x-text-input id="tax_rate" name="tax_rate" type="number" step="0.01" min="0" max="100" inputmode="decimal" class="mt-1 block w-full" :value="old('tax_rate', (float) ($outlet->tax_rate ?? 0))" />
                </div>
                <div>
                    <x-input-label for="service_rate" value="Service charge (%)" />
                    <x-text-input id="service_rate" name="service_rate" type="number" step="0.01" min="0" max="100" inputmode="decimal" class="mt-1 block w-full" :value="old('service_rate', (float) ($outlet->service_rate ?? 0))" />
                </div>
            </div>
            <fieldset class="space-y-2 text-sm">
                <legend class="text-stone-700 mb-1">Harga menu</legend>
                <label class="flex items-start gap-2"><input type="radio" name="prices_include_tax" value="0" class="mt-1 border-stone-300 text-brand-700 focus:ring-brand-600" @checked(!old('prices_include_tax', $outlet->prices_include_tax))>
                    <span><strong>Belum termasuk</strong>: pajak dan service ditambahkan di struk (umum di resto).</span></label>
                <label class="flex items-start gap-2"><input type="radio" name="prices_include_tax" value="1" class="mt-1 border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('prices_include_tax', $outlet->prices_include_tax))>
                    <span><strong>Sudah termasuk</strong>: yang dibayar sama dengan harga menu, struk hanya menyebut pajaknya (umum di kafe).</span></label>
            </fieldset>
        </fieldset>
        <label class="flex items-center gap-2 text-sm">
            <input type="hidden" name="is_active" value="0">
            <input type="checkbox" name="is_active" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('is_active', $outlet->is_active))>
            Outlet aktif
        </label>
        <div class="flex gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <a href="{{ route('outlets.index') }}" class="px-4 py-2 text-sm text-stone-600 hover:underline">Batal</a>
        </div>
    </form>
</x-app-layout>
