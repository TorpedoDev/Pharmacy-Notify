<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Support\PaymentSettings;
use Illuminate\Http\Request;

/**
 * The InstaPay number/address pharmacies transfer their subscription to.
 */
class PaymentSettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings.payment', ['instapay' => PaymentSettings::instapay()]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'instapay_address' => ['nullable', 'string', 'max:100'],
            'instapay_account_name' => ['nullable', 'string', 'max:100'],
        ], [
            'instapay_address.max' => __('custom.The InstaPay number is too long'),
            'instapay_account_name.max' => __('custom.The account name is too long'),
        ]);

        Setting::setValue('instapay_address', isset($data['instapay_address']) ? trim($data['instapay_address']) : null);
        Setting::setValue('instapay_account_name', isset($data['instapay_account_name']) ? trim($data['instapay_account_name']) : null);

        return redirect()->route('admin.settings.payment')->with('success', __('custom.Payment settings saved'));
    }
}
