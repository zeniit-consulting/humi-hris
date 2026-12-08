import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = readFileSync(
    new URL('../../resources/js/pages/hris/schedules/index.tsx', import.meta.url),
    'utf8',
);

test('openRosterDialog preserves pattern_mode and weekly_pattern defaults', () => {
    const match = source.match(
        /const openRosterDialog = \(\) => \{[\s\S]*?\n    \};/,
    );
    assert.ok(match, 'openRosterDialog should exist');
    assert.match(match[0], /pattern_mode:\s*'weekly'/);
    assert.match(match[0], /weekly_pattern:\s*defaultWeeklyPattern/);
});

test('weekly pattern reads are guarded when switching mode', () => {
    assert.doesNotMatch(source, /rosterForm\.data\.weekly_pattern\[day\]/);
    assert.match(source, /rosterForm\.data\.weekly_pattern\?\.\[/);
    assert.match(source, /sm:grid-cols-7/);
});

test('schedule view and period tabs render icons only with concise labels', () => {
    assert.doesNotMatch(source, /Matriks Horizontal \(Semua Karyawan\)/);
    assert.doesNotMatch(source, /Input Per Karyawan \(Vertikal\)/);
    assert.doesNotMatch(source, /Per Bulan \(/);
    assert.match(source, /role="tablist"/);
    assert.match(source, /title="Tampilan matriks semua karyawan"/);
    assert.match(source, /title="Input jadwal per karyawan"/);
    assert.match(source, /title="Tampilan per bulan"/);
    assert.match(source, /title="Tampilan per minggu"/);
    assert.match(source, /title="Tampilkan filter"/);
    assert.match(source, /title="Reset filter"/);
});

test('schedule action bar includes light-blue import, green export, and light-purple roster buttons', () => {
    assert.match(source, /bg-sky-50[\s\S]{0,360}Import Jadwal/);
    assert.match(source, /bg-emerald-600[\s\S]{0,360}Export Jadwal/);
    assert.match(source, /\/hris\/schedules\/export\?month=/);
    assert.match(source, /bg-purple-50[\s\S]{0,360}Roster Otomatis/);
});
