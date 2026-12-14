<?php

namespace Tests\Feature\Hris;

use App\Models\ApprovalSetting;
use App\Models\AttendanceCorrectionRequest;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\ShiftChangeRequest;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ResyncPendingApproversTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_unprocessed_first_stage_requests_are_resynced_for_all_four_types(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $manager = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $second = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $old = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $staff = Employee::factory()->create(['user_id' => $owner->id, 'manager_id' => $manager->id]);
        $shift = WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'SYNC', 'name' => 'Shift', 'start_time' => '08:00', 'end_time' => '17:00']);
        $cases = [
            'attendance' => [AttendanceCorrectionRequest::class, ['attendance_date' => today()->toDateString(), 'reason' => 'Lupa masuk']],
            'leave' => [LeaveRequest::class, ['leave_type' => 'sick', 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(), 'total_days' => 1]],
            'overtime' => [OvertimeRequest::class, ['work_date' => today()->toDateString(), 'start_time' => '17:00', 'end_time' => '18:00', 'total_hours' => 1]],
            'shift_change' => [ShiftChangeRequest::class, ['requested_date' => today()->toDateString(), 'requested_shift_id' => $shift->id]],
        ];
        $this->actingAs($owner);
        foreach ($cases as $type => [$model, $fields]) {
            ApprovalSetting::query()->updateOrCreate(['user_id' => $owner->id, 'request_type' => $type], ['two_line_enabled' => true, 'first_approver_employee_id' => null, 'second_approver_employee_id' => $second->id]);
            $pending = $model::query()->create($fields + ['user_id' => $owner->id, 'employee_id' => $staff->id, 'status' => 'pending']);
            $pending->updateQuietly(['first_approver_employee_id' => $old->id, 'approval_levels' => 1]);
            $protected = [];
            foreach ([['status' => 'approved'], ['status' => 'rejected'], ['approval_stage' => 1], ['first_approved_by' => $owner->id], ['first_approved_at' => now()], ['approved_by' => $owner->id], ['approved_at' => now()], ['rejection_stage' => 1]] as $processed) {
                $row = $model::query()->create($fields + ['user_id' => $owner->id, 'employee_id' => $staff->id, 'status' => 'pending']);
                $row->updateQuietly(array_merge(['first_approver_employee_id' => $old->id], $processed));
                $protected[] = [$row->id, $row->fresh()->getAttributes()];
            }
            $this->post(route('hris.approval-settings.sync', $type))->assertRedirect()->assertSessionHas('success');
            $fresh = $pending->fresh();
            $this->assertSame($manager->id, $fresh->first_approver_employee_id);
            $this->assertSame($second->id, $fresh->second_approver_employee_id);
            $this->assertSame(2, $fresh->approval_levels);
            $this->assertSame('pending', $fresh->status);
            foreach ($protected as [$id, $attributes]) {
                $this->assertEquals($attributes, $model::query()->findOrFail($id)->getAttributes());
            }
            $after = $fresh->getAttributes();
            $this->post(route('hris.approval-settings.sync', $type))->assertRedirect();
            $this->assertEquals($after, $pending->fresh()->getAttributes());
        }
    }
}
