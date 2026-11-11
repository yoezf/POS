<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** A running cost (rent, wages, power...). Deleting keeps the row, so an erased cost still leaves a trace. */
class Expense extends Model
{
    use SoftDeletes;

    protected $fillable = ['outlet_id', 'category_id', 'user_id', 'shift_id', 'spent_on', 'amount', 'note', 'from_drawer'];

    protected function casts(): array
    {
        return ['spent_on' => 'date', 'amount' => 'float', 'from_drawer' => 'boolean'];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(ExpenseCategory::class, 'category_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function outlet(): BelongsTo
    {
        return $this->belongsTo(Outlet::class);
    }
}
