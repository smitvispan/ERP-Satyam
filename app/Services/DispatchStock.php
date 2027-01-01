<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DispatchStock
{
    public static function generated(object $row): bool
    {
        return $row->area === 'Stock Out' && (json_decode($row->details ?? '{}', true)['auto_dispatch'] ?? false) === true;
    }

    public function sync(int $id, User $user, bool $delete, bool $new): void
    {
        $dispatch = DB::table('entries')->find($id);
        if (! $dispatch->source_id) {
            return;
        }
        $movement = DB::table('entries')->where('source_id', $id)->where('area', 'Stock Out')->whereNull('deleted_at')->lockForUpdate()->first();
        if (! $new && (! $movement || ! self::generated($movement))) {
            return;
        }
        $action = $delete ? 'delete' : ($movement ? 'edit' : 'add');
        abort_unless($user->permits('Stock Out', $action) && (! $movement || $movement->status === 'Open'), 403);
        $now = now();
        if ($delete) {
            DB::table('entries')->where('id', $movement->id)->update(['deleted_at' => $now, 'updated_at' => $now]);
            $movementId = $movement->id;
        } else {
            $order = DB::table('entries')->where('area', 'Orders')->whereNull('deleted_at')->where('plant_id', $dispatch->plant_id)->lockForUpdate()->find($dispatch->source_id);
            $details = json_decode($order?->details ?? '{}', true);
            $sku = $details['part']['sku'] ?? null;
            if (! $sku || ($movement && $movement->title !== $sku)) {
                throw ValidationException::withMessages(['source_id' => 'A linked dispatch needs an order with a saved product SKU.']);
            }
            $rows = DB::table('entries')->where('plant_id', $dispatch->plant_id)->whereNull('deleted_at')->whereIn('area', ['Stock In', 'Stock Out'])->where('title', $sku)->where('id', '!=', $movement?->id ?? 0)->lockForUpdate()->get(['qty', 'area']);
            $balance = $rows->sum(fn (object $r): int => $r->area === 'Stock In' ? $r->qty : -$r->qty);
            if ($balance < $dispatch->qty) {
                throw ValidationException::withMessages(['qty' => "Insufficient stock for $sku. Available: $balance."]);
            }
            $values = ['qty' => $dispatch->qty, 'day' => $dispatch->day, 'updated_at' => $now, 'notes' => 'Dispatch '.$dispatch->ref, 'details' => json_encode(['auto_dispatch' => true, 'issued_to' => $details['customer'] ?? null], JSON_THROW_ON_ERROR)];
            if ($movement) {
                $movementId = $movement->id;
                DB::table('entries')->where('id', $movementId)->update($values);
            } else {
                $movementId = DB::table('entries')->insertGetId($values + ['source_id' => $id, 'plant_id' => $dispatch->plant_id, 'owner' => $user->id, 'area' => 'Stock Out', 'title' => $sku, 'ref' => 'DSP-'.$id.'-'.bin2hex(random_bytes(4)), 'created_at' => $now, 'status' => 'Open']);
            }
        }
        DB::table('history')->insert(['entry_id' => $movementId, 'user_id' => $user->id, 'action' => 'Dispatch '.$action, 'created_at' => $now]);
    }
}
