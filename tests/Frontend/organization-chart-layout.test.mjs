import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = readFileSync(
    new URL(
        '../../resources/js/pages/hris/organization-chart/index.tsx',
        import.meta.url,
    ),
    'utf8',
);

test('organization chart cards omit level badge and position code', () => {
    const cardSection = source.slice(
        source.indexOf('function OrgPersonCard'),
        source.indexOf('function OrgTreeNode'),
    );
    assert.doesNotMatch(cardSection, /node\.position_code/);
    assert.doesNotMatch(cardSection, /Lvl \{node\.position_level\}/);
});

test('organization chart removes subordinate and multi-employee accordions and always renders names underneath', () => {
    assert.doesNotMatch(source, /childrenCount.*bawahan/);
    assert.doesNotMatch(source, /karyawan lainnya/);
    assert.doesNotMatch(source, /collapsedIds/);
    assert.match(source, /\{hasChildren && \(/);
});

test('organization chart uses compact select filters and sticky bottom-right zoom controls', () => {
    assert.match(source, /aria-label="Filter Divisi"/);
    assert.match(source, /sticky right-0 bottom-0 left-0/);
    assert.match(source, /aria-label="Perbesar zoom"/);
    assert.match(source, /aria-label="Perkecil zoom"/);
});

test('organization chart supports click-and-drag panning and explicit scaled scroll bounds', () => {
    assert.match(source, /handlePanStart/);
    assert.match(source, /cursor-grabbing/);
    assert.match(source, /transformOrigin:\s*'top left'/);
    assert.match(source, /fullscreenchange/);
});

test('organization chart keeps opaque white background in fullscreen and compact stat cards', () => {
    assert.doesNotMatch(source, /bg-slate-50\/50 py-0/);
    assert.match(source, /border-slate-200 bg-white py-0/);
    assert.match(source, /className="gap-0\.5 px-3 py-2 shadow-xs"/);
});
