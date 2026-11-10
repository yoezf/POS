<?php

namespace App\Http\Controllers;

use App\Models\Supplier;
use Illuminate\Http\Request;

/** Suppliers, edited inline on one page. */
class SupplierController extends Controller
{
    public function index()
    {
        return view('stockops.suppliers', ['suppliers' => Supplier::withCount('purchases')->orderByDesc('is_active')->orderBy('name')->get()]);
    }

    public function store(Request $request)
    {
        Supplier::create($this->validated($request));
        return back()->with('ok', 'Supplier ditambahkan.');
    }

    public function update(Request $request, Supplier $supplier)
    {
        $supplier->update($this->validated($request));
        return back()->with('ok', 'Supplier disimpan.');
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'address' => ['nullable', 'string', 'max:255'],
        ]) + ['is_active' => $request->boolean('is_active', true)];
    }
}
