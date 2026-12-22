<?php

namespace App\Services;

use App\Models\CompanySetting;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeDeduction;
use App\Models\EmployeeLeaveBalance;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MasterDataExcelService
{
    public function __construct(
        private readonly LeaveBalanceService $leaveBalanceService,
    ) {}

    public function compensationTemplate(): StreamedResponse
    {
        return $this->streamXlsx(
            'template_tunjangan_potongan.xlsx',
            'Tunjangan & Potongan',
            ['Kode Karyawan', 'Jenis (allowance/deduction)', 'Nama / Tipe', 'Nominal', 'Tipe Hitung (monthly/daily)', 'Tanggal Mulai / Potong (YYYY-MM-DD)', 'Tanggal Selesai (YYYY-MM-DD)', 'Catatan'],
            [
                ['EMP-001', 'allowance', 'Tunjangan Transport', 500000, 'monthly', now()->startOfMonth()->toDateString(), '', 'Contoh tunjangan'],
                ['EMP-001', 'deduction', 'Potongan Koperasi', 150000, '', now()->toDateString(), '', 'Contoh potongan'],
            ],
        );
    }

    public function exportCompensation(int $ownerId): StreamedResponse
    {
        $rows = [];

        $allowances = EmployeeAllowance::forAccount($ownerId)
            ->with('employee:id,employee_code')
            ->orderBy('employee_id')
            ->get();

        foreach ($allowances as $item) {
            $rows[] = [
                $item->employee?->employee_code ?? '',
                'allowance',
                $item->name,
                (float) $item->amount,
                $item->calculation_type,
                $item->effective_start_date?->toDateString() ?? '',
                $item->effective_end_date?->toDateString() ?? '',
                $item->notes ?? '',
            ];
        }

        $deductions = EmployeeDeduction::forAccount($ownerId)
            ->with('employee:id,employee_code')
            ->orderBy('employee_id')
            ->get();

        foreach ($deductions as $item) {
            $rows[] = [
                $item->employee?->employee_code ?? '',
                'deduction',
                $item->type,
                (float) $item->amount,
                '',
                $item->deduction_date?->toDateString() ?? '',
                '',
                $item->notes ?? '',
            ];
        }

        return $this->streamXlsx(
            'export_tunjangan_potongan_'.now()->format('Ymd').'.xlsx',
            'Tunjangan & Potongan',
            ['Kode Karyawan', 'Jenis (allowance/deduction)', 'Nama / Tipe', 'Nominal', 'Tipe Hitung (monthly/daily)', 'Tanggal Mulai / Potong (YYYY-MM-DD)', 'Tanggal Selesai (YYYY-MM-DD)', 'Catatan'],
            $rows,
        );
    }

    /**
     * @return array{imported: int, allowances: int, deductions: int}
     */
    public function importCompensation(int $ownerId, UploadedFile $file): array
    {
        $rawRows = $this->readRows($file);
        $employees = Employee::forAccount($ownerId)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->get(['id', 'employee_code'])
            ->keyBy(fn (Employee $e): string => strtoupper(trim((string) $e->employee_code)));

        $errors = [];
        $parsed = [];

        foreach ($rawRows as $idx => $row) {
            if ($idx === 0) {
                continue;
            }
            $rowNum = $idx + 1;
            $code = strtoupper(trim((string) ($row[0] ?? '')));
            if ($code === '') {
                continue;
            }

            $employee = $employees->get($code);
            if (! $employee) {
                $errors[] = "Baris {$rowNum}: Kode karyawan '{$code}' tidak ditemukan.";
                continue;
            }

            $kind = strtolower(trim((string) ($row[1] ?? '')));
            if (! in_array($kind, ['allowance', 'deduction', 'tunjangan', 'potongan'], true)) {
                $errors[] = "Baris {$rowNum}: Jenis harus 'allowance' atau 'deduction'.";
                continue;
            }
            $kind = in_array($kind, ['allowance', 'tunjangan'], true) ? 'allowance' : 'deduction';

            $name = trim((string) ($row[2] ?? ''));
            if ($name === '') {
                $errors[] = "Baris {$rowNum}: Nama / Tipe wajib diisi.";
                continue;
            }

            $amount = $this->parseNumber($row[3] ?? null);
            if ($amount === null || $amount <= 0) {
                $errors[] = "Baris {$rowNum}: Nominal harus berupa angka lebih dari 0.";
                continue;
            }

            $calcType = EmployeeAllowance::normalizeCalculationType(strtolower(trim((string) ($row[4] ?? 'monthly'))));
            $startDate = $this->parseDate($row[5] ?? null);
            $endDate = $this->parseDate($row[6] ?? null);

            if ($kind === 'deduction' && ! $startDate) {
                $startDate = today()->toDateString();
            }

            $parsed[] = [
                'employee_id' => $employee->id,
                'kind' => $kind,
                'name' => $name,
                'amount' => $amount,
                'calculation_type' => $calcType,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'notes' => trim((string) ($row[7] ?? '')) ?: null,
            ];
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        $allowanceCount = 0;
        $deductionCount = 0;

        DB::transaction(function () use ($ownerId, $parsed, &$allowanceCount, &$deductionCount): void {
            foreach ($parsed as $item) {
                if ($item['kind'] === 'allowance') {
                    EmployeeAllowance::forAccount($ownerId)->create([
                        'user_id' => $ownerId,
                        'employee_id' => $item['employee_id'],
                        'name' => $item['name'],
                        'amount' => $item['amount'],
                        'calculation_type' => $item['calculation_type'],
                        'is_active' => true,
                        'effective_start_date' => $item['start_date'],
                        'effective_end_date' => $item['end_date'],
                        'notes' => $item['notes'],
                    ]);
                    $allowanceCount++;
                } else {
                    EmployeeDeduction::forAccount($ownerId)->create([
                        'user_id' => $ownerId,
                        'employee_id' => $item['employee_id'],
                        'type' => $item['name'],
                        'amount' => $item['amount'],
                        'deduction_date' => $item['start_date'] ?? today()->toDateString(),
                        'notes' => $item['notes'],
                    ]);
                    $deductionCount++;
                }
            }
        });

        return [
            'imported' => $allowanceCount + $deductionCount,
            'allowances' => $allowanceCount,
            'deductions' => $deductionCount,
        ];
    }

    public function savingInitialTemplate(int $ownerId): StreamedResponse
    {
        return $this->exportSavingInitial($ownerId, 'template_saldo_awal_tabungan.xlsx');
    }

    public function exportSavingInitial(int $ownerId, ?string $filename = null): StreamedResponse
    {
        $employees = Employee::forAccount($ownerId)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['employee_code', 'first_name', 'last_name', 'company_saving_initial_balance']);

        $rows = $employees->map(fn (Employee $e): array => [
            $e->employee_code,
            $e->full_name,
            (float) ($e->company_saving_initial_balance ?? 0),
            (float) ($e->company_saving_initial_balance ?? 0),
        ])->all();

        return $this->streamXlsx(
            $filename ?? 'export_saldo_awal_tabungan_'.now()->format('Ymd').'.xlsx',
            'Saldo Awal Tabungan',
            ['Kode Karyawan', 'Nama Karyawan', 'Saldo Awal Saat Ini', 'Saldo Awal Baru'],
            $rows,
        );
    }

    /**
     * @return array{updated: int, skipped: int}
     */
    public function importSavingInitial(int $ownerId, UploadedFile $file, bool $overwrite = false): array
    {
        $rawRows = $this->readRows($file);
        $employees = Employee::forAccount($ownerId)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->get(['id', 'employee_code', 'company_saving_initial_balance'])
            ->keyBy(fn (Employee $e): string => strtoupper(trim((string) $e->employee_code)));

        $errors = [];
        $parsed = [];

        foreach ($rawRows as $idx => $row) {
            if ($idx === 0) {
                continue;
            }
            $rowNum = $idx + 1;
            $code = strtoupper(trim((string) ($row[0] ?? '')));
            if ($code === '') {
                continue;
            }

            $employee = $employees->get($code);
            if (! $employee) {
                $errors[] = "Baris {$rowNum}: Kode karyawan '{$code}' tidak ditemukan.";
                continue;
            }

            $amount = $this->parseNumber($row[3] ?? null);
            if ($amount === null || $amount < 0) {
                $errors[] = "Baris {$rowNum}: Saldo Awal Baru harus angka >= 0.";
                continue;
            }

            $parsed[] = ['employee' => $employee, 'amount' => round($amount, 2)];
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        $updated = 0;
        $skipped = 0;

        DB::transaction(function () use ($parsed, $overwrite, &$updated, &$skipped): void {
            foreach ($parsed as $item) {
                /** @var Employee $employee */
                $employee = $item['employee'];
                $current = (float) ($employee->company_saving_initial_balance ?? 0);

                if (! $overwrite && $current > 0) {
                    $skipped++;
                    continue;
                }

                $employee->update(['company_saving_initial_balance' => $item['amount']]);
                $updated++;
            }
        });

        return ['updated' => $updated, 'skipped' => $skipped];
    }

    public function leaveBalanceTemplate(int $ownerId, int $year): StreamedResponse
    {
        return $this->exportLeaveBalance($ownerId, $year, "template_penyesuaian_saldo_cuti_{$year}.xlsx", true);
    }

    public function exportLeaveBalance(int $ownerId, int $year, ?string $filename = null, bool $isTemplate = false): StreamedResponse
    {
        $employees = Employee::forAccount($ownerId)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get(['id', 'employee_code', 'first_name', 'last_name']);

        $balances = EmployeeLeaveBalance::forAccount($ownerId)
            ->where('year', $year)
            ->where('leave_type', 'annual')
            ->get()
            ->keyBy('employee_id');

        $rows = $employees->map(function (Employee $e) use ($balances, $year, $isTemplate): array {
            $bal = $balances->get($e->id);

            return [
                $e->employee_code,
                $e->full_name,
                'annual',
                $year,
                $bal ? $bal->remainingBalance() : 0,
                $isTemplate ? 0 : '',
                $isTemplate ? 'Saldo awal / penyesuaian' : '',
            ];
        })->all();

        return $this->streamXlsx(
            $filename ?? "export_saldo_cuti_{$year}.xlsx",
            "Saldo Cuti {$year}",
            ['Kode Karyawan', 'Nama Karyawan', 'Jenis Cuti', 'Tahun', 'Sisa Saat Ini', 'Penyesuaian (+/- Hari)', 'Keterangan'],
            $rows,
        );
    }

    /**
     * @return array{adjusted: int, skipped: int}
     */
    public function importLeaveBalance(int $ownerId, UploadedFile $file): array
    {
        $rawRows = $this->readRows($file);
        $allowedTypes = CompanySetting::forAccount($ownerId)->first()?->allowed_leave_types ?? CompanySetting::DEFAULT_LEAVE_TYPES;

        $employees = Employee::forAccount($ownerId)
            ->withoutGlobalScope('sub_user_sub_company_records')
            ->get()
            ->keyBy(fn (Employee $e): string => strtoupper(trim((string) $e->employee_code)));

        $errors = [];
        $parsed = [];

        foreach ($rawRows as $idx => $row) {
            if ($idx === 0) {
                continue;
            }
            $rowNum = $idx + 1;
            $code = strtoupper(trim((string) ($row[0] ?? '')));
            if ($code === '') {
                continue;
            }

            $employee = $employees->get($code);
            if (! $employee) {
                $errors[] = "Baris {$rowNum}: Kode karyawan '{$code}' tidak ditemukan.";
                continue;
            }

            $leaveType = strtolower(trim((string) ($row[2] ?? 'annual')));
            if (! in_array($leaveType, $allowedTypes, true)) {
                $errors[] = "Baris {$rowNum}: Jenis cuti '{$leaveType}' tidak diizinkan.";
                continue;
            }

            $year = (int) ($row[3] ?? now()->year);
            if ($year < 2000 || $year > 2100) {
                $errors[] = "Baris {$rowNum}: Tahun '{$year}' tidak valid.";
                continue;
            }

            $adjustment = $this->parseNumber($row[5] ?? null);
            if ($adjustment === null) {
                $errors[] = "Baris {$rowNum}: Penyesuaian (+/- Hari) harus berupa angka.";
                continue;
            }
            if (abs($adjustment) < 0.0001) {
                continue;
            }

            $description = trim((string) ($row[6] ?? '')) ?: 'Impor penyesuaian saldo cuti via Excel';

            $parsed[] = [
                'employee' => $employee,
                'leave_type' => $leaveType,
                'year' => $year,
                'amount' => round($adjustment, 2),
                'description' => $description,
            ];
        }

        if (! empty($errors)) {
            throw ValidationException::withMessages(['file' => $errors]);
        }

        $adjusted = 0;
        DB::transaction(function () use ($parsed, &$adjusted): void {
            foreach ($parsed as $item) {
                $this->leaveBalanceService->adjustBalance(
                    $item['employee'],
                    $item['leave_type'],
                    $item['year'],
                    $item['amount'],
                    $item['description'],
                );
                $adjusted++;
            }
        });

        return [
            'adjusted' => $adjusted,
            'skipped' => max(0, count($rawRows) - 1 - $adjusted),
        ];
    }

    /**
     * @return list<list<mixed>>
     */
    private function readRows(UploadedFile $file): array
    {
        $spreadsheet = \App\Support\SafeSpreadsheetLoader::load($file->getRealPath(), true);

        return $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
    }

    private function parseNumber(mixed $value): ?float
    {
        if ($value === null || $value === '') {
            return null;
        }
        if (is_numeric($value)) {
            return (float) $value;
        }
        $normalized = str_replace(['Rp', 'rp', ' ', '.'], '', (string) $value);
        $normalized = str_replace(',', '.', $normalized);

        return is_numeric($normalized) ? (float) $normalized : null;
    }

    private function parseDate(mixed $value): ?string
    {
        if ($value === null || trim((string) $value) === '') {
            return null;
        }

        try {
            return Carbon::parse(trim((string) $value))->toDateString();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<mixed>>  $rows
     */
    private function streamXlsx(string $filename, string $title, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($title, $headers, $rows): void {
            $spreadsheet = new Spreadsheet;
            $sheet = $spreadsheet->getActiveSheet();
            $sheet->setTitle(substr($title, 0, 31));

            foreach ($headers as $idx => $heading) {
                $col = Coordinate::stringFromColumnIndex($idx + 1);
                $sheet->setCellValue($col.'1', $heading);
                $sheet->getColumnDimension($col)->setAutoSize(true);
            }

            $lastCol = Coordinate::stringFromColumnIndex(max(1, count($headers)));
            $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);

            if (! empty($rows)) {
                $sheet->fromArray($rows, null, 'A2');
            }

            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
