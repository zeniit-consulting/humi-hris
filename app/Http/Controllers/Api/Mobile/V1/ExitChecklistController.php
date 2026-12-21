<?php

namespace App\Http\Controllers\Api\Mobile\V1;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\EmployeeChecklist;
use App\Services\ExitChecklistWorkflowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExitChecklistController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function show(Request $request): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $checklist = EmployeeChecklist::forAccount((int) $employee->user_id)
            ->where('employee_id', $employee->id)
            ->where('type', 'offboarding')
            ->with('items')
            ->first();

        return $this->success([
            'checklist' => $checklist ? $this->payload($checklist) : null,
        ], 'Exit checklist berhasil dimuat.');
    }

    public function save(Request $request, EmployeeChecklist $checklist, ExitChecklistWorkflowService $workflow): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        abort_unless(
            (int) $checklist->user_id === (int) $employee->user_id
                && (int) $checklist->employee_id === (int) $employee->id
                && $checklist->type === 'offboarding',
            404,
        );

        $data = $request->validate([
            'submit' => ['required', 'boolean'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['present', 'array'],
            'items.*.id' => ['required', 'integer', 'distinct'],
            'items.*.is_completed' => ['required', 'boolean'],
            'items.*.notes' => ['nullable', 'string', 'max:2000'],
        ]);

        $workflow->saveEmployee($checklist, $request->user(), $data, (bool) $data['submit']);
        $checklist->refresh()->load('items');

        return $this->success(
            ['checklist' => $this->payload($checklist)],
            $data['submit'] ? 'Exit checklist dikirim untuk verifikasi HR.' : 'Draft exit checklist disimpan.',
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(EmployeeChecklist $checklist): array
    {
        return [
            'id' => $checklist->id,
            'status' => $checklist->status,
            'employee_submitted_at' => $checklist->employee_submitted_at?->toIso8601String(),
            'employee_submission_notes' => $checklist->employee_submission_notes,
            'hr_verified_at' => $checklist->hr_verified_at?->toIso8601String(),
            'hr_review_notes' => $checklist->hr_review_notes,
            'items' => $checklist->items->map(fn ($item): array => [
                'id' => $item->id,
                'title' => $item->title,
                'category' => $item->category,
                'assigned_role' => $item->assigned_role,
                'is_required' => (bool) $item->is_required,
                'is_completed' => (bool) $item->is_completed,
                'phase' => $item->phase,
                'employee_action_required' => (bool) $item->employee_action_required,
                'employee_is_completed' => (bool) $item->employee_is_completed,
                'employee_notes' => $item->employee_notes,
            ])->values()->all(),
        ];
    }
}
