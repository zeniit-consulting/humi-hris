<?php

namespace Tests\Feature\Api;

use App\Models\ApprovalDelegation;
use App\Models\CompanySavingAdjustment;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeChecklist;
use App\Models\EmployeeSchedule;
use App\Models\LeaveRequest;
use App\Models\PayrollRun;
use App\Models\User;
use App\Models\WorkShift;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MobileV1PortalExtensionsTest extends TestCase
{
    use RefreshDatabase;

    /**
     * @return array{owner: User, employee: Employee, portalUser: User, token: string}
     */
    private function createPortalSession(array $settingOverrides = []): array
    {
        $owner = User::factory()->create(['role' => 'admin', 'phone_verified_at' => now()]);
        CompanySetting::query()->create(array_merge([
            'user_id' => $owner->id,
            'name' => 'PT Mobile Test',
            'company_saving_enabled' => true,
            'company_saving_label' => 'Simpanan Karyawan',
            'company_saving_min_balance' => 100000,
            'company_saving_disbursement_period' => '6_months',
            'company_saving_resign_amount' => 200000,
            'business_travel_enabled' => true,
            'medical_benefits_enabled' => true,
        ], $settingOverrides));

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP-MOB-01',
            'company_saving_initial_balance' => 50000,
            'ktp_number' => '3171012345678901',
            'npwp_number' => '1234567890123456',
            'ptkp_category' => 'TK/0',
            'is_active' => true,
        ]);

        $portalUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'employee_id' => $employee->id,
            'phone_verified_at' => now(),
        ]);

        $token = $portalUser->createToken('android-app', ['mobile'])->plainTextToken;

        return compact('owner', 'employee', 'portalUser', 'token');
    }

    public function test_mobile_v1_schedules_company_savings_summary_and_1721_a1(): void
    {
        ['owner' => $owner, 'employee' => $employee, 'token' => $token] = $this->createPortalSession();
        $headers = ['Authorization' => "Bearer {$token}"];

        // Sub-ordinate so employee is recognized as manager for daily team schedules.
        $staff = Employee::factory()->create([
            'user_id' => $owner->id,
            'manager_id' => $employee->id,
            'is_active' => true,
        ]);
        WorkShift::query()->create([
            'user_id' => $owner->id,
            'code' => 'PAGI',
            'name' => 'Shift Pagi',
            'start_time' => '08:00:00',
            'end_time' => '17:00:00',
            'is_day_off' => false,
        ]);
        EmployeeSchedule::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $staff->id,
            'work_date' => '2026-12-21',
            'shift_code' => 'PAGI',
            'is_day_off' => false,
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/mobile/v1/portal/summary')
            ->assertOk()
            ->assertJsonPath('data.features.company_savings', true);

        $this->withHeaders($headers)
            ->getJson('/api/mobile/v1/portal/schedules?month=2026-12&date=2026-12-21')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.is_manager_or_higher', true)
            ->assertJsonPath('data.daily_team_schedules.0.id', $staff->id)
            ->assertJsonPath('data.daily_team_schedules.0.shift_name', 'Shift Pagi');

        $run = PayrollRun::factory()->released()->create([
            'user_id' => $owner->id,
            'period' => '2026-12',
            'type' => 'regular',
        ]);
        $run->items()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'base_salary' => 8000000,
            'allowances_total' => 1000000,
            'net_salary' => 8500000,
            'deductions_total' => 500000,
            'salary_type' => 'gross',
            'company_saving_deduction' => 40000,
            'company_saving_benefit' => 30000,
            'pph21_deduction' => 100000,
        ]);
        CompanySavingAdjustment::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'created_by' => $owner->id,
            'balance_before' => 120000,
            'balance_after' => 100000,
            'amount' => -20000,
            'reason' => 'Penarikan parsial',
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/mobile/v1/portal/company-savings')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.label', 'Simpanan Karyawan')
            ->assertJsonPath('data.enabled', true)
            ->assertJsonPath('data.balance.current_balance', 100000)
            ->assertJsonCount(1, 'data.payroll_history')
            ->assertJsonCount(1, 'data.adjustments');

        $this->withHeaders($headers)
            ->getJson('/api/mobile/v1/payrolls/preview?period=2026-12')
            ->assertOk()
            ->assertJsonPath('data.items.0.salary_type', 'gross')
            ->assertJsonPath('data.items.0.company_saving_deduction', 40000)
            ->assertJsonPath('data.items.0.company_saving_benefit', 30000);

        $this->withHeaders($headers)
            ->get('/api/mobile/v1/payrolls/1721-a1?year=2026')
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_mobile_v1_portal_resources_business_trips_approvals_and_exit_checklist(): void
    {
        ['owner' => $owner, 'employee' => $employee, 'token' => $token] = $this->createPortalSession();
        $headers = ['Authorization' => "Bearer {$token}"];

        // Basic GET endpoints return 200 JSON.
        foreach ([
            '/api/mobile/v1/portal/reimbursements',
            '/api/mobile/v1/portal/announcements',
            '/api/mobile/v1/portal/surveys',
            '/api/mobile/v1/portal/assets',
            '/api/mobile/v1/portal/reprimands',
            '/api/mobile/v1/portal/performances',
            '/api/mobile/v1/portal/client-visits',
            '/api/mobile/v1/portal/business-trips',
            '/api/mobile/v1/portal/exit-checklist',
        ] as $endpoint) {
            $this->withHeaders($headers)->getJson($endpoint)->assertOk();
        }

        // Delegation lets mobile user see delegated approvals via Sanctum token.
        $manager = Employee::factory()->create(['user_id' => $owner->id, 'is_active' => true]);
        $requester = Employee::factory()->create(['user_id' => $owner->id, 'manager_id' => $manager->id, 'is_active' => true]);
        ApprovalDelegation::query()->create([
            'user_id' => $owner->id,
            'delegator_employee_id' => $manager->id,
            'delegate_employee_id' => $employee->id,
            'request_types' => ['leave'],
            'start_date' => today()->subDay()->toDateString(),
            'end_date' => today()->addDay()->toDateString(),
            'is_active' => true,
        ]);
        $leave = LeaveRequest::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $requester->id,
            'leave_type' => 'annual',
            'start_date' => today()->addDays(2)->toDateString(),
            'end_date' => today()->addDays(2)->toDateString(),
            'total_days' => 1,
            'reason' => 'Uji mobile approval',
            'status' => 'pending',
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/mobile/v1/portal/approvals')
            ->assertOk()
            ->assertJsonPath('data.items.0.id', $leave->id)
            ->assertJsonPath('data.items.0.is_delegated', true);

        // Exit checklist endpoint returns checklist data.
        $checklist = EmployeeChecklist::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'type' => 'offboarding',
            'status' => 'in_progress',
            'started_at' => now(),
        ]);

        $this->withHeaders($headers)
            ->getJson('/api/mobile/v1/portal/exit-checklist')
            ->assertOk()
            ->assertJsonPath('data.checklist.id', $checklist->id);
    }
}
