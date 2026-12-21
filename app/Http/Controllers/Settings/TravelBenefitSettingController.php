<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\CompanySetting;
use App\Models\MedicalBenefitPolicy;
use App\Models\TravelAllowanceRate;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class TravelBenefitSettingController extends Controller
{
    public function edit(Request $request)
    {
        $owner = $request->user()->accountOwnerId();
        $setting = CompanySetting::forAccount($owner)->first();

        return Inertia::render('settings/travel-benefits', [
            'features' => ['business_travel_enabled' => (bool) $setting?->business_travel_enabled, 'medical_benefits_enabled' => (bool) $setting?->medical_benefits_enabled],
            'rates' => TravelAllowanceRate::query()->where('user_id', $owner)->orderBy('city')->get(),
            'policies' => MedicalBenefitPolicy::query()->where('user_id', $owner)->orderBy('category')->latest('id')->get(),
            'categories' => MedicalBenefitPolicy::CATEGORIES,
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate(['business_travel_enabled' => ['required', 'boolean'], 'medical_benefits_enabled' => ['required', 'boolean']]);
        CompanySetting::query()->updateOrCreate(['user_id' => $request->user()->accountOwnerId()], $data);

        return back()->with('success', 'Pengaturan dinas dan benefit diperbarui.');
    }

    public function rate(Request $request)
    {
        $owner = $request->user()->accountOwnerId();
        $data = $request->validate([
            'city' => ['required', 'string', 'max:100'], 'position_level' => ['required', Rule::in(['*', '0', '1', '2', '3', '4', '5'])],
            'daily_amount' => ['required', 'numeric', 'min:0', 'max:999999999999'], 'pocket_amount' => ['required', 'numeric', 'min:0', 'max:999999999999'],
            'is_active' => ['required', 'boolean'],
        ]);
        TravelAllowanceRate::query()->updateOrCreate(['user_id' => $owner, 'city_key' => mb_strtoupper(trim($data['city'])), 'position_level' => $data['position_level']], $data);

        return back()->with('success', 'Tarif dinas disimpan. Pengajuan lama tetap memakai snapshot tarifnya.');
    }

    public function policy(Request $request)
    {
        $owner = $request->user()->accountOwnerId();
        $data = $request->validate([
            'id' => ['nullable', 'integer', Rule::exists('medical_benefit_policies', 'id')->where('user_id', $owner)],
            'name' => ['required', 'string', 'max:150'], 'category' => ['required', Rule::in(array_keys(MedicalBenefitPolicy::CATEGORIES))],
            'position_level' => ['required', Rule::in(['*', '0', '1', '2', '3', '4', '5'])],
            'ptkp_category' => ['required', Rule::in(['*', 'TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'])],
            'min_dependents' => ['required', 'integer', 'min:0', 'max:20'], 'max_dependents' => ['required', 'integer', 'gte:min_dependents', 'max:20'],
            'annual_limit' => ['required', 'numeric', 'min:0', 'max:999999999999'], 'covers_dependents' => ['required', 'boolean'], 'is_active' => ['required', 'boolean'],
        ]);
        $id = $data['id'] ?? null;
        unset($data['id']);
        if ($id) {
            $policy = MedicalBenefitPolicy::query()->where('user_id', $owner)->findOrFail($id);
            if (\App\Models\ReimbursementRequest::query()->where('user_id', $owner)->where('medical_benefit_policy_id', $id)->exists()) {
                foreach (['category', 'position_level', 'ptkp_category', 'min_dependents', 'max_dependents', 'covers_dependents'] as $field) {
                    if ($field === 'covers_dependents' ? (bool) $policy->$field !== (bool) $data[$field] : (string) $policy->$field !== (string) $data[$field]) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['policy' => 'Kriteria aturan yang sudah dipakai klaim tidak dapat diganti. Buat aturan baru untuk kriteria berbeda; plafon dan status aktif masih dapat diperbarui.']);
                    }
                }
            }
            MedicalBenefitPolicy::query()->where('user_id', $owner)->findOrFail($id)->update($data);
        } else {
            MedicalBenefitPolicy::query()->create($data + ['user_id' => $owner]);
        }

        return back()->with('success', 'Aturan plafon disimpan.');
    }
}
