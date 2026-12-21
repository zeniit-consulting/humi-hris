<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Api\Concerns\InteractsWithMobileApiResponse;
use App\Http\Controllers\Api\Mobile\V1\Concerns\InteractsWithSelfService;
use App\Http\Controllers\Controller;
use App\Models\ReimbursementRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortalReimbursementController extends Controller
{
    use InteractsWithMobileApiResponse, InteractsWithSelfService;

    public function index(Request $request): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $year = $request->validate(['year' => ['nullable', 'integer', 'between:1970,2200']])['year'] ?? now($employee->timezone ?: config('app.timezone'))->year;
        $items = ReimbursementRequest::query()
            ->where('employee_id', $employee->id)
            ->latest('id')
            ->limit(50)
            ->get()
            ->map(fn (ReimbursementRequest $row) => $this->payload($row))
            ->values();

        $bankAccounts = $employee->bankAccounts()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get(['id', 'bank_name', 'account_number', 'account_holder_name', 'is_primary'])
            ->map(fn ($acc) => [
                'id' => $acc->id,
                'bank_name' => $acc->bank_name,
                'account_number' => $acc->account_number,
                'account_holder_name' => $acc->account_holder_name,
                'is_primary' => (bool) $acc->is_primary,
                'label' => $acc->bank_name.' - '.$acc->account_number.' (a.n. '.$acc->account_holder_name.')'.($acc->is_primary ? ' [Utama]' : ''),
            ])
            ->values();

        return $this->success([
            'medical_enabled' => app(\App\Services\MedicalBenefitService::class)->enabled((int) $employee->user_id),
            'medical_year' => (int) $year,
            'medical_balances' => app(\App\Services\MedicalBenefitService::class)->summary($employee, (int) $year),
            'items' => $items,
            'bank_accounts' => $bankAccounts,
            'categories' => ReimbursementRequest::CATEGORIES,
        ]);
    }

    public function store(Request $request): JsonResponse
    {
        $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
        $medical = app(\App\Services\MedicalBenefitService::class);
        $isMedical = $request->input('category') === 'Medical';
        if ($isMedical) {
            abort_unless($medical->enabled((int) $employee->user_id), 403, 'Medical claim belum diaktifkan.');
        }
        $validated = $request->validate([
            'category' => ['required', 'string', \Illuminate\Validation\Rule::in([...ReimbursementRequest::CATEGORIES, ...($medical->enabled((int) $employee->user_id) ? ['Medical'] : [])])],
            'benefit_category' => [\Illuminate\Validation\Rule::requiredIf($isMedical), 'nullable', \Illuminate\Validation\Rule::in(array_keys(\App\Models\MedicalBenefitPolicy::CATEGORIES))],
            'beneficiary_type' => [\Illuminate\Validation\Rule::requiredIf($isMedical), 'nullable', 'in:self,spouse,child'],
            'beneficiary_name' => [\Illuminate\Validation\Rule::requiredIf($isMedical), 'nullable', 'string', 'max:150'],
            'expense_date' => [\Illuminate\Validation\Rule::requiredIf($isMedical), 'nullable', 'date_format:Y-m-d', 'before_or_equal:'.now($employee->timezone ?: config('app.timezone'))->toDateString()],
            'employee_bank_account_id' => ['nullable', 'integer', \Illuminate\Validation\Rule::exists('employee_bank_accounts', 'id')->where('employee_id', $employee->id)],
            'title' => ['required', 'string', 'max:150'],
            'description' => ['required', 'string', 'max:5000'],
            'amount' => ['required', 'numeric', 'min:1', 'max:999999999999.99'],
            'receipt' => ['required_without:receipts', 'prohibits:receipts', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
            'receipts' => ['required_without:receipt', 'array', 'min:1'],
            'receipts.*' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:2048'],
        ]);

        $bankAccount = null;
        if (! empty($validated['employee_bank_account_id'])) {
            $bankAccount = $employee->bankAccounts()->find($validated['employee_bank_account_id']);
        }

        if (! $bankAccount) {
            $bankAccount = $employee->bankAccounts()->where('is_primary', true)->first()
                ?: $employee->bankAccounts()->first();
        }

        $disk = $isMedical ? 'local' : 'public';
        $files = $request->file('receipts') ?? [$request->file('receipt')];
        $attachments = [];
        try {
            foreach ($files as $file) {
                $path = $file->store('reimbursements/receipts', $disk);
                if (! $path) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['receipts' => 'Lampiran belum berhasil disimpan. Silakan unggah kembali.']);
                }
                $attachments[] = ['path' => $path, 'name' => $file->getClientOriginalName()];
            }
            $payload = [
                'user_id' => $request->user()->accountOwnerId(),
                'employee_id' => $employee->id,
                'category' => $validated['category'] ?? 'Others',
                'employee_bank_account_id' => $bankAccount?->id,
                'bank_name' => $bankAccount?->bank_name,
                'account_number' => $bankAccount?->account_number,
                'account_holder_name' => $bankAccount?->account_holder_name,
                'title' => $validated['title'],
                'description' => $validated['description'],
                'amount' => $validated['amount'],
                'receipt_path' => $attachments[0]['path'],
                'receipt_original_name' => $attachments[0]['name'],
                'attachments' => $attachments,
                'receipt_storage_disk' => $disk,
                'status' => 'pending',
            ];
            if ($isMedical) {
                $reimbursement = $medical->createClaim($employee, $payload + collect($validated)->only(['benefit_category', 'beneficiary_type', 'beneficiary_name', 'expense_date'])->all());
            } else {
                $reimbursement = ReimbursementRequest::query()->create($payload);
            }
        } catch (\Throwable $exception) {
            Storage::disk($disk)->delete(array_column($attachments, 'path'));
            throw $exception;
        }

        return $this->success($this->payload($reimbursement), 'Pengajuan reimbursement berhasil dikirim.', 201);
    }

    public function attachment(Request $request, ReimbursementRequest $reimbursement, int $index)
    {
        abort_unless((int) $reimbursement->user_id === $request->user()->accountOwnerId(), 404);
        if ($request->user()->role === 'user') {
            $employee = $this->resolveRequiredSelfServiceEmployee($request->user());
            abort_unless((int) $reimbursement->employee_id === (int) $employee->id, 404);
        } else {
            abort_unless($request->user()->role !== 'client_supervisor' && $request->user()->hasModulePermission('payrolls'), 403);
            abort_unless(\App\Models\Employee::query()->where('user_id', $request->user()->accountOwnerId())->whereKey($reimbursement->employee_id)->exists(), 404);
        }
        $file = ($reimbursement->attachments ?? [])[$index] ?? null;
        abort_unless($file && $reimbursement->receipt_storage_disk === 'local' && str_starts_with($file['path'], 'reimbursements/receipts/') && Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name']);
    }

    private function payload(ReimbursementRequest $row): array
    {
        return [
            'id' => $row->id,
            'category' => $row->category ?? 'Others',
            'bank_account_id' => $row->employee_bank_account_id,
            'bank_name' => $row->bank_name,
            'account_number' => $row->account_number,
            'account_holder_name' => $row->account_holder_name,
            'title' => $row->title,
            'description' => $row->description,
            'amount' => (string) $row->amount,
            'status' => $row->status,
            'benefit_category' => $row->benefit_category, 'benefit_year' => $row->benefit_year,
            'beneficiary_name' => $row->beneficiary_name, 'beneficiary_type' => $row->beneficiary_type,
            'expense_date' => $row->expense_date?->toDateString(), 'benefit_limit_snapshot' => $row->benefit_limit_snapshot,
            'receipt_url' => $row->receiptAttachments()[0]['url'] ?? null,
            'receipt_name' => $row->receipt_original_name,
            'attachments' => $row->receiptAttachments(),
            'rejection_reason' => $row->rejection_reason,
            'created_at' => $row->created_at?->toIso8601String(),
        ];
    }
}
