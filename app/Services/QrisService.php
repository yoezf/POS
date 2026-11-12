<?php

namespace App\Services;

use App\Models\QrisPayment;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Dynamic QRIS through a Checkout-style payment API (KiPay): the cashier asks for a code for an exact
 * amount, the customer pays, and the API reports "paid" when asked (there is no webhook, so the kasir polls).
 * The link the owner pastes in Pengaturan (https://host/pay/<key>) holds both the host and the key; it is
 * stored encrypted and never sent to the browser. A sale can only use a charge that the provider reported paid.
 *
 * Note the provider works by matching the customer's payment (amount + a random unique code) rather than by a
 * bank-issued dynamic QR; the owner accepts that when switching it on (Pengaturan > QRIS dinamis).
 */
class QrisService
{
    private const TIMEOUT = 15;

    /** @return array{base: string, key: string}|null */
    public static function parse(string $link): ?array
    {
        if (!preg_match('#^(https://[A-Za-z0-9.\-]+(?::\d+)?)/(?:api/)?pay/(qpg_[A-Za-z0-9_\-]+)/?#', trim($link), $m)) {
            return null;
        }
        return ['base' => $m[1], 'key' => $m[2]];
    }

    public static function configured(): bool
    {
        return Setting::get('qris_enabled') === '1' && (string) Setting::get('qris_link') !== '';
    }

    public static function maskedLink(): string
    {
        $e = self::endpoint();
        return $e ? $e['base'] . '/pay/' . substr($e['key'], 0, 8) . '...' . substr($e['key'], -4) : '';
    }

    /** Ask the provider for a QR for $amount (whole rupiah) at an outlet. */
    public function create(User $user, int $outletId, int $amount, ?string $note = null): QrisPayment
    {
        if ($amount < 1 || $amount > 100000000) {
            throw new QrisException('Nominal QRIS harus antara Rp1 dan Rp100.000.000.');
        }
        $d = $this->call(fn (PendingRequest $h, array $e) => $h->post("{$e['base']}/api/pay/{$e['key']}/transactions", ['amount' => $amount, 'note' => $note ? mb_substr($note, 0, 160) : null]), 'membuat kode QR');
        if (empty($d['trx_id']) || (int) ($d['requested_amount'] ?? 0) !== $amount) {
            throw new QrisException('Jawaban penyedia QRIS tidak sesuai. Coba lagi.');
        }

        $seconds = 900;
        try {
            $seconds = max(60, (int) Carbon::parse($d['created_at'])->diffInSeconds(Carbon::parse($d['expires_at']), false));   // length only: the provider's clock zone is unknown
        } catch (\Throwable) {
        }

        return QrisPayment::create([
            'outlet_id' => $outletId, 'user_id' => $user->id, 'trx_id' => (string) $d['trx_id'], 'mode' => $d['mode'] ?? 'production',
            'requested_amount' => $amount, 'unique_code' => (int) ($d['unique_code'] ?? 0), 'amount' => (int) ($d['amount'] ?? $amount),
            'fee_amount' => (int) ($d['fee_amount'] ?? 0), 'fee_bearer' => $d['fee_bearer'] ?? null, 'status' => 'pending',
            'expires_at' => now()->addSeconds($seconds),
        ]);
    }

    /** Ask the provider where a pending charge stands; only a "paid" answer for this exact charge counts. */
    public function refresh(QrisPayment $p): QrisPayment
    {
        if ($p->status !== 'pending') {
            return $p;
        }
        return $this->apply($p, $this->call(fn (PendingRequest $h, array $e) => $h->get("{$e['base']}/api/pay/{$e['key']}/transactions/{$p->trx_id}"), 'memeriksa pembayaran'));
    }

    /** What a provider answer does to a charge: paid only for this exact charge and amount, else maybe expired. */
    private function apply(QrisPayment $p, array $d): QrisPayment
    {
        if (($d['trx_id'] ?? null) === $p->trx_id && (int) ($d['requested_amount'] ?? -1) === $p->requested_amount && ($d['status'] ?? '') === 'paid') {
            $p->update(['status' => 'paid', 'provider' => $d['provider'] ?? null, 'matched_at' => now()]);
        } elseif (($d['status'] ?? '') === 'expired' || now()->gt($p->expires_at)) {
            $p->update(['status' => 'expired']);
        }
        return $p;
    }

    /** The QR picture (PNG) of a charge, fetched here so the key never reaches the browser. */
    public function image(QrisPayment $p): string
    {
        $e = self::endpoint() ?? throw new QrisException('QRIS dinamis belum diatur.');
        try {
            $r = Http::timeout(self::TIMEOUT)->get("{$e['base']}/api/pay/{$e['key']}/transactions/{$p->trx_id}/qr.png");
        } catch (ConnectionException) {
            throw new QrisException('Tidak bisa terhubung ke penyedia QRIS.');
        }
        if (!$r->successful()) {
            throw new QrisException('Gambar QR tidak tersedia.');
        }
        return $r->body();
    }

    /** Sandbox only: the provider marks the charge paid without a real payment. */
    public function simulate(QrisPayment $p): QrisPayment
    {
        if ($p->mode !== 'sandbox') {
            throw new QrisException('Simulasi hanya untuk mode sandbox.');
        }
        return $this->apply($p, $this->call(fn (PendingRequest $h, array $e) => $h->post("{$e['base']}/api/pay/{$e['key']}/transactions/{$p->trx_id}/simulate", ['provider' => 'gopay']), 'menyimulasikan pembayaran'));
    }

    /** A harmless check of the pasted link: asks for a charge that cannot exist and reads how the provider answers. */
    public function check(): string
    {
        $e = self::endpoint();
        if (!$e) {
            return 'Tautan belum diisi.';
        }
        try {
            $r = Http::timeout(self::TIMEOUT)->acceptJson()->get("{$e['base']}/api/pay/{$e['key']}/transactions/TES-TIDAK-ADA");
        } catch (ConnectionException) {
            return 'Tidak bisa terhubung ke ' . parse_url($e['base'], PHP_URL_HOST) . '. Periksa internet server.';
        }
        $error = (string) $r->json('error');
        return match (true) {
            $r->status() === 404 && str_contains($error, 'Transaksi') => 'Tautan valid: penyedia mengenali proyek Anda.',
            $r->status() === 404 => 'Tautan tidak dikenali penyedia (proyek tidak ditemukan).',
            default => 'Penyedia menjawab HTTP ' . $r->status() . '. Periksa tautannya.',
        };
    }

    // --- pieces -------------------------------------------------------------------------------------

    /** @return array{base: string, key: string}|null */
    private static function endpoint(): ?array
    {
        $stored = (string) Setting::get('qris_link');
        if ($stored === '') {
            return null;
        }
        try {
            return self::parse(Crypt::decryptString($stored));
        } catch (\Throwable) {
            return null;
        }
    }

    /** @param callable(PendingRequest, array{base: string, key: string}): \Illuminate\Http\Client\Response $request */
    private function call(callable $request, string $doing): array
    {
        $e = self::endpoint() ?? throw new QrisException('QRIS dinamis belum diatur di Pengaturan.');
        try {
            $r = $request(Http::timeout(self::TIMEOUT)->acceptJson()->asJson(), $e);
        } catch (ConnectionException) {
            throw new QrisException("Tidak bisa terhubung ke penyedia QRIS saat $doing. Periksa internet atau pakai cara bayar lain.");
        }
        if (!$r->successful()) {
            throw new QrisException(($r->json('error') ?: "Penyedia QRIS gagal saat $doing (HTTP {$r->status()}).") . '');
        }
        return (array) $r->json();
    }
}
