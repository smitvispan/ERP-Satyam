<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
    }

    public function test_stock_movements_on_strict_database(): void
    {
        $data = ['title' => 'RM-101', 'day' => '2027-01-01', 'qty' => 10, 'ref' => 'IN-1'];
        $this->post('/stock-in', $data)->assertRedirect()->assertSessionHasNoErrors();
        $id = DB::table('entries')->where('ref', 'IN-1')->value('id');
        $this->get('/stock-in')->assertOk()->assertSee('RM-101');
        $this->post('/stock-out', ['ref' => 'OUT-1', 'qty' => 6] + $data)->assertRedirect()->assertSessionHasNoErrors();
        $this->put('/stock-in/'.$id, ['qty' => 5] + $data)->assertSessionHasErrors('qty');
        $this->delete('/stock-in/'.$id)->assertSessionHasErrors('qty');
        $this->assertDatabaseHas('entries', ['id' => $id, 'qty' => 10, 'deleted_at' => null]);
        $this->post('/stock-out', ['ref' => 'OUT-2', 'qty' => 4] + $data)->assertSessionHasNoErrors();
        $this->post('/stock-out', ['ref' => 'OUT-3', 'qty' => 1] + $data)->assertSessionHasErrors('qty');
        $this->assertDatabaseMissing('entries', ['ref' => 'OUT-3']);
    }

    public function test_reference_sequence_is_independent_and_accepts_manual_codes(): void
    {
        $data = ['title' => 'Works', 'day' => '2026-12-30', 'qty' => 1];
        $this->get('/customers?mode=new')->assertViewHas('suggestedRef', '001');
        $preview = ['ref' => '001', 'suggested_ref' => '001'];
        $this->post('/customers', $preview + $data)->assertSessionHasNoErrors();
        $this->post('/customers', $preview + $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('entries', ['area' => 'Customers', 'ref' => '002']);
        $this->post('/customers', ['ref' => 'C-A', 'suggested_ref' => '003'] + $data)->assertSessionHasNoErrors();
        $this->post('/customers', ['ref' => 'C-A'] + $data)->assertSessionHasErrors('ref');
        $this->delete('/customers/'.DB::table('entries')->where('ref', '002')->value('id'))->assertRedirect();
        $this->get('/customers?mode=new')->assertViewHas('suggestedRef', '003');
        $this->post('/customers', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('entries', ['area' => 'Customers', 'ref' => '003']);
        $this->get('/products?mode=new')->assertViewHas('suggestedRef', '001');
        $this->post('/customers', ['ref' => '999'] + $data)->assertSessionHasNoErrors();
        $this->get('/customers?mode=new')->assertViewHas('suggestedRef', '1000');
    }

    public function test_stock_forms_combine_all_part_sources_by_reference(): void
    {
        $this->post('/products', ['ref' => 'P01', 'title' => 'Gear', 'day' => '2026-12-30', 'qty' => 1])->assertSessionHasNoErrors();
        DB::table('products')->insert(['sku' => 'P02', 'name' => 'Hub']);
        DB::table('erp_items')->insert([
            ['item_code' => 'P03', 'name' => 'Ring'],
            ['item_code' => 'P01', 'name' => 'Duplicate'],
        ]);

        foreach (['/?area=Stock+In&mode=new', '/?area=Stock+Out&mode=new', '/stock-in?mode=new', '/stock-out?mode=new'] as $url) {
            $this->get($url)->assertOk()->assertViewHas('stockParts', fn (Collection $parts): bool => $parts->pluck('title', 'ref')->all() === ['P01' => 'Gear', 'P02' => 'Hub', 'P03' => 'Ring'] && $parts->count() === 3);
        }
    }

    public function test_examples_and_non_quantity_forms(): void
    {
        foreach (['Suppliers', 'Complaints', 'Maintenance'] as $area) {
            $this->get('/?area='.$area.'&mode=new')->assertOk()->assertSee('Data entry example')->assertDontSee('name="qty"', false);
            $this->post('/entry', ['area' => $area, 'title' => 'Trial', 'day' => '2027-01-01', 'ref' => 'T1'])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('entries', ['area' => $area, 'ref' => 'T1']);
        }
        foreach (config('registers') as $area => $labels) {
            $this->assertEmpty(array_diff($labels, array_keys(config('entry_examples')[$area]['fields'])));
        }
    }

    public function test_customer_does_not_need_quantity(): void
    {
        $data = ['title' => 'Example', 'day' => '2026-12-30', 'ref' => '001', 'address' => 'Industrial Estate'];
        $this->get('/customers?mode=new')->assertOk()->assertDontSee('name="qty"', false);
        $this->post('/customers', $data)->assertSessionHasNoErrors();
        $customer = DB::table('entries')->where('area', 'Customers')->value('id');
        $this->get('/customers?mode=edit&id='.$customer)->assertOk()->assertDontSee('name="qty"', false);
        $this->put('/customers/'.$customer, ['title' => 'Updated'] + $data)->assertSessionHasNoErrors();
        $this->get('/customers?mode=view&id='.$customer)->assertOk()->assertSee('Updated')->assertSee('Industrial Estate')->assertDontSee('Quantity');
        $this->get('/orders?mode=new')->assertSee('name="qty"', false);
    }

    public function test_register_screens(): void
    {
        foreach (array_keys(config('registers')) as $i => $area) {
            $base = '/?area='.urlencode($area);
            $this->get($base.'&mode=new')->assertOk()->assertDontSee('<dialog', false);
            $data = ['area' => $area, 'ref' => 'R1', 'title' => $area === 'Leave' ? 'Sick' : 'Gear', 'day' => '2026-12-29', 'until' => '2026-12-31', 'qty' => 5, 'phone' => '1234'];
            if ($area === 'Invoices') {
                $data += ['customer' => 'Demo Works', 'unit_price' => '10.50'];
            }
            $this->post('/entry', $data)->assertSessionHasNoErrors();
            $this->get($base)->assertOk()->assertSee('class="filters"', false)->assertSee($data['title']);
            $this->get($base.'&status='.($area === 'Leave' ? 'Approved' : 'Closed'))->assertOk()->assertDontSee($data['title']);
            $id = $ids[$area] = DB::table('entries')->where('area', $area)->value('id');
            foreach (['view', 'edit', 'delete'] as $mode) {
                $this->get($base.'&mode='.$mode.'&id='.$id)->assertOk();
            }
            $this->put('/entry/'.$id, ['notes' => 'New note'] + $data)->assertSessionHasNoErrors();
            $this->get($base.'&mode=view&id='.$id)->assertSee('New note');
        }
        $this->get('/?area=Customers&id='.$ids['Customers'].'&mode=view')->assertSee('1234');
        $this->delete('/entry/'.$ids['Customers'])->assertRedirect();
        $this->get('/?area=Customers&mode=view&id='.$ids['Customers'])->assertNotFound();
        $this->delete('/entry/'.$ids['Stock In'])->assertSessionHasErrors('qty');
        $this->assertDatabaseHas('entries', ['id' => $ids['Stock In'], 'deleted_at' => null]);
        $this->actingAs(User::factory()->create(['role' => 'Employee']));
        $this->delete('/entry/'.$ids['Suppliers'])->assertForbidden();
        $this->get('/?area=Leave&mode=view&id='.$ids['Leave'])->assertNotFound();
    }

    public function test_team(): void
    {
        $this->get('/?area=Team&mode=new')->assertOk();
        $d = ['role' => 'Employee', 'name' => 'Worker', 'email' => 'worker@example.org', 'password' => 'abcdef123456'];
        $this->post('/team', $d)->assertSessionHasNoErrors();
        $worker = User::where('email', $d['email'])->value('id');
        foreach (['view', 'edit', 'delete'] as $mode) {
            $this->get('/?area=Team&id='.$worker.'&mode='.$mode)->assertOk();
        }
        $this->put('/team/'.$worker, ['name' => 'Changed', 'password' => ''] + $d)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['name' => 'Changed']);
        $this->delete('/team/'.auth()->id())->assertForbidden();
        $this->delete('/team/'.$worker)->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => $worker]);
    }

    public function test_action_messages_are_specific_and_shown_once(): void
    {
        $this->post('/exit')->assertSessionHas('status', 'You have signed out successfully.');
        $admin = User::firstOrFail();
        $admin->update(['password' => 'test-password-123']);
        $this->post('/access', ['email' => $admin->email, 'password' => 'test-password-123'])->assertSessionHas('ok', 'Welcome back, '.$admin->name.'!');
        $this->get('/')->assertSee('Welcome back,');
        $this->get('/')->assertDontSee('Welcome back,');
        $data = ['area' => 'Products', 'ref' => 'P1', 'title' => 'Gear', 'day' => '2026-12-29', 'qty' => 1];
        $this->post('/entry', $data)->assertSessionHas('ok', 'Product added - Gear');
        $this->get('/?area=Products')->assertSee('Product added - Gear');
        $id = DB::table('entries')->where('ref', 'P1')->value('id');
        $this->put('/entry/'.$id, $data)->assertSessionHas('ok', 'Product updated - Gear');
        $this->post('/state/'.$id, ['action' => 'Closed'])->assertSessionHas('ok', 'Entry closed - P1');
        $this->delete('/entry/'.$id)->assertSessionHas('ok', 'Product deleted - Gear');
    }
}
