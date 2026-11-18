<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Models\RecipeItem;
use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** Products (menu, topping, bahan) with their recipe and the toppings a menu offers. Never deleted, only switched off. */
class ProductController extends Controller
{
    public function index(Request $request)
    {
        $products = Product::with(['category', 'unit', 'recipeItems.ingredient.unit', 'recipeItems.unit'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', '%' . $request->q . '%')->orWhere('sku', $request->q)->orWhere('barcode', $request->q)))
            ->when($request->filled('type'), fn ($q) => $q->where('type', $request->type))
            ->when($request->filled('category'), fn ($q) => $q->where('category_id', $request->category))
            ->orderByDesc('is_active')->orderBy('type')->orderBy('name')
            ->paginate(50)->withQueryString();

        return view('products.index', ['products' => $products, 'categories' => Category::orderBy('sort')->orderBy('name')->get()]);
    }

    public function create(Request $request)
    {
        $type = array_key_exists($request->type, Product::TYPES) ? $request->type : 'menu';
        return view('products.form', ['product' => new Product(['type' => $type, 'unit_id' => $type === 'bahan' ? 2 : 1])] + $this->choices());
    }

    public function store(Request $request)
    {
        $product = DB::transaction(fn () => $this->save($request, new Product()));
        return redirect()->route('products.index')->with('ok', "{$product->name} disimpan.");
    }

    public function edit(Product $product)
    {
        $product->load('recipeItems', 'toppings');
        return view('products.form', ['product' => $product] + $this->choices());
    }

    public function update(Request $request, Product $product)
    {
        DB::transaction(fn () => $this->save($request, $product));
        return redirect()->route('products.index')->with('ok', "{$product->name} disimpan.");
    }

    /** A fresh in-store EAN-13 for the "Buat barcode" button on the product form. */
    public function newBarcode()
    {
        return response()->json(['code' => \App\Support\Barcode::generate()]);
    }

    private function save(Request $request, Product $product): Product
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'sku' => ['nullable', 'string', 'max:40', Rule::unique('products')->ignore($product)],
            'barcode' => ['nullable', 'string', 'max:40', 'regex:/^[A-Za-z0-9.\- ]+$/', Rule::unique('products', 'barcode')->ignore($product),
                // 13 digits is an EAN-13: with a wrong check digit no scanner will ever read it.
                fn ($attr, $value, $fail) => preg_match('/^\d{13}$/', trim((string) $value)) && !\App\Support\Barcode::validEan13(trim($value))
                    ? $fail('Digit terakhir barcode 13 angka ini tidak cocok (EAN-13), jadi tidak akan terbaca kamera. Periksa lagi angkanya.') : null],
            'type' => ['required', Rule::in(array_keys(Product::TYPES))],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'unit_id' => ['required', 'integer', Rule::exists('units', 'id')],
            'price' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'min_stock' => ['nullable', 'numeric', 'min:0'],
            'toppings' => ['array'],
            'toppings.*' => ['integer', Rule::exists('products', 'id')->where('type', 'topping')],
            'recipe' => ['array'],
            'recipe.*.ingredient_id' => ['required', 'integer', Rule::exists('products', 'id')->where('type', 'bahan')],
            'recipe.*.qty' => ['required', 'numeric', 'gt:0'],
            'recipe.*.unit_id' => ['required', 'integer', Rule::exists('units', 'id')],
            'photo' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:6144'],
        ], [
            'photo.image' => 'File harus berupa gambar JPG, PNG, atau WebP.',
            'photo.mimes' => 'File harus berupa gambar JPG, PNG, atau WebP.',
            'photo.max' => 'Foto maksimal 6 MB.',
            'photo.uploaded' => 'Foto gagal diunggah, mungkin terlalu besar. Coba foto yang lebih kecil.',
            'recipe.*.ingredient_id.exists' => 'Bahan resep harus produk berjenis Bahan.',
            'recipe.*.qty.gt' => 'Jumlah bahan resep harus lebih dari 0.',
        ]);
        if (!empty($data['recipe']) && !\App\Support\Plan::has('recipes')) {
            throw ValidationException::withMessages(['recipe' => 'Resep bahan & HPP otomatis ada di paket Usaha. Kosongkan resep, atau naikkan paket.']);
        }

        $product->fill([
            'name' => $data['name'],
            'sku' => $data['sku'] ?? null,
            'barcode' => filled($data['barcode'] ?? null) ? trim($data['barcode']) : null,
            'type' => $data['type'],
            'category_id' => $data['category_id'] ?? null,
            'unit_id' => $data['unit_id'],
            'price' => $data['type'] === 'bahan' ? 0 : (float) ($data['price'] ?? 0),
            'cost' => (float) ($data['cost'] ?? 0),
            'min_stock' => (float) ($data['min_stock'] ?? 0),
            // With a recipe the bahan carry the stock; the product itself is never counted.
            'track_stock' => empty($data['recipe']) && $request->boolean('track_stock'),
            'is_active' => $request->boolean('is_active'),
            'to_kitchen' => $data['type'] === 'menu' && $request->boolean('to_kitchen'),
        ])->save();

        if ($request->hasFile('photo')) {
            $old = $product->image;
            $product->forceFill(['image' => \App\Support\ProductPhoto::store($request->file('photo'))])->save();
            \App\Support\ProductPhoto::delete($old);
        } elseif ($request->boolean('remove_photo') && $product->image) {
            \App\Support\ProductPhoto::delete($product->image);
            $product->forceFill(['image' => null])->save();
        }

        $this->saveRecipe($product, $data['recipe'] ?? []);
        $product->toppings()->sync($data['type'] === 'menu' ? ($data['toppings'] ?? []) : []);

        return $product;
    }

    /** Replace the recipe; each line's unit must convert to its bahan's unit and no recipe may contain itself. */
    private function saveRecipe(Product $product, array $lines): void
    {
        $seen = [];
        $rows = [];
        foreach (array_values($lines) as $i => $line) {
            $ingredient = Product::with('unit')->findOrFail($line['ingredient_id']);
            $unit = Unit::findOrFail($line['unit_id']);
            $fail = fn (string $msg) => throw ValidationException::withMessages(["recipe.$i.ingredient_id" => $msg]);
            if (isset($seen[$ingredient->id])) {
                $fail("{$ingredient->name} tertulis dua kali di resep.");
            }
            if (!$unit->canConvertTo($ingredient->unit)) {
                $fail("Satuan {$unit->name} tidak cocok untuk {$ingredient->name} (stoknya dalam {$ingredient->unit->name}).");
            }
            if ($product->wouldLoopWith($ingredient->id)) {
                $fail("{$ingredient->name} tidak bisa jadi bahan {$product->name}: resepnya akan berputar.");
            }
            $seen[$ingredient->id] = true;
            $rows[] = ['product_id' => $product->id, 'ingredient_id' => $ingredient->id, 'qty' => $line['qty'], 'unit_id' => $unit->id];
        }
        RecipeItem::where('product_id', $product->id)->delete();
        RecipeItem::insert($rows);
    }

    private function choices(): array
    {
        return [
            'categories' => Category::orderBy('sort')->orderBy('name')->get(),
            'units' => Unit::orderByRaw('COALESCE(base_id, id), id')->get(),
            'ingredients' => Product::with('unit')->where('type', 'bahan')->where('is_active', true)->orderBy('name')->get(),
            'toppings' => Product::where('type', 'topping')->where('is_active', true)->orderBy('name')->get(),
        ];
    }
}
