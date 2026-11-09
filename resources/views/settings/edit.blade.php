<x-app-layout title="Pengaturan usaha">
    <form method="POST" action="{{ route('settings.update') }}" enctype="multipart/form-data" class="bg-white border border-stone-200 rounded-xl p-5 space-y-6 max-w-2xl">
        @csrf
        @method('put')
        @include('settings._business')
        <x-primary-button>Simpan</x-primary-button>
    </form>
</x-app-layout>
