import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';

const source = readFileSync(
    new URL('../../resources/js/pages/portal/attendance.tsx', import.meta.url),
    'utf8',
);

test('attendance history keeps the date in each entry without a separate left date rail', () => {
    assert.doesNotMatch(source, /flex w-12 shrink-0 flex-col items-center/);
    assert.doesNotMatch(source, /mt-2 size-2 rounded-full/);
    assert.match(
        source,
        /<p className="text-sm font-semibold">[\s\S]{0,120}formatDate\([\s\S]{0,120}item\.attendance_date/,
    );
});

test('schedule actions remain available with responsive rows and full labels', () => {
    assert.match(source, /grid-cols-1 gap-2 sm:grid-cols-2/);
    assert.match(source, /href="\/portal\/shift-change"/);
    assert.match(source, /href="\/portal\/attendance-request"/);
    assert.match(source, /<span>Ubah Jadwal<\/span>/);
    assert.match(source, /<span>Request Absensi<\/span>/);
    assert.match(source, /h-12 flex-1/);
});
