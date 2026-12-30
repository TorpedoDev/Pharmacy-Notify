<?php

namespace App\Support;

use RuntimeException;
use XMLReader;
use ZipArchive;

/**
 * Minimal reader for .xlsx and .csv files (no composer package needed).
 * Returns the rows of the FIRST sheet as arrays of strings, column A first, empty cells as ''.
 * Numbers come back as the raw text stored in the file (dates are Excel serial numbers).
 */
class SpreadsheetReader
{
    /** @return array<int, array<int, string>> */
    public static function rows(string $path, string $extension): array
    {
        return strtolower($extension) === 'xlsx' ? self::xlsx($path) : self::csv($path);
    }

    private static function csv(string $path): array
    {
        $content = file_get_contents($path);
        if ($content === false) {
            throw new RuntimeException('Cannot open the file');
        }

        // UTF-8 BOM must go before parsing, otherwise a quoted first title is not recognised
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);

        // Excel in some regions saves CSV with ";" (or tabs) instead of ","
        $firstLine = strtok($content, "\n") ?: '';
        $delimiter = collect([',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")])
            ->sortDesc()->keys()->first();

        $handle = fopen('php://temp', 'r+');
        fwrite($handle, $content);
        rewind($handle);

        $rows = [];
        while (($row = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
            $rows[] = array_map(fn ($v) => (string) $v, $row);
        }
        fclose($handle);

        return $rows;
    }

    private static function xlsx(string $path): array
    {
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) {
            throw new RuntimeException('The file is not a valid .xlsx');
        }

        try {
            $shared = self::sharedStrings($zip);
            $sheetPath = self::firstSheetPath($zip);
            $xml = $zip->getFromName($sheetPath);

            if ($xml === false) {
                throw new RuntimeException('The first sheet was not found');
            }

            return self::sheetRows($xml, $shared);
        } finally {
            $zip->close();
        }
    }

    private static function firstSheetPath(ZipArchive $zip): string
    {
        $workbook = $zip->getFromName('xl/workbook.xml');
        $rels = $zip->getFromName('xl/_rels/workbook.xml.rels');

        if ($workbook !== false && $rels !== false) {
            $wb = simplexml_load_string($workbook);
            $relsXml = simplexml_load_string($rels);
            $first = $wb->sheets->sheet[0] ?? null;

            if ($first !== null) {
                $rid = (string) $first->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships')->id;
                foreach ($relsXml->Relationship as $rel) {
                    if ((string) $rel['Id'] === $rid) {
                        $target = ltrim((string) $rel['Target'], '/');

                        return str_starts_with($target, 'xl/') ? $target : 'xl/' . $target;
                    }
                }
            }
        }

        return 'xl/worksheets/sheet1.xml';
    }

    /** Text of every shared string; rich text (several coloured runs in one cell) is joined. */
    private static function sharedStrings(ZipArchive $zip): array
    {
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if ($xml === false) {
            return [];
        }

        $reader = new XMLReader();
        $reader->XML($xml);
        $strings = [];

        while ($reader->read()) {
            if ($reader->nodeType === XMLReader::ELEMENT && $reader->name === 'si') {
                $si = simplexml_load_string($reader->readOuterXml());
                $text = '';
                if (isset($si->t)) {
                    $text = (string) $si->t;
                }
                foreach ($si->r ?? [] as $run) {
                    $text .= (string) $run->t;
                }
                $strings[] = $text;
            }
        }
        $reader->close();

        return $strings;
    }

    private static function sheetRows(string $xml, array $shared): array
    {
        $reader = new XMLReader();
        $reader->XML($xml);
        $rows = [];

        while ($reader->read()) {
            if ($reader->nodeType !== XMLReader::ELEMENT || $reader->name !== 'row') {
                continue;
            }

            $rowNumber = (int) $reader->getAttribute('r');
            $row = simplexml_load_string($reader->readOuterXml());
            $cells = [];
            $next = 0;

            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $col = $ref !== '' ? self::columnIndex($ref) : $next;
                $next = $col + 1;
                $type = (string) $c['t'];

                if ($type === 's') {
                    $value = $shared[(int) $c->v] ?? '';
                } elseif ($type === 'inlineStr') {
                    $value = (string) ($c->is->t ?? '');
                    foreach ($c->is->r ?? [] as $run) {
                        $value .= (string) $run->t;
                    }
                } else {
                    $value = (string) $c->v;
                }

                $cells[$col] = $value;
            }

            $line = $cells ? array_fill(0, max(array_keys($cells)) + 1, '') : [];
            foreach ($cells as $i => $v) {
                $line[$i] = $v;
            }

            $rows[$rowNumber ?: count($rows) + 1] = $line;
        }
        $reader->close();

        ksort($rows);

        return array_values($rows);
    }

    private static function columnIndex(string $ref): int
    {
        preg_match('/^[A-Z]+/i', $ref, $m);
        $index = 0;
        foreach (str_split(strtoupper($m[0] ?? 'A')) as $ch) {
            $index = $index * 26 + (ord($ch) - 64);
        }

        return $index - 1;
    }
}
