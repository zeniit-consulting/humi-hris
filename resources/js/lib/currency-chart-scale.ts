export const CURRENCY_AXIS_STEP = 50_000_000;

export type CurrencyAxisTick = {
    y: number;
    val: number;
};

export type CurrencyAxisScale = {
    yMax: number;
    step: number;
    ticks: CurrencyAxisTick[];
};

export function formatAxisNominal(value: number | string): string {
    const amount = Number(value ?? 0);
    if (amount <= 0) return '0';
    if (amount >= 1_000_000_000) {
        const val = amount / 1_000_000_000;
        const formatted = Number(val.toFixed(2));
        return `${formatted}M`;
    }
    if (amount >= 1_000_000) {
        const val = amount / 1_000_000;
        const formatted = Number(val.toFixed(1));
        return `${formatted}jt`;
    }
    if (amount >= 1_000) {
        const val = amount / 1_000;
        return `${Math.round(val)}rb`;
    }
    return String(Math.round(amount));
}

export function buildCurrencyAxisScale(
    rawMax: number,
    topY: number,
    baselineY: number,
    stepUnit: number = CURRENCY_AXIS_STEP,
    maxTicks: number = 8,
): CurrencyAxisScale {
    const safeStepUnit = stepUnit > 0 ? stepUnit : CURRENCY_AXIS_STEP;
    const safeMax = Number.isFinite(rawMax) && rawMax > 0 ? rawMax : 0;
    const rawSteps = Math.max(1, Math.ceil(safeMax / safeStepUnit));
    const multiplier = rawSteps > maxTicks ? Math.ceil(rawSteps / maxTicks) : 1;
    const step = safeStepUnit * multiplier;
    const yMax = Math.max(step, Math.ceil(safeMax / step) * step);
    const tickCount = Math.round(yMax / step);
    const chartHeight = baselineY - topY;

    const ticks: CurrencyAxisTick[] = [];
    for (let i = tickCount; i >= 0; i--) {
        const val = i * step;
        const y = baselineY - (val / yMax) * chartHeight;
        ticks.push({ y, val });
    }

    return { yMax, step, ticks };
}
