<x-app-layout :title="$role->exists ? 'Ubah peran' : 'Tambah peran'">
    <form method="POST" action="{{ $role->exists ? route('roles.update', $role) : route('roles.store') }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-5 max-w-2xl">
        @csrf
        @if($role->exists) @method('put') @endif
        <div>
            <x-input-label for="name" value="Nama peran *" />
            <x-text-input id="name" name="name" class="mt-1 block w-full" :value="old('name', $role->name)" required maxlength="50" placeholder="mis. Kepala Outlet" />
        </div>
        @php $ticked = old('permissions', $granted); @endphp
        @foreach(config('pos.permissions') as $group => $permissions)
            <fieldset>
                <legend class="font-semibold text-sm mb-2">{{ $group }}</legend>
                <div class="grid sm:grid-cols-2 gap-2">
                    @foreach($permissions as $name => $label)
                        <label class="flex items-start gap-2 text-sm rounded-lg border border-stone-200 px-3 py-2 hover:bg-stone-50">
                            <input type="checkbox" name="permissions[]" value="{{ $name }}" class="mt-0.5 rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(in_array($name, $ticked, true))>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </fieldset>
        @endforeach
        <div class="flex gap-3">
            <x-primary-button>Simpan</x-primary-button>
            <a href="{{ route('roles.index') }}" class="px-4 py-2 text-sm text-stone-600 hover:underline">Batal</a>
        </div>
    </form>
</x-app-layout>
