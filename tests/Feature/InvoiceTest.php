<?php

namespace Tests\Feature;

use App\Models\Invoice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_multiple_rates_and_totals(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $data = ['day' => '2026-12-30', 'title' => 'Perlite Ore', 'customer' => 'Example', 'qty' => 1000, 'unit_price' => '16.50', 'gst' => 5, 'extra' => [['title' => 'Ferro Manganese', 'qty' => 2000, 'unit_price' => '93.00', 'gst' => 18]]];
        $this->post('/invoices', $data)->assertSessionHasNoErrors();
        $invoice = Invoice::records()->firstOrFail();
        $this->assertSame('236805.00', $invoice->details['total']);
        $this->get('/invoices?mode=view&id='.$invoice->id)->assertOk()->assertSee('2,02,500.00')->assertSee('34,305.00')->assertSee('2,36,805.00')->assertSee('Ferro Manganese');
        $this->get('/invoices?mode=edit&id='.$invoice->id)->assertOk()->assertSee('Ferro Manganese');
    }

    public function test_invoice_total_is_server_calculated_and_access_is_restricted(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->get('/?area=Invoices&mode=new')->assertOk()->assertSee('Copy from order');
        $data = ['day' => '2026-12-30', 'title' => 'Spindle', 'customer' => 'Axle Works', 'qty' => 3, 'unit_price' => '12.35', 'total' => '0'];
        $this->post('/invoices', ['unit_price' => '-1'] + $data)->assertSessionHasErrors('unit_price');
        $this->post('/invoices', $data)->assertSessionHasNoErrors();
        $invoice = Invoice::records()->firstOrFail();
        $this->assertSame('37.05', $invoice->details['total']);
        $this->get('/invoices?mode=view&id='.$invoice->id)->assertOk()->assertSee('37.05')->assertSee('Print');
        $this->actingAs(User::factory()->create(['role' => 'Employee']));
        $this->get('/invoices')->assertForbidden();
        $this->post('/invoices', $data)->assertForbidden();
    }
}
