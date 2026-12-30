<?php

namespace App\Services;

use App\Models\Medication;
use App\Support\SpreadsheetReader;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * The admin adds many shared medications at once from an Excel (.xlsx) or CSV file.
 * One column is needed: the medication name (found by its header). Names already in the shared list are skipped.
 */
class MedicationImporter
{
    public const MAX_ROWS = 20000;

    private const NAME_HEADERS = [
        'اسم الدواء', 'الدواء', 'اسم الصنف', 'الصنف', 'اسم', 'name', 'medication', 'medication name', 'drug', 'drug name',
    ];

    /** @return array{rows:int, added:int, existing:int, skipped:int, errors:array<int,string>} */
    public function import(string $path, string $extension): array
    {
        $rows = SpreadsheetReader::rows($path, $extension);
        [$headerIndex, $column] = $this->findHeader($rows);

        $names = [];
        foreach (array_slice($rows, $headerIndex + 1, null, true) as $i => $row) {
            $text = trim((string) ($row[$column] ?? ''));
            if ($text !== '') {
                $names[$i + 1] = $text;
            }
        }

        if (! $names) {
            throw new InvalidArgumentException(__('custom.The file has no medications under the headers'));
        }

        if (count($names) > self::MAX_ROWS) {
            throw new InvalidArgumentException(__('custom.The file has more than :max rows, split it into smaller files', ['max' => self::MAX_ROWS]));
        }

        $result = ['rows' => count($names), 'added' => 0, 'existing' => 0, 'skipped' => 0, 'errors' => []];

        $known = Medication::shared()->pluck('name')->mapWithKeys(fn ($n) => [Medication::nameKey($n) => true])->all();
        $toInsert = [];
        $now = now();

        foreach ($names as $line => $text) {
            $name = Medication::normalizeName($text);

            if (mb_strlen($name) > 255) {
                $result['skipped']++;
                if (count($result['errors']) < 20) {
                    $result['errors'][] = __('custom.Row :n: :problem', ['n' => $line, 'problem' => __('custom.the name is longer than 255 characters')]);
                }
                continue;
            }

            $key = Medication::nameKey($name);

            if (isset($known[$key])) {
                $result['existing']++;
                continue;
            }

            $known[$key] = true;
            $toInsert[] = ['name' => $name, 'tenant_id' => null, 'created_by' => null, 'created_at' => $now, 'updated_at' => $now];
            $result['added']++;
        }

        DB::transaction(function () use ($toInsert) {
            foreach (array_chunk($toInsert, 500) as $chunk) {
                Medication::insert($chunk);
            }
        });

        return $result;
    }

    /** @return array{0:int,1:int} */
    private function findHeader(array $rows): array
    {
        foreach (array_slice($rows, 0, 30, true) as $i => $row) {
            foreach ($row as $col => $text) {
                if (in_array(mb_strtolower(trim((string) $text)), self::NAME_HEADERS, true)) {
                    return [$i, $col];
                }
            }
        }

        throw new InvalidArgumentException(__('custom.Could not find the medication name column in the first rows of the file'));
    }
}
