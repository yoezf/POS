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
        <fieldset id="qris" class="border-t border-stone-200 pt-5 space-y-4">
            <legend class="font-semibold pe-2">QRIS dinamis</legend>
            <input type="hidden" name="qris_form" value="1">
            <p class="text-sm text-stone-600">Kasir membuat kode QR dengan nominal tepat, pelanggan memindai, dan nota lunas otomatis setelah penyedia melaporkan pembayaran. Tempel tautan proyek dari penyedia (bentuk: <span class="font-mono">https://api.kipay.biz.id/pay/qpg_pub_...</span>). Tautan disimpan terenkripsi dan tidak pernah dikirim ke layar kasir.</p>
            <div>
                <x-input-label for="qris_link" value="Tautan QRIS" />
                <x-text-input id="qris_link" name="qris_link" type="password" autocomplete="off" class="mt-1 block w-full font-mono" maxlength="300"
                    :placeholder="$s['qris_link'] ? 'Tersimpan: ' . \App\Services\QrisService::maskedLink() . ' (isi hanya untuk mengganti)' : 'https://api.kipay.biz.id/pay/...'" />
                <x-input-error :messages="$errors->get('qris_link')" class="mt-1" />
                @if($s['qris_link'])
                    <label class="mt-2 flex items-center gap-2 text-sm"><input type="checkbox" name="qris_link_clear" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600"> Hapus tautan</label>
                @endif
            </div>
            <div class="rounded-xl border border-kunyit-200 bg-kunyit-50 p-3 text-sm text-kunyit-900 space-y-1">
                <p class="font-semibold">Baca sebelum menyalakan</p>
                <ul class="list-disc pl-5 space-y-0.5">
                    <li>Penyedia ini mengenali pembayaran dengan <strong>mencocokkan</strong> nominal dan kode unik acak, bukan lewat QR dinamis dari bank. Pelanggan membayar <strong>nominal nota + kode unik</strong> (1 sampai 999 rupiah) yang tampil di layar kasir.</li>
                    <li>Penyedia tidak memakai verifikasi identitas (KYC) dan belum berizin Bank Indonesia. Dana, biaya, dan pencairan adalah urusan Anda dengan penyedia.</li>
                    <li>Sistem ini hanya mencatat nota lunas bila penyedia melaporkan pembayaran itu. Tidak ada pembayaran yang diterima tanpa laporan penyedia.</li>
                </ul>
            </div>
            <label class="flex items-start gap-2 text-sm">
                <input type="checkbox" name="qris_consent" value="1" class="mt-0.5 rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('qris_consent', $s['qris_enabled'] === '1'))>
                <span>Saya memahami hal di atas dan menanggung risikonya.</span>
            </label>
            <x-input-error :messages="$errors->get('qris_consent')" />
            <label class="flex items-center gap-2 text-sm font-medium">
                <input type="checkbox" name="qris_enabled" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('qris_enabled', $s['qris_enabled'] === '1'))>
                Nyalakan QRIS dinamis di kasir
            </label>
            @php $recentQris = \App\Models\QrisPayment::latest('created_at')->limit(8)->get(); @endphp
            @if($recentQris->isNotEmpty())
                <div class="overflow-x-auto rounded-xl border border-stone-200">
                    <table class="w-full text-sm">
                        <caption class="px-3 py-2 text-left text-xs text-stone-500">Kode QRIS terakhir. "Belum dipakai" yang sudah lunas berarti uang masuk tetapi nota belum dibuat.</caption>
                        <thead class="bg-stone-50 text-left text-stone-600"><tr><th class="px-3 py-2">Waktu</th><th class="px-3 py-2">Nominal</th><th class="px-3 py-2">Status</th><th class="px-3 py-2">Nota</th></tr></thead>
                        <tbody class="divide-y divide-stone-100">
                            @foreach($recentQris as $q)
                                <tr>
                                    <td class="px-3 py-2 whitespace-nowrap">{{ $q->created_at->format('d/m H:i') }}@if($q->mode === 'sandbox') <span class="rounded bg-stone-100 px-1 text-xs">sandbox</span>@endif</td>
                                    <td class="px-3 py-2 tabular-nums">Rp{{ number_format($q->amount, 0, ',', '.') }}</td>
                                    <td class="px-3 py-2">{{ ['pending' => 'Menunggu', 'paid' => 'Lunas', 'expired' => 'Kedaluwarsa'][$q->status] ?? $q->status }}</td>
                                    <td class="px-3 py-2">{{ $q->sale_id ? 'Dipakai' : ($q->status === 'paid' ? 'Belum dipakai' : '-') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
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
    @if($s['qris_link'])
        <form method="POST" action="{{ route('settings.qris-test') }}" class="mt-3 max-w-2xl">
            @csrf
            <x-secondary-button type="submit" class="gap-2"><x-heroicon-o-signal class="h-4 w-4" aria-hidden="true" />Tes tautan QRIS</x-secondary-button>
        </form>
    @endif
    @if($s['wa_token'] && $s['owner_whatsapp'])
        <form method="POST" action="{{ route('settings.wa-test') }}" class="mt-3 max-w-2xl">
            @csrf
            <x-secondary-button type="submit" class="gap-2"><x-heroicon-o-paper-airplane class="h-4 w-4" aria-hidden="true" />Kirim pesan tes ke owner</x-secondary-button>
        </form>
    @endif
</x-app-layout>
