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
}
