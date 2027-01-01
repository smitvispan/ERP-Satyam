<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class OrderPlanner
{
    public function options(User $user, ?int $except): array
    {
        $customers = $user->permits('Customers') ? Customer::records()->orderBy('title')->get(['id', 'title', 'ref']) : collect();
        $products = $user->permits('Products') ? Product::records()->orderBy('title')->get(['id', 'title', 'ref', 'details']) : collect();
        $balances = $products->isNotEmpty() && $user->permits('Stock In') && $user->permits('Stock Out') ? $this->balances($except) : null;

        return compact('customers', 'products', 'balances');
    }

    public function balances(?int $except): array
    {
        $physical = PlantScope::entries()->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out'])
            ->groupBy('title')->selectRaw("title, SUM(CASE WHEN area='Stock In' THEN qty ELSE -qty END) AS balance")->pluck('balance', 'title');
        $shipped = PlantScope::entries()->where('area', 'Dispatch')->whereNotNull('source_id')->whereNull('deleted_at')->selectRaw('source_id,sum(qty) as shipped')->groupBy('source_id')->pluck('shipped', 'source_id');
        $demand = collect();
        foreach (Order::records()->where('status', 'Open')->where('id', '!=', $except ?? 0)->cursor() as $order) {
            $part = $order->details['product_id'] ?? null;
            if ($part) {
                $demand[$part] = ($demand[$part] ?? 0) + max(0, $order->qty - ($shipped[$order->id] ?? 0));
            }
        }

        return compact('physical', 'demand');
    }

    public function resolve(Request $request, ?object $existing): array
    {
        $links = [];
        $previous = json_decode($existing?->details ?? '{}', true);
        foreach (['customer_id' => [Customer::class, 'customer'], 'product_id' => [Product::class, 'title']] as $key => [$model,$field]) {
            if (! $request->user()->permits($model::AREA)) {
                abort_if($request->filled($key), 403);
                if (isset($previous[$key])) {
                    $links[$key] = $previous[$key];
                    $request->merge([$field => $field === 'title' ? $existing->title : $previous['customer']]);
                    if ($field === 'title') {
                        $links['part'] = $previous['part'];
                    }
                }

                continue;
            }
            if (! $request->filled($key) && ! isset($previous[$key]) && ! $request->boolean('linked_order') && ! $request->routeIs('orders.*')) {
                continue;
            }
            $request->validate([$key => 'required|integer|min:1']);
            $master = $model::records()->lockForUpdate()->find($request->integer($key));
            if (! $master) {
                throw ValidationException::withMessages([$key => 'Select an existing '.$model::AREA.' record.']);
            }
            $request->merge([$field => $master->title]);
            $links[$key] = $master->id;
            if ($field === 'title') {
                $links['part'] = ($previous['product_id'] ?? null) === $master->id && isset($previous['part']) ? $previous['part'] : ['sku' => $master->ref] + ($master->details ?? []);
                if (! $request->has('unit_price')) {
                    $request->merge(['unit_price' => $previous['unit_price'] ?? $links['part']['unit_price'] ?? null]);
                }
            }
        }

        return $links;
    }
}
