<?php

namespace App\Support;

class BpjsCalculator
{
    /**
     * Calculate BPJS components for an employee.
     *
     * @param float $calculationBase Wage base (normally base salary + fixed allowances)
     * @param bool $bpjsKesEnabled Company setting for BPJS Kesehatan
     * @param bool $bpjsTkEnabled Company setting for BPJS Ketenagakerjaan
     * @param bool $empBpjsKesEnabled Employee enrollment for BPJS Kesehatan
     * @param bool $empBpjsTkEnabled Employee enrollment for BPJS Ketenagakerjaan
     * @param bool $empBpjsJpEnabled Employee enrollment for JP (Jaminan Pensiun)
     * @param float $jkkRate JKK rate percentage (e.g. 0.24 for 0.24%)
     * @param float $kesWageCap Max wage for BPJS Kesehatan (default 12,000,000)
     * @param float $jpWageCap Max wage for BPJS Ketenagakerjaan JP (default 11,086,300 - 2026 cap)
     * @param bool $empBpjsJkkEnabled Employee enrollment for JKK
     * @param bool $empBpjsJkmEnabled Employee enrollment for JKM
     * @param bool $empBpjsJhtEnabled Employee enrollment for JHT
     * @param bool $privateInsuranceEnabled Whether private insurance is enabled
     * @param float $privateInsuranceNominal Employee deduction / premium for private insurance
     * @param bool $isNetSalary Whether employee salary is net (company bears employee BPJS contributions)
     * @param float|null $kesCalculationBase Reported wage specifically for BPJS Kesehatan (if set, overrides $calculationBase)
     * @return array<string, float>
     */
    public static function calculate(
        float $calculationBase,
        bool $bpjsKesEnabled = true,
        bool $bpjsTkEnabled = true,
        bool $empBpjsKesEnabled = true,
        bool $empBpjsTkEnabled = true,
        bool $empBpjsJpEnabled = true,
        float $jkkRate = 0.240,
        float $kesWageCap = 12_000_000,
        float $jpWageCap = 11_086_300,
        bool $empBpjsJkkEnabled = true,
        bool $empBpjsJkmEnabled = true,
        bool $empBpjsJhtEnabled = true,
        bool $privateInsuranceEnabled = false,
        float $privateInsuranceNominal = 0.0,
        bool $isNetSalary = false,
        ?float $kesCalculationBase = null,
    ): array {
        $calculationBase = max($calculationBase, 0);

        // 1. BPJS Kesehatan (tarif resmi: 4% Perusahaan, 1% Karyawan, Cap Rp 12.000.000)
        // Porsi statutory tetap dipisah agar pelaporan e-Dabu sesuai ketentuan meski gaji bertipe net.
        $actualKesBase = ($kesCalculationBase !== null && $kesCalculationBase > 0)
            ? max($kesCalculationBase, 0)
            : $calculationBase;
        $kesBase = min($actualKesBase, $kesWageCap);

        $bpjsKesCompany = 0.0;
        $bpjsKesEmployee = 0.0;

        if ($bpjsKesEnabled && $empBpjsKesEnabled) {
            $bpjsKesCompany = round($kesBase * 0.04, 2);
            $bpjsKesEmployee = round($kesBase * 0.01, 2);
        }

        // 2. BPJS Ketenagakerjaan (tarif resmi tetap dipisah untuk pelaporan SIPP)
        $bpjsJkkCompany = 0.0;
        $bpjsJkmCompany = 0.0;
        $bpjsJhtCompany = 0.0;
        $bpjsJhtEmployee = 0.0;
        $bpjsJpCompany = 0.0;
        $bpjsJpEmployee = 0.0;

        if ($bpjsTkEnabled && $empBpjsTkEnabled) {
            // JKK (% Pemberi Kerja)
            if ($empBpjsJkkEnabled) {
                $bpjsJkkCompany = round($calculationBase * ($jkkRate / 100), 2);
            }

            // JKM (0.3% Pemberi Kerja)
            if ($empBpjsJkmEnabled) {
                $bpjsJkmCompany = round($calculationBase * 0.003, 2);
            }

            // JHT (3.7% Perusahaan, 2% Karyawan)
            if ($empBpjsJhtEnabled) {
                $bpjsJhtCompany = round($calculationBase * 0.037, 2);
                $bpjsJhtEmployee = round($calculationBase * 0.020, 2);
            }

            // JP (2% Perusahaan, 1% Karyawan, Cap JP)
            if ($empBpjsJpEnabled) {
                $jpBase = min($calculationBase, $jpWageCap);
                $bpjsJpCompany = round($jpBase * 0.020, 2);
                $bpjsJpEmployee = round($jpBase * 0.010, 2);
            }
        }

        $privateInsuranceDeduction = 0.0;
        if ($privateInsuranceEnabled && $privateInsuranceNominal > 0) {
            $privateInsuranceDeduction = round($privateInsuranceNominal, 2);
        }

        $statutoryCompany = round(
            $bpjsKesCompany + $bpjsJkkCompany + $bpjsJkmCompany + $bpjsJhtCompany + $bpjsJpCompany,
            2
        );
        $statutoryEmployee = round(
            $bpjsKesEmployee + $bpjsJhtEmployee + $bpjsJpEmployee,
            2
        );

        // Untuk salary_type = 'net', porsi karyawan tetap dicatat pada kolom statutory masing-masing,
        // namun dibebankan ke perusahaan dan tidak dipotong dari take-home pay karyawan.
        $employeeBorneByCompany = $isNetSalary ? $statutoryEmployee : 0.0;

        $totalCompany = round($statutoryCompany + $employeeBorneByCompany, 2);
        $totalEmployee = round(($isNetSalary ? 0.0 : $statutoryEmployee) + $privateInsuranceDeduction, 2);

        // Deductible for PPh 21 calculation (JHT Karyawan + JP Karyawan)
        $deductibleForTax = round($bpjsJhtEmployee + $bpjsJpEmployee, 2);

        // Taxable additions (PMK 168/2023): JKK, JKM, BPJS Kes perusahaan,
        // ditambah seluruh porsi BPJS karyawan (Kes 1%, JHT 2%, JP 1%) bila ditanggung perusahaan (salary_type = 'net').
        $taxableAdditions = round($bpjsKesCompany + $bpjsJkkCompany + $bpjsJkmCompany + $employeeBorneByCompany, 2);

        return [
            'bpjs_kesehatan_company' => $bpjsKesCompany,
            'bpjs_kesehatan_employee' => $bpjsKesEmployee,
            'bpjs_jkk_company' => $bpjsJkkCompany,
            'bpjs_jkm_company' => $bpjsJkmCompany,
            'bpjs_jht_company' => $bpjsJhtCompany,
            'bpjs_jht_employee' => $bpjsJhtEmployee,
            'bpjs_jp_company' => $bpjsJpCompany,
            'bpjs_jp_employee' => $bpjsJpEmployee,
            'bpjs_employee_borne_by_company' => $employeeBorneByCompany,
            'private_insurance_deduction' => $privateInsuranceDeduction,
            'bpjs_total_company' => $totalCompany,
            'bpjs_total_employee' => $totalEmployee,
            'deductible_for_tax' => $deductibleForTax,
            'taxable_additions' => $taxableAdditions,
        ];
    }
}
