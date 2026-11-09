<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/** Roles and their permission ticks. 'Pemilik' is fixed: it always has everything. */
class RoleController extends Controller
{
    public function index()
    {
        $roles = Role::withCount(['users', 'permissions'])->orderBy('id')->get();
        return view('roles.index', ['roles' => $roles, 'total' => collect(config('pos.permissions'))->flatten()->count()]);
    }

    public function create()
    {
        return view('roles.form', ['role' => new Role(), 'granted' => []]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        $role = Role::create(['name' => $data['name'], 'guard_name' => 'web']);
        $role->syncPermissions($data['permissions']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        return redirect()->route('roles.index')->with('ok', "Peran {$role->name} dibuat.");
    }

    public function edit(Role $role)
    {
        abort_if($role->name === 'Pemilik', 403, 'Peran Pemilik selalu punya semua izin dan tidak bisa diubah.');
        return view('roles.form', ['role' => $role, 'granted' => $role->permissions->pluck('name')->all()]);
    }

    public function update(Request $request, Role $role)
    {
        abort_if($role->name === 'Pemilik', 403, 'Peran Pemilik selalu punya semua izin dan tidak bisa diubah.');
        $data = $this->validated($request, $role);
        $role->update(['name' => $data['name']]);
        $role->syncPermissions($data['permissions']);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        return redirect()->route('roles.index')->with('ok', "Peran {$role->name} disimpan.");
    }

    private function validated(Request $request, ?Role $role): array
    {
        $all = collect(config('pos.permissions'))->flatMap(fn ($group) => array_keys($group))->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:50', Rule::notIn(['Pemilik']), Rule::unique('roles', 'name')->ignore($role)],
            'permissions' => ['array'],
            'permissions.*' => [Rule::in($all)],
        ]);
        $data['permissions'] ??= [];
        return $data;
    }
}
