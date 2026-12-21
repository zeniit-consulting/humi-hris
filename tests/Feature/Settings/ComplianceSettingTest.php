<?php

namespace Tests\Feature\Settings;

use App\Models\CompanySetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class ComplianceSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_and_update_compliance_settings_with_encrypted_api_key(): void
    {
        $admin = User::factory()->create([
            'role' => 'admin',
            'phone_verified_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get('/settings/compliance')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('settings/compliance')
                ->where('compliance.special_leave_enabled', false)
                ->where('compliance.bpjs_jkp_wage_cap', 5000000)
                ->where('compliance.bpjs_jp_retirement_age', 59)
                ->where('compliance.has_pjap_api_key', false)
            );

        $rules = CompanySetting::DEFAULT_SPECIAL_LEAVE_RULES;
        $rules['marriage']['days'] = 4;

        $this->actingAs($admin)
            ->patch('/settings/compliance', [
                'special_leave_enabled' => true,
                'special_leave_rules' => $rules,
                'policy_acknowledgement_enabled' => true,
                'policy_require_acknowledgement' => true,
                'wlkp_export_enabled' => true,
                'coretax_xml_export_enabled' => true,
                'pjap_enabled' => true,
                'pjap_provider' => 'klikpajak',
                'pjap_api_url' => 'https://api.klikpajak.example.com',
                'pjap_api_key' => 'secret-pjap-key-123',
                'tax_opening_history_enabled' => true,
                'bpjs_jkp_enabled' => true,
                'bpjs_jkp_wage_cap' => 5000000,
                'bpjs_min_wage_floor' => 5396761,
                'bpjs_jp_retirement_age' => 59,
                'document_expiry_reminder_enabled' => true,
                'document_expiry_reminder_days' => 45,
                'document_expiry_types' => ['ktp', 'sim', 'kitas_rptka'],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $setting = CompanySetting::forAccount($admin->id)->firstOrFail();
        $this->assertTrue($setting->special_leave_enabled);
        $this->assertSame(4, $setting->special_leave_rules['marriage']['days']);
        $this->assertTrue($setting->policy_acknowledgement_enabled);
        $this->assertTrue($setting->policy_require_acknowledgement);
        $this->assertTrue($setting->wlkp_export_enabled);
        $this->assertTrue($setting->coretax_xml_export_enabled);
        $this->assertTrue($setting->pjap_enabled);
        $this->assertSame('klikpajak', $setting->pjap_provider);
        $this->assertSame('secret-pjap-key-123', $setting->pjap_api_key);
        $this->assertTrue($setting->tax_opening_history_enabled);
        $this->assertTrue($setting->bpjs_jkp_enabled);
        $this->assertEquals(5396761, $setting->bpjs_min_wage_floor);
        $this->assertSame(59, $setting->bpjs_jp_retirement_age);
        $this->assertTrue($setting->document_expiry_reminder_enabled);
        $this->assertSame(45, $setting->document_expiry_reminder_days);
        $this->assertSame(['ktp', 'sim', 'kitas_rptka'], $setting->document_expiry_types);

        // Blank api key preserves saved key.
        $this->actingAs($admin)
            ->patch('/settings/compliance', [
                'special_leave_enabled' => true,
                'special_leave_rules' => $rules,
                'policy_acknowledgement_enabled' => true,
                'policy_require_acknowledgement' => true,
                'wlkp_export_enabled' => true,
                'coretax_xml_export_enabled' => true,
                'pjap_enabled' => true,
                'pjap_provider' => 'klikpajak',
                'pjap_api_url' => 'https://api.klikpajak.example.com',
                'pjap_api_key' => '',
                'tax_opening_history_enabled' => true,
                'bpjs_jkp_enabled' => true,
                'bpjs_jkp_wage_cap' => 5000000,
                'bpjs_min_wage_floor' => 5396761,
                'bpjs_jp_retirement_age' => 59,
                'document_expiry_reminder_enabled' => true,
                'document_expiry_reminder_days' => 45,
                'document_expiry_types' => ['ktp', 'sim', 'kitas_rptka'],
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertSame('secret-pjap-key-123', $setting->fresh()->pjap_api_key);
    }
}
