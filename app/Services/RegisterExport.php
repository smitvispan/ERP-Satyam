<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;
use ZipArchive;

class RegisterExport
{
    public const SELLER_ADDRESS = 'Plot No. 158-160, 162 & 163, S.I.D.C., Nr. Jayshree School, Veraval - Shapar, Rajkot 360 024, Gujarat';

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
        $query = DB::table('entries as e')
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
                if (! in_array($key, ['extra', 'part'], true) && ! in_array($key, $extraKeys, true)) {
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
        fputcsv($stream, $headers);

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
                $row->qty,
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
            fputcsv($stream, $line);
        }

        rewind($stream);
        $csv = stream_get_contents($stream) ?: '';
        fclose($stream);

        return $csv;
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

    /**
     * @param  iterable<int, object>  $rows
     */
    public static function registerPdf(iterable $rows, string $area, ?string $status, ?string $search): string
    {
        $pdf = new SimplePdf(landscape: true);
        $m = $pdf->margin();
        $w = $pdf->contentWidth();

        $drawHeader = function () use ($pdf, $m, $w, $area, $status, $search): void {
            $pdf->text($m, $pdf->y(), 'SATYAM METALS', 14, true, '0.06 0.16 0.22');
            $pdf->text($m, $pdf->y(), self::smrCode($area), 9, true, '0.00 0.47 0.40', 'right', $w);
            $pdf->moveY(16);
            $filterParts = array_filter([
                'Register: '.$area,
                $status ? 'Status: '.$status : null,
                $search ? 'Search: '.$search : null,
                'Generated: '.now()->format('d-m-Y H:i'),
            ]);
            $pdf->text($m, $pdf->y(), implode('  |  ', $filterParts), 8.5, false, '0.35 0.44 0.50');
            $pdf->moveY(14);
            $pdf->rect($m, $pdf->y() + 3, $w, 20, '0.06 0.16 0.22', null);
            $cols = [0, 75, 165, 390, 470, 540, 620, 700];
            $labels = ['Ref', 'Module', 'Title / Particulars', 'Date', 'Qty / Days', 'Status', 'Owner'];
            foreach ($labels as $i => $label) {
                $pdf->text($m + $cols[$i] + 4, $pdf->y() - 10, $label, 8.5, true, '1.00 1.00 1.00');
            }
            $pdf->moveY(24);
        };

        $drawHeader();
        $cols = [0, 75, 165, 390, 470, 540, 620, 700];
        $rowIndex = 0;

        foreach ($rows as $row) {
            if ($pdf->y() < $m + 34) {
                $pdf->addPage();
                $drawHeader();
            }
            if ($rowIndex % 2 === 1) {
                $pdf->rect($m, $pdf->y() + 4, $w, 18, '0.96 0.98 0.99', '0.88 0.91 0.93', 0.3);
            } else {
                $pdf->line($m, $pdf->y() - 14, $m + $w, $pdf->y() - 14, '0.88 0.91 0.93', 0.4);
            }
            $title = mb_strimwidth((string) $row->title, 0, 42, '...');
            $cells = [
                mb_strimwidth((string) $row->ref, 0, 14, ''),
                $row->area,
                $title,
                date('d-m-Y', strtotime((string) $row->day)),
                number_format((int) $row->qty),
                $row->status,
                mb_strimwidth((string) $row->name, 0, 18, '...'),
            ];
            foreach ($cells as $i => $val) {
                $pdf->text($m + $cols[$i] + 4, $pdf->y() - 8, (string) $val, 8.5, $i === 0);
            }
            $pdf->moveY(18);
            $rowIndex++;
        }

        if ($rowIndex === 0) {
            $pdf->text($m + 4, $pdf->y() - 12, 'No matching records found.', 9.5, false, '0.40 0.48 0.54');
        }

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

        $pdf->text($m, $pdf->y(), 'SATYAM METALS', 17, true, '0.06 0.16 0.22', 'center', $w);
        $pdf->moveY(15);
        $sellerAddr = (string) ($details['seller_address'] ?? self::SELLER_ADDRESS);
        $pdf->text($m, $pdf->y(), $sellerAddr, 8, false, '0.35 0.44 0.50', 'center', $w);
        $pdf->moveY(11);
        if (! empty($details['contact'])) {
            $pdf->text($m, $pdf->y(), (string) $details['contact'], 8, false, '0.35 0.44 0.50', 'center', $w);
            $pdf->moveY(11);
        }

        $pdf->rect($m, $pdf->y() + 2, $w, 20, '0.06 0.16 0.22', null);
        $pdf->text($m + 8, $pdf->y() - 11, 'SALES INVOICE', 10, true, '1.00 1.00 1.00');
        $pdf->text($m, $pdf->y() - 11, 'ORIGINAL FOR RECIPIENT', 8.5, true, '0.80 0.92 0.90', 'right', $w - 8);
        $pdf->moveY(26);

        $boxTop = $pdf->y() + 4;
        $halfW = ($w - 10) / 2;
        $pdf->rect($m, $boxTop, $halfW, 92, '0.98 0.99 1.00', '0.80 0.85 0.88');
        $pdf->rect($m + $halfW + 10, $boxTop, $halfW, 92, '0.98 0.99 1.00', '0.80 0.85 0.88');

        $ly = $boxTop - 13;
        $pdf->text($m + 8, $ly, 'To, '.strtoupper((string) ($details['customer'] ?? '-')), 9.5, true);
        $ly -= 13;
        foreach (array_slice($pdf->wrapText((string) ($details['address'] ?? '-'), $halfW - 16, 8.5), 0, 2) as $addrLine) {
            $pdf->text($m + 8, $ly, $addrLine, 8.5);
            $ly -= 11;
        }
        $pdf->text($m + 8, $ly, 'State & Code: '.($details['state'] ?? '-'), 8.5);
        $ly -= 12;
        $pdf->text($m + 8, $ly, 'Phone: '.($details['phone'] ?? '-'), 8.5);
        $ly -= 12;
        $pdf->text($m + 8, $ly, 'GSTIN: '.($details['gstin'] ?? '-').'   PAN: '.($details['pan'] ?? '-'), 8.5);

        $rx = $m + $halfW + 18;
        $ry = $boxTop - 13;
        $metaRows = [
            ['Invoice No.', (string) $record->ref],
            ['Date', date('d/m/Y', strtotime((string) $record->day))],
            ['Order No.', (string) ($details['order_reference'] ?? '-')],
            ['Payment Terms', (string) ($details['terms'] ?? '-')],
            ['Due Date', (string) ($details['due_date'] ?? '-')],
            ['Delivery Date', (string) ($details['delivery_date'] ?? '-')],
        ];
        foreach ($metaRows as [$label, $val]) {
            $pdf->text($rx, $ry, $label.':', 8.5, true, '0.35 0.44 0.50');
            $pdf->text($rx + 85, $ry, $val, 8.5, $label === 'Invoice No.');
            $ry -= 13;
        }

        $pdf->setY($boxTop - 104);

        $cols = [0, 28, 195, 255, 325, 390, 440, $w];
        $headers = ['No.', 'Particulars', 'HSN', 'Qty', 'Rate', 'GST%', 'Amount'];
        $pdf->rect($m, $pdf->y() + 4, $w, 20, '0.92 0.95 0.97', '0.75 0.80 0.84');
        foreach ($headers as $i => $h) {
            $align = $i >= 3 ? 'right' : 'left';
            $colW = $cols[$i + 1] - $cols[$i] - 8;
            $pdf->text($m + $cols[$i] + 4, $pdf->y() - 9, $h, 8.5, true, '0.07 0.17 0.23', $align, $colW);
        }
        $pdf->moveY(20);

        foreach ($bill['lines'] as $idx => $line) {
            $pdf->ensureSpace(24);
            $pdf->line($m, $pdf->y() - 14, $m + $w, $pdf->y() - 14, '0.88 0.91 0.93', 0.4);
            $vals = [
                (string) ($idx + 1),
                mb_strimwidth((string) $line['title'], 0, 32, '...'),
                (string) $line['hsn'],
                $line['qty'].' '.$line['unit'],
                number_format((float) $line['price'], 2),
                $line['rate'].'%',
                $money((int) $line['amount']),
            ];
            foreach ($vals as $i => $val) {
                $align = $i >= 3 ? 'right' : 'left';
                $colW = $cols[$i + 1] - $cols[$i] - 8;
                $pdf->text($m + $cols[$i] + 4, $pdf->y() - 8, $val, 8.5, $i === 1, '0.07 0.17 0.23', $align, $colW);
            }
            $pdf->moveY(18);
        }

        $pdf->rect($m, $pdf->y() + 4, $w, 20, '0.95 0.97 0.98', '0.75 0.80 0.84');
        $qtySummary = $units->map(fn ($group, $unit) => $group->sum('qty').' '.$unit)->implode(', ');
        $pdf->text($m + 4, $pdf->y() - 9, 'Total Qty: '.$qtySummary, 8.5, true);
        $pdf->text($m + 340, $pdf->y() - 9, 'Sub Total:', 8.5, true);
        $pdf->text($m + $cols[6] + 4, $pdf->y() - 9, $money($bill['base']), 9, true, '0.07 0.17 0.23', 'right', $cols[7] - $cols[6] - 8);
        $pdf->moveY(28);

        $pdf->ensureSpace(130);
        $taxTop = $pdf->y() + 4;
        $taxCols = $bill['split'] ? [0, 50, 120, 190, 260, 330] : [0, 60, 150, 240, 330];
        $taxHeaders = $bill['split'] ? ['GST %', 'Taxable', 'SGST', 'CGST', 'Total GST'] : ['GST %', 'Taxable', 'IGST', 'Total GST'];
        $pdf->rect($m, $taxTop, 330, 18, '0.92 0.95 0.97', '0.78 0.83 0.86');
        foreach ($taxHeaders as $i => $th) {
            $pdf->text($m + $taxCols[$i] + 4, $taxTop - 12, $th, 8, true);
        }
        $ty = $taxTop - 18;
        foreach ($bill['groups'] as $rate => $group) {
            $pdf->line($m, $ty - 14, $m + 330, $ty - 14, '0.88 0.91 0.93', 0.4);
            $pdf->text($m + $taxCols[0] + 4, $ty - 10, ($rate / 100).'%', 8);
            $pdf->text($m + $taxCols[1] + 4, $ty - 10, $money((int) $group['base']), 8);
            if ($bill['split']) {
                $sgst = intdiv((int) $group['tax'], 2);
                $cgst = (int) $group['tax'] - $sgst;
                $pdf->text($m + $taxCols[2] + 4, $ty - 10, ($rate / 200).'% '.$money($sgst), 8);
                $pdf->text($m + $taxCols[3] + 4, $ty - 10, ($rate / 200).'% '.$money($cgst), 8);
                $pdf->text($m + $taxCols[4] + 4, $ty - 10, $money((int) $group['tax']), 8);
            } else {
                $pdf->text($m + $taxCols[2] + 4, $ty - 10, $money((int) $group['tax']), 8);
                $pdf->text($m + $taxCols[3] + 4, $ty - 10, $money((int) $group['tax']), 8);
            }
            $ty -= 16;
        }

        $sumX = $m + 345;
        $sumW = $w - 345;
        $pdf->rect($sumX, $taxTop, $sumW, 66, '0.96 0.98 0.99', '0.75 0.80 0.84');
        $pdf->text($sumX + 8, $taxTop - 15, 'Sub Total:', 8.5);
        $pdf->text($sumX, $taxTop - 15, $money($bill['base']), 8.5, true, '0.07 0.17 0.23', 'right', $sumW - 8);
        $pdf->text($sumX + 8, $taxTop - 32, 'Total GST:', 8.5);
        $pdf->text($sumX, $taxTop - 32, $money($bill['tax']), 8.5, true, '0.07 0.17 0.23', 'right', $sumW - 8);
        $pdf->line($sumX, $taxTop - 42, $sumX + $sumW, $taxTop - 42, '0.70 0.75 0.80');
        $pdf->text($sumX + 8, $taxTop - 57, 'Grand Total:', 10, true);
        $pdf->text($sumX, $taxTop - 57, 'INR '.$money($bill['total']), 10, true, '0.00 0.45 0.38', 'right', $sumW - 8);

        $pdf->setY(min($ty, $taxTop - 72) - 10);
        $paise = $bill['total'] % 100;
        $inWords = 'INR '.ucfirst($words(intdiv($bill['total'], 100))).' rupees'.($paise ? ' and '.$words($paise).' paise' : '').' only';
        $pdf->text($m, $pdf->y(), 'Amount in words: '.$inWords, 8.5, true);
        $pdf->moveY(16);

        if (! empty($record->notes)) {
            $pdf->text($m, $pdf->y(), 'Note: '.(string) $record->notes, 8.5, false, '0.35 0.44 0.50');
            $pdf->moveY(16);
        }

        $pdf->line($m, $pdf->y(), $m + $w, $pdf->y(), '0.75 0.80 0.84');
        $pdf->moveY(14);
        $pdf->text($m, $pdf->y(), 'Company GSTIN: '.($details['seller_gstin'] ?? '-').'   |   Company PAN: '.($details['seller_pan'] ?? '-'), 8);
        $pdf->text($m, $pdf->y(), 'FOR, SATYAM METALS', 9, true, '0.07 0.17 0.23', 'right', $w);
        $pdf->moveY(14);
        $pdf->text($m, $pdf->y(), 'Subject to Rajkot jurisdiction.  E. & O. E.', 8, false, '0.35 0.44 0.50');
        $pdf->moveY(16);
        $pdf->text($m, $pdf->y(), 'Authorised Signatory', 8.5, false, '0.35 0.44 0.50', 'right', $w);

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
            ['Leave Type', (string) $record->title, 'Duration / Shift', (string) ($details['duration_type'] ?? 'Full')],
            ['From Date', date('d-m-Y', strtotime((string) $record->day)), 'To Date', $record->until ? date('d-m-Y', strtotime((string) $record->until)) : '-'],
            ['Total Days', (string) $record->qty, 'Emergency', (string) ($details['emergency'] ?? 'No')],
            ['Reliever / Handover', (string) ($details['handover_to'] ?? '-'), 'Expected Return', (string) ($details['expected_return'] ?? '-')],
            ['Contact Number', (string) ($details['contact_number'] ?? '-'), 'Emergency Contact', (string) ($details['emergency_contact'] ?? '-')],
            ['Status', (string) $record->status, 'Decision Date', (string) $record->updated_at],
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

        $pdf->text($m, $pdf->y(), 'SATYAM METALS', 15, true, '0.06 0.16 0.22', 'center', $w);
        $pdf->moveY(16);
        $pdf->rect($m, $pdf->y() + 2, $w, 22, '0.06 0.16 0.22', null);
        $pdf->text($m + 8, $pdf->y() - 12, 'Corrective And Preventive Action Plan (CAPA)', 10, true, '1.00 1.00 1.00');
        $pdf->text($m, $pdf->y() - 12, 'Doc. No.: SMR/QC/08  |  Rev: 01', 8.5, true, '0.80 0.92 0.90', 'right', $w - 8);
        $pdf->moveY(30);

        $meta = [
            ['Report No.', (string) $record->ref, 'Date', date('d-m-Y', strtotime((string) $record->day))],
            ['Customer Name', (string) ($details['customer'] ?? '-'), 'Batch / Lot', (string) ($details['batch'] ?? '-')],
            ['Subject / Item', (string) $record->title, 'Assigned To', (string) ($details['assigned_to'] ?? '-')],
            ['Due Date', (string) ($details['due_date'] ?? '-'), 'Status', (string) $record->status],
        ];
        $colW = $w / 2;
        foreach ($meta as [$l1, $v1, $l2, $v2]) {
            $pdf->rect($m, $pdf->y() + 4, $colW, 22, null, '0.78 0.83 0.86');
            $pdf->rect($m + $colW, $pdf->y() + 4, $colW, 22, null, '0.78 0.83 0.86');
            $pdf->text($m + 6, $pdf->y() - 10, $l1.':', 8.5, true, '0.35 0.44 0.50');
            $pdf->text($m + 90, $pdf->y() - 10, $v1, 8.5);
            $pdf->text($m + $colW + 6, $pdf->y() - 10, $l2.':', 8.5, true, '0.35 0.44 0.50');
            $pdf->text($m + $colW + 90, $pdf->y() - 10, $v2, 8.5);
            $pdf->moveY(22);
        }

        $sections = [
            'Issue / Complaint Description' => (string) ($record->notes ?? '-'),
            'Contingency Plan' => (string) ($details['contingency_plan'] ?? '-'),
            'Root Cause Analysis' => (string) ($details['root_cause'] ?? '-'),
            'Corrective Action Suggested' => (string) ($details['corrective_action'] ?? '-'),
            'Effectiveness Check of Closed Complaint' => (string) ($details['effectiveness_summary'] ?? '-'),
        ];

        foreach ($sections as $heading => $body) {
            $pdf->ensureSpace(70);
            $pdf->rect($m, $pdf->y() + 4, $w, 56, null, '0.78 0.83 0.86');
            $pdf->text($m + 6, $pdf->y() - 10, $heading.':', 8.5, true, '0.06 0.16 0.22');
            $sy = $pdf->y() - 24;
            foreach (array_slice($pdf->wrapText($body, $w - 16, 8.5), 0, 3) as $line) {
                $pdf->text($m + 6, $sy, $line, 8.5);
                $sy -= 12;
            }
            $pdf->moveY(62);
        }

        $pdf->moveY(20);
        $pdf->text($m, $pdf->y(), 'Prepared By: '.(string) $record->name, 8.5, true);
        $pdf->text($m, $pdf->y(), 'Approved By: ________________________', 8.5, true, '0.07 0.17 0.23', 'right', $w);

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
