<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Department;
use App\Models\Order;
use App\Models\Plant;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LeaveStatusNotification;
use App\Services\DispatchStock;
use App\Services\InvoiceSummary;
use App\Services\OrderPlanner;
use App\Services\PlantForecast;
use App\Services\PlantScope;
use App\Services\RegisterExport;
use App\Services\RegisterFlow;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class RegisterController extends Controller
{
    protected const ENTRY = null;

    protected const VIEW = 'plant';

    private function nextReference(string $area): string
    {
        $highest = 0;
        // Deleted entries still reserve their references in the unique index.
        foreach (DB::table('entries')->where('area', $area)->select('ref')->cursor() as $row) {
            if (ctype_digit($row->ref) && strlen(ltrim($row->ref, '0')) <= 18) {
                $highest = max($highest, (int) $row->ref);
            }
        }

        return str_pad((string) ($highest + 1), 3, '0', STR_PAD_LEFT);
    }

    public function lookup(Request $request): JsonResponse
    {
        $data = $request->validate(['q' => 'nullable|string|max:100']);
        $search = $data['q'] ?? null;
        $query = RegisterExport::filteredQuery($request->user(), 'Overview', null, null, $search);
        if ($search === null || $search === '') {
            $query->where(function ($q): void {
                $q->where('e.status', 'Pending')->orWhere(function ($complaints): void {
                    $complaints->where('e.area', 'Complaints')->where('e.status', 'Open');
                });
            });
        }

        return response()->json($query->select('e.id', 'e.area', 'e.title', 'e.ref')->limit(10)->get())->header('Cache-Control', 'private, no-store');
    }

    public function screen(Request $r): View|\Symfony\Component\HttpFoundation\Response
    {
        $areas = array_keys(config('registers'));
        $roles = self::ROLES;
        $u = Auth::user();
        $first = ! User::exists();
        if (! $u) {
            return view('signin', compact('first', 'u'));
        }
        $allowed = array_values(array_filter($areas, fn (string $area): bool => $u->permits($area)));
        $menu = ['Overview', ...$allowed];
        if ($u->role === 'Admin') {
            $menu[] = 'Team';
        }
        $area = static::VIEW === 'modules.Team' ? 'Team' : (static::ENTRY ? (static::ENTRY)::AREA : $r->query('area', 'Overview'));
        abort_unless(in_array($area, $menu), 403);
        $q = PlantScope::entries(true)->join('users as u', 'u.id', '=', 'e.owner')->whereNull('e.deleted_at')->select('e.*', 'u.name');
        if (! in_array($u->role, ['Admin', 'HR'])) {
            $q->where(fn ($b) => $b->where('area', '!=', 'Leave')->orWhere('owner', $u->id));
        }
        $q->whereIn('e.area', $allowed);
        if ($area !== 'Overview') {
            $q->where('e.area', $area);
        }
        $counts = (clone $q)->select('status', DB::raw('count(*) as total'))->groupBy('status')->pluck('total', 'status');
        $series = [];
        $status = null;
        $orders = collect();
        $work = collect();
        $module = null;
        if ($area === 'Overview') {
            $orders = (clone $q)->where('e.area', 'Orders')->select('e.status', DB::raw('COUNT(*) as amount'))->groupBy('e.status')->pluck('amount', 'status');
            $work = (clone $q)->whereIn('e.area', ['Foundry', 'Machining', 'Quality'])->where('e.status', 'Open')->select('e.area', DB::raw('COUNT(*) as amount'))->groupBy('e.area')->pluck('amount', 'area');
            $today = now()->startOfDay();
            $daily = (clone $q)->whereBetween('e.created_at', [$today->copy()->subDays(56), $today->copy()->endOfDay()])
                ->select(DB::raw('DATE(e.created_at) as stamp'), DB::raw('COUNT(*) as total'))->groupBy('stamp')->pluck('total', 'stamp');
            $history = [];
            for ($i = 56; $i > 0; $i--) {
                $day = $today->copy()->subDays($i)->toDateString();
                if ($history !== [] || isset($daily[$day])) {
                    $history[] = (int) ($daily[$day] ?? 0);
                }
            }
            $forecast = PlantForecast::estimate($history);
            $priorities = (clone $q)->whereIn('e.area', ['Orders', 'Purchases', 'Production Plans', 'Foundry', 'Machining', 'Quality', 'Maintenance', 'Complaints', 'Dispatch', 'Leave'])
                ->whereIn('e.status', ['Open', 'Pending'])
                ->select('e.area', 'e.status', DB::raw('COUNT(*) as volume'), DB::raw('MIN(e.created_at) as oldest'))
                ->groupBy('e.area', 'e.status')->orderBy('oldest')->limit(3)->get();
            for ($i = 6; $i >= 0; $i--) {
                $date = $today->copy()->subDays($i)->toDateString();
                $series[$date] = $daily[$date] ?? 0;
            }
            if (in_array($r->query('module'), array_intersect($menu, $areas), true)) {
                $module = $r->query('module');
                $q->where('e.area', $module);
            }
            if (in_array($r->query('status'), ['Open', 'Closed', 'Pending', 'Approved', 'Rejected'], true)) {
                $status = $r->query('status');
                $q->where('e.status', $status);
            }
        }
        if (! in_array($area, ['Overview', 'Team'], true) && $r->query('mode', 'list') === 'list') {
            $states = $area === 'Leave' ? ['Pending', 'Approved', 'Rejected'] : ['Open', 'Closed'];
            if (in_array($r->query('status'), $states, true)) {
                $status = $r->query('status');
                $q->where('e.status', $status);
            }
        }
        $mode = $r->query('mode', 'list');
        $record = null;
        abort_unless($mode === 'list' || ($area !== 'Overview' && in_array($mode, ['new', 'view', 'edit', 'delete'], true)), 404);
        if ($mode === 'new') {
            abort_unless($u->permits($area, 'add'), 403);
        }
        if (in_array($mode, ['view', 'edit', 'delete'], true)) {
            $id = $r->integer('id');
            if ($area === 'Team') {
                $record = User::findOrFail($id);
                abort_if($mode === 'delete' && $record->is($u), 403);
            } else {
                $record = $q->where('e.id', $id)->first();
                abort_unless($record, 404);
                abort_if($mode !== 'view' && ! $u->canChangeEntry($record, $mode), 403);
            }
        }
        if ($mode === 'list' && $s = $r->query('q')) {
            $q->where(fn ($b) => $b->where('ref', 'like', "%$s%")->orWhere('title', 'like', "%$s%")->orWhere('name', 'like', "%$s%")
                ->when(! in_array($area, ['Overview', 'Team'], true), fn ($query) => $query->orWhere('e.details', 'like', "%$s%")));
        }
        if ($mode === 'list' && $r->has('paper')) {
            $page = $r->integer('paper');
            $template = config('paper')[$page] ?? null;
            abort_unless($template && ($template[0] === $area || ($area === 'Overview' && $u->role === 'Admin')), 403);
            [, $caption, $spec] = $template;
            $columns = array_map(fn (string $field): array => explode('=', $field), explode(',', $spec));
            $wide = count($columns) > 6 || in_array($page, [2, 8, 10, 15, 20, 22, 28, 29, 31, 32, 35, 38, 42], true);
            $single = in_array($page, [3, 4, 9, 12, 18, 19, 21, 23, 25, 26, 27, 30, 31, 33, 34, 35, 37, 40, 41, 42, 44, 45], true);
            $labels = match ($page) {
                27 => ['Chemical analysis', 'Heat No.', 'Date', '% C', '% Si', '% Mn', '% P', '% S', '% Cr', 'CE', 'Mechanical properties', 'Tensile', 'Hardness', 'Microstructure', 'Flake type', 'Pearlite', 'Ferrite', 'Cementite'],
                21 => ['Pig iron', 'Pig iron (kg)', 'Scrap', 'Reusable pig', 'Steel'],
                default => [],
            };
            $minimum = max(count($labels), $wide ? 10 : 16);
            $items = [];
            if ($area !== 'Overview' && ! $r->boolean('blank')) {
                if ($r->has('source')) {
                    $q->where('e.id', $r->integer('source'));
                }
                $items = $q->orderByDesc('e.day')->orderByDesc('e.id')->limit(501)->get()->all();
                abort_if(count($items) > 500, 422, 'Narrow the search to 500 records or fewer.');
                abort_if(! $items, 404, 'No matching records.');
            }
            $sheets = $items ? array_chunk($items, $single ? 1 : $minimum) : [[]];

            return view('paper', compact('page', 'caption', 'columns', 'area', 'wide', 'single', 'labels', 'minimum', 'sheets'));
        }
        if ($mode === 'list' && $r->query('export') === 'csv') {
            return DocumentController::csv($q, $area);
        }
        $rows = $q->orderByDesc('e.id')->simplePaginate(30)->withQueryString();
        $log = DB::table('history')->join('users', 'users.id', '=', 'history.user_id')->whereIn('entry_id', $rows->pluck('id'))->select('entry_id', 'name', 'action', 'history.created_at')->orderBy('history.id')->get()->groupBy('entry_id');

        $extra = $area === 'Overview' ? compact('forecast', 'priorities') : [];
        if ($area === 'Leave' && $mode === 'new') {
            $profiles = DB::table('employees')->where('user_id', $u->id)->where('plant_id', $u->plant_id)->where('status', 'Active')->limit(2)->get();
            $profile = $profiles->count() === 1 ? $profiles->first() : null;
            $extra['leaveDefaults'] = ['employee_code' => $profile?->employee_code, 'department' => $u->department?->name, 'designation' => $profile?->designation, 'contact_number' => $profile?->phone, 'emergency_contact' => $profile?->emergency_contact];
        }
        if ($mode === 'list') {
            $targets = match ($area) {
                'Orders' => ['Production Plans', 'Dispatch'],
                'Purchases' => ['Receipts'],
                'Production Plans' => ['Foundry'],
                'Foundry' => ['Machining'],
                'Machining' => ['Quality'],
                'Dispatch' => ['Stock Out', 'Returns'],
                'Receipts' => ['Stock In'],
                default => []
            };
            $targets = array_filter($targets, fn (string $target): bool => $u->permits($target));
            if ($targets) {
                $extra['progressTargets'] = $targets;
                $extra['progressRows'] = PlantScope::entries()->whereNull('deleted_at')->whereIn('source_id', $rows->pluck('id'))->whereIn('area', $targets)->groupBy('source_id', 'area')->selectRaw('source_id, area, SUM(qty) as completed')->get()->groupBy('source_id');
            }
        }
        if ($area === 'Team' && in_array($mode, ['new', 'edit'], true)) {
            $extra['plants'] = Plant::where('is_active', true)->orderBy('name')->get();
            $extra['departments'] = Department::where('is_active', true)->orderBy('name')->get();
        }
        if ($area === 'Invoices' && in_array($mode, ['new', 'edit'], true)) {
            if ($u->permits('Orders')) {
                $extra['invoiceOrders'] = Order::records()->orderByDesc('id')->get(['ref', 'title', 'qty', 'details']);
            }
            $extra['invoiceProducts'] = ! $u->permits('Products') ? collect() : collect(DB::table('products')->orderBy('name')->get(['sku', 'name', 'hsn_code', 'uom', 'unit_price'])->map(fn ($p) => [
                'name' => $p->name,
                'hsn' => $p->hsn_code ?? '7325',
                'unit' => $p->uom ?? 'pcs',
                'price' => $p->unit_price ?? '',
            ]))->merge(
                Product::records()->orderBy('title')->get(['title', 'details'])->map(fn ($p) => [
                    'name' => $p->title,
                    'hsn' => $p->details['hsn_code'] ?? '7325',
                    'unit' => $p->details['unit'] ?? 'pcs',
                    'price' => $p->details['unit_price'] ?? '',
                ])
            )->unique('name')->values();

            $extra['invoiceCustomers'] = ! $u->permits('Customers') ? collect() : collect(DB::table('customers')->orderBy('name')->get(['name', 'billing_address', 'phone', 'state_code', 'gstin', 'pan', 'payment_terms'])->map(fn ($c) => [
                'name' => $c->name,
                'address' => $c->billing_address ?? '',
                'phone' => $c->phone ?? '',
                'state' => $c->state_code ?? '',
                'gstin' => $c->gstin ?? '',
                'pan' => $c->pan ?? '',
                'terms' => $c->payment_terms ?? '',
            ]))->merge(
                Customer::records()->orderBy('title')->get(['title', 'details'])->map(fn ($c) => [
                    'name' => $c->title,
                    'address' => $c->details['address'] ?? '',
                    'phone' => $c->details['phone'] ?? '',
                    'state' => $c->details['state'] ?? '',
                    'gstin' => $c->details['gstin'] ?? '',
                    'pan' => $c->details['pan'] ?? '',
                    'terms' => '',
                ])
            )->unique('name')->values();
        }
        if ($area === 'Orders' && in_array($mode, ['new', 'edit'], true)) {
            $extra = app(OrderPlanner::class)->options($u, $record?->id);
        }
        if (in_array($area, ['Stock In', 'Stock Out'], true) && in_array($mode, ['new', 'edit'], true) && $u->permits('Products')) {
            $extra['stockParts'] = Product::records()->orderBy('title')->get(['ref', 'title'])
                ->toBase()
                ->merge(DB::table('products')->orderBy('sku')->get(['sku as ref', 'name as title']))
                ->merge(DB::table('erp_items')->orderBy('item_code')->get(['item_code as ref', 'name as title']))
                ->unique('ref')
                ->sortBy('ref')
                ->values();
        }

        if ($mode === 'new' && ! in_array($area, ['Team', 'Leave'], true)) {
            $extra['suggestedRef'] = $this->nextReference($area);
        }

        $extra += app(RegisterFlow::class)->display($u, $area, $mode, $record);

        return view(static::VIEW, $extra + compact('orders', 'work', 'module', 'series', 'status', 'mode', 'record', 'u', 'menu', 'area', 'rows', 'roles', 'counts', 'log'));

    }

    public const ROLES = ['Admin', 'Operations', 'HR', 'Employee'];

    public function save(Request $r, ?int $id = null): RedirectResponse
    {
        $automatic = $id === null && (! $r->filled('ref') || ($r->filled('suggested_ref') && $r->input('ref') === $r->input('suggested_ref')));

        return DB::transaction(function () use ($r, $id, $automatic) {
            $u = $r->user();
            $e = $id === null ? null : PlantScope::entries()->whereNull('deleted_at')->lockForUpdate()->find($id);
            if ($id !== null) {
                abort_unless($e, 404);
                abort_unless($u->canChangeEntry($e, $r->isMethod('delete') ? 'delete' : 'edit'), 403);
            }
            $area = $e?->area ?? (static::ENTRY ? (static::ENTRY)::AREA : $r->input('area'));
            if (static::ENTRY) {
                abort_unless($area === (static::ENTRY)::AREA, 404);
            }
            abort_unless(is_string($area) && isset(config('registers')[$area]), 422);
            $leave = $area === 'Leave';
            if (! $e) {
                abort_unless($u->permits($area, 'add'), 403);
            }
            $owner = $e?->owner ?? $u->id;
            $delete = $r->isMethod('delete');
            if ($e && DispatchStock::generated($e)) {
                throw ValidationException::withMessages(['ref' => 'Edit the linked dispatch to change this stock issue.']);
            }
            if ($e && DB::table('entries')->where('source_id', $id)->whereNull('deleted_at')->get()->contains(fn (object $child): bool => ! DispatchStock::generated($child)) && ($delete || $r->input('ref') !== $e->ref || (int) $r->input('qty') !== $e->qty)) {
                throw ValidationException::withMessages(['ref' => 'Linked records exist. Keep the original reference and quantity.']);
            }
            if ($delete) {
                DB::table('entries')->where('id', $id)->update(['deleted_at' => now(), 'updated_at' => now()]);
            } else {
                $rules = ['day' => 'required|date_format:Y-m-d', 'title' => $leave ? ['required', Rule::in(['Casual', 'Sick', 'Privilege', 'Unpaid'])] : 'required|string|max:140', 'notes' => 'nullable|string|max:1500'];
                if ($leave) {
                    $rules['until'] = 'required|date_format:Y-m-d|after_or_equal:day';
                } else {
                    if ($automatic) {
                        $r->merge(['ref' => $this->nextReference($area)]);
                    }
                    $rules['ref'] = ['required', 'string', 'max:60', Rule::unique('entries')->where('area', $area)->ignore($id)];
                    if (! in_array($area, ['Customers', 'Suppliers', 'Maintenance', 'Complaints'], true)) {
                        $rules['qty'] = 'required|integer|min:1|max:999999999';
                    }
                }
                $values = [];
                foreach (array_slice(config('registers')[$area], 1) as $field) {
                    $key = str_replace(' ', '_', strtolower($field));
                    $values[$key] = $field;
                    $rules[$key] = 'nullable|'.match ($field) {
                        'Email' => 'email|max:200','Due date' => 'date_format:Y-m-d','Unit price' => 'numeric|min:0',default => 'string|max:255'
                    };
                }
                $links = $area === 'Orders' ? app(OrderPlanner::class)->resolve($r, $e) : [];
                if ($area === 'Invoices') {
                    $rules['customer'] = 'required|string|max:140';
                    $rules['qty'] = 'required|integer|min:1|max:999999';
                    $rules['unit_price'] = 'required|numeric|decimal:0,2|min:0.01|max:9999999';
                    $rules['due_date'] = 'nullable|date_format:Y-m-d|after_or_equal:day';
                    $rules['order_reference'] = 'nullable|string|max:60';
                    unset($rules['total']);
                }
                if ($area === 'Dispatch') {
                    $links = app(RegisterFlow::class)->dispatchPart($r, $e);
                }
                $d = $r->validate($rules);
                if ($area === 'Orders') {
                    $existing = json_decode($e->details ?? '{}', true);
                    $allocation = $r->validate(['delivery_month' => 'nullable|date_format:Y-m',
                        'week_1' => 'nullable|integer|min:0|max:999999',
                        'week_2' => 'nullable|integer|min:0|max:999999',
                        'week_3' => 'nullable|integer|min:0|max:999999',
                        'week_4' => 'nullable|integer|min:0|max:999999']);
                    if (! $allocation && isset($existing['delivery_plan'])) {
                        $allocation = ['delivery_month' => $existing['delivery_month']];
                        foreach ($existing['delivery_plan'] as $index => $units) {
                            $allocation['week_'.($index + 1)] = $units;
                        }
                    }
                    $links += RegisterFlow::delivery($allocation, (int) $d['qty']);
                }
                $flow = app(RegisterFlow::class);
                $d += $flow->link($r, $area, $e, $d);
                if (! $e && $area === 'Orders' && $r->filled('lines')) {
                    $d['order_group'] = (string) Str::uuid();
                }
                if ($area === 'Invoices') {
                    $links = InvoiceSummary::capture($r, $d);
                }
                if ($e && $d['title'] !== $e->title && DB::table('entries')->where('source_id', $id)->whereNull('deleted_at')->exists()) {
                    throw ValidationException::withMessages(['title' => 'Keep the original item while linked records exist.']);
                }
                if (in_array($area, ['Customers', 'Suppliers', 'Maintenance', 'Complaints'], true) && ! $e) {
                    $d['qty'] = 1;
                }
                if ($area === 'Products' && $e && $e->ref !== $d['ref'] && PlantScope::entries()->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out'])->where('title', $e->ref)->exists()) {
                    throw ValidationException::withMessages(['ref' => 'Keep the existing product reference because stock movements use this SKU.']);
                }
                if ($area === 'Orders' && isset($d['unit_price'])) {
                    $links['line_total'] = RegisterFlow::total((string) $d['unit_price'], (int) $d['qty']);
                }
                if ($e && in_array($area, ['Leave', 'Complaints'], true)) {
                    $links += array_intersect_key(json_decode($e->details ?? '{}', true), array_flip(['decision_by', 'decision_at', 'decision_note']));
                }
                $d['details'] = json_encode($links + array_intersect_key($d, $values), JSON_THROW_ON_ERROR);
                $d = array_diff_key($d, $values);
                if ($leave) {
                    $d['ref'] = $e?->ref ?? 'LV-'.strtoupper(Str::random(8));
                    $d['qty'] = 1 + (int) Carbon::parse($d['day'])->diffInDays($d['until']);
                    if (PlantScope::entries()->whereNull('deleted_at')->where('area', 'Leave')->where('owner', $owner)->where('id', '!=', $id ?? 0)->where('status', '!=', 'Rejected')->where('day', '<=', $d['until'])->where('until', '>=', $d['day'])->exists()) {
                        throw ValidationException::withMessages(['day' => 'Overlapping leave dates.']);
                    }
                }
                $d['updated_at'] = now();
                if ($e) {
                    DB::table('entries')->where('id', $id)->update($d);
                } else {
                    if (isset($d['order_group'])) {
                        $flow->additional($r, $d, $d['order_group']);
                    }
                    $id = DB::table('entries')->insertGetId([...$d, 'area' => $area, 'owner' => $owner, 'plant_id' => $u->plant_id, 'status' => $leave ? 'Pending' : 'Open', 'created_at' => now()]);
                }
            }
            if ($area === 'Dispatch') {
                app(DispatchStock::class)->sync($id, $u, $delete, ! $e);
            }
            if (in_array($area, ['Stock In', 'Stock Out'])) {
                $negative = DB::table('entries')->select('title')->where('plant_id', $e ? $e->plant_id : $u->plant_id)->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out'])->whereIn('title', array_filter([$e?->title, $d['title'] ?? null], 'is_string'))->groupBy('title')->havingRaw("SUM(CASE WHEN area='Stock In' THEN qty ELSE -qty END)<0")->first();
                if ($negative) {
                    throw ValidationException::withMessages(['qty' => 'This change would make stock negative.']);
                }
            }
            $action = $delete ? 'Deleted' : ($e ? 'Updated' : 'Created');
            DB::table('history')->insert(['entry_id' => $id, 'user_id' => $u->id, 'action' => $action, 'created_at' => now()]);

            $subject = match ($area) {
                'Products', 'Customers', 'Suppliers', 'Orders', 'Purchases', 'Receipts', 'Returns', 'Complaints' => Str::singular($area),
                'Leave' => 'Leave request',
                default => $area.' entry',
            };
            $verb = $delete ? 'deleted' : ($e ? 'updated' : ($leave ? 'submitted' : 'added'));
            $label = $leave ? ($d['ref'] ?? $e->ref) : ($d['title'] ?? $e->title);

            if ($leave && ! $e && ! $delete) {
                try {
                    $ownerUser = User::query()->find($owner);
                    $approvers = User::query()->where('is_active', true)->where(fn ($q) => $q->where('role', 'Admin')->orWhere(fn ($hr) => $hr->where('role', 'HR')->where('plant_id', $u->plant_id)))->where('id', '!=', $owner)->get();
                    $recipients = $ownerUser ? $approvers->push($ownerUser)->unique('id') : $approvers;
                    if ($recipients->isNotEmpty()) {
                        $detailsArr = json_decode($d['details'], true) ?: [];
                        Notification::send($recipients, new LeaveStatusNotification(
                            event: 'submitted',
                            ref: (string) $d['ref'],
                            employeeName: (string) ($ownerUser?->name ?? $u->name),
                            leaveType: (string) $d['title'],
                            fromDate: (string) $d['day'],
                            toDate: (string) $d['until'],
                            days: (int) $d['qty'],
                            status: 'Pending',
                            actorName: (string) $u->name,
                            handoverTo: $detailsArr['handover_to'] ?? null,
                            notes: $d['notes'] ?? null,
                            entryId: (int) $id,
                        ));
                    }
                } catch (\Throwable $ex) {
                    report($ex);
                }
            }

            return redirect('/?area='.urlencode($area))->with('ok', $subject.' '.$verb.' - '.$label.($automatic && ! $leave ? ' ('.$d['ref'].')' : ''));
        }, attempts: 5);
    }

    public function export(Request $r): Response
    {
        $u = $r->user();
        $area = $r->query('area', 'Overview');
        abort_unless($area === 'Overview' || (isset(config('registers')[$area]) && $u->permits($area)), 403);

        $format = $r->query('format', 'csv');
        abort_unless(in_array($format, ['csv', 'excel', 'pdf', 'zip'], true), 404);

        if ($format === 'zip') {
            $binary = RegisterExport::toZip($u);
            $filename = 'satyam-erp-all-data-'.now()->format('Y-m-d').'.zip';

            return response($binary, 200, [
                'Content-Type' => 'application/zip',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $status = $r->query('status');
        $module = $r->query('module');
        $search = $r->query('q');
        $rows = RegisterExport::filteredQuery($u, $area, $status, $module, $search)->get();
        $slug = Str::slug($area ?: 'overview');

        if ($format === 'excel') {
            $xls = RegisterExport::toExcel($rows, $area);
            $filename = 'satyam-'.$slug.'-'.now()->format('Y-m-d').'.xls';

            return response($xls, 200, [
                'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        if ($format === 'pdf') {
            $pdf = RegisterExport::registerPdf($rows, $area, $status, $search);
            $filename = 'satyam-'.$slug.'-'.now()->format('Y-m-d').'.pdf';

            return response($pdf, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            ]);
        }

        $csv = RegisterExport::toCsv($rows, $area);
        $filename = 'satyam-'.$slug.'-'.now()->format('Y-m-d').'.csv';

        return response($csv, 200, [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
        ]);
    }

    public function downloadRecord(Request $r, int $id): Response
    {
        $u = $r->user();
        $query = PlantScope::entries(true)
            ->join('users as u', 'u.id', '=', 'e.owner')
            ->whereNull('e.deleted_at')
            ->where('e.id', $id)
            ->select('e.*', 'u.name');

        if (! in_array($u->role, ['Admin', 'HR'], true)) {
            $query->where(fn ($b) => $b->where('e.area', '!=', 'Leave')->orWhere('e.owner', $u->id));
        }

        $record = $query->first();
        abort_unless($record && $u->permits($record->area), 403);

        $details = json_decode($record->details ?? '{}', true) ?: [];
        $pdf = RegisterExport::recordPdf($record, $details, $record->area);
        $slug = Str::slug($record->area.'-'.$record->ref);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Satyam-'.$slug.'.pdf"',
        ]);
    }
}
