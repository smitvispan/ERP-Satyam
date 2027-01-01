<?php

namespace Tests\Feature;

use App\Models\Department;
use App\Models\ErpRole;
use App\Models\Plant;
use App\Models\User;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FoundationTest extends TestCase
{
    use RefreshDatabase;

    public function test_foundation_seeder_and_admin_routes_work(): void
    {
        $this->seed(FoundationSeeder::class);

        $this->assertDatabaseHas('plants', ['code' => 'SM-U1']);
        $this->assertDatabaseHas('departments', ['code' => 'FDY']);
        $this->assertDatabaseHas('erp_roles', ['slug' => 'super-admin']);

        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin);

        $this->get('/erp')->assertOk()->assertSee('Enterprise Foundation')->assertSee('SM-U1');
        $this->get('/erp/plants')->assertOk()->assertSee('Satyam Metals Unit-1 (Shapar)');
        $this->get('/erp/departments')->assertOk()->assertSee('Foundry');
        $this->get('/erp/roles')->assertOk()->assertSee('Super Admin');
        $this->get('/erp/settings')->assertOk()->assertSee('planning.multiplier');
        $this->get('/erp/audit-logs')->assertOk();

        $this->post('/erp/plants', [
            'code' => 'SM-U3',
            'name' => 'Satyam Unit 3',
            'location' => 'Metoda',
        ])->assertRedirect();
        $this->assertDatabaseHas('plants', ['code' => 'SM-U3']);
        $this->assertDatabaseHas('audit_logs', ['module' => 'Plants', 'action' => 'Created']);

        $plant = Plant::query()->where('code', 'SM-U3')->firstOrFail();
        $this->post('/erp/departments', [
            'plant_id' => $plant->id,
            'code' => 'U3-QC',
            'name' => 'Unit 3 QC',
        ])->assertRedirect();
        $this->assertTrue(Department::query()->where('code', 'U3-QC')->exists());

        $this->get('/erp/search?q=SM-U3')->assertOk()->assertJsonFragment(['type' => 'Plant']);

        $role = ErpRole::query()->where('slug', 'employee')->firstOrFail();
        $this->put('/erp/roles/'.$role->id.'/permissions', ['permissions' => []])->assertRedirect();
        $this->assertDatabaseHas('audit_logs', ['module' => 'Roles', 'action' => 'PermissionsUpdated']);
    }

    public function test_account_scope_and_login(): void
    {
        $this->seed(FoundationSeeder::class);
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin);
        $this->get('/team?mode=new')->assertOk()->assertSee('Account status');
        $dept = Department::firstOrFail();
        $data = ['name' => 'Worker', 'email' => 'worker@example.test', 'role' => 'Employee', 'password' => 'temporary-test-only', 'is_active' => 0, 'plant_id' => $dept->plant_id, 'department_id' => $dept->id];
        $this->post('/team', ['plant_id' => null] + $data)->assertSessionHasErrors('plant_id');
        $this->post('/team', $data)->assertSessionHasNoErrors();
        $worker = User::whereEmail($data['email'])->firstOrFail();
        $this->assertDatabaseHas('audit_logs', ['module' => 'Team', 'record_id' => $worker->id]);
        $this->get('/team?mode=view&id='.$worker->id)->assertOk()->assertSee($dept->name)->assertSee('Inactive');
        $this->actingAs($worker)->get('/')->assertRedirect('/');
        $this->assertGuest();
        $this->post('/access', $data)->assertSessionHasErrors();
        $this->assertGuest();
        $worker->forceFill(['is_active' => true])->save();
        $this->post('/access', $data)->assertSessionHasNoErrors();
        $this->assertAuthenticatedAs($worker);
        $this->assertNotNull($worker->refresh()->last_login_at);
    }

    public function test_lookup_uses_module_rights(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->post('/customers', ['title' => 'Private Customer', 'day' => '2026-12-31'])->assertSessionHasNoErrors();
        $this->getJson('/workspace/lookup?q=Private')->assertOk()->assertJsonCount(1);
        $this->getJson('/workspace/lookup')->assertOk()->assertJsonCount(0);
        $this->actingAs(User::factory()->create(['role' => 'Employee']));
        $this->getJson('/workspace/lookup?q=Private')->assertOk()->assertJsonCount(0);
    }

    public function test_non_admin_cannot_access_foundation_routes(): void
    {
        $employee = User::factory()->create(['role' => 'Employee']);
        $this->actingAs($employee);

        $this->get('/erp')->assertForbidden();
        $this->get('/erp/plants')->assertForbidden();
        $this->post('/erp/plants', ['code' => 'X1', 'name' => 'Test'])->assertForbidden();
        $this->get('/erp/audit-logs')->assertForbidden();
    }
}
