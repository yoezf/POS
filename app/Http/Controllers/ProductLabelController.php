<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Support\Barcode;
use Illuminate\Http\Request;

/** Barcode labels to print and stick on products: pick products, make codes for those without, print. */
class ProductLabelController extends Controller
{
    private const MAX_LABELS = 300;

    public function index()
    {
        return view('products.labels', ['products' => Product::with('category')->where('type', 'menu')->where('is_active', true)->orderBy('name')->get()]);
    }

    /** Give the chosen products that have no barcode an in-store EAN-13. */
    public function make(Request $request)
    {
        $ids = array_map('intval', array_keys((array) $request->input('copies', [])));
        $made = 0;
        foreach (Product::whereIn('id', $ids)->whereNull('barcode')->get() as $p) {
            $p->forceFill(['barcode' => Barcode::generate()])->save();
            $made++;
        }
        return redirect()->route('products.labels')->with($made ? 'ok' : 'warn', $made ? "$made barcode dibuat." : 'Semua produk yang dipilih sudah punya barcode.');
    }

    public function print(Request $request)
    {
        $data = $request->validate([
            'copies' => ['required', 'array'], 'copies.*' => ['nullable', 'integer', 'min:0', 'max:100'],
            'layout' => ['required', 'in:a4,kecil'], 'harga' => ['nullable', 'boolean'],
        ], ['copies.required' => 'Pilih minimal satu produk.']);

        $labels = [];
        foreach (Product::whereIn('id', array_map('intval', array_keys($data['copies'])))->whereNotNull('barcode')->orderBy('name')->get() as $p) {
            for ($i = 0; $i < (int) ($data['copies'][$p->id] ?? 0); $i++) {
                $labels[] = $p;
            }
        }
        if (!$labels) {
            return redirect()->route('products.labels')->with('warn', 'Tidak ada label untuk dicetak. Pilih produk yang punya barcode dan isi jumlahnya.');
        }
        if (count($labels) > self::MAX_LABELS) {
            return redirect()->route('products.labels')->with('warn', 'Maksimal ' . self::MAX_LABELS . ' label sekali cetak.');
        }
        return view('products.labels-print', ['labels' => $labels, 'layout' => $data['layout'], 'price' => (bool) ($data['harga'] ?? false)]);
    }
}
