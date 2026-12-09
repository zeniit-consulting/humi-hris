import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = readFileSync(
    new URL(
        '../../resources/js/pages/hris/attendances/index.tsx',
        import.meta.url,
    ),
    'utf8',
);

test('attendance index removes AttendanceChartCard and chart toggle', () => {
    assert.doesNotMatch(source, /AttendanceChartCard/);
    assert.doesNotMatch(source, /handleToggleChart/);
});

test('attendance index renders icon-only view mode tabs and colored export buttons', () => {
    assert.match(source, /aria-label="Tabel Log"/);
    assert.match(source, /aria-label="View Horizontal"/);
    assert.doesNotMatch(source, /<List className="size-3\.5" \/>\s*Tabel Log/);
    assert.doesNotMatch(
        source,
        /<CalendarRange className="size-3\.5" \/>\s*View Horizontal/,
    );
    assert.match(source, /bg-red-50 text-red-700/);
    assert.match(source, /bg-emerald-50 text-emerald-700/);
});
