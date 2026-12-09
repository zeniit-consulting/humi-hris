import { TimerReset } from 'lucide-react';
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

export default function PortalOvertimesPage({ pageTitle }: Props) {
    const [attendanceContext] = useState(() => {
        const query = new URLSearchParams(typeof window === 'undefined' ? '' : window.location.search);
        const validDate = (value: string | null) => value && /^\d{4}-\d{2}-\d{2}$/.test(value) ? value : '';
        const validTime = (value: string | null) => value && /^(?:[01]\d|2[0-3]):[0-5]\d$/.test(value) ? value : '';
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
    const [isLoading, setIsLoading] = useState(true);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [form, setForm] = useState({
        work_date: attendanceContext.linked ? attendanceContext.work_date : '',
        is_event: false,
        event_name: '',
        start_time: attendanceContext.linked ? attendanceContext.start_time : '',
        end_time: attendanceContext.linked ? attendanceContext.end_time : '',
        break_minutes: '0',
        reason: '',
    });

    const loadData = useCallback(async () => {
        setIsLoading(true);
        try {
            const [portalResponse, overtimeResponse] = await Promise.all([
                requestApi<PortalSummary>('/portal/api/summary'),
                requestApi<OvertimePayload>(
                    attendanceContext.work_date
                        ? `/portal/api/overtimes?scope=day&date=${attendanceContext.work_date}&per_page=100`
                        : '/portal/api/overtimes?scope=all&per_page=20',
                ),
            ]);

            setPortal(portalResponse.data);
            setItems(overtimeResponse.data.items);
        } catch (loadError) {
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
    const existingAttendanceOvertime = attendanceContext.linked && !form.is_event
        ? items.find((item) => item.work_date === form.work_date && !item.is_event && ['pending', 'approved'].includes(item.status))
        : null;

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!portal?.employee || isSubmitting || isLoading) {
            return;
        }
        if (existingAttendanceOvertime) {
            notifyPortal('info', 'Pengajuan lembur untuk tanggal ini sudah tersedia. Silakan lihat riwayat lembur.');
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
            {!attendanceContext.history && <section className="rounded-[16px] bg-white px-5 py-5 shadow-[0_16px_42px_rgba(15,23,42,0.07)]">
                <div className="flex items-center gap-3">
                    <span className="portal-primary-soft inline-flex size-11 items-center justify-center rounded-lg">
                        <TimerReset className="size-5" />
                    </span>
                    <div>
                        <p className="text-xs tracking-[0.22em] text-slate-500 uppercase">
                            Pengajuan baru
                        </p>
                        <h2 className="mt-1 text-xl font-bold tracking-[-0.04em]">
                            Ajukan lembur
                        </h2>
                    </div>
                </div>

                {attendanceContext.linked && <p className="mt-4 rounded-lg border border-stone-200 bg-stone-50 p-3 text-sm text-slate-700">
                    {existingAttendanceOvertime
                        ? 'Pengajuan lembur untuk tanggal ini sudah tersedia. Lihat statusnya pada riwayat di bawah.'
                        : 'Tanggal dan jam diisi dari absensi pulang. Periksa durasi, isi waktu istirahat bila ada, dan lengkapi alasan lembur sebelum mengirim.'}
                </p>}
                <form onSubmit={handleSubmit} className="mt-5 space-y-3">
                    {/* Event Overtime Toggle */}
                    <div className="rounded-[10px] border border-stone-200 bg-stone-50 p-3 space-y-2">
                        <label className="flex items-center gap-2 cursor-pointer text-sm font-medium text-slate-800">
                            <input
                                type="checkbox"
                                checked={form.is_event}
                                onChange={(e) => {
                                    const checked = e.target.checked;
                                    setForm((current) => ({
                                        ...current,
                                        is_event: checked,
                                        event_name: checked ? current.event_name : '',
                                    }));
                                }}
                                className="size-4 rounded border-stone-300"
                            />
                            <span>Lembur Event / Kegiatan Khusus (Sesuai Jabatan)</span>
                        </label>

                        {form.is_event && (
                            <div className="pt-2 border-t border-stone-200 space-y-2">
                                <select
                                    value={form.event_name}
                                    onChange={(e) =>
                                        setForm((current) => ({
                                            ...current,
                                            event_name: e.target.value,
                                        }))
                                    }
                                    className="h-11 w-full rounded-[8px] border border-stone-200 bg-white px-3 text-sm outline-none"
                                    required={form.is_event}
                                >
                                    <option value="">-- Pilih Event Lembur --</option>
                                    {overtimeEvents.map((ev, idx) => (
                                        <option key={idx} value={ev.name}>
                                            {ev.code ? `[${ev.code}] ` : ''}{ev.name}
                                        </option>
                                    ))}
                                </select>
                            </div>
                        )}
                    </div>

                    <input
                        type="date"
                        value={form.work_date}
                        onChange={(event) =>
                            setForm((current) => ({
                                ...current,
                                work_date: event.target.value,
                            }))
                        }
                        className="h-12 w-full rounded-[9px] border border-stone-200 bg-stone-50 px-4 text-sm outline-none"
                        required
                    />
                    <div className="grid grid-cols-2 gap-3">
                        <input
                            type="time"
                            value={form.start_time}
                            onChange={(event) =>
                                setForm((current) => ({
                                    ...current,
                                    start_time: event.target.value,
                                }))
                            }
                            className="h-12 rounded-[9px] border border-stone-200 bg-stone-50 px-4 text-sm outline-none"
                            required
                        />
                        <input
                            type="time"
                            value={form.end_time}
                            onChange={(event) =>
                                setForm((current) => ({
                                    ...current,
                                    end_time: event.target.value,
                                }))
                            }
                            className="h-12 rounded-[9px] border border-stone-200 bg-stone-50 px-4 text-sm outline-none"
                            required
                        />
                    </div>
                    {form.start_time && form.end_time && form.end_time < form.start_time && (
                        <p className="text-xs text-slate-600">Jam selesai dihitung pada hari berikutnya.</p>
                    )}
                    <input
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
                        className="h-12 w-full rounded-[9px] border border-stone-200 bg-stone-50 px-4 text-sm outline-none"
                        placeholder="Durasi istirahat (menit)"
                    />
                    <textarea
                        value={form.reason}
                        onChange={(event) =>
                            setForm((current) => ({
                                ...current,
                                reason: event.target.value,
                            }))
                        }
                        className="min-h-28 w-full rounded-[9px] border border-stone-200 bg-stone-50 px-4 py-3 text-sm outline-none"
                        placeholder="Alasan lembur"
                    />
                    <button
                        type="submit"
                        disabled={isSubmitting || isLoading || !!existingAttendanceOvertime}
                        className="portal-primary-bg inline-flex h-12 w-full items-center justify-center rounded-[9px] text-sm font-semibold disabled:opacity-50"
                    >
                        {isSubmitting ? 'Mengirim pengajuan...' : 'Kirim pengajuan lembur'}
                    </button>
                </form>
            </section>}

            <section className="mt-5 rounded-[16px] bg-white px-5 py-5 shadow-[0_16px_42px_rgba(15,23,42,0.07)]">
                <p className="text-xs tracking-[0.22em] text-slate-500 uppercase">
                    Daftar pengajuan
                </p>
                <h2 className="mt-2 text-xl font-bold tracking-[-0.04em]">
                    Riwayat lembur
                </h2>

                <div className="mt-5 space-y-3">
                    {items.length ? (
                        items.map((item) => (
                            <article
                                key={item.id}
                                className="rounded-[12px] border border-stone-200/80 bg-stone-50 px-4 py-4"
                            >
                                <div className="flex items-start justify-between gap-3">
                                    <div>
                                        <div className="flex items-center gap-2">
                                            <p className="text-sm font-semibold text-slate-900">
                                                {formatDate(item.work_date)}
                                            </p>
                                            {item.is_event && (
                                                <span className="rounded bg-purple-100 px-1.5 py-0.5 text-[11px] font-medium text-purple-700">
                                                    {item.event_name || 'Event'}
                                                </span>
                                            )}
                                        </div>
                                        <p className="mt-1 text-sm text-slate-500">
                                            {item.start_time} - {item.end_time}{' '}
                                            · {item.total_hours} jam
                                        </p>
                                        {item.reason ? (
                                            <p className="mt-2 text-sm text-slate-600">
                                                {item.reason}
                                            </p>
                                        ) : null}
                                    </div>
                                    <span
                                        className={`rounded-full px-3 py-1 text-[11px] font-semibold uppercase ${chips[item.status] ?? 'bg-stone-200 text-stone-800'}`}
                                    >
                                        {statusLabels[item.status] ??
                                            item.status}
                                    </span>
                                </div>
                            </article>
                        ))
                    ) : (
                        <div className="rounded-[12px] bg-stone-50 px-4 py-5 text-sm text-slate-500">
                            Belum ada pengajuan lembur.
                        </div>
                    )}
                </div>
            </section>
        </PortalShell>
    );
}
