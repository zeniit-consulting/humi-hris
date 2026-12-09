import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

import {
    describeCutoffDay,
    getPeriodDateRange,
    parseEndOfMonthOffset,
} from '../../resources/js/lib/payroll-cutoff.ts';

test('working_days cutoff chains seamlessly from anchor date skipping weekends and holidays', () => {
    const options = {
        anchorDate: '2026-11-27',
        workingDays: 22,
        workweek: '5_days',
        skipHolidays: true,
        holidayDates: ['2026-12-25', '2027-01-01'],
    };

    assert.deepEqual(
        getPeriodDateRange('2026-11', 'working_days', null, options),
        {
            start: '2026-10-29',
            end: '2026-11-27',
            days: 30,
            workingDays: 22,
        },
    );

    assert.deepEqual(
        getPeriodDateRange('2026-12', 'working_days', null, options),
        {
            start: '2026-11-28',
            end: '2026-12-30',
            days: 33,
            workingDays: 22,
        },
    );

    assert.deepEqual(
        getPeriodDateRange('2027-01', 'working_days', null, options),
        {
            start: '2026-12-31',
            end: '2027-02-01',
            days: 33,
            workingDays: 22,
        },
    );

    assert.match(
        describeCutoffDay('working_days', null, options).shortLabel,
        /22 Hari Kerja \(Sen-Jum · Acuan 27 Nov 2026\)/,
    );
});

test('working_days cutoff supports 6_days workweek', () => {
    const options = {
        anchorDate: '2026-11-27',
        workingDays: 25,
        workweek: '6_days',
        skipHolidays: true,
        holidayDates: ['2026-12-25'],
    };

    assert.deepEqual(
        getPeriodDateRange('2026-12', 'working_days', null, options),
        {
            start: '2026-11-28',
            end: '2026-12-28',
            days: 31,
            workingDays: 25,
        },
    );
});

test('eom_minus_3 remains supported for backward compatibility', () => {
    assert.equal(parseEndOfMonthOffset('eom_minus_3'), 3);
    assert.equal(parseEndOfMonthOffset('end_of_month'), null);

    assert.deepEqual(getPeriodDateRange('2026-04', 'eom_minus_3'), {
        start: '2026-03-29',
        end: '2026-04-27',
        days: 30,
    });
});

test('fixed cutoff respects optional custom start day', () => {
    assert.deepEqual(getPeriodDateRange('2026-05', '27', '29'), {
        start: '2026-04-29',
        end: '2026-05-27',
        days: 29,
    });
});

test('payroll settings and generate modal expose working_days anchor cutoff and manual date range overrides', () => {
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
    assert.match(settingsSource, /value="working_days"/);
    assert.match(settingsSource, /value="eom_minus"/);
    assert.match(settingsSource, /eom_minus_/);
    assert.match(settingsSource, /id="payroll_cutoff_anchor_date"/);
    assert.match(settingsSource, /id="payroll_cutoff_working_days"/);
    assert.match(settingsSource, /id="payroll_cutoff_workweek"/);
    assert.match(settingsSource, /id="payroll_cutoff_skip_holidays"/);
    assert.match(settingsSource, /id="payroll_period_start_day"/);
    assert.match(settingsSource, /previewCutoffSchedule/);

    assert.match(payrollIndexSource, /id="generate-period-start"/);
    assert.match(payrollIndexSource, /id="generate-period-end"/);
    assert.match(payrollIndexSource, /Reset ke default/);
});
