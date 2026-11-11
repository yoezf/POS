<x-app-layout title="Kategori">
    <div class="grid gap-6 max-w-2xl">
        <form method="POST" action="{{ route('categories.store') }}" class="bg-white border border-stone-100 rounded-2xl shadow-card p-4 flex flex-wrap items-end gap-3">
            @csrf
            <div class="flex-1 min-w-48">
                <x-input-label for="new-name" value="Kategori baru" />
                <x-text-input id="new-name" name="name" class="mt-1 block w-full" required maxlength="60" placeholder="mis. Minuman, Makanan, Topping" />
            </div>
            <div class="w-24">
                <x-input-label for="new-sort" value="Urutan" />
                <x-text-input id="new-sort" name="sort" type="number" min="0" max="999" class="mt-1 block w-full" value="0" />
            </div>
            <x-primary-button>Tambah</x-primary-button>
        </form>

        <div class="bg-white border border-stone-100 rounded-2xl shadow-card divide-y divide-stone-100">
            @forelse($categories as $category)
                <form method="POST" action="{{ route('categories.update', $category) }}" class="p-3 flex flex-wrap items-center gap-3">
                    @csrf
                    @method('put')
                    <label class="sr-only" for="name-{{ $category->id }}">Nama kategori</label>
                    <x-text-input id="name-{{ $category->id }}" name="name" class="flex-1 min-w-40" required maxlength="60" :value="$category->name" />
                    <label class="sr-only" for="sort-{{ $category->id }}">Urutan</label>
                    <x-text-input id="sort-{{ $category->id }}" name="sort" type="number" min="0" max="999" class="w-20" :value="$category->sort" />
                    <span class="text-sm text-stone-500 w-24">{{ $category->products_count }} produk</span>
                    <x-secondary-button type="submit">Simpan</x-secondary-button>
                </form>
            @empty
                <p class="p-4 text-sm text-stone-500">Belum ada kategori.</p>
            @endforelse
        </div>
    </div>
</x-app-layout>
