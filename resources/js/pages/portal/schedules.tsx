import { router } from '@inertiajs/react';
import { CalendarDays, ChevronRight, Clock3, Users, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import { createPortal } from 'react-dom';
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
    shift_code?: string | null;
    shift_time: string | null;
    attendance?: ScheduleAttendanceNote | null;
};

const WEEKDAY_HEADERS = ['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'];

const getLocalTodayString = (): string => {
    const now = new Date();
    const y = now.getFullYear();
    const m = String(now.getMonth() + 1).padStart(2, '0');
    const d = String(now.getDate()).padStart(2, '0');
    return `${y}-${m}-${d}`;
};

const getMondayOffset = (dateStr: string): number => {
    const parsed = new Date(`${dateStr}T00:00:00`);
    if (Number.isNaN(parsed.getTime())) {
        return 0;
    }
    // JS getDay(): 0=Sun..6=Sat -> Monday-first offset: Mon=0..Sun=6
    return (parsed.getDay() + 6) % 7;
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
    const [selectedSchedule, setSelectedSchedule] =
        useState<MonthlyScheduleItem | null>(null);

    useEffect(() => {
        if (!selectedSchedule) {
            return;
        }
        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setSelectedSchedule(null);
            }
        };
        window.addEventListener('keydown', handleKeyDown);
        return () => window.removeEventListener('keydown', handleKeyDown);
    }, [selectedSchedule]);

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
            eyebrow="Jadwal"
            active="attendance"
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

                        <div className="mt-3">
                            {(() => {
                                const todayStr = getLocalTodayString();
                                const leadingEmpty =
                                    monthlySchedules.length > 0
                                        ? getMondayOffset(
                                              monthlySchedules[0].date,
                                          )
                                        : 0;
                                const workCount = monthlySchedules.filter(
                                    (s) => !s.is_off && Boolean(s.shift_time),
                                ).length;
                                const offCount = monthlySchedules.filter(
                                    (s) => s.is_off,
                                ).length;
                                const issueCount = monthlySchedules.filter((s) =>
                                    Boolean(s.attendance),
                                ).length;

                                return (
                                    <>
                                        <div className="grid grid-cols-7 gap-1 text-center">
                                            {WEEKDAY_HEADERS.map((day) => (
                                                <div
                                                    key={day}
                                                    className="py-1 text-[10px] font-bold tracking-wide text-[var(--portal-color-muted)] uppercase"
                                                >
                                                    {day}
                                                </div>
                                            ))}

                                            {Array.from({
                                                length: leadingEmpty,
                                            }).map((_, idx) => (
                                                <div
                                                    key={`empty-${idx}`}
                                                    className="min-h-[54px]"
                                                />
                                            ))}

                                            {monthlySchedules.map((item) => {
                                                const dayNum = Number(
                                                    item.date.split('-')[2] ??
                                                        0,
                                                );
                                                const isToday =
                                                    item.date === todayStr;
                                                const hasIssue = Boolean(
                                                    item.attendance,
                                                );
                                                const hasShift =
                                                    !item.is_off &&
                                                    (Boolean(item.shift_time) ||
                                                        (item.shift_name &&
                                                            item.shift_name !==
                                                                'Belum ada jadwal'));
                                                const shortLabel = item.is_off
                                                    ? 'OFF'
                                                    : hasShift
                                                      ? (
                                                            item.shift_code ||
                                                            item.shift_name
                                                        ).slice(0, 5)
                                                      : '-';

                                                const cellBg = item.is_off
                                                    ? 'border-stone-200 bg-stone-50 text-stone-500'
                                                    : hasShift
                                                      ? 'border-emerald-200/80 bg-emerald-50/70 text-emerald-800'
                                                      : 'border-[var(--portal-color-rule)] bg-white text-[var(--portal-color-muted)]';

                                                return (
                                                    <button
                                                        key={item.date}
                                                        type="button"
                                                        onClick={() =>
                                                            setSelectedSchedule(
                                                                item,
                                                            )
                                                        }
                                                        className={`relative flex min-h-[54px] flex-col items-center justify-between rounded-none border p-1.5 text-center transition-transform active:scale-95 ${cellBg} ${
                                                            isToday
                                                                ? 'ring-2 ring-[var(--portal-color-accent-strong)] ring-offset-1'
                                                                : ''
                                                        }`}
                                                    >
                                                        {hasIssue && (
                                                            <span
                                                                className="absolute top-1 right-1 size-2 rounded-full bg-rose-500"
                                                                aria-label="Ada catatan keterlambatan atau denda"
                                                            />
                                                        )}
                                                        <span
                                                            className={`text-xs leading-none ${
                                                                isToday
                                                                    ? 'font-black text-[var(--portal-color-accent-strong)]'
                                                                    : 'font-bold text-[var(--portal-color-ink)]'
                                                            }`}
                                                        >
                                                            {dayNum}
                                                        </span>
                                                        <span className="mt-1 max-w-full truncate text-[9px] font-bold tracking-tight">
                                                            {shortLabel}
                                                        </span>
                                                    </button>
                                                );
                                            })}
                                        </div>

                                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-[var(--portal-color-rule)] pt-3 text-[11px] text-[var(--portal-color-muted)]">
                                            <div className="flex flex-wrap items-center gap-3">
                                                <span className="inline-flex items-center gap-1.5">
                                                    <span className="size-2.5 rounded-sm border border-emerald-200 bg-emerald-100" />
                                                    Kerja ({workCount})
                                                </span>
                                                <span className="inline-flex items-center gap-1.5">
                                                    <span className="size-2.5 rounded-sm border border-stone-200 bg-stone-100" />
                                                    Libur ({offCount})
                                                </span>
                                                <span className="inline-flex items-center gap-1.5">
                                                    <span className="size-2 rounded-full bg-rose-500" />
                                                    Catatan ({issueCount})
                                                </span>
                                            </div>
                                        </div>
                                    </>
                                );
                            })()}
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

            {selectedSchedule && typeof document !== 'undefined'
                ? createPortal(
                      <div
                          className="portal-sheet-backdrop fixed inset-0 z-[1000] flex items-center justify-center bg-slate-950/45 p-4 backdrop-blur-sm"
                          onClick={(event) => {
                              if (event.target === event.currentTarget) {
                                  setSelectedSchedule(null);
                              }
                          }}
                      >
                          <div
                              role="dialog"
                              aria-modal="true"
                              aria-labelledby="schedule-detail-title"
                              className="w-full max-w-sm rounded-2xl bg-white p-5 text-slate-900 shadow-2xl"
                          >
                              <div className="flex items-start justify-between gap-3">
                                  <div>
                                      <p
                                          className={`text-[11px] font-semibold tracking-wider uppercase ${
                                              selectedSchedule.attendance
                                                  ? 'text-rose-600'
                                                  : 'text-emerald-700'
                                          }`}
                                      >
                                          {selectedSchedule.attendance
                                              ? 'Detail Jadwal & Absensi'
                                              : 'Detail Jadwal'}
                                      </p>
                                      <h3
                                          id="schedule-detail-title"
                                          className="mt-0.5 text-base font-bold text-slate-900"
                                      >
                                          {selectedSchedule.day_label}
                                      </h3>
                                      <p className="mt-0.5 text-xs text-slate-500">
                                          {selectedSchedule.shift_name}
                                          {selectedSchedule.shift_time
                                              ? ` (${selectedSchedule.shift_time})`
                                              : ''}
                                      </p>
                                  </div>
                                  <button
                                      type="button"
                                      onClick={() => setSelectedSchedule(null)}
                                      className="inline-flex size-8 shrink-0 items-center justify-center rounded-full border border-slate-200 text-slate-600 hover:bg-slate-50"
                                      aria-label="Tutup"
                                  >
                                      <X className="size-4" />
                                  </button>
                              </div>

                              {selectedSchedule.attendance ? (
                                  <div className="mt-4 space-y-2.5 text-xs">
                                      <div className="flex flex-wrap items-center gap-1.5">
                                          {selectedSchedule.attendance
                                              .late_minutes > 0 && (
                                              <span className="inline-flex items-center rounded-md border border-amber-200 bg-amber-50 px-2 py-1 font-semibold text-amber-900">
                                                  Terlambat{' '}
                                                  {formatHoursMinutes(
                                                      selectedSchedule
                                                          .attendance
                                                          .late_minutes,
                                                  )}
                                              </span>
                                          )}
                                          {selectedSchedule.attendance
                                              .early_leave_minutes > 0 && (
                                              <span className="inline-flex items-center rounded-md border border-rose-200 bg-rose-50 px-2 py-1 font-semibold text-rose-900">
                                                  Pulang Awal{' '}
                                                  {formatHoursMinutes(
                                                      selectedSchedule
                                                          .attendance
                                                          .early_leave_minutes,
                                                  )}
                                              </span>
                                          )}
                                          {selectedSchedule.attendance
                                              .is_half_day && (
                                              <span className="inline-flex items-center rounded-md border border-blue-200 bg-blue-50 px-2 py-1 font-semibold text-blue-800">
                                                  Setengah Hari
                                              </span>
                                          )}
                                      </div>

                                      {(selectedSchedule.attendance
                                          .total_penalty ?? 0) > 0 && (
                                          <div className="rounded-xl border border-rose-200 bg-rose-50/70 p-3">
                                              <div className="flex items-center justify-between gap-2 text-sm font-bold text-rose-700">
                                                  <span>Total Denda</span>
                                                  <span>
                                                      Rp{' '}
                                                      {formatNominal(
                                                          selectedSchedule
                                                              .attendance
                                                              .total_penalty ??
                                                              0,
                                                      )}
                                                  </span>
                                              </div>
                                              {selectedSchedule.attendance
                                                  .penalty_breakdown &&
                                                  selectedSchedule.attendance
                                                      .penalty_breakdown
                                                      .length > 0 && (
                                                      <ul className="mt-2 space-y-1.5 border-t border-rose-200/70 pt-2 text-xs text-slate-700">
                                                          {selectedSchedule.attendance.penalty_breakdown.map(
                                                              (detail, idx) => (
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
                                                                      <span className="font-semibold text-slate-900">
                                                                          Rp{' '}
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
                              ) : (
                                  <div className="mt-4 rounded-xl border border-slate-200 bg-slate-50 px-3 py-3 text-xs text-slate-600">
                                      Tidak ada catatan keterlambatan, pulang
                                      awal, atau denda pada tanggal ini.
                                  </div>
                              )}

                              <button
                                  type="button"
                                  onClick={() => setSelectedSchedule(null)}
                                  className="portal-primary-bg mt-4 inline-flex h-10 w-full items-center justify-center rounded-xl text-xs font-bold text-white"
                              >
                                  Tutup
                              </button>
                          </div>
                      </div>,
                      document.body,
                  )
                : null}
        </PortalShell>
    );
}
