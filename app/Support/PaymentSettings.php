<?php

namespace App\Support;

use App\Models\Setting;

/**
 * InstaPay details shown to pharmacies when they pay. Set by the admin (Settings > Payment);
 * the INSTAPAY_* values in .env are only the fallback.
 */
class PaymentSettings
{
    /** @return array{address:?string,account_name:?string} */
    public static function instapay(): array
    {
        return [
            'address' => Setting::getValue('instapay_address', config('billing.instapay.address')),
            'account_name' => Setting::getValue('instapay_account_name', config('billing.instapay.account_name')),
        ];
    }
}
