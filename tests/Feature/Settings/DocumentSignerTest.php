<?php

namespace Tests\Feature\Settings;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeReprimand;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\DocumentSignerService;
use App\Services\PayslipPdfService;
use App\Services\ReprimandLetterService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentSignerTest extends TestCase
{
    use RefreshDatabase;

    public function test_company_can_save_replace_and_remove_document_signature_and_stamp(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $data = ['name' => 'Perusahaan Uji', 'document_signer_name' => 'Penanggung Jawab Uji', 'document_signer_position' => 'Direktur Operasional'];
        $this->actingAs($owner)->patch(route('company.update'), $data + [
            'document_signature' => UploadedFile::fake()->image('signature.png', 200, 80),
            'document_stamp' => UploadedFile::fake()->image('stamp.png', 100, 100),
        ])->assertSessionHasNoErrors();
        $setting = CompanySetting::query()->where('user_id', $owner->id)->firstOrFail();
        $oldPath = $setting->document_signature_path;
        Storage::disk('public')->assertExists($oldPath);
        Storage::disk('public')->assertExists($setting->document_stamp_path);
        $signer = app(DocumentSignerService::class)->forCompany($setting);
        $this->assertSame('Penanggung Jawab Uji', $signer['name']);
        $this->assertFileExists($signer['signature']);
        $this->assertFileExists($signer['stamp']);

        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $run = PayrollRun::factory()->create(['user_id' => $owner->id, 'period' => '2026-12']);
        $slip = $run->items()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'base_salary' => 2600000, 'net_salary' => 2600000]);
        foreach (['default', 'corporate'] as $template) {
            $setting->update(['payslip_template' => $template]);
            $this->assertStringStartsWith('%PDF-', app(PayslipPdfService::class)->output($run, $slip, $owner->id));
        }
        $letter = EmployeeReprimand::query()->create([
            'user_id' => $owner->id, 'employee_id' => $employee->id, 'level' => 'sp1',
            'reprimand_number' => 'SP-TEST', 'issued_date' => '2026-12-17', 'subject' => 'Contoh pengujian', 'status' => 'active',
        ]);
        $pdf = app(ReprimandLetterService::class)->make($letter)['pdf'];
        $this->assertStringStartsWith('%PDF-', $pdf->output());

        $this->patch(route('company.update'), $data + [
            'document_signature' => UploadedFile::fake()->image('replacement.png'), 'remove_document_stamp' => true,
        ])->assertSessionHasNoErrors();
        Storage::disk('public')->assertMissing($oldPath);
        $setting->refresh();
        $this->assertNull($setting->document_stamp_path);
        Storage::disk('public')->assertExists($setting->document_signature_path);
        $this->patch(route('company.update'), $data + ['remove_document_signature' => true])->assertSessionHasNoErrors();
        $this->assertNull($setting->fresh()->document_signature_path);
    }

    public function test_invalid_or_oversized_assets_are_rejected_and_missing_paths_are_safe(): void
    {
        Storage::fake('public');
        $owner = User::factory()->create();
        $this->actingAs($owner)->patch(route('company.update'), ['name' => 'Test',
            'document_signature' => UploadedFile::fake()->image('large.png')->size(2049),
            'document_stamp' => UploadedFile::fake()->create('stamp.pdf', 2, 'application/pdf'),
        ])->assertSessionHasErrors(['document_signature', 'document_stamp']);
        $signer = app(DocumentSignerService::class)->forCompany(new CompanySetting(['document_signature_path' => '../.env']));
        $this->assertNull($signer['signature']);
        $this->assertSame('HR / Direktur', $signer['position']);
    }
}
