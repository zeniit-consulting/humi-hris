<?php

namespace Tests\Feature\Hris;

use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeLeaveBalance;
use App\Models\LeaveRequest;
use App\Models\SubCompany;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class WorkforceModulesTest extends TestCase
{
    use RefreshDatabase;

    public function test_verified_users_can_open_attendance_schedule_leave_and_overtime_pages()
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)->get(route('hris.attendances.index'))->assertOk();
        $this->actingAs($user)->get(route('hris.schedules.index'))->assertOk();
        $this->actingAs($user)->get(route('hris.leaves.index'))->assertOk();
        $this->actingAs($user)->get(route('hris.overtimes.index'))->assertOk();
    }

    public function test_attendance_page_returns_source_timezone_with_iso_timestamps(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $attendance = EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-08',
            'timezone' => 'Asia/Jakarta',
            'check_in_at' => '2026-06-08 01:30:00',
            'check_out_at' => '2026-06-08 10:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('hris.attendances.index', ['date' => '2026-06-08']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/attendances/index')
                ->where('attendances.data.0.id', $attendance->id)
                ->where('attendances.data.0.timezone', 'Asia/Jakarta')
                ->where('attendances.data.0.check_in_at', '2026-06-08T01:30:00+00:00')
                ->where('attendances.data.0.check_out_at', '2026-06-08T10:00:00+00:00')
            );
    }

    public function test_admin_can_view_monthly_attendance_for_one_employee(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-001',
            'first_name' => 'Ayu',
            'last_name' => 'Lestari',
        ]);

        $otherEmployee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $present = EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-08',
            'status' => 'present',
            'check_in_at' => '2026-06-08 01:00:00',
            'check_out_at' => '2026-06-08 09:00:00',
        ]);

        $late = EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-09',
            'status' => 'late',
            'check_in_at' => '2026-06-09 01:30:00',
            'check_out_at' => '2026-06-09 09:00:00',
        ]);

        EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-07-01',
            'status' => 'absent',
        ]);

        EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $otherEmployee->id,
            'attendance_date' => '2026-06-08',
            'status' => 'absent',
        ]);

        $this->actingAs($user)
            ->get("/hris/attendances/employees/{$employee->id}/monthly?period=2026-06")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/attendances/monthly')
                ->where('employee.id', $employee->id)
                ->where('employee.label', 'EMP-001 - Ayu Lestari')
                ->where('filters.period', '2026-06')
                ->where('summary.total', 30)
                ->where('summary.present', 1)
                ->where('summary.late', 1)
                ->where('summary.on_leave', 0)
                ->where('summary.absent', 28)
                ->has('attendances', 30)
                ->where('attendances.0.id', null)
                ->where('attendances.0.attendance_date', '2026-06-01')
                ->where('attendances.0.status', 'absent')
                ->where('attendances.0.is_missing', true)
                ->where('attendances.7.id', $present->id)
                ->where('attendances.7.check_in_at', '2026-06-08T01:00:00+00:00')
                ->where('attendances.7.is_missing', false)
                ->where('attendances.8.id', $late->id)
            );
    }

    public function test_monthly_attendance_syncs_with_approved_employee_leave_requests(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-002',
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
        ]);

        // Approved 2-day annual leave (2026-06-15 to 2026-06-16) without attendance record
        LeaveRequest::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => '2026-06-15',
            'end_date' => '2026-06-16',
            'total_days' => 2,
            'reason' => 'Liburan keluarga',
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $user->id,
        ]);

        // Approved 1-day sick leave (2026-06-20) where an auto-absent record already existed
        EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'attendance_date' => '2026-06-20',
            'status' => 'absent',
            'check_in_at' => null,
            'check_out_at' => null,
            'notes' => 'Otomatis ditandai absen (tidak ada record absensi)',
        ]);

        LeaveRequest::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'leave_type' => 'sick',
            'start_date' => '2026-06-20',
            'end_date' => '2026-06-20',
            'total_days' => 1,
            'reason' => 'Demam tinggi',
            'status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $user->id,
        ]);

        // Pending leave should NOT be reflected as on_leave
        LeaveRequest::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => '2026-06-25',
            'end_date' => '2026-06-25',
            'total_days' => 1,
            'reason' => 'Masih pending',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get("/hris/attendances/employees/{$employee->id}/monthly?period=2026-06")
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/attendances/monthly')
                ->where('employee.id', $employee->id)
                ->where('summary.total', 30)
                ->where('summary.on_leave', 3)
                ->where('summary.absent', 27)
                // Day 15 (index 14)
                ->where('attendances.14.attendance_date', '2026-06-15')
                ->where('attendances.14.status', 'on_leave')
                ->where('attendances.14.is_missing', false)
                ->where('attendances.14.notes', 'Cuti Tahunan: Liburan keluarga')
                // Day 16 (index 15)
                ->where('attendances.15.attendance_date', '2026-06-16')
                ->where('attendances.15.status', 'on_leave')
                ->where('attendances.15.is_missing', false)
                ->where('attendances.15.notes', 'Cuti Tahunan: Liburan keluarga')
                // Day 20 (index 19) - overridden from absent to on_leave
                ->where('attendances.19.attendance_date', '2026-06-20')
                ->where('attendances.19.status', 'on_leave')
                ->where('attendances.19.is_missing', false)
                ->where('attendances.19.notes', 'Izin Sakit: Demam tinggi')
                // Day 25 (index 24) - pending leave remains absent
                ->where('attendances.24.attendance_date', '2026-06-25')
                ->where('attendances.24.status', 'absent')
                ->where('attendances.24.is_missing', true)
            );
    }

    public function test_attendance_input_from_device_timezone_is_stored_as_utc(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)
            ->post(route('hris.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-06-08',
                'status' => 'present',
                'check_in_at' => '2026-06-08T09:30',
                'check_out_at' => '2026-06-08T18:00',
                'timezone' => 'Asia/Makassar',
            ])
            ->assertRedirect();

        $attendance = EmployeeAttendance::query()->firstOrFail();

        $this->assertSame('2026-06-08 01:30:00', $attendance->check_in_at?->format('Y-m-d H:i:s'));
        $this->assertSame('2026-06-08 10:00:00', $attendance->check_out_at?->format('Y-m-d H:i:s'));
        $this->assertSame('Asia/Makassar', $attendance->timezone);
    }

    public function test_leave_balances_page_can_be_opened()
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-001',
            'first_name' => 'Ayu',
            'last_name' => 'Lestari',
        ]);

        EmployeeLeaveBalance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'year' => now()->year,
            'policy_type' => 'lump_sum',
            'total_quota' => 12,
            'accrued_days' => 12,
            'used_days' => 2,
            'adjusted_days' => 0,
        ]);

        $this->actingAs($user)
            ->get(route('hris.leaves.balances.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/leaves/balances')
                ->where('leave_type', 'annual')
                ->has('balances', 1)
                ->where('balances.0.employee_id', $employee->id)
                ->where('balances.0.has_balance', true)
                ->where('balances.0.remaining_balance', 10)
            );
    }

    public function test_leave_balances_exclude_inactive_and_resigned_employees(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $activeEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-ACTIVE',
            'employment_status' => 'active',
            'is_active' => true,
        ]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-INACTIVE',
            'employment_status' => 'active',
            'is_active' => false,
        ]);
        Employee::factory()->create([
            'user_id' => $user->id,
            'employee_code' => 'EMP-RESIGNED',
            'employment_status' => 'resigned',
            'is_active' => true,
        ]);

        $this->actingAs($user)
            ->get(route('hris.leaves.balances.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('balances', 1)
                ->where('balances.0.employee_id', $activeEmployee->id)
                ->has('employees', 1)
                ->where('employees.0.id', $activeEmployee->id)
            );

        $this->actingAs($user)
            ->get(route('hris.leaves.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('employees', 1)
                ->where('employees.0.id', $activeEmployee->id)
            );

        $this->actingAs($user)
            ->get(route('hris.leave-approvals.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->has('employees', 1)
                ->where('employees.0.id', $activeEmployee->id)
            );
    }

    public function test_admin_leave_approvals_page_exposes_attachment_data()
    {
        $this->withoutVite();

        $user = User::factory()->create(['email_verified_at' => now()]);
        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        \App\Models\LeaveRequest::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'leave_type' => 'sick',
            'start_date' => now()->toDateString(),
            'end_date' => now()->toDateString(),
            'total_days' => 1,
            'reason' => 'Sakit demam',
            'attachment' => 'leave-attachments/surat-dokter.pdf',
            'attachment_name' => 'surat-dokter.pdf',
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('hris.leave-approvals.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/leave-approvals/index')
                ->has('leaves.data', 1)
                ->where('leaves.data.0.attachment_name', 'surat-dokter.pdf')
                ->where('leaves.data.0.attachment', asset('storage/leave-attachments/surat-dokter.pdf'))
            );
    }

    public function test_sub_user_leave_balances_are_limited_to_linked_sub_companies()
    {
        $this->withoutVite();

        $admin = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $visibleCompany = SubCompany::query()->create([
            'user_id' => $admin->id,
            'code' => 'SUB-A',
            'name' => 'Sub A',
        ]);
        $hiddenCompany = SubCompany::query()->create([
            'user_id' => $admin->id,
            'code' => 'SUB-B',
            'name' => 'Sub B',
        ]);

        $subUser = User::factory()->create([
            'parent_user_id' => $admin->id,
            'role' => 'admin_staff',
            'client_sub_company_id' => $visibleCompany->id,
            'email_verified_at' => now(),
        ]);
        $subUser->clientSubCompanies()->attach($visibleCompany->id);

        $visibleEmployee = Employee::factory()->create([
            'user_id' => $admin->id,
            'sub_company_id' => $visibleCompany->id,
            'employee_code' => 'EMP-001',
            'first_name' => 'Budi',
            'last_name' => 'Santoso',
        ]);
        $hiddenEmployee = Employee::factory()->create([
            'user_id' => $admin->id,
            'sub_company_id' => $hiddenCompany->id,
            'employee_code' => 'EMP-002',
            'first_name' => 'Citra',
            'last_name' => 'Dewi',
        ]);

        foreach ([$visibleEmployee, $hiddenEmployee] as $employee) {
            EmployeeLeaveBalance::query()->create([
                'user_id' => $admin->id,
                'employee_id' => $employee->id,
                'leave_type' => 'annual',
                'year' => now()->year,
                'policy_type' => 'lump_sum',
                'total_quota' => 12,
                'accrued_days' => 12,
                'used_days' => 0,
                'adjusted_days' => 0,
            ]);
        }

        $this->actingAs($subUser)
            ->get(route('hris.leaves.balances.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/leaves/balances')
                ->has('balances', 1)
                ->where('balances.0.employee_id', $visibleEmployee->id)
                ->has('employees', 1)
                ->where('employees.0.id', $visibleEmployee->id)
            );
    }

    public function test_monthly_schedule_can_be_saved_per_employee()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->seedWorkShifts($user);

        $response = $this->actingAs($user)->post(route('hris.attendances.schedules.store'), [
            'employee_id' => $employee->id,
            'month' => '2026-02',
            'entries' => [
                [
                    'date' => '2026-02-02',
                    'shift_code' => '0817',
                    'start_time' => '08:00',
                    'end_time' => '17:00',
                    'is_day_off' => false,
                    'notes' => null,
                ],
                [
                    'date' => '2026-02-03',
                    'shift_code' => 'OFF',
                    'start_time' => null,
                    'end_time' => null,
                    'is_day_off' => true,
                    'notes' => 'Libur mingguan',
                ],
            ],
        ]);

        $response->assertRedirect();

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-02-02',
            'shift_code' => '0817',
            'is_day_off' => false,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-02-03',
            'shift_code' => 'OFF',
            'is_day_off' => true,
        ]);
    }

    public function test_leave_and_overtime_records_can_be_created()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->post(route('hris.leaves.store'), [
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'start_date' => '2026-02-10',
            'end_date' => '2026-02-12',
            'reason' => 'Family event',
            'status' => 'approved',
            'rejection_reason' => null,
        ])->assertRedirect();

        $this->assertDatabaseHas('leave_requests', [
            'employee_id' => $employee->id,
            'leave_type' => 'annual',
            'total_days' => 3,
            'status' => 'approved',
        ]);

        $this->actingAs($user)->post(route('hris.overtimes.store'), [
            'employee_id' => $employee->id,
            'work_date' => '2026-02-15',
            'start_time' => '18:00',
            'end_time' => '21:00',
            'break_minutes' => 30,
            'reason' => 'Production release',
            'status' => 'approved',
            'notes' => null,
        ])->assertRedirect();

        $this->assertDatabaseHas('overtime_requests', [
            'employee_id' => $employee->id,
            'total_hours' => 2.5,
            'status' => 'approved',
        ]);
    }

    public function test_roster_shift_can_be_generated_for_date_range()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->seedWorkShifts($user);

        $this->actingAs($user)->post(route('hris.schedules.roster'), [
            'employee_id' => $employee->id,
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-04',
            'pattern' => ['0817', '0918', 'OFF'],
        ])->assertRedirect();

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-02-01',
            'shift_code' => '0817',
            'is_day_off' => false,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-02-02',
            'shift_code' => '0918',
            'is_day_off' => false,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-02-03',
            'shift_code' => 'OFF',
            'is_day_off' => true,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $employee->id,
            'work_date' => '2026-02-04',
            'shift_code' => '0817',
            'is_day_off' => false,
        ]);
    }

    public function test_roster_shift_can_be_generated_for_selected_employees(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $firstEmployee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);
        $secondEmployee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);
        $unselectedEmployee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->seedWorkShifts($user);

        $this->actingAs($user)->post(route('hris.schedules.roster'), [
            'apply_scope' => 'selected',
            'target_employee_ids' => [$firstEmployee->id, $secondEmployee->id],
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-02',
            'pattern' => ['0817', 'OFF'],
        ])->assertRedirect();

        foreach ([$firstEmployee, $secondEmployee] as $employee) {
            $this->assertDatabaseHas('employee_schedules', [
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'work_date' => '2026-02-01',
                'shift_code' => '0817',
                'is_day_off' => false,
            ]);

            $this->assertDatabaseHas('employee_schedules', [
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'work_date' => '2026-02-02',
                'shift_code' => 'OFF',
                'is_day_off' => true,
            ]);
        }

        $this->assertDatabaseMissing('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $unselectedEmployee->id,
            'work_date' => '2026-02-01',
        ]);
    }

    public function test_roster_shift_can_be_generated_for_all_account_employees_only(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $otherUser = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $firstEmployee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);
        $secondEmployee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);
        $otherEmployee = Employee::factory()->create([
            'user_id' => $otherUser->id,
        ]);

        $this->seedWorkShifts($user);
        $this->seedWorkShifts($otherUser);

        $this->actingAs($user)->post(route('hris.schedules.roster'), [
            'apply_scope' => 'all',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-01',
            'pattern' => ['0918'],
        ])->assertRedirect();

        foreach ([$firstEmployee, $secondEmployee] as $employee) {
            $this->assertDatabaseHas('employee_schedules', [
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'work_date' => '2026-02-01',
                'shift_code' => '0918',
                'is_day_off' => false,
            ]);
        }

        $this->assertDatabaseMissing('employee_schedules', [
            'user_id' => $otherUser->id,
            'employee_id' => $otherEmployee->id,
            'work_date' => '2026-02-01',
        ]);
    }

    public function test_roster_shift_generation_ignores_offboarded_and_resigned_employees_when_applying_to_all(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $activeEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);
        $offboardedEmployee = Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => false,
            'employment_status' => 'resigned',
            'offboarded_at' => '2026-01-31',
        ]);

        $this->seedWorkShifts($user);

        $this->actingAs($user)->post(route('hris.schedules.roster'), [
            'apply_scope' => 'all',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-01',
            'pattern' => ['0918'],
        ])->assertRedirect();

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $activeEmployee->id,
            'work_date' => '2026-02-01',
            'shift_code' => '0918',
        ]);

        $this->assertDatabaseMissing('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $offboardedEmployee->id,
            'work_date' => '2026-02-01',
        ]);
    }

    public function test_roster_shift_can_be_generated_for_all_employees_with_empty_target_ids(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        $this->seedWorkShifts($user);

        $this->actingAs($user)->post(route('hris.schedules.roster'), [
            'apply_scope' => 'all',
            'target_employee_ids' => [],
            'employee_id' => '',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-01',
            'pattern' => ['0918'],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-02-01',
            'shift_code' => '0918',
        ]);
    }

    public function test_roster_shift_fails_validation_with_proper_messages_when_required_scope_data_missing(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);
        $this->seedWorkShifts($user);

        // Single scope missing employee_id
        $this->actingAs($user)->post(route('hris.schedules.roster'), [
            'apply_scope' => 'single',
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-01',
            'pattern' => ['0918'],
        ])->assertSessionHasErrors(['employee_id' => 'Pilih karyawan yang akan diterapkan jadwal roster.']);

        // Selected scope with empty target_employee_ids
        $this->actingAs($user)->post(route('hris.schedules.roster'), [
            'apply_scope' => 'selected',
            'target_employee_ids' => [],
            'start_date' => '2026-02-01',
            'end_date' => '2026-02-01',
            'pattern' => ['0918'],
        ])->assertSessionHasErrors(['target_employee_ids' => 'Pilih minimal satu karyawan tujuan.']);
    }

    public function test_holiday_sync_stores_holidays_and_sets_selected_employee_schedule_to_off(): void
    {
        Http::fake([
            'https://api.kemendesa.link/libur-nasional/api/holidays/*' => Http::response([
                'metadata' => ['year' => 2026],
                'data' => [
                    [
                        'date' => '2026-03-18',
                        'name' => 'Cuti Bersama Hari Suci Nyepi Tahun Baru Saka 1948',
                        'is_cuti_bersama' => true,
                    ],
                    [
                        'date' => '2026-03-19',
                        'name' => 'Hari Suci Nyepi Tahun Baru Saka 1948',
                        'is_cuti_bersama' => false,
                    ],
                    [
                        'date' => '2026-04-03',
                        'name' => 'Wafat Yesus Kristus / Jumat Agung',
                        'is_cuti_bersama' => false,
                    ],
                ],
            ]),
            'https://libur.deno.dev/api' => Http::response([
                [
                    'date' => '2026-03-18',
                    'name' => 'Cuti Bersama Hari Suci Nyepi Tahun Baru Saka 1948',
                    'is_national_holiday' => false,
                ],
                [
                    'date' => '2026-03-19',
                    'name' => 'Hari Suci Nyepi Tahun Baru Saka 1948',
                    'is_national_holiday' => true,
                ],
                [
                    'date' => '2026-04-03',
                    'name' => 'Wafat Yesus Kristus / Jumat Agung',
                    'is_national_holiday' => true,
                ],
            ]),
        ]);

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
        ]);

        $this->seedWorkShifts($user);

        $this->actingAs($user)->post(route('hris.schedules.holidays.sync'), [
            'month' => '2026-03',
            'employee_id' => $employee->id,
        ])->assertRedirect();

        $this->assertDatabaseHas('public_holidays', [
            'user_id' => $user->id,
            'date' => '2026-03-18',
            'name' => 'Cuti Bersama Hari Suci Nyepi Tahun Baru Saka 1948',
            'is_national_holiday' => false,
        ]);

        $this->assertDatabaseHas('public_holidays', [
            'user_id' => $user->id,
            'date' => '2026-03-19',
            'name' => 'Hari Suci Nyepi Tahun Baru Saka 1948',
            'is_national_holiday' => true,
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-03-18',
            'shift_code' => 'OFF',
            'is_day_off' => true,
            'notes' => 'Cuti Bersama Hari Suci Nyepi Tahun Baru Saka 1948',
        ]);

        $this->assertDatabaseHas('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-03-19',
            'shift_code' => 'OFF',
            'is_day_off' => true,
            'notes' => 'Hari Suci Nyepi Tahun Baru Saka 1948',
        ]);

        $this->assertDatabaseMissing('employee_schedules', [
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-04-03',
        ]);

        Http::assertSent(fn ($request): bool => str_contains($request->url(), 'api.kemendesa.link/libur-nasional/api/holidays'));
    }

    public function test_shift_master_can_be_created_from_schedule_popup()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)->post(route('hris.schedules.shifts.store'), [
            'start_time' => '10:00',
            'end_time' => '19:00',
        ])->assertRedirect();

        $this->assertDatabaseHas('work_shifts', [
            'user_id' => $user->id,
            'code' => '1019',
            'name' => '1019',
            'start_time' => '10:00',
            'end_time' => '19:00',
            'is_day_off' => false,
        ]);
    }

    public function test_deleted_default_shift_is_not_recreated_on_schedule_reload()
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->get(route('hris.schedules.index'))
            ->assertOk();

        $shift = WorkShift::query()
            ->where('user_id', $user->id)
            ->where('code', '0817')
            ->firstOrFail();

        $this->actingAs($user)
            ->delete(route('hris.schedules.shifts.destroy', $shift))
            ->assertRedirect()
            ->assertSessionHas('success', 'Shift berhasil dihapus.');

        $this->assertDatabaseMissing('work_shifts', [
            'user_id' => $user->id,
            'code' => '0817',
        ]);

        $this->actingAs($user)
            ->get(route('hris.schedules.index'))
            ->assertOk();

        $this->assertDatabaseMissing('work_shifts', [
            'user_id' => $user->id,
            'code' => '0817',
        ]);
    }

    public function test_attendance_index_supports_per_page_25_and_50_and_normalizes_timezones(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        foreach (range(1, 30) as $i) {
            $employee = Employee::factory()->create([
                'user_id' => $user->id,
                'employee_code' => 'EMP-'.str_pad((string) $i, 3, '0', STR_PAD_LEFT),
            ]);

            EmployeeAttendance::factory()->create([
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'attendance_date' => '2026-06-08',
                'timezone' => match ($i) {
                    15 => 'WITA',
                    20 => 'INVALID_TZ',
                    default => 'Asia/Makassar',
                },
                'status' => 'present',
                'check_in_at' => '2026-06-08 01:00:00',
            ]);
        }

        foreach ([25, 50] as $perPage) {
            $this->actingAs($user)
                ->get(route('hris.attendances.index', [
                    'date' => '2026-06-08',
                    'start_date' => '2026-06-08',
                    'end_date' => '2026-06-08',
                    'status' => '',
                    'employee_id' => '',
                    'sort_by' => 'employee',
                    'sort_dir' => 'asc',
                    'per_page' => $perPage,
                    'page' => 1,
                ]))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page
                    ->component('hris/attendances/index')
                    ->where('filters.per_page', $perPage)
                    ->where('attendances.per_page', $perPage)
                    ->has('attendances.data', $perPage === 25 ? 25 : 30)
                    ->where('attendances.data.14.timezone', 'Asia/Makassar')
                    ->where('attendances.data.19.timezone', null)
                );
        }
    }

    public function test_auto_overtime_follows_updated_shift_and_schedule_consistently_across_staff(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        \App\Models\CompanySetting::query()->create([
            'user_id' => $user->id,
            'name' => 'PT Overtime Test',
            'auto_overtime_from_attendance' => true,
            'auto_overtime_min_minutes' => 30,
        ]);

        $shift0918 = WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '0918'],
            [
                'name' => '0918',
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ],
        );

        $staleShift = WorkShift::query()->create([
            'user_id' => $user->id,
            'code' => '1019',
            'name' => '1019',
            'start_time' => '10:00:00',
            'end_time' => '19:00:00',
            'is_day_off' => false,
            'late_tolerance_minutes' => 15,
        ]);

        $staffA = Employee::factory()->create(['user_id' => $user->id, 'timezone' => 'Asia/Makassar']);
        $staffB = Employee::factory()->create(['user_id' => $user->id, 'timezone' => 'Asia/Makassar']);

        foreach ([$staffA, $staffB] as $staff) {
            \App\Models\EmployeeSchedule::query()->create([
                'user_id' => $user->id,
                'employee_id' => $staff->id,
                'work_date' => '2026-06-08',
                'shift_code' => '0918',
                'start_time' => '09:00',
                'end_time' => '18:00',
                'is_day_off' => false,
            ]);
        }

        // Staff A has shift_id 0918 and checked out at 20:00 WITA (12:00 UTC) -> initially 18:00 - 20:00
        $attA = EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $staffA->id,
            'shift_id' => $shift0918->id,
            'attendance_date' => '2026-06-08',
            'timezone' => 'WITA',
            'status' => 'present',
            'check_in_at' => '2026-06-08 01:00:00',
            'check_out_at' => '2026-06-08 12:00:00',
        ]);

        // Staff B had stale shift_id 1019 and checked out at 19:00 WITA (11:00 UTC)
        $attB = EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $staffB->id,
            'shift_id' => $staleShift->id,
            'attendance_date' => '2026-06-08',
            'timezone' => 'Asia/Makassar',
            'status' => 'present',
            'check_in_at' => '2026-06-08 01:00:00',
            'check_out_at' => '2026-06-08 11:00:00',
        ]);

        $autoOvertime = app(\App\Services\AutoOvertimeService::class);
        $autoOvertime->syncFromAttendance($attA, $user->id);
        $autoOvertime->syncFromAttendance($attB, $user->id);

        // Staff B should follow schedule 0918 (18:00 - 19:00), not stale shift 1019
        $this->assertDatabaseHas('overtime_requests', [
            'employee_id' => $staffB->id,
            'work_date' => '2026-06-08 00:00:00',
            'start_time' => '18:00',
            'end_time' => '19:00',
        ]);

        // Admin edits shift 0918 hours from 09:00-18:00 to 09:00-17:00
        $this->actingAs($user)
            ->put(route('hris.schedules.shifts.update', $shift0918), [
                'name' => '0918',
                'start_time' => '09:00',
                'end_time' => '17:00',
                'late_tolerance_minutes' => 15,
            ])
            ->assertRedirect();

        // Both EmployeeSchedule and pending OvertimeRequests update to start at 17:00
        $this->assertDatabaseHas('employee_schedules', [
            'employee_id' => $staffA->id,
            'shift_code' => '0918',
            'end_time' => '17:00',
        ]);
        $this->assertDatabaseHas('overtime_requests', [
            'employee_id' => $staffA->id,
            'start_time' => '17:00',
            'end_time' => '20:00',
            'total_hours' => 3.0,
        ]);
        $this->assertDatabaseHas('overtime_requests', [
            'employee_id' => $staffB->id,
            'start_time' => '17:00',
            'end_time' => '19:00',
            'total_hours' => 2.0,
        ]);
    }

    public function test_overtime_menu_displays_shift_name_instead_of_shift_code(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $shift = WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '0918'],
            [
                'name' => 'Shift Reguler Pagi',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ],
        );
        $shift->update(['name' => 'Shift Reguler Pagi']);

        $employee = Employee::factory()->create(['user_id' => $user->id]);

        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-06-08',
            'shift_code' => '0918',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_day_off' => false,
        ]);

        \App\Models\OvertimeRequest::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-06-08',
            'start_time' => '17:00',
            'end_time' => '19:00',
            'break_minutes' => 0,
            'total_hours' => 2.0,
            'reason' => 'Otomatis dari kelebihan jam absensi pulang (Shift: 0918)',
            'status' => 'pending',
            'is_event' => false,
        ]);

        $this->actingAs($user)
            ->get(route('hris.overtimes.index', ['start_date' => '2026-06-01', 'end_date' => '2026-06-30']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/overtimes/index')
                ->where('overtimes.data.0.shift_name', 'Shift Reguler Pagi')
                ->where('overtimes.data.0.reason', 'Otomatis dari kelebihan jam absensi pulang (Shift: Shift Reguler Pagi)')
            );

        $this->actingAs($user)
            ->get(route('hris.overtime-approvals.index', ['start_date' => '2026-06-01', 'end_date' => '2026-06-30']))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/overtime-approvals/index')
                ->where('overtimes.data.0.shift_name', 'Shift Reguler Pagi')
            );
    }

    public function test_attendance_work_hour_quota_tracks_lateness_early_leave_and_overtime_credit_installments(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $this->actingAs($user)
            ->patch(route('hris.attendances.work-hour-quota.update'), [
                'weekly_work_hour_quota' => 40,
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_settings', [
            'user_id' => $user->id,
            'weekly_work_hour_quota' => 40.00,
        ]);

        $shift = WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '0918'],
            [
                'name' => 'Shift Pagi',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ],
        );
        $shift->update([
            'name' => 'Shift Pagi',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'timezone' => 'Asia/Jakarta',
        ]);

        foreach (['2026-06-08', '2026-06-09', '2026-06-10', '2026-06-11'] as $date) {
            \App\Models\EmployeeSchedule::query()->create([
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'work_date' => $date,
                'shift_code' => '0918',
                'start_time' => '09:00',
                'end_time' => '17:00',
                'is_day_off' => false,
            ]);
        }

        // Monday 2026-06-08: 2h late (11:00 - 17:00 WIB = 04:00 - 10:00 UTC) -> 6h worked (-2h)
        $monAtt = EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-06-08',
            'timezone' => 'Asia/Jakarta',
            'status' => 'late',
            'late_minutes' => 120,
            'check_in_at' => '2026-06-08 04:00:00',
            'check_out_at' => '2026-06-08 10:00:00',
        ]);

        $quotaService = app(\App\Services\WorkHourQuotaService::class);
        $monOnly = $quotaService->summarizeForAttendances($user->id, collect([$monAtt]));
        $this->assertSame(360, $monOnly[$monAtt->id]['worked_minutes']);
        $this->assertSame(2040, $monOnly[$monAtt->id]['remaining_minutes']);
        $this->assertSame(-120, $monOnly[$monAtt->id]['compensation_minutes']);
        $this->assertSame('deficit', $monOnly[$monAtt->id]['status']);

        // Tuesday 2026-06-09: 3h overtime (09:00 - 20:00 WIB = 02:00 - 13:00 UTC) -> 11h worked (+3h)
        EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-06-09',
            'timezone' => 'Asia/Jakarta',
            'status' => 'present',
            'check_in_at' => '2026-06-09 02:00:00',
            'check_out_at' => '2026-06-09 13:00:00',
        ]);

        // After Mon (-2h) + Tue (+3h): net compensation is +1h credit (surplus)
        $afterTue = $quotaService->summarizeForAttendances($user->id, collect([$monAtt]));
        $this->assertSame(1020, $afterTue[$monAtt->id]['worked_minutes']);
        $this->assertSame(1380, $afterTue[$monAtt->id]['remaining_minutes']);
        $this->assertSame(60, $afterTue[$monAtt->id]['compensation_minutes']);
        $this->assertSame('surplus', $afterTue[$monAtt->id]['status']);

        // Wed & Thu: leave early 30m each day in installments (09:00 - 16:30 WIB = 02:00 - 09:30 UTC)
        foreach (['2026-06-10', '2026-06-11'] as $date) {
            EmployeeAttendance::factory()->create([
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'shift_id' => $shift->id,
                'attendance_date' => $date,
                'timezone' => 'Asia/Jakarta',
                'status' => 'present',
                'early_leave_minutes' => 30,
                'check_in_at' => "{$date} 02:00:00",
                'check_out_at' => "{$date} 09:30:00",
            ]);
        }

        $this->actingAs($user)
            ->get(route('hris.attendances.index', [
                'start_date' => '2026-06-08',
                'end_date' => '2026-06-11',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/attendances/index')
                ->where('weeklyWorkHourQuota', 40)
                ->where('attendances.data.0.work_hour_quota.worked_minutes', 1920)
                ->where('attendances.data.0.work_hour_quota.remaining_minutes', 480)
                ->where('attendances.data.0.work_hour_quota.compensation_minutes', 0)
                ->where('attendances.data.0.work_hour_quota.status', 'balanced')
            );
    }

    public function test_schedule_menu_displays_and_accepts_shift_name_instead_of_shift_code(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $shift = WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '0918'],
            [
                'name' => 'Shift Reguler',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ],
        );
        $shift->update(['name' => 'Shift Reguler']);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
            'employment_status' => 'active',
        ]);

        // Roster accepts shift name as well as shift code
        $this->actingAs($user)
            ->post(route('hris.schedules.roster'), [
                'apply_scope' => 'single',
                'employee_id' => $employee->id,
                'pattern_mode' => 'weekly',
                'weekly_pattern' => [
                    '1' => 'Shift Reguler',
                    '2' => 'Shift Reguler',
                    '3' => 'Shift Reguler',
                    '4' => 'Shift Reguler',
                    '5' => 'Shift Reguler',
                    '6' => 'OFF',
                    '7' => 'OFF',
                ],
                'start_date' => '2026-06-08',
                'end_date' => '2026-06-08',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->get(route('hris.schedules.index', [
                'month' => '2026-06',
                'employee_id' => $employee->id,
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/schedules/index')
                ->where('scheduleDays.7.shift_code', '0918')
                ->where('scheduleDays.7.shift_name', 'Shift Reguler')
                ->where('monthlyMatrix.rows.0.schedules.2026-06-08.shift_code', '0918')
                ->where('monthlyMatrix.rows.0.schedules.2026-06-08.shift_name', 'Shift Reguler')
            );
    }

    public function test_work_hour_quota_supports_enable_toggle_and_30m_or_hourly_rounding(): void
    {
        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        // Reject invalid rounding mode
        $this->actingAs($user)
            ->patch(route('settings.attendance.update'), [
                'missing_clock_out_request_days' => 2,
                'attendance_revision_cutoff_day' => 'end_of_month',
                'work_hour_quota_enabled' => true,
                'weekly_work_hour_quota' => 40,
                'work_hour_quota_rounding' => 'invalid_mode',
            ])
            ->assertSessionHasErrors('work_hour_quota_rounding');

        $shift = WorkShift::query()->firstOrCreate(
            ['user_id' => $user->id, 'code' => '0918'],
            [
                'name' => 'Shift Pagi',
                'start_time' => '09:00:00',
                'end_time' => '17:00:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ],
        );
        $shift->update([
            'name' => 'Shift Pagi',
            'start_time' => '09:00:00',
            'end_time' => '17:00:00',
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'timezone' => 'Asia/Jakarta',
        ]);

        foreach (['2026-06-08', '2026-06-09'] as $date) {
            \App\Models\EmployeeSchedule::query()->create([
                'user_id' => $user->id,
                'employee_id' => $employee->id,
                'work_date' => $date,
                'shift_code' => '0918',
                'start_time' => '09:00',
                'end_time' => '17:00',
                'is_day_off' => false,
            ]);
        }

        // Mon 2026-06-08: 18m late (09:18 - 17:00 WIB = 02:18 - 10:00 UTC) -> raw -18m
        $monAtt = EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-06-08',
            'timezone' => 'Asia/Jakarta',
            'status' => 'late',
            'late_minutes' => 18,
            'check_in_at' => '2026-06-08 02:18:00',
            'check_out_at' => '2026-06-08 10:00:00',
        ]);

        // Tue 2026-06-09: 75m overtime (09:00 - 18:15 WIB = 02:00 - 11:15 UTC) -> raw +75m
        $tueAtt = EmployeeAttendance::factory()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'attendance_date' => '2026-06-09',
            'timezone' => 'Asia/Jakarta',
            'status' => 'present',
            'check_in_at' => '2026-06-09 02:00:00',
            'check_out_at' => '2026-06-09 11:15:00',
        ]);

        // 1. 30-minute rounding: Mon -18m -> -30m, Tue +75m -> +60m => net +30m
        $this->actingAs($user)
            ->patch(route('settings.attendance.update'), [
                'missing_clock_out_request_days' => 2,
                'attendance_revision_cutoff_day' => 'end_of_month',
                'work_hour_quota_enabled' => true,
                'weekly_work_hour_quota' => 40,
                'work_hour_quota_rounding' => '30_minutes',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $quotaService = app(\App\Services\WorkHourQuotaService::class);
        $rounded30 = $quotaService->summarizeForAttendances($user->id, collect([$monAtt, $tueAtt]));
        $this->assertSame(-30, $rounded30[$monAtt->id]['day_delta_minutes']);
        $this->assertSame(60, $rounded30[$tueAtt->id]['day_delta_minutes']);
        $this->assertSame(30, $rounded30[$monAtt->id]['compensation_minutes']);

        // 2. Per-hour (60-minute) rounding: Mon -18m -> -60m, Tue +75m -> +60m => net 0m
        $this->actingAs($user)
            ->patch(route('settings.attendance.update'), [
                'missing_clock_out_request_days' => 2,
                'attendance_revision_cutoff_day' => 'end_of_month',
                'work_hour_quota_enabled' => true,
                'weekly_work_hour_quota' => 40,
                'work_hour_quota_rounding' => '60_minutes',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $rounded60 = $quotaService->summarizeForAttendances($user->id, collect([$monAtt, $tueAtt]));
        $this->assertSame(-60, $rounded60[$monAtt->id]['day_delta_minutes']);
        $this->assertSame(60, $rounded60[$tueAtt->id]['day_delta_minutes']);
        $this->assertSame(0, $rounded60[$monAtt->id]['compensation_minutes']);

        // 3. Disable work hour quota -> hidden/null on attendance index
        $this->actingAs($user)
            ->patch(route('settings.attendance.update'), [
                'missing_clock_out_request_days' => 2,
                'attendance_revision_cutoff_day' => 'end_of_month',
                'work_hour_quota_enabled' => false,
                'weekly_work_hour_quota' => 40,
                'work_hour_quota_rounding' => '60_minutes',
            ])
            ->assertRedirect()
            ->assertSessionHasNoErrors();

        $this->actingAs($user)
            ->get(route('hris.attendances.index', [
                'start_date' => '2026-06-08',
                'end_date' => '2026-06-09',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('hris/attendances/index')
                ->where('workHourQuotaEnabled', false)
                ->where('attendances.data.0.work_hour_quota', null)
            );
    }

    public function test_attendance_tables_and_horizontal_schedule_matrix_display_shift_name_instead_of_shift_code(): void
    {
        $this->withoutVite();

        $user = User::factory()->create([
            'email_verified_at' => now(),
        ]);

        $employee = Employee::factory()->create([
            'user_id' => $user->id,
            'is_active' => true,
        ]);

        $oldShift = WorkShift::query()->updateOrCreate(
            ['user_id' => $user->id, 'code' => '0817'],
            [
                'name' => 'Shift Lama',
                'start_time' => '08:00',
                'end_time' => '17:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ],
        );

        WorkShift::query()->updateOrCreate(
            ['user_id' => $user->id, 'code' => '0918'],
            [
                'name' => 'Shift Reguler',
                'start_time' => '09:00',
                'end_time' => '17:00',
                'is_day_off' => false,
                'late_tolerance_minutes' => 15,
            ],
        );

        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-09',
            'shift_code' => '0918',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_day_off' => false,
        ]);

        \App\Models\EmployeeSchedule::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'work_date' => '2026-12-10',
            'shift_code' => '0918',
            'start_time' => '09:00',
            'end_time' => '17:00',
            'is_day_off' => false,
        ]);

        EmployeeAttendance::query()->create([
            'user_id' => $user->id,
            'employee_id' => $employee->id,
            'shift_id' => $oldShift->id,
            'attendance_date' => '2026-12-09',
            'status' => 'present',
            'check_in_at' => '2026-12-09 09:00:00',
            'check_out_at' => '2026-12-09 17:00:00',
        ]);

        $this->actingAs($user)
            ->get(route('hris.attendances.index', [
                'start_date' => '2026-12-09',
                'end_date' => '2026-12-10',
                'horizontal_range' => 'this_month',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('attendances.data.0.shift_name', 'Shift Reguler')
                ->where('horizontalView.rows.0.days.2026-12-09.shift_code', '0918')
                ->where('horizontalView.rows.0.days.2026-12-09.shift_name', 'Shift Reguler')
                ->where('horizontalView.rows.0.days.2026-12-10.shift_code', '0918')
                ->where('horizontalView.rows.0.days.2026-12-10.shift_name', 'Shift Reguler')
            );

        $this->actingAs($user)
            ->get(route('hris.attendances.monthly.show', [
                'employee' => $employee->id,
                'period' => '2026-12',
            ]))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('attendances.8.shift_name', 'Shift Reguler')
                ->where('attendances.9.shift_name', 'Shift Reguler')
            );
    }

    private function seedWorkShifts(User $user): void
    {
        foreach ([
            ['code' => 'OFF', 'name' => 'OFF', 'start_time' => null, 'end_time' => null, 'is_day_off' => true],
            ['code' => '0817', 'name' => '0817', 'start_time' => '08:00', 'end_time' => '17:00', 'is_day_off' => false],
            ['code' => '0918', 'name' => '0918', 'start_time' => '09:00', 'end_time' => '18:00', 'is_day_off' => false],
        ] as $shift) {
            WorkShift::query()->firstOrCreate(
                [
                    'user_id' => $user->id,
                    'code' => $shift['code'],
                ],
                [
                    'name' => $shift['name'],
                    'start_time' => $shift['start_time'],
                    'end_time' => $shift['end_time'],
                    'is_day_off' => $shift['is_day_off'],
                    'late_tolerance_minutes' => 15,
                ],
            );
        }
    }
}
