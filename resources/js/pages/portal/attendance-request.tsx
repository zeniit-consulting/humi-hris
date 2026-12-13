import * as Dialog from '@radix-ui/react-dialog';
import { Clock3, History, Plus, RefreshCw, X } from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import {
    chips,
    formatDate,
    formatTime,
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

type PortalSummary = {
    employee: { id: number } | null;
    shift_options: ShiftPayload[];
    links: PortalLinkMap;
};

type AttendanceRequestPayload = {
    items: Array<{
        id: number;
        attendance_date: string;
        shift: ShiftPayload | null;
        check_in_at: string | null;
        check_out_at: string | null;
        reason: string | null;
        request_type: 'manual_attendance' | 'missing_clock_out';
        status: string;
        rejection_reason: string | null;
    }>;
    eligible_missing_clock_out_dates: Array<{
        attendance_date: string;
        shift: ShiftPayload | null;
    }>;
};

type RequestType = 'manual_attendance' | 'missing_clock_out';

const requestTypeLabels: Record<RequestType, string> = {
    manual_attendance: 'Lupa Absen',
    missing_clock_out: 'Lupa Absen Pulang',
};

const formatShift = (shift: ShiftPayload | null): string => {
    if (!shift) return 'Tanpa shift';
    if (shift.is_day_off) return `${shift.name} (Libur)`;
    if (!shift.start_time || !shift.end_time) return shift.name;
    return `${shift.name} • ${shift.start_time.slice(0, 5)}-${shift.end_time.slice(0, 5)}`;
};

export default function PortalAttendanceRequestPage({ pageTitle }: Props) {
    const requestButtonRef = useRef<HTMLButtonElement>(null);
    const [portal, setPortal] = useState<PortalSummary | null>(null);
    const [items, setItems] = useState<AttendanceRequestPayload['items']>([]);
    const [isLoading, setIsLoading] = useState(true);
    const [loadError, setLoadError] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [isSheetOpen, setIsSheetOpen] = useState(false);
    const [form, setForm] = useState({
        attendance_date: '',
        shift_id: '',
        check_in_time: '',
        check_out_time: '',
        reason: '',
    });

    const loadData = useCallback(async () => {
        setIsLoading(true);
        setLoadError(false);
        try {
            const [portalResponse, requestsResponse] = await Promise.all([
                requestApi<PortalSummary>('/portal/api/summary?view=context'),
                requestApi<AttendanceRequestPayload>(
                    '/portal/api/attendance-requests?include_eligible_dates=0',
                ),
            ]);

            setPortal(portalResponse.data);
            setItems(requestsResponse.data.items);

            setForm((current) =>
                current.shift_id
                    ? current
                    : {
                          ...current,
                          shift_id: String(
                              portalResponse.data.shift_options.find(
                                  (shift) => !shift.is_day_off,
                              )?.id ??
                                  portalResponse.data.shift_options[0]?.id ??
                                  '',
                          ),
                      },
            );
        } catch (loadError) {
            setLoadError(true);
            notifyPortal(
                'error',
                loadError instanceof Error
                    ? translatePortalError(
                          loadError.message,
                          'Data request absensi tidak bisa dimuat.',
                      )
                    : 'Data request absensi tidak bisa dimuat.',
            );
        } finally {
            setIsLoading(false);
        }
    }, []);

    useEffect(() => {
        const timeoutId = window.setTimeout(() => {
            void loadData();
        }, 0);

        return () => window.clearTimeout(timeoutId);
    }, [loadData]);

    const [sheetViewport, setSheetViewport] = useState<{
        top: number;
        height: number;
    } | null>(null);
    const isCheckoutOnly = !form.check_in_time && Boolean(form.check_out_time);
    const inputClass =
        'portal-attendance-input portal-focus-ring h-12 min-w-0 w-full max-w-full rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 text-base text-[var(--portal-color-ink)]';

    useEffect(() => {
        if (!isSheetOpen) return;
        const viewport = window.visualViewport;
        const updateViewport = () =>
            setSheetViewport({
                top: viewport?.offsetTop ?? 0,
                height: viewport?.height ?? window.innerHeight,
            });
        updateViewport();
        viewport?.addEventListener('resize', updateViewport);
        viewport?.addEventListener('scroll', updateViewport);
        window.addEventListener('resize', updateViewport);
        return () => {
            viewport?.removeEventListener('resize', updateViewport);
            viewport?.removeEventListener('scroll', updateViewport);
            window.removeEventListener('resize', updateViewport);
        };
    }, [isSheetOpen]);

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!portal?.employee || isSubmitting) return;

        if (!form.check_in_time && !form.check_out_time) {
            notifyPortal(
                'error',
                'Isi jam masuk atau jam pulang yang terlupa.',
            );
            return;
        }
        const checkInAt =
            form.attendance_date && form.check_in_time
                ? `${form.attendance_date}T${form.check_in_time}:00`
                : null;
        const checkOutAt =
            form.attendance_date && form.check_out_time
                ? `${form.attendance_date}T${form.check_out_time}:00`
                : null;

        try {
            setIsSubmitting(true);
            await requestApi('/portal/api/attendance-requests', 'POST', {
                request_type: isCheckoutOnly
                    ? 'missing_clock_out'
                    : 'manual_attendance',
                attendance_date: form.attendance_date,
                shift_id:
                    !isCheckoutOnly && form.shift_id
                        ? Number(form.shift_id)
                        : null,
                check_in_at: checkInAt,
                check_out_at: checkOutAt,
                reason: form.reason,
            });

            setForm((current) => ({
                ...current,
                attendance_date: '',
                check_in_time: '',
                check_out_time: '',
                reason: '',
            }));
            setIsSheetOpen(false);
            notifyPortal('success', 'Request absensi berhasil dikirim.');
            await loadData();
        } catch (submitError) {
            notifyPortal(
                'error',
                submitError instanceof Error
                    ? translatePortalError(
                          submitError.message,
                          'Request absensi gagal.',
                      )
                    : 'Request absensi gagal.',
            );
        } finally {
            setIsSubmitting(false);
        }
    };

    return (
        <PortalShell
            homeStyle
            title={pageTitle}
            eyebrow="Request absensi"
            description="Ajukan jam masuk atau pulang yang lupa dicatat."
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
            <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-5">
                <div className="flex items-center gap-3">
                    <span className="portal-primary-soft inline-flex size-11 items-center justify-center rounded-xl">
                        <Clock3 className="portal-primary-text size-5" />
                    </span>
                    <div>
                        <p className="text-xs font-medium text-[var(--portal-color-muted)]">
                            Koreksi kehadiran
                        </p>
                        <h2 className="portal-display mt-1 text-xl font-extrabold tracking-[-0.04em] text-[var(--portal-color-ink)]">
                            Lupa Absen
                        </h2>
                    </div>
                </div>

                <p className="mt-3 text-sm text-[var(--portal-color-muted)]">
                    Isi jam masuk atau jam pulang yang terlupa. Pengajuan akan
                    diperiksa oleh atasan.
                </p>
                <button
                    type="button"
                    ref={requestButtonRef}
                    onClick={() => setIsSheetOpen(true)}
                    className="portal-primary-bg portal-pressable portal-focus-ring mt-4 inline-flex h-12 w-full items-center justify-center gap-2 rounded-[var(--portal-radius-control)] text-sm font-bold"
                >
                    <Plus className="size-4" />
                    Ajukan Lupa Absen
                </button>
            </section>

            <Dialog.Root open={isSheetOpen} onOpenChange={setIsSheetOpen}>
                <Dialog.Portal>
                    <Dialog.Overlay
                        className="fixed inset-x-0 top-0 z-[var(--portal-z-modal)] flex h-dvh items-end justify-center overflow-hidden bg-[var(--portal-color-scrim)] pt-4 sm:items-center sm:p-4"
                        style={
                            sheetViewport
                                ? {
                                      top: sheetViewport.top,
                                      height: sheetViewport.height,
                                  }
                                : undefined
                        }
                    >
                        <Dialog.Content
                            className="portal-workflow flex max-h-full min-h-0 w-full max-w-lg min-w-0 flex-col overflow-hidden rounded-t-[var(--portal-radius-surface)] bg-[var(--portal-color-surface)] text-[var(--portal-color-ink)] shadow-2xl outline-none sm:rounded-[var(--portal-radius-surface)]"
                            onCloseAutoFocus={(event) => {
                                event.preventDefault();
                                requestButtonRef.current?.focus();
                            }}
                            onOpenAutoFocus={(event) => {
                                event.preventDefault();
                                document
                                    .getElementById('attendance-request-title')
                                    ?.focus();
                            }}
                        >
                            <div className="flex shrink-0 items-start justify-between gap-3 border-b border-[var(--portal-color-rule)] px-5 py-4">
                                <div className="min-w-0">
                                    <Dialog.Title
                                        id="attendance-request-title"
                                        tabIndex={-1}
                                        className="portal-display text-xl font-extrabold tracking-[-0.04em] outline-none"
                                    >
                                        Lupa Absen
                                    </Dialog.Title>
                                    <Dialog.Description className="mt-1 text-sm leading-6 text-[var(--portal-color-ink-soft)]">
                                        Isi jam yang terlupa. Kosongkan jam yang
                                        sudah tercatat.
                                    </Dialog.Description>
                                </div>
                                <Dialog.Close
                                    className="portal-pressable portal-focus-ring inline-flex size-11 shrink-0 items-center justify-center rounded-full bg-slate-100 text-slate-700"
                                    aria-label="Tutup form lupa absen"
                                >
                                    <X className="size-5" />
                                </Dialog.Close>
                            </div>
                            <form
                                onSubmit={handleSubmit}
                                className="min-h-0 space-y-4 overflow-y-auto overscroll-contain px-5 pt-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] [-webkit-overflow-scrolling:touch]"
                            >
                                <div className="min-w-0 space-y-1.5">
                                    <label
                                        htmlFor="forgot-attendance-date"
                                        className="text-sm font-semibold"
                                    >
                                        Tanggal absensi
                                    </label>
                                    <input
                                        id="forgot-attendance-date"
                                        type="date"
                                        value={form.attendance_date}
                                        onChange={(event) =>
                                            setForm((current) => ({
                                                ...current,
                                                attendance_date:
                                                    event.target.value,
                                            }))
                                        }
                                        className={inputClass}
                                        required
                                    />
                                </div>
                                <div className="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                                    <div className="min-w-0 space-y-1.5">
                                        <label
                                            htmlFor="forgot-check-in"
                                            className="text-sm font-semibold"
                                        >
                                            Jam masuk
                                        </label>
                                        <input
                                            id="forgot-check-in"
                                            type="time"
                                            value={form.check_in_time}
                                            onChange={(event) =>
                                                setForm((current) => ({
                                                    ...current,
                                                    check_in_time:
                                                        event.target.value,
                                                }))
                                            }
                                            className={inputClass}
                                            aria-describedby="forgot-attendance-help"
                                        />
                                    </div>
                                    <div className="min-w-0 space-y-1.5">
                                        <label
                                            htmlFor="forgot-check-out"
                                            className="text-sm font-semibold"
                                        >
                                            Jam pulang
                                        </label>
                                        <input
                                            id="forgot-check-out"
                                            type="time"
                                            value={form.check_out_time}
                                            onChange={(event) =>
                                                setForm((current) => ({
                                                    ...current,
                                                    check_out_time:
                                                        event.target.value,
                                                }))
                                            }
                                            className={inputClass}
                                            aria-describedby="forgot-attendance-help"
                                        />
                                    </div>
                                </div>
                                <p
                                    id="forgot-attendance-help"
                                    className="text-sm leading-6 text-[var(--portal-color-ink-soft)]"
                                    aria-live="polite"
                                >
                                    {isCheckoutOnly
                                        ? 'Pengajuan lupa absen pulang. Jam masuk dan shift yang sudah tercatat tetap digunakan.'
                                        : 'Isi minimal satu jam. Jika hanya jam pulang yang diisi, pengajuan otomatis menjadi lupa absen pulang.'}
                                </p>
                                {!isCheckoutOnly ? (
                                    <div className="min-w-0 space-y-1.5">
                                        <label
                                            htmlFor="forgot-attendance-shift"
                                            className="text-sm font-semibold"
                                        >
                                            Shift
                                        </label>
                                        <select
                                            id="forgot-attendance-shift"
                                            value={form.shift_id}
                                            onChange={(event) =>
                                                setForm((current) => ({
                                                    ...current,
                                                    shift_id:
                                                        event.target.value,
                                                }))
                                            }
                                            className={`${inputClass} pr-10`}
                                        >
                                            <option value="">
                                                Tanpa shift
                                            </option>
                                            {portal?.shift_options.map(
                                                (shift) => (
                                                    <option
                                                        key={shift.id}
                                                        value={shift.id}
                                                    >
                                                        {formatShift(shift)}
                                                    </option>
                                                ),
                                            )}
                                        </select>
                                    </div>
                                ) : null}
                                <div className="min-w-0 space-y-1.5">
                                    <label
                                        htmlFor="forgot-attendance-reason"
                                        className="text-sm font-semibold"
                                    >
                                        Alasan pengajuan
                                    </label>
                                    <textarea
                                        id="forgot-attendance-reason"
                                        value={form.reason}
                                        onChange={(event) =>
                                            setForm((current) => ({
                                                ...current,
                                                reason: event.target.value,
                                            }))
                                        }
                                        placeholder="Jelaskan alasan lupa absen."
                                        className={`${inputClass} min-h-24 resize-y py-3`}
                                        maxLength={1000}
                                        required
                                    />
                                </div>
                                <button
                                    type="submit"
                                    disabled={isSubmitting || !portal?.employee}
                                    className="portal-primary-bg portal-pressable portal-focus-ring inline-flex h-12 w-full items-center justify-center rounded-[var(--portal-radius-control)] text-base font-bold disabled:cursor-not-allowed disabled:opacity-60"
                                >
                                    {isSubmitting
                                        ? 'Mengirim...'
                                        : 'Kirim Pengajuan'}
                                </button>
                            </form>
                        </Dialog.Content>
                    </Dialog.Overlay>
                </Dialog.Portal>
            </Dialog.Root>

            <section className="portal-workflow-surface mt-5 rounded-[var(--portal-radius-surface)] border p-5">
                <div className="flex items-center justify-between gap-3">
                    <h2 className="portal-display inline-flex items-center gap-2 text-lg font-extrabold tracking-[-0.04em]">
                        <History
                            className="size-5 text-[var(--portal-color-muted)]"
                            aria-hidden="true"
                        />
                        Riwayat pengajuan
                    </h2>
                    <button
                        type="button"
                        disabled={isLoading}
                        onClick={() => void loadData()}
                        aria-label="Muat ulang pengajuan absensi"
                        className="portal-pressable portal-focus-ring inline-flex size-11 shrink-0 items-center justify-center rounded-full border border-[var(--portal-color-rule)] disabled:opacity-60"
                    >
                        <RefreshCw
                            className={`size-4 ${isLoading ? 'animate-spin motion-reduce:animate-none' : ''}`}
                        />
                    </button>
                </div>
                <div className="mt-4 space-y-3">
                    {isLoading ? (
                        <p
                            role="status"
                            className="py-6 text-sm text-[var(--portal-color-muted)]"
                        >
                            Memuat riwayat pengajuan...
                        </p>
                    ) : loadError ? (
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
                                        <p className="text-sm font-semibold">
                                            {formatDate(item.attendance_date)}
                                        </p>
                                        <p className="mt-1 text-xs font-semibold text-[var(--portal-color-primary)]">
                                            {
                                                requestTypeLabels[
                                                    item.request_type
                                                ]
                                            }
                                        </p>
                                        <p className="mt-1 text-sm text-[var(--portal-color-muted)]">
                                            {formatShift(item.shift)}
                                        </p>
                                        <p className="mt-1 text-sm text-[var(--portal-color-muted)]">
                                            Masuk {formatTime(item.check_in_at)}{' '}
                                            · Pulang{' '}
                                            {formatTime(item.check_out_at)}
                                        </p>
                                        {item.rejection_reason ? (
                                            <p className="mt-2 text-xs text-red-600">
                                                {item.rejection_reason}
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
                        <div className="rounded-[var(--portal-radius-control)] bg-[var(--portal-color-surface-raised)] px-4 py-6 text-sm leading-6 text-[var(--portal-color-ink-soft)]">
                            Belum ada pengajuan. Jam yang Anda ajukan melalui
                            form Lupa Absen akan tercatat di sini.
                        </div>
                    )}
                </div>
            </section>
        </PortalShell>
    );
}
