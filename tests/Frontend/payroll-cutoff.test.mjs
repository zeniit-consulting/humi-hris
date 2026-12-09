import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

import {
    describeCutoffDay,
    getPeriodDateRange,
    parseEndOfMonthOffset,
} from '../../resources/js/lib/payroll-cutoff.ts';

test('eom_minus_3 alternates 29-27 and 28-28 matching calendar day counts without gaps', () => {
    assert.equal(parseEndOfMonthOffset('eom_minus_3'), 3);
    assert.equal(parseEndOfMonthOffset('end_of_month'), null);

    const cases = [
        ['2026-02', '2026-01-29', '2026-02-25', 28],
        ['2026-03', '2026-02-26', '2026-03-28', 31],
        ['2026-04', '2026-03-29', '2026-04-27', 30], // 29-27
        ['2026-05', '2026-04-28', '2026-05-28', 31], // 28-28
        ['2026-06', '2026-05-29', '2026-06-27', 30], // back to 29-27
        ['2026-07', '2026-06-28', '2026-07-28', 31], // 28-28
        ['2026-08', '2026-07-29', '2026-08-28', 31], // consecutive 31-day months
        ['2026-09', '2026-08-29', '2026-09-27', 30], // 29-27
        ['2028-02', '2028-01-29', '2028-02-26', 29], // leap year
    ];

    for (const [period, start, end, days] of cases) {
        assert.deepEqual(getPeriodDateRange(period, 'eom_minus_3'), {
            start,
            end,
            days,
        });
    }

    assert.match(
        describeCutoffDay('eom_minus_3').shortLabel,
        /H-3 Akhir Bulan \(Siklus 29-27 & 28-28\)/,
    );
});

test('fixed cutoff respects optional custom start day', () => {
    assert.deepEqual(getPeriodDateRange('2026-05', '27', '29'), {
        start: '2026-04-29',
        end: '2026-05-27',
        days: 29,
    });
});

test('payroll settings and generate modal expose H-N mode and manual date range overrides', () => {
    const settingsSource = readFileSync(
        new URL(
            '../../resources/js/pages/settings/payroll.tsx',
            import.meta.url,
        ),
        'utf8',
    );
    const payrollIndexSource = readFileSync(
        new URL(
            '../../resources/js/pages/hris/payrolls/index.tsx',
            import.meta.url,
        ),
        'utf8',
    );

    assert.match(settingsSource, /id="payroll_cutoff_mode"/);
    assert.match(settingsSource, /eom_minus_/);
    assert.match(settingsSource, /id="payroll_period_start_day"/);
    assert.match(settingsSource, /previewCutoffSchedule/);

    assert.match(payrollIndexSource, /id="generate-period-start"/);
    assert.match(payrollIndexSource, /id="generate-period-end"/);
    assert.match(payrollIndexSource, /Reset ke default/);
});
