import { router } from '@inertiajs/react';
import { CalendarDays, Clock3, Users } from 'lucide-react';
import { useState } from 'react';
import { PortalShell } from './shell';

type PenaltyBreakdownItem = {
    label: string;
    amount: number;
};

type ScheduleAttendanceNote = {
    is_half_day: boolean;
    late_minutes: number;
    late_penalty: number;
    early_leave_minutes: number;
    early_leave_penalty: number;
    total_penalty?: number;
    penalty_breakdown?: PenaltyBreakdownItem[];
};

type MonthlyScheduleItem = {
    date: string;
    day_label: string;
    is_off: boolean;
    shift_name: string;
    shift_time: string | null;
    attendance?: ScheduleAttendanceNote | null;
};

const formatHoursMinutes = (minutes: number): string => {
    const safe = Math.max(0, Math.round(minutes));
    const hours = Math.floor(safe / 60);
    const mins = safe % 60;
    if (hours > 0 && mins > 0) {
        return `${hours} jam ${mins} menit`;
    }
    if (hours > 0) {
        return `${hours} jam`;
    }
    return `${mins} menit`;
};

const formatNominal = (amount: number): string =>
    new Intl.NumberFormat('id-ID', {
        maximumFractionDigits: 0,
    }).format(Number.isFinite(amount) ? amount : 0);

type DailyTeamScheduleItem = {
    id: number;
    full_name: string;
    employee_code: string;
    position: string;
    is_off: boolean;
    shift_name: string;
    shift_time: string | null;
};

type Props = {
    pageTitle: string;
    isManagerOrHigher: boolean;
    month: string;
    date: string;
    monthlySchedules: MonthlyScheduleItem[];
    dailyTeamSchedules: DailyTeamScheduleItem[];
};

const defaultLinks = {
    attendance: '/portal/attendance',
    leaves: '/portal/leaves',
    overtimes: '/portal/overtimes',
    payroll: '/portal/payroll',
    activity: '/portal/activity',
};

export default function PortalSchedulesPage({
    pageTitle,
    isManagerOrHigher,
    month,
    date,
    monthlySchedules,
    dailyTeamSchedules,
}: Props) {
    const [viewMode, setViewMode] = useState<'monthly' | 'daily'>('monthly');

    const handleMonthChange = (nextMonth: string) => {
        router.get(
            '/portal/schedules',
            { month: nextMonth, date },
            { preserveScroll: true, preserveState: true },
        );
    };

    const handleDateChange = (nextDate: string) => {
        router.get(
            '/portal/schedules',
            { month, date: nextDate },
            { preserveScroll: true, preserveState: true },
        );
    };

    return (
        <PortalShell
            title={pageTitle || 'Jadwal'}
            eyebrow="Aktivitas"
            active="activity"
            homeStyle
            links={defaultLinks}
        >
            <div className="space-y-4">
                {isManagerOrHigher && (
                    <div className="portal-workflow-surface grid grid-cols-2 gap-2 rounded-[var(--portal-radius-surface)] border p-1.5">
                        <button
                            type="button"
                            onClick={() => setViewMode('monthly')}
                            className={`inline-flex h-10 items-center justify-center gap-1.5 rounded-[var(--portal-radius-control)] text-xs font-bold transition-colors ${
                                viewMode === 'monthly'
                                    ? 'portal-primary-bg text-white'
                                    : 'text-[var(--portal-color-muted)]'
                            }`}
                        >
                            <CalendarDays className="size-4" />
                            Per Bulan
                        </button>
                        <button
                            type="button"
                            onClick={() => setViewMode('daily')}
                            className={`inline-flex h-10 items-center justify-center gap-1.5 rounded-[var(--portal-radius-control)] text-xs font-bold transition-colors ${
                                viewMode === 'daily'
                                    ? 'portal-primary-bg text-white'
                                    : 'text-[var(--portal-color-muted)]'
                            }`}
                        >
                            <Users className="size-4" />
                            Per Hari (Tim)
                        </button>
                    </div>
                )}

                {viewMode === 'monthly' ? (
                    <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-4">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="portal-display text-sm font-bold text-[var(--portal-color-ink)]">
                                Jadwal Bulanan
                            </h2>
                            <input
                                type="month"
                                value={month}
                                onChange={(e) => handleMonthChange(e.target.value)}
                                className="h-9 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule-strong)] bg-white px-2.5 text-xs font-medium"
                            />
                        </div>

                        <div className="mt-3 divide-y divide-[var(--portal-color-rule)]">
                            {monthlySchedules.map((item) => {
                                const att = item.attendance;
                                return (
                                    <div
                                        key={item.date}
                                        className="py-2.5 text-sm"
                                    >
                                        <div className="flex items-center justify-between gap-3">
                                            <span className="text-xs font-medium text-[var(--portal-color-muted)]">
                                                {item.day_label}
                                            </span>
                                            <div className="text-right">
                                                <span
                                                    className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                        item.is_off
                                                            ? 'bg-stone-100 text-stone-600'
                                                            : item.shift_time
                                                              ? 'bg-emerald-50 text-emerald-700'
                                                              : 'bg-amber-50 text-amber-700'
                                                    }`}
                                                >
                                                    {item.shift_name}
                                                </span>
                                                {item.shift_time && (
                                                    <p className="mt-0.5 flex items-center justify-end gap-1 text-[11px] text-[var(--portal-color-muted)]">
                                                        <Clock3 className="size-3" />
                                                        {item.shift_time}
                                                    </p>
                                                )}
                                            </div>
                                        </div>
                                        {att && (
                                            <div className="mt-1.5 space-y-1.5 rounded-md border border-rose-200/70 bg-rose-50/70 px-2.5 py-2 text-[11px] text-slate-800">
                                                <div className="flex flex-wrap items-center gap-1.5">
                                                    {att.late_minutes > 0 && (
                                                        <span className="font-semibold text-amber-900">
                                                            Terlambat{' '}
                                                            {formatHoursMinutes(
                                                                att.late_minutes,
                                                            )}
                                                        </span>
                                                    )}
                                                    {att.early_leave_minutes >
                                                        0 && (
                                                        <span className="font-semibold text-rose-900">
                                                            Pulang Awal{' '}
                                                            {formatHoursMinutes(
                                                                att.early_leave_minutes,
                                                            )}
                                                        </span>
                                                    )}
                                                    {att.is_half_day && (
                                                        <span className="inline-flex items-center rounded border border-blue-200/70 bg-blue-50 px-1.5 py-0.5 text-[10px] font-semibold text-blue-800">
                                                            Setengah Hari
                                                        </span>
                                                    )}
                                                </div>
                                                {(att.total_penalty ?? 0) >
                                                    0 && (
                                                    <div>
                                                        <p className="font-bold text-rose-700">
                                                            Denda{' '}
                                                            {formatNominal(
                                                                att.total_penalty ??
                                                                    0,
                                                            )}
                                                        </p>
                                                        {att.penalty_breakdown &&
                                                            att
                                                                .penalty_breakdown
                                                                .length > 0 && (
                                                                <ul className="mt-1 space-y-0.5 text-[10px] text-slate-600">
                                                                    {att.penalty_breakdown.map(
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
                                                                                <span className="font-medium text-slate-800">
                                                                                    {formatNominal(
                                                                                        detail.amount,
                                                                                    )}
                                                                                </span>
                                                                            </li>
                                                                        ),
                                                                    )}
                                                                </ul>
                                                            )}
                                                    </div>
                                                )}
                                            </div>
                                        )}
                                    </div>
                                );
                            })}
                        </div>
                    </section>
                ) : (
                    <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-4">
                        <div className="flex items-center justify-between gap-3">
                            <h2 className="portal-display text-sm font-bold text-[var(--portal-color-ink)]">
                                Jadwal Tim ({dailyTeamSchedules.length})
                            </h2>
                            <span className="text-xs font-medium text-[var(--portal-color-muted)]">
                                {date}
                            </span>
                        </div>

                        <div
                            role="tablist"
                            aria-label="Pilih tanggal"
                            className="portal-horizontal-scroll mt-3 flex w-full gap-1.5 overflow-x-auto pb-1"
                        >
                            {monthlySchedules.map((d) => {
                                const dayNum = d.date.slice(8, 10);
                                const dayShort = d.day_label.split(',')[0];
                                const isActive = d.date === date;
                                return (
                                    <button
                                        key={d.date}
                                        type="button"
                                        role="tab"
                                        aria-selected={isActive}
                                        onClick={() => handleDateChange(d.date)}
                                        className={`flex min-w-12 shrink-0 flex-col items-center rounded-[var(--portal-radius-control)] border px-2.5 py-1.5 text-xs transition-colors ${
                                            isActive
                                                ? 'border-teal-600 bg-teal-600 text-white'
                                                : 'border-[var(--portal-color-rule)] bg-white text-[var(--portal-color-ink)]'
                                        }`}
                                    >
                                        <span className="text-[10px] opacity-80">
                                            {dayShort}
                                        </span>
                                        <span className="font-bold">
                                            {dayNum}
                                        </span>
                                    </button>
                                );
                            })}
                        </div>

                        <div className="mt-3 divide-y divide-[var(--portal-color-rule)]">
                            {dailyTeamSchedules.length === 0 ? (
                                <p className="py-6 text-center text-xs text-[var(--portal-color-muted)]">
                                    Tidak ada data staff di bawah Anda.
                                </p>
                            ) : (
                                dailyTeamSchedules.map((member) => (
                                    <div
                                        key={member.id}
                                        className="flex items-center justify-between gap-3 py-2.5 text-sm"
                                    >
                                        <div className="min-w-0">
                                            <p className="truncate text-xs font-semibold text-[var(--portal-color-ink)]">
                                                {member.full_name}
                                            </p>
                                            <p className="truncate text-[11px] text-[var(--portal-color-muted)]">
                                                {member.employee_code} · {member.position}
                                            </p>
                                        </div>
                                        <div className="shrink-0 text-right">
                                            <span
                                                className={`inline-block rounded-full px-2.5 py-0.5 text-xs font-semibold ${
                                                    member.is_off
                                                        ? 'bg-stone-100 text-stone-600'
                                                        : member.shift_time
                                                          ? 'bg-emerald-50 text-emerald-700'
                                                          : 'bg-amber-50 text-amber-700'
                                                }`}
                                            >
                                                {member.shift_name}
                                            </span>
                                            {member.shift_time && (
                                                <p className="mt-0.5 flex items-center justify-end gap-1 text-[11px] text-[var(--portal-color-muted)]">
                                                    <Clock3 className="size-3" />
                                                    {member.shift_time}
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                ))
                            )}
                        </div>
                    </section>
                )}
            </div>
        </PortalShell>
    );
}
