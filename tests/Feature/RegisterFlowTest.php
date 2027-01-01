<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OrderPlanner;
use App\Services\SourceWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegisterFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_dispatch_part_is_resolved_from_the_current_plant(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $data = ['day' => '2027-01-01', 'qty' => 60];
        $this->post('/products', ['ref' => '005', 'title' => 'Pump housing', 'unit' => 'PCS', 'drawing_number' => 'PH-210', 'material_grade' => 'FG 200', 'revision' => '02', 'unit_price' => '250'] + $data)->assertSessionHasNoErrors();
        $id = DB::table('entries')->where('ref', '005')->value('id');
        $this->get('/dispatch?mode=new')->assertOk()->assertSee('dispatch-sku')->assertSee('dispatch-name')->assertSee('PH-210');
        $this->post('/dispatch', ['ref' => 'D1', 'product_id' => 999999] + $data)->assertSessionHasErrors('product_id');
        $this->post('/dispatch', ['ref' => 'D1', 'product_id' => $id, 'title' => 'Wrong'] + $data)->assertSessionHasNoErrors();
        $entry = DB::table('entries')->where('area', 'Dispatch')->first();
        $this->assertSame('Pump housing', $entry->title);
        $this->assertSame('005', json_decode($entry->details, true)['part']['sku']);
        $this->get('/dispatch?mode=view&id='.$entry->id)->assertOk()->assertSee('PH-210');
    }

    public function test_order_lines_planning_and_partial_dispatch(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $base = ['day' => '2027-01-01', 'qty' => 5];
        foreach (['customers', 'products', 'products'] as $index => $path) {
            $this->post('/'.$path, ['title' => 'Part'.$index, 'ref' => 'A'.$index] + $base)->assertSessionHasNoErrors();
        }
        $ids = DB::table('entries')->pluck('id', 'ref');
        $order = ['ref' => 'SO', 'customer_id' => $ids['A0'], 'product_id' => $ids['A1'], 'po_number' => 'P1', 'lines' => [['product_id' => $ids['A2'], 'qty' => 4, 'unit_price' => '12.55']]] + $base;
        $this->post('/orders', ['delivery_month' => '2027-01', 'week_1' => 6] + $order)->assertSessionHasErrors('delivery_month');
        $order += ['delivery_month' => '2027-01', 'week_1' => 3, 'week_2' => 2];
        $order['lines'][0] += ['delivery_month' => '2027-02', 'week_4' => 4];
        $this->post('/orders', $order)->assertSessionHasNoErrors();
        $this->assertSame([0, 0, 0, 4], json_decode(DB::table('entries')->where('ref', 'SO-2')->value('details'), true)['delivery_plan']);
        $this->assertSame([3, 2, 0, 0], json_decode(DB::table('entries')->where('ref', 'SO')->value('details'), true)['delivery_plan']);
        $this->assertDatabaseHas('entries', ['area' => 'Orders', 'ref' => 'SO-2', 'title' => 'Part2']);
        $id = DB::table('entries')->where('ref', 'SO')->value('id');
        $this->get('/production-plans?mode=new')->assertOk()->assertSee('SO-2');
        $this->post('/production-plans', ['source_id' => $id, 'title' => 'Part1'] + $base)->assertSessionHasNoErrors();
        $this->get('/orders?mode=view&id='.$id)->assertOk()->assertSee('Linked records')->assertSee('SO-2');
        $data = ['source_id' => $id, 'title' => 'Part1', 'qty' => 3] + $base;
        $this->get('/?area=Dispatch&mode=new')->assertOk()->assertSee('dispatch-name')->assertSee('stock-notice')->assertDontSee('remaining@else');
        $this->get('/stock-in?mode=new&sku=A1')->assertOk()->assertSee('value="A1"', false);
        $this->post('/dispatch', ['product_id' => $ids['A2']] + $data)->assertSessionHasErrors('product_id');
        $this->post('/dispatch', $data)->assertSessionHasErrors('qty');
        $this->assertDatabaseMissing('entries', ['area' => 'Dispatch']);
        $this->post('/stock-in', ['title' => 'A1', 'ref' => 'IN'] + $base)->assertSessionHasNoErrors();
        $this->post('/dispatch', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('entries', ['area' => 'Stock Out', 'title' => 'A1', 'qty' => 3]);
        if (is_dir('C:/satyam')) {
            $cells = $this->get('/erp/sources/603/2?entry='.$id)->assertOk()->viewData('changes');
            $this->assertSame('3', $cells['E8']);
            $this->assertSame('60%', $cells['F8']);
            $this->assertSame('2', $cells['G8']);
            $this->assertSame('4', $cells['G9']);
            $stockId = DB::table('entries')->where('area', 'Stock In')->value('id');
            $stock = $this->get('/erp/sources/602/8?entry='.$stockId)->assertOk()->viewData('changes');
            $this->assertSame('5', $stock['I6']);
            $this->assertSame('3', $stock['J6']);
            $this->assertSame('2', $stock['K6']);
            $file = tempnam(sys_get_temp_dir(), 'stock');
            try {
                file_put_contents($file, $this->get('/erp/sources/602/8?excel=1&entry='.$stockId)->assertOk()->getContent());
                $copy = new SourceWorkbook($file, 8);
                $this->assertSame('2', $copy->cells[6][11][1]);
                $this->assertSame('A1', $copy->cells[6][2][1]);
            } finally {
                unlink($file);
            }
        }
        $this->get('/dispatch?mode=new')->assertOk()->assertSee('2 of 5 remaining');
        $this->assertSame(2, app(OrderPlanner::class)->balances(null)['demand'][$ids['A1']]);
        $this->post('/dispatch', $data)->assertSessionHasErrors('qty');
        $this->get('/orders')->assertOk()->assertSee('Dispatch 3')->assertSee('Balance 2');
        $this->get('/production-plans')->assertOk()->assertSee('Foundry 0');
        $dispatch = DB::table('entries')->where('area', 'Dispatch')->value('id');
        $this->put('/dispatch/'.$dispatch, ['qty' => 6, 'title' => 'Part1', 'ref' => '001'] + $base)->assertSessionHasErrors('qty');
        $edit = ['ref' => '001', 'qty' => 2] + $data;
        $this->put('/dispatch/'.$dispatch, $edit)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('entries', ['area' => 'Stock Out', 'qty' => 2, 'source_id' => $dispatch]);
        $issue = DB::table('entries')->where('area', 'Stock Out')->value('id');
        $this->delete('/stock-out/'.$issue)->assertForbidden();
        $this->delete('/dispatch/'.$dispatch)->assertSessionHasNoErrors();
        $this->assertSoftDeleted('entries', ['id' => $issue]);
        $this->assertEquals(5, app(OrderPlanner::class)->balances(null)['physical']['A1']);
        $this->post('/purchases', ['title' => 'Bar', 'ref' => 'PO1'] + $base)->assertSessionHasNoErrors();
        $po = DB::table('entries')->where('area', 'Purchases')->value('id');
        $receipt = ['source_id' => $po, 'title' => 'Bar', 'qty' => 4] + $base;
        $this->post('/receipts', $receipt)->assertSessionHasNoErrors();
        $this->post('/receipts', $receipt)->assertSessionHasErrors('qty');
        $this->get('/receipts?mode=new')->assertOk()->assertSee('1 of 5 remaining');
        $this->delete('/orders/'.$id)->assertSessionHasErrors('ref');
        $this->post('/orders', ['ref' => 'SO', 'lines' => [['product_id' => $ids['A2'], 'qty' => 1]]] + $order)->assertSessionHasErrors('ref');
    }
}
