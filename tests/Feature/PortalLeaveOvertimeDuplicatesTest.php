<?php

namespace Tests\Feature;

use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PortalLeaveOvertimeDuplicatesTest extends TestCase
{
    use RefreshDatabase;

    private function employee(): Employee
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $user = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'email' => $user->email]);
        $user->update(['employee_id' => $employee->id]);
        $this->actingAs($user);

        return $employee;
    }

    public function test_leave_rejects_overlapping_dates_on_create_and_edit_and_allows_rejected_resubmission(): void
    {
        $employee = $this->employee();
        $start = today()->addDays(10);
        $payload = ['employee_id' => $employee->id, 'leave_type' => 'sick', 'start_date' => $start->toDateString(), 'end_date' => $start->copy()->addDays(2)->toDateString(), 'status' => 'pending'];
        $this->postJson('/portal/api/leaves', $payload)->assertCreated();
        $this->postJson('/portal/api/leaves', array_replace($payload, ['leave_type' => 'unpaid', 'start_date' => $start->copy()->addDay()->toDateString()]))
            ->assertUnprocessable()->assertJsonValidationErrors('start_date');
        $first = LeaveRequest::query()->where('employee_id', $employee->id)->firstOrFail();
        $first->update(['status' => 'approved']);
        $this->postJson('/portal/api/leaves', $payload)->assertUnprocessable();
        $later = array_replace($payload, ['start_date' => $start->copy()->addDays(3)->toDateString(), 'end_date' => $start->copy()->addDays(4)->toDateString()]);
        $created = $this->postJson('/portal/api/leaves', $later)->assertCreated();
        $id = $created->json('data.id');
        $this->putJson('/portal/api/leaves/'.$id, $later)->assertOk();
        $this->putJson('/portal/api/leaves/'.$id, $payload)->assertUnprocessable();
        $first->update(['status' => 'rejected']);
        $this->postJson('/portal/api/leaves', $payload)->assertCreated();
    }

    public function test_overtime_blocks_identical_pending_or_approved_entries_but_allows_different_hours(): void
    {
        $employee = $this->employee();
        $payload = ['employee_id' => $employee->id, 'work_date' => today()->toDateString(), 'is_event' => false, 'start_time' => '17:00', 'end_time' => '18:00', 'status' => 'pending'];
        $first = $this->postJson('/portal/api/overtimes', $payload)->assertCreated();
        $this->postJson('/portal/api/overtimes', array_replace($payload, ['reason' => 'Kirim ulang', 'break_minutes' => 5]))
            ->assertUnprocessable()->assertJsonValidationErrors('work_date');
        $record = OvertimeRequest::query()->findOrFail($first->json('data.id'));
        $record->update(['status' => 'approved', 'start_time' => '17:00:00', 'end_time' => '18:00:00']);
        $this->postJson('/portal/api/overtimes', $payload)->assertUnprocessable();
        $later = array_replace($payload, ['start_time' => '19:00', 'end_time' => '20:00']);
        $second = $this->postJson('/portal/api/overtimes', $later)->assertCreated();
        $this->putJson('/portal/api/overtimes/'.$second->json('data.id'), $later)->assertOk();
        $this->putJson('/portal/api/overtimes/'.$second->json('data.id'), $payload)->assertUnprocessable();
        $record->update(['status' => 'rejected']);
        $this->postJson('/portal/api/overtimes', $payload)->assertCreated();
    }

    public function test_event_duplicates_are_rejected_without_blocking_another_event_or_regular_overtime(): void
    {
        $employee = $this->employee();
        $payload = ['employee_id' => $employee->id, 'work_date' => today()->toDateString(), 'is_event' => true, 'event_name' => 'Event A', 'start_time' => '17:00', 'end_time' => '18:00', 'status' => 'pending'];
        $this->postJson('/portal/api/overtimes', $payload)->assertCreated();
        $this->postJson('/portal/api/overtimes', $payload)->assertUnprocessable();
        $this->postJson('/portal/api/overtimes', array_replace($payload, ['event_name' => 'Event B']))->assertCreated();
        $this->postJson('/portal/api/overtimes', array_replace($payload, ['is_event' => false, 'start_time' => '17:00', 'end_time' => '18:00']))->assertCreated();
    }

    public function test_duplicate_leave_does_not_upload_an_extra_attachment(): void
    {
        \Illuminate\Support\Facades\Storage::fake('public');
        $employee = $this->employee();
        $payload = ['employee_id' => $employee->id, 'leave_type' => 'sick', 'start_date' => today()->toDateString(), 'end_date' => today()->toDateString(), 'status' => 'pending'];
        $this->withHeader('Accept', 'application/json')->post('/portal/api/leaves', array_merge($payload, [
            'attachment' => \Illuminate\Http\UploadedFile::fake()->create('proof.pdf', 1, 'application/pdf'),
        ]))->assertCreated();
        $this->post('/portal/api/leaves', array_merge($payload, [
            'attachment' => \Illuminate\Http\UploadedFile::fake()->create('proof-again.pdf', 1, 'application/pdf'),
        ]))->assertUnprocessable();
        $this->assertCount(1, \Illuminate\Support\Facades\Storage::disk('public')->allFiles('leave-attachments'));
    }

    public function test_identical_dates_and_hours_for_another_employee_are_allowed(): void
    {
        $employee = $this->employee();
        $other = Employee::factory()->create(['user_id' => $employee->user_id]);
        $date = today()->toDateString();
        LeaveRequest::query()->create(['user_id' => $employee->user_id, 'employee_id' => $other->id, 'leave_type' => 'sick', 'start_date' => $date, 'end_date' => $date, 'total_days' => 1, 'status' => 'pending']);
        OvertimeRequest::query()->create(['user_id' => $employee->user_id, 'employee_id' => $other->id, 'work_date' => $date, 'start_time' => '17:00', 'end_time' => '18:00', 'total_hours' => 1, 'status' => 'pending', 'is_event' => false]);
        $this->postJson('/portal/api/leaves', ['employee_id' => $employee->id, 'leave_type' => 'sick', 'start_date' => $date, 'end_date' => $date, 'status' => 'pending'])->assertCreated();
        $this->postJson('/portal/api/overtimes', ['employee_id' => $employee->id, 'work_date' => $date, 'start_time' => '17:00', 'end_time' => '18:00', 'status' => 'pending', 'is_event' => false])->assertCreated();
    }
}
