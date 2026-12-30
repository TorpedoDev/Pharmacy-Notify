<?php

namespace App\Services;

use App\Models\ExpiringListing;
use App\Support\SheetValue;
use App\Support\SpreadsheetReader;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

/**
 * Adds many near-expiry listings at once from an Excel (.xlsx) or CSV file.
 *
 * Columns (found by their header text, any order):
 *   اسم الدواء | تاريخ الانتهاء | السعر | الكمية المتاحة
 *
 * A row for a medication that the pharmacy already offers with the SAME expiry date updates that listing
 * (price and quantity from the file) instead of creating a duplicate.
 */
class ListingImporter
{
    public const MAX_ROWS = 1000;

    private const HEADERS = [
        'name' => ['اسم الدواء', 'الدواء', 'medication', 'medication name', 'drug', 'name'],
        'expiry' => ['تاريخ الانتهاء', 'تاريخ انتهاء الصلاحية', 'تاريخ الصلاحية', 'expiry', 'expiry date', 'expiry_date'],
        'price' => ['السعر', 'سعر البيع', 'price', 'sale price', 'sale_price'],
        'quantity' => ['الكمية', 'الكمية المتاحة', 'quantity', 'available quantity'],
    ];

    /** @return array{rows:int, added:int, updated:int, unchanged:int, skipped:int, errors:array<int,string>} */
    public function import(string $path, string $extension, int $tenantId, int $userId): array
    {
        $rows = SpreadsheetReader::rows($path, $extension);
        [$headerIndex, $columns] = $this->findHeader($rows);

        $dataRows = array_filter(
            array_slice($rows, $headerIndex + 1),
            fn ($row) => implode('', array_map(fn ($c) => trim((string) $c), $row)) !== ''
        );

        if (count($dataRows) === 0) {
            throw new InvalidArgumentException(__('custom.The file has no medications under the headers'));
        }

        if (count($dataRows) > self::MAX_ROWS) {
            throw new InvalidArgumentException(__('custom.The file has more than :max rows, split it into smaller files', ['max' => self::MAX_ROWS]));
        }

        $result = ['rows' => 0, 'added' => 0, 'updated' => 0, 'unchanged' => 0, 'skipped' => 0, 'errors' => []];
        $today = now()->startOfDay();

        DB::transaction(function () use ($rows, $headerIndex, $columns, $tenantId, $userId, $today, &$result) {
        foreach (array_slice($rows, $headerIndex + 1, null, true) as $i => $row) {
            $cell = fn (string $field) => trim((string) ($row[$columns[$field]] ?? ''));

            if (implode('', array_map(fn ($c) => trim((string) $c), $row)) === '') {
                continue; // empty line
            }

            $result['rows']++;

            $line = $i + 1;
            $name = mb_substr(preg_replace('/\s+/u', ' ', $cell('name')), 0, 255);
            $price = SheetValue::number($cell('price'));
            $qty = SheetValue::number($cell('quantity'));
            $expiry = SheetValue::date($cell('expiry'));

            $problem = match (true) {
                $name === '' => 'Medication name is missing',
                $price === null || $price <= 0 || $price > 99999999 => 'The price is not valid',
                $qty === null || $qty < 1 || $qty != floor($qty) || $qty > 1000000 => 'The quantity is not valid',
                $expiry === null => 'The expiry date is not valid',
                $expiry->lt($today) => 'The expiry date is in the past',
                default => null,
            };

            if ($problem) {
                $result['skipped']++;
                if (count($result['errors']) < 20) {
                    $result['errors'][] = __('custom.Row :n: :problem', ['n' => $line, 'problem' => __("custom.$problem")]);
                }
                continue;
            }

            $result[$this->save($tenantId, $userId, $name, $expiry->toDateString(), round($price, 2), (int) $qty)]++;
        }
        });

        return $result;
    }

    /** @return 'added'|'updated'|'unchanged' */
    private function save(int $tenantId, int $userId, string $name, string $expiry, float $price, int $qty): string
    {
        $existing = ExpiringListing::where('tenant_id', $tenantId)
            ->whereIn('status', ['active', 'sold_out'])
            ->whereDate('expiry_date', $expiry)
            ->whereRaw('lower(medication_name) = ?', [mb_strtolower($name)])
            ->first();

        if (! $existing) {
            ExpiringListing::create([
                'tenant_id' => $tenantId,
                'medication_name' => $name,
                'sale_price' => $price,
                'quantity' => $qty,
                'expiry_date' => $expiry,
                'status' => 'active',
                'created_by' => $userId,
            ]);

            return 'added';
        }

        if (abs((float) $existing->sale_price - $price) < 0.005 && $existing->quantity === $qty && $existing->status === 'active') {
            return 'unchanged';
        }

        $existing->update(['sale_price' => $price, 'quantity' => $qty, 'status' => 'active']);

        return 'updated';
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

            if (count($map) === count(self::HEADERS)) {
                return [$i, $map];
            }
        }

        throw new InvalidArgumentException(__('custom.Could not find the columns (medication name, expiry date, price, quantity) in the first rows of the file'));
    }
}
