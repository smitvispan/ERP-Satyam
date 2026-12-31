<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegisterTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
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
        $this->delete('/customers/2')->assertRedirect();
        $this->get('/customers?mode=new')->assertViewHas('suggestedRef', '003');
        $this->post('/customers', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('entries', ['area' => 'Customers', 'ref' => '003']);
        $this->get('/products?mode=new')->assertViewHas('suggestedRef', '001');
        $this->post('/customers', ['ref' => '999'] + $data)->assertSessionHasNoErrors();
        $this->get('/customers?mode=new')->assertViewHas('suggestedRef', '1000');
    }

    public function test_customer_does_not_need_quantity(): void
    {
        $data = ['title' => 'Example', 'day' => '2026-12-30', 'ref' => '001', 'address' => 'Industrial Estate'];
        $this->get('/customers?mode=new')->assertOk()->assertDontSee('name="qty"', false);
        $this->post('/customers', $data)->assertSessionHasNoErrors();
        $this->get('/customers?mode=edit&id=1')->assertOk()->assertDontSee('name="qty"', false);
        $this->put('/customers/1', ['title' => 'Updated'] + $data)->assertSessionHasNoErrors();
        $this->get('/customers?mode=view&id=1')->assertOk()->assertSee('Updated')->assertSee('Industrial Estate')->assertDontSee('Quantity');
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
            $id = $i + 1;
            foreach (['view', 'edit', 'delete'] as $mode) {
                $this->get($base.'&mode='.$mode.'&id='.$id)->assertOk();
            }
            $this->put('/entry/'.$id, ['notes' => 'New note'] + $data)->assertSessionHasNoErrors();
            $this->get($base.'&mode=view&id='.$id)->assertSee('New note');
        }
        $this->get('/?area=Customers&id=1&mode=view')->assertSee('1234');
        $this->delete('/entry/1')->assertRedirect();
        $this->get('/?area=Customers&mode=view&id=1')->assertNotFound();
        $this->delete('/entry/7')->assertSessionHasErrors('qty');
        $this->assertDatabaseHas('entries', ['id' => 7, 'deleted_at' => null]);
        $this->actingAs(User::factory()->create(['role' => 'Employee']));
        $this->delete('/entry/2')->assertForbidden();
        $this->get('/?area=Leave&mode=view&id=17')->assertNotFound();
    }

    public function test_team(): void
    {
        $this->get('/?area=Team&mode=new')->assertOk();
        $d = ['role' => 'Employee', 'name' => 'Worker', 'email' => 'worker@example.org', 'password' => 'abcdef123456'];
        $this->post('/team', $d)->assertSessionHasNoErrors();
        foreach (['view', 'edit', 'delete'] as $mode) {
            $this->get('/?area=Team&id=2&mode='.$mode)->assertOk();
        }
        $this->put('/team/2', ['name' => 'Changed', 'password' => ''] + $d)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('users', ['name' => 'Changed']);
        $this->delete('/team/1')->assertForbidden();
        $this->delete('/team/2')->assertRedirect();
        $this->assertSoftDeleted('users', ['id' => 2]);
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
        $this->put('/entry/1', $data)->assertSessionHas('ok', 'Product updated - Gear');
        $this->post('/state/1', ['action' => 'Closed'])->assertSessionHas('ok', 'Entry closed - P1');
        $this->delete('/entry/1')->assertSessionHas('ok', 'Product deleted - Gear');
    }
}
