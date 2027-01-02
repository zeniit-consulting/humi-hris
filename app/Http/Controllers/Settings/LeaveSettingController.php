<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class LeaveSettingController extends Controller
{
    public function edit(Request $request): Response
    {
        $setting = $this->settingFor($request);

        return Inertia::render('settings/leave', [
            'settings' => [
                'allowed_leave_types' => $setting->allowed_leave_types ?? CompanySetting::DEFAULT_LEAVE_TYPES,
                'leave_form_signer_name' => $setting->leave_form_signer_name ?? '',
                'leave_form_signer_position' => $setting->leave_form_signer_position ?: 'Direktur Utama',
            ],
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'allowed_leave_types' => ['required', 'array', 'min:1'],
            'allowed_leave_types.*' => ['string', 'in:annual,sick,unpaid,other'],
            'leave_form_signer_name' => ['nullable', 'string', 'max:150'],
            'leave_form_signer_position' => ['nullable', 'string', 'max:150'],
        ]);

        $signerName = trim((string) ($validated['leave_form_signer_name'] ?? ''));
        $signerPosition = trim((string) ($validated['leave_form_signer_position'] ?? ''));

        $this->settingFor($request)->update([
            'allowed_leave_types' => array_values(array_unique($validated['allowed_leave_types'])),
            'leave_form_signer_name' => $signerName !== '' ? $signerName : null,
            'leave_form_signer_position' => $signerPosition !== '' ? $signerPosition : 'Direktur Utama',
        ]);

        return back()->with('status', 'Pengaturan cuti berhasil disimpan.');
    }

    private function settingFor(Request $request): CompanySetting
    {
        return CompanySetting::query()->firstOrCreate(
            ['user_id' => $request->user()->accountOwnerId()],
            ['name' => $request->user()->name],
        );
    }
}
