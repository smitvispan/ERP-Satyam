<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use App\Services\OrderPlanner;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderPlannerTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_uses_master_records_and_excludes_its_own_demand_on_edit(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $base = ['qty' => 1, 'day' => '2026-12-30'];
        $this->post('/customers', ['title' => 'Metal Works', 'ref' => 'C1'] + $base)->assertSessionHasNoErrors();
        $this->post('/products', ['title' => 'Gear', 'ref' => 'P1', 'material_grade' => 'EN8', 'unit_price' => '25.50'] + $base)->assertSessionHasNoErrors();
        $this->post('/stock-in', ['title' => 'P1', 'ref' => 'IN1', 'qty' => 12] + $base)->assertSessionHasNoErrors();
        $this->post('/stock-out', ['title' => 'P1', 'ref' => 'OUT1', 'qty' => 2] + $base)->assertSessionHasNoErrors();
        $this->get('/orders?mode=new')->assertOk()->assertSee('Metal Works')->assertSee('Gear');
        $order = ['ref' => 'SO1', 'customer_id' => 1, 'product_id' => 2, 'qty' => 7, 'unit_price' => '25.50', 'title' => 'invalid', 'customer' => 'invalid', 'linked_order' => 1] + $base;
        $this->post('/orders', ['ref' => 'SO0', 'title' => 'Gear'] + $base)->assertSessionHasErrors('customer_id');
        $this->post('/orders', ['customer_id' => 2] + $order)->assertSessionHasErrors('customer_id');
        $this->post('/orders', $order)->assertSessionHasNoErrors();
        $saved = Order::records()->firstOrFail();
        $this->assertSame('Gear', $saved->title);
        $this->assertSame('Metal Works', $saved->details['customer']);
        $this->assertSame('EN8', $saved->details['part']['material_grade']);
        $this->assertEquals(178.5, $saved->details['line_total']);
        $this->get('/?area=Orders&mode=view&id='.$saved->id)->assertSee('178.50');
        $planner = app(OrderPlanner::class);
        $this->assertEquals(10, $planner->balances(null)['physical']['P1']);
        $this->assertEquals(7, $planner->balances(null)['demand'][2]);
        $this->assertEmpty($planner->balances($saved->id)['demand']);
        $this->post('/state/'.$saved->id, ['action' => 'Closed'])->assertSessionHasNoErrors();
        $this->assertEmpty($planner->balances(null)['demand']);
        $this->actingAs(User::factory()->create(['role' => 'Employee', 'module_rights' => ['Orders' => ['view', 'add']]]));
        $this->get('/orders?mode=new')->assertOk()->assertDontSee('Metal Works')->assertDontSee('EN8');
        $this->post('/orders', ['ref' => 'SO2'] + $order)->assertForbidden();
        $this->get('/products')->assertForbidden();
    }
}
