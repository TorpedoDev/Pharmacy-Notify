<?php

namespace App\Services\WhatsApp;

use App\Models\Prescription;

/**
 * Builds the dosage message the patient receives on WhatsApp.
 * Texts live in lang/{ar,en}/whatsapp.php; the language is config('whatsapp.message_locale').
 */
class PrescriptionMessage
{
    public static function build(Prescription $prescription): string
    {
        $locale = config('whatsapp.message_locale', 'ar');
        $t = fn (string $key, array $replace = []) => __("whatsapp.$key", $replace, $locale);

        $prescription->loadMissing(['patient', 'tenant', 'items.medication']);

        $lines = [
            $t('greeting', ['name' => $prescription->patient->name]),
            $t('from', ['pharmacy' => $prescription->tenant->name]),
            '',
            $t('intro'),
            '',
        ];

        foreach ($prescription->items as $i => $item) {
            $lines[] = ($i + 1) . ') ' . trim($item->medication->name);
            $lines[] = '   ' . $t('dosage', ['value' => trim($item->dosage)]);
            $lines[] = '   ' . $t('frequency', ['value' => trim($item->frequency)]);

            if ($item->duration_value) {
                $unit = $item->duration_unit ? $t('unit_' . $item->duration_unit) : '';
                $lines[] = '   ' . $t('duration', ['value' => trim($item->duration_value . ' ' . $unit)]);
            }

            $lines[] = '';
        }

        $lines[] = $t('closing');

        return implode("\n", $lines);
    }
}
