import assert from 'node:assert/strict';
import test from 'node:test';

import {
    formatAttendanceTime,
    toAttendanceDateTimeInput,
} from '../../resources/js/lib/attendance-timezone.ts';

test('attendance time remains in its source timezone', () => {
    assert.equal(
        formatAttendanceTime('2026-07-20T01:30:00+00:00', 'Asia/Jakarta'),
        '08.30 WIB',
    );
    assert.equal(
        formatAttendanceTime('2026-07-20T01:30:00+00:00', 'Asia/Makassar'),
        '09.30 WITA',
    );
});

test('attendance edit input uses the stored source timezone', () => {
    assert.equal(
        toAttendanceDateTimeInput(
            '2026-07-20T01:30:00+00:00',
            'Asia/Jakarta',
        ),
        '2026-07-20T08:30',
    );
});

test('attendance timezone helpers handle aliases and invalid timezone values without throwing', () => {
    assert.equal(
        formatAttendanceTime('2026-07-20T01:30:00+00:00', 'WITA'),
        '09.30 WITA',
    );
    assert.equal(
        toAttendanceDateTimeInput('2026-07-20T01:30:00+00:00', 'WIB'),
        '2026-07-20T08:30',
    );
    assert.doesNotThrow(() =>
        formatAttendanceTime('2026-07-20T01:30:00+00:00', 'INVALID_TZ'),
    );
    assert.doesNotThrow(() =>
        toAttendanceDateTimeInput('2026-07-20T01:30:00+00:00', 'GMT+8'),
    );
});
