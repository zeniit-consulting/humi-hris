import {
    AlertCircle,
    CalendarClock,
    CalendarDays,
    Check,
    ChevronRight,
    Clock3,
    Coffee,
    History,
    RefreshCw,
} from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import {
    chips,
    formatCurrency,
    formatDate,
    formatTime,
    localMonthString,
    notifyPortal,
    requestApi,
    statusLabels,
    translatePortalError,
} from './lib';
import type { PortalLinkMap } from './lib';
import { PortalShell } from './shell';

type Props = {
    pageTitle: string;
};

type ShiftPayload = {
    id: number;
    code: string;
    name: string;
    start_time: string | null;
    end_time: string | null;
    is_day_off: boolean;
};

type AttendanceItem = {
    id: number;
    employee_id: number;
    employee_label: string;
    attendance_date: string;
    status: string;
    check_in_at: string | null;
    break_start_at?: string | null;
    break_end_at?: string | null;
    break_duration_minutes?: number | null;
    check_out_at: string | null;
    notes: string | null;
    late_minutes?: number | null;
    late_penalty?: number | null;
    early_leave_minutes?: number | null;
    early_leave_penalty?: number | null;
    total_penalty?: number | null;
    penalty_breakdown?: Array<{ label: string; amount: number }>;
    is_half_day?: boolean;
    shift?: ShiftPayload | null;
};

type AttendancePayload = {
    summary: {
        present: number;
        late: number;
        on_leave: number;
        absent: number;
    };
    items: AttendanceItem[];
};

type PortalSummary = {
    today: { date: string; formatted: string };
    employee: { id: number } | null;
    quick_action: {
        shift: ShiftPayload | null;
        attendance: {
            id: number;
            attendance_date: string | null;
            status: string;
            shift: ShiftPayload | null;
            check_in_at: string | null;
            break_start_at?: string | null;
            break_end_at?: string | null;
            break_duration_minutes?: number | null;
            check_out_at: string | null;
            notes: string | null;
        } | null;
        open_attendance: {
            id: number;
            attendance_date: string | null;
            status: string;
            shift: ShiftPayload | null;
            check_in_at: string | null;
            break_start_at?: string | null;
            break_end_at?: string | null;
            break_duration_minutes?: number | null;
            check_out_at: string | null;
            notes: string | null;
        } | null;
        break_tracking_enabled?: boolean;
        can_start_break?: boolean;
        can_end_break?: boolean;
        hint: string;
    };
    links: PortalLinkMap;
};

const formatShiftRange = (shift: ShiftPayload | null): string => {
    if (!shift) {
        return 'Belum ada shift hari ini';
    }

    if (shift.is_day_off) {
        return 'Hari Libur';
    }

    if (!shift.start_time || !shift.end_time) {
        return 'Jam kerja belum diatur';
    }

    return `${shift.start_time.slice(0, 5)} - ${shift.end_time.slice(0, 5)}`;
};

const formatLateMinutes = (minutes: number | null | undefined): string => {
    if (!minutes || minutes <= 0) {
        return '';
    }

    const hours = Math.floor(minutes / 60);
    const remaining = minutes % 60;

    if (hours > 0 && remaining > 0) {
        return `${hours} jam ${remaining} menit`;
    }

    if (hours > 0) {
        return `${hours} jam`;
    }

    return `${remaining} menit`;
};

const formatFullDate = (value: string | null | undefined): string => {
    if (!value) {
        return '-';
    }
    const parsed = new Date(`${value}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) {
        return formatDate(value);
    }
    return new Intl.DateTimeFormat('id-ID', {
        day: '2-digit',
        month: 'long',
        year: 'numeric',
    }).format(parsed);
};

const formatClock = (value: string | null | undefined): string => {
    if (!value) {
        return '--:--';
    }
    const formatted = formatTime(value);
    return formatted && formatted !== '-'
        ? formatted.replace(/\./g, ':').replace(/\s*(WIB|WITA|WIT)$/i, '')
        : '--:--';
};

export default function PortalAttendancePage({ pageTitle }: Props) {
    const [portal, setPortal] = useState<PortalSummary | null>(null);
    const [attendance, setAttendance] = useState<AttendancePayload | null>(
        null,
    );
    const [period, setPeriod] = useState(localMonthString());
    const [isLoading, setIsLoading] = useState(true);
    const [loadError, setLoadError] = useState<string | null>(null);
    const [isBreakSubmitting, setIsBreakSubmitting] = useState(false);

    const loadData = useCallback(async () => {
        setIsLoading(true);
        setLoadError(null);

        try {
            const [portalResponse, attendanceResponse] = await Promise.all([
                requestApi<PortalSummary>('/portal/api/summary?view=attendance'),
                requestApi<AttendancePayload>(
                    `/portal/api/attendances?period=${period}&per_page=31`,
                ),
            ]);

            setPortal(portalResponse.data);
            setAttendance(attendanceResponse.data);
        } catch (loadError) {
            const message =
                loadError instanceof Error
                    ? translatePortalError(
                          loadError.message,
                          'Data jadwal tidak bisa dimuat.',
                      )
                    : 'Data jadwal tidak bisa dimuat.';

            setLoadError(message);
            notifyPortal('error', message);
        } finally {
            setIsLoading(false);
        }
    }, [period]);

    useEffect(() => {
        void loadData();
    }, [loadData]);

    const todayShift =
        portal?.quick_action.shift ??
        portal?.quick_action.open_attendance?.shift ??
        portal?.quick_action.attendance?.shift ??
        null;
    const todayAttendance =
        portal?.quick_action.attendance ??
        portal?.quick_action.open_attendance ??
        null;

    const leaveOrPermit =
        (attendance?.summary.on_leave ?? 0) + (attendance?.summary.absent ?? 0);
    const periodLabel = period
        ? new Intl.DateTimeFormat('id-ID', {
              month: 'long',
              year: 'numeric',
          }).format(new Date(`${period}-01T12:00:00`))
        : 'Bulan ini';

    const retry = () => {
        void loadData();
    };

    const handleBreakAction = async (phase: 'start' | 'end') => {
        if (!todayAttendance?.id || isBreakSubmitting) {
            return;
        }
        setIsBreakSubmitting(true);
        try {
            const endpoint =
                phase === 'start'
                    ? `/portal/api/attendances/${todayAttendance.id}/break-start`
                    : `/portal/api/attendances/${todayAttendance.id}/break-end`;
            const response = await requestApi<AttendanceItem>(endpoint, 'POST');
            notifyPortal(
                'success',
                response.message ||
                    (phase === 'start'
                        ? 'Mulai istirahat berhasil dicatat.'
                        : 'Selesai istirahat berhasil dicatat.'),
            );
            await loadData();
        } catch (breakError) {
            notifyPortal(
                'error',
                breakError instanceof Error
                    ? translatePortalError(
                          breakError.message,
                          'Gagal mencatat istirahat.',
                      )
                    : 'Gagal mencatat istirahat.',
            );
        } finally {
            setIsBreakSubmitting(false);
        }
    };

    return (
        <PortalShell
            homeStyle
            title={pageTitle}
            eyebrow="Jadwal & Absensi"
            description="Pantau shift kerja, ringkasan kehadiran bulanan, dan riwayat absensi Anda."
            active="attendance"
            links={
                portal?.links ?? {
                    attendance: '/portal/attendance',
                    leaves: '/portal/leaves',
                    overtimes: '/portal/overtimes',
                    payroll: '/portal/payroll',
                }
            }
        >
            {/* Shift Hari Ini Hero Card */}
            <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-5">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <div className="min-w-0">
                            <p className="text-xs font-medium text-[var(--portal-color-muted)]">
                                {new Intl.DateTimeFormat('id-ID', {
                                    weekday: 'long',
                                    day: 'numeric',
                                    month: 'long',
                                    year: 'numeric',
                                }).format(new Date())}
                            </p>
                            <h2 className="portal-display mt-0.5 text-lg font-bold tracking-tight text-[var(--portal-color-ink)]">
                                {isLoading
                                    ? 'Memuat shift...'
                                    : loadError
                                      ? 'Shift belum termuat'
                                      : (todayShift?.name ??
                                        'Belum ada jadwal shift')}
                            </h2>
                            <p className="mt-1 inline-flex items-center gap-1.5 text-xs text-[var(--portal-color-muted)]">
                                <Clock3 className="size-3.5 shrink-0" />
                                <span>{formatShiftRange(todayShift)}</span>
                            </p>
                        </div>
                    </div>

                    <div className="text-left sm:ml-auto sm:text-right">
                        {isLoading ||
                        loadError ? null : todayShift?.is_day_off ? (
                            <span className="inline-flex rounded-full bg-slate-100 px-2.5 py-1 text-xs font-semibold text-slate-700">
                                Libur
                            </span>
                        ) : todayAttendance?.check_in_at ? (
                            <span className="inline-flex rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-800">
                                Sudah Masuk (
                                {formatTime(todayAttendance.check_in_at)})
                            </span>
                        ) : (
                            <span className="inline-flex rounded-full bg-amber-100 px-2.5 py-1 text-xs font-semibold text-amber-800">
                                Belum Absen
                            </span>
                        )}
                    </div>
                </div>

                {/* Schedule Quick Actions */}
                {(portal?.quick_action.break_tracking_enabled ||
                    todayAttendance?.break_start_at) && (
                    <div className="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface-raised)] px-3 py-2 text-xs">
                        <span className="inline-flex items-center gap-1.5 font-medium text-[var(--portal-color-ink-soft)]">
                            <Coffee className="size-3.5 text-amber-600" />
                            Status Istirahat
                        </span>
                        <span className="portal-tabular font-semibold text-[var(--portal-color-ink)]">
                            {todayAttendance?.break_start_at
                                ? todayAttendance.break_end_at
                                    ? `${formatTime(todayAttendance.break_start_at)} – ${formatTime(todayAttendance.break_end_at)}${
                                          todayAttendance.break_duration_minutes !==
                                              null &&
                                          todayAttendance.break_duration_minutes !==
                                              undefined
                                              ? ` (${todayAttendance.break_duration_minutes} mnt)`
                                              : ''
                                      }`
                                    : `Sedang istirahat sejak ${formatTime(todayAttendance.break_start_at)}`
                                : 'Belum dicatat'}
                        </span>
                    </div>
                )}

                <div className="mt-4 grid grid-cols-1 gap-2 sm:grid-cols-2">
                    {(portal?.quick_action.can_start_break ||
                        portal?.quick_action.can_end_break) && (
                        <button
                            type="button"
                            disabled={isBreakSubmitting}
                            onClick={() =>
                                void handleBreakAction(
                                    portal.quick_action.can_start_break
                                        ? 'start'
                                        : 'end',
                                )
                            }
                            className={`portal-pressable portal-focus-ring inline-flex h-12 flex-1 items-center justify-center gap-1.5 rounded-[var(--portal-radius-control)] border px-3 text-center text-sm font-bold disabled:opacity-60 sm:col-span-2 sm:basis-auto ${
                                portal.quick_action.can_start_break
                                    ? 'border-amber-300 bg-amber-50 text-amber-900 hover:bg-amber-100'
                                    : 'border-emerald-300 bg-emerald-50 text-emerald-900 hover:bg-emerald-100'
                            }`}
                        >
                            <Coffee className="size-4 shrink-0" />
                            <span>
                                {isBreakSubmitting
                                    ? 'Menyimpan...'
                                    : portal.quick_action.can_start_break
                                      ? 'Mulai Istirahat'
                                      : 'Selesai Istirahat'}
                            </span>
                        </button>
                    )}
                    <div className="col-span-full grid grid-cols-2 gap-2.5">
                        <a
                            href="/portal/shift-change"
                            className="portal-pressable portal-focus-ring inline-flex h-12 items-center justify-center gap-1.5 rounded-[var(--portal-radius-control)] border border-orange-200 bg-orange-50 px-2 text-center text-sm font-bold text-orange-800"
                        >
                            <CalendarClock className="size-4 shrink-0" />
                            <span>Ubah Jadwal</span>
                        </a>
                        <a
                            href="/portal/attendance-request"
                            className="portal-pressable portal-focus-ring inline-flex h-12 items-center justify-center gap-1.5 rounded-[var(--portal-radius-control)] border border-emerald-200 bg-emerald-50 px-2 text-center text-sm font-bold text-emerald-800"
                        >
                            <Clock3 className="size-4 shrink-0" />
                            <span>Request Absensi</span>
                        </a>
                    </div>
                </div>
            </section>

            {/* Monthly Attendance Summary */}
            <section className="portal-workflow-surface mt-5 rounded-[var(--portal-radius-surface)] border p-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex min-w-0 items-center gap-3">
                        <span className="portal-primary-soft inline-flex size-10 shrink-0 items-center justify-center rounded-[var(--portal-radius-control)]">
                            <CalendarDays className="portal-primary-text size-5" />
                        </span>
                        <div className="min-w-0">
                            <p className="text-xs font-medium text-[var(--portal-color-muted)]">
                                Ringkasan Kehadiran
                            </p>
                            <p className="portal-display truncate text-base font-bold text-[var(--portal-color-ink)]">
                                {periodLabel}
                            </p>
                        </div>
                    </div>
                    <div className="w-full min-w-0 sm:w-auto">
                        <label className="sr-only" htmlFor="attendance-period">
                            Pilih periode bulan
                        </label>
                        <input
                            type="month"
                            id="attendance-period"
                            value={period}
                            onChange={(event) => setPeriod(event.target.value)}
                            className="portal-attendance-input portal-focus-ring h-12 w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 text-base text-[var(--portal-color-ink)] sm:max-w-48"
                            aria-label="Pilih periode bulan"
                        />
                    </div>
                </div>

                <div className="mt-4 grid grid-cols-3 gap-2.5">
                    <div className="rounded-[var(--portal-radius-control)] border border-emerald-100 bg-emerald-50/50 p-3 text-center">
                        <p className="text-xs font-medium text-emerald-800">
                            Hadir
                        </p>
                        <p className="portal-tabular portal-display mt-1 text-2xl font-extrabold text-emerald-950">
                            {isLoading || !attendance
                                ? '—'
                                : attendance.summary.present}
                        </p>
                    </div>

                    <div className="rounded-[var(--portal-radius-control)] border border-amber-100 bg-amber-50/50 p-3 text-center">
                        <p className="text-xs font-medium text-amber-800">
                            Terlambat
                        </p>
                        <p className="portal-tabular portal-display mt-1 text-2xl font-extrabold text-amber-950">
                            {isLoading || !attendance
                                ? '—'
                                : attendance.summary.late}
                        </p>
                    </div>

                    <div className="rounded-[var(--portal-radius-control)] border border-sky-100 bg-sky-50/50 p-3 text-center">
                        <p className="text-xs font-medium text-sky-800">
                            Cuti/Izin
                        </p>
                        <p className="portal-tabular portal-display mt-1 text-2xl font-extrabold text-sky-950">
                            {isLoading || !attendance ? '—' : leaveOrPermit}
                        </p>
                    </div>
                </div>
            </section>

            {/* Attendance History */}
            <section className="portal-workflow-surface mt-5 rounded-[var(--portal-radius-surface)] border p-5">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div className="flex items-center gap-3">
                        <span className="portal-primary-soft inline-flex size-10 items-center justify-center rounded-xl">
                            <History className="portal-primary-text size-5" />
                        </span>
                        <div>
                            <p className="text-xs font-medium text-[var(--portal-color-muted)]">
                                Riwayat Absensi
                            </p>
                            <h2 className="portal-display mt-0.5 text-base font-bold text-[var(--portal-color-ink)]">
                                {periodLabel}
                            </h2>
                        </div>
                    </div>
                    <button
                        type="button"
                        onClick={retry}
                        className="portal-pressable portal-focus-ring inline-flex size-11 items-center justify-center rounded-full border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] text-[var(--portal-color-ink-soft)]"
                        disabled={isLoading}
                        aria-label="Muat ulang jadwal"
                    >
                        <RefreshCw
                            className={`size-4 ${isLoading ? 'animate-spin motion-reduce:animate-none' : ''}`}
                        />
                    </button>
                </div>

                {isLoading ? (
                    <div className="mt-4 space-y-3" aria-label="Memuat jadwal">
                        {[1, 2, 3].map((item) => (
                            <div
                                key={item}
                                className="h-18 animate-pulse rounded-[var(--portal-radius-control)] bg-[var(--portal-color-surface-raised)] motion-reduce:animate-none"
                            />
                        ))}
                    </div>
                ) : loadError ? (
                    <div className="mt-4 rounded-[var(--portal-radius-control)] border border-rose-200 bg-rose-50/60 p-4">
                        <p className="text-sm font-semibold text-rose-900">
                            Jadwal belum termuat
                        </p>
                        <p className="mt-1 text-xs text-rose-700">
                            {loadError}
                        </p>
                        <button
                            type="button"
                            onClick={retry}
                            className="portal-pressable portal-focus-ring mt-3 inline-flex min-h-10 items-center gap-2 rounded-[var(--portal-radius-control)] bg-[var(--portal-color-ink)] px-3.5 text-xs font-semibold text-[var(--portal-color-paper)]"
                        >
                            Coba lagi <ChevronRight className="size-3.5" />
                        </button>
                    </div>
                ) : attendance?.items.length ? (
                    <div className="mt-4 divide-y divide-[var(--portal-color-rule)]">
                        {attendance.items.map((item) => {
                            const lateText = formatLateMinutes(
                                item.late_minutes,
                            );
                            const earlyText = formatLateMinutes(
                                item.early_leave_minutes,
                            );
                            const totalPenalty = Number(
                                item.total_penalty ??
                                    Number(item.late_penalty ?? 0) +
                                        Number(item.early_leave_penalty ?? 0),
                            );
                            const breakdown = item.penalty_breakdown ?? [];
                            const hasPenalty = totalPenalty > 0;
                            const hasIssue =
                                hasPenalty ||
                                Boolean(lateText) ||
                                Boolean(earlyText) ||
                                item.status === 'late';
                            const shiftCode =
                                item.shift?.code || item.shift?.name || '-';
                            const clockSegments: Array<{
                                label: string;
                                value: string;
                                colorClass: string;
                            }> = [
                                {
                                    label: 'check-in',
                                    value: formatClock(item.check_in_at),
                                    colorClass: 'text-emerald-600 font-semibold',
                                },
                            ];
                            if (item.break_start_at || item.break_end_at) {
                                clockSegments.push(
                                    {
                                        label: 'mulai break',
                                        value: formatClock(item.break_start_at),
                                        colorClass: 'text-amber-600 font-semibold',
                                    },
                                    {
                                        label: 'selesai break',
                                        value: formatClock(item.break_end_at),
                                        colorClass: 'text-amber-600 font-semibold',
                                    },
                                );
                            }
                            clockSegments.push({
                                label: 'check-out',
                                value: formatClock(item.check_out_at),
                                colorClass: 'text-rose-600 font-semibold',
                            });

                            return (
                                <article
                                    key={item.id}
                                    className="py-3.5 first:pt-1 last:pb-1"
                                >
                                    <div className="flex items-start justify-between gap-3">
                                        <div className="min-w-0 flex-1">
                                            {/* Row 1: DD MMMM YYYY */}
                                            <p className="text-sm font-semibold text-[var(--portal-color-ink)]">
                                                {formatFullDate(
                                                    item.attendance_date,
                                                )}
                                            </p>

                                            {/* Row 2: Kode Shift - In / Break Start / Break End / Out */}
                                            <p className="mt-1 flex flex-wrap items-center gap-x-1 gap-y-0.5 text-xs tabular-nums">
                                                <span className="font-bold text-blue-600">
                                                    {shiftCode}
                                                </span>
                                                <span className="text-[var(--portal-color-muted)]">
                                                    -
                                                </span>
                                                {clockSegments.map(
                                                    (seg, idx) => (
                                                        <span
                                                            key={`${seg.label}-${idx}`}
                                                            className="inline-flex items-center gap-1"
                                                        >
                                                            {idx > 0 ? (
                                                                <span className="text-[var(--portal-color-muted)]">
                                                                    /
                                                                </span>
                                                            ) : null}
                                                            <span
                                                                className={
                                                                    seg.colorClass
                                                                }
                                                            >
                                                                {seg.value}
                                                            </span>
                                                        </span>
                                                    ),
                                                )}
                                            </p>

                                            {/* Row 3: Keterangan denda / keterlambatan jika ada */}
                                            {lateText ||
                                            earlyText ||
                                            hasPenalty ||
                                            item.is_half_day ||
                                            item.notes ? (
                                                <div className="mt-2 space-y-1.5">
                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                        {lateText ? (
                                                            <span className="inline-flex items-center rounded-md border border-amber-200/60 bg-amber-50 px-2 py-0.5 text-[11px] font-medium text-amber-800">
                                                                Terlambat{' '}
                                                                {lateText}
                                                            </span>
                                                        ) : null}
                                                        {earlyText ? (
                                                            <span className="inline-flex items-center rounded-md border border-rose-200/60 bg-rose-50 px-2 py-0.5 text-[11px] font-medium text-rose-800">
                                                                Pulang Awal{' '}
                                                                {earlyText}
                                                            </span>
                                                        ) : null}
                                                        {item.is_half_day ? (
                                                            <span className="inline-flex items-center rounded-md border border-blue-200/60 bg-blue-50 px-2 py-0.5 text-[11px] font-medium text-blue-800">
                                                                Setengah Hari
                                                            </span>
                                                        ) : null}
                                                    </div>
                                                    {hasPenalty ? (
                                                        <div className="rounded-md border border-rose-200/70 bg-rose-50/70 px-2.5 py-1.5 text-[11px]">
                                                            <p className="font-bold text-rose-700">
                                                                Denda{' '}
                                                                {formatCurrency(
                                                                    totalPenalty,
                                                                )}
                                                            </p>
                                                            {breakdown.length >
                                                            0 ? (
                                                                <ul className="mt-1 space-y-0.5 text-[10px] text-slate-600">
                                                                    {breakdown.map(
                                                                        (
                                                                            detail,
                                                                            idx,
                                                                        ) => (
                                                                            <li
                                                                                key={`${detail.label}-${idx}`}
                                                                                className="flex items-center justify-between gap-2"
                                                                            >
                                                                                <span>
                                                                                    •{' '}
                                                                                    {
                                                                                        detail.label
                                                                                    }
                                                                                </span>
                                                                                <span className="font-semibold text-slate-800">
                                                                                    {formatCurrency(
                                                                                        detail.amount,
                                                                                    )}
                                                                                </span>
                                                                            </li>
                                                                        ),
                                                                    )}
                                                                </ul>
                                                            ) : null}
                                                        </div>
                                                    ) : null}
                                                    {item.notes ? (
                                                        <p className="line-clamp-1 text-xs text-[var(--portal-color-muted)] italic">
                                                            "{item.notes}"
                                                        </p>
                                                    ) : null}
                                                </div>
                                            ) : null}
                                        </div>

                                        {hasIssue ? (
                                            <span
                                                title="Ada keterlambatan atau denda"
                                                aria-label="Ada keterlambatan atau denda"
                                                className="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-rose-100 text-rose-700"
                                            >
                                                <AlertCircle className="size-4" />
                                            </span>
                                        ) : item.status === 'present' ? (
                                            <span
                                                title="Hadir"
                                                aria-label="Hadir"
                                                className="inline-flex size-8 shrink-0 items-center justify-center rounded-full bg-emerald-100 text-emerald-700"
                                            >
                                                <Check className="size-4" />
                                            </span>
                                        ) : (
                                            <span
                                                className={`shrink-0 rounded-full px-2.5 py-1 text-[11px] font-semibold ${chips[item.status] ?? 'bg-stone-200 text-stone-800'}`}
                                            >
                                                {statusLabels[item.status] ??
                                                    item.status}
                                            </span>
                                        )}
                                    </div>
                                </article>
                            );
                        })}
                    </div>
                ) : (
                    <div className="mt-4 rounded-[var(--portal-radius-control)] border border-dashed border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-4 py-8 text-center">
                        <CalendarDays className="mx-auto size-8 text-[var(--portal-color-muted)] opacity-60" />
                        <p className="mt-2 text-sm font-semibold text-[var(--portal-color-ink)]">
                            Belum Ada Riwayat Absensi
                        </p>
                        <p className="mt-1 text-xs text-[var(--portal-color-muted)]">
                            Belum ada catatan kehadiran untuk bulan{' '}
                            {periodLabel}.
                        </p>
                    </div>
                )}
            </section>
        </PortalShell>
    );
}
