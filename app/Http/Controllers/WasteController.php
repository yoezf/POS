<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksOutlet;
use App\Models\Product;
use App\Models\Unit;
use App\Models\Waste;
use App\Services\StockOpsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Barang keluar: stock that left without a sale, with a reason and its value. */
class WasteController extends Controller
{
    use PicksOutlet;

    public function index(Request $request)
    {
        $outlet = $this->pickOutlet($request);
        $month = $request->input('bulan', now()->format('Y-m'));
        $start = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $wastes = Waste::with('product.unit', 'user')->where('outlet_id', $outlet->id)
            ->whereBetween('created_at', [$start, $start->copy()->endOfMonth()])->latest('id')->get();

        $products = Product::with('unit', 'recipeItems')->where('is_active', true)->orderBy('type')->orderBy('name')->get()
            ->filter(fn ($p) => $p->track_stock || $p->recipeItems->isNotEmpty())->values();

        return view('stockops.wastes', [
            'outlet' => $outlet, 'outlets' => $this->myOutlets($request), 'month' => $month, 'wastes' => $wastes,
            'items' => $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'unit' => $p->unit_id, 'unitName' => $p->unit->name, 'family' => $p->unit->familyId()])->values(),
            'units' => Unit::orderByRaw('COALESCE(base_id, id), id')->get()->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'family' => $u->familyId()])->values(),
        ]);
    }

    public function store(Request $request, StockOpsService $ops)
    {
        $outlet = $this->pickOutlet($request);
        $data = $request->validate([
            'product_id' => ['required', 'integer'],
            'qty' => ['required', 'numeric', 'gt:0'],
            'unit_id' => ['required', 'integer'],
            'reason' => ['required', Rule::in(array_keys(Waste::REASONS))],
            'note' => ['nullable', 'string', 'max:255'],
        ]);
        $waste = $ops->waste($request->user(), $outlet->id, (int) $data['product_id'], (float) $data['qty'], (int) $data['unit_id'], $data['reason'], $data['note'] ?? null);
        return redirect()->route('wastes.index', ['outlet' => $outlet->id])
            ->with('ok', 'Tercatat: ' . $waste->product->name . ', nilai Rp' . number_format($waste->value, 0, ',', '.') . '.');
    }
}
