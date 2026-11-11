<x-app-layout title="Ringkasan harian">
    <div class="grid gap-4 max-w-2xl">
        <form method="GET" class="flex flex-wrap items-end gap-3">
            @if($outlets->count() > 1)
                <div>
                    <label for="outlet" class="text-xs text-stone-600">Outlet</label>
                    <select id="outlet" name="outlet" class="mt-1 block rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        @foreach($outlets as $o)<option value="{{ $o->id }}" @selected($o->id === $outlet->id)>{{ $o->name }}</option>@endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="tanggal" class="text-xs text-stone-600">Tanggal</label>
                <x-text-input id="tanggal" name="tanggal" type="date" class="mt-1 block" :value="$day->format('Y-m-d')" />
            </div>
            <x-secondary-button type="submit">Tampilkan</x-secondary-button>
        </form>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-4" x-data="{ copied: false }">
            <pre id="summary-text" class="whitespace-pre-wrap font-sans text-sm leading-relaxed">{{ $text }}</pre>
            <div class="flex flex-wrap gap-2">
                <button type="button" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50"
                        @click="navigator.clipboard?.writeText(document.getElementById('summary-text').innerText).then(() => copied = true).catch(() => {})">
                    <x-heroicon-o-clipboard class="h-4 w-4" aria-hidden="true" /><span x-text="copied ? 'Tersalin' : 'Salin'">Salin</span></button>
                <a href="https://wa.me/{{ $recipients[0] ?? '' }}?text={{ rawurlencode($text) }}" target="_blank" rel="noopener"
                   class="inline-flex items-center gap-2 px-4 py-2 rounded-lg border border-stone-300 bg-white text-sm font-semibold hover:bg-stone-50">
                    <x-heroicon-o-chat-bubble-left-right class="h-4 w-4" aria-hidden="true" />Buka di WhatsApp</a>
                @if($ready)
                    <form method="POST" action="{{ route('insights.summary.send') }}">
                        @csrf
                        <input type="hidden" name="outlet" value="{{ $outlet->id }}">
                        <input type="hidden" name="tanggal" value="{{ $day->format('Y-m-d') }}">
                        <x-primary-button class="gap-2"><x-heroicon-o-paper-airplane class="h-4 w-4" aria-hidden="true" />Kirim ke owner sekarang</x-primary-button>
                    </form>
                @endif
            </div>
        </section>

        <p class="text-sm text-stone-600">
            @if($ready)
                Dikirim otomatis setiap hari jam {{ config('pos.summary_at') }} ke {{ implode(', ', $recipients) }}.
                @if($last) Terakhir: {{ $last['at'] }}, {{ $last['ok'] ? 'terkirim' : 'gagal (' . $last['message'] . ')' }}. @endif
            @else
                Pengiriman otomatis belum aktif. Isi nomor WhatsApp owner dan token pengirim di
                @can('settings.manage')<a href="{{ route('settings.edit') }}#whatsapp" class="text-brand-700 font-medium hover:underline">Pengaturan usaha</a>@else Pengaturan usaha @endcan.
            @endif
        </p>
    </div>
</x-app-layout>
