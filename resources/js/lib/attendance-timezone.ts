const indonesiaTimezoneLabels: Record<string, string> = {
    'Asia/Jakarta': 'WIB',
    'Asia/Pontianak': 'WIB',
    'Asia/Makassar': 'WITA',
    'Asia/Ujung_Pandang': 'WITA',
    'Asia/Jayapura': 'WIT',
};

const indonesiaTimezoneAliases: Record<string, string> = {
    WIB: 'Asia/Jakarta',
    WITA: 'Asia/Makassar',
    WIT: 'Asia/Jayapura',
};

export function browserTimezone(): string {
    if (typeof Intl === 'undefined') {
        return 'UTC';
    }

    return Intl.DateTimeFormat().resolvedOptions().timeZone || 'UTC';
}

function isValidTimeZone(timeZone: string): boolean {
    if (typeof Intl === 'undefined') {
        return false;
    }

    try {
        new Intl.DateTimeFormat('en-US', { timeZone }).format(new Date(0));
        return true;
    } catch {
        return false;
    }
}

function effectiveTimezone(timezone: string | null | undefined): string {
    const trimmed = timezone?.trim();
    if (!trimmed) {
        return browserTimezone();
    }

    const mapped = indonesiaTimezoneAliases[trimmed.toUpperCase()] ?? trimmed;

    return isValidTimeZone(mapped) ? mapped : browserTimezone();
}

export function timezoneLabel(timezone: string | null | undefined): string {
    const resolvedTimezone = effectiveTimezone(timezone);

    return indonesiaTimezoneLabels[resolvedTimezone] ?? resolvedTimezone;
}

export function formatAttendanceTime(
    value: string | null,
    timezone?: string | null,
): string {
    if (!value) {
        return '-';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '-';
    }

    const resolvedTimezone = effectiveTimezone(timezone);
    const time = new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
        timeZone: resolvedTimezone,
    }).format(date);

    return `${time} ${timezoneLabel(resolvedTimezone)}`;
}

export function toAttendanceDateTimeInput(
    value: string | null,
    timezone?: string | null,
): string {
    if (!value) {
        return '';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return '';
    }

    const parts = new Intl.DateTimeFormat('en-CA', {
        year: 'numeric',
        month: '2-digit',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        hourCycle: 'h23',
        timeZone: effectiveTimezone(timezone),
    })
        .formatToParts(date)
        .reduce<Record<string, string>>((result, part) => {
            if (part.type !== 'literal') {
                result[part.type] = part.value;
            }

            return result;
        }, {});

    return `${parts.year}-${parts.month}-${parts.day}T${parts.hour}:${parts.minute}`;
}

export function formatAttendanceDate(value: string | null | undefined): string {
    if (!value) {
        return '-';
    }

    const [year, month, day] = value.split('-').map(Number);
    if (!year || !month || !day) {
        return value;
    }

    const date = new Date(year, month - 1, day);

    return new Intl.DateTimeFormat('id-ID', {
        day: 'numeric',
        month: 'short',
        year: 'numeric',
    }).format(date);
}

