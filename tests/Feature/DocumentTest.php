<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_exports(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->post('/invoices', ['title' => 'Gear', 'customer' => 'Example', 'qty' => 2, 'unit_price' => 10, 'day' => '2026-12-30'])->assertSessionHasNoErrors();
        $this->assertStringContainsString('Gear', $this->get('/invoices?export=csv')->assertOk()->streamedContent());
        $this->assertStringNotContainsString('Gear', $this->get('/?export=csv&q=absent')->streamedContent());
        $this->assertStringStartsWith('%PDF', $this->get('/documents/1/pdf')->assertOk()->getContent());
        $this->actingAs(User::factory()->create(['role' => 'Employee']));
        $this->get('/documents/1/pdf')->assertNotFound();
        $this->get('/invoices?export=csv')->assertForbidden();
    }
}
