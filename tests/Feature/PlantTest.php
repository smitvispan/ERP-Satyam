<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PlantTest extends TestCase
{
    use RefreshDatabase;

    public function test_plant(): void
    {
        $this->post('/access', ['name' => 'Test', 'email' => 'test@example.org', 'password' => 'test-password'])->assertRedirect('/');
        $this->get('/')->assertOk()->assertSee('Plant overview');
        $d = ['day' => '2026-12-29', 'title' => 'A', 'qty' => 4, 'ref' => 'T'];
        $this->post('/entry', ['area' => 'Stock Out'] + $d)->assertSessionHasErrors();
        foreach (['Stock In', 'Stock Out'] as $a) {
            $this->post('/entry', ['area' => $a] + $d)->assertSessionHasNoErrors();
        }
        $this->get('/?area=Stock+Out')->assertOk()->assertSee('Created');
        $l = ['area' => 'Leave', 'day' => '2026-12-29', 'until' => '2026-12-30', 'title' => 'Sick'];
        $this->post('/entry', $l)->assertSessionHasNoErrors();
        $this->post('/entry', $l)->assertSessionHasErrors();
        $this->post('/state/3', ['action' => 'Approved'])->assertForbidden();
        $this->get('/?area=Team')->assertOk();
    }
}
