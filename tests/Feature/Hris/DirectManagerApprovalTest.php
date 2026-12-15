<?php

namespace Tests\Feature\Hris;

use App\Models\ApprovalSetting;
use App\Models\AttendanceCorrectionRequest;
use App\Models\Division;
use App\Models\Employee;
use App\Models\Position;
use App\Models\User;
use App\Services\ApprovalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectManagerApprovalTest extends TestCase
{
    use RefreshDatabase;

    public function test_direct_level_one_manager_receives_level_four_staff_request_and_can_approve_with_a_linked_phone_account(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $division = Division::factory()->create(['user_id' => $owner->id]);
        $otherDivision = Division::factory()->create(['user_id' => $owner->id]);
        $staffPosition = Position::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id, 'level' => '4']);
        $headPosition = Position::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id, 'level' => '1']);
        $managerPosition = Position::factory()->create(['user_id' => $owner->id, 'division_id' => $otherDivision->id, 'level' => '1']);
        $decoy = Employee::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id, 'position_id' => $headPosition->id]);
        $manager = Employee::factory()->create(['user_id' => $owner->id, 'division_id' => $otherDivision->id, 'position_id' => $managerPosition->id, 'email' => null, 'phone' => '081234567890', 'is_active' => true]);
        $staff = Employee::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id, 'position_id' => $staffPosition->id, 'manager_id' => $manager->id]);
        $record = AttendanceCorrectionRequest::query()->create(['user_id' => $owner->id, 'employee_id' => $staff->id, 'attendance_date' => today()->toDateString(), 'check_in_at' => now(), 'reason' => 'Lupa masuk', 'status' => 'pending']);
        $this->assertSame($manager->id, $record->first_approver_employee_id);
        $actor = User::factory()->create(['parent_user_id' => $owner->id, 'employee_id' => $manager->id, 'role' => 'user', 'email' => 'manager@local.portal', 'phone' => '6281234567890', 'email_verified_at' => now()]);
        $this->actingAs($actor)->getJson(route('portal.api.approvals.index'))->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $record->id);
        $this->assertSame(ApprovalWorkflowService::FINAL, app(ApprovalWorkflowService::class)->approve($record, $actor));
        \Illuminate\Support\Facades\Http::fake();
        $this->postJson(route('portal.api.approvals.approve', ['type' => 'attendance', 'id' => $record->id]))->assertOk();
        $this->assertSame('approved', $record->fresh()->status);

        ApprovalSetting::query()->create(['user_id' => $owner->id, 'request_type' => 'attendance', 'first_approver_employee_id' => $decoy->id, 'two_line_enabled' => false]);
        $overridden = AttendanceCorrectionRequest::query()->create(['user_id' => $owner->id, 'employee_id' => $staff->id, 'attendance_date' => today()->subDay()->toDateString(), 'status' => 'pending', 'reason' => 'Lupa masuk']);
        $this->assertSame($decoy->id, $overridden->first_approver_employee_id);
    }

    public function test_default_uses_only_employee_manager_for_every_request_type_and_snapshot_path(): void
    {
        $owner = User::factory()->create();
        $division = Division::factory()->create(['user_id' => $owner->id]);
        $directorPosition = Position::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id, 'level' => '0']);
        $headPosition = Position::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id, 'level' => '1', 'parent_position_id' => $directorPosition->id]);
        $manager = Employee::factory()->create(['user_id' => $owner->id, 'position_id' => $directorPosition->id, 'is_active' => true]);
        $staff = Employee::factory()->create(['user_id' => $owner->id, 'division_id' => $division->id, 'position_id' => $headPosition->id, 'manager_id' => $manager->id, 'is_active' => true]);
        $foreign = Employee::factory()->create(['is_active' => true]);
        $inactive = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => false]);
        $workflow = app(ApprovalWorkflowService::class);

        foreach ([$manager->id => $manager->id, '' => null, $staff->id => null, $foreign->id => null, $inactive->id => null] as $managerId => $expectedId) {
            $staff->update(['manager_id' => $managerId ?: null]);
            $employees = Employee::query()->with('position')->get()->keyBy('id');
            foreach ([AttendanceCorrectionRequest::class, \App\Models\LeaveRequest::class, \App\Models\OvertimeRequest::class, \App\Models\ShiftChangeRequest::class] as $model) {
                foreach ([null, $employees] as $prefetched) {
                    $request = new $model(['user_id' => $owner->id, 'employee_id' => $staff->id]);
                    $workflow->snapshot($request, $prefetched);
                    $this->assertSame($expectedId, $request->first_approver_employee_id);
                }
            }
        }
    }

    public function test_unlinked_placeholder_account_cannot_read_another_employees_approval_queue(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $manager = Employee::factory()->create(['user_id' => $owner->id]);
        $staff = Employee::factory()->create(['user_id' => $owner->id, 'manager_id' => $manager->id]);
        AttendanceCorrectionRequest::query()->create(['user_id' => $owner->id, 'employee_id' => $staff->id, 'attendance_date' => today()->toDateString(), 'status' => 'pending', 'reason' => 'Lupa masuk']);
        $unlinked = User::factory()->create(['parent_user_id' => $owner->id, 'employee_id' => null, 'role' => 'user', 'email' => 'unlinked@local.portal', 'phone' => null, 'email_verified_at' => now()]);
        $this->actingAs($unlinked)->getJson(route('portal.api.approvals.index'))->assertNotFound();
    }
}
