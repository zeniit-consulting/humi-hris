import { Head, Link, useForm } from '@inertiajs/react';
import { CalendarClock } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import {
    OvertimeSettingsSections,
} from '@/components/settings/overtime-settings-sections';
import type {
    OvertimeEventItem,
    OvertimeMinuteTier,
    OvertimePositionOption,
} from '@/components/settings/overtime-settings-sections';
import { SettingsSectionNav } from '@/components/settings/settings-section-nav';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import {
    describeCutoffDay,
    parseEndOfMonthOffset,
    previewCutoffSchedule,
} from '@/lib/payroll-cutoff';
import { edit } from '@/routes/profile';
import type { BreadcrumbItem } from '@/types';

export type { OvertimeEventItem, OvertimeMinuteTier };

type PositionOption = OvertimePositionOption;

type Settings = {
    daily_allowance_half_pay_enabled?: boolean;
    daily_allowance_late_hours?: number;
    daily_allowance_early_hours?: number;
    daily_allowance_half_pay_names?: string[];
    use_scheduled_daily_payroll?: boolean;
    active_working_days: number;
    payslip_template?: string;
    company_saving_enabled?: boolean;
    company_saving_label?: string;
    company_saving_employee_amount?: number;
    company_saving_company_amount?: number;
    company_saving_min_balance?: number;
    company_saving_disbursement_period?: string;
    company_saving_resign_amount?: number;
    working_days_type?: 'fixed' | '5_days' | '6_days' | 'shift_count';
    payroll_cutoff_day?: string;
    payroll_period_start_day?: string | null;
    payroll_cutoff_anchor_date?: string | null;
    payroll_cutoff_working_days?: number;
    payroll_cutoff_workweek?: '5_days' | '6_days';
    payroll_cutoff_skip_holidays?: boolean;
    auto_deduct_leave_for_missing_checkout: boolean;
    overtime_calculation_mode: 'hourly' | 'threshold_daily' | 'minute_tiered';
    overtime_rate_type: 'formula' | 'fixed' | 'minute_tiered';
    overtime_fixed_rate_per_hour: number | null;
    overtime_minute_tiers?: OvertimeMinuteTier[];
    overtime_threshold_hours: number;
    overtime_hour_divisor: number;
    overtime_multiplier_hour1: number;
    overtime_multiplier_subsequent: number;
    overtime_events: OvertimeEventItem[];
    auto_overtime_from_attendance: boolean;
    auto_overtime_min_minutes: number;
    kasbon_max_salary_percentage?: number;
    kasbon_limit_source?: 'salary_percentage' | 'company_saving';
    kasbon_max_installments?: number;
    bpjs_kesehatan_enabled: boolean;
    bpjs_ketenagakerjaan_enabled: boolean;
    bpjs_jkk_enabled: boolean;
    bpjs_jkm_enabled: boolean;
    bpjs_jht_enabled: boolean;
    bpjs_jp_enabled: boolean;
    bpjs_kesehatan_default_class: 'I' | 'II' | 'III';
    private_insurance_enabled: boolean;
    private_insurance_name: string;
    private_insurance_nominal: number;
    bpjs_kesehatan_wage_cap: number;
    bpjs_jp_wage_cap: number;
    bpjs_jkk_rate: number;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Profil', href: edit() },
    { title: 'Pengaturan Payroll & Lembur', href: '/settings/payroll' },
];

export default function PayrollSettings({
    settings,
    positions = [],
    publicHolidayDates = [],
}: {
    settings: Settings;
    positions?: PositionOption[];
    publicHolidayDates?: string[];
}) {
    const defaultAnchorDate = (() => {
        const now = new Date();
        const prev = new Date(Date.UTC(now.getFullYear(), now.getMonth() - 1, 27));
        return `${prev.getUTCFullYear()}-${String(prev.getUTCMonth() + 1).padStart(2, '0')}-${String(prev.getUTCDate()).padStart(2, '0')}`;
    })();
    const form = useForm({
        ...settings,
        use_scheduled_daily_payroll: settings.use_scheduled_daily_payroll ?? false,
        working_days_type: settings.working_days_type ?? 'fixed',
        payroll_cutoff_day: settings.payroll_cutoff_day ?? 'end_of_month',
        payroll_period_start_day: settings.payroll_period_start_day ?? '',
        payroll_cutoff_anchor_date: settings.payroll_cutoff_anchor_date ?? defaultAnchorDate,
        payroll_cutoff_working_days: settings.payroll_cutoff_working_days ?? settings.active_working_days ?? 22,
        payslip_template: settings.payslip_template ?? 'default',
        daily_allowance_half_pay_enabled: settings.daily_allowance_half_pay_enabled ?? false,
        daily_allowance_late_hours: settings.daily_allowance_late_hours ?? 2,
        daily_allowance_early_hours: settings.daily_allowance_early_hours ?? 2,
        daily_allowance_half_pay_names: settings.daily_allowance_half_pay_names ?? ['Tunjangan Makan', 'Tunjangan Transport'],
        company_saving_enabled: settings.company_saving_enabled ?? false,
        company_saving_label: settings.company_saving_label ?? 'Tabungan Perusahaan',
        company_saving_employee_amount: settings.company_saving_employee_amount ?? 0,
        company_saving_company_amount: settings.company_saving_company_amount ?? 0,
        company_saving_min_balance: settings.company_saving_min_balance ?? 0,
        company_saving_disbursement_period: settings.company_saving_disbursement_period ?? 'end_of_year',
        company_saving_resign_amount: settings.company_saving_resign_amount ?? 0,
        payroll_cutoff_workweek: settings.payroll_cutoff_workweek ?? '5_days',
        payroll_cutoff_skip_holidays: settings.payroll_cutoff_skip_holidays ?? true,
        overtime_events: (settings.overtime_events ?? []).map((e) => ({
            code: e.code ?? '',
            name: e.name ?? '',
            nominal: Number(e.nominal ?? 0),
            unit: e.unit ?? 'kegiatan',
            position_ids: e.position_ids ?? [],
        })),
        overtime_fixed_rate_per_hour:
            settings.overtime_fixed_rate_per_hour ?? '',
        overtime_minute_tiers: settings.overtime_minute_tiers ?? [
            { from_minute: 10, to_minute: 30, nominal: 15000, description: 'Lembur 10-30 menit' },
            { from_minute: 31, to_minute: 60, nominal: 30000, description: 'Lembur 31-60 menit' },
            { from_minute: 61, to_minute: 90, nominal: 50000, description: 'Lembur 61-90 menit' },
        ],
        auto_deduct_leave_for_missing_checkout:
            settings.auto_deduct_leave_for_missing_checkout,
        auto_overtime_from_attendance: settings.auto_overtime_from_attendance,
        auto_overtime_min_minutes: settings.auto_overtime_min_minutes ?? 30,
        kasbon_max_salary_percentage: settings.kasbon_max_salary_percentage ?? 50,
        kasbon_limit_source: settings.kasbon_limit_source ?? 'salary_percentage',
        kasbon_max_installments: settings.kasbon_max_installments ?? 12,
    });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan Payroll & Lembur" />
            <SettingsLayout>
                <div className="space-y-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <Heading
                            variant="small"
                            title="Pengaturan Payroll"
                            description="Atur periode cut-off penggajian, perhitungan tarif lembur, BPJS, asuransi, dan kebijakan kasbon."
                        />
                        <Link
                            href="/settings/overtime"
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            Buka Halaman Khusus Lembur →
                        </Link>
                    </div>

                    <SettingsSectionNav
                        items={[
                            { id: 'payroll-period', label: 'Periode & Cut-off' },
                            { id: 'overtime-scheme', label: 'Tarif Lembur' },
                            { id: 'overtime-events', label: 'Event Lembur' },
                            { id: 'payroll-leave-rule', label: 'Potongan Cuti' },
                            { id: 'payroll-bpjs', label: 'BPJS & Asuransi' },
                            { id: 'payroll-kasbon', label: 'Kasbon' },
                        ]}
                    />

                    <form
                        className="space-y-5"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.patch('/settings/payroll', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <div
                            id="payroll-period"
                            className="scroll-mt-20 rounded-xl border bg-card p-5 shadow-sm space-y-4"
                        >
                            <div className="flex items-center gap-2 pb-2 border-b">
                                <CalendarClock className="h-5 w-5 text-primary" />
                                <div>
                                    <h3 className="font-semibold text-base">Periode Payroll & Cut-off Bulanan</h3>
                                    <p className="text-xs text-muted-foreground">
                                        Tentukan tanggal batas cut-off untuk akumulasi absensi, denda, dan lembur saat generate payroll bulanan.
                                    </p>
                                </div>
                            </div>

                            <div className="grid gap-5 grid-cols-1 md:grid-cols-2">
                                {(() => {
                                    const eomOffset = parseEndOfMonthOffset(form.data.payroll_cutoff_day);
                                    const cutoffMode = form.data.payroll_cutoff_day === 'working_days'
                                        ? 'working_days'
                                        : eomOffset !== null
                                            ? 'eom_minus'
                                            : form.data.payroll_cutoff_day === 'end_of_month' || !form.data.payroll_cutoff_day
                                                ? 'end_of_month'
                                                : 'fixed';
                                    const workingDaysOptions = {
                                        anchorDate: form.data.payroll_cutoff_anchor_date,
                                        workingDays: form.data.payroll_cutoff_working_days,
                                        workweek: form.data.payroll_cutoff_workweek,
                                        skipHolidays: form.data.payroll_cutoff_skip_holidays,
                                        holidayDates: publicHolidayDates,
                                    };
                                    const cutoffSummary = describeCutoffDay(
                                        form.data.payroll_cutoff_day,
                                        form.data.payroll_period_start_day,
                                        workingDaysOptions,
                                    );
                                    const now = new Date();
                                    const startYm = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
                                    const previewRows = previewCutoffSchedule(
                                        form.data.payroll_cutoff_day,
                                        form.data.payroll_period_start_day,
                                        startYm,
                                        6,
                                        workingDaysOptions,
                                    );

                                    return (
                                        <>
                                            <div className="space-y-2 min-w-0 w-full">
                                                <Label htmlFor="payroll_cutoff_mode">
                                                    Mode Siklus Cut-off Payroll
                                                </Label>
                                                <select
                                                    id="payroll_cutoff_mode"
                                                    className="h-9 w-full min-w-0 max-w-full rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary truncate"
                                                    value={cutoffMode}
                                                    onChange={(event) => {
                                                        const mode = event.target.value;
                                                        if (mode === 'end_of_month') {
                                                            form.setData((prev) => ({
                                                                ...prev,
                                                                payroll_cutoff_day: 'end_of_month',
                                                                payroll_period_start_day: '',
                                                            }));
                                                        } else if (mode === 'eom_minus') {
                                                            form.setData((prev) => ({
                                                                ...prev,
                                                                payroll_cutoff_day:
                                                                    parseEndOfMonthOffset(prev.payroll_cutoff_day) !== null
                                                                        ? prev.payroll_cutoff_day
                                                                        : 'eom_minus_3',
                                                                payroll_period_start_day: '',
                                                            }));
                                                        } else if (mode === 'working_days') {
                                                            form.setData((prev) => ({
                                                                ...prev,
                                                                payroll_cutoff_day: 'working_days',
                                                                payroll_period_start_day: '',
                                                                payroll_cutoff_anchor_date:
                                                                    prev.payroll_cutoff_anchor_date || defaultAnchorDate,
                                                                payroll_cutoff_working_days:
                                                                    prev.payroll_cutoff_working_days || prev.active_working_days || 22,
                                                            }));
                                                        } else {
                                                            form.setData((prev) => ({
                                                                ...prev,
                                                                payroll_cutoff_day:
                                                                    prev.payroll_cutoff_day !== 'end_of_month' &&
                                                                    prev.payroll_cutoff_day !== 'working_days' &&
                                                                    parseEndOfMonthOffset(prev.payroll_cutoff_day) === null
                                                                        ? prev.payroll_cutoff_day
                                                                        : '25',
                                                            }));
                                                        }
                                                    }}
                                                >
                                                    <option value="end_of_month">
                                                        Akhir Bulan (Tgl 1 s/d Akhir Bulan)
                                                    </option>
                                                    <option value="working_days">
                                                        Jumlah Hari Kerja Tetap (Dari Tanggal Cut-off Acuan)
                                                    </option>
                                                    <option value="eom_minus">
                                                        Dinamis Sesuai Hari Kalender (H-N Akhir Bulan, mis. 29-27 / 28-28)
                                                    </option>
                                                    <option value="fixed">
                                                        Tanggal Cut-off Tetap (Tgl 1 - 28)
                                                    </option>
                                                </select>
                                                <p className="text-xs text-muted-foreground">
                                                    {cutoffSummary.description}
                                                </p>
                                                <InputError
                                                    message={form.errors.payroll_cutoff_day}
                                                />
                                            </div>

                                            {cutoffMode === 'eom_minus' && (
                                                <div className="space-y-2 min-w-0 w-full">
                                                    <Label htmlFor="payroll_cutoff_day">
                                                        Batas Tutup Buku Sebelum Akhir Bulan
                                                    </Label>
                                                    <select
                                                        id="payroll_cutoff_day"
                                                        className="h-9 w-full min-w-0 max-w-full rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary truncate"
                                                        value={form.data.payroll_cutoff_day}
                                                        onChange={(event) =>
                                                            form.setData(
                                                                'payroll_cutoff_day',
                                                                event.target.value,
                                                            )
                                                        }
                                                    >
                                                        {Array.from({ length: 15 }, (_, index) => {
                                                            const offset = index + 1;
                                                            const value = `eom_minus_${offset}`;
                                                            const suffix =
                                                                offset === 3
                                                                    ? ' — Siklus 29-27 & 28-28'
                                                                    : '';
                                                            return (
                                                                <option key={value} value={value}>
                                                                    H-{offset} ({offset} hari sebelum akhir bulan{suffix})
                                                                </option>
                                                            );
                                                        })}
                                                    </select>
                                                    <p className="text-xs text-muted-foreground">
                                                        Contoh H-3: bulan 30 hari berakhir tgl 27 (mulai 29) &amp; bulan 31 hari berakhir tgl 28 (mulai 28/29), tanpa tanggal terlewat atau ganda.
                                                    </p>
                                                </div>
                                            )}

                                            {cutoffMode === 'working_days' && (
                                                <>
                                                    <div className="space-y-2 min-w-0 w-full">
                                                        <Label htmlFor="payroll_cutoff_anchor_date">
                                                            Tanggal Cut-off Acuan (Stop Absensi Terakhir)
                                                        </Label>
                                                        <Input
                                                            id="payroll_cutoff_anchor_date"
                                                            type="date"
                                                            className="w-full"
                                                            value={form.data.payroll_cutoff_anchor_date ?? ''}
                                                            onChange={(event) =>
                                                                form.setData(
                                                                    'payroll_cutoff_anchor_date',
                                                                    event.target.value,
                                                                )
                                                            }
                                                        />
                                                        <p className="text-xs text-muted-foreground">
                                                            Misal pilih 27 Nov 2026: periode Des 2026 otomatis dimulai 28 Nov 2026 dan dihitung sebanyak target hari kerja.
                                                        </p>
                                                        <InputError
                                                            message={form.errors.payroll_cutoff_anchor_date}
                                                        />
                                                    </div>

                                                    <div className="space-y-2 min-w-0 w-full">
                                                        <Label htmlFor="payroll_cutoff_working_days">
                                                            Target Hari Kerja per Periode
                                                        </Label>
                                                        <div className="relative">
                                                            <Input
                                                                id="payroll_cutoff_working_days"
                                                                type="number"
                                                                min="1"
                                                                max="31"
                                                                className="w-full pr-20"
                                                                value={form.data.payroll_cutoff_working_days ?? 22}
                                                                onChange={(event) =>
                                                                    form.setData(
                                                                        'payroll_cutoff_working_days',
                                                                        Number(event.target.value),
                                                                    )
                                                                }
                                                            />
                                                            <span className="pointer-events-none absolute right-3 top-2.5 text-xs text-muted-foreground font-medium">
                                                                hari kerja
                                                            </span>
                                                        </div>
                                                        <p className="text-xs text-muted-foreground">
                                                            Jumlah hari kerja aktif yang selalu tetap di setiap bulan (akhir pekan &amp; libur dilewati).
                                                        </p>
                                                        <InputError
                                                            message={form.errors.payroll_cutoff_working_days}
                                                        />
                                                    </div>

                                                    <div className="space-y-2 min-w-0 w-full">
                                                        <Label htmlFor="payroll_cutoff_workweek">
                                                            Pola Hari Kerja Cut-off
                                                        </Label>
                                                        <select
                                                            id="payroll_cutoff_workweek"
                                                            className="h-9 w-full min-w-0 max-w-full rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary truncate"
                                                            value={form.data.payroll_cutoff_workweek ?? '5_days'}
                                                            onChange={(event) =>
                                                                form.setData(
                                                                    'payroll_cutoff_workweek',
                                                                    event.target.value as '5_days' | '6_days',
                                                                )
                                                            }
                                                        >
                                                            <option value="5_days">
                                                                5 Hari Kerja (Senin - Jumat)
                                                            </option>
                                                            <option value="6_days">
                                                                6 Hari Kerja (Senin - Sabtu)
                                                            </option>
                                                        </select>
                                                        <label className="mt-2 flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                                                            <input
                                                                id="payroll_cutoff_skip_holidays"
                                                                type="checkbox"
                                                                checked={Boolean(form.data.payroll_cutoff_skip_holidays)}
                                                                onChange={(event) =>
                                                                    form.setData(
                                                                        'payroll_cutoff_skip_holidays',
                                                                        event.target.checked,
                                                                    )
                                                                }
                                                                className="size-4 rounded border-input accent-primary"
                                                            />
                                                            <span>
                                                                Lewati hari libur nasional/kalender kerja saat menghitung hari kerja
                                                            </span>
                                                        </label>
                                                        <InputError
                                                            message={form.errors.payroll_cutoff_workweek}
                                                        />
                                                    </div>
                                                </>
                                            )}

                                            {cutoffMode === 'fixed' && (
                                                <>
                                                    <div className="space-y-2 min-w-0 w-full">
                                                        <Label htmlFor="payroll_cutoff_day">
                                                            Tanggal Cut-off Payroll (Akhir Periode)
                                                        </Label>
                                                        <select
                                                            id="payroll_cutoff_day"
                                                            className="h-9 w-full min-w-0 max-w-full rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary truncate"
                                                            value={form.data.payroll_cutoff_day}
                                                            onChange={(event) =>
                                                                form.setData(
                                                                    'payroll_cutoff_day',
                                                                    event.target.value,
                                                                )
                                                            }
                                                        >
                                                            {Array.from({ length: 28 }, (_, index) => {
                                                                const day = index + 1;
                                                                const startDay = day + 1;
                                                                return (
                                                                    <option
                                                                        key={day}
                                                                        value={String(day)}
                                                                    >
                                                                        Tanggal {day} (Default: Tgl {startDay} - {day})
                                                                    </option>
                                                                );
                                                            })}
                                                        </select>
                                                    </div>

                                                    <div className="space-y-2 min-w-0 w-full">
                                                        <Label htmlFor="payroll_period_start_day">
                                                            Tanggal Mulai Periode (Opsional)
                                                        </Label>
                                                        <select
                                                            id="payroll_period_start_day"
                                                            className="h-9 w-full min-w-0 max-w-full rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary truncate"
                                                            value={form.data.payroll_period_start_day ?? ''}
                                                            onChange={(event) =>
                                                                form.setData(
                                                                    'payroll_period_start_day',
                                                                    event.target.value,
                                                                )
                                                            }
                                                        >
                                                            <option value="">
                                                                Otomatis (Tgl{' '}
                                                                {Number(form.data.payroll_cutoff_day) + 1}{' '}
                                                                bulan sebelumnya)
                                                            </option>
                                                            {Array.from({ length: 31 }, (_, index) => {
                                                                const day = index + 1;
                                                                return (
                                                                    <option key={day} value={String(day)}>
                                                                        Tanggal {day} bulan sebelumnya
                                                                    </option>
                                                                );
                                                            })}
                                                        </select>
                                                        <p className="text-xs text-muted-foreground">
                                                            Kosongkan agar otomatis dimulai sehari setelah tanggal cut-off bulan sebelumnya.
                                                        </p>
                                                        <InputError
                                                            message={form.errors.payroll_period_start_day}
                                                        />
                                                    </div>
                                                </>
                                            )}

                                            <div className="col-span-1 md:col-span-2 rounded-lg border bg-blue-50/60 dark:bg-blue-950/20 border-blue-200 dark:border-blue-900/50 p-3.5 text-xs text-blue-900 dark:text-blue-200 space-y-2">
                                                <p className="font-semibold">
                                                    Simulasi Rentang Cut-off ({cutoffSummary.shortLabel}):
                                                </p>
                                                <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">
                                                    {previewRows.map((row) => (
                                                        <div
                                                            key={row.periodLabel}
                                                            className="flex items-center justify-between gap-2 rounded-md border border-blue-200/80 dark:border-blue-800/60 bg-white/80 dark:bg-slate-900/60 px-2.5 py-1.5"
                                                        >
                                                            <div>
                                                                <p className="font-semibold text-foreground">
                                                                    {row.periodLabel}
                                                                </p>
                                                                <p className="text-[11px] text-muted-foreground">
                                                                    {row.startLabel} – {row.endLabel}
                                                                </p>
                                                            </div>
                                                            <span className="rounded bg-blue-100 dark:bg-blue-900/60 px-1.5 py-0.5 text-[10px] font-semibold text-blue-800 dark:text-blue-200 shrink-0">
                                                                {row.workingDays
                                                                    ? `${row.workingDays} hk · ${row.days} hr`
                                                                    : `${row.days} hr`}
                                                            </span>
                                                        </div>
                                                    ))}
                                                </div>
                                            </div>
                                        </>
                                    );
                                })()}

                                <div className="space-y-2 rounded-md border bg-muted/20 p-4 md:col-span-2">
                                    <label className="flex min-h-11 cursor-pointer items-start gap-3 text-sm">
                                        <input type="checkbox" className="mt-1 size-4" checked={form.data.use_scheduled_daily_payroll} onChange={(event) => form.setData((previous) => ({...previous, use_scheduled_daily_payroll: event.target.checked, ...(event.target.checked ? { active_working_days: 26, working_days_type: 'fixed' as const } : {})}))} />
                                        <span><span className="font-semibold">Skema gaji sesuai jadwal — maksimal 26 hari</span><span className="mt-1 block text-muted-foreground">OFF, alpha, dan unpaid tidak dibayar; cuti berbayar tetap mendapat gapok. Lengkapi jadwal kerja periode tersebut. Tarif lembur = gapok ÷ 26 ÷ 7 dibulatkan naik ke Rp500, kelipatan 30 menit dibulatkan turun, maksimal 3 jam/hari. Override tarif per karyawan tetap dipakai bila aktif. Tambahan hari libur nasional masuk bonus.</span></span>
                                    </label>
                                </div>
                                <div className="space-y-2 min-w-0 w-full">
                                    <Label htmlFor="working_days_type">
                                        Metode Hari Kerja Aktif
                                    </Label>
                                    <select
                                        id="working_days_type"
                                        disabled={form.data.use_scheduled_daily_payroll}
                                        className="h-9 w-full min-w-0 max-w-full rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary truncate"
                                        value={form.data.working_days_type}
                                        onChange={(event) =>
                                            form.setData(
                                                'working_days_type',
                                                event.target.value as 'fixed' | '5_days' | '6_days' | 'shift_count',
                                            )
                                        }
                                    >
                                        <option value="fixed">
                                            Tetap / Manual (Sesuai Angka Hari Kerja)
                                        </option>
                                        <option value="5_days">
                                            5 Hari Kerja (Senin - Jumat Dinamis)
                                        </option>
                                        <option value="6_days">
                                            6 Hari Kerja (Senin - Sabtu Dinamis)
                                        </option>
                                        <option value="shift_count">
                                            Jumlah Shift (Sesuai Jadwal Shift Karyawan)
                                        </option>
                                    </select>
                                    <p className="text-xs text-muted-foreground">
                                        {form.data.working_days_type === '5_days'
                                            ? 'Dihitung otomatis mengikuti jumlah hari Senin s/d Jumat pada periode payroll berjalan.'
                                            : form.data.working_days_type === '6_days'
                                              ? 'Dihitung otomatis mengikuti jumlah hari Senin s/d Sabtu pada periode payroll berjalan.'
                                              : form.data.working_days_type === 'shift_count'
                                                ? 'Dihitung dinamis dari total shift aktif terjadwal masing-masing karyawan pada periode payroll.'
                                                : 'Menggunakan nilai angka hari kerja aktif tetap di bawah sebagai pembagi.'}
                                    </p>
                                    <InputError
                                        message={form.errors.working_days_type}
                                    />
                                </div>

                                <div className="space-y-2 min-w-0 w-full">
                                    <Label htmlFor="payslip_template">
                                        Model / Template Slip Gaji
                                    </Label>
                                    <select
                                        id="payslip_template"
                                        className="block h-10 w-full rounded-md border bg-background px-3 text-sm"
                                        value={form.data.payslip_template ?? 'default'}
                                        onChange={(event) =>
                                            form.setData(
                                                'payslip_template',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        <option value="default">
                                            Standar (A5 Ringkas)
                                        </option>
                                        <option value="corporate">
                                            Corporate / Lengkap (A4)
                                        </option>
                                    </select>
                                </div>

                                <div className="space-y-3 rounded-lg border p-4">
                                    <label className="flex items-center gap-3 text-sm font-medium">
                                        <input type="checkbox" checked={form.data.daily_allowance_half_pay_enabled} onChange={(event) => form.setData('daily_allowance_half_pay_enabled', event.target.checked)} />
                                        Potongan setengah hari: gapok, makan dan transport
                                    </label>
                                    <p className="text-sm text-muted-foreground">Jika terlambat atau pulang awal melebihi batas, gapok dipotong sebesar gaji pokok bulanan ÷ hari kerja aktif ÷ 2. Makan dan transport harian masing-masing dipotong 50% sebagai potongan tambahan. Penghasilan tetap penuh. Dua pelanggaran pada tanggal yang sama dihitung sekali, menggantikan denda terlambat/pulang awal hari tersebut.</p>
                                    {form.data.daily_allowance_half_pay_enabled && (
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            <label className="grid gap-2 text-sm">Terlambat di atas (jam)
                                                <Input type="number" min="0" max="24" step="0.25" value={form.data.daily_allowance_late_hours} onChange={(event) => form.setData('daily_allowance_late_hours', Number(event.target.value))} />
                                            </label>
                                            <label className="grid gap-2 text-sm">Pulang awal di atas (jam)
                                                <Input type="number" min="0" max="24" step="0.25" value={form.data.daily_allowance_early_hours} onChange={(event) => form.setData('daily_allowance_early_hours', Number(event.target.value))} />
                                            </label>
                                            {[0, 1].map((index) => (
                                                <label key={index} className="grid gap-2 text-sm">Nama tunjangan {index === 0 ? 'makan' : 'transport'}
                                                    <Input required value={form.data.daily_allowance_half_pay_names[index] ?? ''} onChange={(event) => { const names = [...form.data.daily_allowance_half_pay_names]; names[index] = event.target.value; form.setData('daily_allowance_half_pay_names', names); }} />
                                                </label>
                                            ))}
                                            <p className="text-xs text-muted-foreground sm:col-span-2">Isi nama sesuai komponen tunjangan harian karyawan. Tunjangan bulanan dan komponen lain tidak terpengaruh.</p>
                                        </div>
                                    )}
                                </div>
                                <div className="space-y-3 rounded-lg border p-4">
                                    <label className="flex cursor-pointer items-start gap-3">
                                        <input
                                            type="checkbox"
                                            className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                            checked={Boolean(
                                                form.data.company_saving_enabled,
                                            )}
                                            onChange={(e) =>
                                                form.setData(
                                                    'company_saving_enabled',
                                                    e.target.checked,
                                                )
                                            }
                                        />
                                        <div>
                                            <p className="text-sm font-medium">
                                                Tabungan Perusahaan (Opsional)
                                            </p>
                                            <p className="text-xs text-muted-foreground">
                                                Potong gaji karyawan untuk tabungan dan tambahkan kontribusi benefit dari perusahaan setiap bulan.
                                            </p>
                                        </div>
                                    </label>
                                    {form.data.company_saving_enabled && (
                                        <div className="grid grid-cols-1 gap-3 pt-1 sm:grid-cols-2">
                                            <div className="space-y-1.5 sm:col-span-2">
                                                <Label htmlFor="company_saving_label">
                                                    Nama / Label Tabungan
                                                </Label>
                                                <Input
                                                    id="company_saving_label"
                                                    type="text"
                                                    placeholder="Tabungan Perusahaan"
                                                    value={
                                                        form.data.company_saving_label ??
                                                        'Tabungan Perusahaan'
                                                    }
                                                    onChange={(e) =>
                                                        form.setData(
                                                            'company_saving_label',
                                                            e.target.value,
                                                        )
                                                    }
                                                />
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="company_saving_employee_amount">
                                                    Potongan Karyawan (Rp)
                                                </Label>
                                                <Input
                                                    id="company_saving_employee_amount"
                                                    type="text"
                                                    inputMode="numeric"
                                                    placeholder="0"
                                                    value={
                                                        !form.data.company_saving_employee_amount
                                                            ? ''
                                                            : Number(
                                                                  form.data.company_saving_employee_amount,
                                                              ).toLocaleString('id-ID')
                                                    }
                                                    onChange={(e) => {
                                                        const raw = e.target.value.replace(/\D/g, '');
                                                        form.setData(
                                                            'company_saving_employee_amount',
                                                            raw ? Number(raw) : 0,
                                                        );
                                                    }}
                                                />
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="company_saving_company_amount">
                                                    Benefit Perusahaan (Rp)
                                                </Label>
                                                <Input
                                                    id="company_saving_company_amount"
                                                    type="text"
                                                    inputMode="numeric"
                                                    placeholder="0"
                                                    value={
                                                        !form.data.company_saving_company_amount
                                                            ? ''
                                                            : Number(
                                                                  form.data.company_saving_company_amount,
                                                              ).toLocaleString('id-ID')
                                                    }
                                                    onChange={(e) => {
                                                        const raw = e.target.value.replace(/\D/g, '');
                                                        form.setData(
                                                            'company_saving_company_amount',
                                                            raw ? Number(raw) : 0,
                                                        );
                                                    }}
                                                />
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="company_saving_min_balance">
                                                    Minimum Saldo Mengendap (Rp)
                                                </Label>
                                                <Input
                                                    id="company_saving_min_balance"
                                                    type="text"
                                                    inputMode="numeric"
                                                    placeholder="0"
                                                    value={
                                                        !form.data.company_saving_min_balance
                                                            ? ''
                                                            : Number(
                                                                  form.data.company_saving_min_balance,
                                                              ).toLocaleString('id-ID')
                                                    }
                                                    onChange={(e) => {
                                                        const raw = e.target.value.replace(/\D/g, '');
                                                        form.setData(
                                                            'company_saving_min_balance',
                                                            raw ? Number(raw) : 0,
                                                        );
                                                    }}
                                                />
                                            </div>
                                            <div className="space-y-1.5">
                                                <Label htmlFor="company_saving_disbursement_period">
                                                    Periode Tabungan Dicairkan
                                                </Label>
                                                <select
                                                    id="company_saving_disbursement_period"
                                                    className="block h-10 w-full rounded-md border bg-background px-3 text-sm"
                                                    value={
                                                        form.data.company_saving_disbursement_period ??
                                                        'end_of_year'
                                                    }
                                                    onChange={(e) =>
                                                        form.setData(
                                                            'company_saving_disbursement_period',
                                                            e.target.value,
                                                        )
                                                    }
                                                >
                                                    <option value="end_of_year">
                                                        Setiap Akhir Tahun
                                                    </option>
                                                    <option value="12_months">
                                                        Per 12 Bulan
                                                    </option>
                                                    <option value="6_months">
                                                        Per 6 Bulan
                                                    </option>
                                                    <option value="resign">
                                                        Saat Resign
                                                    </option>
                                                </select>
                                            </div>
                                            <div className="space-y-1.5 sm:col-span-2">
                                                <Label htmlFor="company_saving_resign_amount">
                                                    Nominal Dicairkan Jika Resign (Rp)
                                                </Label>
                                                <Input
                                                    id="company_saving_resign_amount"
                                                    type="text"
                                                    inputMode="numeric"
                                                    placeholder="0"
                                                    value={
                                                        !form.data.company_saving_resign_amount
                                                            ? ''
                                                            : Number(
                                                                  form.data.company_saving_resign_amount,
                                                              ).toLocaleString('id-ID')
                                                    }
                                                    onChange={(e) => {
                                                        const raw = e.target.value.replace(/\D/g, '');
                                                        form.setData(
                                                            'company_saving_resign_amount',
                                                            raw ? Number(raw) : 0,
                                                        );
                                                    }}
                                                />
                                            </div>
                                        </div>
                                    )}
                                </div>

                                <div className="space-y-2 min-w-0 w-full">
                                    <Label htmlFor="active_working_days">
                                        {form.data.working_days_type === 'fixed'
                                            ? 'Hari Kerja Aktif Standar'
                                            : 'Hari Kerja Cadangan (Fallback)'}
                                    </Label>
                                    <div className="relative">
                                        <Input
                                            id="active_working_days"
                                            disabled={form.data.use_scheduled_daily_payroll}
                                            type="number"
                                            min="1"
                                            max="31"
                                            className="w-full pr-14"
                                            value={form.data.active_working_days}
                                            onChange={(event) =>
                                                form.setData(
                                                    'active_working_days',
                                                    Number(event.target.value),
                                                )
                                            }
                                        />
                                        <span className="pointer-events-none absolute right-3 top-2.5 text-xs text-muted-foreground font-medium">
                                            hari
                                        </span>
                                    </div>
                                    <p className="text-xs text-muted-foreground">
                                        {form.data.working_days_type === 'fixed'
                                            ? 'Default 22 hari. Digunakan sebagai pembagi perhitungan denda prorata dan potongan cuti tanpa gaji.'
                                            : 'Digunakan sebagai nilai cadangan apabila jadwal shift belum dibuat atau bernilai 0.'}
                                    </p>
                                    <InputError
                                        message={form.errors.active_working_days}
                                    />
                                </div>
                            </div>
                        </div>

                        <OvertimeSettingsSections
                            form={form}
                            positions={positions}
                        />

                        <div
                            id="payroll-leave-rule"
                            className="scroll-mt-20 rounded-xl border bg-card p-5 shadow-xs space-y-3"
                        >
                            <div>
                                <h3 className="text-sm font-semibold text-foreground">
                                    Kebijakan Potongan Kehadiran &amp; Cuti
                                </h3>
                                <p className="text-xs text-muted-foreground">
                                    Penyesuaian saldo cuti jika karyawan lupa
                                    melakukan absensi pulang.
                                </p>
                            </div>
                            <label className="flex cursor-pointer items-start gap-3 rounded-lg border bg-muted/30 p-4">
                                <input
                                    type="hidden"
                                    name="auto_deduct_leave_for_missing_checkout"
                                    value={
                                        form.data
                                            .auto_deduct_leave_for_missing_checkout
                                            ? '1'
                                            : '0'
                                    }
                                />
                                <input
                                    id="auto_deduct_leave_for_missing_checkout"
                                    type="checkbox"
                                    checked={
                                        form.data
                                            .auto_deduct_leave_for_missing_checkout
                                    }
                                    onChange={(event) =>
                                        form.setData(
                                            'auto_deduct_leave_for_missing_checkout',
                                            event.target.checked,
                                        )
                                    }
                                    className="mt-0.5 size-4 rounded border-input accent-primary"
                                />
                                <span>
                                    <span className="block text-sm font-medium">
                                        Potong saldo cuti bila lupa absen pulang
                                    </span>
                                    <span className="mt-1 block text-xs text-muted-foreground">
                                        Dijalankan saat Sync Kehadiran atau
                                        sinkronisasi otomatis malam hari.
                                    </span>
                                </span>
                            </label>
                        </div>

                        <div
                            id="payroll-bpjs"
                            className="scroll-mt-20 rounded-lg border bg-card p-5 space-y-6"
                        >
                            <div>
                                <h3 className="text-base font-medium">Pengaturan BPJS & Asuransi Perusahaan</h3>
                                <p className="text-xs text-muted-foreground">
                                    Konfigurasi program BPJS Kesehatan, BPJS Ketenagakerjaan (JKK, JKM, JHT, JP), dan Asuransi Swasta Tambahan.
                                </p>
                            </div>

                            {/* BPJS Kesehatan Section */}
                            <div className="rounded-md border p-4 space-y-4 bg-slate-50/50">
                                <label className="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        checked={form.data.bpjs_kesehatan_enabled}
                                        onChange={(event) =>
                                            form.setData('bpjs_kesehatan_enabled', event.target.checked)
                                        }
                                        className="mt-0.5 size-4 rounded border-input accent-primary"
                                    />
                                    <span>
                                        <span className="block text-sm font-medium">
                                            Aktifkan BPJS Kesehatan
                                        </span>
                                        <span className="mt-1 block text-xs text-muted-foreground">
                                            Total 5% (4% Perusahaan, 1% Karyawan) dengan batas maksimal upah.
                                        </span>
                                    </span>
                                </label>

                                {form.data.bpjs_kesehatan_enabled && (
                                    <div className="grid gap-4 sm:grid-cols-2 pt-2 border-t">
                                        <div className="grid gap-2">
                                            <Label htmlFor="bpjs_kesehatan_default_class">Kategori Kelas Default BPJS Kesehatan</Label>
                                            <select
                                                id="bpjs_kesehatan_default_class"
                                                value={form.data.bpjs_kesehatan_default_class}
                                                onChange={(e) =>
                                                    form.setData('bpjs_kesehatan_default_class', e.target.value as 'I' | 'II' | 'III')
                                                }
                                                className="h-9 w-full rounded-md border border-input bg-transparent px-3 py-1 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                            >
                                                <option value="I">Kelas I (Satu)</option>
                                                <option value="II">Kelas II (Dua)</option>
                                                <option value="III">Kelas III (Tiga)</option>
                                            </select>
                                            <p className="text-xs text-muted-foreground">
                                                Dapat disesuaikan secara spesifik pada masing-masing data karyawan.
                                            </p>
                                            <InputError message={form.errors.bpjs_kesehatan_default_class} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="bpjs_kesehatan_wage_cap">Batas Maksimal Upah BPJS Kesehatan (Rp)</Label>
                                            <Input
                                                id="bpjs_kesehatan_wage_cap"
                                                type="number"
                                                min="0"
                                                value={form.data.bpjs_kesehatan_wage_cap}
                                                onChange={(event) =>
                                                    form.setData('bpjs_kesehatan_wage_cap', Number(event.target.value))
                                                }
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                Default batas atas: Rp 12.000.000
                                            </p>
                                            <InputError message={form.errors.bpjs_kesehatan_wage_cap} />
                                        </div>
                                    </div>
                                )}
                            </div>

                            {/* BPJS Ketenagakerjaan Section */}
                            <div className="rounded-md border p-4 space-y-4 bg-slate-50/50">
                                <label className="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        checked={form.data.bpjs_ketenagakerjaan_enabled}
                                        onChange={(event) =>
                                            form.setData('bpjs_ketenagakerjaan_enabled', event.target.checked)
                                        }
                                        className="mt-0.5 size-4 rounded border-input accent-primary"
                                    />
                                    <span>
                                        <span className="block text-sm font-medium">
                                            Aktifkan BPJS Ketenagakerjaan
                                        </span>
                                        <span className="mt-1 block text-xs text-muted-foreground">
                                            Pilih program perlindungan jaminan sosial yang dijalankan untuk karyawan.
                                        </span>
                                    </span>
                                </label>

                                {form.data.bpjs_ketenagakerjaan_enabled && (
                                    <div className="space-y-4 pt-2 border-t">
                                        <div className="grid gap-3 grid-cols-1 sm:grid-cols-2 xl:grid-cols-4">
                                            <label className="flex items-start gap-2.5 rounded-lg border bg-white p-3">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.bpjs_jkk_enabled}
                                                    onChange={(e) =>
                                                        form.setData('bpjs_jkk_enabled', e.target.checked)
                                                    }
                                                    className="mt-0.5 size-4 rounded border-input accent-primary"
                                                />
                                                <div>
                                                    <span className="text-xs font-semibold block text-slate-900">JKK</span>
                                                    <span className="text-[11px] text-muted-foreground block">
                                                        Jaminan Kecelakaan Kerja ({form.data.bpjs_jkk_rate}%)
                                                    </span>
                                                </div>
                                            </label>

                                            <label className="flex items-start gap-2.5 rounded-lg border bg-white p-3">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.bpjs_jkm_enabled}
                                                    onChange={(e) =>
                                                        form.setData('bpjs_jkm_enabled', e.target.checked)
                                                    }
                                                    className="mt-0.5 size-4 rounded border-input accent-primary"
                                                />
                                                <div>
                                                    <span className="text-xs font-semibold block text-slate-900">JKM</span>
                                                    <span className="text-[11px] text-muted-foreground block">
                                                        Jaminan Kematian (0.3% Perusahaan)
                                                    </span>
                                                </div>
                                            </label>

                                            <label className="flex items-start gap-2.5 rounded-lg border bg-white p-3">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.bpjs_jht_enabled}
                                                    onChange={(e) =>
                                                        form.setData('bpjs_jht_enabled', e.target.checked)
                                                    }
                                                    className="mt-0.5 size-4 rounded border-input accent-primary"
                                                />
                                                <div>
                                                    <span className="text-xs font-semibold block text-slate-900">JHT</span>
                                                    <span className="text-[11px] text-muted-foreground block">
                                                        Jaminan Hari Tua (3.7% + 2%)
                                                    </span>
                                                </div>
                                            </label>

                                            <label className="flex items-start gap-2.5 rounded-lg border bg-white p-3">
                                                <input
                                                    type="checkbox"
                                                    checked={form.data.bpjs_jp_enabled}
                                                    onChange={(e) =>
                                                        form.setData('bpjs_jp_enabled', e.target.checked)
                                                    }
                                                    className="mt-0.5 size-4 rounded border-input accent-primary"
                                                />
                                                <div>
                                                    <span className="text-xs font-semibold block text-slate-900">JP</span>
                                                    <span className="text-[11px] text-muted-foreground block">
                                                        Jaminan Pensiun (2% + 1%)
                                                    </span>
                                                </div>
                                            </label>
                                        </div>

                                        <div className="grid gap-4 sm:grid-cols-2">
                                            <div className="grid gap-2">
                                                <Label htmlFor="bpjs_jkk_rate">Tarif Iuran JKK Perusahaan (%)</Label>
                                                <Input
                                                    id="bpjs_jkk_rate"
                                                    type="number"
                                                    step="0.001"
                                                    min="0"
                                                    value={form.data.bpjs_jkk_rate}
                                                    onChange={(event) =>
                                                        form.setData('bpjs_jkk_rate', Number(event.target.value))
                                                    }
                                                />
                                                <p className="text-xs text-muted-foreground">
                                                    Standar tingkat risiko sangat rendah: 0.24%
                                                </p>
                                                <InputError message={form.errors.bpjs_jkk_rate} />
                                            </div>

                                            <div className="grid gap-2">
                                                <Label htmlFor="bpjs_jp_wage_cap">Batas Maksimal Upah JP (Rp)</Label>
                                                <Input
                                                    id="bpjs_jp_wage_cap"
                                                    type="text"
                                                    inputMode="numeric"
                                                    placeholder="0"
                                                    value={
                                                        !form.data.bpjs_jp_wage_cap
                                                            ? ''
                                                            : Number(
                                                                  form.data.bpjs_jp_wage_cap,
                                                              ).toLocaleString('id-ID')
                                                    }
                                                    onChange={(event) => {
                                                        const raw = event.target.value.replace(/\D/g, '');
                                                        form.setData(
                                                            'bpjs_jp_wage_cap',
                                                            raw ? Number(raw) : 0,
                                                        );
                                                    }}
                                                />
                                                <p className="text-xs text-muted-foreground">
                                                    Default batas atas JP (2026): Rp 11.086.300
                                                </p>
                                                <InputError message={form.errors.bpjs_jp_wage_cap} />
                                            </div>
                                        </div>
                                    </div>
                                )}
                            </div>

                            {/* Asuransi Swasta Tambahan */}
                            <div className="rounded-md border p-4 space-y-4 bg-slate-50/50">
                                <label className="flex items-start gap-3">
                                    <input
                                        type="checkbox"
                                        checked={form.data.private_insurance_enabled}
                                        onChange={(event) =>
                                            form.setData('private_insurance_enabled', event.target.checked)
                                        }
                                        className="mt-0.5 size-4 rounded border-input accent-primary"
                                    />
                                    <span>
                                        <span className="block text-sm font-medium">
                                            Gunakan Asuransi Swasta Tambahan
                                        </span>
                                        <span className="mt-1 block text-xs text-muted-foreground">
                                            Aktifkan jika perusahaan menyediakan atau memfasilitasi asuransi kesehatan swasta tambahan (misal: Prudential, Allianz, AXA, Sinarmas, dll).
                                        </span>
                                    </span>
                                </label>

                                {form.data.private_insurance_enabled && (
                                    <div className="grid gap-4 sm:grid-cols-2 pt-2 border-t">
                                        <div className="grid gap-2">
                                            <Label htmlFor="private_insurance_name">Nama Program Asuransi Swasta</Label>
                                            <Input
                                                id="private_insurance_name"
                                                type="text"
                                                placeholder="Contoh: Asuransi Prudential / Allianz"
                                                value={form.data.private_insurance_name}
                                                onChange={(event) =>
                                                    form.setData('private_insurance_name', event.target.value)
                                                }
                                            />
                                            <InputError message={form.errors.private_insurance_name} />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="private_insurance_nominal">Nominal Iuran / Premi Default per Karyawan (Rp)</Label>
                                            <Input
                                                id="private_insurance_nominal"
                                                type="number"
                                                min="0"
                                                placeholder="0"
                                                value={form.data.private_insurance_nominal}
                                                onChange={(event) =>
                                                    form.setData('private_insurance_nominal', Number(event.target.value))
                                                }
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                Nominal ini juga dapat disesuaikan per individu pada formulir data karyawan.
                                            </p>
                                            <InputError message={form.errors.private_insurance_nominal} />
                                        </div>
                                    </div>
                                )}
                            </div>
                        </div>

                        <div
                            id="payroll-kasbon"
                            className="scroll-mt-20 space-y-4 rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs"
                        >
                            <div>
                                <h3 className="text-sm font-semibold text-slate-900">
                                    Pengaturan Batas &amp; Cicilan Kasbon
                                </h3>
                                <p className="mt-0.5 text-xs text-slate-500">
                                    Tentukan maksimal nominal kasbon berdasarkan persentase gaji dan maksimal cicilan (berapa kali bayar).
                                </p>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                {form.data.company_saving_enabled && (
                                    <div className="grid gap-2 sm:col-span-2">
                                        <Label htmlFor="kasbon_limit_source">
                                            Basis Maksimal Penarikan Kasbon
                                        </Label>
                                        <Select
                                            value={form.data.kasbon_limit_source}
                                            onValueChange={(value) =>
                                                form.setData(
                                                    'kasbon_limit_source',
                                                    value as 'salary_percentage' | 'company_saving',
                                                )
                                            }
                                        >
                                            <SelectTrigger id="kasbon_limit_source">
                                                <SelectValue placeholder="Pilih basis batas kasbon" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="salary_percentage">
                                                    Persentase dari Gaji Pokok
                                                </SelectItem>
                                                <SelectItem value="company_saving">
                                                    Saldo {form.data.company_saving_label || 'Tabungan Perusahaan'}
                                                </SelectItem>
                                            </SelectContent>
                                        </Select>
                                        <p className="text-xs text-muted-foreground">
                                            {form.data.kasbon_limit_source === 'company_saving'
                                                ? `Maksimal penarikan kasbon karyawan mengikuti saldo ${form.data.company_saving_label || 'tabungan perusahaan'} masing-masing karyawan.`
                                                : 'Maksimal penarikan kasbon dihitung berdasarkan persentase dari gaji pokok karyawan.'}
                                        </p>
                                        <InputError
                                            message={form.errors.kasbon_limit_source}
                                        />
                                    </div>
                                )}
                                <div className="grid gap-2">
                                    <Label htmlFor="kasbon_max_salary_percentage">
                                        Maksimal Pengajuan dari Nominal Gaji (%)
                                    </Label>
                                    <Input
                                        id="kasbon_max_salary_percentage"
                                        type="number"
                                        min="1"
                                        disabled={
                                            form.data.company_saving_enabled &&
                                            form.data.kasbon_limit_source === 'company_saving'
                                        }
                                        value={form.data.kasbon_max_salary_percentage}
                                        onChange={(event) =>
                                            form.setData(
                                                'kasbon_max_salary_percentage',
                                                Number(event.target.value),
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        {form.data.company_saving_enabled &&
                                        form.data.kasbon_limit_source === 'company_saving'
                                            ? `Tidak aktif karena basis batas mengikuti saldo ${form.data.company_saving_label || 'tabungan perusahaan'}.`
                                            : 'Default: 50% dari gaji pokok per periode.'}
                                    </p>
                                    <InputError
                                        message={form.errors.kasbon_max_salary_percentage}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="kasbon_max_installments">
                                        Maksimal Berapa Kali Bayar (Cicilan)
                                    </Label>
                                    <Input
                                        id="kasbon_max_installments"
                                        type="number"
                                        min="1"
                                        max="60"
                                        value={form.data.kasbon_max_installments}
                                        onChange={(event) =>
                                            form.setData(
                                                'kasbon_max_installments',
                                                Number(event.target.value),
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Jumlah maksimal cicilan bulanan yang diizinkan (default: 12 kali).
                                    </p>
                                    <InputError
                                        message={form.errors.kasbon_max_installments}
                                    />
                                </div>
                            </div>
                        </div>

                        <Button disabled={form.processing}>
                            Simpan Pengaturan
                        </Button>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
