<x-app-layout title="Pengaturan usaha">
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-6 max-w-2xl">
        @csrf
        @method('put')
        @include('settings._business')

        <fieldset class="border-t border-stone-200 pt-5 space-y-4">
            <legend class="font-semibold pe-2">Diskon di kasir</legend>
            <p class="text-sm text-stone-600">Kasir boleh memberi diskon manual sampai batas ini (wajib tulis alasan). Di atasnya perlu PIN atasan. Isi 0 bila semua diskon manual harus disetujui atasan. Berlaku di paket Usaha ke atas.</p>
            <div class="max-w-xs">
                <x-input-label for="discount_limit_pct" value="Batas diskon tanpa PIN (%)" />
                <x-text-input id="discount_limit_pct" name="discount_limit_pct" type="number" step="1" min="0" max="100" class="mt-1 block w-full" :value="old('discount_limit_pct', $s['discount_limit_pct'])" />
            </div>
        </fieldset>

        <fieldset class="border-t border-stone-200 pt-5 space-y-4">
            <legend class="font-semibold pe-2">Peringatan margin</legend>
            <p class="text-sm text-stone-600">Menu ditandai bila margin di bawah batas, atau turun sekian poin dibanding rata-rata 30 hari terakhir (mis. karena harga bahan naik).</p>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <x-input-label for="margin_min" value="Margin minimal (%)" />
                    <x-text-input id="margin_min" name="margin_min" type="number" step="1" min="0" max="100" class="mt-1 block w-full" :value="old('margin_min', $s['margin_min'])" />
                </div>
                <div>
                    <x-input-label for="margin_drop" value="Tandai bila turun (poin)" />
                    <x-text-input id="margin_drop" name="margin_drop" type="number" step="1" min="0" max="100" class="mt-1 block w-full" :value="old('margin_drop', $s['margin_drop'])" />
                </div>
            </div>
        </fieldset>

        <fieldset id="whatsapp" class="border-t border-stone-200 pt-5 space-y-4">
            <legend class="font-semibold pe-2">Ringkasan harian ke WhatsApp</legend>
            <p class="text-sm text-stone-600">Dikirim otomatis jam {{ config('pos.summary_at') }} lewat layanan Fonnte. Pakai nomor pengirim khusus, bukan nomor pribadi: layanan tidak resmi bisa membuat nomor pengirim diblokir WhatsApp.</p>
            <div>
                <x-input-label for="owner_whatsapp" value="Nomor WhatsApp owner (penerima)" />
                <x-text-input id="owner_whatsapp" name="owner_whatsapp" class="mt-1 block w-full" inputmode="tel" maxlength="200" :value="old('owner_whatsapp', $s['owner_whatsapp'])" placeholder="0812xxxx, 0813xxxx" />
            </div>
            <div>
                <x-input-label for="wa_token" value="Token Fonnte (dari dashboard Fonnte)" />
                <x-text-input id="wa_token" name="wa_token" type="password" autocomplete="off" class="mt-1 block w-full" maxlength="200"
                    :placeholder="$s['wa_token'] ? 'Tersimpan. Isi hanya untuk mengganti.' : 'Belum diisi'" />
                @if($s['wa_token'])
                    <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="wa_token_clear" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600"> Hapus token</label>
                @endif
            </div>
        </fieldset>
        @if(\App\Support\Plan::has('ai'))
        <fieldset id="ai" class="border-t border-stone-200 pt-5 space-y-4">
            <legend class="font-semibold pe-2">Asisten AI (Tanya AI)</legend>
            <input type="hidden" name="ai_form" value="1">
            <p class="text-sm text-stone-600">Pemilik dan admin bisa bertanya lewat chat: rangkuman penjualan, laba, menu terlaris, stok. AI hanya membaca laporan yang sudah ada dan tidak bisa mengubah data. Butuh internet dan kunci API Claude milik usaha ini (dari console.anthropic.com); biaya pemakaian ditagih ke akun kunci itu.</p>
            <div>
                <x-input-label for="ai_api_key" value="Kunci API Claude" />
                <x-text-input id="ai_api_key" name="ai_api_key" type="password" autocomplete="off" class="mt-1 block w-full font-mono" maxlength="300"
                    :placeholder="$s['ai_api_key'] ? 'Tersimpan. Isi hanya untuk mengganti.' : 'sk-ant-...'" />
                <x-input-error :messages="$errors->get('ai_api_key')" class="mt-1" />
                @if($s['ai_api_key'])
                    <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="ai_api_key_clear" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600"> Hapus kunci</label>
                @endif
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <x-input-label for="ai_model" value="Model" />
                    <select id="ai_model" name="ai_model" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        @foreach(\App\Services\Ai\ClaudeProvider::MODELS as $id => $label)
                            <option value="{{ $id }}" @selected(old('ai_model', $s['ai_model']) === $id)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="ai_daily_limit" value="Batas pertanyaan per orang per hari" />
                    <x-text-input id="ai_daily_limit" name="ai_daily_limit" type="number" min="1" max="500" class="mt-1 block w-full" :value="old('ai_daily_limit', $s['ai_daily_limit'])" />
                </div>
            </div>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="ai_consent" value="1" class="mt-0.5 rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('ai_consent', $s['ai_enabled'] === '1'))>
                <span>Saya setuju angka ringkasan (penjualan, nama menu, nama kasir, tanpa nomor telepon pelanggan, PIN, atau kata sandi) dikirim ke Anthropic untuk diolah. Penggunaannya tunduk pada ketentuan Anthropic.</span>
            </label>
            <x-input-error :messages="$errors->get('ai_consent')" />
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="ai_enabled" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('ai_enabled', $s['ai_enabled'] === '1'))>
                Nyalakan asisten AI
            </label>
        </fieldset>
        @endif
        <x-primary-button>Simpan</x-primary-button>
    </form>
    @if($s['wa_token'] && $s['owner_whatsapp'])
        <form method="POST" action="{{ route('settings.wa-test') }}" class="mt-3 max-w-2xl">
            @csrf
            <x-secondary-button type="submit" class="gap-2"><x-heroicon-o-paper-airplane class="h-4 w-4" aria-hidden="true" />Kirim pesan tes ke owner</x-secondary-button>
        </form>
    @endif
</x-app-layout>
