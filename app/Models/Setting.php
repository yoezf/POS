<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/** Business-wide settings. Read with Setting::get('business_name'), written with Setting::put([...]). */
class Setting extends Model
{
    protected $primaryKey = 'key';
    public $incrementing = false;
    protected $keyType = 'string';
    protected $fillable = ['key', 'value'];

    /** Defaults for a new business; anything saved in the table wins. */
    public const DEFAULTS = [
        'business_name' => 'Hormone Growth',
        'logo' => null,
        'payment_methods' => '["cash","qris","transfer"]',
        'receipt_paper' => '58',
        'receipt_footer' => 'Terima kasih, sampai jumpa lagi!',
        'setup_completed_at' => null,
        'discount_limit_pct' => '10', // a cashier may give this much without a supervisor's PIN (%)
        'ai_enabled' => '0',       // the AI assistant (Tanya AI) is off until the owner agrees and adds a key
        'ai_api_key' => '',        // encrypted
        'ai_model' => 'claude-haiku-5-5',
        'ai_daily_limit' => '30',  // questions per person per day
        'qris_enabled' => '0',     // dynamic QRIS (QrisService), off until the owner pastes the link and agrees
        'qris_link' => '',         // encrypted
        'margin_min' => '60',      // warn when a menu's margin is below this (%)
        'margin_drop' => '5',      // or when it fell this many points against the last 30 days
        'owner_whatsapp' => '',
        'wa_token' => '',          // encrypted
    ];

    /** Payment methods a business can offer at the POS. */
    public const PAYMENT_METHODS = [
        'cash' => 'Tunai', 'qris' => 'QRIS', 'transfer' => 'Transfer Bank', 'gopay' => 'GoPay', 'dana' => 'Dana',
        'shopeepay' => 'ShopeePay', 'ovo' => 'OVO', 'gofood' => 'GoFood', 'grabfood' => 'GrabFood', 'shopeefood' => 'ShopeeFood',
        'qris_dinamis' => 'QRIS Dinamis',
    ];

    public static function allValues(): array
    {
        return Cache::rememberForever('settings', fn () => array_merge(
            self::DEFAULTS,
            static::query()->pluck('value', 'key')->all()
        ));
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return self::allValues()[$key] ?? $default;
    }

    public static function put(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => is_array($value) ? json_encode($value) : $value]);
        }
        Cache::forget('settings');
    }

    public static function paymentMethods(): array
    {
        $chosen = json_decode((string) self::get('payment_methods'), true) ?: ['cash'];
        $methods = array_values(array_intersect(array_diff(array_keys(self::PAYMENT_METHODS), ['qris_dinamis']), $chosen));
        // Dynamic QRIS is not ticked in the list: it is offered whenever it is set up and on.
        if (self::get('qris_enabled') === '1' && (string) self::get('qris_link') !== '') {
            $methods[] = 'qris_dinamis';
        }
        return $methods;
    }
}
