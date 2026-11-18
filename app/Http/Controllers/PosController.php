<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Setting;
use App\Services\SaleService;
use Illuminate\Http\Request;

/** The kasir screen and its JSON actions. All money is decided by SaleService. */
class PosController extends Controller
{
    public function __construct(private SaleService $sales)
    {
    }

    /** The outlet asked for, limited to the ones this cashier works in. */
    private function outletId(Request $request): int
    {
        $allowed = $request->user()->outletIds();
        abort_if(!$allowed, 403, 'Belum ada outlet aktif.');
        $id = (int) $request->input('outlet', $allowed[0]);
        abort_unless(in_array($id, $allowed, true), 403, 'Anda tidak bekerja di outlet ini.');
        return $id;
    }

    public function show(Request $request)
    {
        $outletId = $this->outletId($request);
        $shift = $this->sales->currentShift($request->user(), $outletId);

        return view('pos.show', [
            'boot' => [
                'outlet' => Outlet::find($outletId, ['id', 'name']),
                'outlets' => Outlet::whereIn('id', $request->user()->outletIds())->orderBy('name')->get(['id', 'name']),
                'shift' => $shift ? ['id' => $shift->id, 'opened_at' => $shift->opened_at->format('H:i')] : null,
                'catalog' => $this->catalogData(),
                'payments' => collect(Setting::paymentMethods())->map(fn ($m) => ['key' => $m, 'label' => Setting::PAYMENT_METHODS[$m]])->values(),
                'can' => ['discount' => $request->user()->can('pos.discount')],
                'discount' => [
                    'limit' => (float) Setting::get('discount_limit_pct'),
                    'approvals' => \App\Support\Plan::has('approvals'),
                    'promos' => \App\Support\Plan::has('promos')
                        ? \App\Models\Promo::where('is_active', true)->where(fn ($q) => $q->whereNull('outlet_id')->orWhere('outlet_id', $outletId))->orderBy('name')->get()->map->forPos()->values()
                        : [],
                ],
                'charges' => (function () use ($outletId) {
                    $o = Outlet::find($outletId);
                    return \App\Support\Plan::has('tax')
                        ? ['taxName' => $o->tax_name, 'taxRate' => $o->tax_rate, 'serviceRate' => $o->service_rate, 'included' => $o->prices_include_tax]
                        : ['taxName' => '', 'taxRate' => 0, 'serviceRate' => 0, 'included' => false];
                })(),
                'features' => ['openBill' => \App\Support\Plan::has('open_bill'), 'kitchen' => \App\Support\Plan::has('kitchen')],
                'urls' => [
                    'checkout' => route('pos.checkout'), 'qris' => url('/kasir/qris'), 'shiftOpen' => route('pos.shift.open'), 'bills' => route('pos.bills'),
                    'bill' => url('/kasir/bill'), 'receipt' => url('/struk'), 'catalog' => route('pos.catalog'),
                ],
                'business' => ['name' => Setting::get('business_name')],
            ],
        ]);
    }

    /** Categories and the menus on sale with their toppings (also refreshed by the screen and cached offline). */
    public function catalog()
    {
        return response()->json($this->catalogData());
    }

    private function catalogData(): array
    {
        $menus = Product::with(['toppings' => fn ($q) => $q->where('is_active', true)->orderBy('name')])
            ->where('type', 'menu')->where('is_active', true)->orderBy('name')->get();
        return [
            'categories' => Category::orderBy('sort')->orderBy('name')->get(['id', 'name'])
                ->filter(fn ($c) => $menus->contains('category_id', $c->id))->values(),
            'products' => $menus->map(fn ($p) => [
                'id' => $p->id, 'name' => $p->name, 'price' => $p->price, 'category_id' => $p->category_id, 'sku' => $p->sku, 'barcode' => $p->barcode, 'image' => $p->imageUrl(),
                'toppings' => $p->toppings->map(fn ($t) => ['id' => $t->id, 'name' => $t->name, 'price' => $t->price])->values(),
            ])->values(),
        ];
    }

    public function openShift(Request $request)
    {
        $data = $request->validate(['opening_cash' => ['required', 'numeric', 'min:0', 'max:999999999']]);
        $shift = $this->sales->openShift($request->user(), $this->outletId($request), (float) $data['opening_cash']);
        return response()->json(['id' => $shift->id, 'opened_at' => $shift->opened_at->format('H:i')]);
    }

    public function checkout(Request $request)
    {
        $data = $this->cartInput($request) + $request->validate([
            'discount' => ['nullable', 'numeric', 'min:0'],
            'discount_percent' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_reason' => ['nullable', 'string', 'max:120'],
            'discount_pin' => ['nullable', 'string', 'max:10'],
            'promo_id' => ['nullable', 'integer'],
            'payments' => ['required', 'array', 'min:1'],
            'payments.*.method' => ['required', 'string', 'max:20'],
            'payments.*.amount' => ['required', 'numeric', 'min:0'],
            'client_uuid' => ['nullable', 'uuid'],
            'sale_id' => ['nullable', 'integer'],
            'qris_id' => ['nullable', 'uuid'],
        ]);
        $sale = $this->sales->checkout($request->user(), $this->outletId($request), $data);
        return response()->json($this->saleJson($sale));
    }

    public function bills(Request $request)
    {
        $bills = Sale::where(['outlet_id' => $this->outletId($request), 'status' => 'open'])->orderBy('created_at')->get(['id', 'label', 'total', 'created_at']);
        return response()->json($bills->map(fn ($b) => ['id' => $b->id, 'label' => $b->label, 'total' => $b->total, 'at' => $b->created_at->format('H:i')]));
    }

    public function saveBill(Request $request)
    {
        $data = $this->cartInput($request) + $request->validate([
            'label' => ['required', 'string', 'max:60'],
            'sale_id' => ['nullable', 'integer'],
        ]);
        $sale = $this->sales->saveOpenBill($request->user(), $this->outletId($request), $data);
        return response()->json(['id' => $sale->id, 'label' => $sale->label]);
    }

    /** An open bill as cart lines, to continue or pay it. */
    public function bill(Request $request, Sale $sale)
    {
        abort_unless($sale->status === 'open' && in_array($sale->outlet_id, $request->user()->outletIds(), true), 404);
        $items = $sale->items()->whereNull('parent_id')->with('toppings')->get();
        return response()->json([
            'id' => $sale->id, 'label' => $sale->label, 'takeaway' => $sale->takeaway,
            'charge_service' => $sale->service_rate > 0, 'charge_tax' => $sale->tax_rate > 0,   // what the bill was saved with
            'lines' => $items->map(fn ($i) => [
                'product_id' => $i->product_id, 'name' => $i->name, 'price' => $i->price, 'qty' => $i->qty, 'note' => $i->note,
                'toppings' => $i->toppings->map(fn ($t) => ['id' => $t->product_id, 'name' => $t->name, 'price' => $t->price, 'qty' => $i->qty ? $t->qty / $i->qty : 1])->values(),
            ]),
        ]);
    }

    public function deleteBill(Request $request, Sale $sale)
    {
        abort_unless(in_array($sale->outlet_id, $request->user()->outletIds(), true), 404);
        $this->sales->deleteOpenBill($sale, $request->user());
        return response()->json(['ok' => true]);
    }

    private function cartInput(Request $request): array
    {
        return $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:200'],
            'items.*.product_id' => ['required', 'integer'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.note' => ['nullable', 'string', 'max:191'],
            'items.*.toppings' => ['nullable', 'array', 'max:20'],
            'items.*.toppings.*.product_id' => ['required', 'integer'],
            'items.*.toppings.*.qty' => ['required', 'numeric', 'gt:0'],
            'note' => ['nullable', 'string', 'max:255'],
            'takeaway' => ['nullable', 'boolean'],
            'charge_service' => ['nullable', 'boolean'],
            'charge_tax' => ['nullable', 'boolean'],
        ]);
    }

    private function saleJson(Sale $sale): array
    {
        $ticket = \App\Models\KitchenTicket::where('sale_id', $sale->id)->latest('id')->first();
        return [
            'kitchen' => $ticket ? ['print' => route('kitchen.print', $ticket), 'escpos' => route('kitchen.escpos', $ticket)] : null,
            'id' => $sale->id, 'number' => $sale->number, 'total' => $sale->total, 'paid' => $sale->paid, 'change' => $sale->change,
            'receipt' => route('receipt.show', $sale), 'escpos' => route('receipt.escpos', $sale), 'whatsapp' => route('receipt.whatsapp', $sale),
        ];
    }
}
