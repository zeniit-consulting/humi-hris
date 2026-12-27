<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Http\Requests\Settings\PayrollSettingUpdateRequest;
use App\Models\CompanySetting;
use App\Support\PayrollCutoffPeriod;
use App\Support\TieredMinuteCalculator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PayrollSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        return $this->renderSettingsPage($request, 'settings/payroll');
    }

    public function editOvertime(Request $request): Response
    {
        return $this->renderSettingsPage($request, 'settings/overtime');
    }

    public function update(PayrollSettingUpdateRequest $request): RedirectResponse
    {
        $this->persistSettings($request);

        return to_route('settings.payroll.edit')->with('success', 'Pengaturan payroll dan lembur berhasil diperbarui.');
    }

    public function updateOvertime(PayrollSettingUpdateRequest $request): RedirectResponse
    {
        $this->persistSettings($request);

        return to_route('settings.overtime.edit')->with('success', 'Pengaturan lembur berhasil diperbarui.');
    }

    private function renderSettingsPage(Request $request, string $component): Response
    {
        $ownerId = $request->user()->accountOwnerId();
        $setting = $this->settingFor($request);

        $positions = \App\Models\Position::query()
            ->where('user_id', $ownerId)
            ->orderBy('level')
            ->orderBy('name')
            ->get(['id', 'code', 'name'])
            ->map(fn ($p) => [
                'id' => $p->id,
                'code' => $p->code,
                'name' => $p->name,
            ])
            ->values();

        return Inertia::render($component, [
            'positions' => $positions,
            'publicHolidayDates' => PayrollCutoffPeriod::publicHolidayDatesForSetting($setting),
            'settings' => [
                'active_working_days' => $setting->active_working_days ?? 22,
                'payslip_template' => (string) ($setting->payslip_template ?? 'default'),
                'daily_allowance_half_pay_enabled' => (bool) $setting->daily_allowance_half_pay_enabled,
                'daily_allowance_late_hours' => (float) ($setting->daily_allowance_late_hours ?? 2),
                'daily_allowance_early_hours' => (float) ($setting->daily_allowance_early_hours ?? 2),
                'daily_allowance_half_pay_names' => $setting->daily_allowance_half_pay_names ?? ['Tunjangan Makan', 'Tunjangan Transport'],
                'company_saving_enabled' => (bool) ($setting->company_saving_enabled ?? false),
                'company_saving_label' => (string) ($setting->company_saving_label ?: 'Tabungan Perusahaan'),
                'company_saving_employee_amount' => (float) ($setting->company_saving_employee_amount ?? 0),
                'company_saving_company_amount' => (float) ($setting->company_saving_company_amount ?? 0),
                'company_saving_min_balance' => (float) ($setting->company_saving_min_balance ?? 0),
                'company_saving_disbursement_period' => (string) ($setting->company_saving_disbursement_period ?? 'end_of_year'),
                'company_saving_resign_amount' => (float) ($setting->company_saving_resign_amount ?? 0),
                'working_days_type' => (string) ($setting->working_days_type ?? 'fixed'),
                'payroll_cutoff_day' => (string) ($setting->payroll_cutoff_day ?? 'end_of_month'),
                'payroll_period_start_day' => $setting->payroll_period_start_day ? (string) $setting->payroll_period_start_day : null,
                'payroll_cutoff_anchor_date' => $setting->payroll_cutoff_anchor_date?->toDateString(),
                'payroll_cutoff_working_days' => (int) ($setting->payroll_cutoff_working_days ?? $setting->active_working_days ?? PayrollCutoffPeriod::DEFAULT_WORKING_DAYS),
                'payroll_cutoff_workweek' => (string) ($setting->payroll_cutoff_workweek ?? ($setting->working_days_type === '6_days' ? '6_days' : PayrollCutoffPeriod::DEFAULT_WORKWEEK)),
                'payroll_cutoff_skip_holidays' => (bool) ($setting->payroll_cutoff_skip_holidays ?? true),
                'use_scheduled_daily_payroll' => (bool) ($setting->use_scheduled_daily_payroll ?? false),
                'auto_deduct_leave_for_missing_checkout' => (bool) ($setting->auto_deduct_leave_for_missing_checkout ?? false),
                'overtime_calculation_mode' => $setting->overtime_calculation_mode ?? 'hourly',
                'overtime_rate_type' => $setting->overtime_rate_type ?? 'formula',
                'overtime_fixed_rate_per_hour' => $setting->overtime_fixed_rate_per_hour !== null ? (float) $setting->overtime_fixed_rate_per_hour : null,
                'overtime_minute_tiers' => $setting->overtime_minute_tiers ?? [
                    ['from_minute' => 10, 'to_minute' => 30, 'nominal' => 15000, 'description' => 'Lembur 10-30 menit'],
                    ['from_minute' => 31, 'to_minute' => 60, 'nominal' => 30000, 'description' => 'Lembur 31-60 menit'],
                    ['from_minute' => 61, 'to_minute' => 90, 'nominal' => 50000, 'description' => 'Lembur 61-90 menit'],
                ],
                'overtime_threshold_hours' => $setting->overtime_threshold_hours ?? 8,
                'overtime_hour_divisor' => $setting->overtime_hour_divisor ?? 173,
                'overtime_multiplier_hour1' => $setting->overtime_multiplier_hour1 ?? 1.5,
                'overtime_multiplier_subsequent' => $setting->overtime_multiplier_subsequent ?? 2.0,
                'overtime_events' => $setting->overtime_events ?? [],
                'auto_overtime_from_attendance' => (bool) ($setting->auto_overtime_from_attendance ?? false),
                'auto_overtime_min_minutes' => $setting->auto_overtime_min_minutes ?? 30,
                'overtime_prompt_enabled' => (bool) ($setting->overtime_prompt_enabled ?? true),
                'overtime_prompt_after_minutes' => (int) ($setting->overtime_prompt_after_minutes ?? 0),
                'kasbon_max_salary_percentage' => $setting->kasbon_max_salary_percentage !== null ? (float) $setting->kasbon_max_salary_percentage : 50.0,
                'kasbon_limit_source' => (string) ($setting->kasbon_limit_source ?? 'salary_percentage'),
                'kasbon_max_installments' => (int) ($setting->kasbon_max_installments ?? 12),
                'bpjs_kesehatan_enabled' => (bool) ($setting->bpjs_kesehatan_enabled ?? true),
                'bpjs_ketenagakerjaan_enabled' => (bool) ($setting->bpjs_ketenagakerjaan_enabled ?? true),
                'bpjs_jkk_enabled' => (bool) ($setting->bpjs_jkk_enabled ?? true),
                'bpjs_jkm_enabled' => (bool) ($setting->bpjs_jkm_enabled ?? true),
                'bpjs_jht_enabled' => (bool) ($setting->bpjs_jht_enabled ?? true),
                'bpjs_jp_enabled' => (bool) ($setting->bpjs_jp_enabled ?? true),
                'bpjs_kesehatan_default_class' => (string) ($setting->bpjs_kesehatan_default_class ?? 'I'),
                'private_insurance_enabled' => (bool) ($setting->private_insurance_enabled ?? false),
                'private_insurance_name' => (string) ($setting->private_insurance_name ?? ''),
                'private_insurance_nominal' => (float) ($setting->private_insurance_nominal ?? 0),
                'bpjs_kesehatan_wage_cap' => (float) ($setting->bpjs_kesehatan_wage_cap ?? 12000000),
                'bpjs_jp_wage_cap' => (float) ($setting->bpjs_jp_wage_cap ?? 11086300),
                'bpjs_jkk_rate' => (float) ($setting->bpjs_jkk_rate ?? 0.240),
            ],
        ]);
    }

    private function persistSettings(PayrollSettingUpdateRequest $request): void
    {
        $validated = $request->validated();
        if (isset($validated['payroll_cutoff_day'])) {
            $validated['attendance_revision_cutoff_day'] = $validated['payroll_cutoff_day'];

            if (
                $validated['payroll_cutoff_day'] === 'end_of_month'
                || PayrollCutoffPeriod::isWorkingDaysMode($validated['payroll_cutoff_day'])
                || PayrollCutoffPeriod::parseEndOfMonthOffset($validated['payroll_cutoff_day']) !== null
            ) {
                $validated['payroll_period_start_day'] = null;
            }

            if (PayrollCutoffPeriod::isWorkingDaysMode($validated['payroll_cutoff_day'])) {
                $validated['payroll_cutoff_workweek'] = $validated['payroll_cutoff_workweek'] ?? PayrollCutoffPeriod::DEFAULT_WORKWEEK;
                $validated['payroll_cutoff_skip_holidays'] = (bool) ($validated['payroll_cutoff_skip_holidays'] ?? true);
            }
        }

        if (isset($validated['overtime_minute_tiers']) && is_array($validated['overtime_minute_tiers'])) {
            $validated['overtime_minute_tiers'] = TieredMinuteCalculator::sanitize(
                $validated['overtime_minute_tiers'],
                amountKey: 'nominal',
            );
        }

        $effectiveSavingEnabled = array_key_exists('company_saving_enabled', $validated)
            ? (bool) $validated['company_saving_enabled']
            : (bool) ($this->settingFor($request)->company_saving_enabled ?? false);

        if (! $effectiveSavingEnabled && ($validated['kasbon_limit_source'] ?? null) === 'company_saving') {
            $validated['kasbon_limit_source'] = 'salary_percentage';
        }

        $this->settingFor($request)->update($validated);
    }

    private function settingFor(Request $request): CompanySetting
    {
        return CompanySetting::query()->firstOrCreate(
            ['user_id' => $request->user()->accountOwnerId()],
            ['name' => 'Perusahaan'],
        );
    }
}
