<?php

namespace Database\Seeders;

use App\Models\Department;
use App\Models\ErpCustomerAlias;
use App\Models\ErpDefectType;
use App\Models\ErpHeatRecord;
use App\Models\ErpInstrument;
use App\Models\ErpItem;
use App\Models\ErpJobCard;
use App\Models\ErpMachine;
use App\Models\ErpRejection;
use App\Models\ErpStockMovement;
use App\Models\Plant;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SatyamDemoSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            FoundationSeeder::class,
            MasterSeeder::class,
            DomainSeeder::class,
        ]);

        $shapar = Plant::query()->where('code', 'SM-U1')->firstOrFail();
        $fdyDept = Department::query()->where('code', 'FDY')->first();
        $qcDept = Department::query()->where('code', 'QC')->first();
        $hrDept = Department::query()->where('code', 'HR')->first();

        $admin = User::query()->firstOrCreate(
            ['email' => 'admin@satyammetals.co.in'],
            [
                'name' => 'Jugalbhai Siyani',
                'password' => Hash::make('Satyam@2026'),
                'role' => 'Admin',
                'plant_id' => $shapar->id,
                'is_active' => true,
            ]
        );

        $ops = User::query()->firstOrCreate(
            ['email' => 'production@satyammetals.co.in'],
            [
                'name' => 'Himanshu Garsondiya',
                'password' => Hash::make('Satyam@2026'),
                'role' => 'Operations',
                'plant_id' => $shapar->id,
                'department_id' => $fdyDept?->id,
                'is_active' => true,
            ]
        );

        $hrUser = User::query()->firstOrCreate(
            ['email' => 'hr@satyammetals.co.in'],
            [
                'name' => 'HR Manager',
                'password' => Hash::make('Satyam@2026'),
                'role' => 'HR',
                'plant_id' => $shapar->id,
                'department_id' => $hrDept?->id,
                'is_active' => true,
            ]
        );

        $empUser = User::query()->updateOrCreate(
            ['email' => 'operator@satyammetals.co.in'],
            [
                'name' => 'Rameshbhai Patel',
                'password' => Hash::make('Satyam@2026'),
                'role' => 'Employee',
                'plant_id' => $shapar->id,
                'department_id' => $fdyDept?->id,
                'is_active' => true,
                'module_rights' => [
                    'Products' => ['view'],
                    'Foundry' => ['view', 'add', 'edit'],
                    'Machining' => ['view', 'add', 'edit'],
                    'Quality' => ['view', 'add'],
                    'Stock In' => ['view'],
                    'Stock Out' => ['view'],
                    'Maintenance' => ['view', 'add'],
                    'Leave' => ['view', 'add', 'edit', 'delete'],
                ],
            ]
        );

        $customers = [
            ['code' => 'CUST-001', 'name' => 'KIPRA', 'legal_name' => 'Kipra Engineering Pvt. Ltd.', 'contact_person' => 'Purchase Team', 'phone' => '9825011223', 'email' => 'purchase@kipra.in', 'gstin' => '24AABCK1234F1Z5', 'state_code' => '24-Gujarat', 'billing_address' => 'GIDC Metoda, Rajkot, Gujarat', 'payment_terms' => '30 Days'],
            ['code' => 'CUST-002', 'name' => 'LUBI', 'legal_name' => 'Lubi Industries LLP', 'contact_person' => 'Vendor Cell', 'phone' => '9825044556', 'email' => 'vendors@lubipumps.com', 'gstin' => '24AAACL5678G1Z2', 'state_code' => '24-Gujarat', 'billing_address' => 'Nana Chiloda, Ahmedabad, Gujarat', 'payment_terms' => '45 Days'],
            ['code' => 'CUST-003', 'name' => 'DOL MOTORS', 'legal_name' => 'Dol Motors Pvt. Ltd.', 'contact_person' => 'Quality Desk', 'phone' => '9825077889', 'email' => 'qc@dolmotors.in', 'gstin' => '24AABCD9012H1Z8', 'state_code' => '24-Gujarat', 'billing_address' => 'Shapar Veraval, Rajkot, Gujarat', 'payment_terms' => '30 Days'],
            ['code' => 'CUST-004', 'name' => 'PARAS', 'legal_name' => 'Paras Foundry & Motors', 'contact_person' => 'Dispatch Desk', 'phone' => '9825099001', 'email' => 'info@parasmotors.in', 'gstin' => '24AABCP3456J1Z1', 'state_code' => '24-Gujarat', 'billing_address' => 'Rajkot, Gujarat', 'payment_terms' => '30 Days'],
        ];
        foreach ($customers as $c) {
            DB::table('customers')->updateOrInsert(['code' => $c['code']], $c + ['status' => 'Active', 'created_at' => now(), 'updated_at' => now()]);
        }

        $suppliers = [
            ['code' => 'SUP-001', 'name' => 'Jay Jagdish', 'scope_of_work' => 'Jobworker', 'contact_person' => 'Parthbhai', 'phone' => '9974127777', 'rating_grade' => 'A', 'office_address' => 'Shapar Veraval, Rajkot'],
            ['code' => 'SUP-002', 'name' => 'Mahadev Technocast', 'scope_of_work' => 'Jobworker', 'contact_person' => 'Shivambhai', 'phone' => '9426062598', 'rating_grade' => 'A', 'office_address' => 'Rajkot, Gujarat'],
            ['code' => 'SUP-003', 'name' => 'Saurashtra Pig Iron', 'scope_of_work' => 'Raw Material', 'contact_person' => 'Sales Desk', 'phone' => '9825100222', 'rating_grade' => 'B', 'office_address' => 'Gondal Road, Rajkot'],
        ];
        foreach ($suppliers as $s) {
            DB::table('suppliers')->updateOrInsert(['code' => $s['code']], $s + ['status' => 'Approved', 'created_at' => now(), 'updated_at' => now()]);
        }

        $products = [
            ['sku' => '90SB3', 'name' => '90 SB3 Stator Body', 'drawing_no' => 'SM-90SB3', 'revision_no' => '02', 'material_grade' => 'FG 200', 'hsn_code' => '7325', 'casting_weight_kg' => 7.950, 'machining_weight_kg' => 7.100, 'unit_price' => 850.00],
            ['sku' => '90SB5', 'name' => '90 SB5 Stator Body', 'drawing_no' => 'SM-90SB5', 'revision_no' => '01', 'material_grade' => 'FG 200', 'hsn_code' => '7325', 'casting_weight_kg' => 7.320, 'machining_weight_kg' => 6.600, 'unit_price' => 810.00],
            ['sku' => '100LB3', 'name' => '100 LB3 Stator Body', 'drawing_no' => 'SM-100LB3', 'revision_no' => '03', 'material_grade' => 'FG 200', 'hsn_code' => '7325', 'casting_weight_kg' => 13.370, 'machining_weight_kg' => 12.100, 'unit_price' => 1380.00],
            ['sku' => '112M', 'name' => '112M-A2 RD Stator Body', 'drawing_no' => 'LMA02019', 'revision_no' => '04', 'material_grade' => 'FG 200', 'hsn_code' => '7325', 'casting_weight_kg' => 14.420, 'machining_weight_kg' => 13.100, 'unit_price' => 1520.00],
            ['sku' => '160IBC', 'name' => 'IBC A5E38465247A AS', 'drawing_no' => 'A5E38465247A', 'revision_no' => '01', 'material_grade' => 'FG 260', 'hsn_code' => '7325', 'casting_weight_kg' => 32.170, 'machining_weight_kg' => 30.060, 'unit_price' => 3250.00],
        ];
        foreach ($products as $p) {
            DB::table('products')->updateOrInsert(['sku' => $p['sku']], $p + ['uom' => 'pcs', 'status' => 'Active', 'created_at' => now(), 'updated_at' => now()]);
            ErpItem::query()->firstOrCreate(
                ['item_code' => $p['sku']],
                [
                    'name' => $p['name'],
                    'frame_size' => substr($p['sku'], 0, 3),
                    'material_grade' => $p['material_grade'],
                    'casting_weight_kg' => $p['casting_weight_kg'],
                    'machining_weight_kg' => $p['machining_weight_kg'],
                    'hsn_code' => $p['hsn_code'],
                    'drawing_no' => $p['drawing_no'],
                    'revision_no' => $p['revision_no'],
                ]
            );
        }

        $ibcItem = ErpItem::query()->where('item_code', '160IBC')->first();
        if ($ibcItem) {
            ErpCustomerAlias::query()->firstOrCreate(['customer_name' => 'KIPRA', 'customer_part_code' => '1600605010'], ['item_id' => $ibcItem->id]);
        }

        ErpInstrument::query()->firstOrCreate(
            ['unique_no' => 'SM-QC-001'],
            ['plant_id' => $shapar->id, 'name' => 'Digital Vernier Caliper 0-300mm', 'range_spec' => '0-300 mm', 'least_count' => '0.01 mm', 'calibration_freq_days' => 365, 'last_cal_date' => '2026-06-01', 'next_due_date' => '2027-06-01', 'status' => 'Active']
        );
        ErpInstrument::query()->firstOrCreate(
            ['unique_no' => 'SM-QC-002'],
            ['plant_id' => $shapar->id, 'name' => 'Bore Gauge 150-250mm', 'range_spec' => '150-250 mm', 'least_count' => '0.01 mm', 'calibration_freq_days' => 180, 'last_cal_date' => '2026-06-15', 'next_due_date' => '2026-12-15', 'status' => 'Overdue']
        );

        $kipraId = DB::table('customers')->where('code', 'CUST-001')->value('id');
        $lubiId = DB::table('customers')->where('code', 'CUST-002')->value('id');
        $p90 = DB::table('products')->where('sku', '90SB3')->first();
        $p160 = DB::table('products')->where('sku', '160IBC')->first();
        $it90 = ErpItem::query()->where('item_code', '90SB3')->first();

        if ($kipraId && $p160) {
            DB::table('sales_orders')->updateOrInsert(
                ['order_no' => 'SO-2026-001'],
                ['plant_id' => $shapar->id, 'customer_id' => $kipraId, 'po_number' => '5002966', 'po_date' => '2026-12-02', 'due_date' => '2026-12-31', 'total_amount' => 1462500.00, 'status' => 'Closed', 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now()]
            );
            $soId = DB::table('sales_orders')->where('order_no', 'SO-2026-001')->value('id');
            if ($soId && ! DB::table('sales_order_items')->where('sales_order_id', $soId)->exists()) {
                DB::table('sales_order_items')->insert([
                    'sales_order_id' => $soId, 'product_id' => $p160->id, 'ordered_qty' => 450, 'dispatched_qty' => 450, 'pending_qty' => 0, 'unit_price' => 3250.00, 'line_total' => 1462500.00, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        if ($it90) {
            $heat = ErpHeatRecord::query()->firstOrCreate(
                ['heat_no' => 'H-2026-001'],
                ['plant_id' => $shapar->id, 'item_id' => $it90->id, 'furnace' => 'Induction', 'heat_date' => '2026-12-30', 'shift' => 'Day', 'material_grade' => 'FG 200', 'charge_weight_kg' => 800, 'tapping_temp' => 1420, 'lab_status' => 'Passed', 'poured_qty' => 100, 'good_qty' => 93, 'rejected_qty' => 7, 'created_by' => $ops->id]
            );

            if (! ErpStockMovement::query()->where('reference_no', 'H-2026-001')->exists()) {
                ErpStockMovement::query()->create(['plant_id' => $shapar->id, 'item_id' => $it90->id, 'location_stage' => 'Foundry', 'direction' => 'IN', 'qty' => 93, 'reference_no' => 'H-2026-001', 'source_type' => 'HeatPouring', 'created_by' => $ops->id]);
                ErpStockMovement::query()->create(['plant_id' => $shapar->id, 'item_id' => $it90->id, 'location_stage' => 'Foundry', 'direction' => 'OUT', 'qty' => 70, 'reference_no' => 'H-2026-001', 'source_type' => 'ToMachining', 'created_by' => $ops->id]);
                ErpStockMovement::query()->create(['plant_id' => $shapar->id, 'item_id' => $it90->id, 'location_stage' => 'MachineShop', 'direction' => 'IN', 'qty' => 70, 'reference_no' => 'H-2026-001', 'source_type' => 'FromFoundry', 'created_by' => $ops->id]);
                ErpStockMovement::query()->create(['plant_id' => $shapar->id, 'item_id' => $it90->id, 'location_stage' => 'MachineShop', 'direction' => 'OUT', 'qty' => 55, 'reference_no' => 'JOB-2026-001', 'source_type' => 'ToRFD', 'created_by' => $ops->id]);
                ErpStockMovement::query()->create(['plant_id' => $shapar->id, 'item_id' => $it90->id, 'location_stage' => 'RFD', 'direction' => 'IN', 'qty' => 55, 'reference_no' => 'JOB-2026-001', 'source_type' => 'PDIRelease', 'created_by' => $ops->id]);
            }

            $vtl01 = ErpMachine::query()->where('code', 'VTL-01')->first();
            if ($vtl01) {
                ErpJobCard::query()->firstOrCreate(
                    ['job_no' => 'JOB-2026-001'],
                    ['heat_record_id' => $heat->id, 'machine_id' => $vtl01->id, 'item_id' => $it90->id, 'job_date' => '2026-12-30', 'shift' => 'Day', 'operation_type' => 'F', 'cycle_time_min' => 18, 'std_qty' => 33, 'actual_qty' => 32, 'rework_qty' => 1, 'cr_qty' => 1, 'mr_qty' => 1, 'downtime_hrs' => 0.5, 'remarks' => 'Tool change', 'created_by' => $ops->id]
                );
            }

            $bh = ErpDefectType::query()->where('code', 'BH')->first();
            if ($bh && ! ErpRejection::query()->where('heat_record_id', $heat->id)->exists()) {
                ErpRejection::query()->create([
                    'item_id' => $it90->id, 'heat_record_id' => $heat->id, 'defect_type_id' => $bh->id, 'rejection_date' => '2026-12-30', 'stage' => 'Foundry',
                    'prod_qty' => 100, 'rej_qty' => 7, 'ok_qty' => 93, 'rej_pct' => 7.00, 'rej_weight_kg' => 55.650, 'remarks' => 'Blow holes observed', 'created_by' => $ops->id,
                ]);
            }
        }

        if ($lubiId && $p90) {
            DB::table('invoices')->updateOrInsert(
                ['invoice_no' => 'INV-2026-001'],
                ['plant_id' => $shapar->id, 'customer_id' => $lubiId, 'invoice_date' => '2026-12-30', 'due_date' => '2027-01-30', 'payment_terms' => '30 Days', 'tax_mode' => 'split', 'subtotal_paise' => 8500000, 'tax_paise' => 1530000, 'grand_total_paise' => 10030000, 'status' => 'Open', 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now()]
            );
            $invId = DB::table('invoices')->where('invoice_no', 'INV-2026-001')->value('id');
            if ($invId && ! DB::table('invoice_items')->where('invoice_id', $invId)->exists()) {
                DB::table('invoice_items')->insert([
                    'invoice_id' => $invId, 'product_id' => $p90->id, 'particulars' => '90 SB3 Stator Body', 'hsn_code' => '7325', 'qty' => 100, 'uom' => 'pcs', 'unit_price_paise' => 85000, 'gst_rate' => 18, 'amount_paise' => 8500000, 'created_at' => now(), 'updated_at' => now(),
                ]);
            }
        }

        if ($kipraId && $p90) {
            DB::table('customer_complaints')->updateOrInsert(
                ['complaint_no' => 'CMP-2026-075'],
                ['receipt_date' => '2026-12-12', 'customer_id' => $kipraId, 'product_id' => $p90->id, 'batch_no' => 'H-2026-001', 'complaint_type' => 'Machining', 'description' => 'Foot drill hole missing on 112 frame B3', 'assigned_to' => 'Jaykishan Dave', 'due_date' => '2026-12-20', 'status' => 'Open', 'created_by' => $admin->id, 'created_at' => now(), 'updated_at' => now()]
            );
            $cmpId = DB::table('customer_complaints')->where('complaint_no', 'CMP-2026-075')->value('id');
            if ($cmpId) {
                DB::table('capa_records')->updateOrInsert(
                    ['report_no' => 'CAPA-75'],
                    ['complaint_id' => $cmpId, 'contingency_plan' => '100% inspection of dispatch lot', 'root_cause' => 'Fixture clamp loose on VTL-02', 'corrective_action' => 'Tightened fixture & added poke-yoke check', 'implementation_date' => '2026-12-14', 'effective_date' => '2026-12-15', 'effectiveness_summary' => 'Zero recurrence in next 200 pcs', 'prepared_by' => $ops->id, 'approved_by' => $admin->id, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        $vtl01Id = ErpMachine::query()->where('code', 'VTL-01')->value('id');
        DB::table('maintenance_requests')->updateOrInsert(
            ['ticket_no' => 'MNT-2026-001'],
            ['plant_id' => $shapar->id, 'machine_id' => $vtl01Id, 'maintenance_type' => 'Breakdown', 'fault_description' => 'Chuck hydraulic pressure drop', 'technician' => 'Maheshbhai', 'due_date' => '2026-12-31', 'downtime_hrs' => 1.5, 'cost' => 2400.00, 'status' => 'Open', 'created_by' => $ops->id, 'created_at' => now(), 'updated_at' => now()]
        );

        DB::table('employees')->updateOrInsert(
            ['employee_code' => 'SM-EMP-007'],
            ['user_id' => $empUser->id, 'plant_id' => $shapar->id, 'department_id' => $fdyDept?->id, 'name' => 'Rameshbhai Patel', 'designation' => 'VTL Operator', 'joining_date' => '2023-04-01', 'phone' => '9876543210', 'emergency_contact' => '9876500000', 'status' => 'Active', 'created_at' => now(), 'updated_at' => now()]
        );
        $empId = DB::table('employees')->where('employee_code', 'SM-EMP-007')->value('id');
        $clId = DB::table('leave_types')->where('code', 'CL')->value('id');
        if ($empId && $clId) {
            DB::table('leave_applications')->updateOrInsert(
                ['sr_no' => 'LV-2026-001'],
                ['employee_id' => $empId, 'leave_type_id' => $clId, 'from_date' => '2026-12-31', 'to_date' => '2026-12-31', 'duration_type' => 'Full', 'total_days' => 1, 'reliever_name' => 'Sureshbhai', 'reason' => 'Personal work', 'status' => 'Pending', 'created_at' => now(), 'updated_at' => now()]
            );
            if (! DB::table('leave_ledger')->where('employee_id', $empId)->exists()) {
                DB::table('leave_ledger')->insert(['employee_id' => $empId, 'leave_type_id' => $clId, 'year' => 2026, 'delta_days' => 10, 'source_type' => 'AnnualCredit', 'remarks' => '2026 CL Opening Credit', 'created_at' => now()]);
            }
        }

        // Also seed realistic entries in the active workspace register (`entries`)
        $demoEntries = [
            ['area' => 'Customers', 'ref' => '001', 'title' => 'KIPRA', 'qty' => 1, 'day' => '2026-12-01', 'owner' => $admin->id, 'status' => 'Open', 'details' => ['contact_person' => 'Purchase Team', 'phone' => '9825011223', 'gstin' => '24AABCK1234F1Z5', 'address' => 'GIDC Metoda, Rajkot']],
            ['area' => 'Customers', 'ref' => '002', 'title' => 'LUBI', 'qty' => 1, 'day' => '2026-12-01', 'owner' => $admin->id, 'status' => 'Open', 'details' => ['contact_person' => 'Vendor Cell', 'phone' => '9825044556', 'gstin' => '24AAACL5678G1Z2', 'address' => 'Nana Chiloda, Ahmedabad']],
            ['area' => 'Products', 'ref' => '90SB3', 'title' => '90 SB3 Stator Body', 'qty' => 1, 'day' => '2026-12-01', 'owner' => $admin->id, 'status' => 'Open', 'details' => ['unit' => 'pcs', 'drawing_number' => 'SM-90SB3', 'revision' => '02', 'material_grade' => 'FG 200', 'unit_price' => '850.00']],
            ['area' => 'Orders', 'ref' => '001', 'title' => 'IBC A5E38465247A AS', 'qty' => 450, 'day' => '2026-12-02', 'owner' => $admin->id, 'status' => 'Open', 'details' => ['customer' => 'KIPRA', 'po_number' => '5002966', 'due_date' => '2026-12-31', 'unit_price' => '3250.00', 'line_total' => 1462500]],
            ['area' => 'Invoices', 'ref' => '001', 'title' => '90 SB3 Stator Body', 'qty' => 100, 'day' => '2026-12-30', 'owner' => $admin->id, 'status' => 'Open', 'details' => ['customer' => 'LUBI', 'order_reference' => 'PO-2026-088', 'unit_price' => '850.00', 'hsn' => '7325', 'unit' => 'pcs', 'gst' => 18, 'tax_mode' => 'split', 'gstin' => '24AAACL5678G1Z2', 'state' => '24-Gujarat', 'total' => '100300.00']],
            ['area' => 'Foundry', 'ref' => 'H-026', 'title' => '90 SB3 Stator Body', 'qty' => 93, 'day' => '2026-12-30', 'owner' => $ops->id, 'status' => 'Open', 'details' => ['heat_number' => 'H-2026-001', 'grade' => 'FG 200', 'furnace' => 'Induction', 'shift' => 'Day', 'operator' => 'Rameshbhai']],
            ['area' => 'Complaints', 'ref' => 'CAPA-75', 'title' => 'Foot drill hole missing', 'qty' => 12, 'day' => '2026-12-12', 'owner' => $admin->id, 'status' => 'Open', 'details' => ['customer' => 'KIPRA', 'batch' => 'H-2026-001', 'assigned_to' => 'Jaykishan Dave', 'due_date' => '2026-12-20', 'contingency_plan' => '100% sorting', 'root_cause' => 'Fixture clamp loose', 'corrective_action' => 'Tightened fixture & poke-yoke']],
            ['area' => 'Leave', 'ref' => 'LV-SMR-001', 'title' => 'Casual', 'qty' => 1, 'day' => '2026-12-31', 'until' => '2026-12-31', 'owner' => $empUser->id, 'status' => 'Pending', 'details' => ['handover_to' => 'Sureshbhai', 'employee_code' => 'SM-EMP-007', 'department' => 'Foundry', 'designation' => 'VTL Operator', 'duration_type' => 'Full', 'emergency' => 'No']],
        ];

        foreach ($demoEntries as $entry) {
            if (! DB::table('entries')->where('area', $entry['area'])->where('ref', $entry['ref'])->exists()) {
                $id = DB::table('entries')->insertGetId([
                    'area' => $entry['area'],
                    'ref' => $entry['ref'],
                    'title' => $entry['title'],
                    'qty' => $entry['qty'],
                    'day' => $entry['day'],
                    'until' => $entry['until'] ?? null,
                    'details' => json_encode($entry['details'], JSON_THROW_ON_ERROR),
                    'owner' => $entry['owner'],
                    'status' => $entry['status'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
                DB::table('history')->insert(['entry_id' => $id, 'user_id' => $entry['owner'], 'action' => 'Created', 'created_at' => now()]);
            }
        }
    }
}
