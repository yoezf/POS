<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Sends WhatsApp messages through a gateway. Only Fonnte for now (api.fonnte.com, token from its
 * dashboard); the token is stored encrypted in settings. Use a dedicated sender number: unofficial
 * gateways can get a number blocked.
 */
class WhatsApp
{
    public static function token(): ?string
    {
        $stored = (string) Setting::get('wa_token');
        if ($stored === '') {
            return null;
        }
        try {
            return Crypt::decryptString($stored);
        } catch (\Throwable) {
            return null; // APP_KEY changed: the owner enters the token again
        }
    }

    public static function ready(): bool
    {
        return self::token() !== null && self::recipients() !== [];
    }

    /** The owner's numbers from Pengaturan, as 62xxxxxxxx. */
    public static function recipients(): array
    {
        return array_values(array_filter(array_map([self::class, 'number'], explode(',', (string) Setting::get('owner_whatsapp')))));
    }

    /** "0812-3456 789" or "+62 812..." -> "628123456789"; null when it is not a phone number. */
    public static function number(string $raw): ?string
    {
        $d = preg_replace('/\D/', '', $raw);
        if (str_starts_with($d, '0')) {
            $d = '62' . substr($d, 1);
        }
        return strlen($d) >= 9 && strlen($d) <= 15 ? $d : null;
    }

    /** @return string|null null when sent, else what went wrong */
    public static function send(array $to, string $message): ?string
    {
        $token = self::token();
        if (!$token || !$to) {
            return 'Nomor WhatsApp owner atau token pengirim belum diisi di Pengaturan usaha.';
        }
        try {
            $r = Http::asForm()->timeout(20)->withHeaders(['Authorization' => $token])
                ->post('https://api.fonnte.com/send', ['target' => implode(',', $to), 'message' => $message, 'countryCode' => '62']);
        } catch (\Throwable $e) {
            return 'Layanan WhatsApp tidak bisa dihubungi: ' . $e->getMessage();
        }
        if ($r->successful() && $r->json('status') === true) {
            return null;
        }
        return 'Layanan WhatsApp menolak: ' . ($r->json('reason') ?? $r->body());
    }
}
