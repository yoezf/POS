{{-- Business fields shared by Pengaturan usaha and Panduan Awal. Needs $s (settings) and $chosen (payment keys). --}}
<fieldset class="space-y-4">
    <legend class="font-semibold mb-1">Usaha</legend>
    <div>
        <x-input-label for="business_name" value="Nama usaha *" />
        <x-text-input id="business_name" name="business_name" class="mt-1 block w-full" required maxlength="100"
            :value="old('business_name', $s['business_name'] === 'Hormone Growth' ? '' : $s['business_name'])" placeholder="mis. Kedai Kopi Senja" />
        <p class="text-xs text-stone-500 mt-1">Tampil di struk, layar kasir, dan pesan WhatsApp.</p>
    </div>
    <div>
        <x-input-label for="logo" value="Logo (opsional)" />
        @if($s['logo'])
            <img src="{{ asset('storage/' . $s['logo']) }}" alt="Logo sekarang" class="h-14 w-14 rounded-lg object-cover my-2">
        @endif
        <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" class="mt-1 block w-full text-sm">
        <p class="text-xs text-stone-500 mt-1">PNG, JPG, atau WebP, maksimal 2 MB.</p>
    </div>
</fieldset>

<fieldset>
    <legend class="font-semibold mb-2">Metode bayar yang diterima *</legend>
    <div class="flex flex-wrap gap-x-5 gap-y-2">
        @foreach(\App\Models\Setting::PAYMENT_METHODS as $key => $label)
            @continue($key === 'qris_dinamis')
            <label class="inline-flex items-center gap-2 text-sm min-h-8">
                <input type="checkbox" name="payment_methods[]" value="{{ $key }}" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600"
                    @checked(in_array($key, old('payment_methods', $chosen), true))>
                {{ $label }}
            </label>
        @endforeach
    </div>
</fieldset>

<fieldset class="space-y-3">
    <legend class="font-semibold mb-1">Struk</legend>
    <div class="flex flex-wrap gap-5" role="radiogroup" aria-label="Ukuran kertas struk">
        @foreach(['58' => 'Kertas 58 mm (printer kecil)', '80' => 'Kertas 80 mm'] as $value => $label)
            <label class="inline-flex items-center gap-2 text-sm">
                <input type="radio" name="receipt_paper" value="{{ $value }}" class="border-stone-300 text-brand-700 focus:ring-brand-600"
                    @checked((string) old('receipt_paper', $s['receipt_paper']) === (string) $value)>
                {{ $label }}
            </label>
        @endforeach
    </div>
    <div>
        <x-input-label for="receipt_footer" value="Ucapan di bawah struk" />
        <x-text-input id="receipt_footer" name="receipt_footer" class="mt-1 block w-full" maxlength="120"
            :value="old('receipt_footer', $s['receipt_footer'])" />
    </div>
</fieldset>
