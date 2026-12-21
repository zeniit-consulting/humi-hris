<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\MedicalBenefitPolicy;
use App\Models\ReimbursementRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class MedicalBenefitService
{
    public function enabled(int $ownerId): bool
    {
        return (bool) CompanySetting::forAccount($ownerId)->value('medical_benefits_enabled');
    }

    public function policy(Employee $employee, string $category): ?MedicalBenefitPolicy
    {
        $employee->loadMissing('position');
        $level = (string) $employee->position?->level;
        $ptkp = strtoupper((string) $employee->ptkp_category);
        $dependents = preg_match('/^[A-Z]+\/(\d)$/', $ptkp, $matches) ? (int) $matches[1] : (int) $employee->children_count;

        return MedicalBenefitPolicy::query()->where('user_id', $employee->user_id)->where('category', $category)->where('is_active', true)
            ->whereIn('position_level', ['*', $level])->whereIn('ptkp_category', ['*', $ptkp])
            ->where('min_dependents', '<=', $dependents)->where('max_dependents', '>=', $dependents)->get()
            ->sort(function ($a, $b) use ($level, $ptkp) {
                $score = fn ($row) => ($row->position_level === $level ? 4 : 0) + ($row->ptkp_category === $ptkp ? 2 : 0);

                return ($score($b) <=> $score($a)) ?: (($a->max_dependents - $a->min_dependents) <=> ($b->max_dependents - $b->min_dependents)) ?: ($b->id <=> $a->id);
            })->first();
    }

    public function usage(Employee $employee, string $category, int $year): float
    {
        return round((float) ReimbursementRequest::query()->where('user_id', $employee->user_id)->where('employee_id', $employee->id)
            ->where('benefit_category', $category)->where('benefit_year', $year)->whereIn('status', ['pending', 'approved', 'processing', 'paid'])->sum('amount'), 2);
    }

    public function summary(Employee $employee, int $year): array
    {
        if (! $this->enabled((int) $employee->user_id)) {
            return [];
        }

        return collect(MedicalBenefitPolicy::CATEGORIES)->map(function ($label, $category) use ($employee, $year) {
            $policy = $this->policy($employee, $category);
            $used = $this->usage($employee, $category, $year);

            return ['category' => $category, 'label' => $label, 'year' => $year, 'policy_id' => $policy?->id,
                'limit' => (float) ($policy?->annual_limit ?? 0), 'used' => $used,
                'remaining' => max(0, (float) ($policy?->annual_limit ?? 0) - $used), 'covers_dependents' => (bool) $policy?->covers_dependents];
        })->values()->all();
    }

    public function createClaim(Employee $employee, array $payload): ReimbursementRequest
    {
        abort_unless($this->enabled((int) $employee->user_id), 403, 'Medical claim belum diaktifkan pada Pengaturan.');

        return DB::transaction(function () use ($employee, $payload) {
            $employee = Employee::query()->where('user_id', $employee->user_id)->lockForUpdate()->findOrFail($employee->id);
            $policy = $this->policy($employee, $payload['benefit_category']);
            if (! $policy || (float) $policy->annual_limit <= 0) {
                throw ValidationException::withMessages(['benefit_category' => 'Belum ada plafon aktif yang sesuai level jabatan, PTKP, dan tanggungan Anda.']);
            }
            if ($payload['beneficiary_type'] !== 'self' && ! $policy->covers_dependents) {
                throw ValidationException::withMessages(['beneficiary_type' => 'Plafon ini hanya berlaku untuk karyawan sendiri.']);
            }
            $year = (int) substr($payload['expense_date'], 0, 4);
            $remaining = (float) $policy->annual_limit - $this->usage($employee, $payload['benefit_category'], $year);
            if ((float) $payload['amount'] > round($remaining, 2)) {
                throw ValidationException::withMessages(['amount' => 'Nominal melebihi sisa plafon tahun '.$year.': Rp '.number_format(max(0, $remaining), 0, ',', '.').'.']);
            }

            return ReimbursementRequest::query()->create($payload + [
                'medical_benefit_policy_id' => $policy->id, 'benefit_year' => $year, 'benefit_limit_snapshot' => $policy->annual_limit,
            ]);
        });
    }
}
