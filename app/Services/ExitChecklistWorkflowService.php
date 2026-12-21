<?php

namespace App\Services;

use App\Models\Employee;
use App\Models\EmployeeChecklist;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ExitChecklistWorkflowService
{
    private function record(EmployeeChecklist $checklist, string $decision, ?User $actor, ?string $notes): array
    {
        $log = $checklist->review_log ?? [];
        $log[] = ['decision' => $decision, 'actor_id' => $actor?->id, 'actor_name' => $actor?->name, 'at' => now()->toIso8601String(), 'notes' => $notes,
            'items' => $checklist->items()->get()->map(fn ($item) => [
                'id' => $item->id, 'title' => $item->title, 'phase' => $item->phase, 'employee_completed' => $item->employee_is_completed,
                'employee_notes' => $item->employee_notes, 'hr_completed' => $item->is_completed,
            ])->all()];

        return $log;
    }

    public function saveEmployee(EmployeeChecklist $checklist, User $actor, array $data, bool $submit): void
    {
        DB::transaction(function () use ($checklist, $actor, $data, $submit): void {
            $checklist = EmployeeChecklist::query()->lockForUpdate()->findOrFail($checklist->id);
            if (! $checklist->employee?->is_active) {
                throw ValidationException::withMessages(['checklist' => 'Form exit hanya dapat diisi selama karyawan masih aktif.']);
            }
            if ($checklist->type !== 'offboarding' || $checklist->employee_submitted_at || $checklist->hr_verified_at) {
                throw ValidationException::withMessages(['checklist' => 'Form sudah dikirim atau diverifikasi. Minta HR mengembalikannya untuk revisi.']);
            }
            $allowed = $checklist->items()->where('phase', 'before_offboarding')->where('employee_action_required', true)->get()->keyBy('id');
            $answers = collect($data['items'])->keyBy('id');
            if ($allowed->count() !== $answers->count() || $allowed->keys()->diff($answers->keys())->isNotEmpty()) {
                throw ValidationException::withMessages(['items' => 'Daftar tugas berubah. Muat ulang form sebelum menyimpan.']);
            }
            foreach ($allowed as $id => $item) {
                $answer = $answers[$id];
                if ($submit && $item->is_required && ! $answer['is_completed']) {
                    throw ValidationException::withMessages(['items' => 'Tugas wajib belum dinyatakan selesai: '.$item->title]);
                }
                $item->update(['employee_is_completed' => (bool) $answer['is_completed'], 'employee_notes' => $answer['notes'] ?? null]);
            }
            $checklist->update(['employee_submission_notes' => $data['notes'] ?? null,
                'employee_submitted_at' => $submit ? now() : null, 'employee_submitted_by' => $submit ? $actor->id : null,
                'status' => $submit ? 'awaiting_hr' : ($checklist->status === 'revision' ? 'revision' : 'in_progress')]);
        });
    }

    public function verify(EmployeeChecklist $checklist, User $actor, bool $approve, ?string $notes): void
    {
        DB::transaction(function () use ($checklist, $actor, $approve, $notes): void {
            $checklist = EmployeeChecklist::query()->lockForUpdate()->findOrFail($checklist->id);
            if ($checklist->type !== 'offboarding') {
                abort(422);
            }
            if ($checklist->hr_verified_at && $approve) {
                throw ValidationException::withMessages(['review' => 'Exit checklist sudah diverifikasi.']);
            }
            if ($approve && ! $checklist->employee_submitted_at) {
                throw ValidationException::withMessages(['review' => 'Karyawan belum mengirim form exit checklist.']);
            }
            $employee = $checklist->employee;
            if (! $employee?->is_active) {
                throw ValidationException::withMessages(['review' => 'Verifikasi exit dilakukan sebelum karyawan dinonaktifkan.']);
            }
            if (! $approve) {
                $checklist->update(['review_log' => $this->record($checklist, 'revision', $actor, $notes),
                    'status' => 'revision', 'employee_submitted_at' => null, 'hr_verified_at' => null, 'hr_verified_by' => null, 'completed_at' => null, 'hr_review_notes' => $notes]);

                return;
            }
            app(EmployeeChecklistService::class)->syncAutoChecks($checklist);
            $checklist->load('items');
            foreach ($checklist->items->where('phase', 'before_offboarding') as $item) {
                if ($item->employee_action_required && $item->is_required && ! $item->employee_is_completed) {
                    throw ValidationException::withMessages(['review' => 'Jawaban karyawan belum lengkap: '.$item->title]);
                }
                if (! $item->auto_check_key && $item->employee_action_required && $item->employee_is_completed) {
                    $item->update(['is_completed' => true, 'completed_by_user_id' => $actor->id, 'completed_at' => now(), 'is_auto_completed' => false]);
                }
                if ($item->is_required && ! $item->is_completed) {
                    throw ValidationException::withMessages(['review' => 'Tugas pra-offboarding belum terverifikasi: '.$item->title.'. Perbarui data sumber atau selesaikan tugas HR terlebih dahulu.']);
                }
            }
            if ($checklist->items->where('phase', 'before_offboarding')->isEmpty()) {
                throw ValidationException::withMessages(['review' => 'Tambahkan minimal satu tugas pra-offboarding sebelum verifikasi.']);
            }
            $checklist->update(['review_log' => $this->record($checklist, 'approved', $actor, $notes), 'hr_verified_at' => now(), 'hr_verified_by' => $actor->id, 'hr_review_notes' => $notes]);
            $this->refreshStatus($checklist);
        });
    }

    public function refreshStatus(EmployeeChecklist $checklist): EmployeeChecklist
    {
        $checklist->load('items');
        $preRequired = $checklist->items->where('phase', 'before_offboarding')->where('is_required', true);
        if ($checklist->hr_verified_at && $preRequired->contains(fn ($item) => ! $item->is_completed)) {
            $checklist->hr_verified_at = null;
            $checklist->hr_verified_by = null;
        }
        $required = $checklist->items->where('is_required', true);
        $pool = $required->isNotEmpty() ? $required : $checklist->items;
        $done = $checklist->hr_verified_at && $pool->isNotEmpty() && $pool->every(fn ($item) => $item->is_completed);
        $status = $checklist->hr_verified_at ? ($done ? 'completed' : 'verified')
            : ($checklist->employee_submitted_at ? 'awaiting_hr' : ($checklist->status === 'revision' ? 'revision' : 'in_progress'));
        $checklist->forceFill(['status' => $status, 'completed_at' => $done ? ($checklist->completed_at ?? now()) : null])->save();

        return $checklist->refresh()->load('employee', 'items');
    }

    public function configureItem(\App\Models\EmployeeChecklistItem $item, string $phase, bool $employeeAction, User $actor): void
    {
        DB::transaction(function () use ($item, $phase, $employeeAction, $actor): void {
            $checklist = EmployeeChecklist::query()->lockForUpdate()->findOrFail($item->employee_checklist_id);
            if ($checklist->type !== 'offboarding' || ! $checklist->employee?->is_active) {
                throw ValidationException::withMessages(['item' => 'Pengaturan tugas exit hanya bisa diubah sebelum karyawan dinonaktifkan.']);
            }
            if (in_array($item->auto_check_key, ['portal_deactivated', 'saving_disbursed'], true)) {
                $phase = 'after_offboarding';
            }
            $employeeAction = $phase === 'before_offboarding' && $employeeAction;
            if ($item->phase === $phase && $item->employee_action_required === $employeeAction) {
                return;
            }
            $log = $this->record($checklist, 'assignment_changed', $actor, 'Fase atau tugas karyawan diperbarui; form perlu dikirim ulang.');
            $item->update(['phase' => $phase, 'employee_action_required' => $employeeAction]);
            $checklist->update(['review_log' => $log, 'employee_submitted_at' => null, 'hr_verified_at' => null, 'hr_verified_by' => null, 'completed_at' => null, 'status' => 'revision', 'hr_review_notes' => 'Daftar tugas diperbarui HR. Periksa dan kirim ulang form.']);
        });
    }

    public function assertReady(Employee $employee): void
    {
        $checklist = EmployeeChecklist::forAccount((int) $employee->user_id)->where('employee_id', $employee->id)->where('type', 'offboarding')->lockForUpdate()->first();
        if (! $checklist) {
            throw ValidationException::withMessages(['offboarded_at' => 'Buat exit checklist terlebih dahulu. Karyawan harus mengisi form HSS dan HR memverifikasi sebelum offboarding.']);
        }
        $checklist = app(EmployeeChecklistService::class)->syncAutoChecks($checklist);
        if (! $checklist->employee_submitted_at || ! $checklist->hr_verified_at || $checklist->items->where('phase', 'before_offboarding')->isEmpty()) {
            throw ValidationException::withMessages(['offboarded_at' => 'Exit checklist belum dikirim karyawan atau belum diverifikasi HR. Selesaikan alur pada menu Onboarding & Exit Checklist.']);
        }
        $reactivated = $this->lastReactivation($employee);
        if ($reactivated && $checklist->hr_verified_at->lt($reactivated)) {
            throw ValidationException::withMessages(['offboarded_at' => 'Verifikasi exit berasal dari masa kerja sebelumnya. HR perlu membuat/sinkron ulang exit checklist untuk masa kerja saat ini.']);
        }
    }

    public function ensureCurrentCycle(EmployeeChecklist $checklist, Employee $employee): void
    {
        $reactivated = $this->lastReactivation($employee);
        if (! $reactivated || ! $checklist->started_at || $checklist->started_at->gt($reactivated)) {
            return;
        }
        DB::transaction(function () use ($checklist): void {
            $checklist = EmployeeChecklist::query()->lockForUpdate()->findOrFail($checklist->id);
            $log = $this->record($checklist, 'new_employment_cycle', null, 'Exit checklist dibuka untuk masa kerja baru.');
            $checklist->items()->update(['employee_is_completed' => false, 'employee_notes' => null, 'is_completed' => false, 'is_auto_completed' => false, 'completed_at' => null, 'completed_by_user_id' => null]);
            $checklist->update(['review_log' => $log, 'started_at' => now(), 'employee_submitted_at' => null, 'employee_submitted_by' => null,
                'employee_submission_notes' => null, 'hr_verified_at' => null, 'hr_verified_by' => null, 'hr_review_notes' => null, 'completed_at' => null, 'status' => 'in_progress']);
        });
    }

    private function lastReactivation(Employee $employee): ?\Illuminate\Support\Carbon
    {
        $date = \App\Models\EmployeeEmploymentHistory::forAccount((int) $employee->user_id)->where('employee_id', $employee->id)
            ->where('old_status', 'resigned')->whereIn('new_status', ['active', 'probation', 'on_leave'])->latest('created_at')->value('created_at');

        return $date ? \Illuminate\Support\Carbon::parse($date) : null;
    }
}
