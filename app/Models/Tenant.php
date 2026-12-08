<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class Tenant extends Model
{
    protected $fillable = ['name', 'slug', 'status', 'plan', 'plan_until', 'outlet_limit'];

    protected function casts(): array
    {
        return ['plan_until' => 'date'];
    }

    protected static function booted(): void
    {
        static::creating(function (Tenant $tenant) {
            $tenant->database = 'pos_'.str_replace('-', '', (string) Str::uuid());
        });
    }

    public function getConnectionName()
    {
        return config('tenancy.central_connection') ?? config('database.default');
    }

    public function url(): string
    {
        $origin = parse_url(config('tenancy.origin'));
        $port = isset($origin['port']) ? ':'.$origin['port'] : '';

        return $origin['scheme'].'://'.$this->slug.'.'.config('tenancy.domain').$port;
    }

    public function planExpired(): bool
    {
        return $this->plan_until && now()->gt($this->plan_until->copy()->endOfDay());
    }

    public function effectivePlan(): string
    {
        return $this->planExpired() ? 'gratis' : $this->plan;
    }
}
