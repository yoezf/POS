<x-app-layout title="Pengguna">
    <div class="flex justify-end mb-4">
        <a href="{{ route('users.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800"><x-heroicon-o-plus class="h-4 w-4" aria-hidden="true" />Tambah pengguna</a>
    </div>
    <div class="bg-white border border-stone-100 rounded-2xl shadow-card overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Nama</th><th class="px-4 py-3">Nama pengguna</th><th class="px-4 py-3">Peran</th><th class="px-4 py-3">Outlet</th><th class="px-4 py-3">Status</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach($users as $user)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $user->name }}</td>
                        <td class="px-4 py-3 font-mono text-stone-700">{{ $user->username }}</td>
                        <td class="px-4 py-3">{{ $user->roles->pluck('name')->implode(', ') ?: '-' }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $user->outlet->name ?? 'Semua outlet' }}</td>
                        <td class="px-4 py-3">
                            <span @class(['rounded-full px-2 py-0.5 text-xs font-semibold', 'bg-emerald-50 text-emerald-800' => $user->is_active, 'bg-stone-100 text-stone-600' => !$user->is_active])>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                        </td>
                        <td class="px-4 py-3 text-right">
                            @if(!$user->hasRole('Pemilik') || auth()->user()->hasRole('Pemilik'))
                                <a href="{{ route('users.edit', $user) }}" class="inline-flex items-center gap-1 text-brand-700 font-medium hover:underline"><x-heroicon-o-pencil-square class="h-4 w-4" aria-hidden="true" />Ubah<span class="sr-only"> {{ $user->name }}</span></a>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
