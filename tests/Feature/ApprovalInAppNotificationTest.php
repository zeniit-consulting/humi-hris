<?php

namespace Tests\Feature;

use App\Models\AttendanceCorrectionRequest;
use App\Models\Employee;
use App\Models\EmployeeInAppNotification;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\ShiftChangeRequest;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApprovalInAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    private function requests(): array
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $base = ['user_id' => $owner->id, 'employee_id' => $employee->id, 'status' => 'pending'];
        $date = today()->toDateString();
        $shift = WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'NOTIFY', 'name' => 'Pagi', 'start_time' => '08:00', 'end_time' => '17:00']);

        return [
            LeaveRequest::query()->create($base + ['leave_type' => 'sick', 'start_date' => $date, 'end_date' => $date, 'total_days' => 1]),
            OvertimeRequest::query()->create($base + ['work_date' => $date, 'start_time' => '17:00', 'end_time' => '18:00', 'total_hours' => 1, 'is_event' => false]),
            AttendanceCorrectionRequest::query()->create($base + ['attendance_date' => $date, 'check_in_at' => $date.' 08:00:00', 'reason' => 'Lupa masuk']),
            ShiftChangeRequest::query()->create($base + ['requested_date' => $date, 'requested_shift_id' => $shift->id]),
        ];
    }

    public function test_final_approvals_notify_all_four_request_types_once_but_first_stage_does_not(): void
    {
        foreach ($this->requests() as $request) {
            $request->updateQuietly(['approval_levels' => 2, 'approval_stage' => 0]);
            $before = EmployeeInAppNotification::query()->count();
            $request->update(['approval_stage' => 1]);
            $this->assertSame($before, EmployeeInAppNotification::query()->count());
            $request->update(['status' => 'approved', 'approval_stage' => 2, 'approved_at' => now()]);
            $this->assertSame($before + 1, EmployeeInAppNotification::query()->count());
            $request->update(['reason' => 'Metadata diperbarui']);
            app(\App\Services\EmployeeInAppNotificationService::class)->requestDecided($request);
            $this->assertSame($before + 1, EmployeeInAppNotification::query()->count());
        }
    }

    public function test_rejection_includes_the_reason_and_correct_destination_for_each_request(): void
    {
        $paths = ['/portal/leaves', '/portal/overtimes', '/portal/attendance-request', '/portal/shift-change'];
        foreach ($this->requests() as $index => $request) {
            $request->update(['status' => 'rejected', $request instanceof OvertimeRequest ? 'notes' : 'rejection_reason' => 'Data tidak sesuai']);
            $notification = EmployeeInAppNotification::query()->latest('id')->firstOrFail();
            $this->assertSame((int) $request->employee_id, (int) $notification->employee_id);
            $this->assertSame($paths[$index], $notification->url);
            $this->assertStringContainsString('ditolak', $notification->title);
            $this->assertStringContainsString('Data tidak sesuai', $notification->message);
        }
    }

    public function test_rolled_back_decision_does_not_leave_a_notification(): void
    {
        $request = $this->requests()[0];
        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($request): void {
                $request->update(['status' => 'approved']);
                throw new \RuntimeException('rollback');
            });
        } catch (\RuntimeException $exception) {
            $this->assertSame('rollback', $exception->getMessage());
        }
        $this->assertSame('pending', $request->fresh()->status);
        $this->assertSame(0, EmployeeInAppNotification::query()->count());
    }

    public function test_real_rejection_routes_notify_the_requesting_employee(): void
    {
        \Illuminate\Support\Facades\Http::fake();
        $requests = $this->requests();
        $owner = User::query()->findOrFail($requests[0]->user_id);
        $this->actingAs($owner);
        $routes = ['hris.leave-approvals.reject', 'hris.overtime-approvals.reject', 'hris.attendance-approvals.reject', 'hris.shift-change-requests.reject'];
        foreach ($requests as $index => $request) {
            $this->post(route($routes[$index], $request), ['rejection_reason' => 'Perbaiki data', 'notes' => 'Perbaiki data'])
                ->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame('rejected', $request->fresh()->status);
        }
        $this->assertSame(4, EmployeeInAppNotification::query()->count());
    }

    public function test_resubmitted_requests_receive_a_new_decision_notice_without_losing_history(): void
    {
        foreach ($this->requests() as $request) {
            $before = EmployeeInAppNotification::query()->count();
            $request->update(['status' => 'rejected', $request instanceof OvertimeRequest ? 'notes' : 'rejection_reason' => 'Perbaiki data']);
            $request->update(['status' => 'pending']);
            $request->update(['status' => 'rejected']);
            $this->assertSame($before + 2, EmployeeInAppNotification::query()->count());
            app(\App\Services\EmployeeInAppNotificationService::class)->requestDecided($request);
            $this->assertSame($before + 2, EmployeeInAppNotification::query()->count());
        }
    }
}
