<?php

namespace App\Services;

use App\Models\ErpCustomerAlias;
use App\Models\ErpImportBatch;
use App\Models\ErpItem;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use SimpleXMLElement;
use ZipArchive;

class ExcelImportService
{
    /**
     * @return array<int, array<int, string>>
     */
    public static function parseRows(UploadedFile $file): array
    {
        $ext = strtolower($file->getClientOriginalExtension());
        if ($ext === 'xlsx') {
            return self::parseXlsx($file->getRealPath());
        }

        $rows = [];
        if (($handle = fopen($file->getRealPath(), 'r')) !== false) {
            while (($data = fgetcsv($handle)) !== false) {
                if ($rows === [] && isset($data[0])) {
                    $data[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $data[0]) ?? (string) $data[0];
                }
                $rows[] = array_map(fn ($v) => trim((string) $v), $data);
            }
            fclose($handle);
        }

        return $rows;
    }

    /**
     * @return array<int, array<int, string>>
     */
    private static function parseXlsx(string $path): array
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            return [];
        }

        $shared = [];
        $ssXml = $zip->getFromName('xl/sharedStrings.xml');
        if ($ssXml !== false) {
            $sx = @simplexml_load_string($ssXml);
            if ($sx instanceof SimpleXMLElement) {
                foreach ($sx->si as $si) {
                    if (isset($si->t)) {
                        $shared[] = (string) $si->t;
                    } else {
                        $txt = '';
                        foreach ($si->r as $r) {
                            $txt .= (string) $r->t;
                        }
                        $shared[] = $txt;
                    }
                }
            }
        }

        $sheetXml = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        if ($sheetXml === false) {
            return [];
        }

        $sx = @simplexml_load_string($sheetXml);
        if (! $sx instanceof SimpleXMLElement || ! isset($sx->sheetData->row)) {
            return [];
        }

        $rows = [];
        foreach ($sx->sheetData->row as $row) {
            $line = [];
            foreach ($row->c as $c) {
                $ref = (string) $c['r'];
                $colLetters = preg_replace('/\d+/', '', $ref) ?: 'A';
                $colIndex = self::colToIndex($colLetters);
                $type = (string) $c['t'];
                $val = '';
                if (isset($c->v)) {
                    $raw = (string) $c->v;
                    $val = ($type === 's' && isset($shared[(int) $raw])) ? $shared[(int) $raw] : $raw;
                } elseif (isset($c->is->t)) {
                    $val = (string) $c->is->t;
                }
                $line[$colIndex] = trim($val);
            }
            if ($line !== []) {
                $maxCol = max(array_keys($line));
                $normalized = [];
                for ($i = 0; $i <= $maxCol; $i++) {
                    $normalized[] = $line[$i] ?? '';
                }
                $rows[] = $normalized;
            }
        }

        return $rows;
    }

    private static function colToIndex(string $letters): int
    {
        $idx = 0;
        foreach (str_split(strtoupper($letters)) as $char) {
            $idx = $idx * 26 + (ord($char) - 64);
        }

        return max(0, $idx - 1);
    }

    public static function importItems(UploadedFile $file, int $userId): ErpImportBatch
    {
        $rows = self::parseRows($file);
        $header = array_shift($rows) ?? [];
        $map = array_flip(array_map(fn ($h) => strtolower(str_replace([' ', '-'], '_', $h)), $header));

        $imported = $skipped = $failed = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $map, &$imported, &$skipped, &$failed, &$errors): void {
            foreach ($rows as $idx => $row) {
                $rowNum = $idx + 2;
                $code = trim((string) ($row[$map['item_code'] ?? 0] ?? ''));
                $name = trim((string) ($row[$map['name'] ?? 1] ?? ''));
                if ($code === '' && $name === '') {
                    continue;
                }
                if ($code === '' || $name === '') {
                    $failed++;
                    $errors[] = "Row {$rowNum}: item_code and name are required.";

                    continue;
                }
                if (ErpItem::query()->where('item_code', $code)->exists()) {
                    $skipped++;

                    continue;
                }

                ErpItem::query()->create([
                    'item_code' => $code,
                    'name' => $name,
                    'frame_size' => $row[$map['frame_size'] ?? 2] ?? null,
                    'material_grade' => $row[$map['material_grade'] ?? 3] ?? null,
                    'casting_weight_kg' => (float) ($row[$map['casting_weight_kg'] ?? 4] ?? 0),
                    'hsn_code' => $row[$map['hsn_code'] ?? 5] ?? null,
                ]);
                $imported++;
            }
        });

        return ErpImportBatch::query()->create([
            'module' => 'Items',
            'file_name' => $file->getClientOriginalName(),
            'total_rows' => count($rows),
            'imported_rows' => $imported,
            'skipped_rows' => $skipped,
            'failed_rows' => $failed,
            'errors_json' => $errors,
            'imported_by' => $userId,
        ]);
    }

    public static function importAliases(UploadedFile $file, int $userId): ErpImportBatch
    {
        $rows = self::parseRows($file);
        $header = array_shift($rows) ?? [];
        $map = array_flip(array_map(fn ($h) => strtolower(str_replace([' ', '-'], '_', $h)), $header));

        $imported = $skipped = $failed = 0;
        $errors = [];

        DB::transaction(function () use ($rows, $map, &$imported, &$skipped, &$failed, &$errors): void {
            foreach ($rows as $idx => $row) {
                $rowNum = $idx + 2;
                $customer = trim((string) ($row[$map['customer_name'] ?? 0] ?? ''));
                $partCode = trim((string) ($row[$map['customer_part_code'] ?? 1] ?? ''));
                $itemCode = trim((string) ($row[$map['item_code'] ?? 2] ?? ''));

                if ($customer === '' || $partCode === '' || $itemCode === '') {
                    $failed++;
                    $errors[] = "Row {$rowNum}: customer_name, customer_part_code, and item_code are required.";

                    continue;
                }
                $item = ErpItem::query()->where('item_code', $itemCode)->first();
                if (! $item) {
                    $failed++;
                    $errors[] = "Row {$rowNum}: item_code '{$itemCode}' not found.";

                    continue;
                }
                if (ErpCustomerAlias::query()->where('customer_name', $customer)->where('customer_part_code', $partCode)->exists()) {
                    $skipped++;

                    continue;
                }

                ErpCustomerAlias::query()->create([
                    'item_id' => $item->id,
                    'customer_name' => $customer,
                    'customer_part_code' => $partCode,
                ]);
                $imported++;
            }
        });

        return ErpImportBatch::query()->create([
            'module' => 'CustomerAliases',
            'file_name' => $file->getClientOriginalName(),
            'total_rows' => count($rows),
            'imported_rows' => $imported,
            'skipped_rows' => $skipped,
            'failed_rows' => $failed,
            'errors_json' => $errors,
            'imported_by' => $userId,
        ]);
    }
}
