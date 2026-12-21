<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class ComplianceSettingController extends Controller
{
    public const array DOCUMENT_EXPIRY_OPTIONS = [
        'ktp' => 'KTP / Identitas',
        'sim' => 'SIM',
        'str_sip' => 'STR / SIP',
        'kitas_rptka' => 'KITAS / RPTKA',
    ];

    public const array PJAP_PROVIDERS = [
        'klikpajak' => 'Mekari Klikpajak',
        'onlinepajak' => 'OnlinePajak',
        'pajakku' => 'Pajakku',
        'sipajak' => 'SiPajak',
        'custom' => 'PJAP Lainnya (Custom API)',
    ];

    public function edit(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();
        $setting = CompanySetting::query()->firstOrCreate(
            ['user_id' => $ownerId],
            ['name' => $request->user()->company_name ?: 'Perusahaan'],
        );

        $savedRules = is_array($setting->special_leave_rules) ? $setting->special_leave_rules : [];
        $mergedRules = [];
        foreach (CompanySetting::DEFAULT_SPECIAL_LEAVE_RULES as $key => $default) {
            $row = $savedRules[$key] ?? [];
            $mergedRules[$key] = [
                'label' => $default['label'],
                'days' => (int) ($row['days'] ?? $default['days']),
                'require_attachment' => (bool) ($row['require_attachment'] ?? $default['require_attachment']),
            ];
        }

        return Inertia::render('settings/compliance', [
            'compliance' => [
                'special_leave_enabled' => (bool) $setting->special_leave_enabled,
                'special_leave_rules' => $mergedRules,
                'policy_acknowledgement_enabled' => (bool) $setting->policy_acknowledgement_enabled,
                'policy_require_acknowledgement' => (bool) $setting->policy_require_acknowledgement,
                'wlkp_export_enabled' => (bool) $setting->wlkp_export_enabled,
                'coretax_xml_export_enabled' => (bool) $setting->coretax_xml_export_enabled,
                'pjap_enabled' => (bool) $setting->pjap_enabled,
                'pjap_provider' => (string) ($setting->pjap_provider ?? ''),
                'pjap_api_url' => (string) ($setting->pjap_api_url ?? ''),
                'has_pjap_api_key' => filled($setting->pjap_api_key),
                'tax_opening_history_enabled' => (bool) $setting->tax_opening_history_enabled,
                'bpjs_jkp_enabled' => (bool) $setting->bpjs_jkp_enabled,
                'bpjs_jkp_wage_cap' => (float) ($setting->bpjs_jkp_wage_cap ?? 5000000),
                'bpjs_min_wage_floor' => $setting->bpjs_min_wage_floor !== null ? (float) $setting->bpjs_min_wage_floor : '',
                'bpjs_jp_retirement_age' => (int) ($setting->bpjs_jp_retirement_age ?? 59),
                'document_expiry_reminder_enabled' => (bool) $setting->document_expiry_reminder_enabled,
                'document_expiry_reminder_days' => (int) ($setting->document_expiry_reminder_days ?? 30),
                'document_expiry_types' => is_array($setting->document_expiry_types)
                    ? $setting->document_expiry_types
                    : CompanySetting::DEFAULT_DOCUMENT_EXPIRY_TYPES,
            ],
            'documentExpiryOptions' => self::DOCUMENT_EXPIRY_OPTIONS,
            'pjapProviders' => self::PJAP_PROVIDERS,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $setting = CompanySetting::query()->firstOrCreate(
            ['user_id' => $ownerId],
            ['name' => $request->user()->company_name ?: 'Perusahaan'],
        );

        $validated = $request->validate([
            'special_leave_enabled' => ['required', 'boolean'],
            'special_leave_rules' => ['required', 'array'],
            'special_leave_rules.*.days' => ['required', 'integer', 'min:1', 'max:365'],
            'special_leave_rules.*.require_attachment' => ['required', 'boolean'],
            'policy_acknowledgement_enabled' => ['required', 'boolean'],
            'policy_require_acknowledgement' => ['required', 'boolean'],
            'wlkp_export_enabled' => ['required', 'boolean'],
            'coretax_xml_export_enabled' => ['required', 'boolean'],
            'pjap_enabled' => ['required', 'boolean'],
            'pjap_provider' => ['nullable', 'string', Rule::in(array_keys(self::PJAP_PROVIDERS))],
            'pjap_api_url' => ['nullable', 'url', 'max:255'],
            'pjap_api_key' => ['nullable', 'string', 'max:1000'],
            'clear_pjap_api_key' => ['nullable', 'boolean'],
            'tax_opening_history_enabled' => ['required', 'boolean'],
            'bpjs_jkp_enabled' => ['required', 'boolean'],
            'bpjs_jkp_wage_cap' => ['required', 'numeric', 'min:0'],
            'bpjs_min_wage_floor' => ['nullable', 'numeric', 'min:0'],
            'bpjs_jp_retirement_age' => ['required', 'integer', 'min:50', 'max:70'],
            'document_expiry_reminder_enabled' => ['required', 'boolean'],
            'document_expiry_reminder_days' => ['required', 'integer', 'min:1', 'max:365'],
            'document_expiry_types' => ['array'],
            'document_expiry_types.*' => ['string', Rule::in(array_keys(self::DOCUMENT_EXPIRY_OPTIONS))],
        ]);

        $normalizedRules = [];
        foreach (CompanySetting::DEFAULT_SPECIAL_LEAVE_RULES as $key => $default) {
            $input = $validated['special_leave_rules'][$key] ?? [];
            $normalizedRules[$key] = [
                'label' => $default['label'],
                'days' => (int) ($input['days'] ?? $default['days']),
                'require_attachment' => (bool) ($input['require_attachment'] ?? $default['require_attachment']),
            ];
        }

        $payload = [
            'special_leave_enabled' => (bool) $validated['special_leave_enabled'],
            'special_leave_rules' => $normalizedRules,
            'policy_acknowledgement_enabled' => (bool) $validated['policy_acknowledgement_enabled'],
            'policy_require_acknowledgement' => (bool) $validated['policy_require_acknowledgement'],
            'wlkp_export_enabled' => (bool) $validated['wlkp_export_enabled'],
            'coretax_xml_export_enabled' => (bool) $validated['coretax_xml_export_enabled'],
            'pjap_enabled' => (bool) $validated['pjap_enabled'],
            'pjap_provider' => $validated['pjap_provider'] ?: null,
            'pjap_api_url' => $validated['pjap_api_url'] ?: null,
            'tax_opening_history_enabled' => (bool) $validated['tax_opening_history_enabled'],
            'bpjs_jkp_enabled' => (bool) $validated['bpjs_jkp_enabled'],
            'bpjs_jkp_wage_cap' => round((float) $validated['bpjs_jkp_wage_cap'], 2),
            'bpjs_min_wage_floor' => $validated['bpjs_min_wage_floor'] !== null && $validated['bpjs_min_wage_floor'] !== ''
                ? round((float) $validated['bpjs_min_wage_floor'], 2)
                : null,
            'bpjs_jp_retirement_age' => (int) $validated['bpjs_jp_retirement_age'],
            'document_expiry_reminder_enabled' => (bool) $validated['document_expiry_reminder_enabled'],
            'document_expiry_reminder_days' => (int) $validated['document_expiry_reminder_days'],
            'document_expiry_types' => array_values(array_unique($validated['document_expiry_types'] ?? [])),
        ];

        if (! empty($validated['clear_pjap_api_key'])) {
            $payload['pjap_api_key'] = null;
        } elseif (filled($validated['pjap_api_key'] ?? null)) {
            $payload['pjap_api_key'] = trim((string) $validated['pjap_api_key']);
        }

        $setting->update($payload);

        return back()->with('success', 'Pengaturan kepatuhan & regulasi berhasil disimpan.');
    }
}
