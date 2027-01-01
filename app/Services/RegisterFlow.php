<?php

namespace App\Services;

use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegisterFlow
{
    private const LIMITED = ['Dispatch', 'Receipts', 'Stock In', 'Stock Out', 'Returns'];

    public const PARENTS = [
        'Production Plans' => 'Orders', 'Foundry' => 'Production Plans', 'Machining' => 'Foundry', 'Quality' => 'Machining',
        'Purchases' => 'Suppliers', 'Receipts' => 'Purchases', 'Stock In' => 'Receipts', 'Dispatch' => 'Orders',
        'Stock Out' => 'Dispatch', 'Returns' => 'Dispatch', 'Complaints' => 'Dispatch',
    ];

    public function display(User $user, string $area, string $mode, ?object $record): array
    {
        $data = [];
        $parent = self::PARENTS[$area] ?? null;
        if ($parent && $user->permits($parent) && in_array($mode, ['new', 'edit'], true)) {
            $data['sourceArea'] = $parent;
            $data['sources'] = PlantScope::entries()->whereNull('deleted_at')->where('area', $parent)->where('plant_id', $record ? $record->plant_id : $user->plant_id)->orderByDesc('id')->get(['id', 'ref', 'title', 'qty', 'details', 'status']);
            if (in_array($area, self::LIMITED, true)) {
                $used = PlantScope::entries()->whereNull('deleted_at')->where('area', $area)
                    ->where('plant_id', $record ? $record->plant_id : $user->plant_id)
                    ->where('id', '!=', $record?->id ?? 0)->whereNotNull('source_id')
                    ->selectRaw('source_id, SUM(qty) as used_qty')->groupBy('source_id')->pluck('used_qty', 'source_id');
                foreach ($data['sources'] as $source) {
                    $source->remaining = max(0, $source->qty - ($used[$source->id] ?? 0));
                    if ($area === 'Dispatch' && ! $record && $source->status === 'Closed') {
                        $source->remaining = 0;
                    }
                }
            }
        }
        if ($record && $mode === 'view' && $area !== 'Team') {
            $allowed = array_filter(array_keys(config('registers')), fn (string $a): bool => $user->permits($a));
            $data['related'] = PlantScope::entries()->whereNull('deleted_at')->whereIn('area', $allowed)->where('id', '!=', $record->id)->where(function ($q) use ($record): void {
                $q->where('source_id', $record->id);
                if ($record->source_id) {
                    $q->orWhere('id', $record->source_id);
                }
                if ($record->order_group) {
                    $q->orWhere('order_group', $record->order_group);
                }
            })->get(['id', 'title', 'ref', 'area', 'qty', 'source_id']);
        }

        if ($area === 'Dispatch' && in_array($mode, ['new', 'edit'], true) && $user->permits('Products')) {
            $plant = $record ? $record->plant_id : $user->plant_id;
            $data['dispatchParts'] = Product::records()->where('plant_id', $plant)->orderBy('title')->get(['id', 'title', 'ref', 'details'])->map(fn (Product $p): array => ['id' => $p->id, 'title' => $p->title, 'part' => self::spec(['sku' => $p->ref] + ($p->details ?? []))])->values();
            $data['dispatchOrders'] = [];
            foreach ($data['sources'] ?? [] as $source) {
                $meta = json_decode($source->details ?? '{}', true);
                $data['dispatchOrders'][$source->id] = ['id' => $meta['product_id'] ?? null, 'title' => $source->title, 'part' => self::spec($meta['part'] ?? []), 'price' => $meta['unit_price'] ?? null];
            }
            $data['dispatchStock'] = $user->permits('Stock In') && $user->permits('Stock Out') ? PlantScope::entries()->where('plant_id', $plant)->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out'])->groupBy('title')->selectRaw("title, SUM(CASE WHEN area='Stock In' THEN qty ELSE -qty END) AS balance")->pluck('balance', 'title') : null;
        }

        return $data;
    }

    private static function spec(array $part): array
    {
        return array_intersect_key($part, array_flip(['sku', 'unit', 'drawing_number', 'revision', 'material_grade', 'unit_price']));
    }

    public function dispatchPart(Request $request, ?object $record): array
    {
        $user = $request->user();
        $plant = $record ? $record->plant_id : $user->plant_id;
        $previous = json_decode($record?->details ?? '{}', true);
        if (! $user->permits('Products')) {
            abort_if($request->filled('product_id'), 403);

            return $record && $request->input('title') === $record->title ? array_intersect_key($previous, array_flip(['product_id', 'part'])) : [];
        }
        $request->validate(['product_id' => 'nullable|integer|min:1', 'source_id' => 'nullable|integer|min:1']);
        $sourceId = $record?->source_id ?? $request->integer('source_id');
        if ($sourceId) {
            abort_unless($user->permits('Orders'), 403);
            $order = PlantScope::entries()->where('plant_id', $plant)->where('area', 'Orders')->whereNull('deleted_at')->lockForUpdate()->find($sourceId);
            $meta = json_decode($order?->details ?? '{}', true);
            if (! $order || ($request->filled('product_id') && $request->integer('product_id') !== (int) ($meta['product_id'] ?? 0))) {
                throw ValidationException::withMessages(['product_id' => 'Select the part on the linked order.']);
            }
            $request->merge(['title' => $order->title, 'customer' => $meta['customer'] ?? $request->input('customer')]);

            return ['product_id' => $meta['product_id'] ?? null, 'part' => self::spec($meta['part'] ?? [])];
        }
        if (! $request->filled('product_id')) {
            return ! $request->has('product_id') && $record && $request->input('title') === $record->title ? array_intersect_key($previous, array_flip(['product_id', 'part'])) : [];
        }
        $product = Product::records()->where('plant_id', $plant)->lockForUpdate()->find($request->integer('product_id'));
        if (! $product) {
            throw ValidationException::withMessages(['product_id' => 'Select a product from this plant.']);
        }
        $request->merge(['title' => $product->title]);

        return ['product_id' => $product->id, 'part' => self::spec(['sku' => $product->ref] + ($product->details ?? []))];
    }

    public function link(Request $r, string $area, ?object $record, array $data): array
    {
        $parent = self::PARENTS[$area] ?? null;
        if (! $parent || (! $record?->source_id && ! $r->has('source_id'))) {
            return [];
        }
        abort_unless($r->user()->permits($parent), 403);
        if (! $r->filled('source_id') && ! $record?->source_id) {
            return [];
        }
        if (! $r->has('source_id')) {
            $r->merge(['source_id' => $record->source_id]);
        }
        $r->validate(['source_id' => 'required|integer']);
        $source = PlantScope::entries()->whereNull('deleted_at')->where('plant_id', $record ? $record->plant_id : $r->user()->plant_id)->where('area', $parent)->lockForUpdate()->find($r->integer('source_id'));
        if ($area === 'Dispatch' && ! $record && $source?->status === 'Closed') {
            throw ValidationException::withMessages(['source_id' => 'This order is closed.']);
        }
        if (! $source || ($record?->source_id && $record->source_id != $source->id)) {
            throw ValidationException::withMessages(['source_id' => 'Choose a valid source from this plant. Existing links cannot be reassigned.']);
        }
        if (in_array($area, ['Production Plans', 'Dispatch', 'Receipts', 'Returns'], true) && $data['title'] !== $source->title) {
            throw ValidationException::withMessages(['title' => 'Part or material must match the selected source.']);
        }
        if (in_array($area, self::LIMITED, true)) {
            $used = DB::table('entries')->whereNull('deleted_at')->where('area', $area)->where('source_id', $source->id)->where('id', '!=', $record?->id ?? 0)->lockForUpdate()->pluck('qty')->sum();
            if ($used + $data['qty'] > $source->qty) {
                throw ValidationException::withMessages(['qty' => 'Remaining quantity: '.($source->qty - $used)]);
            }
        }

        return ['source_id' => $source->id];
    }

    public function additional(Request $request, array $main, string $group): void
    {
        abort_unless($request->user()->permits('Products'), 403);
        $validated = $request->validate(['lines' => 'required|array|max:49', 'lines.*.product_id' => 'required|integer|distinct', 'lines.*.qty' => 'required|integer|min:1|max:999999', 'lines.*.unit_price' => 'nullable|numeric|decimal:0,2|min:0|max:9999999', 'lines.*.due_date' => 'nullable|date_format:Y-m-d',
            'lines.*.delivery_month' => 'nullable|date_format:Y-m',
            'lines.*.week_1' => 'nullable|integer|min:0|max:999999',
            'lines.*.week_2' => 'nullable|integer|min:0|max:999999',
            'lines.*.week_3' => 'nullable|integer|min:0|max:999999',
            'lines.*.week_4' => 'nullable|integer|min:0|max:999999']);
        $items = collect($validated['lines'])->values();
        $parts = Product::records()->whereIn('id', $items->pluck('product_id'))->lockForUpdate()->get()->keyBy('id');
        $common = json_decode($main['details'], true);
        foreach ($items as $i => $row) {
            $part = $parts->get($row['product_id']);
            $ref = $main['ref'].'-'.($i + 2);
            if (! $part || $part->id == ($common['product_id'] ?? 0) || mb_strlen($ref) > 60 || DB::table('entries')->where('area', 'Orders')->where('ref', $ref)->exists()) {
                throw ValidationException::withMessages(['lines' => 'Check duplicate parts, linked products and line references.']);
            }
            $price = $row['unit_price'] ?? $part->details['unit_price'] ?? null;
            $details = array_replace($common, ['product_id' => $part->id, 'part' => ['sku' => $part->ref] + ($part->details ?? []), 'unit_price' => $price, 'due_date' => $row['due_date'] ?? $common['due_date'] ?? null]);
            unset($details['line_total'],$details['delivery_month'],$details['delivery_plan']);
            $details += self::delivery($row, (int) $row['qty']);
            if ($price !== null) {
                $details['line_total'] = self::total((string) $price, (int) $row['qty']);
            }
            $id = DB::table('entries')->insertGetId(array_replace($main, ['ref' => $ref, 'title' => $part->title, 'qty' => $row['qty'], 'details' => json_encode($details, JSON_THROW_ON_ERROR), 'order_group' => $group, 'area' => 'Orders', 'owner' => $request->user()->id, 'plant_id' => $request->user()->plant_id, 'status' => 'Open', 'created_at' => now()]));
            DB::table('history')->insert(['entry_id' => $id, 'user_id' => $request->user()->id, 'action' => 'Created', 'created_at' => now()]);
        }
    }

    public static function delivery(array $input, int $qty): array
    {
        $plan = [];
        foreach (range(1, 4) as $index) {
            $plan[] = (int) ($input['week_'.$index] ?? 0);
        }
        $total = array_sum($plan);
        if (! $total && empty($input['delivery_month'])) {
            return [];
        }
        if (empty($input['delivery_month']) || $total === 0 || $total > $qty) {
            throw ValidationException::withMessages(['delivery_month' => 'Choose a delivery month and allocate between 1 and '.$qty.' units for this part.']);
        }

        return ['delivery_month' => $input['delivery_month'], 'delivery_plan' => $plan];
    }

    public static function total(string $price, int $qty): string
    {
        if (! preg_match('/^\d{1,7}(?:\.\d{1,2})?$/D', $price)) {
            throw ValidationException::withMessages(['unit_price' => 'Enter up to seven digits and two decimal places.']);
        }
        $p = explode('.', $price);
        $amount = ((int) $p[0] * 100 + (int) str_pad($p[1] ?? '', 2, '0')) * $qty;

        return sprintf('%d.%02d', intdiv($amount, 100), $amount % 100);
    }
}
