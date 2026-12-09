export type CutoffRange = {
    start: string;
    end: string;
    days: number;
};

const pad2 = (value: number): string => String(value).padStart(2, '0');

const formatUtcDate = (date: Date): string =>
    `${date.getUTCFullYear()}-${pad2(date.getUTCMonth() + 1)}-${pad2(date.getUTCDate())}`;

export const parseEndOfMonthOffset = (cutoffDay?: string | null): number | null => {
    if (!cutoffDay) return null;
    const match = /^eom_minus_(\d+)$/.exec(cutoffDay);
    if (!match) return null;
    const offset = Number.parseInt(match[1], 10);
    if (offset < 1 || offset > 15) return null;
    return offset;
};

export const getPeriodDateRange = (
    periodYm: string,
    cutoffDay?: string | null,
    startDaySetting?: string | null,
): CutoffRange | null => {
    if (!periodYm || !periodYm.includes('-')) return null;
    const [yearStr, monthStr] = periodYm.split('-');
    const year = Number.parseInt(yearStr, 10);
    const month = Number.parseInt(monthStr, 10);
    if (!year || !month || month < 1 || month > 12) return null;

    const eomOffset = parseEndOfMonthOffset(cutoffDay);
    const lastDayCurr = new Date(Date.UTC(year, month, 0)).getUTCDate();

    if (eomOffset !== null) {
        const endDay = Math.max(1, lastDayCurr - eomOffset);
        const endDate = new Date(Date.UTC(year, month - 1, endDay));

        const prevYear = month === 1 ? year - 1 : year;
        const prevMonth = month === 1 ? 12 : month - 1;
        const lastDayPrev = new Date(Date.UTC(prevYear, prevMonth, 0)).getUTCDate();
        const prevCutoffDay = Math.max(1, lastDayPrev - eomOffset);
        const startDate = new Date(Date.UTC(prevYear, prevMonth - 1, prevCutoffDay + 1));

        const days =
            Math.round((endDate.getTime() - startDate.getTime()) / 86_400_000) + 1;

        return {
            start: formatUtcDate(startDate),
            end: formatUtcDate(endDate),
            days,
        };
    }

    if (!cutoffDay || cutoffDay === 'end_of_month' || Number.isNaN(Number(cutoffDay))) {
        return {
            start: `${year}-${pad2(month)}-01`,
            end: `${year}-${pad2(month)}-${pad2(lastDayCurr)}`,
            days: lastDayCurr,
        };
    }

    const day = Number.parseInt(cutoffDay, 10);
    const endDay = Math.min(day, lastDayCurr);
    const endDate = new Date(Date.UTC(year, month - 1, endDay));

    const prevYear = month === 1 ? year - 1 : year;
    const prevMonth = month === 1 ? 12 : month - 1;
    const lastDayPrev = new Date(Date.UTC(prevYear, prevMonth, 0)).getUTCDate();

    let startDate: Date;
    if (startDaySetting !== undefined && startDaySetting !== null && startDaySetting !== '' && !Number.isNaN(Number(startDaySetting))) {
        const startDay = Math.min(Number.parseInt(startDaySetting, 10), lastDayPrev);
        startDate = new Date(Date.UTC(prevYear, prevMonth - 1, startDay));
    } else {
        const prevCutoff = Math.min(day, lastDayPrev);
        startDate = new Date(Date.UTC(prevYear, prevMonth - 1, prevCutoff + 1));
    }

    const days =
        Math.round((endDate.getTime() - startDate.getTime()) / 86_400_000) + 1;

    return {
        start: formatUtcDate(startDate),
        end: formatUtcDate(endDate),
        days,
    };
};

export const describeCutoffDay = (
    cutoffDay?: string | null,
    startDaySetting?: string | null,
): { shortLabel: string; description: string } => {
    const eomOffset = parseEndOfMonthOffset(cutoffDay);
    if (eomOffset !== null) {
        const cycleNote = eomOffset === 3 ? ' (Siklus 29-27 & 28-28)' : '';
        return {
            shortLabel: `H-${eomOffset} Akhir Bulan${cycleNote}`,
            description: `Cut-off tutup buku ${eomOffset} hari sebelum akhir bulan. Total hari kerja mengikuti jumlah hari kalender bulan berjalan.`,
        };
    }

    if (!cutoffDay || cutoffDay === 'end_of_month' || Number.isNaN(Number(cutoffDay))) {
        return {
            shortLabel: 'Akhir Bulan (Tgl 1 s/d Akhir Bulan)',
            description: 'Periode payroll dihitung penuh dari tanggal 1 s/d akhir bulan bersangkutan.',
        };
    }

    const numericDay = Number.parseInt(cutoffDay, 10);
    const startDay =
        startDaySetting && !Number.isNaN(Number(startDaySetting))
            ? Number.parseInt(startDaySetting, 10)
            : numericDay + 1;

    return {
        shortLabel: `Tanggal ${numericDay} (Siklus: Tgl ${startDay} - ${numericDay})`,
        description: `Periode payroll dihitung dari tanggal ${startDay} bulan sebelumnya s/d tanggal ${numericDay} bulan berjalan.`,
    };
};

const SHORT_MONTHS_ID = [
    'Jan',
    'Feb',
    'Mar',
    'Apr',
    'Mei',
    'Jun',
    'Jul',
    'Agu',
    'Sep',
    'Okt',
    'Nov',
    'Des',
];

export const formatShortDateId = (ymd: string): string => {
    const [yearStr, monthStr, dayStr] = ymd.split('-');
    const monthIndex = Number.parseInt(monthStr, 10) - 1;
    const day = Number.parseInt(dayStr, 10);
    const monthName = SHORT_MONTHS_ID[monthIndex] ?? monthStr;
    return `${pad2(day)} ${monthName} ${yearStr}`;
};

export const previewCutoffSchedule = (
    cutoffDay?: string | null,
    startDaySetting?: string | null,
    startPeriodYm = '2026-04',
    count = 6,
): Array<{ periodLabel: string; startLabel: string; endLabel: string; days: number }> => {
    const [startYearStr, startMonthStr] = startPeriodYm.split('-');
    const baseYear = Number.parseInt(startYearStr, 10) || 2026;
    const baseMonth = Number.parseInt(startMonthStr, 10) || 4;
    const results: Array<{
        periodLabel: string;
        startLabel: string;
        endLabel: string;
        days: number;
    }> = [];

    for (let i = 0; i < count; i++) {
        const totalMonths = baseYear * 12 + (baseMonth - 1) + i;
        const year = Math.floor(totalMonths / 12);
        const month = (totalMonths % 12) + 1;
        const ym = `${year}-${pad2(month)}`;
        const range = getPeriodDateRange(ym, cutoffDay, startDaySetting);
        if (!range) continue;

        results.push({
            periodLabel: `${SHORT_MONTHS_ID[month - 1]} ${year}`,
            startLabel: formatShortDateId(range.start),
            endLabel: formatShortDateId(range.end),
            days: range.days,
        });
    }

    return results;
};
