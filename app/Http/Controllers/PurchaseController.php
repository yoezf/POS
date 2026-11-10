<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\PicksOutlet;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\Unit;
use App\Services\StockOpsService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PurchaseController extends Controller
{
    use PicksOutlet;

    public function index(Request $request)
    {
        $outlet = $this->pickOutlet($request);
        $month = $request->input('bulan', now()->format('Y-m'));
        $start = \Carbon\Carbon::createFromFormat('Y-m', $month)->startOfMonth();
        $purchases = Purchase::with('supplier', 'user')->where('outlet_id', $outlet->id)
            ->whereBetween('purchased_on', [$start, $start->copy()->endOfMonth()])->latest('purchased_on')->latest('id')->get();
        return view('stockops.purchases', ['purchases' => $purchases, 'outlet' => $outlet, 'outlets' => $this->myOutlets($request), 'month' => $month]);
    }

    public function create(Request $request)
    {
        return view('stockops.purchase-form', [
            'outlet' => $this->pickOutlet($request),
            'outlets' => $this->myOutlets($request),
            'suppliers' => Supplier::where('is_active', true)->orderBy('name')->get(),
        ] + $this->itemChoices());
    }

    public function store(Request $request, StockOpsService $ops)
    {
        $outlet = $this->pickOutlet($request);
        $data = $request->validate([
            'supplier_id' => ['nullable', 'integer', Rule::exists('suppliers', 'id')],
            'purchased_on' => ['required', 'date', 'before_or_equal:today'],
            'note' => ['nullable', 'string', 'max:255'],
            'lines' => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.product_id' => ['required', 'integer'],
            'lines.*.qty' => ['required', 'numeric', 'gt:0'],
            'lines.*.unit_id' => ['required', 'integer'],
            'lines.*.price' => ['required', 'numeric', 'min:0'],
        ], ['lines.required' => 'Tambahkan minimal satu barang.']);
        $purchase = $ops->purchase($request->user(), $outlet->id, $data['supplier_id'] ?? null, $data['purchased_on'], $data['note'] ?? null, $data['lines']);
        return redirect()->route('purchases.show', $purchase)->with('ok', "Pembelian {$purchase->number} tersimpan. Stok dan harga beli sudah diperbarui.");
    }

    public function show(Request $request, Purchase $purchase)
    {
        abort_unless(in_array($purchase->outlet_id, $request->user()->outletIds(), true), 404);
        return view('stockops.purchase-show', ['purchase' => $purchase->load('items.product', 'items.unit', 'supplier', 'outlet', 'user')]);
    }

    public function void(Request $request, Purchase $purchase, StockOpsService $ops)
    {
        abort_unless(in_array($purchase->outlet_id, $request->user()->outletIds(), true), 404);
        $data = $request->validate(['reason' => ['required', 'string', 'max:255']]);
        $ops->voidPurchase($purchase, $request->user(), $data['reason']);
        return redirect()->route('purchases.show', $purchase)->with('ok', 'Pembelian dibatalkan, stoknya sudah dikurangi lagi.');
    }

    /** Items whose stock is counted, and units with their family, for the row editor. */
    public static function itemChoices(): array
    {
        $products = Product::with('unit')->where('is_active', true)->where('track_stock', true)->orderBy('name')->get();
        return [
            'items' => $products->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'unit' => $p->unit_id, 'unitName' => $p->unit->name, 'family' => $p->unit->familyId(), 'cost' => $p->cost])->values(),
            'units' => Unit::orderByRaw('COALESCE(base_id, id), id')->get()->map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'family' => $u->familyId()])->values(),
        ];
    }
}
