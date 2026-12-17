type AllowanceRow = { name: string; amount: string; prorate?: boolean };

export function prorateAllowanceRows(
    rows: AllowanceRow[],
    factor: number,
): AllowanceRow[] {
    return rows.map((row) => ({
        ...row,
        amount: String(Math.round(Number(row.amount || 0) * (row.prorate === false ? 1 : factor))),
    }));
}

export function allowanceRowsToBasis(
    rows: AllowanceRow[],
    factor: number,
): AllowanceRow[] {
    return rows.map((row) => ({
        ...row,
        amount: String(Number(row.amount || 0) / (row.prorate === false ? 1 : (factor > 0 ? factor : 1))),
    }));
}

export function monthlyAllowanceFactor(
    factor: number,
    absenceDays: number,
    workingDays: number,
): number {
    return workingDays > 0
        ? Math.max(0, (factor * workingDays - absenceDays) / workingDays)
        : factor;
}
