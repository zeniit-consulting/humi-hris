export type CutoffRange = {
    start: string;
    end: string;
    days: number;
    workingDays?: number;
};

export type WorkingDaysCutoffOptions = {
    anchorDate?: string | null;
    workingDays?: number | null;
    workweek?: '5_days' | '6_days' | string | null;
    skipHolidays?: boolean;
    holidayDates?: string[];
};

const pad2 = (value: number): string => String(value).padStart(2, '0');

const formatUtcDate = (date: Date): string =>
    `${date.getUTCFullYear()}-${pad2(date.getUTCMonth() + 1)}-${pad2(date.getUTCDate())}`;

const parseUtcDate = (ymd: string): Date | null => {
    if (!/^\d{4}-\d{2}-\d{2}$/.test(ymd)) return null;
    const [y, m, d] = ymd.split('-').map((v) => Number.parseInt(v, 10));
    const parsed = new Date(Date.UTC(y, m - 1, d));
    if (
        parsed.getUTCFullYear() !== y ||
        parsed.getUTCMonth() !== m - 1 ||
        parsed.getUTCDate() !== d
    ) {
        return null;
    }
    return parsed;
};

const addUtcDays = (date: Date, days: number): Date =>
    new Date(date.getTime() + days * 86_400_000);

const isWorkingDayUtc = (
    date: Date,
    workweek: '5_days' | '6_days',
    holidaySet: Set<string>,
): boolean => {
    const dow = date.getUTCDay(); // 0 = Sun, 1..5 = Mon..Fri, 6 = Sat
    if (workweek === '6_days') {
        if (dow === 0) return false;
    } else if (dow === 0 || dow === 6) {
        return false;
    }

    return !holidaySet.has(formatUtcDate(date));
};

const walkForwardWorkingDays = (
    startDate: Date,
    targetWorkingDays: number,
    workweek: '5_days' | '6_days',
    holidaySet: Set<string>,
): Date => {
    let cursor = startDate;
    let counted = 0;

    for (let step = 0; step < 366; step++) {
        if (isWorkingDayUtc(cursor, workweek, holidaySet)) {
            counted++;
            if (counted >= targetWorkingDays) {
                return cursor;
            }
        }
        cursor = addUtcDays(cursor, 1);
    }

    return cursor;
};

const walkBackwardWorkingDays = (
    endDate: Date,
    targetWorkingDays: number,
    workweek: '5_days' | '6_days',
    holidaySet: Set<string>,
): Date => {
    let cursor = endDate;
    let counted = 0;

    for (let step = 0; step < 366; step++) {
        if (isWorkingDayUtc(cursor, workweek, holidaySet)) {
            counted++;
            if (counted >= targetWorkingDays) {
                return cursor;
            }
        }
        cursor = addUtcDays(cursor, -1);
    }

    return cursor;
};

export const parseEndOfMonthOffset = (cutoffDay?: string | null): number | null => {
    if (!cutoffDay) return null;
    const match = /^eom_minus_(\d+)$/.exec(cutoffDay);
    if (!match) return null;
    const offset = Number.parseInt(match[1], 10);
    if (offset < 1 || offset > 15) return null;
    return offset;
};

const resolveWorkingDaysRange = (
    year: number,
    month: number,
    options?: WorkingDaysCutoffOptions,
): CutoffRange => {
    const rawTarget = Number(options?.workingDays ?? 22);
    const targetWorkingDays = Math.max(
        1,
        Math.min(Number.isFinite(rawTarget) ? Math.round(rawTarget) : 22, 31),
    );
    const workweek: '5_days' | '6_days' =
        options?.workweek === '6_days' ? '6_days' : '5_days';
    const skipHolidays = options?.skipHolidays ?? true;
    const holidaySet = new Set(
        skipHolidays ? (options?.holidayDates ?? []) : [],
    );

    let anchorDate = options?.anchorDate ? parseUtcDate(options.anchorDate) : null;
    if (!anchorDate) {
        const prevYear = month === 1 ? year - 1 : year;
        const prevMonth = month === 1 ? 12 : month - 1;
        const lastDayPrev = new Date(Date.UTC(prevYear, prevMonth, 0)).getUTCDate();
        anchorDate = new Date(
            Date.UTC(prevYear, prevMonth - 1, Math.min(27, lastDayPrev)),
        );
    }

    const anchorYear = anchorDate.getUTCFullYear();
    const anchorMonth = anchorDate.getUTCMonth() + 1;
    const anchorStart = walkBackwardWorkingDays(
        anchorDate,
        targetWorkingDays,
        workweek,
        holidaySet,
    );
    const anchorEnd = anchorDate;

    const rawMonthDiff = (year - anchorYear) * 12 + (month - anchorMonth);
    const monthDiff = Math.max(-120, Math.min(120, rawMonthDiff));

    let startDate = anchorStart;
    let endDate = anchorEnd;

    if (monthDiff > 0) {
        let prevEnd = anchorEnd;
        for (let i = 0; i < monthDiff; i++) {
            startDate = addUtcDays(prevEnd, 1);
            endDate = walkForwardWorkingDays(
                startDate,
                targetWorkingDays,
                workweek,
                holidaySet,
            );
            prevEnd = endDate;
        }
    } else if (monthDiff < 0) {
        let nextStart = anchorStart;
        for (let i = 0; i < Math.abs(monthDiff); i++) {
            endDate = addUtcDays(nextStart, -1);
            startDate = walkBackwardWorkingDays(
                endDate,
                targetWorkingDays,
                workweek,
                holidaySet,
            );
            nextStart = startDate;
        }
    }

    const days =
        Math.round((endDate.getTime() - startDate.getTime()) / 86_400_000) + 1;

    return {
        start: formatUtcDate(startDate),
        end: formatUtcDate(endDate),
        days,
        workingDays: targetWorkingDays,
    };
};

export const getPeriodDateRange = (
    periodYm: string,
    cutoffDay?: string | null,
    startDaySetting?: string | null,
    options?: WorkingDaysCutoffOptions,
): CutoffRange | null => {
    if (!periodYm || !periodYm.includes('-')) return null;
    const [yearStr, monthStr] = periodYm.split('-');
    const year = Number.parseInt(yearStr, 10);
    const month = Number.parseInt(monthStr, 10);
    if (!year || !month || month < 1 || month > 12) return null;

    if (cutoffDay === 'working_days') {
        return resolveWorkingDaysRange(year, month, options);
    }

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
    if (
        startDaySetting !== undefined &&
        startDaySetting !== null &&
        startDaySetting !== '' &&
        !Number.isNaN(Number(startDaySetting))
    ) {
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

export const describeCutoffDay = (
    cutoffDay?: string | null,
    startDaySetting?: string | null,
    options?: WorkingDaysCutoffOptions,
): { shortLabel: string; description: string } => {
    if (cutoffDay === 'working_days') {
        const workingDays = Math.max(
            1,
            Math.min(Math.round(Number(options?.workingDays ?? 22) || 22), 31),
        );
        const workweekLabel = options?.workweek === '6_days' ? 'Sen-Sab' : 'Sen-Jum';
        const anchorSuffix = options?.anchorDate
            ? ` · Acuan ${formatShortDateId(options.anchorDate)}`
            : '';
        const holidayNote =
            options?.skipHolidays === false
                ? 'akhir pekan dilewati'
                : 'akhir pekan & hari libur kalender kerja dilewati';

        return {
            shortLabel: `${workingDays} Hari Kerja (${workweekLabel}${anchorSuffix})`,
            description: `Periode payroll selalu berjumlah tepat ${workingDays} hari kerja (${workweekLabel}, ${holidayNote}) berlanjut dari tanggal cut-off acuan.`,
        };
    }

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

export const previewCutoffSchedule = (
    cutoffDay?: string | null,
    startDaySetting?: string | null,
    startPeriodYm = '2026-04',
    count = 6,
    options?: WorkingDaysCutoffOptions,
): Array<{
    periodLabel: string;
    startLabel: string;
    endLabel: string;
    days: number;
    workingDays?: number;
}> => {
    const [startYearStr, startMonthStr] = startPeriodYm.split('-');
    const baseYear = Number.parseInt(startYearStr, 10) || 2026;
    const baseMonth = Number.parseInt(startMonthStr, 10) || 4;
    const results: Array<{
        periodLabel: string;
        startLabel: string;
        endLabel: string;
        days: number;
        workingDays?: number;
    }> = [];

    for (let i = 0; i < count; i++) {
        const totalMonths = baseYear * 12 + (baseMonth - 1) + i;
        const year = Math.floor(totalMonths / 12);
        const month = (totalMonths % 12) + 1;
        const ym = `${year}-${pad2(month)}`;
        const range = getPeriodDateRange(ym, cutoffDay, startDaySetting, options);
        if (!range) continue;

        results.push({
            periodLabel: `${SHORT_MONTHS_ID[month - 1]} ${year}`,
            startLabel: formatShortDateId(range.start),
            endLabel: formatShortDateId(range.end),
            days: range.days,
            workingDays: range.workingDays,
        });
    }

    return results;
};
