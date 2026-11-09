<x-app-layout title="Peran & izin">
    <div class="flex justify-end mb-4">
        <a href="{{ route('roles.create') }}" class="inline-flex items-center px-4 py-2 rounded-lg bg-brand-700 text-white text-sm font-semibold hover:bg-brand-800">Tambah peran</a>
    </div>
    <div class="bg-white border border-stone-200 rounded-xl overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-stone-50 text-left text-stone-600">
                <tr><th class="px-4 py-3">Peran</th><th class="px-4 py-3">Izin</th><th class="px-4 py-3">Pengguna</th><th class="px-4 py-3"><span class="sr-only">Aksi</span></th></tr>
            </thead>
            <tbody class="divide-y divide-stone-100">
                @foreach($roles as $role)
                    <tr>
                        <td class="px-4 py-3 font-medium">{{ $role->name }}</td>
                        <td class="px-4 py-3 text-stone-600">{{ $role->name === 'Pemilik' ? 'Semua' : $role->permissions_count . ' dari ' . $total }}</td>
                        <td class="px-4 py-3">{{ $role->users_count }}</td>
                        <td class="px-4 py-3 text-right">
                            @if($role->name !== 'Pemilik')
                                <a href="{{ route('roles.edit', $role) }}" class="text-brand-700 font-medium hover:underline">Ubah<span class="sr-only"> {{ $role->name }}</span></a>
                            @else
                                <span class="text-stone-400 text-xs">Tetap</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</x-app-layout>
