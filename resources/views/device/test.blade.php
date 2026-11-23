<x-app-layout title="Tes perangkat">
    <div class="grid gap-4 max-w-3xl" x-data="{
        msg: '', online: navigator.onLine,
        screen: window.screen.width + ' x ' + window.screen.height, touch: ('ontouchstart' in window) || navigator.maxTouchPoints > 0,
        android: /Android/i.test(navigator.userAgent),
        async bluetooth() {
            this.msg = '';
            try {
                const r = await fetch('{{ route('device.escpos') }}', { headers: { Accept: 'application/json' } });
                if (!r.ok) throw new Error('server ' + r.status);
                await window.hgPrint((await r.json()).intent);
            } catch (e) { this.msg = 'Gagal menyiapkan tes Bluetooth: ' + (e.message || e); }
        },
        beep() {
            try {
                const a = new (window.AudioContext || window.webkitAudioContext)();
                const o = a.createOscillator(), g = a.createGain();
                o.frequency.value = 880; g.gain.value = 0.2; o.connect(g); g.connect(a.destination);
                o.start(); o.stop(a.currentTime + 0.3);
            } catch (e) { this.msg = 'Browser ini tidak bisa membunyikan suara.'; }
        },
    }" @online.window="online = true" @offline.window="online = false">
        <p x-show="msg" x-text="msg" class="rounded-lg bg-red-50 border border-red-200 text-red-900 px-4 py-3 text-sm" role="alert"></p>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
            <h2 class="font-semibold flex items-center gap-2"><x-heroicon-o-printer class="h-5 w-5 text-brand-700" aria-hidden="true" />Printer struk</h2>
            <p class="text-sm text-stone-600">Ukuran kertas sekarang: <strong>{{ $paper }} mm</strong>.
                Di struk tes, baris angka dan garis <strong>=</strong> harus pas satu baris. Kalau terpotong atau terlipat, ganti ukuran kertas di
                @can('settings.manage')<a href="{{ route('settings.edit') }}" class="text-brand-700 hover:underline">Pengaturan usaha</a>@else Pengaturan usaha (minta pemilik)@endcan.</p>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('device.receipt', ['print' => 1]) }}" target="_blank" rel="noopener" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800">
                    <x-heroicon-o-printer class="h-4 w-4" aria-hidden="true" />Cetak tes (printer USB / WiFi)</a>
                <button type="button" @click="bluetooth()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50">
                    <x-heroicon-o-signal class="h-4 w-4" aria-hidden="true" />Tes printer Bluetooth</button>
                <button type="button" x-show="window.hgNativeApp()" x-cloak @click="window.hgChoosePrinter().catch(e => msg = e.message)" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50">Pilih printer (aplikasi)</button>
            </div>
            <p class="text-xs text-stone-500" x-show="!android">Printer Bluetooth hanya lewat HP/tablet Android dengan aplikasi RawBT yang sudah tersambung ke printer.</p>
        </section>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
            <h2 class="font-semibold flex items-center gap-2"><x-heroicon-o-speaker-wave class="h-5 w-5 text-brand-700" aria-hidden="true" />Bunyi Layar Dapur</h2>
            <p class="text-sm text-stone-600">Tekan di tablet dapur. Kalau tidak terdengar, naikkan volume media dan pastikan mode senyap mati.</p>
            <button type="button" @click="beep()" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50">
                <x-heroicon-o-bell-alert class="h-4 w-4" aria-hidden="true" />Bunyikan</button>
        </section>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5">
            <h2 class="font-semibold flex items-center gap-2"><x-heroicon-o-device-tablet class="h-5 w-5 text-brand-700" aria-hidden="true" />Perangkat ini</h2>
            <dl class="mt-2 grid grid-cols-[9rem_1fr] gap-y-1 text-sm">
                <dt class="text-stone-600">Internet</dt><dd x-text="online ? 'Tersambung' : 'Terputus (kasir tetap bisa jualan, dikirim saat tersambung)'"></dd>
                <dt class="text-stone-600">Layar</dt><dd x-text="screen"></dd>
                <dt class="text-stone-600">Layar sentuh</dt><dd x-text="touch ? 'Ya' : 'Tidak'"></dd>
            </dl>
        </section>
    </div>
</x-app-layout>
