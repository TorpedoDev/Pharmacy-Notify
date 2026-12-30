<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Free trial
    |--------------------------------------------------------------------------
    |
    | Number of free days every new pharmacy gets when it registers from the
    | landing page. The trial uses the plan the pharmacy chose.
    |
    */

    'trial_days' => (int) env('BILLING_TRIAL_DAYS', 14),

    /*
    |--------------------------------------------------------------------------
    | WhatsApp messages
    |--------------------------------------------------------------------------
    |
    | trial_messages: messages a pharmacy can send during its free trial (the plan's
    | monthly quota applies once it subscribes). low_balance_percent: the dashboard
    | warns when this share of the quota is used.
    |
    */

    'trial_messages' => (int) env('BILLING_TRIAL_MESSAGES', 50),

    'low_balance_percent' => (int) env('BILLING_LOW_BALANCE_PERCENT', 80),

    /*
    |--------------------------------------------------------------------------
    | Expiry warning
    |--------------------------------------------------------------------------
    |
    | The dashboard shows a "your subscription ends soon" banner when this many
    | days (or fewer) are left.
    |
    */

    'warning_days' => (int) env('BILLING_WARNING_DAYS', 5),

    /*
    |--------------------------------------------------------------------------
    | InstaPay (manual transfer)
    |--------------------------------------------------------------------------
    |
    | The pharmacy transfers the plan price to this InstaPay address, then
    | uploads the receipt. An admin reviews it and approves the payment.
    |
    */

    'instapay' => [
        'address' => env('INSTAPAY_ADDRESS'),
        'account_name' => env('INSTAPAY_ACCOUNT_NAME'),
    ],

];
