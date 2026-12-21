import {
    Eye,
    FileText,
    Info,
    RefreshCw,
    PlaneTakeoff,
    UploadCloud,
    X,
} from 'lucide-react';
import { useCallback, useEffect, useRef, useState } from 'react';
import type { ChangeEvent, FormEvent } from 'react';
import { AttachmentPreviewDialog } from '@/components/attachment-preview-dialog';
import { formatWholeDays } from '@/lib/utils';
import {
    chips,
    formatDate,
    leaveTypeLabels,
    notifyPortal,
    requestApi,
    statusLabels,
    translatePortalError,
} from './lib';
import type { PortalLinkMap } from './lib';
import { PortalShell } from './shell';

type Props = {
    pageTitle: string;
    allowedLeaveTypes?: string[];
};

type PortalSummary = {
    employee: { id: number } | null;
    links: PortalLinkMap;
};

type LeavePolicyInfo = {
    min_notice_days: number;
    earliest_annual_leave_date: string;
    earliest_annual_leave_formatted: string;
    max_days_per_request: number | null;
};

type LeavePayload = {
    items: Array<{
        id: number;
        leave_type: string;
        start_date: string;
        end_date: string;
        total_days: number;
        reason: string | null;
        attachment: string | null;
        attachment_name: string | null;
        status: string;
        rejection_reason: string | null;
    }>;
    policy?: LeavePolicyInfo;
};

export default function PortalLeavesPage({
    pageTitle,
    allowedLeaveTypes = ['annual', 'sick', 'unpaid', 'other'],
}: Props) {
    const [portal, setPortal] = useState<PortalSummary | null>(null);
    const [policy, setPolicy] = useState<LeavePolicyInfo | null>(null);
    const [items, setItems] = useState<LeavePayload['items']>([]);
    const [isLoading, setIsLoading] = useState(true);
    const [hasLoadError, setHasLoadError] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [attachment, setAttachment] = useState<File | null>(null);
    const [previewAttachment, setPreviewAttachment] = useState<{
        url: string;
        name?: string | null;
        title?: string;
    } | null>(null);
    const fileInputRef = useRef<HTMLInputElement | null>(null);

    const [form, setForm] = useState(() => {
        const requestedType =
            typeof window !== 'undefined'
                ? new URLSearchParams(window.location.search).get('type')
                : null;
        const initialType =
            requestedType && allowedLeaveTypes.includes(requestedType)
                ? requestedType
                : allowedLeaveTypes.includes('annual')
                  ? 'annual'
                  : (allowedLeaveTypes[0] ?? 'annual');

        return {
            leave_type: initialType,
            start_date: '',
            end_date: '',
            reason: '',
        };
    });

    const loadData = useCallback(async () => {
        setIsLoading(true);
        setHasLoadError(false);
        try {
            const [portalResponse, leavesResponse] = await Promise.all([
                requestApi<PortalSummary>('/portal/api/summary?view=context'),
                requestApi<LeavePayload>(
                    '/portal/api/leaves?scope=all&per_page=20',
                ),
            ]);

            setPortal(portalResponse.data);
            setItems(leavesResponse.data.items);
            setPolicy(leavesResponse.data.policy ?? null);
        } catch (loadError) {
            setHasLoadError(true);
            notifyPortal(
                'error',
                loadError instanceof Error
                    ? translatePortalError(
                          loadError.message,
                          'Data cuti tidak bisa dimuat.',
                      )
                    : 'Data cuti tidak bisa dimuat.',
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

    const handleFileChange = (e: ChangeEvent<HTMLInputElement>) => {
        const selectedFile = e.target.files?.[0];
        if (!selectedFile) return;

        // Validasi ukuran file (maksimal 5MB)
        if (selectedFile.size > 5 * 1024 * 1024) {
            notifyPortal('error', 'Ukuran file maksimal adalah 5MB.');
            if (fileInputRef.current) fileInputRef.current.value = '';
            return;
        }

        setAttachment(selectedFile);
    };

    const handleRemoveFile = () => {
        setAttachment(null);
        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    };

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!portal?.employee || isSubmitting || isLoading) {
            return;
        }

        setIsSubmitting(true);
        try {
            const formData = new FormData();
            formData.append('employee_id', String(portal.employee.id));
            formData.append('leave_type', form.leave_type);
            formData.append('start_date', form.start_date);
            formData.append('end_date', form.end_date);
            if (form.reason) {
                formData.append('reason', form.reason);
            }
            formData.append('status', 'pending');

            if (attachment) {
                formData.append('attachment', attachment);
            }

            await requestApi('/portal/api/leaves', 'POST', formData);

            setForm({
                leave_type: 'annual',
                start_date: '',
                end_date: '',
                reason: '',
            });
            setAttachment(null);
            if (fileInputRef.current) {
                fileInputRef.current.value = '';
            }

            notifyPortal(
                'success',
                form.leave_type === 'sick'
                    ? 'Pengajuan sakit berhasil dikirim.'
                    : 'Pengajuan cuti berhasil dikirim.',
            );
            await loadData();
        } catch (submitError) {
            notifyPortal(
                'error',
                submitError instanceof Error
                    ? translatePortalError(
                          submitError.message,
                          'Pengajuan cuti gagal.',
                      )
                    : 'Pengajuan cuti gagal.',
            );
        } finally {
            setIsSubmitting(false);
        }
    };

    const formatFileSize = (bytes: number) => {
        if (bytes < 1024) return `${bytes} B`;
        if (bytes < 1024 * 1024) return `${(bytes / 1024).toFixed(1)} KB`;
        return `${(bytes / (1024 * 1024)).toFixed(2)} MB`;
    };

    const getAttachmentHelperText = () => {
        switch (form.leave_type) {
            case 'sick':
                return 'Disarankan melampirkan Surat Keterangan Dokter (SKD) atau surat rawat.';
            case 'other':
                return 'Lampirkan dokumen pendukung untuk cuti khusus (misal: surat nikah, duka cita, persalinan, dll).';
            default:
                return 'Lampirkan dokumen pendukung bila diperlukan (PDF, JPG, PNG, WebP maks. 5MB).';
        }
    };

    return (
        <PortalShell
            homeStyle
            title={pageTitle}
            eyebrow="Pengajuan cuti"
            description="Ajukan cuti atau izin dan pantau status persetujuannya."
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
            <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-5">
                <div className="flex items-center gap-3">
                    <span className="portal-primary-soft inline-flex size-11 items-center justify-center rounded-[var(--portal-radius-control)]">
                        <PlaneTakeoff className="size-5" />
                    </span>
                    <div>
                        <p className="text-xs font-medium text-[var(--portal-color-muted)]">
                            Pengajuan baru
                        </p>
                        <h2 className="portal-display mt-1 text-xl font-extrabold tracking-[-0.04em]">
                            Ajukan cuti & izin
                        </h2>
                    </div>
                </div>

                <form onSubmit={handleSubmit} className="mt-5 space-y-4">
                    <div>
                        <label
                            htmlFor="leave-type"
                            className="mb-1.5 block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                        >
                            Jenis Cuti / Izin
                        </label>
                        <select
                            id="leave-type"
                            value={form.leave_type}
                            onChange={(event) =>
                                setForm((current) => ({
                                    ...current,
                                    leave_type: event.target.value,
                                }))
                            }
                            className="portal-attendance-input portal-focus-ring h-12 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 pr-10 text-base text-[var(--portal-color-ink)]"
                        >
                            {[
                                {
                                    value: 'annual',
                                    label: 'Cuti Tahunan (Annual Leave)',
                                },
                                {
                                    value: 'sick',
                                    label: 'Izin Sakit (Sick Leave)',
                                },
                                {
                                    value: 'unpaid',
                                    label: 'Izin (Unpaid Leave)',
                                },
                                {
                                    value: 'other',
                                    label: 'Cuti Khusus (Special Leave)',
                                },
                            ]
                                .filter((opt) =>
                                    allowedLeaveTypes.includes(opt.value),
                                )
                                .map((opt) => (
                                    <option key={opt.value} value={opt.value}>
                                        {opt.label}
                                    </option>
                                ))}
                        </select>
                    </div>

                    <div className="grid min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                        <div className="min-w-0">
                            <label
                                htmlFor="leave-start-date"
                                className="mb-1.5 block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                            >
                                Tanggal Mulai
                            </label>
                            <input
                                type="date"
                                id="leave-start-date"
                                value={form.start_date}
                                min={
                                    form.leave_type === 'annual' &&
                                    policy &&
                                    policy.min_notice_days > 0
                                        ? policy.earliest_annual_leave_date
                                        : undefined
                                }
                                onChange={(event) =>
                                    setForm((current) => ({
                                        ...current,
                                        start_date: event.target.value,
                                    }))
                                }
                                className="portal-attendance-input portal-focus-ring h-12 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 text-base text-[var(--portal-color-ink)]"
                                required
                            />
                        </div>
                        <div className="min-w-0">
                            <label
                                htmlFor="leave-end-date"
                                className="mb-1.5 block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                            >
                                Tanggal Selesai
                            </label>
                            <input
                                type="date"
                                id="leave-end-date"
                                value={form.end_date}
                                min={
                                    form.start_date ||
                                    (form.leave_type === 'annual' &&
                                    policy &&
                                    policy.min_notice_days > 0
                                        ? policy.earliest_annual_leave_date
                                        : undefined)
                                }
                                onChange={(event) =>
                                    setForm((current) => ({
                                        ...current,
                                        end_date: event.target.value,
                                    }))
                                }
                                className="portal-attendance-input portal-focus-ring h-12 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 text-base text-[var(--portal-color-ink)]"
                                required
                            />
                        </div>
                    </div>

                    {form.leave_type === 'annual' &&
                    policy &&
                    policy.min_notice_days > 0 ? (
                        <div className="flex items-start gap-2 rounded-[var(--portal-radius-control)] border border-amber-200/60 bg-amber-50/80 p-3 text-xs text-amber-800">
                            <Info
                                className="mt-0.5 size-4 shrink-0"
                                aria-hidden="true"
                            />
                            <div>
                                <span className="font-semibold">
                                    Ketentuan Pengajuan:
                                </span>{' '}
                                Pengajuan cuti tahunan minimal diajukan{' '}
                                <span className="font-bold">
                                    {policy.min_notice_days} hari kerja
                                </span>{' '}
                                sebelumnya. Cuti paling cepat dapat dimulai pada
                                tanggal{' '}
                                <span className="font-bold">
                                    {policy.earliest_annual_leave_formatted}
                                </span>
                                .
                            </div>
                        </div>
                    ) : null}

                    <div>
                        <label
                            htmlFor="leave-reason"
                            className="mb-1.5 block text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                        >
                            Alasan / Keterangan
                        </label>
                        <textarea
                            id="leave-reason"
                            value={form.reason}
                            onChange={(event) =>
                                setForm((current) => ({
                                    ...current,
                                    reason: event.target.value,
                                }))
                            }
                            className="portal-attendance-input portal-focus-ring min-h-24 w-full max-w-full min-w-0 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] px-3 py-3 text-base text-[var(--portal-color-ink)]"
                            placeholder="Tuliskan keterangan permohonan cuti atau kondisi sakit..."
                        />
                    </div>

                    {/* File Pendukung Upload Field */}
                    <div>
                        <div className="mb-1.5 flex flex-wrap items-center justify-between gap-2">
                            <label
                                htmlFor="leave-attachment-input"
                                className="text-sm font-semibold text-[var(--portal-color-ink-soft)]"
                            >
                                File Pendukung (SKD / Dokumen Cuti)
                            </label>
                            {form.leave_type === 'sick' && (
                                <span className="text-xs font-medium text-amber-600">
                                    Disarankan SKD
                                </span>
                            )}
                        </div>

                        <input
                            ref={fileInputRef}
                            type="file"
                            id="leave-attachment-input"
                            accept=".jpg,.jpeg,.png,.pdf,.webp"
                            onChange={handleFileChange}
                            aria-describedby="leave-attachment-help"
                            tabIndex={attachment ? -1 : 0}
                            className="peer sr-only"
                        />

                        {!attachment ? (
                            <label
                                htmlFor="leave-attachment-input"
                                className="portal-focus-ring flex min-h-12 cursor-pointer items-center justify-center gap-2 rounded-[var(--portal-radius-control)] border border-dashed border-[var(--portal-color-rule)] bg-[var(--portal-color-surface-raised)] px-4 py-3.5 text-xs font-medium text-[var(--portal-color-ink-soft)] transition peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-[var(--portal-color-accent-strong)] hover:border-[var(--portal-color-accent-strong)]"
                            >
                                <UploadCloud className="size-4 text-[var(--portal-color-muted)]" />
                                <span>
                                    Pilih Dokumen Pendukung (PDF, JPG, PNG,
                                    WebP)
                                </span>
                            </label>
                        ) : (
                            <div className="flex items-center justify-between rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface-raised)] px-3.5 py-2.5 text-xs">
                                <div className="flex items-center gap-2 overflow-hidden">
                                    <FileText className="size-4 shrink-0 text-[var(--portal-color-accent-strong)]" />
                                    <div className="min-w-0">
                                        <p className="truncate font-medium text-[var(--portal-color-ink)]">
                                            {attachment.name}
                                        </p>
                                        <p className="text-xs text-[var(--portal-color-ink-soft)]">
                                            {formatFileSize(attachment.size)}
                                        </p>
                                    </div>
                                </div>
                                <button
                                    type="button"
                                    onClick={handleRemoveFile}
                                    className="portal-pressable portal-focus-ring ml-2 flex size-11 shrink-0 items-center justify-center rounded-full text-[var(--portal-color-ink-soft)] hover:bg-[var(--portal-color-accent-soft)] hover:text-rose-600"
                                    aria-label="Hapus file lampiran"
                                    title="Hapus file"
                                >
                                    <X className="size-3.5" />
                                </button>
                            </div>
                        )}

                        <p
                            id="leave-attachment-help"
                            className="mt-1.5 text-xs leading-relaxed text-[var(--portal-color-muted)]"
                        >
                            {getAttachmentHelperText()}
                        </p>
                    </div>

                    <button
                        type="submit"
                        disabled={
                            isSubmitting || isLoading || !portal?.employee
                        }
                        className="portal-primary-bg portal-pressable portal-focus-ring inline-flex h-12 w-full items-center justify-center rounded-[var(--portal-radius-control)] text-sm font-bold disabled:cursor-not-allowed disabled:opacity-60"
                    >
                        {isSubmitting ? 'Mengirim...' : 'Kirim pengajuan'}
                    </button>
                </form>
            </section>

            <section className="portal-workflow-surface mt-5 rounded-[var(--portal-radius-surface)] border p-5">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-xs font-medium text-[var(--portal-color-muted)]">
                            Daftar pengajuan
                        </p>
                        <h2 className="portal-display mt-1 text-lg font-extrabold tracking-[-0.04em]">
                            Riwayat pengajuan
                        </h2>
                    </div>
                    <button
                        type="button"
                        disabled={isLoading}
                        onClick={() => void loadData()}
                        aria-label="Muat ulang riwayat pengajuan"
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
                                        <p className="text-sm font-semibold text-[var(--portal-color-ink)]">
                                            {leaveTypeLabels[item.leave_type] ??
                                                item.leave_type}
                                        </p>
                                        <p className="mt-1 text-sm text-[var(--portal-color-muted)]">
                                            {formatDate(item.start_date)} -{' '}
                                            {formatDate(item.end_date)} ·{' '}
                                            {formatWholeDays(item.total_days)}{' '}
                                            hari
                                        </p>
                                        {item.reason ? (
                                            <p className="mt-2 text-sm text-[var(--portal-color-ink-soft)]">
                                                {item.reason}
                                            </p>
                                        ) : null}

                                        {/* Attachment Link / Popup Trigger */}
                                        {item.attachment ? (
                                            <div className="mt-2.5">
                                                <button
                                                    type="button"
                                                    onClick={() =>
                                                        setPreviewAttachment({
                                                            url: item.attachment!,
                                                            name: item.attachment_name,
                                                            title: `Lampiran ${leaveTypeLabels[item.leave_type] ?? 'Cuti'}`,
                                                        })
                                                    }
                                                    className="portal-pressable portal-focus-ring inline-flex min-h-11 max-w-full items-center gap-1.5 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface-raised)] px-2.5 py-1.5 text-xs font-medium text-[var(--portal-color-accent-strong)] shadow-2xs transition hover:bg-[var(--portal-color-accent-soft)] hover:text-[var(--portal-color-ink)]"
                                                >
                                                    <Eye className="size-3.5 text-[var(--portal-color-accent-strong)]" />
                                                    <span className="min-w-0 text-left break-all">
                                                        {item.attachment_name ||
                                                            'Lihat Dokumen Pendukung'}
                                                    </span>
                                                </button>
                                            </div>
                                        ) : null}

                                        {/* Rejection Note */}
                                        {item.status === 'rejected' &&
                                        item.rejection_reason ? (
                                            <p className="mt-2 rounded-[var(--portal-radius-control)] bg-rose-50 p-2 text-xs text-rose-700">
                                                <strong className="font-semibold">
                                                    Catatan penolakan:
                                                </strong>{' '}
                                                {item.rejection_reason}
                                            </p>
                                        ) : null}
                                    </div>
                                    <span
                                        className={`shrink-0 rounded-full px-3 py-1 text-xs font-semibold uppercase ${chips[item.status] ?? 'bg-stone-200 text-stone-800'}`}
                                    >
                                        {statusLabels[item.status] ??
                                            item.status}
                                    </span>
                                </div>
                            </article>
                        ))
                    ) : (
                        <div className="rounded-[var(--portal-radius-control)] bg-[var(--portal-color-surface-raised)] px-4 py-6 text-sm leading-6 text-[var(--portal-color-muted)]">
                            Belum ada pengajuan cuti atau izin. Pengajuan yang
                            Anda kirim akan tercatat di sini.
                        </div>
                    )}
                </div>
            </section>

            {/* Popup Dialog Preview Lampiran */}
            <AttachmentPreviewDialog
                open={previewAttachment !== null}
                onOpenChange={(open) => {
                    if (!open) setPreviewAttachment(null);
                }}
                url={previewAttachment?.url ?? null}
                name={previewAttachment?.name}
                title={previewAttachment?.title}
            />
        </PortalShell>
    );
}
