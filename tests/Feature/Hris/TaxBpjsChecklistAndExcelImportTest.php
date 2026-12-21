<?php

namespace Tests\Feature\Hris;

use App\Models\CompanyAsset;
use App\Models\CompanyAssetAssignment;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeChecklist;
use App\Models\EmployeeDeduction;
use App\Models\EmployeeLeaveBalance;
use App\Models\EmployeeLeaveBalanceTransaction;
use App\Models\LeavePolicy;
use App\Models\PayrollRun;
use App\Models\Subscription;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Services\EmployeeChecklistService;
use App\Services\EmployeeOffboardingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class TaxBpjsChecklistAndExcelImportTest extends TestCase
{
    use RefreshDatabase;

    private function createPlusAdmin(): User
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'phone_verified_at' => now(),
        ]);

        SubscriptionPlan::query()->firstOrCreate(
            ['slug' => 'plus'],
            [
                'name' => 'Plus',
                'price_per_employee' => 7500,
                'max_employees' => null,
                'max_months' => null,
                'locked_features' => ['corporate_customization'],
                'is_active' => true,
            ],
        );

        Subscription::query()->create([
            'user_id' => $admin->id,
            'plan_slug' => 'plus',
            'status' => 'active',
            'employee_count' => 10,
            'current_period_start' => today(),
            'current_period_end' => today()->addMonth(),
        ]);

        return $admin;
    }

    private function makeXlsxUpload(string $filename, array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray($rows, null, 'A1');

        $path = tempnam(sys_get_temp_dir(), 'xlsx_test_').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return new UploadedFile(
            $path,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    public function test_tax_and_bpjs_page_exports_and_1721_a1_pdf_work(): void
    {
        $admin = $this->createPlusAdmin();
        CompanySetting::query()->create([
            'user_id' => $admin->id,
            'name' => 'PT Maju Bersama',
            'details' => 'Jl. Sudirman No. 1',
            'document_signer_name' => 'Budi Santoso',
            'document_signer_position' => 'Direktur',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $admin->id,
            'employee_code' => 'EMP-TAX-01',
            'ktp_number' => '3171012345678901',
            'npwp_number' => '1234567890123456',
            'ptkp_category' => 'TK/0',
            'bpjs_kesehatan_number' => '0001234567890',
            'bpjs_ketenagakerjaan_number' => '9988776655',
            'employment_status' => 'active',
        ]);

        $run = PayrollRun::factory()->released()->create([
            'user_id' => $admin->id,
            'period' => '2026-12',
            'type' => 'regular',
        ]);

        $run->items()->create([
            'user_id' => $admin->id,
            'employee_id' => $employee->id,
            'base_salary' => 10000000,
            'allowances_total' => 2000000,
            'net_salary' => 11000000,
            'deductions_total' => 1000000,
            'pph21_rate' => 4.0,
            'pph21_deduction' => 480000,
            'pph21_company_borne' => 0,
            'bpjs_kesehatan_company' => 400000,
            'bpjs_kesehatan_employee' => 100000,
            'bpjs_kesehatan_class' => '1',
            'bpjs_kesehatan_reported_wage' => 10000000,
            'bpjs_jkk_company' => 24000,
            'bpjs_jkm_company' => 30000,
            'bpjs_jht_company' => 370000,
            'bpjs_jht_employee' => 200000,
            'bpjs_jp_company' => 200000,
            'bpjs_jp_employee' => 100000,
        ]);

        $this->actingAs($admin)
            ->get('/hris/tax-bpjs?year=2026&period=2026-12')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/tax-bpjs/index')
                ->has('annualRows', 1)
                ->has('ebupotRows', 1)
                ->has('bpjsKesRows', 1)
                ->has('bpjsTkRows', 1)
                ->where('annualRows.0.employee_code', 'EMP-TAX-01')
                ->where('ebupotRows.0.tax_object_code', '21-100-01')
                ->where('warnings', [])
            );

        $this->actingAs($admin)
            ->get('/hris/tax-bpjs/ebupot/export?period=2026-12')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->get('/hris/tax-bpjs/bpjs-kesehatan/export?period=2026-12')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->get('/hris/tax-bpjs/bpjs-tk/export?period=2026-12')
            ->assertOk()
            ->assertHeader('content-type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

        $this->actingAs($admin)
            ->get('/hris/tax-bpjs/1721-a1/'.$employee->id.'?year=2026')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_checklists_create_auto_sync_and_trigger_on_offboarding(): void
    {
        $admin = $this->createPlusAdmin();
        $employee = Employee::factory()->create([
            'user_id' => $admin->id,
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        // Assign an unreturned asset to verify exit clearance auto-check.
        $asset = CompanyAsset::query()->create([
            'user_id' => $admin->id,
            'asset_code' => 'AST-001',
            'name' => 'Laptop Kerja',
            'status' => 'assigned',
        ]);
        $assignment = CompanyAssetAssignment::query()->create([
            'user_id' => $admin->id,
            'company_asset_id' => $asset->id,
            'employee_id' => $employee->id,
            'issued_at' => today()->subMonths(2)->toDateString(),
        ]);

        // Creating onboarding checklist via HTTP creates default templates and checklist.
        $this->actingAs($admin)
            ->post('/hris/checklists/employees/'.$employee->id, ['type' => 'onboarding'])
            ->assertRedirect()
            ->assertSessionHas('success');

        $onboarding = EmployeeChecklist::query()
            ->where('employee_id', $employee->id)
            ->where('type', 'onboarding')
            ->firstOrFail();

        $assetItem = $onboarding->items()->where('auto_check_key', 'asset_handed_over')->firstOrFail();
        $this->assertTrue($assetItem->is_completed);
        $this->assertTrue($assetItem->is_auto_completed);

        // Offboarding automatically creates exit clearance checklist.
        app(EmployeeOffboardingService::class)->scheduleOrExecuteOffboard($employee, [
            'offboarded_at' => today()->toDateString(),
            'offboarding_reason' => 'resignation',
        ], $admin);

        $offboarding = EmployeeChecklist::query()
            ->where('employee_id', $employee->id)
            ->where('type', 'offboarding')
            ->firstOrFail();

        $assetsReturnedItem = $offboarding->items()->where('auto_check_key', 'assets_returned')->firstOrFail();
        $this->assertFalse($assetsReturnedItem->is_completed);

        // Returning asset flips auto-check to completed on sync.
        $assignment->update(['returned_at' => today()->toDateString()]);
        app(EmployeeChecklistService::class)->syncAutoChecks($offboarding);

        $this->assertTrue($assetsReturnedItem->fresh()->is_completed);
        $this->assertTrue($assetsReturnedItem->fresh()->is_auto_completed);

        $this->actingAs($admin)
            ->get('/hris/checklists')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/checklists/index')
                ->has('checklists', 2)
                ->has('templates', 2)
            );
    }

    public function test_excel_imports_for_compensation_saving_initial_and_leave_balances(): void
    {
        $admin = $this->createPlusAdmin();
        CompanySetting::query()->create([
            'user_id' => $admin->id,
            'allowed_leave_types' => ['annual', 'sick'],
        ]);
        LeavePolicy::query()->create([
            'user_id' => $admin->id,
            'leave_type' => 'annual',
            'policy_type' => 'annual',
            'yearly_days' => 12,
            'waiting_period_months' => 0,
            'is_active' => true,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $admin->id,
            'employee_code' => 'EMP-XLS-01',
            'company_saving_initial_balance' => 50000,
        ]);

        // 1. Compensation import (1 allowance + 1 deduction).
        $compFile = $this->makeXlsxUpload('comp.xlsx', [
            ['Kode Karyawan', 'Jenis', 'Nama', 'Nominal', 'Tipe Hitung', 'Tanggal Mulai', 'Tanggal Selesai', 'Catatan'],
            ['EMP-XLS-01', 'allowance', 'Uang Makan', 300000, 'monthly', '2026-12-01', '', 'Impor test'],
            ['EMP-XLS-01', 'deduction', 'Potongan Seragam', 100000, '', '2026-12-15', '', 'Impor test'],
        ]);

        $this->actingAs($admin)
            ->post('/hris/payrolls/compensation/import', ['file' => $compFile])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(1, EmployeeAllowance::forAccount($admin->id)->where('employee_id', $employee->id)->count());
        $this->assertSame(1, EmployeeDeduction::forAccount($admin->id)->where('employee_id', $employee->id)->count());

        // 2. Saving initial balance import without overwrite skips existing > 0.
        $savingFile = $this->makeXlsxUpload('saving.xlsx', [
            ['Kode', 'Nama', 'Lama', 'Baru'],
            ['EMP-XLS-01', 'Test', 50000, 250000],
        ]);
        $this->actingAs($admin)
            ->post('/hris/company-savings/initial-import', ['file' => $savingFile, 'overwrite' => false])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertEquals(50000, $employee->fresh()->company_saving_initial_balance);

        // With overwrite=true updates the balance.
        $savingFile2 = $this->makeXlsxUpload('saving2.xlsx', [
            ['Kode', 'Nama', 'Lama', 'Baru'],
            ['EMP-XLS-01', 'Test', 50000, 250000],
        ]);
        $this->actingAs($admin)
            ->post('/hris/company-savings/initial-import', ['file' => $savingFile2, 'overwrite' => true])
            ->assertRedirect()
            ->assertSessionHas('success');
        $this->assertEquals(250000, $employee->fresh()->company_saving_initial_balance);

        // 3. Leave balance import records ledger transaction via LeaveBalanceService.
        $leaveFile = $this->makeXlsxUpload('leave.xlsx', [
            ['Kode', 'Nama', 'Jenis', 'Tahun', 'Sisa', 'Penyesuaian', 'Keterangan'],
            ['EMP-XLS-01', 'Test', 'annual', 2026, 0, 5, 'Carry over 2025'],
        ]);
        $this->actingAs($admin)
            ->post('/hris/leaves/balances/import', ['file' => $leaveFile])
            ->assertRedirect()
            ->assertSessionHas('success');

        $balance = EmployeeLeaveBalance::forAccount($admin->id)
            ->where('employee_id', $employee->id)
            ->where('leave_type', 'annual')
            ->where('year', 2026)
            ->firstOrFail();

        $this->assertEquals(5, $balance->adjusted_days);
        $this->assertDatabaseHas(EmployeeLeaveBalanceTransaction::class, [
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'year' => 2026,
            'amount' => 5,
            'description' => 'Carry over 2025',
        ]);
    }
}
