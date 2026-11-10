<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksOutlet;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockCount;
use App\Services\StockOpsService;
use Illuminate\Http\Request;

/** Blind stock count: the counter never sees what the system has; the difference shows after saving. */
class StockCountController extends Controller
{
    use PicksOutlet;

    public function index(Request $request)
    {
        $outlet = $this->pickOutlet($request);
        return view('stockops.counts', [
            'outlet' => $outlet, 'outlets' => $this->myOutlets($request),
            'counts' => StockCount::with('user')->withCount('items')->where('outlet_id', $outlet->id)->latest('id')->limit(50)->get(),
        ]);
    }

    public function create(Request $request)
    {
        $outlet = $this->pickOutlet($request);
        $products = Product::with('unit', 'category')->where('is_active', true)->where('track_stock', true)
            ->when($request->filled('kategori'), fn ($q) => $q->where('category_id', $request->kategori))
            ->orderBy('type')->orderBy('name')->get();
        return view('stockops.count-form', [
            'outlet' => $outlet, 'outlets' => $this->myOutlets($request), 'products' => $products,
            'categories' => Category::orderBy('sort')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, StockOpsService $ops)
    {
        $outlet = $this->pickOutlet($request);
        $data = $request->validate([
            'counted' => ['array'], 'counted.*' => ['nullable', 'numeric', 'min:0'],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $count = $ops->postCount($request->user(), $outlet->id, $data['counted'] ?? [], $data['note'] ?? null);
        return redirect()->route('counts.show', $count)->with('ok', "Hitung stok {$count->number} tersimpan. Stok sudah disamakan dengan hasil hitung.");
    }

    public function show(Request $request, StockCount $count)
    {
        abort_unless(in_array($count->outlet_id, $request->user()->outletIds(), true), 404);
        return view('stockops.count-show', ['count' => $count->load('items.product.unit', 'outlet', 'user')]);
    }
}
