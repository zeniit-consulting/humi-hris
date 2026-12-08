<?php

namespace Tests\Feature\Hris;

use App\Models\CompanySetting;
use App\Models\AttendanceCorrectionRequest;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeaveBalance;
use App\Models\User;
use App\Services\MissingCheckoutLeaveSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MissingCheckoutLeaveSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_deducts_annual_leave_for_a_missing_checkout_when_enabled(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        CompanySetting::query()->create([
            'user_id' => $user->id,
            'auto_deduct_leave_for_missing_checkout' => true,
        ]);
        EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-02-10',
            'status' => 'present',
            'check_in_at' => '2026-02-10 08:00:00',
            'check_out_at' => null,
        ]);

        $this->actingAs($user)
            ->post(route('hris.attendances.sync-missing-checkouts'), ['date' => '2026-02-10'])
            ->assertSessionHas('success');

        $this->assertDatabaseHas('employee_attendances', [
            'employee_id' => $employee->id,
            'attendance_date' => '2026-02-10 00:00:00',
        ]);
        $this->assertNull(EmployeeAttendance::query()->firstOrFail()->check_out_at);
        $this->assertSame(1.0, (float) EmployeeLeaveBalance::query()->firstOrFail()->used_days);
    }

    public function test_sync_keeps_a_pending_missing_clock_out_request_for_approval(): void
    {
        $user = User::factory()->create();
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-02-10',
            'status' => 'present',
            'check_in_at' => '2026-02-10 08:00:00',
            'check_out_at' => null,
        ]);
        $request = AttendanceCorrectionRequest::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-02-10',
            'request_type' => 'missing_clock_out',
            'check_out_at' => '2026-02-10 17:00:00',
            'reason' => 'Lupa absen pulang.',
            'status' => 'pending',
        ]);

        app(MissingCheckoutLeaveSyncService::class)->sync($user->id, '2026-02-10');

        $this->assertSame('pending', $request->fresh()->status);
        $this->assertNotNull(EmployeeAttendance::query()->firstOrFail()->check_out_at);
    }

    public function test_sync_missing_checkouts_endpoint_does_not_auto_clock_out(): void
    {
        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $user->id]);
        EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-02-10',
            'status' => 'present',
            'check_in_at' => '2026-02-10 08:00:00',
            'check_out_at' => null,
            'notes' => 'Catatan awal',
        ]);

        $this->actingAs($user)
            ->post(route('hris.attendances.sync-missing-checkouts'), ['date' => '2026-02-10'])
            ->assertSessionHas('success');

        $attendance = EmployeeAttendance::query()->firstOrFail();
        $this->assertNull($attendance->check_out_at);
        $this->assertSame('Catatan awal', $attendance->notes);
    }
}
