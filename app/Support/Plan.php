<?php

namespace App\Support;

use App\Models\Outlet;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Support\Carbon;

/**
 * Which package (Gratis / Usaha / Pro) this business runs on, from its license code, its free trial,
 * or the demo flag; plus what that package allows. Checked on the server; the menu only mirrors it.
 *
 * A license is POS1.<base64url JSON>.<base64url ECDSA P-256 signature>, made with the seller's private
 * key (Desktop\pos-lisensi, never on a server) and checked here with the public key in config/pos.php.
 */
class Plan
{
    public static function rank(string $plan): int
    {
        return (int) (config("pos.plans.$plan.rank") ?? 0);
    }

    /** @return array{0: ?array, 1: ?string} the license payload, or why the code is not accepted */
    public static function verify(string $code): array
    {
        $code = trim($code);
        if (!preg_match('/^POS1\.([A-Za-z0-9_-]+)\.([A-Za-z0-9_-]+)$/', $code, $m)) {
            return [null, 'Kode lisensi tidak lengkap. Salin seluruh kode yang diawali POS1.'];
        }
        $decode = fn (string $s) => base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4), true);
        $signature = $decode($m[2]);
        if ($signature === false || openssl_verify('POS1.' . $m[1], $signature, (string) config('pos.license_public_key'), OPENSSL_ALGO_SHA256) !== 1) {
            return [null, 'Kode lisensi tidak sah. Pastikan disalin utuh tanpa diubah.'];
        }
        $p = json_decode((string) $decode($m[1]), true);
        if (!is_array($p) || ($p['v'] ?? null) !== 1 || !in_array($p['plan'] ?? null, ['usaha', 'pro'], true)
            || !Carbon::canBeCreatedFromFormat($p['until'] ?? '', 'Y-m-d')) {
            return [null, 'Isi kode lisensi tidak dikenali.'];
        }
        $host = self::host();
        if (strtolower((string) ($p['domain'] ?? '')) !== $host) {
            return [null, "Lisensi ini untuk {$p['domain']}, sedangkan server ini {$host}."];
        }
        return [$p, null];
    }

    /** The server's own address, as the license names it (no scheme, port or www.). */
    public static function host(): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url((string) config('app.url'), PHP_URL_HOST)));
    }

    /**
     * @return array{plan: string, source: string, until: ?Carbon, grace: bool, expired: bool, outlets: ?int, users: ?int,
     *               license: ?array, error: ?string}
     */
    public static function status(): array
    {
        $out = ['plan' => 'gratis', 'source' => 'free', 'until' => null, 'grace' => false, 'expired' => false,
            'outlets' => null, 'users' => null, 'license' => null, 'error' => null];

        if ($tenant = Tenancy::current()) {
            $plan = $tenant->effectivePlan();

            return [
                'plan' => $plan,
                'source' => 'platform',
                'until' => $tenant->plan_until,
                'expired' => $tenant->planExpired(),
                'outlets' => $plan === 'pro' ? $tenant->outlet_limit : config("pos.plans.$plan.outlets"),
                'users' => config("pos.plans.$plan.users"),
            ] + $out;
        }

        if (Setting::get('demo') === '1') {
            return ['plan' => 'pro', 'source' => 'demo'] + $out;
        }

        $now = now();
        $code = (string) Setting::get('license_key');
        if ($code !== '') {
            [$license, $out['error']] = self::verify($code);
        }
        if (!empty($license)) {
            $until = Carbon::createFromFormat('!Y-m-d', $license['until'])->endOfDay();
            $out = ['source' => 'license', 'until' => $until, 'license' => $license] + $out;
            if ($now->lte($until->copy()->addDays((int) config('pos.grace_days')))) {
                $out = ['plan' => $license['plan'], 'grace' => $now->gt($until)] + $out;
            } else {
                $out['expired'] = true;
            }
        } else {
            $installed = Setting::get('installed_at');
            if (!$installed) {
                $installed = $now->toDateString(); // an install from before trials existed starts its trial today
                Setting::put(['installed_at' => $installed]);
            }
            $until = Carbon::parse($installed)->addDays((int) config('pos.trial_days'))->endOfDay();
            $out['until'] = $until;
            if ($now->lte($until)) {
                $out = ['plan' => 'pro', 'source' => 'trial'] + $out;
            } else {
                $out['expired'] = true;
            }
        }

        $out['outlets'] = match (true) {
            $out['plan'] !== 'pro' => config("pos.plans.{$out['plan']}.outlets"),
            $out['source'] === 'license' => (int) $out['license']['outlets'],
            default => (int) config('pos.trial_outlets'),
        };
        $out['users'] = config("pos.plans.{$out['plan']}.users");
        return $out;
    }

    public static function has(string $feature): bool
    {
        return self::rank(self::status()['plan']) >= self::rank(self::requiredFor($feature));
    }

    public static function requiredFor(string $feature): string
    {
        return config("pos.features.$feature.0") ?? 'pro';
    }

    /** Active outlets that may work: the oldest ones, up to the package's number. */
    public static function allowedOutletIds(): array
    {
        $limit = self::status()['outlets'];
        return Outlet::where('is_active', true)->orderBy('id')->when($limit, fn ($q) => $q->limit($limit))->pluck('id')->all();
    }

    /** Owners always; other staff while they fit in the package's number of users (the oldest accounts first). */
    public static function userAllowed(User $user): bool
    {
        $limit = self::status()['users'];
        if (!$limit || $user->hasRole('Pemilik')) {
            return true;
        }
        $owners = User::role('Pemilik')->where('is_active', true)->count();
        return User::where('is_active', true)->whereDoesntHave('roles', fn ($q) => $q->where('name', 'Pemilik'))
            ->orderBy('id')->limit(max(0, $limit - $owners))->pluck('id')->contains($user->id);
    }

    /** Message when adding one more outlet or active user would pass the package's limit, else null. */
    public static function overLimit(string $what): ?string
    {
        $s = self::status();
        $limit = $s[$what];
        if (!$limit) {
            return null;
        }
        $count = $what === 'outlets' ? Outlet::where('is_active', true)->count() : User::where('is_active', true)->count();
        if ($count < $limit) {
            return null;
        }
        $label = config("pos.plans.{$s['plan']}.label");
        return "Paket {$label} maksimal {$limit} " . ($what === 'outlets' ? 'outlet' : 'pengguna aktif') . '. Naikkan paket di menu Paket & lisensi.';
    }
}
