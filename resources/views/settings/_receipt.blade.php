<fieldset class="min-w-0 space-y-3">
    <legend class="mb-1 font-bold text-stone-900">Struk</legend>
    <div class="flex flex-wrap gap-x-5 gap-y-1" role="radiogroup" aria-label="Ukuran kertas struk">
        @foreach(['58' => '58 mm (printer kecil)', '80' => '80 mm'] as $value => $label)
            <label class="inline-flex min-h-11 cursor-pointer items-center gap-2 text-sm">
                <input type="radio" name="receipt_paper" value="{{ $value }}" class="border-stone-400 text-brand-700 focus:ring-brand-600"
                    @checked((string) old('receipt_paper', $s['receipt_paper']) === (string) $value)>
                {{ $label }}
            </label>
        @endforeach
    </div>
    <x-input-error :messages="$errors->get('receipt_paper')" />
    <div>
        <x-input-label for="receipt_footer" value="Pesan di bagian bawah struk (opsional)" />
        <x-text-input id="receipt_footer" name="receipt_footer" class="mt-1 block w-full" maxlength="120"
            :value="old('receipt_footer', $s['receipt_footer'])" />
        <x-input-error :messages="$errors->get('receipt_footer')" class="mt-1" />
    </div>
</fieldset>
