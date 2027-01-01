<?php

namespace App\Http\Controllers\Erp;

use App\Http\Controllers\Controller;
use App\Models\ErpCustomerAlias;
use App\Models\ErpDefectType;
use App\Models\ErpHeatRecord;
use App\Models\ErpImportBatch;
use App\Models\ErpInstrument;
use App\Models\ErpItem;
use App\Models\ErpJobCard;
use App\Models\ErpMachine;
use App\Models\ErpRejection;
use App\Models\ErpStockMovement;
use App\Models\Plant;
use App\Services\AuditLogger;
use App\Services\ExcelImportService;
use App\Services\PlantScope;
use App\Services\RegisterExport;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class OperationsController extends Controller
{
    private function authorizeOps(Request $request): void
    {
        abort_unless(in_array($request->user()?->role, ['Admin', 'Operations'], true), 403);
        if ($request->user()->role === 'Operations') {
            $plant = $request->user()->plant_id;
            abort_unless($plant && Plant::whereKey($plant)->where('is_active', true)->exists(), 403);
            if ($request->isMethod('post')) {
                foreach (['plant_id' => 'plants', 'machine_id' => 'erp_machines', 'heat_record_id' => 'erp_heat_records'] as $key => $table) {
                    if ($request->filled($key)) {
                        abort_unless(DB::table($table)->where('id', $request->integer($key))->where($key === 'plant_id' ? 'id' : 'plant_id', $plant)->exists(), 403);
                    }
                }
            }
        }
    }

    public function masters(Request $request): View
    {
        $this->authorizeOps($request);
        $tab = $request->query('tab', 'items');
        $plants = Plant::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('id', $plant))->where('is_active', true)->orderBy('code')->get();
        $items = ErpItem::query()->with('aliases')->orderBy('item_code')->paginate(15, ['*'], 'items_page')->withQueryString();
        $allItems = ErpItem::query()->orderBy('item_code')->get(['id', 'item_code', 'name']);
        $machines = ErpMachine::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->with('plant:id,code')->orderBy('code')->get();
        $instruments = ErpInstrument::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->with('plant:id,code')->orderBy('next_due_date')->get();
        $defects = ErpDefectType::query()->orderBy('stage')->orderBy('code')->get();

        $customers = DB::table('customers')->pluck('name')
            ->merge(PlantScope::entries()->whereNull('deleted_at')->where('area', 'Customers')->pluck('title'))
            ->filter()->unique()->sort()->values();

        $grades = collect(['FG 150', 'FG 200', 'FG 260', 'EN-GJL-200', 'SG 400/12', 'SG 500/7'])
            ->merge(ErpItem::query()->whereNotNull('material_grade')->pluck('material_grade'))
            ->merge(DB::table('products')->whereNotNull('material_grade')->pluck('material_grade'))
            ->filter()->unique()->values();

        $frameSizes = collect(['80', '90', '100', '112', '132', '160', '180', '200', '225', '250', '280', '315', '550', '715', '870'])
            ->merge(ErpItem::query()->whereNotNull('frame_size')->pluck('frame_size'))
            ->filter()->unique()->values();

        $hsnCodes = collect(['7325', '7326', '8483', '8503'])
            ->merge(ErpItem::query()->whereNotNull('hsn_code')->pluck('hsn_code'))
            ->filter()->unique()->values();

        return view('modules.erp.masters', compact('tab', 'plants', 'items', 'allItems', 'machines', 'instruments', 'defects', 'customers', 'grades', 'frameSizes', 'hsnCodes'));
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $data = $request->validate([
            'item_code' => ['required', 'string', 'max:60', Rule::unique('erp_items', 'item_code')],
            'name' => ['required', 'string', 'max:140'],
            'frame_size' => ['nullable', 'string', 'max:60'],
            'material_grade' => ['nullable', 'string', 'max:60'],
            'casting_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'machining_weight_kg' => ['nullable', 'numeric', 'min:0'],
            'uom' => ['nullable', 'string', 'max:20'],
            'hsn_code' => ['nullable', 'string', 'max:20'],
            'drawing_no' => ['nullable', 'string', 'max:80'],
            'revision_no' => ['nullable', 'string', 'max:20'],
        ]);

        $item = ErpItem::query()->create($data + ['is_active' => true]);
        AuditLogger::log('Masters.Items', $item->id, 'Created', null, $item->toArray());

        return redirect()->route('erp.masters.index', ['tab' => 'items'])->with('ok', 'Item created: '.$item->item_code);
    }

    public function storeAlias(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $data = $request->validate([
            'item_id' => ['required', 'exists:erp_items,id'],
            'customer_name' => ['required', 'string', 'max:140'],
            'customer_part_code' => ['required', 'string', 'max:60'],
        ]);

        if (ErpCustomerAlias::query()->where('customer_name', $data['customer_name'])->where('customer_part_code', $data['customer_part_code'])->exists()) {
            throw ValidationException::withMessages(['customer_part_code' => 'Alias already exists for this customer.']);
        }

        $alias = ErpCustomerAlias::query()->create($data);
        AuditLogger::log('Masters.Aliases', $alias->id, 'Created', null, $alias->toArray());

        return redirect()->route('erp.masters.index', ['tab' => 'items'])->with('ok', 'Customer part alias linked.');
    }

    public function storeMachine(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $data = $request->validate([
            'plant_id' => ['required', 'exists:plants,id'],
            'code' => ['required', 'string', 'max:40', Rule::unique('erp_machines', 'code')],
            'name' => ['required', 'string', 'max:120'],
            'machine_type' => ['required', 'string', 'max:60'],
            'capacity' => ['nullable', 'string', 'max:60'],
        ]);

        $machine = ErpMachine::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->create($data + ['status' => 'Active']);
        AuditLogger::log('Masters.Machines', $machine->id, 'Created', null, $machine->toArray());

        return redirect()->route('erp.masters.index', ['tab' => 'machines'])->with('ok', 'Machine added: '.$machine->code);
    }

    public function storeInstrument(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $data = $request->validate([
            'plant_id' => ['required', 'exists:plants,id'],
            'unique_no' => ['required', 'string', 'max:60', Rule::unique('erp_instruments', 'unique_no')],
            'name' => ['required', 'string', 'max:140'],
            'range_spec' => ['nullable', 'string', 'max:80'],
            'least_count' => ['nullable', 'string', 'max:40'],
            'calibration_freq_days' => ['required', 'integer', 'min:1', 'max:3650'],
            'last_cal_date' => ['required', 'date_format:Y-m-d'],
        ]);

        $nextDue = Carbon::parse($data['last_cal_date'])->addDays((int) $data['calibration_freq_days'])->toDateString();
        $instrument = ErpInstrument::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->create($data + [
            'next_due_date' => $nextDue,
            'status' => $nextDue < now()->toDateString() ? 'Overdue' : 'Active',
        ]);
        AuditLogger::log('Masters.Instruments', $instrument->id, 'Created', null, $instrument->toArray());

        return redirect()->route('erp.masters.index', ['tab' => 'instruments'])->with('ok', 'Instrument added: '.$instrument->unique_no);
    }

    public function imports(Request $request): View
    {
        $this->authorizeOps($request);
        $batches = ErpImportBatch::query()->when(PlantScope::assigned(), fn ($q) => $q->where('imported_by', $request->user()->id))->with('user:id,name')->latest('id')->paginate(15);

        return view('modules.erp.import', compact('batches'));
    }

    public function runImport(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $request->validate([
            'module' => ['required', Rule::in(['items', 'aliases'])],
            'file' => ['required', 'file', 'mimes:csv,txt,xlsx', 'max:10240'],
        ]);

        $batch = $request->input('module') === 'items'
            ? ExcelImportService::importItems($request->file('file'), (int) $request->user()->id)
            : ExcelImportService::importAliases($request->file('file'), (int) $request->user()->id);

        AuditLogger::log('Import', $batch->id, 'Executed', null, [
            'module' => $batch->module,
            'imported' => $batch->imported_rows,
            'skipped' => $batch->skipped_rows,
            'failed' => $batch->failed_rows,
        ]);

        return back()->with('ok', "Import finished: {$batch->imported_rows} imported, {$batch->skipped_rows} skipped, {$batch->failed_rows} failed.");
    }

    public function stockLedger(Request $request): View
    {
        $this->authorizeOps($request);
        $plants = Plant::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('id', $plant))->where('is_active', true)->orderBy('code')->get();
        $items = ErpItem::query()->orderBy('item_code')->get();

        $balances = DB::table('erp_stock_movements as m')->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('m.plant_id', $plant))
            ->join('erp_items as i', 'i.id', '=', 'm.item_id')
            ->groupBy('i.id', 'i.item_code', 'i.name')
            ->selectRaw("
                i.id, i.item_code, i.name,
                SUM(CASE WHEN m.location_stage='Foundry' THEN (CASE WHEN m.direction='IN' THEN m.qty ELSE -m.qty END) ELSE 0 END) AS foundry_qty,
                SUM(CASE WHEN m.location_stage='MachineShop' THEN (CASE WHEN m.direction='IN' THEN m.qty ELSE -m.qty END) ELSE 0 END) AS machining_qty,
                SUM(CASE WHEN m.location_stage='RFD' THEN (CASE WHEN m.direction='IN' THEN m.qty ELSE -m.qty END) ELSE 0 END) AS rfd_qty,
                SUM(CASE WHEN m.location_stage='QCHold' THEN (CASE WHEN m.direction='IN' THEN m.qty ELSE -m.qty END) ELSE 0 END) AS hold_qty
            ")
            ->orderBy('i.item_code')
            ->get();

        $movements = ErpStockMovement::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->with(['plant:id,code', 'item:id,item_code,name'])->latest('id')->paginate(20);

        return view('modules.erp.stock-ledger', compact('plants', 'items', 'balances', 'movements'));
    }

    public function storeStockMovement(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $data = $request->validate([
            'plant_id' => ['required', 'exists:plants,id'],
            'item_id' => ['required', 'exists:erp_items,id'],
            'location_stage' => ['required', Rule::in(['Foundry', 'MachineShop', 'RFD', 'InTransit', 'QCHold', 'Scrap'])],
            'direction' => ['required', Rule::in(['IN', 'OUT', 'TRANSFER'])],
            'to_stage' => ['exclude_unless:direction,TRANSFER', 'required', 'different:location_stage', Rule::in(['Foundry', 'MachineShop', 'RFD', 'InTransit', 'QCHold', 'Scrap'])],
            'qty' => ['required', 'integer', 'min:1', 'max:9999999'],
            'reference_no' => ['nullable', 'string', 'max:60'],
            'source_type' => ['nullable', 'string', 'max:40'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () use ($data, $request): void {
            ErpItem::query()->lockForUpdate()->findOrFail($data['item_id']);
            $destination = $data['to_stage'] ?? null;
            unset($data['to_stage']);
            if ($destination) {
                $data['direction'] = 'OUT';
                $data['source_type'] = 'StageTransfer';
                $data['reference_no'] ??= 'TX-'.Str::uuid();
            }
            if ($data['direction'] === 'OUT') {
                $current = (int) ErpStockMovement::query()
                    ->where('plant_id', $data['plant_id'])
                    ->where('item_id', $data['item_id'])
                    ->where('location_stage', $data['location_stage'])
                    ->lockForUpdate()
                    ->selectRaw("COALESCE(SUM(CASE WHEN direction='IN' THEN qty ELSE -qty END), 0) as bal")
                    ->value('bal');

                if ($current - (int) $data['qty'] < 0) {
                    throw ValidationException::withMessages(['qty' => "Insufficient {$data['location_stage']} stock (Available: {$current})."]);
                }
            }

            $move = ErpStockMovement::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->create($data + ['created_by' => $request->user()->id]);
            AuditLogger::log('StockLedger', $move->id, $data['direction'], null, $move->toArray());
            if ($destination) {
                $receipt = ErpStockMovement::create(array_replace($data, ['direction' => 'IN', 'location_stage' => $destination, 'created_by' => $request->user()->id]));
                AuditLogger::log('StockLedger', $receipt->id, 'IN', null, $receipt->toArray() + ['paired_out_id' => $move->id]);
            }
        });

        return back()->with('ok', 'Stock movement posted.');
    }

    public function production(Request $request): View
    {
        $this->authorizeOps($request);
        $plants = Plant::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('id', $plant))->where('is_active', true)->orderBy('code')->get();
        $items = ErpItem::query()->orderBy('item_code')->get();
        $machines = ErpMachine::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->where('status', 'Active')->orderBy('code')->get();
        $heats = ErpHeatRecord::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->with(['plant:id,code', 'item:id,item_code,name'])->latest('id')->paginate(10, ['*'], 'heats_page')->withQueryString();
        $allHeats = ErpHeatRecord::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->latest('id')->limit(50)->get(['id', 'heat_no', 'material_grade']);
        $jobs = ErpJobCard::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->whereHas('machine', fn ($b) => $b->where('plant_id', $plant)))->with(['machine:id,code,name', 'item:id,item_code,name', 'heat:id,heat_no'])->latest('id')->paginate(10, ['*'], 'jobs_page')->withQueryString();
        $grades = collect(['FG 150', 'FG 200', 'FG 260', 'EN-GJL-200', 'SG 400/12', 'SG 500/7'])
            ->merge(ErpItem::query()->whereNotNull('material_grade')->pluck('material_grade'))
            ->filter()->unique()->values();

        return view('modules.erp.production', compact('plants', 'items', 'machines', 'heats', 'allHeats', 'jobs', 'grades'));
    }

    public function storeHeat(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $data = $request->validate([
            'plant_id' => ['required', 'exists:plants,id'],
            'item_id' => ['required', 'exists:erp_items,id'],
            'heat_no' => ['required', 'string', 'max:60', Rule::unique('erp_heat_records', 'heat_no')],
            'furnace' => ['required', Rule::in(['Induction', 'Cupola-Shapar', 'Cupola-Aji', 'NoBake', 'GSP'])],
            'heat_date' => ['required', 'date_format:Y-m-d'],
            'shift' => ['required', Rule::in(['Day', 'Night', 'Shift A', 'Shift B'])],
            'material_grade' => ['required', 'string', 'max:60'],
            'charge_weight_kg' => ['required', 'numeric', 'min:0'],
            'tapping_temp' => ['nullable', 'integer', 'min:500', 'max:2000'],
            'lab_status' => ['required', Rule::in(['Pending', 'Passed', 'Failed'])],
            'poured_qty' => ['required', 'integer', 'min:0'],
            'good_qty' => ['required', 'integer', 'min:0'],
            'rejected_qty' => ['required', 'integer', 'min:0'],
        ]);

        if (($data['good_qty'] + $data['rejected_qty']) > $data['poured_qty']) {
            throw ValidationException::withMessages(['good_qty' => 'Good + Rejected cannot exceed Poured quantity.']);
        }

        DB::transaction(function () use ($data, $request): void {
            $heat = ErpHeatRecord::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->create($data + ['created_by' => $request->user()->id]);
            if ($heat->good_qty > 0) {
                ErpStockMovement::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->create([
                    'plant_id' => $heat->plant_id,
                    'item_id' => $heat->item_id,
                    'location_stage' => 'Foundry',
                    'direction' => 'IN',
                    'qty' => $heat->good_qty,
                    'reference_no' => $heat->heat_no,
                    'source_type' => 'HeatPouring',
                    'created_by' => $request->user()->id,
                ]);
            }
            AuditLogger::log('Foundry.Heat', $heat->id, 'Created', null, $heat->toArray());
        });

        return back()->with('ok', 'Heat record logged: '.$data['heat_no']);
    }

    public function storeJobCard(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $data = $request->validate([
            'job_no' => ['required', 'string', 'max:60', Rule::unique('erp_job_cards', 'job_no')],
            'heat_record_id' => ['nullable', 'exists:erp_heat_records,id'],
            'machine_id' => ['required', 'exists:erp_machines,id'],
            'item_id' => ['required', 'exists:erp_items,id'],
            'job_date' => ['required', 'date_format:Y-m-d'],
            'shift' => ['required', Rule::in(['Day', 'Night', 'Shift A', 'Shift B'])],
            'operation_type' => ['required', Rule::in(['R', 'F'])],
            'cycle_time_min' => ['nullable', 'numeric', 'min:0'],
            'std_qty' => ['required', 'integer', 'min:0'],
            'actual_qty' => ['required', 'integer', 'min:0'],
            'rework_qty' => ['nullable', 'integer', 'min:0'],
            'cr_qty' => ['nullable', 'integer', 'min:0'],
            'mr_qty' => ['nullable', 'integer', 'min:0'],
            'downtime_hrs' => ['nullable', 'numeric', 'min:0'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        if (! empty($data['heat_record_id'])) {
            $machine = ErpMachine::findOrFail($data['machine_id']);
            if (! ErpHeatRecord::whereKey($data['heat_record_id'])->where('item_id', $data['item_id'])->where('plant_id', $machine->plant_id)->exists()) {
                throw ValidationException::withMessages(['heat_record_id' => 'Machine plant and item must match the heat.']);
            }
        }
        $job = ErpJobCard::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->whereHas('machine', fn ($b) => $b->where('plant_id', $plant)))->create($data + ['created_by' => $request->user()->id]);
        AuditLogger::log('Machining.JobCard', $job->id, 'Created', null, $job->toArray());

        return back()->with('ok', 'Job card logged: '.$job->job_no);
    }

    public function quality(Request $request): View
    {
        $this->authorizeOps($request);
        $items = ErpItem::query()->orderBy('item_code')->get();
        $heats = ErpHeatRecord::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->latest('id')->limit(50)->get(['id', 'heat_no']);
        $defects = ErpDefectType::query()->orderBy('stage')->orderBy('code')->get();
        $rejections = ErpRejection::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->whereHas('heat', fn ($b) => $b->where('plant_id', $plant)))->with(['item:id,item_code,name', 'defect:id,code,name', 'heat:id,heat_no'])->latest('id')->paginate(20);

        return view('modules.erp.quality', compact('items', 'heats', 'defects', 'rejections'));
    }

    public function storeRejection(Request $request): RedirectResponse
    {
        $this->authorizeOps($request);
        $data = $request->validate([
            'item_id' => ['required', 'exists:erp_items,id'],
            'heat_record_id' => ['nullable', 'exists:erp_heat_records,id'],
            'defect_type_id' => ['required', 'exists:erp_defect_types,id'],
            'rejection_date' => ['required', 'date_format:Y-m-d'],
            'stage' => ['required', Rule::in(['Foundry', 'Machining', 'Outsource', 'CustomerReturn'])],
            'prod_qty' => ['required', 'integer', 'min:1'],
            'rej_qty' => ['required', 'integer', 'min:1'],
            'remarks' => ['nullable', 'string', 'max:255'],
        ]);

        if (PlantScope::assigned() && empty($data['heat_record_id'])) {
            throw ValidationException::withMessages(['heat_record_id' => 'Choose the heat for your plant.']);
        }
        if (! empty($data['heat_record_id']) && ! ErpHeatRecord::whereKey($data['heat_record_id'])->where('item_id', $data['item_id'])->exists()) {
            throw ValidationException::withMessages(['heat_record_id' => 'The heat does not match this item.']);
        }
        if ($data['rej_qty'] > $data['prod_qty']) {
            throw ValidationException::withMessages(['rej_qty' => 'Rejected quantity cannot exceed Produced quantity.']);
        }

        $item = ErpItem::query()->findOrFail($data['item_id']);
        $okQty = $data['prod_qty'] - $data['rej_qty'];
        $rejPct = round(($data['rej_qty'] / $data['prod_qty']) * 100, 2);
        $rejWeight = round($data['rej_qty'] * (float) $item->casting_weight_kg, 3);

        $rej = ErpRejection::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->whereHas('heat', fn ($b) => $b->where('plant_id', $plant)))->create($data + [
            'ok_qty' => $okQty,
            'rej_pct' => $rejPct,
            'rej_weight_kg' => $rejWeight,
            'created_by' => $request->user()->id,
        ]);
        AuditLogger::log('Quality.Rejection', $rej->id, 'Created', null, $rej->toArray());

        return back()->with('ok', "Rejection recorded ({$rejPct}% / {$rejWeight} kg).");
    }

    public function analytics(Request $request): View
    {
        $this->authorizeOps($request);

        $prodSum = (int) ErpRejection::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->whereHas('heat', fn ($b) => $b->where('plant_id', $plant)))->sum('prod_qty');
        $rejSum = (int) ErpRejection::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->whereHas('heat', fn ($b) => $b->where('plant_id', $plant)))->sum('rej_qty');
        $totalPoured = (int) ErpHeatRecord::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->sum('poured_qty');
        $totalGood = (int) ErpHeatRecord::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->sum('good_qty');

        $kpis = [
            'open_orders' => PlantScope::entries()->whereNull('deleted_at')->where('area', 'Orders')->where('status', 'Open')->count(),
            'open_complaints' => PlantScope::entries()->whereNull('deleted_at')->where('area', 'Complaints')->where('status', 'Open')->count(),
            'pending_leave' => PlantScope::entries()->whereNull('deleted_at')->where('area', 'Leave')->where('status', 'Pending')->count(),
            'total_poured' => $totalPoured,
            'foundry_yield_pct' => $totalPoured > 0 ? round(($totalGood / $totalPoured) * 100, 2) : 0.0,
            'rejection_pct' => $prodSum > 0 ? round(($rejSum / $prodSum) * 100, 2) : 0.0,
            'calibration_due' => ErpInstrument::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->whereDate('next_due_date', '<=', now()->addDays(30)->toDateString())->count(),
            'stock_total' => (int) ErpStockMovement::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->whereIn('location_stage', ['Foundry', 'MachineShop', 'RFD'])->selectRaw("COALESCE(SUM(CASE WHEN direction='IN' THEN qty ELSE -qty END), 0) as bal")->value('bal'),
        ];

        $topDefects = DB::table('erp_rejections as r')->when(PlantScope::assigned(), fn ($q, $plant) => $q->whereIn('r.heat_record_id', DB::table('erp_heat_records')->where('plant_id', $plant)->select('id')))
            ->join('erp_defect_types as d', 'd.id', '=', 'r.defect_type_id')
            ->groupBy('d.code', 'd.name')
            ->selectRaw('d.code, d.name, SUM(r.rej_qty) as total_rej, SUM(r.rej_weight_kg) as total_wt')
            ->orderByDesc('total_rej')
            ->limit(8)
            ->get();

        return view('modules.erp.analytics', compact('kpis', 'topDefects'));
    }

    public function downloadHeatPdf(Request $request): Response
    {
        $this->authorizeOps($request);
        $heats = ErpHeatRecord::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('plant_id', $plant))->with('item:id,name')->latest('id')->get();
        $pdf = RegisterExport::heatLogPdf($heats);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Satyam-SMR-PROD-07-Melting-Log.pdf"',
        ]);
    }

    public function downloadRejectionPdf(Request $request): Response
    {
        $this->authorizeOps($request);
        $rejections = ErpRejection::query()->when(PlantScope::assigned(), fn ($q, $plant) => $q->whereHas('heat', fn ($b) => $b->where('plant_id', $plant)))->with(['item:id,name', 'defect:id,code,name'])->latest('id')->get();
        $pdf = RegisterExport::rejectionReportPdf($rejections);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Satyam-SMR-QC-09-Rejection-Report.pdf"',
        ]);
    }

    public function downloadStockPdf(Request $request): Response
    {
        $this->authorizeOps($request);
        $balances = DB::table('erp_stock_movements as m')->when(PlantScope::assigned(), fn ($q, $plant) => $q->where('m.plant_id', $plant))
            ->join('erp_items as i', 'i.id', '=', 'm.item_id')
            ->groupBy('i.id', 'i.item_code', 'i.name')
            ->selectRaw("
                i.id, i.item_code, i.name,
                SUM(CASE WHEN m.location_stage='Foundry' THEN (CASE WHEN m.direction='IN' THEN m.qty ELSE -m.qty END) ELSE 0 END) AS foundry_qty,
                SUM(CASE WHEN m.location_stage='MachineShop' THEN (CASE WHEN m.direction='IN' THEN m.qty ELSE -m.qty END) ELSE 0 END) AS machining_qty,
                SUM(CASE WHEN m.location_stage='RFD' THEN (CASE WHEN m.direction='IN' THEN m.qty ELSE -m.qty END) ELSE 0 END) AS rfd_qty
            ")
            ->orderBy('i.item_code')
            ->get();
        $pdf = RegisterExport::stockSheetPdf($balances);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Satyam-SMR-PROD-02-Stock-Sheet.pdf"',
        ]);
    }
}
