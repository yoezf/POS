@php($selectedMethods = old('payment_methods', array_key_exists('business_name', session()->getOldInput()) ? [] : $chosen))
<fieldset class="min-w-0" aria-describedby="payment-methods-hint">
    <legend class="mb-1 font-bold text-stone-900">Metode pembayaran *</legend>
    <p id="payment-methods-hint" class="mb-3 text-sm text-stone-600">Pilih minimal satu metode yang akan tampil di kasir.</p>
    <div class="grid grid-cols-2 gap-2">
        @foreach(\App\Models\Setting::PAYMENT_METHODS as $key => $label)
            @continue($key === 'qris_dinamis')
            <label class="flex min-h-11 min-w-0 cursor-pointer items-center gap-2 rounded-lg border border-stone-200 px-2.5 py-2 text-sm hover:border-brand-500 has-[:checked]:border-brand-500 has-[:checked]:bg-brand-50">
                <input type="checkbox" name="payment_methods[]" value="{{ $key }}" class="shrink-0 rounded border-stone-400 text-brand-700 focus:ring-brand-600"
                    @checked(in_array($key, (array) $selectedMethods, true))>
                <span class="min-w-0 break-words">{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('payment_methods')" class="mt-2" />
</fieldset>
