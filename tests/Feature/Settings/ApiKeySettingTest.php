<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ApiKeySettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_admin_can_create_use_and_revoke_third_party_api_key(): void
    {
        $owner = User::factory()->create([
            'role' => 'admin',
            'parent_user_id' => null,
            'phone_verified_at' => now(),
        ]);

        // Create API key via settings endpoint.
        $response = $this->actingAs($owner)
            ->post('/settings/api-keys', [
                'name' => 'Integrasi ERP',
                'expires_at' => today()->addDays(30)->toDateString(),
            ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');
        $response->assertSessionHas('new_api_key');

        $plainToken = session('new_api_key.token');
        $this->assertNotEmpty($plainToken);

        // Listed on settings page without exposing raw token.
        $this->withoutVite()
            ->actingAs($owner)
            ->get('/settings/api-keys')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/api-keys')
                ->has('apiKeys', 1)
                ->where('apiKeys.0.name', 'Integrasi ERP')
                ->where('apiKeys.0.is_expired', false)
            );

        // Key works against existing /api/third-party/v1/company endpoint.
        $this->withHeader('Authorization', "Bearer {$plainToken}")
            ->getJson('/api/third-party/v1/company')
            ->assertOk()
            ->assertJsonPath('success', true);

        // Revoke key via settings endpoint.
        $tokenId = $owner->tokens()->firstOrFail()->id;
        $this->actingAs($owner)
            ->delete("/settings/api-keys/{$tokenId}")
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame(0, $owner->tokens()->count());
    }

    public function test_non_owner_cannot_manage_api_keys(): void
    {
        $owner = User::factory()->create(['role' => 'admin', 'parent_user_id' => null, 'phone_verified_at' => now()]);
        $subAdmin = User::factory()->create(['role' => 'admin_staff', 'parent_user_id' => $owner->id, 'phone_verified_at' => now()]);

        $this->actingAs($subAdmin)->get('/settings/api-keys')->assertForbidden();
        $this->actingAs($subAdmin)->post('/settings/api-keys', ['name' => 'Test'])->assertForbidden();
    }
}
