<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LeaveStatusNotification;
use App\Services\InvoiceSummary;
use App\Services\OrderPlanner;
use App\Services\RegisterExport;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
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

    public function screen(Request $r): View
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
        $q = DB::table('entries as e')->join('users as u', 'u.id', '=', 'e.owner')->whereNull('e.deleted_at')->select('e.*', 'u.name');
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
            $daily = (clone $q)->whereBetween('e.created_at', [$today->copy()->subDays(6), $today->copy()->endOfDay()])
                ->select(DB::raw('DATE(e.created_at) as stamp'), DB::raw('COUNT(*) as total'))->groupBy('stamp')->pluck('total', 'stamp');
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
        $rows = $q->orderByDesc('e.id')->simplePaginate(30)->withQueryString();
        $log = DB::table('history')->join('users', 'users.id', '=', 'history.user_id')->whereIn('entry_id', $rows->pluck('id'))->select('entry_id', 'name', 'action', 'history.created_at')->orderBy('history.id')->get()->groupBy('entry_id');

        $extra = [];
        if ($area === 'Invoices' && in_array($mode, ['new', 'edit'], true)) {
            if ($u->permits('Orders')) {
                $extra['invoiceOrders'] = Order::records()->orderByDesc('id')->get(['ref', 'title', 'qty', 'details']);
            }
            $extra['invoiceProducts'] = collect(DB::table('products')->orderBy('name')->get(['sku', 'name', 'hsn_code', 'uom', 'unit_price'])->map(fn ($p) => [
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

            $extra['invoiceCustomers'] = collect(DB::table('customers')->orderBy('name')->get(['name', 'billing_address', 'phone', 'state_code', 'gstin', 'pan', 'payment_terms'])->map(fn ($c) => [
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
                ->merge(DB::table('products')->orderBy('sku')->get(['sku as ref', 'name as title']))
                ->merge(DB::table('erp_items')->orderBy('item_code')->get(['item_code as ref', 'name as title']))
                ->unique('ref')
                ->sortBy('ref')
                ->values();
        }

        if ($mode === 'new' && ! in_array($area, ['Team', 'Leave'], true)) {
            $extra['suggestedRef'] = $this->nextReference($area);
        }

        return view(static::VIEW, $extra + compact('orders', 'work', 'module', 'series', 'status', 'mode', 'record', 'u', 'menu', 'area', 'rows', 'roles', 'counts', 'log'));

    }

    public const ROLES = ['Admin', 'Operations', 'HR', 'Employee'];

    public function save(Request $r, ?int $id = null): RedirectResponse
    {
        $automatic = $id === null && (! $r->filled('ref') || ($r->filled('suggested_ref') && $r->input('ref') === $r->input('suggested_ref')));

        return DB::transaction(function () use ($r, $id, $automatic) {
            $u = $r->user();
            $e = $id === null ? null : DB::table('entries')->whereNull('deleted_at')->lockForUpdate()->find($id);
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
                    if ($area !== 'Customers') {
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
                $d = $r->validate($rules);
                if ($area === 'Invoices') {
                    $links = InvoiceSummary::capture($r, $d);
                }
                if ($area === 'Customers' && ! $e) {
                    $d['qty'] = 1;
                }
                if ($area === 'Products' && $e && $e->ref !== $d['ref'] && DB::table('entries')->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out'])->where('title', $e->ref)->exists()) {
                    throw ValidationException::withMessages(['ref' => 'Keep the existing product reference because stock movements use this SKU.']);
                }
                if ($area === 'Orders' && isset($d['unit_price'])) {
                    $links['line_total'] = round((float) $d['unit_price'] * (int) $d['qty'], 2);
                }
                $d['details'] = json_encode($links + array_intersect_key($d, $values), JSON_THROW_ON_ERROR);
                $d = array_diff_key($d, $values);
                if ($leave) {
                    $d['ref'] = $e?->ref ?? 'LV-'.strtoupper(Str::random(8));
                    $d['qty'] = 1 + (int) Carbon::parse($d['day'])->diffInDays($d['until']);
                    if (DB::table('entries')->whereNull('deleted_at')->where('area', 'Leave')->where('owner', $owner)->where('id', '!=', $id ?? 0)->where('status', '!=', 'Rejected')->where('day', '<=', $d['until'])->where('until', '>=', $d['day'])->exists()) {
                        throw ValidationException::withMessages(['day' => 'Overlapping leave dates.']);
                    }
                }
                $d['updated_at'] = now();
                if ($e) {
                    DB::table('entries')->where('id', $id)->update($d);
                } else {
                    $id = DB::table('entries')->insertGetId([...$d, 'area' => $area, 'owner' => $owner, 'status' => $leave ? 'Pending' : 'Open', 'created_at' => now()]);
                }
            }
            if (in_array($area, ['Stock In', 'Stock Out'])) {
                $negative = DB::table('entries')->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out'])->whereIn('title', array_filter([$e?->title, $d['title'] ?? null], 'is_string'))->groupBy('title')->havingRaw("SUM(CASE WHEN area='Stock In' THEN qty ELSE -qty END)<0")->first();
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
                    $approvers = User::query()->whereIn('role', ['HR', 'Admin'])->where('id', '!=', $owner)->get();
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
        $query = DB::table('entries as e')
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
