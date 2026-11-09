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
        return redirect()->route('settings.edit')->with('ok', 'Pengaturan tersimpan.');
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
