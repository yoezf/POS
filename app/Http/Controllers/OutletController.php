<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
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
        Outlet::create($this->validated($request));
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
        $outlet->update($data);
        return redirect()->route('outlets.index')->with('ok', 'Outlet disimpan.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
        ]);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }
}
