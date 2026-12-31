<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeRightsTest extends TestCase
{
    use RefreshDatabase;

    public function test_employee_access_is_scoped_on_dashboard_and_every_write(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $data = ['role' => 'Employee', 'email' => 'worker@example.test', 'name' => 'Worker'];
        $this->actingAs($admin)->post('/team', $data + ['password' => 'test-password', 'rights' => ['Products' => ['view']]])->assertSessionHasNoErrors();
        $worker = User::whereEmail($data['email'])->firstOrFail();
        $product = ['area' => 'Products', 'ref' => 'A1', 'title' => 'Pinion', 'day' => '2026-12-30', 'qty' => 2];
        $this->post('/entry', $product)->assertSessionHasNoErrors();
        $this->post('/entry', ['area' => 'Orders', 'title' => 'Hidden order'] + $product)->assertSessionHasNoErrors();
        $this->get('/?area=Orders')->assertSee('Order added - Hidden order');
        $this->actingAs($worker)->get('/')->assertOk()->assertSee('Pinion')->assertDontSee('Hidden order')->assertDontSee('Stock In')->assertDontSee('Request leave')->assertDontSee('Orders summary')->assertViewHas('counts', fn ($counts) => $counts->sum() === 1);
        $this->get('/?area=Products')->assertOk()->assertDontSee('New entry')->assertDontSee('Edit Pinion')->assertDontSee('Delete Pinion');
        $this->get('/?area=Products&id=1&mode=view')->assertOk()->assertDontSee('Close entry');
        foreach (['/?area=Products&mode=new', '/?area=Products&id=1&mode=edit', '/?area=Products&id=1&mode=delete', '/?area=Orders', '/?area=Team', '/?area=Leave'] as $url) {
            $this->get($url)->assertForbidden();
        }
        $this->post('/entry', $product)->assertForbidden();
        $this->put('/entry/1', $product)->assertForbidden();
        $this->delete('/entry/1')->assertForbidden();
        $this->post('/state/1', ['action' => 'Closed'])->assertForbidden();
        $this->put('/team/'.$worker->id, $data + ['role' => 'Admin'])->assertForbidden();

        $this->actingAs($admin)->put('/team/'.$worker->id, $data + ['rights' => ['Products' => ['view', 'edit', 'add']]])->assertSessionHasNoErrors();
        $this->actingAs($worker->refresh())->put('/entry/1', ['title' => 'Gear'] + $product)->assertSessionHasNoErrors();
        $this->post('/entry', ['ref' => 'B1'] + $product)->assertSessionHasNoErrors();
        $this->delete('/entry/1')->assertForbidden();
        $this->post('/state/1', ['action' => 'Closed'])->assertForbidden();
        $this->actingAs($admin)->put('/team/'.$worker->id, $data + ['rights' => ['Products' => ['view', 'delete', 'close']]])->assertSessionHasNoErrors();
        $this->actingAs($worker->refresh())->put('/entry/1', $product)->assertForbidden();
        $this->delete('/entry/3')->assertRedirect();
        $this->post('/state/1', ['action' => 'Closed'])->assertRedirect();
        $this->actingAs($admin)->put('/team/'.$worker->id, $data)->assertSessionHasNoErrors();
        $this->actingAs($worker->refresh())->get('/')->assertSee('No modules assigned')->assertDontSee('Gear');
        $this->get('/?area=Products')->assertForbidden();
    }

    public function test_invalid_grants_are_rejected(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        foreach ([['Team' => ['view']], ['Products' => ['edit']], ['Products' => ['view', 'approve']], ['Leave' => ['view', 'close']]] as $rights) {
            $this->post('/team', ['name' => 'Worker', 'email' => 'staff@example.test', 'role' => 'Employee', 'password' => 'test-password', 'rights' => $rights])->assertSessionHasErrors();
        }
        $this->assertDatabaseCount('users', 1);
    }
}
