<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PaperReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_print_catalog_and_permissions(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->get('/')->assertOk()->assertSee('Hard copy reports');
        foreach (range(1, 45) as $id) {
            $this->get('/?paper='.$id)->assertOk()->assertSee(config('paper')[$id][1]);
        }
        $this->post('/entry', ['area' => 'Suppliers', 'day' => today()->toDateString(), 'title' => 'Test Forge', 'ref' => 'V01', 'qty' => 1])->assertSessionHasNoErrors();
        $this->get('/?area=Suppliers&paper=40')->assertOk()->assertSee('Test Forge');
        $this->get('/?area=Suppliers&paper=40&blank=1')->assertOk()->assertDontSee('Test Forge');
        $this->get('/?area=Suppliers&paper=45')->assertForbidden();
        $this->actingAs(User::factory()->create(['role' => 'Employee']))->get('/?paper=40')->assertForbidden();
    }
}
