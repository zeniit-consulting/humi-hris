import { RefreshCw, TimerReset } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import {
    chips,
    formatDate,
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

type OvertimeEventItem = {
    code?: string;
    name: string;
    nominal: number;
    unit?: 'kegiatan' | 'hari' | 'jam' | 'kehadiran';
    position_ids?: number[];
};

type PortalSummary = {
    employee: { id: number; position_id?: number | null } | null;
    links: PortalLinkMap;
    overtime_events?: OvertimeEventItem[];
};

type OvertimePayload = {
    items: Array<{
        id: number;
        work_date: string;
        is_event?: boolean;
        event_name?: string | null;
        event_nominal?: number | null;
        start_time: string | null;
        end_time: string | null;
        break_minutes: number;
        total_hours: number;
        reason: string | null;
        status: string;
    }>;
};

function formatDurationHours(totalHours: number): string {
    const totalMinutes = Math.round(Number(totalHours) * 60);
    if (!Number.isFinite(totalMinutes) || totalMinutes <= 0) {
        return '0 menit';
    }
    const hours = Math.floor(totalMinutes / 60);
    const minutes = totalMinutes % 60;
    if (hours > 0 && minutes > 0) {
        return `${hours} jam ${minutes} menit`;
    }
    if (hours > 0) {
        return `${hours} jam`;
    }

    return `${minutes} menit`;
}

export default function PortalOvertimesPage({ pageTitle }: Props) {
    const [attendanceContext] = useState(() => {
        const query = new URLSearchParams(
            typeof window === 'undefined' ? '' : window.location.search,
        );
        const validDate = (value: string | null) =>
            value && /^\d{4}-\d{2}-\d{2}$/.test(value) ? value : '';
        const validTime = (value: string | null) =>
            value && /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(value) ? value : '';
        return {
            linked: Number(query.get('from_attendance')) > 0,
            history: query.get('view') === 'history',
            work_date: validDate(query.get('work_date') ?? query.get('date')),
            start_time: validTime(query.get('start_time')),
            end_time: validTime(query.get('end_time')),
        };
    });
    const [portal, setPortal] = useState<PortalSummary | null>(null);
    const [items, setItems] = useState<OvertimePayload['items']>([]);
    const [hasLoadError, setHasLoadError] = useState(false);
    const [isLoading, setIsLoading] = useState(true);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [form, setForm] = useState({
        work_date: attendanceContext.linked ? attendanceContext.work_date : '',
        is_event: false,
        event_name: '',
        start_time: attendanceContext.linked
            ? attendanceContext.start_time
            : '',
        end_time: attendanceContext.linked ? attendanceContext.end_time : '',
        break_minutes: '0',
        reason: '',
    });

    const loadData = useCallback(async () => {
        setIsLoading(true);
        setHasLoadError(false);
        try {
            const [portalResponse, overtimeResponse] = await Promise.all([
                requestApi<PortalSummary>('/portal/api/summary?view=context'),
                requestApi<OvertimePayload>(
                    attendanceContext.work_date
                        ? `/portal/api/overtimes?scope=day&date=${attendanceContext.work_date}&per_page=100`
                        : '/portal/api/overtimes?scope=all&per_page=20',
                ),
            ]);

            setPortal(portalResponse.data);
            setItems(overtimeResponse.data.items);
        } catch (loadError) {
            setHasLoadError(true);
            notifyPortal(
                'error',
                loadError instanceof Error
                    ? translatePortalError(
                          loadError.message,
                          'Data lembur tidak bisa dimuat.',
                      )
                    : 'Data lembur tidak bisa dimuat.',
            );
        } finally {
            setIsLoading(false);
        }
    }, [attendanceContext.work_date]);

    useEffect(() => {
        loadData();
    }, [loadData]);

    const overtimeEvents = portal?.overtime_events ?? [];
    const existingAttendanceOvertime =
        attendanceContext.linked && !form.is_event
            ? items.find(
                  (item) =>
                      item.work_date === form.work_date &&
                      !item.is_event &&
                      ['pending', 'approved'].includes(item.status),
              )
            : null;

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!portal?.employee || isSubmitting || isLoading) {
            return;
        }
        if (existingAttendanceOvertime) {
            notifyPortal(
                'info',
                'Pengajuan lembur untuk tanggal ini sudah tersedia. Silakan lihat riwayat lembur.',
            );
            return;
        }

        setIsSubmitting(true);
        try {
            await requestApi('/portal/api/overtimes', 'POST', {
                employee_id: portal.employee.id,
                work_date: form.work_date,
                is_event: form.is_event,
                event_name: form.is_event ? form.event_name : null,
                start_time: form.start_time,
                end_time: form.end_time,
                break_minutes: Number(form.break_minutes || 0),
                reason: form.reason,
                status: 'pending',
            });

            setForm({
                work_date: '',
                is_event: false,
                event_name: '',
                start_time: '',
                end_time: '',
                break_minutes: '0',
                reason: '',
            });
            notifyPortal('success', 'Pengajuan lembur berhasil dikirim.');
            await loadData();
        } catch (submitError) {
            notifyPortal(
                'error',
                submitError instanceof Error
                    ? translatePortalError(
                          submitError.message,
                          'Pengajuan lembur gagal.',
                      )
                    : 'Pengajuan lembur gagal.',
            );
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <PortalShell
            homeStyle
            title={pageTitle}
            eyebrow="Pengajuan lembur"
            description="Ajukan lembur pribadi dan cek status persetujuannya."
            active="home"
            links={
                portal?.links ?? {
                    attendance: '/portal/attendance',
                    leaves: '/portal/leaves',
                    overtimes: '/portal/overtimes',
                    payroll: '/portal/payroll',
                }
            }
        >
            {!attendanceContext.history && (
                <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-5">
                    <div className="flex items-center gap-3">
                        <span className="portal-primary-soft inline-flex size-11 items-center justify-center rounded-[var(--portal-radius-control)]">
                            <TimerReset className="size-5" />
                        </span>
                        <div>
                            <p className="text-xs font-medium text-[var(--portal-color-muted)]">
                                Pengajuan baru
                            </p>
                            <h2 className="portal-display mt-1 text-xl font-extrabold tracking-[-0.04em]">
                                Ajukan lembur
                            </h2>
                        </div>
                    </div>

                    {attendanceContext.linked && (
                        <p className="mt-4 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] p-3 text-sm text-[var(--portal-color-ink-soft)]">
                            {existingAttendanceOvertime
                                ? 'Pengajuan lembur untuk tanggal ini sudah tersedia. Lihat statusnya pada riwayat di bawah.'
                                : 'Tanggal dan jam diisi dari absensi pulang. Periksa durasi, isi waktu istirahat bila ada, dan lengkapi alasan lembur sebelum mengirim.'}
                        </p>
                    )}
                    <form onSubmit={handleSubmit} className="mt-5 space-y-4">
                        {/* Event Overtime Toggle */}
                        <div className="space-y-2 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] p-3">
                            <label className="portal-focus-ring flex min-h-11 cursor-pointer items-center gap-3 text-sm font-medium text-[var(--portal-color-ink)]">
                                <input
                                    type="checkbox"
                                    checked={form.is_event}
                                    onChange={(e) => {
                                        const checked = e.target.checked;
                                        setForm((current) => ({
                                            ...current,
                                            is_event: checked,
                                            event_name: checked
                                                ? current.event_name
                                                : '',
                                        }));
                                    }}
                                    className="portal-focus-ring size-5 shrink-0 rounded border-stone-300 accent-[var(--portal-color-accent-strong)]"
                                />
                                <span>Lembur kegiatan khusus</span>
                            </label>

                            {form.is_event && (
                                <div className="space-y-2 border-t border-stone-200 pt-2">
                                    <label
                                        htmlFor="overtime-event"
                                        className="block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                                    >
                                        Kegiatan sesuai jabatan
                                    </label>
                                    <select
                                        id="overtime-event"
                                        value={form.event_name}
                                        onChange={(e) =>
                                            setForm((current) => ({
                                                ...current,
                                                event_name: e.target.value,
                                            }))
                                        }
                                        className="portal-attendance-input portal-focus-ring h-12 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 pr-10 text-base text-[var(--portal-color-ink)]"
                                        required={form.is_event}
                                    >
                                        <option value="">
                                            -- Pilih Event Lembur --
                                        </option>
                                        {overtimeEvents.map((ev, idx) => (
                                            <option key={idx} value={ev.name}>
                                                {ev.code ? `[${ev.code}] ` : ''}
                                                {ev.name}
                                            </option>
                                        ))}
                                    </select>
                                    {overtimeEvents.length === 0 && (
                                        <p className="text-sm text-[var(--portal-color-muted)]">
                                            Belum ada kegiatan untuk jabatan
                                            Anda. Hubungi admin untuk
                                            mengaturnya.
                                        </p>
                                    )}
                                </div>
                            )}
                        </div>

                        <div className="min-w-0 space-y-1.5">
                            <label
                                htmlFor="overtime-date"
                                className="block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                            >
                                Tanggal lembur
                            </label>
                            <input
                                id="overtime-date"
                                type="date"
                                value={form.work_date}
                                onChange={(event) =>
                                    setForm((current) => ({
                                        ...current,
                                        work_date: event.target.value,
                                    }))
                                }
                                className="portal-attendance-input portal-focus-ring h-12 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 text-base text-[var(--portal-color-ink)]"
                                required
                            />
                        </div>
                        <div className="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                            <div className="min-w-0 space-y-1.5">
                                <label
                                    htmlFor="overtime-start"
                                    className="block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                                >
                                    Jam mulai
                                </label>
                                <input
                                    id="overtime-start"
                                    type="time"
                                    value={form.start_time}
                                    onChange={(event) =>
                                        setForm((current) => ({
                                            ...current,
                                            start_time: event.target.value,
                                        }))
                                    }
                                    className="portal-attendance-input portal-focus-ring h-12 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 text-base text-[var(--portal-color-ink)]"
                                    required
                                />
                            </div>
                            <div className="min-w-0 space-y-1.5">
                                <label
                                    htmlFor="overtime-end"
                                    className="block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                                >
                                    Jam selesai
                                </label>
                                <input
                                    id="overtime-end"
                                    type="time"
                                    value={form.end_time}
                                    onChange={(event) =>
                                        setForm((current) => ({
                                            ...current,
                                            end_time: event.target.value,
                                        }))
                                    }
                                    className="portal-attendance-input portal-focus-ring h-12 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 text-base text-[var(--portal-color-ink)]"
                                    required
                                />
                            </div>
                        </div>
                        {form.start_time &&
                            form.end_time &&
                            form.end_time < form.start_time && (
                                <p className="text-xs text-[var(--portal-color-ink-soft)]">
                                    Jam selesai dihitung pada hari berikutnya.
                                </p>
                            )}
                        <div className="min-w-0 space-y-1.5">
                            <label
                                htmlFor="overtime-break"
                                className="block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                            >
                                Istirahat (menit)
                            </label>
                            <input
                                id="overtime-break"
                                type="number"
                                min="0"
                                max="480"
                                value={form.break_minutes}
                                onChange={(event) =>
                                    setForm((current) => ({
                                        ...current,
                                        break_minutes: event.target.value,
                                    }))
                                }
                                className="portal-attendance-input portal-focus-ring h-12 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 text-base text-[var(--portal-color-ink)]"
                                placeholder="Durasi istirahat (menit)"
                            />
                        </div>
                        <div className="min-w-0 space-y-1.5">
                            <label
                                htmlFor="overtime-reason"
                                className="block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                            >
                                Alasan lembur
                            </label>
                            <textarea
                                id="overtime-reason"
                                value={form.reason}
                                onChange={(event) =>
                                    setForm((current) => ({
                                        ...current,
                                        reason: event.target.value,
                                    }))
                                }
                                className="portal-attendance-input portal-focus-ring min-h-28 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 py-3 text-base text-[var(--portal-color-ink)]"
                                placeholder="Alasan lembur"
                            />
                        </div>
                        <button
                            type="submit"
                            disabled={
                                isSubmitting ||
                                isLoading ||
                                !portal?.employee ||
                                !!existingAttendanceOvertime
                            }
                            className="portal-primary-bg portal-pressable portal-focus-ring inline-flex h-12 w-full items-center justify-center rounded-[var(--portal-radius-control)] text-sm font-bold disabled:cursor-not-allowed disabled:opacity-60"
                        >
                            {isSubmitting
                                ? 'Mengirim pengajuan...'
                                : 'Kirim pengajuan lembur'}
                        </button>
                    </form>
                </section>
            )}

            <section className="portal-workflow-surface mt-5 rounded-[var(--portal-radius-surface)] border p-5">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-xs font-medium text-[var(--portal-color-muted)]">
                            Daftar pengajuan
                        </p>
                        <h2 className="portal-display mt-1 text-lg font-extrabold tracking-[-0.04em]">
                            Riwayat lembur
                        </h2>
                    </div>
                    <button
                        type="button"
                        disabled={isLoading}
                        onClick={() => void loadData()}
                        aria-label="Muat ulang riwayat lembur"
                        className="portal-pressable portal-focus-ring inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-[var(--portal-color-rule)] disabled:opacity-60"
                    >
                        <RefreshCw
                            className={`size-4 ${isLoading ? 'animate-spin motion-reduce:animate-none' : ''}`}
                        />
                    </button>
                </div>

                <div className="mt-5 space-y-4">
                    {isLoading ? (
                        <p
                            role="status"
                            className="py-6 text-sm text-[var(--portal-color-muted)]"
                        >
                            Memuat riwayat pengajuan...
                        </p>
                    ) : hasLoadError ? (
                        <p
                            role="alert"
                            className="py-4 text-sm text-[var(--portal-color-danger)]"
                        >
                            Riwayat belum termuat. Gunakan tombol muat ulang
                            untuk mencoba lagi.
                        </p>
                    ) : items.length ? (
                        items.map((item) => (
                            <article
                                key={item.id}
                                className="rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] p-4"
                            >
                                <div className="flex flex-wrap items-start justify-between gap-3">
                                    <div className="min-w-0 flex-1 basis-48">
                                        <div className="flex flex-wrap items-center gap-2">
                                            <p className="text-sm font-semibold text-[var(--portal-color-ink)]">
                                                {formatDate(item.work_date)}
                                            </p>
                                            {item.is_event && (
                                                <span className="rounded bg-[var(--portal-color-accent-soft)] px-1.5 py-0.5 text-xs font-medium text-[var(--portal-color-accent-strong)]">
                                                    {item.event_name || 'Event'}
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-1 text-sm text-[var(--portal-color-muted)]">
                                            {item.start_time} - {item.end_time}{' '}
                                            · {formatDurationHours(item.total_hours)}
                                        </p>
                                        {item.reason ? (
                                            <p className="mt-2 text-sm text-[var(--portal-color-ink-soft)]">
                                                {item.reason}
                                            </p>
                                        ) : null}
                                    </div>
                                    <span
                                        className={`rounded-full px-3 py-1 text-xs font-semibold uppercase ${chips[item.status] ?? 'bg-stone-200 text-stone-800'}`}
                                    >
                                        {statusLabels[item.status] ??
                                            item.status}
                                    </span>
                                </div>
                            </article>
                        ))
                    ) : (
                        <div className="rounded-[var(--portal-radius-control)] bg-[var(--portal-color-surface-raised)] px-4 py-6 text-sm leading-6 text-[var(--portal-color-muted)]">
                            Belum ada pengajuan lembur. Pengajuan yang Anda
                            kirim akan tercatat di sini.
                        </div>
                    )}
                </div>
            </section>
        </PortalShell>
    );
}
