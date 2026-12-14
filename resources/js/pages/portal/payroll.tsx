import { CheckCircle2, Download, ReceiptText } from 'lucide-react';
import { useCallback, useEffect, useState } from 'react';
import {
    formatCurrency,
    formatDate,
    localMonthString,
    notifyPortal,
    requestApi,
    translatePortalError,
} from './lib';
import type { PortalLinkMap } from './lib';
import { PortalShell } from './shell';

type Props = {
    pageTitle: string;
};

type PortalSummary = {
    links: PortalLinkMap;
    features?: { kasbon?: boolean };
};

type PayrollPayload = {
    period: string;
    confirmed_at?: string | null;
    batches?: Array<{
        id: number;
        code: string;
        batch_purpose: string;
        type: string;
    }>;
    run: {
        id: number;
        code: string;
        type: string;
        batch_purpose: string;
        period_start: string | null;
        period_end: string | null;
        is_saved: boolean;
        generated_at: string | null;
    } | null;
    items: Array<{
        id: number;
        employee_label: string;
        base_salary: string | number;
        allowances_total: string | number;
        overtime_hours?: string | number;
        overtime_pay?: string | number;
        event_overtimes?: Array<{
            id: number;
            event_name: string;
            event_nominal: number;
            total_hours: number;
            work_date: string;
        }>;
        pph21_method: string | null;
        pph21_rate: string | number;
        pph21_allowance: string | number;
        pph21_deduction: string | number;
        pph21_company_borne: string | number;
        bpjs_kesehatan_company?: string | number;
        bpjs_kesehatan_employee?: string | number;
        bpjs_kesehatan_class?: string | null;
        bpjs_jkk_company?: string | number;
        bpjs_jkm_company?: string | number;
        bpjs_jht_company?: string | number;
        bpjs_jht_employee?: string | number;
        bpjs_jp_company?: string | number;
        bpjs_jp_employee?: string | number;
        bpjs_total_company?: string | number;
        bpjs_total_employee?: string | number;
        private_insurance_name?: string | null;
        private_insurance_nominal?: string | number;
        kasbon_deduction: string | number;
        denda_deduction: string | number;
        unpaid_leave_deduction: string | number;
        manual_deduction_total?: string | number;
        manual_deduction_breakdown?: Record<string, number>;
        deductions_total: string | number;
        net_salary: string | number;
        allowance_breakdown: Record<string, number>;
        variable_allowance_breakdown: Record<string, number>;
        bonus_breakdown: Record<string, number>;
    }>;
};

export default function PortalPayrollPage({ pageTitle }: Props) {
    const [portal, setPortal] = useState<PortalSummary | null>(null);
    const [payroll, setPayroll] = useState<PayrollPayload | null>(null);
    const [period, setPeriod] = useState(localMonthString());
    const [runId, setRunId] = useState<number | null>(null);
    const [currentPassword, setCurrentPassword] = useState('');
    const [isLoadingSlip, setIsLoadingSlip] = useState(false);
    const [isExporting, setIsExporting] = useState(false);
    const [isConfirming, setIsConfirming] = useState(false);
    const [hasAttemptedPreview, setHasAttemptedPreview] = useState(false);

    useEffect(() => {
        const loadPortal = async () => {
            try {
                const portalResponse = await requestApi<PortalSummary>(
                    '/portal/api/summary?view=context',
                );
                setPortal(portalResponse.data);
            } catch (loadError) {
                notifyPortal(
                    'error',
                    loadError instanceof Error
                        ? translatePortalError(
                              loadError.message,
                              'Halaman payroll tidak bisa dimuat.',
                          )
                        : 'Halaman payroll tidak bisa dimuat.',
                );
            }
        };

        void loadPortal();
    }, []);

    const loadSlip = useCallback(async () => {
        try {
            setIsLoadingSlip(true);
            setHasAttemptedPreview(true);

            const payrollResponse = await requestApi<PayrollPayload>(
                '/portal/api/payrolls/preview-secure',
                'POST',
                {
                    period,
                    run_id: runId,
                    current_password: currentPassword,
                },
            );

            setPayroll(payrollResponse.data);
        } catch (loadError) {
            setPayroll(null);
            notifyPortal(
                'error',
                loadError instanceof Error
                    ? translatePortalError(
                          loadError.message,
                          'Slip gaji tidak bisa dimuat.',
                      )
                    : 'Slip gaji tidak bisa dimuat.',
            );
        } finally {
            setIsLoadingSlip(false);
        }
    }, [currentPassword, period, runId]);

    const handleExport = useCallback(async () => {
        try {
            setIsExporting(true);

            const xsrfCookie = document.cookie
                .split('; ')
                .find((row) => row.startsWith('XSRF-TOKEN='))
                ?.split('=')[1];

            const response = await fetch('/portal/payroll/export', {
                method: 'POST',
                credentials: 'include',
                headers: {
                    Accept: 'application/pdf, application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'Content-Type': 'application/json',
                    ...(xsrfCookie
                        ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrfCookie) }
                        : {}),
                },
                body: JSON.stringify({
                    period,
                    run_id: payroll?.run?.id ?? runId,
                    current_password: currentPassword,
                }),
            });

            if (!response.ok) {
                const contentType = response.headers.get('content-type') ?? '';

                if (contentType.includes('application/json')) {
                    const payload = (await response.json()) as {
                        message?: string;
                        errors?: Record<string, string[]>;
                    };

                    throw new Error(
                        payload.errors?.current_password?.[0] ??
                            payload.message ??
                            'Slip gaji tidak bisa diunduh.',
                    );
                }

                throw new Error('Slip gaji tidak bisa diunduh.');
            }

            const blob = await response.blob();
            const url = window.URL.createObjectURL(blob);
            const link = document.createElement('a');
            const filename =
                response.headers
                    .get('content-disposition')
                    ?.match(/filename="?([^";]+)"?/)?.[1] ??
                `Payslip_${period.replace('-', '')}.pdf`;

            link.href = url;
            link.download = filename;
            document.body.appendChild(link);
            link.click();
            link.remove();
            window.URL.revokeObjectURL(url);
            notifyPortal('success', 'Slip gaji berhasil diunduh.');
        } catch (exportLoadError) {
            notifyPortal(
                'error',
                exportLoadError instanceof Error
                    ? translatePortalError(
                          exportLoadError.message,
                          'Slip gaji tidak bisa diunduh.',
                      )
                    : 'Slip gaji tidak bisa diunduh.',
            );
        } finally {
            setIsExporting(false);
        }
    }, [currentPassword, period, runId, payroll?.run?.id]);

    const slip = payroll?.items[0] ?? null;

    return (
        <PortalShell
            title={pageTitle}
            eyebrow="Slip gaji"
            description="Pilih periode dan verifikasi password untuk membuka slip gaji."
            active="payroll"
            homeStyle
            links={
                portal?.links ?? {
                    attendance: '/portal/attendance',
                    leaves: '/portal/leaves',
                    overtimes: '/portal/overtimes',
                    payroll: '/portal/payroll',
                }
            }
        >
            <section className="rounded-[16px] bg-white px-5 py-5 shadow-[0_16px_42px_rgba(15,23,42,0.07)]">
                <div className="flex items-center gap-3">
                    <span className="portal-primary-soft inline-flex size-11 items-center justify-center rounded-lg">
                        <ReceiptText className="size-5" />
                    </span>
                    <div>
                        <p className="text-xs tracking-[0.22em] text-slate-500 uppercase">
                            Akses payroll
                        </p>
                        <h2 className="mt-1 text-xl font-bold tracking-[-0.04em]">
                            Buka slip gaji
                        </h2>
                    </div>
                </div>

                <div className="mt-5 space-y-3">
                    <input
                        type="month"
                        value={period}
                        onChange={(event) => {
                            setPeriod(event.target.value);
                            setRunId(null);
                            setPayroll(null);
                            setHasAttemptedPreview(false);
                        }}
                        className="h-12 w-full rounded-[9px] border border-stone-200 bg-stone-50 px-4 text-sm outline-none"
                    />
                    {payroll?.batches && payroll.batches.length > 0 && (
                        <label className="grid gap-2 text-sm">
                            Batch payroll
                            <select
                                aria-label="Batch payroll"
                                value={runId ?? payroll.run?.id ?? ''}
                                onChange={(event) => {
                                    setRunId(Number(event.target.value));
                                    setPayroll((current) =>
                                        current
                                            ? { ...current, items: [] }
                                            : current,
                                    );
                                }}
                                className="h-12 w-full rounded-[9px] border border-stone-200 bg-stone-50 px-4 text-sm"
                            >
                                {payroll.batches.map((batch) => (
                                    <option key={batch.id} value={batch.id}>
                                        {batch.code} ·{' '}
                                        {batch.type === 'thr'
                                            ? 'THR'
                                            : batch.batch_purpose ===
                                                'additional'
                                              ? 'Tambahan'
                                              : 'Reguler'}
                                    </option>
                                ))}
                            </select>
                        </label>
                    )}
                    <input
                        type="password"
                        value={currentPassword}
                        onChange={(event) =>
                            setCurrentPassword(event.target.value)
                        }
                        placeholder="Masukkan password akun"
                        className="h-12 w-full rounded-[9px] border border-stone-200 bg-stone-50 px-4 text-sm outline-none"
                    />
                    <button
                        type="button"
                        onClick={() => void loadSlip()}
                        disabled={
                            isLoadingSlip || currentPassword.trim() === ''
                        }
                        className="portal-primary-bg inline-flex h-12 w-full items-center justify-center rounded-[9px] px-5 text-sm font-semibold disabled:opacity-60"
                    >
                        {isLoadingSlip ? 'Memverifikasi...' : 'Lihat slip gaji'}
                    </button>
                </div>
            </section>

            {slip ? (
                <>
                    <section className="mt-5 rounded-[16px] border border-slate-200 bg-white px-5 py-5 text-slate-900">
                        <div className="text-right">
                            <h2 className="text-3xl font-bold tracking-[-0.05em]">
                                {formatCurrency(slip.net_salary)}
                            </h2>
                            <p className="mt-1 text-sm text-slate-600">
                                {payroll?.run?.period_start
                                    ? `${formatDate(payroll.run.period_start)} - ${formatDate(payroll.run.period_end)}`
                                    : payroll?.period}
                            </p>
                        </div>
                    </section>

                    <div className="mt-4 flex flex-wrap items-center gap-2.5">
                            <button
                                type="button"
                                onClick={() => void handleExport()}
                                disabled={isExporting}
                                className="portal-pressable portal-focus-ring inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-[var(--portal-radius-control)] border border-slate-200 bg-white px-4 text-sm font-semibold text-slate-900 disabled:opacity-60"
                            >
                                <Download className="size-4" />
                                {isExporting ? 'Mengunduh...' : 'Unduh Payslip'}
                            </button>
                            <button
                                type="button"
                                onClick={async () => {
                                    if (isConfirming || payroll?.confirmed_at) {
                                        return;
                                    }
                                    setIsConfirming(true);
                                    try {
                                        const res = await fetch('/portal/payroll/confirm', {
                                            method: 'POST',
                                            headers: {
                                                'Content-Type': 'application/json',
                                                Accept: 'application/json',
                                                'X-CSRF-TOKEN':
                                                    document
                                                        .querySelector<HTMLMetaElement>(
                                                            'meta[name="csrf-token"]',
                                                        )
                                                        ?.content ?? '',
                                            },
                                            body: JSON.stringify({
                                                period: payroll?.period ?? period,
                                                run_id: payroll?.run?.id,
                                            }),
                                        });
                                        const json = (await res.json()) as {
                                            confirmed_at?: string;
                                            message?: string;
                                        };
                                        if (res.ok && json.confirmed_at) {
                                            setPayroll((prev) =>
                                                prev
                                                    ? {
                                                          ...prev,
                                                          confirmed_at:
                                                              json.confirmed_at,
                                                      }
                                                    : prev,
                                            );
                                            notifyPortal('success', json.message ?? 'Payslip berhasil dikonfirmasi.');
                                        }
                                    } finally {
                                        setIsConfirming(false);
                                    }
                                }}
                                disabled={isConfirming || Boolean(payroll?.confirmed_at)}
                                className={`portal-pressable portal-focus-ring inline-flex h-11 flex-1 items-center justify-center gap-2 rounded-[var(--portal-radius-control)] px-4 text-sm font-semibold transition-colors ${
                                    payroll?.confirmed_at
                                        ? 'border border-emerald-200 bg-emerald-50 text-emerald-700'
                                        : 'portal-primary-bg text-white disabled:opacity-60'
                                }`}
                            >
                                <CheckCircle2 className="size-4" />
                                {payroll?.confirmed_at
                                    ? 'Terkonfirmasi'
                                    : isConfirming
                                      ? 'Mengonfirmasi...'
                                      : 'Confirm Payslip'}
                            </button>
                        </div>
                </>
            ) : hasAttemptedPreview ? (
                <section className="mt-5 rounded-[16px] bg-white px-5 py-8 text-sm text-slate-500 shadow-[0_16px_42px_rgba(15,23,42,0.07)]">
                    Slip gaji untuk periode ini belum tersedia.
                </section>
            ) : (
                <section className="mt-5 rounded-[16px] bg-white px-5 py-8 text-sm text-slate-500 shadow-[0_16px_42px_rgba(15,23,42,0.07)]">
                    Pilih periode dan masukkan password terlebih dahulu untuk
                    membuka slip gaji.
                </section>
            )}
        </PortalShell>
    );
}
