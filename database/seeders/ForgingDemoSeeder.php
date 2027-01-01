<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ForgingDemoSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $existing = DB::table('entries')->where('ref', 'like', 'DEMO-%')->count();
            if ($existing === 100) {
                return;
            }
            if ($existing || DB::table('entries')->where('title', 'like', 'DEMO-%')->exists()) {
                throw new RuntimeException('Demo namespace already in use.');
            }
            $owner = DB::table('users')->whereNull('deleted_at')->where('role', 'Admin')->orderByDesc('id')->value('id');
            if (! $owner) {
                throw new RuntimeException('Admin required.');
            }
            $today = now()->startOfDay();
            $day = fn (int $offset): string => $today->copy()->addDays($offset)->toDateString();
            $add = function (string $area, string $code, string $title, int $qty, int $ago, array $fields, string $note, string $status = 'Open') use ($owner, $today): int {
                $keys = array_map(fn (string $label): string => strtolower(str_replace(' ', '_', $label)), array_slice(config('registers')[$area], 1));
                $details = array_combine($keys, array_pad(array_slice($fields, 0, count($keys)), count($keys), null)) + ($fields[count($keys)] ?? []);
                $stamp = $today->copy()->subDays($ago);
                $id = DB::table('entries')->insertGetId([
                    'area' => $area, 'title' => $title, 'ref' => 'DEMO-'.$code, 'qty' => $qty, 'day' => $stamp->toDateString(),
                    'until' => $area === 'Leave' ? $stamp->copy()->addDays($qty - 1)->toDateString() : null,
                    'owner' => $owner, 'details' => json_encode($details, JSON_THROW_ON_ERROR), 'status' => $status,
                    'notes' => '[DEMO] '.$note, 'created_at' => $stamp, 'updated_at' => $stamp,
                ]);
                DB::table('history')->insert(['entry_id' => $id, 'user_id' => $owner, 'action' => 'Demo import', 'created_at' => $stamp]);

                return $id;
            };
            $companies = ['Orbit Axles', 'Cobalt Driveline', 'Ridgeway Tractors', 'Nova Hydraulic Systems', 'Summit Rail Parts', 'Delta Gearworks', 'Falcon Steering', 'Crown Pump Systems', 'Vertex Agri Tools', 'Aster Transmission'];
            $cities = ['Rajkot', 'Ahmedabad', 'Pune', 'Vadodara', 'Surat', 'Sanand', 'Nashik', 'Jamnagar', 'Ludhiana', 'Coimbatore'];
            $contacts = ['Nisha Patel', 'Manav Shah', 'Riya Desai', 'Arjun Rao', 'Dev Joshi', 'Mira Vyas', 'Jay Mehta', 'Kavya Trivedi', 'Kiran Soni', 'Asha Naik'];
            $vendors = ['Summit Alloy Bars', 'Westline Steel', 'Meridian Billets', 'Zenith Special Steels', 'Apex Round Bars'];
            $parts = [
                ['Rear axle flange', '42CrMo4', 485, 120, 135],
                ['Universal joint yoke', '20MnCr5', 325, 200, 240],
                ['Tractor spindle', 'EN19', 740, 80, 90],
                ['Hydraulic clevis', 'C45', 255, 160, 175],
                ['Rail coupling pin', 'EN24', 615, 60, 75],
                ['Helical gear blank', '16MnCr5', 380, 250, 100],
                ['Steering knuckle', '42CrMo4', 925, 90, 90],
                ['Pump shaft', 'EN8', 445, 150, 210],
                ['Cultivator tine', 'EN45', 230, 300, 80],
                ['Transmission hub', '20MnCr5', 565, 110, 65],
            ];
            foreach ($parts as $i => [$name,$grade,$price,$qty,$stock]) {
                $n = sprintf('%03d', $i + 1);
                $customer = $companies[$i].' (Demo)';
                $customerId = $add('Customers', "C-$n", $customer, 1, 22, [$contacts[$i], null, "buyer$n@example.test", null, "Unit $n, Industrial Estate, ".$cities[$i]], 'Forged components buyer');
                $sku = "DEMO-FG-$n";
                $drawing = "DWG-FG-$n";
                $part = ['unit' => 'pcs', 'drawing_number' => $drawing, 'revision' => 'B', 'material_grade' => $grade, 'unit_price' => $price];
                $productId = $add('Products', "FG-$n", $name, 1, 21, array_values($part), "Hot forged $grade component");
                $closed = $i < 5;
                $batch = "HT-$n";
                $total = $qty * $price;
                $add('Orders', "SO-$n", $name, $qty, $closed ? 14 : 6 - $i % 5, [$customer, "PO-26-$n", $day($closed ? -1 : $i), $price, ['customer_id' => $customerId, 'product_id' => $productId, 'part' => ['sku' => $sku] + $part, 'line_total' => $total]], "$sku | $qty pcs | INR $total", $closed ? 'Closed' : 'Open');
                if ($closed) {
                    $vendor = $vendors[$i].' (Demo)';
                    $add('Suppliers', "V-$n", $vendor, 1, 21, [$contacts[$i + 5], null, "steel$n@example.test", null, "Plot $n, GIDC, ".$cities[$i]], 'Steel mill and billet supplier');
                    $material = "$grade round bar, ".(50 + $i * 10).' mm';
                    $kg = $stock * 5;
                    $add('Purchases', "PO-$n", $material, $kg, 18, [$vendor, "DEMO-PO-$n", $day(-15), 78 + $i], "Quantity in kg for $sku", 'Closed');
                    $add('Receipts', "GRN-$n", $material, $kg, 15, [$vendor, "DEMO-PO-$n", $batch, 'Steel yard A'], "Mill certificate checked | $kg kg", 'Closed');
                }
                if ($i < 6) {
                    $add('Foundry', "HT-$n", $batch, $stock, 5, [$grade, 'Billet furnace '.(1 + $i % 2), $i % 2 ? 'B' : 'A', $contacts[$i]], "Billet heating | $sku | DEMO-SO-$n", 'Closed');
                    $add('Machining', "MC-$n", "JOB-$n", $stock, 4, ['CNC-0'.(1 + $i % 3), 'Facing and finish turning', 'A', $contacts[$i + 1]], "$name | $batch | $drawing", 'Closed');
                    $add('Quality', "QC-$n", 'Accepted', $stock, 3, [$batch, $contacts[$i + 2], $drawing], "$sku | Dimensional and hardness inspection", 'Closed');
                }
                $add('Stock In', "IN-$n", $sku, $stock, $i < 6 ? 2 : 12, ["FG rack $n", $batch, $i < 6 ? "DEMO-QC-$n" : "Opening-$n"], "$name | Finished goods in pcs", 'Closed');
                if ($closed) {
                    $invoice = "DEMO-INV-$n";
                    $add('Stock Out', "OUT-$n", $sku, $qty, 1, ["FG rack $n", $batch, $customer], "DEMO-SO-$n | $invoice", 'Closed');
                    $add('Dispatch', "DN-$n", $name, $qty, 1, [$customer, $invoice, "Demo truck $n", $cities[$i]], "DEMO-SO-$n | $sku", 'Closed');
                    $add('Accounts', "AC-$n", "Sales receipt - $invoice", $total, 0, ['Sales receipts', "RV-$n", 'NEFT'], "$customer | INR $total", 'Closed');
                    if ($i < 3) {
                        $reason = ['Packing damage', 'Surface marks', 'Burr on bore'][$i];
                        $add('Returns', "RT-$n", $name, $i + 1, 0, [$customer, $invoice, $reason], "Quarantine | $batch | Pending inspection");
                        $add('Complaints', "CAPA-$n", $reason, 1, 0, [$customer, $batch, $contacts[$i + 4], $day(3)], "DEMO-RT-$n | $name");
                    }
                }
            }
            foreach (['Forging press 1600T' => 'Hydraulic seal inspection', 'Billet furnace 1' => 'Thermocouple calibration', 'CNC-02' => 'Coolant filter replacement', 'Quench tank' => 'Agitator bearing inspection'] as $asset => $job) {
                $n = ++$i;
                $add('Maintenance', "PM-$n", $asset, 1, 3, [$job, $contacts[$n % 10], $day(4)], 'Scheduled maintenance');
            }
            foreach ([30, 45] as $n) {
                if (DB::table('entries')->where('area', 'Leave')->where('owner', $owner)->whereNull('deleted_at')->where('day', '<=', $day(-$n))->where('until', '>=', $day(-$n))->exists()) {
                    throw new RuntimeException('Existing leave conflict.');
                }
                $add('Leave', "LV-$n", 'Casual', 1, $n, ['Demo shift lead'], 'Training example only. No actual absence.', 'Rejected');
            }
            if (DB::table('entries')->where('ref', 'like', 'DEMO-%')->count() !== 100) {
                throw new RuntimeException('Demo count mismatch.');
            }
        });
    }
}
