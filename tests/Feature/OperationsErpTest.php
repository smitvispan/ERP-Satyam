<?php

namespace Tests\Feature;

use App\Models\ErpDefectType;
use App\Models\ErpItem;
use App\Models\ErpMachine;
use App\Models\Plant;
use App\Models\User;
use Database\Seeders\FoundationSeeder;
use Database\Seeders\MasterSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class OperationsErpTest extends TestCase
{
    use RefreshDatabase;

    public function test_masters_import_stock_production_quality_and_analytics(): void
    {
        $this->seed(FoundationSeeder::class);
        $this->seed(MasterSeeder::class);

        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin);

        $plant = Plant::query()->where('code', 'SM-U1')->firstOrFail();

        $this->post('/erp/masters/items', [
            'item_code' => '90SB3',
            'name' => '90 SB3 Stator Body',
            'frame_size' => '90',
            'material_grade' => 'FG 200',
            'casting_weight_kg' => '7.950',
            'hsn_code' => '7325',
        ])->assertRedirect();

        $item = ErpItem::query()->where('item_code', '90SB3')->firstOrFail();

        $this->post('/erp/masters/aliases', [
            'item_id' => $item->id,
            'customer_name' => 'KIPRA',
            'customer_part_code' => '001600605010',
        ])->assertRedirect();
        $this->assertDatabaseHas('erp_customer_aliases', ['customer_part_code' => '001600605010']);

        $csv = UploadedFile::fake()->createWithContent('items.csv', "item_code,name,frame_size,material_grade,casting_weight_kg,hsn_code\n90SB5,90 SB5 Stator,90,FG 200,7.32,7325\n");
        $this->post('/erp/import', ['module' => 'items', 'file' => $csv])->assertRedirect();
        $this->assertDatabaseHas('erp_items', ['item_code' => '90SB5']);
        $this->assertDatabaseHas('erp_import_batches', ['module' => 'Items', 'imported_rows' => 1]);

        $this->post('/erp/production/heats', [
            'plant_id' => $plant->id,
            'item_id' => $item->id,
            'heat_no' => 'H-2026-001',
            'furnace' => 'Induction',
            'heat_date' => '2026-12-30',
            'shift' => 'Day',
            'material_grade' => 'FG 200',
            'charge_weight_kg' => '500',
            'lab_status' => 'Passed',
            'poured_qty' => 50,
            'good_qty' => 48,
            'rejected_qty' => 2,
        ])->assertRedirect();
        $this->assertDatabaseHas('erp_stock_movements', ['location_stage' => 'Foundry', 'direction' => 'IN', 'qty' => 48]);

        $this->post('/erp/stock-ledger', [
            'plant_id' => $plant->id,
            'item_id' => $item->id,
            'location_stage' => 'Foundry',
            'direction' => 'OUT',
            'qty' => 100,
        ])->assertSessionHasErrors('qty');

        $transfer = ['plant_id' => $plant->id, 'item_id' => $item->id, 'location_stage' => 'Foundry', 'to_stage' => 'MachineShop', 'direction' => 'TRANSFER', 'qty' => 30, 'reference_no' => 'TX-TEST'];
        $this->post('/erp/stock-ledger', $transfer)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('erp_stock_movements', ['reference_no' => 'TX-TEST', 'location_stage' => 'MachineShop', 'qty' => 30, 'direction' => 'IN']);
        $this->assertDatabaseHas('erp_stock_movements', ['reference_no' => 'TX-TEST', 'location_stage' => 'Foundry', 'qty' => 30, 'direction' => 'OUT']);
        $this->post('/erp/stock-ledger', $transfer)->assertSessionHasErrors('qty');
        $this->post('/erp/stock-ledger', ['to_stage' => 'Foundry'] + $transfer)->assertSessionHasErrors('to_stage');
        $this->assertSame(2, DB::table('erp_stock_movements')->where('reference_no', 'TX-TEST')->count());
        $machine = ErpMachine::query()->where('code', 'VTL-01')->firstOrFail();
        $this->post('/erp/production/jobs', [
            'job_no' => 'JOB-001',
            'machine_id' => $machine->id,
            'item_id' => $item->id,
            'job_date' => '2026-12-30',
            'shift' => 'Day',
            'operation_type' => 'F',
            'std_qty' => 33,
            'actual_qty' => 30,
        ])->assertRedirect();
        $this->assertDatabaseHas('erp_job_cards', ['job_no' => 'JOB-001']);

        $defect = ErpDefectType::query()->where('code', 'BH')->firstOrFail();
        $this->post('/erp/quality/rejections', [
            'item_id' => $item->id,
            'defect_type_id' => $defect->id,
            'rejection_date' => '2026-12-30',
            'stage' => 'Foundry',
            'prod_qty' => 100,
            'rej_qty' => 5,
        ])->assertRedirect();
        $this->assertDatabaseHas('erp_rejections', ['ok_qty' => 95, 'rej_pct' => 5.00]);

        $this->get('/erp/masters')->assertOk()->assertSee('90SB3');
        $this->get('/erp/import')->assertOk()->assertSee('items.csv');
        $this->get('/erp/stock-ledger')->assertOk()->assertSee('90SB3');
        $this->get('/erp/production')->assertOk()->assertSee('H-2026-001')->assertSee('JOB-001');
        $this->get('/erp/quality')->assertOk()->assertSee('5.00%');
        $this->get('/erp/analytics')->assertOk()->assertSee('Foundry Yield')->assertSee('96%');

        $this->actingAs(User::factory()->create(['role' => 'Employee']));
        $this->get('/erp/masters')->assertForbidden();
        $this->get('/erp/stock-ledger')->assertForbidden();
        $this->get('/erp/analytics')->assertForbidden();
    }
}
