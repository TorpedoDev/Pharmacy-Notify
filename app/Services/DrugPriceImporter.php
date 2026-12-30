<?php

namespace App\Services;

use App\Models\DrugPrice;
use App\Models\DrugPriceUpdate;
use App\Support\SpreadsheetReader;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Daily price update: reads the admin's file and updates the shared price list.
 *
 * Expected columns (found by their header text, in any order):
 *   الدواء (drug)  |  السعر الجديد (new price)  |  السعر القديم (old price)  |  تاريخ الزيادة (change date)
 * The drug cell holds the English name on its first line (an optional "(123)" after it is ignored)
 * and the Arabic name / pack on the next lines.
 */
class DrugPriceImporter
{
    private const HEADERS = [
        'name' => ['الدواء', 'اسم الدواء', 'drug', 'name', 'medicine'],
        'new' => ['السعر الجديد', 'new price', 'new_price', 'price'],
        'old' => ['السعر القديم', 'old price', 'old_price'],
        'date' => ['تاريخ الزيادة', 'تاريخ التغيير', 'date', 'change date'],
    ];

    /** @return array{update:DrugPriceUpdate, errors:array<int,string>} */
    public function import(string $path, string $extension, string $fileName, ?int $adminId): array
    {
        $rows = SpreadsheetReader::rows($path, $extension);
        [$headerIndex, $columns] = $this->findHeader($rows);

        $errors = [];
        $counts = ['rows_total' => 0, 'added' => 0, 'changed' => 0, 'unchanged' => 0, 'skipped' => 0];

        return DB::transaction(function () use ($rows, $headerIndex, $columns, $fileName, $adminId, &$errors, &$counts) {
            $update = DrugPriceUpdate::create(['admin_id' => $adminId, 'file_name' => $fileName]);

            foreach (array_slice($rows, $headerIndex + 1, null, true) as $i => $row) {
                $rawName = trim((string) ($row[$columns['name']] ?? ''));
                $rawNew = trim((string) ($row[$columns['new']] ?? ''));

                if ($rawName === '' && $rawNew === '') {
                    continue; // empty line
                }

                $counts['rows_total']++;
                $line = $i + 1;

                [$name, $nameAr] = $this->splitName($rawName);
                $new = $this->price($rawNew);

                if ($name === '' || $new === null) {
                    $counts['skipped']++;
                    if (count($errors) < 10) {
                        $errors[] = __('custom.Row :n skipped: missing drug name or a valid new price', ['n' => $line]);
                    }
                    continue;
                }

                $old = isset($columns['old']) ? $this->price(trim((string) ($row[$columns['old']] ?? ''))) : null;
                $date = isset($columns['date']) ? $this->date(trim((string) ($row[$columns['date']] ?? ''))) : null;

                $result = $this->apply($name, $nameAr, $new, $old, $date, $update->id);
                $counts[$result]++;
            }

            $update->update($counts);

            return ['update' => $update, 'errors' => $errors];
        });
    }

    /** @return 'added'|'changed'|'unchanged' */
    private function apply(string $name, ?string $nameAr, float $new, ?float $old, ?Carbon $date, int $updateId): string
    {
        $key = DrugPrice::keyFor($name);
        $drug = DrugPrice::where('name_key', $key)->first();
        $changeDate = ($date ?? now())->toDateString();

        if (! $drug) {
            $differs = $old !== null && abs($old - $new) > 0.0001;

            DrugPrice::create([
                'name_key' => $key,
                'name' => $name,
                'name_ar' => $nameAr,
                'current_price' => $new,
                'previous_price' => $differs ? $old : null,
                'price_changed_at' => $differs ? $changeDate : null,
                'last_update_id' => $updateId,
            ]);

            return 'added';
        }

        if (abs((float) $drug->current_price - $new) > 0.0001) {
            $drug->update([
                'name' => $name,
                'name_ar' => $nameAr ?? $drug->name_ar,
                'previous_price' => $drug->current_price,
                'current_price' => $new,
                'price_changed_at' => $changeDate,
                'last_update_id' => $updateId,
            ]);

            return 'changed';
        }

        $drug->update(['name_ar' => $nameAr ?? $drug->name_ar, 'last_update_id' => $updateId]);

        return 'unchanged';
    }

    /** @return array{0:int,1:array<string,int>} */
    private function findHeader(array $rows): array
    {
        foreach (array_slice($rows, 0, 30, true) as $i => $row) {
            $map = [];
            foreach ($row as $col => $text) {
                $text = mb_strtolower(trim((string) $text));
                foreach (self::HEADERS as $field => $labels) {
                    if (! isset($map[$field]) && in_array($text, $labels, true)) {
                        $map[$field] = $col;
                    }
                }
            }

            if (isset($map['name'], $map['new'])) {
                return [$i, $map];
            }
        }

        throw new InvalidArgumentException(__('custom.Could not find the columns "الدواء" and "السعر الجديد" in the first rows of the file'));
    }

    /** @return array{0:string,1:?string} English name (without a trailing "(123)") and the Arabic/pack text */
    private function splitName(string $raw): array
    {
        $lines = array_values(array_filter(array_map('trim', preg_split('/\R/u', $raw))));

        if (! $lines) {
            return ['', null];
        }

        $name = trim(preg_replace('/\(\s*\d+\s*\)\s*$/u', '', $lines[0]));
        $rest = trim(implode(' - ', array_slice($lines, 1)));

        return [mb_substr($name, 0, 255), $rest !== '' ? $rest : null];
    }

    private function price(string $text): ?float
    {
        $text = strtr($text, ['٠' => '0', '١' => '1', '٢' => '2', '٣' => '3', '٤' => '4', '٥' => '5', '٦' => '6', '٧' => '7', '٨' => '8', '٩' => '9', '٫' => '.', '٬' => '', ',' => '']);
        $text = trim($text);

        return is_numeric($text) && (float) $text >= 0 ? (float) $text : null;
    }

    private function date(string $text): ?Carbon
    {
        return \App\Support\SheetValue::date($text);
    }
}
