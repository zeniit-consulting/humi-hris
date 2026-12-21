import { ArrowDownLeft, ArrowUpRight, Info, Wallet } from 'lucide-react';
import { PortalShell } from './shell';

type SavingBalance = {
    initial: number;
    employee_deduction: number;
    company_benefit: number;
    adjustments: number;
    current_balance: number;
};

type PayrollHistoryItem = {
    id: number;
    period: string;
    code: string;
    status: string;
    employee_deduction: number;
    company_benefit: number;
    total: number;
};

type AdjustmentItem = {
    id: number;
    amount: number;
    balance_before: number;
    balance_after: number;
    reason: string;
    created_at: string | null;
    date_label: string;
};

type Props = {
    pageTitle?: string;
    label: string;
    enabled: boolean;
    minBalance: number;
    disbursementPeriod: string;
    resignAmount: number;
    balance: SavingBalance;
    payrollHistory: PayrollHistoryItem[];
    adjustments: AdjustmentItem[];
};

const defaultLinks = {
    attendance: '/portal/attendance',
    leaves: '/portal/leaves',
    overtimes: '/portal/overtimes',
    payroll: '/portal/payroll',
    activity: '/portal/activity',
};

const currencyFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function formatRupiah(value: number): string {
    return currencyFormatter.format(Number.isFinite(value) ? value : 0);
}

function formatDisbursementPeriod(period: string): string {
    switch (period) {
        case 'end_of_year':
            return 'Akhir tahun (Desember)';
        case '12_months':
            return 'Setiap 12 bulan (Desember)';
        case '6_months':
            return 'Setiap 6 bulan (Juni & Desember)';
        case 'resign':
            return 'Saat offboarding / resign';
        default:
            return period || '-';
    }
}

export default function PortalCompanySavingsPage({
    pageTitle,
    label,
    enabled,
    minBalance,
    disbursementPeriod,
    resignAmount,
    balance,
    payrollHistory,
    adjustments,
}: Props) {
    const hasData =
        enabled ||
        balance.current_balance !== 0 ||
        payrollHistory.length > 0 ||
        adjustments.length > 0;

    return (
        <PortalShell
            title={pageTitle || label}
            eyebrow="Aktivitas"
            active="activity"
            homeStyle
            links={defaultLinks}
        >
            <div className="space-y-4">
                {!hasData ? (
                    <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-6 text-center">
                        <span className="portal-primary-soft mx-auto inline-flex size-12 items-center justify-center rounded-2xl">
                            <Wallet className="portal-primary-text size-5" aria-hidden="true" />
                        </span>
                        <h2 className="portal-display mt-3 text-sm font-bold text-[var(--portal-color-ink)]">
                            {label} belum aktif
                        </h2>
                        <p className="mt-1 text-xs leading-relaxed text-[var(--portal-color-muted)]">
                            Perusahaan Anda belum mengaktifkan program ini atau belum ada transaksi yang tercatat.
                        </p>
                    </section>
                ) : (
                    <>
                        <section className="rounded-[var(--portal-radius-surface)] bg-[var(--portal-color-accent-strong)] p-5 text-[var(--portal-color-accent-ink)] shadow-[var(--portal-shadow-material)]">
                            <div className="flex items-start justify-between gap-3">
                                <div>
                                    <p className="text-xs font-medium text-[var(--portal-color-accent-soft)]">
                                        Saldo {label}
                                    </p>
                                    <p className="portal-display mt-1 text-2xl font-bold tracking-tight">
                                        {formatRupiah(balance.current_balance)}
                                    </p>
                                </div>
                                <span className="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/15">
                                    <Wallet className="size-5" aria-hidden="true" />
                                </span>
                            </div>

                            <div className="mt-4 grid grid-cols-2 gap-2.5 border-t border-white/15 pt-3.5 text-xs">
                                <div>
                                    <p className="text-[var(--portal-color-accent-soft)]">Saldo Awal</p>
                                    <p className="mt-0.5 font-semibold">{formatRupiah(balance.initial)}</p>
                                </div>
                                <div>
                                    <p className="text-[var(--portal-color-accent-soft)]">Iuran Karyawan</p>
                                    <p className="mt-0.5 font-semibold">{formatRupiah(balance.employee_deduction)}</p>
                                </div>
                                <div>
                                    <p className="text-[var(--portal-color-accent-soft)]">Benefit Perusahaan</p>
                                    <p className="mt-0.5 font-semibold">{formatRupiah(balance.company_benefit)}</p>
                                </div>
                                <div>
                                    <p className="text-[var(--portal-color-accent-soft)]">Penyesuaian / Cair</p>
                                    <p className="mt-0.5 font-semibold">{formatRupiah(balance.adjustments)}</p>
                                </div>
                            </div>
                        </section>

                        {enabled && (
                            <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-4">
                                <div className="flex items-center gap-2">
                                    <Info className="size-4 text-[var(--portal-color-muted)]" aria-hidden="true" />
                                    <h2 className="portal-display text-sm font-bold text-[var(--portal-color-ink)]">
                                        Ketentuan
                                    </h2>
                                </div>
                                <dl className="mt-3 space-y-2 text-xs">
                                    <div className="flex items-center justify-between gap-3">
                                        <dt className="text-[var(--portal-color-muted)]">Saldo minimum mengendap</dt>
                                        <dd className="font-semibold text-[var(--portal-color-ink)]">
                                            {formatRupiah(minBalance)}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between gap-3">
                                        <dt className="text-[var(--portal-color-muted)]">Periode pencairan</dt>
                                        <dd className="text-right font-semibold text-[var(--portal-color-ink)]">
                                            {formatDisbursementPeriod(disbursementPeriod)}
                                        </dd>
                                    </div>
                                    <div className="flex items-center justify-between gap-3">
                                        <dt className="text-[var(--portal-color-muted)]">Pencairan saat resign</dt>
                                        <dd className="text-right font-semibold text-[var(--portal-color-ink)]">
                                            {resignAmount > 0 ? formatRupiah(resignAmount) : 'Seluruh saldo'}
                                        </dd>
                                    </div>
                                </dl>
                            </section>
                        )}

                        <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-4">
                            <h2 className="portal-display text-sm font-bold text-[var(--portal-color-ink)]">
                                Riwayat dari Payroll
                            </h2>
                            {payrollHistory.length === 0 ? (
                                <p className="py-4 text-center text-xs text-[var(--portal-color-muted)]">
                                    Belum ada kontribusi dari payroll.
                                </p>
                            ) : (
                                <div className="mt-2 divide-y divide-[var(--portal-color-rule)]">
                                    {payrollHistory.map((item) => (
                                        <div key={item.id} className="flex items-start justify-between gap-3 py-3 text-xs">
                                            <div className="min-w-0">
                                                <p className="font-semibold text-[var(--portal-color-ink)]">
                                                    Periode {item.period}
                                                </p>
                                                <p className="mt-0.5 text-[11px] text-[var(--portal-color-muted)]">
                                                    {item.code}
                                                </p>
                                                <p className="mt-1 text-[11px] text-[var(--portal-color-muted)]">
                                                    Iuran {formatRupiah(item.employee_deduction)} · Benefit {formatRupiah(item.company_benefit)}
                                                </p>
                                            </div>
                                            <span className="inline-flex shrink-0 items-center gap-0.5 font-bold text-emerald-700">
                                                <ArrowDownLeft className="size-3.5" aria-hidden="true" />
                                                +{formatRupiah(item.total)}
                                            </span>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </section>

                        <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-4">
                            <h2 className="portal-display text-sm font-bold text-[var(--portal-color-ink)]">
                                Penyesuaian &amp; Pencairan
                            </h2>
                            {adjustments.length === 0 ? (
                                <p className="py-4 text-center text-xs text-[var(--portal-color-muted)]">
                                    Belum ada penyesuaian atau pencairan.
                                </p>
                            ) : (
                                <div className="mt-2 divide-y divide-[var(--portal-color-rule)]">
                                    {adjustments.map((item) => {
                                        const isPositive = item.amount >= 0;
                                        return (
                                            <div key={item.id} className="flex items-start justify-between gap-3 py-3 text-xs">
                                                <div className="min-w-0">
                                                    <p className="font-semibold text-[var(--portal-color-ink)]">
                                                        {item.reason}
                                                    </p>
                                                    <p className="mt-0.5 text-[11px] text-[var(--portal-color-muted)]">
                                                        {item.date_label} · Saldo akhir {formatRupiah(item.balance_after)}
                                                    </p>
                                                </div>
                                                <span
                                                    className={`inline-flex shrink-0 items-center gap-0.5 font-bold ${
                                                        isPositive ? 'text-emerald-700' : 'text-rose-700'
                                                    }`}
                                                >
                                                    {isPositive ? (
                                                        <ArrowDownLeft className="size-3.5" aria-hidden="true" />
                                                    ) : (
                                                        <ArrowUpRight className="size-3.5" aria-hidden="true" />
                                                    )}
                                                    {isPositive ? '+' : ''}
                                                    {formatRupiah(item.amount)}
                                                </span>
                                            </div>
                                        );
                                    })}
                                </div>
                            )}
                        </section>
                    </>
                )}
            </div>
        </PortalShell>
    );
}
