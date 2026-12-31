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
