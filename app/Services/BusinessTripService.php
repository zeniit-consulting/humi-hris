<?php

namespace App\Services;

use App\Models\BusinessTrip;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\TravelAllowanceRate;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class BusinessTripService
{
    public function ensureEnabled(int $ownerId): void
    {
        abort_unless(CompanySetting::forAccount($ownerId)->value('business_travel_enabled'), 403, 'Perjalanan dinas belum diaktifkan pada Pengaturan.');
    }

    public function create(Employee $employee, array $data): BusinessTrip
    {
        $this->ensureEnabled((int) $employee->user_id);
        $employee->loadMissing('position');
        $level = (string) $employee->position?->level;
        $rates = TravelAllowanceRate::query()->where('user_id', $employee->user_id)->where('is_active', true)
            ->where('city_key', mb_strtoupper(trim($data['destination'])))->whereIn('position_level', ['*', $level])->get();
        $rate = $rates->firstWhere('position_level', $level) ?? $rates->firstWhere('position_level', '*');
        if (! $rate) {
            throw ValidationException::withMessages(['destination' => 'Belum ada tarif aktif untuk kota tujuan dan level jabatan karyawan ini.']);
        }
        $days = (int) Carbon::parse($data['start_date'])->diffInDays(Carbon::parse($data['end_date'])) + 1;
        $allowance = round(((float) $rate->daily_amount + (float) $rate->pocket_amount) * $days, 2);
        if ($days > 366 || $allowance + $data['estimated_expenses'] > 999999999999.99 || (float) $data['advance_requested'] > round($allowance + $data['estimated_expenses'], 2)) {
            throw ValidationException::withMessages(['advance_requested' => 'Cash advance tidak boleh melebihi anggaran tunjangan dan estimasi biaya. Durasi dinas maksimal 366 hari.']);
        }

        return BusinessTrip::query()->create([
            'user_id' => $employee->user_id, 'employee_id' => $employee->id, 'destination' => $rate->city,
            'purpose' => $data['purpose'], 'start_date' => $data['start_date'], 'end_date' => $data['end_date'], 'days' => $days,
            'estimated_expenses' => $data['estimated_expenses'], 'advance_requested' => $data['advance_requested'],
            'allowance_total' => $allowance, 'status' => 'pending',
            'rate_snapshot' => ['rate_id' => $rate->id, 'city' => $rate->city, 'position_level' => $level,
                'daily_amount' => (float) $rate->daily_amount, 'pocket_amount' => (float) $rate->pocket_amount],
        ]);
    }

    public function decide(BusinessTrip $trip, User $actor, bool $approve, ?string $reason = null): void
    {
        $this->ensureEnabled((int) $trip->user_id);
        DB::transaction(function () use ($trip, $actor, $approve, $reason): void {
            $trip = BusinessTrip::query()->lockForUpdate()->findOrFail($trip->id);
            $workflow = app(ApprovalWorkflowService::class);
            if (! $approve) {
                $workflow->reject($trip, $actor, $reason ?? 'Ditolak');

                return;
            }
            if ($workflow->approve($trip, $actor) === ApprovalWorkflowService::ADVANCED) {
                return;
            }
            $trip->update(['status' => 'approved', 'approved_by' => $actor->id, 'approved_at' => now(), 'rejection_reason' => null]);
        });
    }

    public function payAdvance(BusinessTrip $trip, User $actor, string $reference): void
    {
        DB::transaction(function () use ($trip, $actor, $reference): void {
            $trip = BusinessTrip::query()->lockForUpdate()->findOrFail($trip->id);
            if ($trip->status !== 'approved' || $trip->advance_paid_at || (float) $trip->advance_requested <= 0 || $trip->settlement_status) {
                throw ValidationException::withMessages(['reference' => 'Cash advance hanya dapat dicatat sekali untuk pengajuan disetujui yang belum direkonsiliasi.']);
            }
            $trip->update(['advance_paid' => $trip->advance_requested, 'advance_paid_at' => now(), 'advance_paid_by' => $actor->id, 'advance_reference' => $reference]);
        });
    }

    public function submitSettlement(BusinessTrip $trip, array $data): void
    {
        $created = [];
        $old = [];
        try {
            DB::transaction(function () use ($trip, $data, &$created, &$old): void {
                $trip = BusinessTrip::query()->lockForUpdate()->findOrFail($trip->id);
                if ($trip->status !== 'approved' || ! in_array($trip->settlement_status, [null, 'revision'], true)
                    || ((float) $trip->advance_requested > 0 && ! $trip->advance_paid_at)) {
                    throw ValidationException::withMessages(['settlement' => 'Dinas harus disetujui dan cash advance dicairkan sebelum realisasi diajukan.']);
                }
                if ($data['actual_days'] > $trip->days) {
                    throw ValidationException::withMessages(['actual_days' => 'Hari realisasi tidak boleh melebihi durasi surat tugas.']);
                }
                if ($trip->end_date->toDateString() > now($trip->employee?->timezone ?: config('app.timezone'))->toDateString()) {
                    throw ValidationException::withMessages(['settlement' => 'Realisasi diajukan setelah periode dinas selesai.']);
                }
                foreach ($trip->expenses ?? [] as $line) {
                    foreach ($line['files'] ?? [] as $file) {
                        $old[] = $file['path'];
                    }
                }
                $lines = [];
                foreach ($data['expenses'] ?? [] as $line) {
                    $files = [];
                    foreach ($line['receipts'] as $file) {
                        $path = $file->store('business-trip-receipts', 'local');
                        if (! $path) {
                            throw ValidationException::withMessages(['expenses' => 'Nota belum berhasil disimpan. Silakan unggah kembali.']);
                        }
                        $created[] = $path;
                        $files[] = ['path' => $path, 'name' => $file->getClientOriginalName()];
                    }
                    $lines[] = ['description' => $line['description'], 'date' => $line['date'], 'amount' => round((float) $line['amount'], 2), 'files' => $files];
                }
                $actualExpenses = round(array_sum(array_column($lines, 'amount')), 2);
                $daily = (float) $trip->rate_snapshot['daily_amount'] + (float) $trip->rate_snapshot['pocket_amount'];
                $actual = round($actualExpenses + $daily * $data['actual_days'], 2);
                if ($actual > 999999999999.99) {
                    throw ValidationException::withMessages(['expenses' => 'Total realisasi terlalu besar.']);
                }
                $trip->update(['expenses' => $lines, 'actual_days' => $data['actual_days'], 'actual_expenses' => $actualExpenses, 'actual_total' => $actual,
                    'refund_due' => max(0, (float) $trip->advance_paid - $actual), 'additional_due' => max(0, $actual - (float) $trip->advance_paid),
                    'settlement_status' => 'submitted', 'settlement_submitted_at' => now(), 'settlement_notes' => $data['notes'] ?? null]);
            });
        } catch (\Throwable $exception) {
            Storage::disk('local')->delete($created);
            throw $exception;
        }
        Storage::disk('local')->delete($old);
    }

    public function reviewSettlement(BusinessTrip $trip, User $actor, bool $approve, ?string $notes): void
    {
        DB::transaction(function () use ($trip, $actor, $approve, $notes): void {
            $trip = BusinessTrip::query()->lockForUpdate()->findOrFail($trip->id);
            if ($trip->settlement_status !== 'submitted') {
                throw ValidationException::withMessages(['settlement' => 'Realisasi tidak sedang menunggu review.']);
            }
            $trip->update(['settlement_status' => $approve ? 'approved' : 'revision', 'settlement_notes' => $notes ? trim(($trip->settlement_notes ? $trip->settlement_notes."\n" : '').'Finance: '.$notes) : $trip->settlement_notes,
                'settlement_approved_by' => $approve ? $actor->id : null, 'settlement_approved_at' => $approve ? now() : null]);
        });
    }

    public function close(BusinessTrip $trip, User $actor, array $data): void
    {
        DB::transaction(function () use ($trip, $actor, $data): void {
            $trip = BusinessTrip::query()->lockForUpdate()->findOrFail($trip->id);
            if ($trip->settlement_status !== 'approved') {
                throw ValidationException::withMessages(['settlement' => 'Realisasi harus disetujui Finance terlebih dahulu.']);
            }
            if (abs((float) $trip->refund_due - (float) $data['refund_received']) > 0.005 || abs((float) $trip->additional_due - (float) $data['additional_paid']) > 0.005) {
                throw ValidationException::withMessages(['settlement' => 'Pengembalian sisa atau pembayaran kekurangan harus sesuai hasil rekonsiliasi.']);
            }
            $trip->update(['refund_received' => $data['refund_received'], 'additional_paid' => $data['additional_paid'],
                'settlement_reference' => $data['reference'], 'settlement_status' => 'closed', 'closed_by' => $actor->id, 'closed_at' => now()]);
        });
    }
}
