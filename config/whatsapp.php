<?php

return [

    /*
    |--------------------------------------------------------------------------
    | WhatsApp gateway
    |--------------------------------------------------------------------------
    |
    | Laravel does not talk to WhatsApp itself. It calls the small Node service
    | in /whatsapp-service (Baileys), which keeps one WhatsApp session per
    | pharmacy. Set enabled=false to stop sending without touching the code.
    |
    */

    'enabled' => (bool) env('WHATSAPP_ENABLED', true),

    'url' => rtrim(env('WHATSAPP_SERVICE_URL', 'http://127.0.0.1:3001'), '/'),

    // Same value as API_KEY in whatsapp-service/.env
    'key' => env('WHATSAPP_SERVICE_KEY'),

    // Seconds. A send can wait behind other messages of the same pharmacy (the service paces them).
    'timeout' => (int) env('WHATSAPP_TIMEOUT', 60),

    // Used to turn local numbers (01064206769) into international ones (201064206769)
    'country_code' => env('WHATSAPP_COUNTRY_CODE', '20'),

    // Language of the message the patient receives: ar | en
    // Chronic medication reminder: how many days before the quantity runs out
    'refill_reminder_days_before' => (int) env('WHATSAPP_REFILL_DAYS_BEFORE', 2),

    // A missed reminder is still sent up to this many days after the refill date (scheduler was down, pharmacy was unlinked...).
    'refill_grace_days' => (int) env('WHATSAPP_REFILL_GRACE_DAYS', 2),

    'message_locale' => env('WHATSAPP_MESSAGE_LOCALE', 'ar'),
];
