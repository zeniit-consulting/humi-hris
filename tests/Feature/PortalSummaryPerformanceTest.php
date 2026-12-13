<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeSurvey;
use App\Models\EmployeeSurveyResponse;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class PortalSummaryPerformanceTest extends TestCase
{
    use RefreshDatabase;

    private function portalEmployee(): array
    {
        $owner = User::factory()->create(['email_verified_at' => now()]);
        $user = User::factory()->create(['role' => 'user', 'parent_user_id' => $owner->id, 'email_verified_at' => now()]);
        $employee = Employee::factory()->create(['user_id' => $owner->id, 'email' => $user->email]);
        $user->update(['employee_id' => $employee->id]);

        return [$owner, $user, $employee];
    }

    public function test_context_does_not_query_home_widgets_or_include_face_embedding(): void
    {
        [$owner, $user, $employee] = $this->portalEmployee();
        $employee->update(['face_embedding' => [0.1, 0.2]]);
        $this->actingAs($user);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->getJson('/portal/api/summary?view=context');
        $queries = collect(DB::getQueryLog())->pluck('query')->implode("\n");
        DB::disableQueryLog();
        $response->assertOk()->assertJsonPath('data.employee.id', $employee->id)
            ->assertJsonMissingPath('data.cards')->assertJsonMissingPath('data.employee.face_embedding')
            ->assertJsonStructure(['data' => ['links', 'shift_options', 'overtime_events', 'features']]);
        foreach (['employee_attendances', 'payroll_runs', 'employee_surveys', 'company_asset_assignments'] as $table) {
            $this->assertStringNotContainsString('from "'.$table.'"', $queries);
        }
    }

    public function test_home_reads_stored_penalties_without_writing_attendance(): void
    {
        [$owner, $user, $employee] = $this->portalEmployee();
        CompanySetting::query()->updateOrCreate(['user_id' => $owner->id], [
            'name' => 'Portal performance', 'late_penalty_enabled' => true, 'late_penalty_type' => 'progressive',
            'late_base_penalty_amount' => 90000,
        ]);
        $attendance = EmployeeAttendance::query()->create([
            'user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => today()->toDateString(),
            'status' => 'late', 'late_minutes' => 30,
        ]);
        $attendance->updateQuietly(['late_penalty' => 10000]);
        $this->actingAs($user)->getJson('/portal/api/summary?view=home')
            ->assertOk()->assertJsonPath('data.cards.attendance_penalty', 10000);
        $this->assertEquals(10000, $attendance->fresh()->late_penalty);
    }

    public function test_home_filters_answered_surveys_in_one_bounded_query(): void
    {
        [$owner, $user, $employee] = $this->portalEmployee();
        $pending = EmployeeSurvey::query()->create(['user_id' => $owner->id, 'title' => 'Pending', 'questions' => [], 'status' => 'active']);
        for ($i = 0; $i < 30; $i++) {
            $survey = EmployeeSurvey::query()->create(['user_id' => $owner->id, 'title' => 'Answered '.$i, 'questions' => [], 'status' => 'active']);
            EmployeeSurveyResponse::query()->create(['user_id' => $owner->id, 'employee_survey_id' => $survey->id, 'employee_id' => $employee->id, 'answers' => []]);
        }
        $this->actingAs($user);
        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->getJson('/portal/api/summary');
        $surveyQueries = collect(DB::getQueryLog())->filter(fn ($query) => str_contains($query['query'], 'from "employee_survey'));
        DB::disableQueryLog();
        $response->assertOk()->assertJsonPath('data.surveys.0.id', $pending->id)->assertJsonCount(1, 'data.surveys');
        $this->assertCount(1, $surveyQueries);
        $this->assertStringContainsString('limit 2', $surveyQueries->first()['query']);
    }

    public function test_attendance_view_keeps_live_clock_state_and_face_data_without_home_queries(): void
    {
        [$owner, $user, $employee] = $this->portalEmployee();
        $employee->update(['face_embedding' => [0.1, 0.2]]);
        $this->actingAs($user)->getJson('/portal/api/summary?view=attendance')
            ->assertOk()->assertJsonPath('data.employee.face_embedding', [0.1, 0.2])
            ->assertJsonMissingPath('data.cards')->assertJsonStructure(['data' => ['quick_action', 'attendance_policy']]);
        $attendance = EmployeeAttendance::query()->create([
            'user_id' => $owner->id, 'employee_id' => $employee->id, 'attendance_date' => today()->toDateString(),
            'status' => 'present', 'check_in_at' => now()->subHour(),
        ]);
        $this->getJson('/portal/api/summary?view=attendance')->assertOk()
            ->assertJsonPath('data.quick_action.open_attendance.id', $attendance->id)
            ->assertJsonPath('data.quick_action.can_clock_in', false)
            ->assertJsonPath('data.quick_action.can_clock_out', true);
    }

    public function test_anonymous_surveys_remain_available_and_other_employees_answers_do_not_hide_surveys(): void
    {
        [$owner, $user, $employee] = $this->portalEmployee();
        $other = Employee::factory()->create(['user_id' => $owner->id]);
        foreach ([false, true] as $anonymous) {
            $survey = EmployeeSurvey::query()->create(['user_id' => $owner->id, 'title' => 'Survey', 'questions' => [], 'status' => 'active', 'is_anonymous' => $anonymous]);
            EmployeeSurveyResponse::query()->create([
                'user_id' => $owner->id, 'employee_survey_id' => $survey->id,
                'employee_id' => $anonymous ? $employee->id : $other->id, 'answers' => [],
            ]);
        }
        $this->actingAs($user)->getJson('/portal/api/summary?view=home')->assertOk()->assertJsonCount(2, 'data.surveys');
    }

    public function test_summary_query_count_stays_bounded_with_300_other_employees(): void
    {
        [$owner, $user, $employee] = $this->portalEmployee();
        $this->actingAs($user)->getJson('/portal/api/summary?view=home')->assertOk();
        DB::enableQueryLog();
        DB::flushQueryLog();
        $this->getJson('/portal/api/summary?view=home')->assertOk();
        $before = count(DB::getQueryLog());
        DB::disableQueryLog();

        $template = $employee->getAttributes();
        unset($template['id']);
        $employees = [];
        for ($i = 0; $i < 300; $i++) {
            $employees[] = array_merge($template, ['employee_code' => 'PORTAL-PERF-'.$i, 'email' => null, 'phone' => null]);
        }
        DB::table('employees')->insert($employees);
        $ids = DB::table('employees')->where('user_id', $owner->id)->where('id', '!=', $employee->id)->pluck('id');
        DB::table('employee_attendances')->insert($ids->map(fn ($id) => [
            'user_id' => $owner->id, 'employee_id' => $id, 'attendance_date' => today()->toDateString(),
            'status' => 'late', 'late_penalty' => 50000,
        ])->all());

        DB::enableQueryLog();
        DB::flushQueryLog();
        $response = $this->getJson('/portal/api/summary?view=home');
        $after = count(DB::getQueryLog());
        DB::disableQueryLog();
        $response->assertOk()->assertJsonPath('data.employee.id', $employee->id)
            ->assertJsonPath('data.cards.attendance_penalty', 0);
        $this->assertLessThanOrEqual($before + 1, $after);
    }
}
