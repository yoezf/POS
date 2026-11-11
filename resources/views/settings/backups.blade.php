<x-app-layout title="Cadangan data">
    <div class="grid gap-4 max-w-3xl">
        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3">
            <p class="text-sm text-stone-600">Data usaha dicadangkan otomatis setiap malam jam 02.00. {{ config('pos.backup.keep') }} cadangan terakhir disimpan di server.
                @if($offsite) Salinan kedua juga dikirim ke penyimpanan di luar server. @endif
                Data ini milik Anda: unduh kapan saja dan simpan di tempat lain.</p>
            <form method="POST" action="{{ route('backups.store') }}">
                @csrf
                <x-primary-button class="gap-2"><x-heroicon-o-circle-stack class="h-4 w-4" aria-hidden="true" />Buat cadangan sekarang</x-primary-button>
            </form>
        </section>
        <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
            <table class="w-full text-sm">
                <thead class="bg-stone-50 text-left text-stone-600"><tr><th class="px-4 py-3">Waktu</th><th class="px-4 py-3 text-right">Ukuran</th><th class="px-4 py-3"><span class="sr-only">Unduh</span></th></tr></thead>
                <tbody class="divide-y divide-stone-100">
                    @forelse($backups as $b)
                        <tr>
                            <td class="px-4 py-3 whitespace-nowrap">{{ \Illuminate\Support\Carbon::createFromFormat('Ymd-His', substr($b['name'], 7, 15))->format('d/m/Y H:i') }}</td>
                            <td class="px-4 py-3 text-right tabular-nums">{{ number_format($b['size'] / 1024, 0, ',', '.') }} KB</td>
                            <td class="px-4 py-3 text-right"><a href="{{ route('backups.download', $b['name']) }}" class="inline-flex items-center gap-1 font-semibold text-brand-700 hover:underline"><x-heroicon-o-arrow-down-tray class="h-4 w-4" aria-hidden="true" />Unduh</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="px-4 py-6 text-center text-stone-500">Belum ada cadangan. Yang pertama dibuat malam ini, atau tekan tombol di atas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="text-xs text-stone-500">Untuk memulihkan data dari cadangan, hubungi pengelola server (perintah <code>php artisan pos:restore</code>).</p>
    </div>
</x-app-layout>
