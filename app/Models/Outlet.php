<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outlet extends Model
{
    protected $fillable = ['name', 'address', 'phone', 'is_active', 'tax_name', 'tax_rate', 'service_rate', 'prices_include_tax'];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'tax_rate' => 'float', 'service_rate' => 'float', 'prices_include_tax' => 'boolean'];
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
