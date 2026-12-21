<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAccount;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReimbursementRequest extends Model
{
    use BelongsToAccount, HasFactory;

    public const STATUSES = ['pending', 'approved', 'rejected', 'processing', 'paid'];

    public const CATEGORIES = ['Travels', 'Meals', 'Supplies', 'Others'];

    protected $fillable = [
        'user_id', 'employee_id', 'category', 'employee_bank_account_id',
        'bank_name', 'account_number', 'account_holder_name',
        'title', 'description', 'amount',
        'receipt_path', 'receipt_original_name', 'status', 'approved_by',
        'approved_at', 'rejection_reason', 'processed_by', 'processed_at',
        'finance_notes',
        'attachments',
        'medical_benefit_policy_id', 'benefit_category', 'benefit_year', 'benefit_limit_snapshot',
        'beneficiary_type', 'beneficiary_name', 'expense_date', 'receipt_storage_disk',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'attachments' => 'array',
            'benefit_year' => 'integer', 'benefit_limit_snapshot' => 'decimal:2', 'expense_date' => 'date',
            'approved_at' => 'datetime',
            'processed_at' => 'datetime',
        ];
    }

    public function receiptAttachments(): array
    {
        $files = $this->attachments ?: ($this->receipt_path ? [['path' => $this->receipt_path, 'name' => $this->receipt_original_name]] : []);

        return array_map(fn ($file, $index) => [
            'name' => $file['name'],
            'url' => $this->receipt_storage_disk === 'local'
                ? '/portal/api/reimbursements/'.$this->id.'/attachments/'.$index
                : \Illuminate\Support\Facades\Storage::disk('public')->url($file['path']),
        ], $files, array_keys($files));
    }

    protected static function booted(): void
    {
        static::updating(function (self $claim): void {
            if (! $claim->getOriginal('benefit_category')) {
                return;
            }
            foreach (['amount', 'benefit_category', 'benefit_year', 'medical_benefit_policy_id', 'expense_date', 'employee_id', 'user_id'] as $field) {
                if ($claim->isDirty($field)) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['claim' => 'Data klaim medis yang sudah diajukan tidak dapat diganti. Tolak lalu ajukan ulang bila perlu koreksi.']);
                }
            }
            $allowed = ['pending' => ['approved', 'rejected'], 'approved' => ['processing', 'paid'], 'processing' => ['paid'], 'paid' => [], 'rejected' => []];
            if ($claim->isDirty('status') && ! in_array($claim->status, $allowed[$claim->getOriginal('status')] ?? [], true)) {
                throw \Illuminate\Validation\ValidationException::withMessages(['status' => 'Transisi status klaim medis tidak diperbolehkan.']);
            }
        });
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    public function bankAccount(): BelongsTo
    {
        return $this->belongsTo(EmployeeBankAccount::class, 'employee_bank_account_id');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }
}
