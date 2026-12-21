<?php

namespace App\Services;

use App\Models\ChecklistTemplate;
use App\Models\CompanyAssetAssignment;
use App\Models\CompanySavingAdjustment;
use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeChecklist;
use App\Models\EmployeeChecklistItem;
use App\Models\EmployeeDeduction;
use App\Models\EmployeeDocument;
use App\Models\User;
use App\Support\WhatsAppPhone;
use Illuminate\Support\Facades\DB;

class EmployeeChecklistService
{
    public const AUTO_CHECK_OPTIONS = [
        'portal_account_active' => 'Akun portal HSS aktif',
        'profile_completed' => 'Profil karyawan lengkap',
        'document_signed' => 'Dokumen karyawan sudah tersedia',
        'asset_handed_over' => 'Minimal 1 aset diserahterimakan',
        'assets_returned' => 'Semua aset perusahaan sudah dikembalikan',
        'kasbon_settled' => 'Tidak ada cicilan kasbon mendatang',
        'saving_disbursed' => 'Tabungan perusahaan sudah cair / saldo 0',
        'portal_deactivated' => 'Akun portal HSS sudah dinonaktifkan',
    ];

    public function __construct(
        private readonly EmployeeProfileCompletionService $profileCompletion,
        private readonly CompanySavingService $savingService,
    ) {}

    public function ensureDefaultTemplates(int $ownerId): void
    {
        $hasOnboarding = ChecklistTemplate::forAccount($ownerId)
            ->where('type', 'onboarding')
            ->exists();

        if (! $hasOnboarding) {
            $template = ChecklistTemplate::forAccount($ownerId)->create([
                'user_id' => $ownerId,
                'type' => 'onboarding',
                'name' => 'Onboarding Standar',
                'is_default' => true,
            ]);

            $items = [
                ['title' => 'Aktivasi akun portal HSS', 'category' => 'IT & Akses', 'assigned_role' => 'HR/IT', 'auto_check_key' => 'portal_account_active', 'is_required' => true],
                ['title' => 'Lengkapi identitas, NPWP, BPJS & rekening bank', 'category' => 'Administrasi', 'assigned_role' => 'Karyawan/HR', 'auto_check_key' => 'profile_completed', 'is_required' => true],
                ['title' => 'Upload & tanda tangan kontrak kerja', 'category' => 'Dokumen', 'assigned_role' => 'HR', 'auto_check_key' => 'document_signed', 'is_required' => true],
                ['title' => 'Serah terima aset & perlengkapan kerja', 'category' => 'Aset', 'assigned_role' => 'GA/IT', 'auto_check_key' => 'asset_handed_over', 'is_required' => false],
                ['title' => 'Orientasi perusahaan & training awal', 'category' => 'Training', 'assigned_role' => 'Atasan', 'auto_check_key' => null, 'is_required' => true],
            ];

            foreach ($items as $idx => $item) {
                $template->items()->create($item + ['sort_order' => $idx + 1]);
            }
        }

        $hasOffboarding = ChecklistTemplate::forAccount($ownerId)
            ->where('type', 'offboarding')
            ->exists();

        if (! $hasOffboarding) {
            $template = ChecklistTemplate::forAccount($ownerId)->create([
                'user_id' => $ownerId,
                'type' => 'offboarding',
                'name' => 'Exit Clearance Standar',
                'is_default' => true,
            ]);

            $items = [
                ['title' => 'Pengembalian seluruh aset perusahaan', 'category' => 'Aset', 'assigned_role' => 'GA/IT', 'auto_check_key' => 'assets_returned', 'is_required' => true],
                ['title' => 'Pelunasan sisa cicilan kasbon', 'category' => 'Finance', 'assigned_role' => 'Finance', 'auto_check_key' => 'kasbon_settled', 'is_required' => true],
                ['title' => 'Pencairan tabungan perusahaan', 'category' => 'Finance', 'assigned_role' => 'Finance', 'auto_check_key' => 'saving_disbursed', 'is_required' => true],
                ['title' => 'Penonaktifan akun portal HSS', 'category' => 'IT & Akses', 'assigned_role' => 'HR/IT', 'auto_check_key' => 'portal_deactivated', 'is_required' => true],
                ['title' => 'Serah terima pekerjaan & exit interview', 'category' => 'Handover', 'assigned_role' => 'Atasan/HR', 'auto_check_key' => null, 'is_required' => true],
            ];

            foreach ($items as $idx => $item) {
                $post = in_array($item['auto_check_key'], ['portal_deactivated', 'saving_disbursed'], true);
                $template->items()->create($item + ['sort_order' => $idx + 1, 'phase' => $post ? 'after_offboarding' : 'before_offboarding', 'employee_action_required' => ! $post]);
            }
        }
    }

    public function createOrSyncForEmployee(Employee $employee, string $type, ?ChecklistTemplate $template = null): EmployeeChecklist
    {
        $ownerId = (int) $employee->user_id;
        $type = $type === 'offboarding' ? 'offboarding' : 'onboarding';
        $this->ensureDefaultTemplates($ownerId);

        $checklist = EmployeeChecklist::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->where('type', $type)
            ->first();

        if (! $checklist) {
            $chosenTemplate = $template ?? ChecklistTemplate::forAccount($ownerId)
                ->where('type', $type)
                ->orderByDesc('is_default')
                ->orderBy('id')
                ->with('items')
                ->first();

            $checklist = DB::transaction(function () use ($ownerId, $employee, $type, $chosenTemplate): EmployeeChecklist {
                $created = EmployeeChecklist::forAccount($ownerId)->create([
                    'user_id' => $ownerId,
                    'employee_id' => $employee->id,
                    'template_id' => $chosenTemplate?->id,
                    'type' => $type,
                    'status' => 'in_progress',
                    'started_at' => now(),
                ]);

                if ($chosenTemplate) {
                    $chosenTemplate->loadMissing('items');
                    foreach ($chosenTemplate->items as $tplItem) {
                        $created->items()->create([
                            'template_item_id' => $tplItem->id,
                            'title' => $tplItem->title,
                            'category' => $tplItem->category,
                            'assigned_role' => $tplItem->assigned_role,
                            'auto_check_key' => $tplItem->auto_check_key,
                            'is_required' => (bool) $tplItem->is_required,
                            'is_completed' => false,
                            'is_auto_completed' => false,
                            'sort_order' => (int) $tplItem->sort_order,
                            'phase' => $tplItem->phase,
                            'employee_action_required' => $type === 'offboarding' && (bool) $tplItem->employee_action_required,
                        ]);
                    }
                }

                return $created;
            });
        }

        if ($type === 'offboarding') {
            app(ExitChecklistWorkflowService::class)->ensureCurrentCycle($checklist, $employee);
            $checklist->refresh();
        }

        return $this->syncAutoChecks($checklist);
    }

    public function syncAutoChecks(EmployeeChecklist $checklist): EmployeeChecklist
    {
        $checklist->loadMissing(['employee', 'items']);
        $employee = $checklist->employee;

        if (! $employee) {
            return $checklist;
        }

        foreach ($checklist->items as $item) {
            if (! $item->auto_check_key) {
                continue;
            }

            $passed = $this->evaluateAutoCheck($employee, $item->auto_check_key);

            if ($passed && ! $item->is_completed) {
                $item->update([
                    'is_completed' => true,
                    'is_auto_completed' => true,
                    'completed_at' => now(),
                ]);
            } elseif (! $passed && ($item->is_auto_completed || $checklist->type === 'offboarding')) {
                $item->update([
                    'is_completed' => false,
                    'is_auto_completed' => false,
                    'completed_at' => null,
                ]);
            }
        }

        return $this->refreshChecklistStatus($checklist);
    }

    public function toggleItem(EmployeeChecklistItem $item, bool $completed, ?string $notes, ?User $actor): EmployeeChecklist
    {
        $item->update([
            'is_completed' => $completed,
            'is_auto_completed' => false,
            'completed_by_user_id' => $completed ? $actor?->id : null,
            'completed_at' => $completed ? now() : null,
            'notes' => $notes !== null ? trim($notes) : $item->notes,
        ]);

        return $this->refreshChecklistStatus($item->checklist()->firstOrFail());
    }

    public function refreshChecklistStatus(EmployeeChecklist $checklist): EmployeeChecklist
    {
        if ($checklist->type === 'offboarding') {
            return app(ExitChecklistWorkflowService::class)->refreshStatus($checklist);
        }
        $checklist->load('items');
        $requiredItems = $checklist->items->where('is_required', true);
        $pool = $requiredItems->isNotEmpty() ? $requiredItems : $checklist->items;

        $allDone = $pool->isNotEmpty() && $pool->every(fn (EmployeeChecklistItem $item): bool => (bool) $item->is_completed);

        $checklist->update([
            'status' => $allDone ? 'completed' : 'in_progress',
            'completed_at' => $allDone ? ($checklist->completed_at ?? now()) : null,
        ]);

        return $checklist->refresh()->load(['employee:id,employee_code,first_name,last_name,employment_status', 'items']);
    }

    public function evaluateAutoCheck(Employee $employee, string $key): bool
    {
        $ownerId = (int) $employee->user_id;

        return match ($key) {
            'portal_account_active' => $this->findPortalUsers($employee)->contains(fn (User $u): bool => $u->suspended_at === null),
            'portal_deactivated' => $this->findPortalUsers($employee)->isEmpty()
                || $this->findPortalUsers($employee)->every(fn (User $u): bool => $u->suspended_at !== null),
            'profile_completed' => (bool) ($this->profileCompletion->summarize($employee)['is_complete'] ?? false),
            'document_signed' => EmployeeDocument::forAccount($ownerId)->where('employee_id', $employee->id)->exists(),
            'asset_handed_over' => CompanyAssetAssignment::forAccount($ownerId)->where('employee_id', $employee->id)->exists(),
            'assets_returned' => CompanyAssetAssignment::forAccount($ownerId)
                ->where('employee_id', $employee->id)
                ->whereNull('returned_at')
                ->doesntExist(),
            'kasbon_settled' => EmployeeDeduction::forAccount($ownerId)
                ->where('employee_id', $employee->id)
                ->where('type', 'kasbon')
                ->whereDate('deduction_date', '>', today()->toDateString())
                ->doesntExist(),
            'saving_disbursed' => $this->isSavingCleared($ownerId, $employee),
            default => false,
        };
    }

    private function isSavingCleared(int $ownerId, Employee $employee): bool
    {
        $setting = CompanySetting::forAccount($ownerId)->first();
        if (! $setting?->company_saving_enabled) {
            return true;
        }

        if (CompanySavingAdjustment::forAccount($ownerId)
            ->where('employee_id', $employee->id)
            ->where('reason', 'like', CompanySavingService::RESIGN_REASON_PREFIX.'%')
            ->exists()) {
            return true;
        }

        return $this->savingService->calculateBalance($ownerId, $employee)['current_balance'] <= 0;
    }

    /**
     * @return \Illuminate\Support\Collection<int, User>
     */
    private function findPortalUsers(Employee $employee): \Illuminate\Support\Collection
    {
        $ownerId = (int) $employee->user_id;

        return User::query()
            ->where('role', 'user')
            ->where('parent_user_id', $ownerId)
            ->where(function ($query) use ($employee): void {
                $query->where('employee_id', $employee->id);
                if ($employee->phone) {
                    $query->orWhere('phone', $employee->phone)
                        ->orWhere('phone', WhatsAppPhone::normalize($employee->phone));
                }
                if ($employee->email) {
                    $query->orWhere('email', $employee->email);
                }
            })
            ->get(['id', 'suspended_at']);
    }
}
