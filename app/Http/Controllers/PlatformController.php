<?php

namespace App\Http\Controllers;

use App\Models\Tenant;
use App\Support\ProvisionTenant;
use App\Support\TenantAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Throwable;

class PlatformController extends Controller
{
    public function login()
    {
        return Auth::guard('platform')->check() ? redirect()->route('platform.index') : view('platform.login');
    }

    public function authenticate(Request $request)
    {
        $input = $request->validate([
            'username' => ['required', 'string', 'max:50'],
            'password' => ['required', 'string', 'max:72'],
        ]);

        $input['username'] = strtolower(trim($input['username']));
        if (!Auth::guard('platform')->attempt($input)) {
            throw ValidationException::withMessages(['username' => 'Nama pengguna atau kata sandi salah.']);
        }

        $request->session()->regenerate();

        return redirect()->route('platform.index');
    }

    public function logout(Request $request)
    {
        Auth::guard('platform')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('platform.login');
    }

    public function index(Request $request)
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['pending', 'active', 'suspended'])],
        ]);
        $query = Tenant::query();
        if ($search = $filters['q'] ?? null) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('slug', 'like', '%'.$search.'%'));
        }
        if ($status = $filters['status'] ?? null) {
            $query->where('status', $status);
        }

        return view('platform.index', [
            'tenants' => $query->latest('id')->paginate(20)->withQueryString(),
            'counts' => Tenant::query()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status'),
        ]);
    }

    public function create()
    {
        return view('platform.form', [
            'tenant' => new Tenant(['plan' => 'gratis', 'outlet_limit' => 1]),
            'availablePorts' => TenantAddress::usesIp() && TenantAddress::ipRange() ? TenantAddress::availablePorts() : null,
        ]);
    }

    public function store(Request $request, ProvisionTenant $provision)
    {
        $hostLabel = explode('.', (string) parse_url(config('tenancy.origin'), PHP_URL_HOST))[0];
        $automaticPorts = TenantAddress::usesIp() && TenantAddress::ipRange();
        $legacyPorts = TenantAddress::usesIp() && !$automaticPorts;
        $allowedAddress = $legacyPorts
            ? Rule::in(array_keys(TenantAddress::ipPorts()))
            : Rule::notIn([$hostLabel, 'www']);
        $input = $request->validate($this->planRules() + $this->ownerRules() + [
            'slug' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/D', $allowedAddress, Rule::unique('tenants', 'slug')],
            'preview_port' => [$automaticPorts ? 'nullable' : 'exclude', 'integer', 'between:1024,65535'],
        ], $legacyPorts ? ['slug.in' => 'Atur port untuk kode UMKM ini di konfigurasi server terlebih dahulu.'] : []);
        $attributes = $this->planValues($input) + ['slug' => $input['slug'], 'status' => 'pending'];
        $requestedPort = isset($input['preview_port']) ? (int) $input['preview_port'] : null;
        $tenant = $automaticPorts ? TenantAddress::createOnIp($attributes, $requestedPort) : Tenant::create($attributes);

        return $this->provision($provision, $tenant, $input);
    }

    public function edit(Tenant $tenant)
    {
        return view('platform.form', compact('tenant'));
    }

    public function update(Request $request, Tenant $tenant)
    {
        $tenant->update($this->planValues($request->validate($this->planRules())));

        return back()->with('status', 'Pengaturan UMKM disimpan.');
    }

    public function access(Request $request, Tenant $tenant)
    {
        $from = $tenant->status;
        abort_unless(in_array($from, ['active', 'suspended'], true), 409);

        $to = $request->validate(['status' => ['required', Rule::in(['active', 'suspended'])]])['status'];
        if ($to === $from) {
            return back();
        }
        $changed = Tenant::whereKey($tenant->id)->where('status', $from)->update(['status' => $to]);
        abort_unless($changed, 409);

        return back()->with('status', $to === 'active' ? 'Akses UMKM diaktifkan.' : 'Akses UMKM dijeda.');
    }

    public function retry(Request $request, Tenant $tenant, ProvisionTenant $provision)
    {
        abort_unless($tenant->status === 'pending', 409);

        return $this->provision($provision, $tenant, $request->validate($this->ownerRules()));
    }

    private function planRules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'plan' => ['required', Rule::in(['gratis', 'usaha', 'pro'])],
            'plan_until' => ['exclude_if:plan,gratis', 'required', 'date_format:Y-m-d'],
            'outlet_limit' => ['exclude_unless:plan,pro', 'required', 'integer', 'min:1', 'max:1000'],
        ];
    }

    private function planValues(array $input): array
    {
        return [
            'name' => $input['name'],
            'plan' => $input['plan'],
            'plan_until' => $input['plan_until'] ?? null,
            'outlet_limit' => $input['outlet_limit'] ?? 1,
        ];
    }

    private function ownerRules(): array
    {
        return [
            'owner' => ['required', 'string', 'min:3', 'max:50', 'regex:/^[a-z0-9._-]+$/D'],
            'password' => ['required', 'string', 'min:12', 'max:72'],
        ];
    }

    private function provision(ProvisionTenant $provision, Tenant $tenant, array $input)
    {
        try {
            $provision->create($tenant, $input['owner'], $input['password']);
        } catch (Throwable $error) {
            report($error);

            return redirect()->route('platform.edit', $tenant)
                ->withErrors(['provision' => 'UMKM belum bisa dibuka. Periksa log server lalu ulangi penyiapan.']);
        }

        return redirect()->route('platform.edit', $tenant)->with('status', 'UMKM siap dibuka. Berikan alamat dan akun awal kepada pemilik.');
    }
}
