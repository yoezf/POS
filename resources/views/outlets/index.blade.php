<x-app-layout title="Outlet">
    <div class="flex justify-end mb-4">
        <a href="{{ route('outlets.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Tambah outlet</a>
    </div>
    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Alamat</th><th class="px-4 py-3">Telepon</th><th class="px-4 py-3">Pengguna</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach($outlets as $outlet)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $outlet->name }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $outlet->address ?: '-' }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $outlet->phone ?: '-' }}</td>
                        <td class="px-4 py-3">{{ $outlet->users_count }}</td>
                        <td class="px-4 py-3">
                            <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-800' => $outlet->is_active, 'bg-stone-100 text-stone-600' => !$outlet->is_active])>{{ $outlet->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right"><a href="{{ route('outlets.edit', $outlet) }}" class="inline-flex items-center gap-1 text-brand-700 font-medium hover:underline"><x-heroicon-o-pencil-square class="h-4 w-4" aria-hidden="true" />Ubah<span class="sr-only"> {{ $outlet->name }}</span></a></td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
