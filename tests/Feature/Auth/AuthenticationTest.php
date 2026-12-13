<?php

namespace Tests\Feature\Auth;

use App\Models\Employee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\RateLimiter;
use Laravel\Fortify\Features;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered()
    {
        $response = $this->get(route('login'));

        $response->assertOk();
    }

    public function test_users_can_authenticate_using_the_login_screen()
    {
        $user = User::factory()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_portal_users_are_redirected_to_portal_home_after_login(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'email_verified_at' => now(),
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('portal.index', absolute: false));
    }

    public function test_employee_can_login_to_portal_with_nik_and_registered_whatsapp_number(): void
    {
        $owner = User::factory()->create();

        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP001',
            'first_name' => 'Portal',
            'last_name' => 'User',
            'email' => 'portal-user@example.test',
            'phone' => '0812-3456-7890',
        ]);

        $response = $this->post(route('portal.login.authenticate'), [
            'employee_code' => 'emp001',
            'phone' => '0812-3456-7890',
        ]);

        $response->assertRedirect(route('portal.index', absolute: false));
        $this->assertAuthenticated();

        $portalUser = User::query()
            ->where('role', 'user')
            ->where('email', $employee->email)
            ->firstOrFail();

        $this->assertTrue(auth()->user()->is($portalUser));
        $this->assertSame($owner->id, $portalUser->parent_user_id);
        $this->assertSame('6281234567890', $portalUser->phone);
        $this->assertNotNull($portalUser->email_verified_at);
        $this->assertNotNull($portalUser->phone_verified_at);
    }

    public function test_repeat_portal_login_keeps_verification_dates_and_links_employee_without_rewriting_user(): void
    {
        $owner = User::factory()->create();
        $employee = Employee::factory()->create([
            'user_id' => $owner->id, 'employee_code' => 'LOGIN-FAST',
            'email' => 'fast-login@example.test', 'phone' => '081234567891',
        ]);
        $credentials = ['employee_code' => $employee->employee_code, 'phone' => $employee->phone];
        $this->post(route('portal.login.authenticate'), $credentials)->assertRedirect(route('portal.index'));
        $user = auth()->user()->fresh();
        $this->assertSame($employee->id, $user->employee_id);
        $verifiedAt = $user->phone_verified_at->toDateTimeString();
        $updatedAt = $user->updated_at->toDateTimeString();
        $this->post(route('logout'));
        $this->travel(5)->minutes();
        $this->post(route('portal.login.authenticate'), $credentials)->assertRedirect(route('portal.index'));
        $this->assertSame($verifiedAt, auth()->user()->fresh()->phone_verified_at->toDateTimeString());
        $this->assertSame($updatedAt, auth()->user()->fresh()->updated_at->toDateTimeString());
    }

    public function test_linked_portal_user_keeps_identity_when_employee_phone_changes_and_rejects_old_phone(): void
    {
        $owner = User::factory()->create();
        $employee = Employee::factory()->create([
            'user_id' => $owner->id, 'employee_code' => 'LOGIN-PHONE',
            'email' => null, 'phone' => '081234567892',
        ]);
        $this->post(route('portal.login.authenticate'), ['employee_code' => $employee->employee_code, 'phone' => $employee->phone])
            ->assertRedirect(route('portal.index'));
        $portalUserId = auth()->id();
        $this->post(route('logout'));
        $employee->updateQuietly(['phone' => '081234567893']);
        $this->post(route('portal.login.authenticate'), ['employee_code' => $employee->employee_code, 'phone' => '081234567892'])
            ->assertSessionHasErrors('phone');
        $this->assertGuest();
        $this->post(route('portal.login.authenticate'), ['employee_code' => $employee->employee_code, 'phone' => $employee->phone])
            ->assertRedirect(route('portal.index'));
        $this->assertSame($portalUserId, auth()->id());
        $this->assertSame(1, User::query()->where('parent_user_id', $owner->id)->where('employee_id', $employee->id)->count());
    }

    public function test_employee_portal_login_rejects_unmatched_whatsapp_number(): void
    {
        $owner = User::factory()->create();

        Employee::factory()->create([
            'user_id' => $owner->id,
            'employee_code' => 'EMP001',
            'phone' => '081234567890',
        ]);

        $response = $this->from(route('portal.login'))->post(route('portal.login.authenticate'), [
            'employee_code' => 'EMP001',
            'phone' => '081299999999',
        ]);

        $response
            ->assertRedirect(route('portal.login'))
            ->assertSessionHasErrors(['phone']);

        $this->assertGuest();
    }

    public function test_offboarded_employee_portal_user_cannot_login_with_password(): void
    {
        $owner = User::factory()->create();
        $employee = Employee::factory()->create([
            'user_id' => $owner->id,
            'email' => 'offboarded@example.test',
            'is_active' => false,
            'employment_status' => 'resigned',
        ]);
        User::factory()->create([
            'role' => 'user',
            'parent_user_id' => $owner->id,
            'email' => $employee->email,
            'suspended_at' => null,
        ]);

        $this->post(route('login.store'), [
            'email' => $employee->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
    }

    public function test_unactivated_users_are_redirected_to_activation_screen_after_login(): void
    {
        $user = User::factory()->unactivated()->create();

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('activation.notice'));
    }

    public function test_users_with_default_password_prompt_are_redirected_to_password_page(): void
    {
        $user = User::factory()->create([
            'role' => 'user',
            'requires_password_change' => true,
            'parent_user_id' => User::factory()->create()->id,
        ]);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('user-password.edit', ['prompt' => 1]));
    }

    public function test_users_with_two_factor_enabled_are_redirected_to_two_factor_challenge()
    {
        if (! Features::canManageTwoFactorAuthentication()) {
            $this->markTestSkipped('Two-factor authentication is not enabled.');
        }

        Features::twoFactorAuthentication([
            'confirm' => true,
            'confirmPassword' => true,
        ]);

        $user = User::factory()->create();

        $user->forceFill([
            'two_factor_secret' => encrypt('test-secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
            'two_factor_confirmed_at' => now(),
        ])->save();

        $response = $this->post(route('login'), [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response->assertRedirect(route('two-factor.login'));
        $response->assertSessionHas('login.id', $user->id);
        $this->assertGuest();
    }

    public function test_users_can_not_authenticate_with_invalid_password()
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout()
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('logout'));

        $this->assertGuest();
        $response->assertRedirect(route('home'));
    }

    public function test_users_are_rate_limited()
    {
        $user = User::factory()->create();

        RateLimiter::increment(md5('login'.implode('|', [$user->email, '127.0.0.1'])), amount: 5);

        $response = $this->post(route('login.store'), [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $response->assertTooManyRequests();
    }
}
