<?php

namespace Tests\Feature;

use App\Models\Plant;
use App\Models\User;
use Database\Seeders\FoundationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PlantScopeTest extends TestCase
{
    use RefreshDatabase;

    public function test_plant_is_fixed_at_creation_and_enforced(): void
    {
        $this->seed(FoundationSeeder::class);
        $ids = Plant::pluck('id');
        $one = User::factory()->create(['role' => 'Operations', 'plant_id' => $ids[0]]);
        $two = User::factory()->create(['role' => 'Operations', 'plant_id' => $ids[1]]);
        $this->actingAs($one);
        $this->post('/customers', ['title' => 'Scoped Buyer', 'day' => '2027-01-01', 'plant_id' => $ids[1]])->assertSessionHasNoErrors();
        $id = DB::table('entries')->value('id');
        $this->assertDatabaseHas('entries', ['id' => $id, 'plant_id' => $ids[0]]);
        $this->flushSession();
        $this->actingAs($two);
        $this->get('/customers')->assertDontSee('Scoped Buyer');
        $this->getJson('/workspace/lookup?q=Scoped')->assertJsonCount(0);
        $this->get('/customers?mode=view&id='.$id)->assertNotFound();
        $this->get('/documents/'.$id.'/pdf')->assertNotFound();
        $this->delete('/customers/'.$id)->assertNotFound();
        $this->post('/state/'.$id, ['action' => 'Closed'])->assertNotFound();
        $this->assertStringNotContainsString('Scoped Buyer', $this->get('/customers?export=csv')->streamedContent());
        $this->get('/orders?mode=new')->assertDontSee('Scoped Buyer');
        $this->actingAs($one)->get('/customers')->assertSee('Scoped Buyer');
    }
}
