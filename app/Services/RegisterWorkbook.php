<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RegisterWorkbook
{
    public const FORMS = [
        'Customers' => ['601/3' => 'Customer feedback'],
        'Products' => ['603/3' => 'New product development'],
        'Stock In' => ['602/8' => 'Monthly material stock'],
        'Dispatch' => ['604/3' => 'Pre-dispatch inspection', '604/5' => 'Material certificate draft'],
        'Invoices' => ['604/3' => 'Pre-dispatch inspection'],
        'Returns' => ['604/10' => 'Rejection review'],
        'Leave' => ['600/6' => 'Leave application'],
        'Suppliers' => ['602/1' => 'Supplier registration'],
        'Purchases' => ['602/2' => 'Purchase requisition'],
        'Receipts' => ['602/6' => 'Goods receipt note', '604/11' => 'Incoming inspection'],
        'Stock Out' => ['602/5' => 'Material issue', '602/8' => 'Monthly material stock'],
        'Maintenance' => ['605/1' => 'Breakdown report'],
        'Complaints' => ['604/7' => 'Complaint register', '604/8' => 'CAPA (Old)', '604/9' => 'CAPA (New)'],
        'Foundry' => ['603/7' => 'Cupola heat', '603/12' => 'Induction heat'],
        'Machining' => ['604/14' => 'First piece inspection'],
        'Orders' => ['603/2' => 'Production vs dispatch'],
        'Production Plans' => ['603/1' => 'Plan vs achievement'],
        'Quality' => ['604/1' => 'Casting inspection'],
    ];

    public static function fill(int $entry, string $form, SourceWorkbook $book): array
    {
        $row = PlantScope::entries()->whereNull('deleted_at')->find($entry);
        abort_unless($row && isset(self::FORMS[$row->area][$form]), 404);
        $d = json_decode($row->details ?? '{}', true);
        $date = $row->day;
        $title = $row->title;
        $notes = $row->notes;
        $ref = $row->ref;
        $qty = $row->qty;
        $owner = DB::table('users')->where('id', $row->owner)->value('name');
        $values = match ($form) {
            '601/3' => ['A4' => $title],
            '603/3' => ['A5' => $ref, 'H5' => $date, 'A6' => $title, 'H6' => $d['material_grade'] ?? null],
            '602/8' => self::stock($row),
            '604/11' => ['A5' => $date, 'B5' => $title, 'C5' => $d['supplier'] ?? null, 'D5' => $ref, 'E5' => $qty, 'K5' => $notes],
            '604/10' => ['A5' => 1, 'B5' => $d['customer'] ?? null, 'C5' => $title],
            '604/3' => ['A3' => $d['customer'] ?? null, 'A5' => $title, 'F6' => $row->area === 'Invoices' ? $ref.' / '.$date : ($d['invoice_number'] ?? null)],
            '604/5' => ['A9' => $d['customer'] ?? null, 'A10' => $title, 'A14' => $qty, 'G13' => $d['invoice_number'] ?? null],
            '600/6' => ['E2' => $ref, 'A3' => $d['employee_code'] ?? null, 'E3' => substr($row->created_at, 0, 10), 'A4' => $owner, 'A5' => $d['department'] ?? null, 'D5' => $d['designation'] ?? null, 'A6' => "Leave duration: $date to $row->until", 'D6' => $qty, 'A7' => $notes ?: $title, 'A8' => $d['contact_number'] ?? null, 'C8' => $d['emergency_contact'] ?? null, 'A9' => $row->status === 'Approved' ? ($d['decision_by'] ?? null) : null],
            '602/1' => ['B3' => $title, 'B5' => $d['address'] ?? null, 'B9' => $d['contact_person'] ?? null, 'F9' => $d['phone'] ?? null, 'F10' => 'Email: '.($d['email'] ?? ''), 'B26' => $ref, 'B27' => $notes],
            '602/2' => ['A5' => $d['supplier'] ?? null, 'E5' => $ref, 'E6' => $date, 'A8' => 1, 'B8' => $title, 'D8' => $qty, 'G8' => $notes],
            '602/6' => ['A3' => $d['supplier'] ?? null, 'F3' => $ref, 'F4' => $date, 'A7' => 1, 'D7' => $title, 'E7' => $qty, 'H7' => $notes, 'A10' => $owner],
            '602/5' => ['E3' => $date, 'A5' => 1, 'B5' => $title, 'D5' => $qty, 'E5' => trim(($d['issued_to'] ?? '').' '.$notes), 'A16' => $owner],
            '605/1' => ['A3' => $ref, 'D3' => $date, 'A4' => $owner, 'A5' => $title, 'A7' => $d['fault'] ?? null, 'C15' => $d['technician'] ?? null, 'A45' => $notes],
            '604/7' => ['A5' => 1, 'B5' => $date, 'C5' => $d['customer'] ?? null, 'D5' => $ref, 'F5' => $d['item_number'] ?? null, 'G5' => $title, 'M5' => $notes],
            '604/8','604/9' => ['A4' => $date, 'F4' => $ref, 'A5' => $d['customer'] ?? null, 'A6' => $d['item_number'] ?? null, 'A7' => $title, 'A12' => $d['contingency_plan'] ?? null, 'A16' => $d['root_cause'] ?? null, 'A20' => $d['corrective_action'] ?? null, 'A24' => $d['implementation_date'] ?? null, 'A26' => $d['effective_date'] ?? null, ($form === '604/8' ? 'A30' : 'A31') => $d['effectiveness_summary'] ?? null, ($form === '604/8' ? 'A34' : 'A33') => trim($notes.' '.($d['decision_note'] ?? ''))],
            '603/7' => ['A3' => $date, 'K3' => $d['furnace'] ?? null, 'K4' => $title],
            '603/12' => ['M3' => $date, 'A5' => $title, 'D5' => $d['grade'] ?? null, 'L5' => $notes],
            '604/14' => ['A3' => $d['machine'] ?? null, 'F3' => $date, 'J3' => $d['shift'] ?? null, 'A4' => $d['operator'] ?? null, 'A5' => $d['operation'] ?? null],
            '604/1' => ['F3' => $date, 'F4' => $d['batch'] ?? null, 'A5' => $d['drawing_number'] ?? null, 'F6' => $qty],
            '603/2' => self::orders($row),
            '603/1' => self::plan($row, $d),
        };
        $changes = [];
        foreach ($book->cells as $line) {
            foreach ($line as [$cell,$label,$locked]) {
                if (! isset($values[$cell]) || $values[$cell] === '' || $locked) {
                    continue;
                }
                $prefix = trim($label);
                if (in_array($cell, ['A6', 'F10'], true) && in_array($form, ['600/6', '602/1'], true)) {
                    $prefix = '';
                }
                $changes[$cell] = trim($prefix.' '.$values[$cell]);
            }
        }
        $book->validateChanges($changes);

        return [$changes, $ref.' - '.self::FORMS[$row->area][$form]];
    }

    private static function stock(object $row): array
    {
        $start = substr($row->day, 0, 7).'-01';
        $end = date('Y-m-t', strtotime($start));
        $query = PlantScope::entries()->where('plant_id', $row->plant_id)->where('title', $row->title)->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out']);
        $opening = (clone $query)->where('day', '<', $start)->selectRaw("SUM(CASE WHEN area='Stock In' THEN qty ELSE -qty END) as balance")->value('balance') ?? 0;
        $movement = $query->whereBetween('day', [$start, $end])->groupBy('area')->selectRaw('area, SUM(qty) AS total')->pluck('total', 'area');
        $in = $movement['Stock In'] ?? 0;
        $out = $movement['Stock Out'] ?? 0;

        return ['C1' => substr($start, 0, 7), 'A6' => 1, 'B6' => $row->title, 'H6' => $opening, 'I6' => $in, 'J6' => $out, 'K6' => $opening + $in - $out];
    }

    private static function orders(object $row): array
    {
        $lines = PlantScope::entries()->where('area', 'Orders')->where('plant_id', $row->plant_id)->whereNull('deleted_at')
            ->when($row->order_group, fn ($q) => $q->where('order_group', $row->order_group), fn ($q) => $q->where('id', $row->id))->orderByRaw('CASE WHEN id = ? THEN 0 ELSE 1 END', [$row->id])->orderBy('id')->get();
        abort_if($lines->count() > 31, 422, 'Too many order lines for this sheet.');
        $shipped = PlantScope::entries()->where('plant_id', $row->plant_id)->where('area', 'Dispatch')->whereNull('deleted_at')->whereIn('source_id', $lines->pluck('id'))->groupBy('source_id')->selectRaw('source_id, SUM(qty) AS shipped')->pluck('shipped', 'source_id');
        $cells = [];
        foreach ($lines as $i => $line) {
            $d = json_decode($line->details ?? '{}', true);
            $sent = $shipped[$line->id] ?? 0;
            foreach (['A' => $i + 1, 'B' => $d['customer'] ?? '', 'C' => $line->title, 'D' => $line->qty, 'E' => $sent, 'F' => $line->qty ? round(100 * $sent / $line->qty, 2).'%' : '', 'G' => $line->qty - $sent] as $col => $value) {
                $cells[$col.($i + 8)] = $value;
            }
        }

        return $cells;
    }

    private static function plan(object $row, array $data): array
    {
        $actual = PlantScope::entries()->where('plant_id', $row->plant_id)->whereNull('deleted_at')->where('area', 'Foundry')->where('source_id', $row->id)->sum('qty');

        return ['A7' => 1, 'B7' => $row->title, 'K7' => $row->qty, 'L7' => $actual, 'M7' => $row->qty ? round(100 * $actual / $row->qty, 2).'%' : '', 'N7' => $data['good_casting_weight'] ?? null];
    }
}
