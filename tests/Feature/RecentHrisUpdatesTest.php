<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\ErrorAuditLog;
use App\Models\LeaveRequest;
use App\Models\User;
use App\Services\ErrorAuditLogService;
use App\Services\KasbonService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RecentHrisUpdatesTest extends TestCase
{
    use RefreshDatabase;

    public function test_kasbon_max_salary_percentage_allows_values_over_100(): void
    {
        $owner = User::factory()->create();
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Demo',
            'kasbon_max_salary_percentage' => 150.50,
            'kasbon_max_installments' => 6,
        ]);

        $settings = app(KasbonService::class)->policyForOwner($owner->id);

        $this->assertSame(150.5, $settings['max_salary_percentage']);
    }

    public function test_kasbon_limit_uses_company_saving_balance_only_when_enabled(): void
    {
        $owner = User::factory()->create();
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Demo',
            'company_saving_enabled' => true,
            'kasbon_limit_source' => 'company_saving',
            'kasbon_max_salary_percentage' => 50,
            'kasbon_max_installments' => 6,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'base_salary' => 10_000_000,
            'company_saving_initial_balance' => 1_250_000,
        ]);

        $kasbonService = app(KasbonService::class);
        $limit = $kasbonService->limitPayload($employee, 250_000, $owner->id);

        $this->assertSame('company_saving', $limit['limit_source']);
        $this->assertSame(1_250_000.0, $limit['max_amount']);
        $this->assertSame(1_000_000.0, $limit['available_amount']);

        // When company saving is disabled, automatically falls back to salary percentage
        $setting->update(['company_saving_enabled' => false]);
        $fallback = $kasbonService->limitPayload($employee, 0, $owner->id);

        $this->assertSame('salary_percentage', $fallback['limit_source']);
        $this->assertSame(5_000_000.0, $fallback['max_amount']);
    }

    public function test_superadmin_can_update_subscriber_plan_to_corporate(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'email_verified_at' => now(),
        ]);

        $subscriber = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $response = $this->actingAs($superAdmin)
            ->put("/admin/subscribers/{$subscriber->id}/subscription", [
                'plan_slug' => 'corporate',
                'status' => 'active',
            ]);

        $response->assertSessionDoesntHaveErrors(['plan_slug']);
    }

    public function test_generate_payroll_request_normalizes_empty_service_fee_total_to_null(): void
    {
        $request = new \App\Http\Requests\Hris\GeneratePayrollRequest;
        $request->merge(['service_fee_total' => '']);

        $method = new \ReflectionMethod($request, 'prepareForValidation');
        $method->invoke($request);

        $this->assertNull($request->input('service_fee_total'));
    }

    public function test_error_audit_log_service_redacts_sensitive_fields_and_superadmin_can_view_and_delete(): void
    {
        $superAdmin = User::factory()->create([
            'role' => 'superadmin',
            'email_verified_at' => now(),
        ]);

        $regularUser = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $log = app(ErrorAuditLogService::class)->recordException(
            new \RuntimeException('Contoh error pengujian'),
            'payroll',
            [
                'owner_id' => $regularUser->id,
                'password' => 'super-secret-password',
                'nested' => ['api_token' => 'tok_12345', 'period' => '2026-12'],
            ],
        );

        $this->assertNotNull($log);
        $this->assertSame('[REDACTED]', $log->context['password']);
        $this->assertSame('[REDACTED]', $log->context['nested']['api_token']);
        $this->assertSame('2026-12', $log->context['nested']['period']);

        $this->actingAs($regularUser)
            ->get('/admin/log-audit')
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get('/admin/log-audit')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->delete('/admin/log-audit/'.$log->id)
            ->assertRedirect();

        $this->assertNull(ErrorAuditLog::query()->find($log->id));
    }

    public function test_leave_form_pdf_downloads_and_streams_with_and_without_backup(): void
    {
        $owner = User::factory()->create([
            'role' => 'superadmin',
            'email_verified_at' => now(),
        ]);

        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Eduja Humans',
            'location_address' => 'Jl. Sudirman No. 1, Jakarta',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-001',
        ]);

        EmployeeLeaveBalance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'year' => 2026,
            'policy_type' => 'annual',
            'total_quota' => 12,
            'accrued_days' => 12,
            'adjusted_days' => 0,
            'used_days' => 2,
        ]);

        $leave = LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => '2026-12-28',
            'end_date' => '2026-12-29',
            'total_days' => 2,
            'reason' => 'Keperluan keluarga',
            'status' => 'approved',
        ]);

        $download = $this->actingAs($owner)
            ->get("/hris/leaves/{$leave->id}/form-pdf?mode=download");
        $download->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $download->headers->get('content-type'));

        $stream = $this->actingAs($owner)
            ->get("/hris/leaves/{$leave->id}/form-pdf?mode=stream&with_backup=1&backup_name=Budi&backup_position=Staff&backup_tasks=Handle+email");
        $stream->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $stream->headers->get('content-type'));
    }

    public function test_payroll_generation_batches_queries_without_shift_or_deduction_n_plus_one(): void
    {
        $owner = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Query Test',
            'late_penalty_enabled' => true,
            'early_leave_penalty_enabled' => true,
            'daily_allowance_half_pay_enabled' => true,
        ]);

        $shift = \App\Models\WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'PAGI',
            'name' => 'Shift Pagi',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
            'is_wfa' => false,
            'late_tolerance_minutes' => 15,
        ]);

        $employees = Employee::factory()->count(14)->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'is_active' => true,
            'base_salary' => 5_000_000,
        ]);

        foreach ($employees as $employee) {
            for ($day = 1; $day <= 10; $day++) {
                $date = sprintf('2026-12-%02d', $day);
                \App\Models\EmployeeSchedule::query()->create([
                    'user_id' => $owner->id,
                    'employee_id' => $employee->id,
                    'work_date' => $date,
                    'shift_code' => $shift->code,
                    'start_time' => $shift->start_time,
                    'end_time' => $shift->end_time,
                    'is_day_off' => false,
                ]);
                \App\Models\EmployeeAttendance::query()->create([
                    'user_id' => $owner->id,
                    'employee_id' => $employee->id,
                    'shift_id' => $shift->id,
                    'attendance_date' => $date,
                    'status' => 'present',
                    'check_in_at' => "{$date} 09:00:00",
                    'check_out_at' => "{$date} 17:00:00",
                ]);
            }
        }

        \Illuminate\Support\Facades\DB::flushQueryLog();
        \Illuminate\Support\Facades\DB::enableQueryLog();

        $run = app(\App\Services\PayrollGenerationService::class)->generateForPeriod($owner->id, '2026-12', $owner->id);

        $queries = \Illuminate\Support\Facades\DB::getQueryLog();
        \Illuminate\Support\Facades\DB::disableQueryLog();

        $this->assertSame(14, $run->employees_count);

        $selectCounts = collect($queries)
            ->pluck('query')
            ->filter(fn (string $sql): bool => str_starts_with(strtolower(ltrim($sql)), 'select'))
            ->values();

        $shiftQueries = $selectCounts->filter(fn (string $sql): bool => str_contains($sql, '"work_shifts"'))->count();
        $scheduleQueries = $selectCounts->filter(fn (string $sql): bool => str_contains($sql, '"employee_schedules"'))->count();
        $deductionQueries = $selectCounts->filter(fn (string $sql): bool => str_contains($sql, '"employee_deductions"'))->count();
        $correctionQueries = $selectCounts->filter(fn (string $sql): bool => str_contains($sql, '"attendance_correction_requests"'))->count();
        $attendanceSelectQueries = $selectCounts->filter(fn (string $sql): bool => str_contains($sql, '"employee_attendances"'))->count();

        $this->assertLessThanOrEqual(1, $shiftQueries);
        $this->assertLessThanOrEqual(1, $scheduleQueries);
        $this->assertLessThanOrEqual(1, $deductionQueries);
        $this->assertLessThanOrEqual(1, $correctionQueries);
        $this->assertLessThanOrEqual(2, $attendanceSelectQueries);
    }

    public function test_december_pph21_final_period_does_not_loop_with_immutable_hire_date(): void
    {
        $owner = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2026-06-15',
            'employment_status' => 'active',
            'is_active' => true,
            'base_salary' => 8_000_000,
            'pph21_enabled' => true,
            'pph21_method' => 'ter_bulanan',
            'ptkp_category' => 'TK/0',
        ]);

        // Ensure CarbonImmutable hire_date never causes an infinite loop in PayrollPph21Service
        $employee->setAttribute('hire_date', \Carbon\CarbonImmutable::parse('2026-06-15'));

        $run = \App\Models\PayrollRun::query()->create([
            'user_id' => $owner->id,
            'period' => '2026-12',
            'type' => 'regular',
            'batch_purpose' => 'regular',
            'status' => 'draft',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ]);

        $item = \App\Models\PayrollItem::query()->create([
            'user_id' => $owner->id,
            'payroll_run_id' => $run->id,
            'employee_id' => $employee->id,
            'base_salary' => 8_000_000,
            'allowances_total' => 0,
            'overtime_pay' => 0,
            'unpaid_leave_deduction' => 0,
            'pph21_method' => 'ter_bulanan',
            'salary_type' => 'gross',
            'calculation_basis' => ['ptkp_category' => 'TK/0'],
        ]);
        $item->setRelation('employee', $employee);
        $item->setRelation('payrollRun', $run);

        app(\App\Services\PayrollPph21Service::class)->calculate($item, collect());

        $missing = $item->calculation_basis['pph21_calculation']['missing_periods'] ?? [];
        $this->assertSame(['2026-06', '2026-07', '2026-08', '2026-09', '2026-10', '2026-11'], $missing);
    }

    public function test_leave_request_number_increments_per_company_user_id(): void
    {
        $companyA = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $companyB = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

        $empA = Employee::factory()->create(['user_id' => $companyA->id]);
        $empB = Employee::factory()->create(['user_id' => $companyB->id]);

        $leaveA1 = LeaveRequest::query()->create([
            'user_id' => $companyA->id,
            'employee_id' => $empA->id,
            'leave_type' => 'annual',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'total_days' => 1,
            'status' => 'pending',
        ]);
        $leaveA2 = LeaveRequest::query()->create([
            'user_id' => $companyA->id,
            'employee_id' => $empA->id,
            'leave_type' => 'annual',
            'start_date' => '2026-12-02',
            'end_date' => '2026-12-02',
            'total_days' => 1,
            'status' => 'pending',
        ]);
        $leaveB1 = LeaveRequest::query()->create([
            'user_id' => $companyB->id,
            'employee_id' => $empB->id,
            'leave_type' => 'annual',
            'start_date' => '2026-12-01',
            'end_date' => '2026-12-01',
            'total_days' => 1,
            'status' => 'pending',
        ]);

        $this->assertSame(1, $leaveA1->request_number);
        $this->assertSame(2, $leaveA2->request_number);
        $this->assertSame(1, $leaveB1->request_number);
    }

    public function test_dual_leave_policy_pkwtt_bonus_and_encashment(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Dual Policy',
            'active_working_days' => 20,
        ]);

        \App\Models\LeavePolicy::query()->create([
            'user_id' => $owner->id,
            'leave_type' => 'annual',
            'policy_type' => 'annual',
            'policy_type_by_employment_type' => [
                'PKWTT' => 'annual',
                'PKWT' => 'monthly_accrual',
            ],
            'yearly_days' => 12,
            'pkwtt_conversion_bonus_days' => 3,
            'waiting_period_months' => 0,
            'approval_levels' => 1,
            'is_active' => true,
        ]);

        $pkwtt = Employee::factory()->create([
            'user_id' => $owner->id,
            'employment_type' => 'PKWTT',
            'employment_status' => 'active',
            'is_active' => true,
            'hire_date' => '2025-01-01',
            'base_salary' => 4_000_000,
        ]);
        $pkwt = Employee::factory()->create([
            'user_id' => $owner->id,
            'employment_type' => 'PKWT',
            'employment_status' => 'active',
            'is_active' => true,
            'hire_date' => '2026-01-01',
            'base_salary' => 4_000_000,
        ]);

        $service = app(\App\Services\LeaveBalanceService::class);
        $count = $service->initializeBalancesForAll($owner, 'annual', 2026);
        $this->assertSame(2, $count);

        $pkwttBalance = EmployeeLeaveBalance::query()->where('employee_id', $pkwtt->id)->firstOrFail();
        $pkwtBalance = EmployeeLeaveBalance::query()->where('employee_id', $pkwt->id)->firstOrFail();

        $this->assertSame('annual', $pkwttBalance->policy_type);
        $this->assertSame('monthly_accrual', $pkwtBalance->policy_type);

        // Grant PKWT -> PKWTT conversion bonus
        $service->grantPkwttConversionBonus($pkwt, 3, 'annual', 2026, 'Pengangkatan tetap');
        $this->assertSame(3.0, (float) $pkwtBalance->refresh()->adjusted_days);

        // Encash 2 days of PKWTT balance (4_000_000 / 20 * 2 = 400_000)
        $result = $service->encashBalance($pkwtt, 'annual', 2026, 2, null, true, 'Pencairan akhir tahun');
        $this->assertSame(2.0, $result['days']);
        $this->assertSame(400_000.0, $result['amount']);
        $this->assertSame(2.0, (float) $pkwttBalance->refresh()->used_days);
        $this->assertSame(1, \App\Models\EmployeeAllowance::query()->where('employee_id', $pkwtt->id)->count());
    }

    public function test_kasbon_pending_approval_workflow_and_payroll_deduction(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Kasbon Workflow',
            'kasbon_max_salary_percentage' => 100,
            'kasbon_max_installments' => 12,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'base_salary' => 5_000_000,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $kasbon = \App\Models\EmployeeDeduction::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'type' => 'kasbon',
            'status' => 'pending',
            'amount' => 500_000,
            'deduction_date' => '2026-12-15',
            'notes' => 'Pengajuan karyawan',
        ]);

        // Pending kasbon is NOT deducted in payroll
        $runPending = app(\App\Services\PayrollGenerationService::class)->generateForPeriod($owner->id, '2026-12', $owner->id);
        $this->assertSame(0.0, (float) $runPending->items()->first()->kasbon_deduction);

        // Admin approves kasbon
        $this->actingAs($owner)
            ->post("/hris/kasbons/{$kasbon->id}/approve")
            ->assertRedirect();
        $this->assertSame('approved', $kasbon->refresh()->status);

        // Approved kasbon IS deducted in payroll
        $runApproved = app(\App\Services\PayrollGenerationService::class)->generateForPeriod($owner->id, '2026-12', $owner->id);
        $this->assertSame(500_000.0, (float) $runApproved->items()->first()->kasbon_deduction);

        // Admin rejects another pending kasbon -> excluded from usedAmountForPeriod
        $rejected = \App\Models\EmployeeDeduction::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'type' => 'kasbon',
            'status' => 'pending',
            'amount' => 300_000,
            'deduction_date' => '2026-12-20',
            'notes' => 'Ditolak admin',
        ]);

        $this->actingAs($owner)
            ->post("/hris/kasbons/{$rejected->id}/reject", ['rejection_reason' => 'Melebihi kuota bulan ini'])
            ->assertRedirect();

        $this->assertSame('rejected', $rejected->refresh()->status);
        $this->assertSame('Melebihi kuota bulan ini', $rejected->rejection_reason);
        $this->assertSame(500_000.0, app(KasbonService::class)->usedAmountForPeriod($owner->id, $employee->id, '2026-12'));
    }

    public function test_portal_kasbon_api_returns_balance_summary_and_payroll_history(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Portal Kasbon',
            'kasbon_max_salary_percentage' => 100,
            'kasbon_max_installments' => 12,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'base_salary' => 5_000_000,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $employeeUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $employee->id,
            'email_verified_at' => now(),
        ]);

        \App\Models\EmployeeDeduction::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'type' => 'kasbon',
            'status' => 'approved',
            'amount' => 1_000_000,
            'deduction_date' => '2026-12-10',
            'notes' => 'Kasbon disetujui',
            'installment_number' => 1,
            'installment_count' => 2,
        ]);

        \App\Models\EmployeeDeduction::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'type' => 'kasbon',
            'status' => 'approved',
            'amount' => 500_000,
            'deduction_date' => '2027-01-10',
            'notes' => 'Cicilan bulan depan',
            'installment_number' => 2,
            'installment_count' => 2,
        ]);

        \App\Models\EmployeeDeduction::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'type' => 'kasbon',
            'status' => 'pending',
            'amount' => 250_000,
            'deduction_date' => '2026-12-15',
            'notes' => 'Kasbon menunggu',
        ]);

        \App\Models\EmployeeDeduction::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'type' => 'kasbon',
            'status' => 'rejected',
            'amount' => 400_000,
            'deduction_date' => '2026-12-18',
            'notes' => 'Kasbon ditolak',
            'rejection_reason' => 'Di luar kebijakan',
        ]);

        $run = app(\App\Services\PayrollGenerationService::class)->generateForPeriod($owner->id, '2026-12', $owner->id);
        $run->items()->where('employee_id', $employee->id)->update(['kasbon_deduction' => 400_000]);
        $run->update(['status' => 'released', 'is_saved' => true]);

        $response = $this->actingAs($employeeUser)->getJson('/portal/api/kasbons?period=2026-12');
        $response->assertOk()
            ->assertJsonPath('data.balance.total_approved', 1500000)
            ->assertJsonPath('data.balance.total_pending', 250000)
            ->assertJsonPath('data.balance.total_deducted', 400000)
            ->assertJsonPath('data.balance.remaining_balance', 1100000)
            ->assertJsonPath('data.payroll_history.0.period', '2026-12')
            ->assertJsonPath('data.payroll_history.0.amount', 400000);

        $items = collect($response->json('data.items'))->keyBy('notes');
        $this->assertSame('paid', $items->get('Kasbon disetujui')['payment_status']);
        $this->assertSame('unpaid', $items->get('Cicilan bulan depan')['payment_status']);
        $this->assertNull($items->get('Kasbon menunggu')['payment_status']);
        $this->assertNull($items->get('Kasbon ditolak')['payment_status']);
    }

    public function test_open_attendance_stays_active_24h_unless_next_scheduled_shift_started(): void
    {
        $owner = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $shift1 = \App\Models\WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'SH1',
            'name' => 'Shift 1 Security',
            'start_time' => '18:00:00',
            'end_time' => '01:00:00',
            'is_day_off' => false,
        ]);

        $attendance = \App\Models\EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift1->id,
            'attendance_date' => '2026-12-28',
            'timezone' => 'Asia/Jakarta',
            'status' => 'present',
            'check_in_at' => \Illuminate\Support\Carbon::parse('2026-12-28 18:00:00', 'Asia/Jakarta')->utc(),
            'check_out_at' => null,
        ]);

        $service = app(\App\Services\AttendanceStatusService::class);

        // No next shift: stays open after midnight and past 01:00 within 24h
        $this->assertTrue($service->isOpenAttendanceActive($attendance, \Illuminate\Support\Carbon::parse('2026-12-29 01:05:00', 'Asia/Jakarta'), 'Asia/Jakarta'));
        $this->assertTrue($service->isOpenAttendanceActive($attendance, \Illuminate\Support\Carbon::parse('2026-12-29 10:00:00', 'Asia/Jakarta'), 'Asia/Jakarta'));
        // Past 24h from check_in_at -> closed
        $this->assertFalse($service->isOpenAttendanceActive($attendance, \Illuminate\Support\Carbon::parse('2026-12-29 18:01:00', 'Asia/Jakarta'), 'Asia/Jakarta'));

        // Next shift exists in DB starting 2026-12-29 15:00 (< 24h from check_in_at)
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-29',
            'shift_code' => 'SH_NEXT',
            'start_time' => '15:00:00',
            'end_time' => '22:00:00',
            'is_day_off' => false,
        ]);

        $this->assertTrue($service->isOpenAttendanceActive($attendance, \Illuminate\Support\Carbon::parse('2026-12-29 14:59:00', 'Asia/Jakarta'), 'Asia/Jakarta'));
        $this->assertFalse($service->isOpenAttendanceActive($attendance, \Illuminate\Support\Carbon::parse('2026-12-29 15:00:00', 'Asia/Jakarta'), 'Asia/Jakarta'));
    }

    public function test_thr_generation_clamps_negative_months_of_service_for_future_hire_date(): void
    {
        $owner = User::factory()->create();
        CompanySetting::query()->create(['user_id' => $owner->id, 'name' => 'PT THR']);
        $futureEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2027-02-01',
            'base_salary' => 6_000_000,
            'employment_status' => 'active',
            'is_active' => true,
        ]);
        $seniorEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'hire_date' => '2025-01-01',
            'base_salary' => 6_000_000,
            'employment_status' => 'active',
            'is_active' => true,
        ]);

        $run = app(\App\Services\PayrollGenerationService::class)->generateThr($owner->id, '2026-12', '2026-12-31', $owner->id);
        $items = $run->items()->get()->keyBy('employee_id');

        $this->assertSame(0, (int) $items[$futureEmployee->id]->thr_months_of_service);
        $this->assertSame(0.0, (float) $items[$futureEmployee->id]->thr_amount);
        $this->assertSame(12, (int) $items[$seniorEmployee->id]->thr_months_of_service);
        $this->assertSame(6_000_000.0, (float) $items[$seniorEmployee->id]->thr_amount);
    }

    public function test_portal_employee_can_update_password_with_current_password_check(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $employeeUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $employee->id,
            'password' => \Illuminate\Support\Facades\Hash::make('OldPassword123!'),
            'email_verified_at' => now(),
        ]);

        // Wrong current password rejected
        $this->actingAs($employeeUser)->putJson('/portal/api/profile/password', [
            'current_password' => 'WrongPass123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertUnprocessable()->assertJsonValidationErrors(['current_password']);

        // Correct current password updates hash
        $this->actingAs($employeeUser)->putJson('/portal/api/profile/password', [
            'current_password' => 'OldPassword123!',
            'password' => 'NewPassword123!',
            'password_confirmation' => 'NewPassword123!',
        ])->assertOk();

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('NewPassword123!', $employeeUser->refresh()->password));
        $this->assertNotNull($employeeUser->password_changed_at);
    }

    public function test_portal_login_accepts_general_password_and_rejects_whatsapp_after_password_change(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-PWD-1',
            'phone' => '081234567890',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Before changing password, WhatsApp number works via password field
        $this->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-PWD-1',
            'password' => '081234567890',
        ])->assertRedirect(route('portal.index'));

        $portalUser = auth()->user();
        $this->assertNotNull($portalUser);

        // Employee changes password via self-service HSS
        $this->actingAs($portalUser)->putJson('/portal/api/profile/password', [
            'current_password' => '6281234567890',
            'password' => 'RahasiaBaru123!',
            'password_confirmation' => 'RahasiaBaru123!',
        ])->assertOk();

        $this->post(route('logout'));

        // Old WA number is rejected after password change
        $this->from(route('portal.login'))->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-PWD-1',
            'password' => '081234567890',
        ])->assertRedirect(route('portal.login'))->assertSessionHasErrors('password');
        $this->assertGuest();

        // New general password succeeds
        $this->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-PWD-1',
            'password' => 'RahasiaBaru123!',
        ])->assertRedirect(route('portal.index'));
        $this->assertAuthenticatedAs($portalUser);
    }

    public function test_leave_form_signer_setting_defaults_to_direktur_utama_and_persists(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Cuti Test',
            'allowed_leave_types' => ['annual'],
        ]);

        // Default rendered in view is Direktur Utama
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $leave = LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => '2026-12-28',
            'end_date' => '2026-12-29',
            'total_days' => 2,
            'status' => 'approved',
            'approved_by' => $owner->id,
        ]);

        $pdfService = app(\App\Services\LeaveFormPdfService::class);
        $this->assertStringContainsString('Direktur Utama', $pdfService->build($leave)->getDomPDF()->output_html() ?: '');

        // Saving via /settings/leave persists signer name & position
        $this->actingAs($owner)->patch('/settings/leave', [
            'allowed_leave_types' => ['annual', 'sick'],
            'leave_form_signer_name' => 'Andi Wijaya',
            'leave_form_signer_position' => 'Direktur Operasional',
        ])->assertRedirect();

        $setting->refresh();
        $this->assertSame('Andi Wijaya', $setting->leave_form_signer_name);
        $this->assertSame('Direktur Operasional', $setting->leave_form_signer_position);

        // Resetting position blank falls back to Direktur Utama
        $this->actingAs($owner)->patch('/settings/leave', [
            'allowed_leave_types' => ['annual'],
            'leave_form_signer_name' => '',
            'leave_form_signer_position' => '',
        ])->assertRedirect();

        $setting->refresh();
        $this->assertNull($setting->leave_form_signer_name);
        $this->assertSame('Direktur Utama', $setting->leave_form_signer_position);
    }

    public function test_leave_form_return_date_checks_employee_schedules_before_weekend_fallback(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $pdfService = app(\App\Services\LeaveFormPdfService::class);

        // No schedule: Friday 2026-12-25 -> Monday 2026-12-28
        $endFriday = \Carbon\Carbon::parse('2026-12-25');
        $this->assertSame('2026-12-28', $pdfService->resolveReturnDate($endFriday, $employee)?->toDateString());

        // Schedule exists on Saturday 2026-12-26 (working day) -> Saturday 2026-12-26
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-26',
            'shift_code' => 'SH_SABTU',
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'is_day_off' => false,
        ]);
        $this->assertSame('2026-12-26', $pdfService->resolveReturnDate($endFriday, $employee)?->toDateString());

        // Schedule marks weekday off after leave end (Mon 2026-12-28 ends -> Tue 29 off, Wed 30 off, Thu 31 work)
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-29',
            'shift_code' => 'OFF',
            'is_day_off' => true,
        ]);
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-30',
            'shift_code' => 'OFF',
            'is_day_off' => true,
        ]);
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-31',
            'shift_code' => 'SH_PAGI',
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'is_day_off' => false,
        ]);

        $endMonday = \Carbon\Carbon::parse('2026-12-28');
        $this->assertSame('2026-12-31', $pdfService->resolveReturnDate($endMonday, $employee)?->toDateString());
    }

    public function test_portal_employee_can_request_direct_email_password_reset_and_complete_reset(): void
    {
        \Illuminate\Support\Facades\Mail::fake();

        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-RST-1',
            'email' => 'karyawan.reset@example.test',
            'phone' => '081234567890',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $noEmailEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-NOEMAIL',
            'email' => null,
            'phone' => '081200000001',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $resignedEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-RESIGN',
            'email' => 'resigned@example.test',
            'is_active' => false,
            'employment_status' => 'resigned',
        ]);

        // Screen renders
        $this->get('/portal/forgot-password')->assertOk();

        // Active employee without email gets clear validation error
        $this->from('/portal/forgot-password')->post('/portal/forgot-password', [
            'identifier' => 'EMP-NOEMAIL',
        ])->assertRedirect('/portal/forgot-password')->assertSessionHasErrors('identifier');

        // Resigned employee does not receive email
        $this->from('/portal/forgot-password')->post('/portal/forgot-password', [
            'identifier' => $resignedEmployee->employee_code,
        ])->assertSessionHas('status');
        \Illuminate\Support\Facades\Mail::assertNotSent(\App\Mail\PortalPasswordResetMail::class);

        // Unknown identifier does not send email
        $this->from('/portal/forgot-password')->post('/portal/forgot-password', [
            'identifier' => 'EMP-TIDAK-ADA',
        ])->assertSessionHas('status');
        \Illuminate\Support\Facades\Mail::assertNotSent(\App\Mail\PortalPasswordResetMail::class);

        // Active employee using employee_code receives email directly (not queued)
        $this->from('/portal/forgot-password')->post('/portal/forgot-password', [
            'identifier' => 'emp-rst-1',
        ])->assertSessionHas('status');

        $capturedToken = null;
        \Illuminate\Support\Facades\Mail::assertSent(
            \App\Mail\PortalPasswordResetMail::class,
            function (\App\Mail\PortalPasswordResetMail $mail) use ($employee, &$capturedToken): bool {
                $this->assertTrue($mail->hasTo($employee->email));
                $this->assertSame('EMP-RST-1', $mail->employeeCode);
                $this->assertNotInstanceOf(\Illuminate\Contracts\Queue\ShouldQueue::class, $mail);

                if (preg_match('#/reset-password/([^?]+)#', $mail->resetUrl, $matches)) {
                    $capturedToken = $matches[1];
                }

                return $capturedToken !== null;
            },
        );

        // Complete reset via standard Fortify reset-password endpoint
        $this->post(route('password.update'), [
            'token' => $capturedToken,
            'email' => $employee->email,
            'password' => 'ResetBaru123!',
            'password_confirmation' => 'ResetBaru123!',
        ])->assertSessionHasNoErrors()->assertRedirect(route('login'));

        $portalUser = User::query()->where('email', $employee->email)->firstOrFail();
        $this->assertNotNull($portalUser->password_changed_at);
        $this->assertFalse($portalUser->requires_password_change);

        // Old WA number rejected on HSS login; new password succeeds
        $this->from(route('portal.login'))->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-RST-1',
            'password' => '081234567890',
        ])->assertSessionHasErrors('password');

        $this->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-RST-1',
            'password' => 'ResetBaru123!',
        ])->assertRedirect(route('portal.index'));
        $this->assertAuthenticatedAs($portalUser);
    }

    public function test_employee_can_change_default_wa_password_with_08_format_and_login_on_web_and_mobile(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-WA-FIX',
            'email' => 'wafix@example.test',
            'phone' => '081234567890',
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Initial login creates portal user with hashed default password '6281234567890'
        $this->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-WA-FIX',
            'password' => '081234567890',
        ])->assertRedirect(route('portal.index'));

        $portalUser = auth()->user();

        // Change password using '08...' format (not '628...') as current_password
        $this->actingAs($portalUser)->putJson('/portal/api/profile/password', [
            'current_password' => '081234567890',
            'password' => 'PassBaru#2027',
            'password_confirmation' => 'PassBaru#2027',
        ])->assertOk();

        // Also test legacy scenario where password_changed_at is still null
        $portalUser->forceFill(['password_changed_at' => null])->save();

        $this->post(route('logout'));

        // Old WA number rejected on web & mobile API even when password_changed_at is null
        $this->from(route('portal.login'))->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-WA-FIX',
            'password' => '081234567890',
        ])->assertSessionHasErrors('password');

        $this->postJson('/api/mobile/v1/auth/portal-login', [
            'employee_code' => 'EMP-WA-FIX',
            'password' => '081234567890',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        // New password works on BOTH web & mobile API
        $this->postJson('/api/mobile/v1/auth/portal-login', [
            'employee_code' => 'EMP-WA-FIX',
            'password' => 'PassBaru#2027',
        ])->assertOk()->assertJsonPath('success', true);

        $this->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-WA-FIX',
            'password' => 'PassBaru#2027',
        ])->assertRedirect(route('portal.index'));
        $this->assertAuthenticatedAs($portalUser);

        // Password containing phone digits plus letters must not match default WA phone
        $freshEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-WA-STRICT',
            'phone' => '081299988877',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $this->post(route('logout'));
        $this->from(route('portal.login'))->post(route('portal.login.authenticate'), [
            'employee_code' => $freshEmployee->employee_code,
            'password' => 'abc081299988877xyz',
        ])->assertSessionHasErrors('password');
    }

    public function test_admin_can_reset_employee_portal_password_to_default_whatsapp_number(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $otherOwner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-ADM-RST',
            'email' => 'admreset@example.test',
            'phone' => '0812-3333-4444',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $portalUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $employee->id,
            'email' => $employee->email,
            'phone' => '6281233334444',
            'password' => \Illuminate\Support\Facades\Hash::make('CustomSecret99!'),
            'password_changed_at' => now(),
            'email_verified_at' => now(),
        ]);
        $portalUser->createToken('mobile-test', ['mobile']);

        // Other company admin cannot reset this employee
        $this->actingAs($otherOwner)
            ->post("/hris/employees/{$employee->id}/reset-password")
            ->assertNotFound();

        // Owner resets password back to default WhatsApp number
        $this->actingAs($owner)
            ->post("/hris/employees/{$employee->id}/reset-password")
            ->assertRedirect()
            ->assertSessionHas('success');

        $portalUser->refresh();
        $this->assertNull($portalUser->password_changed_at);
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('6281233334444', $portalUser->password));
        $this->assertSame(0, $portalUser->tokens()->count());

        // Old custom password rejected; default WA number succeeds
        $this->post(route('logout'));
        $this->from(route('portal.login'))->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-ADM-RST',
            'password' => 'CustomSecret99!',
        ])->assertSessionHasErrors('password');

        $this->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP-ADM-RST',
            'password' => '081233334444',
        ])->assertRedirect(route('portal.index'));
        $this->assertAuthenticatedAs($portalUser);

        // Employee without phone returns error flash
        $noPhoneEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-NOPHONE',
            'phone' => null,
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $this->actingAs($owner)
            ->post("/hris/employees/{$noPhoneEmployee->id}/reset-password")
            ->assertRedirect()
            ->assertSessionHas('error');

        // Existing linked portal user can still be reset even if another user holds the employee's updated email/phone
        User::factory()->create([
            'role' => 'admin',
            'email' => 'taken-email@example.test',
            'phone' => '6281277778888',
        ]);
        $conflictEmployee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-CONFLICT',
            'email' => 'taken-email@example.test',
            'phone' => '081277778888',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $linkedConflictUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $conflictEmployee->id,
            'email' => 'old-linked@example.test',
            'phone' => '6281200009999',
            'password' => \Illuminate\Support\Facades\Hash::make('OldPass123!'),
            'password_changed_at' => now(),
        ]);

        $this->actingAs($owner)
            ->post("/hris/employees/{$conflictEmployee->id}/reset-password")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('6281277778888', $linkedConflictUser->refresh()->password));
    }

    public function test_employees_email_and_users_phone_are_no_longer_unique_while_users_email_stays_unique(): void
    {
        $owner = User::factory()->create([
            'role' => 'admin',
            'email' => 'owner-unique@example.test',
            'phone' => '6281211112222',
            'email_verified_at' => now(),
        ]);

        // Duplicate users.phone is allowed
        $secondUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'email' => 'second-user@example.test',
            'phone' => '6281211112222',
        ]);
        $this->assertSame('6281211112222', $secondUser->phone);

        $division = \App\Models\Division::factory()->create(['user_id' => $owner->id]);
        $position = \App\Models\Position::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id, 'level' => 5]);

        // Duplicate employees.email & phone within the same company is allowed
        $payload = [
            'full_name' => 'Karyawan Satu',
            'employee_code' => 'DUP-001',
            'email' => 'shared@example.test',
            'phone' => '081211112222',
            'division_id' => $division->id,
            'position_id' => $position->id,
            'hire_date' => '2026-01-01',
            'employment_status' => 'active',
            'employment_type' => 'PKWTT',
            'base_salary' => 5000000,
            'pph21_method' => 'ter_bulanan',
            'pph21_rate' => 0,
        ];
        $this->actingAs($owner)->post('/hris/employees', $payload)->assertSessionHasNoErrors();

        $payload['full_name'] = 'Karyawan Dua';
        $payload['employee_code'] = 'DUP-002';
        $this->actingAs($owner)->post('/hris/employees', $payload)->assertSessionHasNoErrors();

        $this->assertSame(
            2,
            Employee::query()->where('user_id', $owner->id)->where('email', 'shared@example.test')->count(),
        );

        // Duplicate users.email is still rejected by DB unique constraint
        $this->expectException(\Illuminate\Database\QueryException::class);
        User::factory()->create([
            'email' => 'owner-unique@example.test',
        ]);
    }

    public function test_midnight_shift_check_in_before_date_change_is_not_marked_late(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Shift Malam',
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 15,
        ]);

        $shift = \App\Models\WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'SH2_0007',
            'name' => 'Shift 2',
            'start_time' => '00:00:00',
            'end_time' => '07:00:00',
            'is_day_off' => false,
            'is_wfa' => false,
            'late_tolerance_minutes' => 15,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'timezone' => 'Asia/Makassar',
        ]);

        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-29',
            'shift_code' => 'SH2_0007',
            'start_time' => '00:00:00',
            'end_time' => '07:00:00',
            'is_day_off' => false,
        ]);

        $attendance = \App\Models\EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-12-29',
            'status' => 'late',
            'timezone' => 'Asia/Makassar',
            'check_in_at' => '2026-12-29 15:50:00',
            'check_out_at' => '2026-12-28 23:00:00',
            'late_minutes' => 1430,
            'late_penalty' => 50000,
        ]);

        // Edit attendance with full datetime BEFORE midnight (2026-12-28 23:50 WITA for 2026-12-29 00:00 shift)
        $this->actingAs($owner)
            ->put("/hris/attendances/{$attendance->id}", [
                'employee_id' => $employee->id,
                'shift_id' => $shift->id,
                'attendance_date' => '2026-12-29',
                'status' => 'late',
                'timezone' => 'Asia/Makassar',
                'check_in_at' => '2026-12-28T23:50',
                'check_out_at' => '2026-12-29T07:00',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect();

        $attendance->refresh();
        $this->assertSame('present', $attendance->status);
        $this->assertNull($attendance->late_minutes);
        $this->assertSame(0.0, (float) $attendance->late_penalty);
        $this->assertNull($attendance->early_leave_minutes);
        $this->assertSame(
            '2026-12-28 23:50',
            \Carbon\Carbon::parse($attendance->check_in_at, config('app.timezone'))->setTimezone('Asia/Makassar')->format('Y-m-d H:i'),
        );
    }

    public function test_pre_midnight_self_service_clock_in_attaches_to_tomorrow_midnight_shift(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Security Malam',
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 15,
        ]);

        $shift1 = \App\Models\WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'SH1_1801',
            'name' => 'Shift 1',
            'start_time' => '18:00:00',
            'end_time' => '01:00:00',
            'is_day_off' => false,
            'is_wfa' => true,
            'late_tolerance_minutes' => 15,
        ]);
        $shift2 = \App\Models\WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'SH2_0007',
            'name' => 'Shift 2',
            'start_time' => '00:00:00',
            'end_time' => '07:00:00',
            'is_day_off' => false,
            'is_wfa' => true,
            'late_tolerance_minutes' => 15,
        ]);
        $shiftMorning = \App\Models\WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'SH_PAGI',
            'name' => 'Shift Pagi',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
            'is_wfa' => true,
            'late_tolerance_minutes' => 15,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'timezone' => 'Asia/Makassar',
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $portalUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $employee->id,
            'email_verified_at' => now(),
        ]);

        // Completed attendance on 2026-12-28
        \App\Models\EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift1->id,
            'attendance_date' => '2026-12-28',
            'status' => 'present',
            'timezone' => 'Asia/Makassar',
            'check_in_at' => '2026-12-28 09:55:00',
            'check_out_at' => '2026-12-28 15:00:00',
        ]);
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-29',
            'shift_code' => 'SH2_0007',
            'start_time' => '00:00:00',
            'end_time' => '07:00:00',
            'is_day_off' => false,
        ]);

        $this->travelTo(\Illuminate\Support\Carbon::parse('2026-12-28 23:50:00', 'Asia/Makassar'));

        // Portal summary exposes tomorrow's Shift 2 and target_attendance_date
        $this->actingAs($portalUser)
            ->withHeader('X-Timezone', 'Asia/Makassar')
            ->getJson('/portal/api/summary')
            ->assertOk()
            ->assertJsonPath('data.quick_action.can_clock_in', true)
            ->assertJsonPath('data.quick_action.target_attendance_date', '2026-12-29')
            ->assertJsonPath('data.quick_action.shift.code', 'SH2_0007');

        // Even an old client sending attendance_date = 2026-12-28 is safely redirected to 2026-12-29
        $this->actingAs($portalUser)
            ->withHeader('X-Timezone', 'Asia/Makassar')
            ->postJson('/portal/api/attendances', [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-12-28',
                'status' => 'present',
                'check_in_at' => '2026-12-28T23:50:00+08:00',
            ])
            ->assertCreated();

        $saved = \App\Models\EmployeeAttendance::query()
            ->where('employee_id', $employee->id)
            ->whereDate('attendance_date', '2026-12-29')
            ->firstOrFail();

        $this->assertSame($shift2->id, $saved->shift_id);
        $this->assertSame('present', $saved->status);
        $this->assertNull($saved->late_minutes);
        $this->assertSame(0.0, (float) $saved->late_penalty);

        // Non-midnight shift (09:00 tomorrow) must NOT trigger early shift at 23:50
        \App\Models\EmployeeSchedule::query()->whereDate('work_date', '2026-12-29')->delete();
        $saved->delete();
        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-29',
            'shift_code' => $shiftMorning->code,
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
        ]);

        $this->actingAs($portalUser)
            ->withHeader('X-Timezone', 'Asia/Makassar')
            ->getJson('/portal/api/summary')
            ->assertOk()
            ->assertJsonPath('data.quick_action.can_clock_in', false)
            ->assertJsonPath('data.quick_action.target_attendance_date', '2026-12-28');
    }

    public function test_leaves_overtimes_and_attendances_default_sort_newest_and_support_oldest(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $emp = Employee::factory()->create(['user_id' => $owner->id]);

        // Leaves
        $leaveOld = LeaveRequest::query()->create([
            'user_id' => $owner->id, 'employee_id' => $emp->id, 'leave_type' => 'annual',
            'start_date' => '2026-12-01', 'end_date' => '2026-12-01', 'total_days' => 1, 'status' => 'pending',
        ]);
        $leaveNew = LeaveRequest::query()->create([
            'user_id' => $owner->id, 'employee_id' => $emp->id, 'leave_type' => 'annual',
            'start_date' => '2026-12-20', 'end_date' => '2026-12-20', 'total_days' => 1, 'status' => 'pending',
        ]);

        $this->actingAs($owner)->get('/hris/leaves')
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort_dir', 'desc')
                ->where('leaves.data.0.id', $leaveNew->id)
                ->where('leaves.data.1.id', $leaveOld->id));
        $this->actingAs($owner)->get('/hris/leaves?sort_dir=asc')
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort_dir', 'asc')
                ->where('leaves.data.0.id', $leaveOld->id)
                ->where('leaves.data.1.id', $leaveNew->id));

        // Overtimes
        $otOld = \App\Models\OvertimeRequest::query()->create([
            'user_id' => $owner->id, 'employee_id' => $emp->id, 'work_date' => '2026-12-02',
            'start_time' => '18:00', 'end_time' => '20:00', 'break_minutes' => 0, 'total_hours' => 2, 'status' => 'pending',
        ]);
        $otNew = \App\Models\OvertimeRequest::query()->create([
            'user_id' => $owner->id, 'employee_id' => $emp->id, 'work_date' => '2026-12-22',
            'start_time' => '18:00', 'end_time' => '20:00', 'break_minutes' => 0, 'total_hours' => 2, 'status' => 'pending',
        ]);

        $this->actingAs($owner)->get('/hris/overtimes')
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort_dir', 'desc')
                ->where('overtimes.data.0.id', $otNew->id)
                ->where('overtimes.data.1.id', $otOld->id));
        $this->actingAs($owner)->get('/hris/overtimes?sort_dir=asc')
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort_dir', 'asc')
                ->where('overtimes.data.0.id', $otOld->id)
                ->where('overtimes.data.1.id', $otNew->id));

        // Attendances
        $attOld = \App\Models\EmployeeAttendance::query()->create([
            'user_id' => $owner->id, 'employee_id' => $emp->id, 'attendance_date' => '2026-12-03',
            'status' => 'present', 'check_in_at' => '2026-12-03 01:00:00',
        ]);
        $attNew = \App\Models\EmployeeAttendance::query()->create([
            'user_id' => $owner->id, 'employee_id' => $emp->id, 'attendance_date' => '2026-12-23',
            'status' => 'present', 'check_in_at' => '2026-12-23 01:00:00',
        ]);

        $this->actingAs($owner)->get('/hris/attendances?start_date=2026-12-01&end_date=2026-12-31')
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort_by', 'attendance_date')
                ->where('filters.sort_dir', 'desc')
                ->where('attendances.data.0.id', $attNew->id)
                ->where('attendances.data.1.id', $attOld->id));
        $this->actingAs($owner)->get('/hris/attendances?start_date=2026-12-01&end_date=2026-12-31&sort_dir=asc')
            ->assertInertia(fn ($page) => $page
                ->where('filters.sort_dir', 'asc')
                ->where('attendances.data.0.id', $attOld->id)
                ->where('attendances.data.1.id', $attNew->id));
    }

    public function test_portal_employee_can_crud_own_daily_activity_logs_with_isolation(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'email_verified_at' => now()]);
        $empA = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true, 'employment_status' => 'active']);
        $empB = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true, 'employment_status' => 'active']);

        $userA = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $empA->id, 'email_verified_at' => now()]);
        $userB = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $empB->id, 'email_verified_at' => now()]);

        // Page renders & summary link exists
        $this->actingAs($userA)->get('/portal/activity/logs')->assertOk();
        $this->actingAs($userA)->getJson('/portal/api/summary?view=context')
            ->assertOk()
            ->assertJsonPath('data.links.activity_logs', route('portal.activity.logs'));

        // Create
        $createRes = $this->actingAs($userA)->postJson('/portal/api/activity-logs', [
            'activity_date' => '2027-01-02',
            'title' => 'Rekap laporan harian',
            'category' => 'pekerjaan',
            'start_time' => '09:00',
            'end_time' => '11:30',
            'description' => 'Menyelesaikan rekap penjualan harian.',
        ])->assertCreated()->assertJsonPath('data.title', 'Rekap laporan harian');

        $logId = (int) $createRes->json('data.id');

        // List shows own entry
        $this->actingAs($userA)->getJson('/portal/api/activity-logs?month=2027-01')
            ->assertOk()
            ->assertJsonCount(1, 'data.items');

        // Other employee cannot see, edit, or delete
        $this->actingAs($userB)->getJson('/portal/api/activity-logs?month=2027-01')
            ->assertOk()
            ->assertJsonCount(0, 'data.items');
        $this->actingAs($userB)->putJson("/portal/api/activity-logs/{$logId}", [
            'activity_date' => '2027-01-02', 'title' => 'Hack',
        ])->assertNotFound();
        $this->actingAs($userB)->deleteJson("/portal/api/activity-logs/{$logId}")
            ->assertNotFound();

        // Update & delete by owner employee
        $this->actingAs($userA)->putJson("/portal/api/activity-logs/{$logId}", [
            'activity_date' => '2027-01-02',
            'title' => 'Rekap & kirim laporan',
            'category' => 'rapat',
            'start_time' => '09:00',
            'end_time' => '12:00',
            'description' => 'Sudah dibahas dengan tim.',
        ])->assertOk()->assertJsonPath('data.title', 'Rekap & kirim laporan');

        $this->actingAs($userA)->deleteJson("/portal/api/activity-logs/{$logId}")
            ->assertOk();

        $this->assertDatabaseMissing('employee_activity_logs', ['id' => $logId]);
    }
}
