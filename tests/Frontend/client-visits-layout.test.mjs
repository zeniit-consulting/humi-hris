import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = readFileSync(
    new URL('../../resources/js/pages/hris/client-visits/index.tsx', import.meta.url),
    'utf8',
);

test('client visits page combines history and map into icon-only tabs inside one card', () => {
    assert.match(source, /role="tablist"/);
    assert.match(source, /aria-label="Riwayat kunjungan"/);
    assert.match(source, /aria-label="Peta dan rute kunjungan"/);
    assert.doesNotMatch(source, /Filter Data Kunjungan/);
});

test('client visits filter buttons use icons only and widget cards use compact padding', () => {
    assert.match(source, /title="Terapkan filter"/);
    assert.match(source, /title="Reset filter"/);
    assert.match(source, /px-3 py-2\.5/);
});
