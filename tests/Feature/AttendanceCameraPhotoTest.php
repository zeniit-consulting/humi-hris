<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\User;
use App\Support\AttendancePhoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceCameraPhotoTest extends TestCase
{
    use RefreshDatabase;

    private function context(bool $required = true): array
    {
        Storage::fake('public');
        Storage::fake('r2');
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create(['user_id' => $admin->id, 'is_wfa' => true]);
        $user = User::factory()->create([
            'role' => 'user', 'parent_user_id' => $admin->id,
            'employee_id' => $employee->id, 'email' => $employee->email,
        ]);
        CompanySetting::query()->create([
            'user_id' => $admin->id, 'require_attendance_photo' => $required,
            'require_face_recognition' => false,
        ]);

        return [$admin, $employee, $user];
    }

    private function payload(Employee $employee): array
    {
        return [
            'employee_id' => $employee->id, 'attendance_date' => today()->toDateString(),
            'status' => 'present', 'check_in_at' => today()->setTime(8, 0)->toIso8601String(),
            'check_in_latitude' => -8.65, 'check_in_longitude' => 115.22,
        ];
    }

    private function photo(): string
    {
        $image = imagecreatetruecolor(640, 480);
        imagefill($image, 0, 0, imagecolorallocate($image, 180, 160, 140));
        imagefilledellipse($image, 320, 200, 120, 180, imagecolorallocate($image, 40, 80, 180));
        ob_start();
        imagejpeg($image);
        $binary = ob_get_clean();
        imagedestroy($image);

        return 'data:image/jpeg;base64,'.base64_encode($binary);
    }

    public function test_admin_can_enable_and_disable_camera_photo_requirement(): void
    {
        [$admin] = $this->context(false);
        foreach ([true, false] as $required) {
            $this->actingAs($admin)->patch(route('settings.attendance.update'), [
                'missing_clock_out_request_days' => 2,
                'attendance_revision_cutoff_day' => 'end_of_month',
                'require_attendance_photo' => $required,
            ])->assertSessionHasNoErrors();
            $this->assertSame($required, CompanySetting::where('user_id', $admin->id)->first()->require_attendance_photo);
        }
    }

    public function test_required_photo_rejects_missing_and_corrupt_check_in_photos(): void
    {
        [, $employee, $user] = $this->context();
        foreach ([null, 'data:image/jpeg;base64,broken'] as $photo) {
            $this->actingAs($user)->postJson(route('portal.api.attendances.store'), [
                ...$this->payload($employee), 'check_in_photo' => $photo,
            ])->assertStatus(422);
        }
        $this->assertDatabaseCount('employee_attendances', 0);
    }

    public function test_photo_only_check_in_stores_server_labelled_photo_without_liveness(): void
    {
        $this->travelTo(\Carbon\Carbon::parse('2026-12-09 09:12:34', 'Asia/Makassar'));
        [, $employee, $user] = $this->context();
        $photo = $this->photo();
        $this->actingAs($user)->withHeader('X-Timezone', 'Asia/Makassar')->postJson(route('portal.api.attendances.store'), [
            ...$this->payload($employee), 'check_in_photo' => $photo,
        ])->assertCreated();
        $attendance = EmployeeAttendance::firstOrFail();
        $path = 'attendances/'.basename($attendance->check_in_photo_url);
        Storage::disk('r2')->assertExists($path);
        $stored = Storage::disk('r2')->get($path);
        $this->assertNotSame(base64_decode(explode(',', $photo)[1]), $stored);
        $this->assertGreaterThan(480, getimagesizefromstring($stored)[1]);
        $this->assertSame(AttendancePhoto::withLabel(base64_decode(explode(',', $photo)[1]), [
            'Absen masuk | 2026-12-09 09:12:34 Asia/Makassar',
            'Lokasi: WFA', 'GPS: -8.650000, 115.220000',
        ]), $stored);
    }

    public function test_required_photo_also_requires_gps_for_wfa(): void
    {
        [, $employee, $user] = $this->context();
        $this->actingAs($user)->postJson(route('portal.api.attendances.store'), [
            ...$this->payload($employee), 'check_in_photo' => $this->photo(),
            'check_in_latitude' => null, 'check_in_longitude' => null,
        ])->assertStatus(422);
    }

    public function test_onsite_photo_uses_the_server_location_name_and_rejects_outside_radius(): void
    {
        [$admin, $employee, $user] = $this->context();
        $employee->update(['is_wfa' => false]);
        CompanySetting::where('user_id', $admin->id)->update([
            'location_name' => 'Kantor Denpasar', 'location_latitude' => -8.65,
            'location_longitude' => 115.22, 'attendance_radius_meters' => 100,
        ]);
        $payload = [...$this->payload($employee), 'check_in_photo' => $this->photo()];
        $this->actingAs($user)->postJson(route('portal.api.attendances.store'), [
            ...$payload, 'check_in_latitude' => -6.2,
        ])->assertStatus(422);
        $this->freezeTime();
        $this->actingAs($user)->withHeader('X-Timezone', 'Asia/Makassar')
            ->postJson(route('portal.api.attendances.store'), $payload)->assertCreated();
        $stored = Storage::disk('r2')->get('attendances/'.basename(EmployeeAttendance::firstOrFail()->check_in_photo_url));
        $this->assertSame(AttendancePhoto::withLabel(base64_decode(explode(',', $payload['check_in_photo'])[1]), [
            'Absen masuk | '.now('Asia/Makassar')->format('Y-m-d H:i:s').' Asia/Makassar',
            'Lokasi: Kantor Denpasar', 'GPS: -8.650000, 115.220000',
        ]), $stored);
    }

    public function test_portal_summary_exposes_the_photo_requirement(): void
    {
        [, , $user] = $this->context();
        $this->actingAs($user)->getJson(route('portal.api.summary'))->assertOk()
            ->assertJsonPath('data.attendance_policy.require_attendance_photo', true)
            ->assertJsonPath('data.attendance_policy.require_face_recognition', false);
    }

    public function test_clock_out_requires_its_own_photo_and_stores_it_without_liveness(): void
    {
        [$admin, $employee, $user] = $this->context();
        $attendance = EmployeeAttendance::create([
            ...$this->payload($employee), 'user_id' => $admin->id,
        ]);
        $payload = [
            ...$this->payload($employee), 'check_out_at' => today()->setTime(17, 0)->toIso8601String(),
            'check_out_latitude' => -8.65, 'check_out_longitude' => 115.22,
        ];
        $this->actingAs($user)->putJson(route('portal.api.attendances.update', $attendance), $payload)
            ->assertStatus(422);
        $this->assertNull($attendance->fresh()->check_out_at);
        $this->actingAs($user)->putJson(route('portal.api.attendances.update', $attendance), [
            ...$payload, 'check_out_photo' => $this->photo(),
        ])->assertOk();
        $this->assertNotNull($attendance->fresh()->check_out_photo_url);
    }

    public function test_disabled_policy_keeps_photo_optional(): void
    {
        [, $employee, $user] = $this->context(false);
        $this->actingAs($user)->postJson(route('portal.api.attendances.store'), $this->payload($employee))
            ->assertCreated();
    }

    public function test_mobile_api_enforces_the_same_photo_policy(): void
    {
        [, $employee, $user] = $this->context();
        $token = $user->createToken('camera-test', ['mobile'])->plainTextToken;
        $this->withToken($token)->postJson(route('mobile.v1.attendances.store'), $this->payload($employee))
            ->assertStatus(422);
        $this->withToken($token)->postJson(route('mobile.v1.attendances.store'), [
            ...$this->payload($employee), 'check_in_photo' => $this->photo(),
        ])->assertCreated();
    }

    public function test_photo_policy_does_not_disable_face_liveness_or_leak_to_other_tenants(): void
    {
        [$admin, $employee, $user] = $this->context();
        CompanySetting::where('user_id', $admin->id)->update(['require_face_recognition' => true]);
        $this->actingAs($user)->postJson(route('portal.api.attendances.store'), [
            ...$this->payload($employee), 'check_in_photo' => $this->photo(),
        ])->assertStatus(422);

        [, $otherEmployee, $otherUser] = $this->context(false);
        $this->actingAs($otherUser)->postJson(route('portal.api.attendances.store'), $this->payload($otherEmployee))
            ->assertCreated();
    }

    public function test_employee_cannot_change_admin_photo_setting(): void
    {
        [$admin, , $user] = $this->context();
        $this->actingAs($user)->patch(route('settings.attendance.update'), [
            'missing_clock_out_request_days' => 2,
            'attendance_revision_cutoff_day' => 'end_of_month',
            'require_attendance_photo' => false,
        ])->assertRedirect(route('portal.index'));
        $this->assertTrue(CompanySetting::where('user_id', $admin->id)->first()->require_attendance_photo);
    }
}
