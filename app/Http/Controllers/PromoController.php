<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Promo;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/** Promos and vouchers the cashier can tap. The owner decides here; the server enforces at checkout. */
class PromoController extends Controller
{
    public function index()
    {
        $used = DB::table('sales')->where('status', 'paid')->where('paid_at', '>=', now()->subDays(30))->whereNotNull('promo_id')
            ->groupBy('promo_id')->selectRaw('promo_id, COUNT(*) as n, SUM(discount) as total')->get()->keyBy('promo_id');
        return view('promos.index', ['promos' => Promo::orderByDesc('is_active')->orderBy('name')->get(), 'used' => $used]);
    }

    public function create()
    {
        return view('promos.form', ['promo' => new Promo(['type' => 'percent', 'is_active' => true, 'min_spend' => 0]), 'outlets' => Outlet::orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        $promo = Promo::create($this->validated($request));
        return redirect()->route('promos.index')->with('ok', "Promo {$promo->name} dibuat.");
    }

    public function edit(Promo $promo)
    {
        return view('promos.form', ['promo' => $promo, 'outlets' => Outlet::orderBy('name')->get()]);
    }

    public function update(Request $request, Promo $promo)
    {
        $promo->update($this->validated($request, $promo));
        return redirect()->route('promos.index')->with('ok', "Promo {$promo->name} disimpan.");
    }

    private function validated(Request $request, ?Promo $promo = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:60'],
            'type' => ['required', Rule::in(['percent', 'amount'])],
            'value' => ['required', 'numeric', 'gt:0', $request->input('type') === 'percent' ? 'max:100' : 'max:100000000'],
            'min_spend' => ['nullable', 'numeric', 'min:0'],
            'max_discount' => ['nullable', 'numeric', 'min:0'],
            'code' => ['nullable', 'string', 'max:30', Rule::unique('promos')->ignore($promo)],
            'starts_on' => ['nullable', 'date'],
            'ends_on' => ['nullable', 'date', 'after_or_equal:starts_on'],
            'days' => ['nullable', 'array'],
            'days.*' => ['integer', 'between:1,7'],
            'time_from' => ['nullable', 'date_format:H:i', 'required_with:time_to'],
            'time_to' => ['nullable', 'date_format:H:i', 'required_with:time_from'],
            'outlet_id' => ['nullable', Rule::exists('outlets', 'id')],
        ], ['value.max' => 'Persen tidak boleh lebih dari 100.', 'ends_on.after_or_equal' => 'Tanggal akhir tidak boleh sebelum tanggal mulai.']);
        $data['min_spend'] = $data['min_spend'] ?? 0;
        $data['max_discount'] = $data['type'] === 'percent' ? ($data['max_discount'] ?: null) : null;
        $data['code'] = filled($data['code'] ?? null) ? trim($data['code']) : null;
        $data['days'] = empty($data['days']) || count($data['days']) === 7 ? null : array_values(array_map('intval', $data['days']));
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
