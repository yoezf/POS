<x-app-layout :title="($product->exists ? 'Ubah ' : 'Tambah ') . strtolower(\App\Models\Product::TYPES[old('type', $product->type)])">
    @php
        $recipe = old('recipe', $product->exists
            ? $product->recipeItems->map(fn ($r) => ['ingredient_id' => $r->ingredient_id, 'qty' => (float) $r->qty, 'unit_id' => $r->unit_id])->all()
            : []);
        $unitData = $units->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'family' => $u->familyId()])->values();
        $ingredientData = $ingredients->reject(fn ($i) => $i->id === $product->id)
            ->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'unit' => $i->unit_id, 'family' => $i->unit->familyId(), 'unitName' => $i->unit->name])->values();
        $chosenToppings = array_map('intval', old('toppings', $product->exists ? $product->toppings->pluck('id')->all() : []));
    @endphp
    <form method="POST" action="{{ $product->exists ? route('products.update', $product) : route('products.store') }}" enctype="multipart/form-data"
          x-data="productForm(@js($recipe), @js($unitData), @js($ingredientData), @js(old('type', $product->type)))"
          class="grid gap-6 max-w-3xl">
        @csrf
        @if($product->exists) @method('put') @endif

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-4" aria-labelledby="sec-data">
            <h2 id="sec-data" class="font-semibold">Data produk</h2>
            <div x-data="photoPicker(@js($product->imageUrl()))" class="flex items-center gap-4">
                <span class="relative h-24 w-24 shrink-0 grid place-items-center overflow-hidden rounded-2xl bg-brand-50 text-brand-400">
                    <x-heroicon-o-photo class="h-9 w-9" aria-hidden="true" />
                    <img x-show="preview && !remove" :src="preview" alt="Foto produk" class="absolute inset-0 h-full w-full object-cover">
                </span>
                <div class="min-w-0 space-y-1.5">
                    <x-input-label for="photo" value="Foto (opsional)" />
                    <input id="photo" name="photo" type="file" accept="image/jpeg,image/png,image/webp" @change="pick($event)"
                           class="block w-full text-sm file:me-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-4 file:py-2 file:font-semibold file:text-brand-800">
                    <p class="text-xs text-stone-500">JPG, PNG, atau WebP. Dikecilkan otomatis. Tanpa foto, kasir menampilkan ikon.</p>
                    <p x-show="busy" x-cloak class="text-xs text-stone-500">Memproses foto...</p>
                    <p x-show="error" x-cloak class="text-xs text-cabai-700" role="alert" x-text="error"></p>
                    @if($product->image)
                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="remove_photo" value="1" x-model="remove" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600"> Hapus foto</label>
                    @endif
                </div>
            </div>
            <div class="grid sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <x-input-label for="name" value="Nama *" />
                    <x-text-input id="name" name="name" class="mt-1 block w-full" required maxlength="120" :value="old('name', $product->name)" />
                </div>
                <div>
                    <x-input-label for="type" value="Jenis *" />
                    <select id="type" name="type" x-model="type" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        @foreach(\App\Models\Product::TYPES as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach
                    </select>
                </div>
            </div>
            <p class="text-xs text-stone-500" x-show="type === 'menu'">Menu dijual di kasir.</p>
            <p class="text-xs text-stone-500" x-show="type === 'topping'" x-cloak>Topping dijual sebagai tambahan menu, misalnya keju atau boba.</p>
            <p class="text-xs text-stone-500" x-show="type === 'bahan'" x-cloak>Bahan tidak dijual; dipakai di resep dan dihitung stoknya.</p>
            <div class="grid sm:grid-cols-3 gap-4">
                <div>
                    <x-input-label for="category_id" value="Kategori" />
                    <select id="category_id" name="category_id" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        <option value="">Tanpa kategori</option>
                        @foreach($categories as $c)<option value="{{ $c->id }}" @selected((string) old('category_id', $product->category_id) === (string) $c->id)>{{ $c->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="unit_id" value="Satuan stok *" />
                    <select id="unit_id" name="unit_id" class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                        @foreach($units as $u)<option value="{{ $u->id }}" @selected((string) old('unit_id', $product->unit_id) === (string) $u->id)>{{ $u->name }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <x-input-label for="sku" value="SKU / kode (opsional)" />
                    <x-text-input id="sku" name="sku" class="mt-1 block w-full" maxlength="40" :value="old('sku', $product->sku)" />
                </div>
            </div>
            <div x-data="{ busy: false, err: '' }">
                <x-input-label for="barcode" value="Barcode (opsional)" />
                <div class="mt-1 flex gap-2">
                    <x-text-input id="barcode" name="barcode" class="block w-full font-mono" maxlength="40" inputmode="numeric" autocomplete="off" :value="old('barcode', $product->barcode)" placeholder="mis. 8999999012345" />
                    <button type="button" :disabled="busy" class="shrink-0 rounded-lg border border-stone-300 bg-white px-3 text-sm font-medium hover:bg-stone-50 disabled:opacity-60"
                            @click="busy = true; err = ''; fetch(@js(route('products.barcode')), { headers: { Accept: 'application/json' } }).then(r => r.json()).then(d => { document.getElementById('barcode').value = d.code }).catch(() => err = 'Gagal membuat barcode.').finally(() => busy = false)">Buat barcode</button>
                </div>
                <x-input-error :messages="$errors->get('barcode')" class="mt-1" />
                <p x-show="err" x-cloak class="mt-1 text-xs text-cabai-700" x-text="err"></p>
                <p class="mt-1 text-xs text-stone-500">Kode pada kemasan, dipindai kasir lewat kamera HP atau tablet. Belum punya? Tekan Buat barcode untuk kode toko sendiri, lalu cetak dan tempel di produk.</p>
            </div>
            <div class="grid sm:grid-cols-3 gap-4">
                <div x-show="type !== 'bahan'">
                    <x-input-label for="price" value="Harga jual (Rp)" />
                    <x-text-input id="price" name="price" type="number" step="any" min="0" inputmode="decimal" class="mt-1 block w-full" :value="old('price', $product->price ? (float) $product->price : '')" />
                </div>
                <div x-show="type === 'bahan' || !rows.length">
                    <x-input-label for="cost" x-text="type === 'bahan' ? 'Harga beli per satuan (Rp)' : 'HPP per satuan (Rp)'" value="HPP per satuan (Rp)" />
                    <x-text-input id="cost" name="cost" type="number" step="any" min="0" inputmode="decimal" class="mt-1 block w-full" :value="old('cost', $product->cost ? (float) $product->cost : '')" />
                </div>
                <div x-show="!rows.length">
                    <x-input-label for="min_stock" value="Stok minimum (peringatan)" />
                    <x-text-input id="min_stock" name="min_stock" type="number" step="any" min="0" class="mt-1 block w-full" :value="old('min_stock', $product->min_stock ? (float) $product->min_stock : '')" />
                </div>
            </div>
            <div class="flex flex-wrap gap-x-6 gap-y-2">
                <label class="inline-flex items-center gap-2 text-sm" x-show="!rows.length">
                    <input type="hidden" name="track_stock" value="0">
                    <input type="checkbox" name="track_stock" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('track_stock', $product->exists ? $product->track_stock : true))>
                    Hitung stok produk ini
                </label>
                <label class="inline-flex items-center gap-2 text-sm" x-show="type === 'menu'">
                    <input type="hidden" name="to_kitchen" value="0">
                    <input type="checkbox" name="to_kitchen" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('to_kitchen', $product->exists ? $product->to_kitchen : true))>
                    Kirim ke dapur (matikan untuk barang jadi, mis. kerupuk kemasan)
                </label>
                <label class="inline-flex items-center gap-2 text-sm">
                    <input type="hidden" name="is_active" value="0">
                    <input type="checkbox" name="is_active" value="1" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(old('is_active', $product->exists ? $product->is_active : true))>
                    Aktif
                </label>
            </div>
        </section>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5 space-y-3" x-show="type !== 'bahan' || rows.length" aria-labelledby="sec-recipe">
            <div>
                <h2 id="sec-recipe" class="font-semibold">Resep</h2>
                <p class="text-sm text-stone-600">Bahan yang terpakai untuk <b>1 satuan</b> produk ini (mis. 1 cup). Bila ada resep, stok dipotong dari bahannya, dan HPP dihitung dari harga beli bahan.</p>
                @unless(\App\Support\Plan::has('recipes'))
                    <p class="mt-2 text-sm rounded-lg bg-amber-50 text-amber-900 px-3 py-2"><x-heroicon-o-lock-closed class="inline h-4 w-4" aria-hidden="true" /> Resep ada di paket Usaha. <a href="{{ route('plan.show', ['fitur' => 'recipes']) }}" class="font-semibold underline">Lihat paket</a></p>
                @endunless
            </div>
            <template x-for="(row, i) in rows" :key="row.key">
                <div class="flex flex-wrap items-end gap-2">
                    <div class="flex-1 min-w-48">
                        <label class="text-xs text-stone-600" :for="'ing-' + i">Bahan</label>
                        <select :id="'ing-' + i" :name="'recipe[' + i + '][ingredient_id]'" x-model.number="row.ingredient_id" @change="pickUnit(row)" required
                                class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                            <option value="">Pilih bahan...</option>
                            <template x-for="ing in ingredients" :key="ing.id"><option :value="ing.id" x-text="ing.name + ' (' + ing.unitName + ')'" :selected="ing.id === row.ingredient_id"></option></template>
                        </select>
                    </div>
                    <div class="w-28">
                        <label class="text-xs text-stone-600" :for="'qty-' + i">Jumlah</label>
                        <input :id="'qty-' + i" type="number" step="any" min="0" inputmode="decimal" :name="'recipe[' + i + '][qty]'" x-model="row.qty" required
                               class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                    </div>
                    <div class="w-28">
                        <label class="text-xs text-stone-600" :for="'unit-' + i">Satuan</label>
                        <select :id="'unit-' + i" :name="'recipe[' + i + '][unit_id]'" x-model.number="row.unit_id" required
                                class="mt-1 block w-full rounded-md border-stone-300 focus:border-brand-500 focus:ring-brand-500">
                            <template x-for="u in unitsFor(row)" :key="u.id"><option :value="u.id" x-text="u.name" :selected="u.id === row.unit_id"></option></template>
                        </select>
                    </div>
                    <button type="button" @click="rows.splice(i, 1)" class="px-3 py-2 text-sm text-red-700 hover:underline" :aria-label="'Hapus baris ' + (i + 1)">Hapus</button>
                </div>
            </template>
            <button type="button" @click="add()" class="text-sm font-semibold text-brand-700 hover:underline">+ Tambah bahan</button>
            @if($ingredients->isEmpty())
                <p class="text-sm text-amber-800 bg-amber-50 rounded-lg px-3 py-2">Belum ada bahan. <a class="underline" href="{{ route('products.create', ['type' => 'bahan']) }}">Tambah bahan</a> dulu, misalnya gula atau cup.</p>
            @endif
        </section>

        <section class="bg-white border border-stone-100 rounded-2xl shadow-card p-5" x-show="type === 'menu'" aria-labelledby="sec-topping">
            <h2 id="sec-topping" class="font-semibold">Topping yang ditawarkan di kasir</h2>
            @if($toppings->isEmpty())
                <p class="text-sm text-stone-600 mt-1">Belum ada topping. Tambahkan produk berjenis Topping, lalu centang di sini.</p>
            @else
                <div class="flex flex-wrap gap-x-5 gap-y-2 mt-2">
                    @foreach($toppings as $t)
                        <label class="inline-flex items-center gap-2 text-sm">
                            <input type="checkbox" name="toppings[]" value="{{ $t->id }}" class="rounded border-stone-300 text-brand-700 focus:ring-brand-600" @checked(in_array($t->id, $chosenToppings, true))>
                            {{ $t->name }} <span class="text-stone-500">Rp{{ number_format($t->price, 0, ',', '.') }}</span>
                        </label>
                    @endforeach
                </div>
            @endif
        </section>

        <div class="flex gap-3">
            <x-primary-button class="py-3">Simpan</x-primary-button>
            <a href="{{ route('products.index') }}" class="px-4 py-3 text-sm text-stone-600 hover:underline">Batal</a>
        </div>
    </form>

    <script>
        function productForm(recipe, units, ingredients, type) {
            let key = 0;
            return {
                type, units, ingredients,
                rows: recipe.map(r => ({ key: key++, ingredient_id: Number(r.ingredient_id) || '', qty: r.qty, unit_id: Number(r.unit_id) })),
                add() { this.rows.push({ key: key++, ingredient_id: '', qty: '', unit_id: '' }); },
                ingredient(row) { return this.ingredients.find(i => i.id === Number(row.ingredient_id)); },
                // Only units of the bahan's family (Gram/Kg for a Kg bahan).
                unitsFor(row) { const ing = this.ingredient(row); return ing ? this.units.filter(u => u.family === ing.family) : this.units; },
                pickUnit(row) { const ing = this.ingredient(row); if (ing) row.unit_id = ing.unit; },
            };
        }
    </script>
</x-app-layout>
