<?php

namespace Tests\Feature\Hris;

use App\Jobs\SendCustomEmployeePush;
use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CustomNotificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_send_to_selected_registered_employee_only(): void
    {
        Queue::fake();
        $owner = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create(['user_id' => $owner->id]);
        $recipient = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $employee->id]);
        $this->actingAs($owner)->post('/hris/notifications/send-custom', [
            'title' => 'Pengumuman', 'message' => 'Rapat besok pagi', 'recipient_ids' => [$recipient->id],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertDatabaseHas('employee_in_app_notifications', ['employee_id' => $employee->id, 'title' => 'Pengumuman', 'message' => 'Rapat besok pagi', 'type' => 'custom']);
        Queue::assertPushed(SendCustomEmployeePush::class, fn ($job) => $job->recipientId === $recipient->id && $job->ownerId === $owner->id);
    }

    public function test_foreign_recipient_rejected_without_notifications(): void
    {
        Queue::fake();
        $owner = User::factory()->create(['role' => 'admin']);
        $foreign = User::factory()->create();
        $this->actingAs($owner)->post('/hris/notifications/send-custom', ['title' => 'Test', 'message' => 'Test', 'recipient_ids' => [$foreign->id]])
            ->assertSessionHasErrors('recipient_ids');
        $this->assertDatabaseCount('employee_in_app_notifications', 0);
        Queue::assertNothingPushed();
    }

    public function test_registered_accounts_linked_by_email_or_phone_can_receive_notifications(): void
    {
        Queue::fake();
        $owner = User::factory()->create(['role' => 'admin']);
        foreach (['email', 'phone'] as $match) {
            $employee = Employee::factory()->create(['user_id' => $owner->id]);
            $recipient = User::factory()->create([
                'role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => null,
                'email' => $match === 'email' ? $employee->email : 'phone-only@local.portal',
                'phone' => $employee->phone,
            ]);
            $this->actingAs($owner)->post('/hris/notifications/send-custom', [
                'title' => 'Info', 'message' => 'Pesan', 'recipient_ids' => [$recipient->id],
            ])->assertSessionHasNoErrors();
            $this->assertDatabaseHas('employee_in_app_notifications', ['employee_id' => $employee->id, 'title' => 'Info']);
        }
        Queue::assertPushed(SendCustomEmployeePush::class, 2);
    }
}
