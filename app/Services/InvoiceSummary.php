<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class InvoiceSummary
{
    public static function capture(Request $request, array $data): array
    {
        $optional = ['hsn' => 'nullable|string|max:16', 'unit' => 'nullable|string|max:12', 'gst' => 'nullable|numeric|decimal:0,2|min:0|max:100'];
        $rules = $optional + [
            'tax_mode' => 'nullable|in:split,integrated',
            'extra' => 'sometimes|array|max:49',
            'extra.*' => 'array:title,qty,unit_price,unit,hsn,gst',
            'extra.*.title' => 'required|string|max:140',
            'extra.*.qty' => 'required|integer|min:1|max:999999',
            'extra.*.unit_price' => 'required|numeric|decimal:0,2|min:0.01|max:9999999',
        ];
        foreach ($optional as $key => $rule) {
            $rules["extra.*.$key"] = $rule;
        }
        foreach (['address', 'phone', 'gstin', 'pan', 'state', 'terms', 'seller_gstin', 'seller_pan', 'contact', 'delivery_date', 'seller_address'] as $key) {
            $rules[$key] = $key === 'delivery_date' ? 'nullable|date_format:Y-m-d' : 'nullable|string|max:250';
        }
        $meta = $request->validate($rules);
        $meta['extra'] = array_values($meta['extra'] ?? []);
        $summary = self::make($data['title'], $data['qty'], $meta + $data);
        if ($summary['total'] > 9000000000000000) {
            throw ValidationException::withMessages(['unit_price' => 'Invoice amount exceeds the supported range.']);
        }
        $meta['total'] = sprintf('%d.%02d', intdiv($summary['total'], 100), $summary['total'] % 100);

        return $meta;
    }

    public static function make(string $title, int $qty, array $details): array
    {
        $lines = [];
        $groups = [];
        $base = $tax = 0;
        $split = ($details['tax_mode'] ?? 'split') === 'split';
        foreach ([['title' => $title, 'qty' => $qty] + $details, ...($details['extra'] ?? [])] as $item) {
            $amount = (int) round((float) $item['unit_price'] * 100) * (int) $item['qty'];
            $rate = (int) round((float) ($item['gst'] ?? 0) * 100);
            $duty = intdiv($amount, 10000) * $rate + intdiv(($amount % 10000) * $rate + 5000, 10000);
            $lines[] = ['title' => $item['title'], 'qty' => $item['qty'], 'unit' => $item['unit'] ?? 'pcs', 'hsn' => $item['hsn'] ?? '', 'price' => $item['unit_price'], 'rate' => $rate / 100, 'amount' => $amount];
            $groups[$rate] ??= ['base' => 0, 'tax' => 0];
            $groups[$rate]['base'] += $amount;
            $groups[$rate]['tax'] += $duty;
            $base += $amount;
            $tax += $duty;
        }

        return compact('lines', 'groups', 'base', 'tax', 'split') + ['total' => $base + $tax];
    }

    public static function money(int $paise): string
    {
        $whole = (string) intdiv($paise, 100);
        $prefix = substr($whole, 0, -3);

        return ($prefix !== '' ? preg_replace('/(\d)(?=(\d{2})+$)/', '$1,', $prefix).',' : '').substr($whole, -3).sprintf('.%02d', $paise % 100);
    }

    public static function words(int $value): string
    {
        $small = explode(' ', 'zero one two three four five six seven eight nine ten eleven twelve thirteen fourteen fifteen sixteen seventeen eighteen nineteen');
        if ($value < 20) {
            return $small[$value];
        }
        if ($value < 100) {
            return explode(' ', 'zero ten twenty thirty forty fifty sixty seventy eighty ninety')[intdiv($value, 10)].($value % 10 ? ' '.$small[$value % 10] : '');
        }
        foreach ([10000000 => 'crore', 100000 => 'lakh', 1000 => 'thousand', 100 => 'hundred'] as $scale => $label) {
            if ($value >= $scale) {
                return self::words(intdiv($value, $scale)).' '.$label.($value % $scale ? ' '.self::words($value % $scale) : '');
            }
        }

        return '';
    }
}
