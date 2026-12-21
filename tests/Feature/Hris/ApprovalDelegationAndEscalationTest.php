<?php

namespace Tests\Feature\Hris;

use App\Models\ApprovalDelegation;
use App\Models\ApprovalEscalationLog;
use App\Models\ApprovalSetting;
use App\Models\Employee;
use App\Models\LeavePolicy;
use App\Models\LeaveRequest;
use App\Models\Position;
use App\Models\User;
use App\Services\ApprovalEscalationService;
use App\Services\ApprovalWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApprovalDelegationAndEscalationTest extends TestCase
{
    use RefreshDatabase;

    public function test_delegate_can_view_and_approve_assigned_request_within_active_date_range(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'phone_verified_at' => now()]);
        $manager = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $requester = Employee::factory()->create(['user_id' => $owner->id, 'manager_id' => $manager->id, 'is_active' => true]);
        $delegate = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);

        $delegateUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $delegate->id,
            'phone_verified_at' => now(),
        ]);

        LeavePolicy::query()->create([
            'user_id' => $owner->id,
            'leave_type' => 'annual',
            'policy_type' => 'annual',
            'yearly_days' => 12,
            'waiting_period_months' => 0,
            'is_active' => true,
        ]);

        $leave = LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $requester->id,
            'leave_type' => 'annual',
            'start_date' => today()->addDays(5)->toDateString(),
            'end_date' => today()->addDays(5)->toDateString(),
            'total_days' => 1,
            'reason' => 'Keperluan keluarga',
            'status' => 'pending',
            'approval_levels' => 1,
            'approval_stage' => 0,
            'first_approver_employee_id' => $manager->id,
        ]);

        // Without active delegation, delegate has no approval line.
        $this->assertFalse(app(ApprovalWorkflowService::class)->hasApprovalLine($delegate));

        // Create active delegation via HRIS endpoint.
        $this->actingAs($owner)
            ->post('/hris/approval-settings/delegations', [
                'delegator_employee_id' => $manager->id,
                'delegate_employee_id' => $delegate->id,
                'request_types' => ['leave'],
                'start_date' => today()->subDay()->toDateString(),
                'end_date' => today()->addDays(3)->toDateString(),
                'reason' => 'Manajer sedang cuti',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertTrue(app(ApprovalWorkflowService::class)->hasApprovalLine($delegate->fresh()));

        // Delegate sees the delegated item in portal inbox.
        $this->actingAs($delegateUser)
            ->getJson('/portal/api/approvals')
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $leave->id)
            ->assertJsonPath('data.items.0.type', 'leave')
            ->assertJsonPath('data.items.0.is_delegated', true)
            ->assertJsonPath('data.items.0.delegated_from', $manager->full_name);

        // Delegate approves the leave request; delegated_from_employee_id is recorded.
        $this->actingAs($delegateUser)
            ->postJson("/portal/api/approvals/leave/{$leave->id}/approve")
            ->assertOk();

        $leave->refresh();
        $this->assertSame('approved', $leave->status);
        $this->assertSame($manager->id, $leave->delegated_from_employee_id);
        $this->assertSame($delegateUser->id, $leave->approved_by);
    }

    public function test_expired_or_wrong_type_delegation_does_not_grant_approval_access(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'phone_verified_at' => now()]);
        $manager = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $requester = Employee::factory()->create(['user_id' => $owner->id, 'manager_id' => $manager->id, 'is_active' => true]);
        $delegate = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $delegateUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $delegate->id,
            'phone_verified_at' => now(),
        ]);

        // Only overtime delegated, and expired yesterday.
        ApprovalDelegation::query()->create([
            'user_id' => $owner->id,
            'delegator_employee_id' => $manager->id,
            'delegate_employee_id' => $delegate->id,
            'request_types' => ['overtime'],
            'start_date' => today()->subDays(5)->toDateString(),
            'end_date' => today()->subDay()->toDateString(),
            'is_active' => true,
        ]);

        $leave = LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $requester->id,
            'leave_type' => 'annual',
            'start_date' => today()->addDays(2)->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
            'total_days' => 1,
            'reason' => 'Test',
            'status' => 'pending',
            'approval_levels' => 1,
            'approval_stage' => 0,
            'first_approver_employee_id' => $manager->id,
        ]);

        $this->expectException(\Illuminate\Validation\ValidationException::class);
        app(ApprovalWorkflowService::class)->approve($leave, $delegateUser);
    }

    public function test_auto_escalation_moves_overdue_pending_approval_and_logs_history(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'phone_verified_at' => now()]);
        $directorPos = Position::query()->create([
            'user_id' => $owner->id,
            'code' => 'PD',
            'name' => 'President Director',
            'level' => '0',
        ]);
        $director = Employee::factory()->create([
            'user_id' => $owner->id,
            'position_id' => $directorPos->id,
            'is_active' => true,
        ]);
        $manager = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $requester = Employee::factory()->create(['user_id' => $owner->id, 'manager_id' => $manager->id, 'is_active' => true]);

        ApprovalSetting::query()->create([
            'user_id' => $owner->id,
            'request_type' => 'leave',
            'two_line_enabled' => false,
            'sla_hours' => 24,
            'escalation_approver_employee_id' => null, // Fallback to director
        ]);

        $oldLeave = LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $requester->id,
            'leave_type' => 'annual',
            'start_date' => today()->addDays(3)->toDateString(),
            'end_date' => today()->addDays(3)->toDateString(),
            'total_days' => 1,
            'reason' => 'Pending lama',
            'status' => 'pending',
            'approval_levels' => 1,
            'approval_stage' => 0,
            'first_approver_employee_id' => $manager->id,
        ]);
        LeaveRequest::query()->whereKey($oldLeave->id)->update(['created_at' => now()->subHours(30)]);

        $freshLeave = LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $requester->id,
            'leave_type' => 'annual',
            'start_date' => today()->addDays(4)->toDateString(),
            'end_date' => today()->addDays(4)->toDateString(),
            'total_days' => 1,
            'reason' => 'Masih baru',
            'status' => 'pending',
            'approval_levels' => 1,
            'approval_stage' => 0,
            'first_approver_employee_id' => $manager->id,
        ]);

        $this->artisan('approvals:escalate', ['--owner' => $owner->id])
            ->assertSuccessful();

        $oldLeave->refresh();
        $freshLeave->refresh();

        $this->assertSame($director->id, $oldLeave->first_approver_employee_id);
        $this->assertNotNull($oldLeave->escalated_at);
        $this->assertSame($manager->id, $freshLeave->first_approver_employee_id);
        $this->assertNull($freshLeave->escalated_at);

        $this->assertDatabaseHas(ApprovalEscalationLog::class, [
            'user_id' => $owner->id,
            'request_type' => 'leave',
            'request_id' => $oldLeave->id,
            'stage' => 1,
            'from_employee_id' => $manager->id,
            'to_employee_id' => $director->id,
            'sla_hours' => 24,
        ]);

        // Re-running does not escalate twice.
        $repeat = app(ApprovalEscalationService::class)->escalateOverdue($owner->id);
        $this->assertSame(0, $repeat['escalated']);

        // Approval settings page renders settings, delegations, and escalation logs.
        $this->actingAs($owner)
            ->get('/hris/approval-settings')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/approval-settings/index')
                ->has('settings', 4)
                ->has('escalationLogs', 1)
            );
    }
}
