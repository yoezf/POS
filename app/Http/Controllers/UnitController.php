<?php

namespace App\Http\Controllers;

use App\Models\Unit;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Units and their conversion. A unit in use keeps its family: changing that would break stock math. */
class UnitController extends Controller
{
    public function index()
    {
        return view('catalog.units', [
            'units' => Unit::with('base')->orderByRaw('COALESCE(base_id, id), id')->get(),
            'bases' => Unit::whereNull('base_id')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        Unit::create($this->validated($request, null));
        return back()->with('ok', 'Satuan ditambahkan.');
    }

    public function update(Request $request, Unit $unit)
    {
        $data = $this->validated($request, $unit);
        $used = \App\Models\Product::where('unit_id', $unit->id)->exists() || \App\Models\RecipeItem::where('unit_id', $unit->id)->exists();
        if ($data['base_id'] && Unit::where('base_id', $unit->id)->exists()) {
            return back()->withErrors(['base_id' => "{$unit->name} adalah dasar bagi satuan lain, jadi harus tetap satuan dasar."]);
        }
        if ($used && (int) ($data['base_id'] ?? 0) !== (int) $unit->base_id) {
            return back()->withErrors(['base_id' => "Satuan {$unit->name} sudah dipakai produk atau resep, jadi dasar satuannya tidak bisa diganti."]);
        }
        $unit->update($data);
        return back()->with('ok', 'Satuan disimpan.');
    }

    private function validated(Request $request, ?Unit $unit): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:30', Rule::unique('units')->ignore($unit)],
            'base_id' => ['nullable', 'integer', Rule::exists('units', 'id')->whereNull('base_id')],
            'factor' => ['nullable', 'numeric', 'gt:0', 'required_with:base_id'],
        ]);
        if (empty($data['base_id']) || ($unit && (int) $data['base_id'] === $unit->id)) {
            $data['base_id'] = null;
            $data['factor'] = 1;
        }
        return $data;
    }
}
