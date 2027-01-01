<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SheetMapping
{
    public const MONTHLY = ['Orders', 'Production Plans', 'Foundry', 'stock', 'Receipts', 'Complaints', 'Maintenance'];

    public const REPORTS = [
        '603/1' => ['Plan vs achievement', 'Production Plans', 7, 78, ['A' => 'serial', 'B' => 'title', 'K' => 'qty', 'L' => 'actual', 'M' => 'percent', 'N' => 'good_casting_weight']],
        '603/2' => ['Orders vs dispatch', 'Orders', 8, 38, ['A' => 'serial', 'B' => 'customer', 'C' => 'title', 'D' => 'qty', 'E' => 'actual', 'F' => 'percent', 'G' => 'balance']],
        '604/4' => ['Lab test register', 'Foundry', 5, 25, ['A' => 'day', 'B' => 'title', 'C' => 'grade']],
        '595/1' => ['Drawing register', 'Products', 6, 52, ['A' => 'serial', 'D' => 'title', 'F' => 'drawing_number', 'G' => 'revision', 'J' => 'ref']],
        '595/2' => ['Calibration register', 'erp_instruments', 4, 191, ['A' => 'serial', 'B' => 'name', 'C' => 'unique_no', 'D' => 'range_spec', 'E' => 'least_count', 'H' => 'frequency', 'J' => 'last_cal_date', 'K' => 'next_due_date', 'L' => 'status']],
        '596/1' => ['Machine register', 'erp_machines', 6, 285, ['A' => 'serial', 'B' => 'name', 'C' => 'code', 'E' => 'capacity', 'F' => 'location', 'G' => 'status']],
        '600/2' => ['Employee skill matrix (Old)', 'employees', 13, 26, ['A' => 'serial', 'B' => 'name']],
        '600/3' => ['Employee skill chart (New)', 'employees', 6, 25, ['A' => 'serial', 'B' => 'name', 'C' => 'designation']],
        '602/8' => ['Monthly stock by SKU', 'stock', 6, 30, ['A' => 'serial', 'B' => 'title', 'H' => 'opening', 'I' => 'incoming', 'J' => 'used', 'K' => 'closing']],
        '604/7' => ['Customer complaints', 'Complaints', 5, 15, ['A' => 'serial', 'B' => 'day', 'C' => 'customer', 'D' => 'ref', 'F' => 'item_number', 'G' => 'title', 'M' => 'notes']],
        '604/11' => ['Incoming inspection', 'Receipts', 5, 25, ['A' => 'day', 'B' => 'title', 'C' => 'supplier', 'D' => 'ref', 'E' => 'qty', 'K' => 'notes']],
        '605/3' => ['Breakdown register', 'Maintenance', 6, 31, ['A' => 'serial', 'B' => 'title', 'D' => 'day', 'F' => 'fault', 'H' => 'notes']],
    ];

    public static function generate(SourceWorkbook $book, string $form, ?int $plant, string $month, int $page, ?int $department): array
    {
        [$label,$source,$start,$end,$fields] = self::REPORTS[$form];
        $location = $plant === null ? 'Unassigned' : DB::table('plants')->where('id', $plant)->value('code');
        abort_unless($location, 404);
        $capacity = $end - $start + 1;
        $first = $month.'-01';
        $last = date('Y-m-t', strtotime($first));
        $headers = [];
        if ($source === 'stock') {
            $query = PlantScope::entries()->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out'])->where('day', '<=', $last)->groupBy('title')->orderBy('title')
                ->select('title')->selectRaw("SUM(CASE WHEN day < ? THEN CASE WHEN area='Stock In' THEN qty ELSE -qty END ELSE 0 END) AS opening,
                SUM(CASE WHEN day >= ? AND area='Stock In' THEN qty ELSE 0 END) AS incoming,
                SUM(CASE WHEN day >= ? AND area='Stock Out' THEN qty ELSE 0 END) AS used", [$first, $first, $first]);
            $headers = ['C1' => 'Material Stock Register - '.$month];
        } elseif ($source === 'employees') {
            $query = DB::table('employees')->where('status', 'Active')->where('department_id', $department)->orderBy('name')->orderBy('id');
            $name = $department ? DB::table('departments')->where('id', $department)->value('name') : 'Unassigned';
            $headers = $form === '600/3' ? ['C3' => $name] : ['K3' => 'Dept. '.$name];
        } elseif (str_starts_with($source, 'erp_')) {
            $query = DB::table($source)->orderBy('name')->orderBy('id');
        } else {
            $query = PlantScope::entries()->whereNull('deleted_at')->where('area', $source)->orderBy('day')->orderBy('id');
            if ($source === 'Orders') {
                $query->where(function ($orders) use ($first, $last, $month, $plant): void {
                    $orders->whereBetween('day', [$first, $last])->orWhere('details->delivery_month', $month)
                        ->orWhereIn('id', PlantScope::entries()->select('source_id')->where('area', 'Dispatch')->whereNull('deleted_at')->where('plant_id', $plant)->whereBetween('day', [$first, $last]));
                });
            } elseif (in_array($source, self::MONTHLY, true)) {
                $query->whereBetween('day', [$first, $last]);
            }
        }
        $query->where('plant_id', $plant);
        $records = $query->simplePaginate($capacity, ['*'], 'batch', $page);
        if ($records->isEmpty()) {
            throw ValidationException::withMessages(['plant' => 'No matching records for this selection.']);
        }
        $totals = [];
        if (in_array($source, ['Orders', 'Production Plans'], true)) {
            $totals = PlantScope::entries()->whereNull('deleted_at')->where('plant_id', $plant)
                ->whereIn('source_id', $records->pluck('id'))->where('area', $source === 'Orders' ? 'Dispatch' : 'Foundry')
                ->where('day', '<=', $last)->groupBy('source_id', 'day')->selectRaw('source_id,day,SUM(qty) AS actual')->get()->groupBy('source_id');
            if ($source === 'Production Plans') {
                $headers['N3'] = 'Month - '.$month;
            }
        }
        $changes = $headers;
        foreach ($book->cells as $r => $cells) {
            if ($r < $start || $r > $end) {
                continue;
            }
            foreach ($cells as $col => [$ref,$value,$locked]) {
                if (! $locked && $value !== '' && ! ($form === '600/3' && $col >= 22)) {
                    $changes[$ref] = '';
                }
            }
        }
        foreach ($records as $i => $record) {
            $data = (array) $record + json_decode($record->details ?? '{}', true);
            $data['serial'] = ($page - 1) * $capacity + $i + 1;
            $data['location'] = $location;
            $data['frequency'] = ($record->calibration_freq_days ?? 0).' days';
            if ($source === 'stock') {
                $data['closing'] = $record->opening + $record->incoming - $record->used;
            }
            if (in_array($source, ['Orders', 'Production Plans'], true)) {
                $daily = $totals->get($record->id, collect());
                $data['actual'] = $daily->sum('actual');
                if ($source === 'Orders') {
                    $buckets = [0, 0, 0, 0];
                    foreach ($daily as $day) {
                        if ($day->day >= $first) {
                            $buckets[intdiv((int) substr($day->day, 8, 2) - 1, 8)] += $day->actual;
                        }
                    }
                    foreach (['R', 'T', 'V', 'X'] as $j => $column) {
                        $changes[$column.($start + $i)] = (string) $buckets[$j];
                        if (($data['delivery_month'] ?? null) === $month) {
                            $changes[['Q', 'S', 'U', 'W'][$j].($start + $i)] = (string) $data['delivery_plan'][$j];
                        }
                    }
                }
                $data['balance'] = $record->qty - $data['actual'];
                $data['percent'] = $record->qty > 0 ? round(100 * $data['actual'] / $record->qty, 2).'%' : '';
            }
            foreach ($fields as $col => $key) {
                if (isset($data[$key])) {
                    $changes[$col.($start + $i)] = (string) $data[$key];
                }
            }
        }
        $book->validateChanges($changes);
        $period = in_array($source, self::MONTHLY, true) ? ' '.$month : '';

        return [$changes, $label.' - '.$location.$period.' #'.$page, $records->hasMorePages()];
    }
}
