<fieldset class="min-w-0 space-y-4">
    <legend class="mb-2 font-bold text-stone-900">Usaha</legend>
    <div>
        <x-input-label for="business_name" value="Nama usaha *" />
        <x-text-input id="business_name" name="business_name" class="mt-1 block w-full" required maxlength="100"
            :value="old('business_name', $s['business_name'] === 'Hormone Growth' ? '' : $s['business_name'])"
            placeholder="Kedai Kopi Senja" aria-describedby="business-name-hint"
            :aria-invalid="$errors->has('business_name') ? 'true' : 'false'" />
        <p id="business-name-hint" class="mt-1 text-xs text-stone-600">Nama ini tampil di kasir dan struk.</p>
        <x-input-error :messages="$errors->get('business_name')" class="mt-1" />
    </div>
    <div>
        <x-input-label for="logo" value="Logo (opsional)" />
        @if($s['logo'])
            <img src="{{ \App\Support\Tenancy::mediaUrl($s['logo']) }}" alt="Logo usaha saat ini" class="my-2 h-14 w-14 rounded-lg object-cover">
        @endif
        <input id="logo" type="file" name="logo" accept="image/png,image/jpeg,image/webp" aria-describedby="logo-hint"
            class="mt-1 block w-full rounded-md text-sm file:mr-3 file:rounded-md file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-800 focus-visible:outline-2 focus-visible:outline-brand-600">
        <p id="logo-hint" class="mt-1 text-xs text-stone-600">PNG, JPG, atau WebP, maksimal 2 MB.</p>
        <x-input-error :messages="$errors->get('logo')" class="mt-1" />
    </div>
</fieldset>
