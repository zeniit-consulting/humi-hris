import { ArrowDownLeft, HandCoins, Info, LoaderCircle, Plus, Wallet, X } from 'lucide-react';
import { useCallback, useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import { createPortal } from 'react-dom';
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
    employee: { id: number } | null;
    today: { date: string };
    links: PortalLinkMap;
};

type KasbonPayload = {
    period: string;
    summary: {
        total_entries: number;
        total_amount: number;
    };
    balance?: {
        total_approved: number;
        total_pending: number;
        total_deducted: number;
        remaining_balance: number;
    } | null;
    payroll_history?: Array<{
        id: number;
        period: string;
        code: string;
        amount: number;
    }>;
    limit: {
        max_amount: number;
        used_amount: number;
        available_amount: number;
        max_salary_percentage?: number;
        max_installments?: number;
        limit_source?: string;
    } | null;
    items: Array<{
        id: number;
        amount: string | number;
        status?: 'pending' | 'approved' | 'rejected';
        payment_status?: 'paid' | 'unpaid' | null;
        rejection_reason?: string | null;
        deduction_date: string | null;
        notes: string | null;
        installment_number?: number;
        installment_count?: number;
        total_amount?: number;
    }>;
};

const currentPeriod = () => localMonthString();

export default function PortalKasbonsPage({ pageTitle }: Props) {
    const [portal, setPortal] = useState<PortalSummary | null>(null);
    const [kasbon, setKasbon] = useState<KasbonPayload | null>(null);
    const [period] = useState(currentPeriod);
    const [isSheetOpen, setIsSheetOpen] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [form, setForm] = useState({
        amount: '',
        installments: '1',
        notes: '',
    });

    const loadData = useCallback(async () => {
        try {
            const [portalResponse, kasbonResponse] = await Promise.all([
                requestApi<PortalSummary>('/portal/api/summary?view=context'),
                requestApi<KasbonPayload>(
                    `/portal/api/kasbons?period=${period}&per_page=20`,
                ),
            ]);

            setPortal(portalResponse.data);
            setKasbon(kasbonResponse.data);
        } catch (loadError) {
            notifyPortal(
                'error',
                loadError instanceof Error
                    ? translatePortalError(
                          loadError.message,
                          'Data kasbon tidak bisa dimuat.',
                      )
                    : 'Data kasbon tidak bisa dimuat.',
            );
        }
    }, [period]);

    useEffect(() => {
        void loadData();
    }, [loadData]);

    const requestedAmount = Number(form.amount || 0);
    const maxInstallments = Number(kasbon?.limit?.max_installments ?? 12);
    const requestedInstallments = Math.max(
        1,
        Math.min(maxInstallments, Number(form.installments || 1)),
    );
    const availableAmount = Number(kasbon?.limit?.available_amount ?? 0);
    const isAmountOverLimit =
        requestedAmount > 0 && requestedAmount > availableAmount;
    const canSubmit =
        !!portal?.employee &&
        requestedAmount > 0 &&
        form.notes.trim() !== '' &&
        !isAmountOverLimit &&
        !isSubmitting;

    const usagePercent = useMemo(() => {
        const maxAmount = Number(kasbon?.limit?.max_amount ?? 0);
        const usedAmount = Number(kasbon?.limit?.used_amount ?? 0);

        if (maxAmount <= 0) {
            return 0;
        }

        return Math.min(100, Math.round((usedAmount / maxAmount) * 100));
    }, [kasbon?.limit?.max_amount, kasbon?.limit?.used_amount]);

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (!portal?.employee || !canSubmit) {
            return;
        }

        try {
            setIsSubmitting(true);

            await requestApi('/portal/api/kasbons', 'POST', {
                employee_id: portal.employee.id,
                amount: requestedAmount,
                installments: requestedInstallments,
                deduction_date: portal.today.date,
                notes: form.notes.trim(),
                period,
            });

            setForm({ amount: '', installments: '1', notes: '' });
            setIsSheetOpen(false);
            notifyPortal('success', 'Request kasbon berhasil dikirim.');
            await loadData();
        } catch (submitError) {
            notifyPortal(
                'error',
                submitError instanceof Error
                    ? translatePortalError(
                          submitError.message,
                          'Request kasbon gagal.',
                      )
                    : 'Request kasbon gagal.',
            );
        } finally {
            setIsSubmitting(false);
        }
    };

    useEffect(() => {
        if (!isSheetOpen) {
            return;
        }
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';

        const handleKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setIsSheetOpen(false);
            }
        };
        window.addEventListener('keydown', handleKeyDown);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', handleKeyDown);
        };
    }, [isSheetOpen]);

    return (
        <PortalShell
            title={pageTitle}
            eyebrow="Aktivitas"
            active="home"
            homeStyle
            links={
                portal?.links ?? {
                    attendance: '/portal/attendance',
                    leaves: '/portal/leaves',
                    overtimes: '/portal/overtimes',
                    kasbons: '/portal/kasbons',
                    payroll: '/portal/payroll',
                }
            }
            headerAction={
                <button
                    type="button"
                    onClick={() => setIsSheetOpen(true)}
                    className="inline-flex size-10 items-center justify-center rounded-full bg-white/15 text-[var(--portal-color-accent-ink)]"
                    aria-label="Ajukan kasbon"
                >
                    <Plus className="size-4" />
                </button>
            }
        >
            <div className="space-y-4">
                <section className="rounded-[var(--portal-radius-surface)] bg-[#0f6e6e] p-5 text-[var(--portal-color-accent-ink)] shadow-[var(--portal-shadow-material)]">
                    <div className="flex items-start justify-between gap-3">
                        <div>
                            <p className="text-xs font-medium text-[var(--portal-color-accent-soft)]">
                                Sisa Kasbon Belum Terpotong
                            </p>
                            <p className="portal-display mt-1 text-2xl font-bold tracking-tight">
                                {formatCurrency(
                                    kasbon?.balance?.remaining_balance ?? 0,
                                )}
                            </p>
                        </div>
                        <span className="inline-flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/15">
                            <Wallet className="size-5" aria-hidden="true" />
                        </span>
                    </div>

                    <div className="mt-4 grid grid-cols-2 gap-2.5 border-t border-white/15 pt-3.5 text-xs">
                        <div>
                            <p className="text-[var(--portal-color-accent-soft)]">
                                Total Disetujui
                            </p>
                            <p className="mt-0.5 font-semibold">
                                {formatCurrency(
                                    kasbon?.balance?.total_approved ?? 0,
                                )}
                            </p>
                        </div>
                        <div>
                            <p className="text-[var(--portal-color-accent-soft)]">
                                Sudah Dipotong Gaji
                            </p>
                            <p className="mt-0.5 font-semibold">
                                {formatCurrency(
                                    kasbon?.balance?.total_deducted ?? 0,
                                )}
                            </p>
                        </div>
                        <div>
                            <p className="text-[var(--portal-color-accent-soft)]">
                                Menunggu Approval
                            </p>
                            <p className="mt-0.5 font-semibold">
                                {formatCurrency(
                                    kasbon?.balance?.total_pending ?? 0,
                                )}
                            </p>
                        </div>
                        <div>
                            <p className="text-[var(--portal-color-accent-soft)]">
                                Sisa Limit Bulan Ini
                            </p>
                            <p className="mt-0.5 font-semibold">
                                {formatCurrency(
                                    kasbon?.limit?.available_amount ?? 0,
                                )}
                            </p>
                        </div>
                    </div>

                    <button
                        type="button"
                        onClick={() => setIsSheetOpen(true)}
                        className="mt-4 inline-flex h-11 w-full items-center justify-center gap-2 rounded-[var(--portal-radius-control)] bg-white text-sm font-bold text-[var(--portal-color-accent-strong)]"
                    >
                        <Plus className="size-4" />
                        Ajukan Kasbon
                    </button>
                </section>

                <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-4">
                    <div className="flex items-center gap-2">
                        <Info
                            className="size-4 text-[var(--portal-color-muted)]"
                            aria-hidden="true"
                        />
                        <h2 className="portal-display text-sm font-bold text-[var(--portal-color-ink)]">
                            Ketentuan Limit ({kasbon?.period ?? period})
                        </h2>
                    </div>
                    <dl className="mt-3 space-y-2 text-xs">
                        <div className="flex items-center justify-between gap-3">
                            <dt className="text-[var(--portal-color-muted)]">
                                Limit maksimum
                            </dt>
                            <dd className="font-semibold text-[var(--portal-color-ink)]">
                                {formatCurrency(
                                    kasbon?.limit?.max_amount ?? 0,
                                )}
                            </dd>
                        </div>
                        <div className="flex items-center justify-between gap-3">
                            <dt className="text-[var(--portal-color-muted)]">
                                Terpakai periode ini
                            </dt>
                            <dd className="font-semibold text-[var(--portal-color-ink)]">
                                {formatCurrency(
                                    kasbon?.limit?.used_amount ?? 0,
                                )}
                            </dd>
                        </div>
                        <div className="flex items-center justify-between gap-3">
                            <dt className="text-[var(--portal-color-muted)]">
                                Maksimal cicilan
                            </dt>
                            <dd className="font-semibold text-[var(--portal-color-ink)]">
                                {maxInstallments}x bayar
                            </dd>
                        </div>
                    </dl>
                    <div className="mt-3 h-2 overflow-hidden rounded-full bg-slate-200">
                        <div
                            className="h-full rounded-full bg-[var(--portal-color-accent-strong)]"
                            style={{ width: `${usagePercent}%` }}
                        />
                    </div>
                </section>

                {(kasbon?.payroll_history?.length ?? 0) > 0 && (
                    <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-4">
                        <h2 className="portal-display text-sm font-bold text-[var(--portal-color-ink)]">
                            Riwayat Potongan Payroll
                        </h2>
                        <div className="mt-3 divide-y divide-[var(--portal-color-rule)]">
                            {kasbon?.payroll_history?.map((row) => (
                                <div
                                    key={row.id}
                                    className="flex items-center justify-between gap-3 py-2.5 text-xs"
                                >
                                    <div className="flex min-w-0 items-center gap-2.5">
                                        <span className="inline-flex size-8 shrink-0 items-center justify-center rounded-lg bg-emerald-50 text-emerald-700">
                                            <ArrowDownLeft
                                                className="size-4"
                                                aria-hidden="true"
                                            />
                                        </span>
                                        <div className="min-w-0">
                                            <p className="truncate font-semibold text-[var(--portal-color-ink)]">
                                                Payroll {row.period}
                                            </p>
                                            <p className="truncate text-[11px] text-[var(--portal-color-muted)]">
                                                {row.code}
                                            </p>
                                        </div>
                                    </div>
                                    <span className="shrink-0 font-bold text-emerald-700">
                                        {formatCurrency(row.amount)}
                                    </span>
                                </div>
                            ))}
                        </div>
                    </section>
                )}

                <section className="portal-workflow-surface rounded-[var(--portal-radius-surface)] border p-4">
                    <div className="flex items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <HandCoins
                                className="size-4 text-[var(--portal-color-muted)]"
                                aria-hidden="true"
                            />
                            <h2 className="portal-display text-sm font-bold text-[var(--portal-color-ink)]">
                                Riwayat Kasbon &amp; Cicilan
                            </h2>
                        </div>
                        <span className="rounded-full bg-slate-100 px-2.5 py-0.5 text-[11px] font-bold text-slate-700">
                            {kasbon?.summary.total_entries ?? 0} data
                        </span>
                    </div>

                    <div className="mt-3 space-y-2.5">
                        {kasbon?.items.length ? (
                            kasbon.items.map((item) => {
                                const status = item.status ?? 'approved';
                                const paymentStatus = item.payment_status ?? null;
                                const isPaid =
                                    status === 'approved' &&
                                    paymentStatus === 'paid';
                                const badgeClass =
                                    status === 'pending'
                                        ? 'bg-amber-100 text-amber-800'
                                        : status === 'rejected'
                                          ? 'bg-rose-100 text-rose-700'
                                          : isPaid
                                            ? 'bg-emerald-100 text-emerald-800'
                                            : 'bg-sky-100 text-sky-800';
                                const badgeLabel =
                                    status === 'pending'
                                        ? 'Menunggu'
                                        : status === 'rejected'
                                          ? 'Ditolak'
                                          : isPaid
                                            ? 'Terbayar'
                                            : 'Unpaid';

                                return (
                                    <article
                                        key={item.id}
                                        className="rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-white px-3.5 py-3"
                                    >
                                        <div className="flex items-start justify-between gap-3">
                                            <div className="min-w-0">
                                                <p className="text-sm font-bold text-[var(--portal-color-ink)]">
                                                    {formatCurrency(item.amount)}
                                                </p>
                                                <p className="mt-0.5 text-[11px] text-[var(--portal-color-muted)]">
                                                    {formatDate(item.deduction_date)}
                                                    {(item.installment_count ?? 1) > 1
                                                        ? ` • Cicilan ${item.installment_number}/${item.installment_count}`
                                                        : ''}
                                                </p>
                                            </div>
                                            <span
                                                className={`shrink-0 rounded-full px-2.5 py-0.5 text-[11px] font-bold ${badgeClass}`}
                                            >
                                                {badgeLabel}
                                            </span>
                                        </div>
                                        {item.notes ? (
                                            <p className="mt-2 text-xs leading-relaxed text-[var(--portal-color-muted)]">
                                                {item.notes}
                                            </p>
                                        ) : null}
                                        {item.rejection_reason ? (
                                            <p className="mt-1.5 text-[11px] font-medium text-rose-700">
                                                Alasan ditolak: {item.rejection_reason}
                                            </p>
                                        ) : null}
                                    </article>
                                );
                            })
                        ) : (
                            <div className="rounded-[var(--portal-radius-control)] bg-slate-50 px-4 py-5 text-center text-xs text-[var(--portal-color-muted)]">
                                Belum ada pengajuan kasbon di periode ini.
                            </div>
                        )}
                    </div>
                </section>
            </div>

            {isSheetOpen && typeof document !== 'undefined'
                ? createPortal(
                      <div
                          className="portal-sheet-backdrop fixed inset-0 z-[1000] flex items-end justify-center bg-slate-950/45 p-0 backdrop-blur-sm sm:items-center sm:p-4"
                          onClick={(event) => {
                              if (event.target === event.currentTarget) {
                                  setIsSheetOpen(false);
                              }
                          }}
                      >
                          <div
                              role="dialog"
                              aria-modal="true"
                              aria-labelledby="kasbon-sheet-title"
                              className="portal-sheet-panel max-h-[90dvh] w-full max-w-md overflow-y-auto overscroll-contain rounded-t-[24px] bg-white px-5 pt-4 pb-[max(1.25rem,env(safe-area-inset-bottom))] text-slate-950 shadow-[0_-24px_70px_rgba(15,23,42,0.28)] sm:rounded-[24px]"
                          >
                              <div className="mx-auto h-1.5 w-12 rounded-full bg-slate-200 sm:hidden" />
                              <div className="mt-4 flex items-start justify-between gap-3 sm:mt-1">
                                  <div>
                                      <p className="text-xs tracking-[0.22em] text-slate-500 uppercase">
                                          Request kasbon
                                      </p>
                                      <h2
                                          id="kasbon-sheet-title"
                                          className="mt-1 text-xl font-black tracking-[-0.04em]"
                                      >
                                          Pengajuan baru
                                      </h2>
                                  </div>
                                  <button
                                      type="button"
                                      onClick={() => setIsSheetOpen(false)}
                                      className="inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-slate-200 bg-white"
                                      aria-label="Tutup"
                                  >
                                      <X className="size-4" />
                                  </button>
                              </div>

                              <form
                                  onSubmit={handleSubmit}
                                  className="mt-5 space-y-4"
                              >
                                  <div>
                                      <label
                                          htmlFor="kasbon_amount"
                                          className="text-sm font-bold text-slate-700"
                                      >
                                          Nominal kasbon
                                      </label>
                                      <input
                                          id="kasbon_amount"
                                          type="number"
                                          min="1"
                                          max={availableAmount || undefined}
                                          inputMode="numeric"
                                          value={form.amount}
                                          onChange={(event) =>
                                              setForm((current) => ({
                                                  ...current,
                                                  amount: event.target.value,
                                              }))
                                          }
                                          className="mt-2 h-12 w-full rounded-[11px] border border-slate-200 bg-slate-50 px-4 text-sm font-semibold outline-none focus:border-[#006069] focus:bg-white"
                                          placeholder="Contoh: 500000"
                                          required
                                      />
                                      <p
                                          className={`mt-2 text-xs ${
                                              isAmountOverLimit
                                                  ? 'text-red-600'
                                                  : 'text-slate-500'
                                          }`}
                                      >
                                          Sisa limit{' '}
                                          {formatCurrency(availableAmount)}.
                                      </p>
                                  </div>

                                  <div>
                                      <label
                                          htmlFor="kasbon_installments"
                                          className="text-sm font-bold text-slate-700"
                                      >
                                          Berapa kali bayar (cicilan)
                                      </label>
                                      <input
                                          id="kasbon_installments"
                                          type="number"
                                          min="1"
                                          max={maxInstallments}
                                          value={form.installments}
                                          onChange={(event) =>
                                              setForm((current) => ({
                                                  ...current,
                                                  installments:
                                                      event.target.value,
                                              }))
                                          }
                                          className="mt-2 h-12 w-full rounded-[11px] border border-slate-200 bg-slate-50 px-4 text-sm font-semibold outline-none focus:border-[#006069] focus:bg-white"
                                          required
                                      />
                                      <p className="mt-2 text-xs text-slate-500">
                                          Maksimal {maxInstallments} kali bayar.
                                      </p>
                                  </div>

                                  <div>
                                      <label
                                          htmlFor="kasbon_notes"
                                          className="text-sm font-bold text-slate-700"
                                      >
                                          Keterangan
                                      </label>
                                      <textarea
                                          id="kasbon_notes"
                                          value={form.notes}
                                          onChange={(event) =>
                                              setForm((current) => ({
                                                  ...current,
                                                  notes: event.target.value,
                                              }))
                                          }
                                          className="mt-2 min-h-24 w-full rounded-[11px] border border-slate-200 bg-slate-50 px-4 py-3 text-sm outline-none focus:border-[#006069] focus:bg-white"
                                          placeholder="Keperluan kasbon"
                                          required
                                      />
                                  </div>

                                  <button
                                      type="submit"
                                      disabled={!canSubmit}
                                      className="portal-primary-bg inline-flex h-12 w-full items-center justify-center gap-2 rounded-[11px] text-sm font-bold disabled:cursor-not-allowed disabled:bg-slate-200 disabled:text-slate-500"
                                  >
                                      {isSubmitting ? (
                                          <LoaderCircle className="size-4 animate-spin" />
                                      ) : null}
                                      Kirim request
                                  </button>
                              </form>
                          </div>
                      </div>,
                      document.body,
                  )
                : null}
        </PortalShell>
    );
}
