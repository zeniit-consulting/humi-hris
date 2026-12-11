<?php

namespace Database\Seeders;

use App\Models\CompanySetting;
use App\Models\Division;
use App\Models\Employee;
use App\Models\EmployeeAllowance;
use App\Models\EmployeeAttendance;
use App\Models\EmployeeDeduction;
use App\Models\EmployeeLeaveBalance;
use App\Models\EmployeeSchedule;
use App\Models\LeaveRequest;
use App\Models\OvertimeRequest;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Models\Position;
use App\Models\User;
use App\Models\WorkShift;
use App\Services\AttendanceStatusService;
use App\Services\PayrollGenerationService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class November2026PayrollTestingSeeder extends Seeder
{
    public function run(): void
    {
        $targetEmail = env('SEED_USER_EMAIL');
        $targetUserId = env('SEED_USER_ID');

        $owner = null;
        if ($targetEmail) {
            $owner = User::query()->where('email', $targetEmail)->first();
        } elseif ($targetUserId) {
            $owner = User::query()->find($targetUserId);
        }

        if (! $owner) {
            $owner = User::query()->where('role', 'admin')->whereNull('parent_user_id')->orderBy('id')->first()
                ?? User::query()->first();
        }

        if (! $owner) {
            $this->command?->error('No admin owner user found.');

            return;
        }

        $ownerId = $owner->id;
        $this->command?->info("Seeding November 2026 payroll test scenario for: {$owner->name} ({$owner->email}, ID: {$ownerId})");

        $setting = CompanySetting::query()->withoutGlobalScopes()->firstOrCreate(
            ['user_id' => $ownerId],
            ['name' => $owner->company_name ?: 'PT ABC'],
        );

        $setting->update([
            'working_days_type' => '5_days',
            'active_working_days' => 22,
            'late_penalty_enabled' => true,
            'late_tolerance_minutes' => 15,
            'late_penalty_type' => 'tiered',
            'late_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 15, 'penalty_amount' => 0, 'description' => 'Toleransi 15 menit'],
                ['from_minute' => 16, 'to_minute' => 30, 'penalty_amount' => 20000, 'description' => 'Terlambat 16-30 menit'],
                ['from_minute' => 31, 'to_minute' => 60, 'penalty_amount' => 50000, 'description' => 'Terlambat 31-60 menit'],
            ],
            'late_half_day_enabled' => true,
            'late_half_day_cutoff_minutes' => 60,
            'late_half_day_penalty_type' => 'prorate_half_day',
            'late_half_day_deduct_leave' => false,
            'early_leave_penalty_enabled' => true,
            'early_leave_tolerance_minutes' => 0,
            'early_leave_penalty_type' => 'tiered',
            'early_leave_penalty_tiers' => [
                ['from_minute' => 1, 'to_minute' => 30, 'penalty_amount' => 15000, 'description' => 'Pulang awal 1-30 menit'],
                ['from_minute' => 31, 'to_minute' => 60, 'penalty_amount' => 30000, 'description' => 'Pulang awal 31-60 menit'],
                ['from_minute' => 61, 'to_minute' => 120, 'penalty_amount' => 50000, 'description' => 'Pulang awal 61-120 menit'],
            ],
            'unrecorded_cutoff_penalty_enabled' => true,
            'bpjs_kesehatan_enabled' => true,
            'bpjs_ketenagakerjaan_enabled' => true,
            'bpjs_jkk_enabled' => true,
            'bpjs_jkm_enabled' => true,
            'bpjs_jht_enabled' => true,
            'bpjs_jp_enabled' => true,
            'bpjs_kesehatan_default_class' => 'I',
            'bpjs_kesehatan_wage_cap' => 12000000,
            'bpjs_jp_wage_cap' => 10042300,
            'bpjs_jkk_rate' => 0.24,
            'overtime_calculation_mode' => 'hourly',
            'overtime_rate_type' => 'formula',
            'overtime_hour_divisor' => 173,
            'overtime_multiplier_hour1' => 1.5,
            'overtime_multiplier_subsequent' => 2.0,
        ]);

        // Ensure standard shifts exist
        $shiftP1 = WorkShift::query()->withoutGlobalScopes()->firstOrCreate(
            ['user_id' => $ownerId, 'code' => '0817'],
            [
                'name' => 'Shift Pagi (08-17)',
                'start_time' => '08:00:00',
                'end_time' => '17:00:00',
                'late_tolerance_minutes' => 15,
                'is_day_off' => false,
                'is_wfa' => false,
            ],
        );

        $shiftP2 = WorkShift::query()->withoutGlobalScopes()->firstOrCreate(
            ['user_id' => $ownerId, 'code' => '0918'],
            [
                'name' => 'Shift Reguler (09-18)',
                'start_time' => '09:00:00',
                'end_time' => '18:00:00',
                'late_tolerance_minutes' => 15,
                'is_day_off' => false,
                'is_wfa' => false,
            ],
        );

        WorkShift::query()->withoutGlobalScopes()->firstOrCreate(
            ['user_id' => $ownerId, 'code' => 'OFF'],
            [
                'name' => 'OFF',
                'start_time' => null,
                'end_time' => null,
                'late_tolerance_minutes' => 0,
                'is_day_off' => true,
                'is_wfa' => false,
            ],
        );

        // Ensure at least 12 active employees exist
        $employees = Employee::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->where('is_active', true)
            ->where('employment_status', '!=', 'resigned')
            ->orderBy('id')
            ->get();

        if ($employees->count() < 12) {
            $division = Division::query()->withoutGlobalScopes()->firstOrCreate(
                ['user_id' => $ownerId, 'code' => 'OPS'],
                ['name' => 'Operasional', 'is_active' => true],
            );
            $position = Position::query()->withoutGlobalScopes()->firstOrCreate(
                ['user_id' => $ownerId, 'code' => 'STF'],
                ['division_id' => $division->id, 'name' => 'Staff', 'level' => '4', 'is_active' => true],
            );

            $samplePeople = [
                ['Adi', 'Pratama', 8500000, 'TK/0'],
                ['Rina', 'Wulandari', 9200000, 'K/0'],
                ['Bagas', 'Setiawan', 6800000, 'TK/0'],
                ['Siti', 'Nurhaliza', 7800000, 'K/1'],
                ['Dimas', 'Kurniawan', 11500000, 'K/2'],
                ['Nadia', 'Kusuma', 7200000, 'TK/0'],
                ['Fajar', 'Hidayat', 6500000, 'TK/1'],
                ['Maya', 'Anggraini', 9800000, 'K/1'],
                ['Reza', 'Mahendra', 12400000, 'K/2'],
                ['Putri', 'Rahmawati', 7000000, 'TK/0'],
                ['Hendra', 'Wijaya', 8800000, 'K/0'],
                ['Tania', 'Lestari', 10500000, 'K/1'],
            ];

            $needed = 12 - $employees->count();
            for ($i = 0; $i < $needed; $i++) {
                [$firstName, $lastName, $salary, $ptkp] = $samplePeople[$i % count($samplePeople)];
                $num = str_pad((string) ($employees->count() + $i + 1), 4, '0', STR_PAD_LEFT);
                Employee::query()->create([
                    'user_id' => $ownerId,
                    'employee_code' => 'EMP-NOV-'.$num,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => strtolower("{$firstName}.{$lastName}.{$num}@example.com"),
                    'phone' => '0812'.str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT),
                    'hire_date' => '2025-01-01',
                    'employment_status' => 'active',
                    'employment_type' => 'PKWTT',
                    'division_id' => $division->id,
                    'position_id' => $position->id,
                    'base_salary' => $salary,
                    'salary_type' => 'gross',
                    'pph21_enabled' => true,
                    'pph21_method' => 'ter_bulanan',
                    'ptkp_category' => $ptkp,
                    'bpjs_kesehatan_enabled' => true,
                    'bpjs_ketenagakerjaan_enabled' => true,
                    'timezone' => 'Asia/Jakarta',
                    'is_active' => true,
                ]);
            }

            $employees = Employee::query()
                ->withoutGlobalScopes()
                ->where('user_id', $ownerId)
                ->where('is_active', true)
                ->where('employment_status', '!=', 'resigned')
                ->orderBy('id')
                ->get();
        }

        $emps = $employees->values();
        $empCount = $emps->count();
        $ptkpPool = ['TK/0', 'TK/1', 'K/0', 'K/1', 'K/2', 'K/0'];

        // Ensure complete payroll profile (BPJS, TER PPh21, Private Insurance, TZ, Leave Balance, Allowances)
        foreach ($emps as $idx => $employee) {
            $pph21Method = match (true) {
                $idx === 1 || $idx === 8 => 'ter_bulanan_net',
                $idx === 4 || $idx === 12 => 'ter_bulanan_gross_up',
                default => 'ter_bulanan',
            };
            $hasPrivateInsurance = in_array($idx, [1, 4, 8, 12], true);

            $employee->update([
                'timezone' => $employee->timezone ?: 'Asia/Jakarta',
                'is_whitelisted' => false,
                'pph21_enabled' => true,
                'pph21_method' => $pph21Method,
                'ptkp_category' => $employee->ptkp_category ?: $ptkpPool[$idx % count($ptkpPool)],
                'bpjs_kesehatan_enabled' => true,
                'bpjs_ketenagakerjaan_enabled' => true,
                'bpjs_jkk_enabled' => true,
                'bpjs_jkm_enabled' => true,
                'bpjs_jht_enabled' => true,
                'bpjs_jp_enabled' => true,
                'bpjs_kesehatan_class' => $employee->bpjs_kesehatan_class ?: 'I',
                'private_insurance_enabled' => $hasPrivateInsurance,
                'private_insurance_name' => $hasPrivateInsurance ? 'Asuransi Kesehatan Mandiri' : $employee->private_insurance_name,
                'private_insurance_nominal' => $hasPrivateInsurance ? 250000 : ($employee->private_insurance_nominal ?? 0),
                'hire_date' => $employee->hire_date && $employee->hire_date->lte(Carbon::parse('2026-10-01'))
                    ? $employee->hire_date
                    : '2025-01-01',
            ]);

            // Ensure employee has annual leave balance for 2026
            EmployeeLeaveBalance::query()->withoutGlobalScopes()->updateOrCreate(
                [
                    'employee_id' => $employee->id,
                    'leave_type' => 'annual',
                    'year' => 2026,
                ],
                [
                    'user_id' => $ownerId,
                    'policy_type' => 'annual',
                    'total_quota' => 12,
                    'accrued_days' => 12,
                    'used_days' => 0,
                    'adjusted_days' => 0,
                ],
            );

            // Ensure every employee has at least fixed monthly allowances
            $existingAllowanceCount = EmployeeAllowance::query()
                ->withoutGlobalScopes()
                ->where('employee_id', $employee->id)
                ->where('is_active', true)
                ->count();

            if ($existingAllowanceCount === 0) {
                EmployeeAllowance::query()->create([
                    'user_id' => $ownerId,
                    'employee_id' => $employee->id,
                    'name' => 'Tunjangan Makan',
                    'amount' => 450000,
                    'calculation_type' => 'monthly',
                    'is_active' => true,
                    'effective_start_date' => '2026-01-01',
                ]);
                EmployeeAllowance::query()->create([
                    'user_id' => $ownerId,
                    'employee_id' => $employee->id,
                    'name' => 'Tunjangan Transport',
                    'amount' => 550000,
                    'calculation_type' => 'monthly',
                    'is_active' => true,
                    'effective_start_date' => '2026-01-01',
                ]);
            }

            // Give two employees a daily allowance as well for realistic daily breakdown testing
            if (in_array($idx, [0, 5], true)) {
                EmployeeAllowance::query()->withoutGlobalScopes()->updateOrCreate(
                    [
                        'user_id' => $ownerId,
                        'employee_id' => $employee->id,
                        'name' => 'Uang Kehadiran Harian',
                    ],
                    [
                        'amount' => 35000,
                        'calculation_type' => 'daily',
                        'is_active' => true,
                        'effective_start_date' => '2026-01-01',
                    ],
                );
            }
        }

        $empAt = fn (int $idx): Employee => $emps[$idx % $empCount];

        // Cover full cutoff union for period 2026-11 (2026-10-29..2026-11-30)
        $startDate = Carbon::parse('2026-10-29');
        $endDate = Carbon::parse('2026-11-30');
        $employeeIds = $emps->pluck('id')->all();

        // 1. Clear existing November range data to keep seeding clean and idempotent
        EmployeeSchedule::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->delete();

        EmployeeAttendance::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->whereBetween('attendance_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->forceDelete();

        LeaveRequest::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->whereDate('start_date', '<=', $endDate->toDateString())
            ->whereDate('end_date', '>=', $startDate->toDateString())
            ->delete();

        OvertimeRequest::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->whereBetween('work_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->delete();

        EmployeeDeduction::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->whereBetween('deduction_date', [$startDate->toDateString(), $endDate->toDateString()])
            ->delete();

        // 2. Build 5-day workweek schedules (Mon-Fri working, Sat-Sun OFF)
        $shiftForEmployee = [];
        foreach ($emps as $idx => $employee) {
            // Mix P1 (08-17) and P2 (09-18) across teams
            $shiftForEmployee[$employee->id] = ($idx % 3 === 2) ? $shiftP2 : $shiftP1;
        }

        $scheduleRows = [];
        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            $isWeekend = $date->isWeekend();
            $dateStr = $date->toDateString();

            foreach ($emps as $employee) {
                $empShift = $shiftForEmployee[$employee->id];
                $scheduleRows[] = [
                    'user_id' => $ownerId,
                    'employee_id' => $employee->id,
                    'work_date' => $dateStr,
                    'shift_code' => $isWeekend ? 'OFF' : $empShift->code,
                    'start_time' => $isWeekend ? null : $empShift->start_time,
                    'end_time' => $isWeekend ? null : $empShift->end_time,
                    'is_day_off' => $isWeekend,
                    'is_wfa' => false,
                    'notes' => $isWeekend ? 'Libur Akhir Pekan' : null,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($scheduleRows, 300) as $chunk) {
            DB::table('employee_schedules')->insert($chunk);
        }

        // 3. Seed Leaves: annual leave, special leave ('other'), unpaid leave, and sick leave
        $leaveSpecs = [
            // Annual Leave (Paid)
            [
                'employee' => $empAt(0),
                'leave_type' => 'annual',
                'start_date' => '2026-11-05',
                'end_date' => '2026-11-06',
                'total_days' => 2,
                'reason' => 'Cuti Tahunan - Acara Keluarga',
            ],
            [
                'employee' => $empAt(7),
                'leave_type' => 'annual',
                'start_date' => '2026-11-19',
                'end_date' => '2026-11-20',
                'total_days' => 2,
                'reason' => 'Cuti Tahunan - Pulang Kampung',
            ],
            [
                'employee' => $empAt(15),
                'leave_type' => 'annual',
                'start_date' => '2026-11-13',
                'end_date' => '2026-11-13',
                'total_days' => 1,
                'reason' => 'Cuti Tahunan - Urusan Pribadi',
            ],
            [
                'employee' => $empAt(19),
                'leave_type' => 'annual',
                'start_date' => '2026-11-24',
                'end_date' => '2026-11-25',
                'total_days' => 2,
                'reason' => 'Cuti Tahunan - Istirahat',
            ],
            // Special Leave / Cuti Khusus ('other' in HRIS leave schema -> Paid)
            [
                'employee' => $empAt(3),
                'leave_type' => 'other',
                'start_date' => '2026-11-04',
                'end_date' => '2026-11-06',
                'total_days' => 3,
                'reason' => 'Special Leave - Cuti Menikah',
            ],
            [
                'employee' => $empAt(12),
                'leave_type' => 'other',
                'start_date' => '2026-11-16',
                'end_date' => '2026-11-17',
                'total_days' => 2,
                'reason' => 'Special Leave - Kelahiran Anak',
            ],
            // Unpaid Leave (Deducted in Payroll)
            [
                'employee' => $empAt(2),
                'leave_type' => 'unpaid',
                'start_date' => '2026-11-11',
                'end_date' => '2026-11-12',
                'total_days' => 2,
                'reason' => 'Unpaid Leave - Keperluan Pribadi',
            ],
            [
                'employee' => $empAt(9),
                'leave_type' => 'unpaid',
                'start_date' => '2026-11-18',
                'end_date' => '2026-11-18',
                'total_days' => 1,
                'reason' => 'Unpaid Leave - Urusan Keluarga Luar Kota',
            ],
            [
                'employee' => $empAt(22),
                'leave_type' => 'unpaid',
                'start_date' => '2026-11-23',
                'end_date' => '2026-11-23',
                'total_days' => 1,
                'reason' => 'Unpaid Leave - Izin Pribadi',
            ],
            // Sick Leave (Paid)
            [
                'employee' => $empAt(5),
                'leave_type' => 'sick',
                'start_date' => '2026-11-03',
                'end_date' => '2026-11-04',
                'total_days' => 2,
                'reason' => 'Izin Sakit - Surat Keterangan Dokter',
            ],
            [
                'employee' => $empAt(17),
                'leave_type' => 'sick',
                'start_date' => '2026-11-10',
                'end_date' => '2026-11-10',
                'total_days' => 1,
                'reason' => 'Izin Sakit - Rawat Jalan',
            ],
        ];

        $approvedLeavesMap = [];
        $annualUsedByEmp = [];

        foreach ($leaveSpecs as $spec) {
            /** @var Employee $emp */
            $emp = $spec['employee'];
            LeaveRequest::query()->create([
                'user_id' => $ownerId,
                'employee_id' => $emp->id,
                'leave_type' => $spec['leave_type'],
                'start_date' => $spec['start_date'],
                'end_date' => $spec['end_date'],
                'total_days' => $spec['total_days'],
                'reason' => $spec['reason'],
                'status' => 'approved',
                'approved_by' => $ownerId,
                'approved_at' => Carbon::parse($spec['start_date'].' 09:00:00', 'Asia/Jakarta')->utc(),
            ]);

            if ($spec['leave_type'] === 'annual') {
                $annualUsedByEmp[$emp->id] = ($annualUsedByEmp[$emp->id] ?? 0) + $spec['total_days'];
            }

            $lStart = Carbon::parse($spec['start_date']);
            $lEnd = Carbon::parse($spec['end_date']);
            for ($d = $lStart->copy(); $d->lte($lEnd); $d->addDay()) {
                $approvedLeavesMap[$emp->id][$d->toDateString()] = $spec['reason'];
            }
        }

        foreach ($annualUsedByEmp as $empId => $usedDays) {
            EmployeeLeaveBalance::query()
                ->withoutGlobalScopes()
                ->where('employee_id', $empId)
                ->where('leave_type', 'annual')
                ->where('year', 2026)
                ->update(['used_days' => $usedDays]);
        }

        // 4. Seed Alpha (Absent) schedule map
        $absentMap = [
            $empAt(1)->id => ['2026-11-09', '2026-11-19'], // 2 hari Alfa
            $empAt(6)->id => ['2026-11-12'],               // 1 hari Alfa
            $empAt(14)->id => ['2026-11-23'],              // 1 hari Alfa
            $empAt(20)->id => ['2026-11-16'],              // 1 hari Alfa
        ];

        // 5. Seed Approved Overtime Requests (Regular weekday overtime + Weekend overtime + Event overtime)
        $overtimeSpecs = [
            [$empAt(0), '2026-11-10', '17:00:00', '20:00:00', 0, 3.0, 'Rekonsiliasi & Laporan Penutupan', false, null, 0],
            [$empAt(0), '2026-11-21', '09:00:00', '13:00:00', 0, 4.0, 'Maintenance Server Akhir Pekan', false, null, 0],
            [$empAt(4), '2026-11-12', '17:00:00', '19:30:00', 0, 2.5, 'Deployment & Uji Kualitas Sistem', false, null, 0],
            [$empAt(8), '2026-11-05', '18:00:00', '20:00:00', 0, 2.0, 'Persiapan Audit Internal', false, null, 0],
            [$empAt(10), '2026-11-19', '17:00:00', '20:00:00', 0, 3.0, 'Stock Opname Gudang', false, null, 0],
            [$empAt(11), '2026-11-14', '09:00:00', '15:00:00', 60, 5.0, 'Dukungan Event Klien Nasional', true, 'Event Expo Jakarta', 350000],
            [$empAt(16), '2026-11-24', '17:00:00', '19:00:00', 0, 2.0, 'Finalisasi Administrasi Bulan Berjalan', false, null, 0],
            [$empAt(20), '2026-11-17', '18:00:00', '21:00:00', 0, 3.0, 'Migrasi & Backup Database', false, null, 0],
            [$empAt(23), '2026-11-25', '17:00:00', '19:30:00', 0, 2.5, 'Penyelesaian Tagihan Vendor', false, null, 0],
        ];

        $overtimeCheckoutMap = [];
        foreach ($overtimeSpecs as [$emp, $workDate, $sTime, $eTime, $breakMin, $hours, $reason, $isEvent, $eventName, $eventNominal]) {
            OvertimeRequest::query()->create([
                'user_id' => $ownerId,
                'employee_id' => $emp->id,
                'work_date' => $workDate,
                'start_time' => $sTime,
                'end_time' => $eTime,
                'break_minutes' => $breakMin,
                'total_hours' => $hours,
                'reason' => $reason,
                'status' => 'approved',
                'is_event' => $isEvent,
                'event_name' => $eventName,
                'event_nominal' => $eventNominal,
                'approved_by' => $ownerId,
                'approved_at' => Carbon::parse($workDate.' 20:30:00', 'Asia/Jakarta')->utc(),
            ]);

            if (! Carbon::parse($workDate)->isWeekend()) {
                $overtimeCheckoutMap[$emp->id][$workDate] = $eTime;
            }
        }

        // 6. Seed Kasbon, Denda Manual, & Potongan Lain-Lain for November 2026
        $deductionSpecs = [
            // Kasbon
            ['emp' => $empAt(1), 'type' => 'kasbon', 'amount' => 450000, 'date' => '2026-11-10', 'notes' => 'Kasbon Cicilan 1/3 - Pendidikan', 'group' => 'KSB-NOV-01', 'num' => 1, 'count' => 3, 'total' => 1350000],
            ['emp' => $empAt(4), 'type' => 'kasbon', 'amount' => 600000, 'date' => '2026-11-12', 'notes' => 'Kasbon Cicilan 2/3 - Renovasi Rumah', 'group' => 'KSB-NOV-02', 'num' => 2, 'count' => 3, 'total' => 1800000],
            ['emp' => $empAt(7), 'type' => 'kasbon', 'amount' => 350000, 'date' => '2026-11-15', 'notes' => 'Kasbon Darurat November', 'group' => null, 'num' => 1, 'count' => 1, 'total' => 350000],
            ['emp' => $empAt(11), 'type' => 'kasbon', 'amount' => 500000, 'date' => '2026-11-18', 'notes' => 'Kasbon Cicilan 1/2 - Keperluan Keluarga', 'group' => 'KSB-NOV-03', 'num' => 1, 'count' => 2, 'total' => 1000000],
            ['emp' => $empAt(16), 'type' => 'kasbon', 'amount' => 300000, 'date' => '2026-11-20', 'notes' => 'Kasbon Bulanan November', 'group' => null, 'num' => 1, 'count' => 1, 'total' => 300000],
            ['emp' => $empAt(21), 'type' => 'kasbon', 'amount' => 750000, 'date' => '2026-11-22', 'notes' => 'Kasbon Cicilan 1/4 - Kendaraan', 'group' => 'KSB-NOV-04', 'num' => 1, 'count' => 4, 'total' => 3000000],
            // Denda manual (masuk rincian denda payroll)
            ['emp' => $empAt(6), 'type' => 'denda', 'amount' => 100000, 'date' => '2026-11-18', 'notes' => 'Denda Kerusakan Peralatan Kerja', 'group' => null, 'num' => 1, 'count' => 1, 'total' => null],
            ['emp' => $empAt(13), 'type' => 'denda', 'amount' => 75000, 'date' => '2026-11-20', 'notes' => 'Denda Keterlambatan Laporan', 'group' => null, 'num' => 1, 'count' => 1, 'total' => null],
            ['emp' => $empAt(15), 'type' => 'denda', 'amount' => 50000, 'date' => '2026-11-16', 'notes' => 'Denda Kehilangan ID Card', 'group' => null, 'num' => 1, 'count' => 1, 'total' => null],
            ['emp' => $empAt(22), 'type' => 'kasbon', 'amount' => 250000, 'date' => '2026-11-21', 'notes' => 'Kasbon Keperluan Transport November', 'group' => null, 'num' => 1, 'count' => 1, 'total' => 250000],
        ];

        foreach ($deductionSpecs as $ded) {
            EmployeeDeduction::query()->create([
                'user_id' => $ownerId,
                'employee_id' => $ded['emp']->id,
                'type' => $ded['type'],
                'amount' => $ded['amount'],
                'deduction_date' => $ded['date'],
                'notes' => $ded['notes'],
                'installment_group_id' => $ded['group'],
                'installment_number' => $ded['num'],
                'installment_count' => $ded['count'],
                'total_amount' => $ded['total'],
            ]);
        }

        // 7. Build Realistic Attendances across 2026-10-29..2026-11-30 (weekdays only; weekends OFF)
        // Map specific late/early anomalies: [employee_id => [date => [late_minutes, early_minutes, custom_note]]]
        $anomalies = [
            $empAt(0)->id => [
                '2026-11-03' => [24, 0, 'Terlambat 24 menit (macet pagi)'],
                '2026-11-17' => [42, 0, 'Terlambat 42 menit (hujan deras)'],
            ],
            $empAt(4)->id => [
                '2026-11-06' => [20, 0, 'Terlambat 20 menit'],
                '2026-11-13' => [0, 35, 'Pulang lebih awal 35 menit (urusan keluarga)'],
            ],
            $empAt(8)->id => [
                '2026-11-11' => [75, 0, 'Terlambat 75 menit (setengah hari prorata)'],
            ],
            $empAt(10)->id => [
                '2026-11-09' => [10, 0, 'Terlambat 10 menit (dalam toleransi 15 menit)'],
                '2026-11-20' => [0, 25, 'Pulang lebih awal 25 menit'],
            ],
            $empAt(13)->id => [
                '2026-11-16' => [38, 0, 'Terlambat 38 menit'],
            ],
            $empAt(18)->id => [
                '2026-11-18' => [85, 0, 'Terlambat 85 menit (setengah hari prorata)'],
            ],
            $empAt(21)->id => [
                '2026-11-10' => [28, 20, 'Terlambat 28 menit & pulang lebih awal 20 menit'],
            ],
        ];

        $statusService = app(AttendanceStatusService::class);
        $attendanceRows = [];
        $baseLat = -6.6035876;
        $baseLng = 106.7967739;

        for ($date = $startDate->copy(); $date->lte($endDate); $date->addDay()) {
            if ($date->isWeekend()) {
                continue;
            }

            $dateStr = $date->toDateString();

            foreach ($emps as $empIdx => $employee) {
                $empShift = $shiftForEmployee[$employee->id];
                $tz = $employee->timezone ?: 'Asia/Jakarta';

                // Check Alpha first (no clock in & no clock out)
                if (in_array($dateStr, $absentMap[$employee->id] ?? [], true)) {
                    $attendanceRows[] = [
                        'user_id' => $ownerId,
                        'employee_id' => $employee->id,
                        'shift_id' => $empShift->id,
                        'attendance_date' => $dateStr,
                        'timezone' => $tz,
                        'status' => 'absent',
                        'late_minutes' => null,
                        'late_level' => null,
                        'late_penalty' => 0.0,
                        'early_leave_minutes' => null,
                        'early_leave_penalty' => 0.0,
                        'is_half_day' => false,
                        'check_in_at' => null,
                        'check_out_at' => null,
                        'check_in_latitude' => null,
                        'check_in_longitude' => null,
                        'check_out_latitude' => null,
                        'check_out_longitude' => null,
                        'notes' => 'Alpha (tidak melakukan clock in & clock out)',
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    continue;
                }

                // Check Approved Leave
                if (isset($approvedLeavesMap[$employee->id][$dateStr])) {
                    $attendanceRows[] = [
                        'user_id' => $ownerId,
                        'employee_id' => $employee->id,
                        'shift_id' => $empShift->id,
                        'attendance_date' => $dateStr,
                        'timezone' => $tz,
                        'status' => 'on_leave',
                        'late_minutes' => null,
                        'late_level' => null,
                        'late_penalty' => 0.0,
                        'early_leave_minutes' => null,
                        'early_leave_penalty' => 0.0,
                        'is_half_day' => false,
                        'check_in_at' => null,
                        'check_out_at' => null,
                        'check_in_latitude' => null,
                        'check_in_longitude' => null,
                        'check_out_latitude' => null,
                        'check_out_longitude' => null,
                        'notes' => $approvedLeavesMap[$employee->id][$dateStr],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];

                    continue;
                }

                // Normal or anomaly attendance
                $shiftStart = Carbon::parse($dateStr.' '.$empShift->start_time, $tz);
                $shiftEnd = Carbon::parse($dateStr.' '.$empShift->end_time, $tz);

                $anomaly = $anomalies[$employee->id][$dateStr] ?? null;
                if ($anomaly !== null) {
                    [$lateMinOffset, $earlyMinOffset, $note] = $anomaly;
                    $checkInLocal = $lateMinOffset > 0
                        ? $shiftStart->copy()->addMinutes($lateMinOffset)
                        : $shiftStart->copy()->subMinutes(($empIdx + $date->day) % 10 + 2);
                    $checkOutLocal = $earlyMinOffset > 0
                        ? $shiftEnd->copy()->subMinutes($earlyMinOffset)
                        : $shiftEnd->copy()->addMinutes(($empIdx + $date->day) % 15 + 3);
                } else {
                    // Deterministic realistic clock-in (2..14 min before shift start) & clock-out (3..22 min after shift end)
                    $earlyCheckInMins = (($empIdx * 3 + $date->day) % 13) + 2;
                    $afterCheckOutMins = (($empIdx * 5 + $date->day) % 20) + 3;
                    $checkInLocal = $shiftStart->copy()->subMinutes($earlyCheckInMins);
                    $checkOutLocal = isset($overtimeCheckoutMap[$employee->id][$dateStr])
                        ? Carbon::parse($dateStr.' '.$overtimeCheckoutMap[$employee->id][$dateStr], $tz)
                        : $shiftEnd->copy()->addMinutes($afterCheckOutMins);
                    $note = null;
                }

                $checkInUtc = $checkInLocal->copy()->utc()->toDateTimeString();
                $checkOutUtc = $checkOutLocal->copy()->utc()->toDateTimeString();

                $eval = $statusService->resolveStatusAttributes([
                    'employee_id' => $employee->id,
                    'shift_id' => $empShift->id,
                    'attendance_date' => $dateStr,
                    'status' => 'present',
                    'check_in_at' => $checkInUtc,
                    'check_out_at' => $checkOutUtc,
                ], $ownerId, $tz);

                $jitterLat = (($empIdx % 5) - 2) * 0.00001;
                $jitterLng = (($date->day % 5) - 2) * 0.00001;

                $attendanceRows[] = [
                    'user_id' => $ownerId,
                    'employee_id' => $employee->id,
                    'shift_id' => $empShift->id,
                    'attendance_date' => $dateStr,
                    'timezone' => $tz,
                    'status' => $eval['status'],
                    'late_minutes' => $eval['late_minutes'],
                    'late_level' => $eval['late_level'],
                    'late_penalty' => $eval['late_penalty'],
                    'early_leave_minutes' => $eval['early_leave_minutes'],
                    'early_leave_penalty' => $eval['early_leave_penalty'],
                    'is_half_day' => $eval['is_half_day'],
                    'check_in_at' => $checkInUtc,
                    'check_out_at' => $checkOutUtc,
                    'check_in_latitude' => $baseLat + $jitterLat,
                    'check_in_longitude' => $baseLng + $jitterLng,
                    'check_out_latitude' => $baseLat + $jitterLat,
                    'check_out_longitude' => $baseLng + $jitterLng,
                    'notes' => $note,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
            }
        }

        foreach (array_chunk($attendanceRows, 250) as $chunk) {
            DB::table('employee_attendances')->insert($chunk);
        }

        // 8. Clear any existing draft/unsaved payroll run for 2026-11 and regenerate cleanly
        $existingNovRuns = PayrollRun::query()
            ->withoutGlobalScopes()
            ->where('user_id', $ownerId)
            ->where('period', '2026-11')
            ->where('is_saved', false)
            ->get();

        foreach ($existingNovRuns as $existingRun) {
            PayrollItem::query()->withoutGlobalScopes()->where('payroll_run_id', $existingRun->id)->delete();
            $existingRun->delete();
        }

        $run = app(PayrollGenerationService::class)->generateForPeriod(
            ownerId: $ownerId,
            period: '2026-11',
            generatedBy: $ownerId,
            markAsDraft: true,
        );

        $this->command?->info(sprintf(
            'November 2026 payroll test data ready! Run %s (%s s/d %s), %d employees, Net Payroll Rp %s',
            $run->code,
            $run->period_start?->toDateString(),
            $run->period_end?->toDateString(),
            $run->employees_count,
            number_format((float) $run->total_net_salary, 0, ',', '.'),
        ));
    }
}
