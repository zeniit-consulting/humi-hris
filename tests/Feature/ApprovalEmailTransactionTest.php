<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\LeaveRequest;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class ApprovalEmailTransactionTest extends TestCase
{
    use RefreshDatabase;

    public function test_email_is_queued_only_after_commit_and_discarded_on_rollback(): void
    {
        config(['queue.default' => 'database']);
        $owner = User::factory()->create();
        CompanySetting::query()->create(['user_id' => $owner->id, 'name' => 'Example', 'approval_email_notifications_enabled' => true]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'email' => 'employee@example.test']);
        DB::beginTransaction();
        LeaveRequest::factory()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'status' => 'pending']);
        $this->assertDatabaseCount('jobs', 0);
        DB::rollBack();
        $this->assertDatabaseCount('jobs', 0);
        DB::beginTransaction();
        LeaveRequest::factory()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'status' => 'pending']);
        $this->assertDatabaseCount('jobs', 0);
        DB::commit();
        $this->assertDatabaseCount('jobs', 1);
        $this->assertDatabaseHas('jobs', ['queue' => 'emails']);
    }
}
