<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles;

    protected $fillable = ['name', 'username', 'email', 'phone', 'outlet_id', 'is_active', 'password'];

    protected $hidden = ['password', 'pin_hash', 'remember_token'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }

    /** Outlets this user may work in: their own, or every active one when not tied to an outlet. */
    public function outletIds(): array
    {
        $ids = $this->outlet_id ? [$this->outlet_id] : Outlet::where('is_active', true)->pluck('id')->all();
        // Outlets beyond the package's number are paused (newest first), their data kept.
        return array_values(array_intersect($ids, \App\Support\Plan::allowedOutletIds()));
    }
}
