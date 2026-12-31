<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;
use ZipArchive;

class ExportAndPdfTest extends TestCase
{
    use RefreshDatabase;

    public function test_invoice_pdf_download_and_permissions(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin);

        $this->post('/invoices', [
            'day' => '2026-12-30',
            'title' => '112M Stator Body',
            'customer' => 'Lubi Industries',
            'qty' => 10,
            'unit_price' => '450.00',
            'gst' => 18,
            'hsn' => '7325',
        ])->assertSessionHasNoErrors();

        $id = (int) DB::table('entries')->where('area', 'Invoices')->value('id');

        $this->get('/?area=Invoices')->assertOk()->assertSee('Export Excel')->assertSee('Export PDF')->assertSee('/entry/'.$id.'/pdf');
        $this->get('/?area=Invoices&mode=view&id='.$id)->assertOk()->assertSee('Download PDF');

        $response = $this->get('/entry/'.$id.'/pdf');
        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $response->getContent());

        $employee = User::factory()->create(['role' => 'Employee']);
        $this->actingAs($employee);
        $this->get('/entry/'.$id.'/pdf')->assertForbidden();
        $this->get('/export?area=Invoices&format=csv')->assertForbidden();
    }

    public function test_leave_and_capa_pdf_downloads_respect_privacy(): void
    {
        $emp1 = User::factory()->create(['role' => 'Employee']);
        $emp2 = User::factory()->create(['role' => 'Employee']);
        $hr = User::factory()->create(['role' => 'HR']);

        $this->actingAs($emp1);
        $this->post('/leave', [
            'day' => '2026-12-30',
            'until' => '2026-12-31',
            'title' => 'Casual',
            'handover_to' => 'Ramesh',
            'employee_code' => 'EMP-07',
            'department' => 'Foundry',
            'designation' => 'Operator',
            'duration_type' => 'Full',
            'emergency' => 'No',
            'notes' => 'Family function',
        ])->assertSessionHasNoErrors();

        $leaveId = (int) DB::table('entries')->where('area', 'Leave')->value('id');
        $ownPdf = $this->get('/entry/'.$leaveId.'/pdf');
        $ownPdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $ownPdf->getContent());

        $this->actingAs($emp2);
        $this->get('/entry/'.$leaveId.'/pdf')->assertForbidden();

        $this->actingAs($hr);
        $this->get('/entry/'.$leaveId.'/pdf')->assertOk()->assertHeader('content-type', 'application/pdf');

        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin);
        $this->post('/complaints', [
            'day' => '2026-12-30',
            'qty' => 1,
            'title' => 'Bore oversize',
            'customer' => 'KIPRA',
            'batch' => 'H-026',
            'contingency_plan' => '100% sorting',
            'root_cause' => 'Worn insert',
            'corrective_action' => 'Replace tool insert',
        ])->assertSessionHasNoErrors();

        $capaId = (int) DB::table('entries')->where('area', 'Complaints')->value('id');
        $capaPdf = $this->get('/entry/'.$capaId.'/pdf');
        $capaPdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $capaPdf->getContent());
    }

    public function test_csv_pdf_and_all_data_zip_exports(): void
    {
        $admin = User::factory()->create(['role' => 'Admin']);
        $this->actingAs($admin);

        $this->post('/customers', ['ref' => '001', 'title' => 'KIPRA', 'day' => '2026-12-30'])->assertSessionHasNoErrors();
        $this->post('/customers', ['ref' => '002', 'title' => 'LUBI', 'day' => '2026-12-30'])->assertSessionHasNoErrors();

        $csv = $this->get('/export?area=Customers&format=csv&q=KIPRA');
        $csv->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csv->headers->get('content-type'));
        $body = $csv->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $body);
        $this->assertStringContainsString('001', $body);
        $this->assertStringContainsString('KIPRA', $body);
        $this->assertStringNotContainsString('LUBI', $body);

        $pdf = $this->get('/export?area=Customers&format=pdf');
        $pdf->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdf->getContent());

        $zipRes = $this->get('/export?area=Overview&format=zip');
        $zipRes->assertOk()->assertHeader('content-type', 'application/zip');
        $tmp = tempnam(sys_get_temp_dir(), 'test_zip_');
        file_put_contents($tmp, $zipRes->getContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open($tmp) === true);
        $this->assertNotFalse($zip->locateName('00-All-Records.csv'));
        $this->assertNotFalse($zip->locateName('01-customers.csv'));
        $zip->close();
        @unlink($tmp);
    }
}
