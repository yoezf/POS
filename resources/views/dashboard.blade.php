<x-app-layout title="Dasbor">
    <div class="bg-white border border-stone-200 rounded-xl p-6">
        <p class="text-lg font-semibold">Halo, {{ auth()->user()->name }}.</p>
        <p class="text-stone-600 mt-1">Ringkasan penjualan hari ini akan tampil di sini setelah kasir mulai dipakai.</p>
    </div>
</x-app-layout>
