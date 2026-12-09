<?php

namespace Tests\Feature\Settings;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PayrollSettingTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_update_payroll_cutoff_settings(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 22,
                'payroll_cutoff_day' => '25',
                'auto_deduct_leave_for_missing_checkout' => false,
            ])
            ->assertRedirect(route('settings.payroll.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_settings', [
            'user_id' => $user->id,
            'active_working_days' => 22,
            'payroll_cutoff_day' => '25',
        ]);
    }

    public function test_payroll_settings_only_accept_valid_cutoff_values(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 22,
                'payroll_cutoff_day' => '32',
                'auto_deduct_leave_for_missing_checkout' => false,
            ])
            ->assertSessionHasErrors('payroll_cutoff_day');
    }

    public function test_admin_can_update_working_days_type_setting(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 20,
                'working_days_type' => '5_days',
                'payroll_cutoff_day' => 'end_of_month',
                'auto_deduct_leave_for_missing_checkout' => false,
            ])
            ->assertRedirect(route('settings.payroll.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_settings', [
            'user_id' => $user->id,
            'active_working_days' => 20,
            'working_days_type' => '5_days',
        ]);
    }

    public function test_payroll_settings_validates_working_days_type(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 22,
                'working_days_type' => 'invalid_type',
                'payroll_cutoff_day' => 'end_of_month',
                'auto_deduct_leave_for_missing_checkout' => false,
            ])
            ->assertSessionHasErrors('working_days_type');
    }

    public function test_admin_can_configure_dynamic_end_of_month_offset_cutoff(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 22,
                'payroll_cutoff_day' => 'eom_minus_3',
                'payroll_period_start_day' => '25',
                'auto_deduct_leave_for_missing_checkout' => false,
            ])
            ->assertRedirect(route('settings.payroll.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_settings', [
            'user_id' => $user->id,
            'payroll_cutoff_day' => 'eom_minus_3',
            'attendance_revision_cutoff_day' => 'eom_minus_3',
            'payroll_period_start_day' => null,
        ]);

        $this->actingAs($user)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 22,
                'payroll_cutoff_day' => 'eom_minus_16',
                'auto_deduct_leave_for_missing_checkout' => false,
            ])
            ->assertSessionHasErrors('payroll_cutoff_day');
    }

    public function test_admin_can_configure_working_days_anchor_cutoff(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 22,
                'payroll_cutoff_day' => 'working_days',
                'payroll_cutoff_anchor_date' => '2026-11-27',
                'payroll_cutoff_working_days' => 22,
                'payroll_cutoff_workweek' => '5_days',
                'payroll_cutoff_skip_holidays' => true,
                'auto_deduct_leave_for_missing_checkout' => false,
            ])
            ->assertRedirect(route('settings.payroll.edit'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('company_settings', [
            'user_id' => $user->id,
            'payroll_cutoff_day' => 'working_days',
            'attendance_revision_cutoff_day' => 'working_days',
            'payroll_period_start_day' => null,
            'payroll_cutoff_working_days' => 22,
            'payroll_cutoff_workweek' => '5_days',
            'payroll_cutoff_skip_holidays' => true,
        ]);

        $this->actingAs($user)
            ->patch(route('settings.payroll.update'), [
                'active_working_days' => 22,
                'payroll_cutoff_day' => 'working_days',
                'auto_deduct_leave_for_missing_checkout' => false,
            ])
            ->assertSessionHasErrors([
                'payroll_cutoff_anchor_date',
                'payroll_cutoff_working_days',
            ]);
    }
}
