<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeSchedule;
use App\Models\SubCompany;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class ScheduleImportTest extends TestCase
{
    use RefreshDatabase;

    public function test_schedule_import_template_is_sorted_by_company_internal_first_then_subcompany_then_by_employee_id(): void
    {
        $user = User::factory()->create();

        CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'PT Induk',
        ]);

        $subCompBeta = SubCompany::query()->create([
            'user_id' => $user->id,
            'name' => 'Beta Logistics',
            'code' => 'BETA',
            'is_active' => true,
        ]);

        $subCompAlpha = SubCompany::query()->create([
            'user_id' => $user->id,
            'name' => 'Alpha Mining',
            'code' => 'ALPHA',
            'is_active' => true,
        ]);

        // Create employees out of order
        $empBeta1 = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => $subCompBeta->id,
            'first_name' => 'Budi',
            'last_name' => 'Beta',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $empInternalHighId = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => null,
            'first_name' => 'Zack',
            'last_name' => 'Internal',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $empAlpha2 = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => $subCompAlpha->id,
            'first_name' => 'Andi',
            'last_name' => 'Alpha Two',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $empInternalLowId = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => null,
            'first_name' => 'Anton',
            'last_name' => 'Internal',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $empAlpha1 = Employee::factory()->create([
            'user_id' => $user->id,
            'sub_company_id' => $subCompAlpha->id,
            'first_name' => 'Asep',
            'last_name' => 'Alpha One',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $response = $this->actingAs($user)->get('/hris/schedules/import/template?month=2026-09');
        $response->assertOk();

        // Capture streamed response content
        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $tempFile = tempnam(sys_get_temp_dir(), 'sched_tpl_');
        file_put_contents($tempFile, $content);

        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getActiveSheet();

        // Check header row 2
        $this->assertEquals('ID', $sheet->getCell('A2')->getValue());
        $this->assertEquals('Nama', $sheet->getCell('B2')->getValue());
        $this->assertEquals('Perusahaan', $sheet->getCell('C2')->getValue());
        $this->assertEquals(1, $sheet->getCell('D2')->getValue());
        $this->assertEquals(2, $sheet->getCell('E2')->getValue());

        // Check sample row 3
        $this->assertEquals('CONTOH', $sheet->getCell('A3')->getValue());

        // Expected order:
        // 1. Internal sorted by ID asc
        // 2. Alpha Mining sorted by ID asc
        // 3. Beta Logistics sorted by ID asc
        $internalIds = collect([$empInternalHighId, $empInternalLowId])->sortBy('id')->pluck('id')->values();
        $alphaIds = collect([$empAlpha1, $empAlpha2])->sortBy('id')->pluck('id')->values();
        $betaIds = collect([$empBeta1])->sortBy('id')->pluck('id')->values();

        $expectedIds = $internalIds->concat($alphaIds)->concat($betaIds)->all();

        $actualIds = [];
        $actualCompanies = [];
        for ($row = 4; $row < 4 + count($expectedIds); $row++) {
            $actualIds[] = (int) $sheet->getCell("A{$row}")->getValue();
            $actualCompanies[] = (string) $sheet->getCell("C{$row}")->getValue();
        }

        $this->assertEquals($expectedIds, $actualIds);
        $this->assertStringContainsString('Internal', $actualCompanies[0]);
        $this->assertStringContainsString('Internal', $actualCompanies[1]);
        $this->assertEquals('Alpha Mining', $actualCompanies[2]);
        $this->assertEquals('Alpha Mining', $actualCompanies[3]);
        $this->assertEquals('Beta Logistics', $actualCompanies[4]);

        @unlink($tempFile);
    }

    public function test_schedule_import_successfully_imports_schedules_with_zero_stripped_codes_and_aliases(): void
    {
        $user = User::factory()->create();

        $shiftNormal = WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '0817'],
            [
                'name' => 'Shift Pagi',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ]
        );

        $shiftSiang = WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '1321'],
            [
                'name' => 'Shift Siang',
                'start_time' => '13:00:00',
                'end_time' => '21:00:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ]
        );

        $employee1 = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-001',
            'first_name' => 'Siti',
            'last_name' => 'Aminah',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $employee2 = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-002',
            'first_name' => 'Rudi',
            'last_name' => 'Hartono',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Build Excel spreadsheet
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Row 1: Month info
        $sheet->setCellValue('A1', 'Employee ID');
        $sheet->setCellValue('B1', 'Employee Name');
        $sheet->setCellValue('C1', 'Bulan');
        $sheet->setCellValue('D1', '2026-09');

        // Row 2: Table header
        $sheet->setCellValue('A2', 'ID');
        $sheet->setCellValue('B2', 'Nama');
        $sheet->setCellValue('C2', 'Perusahaan');
        $sheet->setCellValue('D2', 1);
        $sheet->setCellValue('E2', 2);
        $sheet->setCellValue('F2', 3);
        $sheet->setCellValue('G2', 4);

        // Row 3: Example row
        $sheet->setCellValue('A3', 'CONTOH');
        $sheet->setCellValue('B3', 'Sample');
        $sheet->setCellValue('C3', 'Internal');
        $sheet->setCellValue('D3', '0817');

        // Row 4: Employee 1 using numeric DB ID, with Excel number '817' (leading zero dropped) and 'OFF'
        $sheet->setCellValue('A4', $employee1->id);
        $sheet->setCellValue('B4', $employee1->full_name);
        $sheet->setCellValue('C4', 'PT Induk');
        $sheet->setCellValue('D4', 817); // Number without leading zero
        $sheet->setCellValue('E4', 'off'); // Lowercase alias
        $sheet->setCellValue('F4', 'libur'); // Alias for day off

        // Row 5: Employee 2 using employee_code
        $sheet->setCellValue('A5', $employee2->employee_code);
        $sheet->setCellValue('B5', $employee2->full_name);
        $sheet->setCellValue('C5', 'PT Induk');
        $sheet->setCellValue('D5', '1321');
        $sheet->setCellValue('E5', '-'); // Alias for day off

        // Row 8: Legend table at bottom
        $sheet->setCellValue('A8', '=== TABEL KETERANGAN KODE JAM KERJA ===');
        $sheet->setCellValue('A9', 'Kode Shift');
        $sheet->setCellValue('B9', 'Nama Shift');
        $sheet->setCellValue('A10', '0817');
        $sheet->setCellValue('B10', 'Shift Pagi');

        $writer = new Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), 'sched_import_');
        $writer->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'jadwal_september.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($user)->post('/hris/schedules/import', [
            'file' => $uploadedFile,
            'month' => '2026-09',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        // Verify schedules for employee 1
        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee1->id,
            'work_date' => '2026-09-01',
            'shift_code' => '0817',
            'is_day_off' => false,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee1->id,
            'work_date' => '2026-09-02',
            'shift_code' => 'OFF',
            'is_day_off' => true,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee1->id,
            'work_date' => '2026-09-03',
            'shift_code' => 'OFF',
            'is_day_off' => true,
        ]);

        // Verify schedules for employee 2
        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee2->id,
            'work_date' => '2026-09-01',
            'shift_code' => '1321',
            'is_day_off' => false,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee2->id,
            'work_date' => '2026-09-02',
            'shift_code' => 'OFF',
            'is_day_off' => true,
        ]);

        @unlink($tempPath);
    }

    public function test_schedule_import_works_with_legacy_template_and_date_serial(): void
    {
        $user = User::factory()->create();

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Bambang',
            'last_name' => 'Pamungkas',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Row 1: Month info as Excel date serial (approx 46266 for Sep 2026)
        $sheet->setCellValue('A1', 'Employee ID');
        $sheet->setCellValue('B1', 'Employee Name');
        $sheet->setCellValue('C1', 'Bulan');
        $sheet->setCellValue('D1', 46266); // Excel date serial number

        // Legacy format: Col A = ID, Col B = Nama, Col C = Day 1, Col D = Day 2
        $sheet->setCellValue('A2', 'ID');
        $sheet->setCellValue('B2', 'Nama');
        $sheet->setCellValue('C2', 1);
        $sheet->setCellValue('D2', 2);

        $sheet->setCellValue('A3', 'CONTOH');
        $sheet->setCellValue('B3', 'Contoh');
        $sheet->setCellValue('C3', '0817');

        $sheet->setCellValue('A4', $employee->id);
        $sheet->setCellValue('B4', $employee->full_name);
        $sheet->setCellValue('C4', '0817');
        $sheet->setCellValue('D4', '0918');

        $writer = new Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), 'sched_legacy_');
        $writer->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'jadwal_legacy.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($user)->post('/hris/schedules/import', [
            'file' => $uploadedFile,
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-09-01',
            'shift_code' => '0817',
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-09-02',
            'shift_code' => '0918',
        ]);

        @unlink($tempPath);
    }

    public function test_schedule_index_returns_monthly_matrix(): void
    {
        $user = User::factory()->create();

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'John',
            'last_name' => 'Doe',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeSchedule::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-10-01',
            'shift_code' => '0817',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
        ]);

        $response = $this->actingAs($user)->get('/hris/schedules?month=2026-10');

        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('hris/schedules/index')
            ->has('monthlyMatrix')
            ->has('monthlyMatrix.days', 31)
            ->has('monthlyMatrix.rows', 1)
            ->where('monthlyMatrix.rows.0.employee_name', 'John Doe')
            ->where('monthlyMatrix.rows.0.schedules.2026-10-01.shift_code', '0817')
            ->where('monthlyMatrix.rows.0.schedules.2026-10-01.is_day_off', false)
            ->where('monthlyMatrix.rows.0.total_work_days', 1)
            ->where('monthlyMatrix.rows.0.total_off_days', 30)
        );
    }

    public function test_schedule_import_for_november_does_not_overflow_to_december_when_executed_on_day_31(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-10-31 15:30:00');

        $user = User::factory()->create();

        WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '0817'],
            [
                'name' => 'Shift Pagi',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
            ]
        );

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-NOV',
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Row 1: Explicitly set month to 2026-11
        $sheet->setCellValue('A1', 'Employee ID');
        $sheet->setCellValue('B1', 'Employee Name');
        $sheet->setCellValue('C1', 'Bulan');
        $sheet->setCellValue('D1', '2026-11');

        // Row 2: Table header
        $sheet->setCellValue('A2', 'ID');
        $sheet->setCellValue('B2', 'Nama');
        $sheet->setCellValue('C2', 'Perusahaan');
        $sheet->setCellValue('D2', 1);
        $sheet->setCellValue('E2', 2);

        // Row 3: Example row
        $sheet->setCellValue('A3', 'CONTOH');
        $sheet->setCellValue('B3', 'Sample');
        $sheet->setCellValue('C3', 'Internal');
        $sheet->setCellValue('D3', '0817');

        // Row 4: Employee
        $sheet->setCellValue('A4', $employee->id);
        $sheet->setCellValue('B4', $employee->full_name);
        $sheet->setCellValue('C4', 'PT Induk');
        $sheet->setCellValue('D4', '0817');
        $sheet->setCellValue('E4', '0817');

        $writer = new Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), 'sched_nov_');
        $writer->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'jadwal_november.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($user)->post('/hris/schedules/import', [
            'file' => $uploadedFile,
            'month' => '2026-11',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        // Must be in November, NOT December
        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-11-01',
            'shift_code' => '0817',
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-11-02',
            'shift_code' => '0817',
        ]);

        $this->assertDatabaseMissing('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-01',
        ]);

        @unlink($tempPath);
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_schedule_template_for_november_does_not_overflow_to_december_when_downloaded_on_day_31(): void
    {
        \Illuminate\Support\Carbon::setTestNow('2026-10-31 15:30:00');

        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/hris/schedules/import/template?month=2026-11');
        $response->assertOk();

        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        $tempFile = tempnam(sys_get_temp_dir(), 'sched_tpl_nov_');
        file_put_contents($tempFile, $content);

        $spreadsheet = IOFactory::load($tempFile);
        $sheet = $spreadsheet->getActiveSheet();

        // Cell D1 must be 2026-11
        $this->assertEquals('2026-11', $sheet->getCell('D1')->getValue());

        // November has 30 days: column D (day 1) to column AG (day 30, index 33)
        $this->assertEquals(30, $sheet->getCell('AG2')->getValue());
        $this->assertNull($sheet->getCell('AH2')->getValue()); // Day 31 must NOT exist for November

        @unlink($tempFile);
        \Illuminate\Support\Carbon::setTestNow();
    }

    public function test_schedule_import_succeeds_when_only_first_7_days_are_filled(): void
    {
        $user = User::factory()->create();

        WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '0817'],
            [
                'name' => 'Shift Pagi',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
            ]
        );

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Partial',
            'last_name' => 'Worker',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        // Row 1: Month
        $sheet->setCellValue('A1', 'Employee ID');
        $sheet->setCellValue('B1', 'Employee Name');
        $sheet->setCellValue('C1', 'Bulan');
        $sheet->setCellValue('D1', '2026-11');

        // Row 2: Days 1 to 30
        $sheet->setCellValue('A2', 'ID');
        $sheet->setCellValue('B2', 'Nama');
        $sheet->setCellValue('C2', 'Perusahaan');
        for ($d = 1; $d <= 30; $d++) {
            $sheet->setCellValue([3 + $d, 2], $d);
        }

        // Row 4: Fill only day 1 through 7, leave 8 to 30 blank
        $sheet->setCellValue('A4', $employee->id);
        $sheet->setCellValue('B4', $employee->full_name);
        $sheet->setCellValue('C4', 'PT Induk');
        for ($d = 1; $d <= 7; $d++) {
            $sheet->setCellValue([3 + $d, 4], '0817');
        }

        $writer = new Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), 'sched_partial_');
        $writer->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'jadwal_7_hari.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($user)->post('/hris/schedules/import', [
            'file' => $uploadedFile,
            'month' => '2026-11',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        // Day 1 to 7 should exist
        for ($d = 1; $d <= 7; $d++) {
            $this->assertDatabaseHas('employee_schedules', [
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'work_date' => sprintf('2026-11-%02d', $d),
                'shift_code' => '0817',
            ]);
        }

        // Day 8 to 30 should NOT exist in database
        $this->assertDatabaseMissing('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-11-08',
        ]);
        $this->assertDatabaseMissing('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-11-30',
        ]);

        $totalSchedules = EmployeeSchedule::query()
            ->where('employee_id', $employee->id)
            ->whereBetween('work_date', ['2026-11-01', '2026-11-30'])
            ->count();

        $this->assertSame(7, $totalSchedules);

        @unlink($tempPath);
    }

    public function test_admin_can_export_monthly_schedules_as_xlsx(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);

        CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'PT Ekspor Jadwal',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-EXP-01',
            'first_name' => 'Rina',
            'last_name' => 'Wijaya',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        EmployeeSchedule::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-07',
            'shift_code' => '0817',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
        ]);

        $response = $this->actingAs($user)
            ->get(route('hris.schedules.export', ['month' => '2026-12']));

        $response->assertOk();
        $this->assertStringContainsString(
            'Jadwal_Kerja_2026-12.xlsx',
            (string) $response->headers->get('content-disposition'),
        );

        $tempPath = tempnam(sys_get_temp_dir(), 'sch_exp_');
        file_put_contents($tempPath, $response->streamedContent());

        $spreadsheet = IOFactory::load($tempPath);
        $sheet = $spreadsheet->getActiveSheet();

        $this->assertSame('EMP-EXP-01', (string) $sheet->getCell('A3')->getValue());
        $this->assertSame('Rina Wijaya', (string) $sheet->getCell('B3')->getValue());
        // Day 7 is column D (day 1) + 6 = J
        $this->assertSame('0817', (string) $sheet->getCell('J3')->getValue());
        // Day 1 has no schedule -> OFF
        $this->assertSame('OFF', (string) $sheet->getCell('D3')->getValue());

        @unlink($tempPath);
    }

    public function test_schedule_import_prioritizes_shift_name_and_falls_back_to_shift_code(): void
    {
        $user = User::factory()->create();

        WorkShift::query()->updateOrCreate(
            ['user_id' => $user->id, 'code' => '0817'],
            [
                'name' => 'Shift Pagi',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
            ]
        );

        WorkShift::query()->updateOrCreate(
            ['user_id' => $user->id, 'code' => '0918'],
            [
                'name' => '0817',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
            ]
        );

        WorkShift::query()->updateOrCreate(
            ['user_id' => $user->id, 'code' => '1321'],
            [
                'name' => 'Shift Siang',
                'start_time' => '13:00:00',
                'end_time' => '21:00:00',
                'is_day_off' => false,
            ]
        );

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        $sheet->setCellValue('A1', 'Employee ID');
        $sheet->setCellValue('B1', 'Employee Name');
        $sheet->setCellValue('C1', 'Bulan');
        $sheet->setCellValue('D1', '2026-12');

        $sheet->setCellValue('A2', 'ID');
        $sheet->setCellValue('B2', 'Nama');
        $sheet->setCellValue('C2', 'Perusahaan');
        for ($d = 1; $d <= 4; $d++) {
            $sheet->setCellValue([3 + $d, 2], $d);
        }

        $sheet->setCellValue('A4', $employee->id);
        $sheet->setCellValue('B4', $employee->full_name);
        $sheet->setCellValue('C4', 'PT Induk');
        // Day 1: input shift name "Shift Pagi" -> matches code 0817
        $sheet->setCellValue([4, 4], 'shift pagi');
        // Day 2: input "0817" -> matches shift whose name is "0817" (code 0918) before code 0817
        $sheet->setCellValue([5, 4], '0817');
        // Day 3: input shift code "1321" directly -> falls back to code 1321 ("Shift Siang")
        $sheet->setCellValue([6, 4], 1321);
        // Day 4: input "Libur" -> day off
        $sheet->setCellValue([7, 4], 'Libur');

        $writer = new Xlsx($spreadsheet);
        $tempPath = tempnam(sys_get_temp_dir(), 'sched_name_first_');
        $writer->save($tempPath);

        $uploadedFile = new UploadedFile(
            $tempPath,
            'jadwal_nama_shift.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true
        );

        $response = $this->actingAs($user)->post('/hris/schedules/import', [
            'file' => $uploadedFile,
            'month' => '2026-12',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-12-01',
            'shift_code' => '0817',
            'start_time' => '08:00',
            'end_time' => '17:00',
            'is_day_off' => 0,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-12-02',
            'shift_code' => '0918',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_day_off' => 0,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-12-03',
            'shift_code' => '1321',
            'start_time' => '13:00',
            'end_time' => '21:00',
            'is_day_off' => 0,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-12-04',
            'shift_code' => 'OFF',
            'is_day_off' => 1,
        ]);

        @unlink($tempPath);
    }
}

