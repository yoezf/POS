<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;

/**
 * Accounts are made and reset here by the owner or an admin. Guards: only an owner hands out or
 * touches the owner role, nobody switches themselves off, and the last active owner stays an owner.
 */
class UserController extends Controller
{
    public function index()
    {
        $users = User::with(['roles', 'outlet'])->orderByDesc('is_active')->orderBy('name')->get();
        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.form', ['user' => new User(['is_active' => true])] + $this->choices());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request, null);
        if ($data['is_active'] && ($limit = \App\Support\Plan::overLimit('users'))) {
            return back()->withErrors(['username' => $limit])->withInput();
        }
        $user = User::create($data);
        $user->syncRoles([$data['role']]);
        return redirect()->route('users.index')->with('ok', "Pengguna {$user->username} dibuat.");
    }

    public function edit(Request $request, User $user)
    {
        $this->guardOwner($request, $user);
        return view('users.form', ['user' => $user] + $this->choices());
    }

    public function update(Request $request, User $user)
    {
        $this->guardOwner($request, $user);
        $data = $this->validated($request, $user);

        if ($user->is($request->user()) && !$data['is_active']) {
            return back()->withErrors(['is_active' => 'Anda tidak bisa menonaktifkan akun sendiri.'])->withInput();
        }
        if ($data['is_active'] && !$user->is_active && ($limit = \App\Support\Plan::overLimit('users'))) {
            return back()->withErrors(['is_active' => $limit])->withInput();
        }
        $staysOwner = $data['role'] === 'Pemilik' && $data['is_active'];
        if ($user->hasRole('Pemilik') && !$staysOwner && $this->activeOwners() <= 1) {
            return back()->withErrors(['role' => 'Harus ada minimal satu Pemilik yang aktif.'])->withInput();
        }

        if (blank($data['password'])) {
            unset($data['password']);
        }
        $user->update($data);
        $user->syncRoles([$data['role']]);
        return redirect()->route('users.index')->with('ok', "Pengguna {$user->username} disimpan.");
    }

    private function validated(Request $request, ?User $user): array
    {
        $request->merge(['username' => Str::lower(trim((string) $request->input('username')))]);
        $roles = $this->choices($request)['roles']->pluck('name')->all();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'regex:/^[a-z0-9._-]+$/', Rule::unique('users')->ignore($user)],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'role' => ['required', Rule::in($roles)],
            'outlet_id' => ['nullable', 'integer', Rule::exists('outlets', 'id')],
            'password' => [$user ? 'nullable' : 'required', Password::min(8)],
        ], [
            'username.regex' => 'Nama pengguna hanya huruf kecil, angka, titik, garis bawah, atau tanda minus.',
        ]);
        $data['is_active'] = $request->boolean('is_active');
        return $data;
    }

    /** Roles this signed-in user may hand out (only an owner gives the owner role) and the outlets. */
    private function choices(?Request $request = null): array
    {
        $me = ($request ?? request())->user();
        return [
            'roles' => Role::orderBy('id')->get()->reject(fn ($r) => $r->name === 'Pemilik' && !$me->hasRole('Pemilik'))->values(),
            'outlets' => Outlet::where('is_active', true)->orderBy('name')->get(),
        ];
    }

    private function guardOwner(Request $request, User $user): void
    {
        abort_if($user->hasRole('Pemilik') && !$request->user()->hasRole('Pemilik'), 403, 'Hanya Pemilik yang bisa mengubah akun Pemilik.');
    }

    private function activeOwners(): int
    {
        return User::role('Pemilik')->where('is_active', true)->count();
    }
}
