type Coordinate = number | string | null | undefined;

export type AttendanceCoordinates = {
    check_in_latitude?: Coordinate;
    check_in_longitude?: Coordinate;
    check_out_latitude?: Coordinate;
    check_out_longitude?: Coordinate;
};

export type AttendanceMapLocation = {
    type: 'in' | 'out';
    label: string;
    latitude: number;
    longitude: number;
};

const coordinate = (value: Coordinate, limit: number): number | null => {
    if (value === null || value === undefined || String(value).trim() === '')
        return null;
    const number = Number(value);
    return Number.isFinite(number) && Math.abs(number) <= limit ? number : null;
};

export function attendanceMapLocations(
    record: AttendanceCoordinates,
): AttendanceMapLocation[] {
    const locations: AttendanceMapLocation[] = [];
    for (const type of ['in', 'out'] as const) {
        const latitude = coordinate(record[`check_${type}_latitude`], 90);
        const longitude = coordinate(record[`check_${type}_longitude`], 180);
        if (latitude !== null && longitude !== null) {
            locations.push({
                type,
                label: type === 'in' ? 'Lokasi Masuk' : 'Lokasi Pulang',
                latitude,
                longitude,
            });
        }
    }
    return locations;
}
