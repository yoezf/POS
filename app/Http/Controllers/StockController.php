<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\Stock;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Stock per outlet, opening stock / corrections, and the kartu stok of one product. */
class StockController extends Controller
{
    /** The outlet asked for, limited to the ones this user works in. */
    private function outlet(Request $request): Outlet
    {
        $allowed = $request->user()->outletIds();
        abort_if(!$allowed, 403, 'Belum ada outlet aktif.');
        $id = (int) $request->input('outlet', $allowed[0]);
        abort_unless(in_array($id, $allowed, true), 403, 'Anda tidak bekerja di outlet ini.');
        return Outlet::findOrFail($id);
    }

    public function index(Request $request)
    {
        $outlet = $this->outlet($request);
        $qty = Stock::where('outlet_id', $outlet->id)->pluck('qty', 'product_id');
        $products = Product::with('unit', 'category')->where('track_stock', true)->where('is_active', true)
            ->when($request->filled('q'), fn ($q) => $q->where('name', 'like', '%' . $request->q . '%'))
            ->orderBy('type')->orderBy('name')->get()
            ->map(function ($p) use ($qty) {
                $p->stock_qty = (float) ($qty[$p->id] ?? 0);
                $p->is_low = $p->min_stock > 0 && $p->stock_qty < $p->min_stock;
                return $p;
            });
        if ($request->boolean('low')) {
            $products = $products->filter(fn ($p) => $p->is_low || $p->stock_qty < 0)->values();
        }

        return view('stock.index', [
            'outlet' => $outlet,
            'outlets' => Outlet::whereIn('id', $request->user()->outletIds())->orderBy('name')->get(),
            'products' => $products,
        ]);
    }

    public function adjust(Request $request, StockService $stock)
    {
        $outlet = $this->outlet($request);
        $data = $request->validate([
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')->where('track_stock', true)],
            'mode' => ['required', Rule::in(['opening', 'adjust'])],
            'qty' => ['required', 'numeric'],
            'note' => ['required_if:mode,adjust', 'nullable', 'string', 'max:255'],
        ], [
            'note.required_if' => 'Tulis alasan penyesuaian, supaya bisa dicek nanti.',
        ]);
        $product = Product::findOrFail($data['product_id']);

        $move = $data['mode'] === 'opening'
            ? $stock->setTo($outlet->id, $product, (float) $data['qty'], 'opening', null, $data['note'] ?? 'Stok awal')
            : $stock->move($outlet->id, $product, (float) $data['qty'], 'adjust', null, $data['note']);

        $msg = $move ? "Stok {$product->name} sekarang " . rtrim(rtrim(number_format($move->balance, 4, ',', '.'), '0'), ',') . " {$product->unit->name}." : 'Tidak ada perubahan stok.';
        return redirect()->route('stock.index', ['outlet' => $outlet->id])->with('ok', $msg);
    }

    public function card(Request $request, Product $product)
    {
        $outlet = $this->outlet($request);
        $movements = StockMovement::with('user')->where(['outlet_id' => $outlet->id, 'product_id' => $product->id])
            ->orderByDesc('id')->paginate(50)->withQueryString();

        return view('stock.card', [
            'outlet' => $outlet,
            'outlets' => Outlet::whereIn('id', $request->user()->outletIds())->orderBy('name')->get(),
            'product' => $product->load('unit'),
            'movements' => $movements,
            'balance' => (float) (Stock::where(['outlet_id' => $outlet->id, 'product_id' => $product->id])->value('qty') ?? 0),
        ]);
    }
}
