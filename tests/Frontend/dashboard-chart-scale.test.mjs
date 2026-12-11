import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

import {
    CURRENCY_AXIS_STEP,
    buildCurrencyAxisScale,
    formatAxisNominal,
} from '../../resources/js/lib/currency-chart-scale.ts';

test('currency charts default to 50 million step ticks starting at 0', () => {
    const scale = buildCurrencyAxisScale(125_000_000, 12, 118);

    assert.equal(scale.step, CURRENCY_AXIS_STEP);
    assert.equal(scale.yMax, 150_000_000);
    assert.deepEqual(
        scale.ticks.map((t) => t.val),
        [150_000_000, 100_000_000, 50_000_000, 0],
    );
    assert.equal(scale.ticks[0].y, 12);
    assert.equal(scale.ticks[scale.ticks.length - 1].y, 118);
});

test('values below 50 million clamp yMax to 50 million step', () => {
    const scale = buildCurrencyAxisScale(18_500_000, 12, 118);

    assert.equal(scale.step, 50_000_000);
    assert.equal(scale.yMax, 50_000_000);
    assert.deepEqual(
        scale.ticks.map((t) => t.val),
        [50_000_000, 0],
    );
});

test('large totals keep step as multiples of 50 million without overflowing gridlines', () => {
    const scale = buildCurrencyAxisScale(720_000_000, 12, 118);

    assert.equal(scale.step % 50_000_000, 0);
    assert.equal(scale.step, 100_000_000);
    assert.equal(scale.yMax, 800_000_000);
    assert.ok(scale.ticks.length <= 9);
});

test('formatAxisNominal preserves exact 50jt and billionaire fractions', () => {
    assert.equal(formatAxisNominal(0), '0');
    assert.equal(formatAxisNominal(50_000_000), '50jt');
    assert.equal(formatAxisNominal(150_000_000), '150jt');
    assert.equal(formatAxisNominal(1_000_000_000), '1M');
    assert.equal(formatAxisNominal(1_050_000_000), '1.05M');
});

test('dashboard currency charts wire shared CurrencyAxisGrid and buildCurrencyAxisScale', () => {
    const source = readFileSync(
        new URL('../../resources/js/components/dashboard-analytics-charts.tsx', import.meta.url),
        'utf8',
    );

    const gridUsages = source.match(/<CurrencyAxisGrid/g) ?? [];
    assert.equal(gridUsages.length, 3);
    assert.match(source, /buildCurrencyAxisScale/);
});
