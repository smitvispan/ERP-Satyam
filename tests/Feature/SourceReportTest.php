<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\SourceWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SourceReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_source_files_are_admin_only(): void
    {
        $this->actingAs(User::factory()->create(['role' => 'Employee']));
        $this->get('/erp/sources')->assertForbidden();
        $this->get('/erp/sources/603')->assertForbidden();
        $this->get('/erp/sources/603/1')->assertForbidden();
    }

    public function test_original_forms_and_private_excel_copy(): void
    {
        if (! is_dir('C:/satyam')) {
            $this->markTestSkipped('Local source directory required');
        }
        Storage::fake('local');
        $this->actingAs(User::factory()->create(['role' => 'Admin']));
        $this->get('/erp/sources')->assertOk()->assertSee('SMR QC 01')->assertSee('MARCH2026')->assertSee('Leave application');
        $this->get('/erp/sources/603')->assertDownload();
        $this->get('/erp/sources/603/1')->assertOk();
        $url = '/erp/sources/603/1';
        $this->post($url, ['title' => 'Trial', 'changes' => '{"Z999999":"bad"}'])->assertUnprocessable();
        $form = $this->get($url)->viewData('book');
        foreach ($form->cells as $row) {
            foreach ($row as [$ref,$value,$locked]) {
                if (! $locked) {
                    break 2;
                }
            }
        }
        $saved = $this->post($url, ['title' => 'Trial', 'changes' => json_encode([$ref => 'A & B'])])->assertRedirect()->headers->get('Location');
        $this->get($saved)->assertOk()->assertSee('A & B');
        $binary = $this->get($saved.'&excel=1')->assertOk()->getContent();
        $path = tempnam(sys_get_temp_dir(), 'test');
        try {
            file_put_contents($path, $binary);
            $copy = new SourceWorkbook($path, 1);
            $this->assertSame('A & B', collect($copy->cells)->collapse()->first(fn (array $cell): bool => $cell[0] === $ref)[1]);
        } finally {
            unlink($path);
        }
        $this->actingAs(User::factory()->create(['role' => 'Admin']))->get($saved)->assertNotFound();
    }
}
