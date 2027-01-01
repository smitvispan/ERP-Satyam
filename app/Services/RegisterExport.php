<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use ZipArchive;

class RegisterExport
{
    public const SELLER_ADDRESS = 'PLOT NO.158,159,160,162,163, SIDC ROAD, Nr.JAYASHREE SCHOOL, VERAVAL(SHAPAR)-360024 Gujarat - 24';

    public const SELLER_CONTACT = 'Phone: 9824498204   Email: account@satyammetals.co.in';

    public const SELLER_GSTIN = '24AAPFS0784G1ZY';

    public const SELLER_PAN = 'AAPFS0784G';

    public static function displayQuantity(object $row): string
    {
        return in_array($row->area, ['Customers', 'Suppliers', 'Maintenance', 'Complaints'], true) ? '' : (string) $row->qty;
    }

    public static function smrCode(string $area): string
    {
        return match ($area) {
            'Customers' => 'SMR MKT 01-05',
            'Orders' => 'SMR MKT 01',
            'Suppliers' => 'SMR PST 01',
            'Purchases' => 'SMR PST 03',
            'Receipts' => 'SMR PST 06',
            'Stock In', 'Stock Out' => 'SMR PST 08',
            'Foundry' => 'SMR PROD 06-07',
            'Machining' => 'SMR PROD 10',
            'Quality' => 'SMR QC 01-13',
            'Dispatch' => 'SMR PROD 02',
            'Returns' => 'SMR QC 09',
            'Complaints' => 'SMR QC 08 (CAPA)',
            'Maintenance' => 'SMR MNT 01-03',
            'Leave' => 'SMR HR 05',
            'Invoices' => 'SMR FIN 01',
            'Accounts' => 'SMR FIN 02',
            'Products' => 'SMD QC 01-06',
            default => 'SMR QMS 01',
        };
    }

    public static function filteredQuery(User $user, string $area, ?string $status, ?string $module, ?string $search): Builder
    {
        $allowed = array_values(array_filter(array_keys(config('registers')), fn (string $name): bool => $user->permits($name)));
        $query = PlantScope::entries(true)
            ->join('users as u', 'u.id', '=', 'e.owner')
            ->whereNull('e.deleted_at')
            ->select('e.*', 'u.name');

        if (! in_array($user->role, ['Admin', 'HR'], true)) {
            $query->where(fn ($b) => $b->where('e.area', '!=', 'Leave')->orWhere('e.owner', $user->id));
        }

        $query->whereIn('e.area', $allowed);

        if ($area !== 'Overview') {
            $query->where('e.area', $area);
        } elseif ($module && in_array($module, $allowed, true)) {
            $query->where('e.area', $module);
        }

        if ($status && in_array($status, ['Open', 'Closed', 'Pending', 'Approved', 'Rejected'], true)) {
            $query->where('e.status', $status);
        }

        if ($search !== null && $search !== '') {
            $query->where(fn ($b) => $b
                ->where('e.ref', 'like', "%$search%")
                ->orWhere('e.title', 'like', "%$search%")
                ->orWhere('u.name', 'like', "%$search%")
                ->when($area !== 'Overview', fn ($q) => $q->orWhere('e.details', 'like', "%$search%")));
        }

        return $query->orderByDesc('e.id');
    }

    /**
     * @param  iterable<int, object>  $rows
     */
    public static function toCsv(iterable $rows, string $area): string
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, "\xEF\xBB\xBF");

        $items = collect($rows);
        $extraKeys = [];
        foreach ($items as $row) {
            $details = json_decode($row->details ?? '{}', true) ?: [];
            foreach (array_keys($details) as $key) {
                if (! in_array($key, $extraKeys, true)) {
                    $extraKeys[] = $key;
                }
            }
        }

        $headers = ['Reference', 'Module', 'Form Code', 'Title / Item', 'Date'];
        if ($area === 'Leave' || $area === 'Overview') {
            $headers[] = 'Through';
        }
        $headers = array_merge($headers, ['Quantity / Days / Amount', 'Status', 'Created By', 'Created At']);
        foreach ($extraKeys as $key) {
            $headers[] = ucwords(str_replace('_', ' ', $key));
        }
        $headers[] = 'Notes';
        fputcsv($stream, $headers, ',', '"', '');

        foreach ($items as $row) {
            $details = json_decode($row->details ?? '{}', true) ?: [];
            $ref = (string) $row->ref;
            if (ctype_digit($ref) && strlen($ref) > 1 && str_starts_with($ref, '0')) {
                $ref = '="'.$ref.'"';
            }
            $line = [
                $ref,
                $row->area,
                self::smrCode($row->area),
                $row->title,
                $row->day,
            ];
            if ($area === 'Leave' || $area === 'Overview') {
                $line[] = $row->until ?? '';
            }
            $line = array_merge($line, [
                self::displayQuantity($row),
                $row->status,
                $row->name,
                $row->created_at,
            ]);
            foreach ($extraKeys as $key) {
                $val = $details[$key] ?? '';
                if (is_array($val)) {
                    $val = json_encode($val);
                }
                $line[] = (string) $val;
            }
            $line[] = (string) ($row->notes ?? '');
            fputcsv($stream, array_map(static fn (mixed $value): string => preg_match('/^[\s\x00]*[=+@-]/u', (string) $value) ? "'".$value : (string) $value, $line), ',', '"', '');
        }

        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return $csv;
    }

    /**
     * @param  iterable<int, object>  $rows
     */
    public static function toExcel(iterable $rows, string $area): string
    {
        $items = collect($rows);
        $extraKeys = [];
        foreach ($items as $row) {
            $details = json_decode($row->details ?? '{}', true) ?: [];
            foreach (array_keys($details) as $key) {
                if (! in_array($key, $extraKeys, true)) {
                    $extraKeys[] = $key;
                }
            }
        }

        $escape = fn (string $v): string => htmlspecialchars(preg_match('/^[\s\x00]*[=+@-]/u', $v) ? "'".$v : $v, ENT_QUOTES, 'UTF-8');
        $docNo = self::smrCode($area);
        $html = "\xEF\xBB\xBF".'<html><head><meta charset="utf-8"></head><body>';
        $html .= '<table border="1" cellspacing="0" cellpadding="4">';
        $html .= '<tr><th colspan="4">SATYAM METALS</th><th colspan="4">'.$escape(strtoupper($area).' REGISTER').'</th><th>'.$escape($docNo).'</th></tr>';
        $html .= '<tr style="background:#e9eef4;font-weight:bold"><th>Reference</th><th>Module</th><th>Form Code</th><th>Title / Item</th><th>Date</th>';
        if ($area === 'Leave' || $area === 'Overview') {
            $html .= '<th>Through</th>';
        }
        $html .= '<th>Quantity / Days / Amount</th><th>Status</th><th>Created By</th><th>Created At</th>';
        foreach ($extraKeys as $key) {
            $html .= '<th>'.$escape(ucwords(str_replace('_', ' ', $key))).'</th>';
        }
        $html .= '<th>Notes</th></tr>';

        foreach ($items as $row) {
            $details = json_decode($row->details ?? '{}', true) ?: [];
            $html .= '<tr>';
            $html .= '<td style="mso-number-format:\'\@\'">'.$escape((string) $row->ref).'</td>';
            $html .= '<td>'.$escape((string) $row->area).'</td>';
            $html .= '<td>'.$escape(self::smrCode((string) $row->area)).'</td>';
            $html .= '<td>'.$escape((string) $row->title).'</td>';
            $html .= '<td>'.$escape((string) $row->day).'</td>';
            if ($area === 'Leave' || $area === 'Overview') {
                $html .= '<td>'.$escape((string) ($row->until ?? '')).'</td>';
            }
            $html .= '<td>'.$escape(self::displayQuantity($row)).'</td>';
            $html .= '<td>'.$escape((string) $row->status).'</td>';
            $html .= '<td>'.$escape((string) $row->name).'</td>';
            $html .= '<td>'.$escape((string) $row->created_at).'</td>';
            foreach ($extraKeys as $key) {
                $val = $details[$key] ?? '';
                if (is_array($val)) {
                    $val = json_encode($val);
                }
                $html .= '<td>'.$escape((string) $val).'</td>';
            }
            $html .= '<td>'.$escape((string) ($row->notes ?? '')).'</td>';
            $html .= '</tr>';
        }

        return $html.'</table></body></html>';
    }

    public static function toZip(User $user): string
    {
        $allowed = array_values(array_filter(array_keys(config('registers')), fn (string $name): bool => $user->permits($name)));
        $tmpPath = tempnam(sys_get_temp_dir(), 'satyam_export_');
        $zip = new ZipArchive;
        $zip->open($tmpPath, ZipArchive::OVERWRITE | ZipArchive::CREATE);

        $allRows = self::filteredQuery($user, 'Overview', null, null, null)->get();
        $zip->addFromString('00-All-Records.csv', self::toCsv($allRows, 'Overview'));

        foreach ($allowed as $index => $area) {
            $rows = self::filteredQuery($user, $area, null, null, null)->get();
            $slug = str_replace(' ', '-', strtolower($area));
            $zip->addFromString(sprintf('%02d-%s.csv', $index + 1, $slug), self::toCsv($rows, $area));
        }

        $zip->close();
        $binary = file_get_contents($tmpPath) ?: '';
        @unlink($tmpPath);

        return $binary;
    }

    private static function drawHardCopyHeader(SimplePdf $pdf, string $title, string $docNo, string $rev = '00/01.01.20'): void
    {
        $m = $pdf->margin();
        $w = $pdf->contentWidth();
        $top = $pdf->y() + 4;
        $leftW = 125.0;
        $rightW = 155.0;
        $midW = $w - $leftW - $rightW;
        $h = 34.0;
        $border = '0.20 0.25 0.30';

        $pdf->rect($m, $top, $leftW, $h, null, $border, 0.8);
        $pdf->rect($m + $leftW, $top, $midW, $h, null, $border, 0.8);
        $pdf->rect($m + $leftW + $midW, $top, $rightW, $h / 2, null, $border, 0.8);
        $pdf->rect($m + $leftW + $midW, $top - ($h / 2), $rightW, $h / 2, null, $border, 0.8);

        $pdf->text($m, $top - 21, 'SATYAM METALS', 11, true, '0.06 0.16 0.22', 'center', $leftW);
        $pdf->text($m + $leftW, $top - 21, $title, 11.5, true, '0.06 0.16 0.22', 'center', $midW);
        $pdf->text($m + $leftW + $midW + 6, $top - 12, 'DOC. NO. :- '.$docNo, 8, true, '0.06 0.16 0.22');
        $pdf->text($m + $leftW + $midW + 6, $top - 29, 'Rev No. & Dt: '.$rev, 8, false, '0.20 0.28 0.34');

        $pdf->setY($top - $h - 10);
    }

    private static function drawSignatureFooter(SimplePdf $pdf, string $preparedBy = 'System User', string $approvedBy = 'Authorised Signatory'): void
    {
        $m = $pdf->margin();
        $w = $pdf->contentWidth();
        $pdf->ensureSpace(40);
        $y = max($m + 18, $pdf->y() - 18);
        $pdf->line($m, $y + 12, $m + $w, $y + 12, '0.25 0.30 0.35', 0.6);
        $pdf->text($m + 4, $y, 'Prepared By :- '.$preparedBy, 8.5, true, '0.10 0.18 0.25');
        $pdf->text($m, $y, 'Approved By :- '.$approvedBy, 8.5, true, '0.10 0.18 0.25', 'right', $w - 4);
    }

    /**
     * @param  iterable<int, object>  $rows
     */
    public static function registerPdf(iterable $rows, string $area, ?string $status, ?string $search): string
    {
        $pdf = new SimplePdf(landscape: true);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();
        $border = '0.25 0.30 0.35';
        $colWidths = [70, 95, 240, 80, 65, 80, $w - 630];
        $labels = ['Ref No.', 'Module', 'Title / Particulars', 'Date', 'Qty / Days', 'Status', 'Prepared By'];

        $drawHeader = function () use ($pdf, $m, $area, $status, $search, $border, $colWidths, $labels): void {
            self::drawHardCopyHeader($pdf, strtoupper($area).' REGISTER', self::smrCode($area));
            $filterParts = array_filter([
                'Period / Generated: '.now()->format('d.m.Y H:i'),
                $status ? 'Status: '.$status : null,
                $search ? 'Filter: '.$search : null,
            ]);
            $pdf->text($m, $pdf->y(), implode('   |   ', $filterParts), 8.5, false, '0.25 0.32 0.38');
            $pdf->moveY(14);

            $x = $m;
            $top = $pdf->y() + 4;
            foreach ($labels as $i => $label) {
                $pdf->rect($x, $top, $colWidths[$i], 20, '0.92 0.94 0.96', $border, 0.7);
                $pdf->text($x + 4, $top - 13, $label, 8.5, true, '0.06 0.16 0.22');
                $x += $colWidths[$i];
            }
            $pdf->setY($top - 20);
        };

        $drawHeader();
        $rowIndex = 0;

        foreach ($rows as $row) {
            if ($pdf->y() < $m + 46) {
                $pdf->addPage();
                $drawHeader();
            }
            $top = $pdf->y();
            $cells = [
                mb_strimwidth((string) $row->ref, 0, 12, ''),
                mb_strimwidth((string) $row->area, 0, 16, ''),
                mb_strimwidth((string) $row->title, 0, 42, '...'),
                date('d.m.Y', strtotime((string) $row->day)),
                self::displayQuantity($row) === '' ? '' : number_format((int) $row->qty),
                (string) $row->status,
                mb_strimwidth((string) $row->name, 0, 20, '...'),
            ];
            $x = $m;
            foreach ($cells as $i => $val) {
                $pdf->rect($x, $top, $colWidths[$i], 18, null, $border, 0.5);
                $pdf->text($x + 4, $top - 12, $val, 8.2, $i === 0);
                $x += $colWidths[$i];
            }
            $pdf->setY($top - 18);
            $rowIndex++;
        }

        if ($rowIndex === 0) {
            $pdf->rect($m, $pdf->y(), $w, 22, null, $border, 0.5);
            $pdf->text($m + 8, $pdf->y() - 14, 'No matching records found.', 9, false, '0.35 0.42 0.48');
            $pdf->moveY(22);
        }

        self::drawSignatureFooter($pdf);

        return $pdf->output();
    }

    public static function invoicePdf(object $record, array $details): string
    {
        $bill = InvoiceSummary::make((string) $record->title, (int) $record->qty, $details);
        $money = fn (int $amount): string => InvoiceSummary::money($amount);
        $words = fn (int $amount): string => InvoiceSummary::words($amount);
        $units = collect($bill['lines'])->groupBy('unit');

        $pdf = new SimplePdf(landscape: false);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();
        $border = '0.20 0.22 0.25';

        // Outer top header box (matching real Satyam Metals slip)
        $top = $pdf->y() + 4;
        $pdf->rect($m, $top, $w, 48, null, $border, 0.8);
        $pdf->text($m + 8, $top - 18, 'SATYAM METALS', 17, true, '0.05 0.08 0.12', 'center', $w - 16);
        $sellerAddr = (string) ($details['seller_address'] ?? self::SELLER_ADDRESS);
        $pdf->text($m + 8, $top - 31, $sellerAddr, 7.6, false, '0.15 0.18 0.22', 'center', $w - 16);
        $contact = (string) (($details['contact'] ?? null) ?: self::SELLER_CONTACT);
        $pdf->text($m + 8, $top - 42, $contact, 8, false, '0.15 0.18 0.22', 'center', $w - 16);

        // Band: SALES INVOICE | ORIGINAL FOR RECIPIENT
        $bandTop = $top - 48;
        $pdf->rect($m, $bandTop, $w, 18, null, $border, 0.8);
        $pdf->text($m + 8, $bandTop - 12, 'S A L E S   I N V O I C E', 9.5, true, '0.05 0.08 0.12', 'center', $w - 16);
        $pdf->text($m, $bandTop - 12, 'ORIGINAL FOR RECIPIENT', 7.8, true, '0.15 0.18 0.22', 'right', $w - 10);

        // Party & Invoice Meta two-column box
        $boxTop = $bandTop - 18;
        $leftW = $w * 0.54;
        $rightW = $w - $leftW;
        $party = [];
        foreach (['To,  '.strtoupper((string) ($details['customer'] ?? '-')), $details['address'] ?? '-', 'State & Code : '.($details['state'] ?? '-'), 'Ph. No : '.($details['phone'] ?? '-'), "Party's GSTIN No:  ".($details['gstin'] ?? '-'), "Party's PAN No:  ".($details['pan'] ?? '-')] as $k => $field) {
            $size = $k === 0 ? 9.2 : 8.2;
            foreach ($pdf->wrapText(preg_replace('/\s+/u', ' ', $field), $leftW - 18, $size, $k === 0) as $text) {
                $party[] = [$text, $size, $k === 0];
            }
        }
        $boxHeight = max(94, 16 + count($party) * 12);
        $pdf->rect($m, $boxTop, $leftW, $boxHeight, null, $border, 0.7);
        $pdf->rect($m + $leftW, $boxTop, $rightW, $boxHeight, null, $border, 0.7);
        foreach ($party as $index => [$text,$size,$bold]) {
            $pdf->text($m + 8, $boxTop - 15 - $index * 12, $text, $size, $bold, '0.05 0.08 0.12', 'left', $leftW - 16);
        }

        $rx = $m + $leftW;
        $pdf->rect($rx, $boxTop, $rightW, 18, '0.94 0.95 0.96', $border, 0.6);
        $pdf->text($rx + 6, $boxTop - 12, 'Invoice No.:  '.$record->ref, 8.5, true, '0.05 0.08 0.12', 'left', $rightW - 98);
        $pdf->text($rx, $boxTop - 12, 'Date: '.date('d/m/Y', strtotime((string) $record->day)), 8.5, true, '0.05 0.08 0.12', 'right', $rightW - 6);

        $ry = $boxTop - 32;
        foreach ([
            ['Order No. :', (string) ($details['order_reference'] ?? '-')],
            ['Payment Term :', (string) ($details['terms'] ?? '-')],
            ['Due Date :', (string) ($details['due_date'] ?? '-')],
            ['Delivery Date :', (string) ($details['delivery_date'] ?? '-')],
        ] as [$label, $val]) {
            $pdf->text($rx + 6, $ry, $label, 8.5, true);
            $pdf->text($rx + 92, $ry, $val, 8.5, false, '0.05 0.08 0.12', 'left', $rightW - 100);
            $ry -= 14;
        }

        // Line items table with full vertical borders
        $tblTop = $boxTop - $boxHeight;
        $cols = [0, 26, 195, 250, 325, 388, 434, $w];
        $headers = ['No.', 'Particulars', 'HSN No.', 'Quantity', 'Rate', 'GST%', 'Amount'];
        $nextPage = static function () use ($pdf, $m, $w, $record): float {
            $pdf->addPage();
            $pdf->text($m + 5, $pdf->y() - 12, 'SATYAM METALS    /    SALES INVOICE    '.$record->ref.'    (continued)', 10, true, '0.05 0.08 0.12', 'left', $w - 10);

            return $pdf->y() - 24;
        };
        $drawHeader = static function (float $tblTop) use ($pdf, $m, $cols, $headers, $border): void {
            $x = $m;
            foreach ($headers as $i => $h) {
                $cw = $cols[$i + 1] - $cols[$i];
                $pdf->rect($x, $tblTop, $cw, 19, '0.93 0.95 0.97', $border, 0.7);
                $pdf->text($x + 4, $tblTop - 13, $h, 8.2, true, '0.05 0.08 0.12', $i >= 3 ? 'right' : 'left', $cw - 10);
                $x += $cw;
            }

        };
        $drawHeader($tblTop);
        $rowY = $tblTop - 19;
        $minRows = max(10, count($bill['lines']));
        for ($idx = 0; $idx < $minRows; $idx++) {
            $line = $bill['lines'][$idx] ?? null;
            $names = $pdf->wrapText((string) ($line['title'] ?? ''), $cols[2] - $cols[1] - 10, 8.2, true);
            $rowHeight = max(18, count($names) * 11 + 7);
            if ($rowY - $rowHeight < $m + 20) {
                $tblTop = $nextPage();
                $drawHeader($tblTop);
                $rowY = $tblTop - 19;
            }
            $x = $m;
            for ($c = 0; $c < 7; $c++) {
                $cw = $cols[$c + 1] - $cols[$c];
                $pdf->rect($x, $rowY, $cw, $rowHeight, null, $border, 0.4);
                if ($line) {
                    $val = match ($c) {
                        0 => (string) ($idx + 1),
                        1 => $names[0],
                        2 => (string) $line['hsn'],
                        3 => $line['qty'].' '.$line['unit'],
                        4 => number_format((float) $line['price'], 2),
                        5 => number_format((float) $line['rate'], 2),
                        6 => $money((int) $line['amount']),
                    };
                    foreach (($c === 1 ? $names : [$val]) as $offset => $value) {
                        $pdf->text($x + 5, $rowY - 12 - $offset * 11, $value, 8.2, $c === 1, '0.05 0.08 0.12', $c >= 3 ? 'right' : 'left', $cw - 10);
                    }
                }
                $x += $cw;
            }
            $rowY -= $rowHeight;
        }

        $botH = max(110, 68 + 15 * count($bill['groups']));
        if ($rowY < $m + 112 + $botH) {
            $rowY = $nextPage();
        }
        // Sub Total row
        $qtySummary = $units->map(fn ($group, $unit) => $group->sum('qty').' '.$unit)->implode(', ');
        $pdf->rect($m, $rowY, $cols[3], 19, null, $border, 0.7);
        $pdf->rect($m + $cols[3], $rowY, $cols[4] - $cols[3], 19, null, $border, 0.7);
        $pdf->rect($m + $cols[4], $rowY, $cols[6] - $cols[4], 19, null, $border, 0.7);
        $pdf->rect($m + $cols[6], $rowY, $cols[7] - $cols[6], 19, null, $border, 0.7);
        $pdf->text($m + 4, $rowY - 13, 'Total Quantity', 8.2, true);
        $pdf->text($m + $cols[3] + 3, $rowY - 13, $qtySummary, 8.2, true, '0.05 0.08 0.12', 'right', $cols[4] - $cols[3] - 6);
        $pdf->text($m + $cols[4] + 6, $rowY - 13, 'Sub Total', 8.5, true);
        $pdf->text($m + $cols[6] + 3, $rowY - 13, $money($bill['base']), 8.8, true, '0.05 0.08 0.12', 'right', $cols[7] - $cols[6] - 6);

        // Bottom Note + GST Summary (left) | Totals (right)
        $botTop = $rowY - 19;
        $botLeftW = $cols[5];
        $botRightW = $w - $botLeftW;

        $pdf->rect($m, $botTop, $botLeftW, $botH, null, $border, 0.7);
        $pdf->rect($m + $botLeftW, $botTop, $botRightW, $botH, null, $border, 0.7);

        $pdf->text($m + 5, $botTop - 12, 'Note : '.mb_strimwidth((string) ($record->notes ?? ''), 0, 58, '...'), 8.2, true, '0.05 0.08 0.12', 'left', $botLeftW - 10);

        // GST Summary sub-table
        $gstTop = $botTop - 26;
        $gCols = $bill['split'] ? [0, 62, 130, 170, 232, 272, 334, $botLeftW - 10] : [0, 75, 165, 270, $botLeftW - 10];
        $gHeaders = $bill['split'] ? ['GST Summary', 'Taxable Amnt', 'SGST', 'SGST AMT', 'CGST', 'CGST AMT', 'Total GST'] : ['GST Summary', 'Taxable Amnt', 'IGST', 'Total GST'];
        $gx = $m + 5;
        foreach ($gHeaders as $i => $gh) {
            $cw = $gCols[$i + 1] - $gCols[$i];
            $pdf->rect($gx, $gstTop, $cw, 15, null, $border, 0.5);
            $pdf->text($gx + 2, $gstTop - 11, $gh, 7, true, '0.05 0.08 0.12', 'left', $cw - 4);
            $gx += $cw;
        }
        $gy = $gstTop - 15;
        $totalSgst = 0;
        $totalCgst = 0;
        foreach ($bill['groups'] as $rate => $group) {
            $sgst = intdiv((int) $group['tax'], 2);
            $cgst = (int) $group['tax'] - $sgst;
            $totalSgst += $sgst;
            $totalCgst += $cgst;
            $gVals = $bill['split']
                ? ['GST @'.number_format($rate / 100, 2), $money((int) $group['base']), number_format($rate / 200, 2), $money($sgst), number_format($rate / 200, 2), $money($cgst), $money((int) $group['tax'])]
                : ['GST @'.number_format($rate / 100, 2), $money((int) $group['base']), $money((int) $group['tax']), $money((int) $group['tax'])];
            $gx = $m + 5;
            foreach ($gVals as $i => $gv) {
                $cw = $gCols[$i + 1] - $gCols[$i];
                $pdf->rect($gx, $gy, $cw, 14, null, $border, 0.4);
                $pdf->text($gx + 2, $gy - 10, $gv, 7.2, false, '0.05 0.08 0.12', $i > 0 ? 'right' : 'left', $cw - 4);
                $gx += $cw;
            }
            $gy -= 14;
        }
        // GST Total row
        $gTotVals = $bill['split']
            ? ['Total :', $money($bill['base']), '', $money($totalSgst), '', $money($totalCgst), $money($bill['tax'])]
            : ['Total :', $money($bill['base']), $money($bill['tax']), $money($bill['tax'])];
        $gx = $m + 5;
        foreach ($gTotVals as $i => $gv) {
            $cw = $gCols[$i + 1] - $gCols[$i];
            $pdf->rect($gx, $gy, $cw, 15, null, $border, 0.6);
            $pdf->text($gx + 2, $gy - 11, $gv, 7.5, true, '0.05 0.08 0.12', $i > 0 ? 'right' : 'left', $cw - 4);
            $gx += $cw;
        }

        // Right Totals box
        $pdf->text($m + $botLeftW + 8, $botTop - 22, 'Sub Total', 8.8, true);
        $pdf->text($m + $botLeftW + 66, $botTop - 22, $money($bill['base']), 8.8, true, '0.05 0.08 0.12', 'right', $botRightW - 74);
        $pdf->text($m + $botLeftW + 8, $botTop - 44, 'Total GST', 8.8, true);
        $pdf->text($m + $botLeftW + 66, $botTop - 44, $money($bill['tax']), 8.8, true, '0.05 0.08 0.12', 'right', $botRightW - 74);
        $pdf->line($m + $botLeftW, $botTop - $botH + 26, $m + $w, $botTop - $botH + 26, $border, 0.7);
        $pdf->text($m + $botLeftW + 8, $botTop - $botH + 9, 'Grand Total', 9.5, true);
        $pdf->text($m + $botLeftW + 66, $botTop - $botH + 9, $money($bill['total']), 10, true, '0.05 0.08 0.12', 'right', $botRightW - 74);

        // Rs. in words row
        $wordsTop = $botTop - $botH;
        $pdf->rect($m, $wordsTop, $w, 20, null, $border, 0.7);
        $paise = $bill['total'] % 100;
        $inWords = 'Rs. '.ucfirst($words(intdiv($bill['total'], 100))).' rupees'.($paise ? ' and '.$words($paise).' paise' : '').' only.';
        $pdf->text($m + 6, $wordsTop - 13, $inWords, 8.5, true, '0.05 0.08 0.12', 'left', $w - 14);

        // Footer box
        $footTop = $wordsTop - 20;
        $pdf->rect($m, $footTop, $w, 68, null, $border, 0.8);
        $sellerGstin = (string) (($details['seller_gstin'] ?? null) ?: self::SELLER_GSTIN);
        $sellerPan = (string) (($details['seller_pan'] ?? null) ?: self::SELLER_PAN);
        $pdf->text($m + 6, $footTop - 14, "Company's GSTIN No:   ".$sellerGstin, 8.2, false, '0.05 0.08 0.12', 'left', $w - 180);
        $pdf->text($m + 6, $footTop - 26, "Company's PAN No:     ".$sellerPan, 8.2, false, '0.05 0.08 0.12', 'left', $w - 180);
        $pdf->text($m + 6, $footTop - 54, 'Subject to RAJKOT Jurisdiction.  E. & O. E.', 8.5, true);

        $pdf->text($m, $footTop - 18, 'FOR, SATYAM METALS', 9, true, '0.05 0.08 0.12', 'right', $w - 16);
        $pdf->text($m, $footTop - 56, 'Authorised Signatory', 8.5, false, '0.15 0.18 0.22', 'right', $w - 12);

        return $pdf->output();
    }

    public static function leavePdf(object $record, array $details): string
    {
        $pdf = new SimplePdf(landscape: false);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();

        $pdf->text($m, $pdf->y(), 'SATYAM METALS', 16, true, '0.06 0.16 0.22', 'center', $w);
        $pdf->moveY(15);
        $pdf->text($m, $pdf->y(), self::SELLER_ADDRESS, 8, false, '0.35 0.44 0.50', 'center', $w);
        $pdf->moveY(14);
        $pdf->rect($m, $pdf->y() + 2, $w, 20, '0.06 0.16 0.22', null);
        $pdf->text($m + 8, $pdf->y() - 11, 'LEAVE APPLICATION', 10, true, '1.00 1.00 1.00');
        $pdf->text($m, $pdf->y() - 11, 'SMR HR 05', 8.5, true, '0.80 0.92 0.90', 'right', $w - 8);
        $pdf->moveY(26);

        $pdf->text($m, $pdf->y(), 'Apply at least one working day before leave begins, except in an emergency.', 8.5, false, '0.35 0.44 0.50');
        $pdf->moveY(18);

        $pairs = [
            ['Sr. No. / ERP ID', (string) $record->ref, 'Application Date', date('d-m-Y', strtotime((string) $record->created_at))],
            ['Employee Code', (string) ($details['employee_code'] ?? '-'), 'Employee Name', (string) $record->name],
            ['Department', (string) ($details['department'] ?? '-'), 'Designation', (string) ($details['designation'] ?? '-')],
            ['Leave Type', (string) $record->title, 'Duration / Shift', (string) ($details['duration_type'] ?? 'Full').' '.($details['shift_or_time'] ?? '')],
            ['From Date', date('d-m-Y', strtotime((string) $record->day)), 'To Date', $record->until ? date('d-m-Y', strtotime((string) $record->until)) : '-'],
            ['Total Days', (string) $record->qty, 'Emergency', (string) ($details['emergency'] ?? 'No')],
            ['Reliever / Handover', (string) ($details['handover_to'] ?? '-'), 'Expected Return', (string) ($details['expected_return'] ?? '-')],
            ['Contact Number', (string) ($details['contact_number'] ?? '-'), 'Emergency Contact', (string) ($details['emergency_contact'] ?? '-')],
            ['Status', (string) $record->status, 'Decision Date', (string) ($details['decision_at'] ?? '-')],
            ['Decision by', (string) ($details['decision_by'] ?? '-'), 'Remarks', (string) ($details['decision_note'] ?? '-')],
        ];

        $colW = $w / 2;
        foreach ($pairs as [$l1, $v1, $l2, $v2]) {
            $pdf->rect($m, $pdf->y() + 4, $colW, 22, null, '0.78 0.83 0.86');
            $pdf->rect($m + $colW, $pdf->y() + 4, $colW, 22, null, '0.78 0.83 0.86');
            $pdf->text($m + 6, $pdf->y() - 10, $l1.':', 8.5, true, '0.35 0.44 0.50');
            $pdf->text($m + 105, $pdf->y() - 10, $v1, 8.5);
            $pdf->text($m + $colW + 6, $pdf->y() - 10, $l2.':', 8.5, true, '0.35 0.44 0.50');
            $pdf->text($m + $colW + 105, $pdf->y() - 10, $v2, 8.5);
            $pdf->moveY(22);
        }

        $pdf->moveY(6);
        $pdf->rect($m, $pdf->y() + 4, $w, 60, null, '0.78 0.83 0.86');
        $pdf->text($m + 6, $pdf->y() - 10, 'Reason for Leave:', 8.5, true, '0.35 0.44 0.50');
        $ry = $pdf->y() - 24;
        foreach (array_slice($pdf->wrapText((string) ($record->notes ?? '-'), $w - 16, 8.5), 0, 3) as $line) {
            $pdf->text($m + 6, $ry, $line, 8.5);
            $ry -= 12;
        }
        $pdf->moveY(84);

        $pdf->line($m, $pdf->y(), $m + 160, $pdf->y(), '0.45 0.52 0.58');
        $pdf->line($m + $w - 160, $pdf->y(), $m + $w, $pdf->y(), '0.45 0.52 0.58');
        $pdf->moveY(12);
        $pdf->text($m, $pdf->y(), 'Employee Signature', 8.5, true);
        $pdf->text($m, $pdf->y(), 'H.O.D. Signature', 8.5, true, '0.07 0.17 0.23', 'right', $w);

        return $pdf->output();
    }

    public static function capaPdf(object $record, array $details): string
    {
        $pdf = new SimplePdf(landscape: false);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();
        $border = '0.25 0.30 0.35';

        self::drawHardCopyHeader($pdf, 'Corrective And Preventive Action Plan (CAPA)', 'SMR/QC/08', '01/12.12.22');

        $meta = [
            ['Date', date('d.m.Y', strtotime((string) $record->day)), 'Report No.', (string) $record->ref],
            ['Customer Name', (string) ($details['customer'] ?? '-'), 'Batch / Lot', (string) ($details['batch'] ?? '-')],
            ['Item Name & No.', (string) $record->title, 'Assigned To', (string) ($details['assigned_to'] ?? '-')],
            ['Due Date', (string) ($details['due_date'] ?? '-'), 'Status', (string) $record->status],
        ];
        $colW = $w / 2;
        foreach ($meta as [$l1, $v1, $l2, $v2]) {
            $top = $pdf->y();
            $pdf->rect($m, $top, $colW, 22, null, $border, 0.6);
            $pdf->rect($m + $colW, $top, $colW, 22, null, $border, 0.6);
            $pdf->text($m + 6, $top - 14, $l1.' :', 8.5, true);
            $pdf->text($m + 90, $top - 14, $v1, 8.5);
            $pdf->text($m + $colW + 6, $top - 14, $l2.' :', 8.5, true);
            $pdf->text($m + $colW + 90, $top - 14, $v2, 8.5);
            $pdf->setY($top - 22);
        }

        $sections = [
            'Issue' => (string) ($record->notes ?? '-'),
            'Contingency Plan' => (string) ($details['contingency_plan'] ?? '-'),
            'Root Cause Analysis' => (string) ($details['root_cause'] ?? '-'),
            'Corrective Action Implemented' => (string) ($details['corrective_action'] ?? '-'),
            'Item name and number' => (string) ($details['item_number'] ?? '-'),
            'Implementation date' => (string) ($details['implementation_date'] ?? '-'),
            'Effective date' => (string) ($details['effective_date'] ?? '-'),
            'Effectiveness Check of Closed Complaint' => (string) ($details['effectiveness_summary'] ?? '-'),
        ];

        foreach ($sections as $heading => $body) {
            $pdf->ensureSpace(70);
            $top = $pdf->y();
            $pdf->rect($m, $top, $w, 60, null, $border, 0.6);
            $pdf->text($m + 6, $top - 14, $heading.' :', 8.5, true);
            $sy = $top - 28;
            foreach (array_slice($pdf->wrapText($body, $w - 16, 8.5), 0, 3) as $line) {
                $pdf->text($m + 6, $sy, $line, 8.5);
                $sy -= 12;
            }
            $pdf->setY($top - 60);
        }

        self::drawSignatureFooter($pdf, (string) $record->name, 'Quality / Director');

        return $pdf->output();
    }

    /**
     * @param  iterable<int, object>  $heats
     */
    public static function heatLogPdf(iterable $heats): string
    {
        $pdf = new SimplePdf(landscape: true);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();
        $border = '0.25 0.30 0.35';
        $colWidths = [75, 75, 95, 130, 65, 65, 65, 55, 55, $w - 680];
        $labels = ['Heat No.', 'Date', 'Furnace', 'Item', 'Grade', 'Charge (kg)', 'Temp (C)', 'Poured', 'Good', 'Rej / Lab'];

        self::drawHardCopyHeader($pdf, 'Melting Log Sheet (Foundry)', 'SMR/PROD/07');
        $top = $pdf->y();
        $x = $m;
        foreach ($labels as $i => $label) {
            $pdf->rect($x, $top, $colWidths[$i], 20, '0.92 0.94 0.96', $border, 0.7);
            $pdf->text($x + 4, $top - 13, $label, 8, true);
            $x += $colWidths[$i];
        }
        $pdf->setY($top - 20);

        foreach ($heats as $h) {
            if ($pdf->y() < $m + 46) {
                $pdf->addPage();
                self::drawHardCopyHeader($pdf, 'Melting Log Sheet (Foundry)', 'SMR/PROD/07');
            }
            $top = $pdf->y();
            $vals = [
                (string) $h->heat_no,
                $h->heat_date ? $h->heat_date->format('d.m.Y') : '-',
                (string) $h->furnace,
                mb_strimwidth((string) ($h->item?->name ?? '-'), 0, 24, '..'),
                (string) $h->material_grade,
                (string) $h->charge_weight_kg,
                (string) ($h->tapping_temp ?? '-'),
                (string) $h->poured_qty,
                (string) $h->good_qty,
                $h->rejected_qty.' / '.$h->lab_status,
            ];
            $x = $m;
            foreach ($vals as $i => $v) {
                $pdf->rect($x, $top, $colWidths[$i], 18, null, $border, 0.5);
                $pdf->text($x + 4, $top - 12, $v, 8, $i === 0);
                $x += $colWidths[$i];
            }
            $pdf->setY($top - 18);
        }

        self::drawSignatureFooter($pdf, 'Foundry Supervisor', 'Production Manager');

        return $pdf->output();
    }

    /**
     * @param  iterable<int, object>  $rejections
     */
    public static function rejectionReportPdf(iterable $rejections): string
    {
        $pdf = new SimplePdf(landscape: true);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();
        $border = '0.25 0.30 0.35';
        $colWidths = [75, 160, 120, 85, 65, 60, 60, 60, $w - 685];
        $labels = ['Date', 'Item Name', 'Defect (SMR/QC/09)', 'Stage', 'Prod Qty', 'Ok Qty', 'Rej Qty', 'Rej %', 'Rej Wt (kg)'];

        self::drawHardCopyHeader($pdf, 'Rejection Report', 'SMR/QC/09');
        $top = $pdf->y();
        $x = $m;
        foreach ($labels as $i => $label) {
            $pdf->rect($x, $top, $colWidths[$i], 20, '0.92 0.94 0.96', $border, 0.7);
            $pdf->text($x + 4, $top - 13, $label, 8, true);
            $x += $colWidths[$i];
        }
        $pdf->setY($top - 20);

        foreach ($rejections as $r) {
            if ($pdf->y() < $m + 46) {
                $pdf->addPage();
                self::drawHardCopyHeader($pdf, 'Rejection Report', 'SMR/QC/09');
            }
            $top = $pdf->y();
            $vals = [
                $r->rejection_date ? $r->rejection_date->format('d.m.Y') : '-',
                mb_strimwidth((string) ($r->item?->name ?? '-'), 0, 28, '..'),
                mb_strimwidth(($r->defect?->code ?? '').' - '.($r->defect?->name ?? ''), 0, 22, '..'),
                (string) $r->stage,
                (string) $r->prod_qty,
                (string) $r->ok_qty,
                (string) $r->rej_qty,
                $r->rej_pct.'%',
                (string) $r->rej_weight_kg,
            ];
            $x = $m;
            foreach ($vals as $i => $v) {
                $pdf->rect($x, $top, $colWidths[$i], 18, null, $border, 0.5);
                $pdf->text($x + 4, $top - 12, $v, 8, $i === 1);
                $x += $colWidths[$i];
            }
            $pdf->setY($top - 18);
        }

        self::drawSignatureFooter($pdf, 'QC Inspector', 'Quality Manager');

        return $pdf->output();
    }

    /**
     * @param  iterable<int, object>  $balances
     */
    public static function stockSheetPdf(iterable $balances): string
    {
        $pdf = new SimplePdf(landscape: false);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();
        $border = '0.25 0.30 0.35';
        $colWidths = [75, 175, 65, 65, 65, $w - 445];
        $labels = ['Item Code', 'Item Name', 'Foundry', 'M/c Shop', 'RFD', 'Total Stock'];

        self::drawHardCopyHeader($pdf, 'Monthly Production VS Stock Sheet', 'SMR/PROD/02');
        $top = $pdf->y();
        $x = $m;
        foreach ($labels as $i => $label) {
            $pdf->rect($x, $top, $colWidths[$i], 20, '0.92 0.94 0.96', $border, 0.7);
            $pdf->text($x + 4, $top - 13, $label, 8, true);
            $x += $colWidths[$i];
        }
        $pdf->setY($top - 20);

        foreach ($balances as $b) {
            $tot = (int) $b->foundry_qty + (int) $b->machining_qty + (int) $b->rfd_qty;
            $top = $pdf->y();
            $vals = [
                (string) $b->item_code,
                mb_strimwidth((string) $b->name, 0, 32, '..'),
                number_format((int) $b->foundry_qty),
                number_format((int) $b->machining_qty),
                number_format((int) $b->rfd_qty),
                number_format($tot),
            ];
            $x = $m;
            foreach ($vals as $i => $v) {
                $pdf->rect($x, $top, $colWidths[$i], 18, null, $border, 0.5);
                $pdf->text($x + 4, $top - 12, $v, 8, $i === 0 || $i === 5);
                $x += $colWidths[$i];
            }
            $pdf->setY($top - 18);
        }

        self::drawSignatureFooter($pdf, 'Store Keeper', 'Production Manager');

        return $pdf->output();
    }

    public static function recordPdf(object $record, array $details, string $area): string
    {
        if ($area === 'Invoices') {
            return self::invoicePdf($record, $details);
        }
        if ($area === 'Leave') {
            return self::leavePdf($record, $details);
        }
        if ($area === 'Complaints') {
            return self::capaPdf($record, $details);
        }

        $pdf = new SimplePdf(landscape: false);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();

        $pdf->text($m, $pdf->y(), 'SATYAM METALS', 15, true, '0.06 0.16 0.22', 'center', $w);
        $pdf->moveY(15);
        $pdf->text($m, $pdf->y(), self::SELLER_ADDRESS, 8, false, '0.35 0.44 0.50', 'center', $w);
        $pdf->moveY(14);
        $pdf->rect($m, $pdf->y() + 2, $w, 20, '0.06 0.16 0.22', null);
        $pdf->text($m + 8, $pdf->y() - 11, strtoupper($area).' RECORD', 10, true, '1.00 1.00 1.00');
        $pdf->text($m, $pdf->y() - 11, self::smrCode($area), 8.5, true, '0.80 0.92 0.90', 'right', $w - 8);
        $pdf->moveY(28);

        $rows = [
            'Reference' => (string) $record->ref,
            'Title / Item' => (string) $record->title,
            'Date' => date('d-m-Y', strtotime((string) $record->day)),
            'Quantity / Amount' => (string) $record->qty,
            'Status' => (string) $record->status,
            'Created By' => (string) $record->name,
        ];
        foreach ($details as $key => $val) {
            if (in_array($key, ['extra', 'part'], true) || is_array($val)) {
                continue;
            }
            $rows[ucwords(str_replace('_', ' ', (string) $key))] = (string) $val;
        }
        $rows['Notes'] = (string) ($record->notes ?? '-');

        foreach ($rows as $label => $value) {
            $pdf->ensureSpace(26);
            $pdf->rect($m, $pdf->y() + 4, 160, 20, '0.96 0.98 0.99', '0.80 0.85 0.88');
            $pdf->rect($m + 160, $pdf->y() + 4, $w - 160, 20, null, '0.80 0.85 0.88');
            $pdf->text($m + 6, $pdf->y() - 9, $label, 8.5, true, '0.30 0.40 0.46');
            $pdf->text($m + 166, $pdf->y() - 9, mb_strimwidth($value !== '' ? $value : '-', 0, 72, '...'), 8.5);
            $pdf->moveY(20);
        }

        return $pdf->output();
    }
}
