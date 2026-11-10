<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Support\Plan;
use Illuminate\Http\Request;

/** Outlets are never deleted (their sales stay), only switched off. */
class OutletController extends Controller
{
    public function index()
    {
        return view('outlets.index', ['outlets' => Outlet::withCount('users')->orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('outlets.form', ['outlet' => new Outlet(['is_active' => true])]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        if ($data['is_active'] && ($limit = Plan::overLimit('outlets'))) {
            return back()->withErrors(['name' => $limit])->withInput();
        }
        Outlet::create($data);
        return redirect()->route('outlets.index')->with('ok', 'Outlet ditambahkan.');
    }

    public function edit(Outlet $outlet)
    {
        return view('outlets.form', ['outlet' => $outlet]);
    }

    public function update(Request $request, Outlet $outlet)
    {
        $data = $this->validated($request);
        if (!$data['is_active'] && $outlet->is_active && Outlet::where('is_active', true)->count() === 1) {
            return back()->withErrors(['is_active' => 'Minimal harus ada satu outlet aktif.'])->withInput();
        }
        if ($data['is_active'] && !$outlet->is_active && ($limit = Plan::overLimit('outlets'))) {
            return back()->withErrors(['is_active' => $limit])->withInput();
        }
        $outlet->update($data);
        return redirect()->route('outlets.index')->with('ok', 'Outlet disimpan.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'tax_name' => ['nullable', 'string', 'max:20'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'service_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
        ]);
        if (Plan::has('tax')) {
            $data['tax_name'] = trim((string) ($data['tax_name'] ?? '')) ?: 'PB1';
            $data['tax_rate'] = (float) ($data['tax_rate'] ?? 0);
            $data['service_rate'] = (float) ($data['service_rate'] ?? 0);
            $data['prices_include_tax'] = $request->boolean('prices_include_tax');
        } else {
            unset($data['tax_name'], $data['tax_rate'], $data['service_rate']); // locked in this package: leave as is
        }
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
