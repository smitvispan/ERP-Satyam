<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\PlantForecast;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_forecast_and_security_headers(): void
    {
        $this->assertNull(PlantForecast::estimate(array_fill(0, 27, 4)));
        $this->assertSame(4, PlantForecast::estimate(array_fill(0, 28, 4)));
        $this->get('/')->assertHeader('X-Content-Type-Options', 'nosniff')->assertHeader('X-Frame-Options', 'SAMEORIGIN')->assertHeader('Referrer-Policy', 'no-referrer');
    }

    public function test_chart_and_status_filter_respect_employee_access(): void
    {
        $employee = User::factory()->create(['role' => 'Employee']);
        $admin = User::factory()->create(['role' => 'Admin']);
        $leave = ['area' => 'Leave', 'day' => today()->toDateString(), 'until' => today()->toDateString(), 'title' => 'Casual'];
        $this->actingAs($admin)->post('/entry', $leave)->assertSessionHasNoErrors();
        $this->post('/entry', ['area' => 'Products', 'title' => 'Private part', 'ref' => 'P-1', 'qty' => 1, 'day' => today()->toDateString()])->assertSessionHasNoErrors();
        $this->actingAs($employee)->post('/entry', ['title' => 'Sick'] + $leave)->assertSessionHasNoErrors();
        $this->get('/?status=Pending')->assertOk()->assertSee('Local forecast')->assertViewHas('priorities', fn ($tasks): bool => $tasks->sum('volume') === 1)->assertSee('Sick')->assertDontSee('Casual')
            ->assertViewHas('series', fn ($series) => count($series) === 7 && array_sum($series) === 1);
        $this->get('/?status=Open')->assertDontSee('Private part')->assertSee('No records match');
        $this->actingAs($admin)->get('/?status=Open')->assertSee('Private part')->assertDontSee('Sick')
            ->assertViewHas('series', fn ($series) => array_sum($series) === 3);
    }
}
