<?php

namespace Tests\Feature\Hris;

use App\Models\EmployeeAttendance;
use App\Models\EmployeeDeduction;
use App\Models\EmployeeSchedule;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\User;
use Database\Seeders\November2026PayrollTestingSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class November2026PayrollTestingSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_november_2026_payroll_testing_seeder_populates_realistic_attendance_and_payroll_columns(): void
    {
        $owner = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
            'email_verified_at' => now(),
        ]);

        $this->seed(November2026PayrollTestingSeeder::class);

        $run = PayrollRun::query()
            ->withoutGlobalScopes()
            ->where('user_id', $owner->id)
            ->where('period', '2026-11')
            ->first();

        $this->assertNotNull($run);
        $this->assertSame('2026-11', $run->period);
        $this->assertLessThanOrEqual('2026-11-01', $run->period_start->toDateString());
        $this->assertGreaterThanOrEqual('2026-11-27', $run->period_end->toDateString());

        // 5-day workweek + 2 weekend OFF days seeded for November 2026
        $saturdaySchedule = EmployeeSchedule::query()
            ->withoutGlobalScopes()
            ->where('user_id', $owner->id)
            ->whereDate('work_date', '2026-11-07')
            ->first();
        $this->assertNotNull($saturdaySchedule);
        $this->assertTrue((bool) $saturdaySchedule->is_day_off);

        $mondaySchedule = EmployeeSchedule::query()
            ->withoutGlobalScopes()
            ->where('user_id', $owner->id)
            ->whereDate('work_date', '2026-11-09')
            ->first();
        $this->assertNotNull($mondaySchedule);
        $this->assertFalse((bool) $mondaySchedule->is_day_off);

        // Leave varieties: annual, other (special leave), unpaid, sick
        $leaveTypes = LeaveRequest::query()
            ->withoutGlobalScopes()
            ->where('user_id', $owner->id)
            ->where('status', 'approved')
            ->pluck('leave_type')
            ->unique()
            ->values()
            ->all();
        $this->assertContains('annual', $leaveTypes);
        $this->assertContains('other', $leaveTypes);
        $this->assertContains('unpaid', $leaveTypes);
        $this->assertContains('sick', $leaveTypes);

        // Attendance variations: absent (Alfa), late, on_leave, present
        $attendanceStatuses = EmployeeAttendance::query()
            ->withoutGlobalScopes()
            ->where('user_id', $owner->id)
            ->pluck('status')
            ->unique()
            ->values()
            ->all();
        $this->assertContains('absent', $attendanceStatuses);
        $this->assertContains('late', $attendanceStatuses);
        $this->assertContains('on_leave', $attendanceStatuses);
        $this->assertContains('present', $attendanceStatuses);

        // Overtime & deductions
        $this->assertGreaterThan(0, OvertimeRequest::query()->withoutGlobalScopes()->where('user_id', $owner->id)->where('status', 'approved')->count());
        $this->assertGreaterThan(0, EmployeeDeduction::query()->withoutGlobalScopes()->where('user_id', $owner->id)->where('type', 'kasbon')->count());
        $this->assertGreaterThan(0, EmployeeDeduction::query()->withoutGlobalScopes()->where('user_id', $owner->id)->where('type', 'denda')->count());

        // Payroll columns all populated with realistic non-zero aggregates
        $items = PayrollItem::query()
            ->withoutGlobalScopes()
            ->where('payroll_run_id', $run->id)
            ->get();

        $this->assertGreaterThanOrEqual(12, $items->count());
        $this->assertGreaterThan(0, (float) $items->sum('base_salary'));
        $this->assertGreaterThan(0, (float) $items->sum('allowances_total'));
        $this->assertGreaterThan(0, (float) $items->sum('overtime_pay'));
        $this->assertGreaterThan(0, (float) $items->sum('pph21_deduction'));
        $this->assertGreaterThan(0, (float) $items->sum('bpjs_total_employee'));
        $this->assertGreaterThan(0, (float) $items->sum('bpjs_total_company'));
        $this->assertGreaterThan(0, (float) $items->sum('kasbon_deduction'));
        $this->assertGreaterThan(0, (float) $items->sum('denda_deduction'));
        $this->assertGreaterThan(0, (float) $items->sum('unpaid_leave_deduction'));
        $this->assertGreaterThan(0, (float) $items->sum('net_salary'));

        // Valid attendance days & Alpha check & daily allowance multiplication populated on calculation_basis
        $this->assertTrue($items->contains(fn ($it) => ($it->calculation_basis['has_alpha'] ?? false) === true && ($it->calculation_basis['alpha_days'] ?? 0) > 0));
        $this->assertTrue($items->contains(fn ($it) => ($it->calculation_basis['valid_attendance_days'] ?? 0) > 0 && ! empty($it->calculation_basis['daily_allowance_details'])));
        $dailyItem = $items->first(fn ($it) => ! empty($it->calculation_basis['daily_allowance_details']['Uang Kehadiran Harian']));
        $this->assertNotNull($dailyItem);
        $detail = $dailyItem->calculation_basis['daily_allowance_details']['Uang Kehadiran Harian'];
        $this->assertSame($dailyItem->calculation_basis['valid_attendance_days'], $detail['valid_days']);
        $this->assertEquals($detail['daily_amount'] * $detail['valid_days'], $detail['total']);

        // Re-running should remain idempotent (single payroll run for 2026-11)
        $this->seed(November2026PayrollTestingSeeder::class);
        $this->assertSame(
            1,
            PayrollRun::query()->withoutGlobalScopes()->where('user_id', $owner->id)->where('period', '2026-11')->count()
        );
    }
}
