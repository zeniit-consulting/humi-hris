<?php

namespace Tests\Feature;

use App\Jobs\SendApprovalStatusEmail;
use App\Models\ApprovalSetting;
use App\Models\AttendanceCorrectionRequest;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\Position;
use App\Models\ReimbursementRequest;
use App\Models\ShiftChangeRequest;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ApprovalEmailNotificationTest extends TestCase
{
    use RefreshDatabase;

    public static function requestTypes(): array
    {
        return [[LeaveRequest::class], [OvertimeRequest::class], [AttendanceCorrectionRequest::class], [ShiftChangeRequest::class], [ReimbursementRequest::class]];
    }

    private function submit(string $class, bool $enabled = true, ?string $email = 'employee@example.test')
    {
        $owner = User::factory()->create();
        CompanySetting::query()->create(['user_id' => $owner->id, 'name' => 'Example', 'approval_email_notifications_enabled' => $enabled]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'email' => $email]);
        $fields = match ($class) {
            LeaveRequest::class => ['leave_type' => 'annual', 'start_date' => today(), 'end_date' => today(), 'total_days' => 1],
            OvertimeRequest::class => ['work_date' => today(), 'start_time' => '18:00', 'end_time' => '19:00', 'total_hours' => 1],
            AttendanceCorrectionRequest::class => ['attendance_date' => today()],
            ShiftChangeRequest::class => ['requested_date' => today(), 'requested_shift_id' => WorkShift::query()->create(['user_id' => $owner->id, 'code' => 'EMAIL', 'name' => 'Email Test'])->id],
            ReimbursementRequest::class => ['title' => 'Transport', 'description' => 'Transport kantor', 'amount' => 10000],
        };

        return $class::query()->create(['user_id' => $owner->id, 'employee_id' => $employee->id, 'status' => 'pending', ...$fields]);
    }

    #[DataProvider('requestTypes')]
    public function test_employee_is_notified_on_submission_approval_and_rejection(string $class): void
    {
        Queue::fake();
        $request = $this->submit($class);
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->event === 'submitted' && $job->email === 'employee@example.test' && $job->afterCommit);
        $request->update(['status' => 'approved']);
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->event === 'approved');
        $request->update(['status' => 'approved']);
        Queue::assertPushed(SendApprovalStatusEmail::class, 2);
        $other = $this->submit($class);
        app(\App\Services\ApprovalWorkflowService::class)->reject($other, User::findOrFail($other->user_id), 'Data belum lengkap');
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->event === 'rejected' && $job->reason === 'Data belum lengkap');
        Queue::assertPushed(SendApprovalStatusEmail::class, 4);
    }

    public function test_disabled_setting_and_missing_email_do_not_queue_notifications(): void
    {
        Queue::fake();
        $this->submit(LeaveRequest::class, false)->update(['status' => 'approved']);
        $this->submit(LeaveRequest::class, true, null)->update(['status' => 'rejected']);
        Queue::assertNothingPushed();
    }

    public function test_first_level_approval_does_not_claim_final_approval(): void
    {
        Queue::fake();
        $request = $this->submit(LeaveRequest::class);
        $request->update(['approval_levels' => 2, 'approval_stage' => 1]);
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->event === 'advanced');
        Queue::assertNotPushed(SendApprovalStatusEmail::class, fn ($job) => $job->event === 'approved');
    }

    public function test_owner_can_enable_disable_and_preserve_setting_when_field_is_omitted(): void
    {
        $owner = User::factory()->create();
        foreach ([true, false, true] as $enabled) {
            $this->actingAs($owner)->patch(route('company.update'), ['name' => 'Example', 'approval_email_notifications_enabled' => $enabled])->assertSessionHasNoErrors();
            $this->assertSame($enabled, CompanySetting::query()->where('user_id', $owner->id)->firstOrFail()->approval_email_notifications_enabled);
        }
        $this->patch(route('company.update'), ['name' => 'Renamed'])->assertSessionHasNoErrors();
        $this->assertTrue(CompanySetting::query()->where('user_id', $owner->id)->firstOrFail()->approval_email_notifications_enabled);
    }

    public function test_email_renders_status_and_escapes_rejection_reason(): void
    {
        $mail = new \App\Mail\ApprovalStatusMail('Budi', 'Cuti / Izin', 17, 'rejected', 0, '<script>bad</script>');
        $html = $mail->render();
        $this->assertStringContainsString('Pengajuan Ditolak', $html);
        $this->assertStringContainsString('&lt;script&gt;bad&lt;/script&gt;', $html);
        $this->assertStringNotContainsString('<script>bad</script>', $html);
    }

    public function test_queued_job_rechecks_company_toggle_before_sending(): void
    {
        Mail::fake();
        Queue::fake();
        $request = $this->submit(LeaveRequest::class);
        $job = Queue::pushed(SendApprovalStatusEmail::class)->first();
        $job->handle();
        Mail::assertSent(\App\Mail\ApprovalStatusMail::class, fn ($mail) => $mail->hasTo('employee@example.test') && $mail->companyName === 'Example');
        Mail::fake();
        CompanySetting::query()->where('user_id', $request->user_id)->update(['approval_email_notifications_enabled' => false]);
        $job->handle();
        Mail::assertNothingSent();
    }

    public function test_local_portal_placeholder_email_is_never_notified(): void
    {
        Queue::fake();
        $this->submit(LeaveRequest::class, true, 'portal+emp001-62812@local.portal')->update(['status' => 'approved']);
        Queue::assertNothingPushed();
    }

    public function test_profile_settings_page_exposes_approval_email_toggle(): void
    {
        $this->withoutVite();
        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Uji Coba',
            'approval_email_notifications_enabled' => true,
        ]);

        $this->actingAs($owner)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/profile')
                ->where('company.approval_email_notifications_enabled', true)
            );
    }

    public function test_portal_submissions_and_hris_approvals_or_rejections_queue_emails(): void
    {
        Queue::fake();
        Storage::fake('public');

        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Portal Email',
            'approval_email_notifications_enabled' => true,
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'email' => 'karyawan@example.test',
        ]);
        $portalUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $employee->id,
            'email' => $employee->email,
            'email_verified_at' => now(),
        ]);

        $shift = WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'PAGI',
            'name' => 'Shift Pagi',
            'start_time' => '08:00',
            'end_time' => '17:00',
        ]);

        EmployeeLeaveBalance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'year' => (int) today()->format('Y'),
            'policy_type' => 'annual',
            'total_quota' => 12,
            'accrued_days' => 12,
            'used_days' => 0,
            'adjusted_days' => 0,
        ]);

        // 1. Portal submissions for all 5 types
        $this->actingAs($portalUser)->postJson(route('portal.api.leaves.store'), [
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => today()->toDateString(),
            'end_date' => today()->toDateString(),
            'status' => 'pending',
            'reason' => 'Urusan keluarga',
        ])->assertStatus(201);

        $this->actingAs($portalUser)->postJson(route('portal.api.overtimes.store'), [
            'employee_id' => $employee->id,
            'work_date' => today()->toDateString(),
            'start_time' => '18:00',
            'end_time' => '20:00',
            'status' => 'pending',
            'reason' => 'Deploy malam',
        ])->assertStatus(201);

        $this->actingAs($portalUser)->postJson(route('portal.api.attendance-requests.store'), [
            'attendance_date' => today()->toDateString(),
            'check_in_at' => today()->toDateString().' 08:00:00',
            'reason' => 'HP mati saat absen',
        ])->assertStatus(201);

        $this->actingAs($portalUser)->postJson(route('portal.api.shift-change-requests.store'), [
            'requested_date' => today()->addDay()->toDateString(),
            'requested_shift_id' => $shift->id,
            'reason' => 'Tukar jadwal',
        ])->assertStatus(201);

        $this->actingAs($portalUser)->post(route('portal.api.reimbursements.store'), [
            'category' => 'Travels',
            'title' => 'Taksi Klien',
            'description' => 'Perjalanan dinas',
            'amount' => 75000,
            'receipt' => UploadedFile::fake()->image('struk.jpg', 200, 200),
        ])->assertStatus(201);

        Queue::assertPushed(SendApprovalStatusEmail::class, 5);

        // 2. HRIS owner approves / rejects across controllers
        $leave = LeaveRequest::query()->firstOrFail();
        $overtime = OvertimeRequest::query()->firstOrFail();
        $attendanceReq = AttendanceCorrectionRequest::query()->firstOrFail();
        $shiftReq = ShiftChangeRequest::query()->firstOrFail();
        $reimbursement = ReimbursementRequest::query()->firstOrFail();

        $this->actingAs($owner)->post(route('hris.leave-approvals.approve', $leave))->assertRedirect();
        $this->actingAs($owner)->post(route('hris.overtime-approvals.reject', $overtime), ['notes' => 'Tidak ada surat lembur'])->assertRedirect();
        $this->actingAs($owner)->post(route('hris.attendance-approvals.approve', $attendanceReq))->assertRedirect();
        $this->actingAs($owner)->post(route('hris.shift-change-requests.reject', $shiftReq), ['rejection_reason' => 'Jadwal penuh'])->assertRedirect();
        $this->actingAs($owner)->post(route('hris.reimbursements.status', $reimbursement), ['status' => 'processing'])->assertRedirect();

        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->requestType === 'Cuti / Izin' && $job->event === 'approved');
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->requestType === 'Lembur' && $job->event === 'rejected' && $job->reason === 'Tidak ada surat lembur');
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->requestType === 'Koreksi Absensi' && $job->event === 'approved');
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->requestType === 'Perubahan Shift' && $job->event === 'rejected' && $job->reason === 'Jadwal penuh');
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->requestType === 'Reimbursement' && $job->event === 'approved');
        Queue::assertPushed(SendApprovalStatusEmail::class, 10);
    }

    public function test_two_level_portal_approval_notifies_stage_advance_then_final_approval(): void
    {
        Queue::fake();

        $owner = User::factory()->create(['email_verified_at' => now()]);
        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'PT Dua Tahap',
            'approval_email_notifications_enabled' => true,
        ]);

        $pos1 = Position::query()->create(['user_id' => $owner->id, 'code' => 'MGR', 'name' => 'Manager', 'level' => '1']);
        $pos0 = Position::query()->create(['user_id' => $owner->id, 'code' => 'DIR', 'name' => 'Director', 'level' => '0']);

        $requester = Employee::factory()->create(['user_id' => $owner->id, 'email' => 'pemohon@example.test']);
        $approver1 = Employee::factory()->create(['user_id' => $owner->id, 'email' => 'spv1@example.test', 'position_id' => $pos1->id]);
        $approver2 = Employee::factory()->create(['user_id' => $owner->id, 'email' => 'dir@example.test', 'position_id' => $pos0->id]);

        $approver1User = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $approver1->id, 'email' => $approver1->email, 'email_verified_at' => now()]);
        $approver2User = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'employee_id' => $approver2->id, 'email' => $approver2->email, 'email_verified_at' => now()]);

        ApprovalSetting::query()->create([
            'user_id' => $owner->id,
            'request_type' => 'overtime',
            'two_line_enabled' => true,
            'first_approver_employee_id' => $approver1->id,
            'second_approver_employee_id' => $approver2->id,
        ]);

        $overtime = OvertimeRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $requester->id,
            'work_date' => today(),
            'start_time' => '18:00',
            'end_time' => '20:00',
            'total_hours' => 2,
            'status' => 'pending',
        ]);

        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->event === 'submitted' && $job->email === 'pemohon@example.test');

        $this->actingAs($approver1User)->postJson(route('portal.api.approvals.approve', ['type' => 'overtime', 'id' => $overtime->id]))->assertOk();
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->event === 'advanced' && $job->stage === 1 && $job->email === 'pemohon@example.test');

        $this->actingAs($approver2User)->postJson(route('portal.api.approvals.approve', ['type' => 'overtime', 'id' => $overtime->id]))->assertOk();
        Queue::assertPushed(SendApprovalStatusEmail::class, fn ($job) => $job->event === 'approved' && $job->email === 'pemohon@example.test');
    }
}
