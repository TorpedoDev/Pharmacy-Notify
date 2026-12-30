<?php

namespace App\Support;

class PhoneNumber
{
    /**
     * International format without "+": 01064206769 => 201064206769.
     * Returns null when what is left is not a plausible number.
     */
    public static function international(?string $phone, ?string $defaultCountryCode = null): ?string
    {
        $defaultCountryCode ??= config('whatsapp.country_code', '20');

        $digits = preg_replace('/\D/', '', (string) $phone);

        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '00')) {
            $digits = substr($digits, 2);
        } elseif (str_starts_with($digits, '0')) {
            $digits = $defaultCountryCode . substr($digits, 1);
        }

        return preg_match('/^\d{8,15}$/', $digits) ? $digits : null;
    }
}
