type AllowanceRow = { name: string; amount: string };

export function prorateAllowanceRows(
    rows: AllowanceRow[],
    factor: number,
): AllowanceRow[] {
    return rows.map((row) => ({
        ...row,
        amount: String(Math.round(Number(row.amount || 0) * factor)),
    }));
}

export function allowanceRowsToBasis(
    rows: AllowanceRow[],
    factor: number,
): AllowanceRow[] {
    return rows.map((row) => ({
        ...row,
        amount: String(Number(row.amount || 0) / (factor > 0 ? factor : 1)),
    }));
}
