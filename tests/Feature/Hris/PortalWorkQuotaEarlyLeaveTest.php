<?php

namespace Tests\Feature\Hris;

use App\Models\AttendanceCorrectionRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeAttendance;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\AttendanceStatusService;
use App\Services\PayrollGenerationService;
use App\Services\QuotaEarlyLeaveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PortalWorkQuotaEarlyLeaveTest extends TestCase
{
    use RefreshDatabase;

    private function fixture(float $quota = 40): array
    {
        Http::fake();
        $this->travelTo(Carbon::parse('2026-12-18 12:00:00', 'UTC'));
        $owner = User::factory()->create(['role' => 'admin']);
        $setting = CompanySetting::query()->create([
            'user_id' => $owner->id, 'work_hour_quota_enabled' => true, 'weekly_work_hour_quota' => $quota,
            'work_hour_quota_rounding' => 'none', 'daily_allowance_half_pay_enabled' => true,
            'daily_allowance_late_hours' => 2, 'daily_allowance_early_hours' => 2,
            'early_leave_penalty_enabled' => true, 'early_leave_penalty_type' => 'progressive',
            'early_leave_base_penalty_minutes' => 1, 'early_leave_base_penalty_amount' => 10000,
        ]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'timezone' => 'UTC', 'is_whitelisted' => false, 'pph21_method' => 'none', 'hire_date' => '2025-01-01']);
        $user = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $employee->id, 'email_verified_at' => now()]);
        $shift = WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'DAY', 'name' => 'Day', 'start_time' => '08:00', 'end_time' => '17:00', 'is_day_off' => false]);
        foreach (range(14, 17) as $day) {
            EmployeeAttendance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => '2026-12-'.$day, 'timezone' => 'UTC', 'shift_id' => $shift->id, 'status' => 'present', 'check_in_at' => '2026-12-'.$day.' 08:00:00', 'check_out_at' => '2026-12-'.$day.' 18:00:00']);
        }
        $open = EmployeeAttendance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => '2026-12-18', 'timezone' => 'UTC', 'shift_id' => $shift->id, 'status' => 'present', 'check_in_at' => '2026-12-18 08:00:00']);

        return [$owner, $employee, $user, $open, $setting];
    }

    public function test_hss_shows_live_week_quota_and_surplus_request_awaits_approval_without_clocking_out(): void
    {
        [$owner, $employee, $user, $open] = $this->fixture();
        $this->actingAs($user)->getJson('/portal/api/summary?view=home')->assertOk()
            ->assertJsonPath('data.work_hour_quota.worked_minutes', 2640)
            ->assertJsonPath('data.work_hour_quota.surplus_minutes', 240)
            ->assertJsonPath('data.work_hour_quota.can_request_early_leave', true);
        $this->postJson('/portal/api/quota-early-leave', ['departure_at' => '2026-12-18T14:00:00Z', 'reason' => 'Kompensasi kuota'])
            ->assertOk();
        $row = AttendanceCorrectionRequest::query()->sole();
        $this->assertSame('pending', $row->status);
        $this->assertSame(180, $row->quota_early_leave_minutes);
        $this->assertNull($open->fresh()->check_out_at);
        $this->actingAs($owner)->post(route('hris.attendance-approvals.approve', $row))->assertSessionHasNoErrors();
        $this->assertSame('approved', $row->fresh()->status);
        $this->assertNull($open->fresh()->check_out_at);
        $summary = app(QuotaEarlyLeaveService::class)->summary($employee);
        $this->assertSame(60, $summary['available_minutes']);
        $this->assertFalse($summary['can_request_early_leave']);
    }

    public function test_deficit_oversized_duration_and_duplicate_requests_are_rejected(): void
    {
        [$owner, $employee, $user] = $this->fixture(50);
        $this->actingAs($user)->getJson('/portal/api/summary?view=home')->assertJsonPath('data.work_hour_quota.remaining_minutes', 360)
            ->assertJsonPath('data.work_hour_quota.can_request_early_leave', false);
        $this->postJson('/portal/api/quota-early-leave', ['departure_at' => '2026-12-18T14:00:00Z', 'reason' => 'Test'])->assertUnprocessable();
        CompanySetting::query()->where('user_id', $owner->id)->update(['weekly_work_hour_quota' => 40]);
        $this->postJson('/portal/api/quota-early-leave', ['departure_at' => '2026-12-18T12:01:00Z', 'reason' => 'Terlalu lama'])->assertUnprocessable();
        $this->postJson('/portal/api/quota-early-leave', ['departure_at' => '2026-12-18T14:00:00Z', 'reason' => 'Test'])->assertOk();
        $this->postJson('/portal/api/quota-early-leave', ['departure_at' => '2026-12-18T14:00:00Z', 'reason' => 'Duplikat'])->assertUnprocessable();
        $this->assertDatabaseCount('attendance_correction_requests', 1);
    }

    public function test_only_approved_minutes_are_exempt_and_payroll_half_day_allowance_deductions_are_waived(): void
    {
        [$owner, $employee, $user, $open, $setting] = $this->fixture();
        EmployeeAllowance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'name' => 'Tunjangan Makan', 'calculation_type' => 'daily', 'amount' => 25000, 'is_active' => true]);
        $row = app(QuotaEarlyLeaveService::class)->submit($employee, Carbon::parse('2026-12-18 14:00:00', 'UTC'), 'Test');
        $this->assertSame(0, app(QuotaEarlyLeaveService::class)->exemptMinutes($owner->id, $employee->id, '2026-12-18'));
        app(QuotaEarlyLeaveService::class)->approve($row, $owner);
        $open->update(['check_out_at' => '2026-12-18 14:00:00']);
        $penalty = app(AttendanceStatusService::class)->calculateEarlyLeavePenaltyForAttendance($open, $setting, syncAttendanceRecord: true, employee: $employee);
        $this->assertEquals(0, $penalty);
        $this->assertSame(180, $open->fresh()->early_leave_minutes);
        $run = app(PayrollGenerationService::class)->generateForPeriod($owner->id, '2026-12', selectedEmployeeIds: [$employee->id]);
        $item = $run->items()->sole();
        $this->assertEquals(0, $item->manual_deduction_total);
        $this->assertEquals(0, $item->denda_deduction);
        $this->assertEquals(125000, $item->allowance_breakdown['Tunjangan Makan']);
        $open->update(['check_out_at' => '2026-12-18 13:00:00']);
        $penalty = app(AttendanceStatusService::class)->calculateEarlyLeavePenaltyForAttendance($open, $setting, employee: $employee);
        $this->assertGreaterThan(0, $penalty);
    }

    public function test_disabled_quota_is_hidden_and_future_dated_attendance_is_not_used_as_surplus(): void
    {
        [$owner, $employee, $user, $open, $setting] = $this->fixture(60);
        EmployeeAttendance::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => '2026-12-19', 'status' => 'present', 'check_in_at' => '2026-12-19 08:00:00', 'check_out_at' => '2026-12-19 23:00:00']);
        $this->assertFalse(app(QuotaEarlyLeaveService::class)->summary($employee)['can_request_early_leave']);
        $setting->update(['work_hour_quota_enabled' => false]);
        $this->actingAs($user)->getJson('/portal/api/summary?view=home')->assertJsonPath('data.work_hour_quota', null);
    }

    public function test_two_stage_approval_uses_assigned_supervisors_and_only_final_approval_exempts_minutes(): void
    {
        [$owner, $employee, $user] = $this->fixture();
        $manager = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $director = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $managerUser = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $manager->id]);
        $directorUser = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $director->id]);
        $employee->update(['manager_id' => $manager->id]);
        \App\Models\ApprovalSetting::query()->create(['user_id' => $owner->id, 'request_type' => 'attendance', 'two_line_enabled' => true, 'second_approver_employee_id' => $director->id]);
        $row = app(QuotaEarlyLeaveService::class)->submit($employee, Carbon::parse('2026-12-18 14:00:00', 'UTC'), 'Test');
        $this->assertSame($manager->id, $row->first_approver_employee_id);
        $this->actingAs($user)->postJson(route('portal.api.approvals.approve', ['type' => 'attendance', 'id' => $row->id]))->assertUnprocessable();
        $this->actingAs($managerUser)->postJson(route('portal.api.approvals.approve', ['type' => 'attendance', 'id' => $row->id]))->assertOk();
        $this->assertSame('pending', $row->fresh()->status);
        $this->assertSame(0, app(QuotaEarlyLeaveService::class)->exemptMinutes($owner->id, $employee->id, '2026-12-18'));
        $this->actingAs($directorUser)->postJson(route('portal.api.approvals.approve', ['type' => 'attendance', 'id' => $row->id]))->assertOk();
        $this->assertSame('approved', $row->fresh()->status);
        $this->assertSame(180, app(QuotaEarlyLeaveService::class)->exemptMinutes($owner->id, $employee->id, '2026-12-18'));
    }

    public function test_expired_requested_departure_is_not_approved(): void
    {
        [$owner, $employee] = $this->fixture();
        $row = app(QuotaEarlyLeaveService::class)->submit($employee, Carbon::parse('2026-12-18 14:00:00', 'UTC'), 'Test');
        $this->travelTo(Carbon::parse('2026-12-18 14:01:00', 'UTC'));
        $this->actingAs($owner)->post(route('hris.attendance-approvals.approve', $row))->assertSessionHasErrors('approval');
        $this->assertSame('pending', $row->fresh()->status);
    }
}
