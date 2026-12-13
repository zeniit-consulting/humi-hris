<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\Position;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class PortalMissingClockOutRequestTest extends TestCase
{
    use RefreshDatabase;

    public function test_hss_can_skip_unused_eligible_dates_without_querying_attendance_history(): void
    {
        [$user] = $this->portalEmployeeWithMissingCheckout(today()->toDateString());
        $this->actingAs($user);
        \Illuminate\Support\Facades\DB::enableQueryLog();
        \Illuminate\Support\Facades\DB::flushQueryLog();
        $response = $this->getJson(route('portal.api.attendance-requests.index', ['include_eligible_dates' => 0]));
        $queries = collect(\Illuminate\Support\Facades\DB::getQueryLog())->pluck('query')->implode("\n");
        \Illuminate\Support\Facades\DB::disableQueryLog();
        $response->assertOk()->assertJsonPath('data.eligible_missing_clock_out_dates', []);
        $this->assertStringNotContainsString('from "employee_attendances"', $queries);
    }

    public function test_portal_user_can_request_missing_clock_out_by_the_inclusive_deadline(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-03 09:00:00', 'Asia/Makassar'));

        try {
            [$portalUser] = $this->portalEmployeeWithMissingCheckout('2026-07-01');

            $this->actingAs($portalUser)
                ->withHeader('X-Timezone', 'Asia/Makassar')
                ->postJson(route('portal.api.attendance-requests.store'), [
                    'request_type' => 'missing_clock_out',
                    'attendance_date' => '2026-07-01',
                    'check_out_at' => '2026-07-01T18:00:00',
                    'reason' => 'Lupa clock out.',
                ])
                ->assertCreated()
                ->assertJsonPath('data.request_type', 'missing_clock_out');
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_portal_user_cannot_request_missing_clock_out_after_effective_deadline(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 09:00:00', 'Asia/Makassar'));

        try {
            [$portalUser] = $this->portalEmployeeWithMissingCheckout('2026-07-01');

            $this->actingAs($portalUser)
                ->withHeader('X-Timezone', 'Asia/Makassar')
                ->postJson(route('portal.api.attendance-requests.store'), [
                    'request_type' => 'missing_clock_out',
                    'attendance_date' => '2026-07-01',
                    'check_out_at' => '2026-07-01T18:00:00',
                    'reason' => 'Lupa clock out.',
                ])
                ->assertUnprocessable();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_portal_user_cannot_submit_clock_out_before_existing_clock_in(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-02 09:00:00', 'Asia/Makassar'));

        try {
            [$portalUser, $employee] = $this->portalEmployeeWithMissingCheckout('2026-07-01');
            EmployeeAttendance::query()
                ->where('employee_id', $employee->id)
                ->update(['check_in_at' => '2026-07-01 10:00:00']);

            $this->actingAs($portalUser)
                ->withHeader('X-Timezone', 'Asia/Makassar')
                ->postJson(route('portal.api.attendance-requests.store'), [
                    'request_type' => 'missing_clock_out',
                    'attendance_date' => '2026-07-01',
                    'check_out_at' => '2026-07-01T08:00:00',
                    'reason' => 'Lupa clock out.',
                ])
                ->assertUnprocessable();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_checkout_only_requests_are_inferred_without_a_separate_request_type(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-02 09:00:00', 'Asia/Makassar'));

        try {
            foreach ([null, 'manual_attendance'] as $requestType) {
                [$portalUser] = $this->portalEmployeeWithMissingCheckout('2026-07-01');
                $payload = [
                    'attendance_date' => '2026-07-01',
                    'check_in_at' => null,
                    'check_out_at' => '2026-07-01T18:00:00',
                    'reason' => 'Lupa absen pulang.',
                ];
                if ($requestType !== null) {
                    $payload['request_type'] = $requestType;
                }

                $this->actingAs($portalUser)
                    ->withHeader('X-Timezone', 'Asia/Makassar')
                    ->postJson(route('portal.api.attendance-requests.store'), $payload)
                    ->assertCreated()
                    ->assertJsonPath('data.request_type', 'missing_clock_out')
                    ->assertJsonPath('data.check_in_at', null);
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_inferred_checkout_only_request_still_enforces_the_deadline(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-04 09:00:00', 'Asia/Makassar'));

        try {
            [$portalUser] = $this->portalEmployeeWithMissingCheckout('2026-07-01');
            $this->actingAs($portalUser)
                ->withHeader('X-Timezone', 'Asia/Makassar')
                ->postJson(route('portal.api.attendance-requests.store'), [
                    'attendance_date' => '2026-07-01',
                    'check_out_at' => '2026-07-01T18:00:00',
                    'reason' => 'Lupa absen pulang.',
                ])
                ->assertUnprocessable();
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_requests_with_check_in_remain_manual_attendance_requests(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-07-02 09:00:00', 'Asia/Makassar'));

        try {
            foreach ([null, '2026-07-01T18:00:00'] as $checkout) {
                [$portalUser] = $this->portalEmployeeWithMissingCheckout('2026-07-01');
                $this->actingAs($portalUser)
                    ->withHeader('X-Timezone', 'Asia/Makassar')
                    ->postJson(route('portal.api.attendance-requests.store'), [
                        'attendance_date' => '2026-07-01',
                        'check_in_at' => '2026-07-01T09:00:00',
                        'check_out_at' => $checkout,
                        'reason' => 'Lupa absen.',
                    ])
                    ->assertCreated()
                    ->assertJsonPath('data.request_type', 'manual_attendance');
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    /** @return array{0: User, 1: Employee} */
    private function portalEmployeeWithMissingCheckout(string $attendanceDate): array
    {
        $owner = User::factory()->create();
        $portalUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'email_verified_at' => now(),
        ]);
        $division = Division::factory()->create(['user_id' => $owner->id]);
        $position = Position::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
        ]);
        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'division_id' => $division->id,
            'position_id' => $position->id,
            'email' => $portalUser->email,
            'employment_status' => 'active',
        ]);

        CompanySetting::query()->create([
            'user_id' => $owner->id,
            'name' => 'Humi',
            'missing_clock_out_request_days' => 2,
            'attendance_revision_cutoff_day' => 'end_of_month',
        ]);
        EmployeeAttendance::query()->create([
            'user_id' => $owner->id,
            'employee_id' => $employee->id,
            'attendance_date' => $attendanceDate,
            'timezone' => 'Asia/Makassar',
            'status' => 'present',
            'check_in_at' => $attendanceDate.' 01:00:00',
            'check_out_at' => null,
        ]);

        return [$portalUser, $employee];
    }
}
