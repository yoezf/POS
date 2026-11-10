<?php

namespace App\Http\Controllers\Concerns;

use App\Models\Outlet;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/** The outlet a page works on: asked for in ?outlet=, limited to the ones the user works in. */
trait PicksOutlet
{
    protected function pickOutlet(Request $request): Outlet
    {
        $allowed = $request->user()->outletIds();
        abort_if(!$allowed, 403, 'Belum ada outlet aktif.');
        $id = (int) $request->input('outlet', $allowed[0]);
        abort_unless(in_array($id, $allowed, true), 403, 'Anda tidak bekerja di outlet ini.');
        return Outlet::findOrFail($id);
    }

    protected function myOutlets(Request $request): Collection
    {
        return Outlet::whereIn('id', $request->user()->outletIds())->orderBy('name')->get();
    }
}
