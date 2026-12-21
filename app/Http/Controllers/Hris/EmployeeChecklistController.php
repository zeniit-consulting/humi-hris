<?php

namespace App\Http\Controllers\Hris;

use App\Http\Controllers\Controller;
use App\Models\ChecklistTemplate;
use App\Models\ChecklistTemplateItem;
use App\Models\Employee;
use App\Models\EmployeeChecklist;
use App\Models\EmployeeChecklistItem;
use App\Services\EmployeeChecklistService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class EmployeeChecklistController extends Controller
{
    public function __construct(
        private readonly EmployeeChecklistService $service,
    ) {}

    public function index(Request $request): Response
    {
        $ownerId = $request->user()->accountOwnerId();
        $this->service->ensureDefaultTemplates($ownerId);

        $typeFilter = (string) $request->query('type', 'all');
        $statusFilter = (string) $request->query('status', 'all');

        $checklists = EmployeeChecklist::forAccount($ownerId)
            ->whereHas('employee')
            ->with([
                'employee:id,employee_code,first_name,last_name,employment_status,offboarded_at',
                'items',
            ])
            ->when(in_array($typeFilter, ['onboarding', 'offboarding'], true), fn ($q) => $q->where('type', $typeFilter))
            ->when(in_array($statusFilter, ['in_progress', 'awaiting_hr', 'revision', 'verified', 'completed'], true), fn ($q) => $q->where('status', $statusFilter))
            ->orderByDesc('id')
            ->get()
            ->map(function (EmployeeChecklist $checklist): array {
                $total = $checklist->items->count();
                $completed = $checklist->items->where('is_completed', true)->count();

                return [
                    'id' => $checklist->id,
                    'employee_id' => $checklist->employee_id,
                    'employee_name' => $checklist->employee?->full_name ?? '-',
                    'employee_code' => $checklist->employee?->employee_code ?? '-',
                    'employment_status' => $checklist->employee?->employment_status ?? '-',
                    'type' => $checklist->type,
                    'status' => $checklist->status,
                    'completed_count' => $completed,
                    'total_count' => $total,
                    'progress_percent' => $total > 0 ? (int) round(($completed / $total) * 100) : 0,
                    'started_at' => $checklist->started_at?->toDateString(),
                    'completed_at' => $checklist->completed_at?->toDateString(),
                    'employee_submitted_at' => $checklist->employee_submitted_at?->toIso8601String(),
                    'employee_submission_notes' => $checklist->employee_submission_notes,
                    'hr_verified_at' => $checklist->hr_verified_at?->toIso8601String(),
                    'hr_review_notes' => $checklist->hr_review_notes,
                    'review_log' => collect($checklist->review_log ?? [])->map(fn ($entry) => collect($entry)->only(['decision', 'actor_name', 'at', 'notes'])->all())->all(),
                    'items' => $checklist->items->map(fn (EmployeeChecklistItem $item): array => [
                        'id' => $item->id,
                        'title' => $item->title,
                        'category' => $item->category,
                        'assigned_role' => $item->assigned_role,
                        'auto_check_key' => $item->auto_check_key,
                        'is_required' => (bool) $item->is_required,
                        'is_completed' => (bool) $item->is_completed,
                        'is_auto_completed' => (bool) $item->is_auto_completed,
                        'completed_at' => $item->completed_at?->format('d M Y H:i'),
                        'notes' => $item->notes,
                        'phase' => $item->phase, 'employee_action_required' => $item->employee_action_required,
                        'employee_is_completed' => $item->employee_is_completed, 'employee_notes' => $item->employee_notes,
                    ])->values()->all(),
                ];
            })
            ->values();

        $templates = ChecklistTemplate::forAccount($ownerId)
            ->with('items')
            ->orderBy('type')
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get()
            ->map(fn (ChecklistTemplate $tpl): array => [
                'id' => $tpl->id,
                'type' => $tpl->type,
                'name' => $tpl->name,
                'is_default' => (bool) $tpl->is_default,
                'items' => $tpl->items->map(fn (ChecklistTemplateItem $item): array => [
                    'id' => $item->id,
                    'title' => $item->title,
                    'category' => $item->category,
                    'assigned_role' => $item->assigned_role,
                    'auto_check_key' => $item->auto_check_key,
                    'is_required' => (bool) $item->is_required,
                    'phase' => $item->phase, 'employee_action_required' => $item->employee_action_required,
                ])->values()->all(),
            ])
            ->values();

        $employees = Employee::forAccount($ownerId)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name', 'employment_status'])
            ->map(fn (Employee $emp): array => [
                'id' => $emp->id,
                'label' => "{$emp->employee_code} - {$emp->full_name}",
                'employment_status' => $emp->employment_status,
            ])
            ->values();

        return Inertia::render('hris/checklists/index', [
            'checklists' => $checklists,
            'templates' => $templates,
            'employees' => $employees,
            'autoCheckOptions' => EmployeeChecklistService::AUTO_CHECK_OPTIONS,
            'filters' => [
                'type' => $typeFilter,
                'status' => $statusFilter,
            ],
        ]);
    }

    public function storeForEmployee(Request $request, Employee $employee): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $employee->user_id === $ownerId, 404);

        $data = $request->validate([
            'type' => ['required', Rule::in(['onboarding', 'offboarding'])],
            'template_id' => ['nullable', 'integer'],
        ]);

        $template = null;
        if (! empty($data['template_id'])) {
            $template = ChecklistTemplate::forAccount($ownerId)
                ->where('type', $data['type'])
                ->findOrFail($data['template_id']);
        }

        $this->service->createOrSyncForEmployee($employee, $data['type'], $template);

        return back()->with('success', 'Checklist karyawan berhasil dibuat dan disinkronkan.');
    }

    public function sync(Request $request, EmployeeChecklist $checklist): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $checklist->user_id === $ownerId, 404);

        $this->service->syncAutoChecks($checklist);

        return back()->with('success', 'Status otomatis checklist berhasil diperbarui.');
    }

    public function toggleItem(Request $request, EmployeeChecklistItem $item): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        $checklist = $item->checklist()->firstOrFail();
        abort_unless((int) $checklist->user_id === $ownerId && Employee::query()->whereKey($checklist->employee_id)->exists(), 404);
        if ($checklist->type === 'offboarding' && $item->auto_check_key) {
            throw \Illuminate\Validation\ValidationException::withMessages(['item' => 'Tugas otomatis diverifikasi dari data sumber. Gunakan Sinkronkan Otomatis.']);
        }

        $data = $request->validate([
            'is_completed' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $this->service->toggleItem($item, (bool) $data['is_completed'], $data['notes'] ?? null, $request->user());

        return back()->with('success', 'Item checklist berhasil diperbarui.');
    }

    public function storeTemplateItem(Request $request, ChecklistTemplate $template): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $template->user_id === $ownerId, 404);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:60'],
            'assigned_role' => ['nullable', 'string', 'max:60'],
            'auto_check_key' => ['nullable', Rule::in(array_keys(EmployeeChecklistService::AUTO_CHECK_OPTIONS))],
            'is_required' => ['boolean'],
            'employee_action_required' => ['sometimes', 'boolean'],
            'phase' => ['sometimes', 'in:before_offboarding,after_offboarding'],
        ]);

        $nextOrder = (int) ($template->items()->max('sort_order') ?? 0) + 1;
        $phase = in_array($data['auto_check_key'] ?? null, ['portal_deactivated', 'saving_disbursed'], true) ? 'after_offboarding' : ($data['phase'] ?? 'before_offboarding');

        $template->items()->create([
            'title' => trim($data['title']),
            'category' => trim((string) ($data['category'] ?? 'Umum')) ?: 'Umum',
            'assigned_role' => trim((string) ($data['assigned_role'] ?? '')) ?: null,
            'auto_check_key' => $data['auto_check_key'] ?: null,
            'is_required' => (bool) ($data['is_required'] ?? true),
            'sort_order' => $nextOrder,
            'phase' => $phase,
            'employee_action_required' => $template->type === 'offboarding' && $phase === 'before_offboarding' && (bool) ($data['employee_action_required'] ?? false),
        ]);

        return back()->with('success', 'Item template checklist ditambahkan.');
    }

    public function reviewExit(Request $request, EmployeeChecklist $checklist): RedirectResponse
    {
        abort_unless((int) $checklist->user_id === $request->user()->accountOwnerId() && Employee::query()->whereKey($checklist->employee_id)->exists(), 404);
        $data = $request->validate(['decision' => ['required', 'in:approve,revision'], 'notes' => ['required_if:decision,revision', 'nullable', 'string', 'max:2000']]);
        app(\App\Services\ExitChecklistWorkflowService::class)->verify($checklist, $request->user(), $data['decision'] === 'approve', $data['notes'] ?? null);

        return back()->with('success', $data['decision'] === 'approve' ? 'Exit checklist diverifikasi HR. Offboarding dapat dilanjutkan.' : 'Form dikembalikan ke karyawan untuk revisi.');
    }

    public function assignExitItem(Request $request, EmployeeChecklistItem $item): RedirectResponse
    {
        $checklist = $item->checklist()->firstOrFail();
        abort_unless((int) $checklist->user_id === $request->user()->accountOwnerId() && Employee::query()->whereKey($checklist->employee_id)->exists(), 404);
        $data = $request->validate(['phase' => ['required', 'in:before_offboarding,after_offboarding'], 'employee_action_required' => ['required', 'boolean']]);
        app(\App\Services\ExitChecklistWorkflowService::class)->configureItem($item, $data['phase'], (bool) $data['employee_action_required'], $request->user());

        return back()->with('success', 'Pengaturan tugas exit diperbarui.');
    }

    public function destroyTemplateItem(Request $request, ChecklistTemplate $template, ChecklistTemplateItem $item): RedirectResponse
    {
        $ownerId = $request->user()->accountOwnerId();
        abort_unless((int) $template->user_id === $ownerId && (int) $item->template_id === (int) $template->id, 404);

        $item->delete();

        return back()->with('success', 'Item template checklist dihapus.');
    }
}
