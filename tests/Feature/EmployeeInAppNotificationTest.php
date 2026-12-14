<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\User;
use App\Services\EmployeeInAppNotificationService;
use App\Services\PayrollAdjustmentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EmployeeInAppNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_release_and_schedule_notifications_are_personal_and_deduplicated(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $user = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $employee->id, 'email' => $employee->email, 'email_verified_at' => now()]);
        $run = PayrollRun::factory()->create(['user_id' => $owner->id, 'type' => 'regular', 'batch_purpose' => 'regular', 'is_locked' => true]);
        $run->items()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'base_salary' => 1000000, 'net_salary' => 1000000]);
        $service = app(PayrollAdjustmentService::class);
        $service->release($run, $owner->id);
        $service->release($run->fresh(), $owner->id);
        $rows = [['employee_id' => $employee->id, 'work_date' => today()->toDateString(), 'shift_code' => 'DAY', 'is_day_off' => false]];
        app(EmployeeInAppNotificationService::class)->schedulesCreated($owner->id, $rows);
        app(EmployeeInAppNotificationService::class)->schedulesCreated($owner->id, $rows);
        $response = $this->actingAs($user)->getJson('/portal/api/summary?view=home')->assertOk()->assertJsonPath('data.notification_unread_count', 2)->assertJsonCount(2, 'data.notifications');
        $id = $response->json('data.notifications.0.id');
        $this->postJson('/portal/api/notifications/'.$id.'/read')->assertOk();
        $this->postJson('/portal/api/notifications/'.$id.'/read')->assertOk();
        $this->getJson('/portal/api/summary?view=home')->assertJsonPath('data.notification_unread_count', 1);
        $other = Employee::factory()->create(['user_id' => $owner->id]);
        $user->update(['employee_id' => $other->id]);
        $this->actingAs($user->fresh())->postJson('/portal/api/notifications/'.$id.'/read')->assertNotFound();
    }

    public function test_roster_notifies_only_selected_employees_once_for_identical_data(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $other = Employee::factory()->create(['user_id' => $owner->id]);
        \App\Models\WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'NOTICE', 'name' => 'Pagi', 'start_time' => '08:00', 'end_time' => '17:00', 'is_day_off' => false]);
        $payload = ['apply_scope' => 'selected', 'target_employee_ids' => [$employee->id], 'start_date' => '2026-12-15', 'end_date' => '2026-12-16', 'pattern' => ['NOTICE']];
        $this->actingAs($owner)->post(route('hris.schedules.roster'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->post(route('hris.schedules.roster'), $payload)->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame(1, \App\Models\EmployeeInAppNotification::query()->where('employee_id', $employee->id)->count());
        $this->assertSame(0, \App\Models\EmployeeInAppNotification::query()->where('employee_id', $other->id)->count());
    }

    public function test_failed_release_does_not_create_a_notification(): void
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $run = PayrollRun::factory()->create(['user_id' => $owner->id, 'is_locked' => false]);
        $run->items()->create(['user_id' => $owner->id, 'employee_id' => $employee->id]);
        try {
            app(PayrollAdjustmentService::class)->release($run, $owner->id);
            $this->fail('Unlocked payroll must not be released.');
        } catch (\Illuminate\Validation\ValidationException $exception) {
            $this->assertArrayHasKey('payroll', $exception->errors());
        }
        $this->assertSame(0, \App\Models\EmployeeInAppNotification::query()->count());
    }
}
