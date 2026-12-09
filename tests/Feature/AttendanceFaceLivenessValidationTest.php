<?php

namespace Tests\Feature;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAttendance;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceFaceLivenessValidationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('r2');
    }

    private function createPortalUserWithPolicy(bool $requireFaceRecognition, ?array $faceEmbedding = null): array
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $employee = Employee::factory()->create([
            'user_id' => $admin->id,
            'is_wfa' => true,
            'face_embedding' => $faceEmbedding,
        ]);
        $portalUser = User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $admin->id,
            'employee_id' => $employee->id,
            'email' => $employee->email,
        ]);

        CompanySetting::query()->create([
            'user_id' => $admin->id,
            'attendance_mode' => 'wfa',
            'require_face_recognition' => $requireFaceRecognition,
        ]);

        return [$admin, $employee, $portalUser];
    }

    private function generateValidPhotoBase64(): string
    {
        $im = imagecreatetruecolor(200, 200);
        $bg = imagecolorallocate($im, 220, 180, 140);
        imagefilledrectangle($im, 0, 0, 200, 200, $bg);
        $fg = imagecolorallocate($im, 40, 80, 180);
        imagefilledellipse($im, 100, 100, 80, 100, $fg);

        ob_start();
        imagejpeg($im);
        $binary = ob_get_clean();
        imagedestroy($im);

        return 'data:image/jpeg;base64,'.base64_encode($binary);
    }

    /**
     * @return list<float>
     */
    private function descriptorWithValue(float $value): array
    {
        return array_fill(0, 128, $value);
    }

    public function test_issue_liveness_challenge_returns_token_and_target_blinks(): void
    {
        [, , $portalUser] = $this->createPortalUserWithPolicy(true);

        $response = $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.liveness-challenge'))
            ->assertOk()
            ->assertJsonPath('success', true);

        $token = $response->json('data.token');
        $targetBlinks = $response->json('data.target_blinks');

        $this->assertIsString($token);
        $this->assertGreaterThanOrEqual(32, strlen($token));
        $this->assertGreaterThanOrEqual(1, $targetBlinks);
        $this->assertLessThanOrEqual(3, $targetBlinks);
    }

    public function test_mobile_api_can_issue_liveness_challenge_with_bearer_token(): void
    {
        [, , $portalUser] = $this->createPortalUserWithPolicy(true);
        $bearerToken = $portalUser->createToken('mobile-test', ['mobile'])->plainTextToken;

        $this->withToken($bearerToken)
            ->postJson(route('mobile.v1.attendances.liveness-challenge'))
            ->assertOk()
            ->assertJsonPath('success', true);
    }

    public function test_check_in_requires_photo_and_liveness_when_policy_enabled(): void
    {
        Storage::fake('public');
        [, $employee, $portalUser] = $this->createPortalUserWithPolicy(true);

        // Missing photo
        $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Valid photo but missing liveness token
        $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
                'check_in_photo' => $this->generateValidPhotoBase64(),
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Forged liveness token
        $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
                'check_in_photo' => $this->generateValidPhotoBase64(),
                'liveness_token' => 'forged-token',
                'liveness_blinks' => 3,
                'liveness_duration_ms' => 1500,
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);
    }

    public function test_check_in_rejects_insufficient_blinks_or_unrealistic_duration(): void
    {
        Storage::fake('public');
        [, $employee, $portalUser] = $this->createPortalUserWithPolicy(true);

        $challenge = $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.liveness-challenge'))
            ->assertOk()
            ->json('data');

        // Duration too fast (< 60ms * target)
        $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
                'check_in_photo' => $this->generateValidPhotoBase64(),
                'liveness_token' => $challenge['token'],
                'liveness_blinks' => $challenge['target_blinks'],
                'liveness_duration_ms' => 10,
            ])
            ->assertStatus(422);

        // Reusing the consumed token must fail
        $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
                'check_in_photo' => $this->generateValidPhotoBase64(),
                'liveness_token' => $challenge['token'],
                'liveness_blinks' => $challenge['target_blinks'],
                'liveness_duration_ms' => 2000,
            ])
            ->assertStatus(422);
    }

    public function test_check_in_verifies_face_descriptor_and_blocks_tampered_similarity_score(): void
    {
        Storage::fake('public');
        $masterDescriptor = $this->descriptorWithValue(0.10);
        [, $employee, $portalUser] = $this->createPortalUserWithPolicy(true, $masterDescriptor);

        // Mismatched descriptor (Euclidean distance = sqrt(128 * 0.2^2) ~= 2.26 > 0.52) even with fake score 0.99
        $challenge1 = $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.liveness-challenge'))
            ->assertOk()
            ->json('data');

        $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
                'check_in_photo' => $this->generateValidPhotoBase64(),
                'liveness_token' => $challenge1['token'],
                'liveness_blinks' => $challenge1['target_blinks'],
                'liveness_duration_ms' => 1500,
                'face_similarity_score' => 0.99,
                'face_descriptor' => $this->descriptorWithValue(0.30),
            ])
            ->assertStatus(422)
            ->assertJsonPath('success', false);

        // Missing descriptor & low similarity score
        $challenge2 = $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.liveness-challenge'))
            ->assertOk()
            ->json('data');

        $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
                'check_in_photo' => $this->generateValidPhotoBase64(),
                'liveness_token' => $challenge2['token'],
                'liveness_blinks' => $challenge2['target_blinks'],
                'liveness_duration_ms' => 1500,
                'face_similarity_score' => 0.30,
            ])
            ->assertStatus(422);

        // Valid matching descriptor (distance = sqrt(128 * 0.01^2) ~= 0.113 <= 0.52)
        $challenge3 = $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.liveness-challenge'))
            ->assertOk()
            ->json('data');

        $response = $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
                'check_in_photo' => $this->generateValidPhotoBase64(),
                'liveness_token' => $challenge3['token'],
                'liveness_blinks' => $challenge3['target_blinks'],
                'liveness_duration_ms' => 1500,
                'face_similarity_score' => 0.50,
                'face_descriptor' => $this->descriptorWithValue(0.11),
            ])
            ->assertStatus(201);

        $attendance = EmployeeAttendance::query()->where('employee_id', $employee->id)->firstOrFail();
        $this->assertNotNull($attendance->check_in_photo_url);
        // Server recomputes authoritative similarity score from descriptor (~0.89)
        $this->assertEqualsWithDelta(0.89, (float) $attendance->face_similarity_score, 0.02);
        $this->assertEqualsWithDelta(0.89, (float) $response->json('data.face_similarity_score'), 0.02);
    }

    public function test_clock_out_also_enforces_photo_liveness_and_face_match(): void
    {
        Storage::fake('public');
        $masterDescriptor = $this->descriptorWithValue(0.20);
        [$admin, $employee, $portalUser] = $this->createPortalUserWithPolicy(true, $masterDescriptor);

        $today = today()->toDateString();
        $attendance = EmployeeAttendance::query()->create([
            'user_id' => $admin->id,
            'employee_id' => $employee->id,
            'attendance_date' => $today,
            'status' => 'present',
            'check_in_at' => "{$today} 08:00:00",
        ]);

        // Clock-out without photo/liveness fails
        $this->actingAs($portalUser)
            ->putJson(route('portal.api.attendances.update', $attendance), [
                'employee_id' => $employee->id,
                'attendance_date' => $today,
                'status' => 'present',
                'check_in_at' => "{$today}T08:00:00",
                'check_out_at' => "{$today}T17:00:00",
            ])
            ->assertStatus(422);

        // Clock-out with valid challenge, photo, and matching descriptor succeeds
        $challenge = $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.liveness-challenge'))
            ->assertOk()
            ->json('data');

        $this->actingAs($portalUser)
            ->putJson(route('portal.api.attendances.update', $attendance), [
                'employee_id' => $employee->id,
                'attendance_date' => $today,
                'status' => 'present',
                'check_in_at' => "{$today}T08:00:00",
                'check_out_at' => "{$today}T17:00:00",
                'check_out_photo' => $this->generateValidPhotoBase64(),
                'liveness_token' => $challenge['token'],
                'liveness_blinks' => $challenge['target_blinks'],
                'liveness_duration_ms' => 1200,
                'face_descriptor' => $this->descriptorWithValue(0.20),
            ])
            ->assertOk();

        $attendance->refresh();
        $this->assertNotNull($attendance->check_out_at);
        $this->assertNotNull($attendance->check_out_photo_url);
        $this->assertEquals(1.0, (float) $attendance->face_similarity_score);
    }

    public function test_check_in_succeeds_without_liveness_when_policy_disabled(): void
    {
        [, $employee, $portalUser] = $this->createPortalUserWithPolicy(false);

        $this->actingAs($portalUser)
            ->postJson(route('portal.api.attendances.store'), [
                'employee_id' => $employee->id,
                'attendance_date' => '2026-10-05',
                'status' => 'present',
                'check_in_at' => '2026-10-05T08:00:00',
            ])
            ->assertStatus(201);
    }
}
