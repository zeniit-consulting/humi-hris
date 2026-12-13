<?php

namespace Tests\Feature;

use App\Models\AttendanceCorrectionRequest;
use App\Models\Employee;
use App\Models\ShiftChangeRequest;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalDuplicateRequestsTest extends TestCase
{
    use RefreshDatabase;

    private function staff(): array
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $user = User::factory()->create(['parent_user_id' => $owner->id, 'role' => 'user', 'email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'email' => $user->email]);
        $user->update(['employee_id' => $employee->id]);

        return [$owner, $user, $employee];
    }

    public function test_forgot_attendance_blocks_second_pending_request_but_allows_other_dates_and_rejected_resubmissions(): void
    {
        [$owner, $user, $employee] = $this->staff();
        $date = today()->subDay()->toDateString();
        $payload = ['attendance_date' => $date, 'check_in_at' => $date.'T09:00:00', 'reason' => 'Lupa absen masuk'];
        $this->actingAs($user)->postJson(route('portal.api.attendance-requests.store'), $payload)->assertCreated();
        $this->postJson(route('portal.api.attendance-requests.store'), array_replace($payload, ['reason' => 'Kirim ulang']))
            ->assertUnprocessable()->assertJsonValidationErrors('attendance_date');
        $this->postJson(route('portal.api.attendance-requests.store'), [
            'attendance_date' => $date, 'check_out_at' => $date.'T17:00:00', 'reason' => 'Lupa pulang',
        ])->assertUnprocessable()->assertJsonPath('errors.attendance_date.0', 'Masih ada pengajuan lupa absen untuk tanggal tersebut yang menunggu persetujuan.');
        $this->assertSame(1, AttendanceCorrectionRequest::query()->where('employee_id', $employee->id)->count());
        AttendanceCorrectionRequest::query()->where('employee_id', $employee->id)->update(['status' => 'rejected']);
        $this->postJson(route('portal.api.attendance-requests.store'), $payload)->assertCreated();
        $otherDate = today()->subDays(2)->toDateString();
        $this->postJson(route('portal.api.attendance-requests.store'), array_replace($payload, ['attendance_date' => $otherDate, 'check_in_at' => $otherDate.'T09:00:00']))->assertCreated();
    }

    public function test_shift_change_blocks_pending_request_even_with_another_target_shift_and_allows_resubmission_after_rejection(): void
    {
        [$owner, $user, $employee] = $this->staff();
        $shift = WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'DUP-A', 'name' => 'Pagi', 'start_time' => '08:00', 'end_time' => '17:00']);
        $otherShift = WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'DUP-B', 'name' => 'Siang', 'start_time' => '10:00', 'end_time' => '19:00']);
        $payload = ['requested_date' => today()->addDay()->toDateString(), 'requested_shift_id' => $shift->id, 'reason' => 'Ubah shift'];
        $this->actingAs($user)->postJson(route('portal.api.shift-change-requests.store'), $payload)->assertCreated();
        $this->postJson(route('portal.api.shift-change-requests.store'), array_replace($payload, ['requested_shift_id' => $otherShift->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('requested_date');
        $this->assertSame(1, ShiftChangeRequest::query()->where('employee_id', $employee->id)->count());
        ShiftChangeRequest::query()->where('employee_id', $employee->id)->update(['status' => 'rejected']);
        $this->postJson(route('portal.api.shift-change-requests.store'), $payload)->assertCreated();
    }

    public function test_same_date_for_different_employees_is_not_treated_as_a_duplicate(): void
    {
        [$owner, $user, $employee] = $this->staff();
        $other = Employee::factory()->create(['user_id' => $owner->id]);
        $date = today()->subDay()->toDateString();
        AttendanceCorrectionRequest::query()->create([
            'user_id' => $owner->id, 'employee_id' => $other->id, 'attendance_date' => $date,
            'check_in_at' => $date.' 09:00:00', 'reason' => 'Lupa masuk', 'status' => 'pending',
        ]);
        $this->actingAs($user)->postJson(route('portal.api.attendance-requests.store'), [
            'attendance_date' => $date, 'check_in_at' => $date.'T09:00:00', 'reason' => 'Lupa masuk',
        ])->assertCreated();
    }
}
