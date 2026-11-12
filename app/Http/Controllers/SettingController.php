<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

/** Business-wide settings: name, logo, payment methods, receipt. */
class SettingController extends Controller
{
    public function edit()
    {
        return view('settings.edit', ['s' => Setting::allValues(), 'chosen' => Setting::paymentMethods()]);
    }

    public function update(Request $request)
    {
        self::save($request);
        $data = $request->validate([
            'margin_min' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'discount_limit_pct' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'margin_drop' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'owner_whatsapp' => ['nullable', 'string', 'max:200', 'regex:/^[0-9+\-\s,]*$/'],
            'wa_token' => ['nullable', 'string', 'max:200'],
            'ai_api_key' => ['nullable', 'string', 'max:300'],
            'qris_link' => ['nullable', 'string', 'max:300'],
            'ai_model' => ['nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Services\Ai\ClaudeProvider::MODELS))],
            'ai_daily_limit' => ['nullable', 'integer', 'min:1', 'max:500'],
        ], ['owner_whatsapp.regex' => 'Nomor WhatsApp hanya angka; pisahkan beberapa nomor dengan koma.']);
        $values = [
            'margin_min' => (string) ($data['margin_min'] ?? 60),
            'discount_limit_pct' => (string) ($data['discount_limit_pct'] ?? 10),
            'margin_drop' => (string) ($data['margin_drop'] ?? 5),
            'owner_whatsapp' => implode(', ', array_filter(array_map(fn ($n) => \App\Support\WhatsApp::number($n), explode(',', (string) ($data['owner_whatsapp'] ?? ''))))),
        ];
        if (filled($data['wa_token'] ?? null)) { // empty keeps the stored token
            $values['wa_token'] = \Illuminate\Support\Facades\Crypt::encryptString(trim($data['wa_token']));
        }
        if ($request->boolean('wa_token_clear')) {
            $values['wa_token'] = '';
        }
        // Asisten AI: on only with the owner's agreement and a key; the key is stored encrypted like the WhatsApp token.
        if ($request->has('ai_form')) {
            $values['ai_model'] = $data['ai_model'] ?? 'claude-haiku-5-5';
            $values['ai_daily_limit'] = (string) ($data['ai_daily_limit'] ?? 30);
            if (filled($data['ai_api_key'] ?? null)) {
                $values['ai_api_key'] = \Illuminate\Support\Facades\Crypt::encryptString(trim($data['ai_api_key']));
            }
            if ($request->boolean('ai_api_key_clear')) {
                $values['ai_api_key'] = '';
            }
            $wantsOn = $request->boolean('ai_enabled');
            $hasKey = ($values['ai_api_key'] ?? Setting::get('ai_api_key')) !== '';
            if ($wantsOn && !$hasKey) {
                return back()->withErrors(['ai_api_key' => 'Isi kunci API dulu untuk menyalakan asisten AI.'])->withInput();
            }
            if ($wantsOn && !$request->boolean('ai_consent')) {
                return back()->withErrors(['ai_consent' => 'Centang persetujuan pengiriman data ringkasan ke penyedia AI.'])->withInput();
            }
            $values['ai_enabled'] = $wantsOn ? '1' : '0';
        }
        // QRIS dinamis: the pasted link holds the key, so it is checked, then stored encrypted.
        if ($request->has('qris_form')) {
            if (filled($data['qris_link'] ?? null)) {
                if (!\App\Services\QrisService::parse($data['qris_link'])) {
                    return back()->withErrors(['qris_link' => 'Tautan tidak dikenali. Bentuknya: https://api.kipay.biz.id/pay/qpg_pub_...'])->withInput();
                }
                $values['qris_link'] = \Illuminate\Support\Facades\Crypt::encryptString(trim($data['qris_link']));
            }
            if ($request->boolean('qris_link_clear')) {
                $values['qris_link'] = '';
            }
            $wantsOn = $request->boolean('qris_enabled');
            if ($wantsOn && ($values['qris_link'] ?? Setting::get('qris_link')) === '') {
                return back()->withErrors(['qris_link' => 'Isi tautan QRIS dulu untuk menyalakannya.'])->withInput();
            }
            if ($wantsOn && !$request->boolean('qris_consent')) {
                return back()->withErrors(['qris_consent' => 'Centang pernyataan risiko untuk menyalakan QRIS dinamis.'])->withInput();
            }
            $values['qris_enabled'] = $wantsOn ? '1' : '0';
        }
        Setting::put($values);
        return redirect()->route('settings.edit')->with('ok', 'Pengaturan tersimpan.');
    }

    public function testQris(\App\Services\QrisService $qris)
    {
        return redirect()->to(route('settings.edit') . '#qris')->with('ok', $qris->check());
    }

    public function testWhatsApp()
    {
        $error = \App\Support\WhatsApp::send(\App\Support\WhatsApp::recipients(), 'Tes dari ' . Setting::get('business_name') . ': ringkasan harian akan dikirim ke nomor ini.');
        return redirect()->to(route('settings.edit') . '#whatsapp')->with($error ? 'warn' : 'ok', $error ?? 'Pesan tes terkirim. Periksa WhatsApp owner.');
    }

    /** Validates and stores the business fields; shared with Panduan Awal. */
    public static function save(Request $request): void
    {
        $data = $request->validate([
            'business_name' => ['required', 'string', 'max:100'],
            'logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
            'payment_methods' => ['required', 'array', 'min:1'],
            'payment_methods.*' => [Rule::in(array_keys(Setting::PAYMENT_METHODS))],
            'receipt_paper' => ['required', Rule::in(['58', '80'])],
            'receipt_footer' => ['nullable', 'string', 'max:120'],
        ], [
            'payment_methods.required' => 'Pilih minimal satu metode bayar.',
        ]);

        $values = [
            'business_name' => $data['business_name'],
            'payment_methods' => array_values($data['payment_methods']),
            'receipt_paper' => $data['receipt_paper'],
            'receipt_footer' => $data['receipt_footer'] ?? '',
        ];
        if ($request->hasFile('logo')) {
            $old = Setting::get('logo');
            $values['logo'] = $request->file('logo')->store('logos', 'public');
            if ($old) {
                Storage::disk('public')->delete($old);
            }
        }
        Setting::put($values);
    }
}
