<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\RegisterWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RegisterWorkbookTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_admin_can_close_capa(): void
    {
        $worker = User::factory()->create(['role' => 'Operations']);
        $this->actingAs($worker)->post('/complaints', ['title' => 'Crack', 'ref' => 'C1', 'day' => '2027-01-01', 'qty' => 1])->assertSessionHasNoErrors();
        $this->get('/complaints?mode=view&id=1')->assertDontSee('Approve and close CAPA');
        $this->post('/state/1', ['action' => 'Closed'])->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->get('/complaints?mode=view&id=1')->assertSee('CAPA (Old)')->assertSee('CAPA (New)');
        $this->post('/state/1', ['action' => 'Closed', 'decision_note' => 'Checked'])->assertRedirect();
        $this->get('/complaints?mode=view&id=1')->assertSee('Checked');
        $this->put('/complaints/1', ['title' => 'Crack', 'ref' => 'C1', 'day' => '2027-01-01', 'qty' => 1, 'notes' => 'Follow-up'])->assertSessionHasNoErrors();
        $this->get('/complaints?mode=view&id=1')->assertSee('Checked');
        $this->post('/state/1', ['action' => 'Closed'])->assertStatus(409);
    }

    public function test_source_cells_match_registers(): void
    {
        if (! is_dir('C:/satyam')) {
            $this->markTestSkipped('Local source directory required');
        }
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin);
        foreach (RegisterWorkbook::FORMS as $area => $forms) {
            $id = DB::table('entries')->insertGetId(['area' => $area, 'title' => 'Part A', 'day' => '2027-01-01', 'qty' => 10, 'ref' => 'R1', 'owner' => $admin->id, 'status' => 'Open', 'created_at' => now(), 'updated_at' => now(), 'details' => json_encode(['machine' => 'Lathe', 'customer' => 'Works'])]);
            foreach ($forms as $target => $label) {
                $response = $this->get('/erp/sources/'.$target.'?entry='.$id)->assertOk()->assertViewHas('changes', fn (array $cells): bool => count($cells) > 0);
                foreach (array_keys($response->viewData('changes')) as $cell) {
                    $this->assertStringContainsString('data-cell="'.$cell.'"', $response->getContent(), $target.' '.$cell);
                }
            }
        }
        $this->get('/erp/sources/603/2?entry=1')->assertNotFound();
    }
}
