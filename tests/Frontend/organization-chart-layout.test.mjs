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
