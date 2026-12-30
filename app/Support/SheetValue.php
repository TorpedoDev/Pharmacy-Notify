<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Reads values typed in a spreadsheet cell (Arabic digits, "1,250.50", Excel dates...).
 */
class SheetValue
{
    public static function number(string $text): ?float
    {
        $text = strtr(trim($text), ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => '', ',' => '']);

        return is_numeric($text) ? (float) $text : null;
    }

    /**
     * Accepts: Excel day number, 31-12-2026, 31/12/2026, 2026-12-31, 31.12.2026 and month/year (03/2027 = last day of that month).
     */
    public static function date(string $text): ?Carbon
    {
        $text = trim(strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9']));

        if ($text === '') {
            return null;
        }

        // Excel stores dates as a day number
        if (is_numeric($text) && (float) $text > 20000) {
            return Carbon::create(1899, 12, 30)->addDays((int) $text)->startOfDay();
        }

        foreach (['d-m-Y', 'd/m/Y', 'Y-m-d', 'Y/m/d', 'd.m.Y'] as $format) {
            $date = self::parse($format, $text);
            if ($date && $date->format($format) === $text) {
                return $date;
            }
        }

        foreach (['m/Y', 'm-Y'] as $format) {
            $date = self::parse($format, $text);
            if ($date && ltrim($date->format($format), '0') === ltrim($text, '0')) {
                return $date->endOfMonth()->startOfDay();
            }
        }

        return null;
    }

    /** Carbon 3 throws when the text does not match the format; here that just means "not this format". */
    private static function parse(string $format, string $text): ?Carbon
    {
        try {
            return Carbon::createFromFormat('!' . $format, $text) ?: null;
        } catch (\Throwable) {
            return null;
        }
    }
}
