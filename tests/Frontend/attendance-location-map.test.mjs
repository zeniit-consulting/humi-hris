import assert from 'node:assert/strict';
import test from 'node:test';
import { attendanceMapLocations } from '../../resources/js/lib/attendance-map.ts';

test('attendance map preserves both attendance coordinates and labels', () => {
    assert.deepEqual(
        attendanceMapLocations({
            check_in_latitude: -8.65,
            check_in_longitude: 115.22,
            check_out_latitude: -8.66,
            check_out_longitude: 115.23,
        }),
        [
            {
                type: 'in',
                label: 'Lokasi Masuk',
                latitude: -8.65,
                longitude: 115.22,
            },
            {
                type: 'out',
                label: 'Lokasi Pulang',
                latitude: -8.66,
                longitude: 115.23,
            },
        ],
    );
});

test('attendance map accepts decimal strings and zero coordinates', () => {
    assert.deepEqual(
        attendanceMapLocations({
            check_in_latitude: '0',
            check_in_longitude: '115.22',
        }),
        [{ type: 'in', label: 'Lokasi Masuk', latitude: 0, longitude: 115.22 }],
    );
});

test('attendance map omits missing or partial coordinates rather than placing them at zero', () => {
    for (const missing of [null, undefined, '', '   ']) {
        assert.deepEqual(
            attendanceMapLocations({
                check_in_latitude: missing,
                check_in_longitude: 115.22,
            }),
            [],
        );
        assert.deepEqual(
            attendanceMapLocations({
                check_out_latitude: -8.65,
                check_out_longitude: missing,
            }),
            [],
        );
    }
});

test('attendance map ignores invalid coordinates while retaining a valid location', () => {
    for (const [latitude, longitude] of [
        [91, 0],
        [0, 181],
        [-91, 0],
        [0, -181],
        [NaN, 115],
        ['invalid', 115],
        [Infinity, 115],
    ]) {
        const locations = attendanceMapLocations({
            check_in_latitude: latitude,
            check_in_longitude: longitude,
            check_out_latitude: -8.65,
            check_out_longitude: 115.22,
        });
        assert.equal(locations.length, 1);
        assert.equal(locations[0].type, 'out');
    }
});
