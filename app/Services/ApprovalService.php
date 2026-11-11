<?php

namespace App\Services;

use App\Models\Approval;
use App\Models\User;
use App\Support\Plan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

/**
 * "Ask the boss": someone without a permission can still do the action when a person who has it
 * types their PIN on the same screen. Wrong PINs are limited, and every approval leaves a trace.
 */
class ApprovalService
{
    /** Who stands behind this action: the requester when allowed, otherwise the owner of the PIN. */
    public function resolve(User $requester, string $permission, int $outletId, ?string $pin, string $field = 'pin'): User
    {
        if ($requester->can($permission)) {
            return $requester;
        }
        if (!Plan::has('approvals')) {
            throw ValidationException::withMessages([$field => 'Anda tidak punya izin untuk ini.']);
        }
        if (blank($pin)) {
            throw ValidationException::withMessages([$field => 'Perlu persetujuan atasan: masukkan PIN atasan.']);
        }
        $key = 'approve:' . $requester->id;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages([$field => 'Terlalu banyak PIN salah. Coba lagi dalam ' . ceil(RateLimiter::availableIn($key) / 60) . ' menit.']);
        }
        $approver = User::where('is_active', true)->whereNotNull('pin_hash')->where('id', '!=', $requester->id)
            ->where(fn ($q) => $q->whereNull('outlet_id')->orWhere('outlet_id', $outletId))->get()
            ->first(fn (User $u) => Hash::check($pin, $u->pin_hash) && $u->can($permission));
        if (!$approver) {
            RateLimiter::hit($key, 600);
            throw ValidationException::withMessages([$field => 'PIN salah, atau pemilik PIN tidak berhak menyetujui ini.']);
        }
        RateLimiter::clear($key);
        return $approver;
    }

    /** Record an approval that came from someone else. */
    public function log(User $requester, User $approver, string $action, int $outletId, ?string $reference, ?string $reason = null): void
    {
        if ($approver->is($requester)) {
            return;
        }
        Approval::create([
            'outlet_id' => $outletId, 'action' => $action, 'requested_by' => $requester->id, 'approved_by' => $approver->id,
            'reference' => $reference, 'reason' => $reason ? mb_substr($reason, 0, 255) : null,
        ]);
    }
}
