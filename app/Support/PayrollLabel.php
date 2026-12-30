<?php

namespace App\Support;

class PayrollLabel
{
    /**
     * Format a payslip deduction label using the text inside parentheses when present.
     */
    public static function shortDeductionLabel(string $label): string
    {
        $clean = trim($label);
        if ($clean === '') {
            return 'Potongan';
        }

        // Normalize "Potongan Unpaid Leave" -> "Unpaid Leave"
        if (strcasecmp($clean, 'Potongan Unpaid Leave') === 0) {
            return 'Unpaid Leave';
        }

        // Use the text inside parentheses if present (e.g. "(terlambat/pulang awal)")
        if (preg_match('/\(([^)]+)\)/u', $clean, $matches) === 1) {
            $inside = trim($matches[1]);
            if ($inside !== '') {
                return mb_strtoupper(mb_substr($inside, 0, 1)).mb_substr($inside, 1);
            }
        }

        return $clean;
    }

    /**
     * Format the automatic 50% daily allowance deduction label for half-day attendance.
     */
    public static function halfPayDeduction(string $allowanceName): string
    {
        $clean = trim($allowanceName);
        $shortName = (string) preg_replace('/^Tunjangan\s+/i', 'Uang ', $clean);

        return 'Pot. 50% '.$shortName.' (Kerja Setengah Hari)';
    }
}
