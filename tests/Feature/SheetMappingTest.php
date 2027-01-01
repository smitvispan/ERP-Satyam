<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use App\Services\SheetMapping;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SheetMappingTest extends TestCase
{
    use RefreshDatabase;

    public function test_plant_reports_replace_historical_data_and_compute_stock(): void
    {
        if (! is_dir('C:/satyam')) {
            $this->markTestSkipped('Local workbooks required');
        }
        Storage::fake('local');
        $this->seed(FoundationSeeder::class);
        [$plant,$other] = Plant::pluck('id')->all();
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin);
        $this->get('/erp/sources/600/3')->assertSee('Fill from ERP');
        foreach ([$plant, $other] as $id) {
            DB::table('employees')->insert(['name' => 'Employee'.$id, 'employee_code' => 'EMP'.$id, 'plant_id' => $id, 'designation' => 'Supervisor']);
        }
        DB::table('erp_machines')->insert(['name' => 'Mill', 'code' => 'TEST-01', 'machine_type' => 'CNC', 'plant_id' => $plant]);
        DB::table('erp_instruments')->insert(['name' => 'Gauge', 'unique_no' => 'TEST-02', 'plant_id' => $plant]);
        foreach (['Orders', 'Production Plans', 'Foundry', 'Products', 'Complaints', 'Maintenance', 'Receipts', 'Stock In', 'Stock Out'] as $area) {
            DB::table('entries')->insert(['area' => $area, 'day' => '2027-01-10', 'owner' => $admin->id, 'plant_id' => $plant, 'ref' => 'ABC', 'qty' => $area === 'Stock Out' ? 3 : 5, 'title' => 'Gear', 'status' => 'Open']);
        }
        foreach ([[$plant, '2026-12-31'], [$plant, '2027-02-01'], [$other, '2027-01-01']] as $n => [$p,$date]) {
            DB::table('entries')->insert(['area' => 'Stock In', 'day' => $date, 'owner' => $admin->id, 'plant_id' => $p, 'ref' => 'Test'.$n, 'qty' => 10, 'title' => 'Gear', 'status' => 'Open']);
        }
        $order = DB::table('entries')->where('area', 'Orders')->value('id');
        foreach (['2027-01-10', '2027-02-01'] as $i => $day) {
            DB::table('entries')->insert(['area' => 'Dispatch', 'source_id' => $order, 'ref' => 'DSP'.$i, 'title' => 'Gear', 'qty' => 2, 'day' => $day, 'owner' => $admin->id, 'status' => 'Open', 'plant_id' => $plant]);
        }
        DB::table('entries')->where('id', $order)->update(['day' => '2026-12-01', 'details' => json_encode(['delivery_month' => '2027-01', 'delivery_plan' => [1, 2, 1, 1]])]);
        $query = '?month=2027-01&plant='.$plant;
        foreach (SheetMapping::REPORTS as $form => $map) {
            $response = $this->get('/erp/sources/'.$form.$query)->assertOk();
            $data = $response->viewData('changes');
            foreach ($data as $cell => $value) {
                if ($value !== '') {
                    $this->assertStringContainsString('data-cell="'.$cell.'"', $response->getContent(), $form.' '.$cell);
                }
            }
            $this->assertNotEmpty($data);
            if ($form === '603/2') {
                $this->assertSame('1', $data['Q8']);
                $this->assertSame('2', $data['T8']);
                $this->assertSame('0', $data['X8']);
                $this->assertSame('40%', $data['F8']);
                $this->assertSame('3', $data['G8']);
            }
            if ($form === '600/3') {
                $this->assertSame('Employee'.$plant, $data['B6']);
                $this->assertSame('', $data['D6']);
                $this->assertSame('', $data['B7']);
            }
            if ($form === '602/8') {
                $this->assertSame('12', $data['K6']);
            }
        }
        $this->get('/erp/sources/602/8'.$query.'&excel=1')->assertOk()->assertDownload();
        for ($i = 1; $i <= 12; $i++) {
            DB::table('entries')->insert(['area' => 'Complaints', 'ref' => 'TEST'.$i, 'title' => 'Issue '.$i, 'qty' => 1, 'day' => '2027-01-12', 'owner' => $admin->id, 'status' => 'Open', 'plant_id' => $plant]);
        }
        $this->get('/erp/sources/604/7'.$query)->assertSee('Next batch');
        $this->get('/erp/sources/604/7'.$query.'&batch=2')->assertSee('Previous batch')->assertSee('Issue 12')->assertSee('Issue 11')->assertDontSee('Issue 10');
        $this->post('/erp/sources/602/8'.$query, ['snapshot' => 'stale', 'title' => 'Trial', 'changes' => '{}'])->assertStatus(409);
    }
}
