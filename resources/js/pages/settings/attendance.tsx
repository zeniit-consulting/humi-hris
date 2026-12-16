import { Head, Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, Clock, RotateCcw, ShieldAlert } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import {
    appendPenaltyTierRow,
    MinutePenaltyRuleSection,
    removePenaltyTierRow,
    updatePenaltyTierRow,
} from '@/components/hris/minute-penalty-rule-section';
import type {
    LatePenaltyTier,
    PenaltyTier,
} from '@/components/hris/minute-penalty-rule-section';
import InputError from '@/components/input-error';
import { SettingsSectionNav } from '@/components/settings/settings-section-nav';
import { Button } from '@/components/ui/button';
import { DateRangePicker } from '@/components/ui/date-range-picker';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SearchableSelect from '@/components/ui/searchable-select';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { describeCutoffDay } from '@/lib/payroll-cutoff';
import { edit } from '@/routes/profile';
import type { BreadcrumbItem } from '@/types';

export type { LatePenaltyTier, PenaltyTier };

export type EmployeeOption = {
    id: number;
    label: string;
};

type Settings = {
    missing_clock_out_request_days: number;
    require_face_recognition?: boolean;
    require_attendance_photo?: boolean;
    backup_attendance_enabled?: boolean;
    break_tracking_enabled?: boolean;
    attendance_revision_cutoff_day: string;
    payroll_cutoff_day?: string;
    payroll_cutoff_anchor_date?: string | null;
    payroll_cutoff_working_days?: number;
    payroll_cutoff_workweek?: '5_days' | '6_days';
    payroll_cutoff_skip_holidays?: boolean;
    late_penalty_enabled?: boolean;
    late_tolerance_minutes: number;
    late_penalty_type: 'tiered' | 'progressive';
    late_penalty_tiers?: PenaltyTier[];
    late_base_penalty_minutes?: number;
    late_base_penalty_amount?: number;
    late_incremental_penalty_amount?: number;
    late_incremental_unit_minutes?: number;
    early_leave_penalty_enabled?: boolean;
    early_leave_tolerance_minutes: number;
    early_leave_penalty_type: 'tiered' | 'progressive';
    early_leave_penalty_tiers?: PenaltyTier[];
    early_leave_base_penalty_minutes?: number;
    early_leave_base_penalty_amount?: number;
    early_leave_incremental_penalty_amount?: number;
    early_leave_incremental_unit_minutes?: number;
    late_half_day_enabled?: boolean;
    late_half_day_cutoff_minutes?: number;
    late_half_day_penalty_amount?: number;
    late_half_day_penalty_type?: 'nominal' | 'prorate_half_day';
    late_half_day_deduct_leave?: boolean;
    unrecorded_cutoff_penalty_enabled?: boolean;
    active_working_days?: number;
    work_hour_quota_enabled?: boolean;
    weekly_work_hour_quota?: number;
    work_hour_quota_rounding?: 'none' | '30_minutes' | '60_minutes';
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Profil', href: edit() },
    { title: 'Pengaturan Absensi', href: '/settings/attendance' },
];

export default function AttendanceSettings({
    settings,
    employees = [],
}: {
    settings: Settings;
    employees?: EmployeeOption[];
}) {
    const form = useForm<Settings>({
        missing_clock_out_request_days: settings.missing_clock_out_request_days ?? 2,
        require_face_recognition: settings.require_face_recognition ?? false,
        require_attendance_photo: settings.require_attendance_photo ?? false,
        backup_attendance_enabled: settings.backup_attendance_enabled ?? false,
        break_tracking_enabled: settings.break_tracking_enabled ?? false,
        attendance_revision_cutoff_day: settings.attendance_revision_cutoff_day ?? 'end_of_month',
        payroll_cutoff_day: settings.payroll_cutoff_day ?? settings.attendance_revision_cutoff_day ?? 'end_of_month',
        unrecorded_cutoff_penalty_enabled: settings.unrecorded_cutoff_penalty_enabled ?? false,
        late_penalty_enabled: settings.late_penalty_enabled ?? false,
        late_tolerance_minutes: settings.late_tolerance_minutes ?? 15,
        late_penalty_type: settings.late_penalty_type ?? 'tiered',
        late_penalty_tiers: settings.late_penalty_tiers ?? [
            { from_minute: 1, to_minute: 15, penalty_amount: 0, description: 'Toleransi' },
            { from_minute: 16, to_minute: 30, penalty_amount: 20000, description: 'Terlambat 16-30 menit' },
            { from_minute: 31, to_minute: 60, penalty_amount: 50000, description: 'Terlambat 31-60 menit' },
        ],
        late_base_penalty_minutes: settings.late_base_penalty_minutes ?? 15,
        late_base_penalty_amount: settings.late_base_penalty_amount ?? 0,
        late_incremental_penalty_amount: settings.late_incremental_penalty_amount ?? 0,
        late_incremental_unit_minutes: settings.late_incremental_unit_minutes ?? 1,
        early_leave_penalty_enabled: settings.early_leave_penalty_enabled ?? false,
        early_leave_tolerance_minutes: settings.early_leave_tolerance_minutes ?? 0,
        early_leave_penalty_type: settings.early_leave_penalty_type ?? 'tiered',
        early_leave_penalty_tiers: settings.early_leave_penalty_tiers ?? [
            { from_minute: 1, to_minute: 30, penalty_amount: 15000, description: 'Pulang awal 1-30 menit' },
            { from_minute: 31, to_minute: 60, penalty_amount: 30000, description: 'Pulang awal 31-60 menit' },
            { from_minute: 61, to_minute: 120, penalty_amount: 50000, description: 'Pulang awal 61-120 menit' },
        ],
        early_leave_base_penalty_minutes: settings.early_leave_base_penalty_minutes ?? 30,
        early_leave_base_penalty_amount: settings.early_leave_base_penalty_amount ?? 25000,
        early_leave_incremental_penalty_amount: settings.early_leave_incremental_penalty_amount ?? 15000,
        early_leave_incremental_unit_minutes: settings.early_leave_incremental_unit_minutes ?? 30,
        late_half_day_enabled: settings.late_half_day_enabled ?? false,
        late_half_day_cutoff_minutes: settings.late_half_day_cutoff_minutes ?? 60,
        late_half_day_penalty_amount: settings.late_half_day_penalty_amount ?? 0,
        late_half_day_penalty_type: settings.late_half_day_penalty_type ?? 'prorate_half_day',
        late_half_day_deduct_leave: settings.late_half_day_deduct_leave ?? false,
        active_working_days: settings.active_working_days ?? 22,
        work_hour_quota_enabled: settings.work_hour_quota_enabled ?? true,
        weekly_work_hour_quota: settings.weekly_work_hour_quota ?? 40,
        work_hour_quota_rounding: settings.work_hour_quota_rounding ?? '30_minutes',
    });

    const [syncLatenessOpen, setSyncLatenessOpen] = useState(false);
    const [syncScope, setSyncScope] = useState<'range' | 'all'>('range');
    const [syncStartDate, setSyncStartDate] = useState(() => {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-01`;
    });
    const [syncEndDate, setSyncEndDate] = useState(() => {
        const d = new Date();
        return `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;
    });
    const [syncEmployeeId, setSyncEmployeeId] = useState('__all');
    const [isSyncingLateness, setIsSyncingLateness] = useState(false);

    const submitSyncLateness = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        setIsSyncingLateness(true);
        router.post(
            '/settings/attendance/sync-lateness',
            {
                start_date: syncScope === 'range' ? syncStartDate : null,
                end_date: syncScope === 'range' ? syncEndDate : null,
                employee_id: syncEmployeeId === '__all' ? null : syncEmployeeId,
                all: syncScope === 'all',
            },
            {
                preserveScroll: true,
                onFinish: () => {
                    setIsSyncingLateness(false);
                    setSyncLatenessOpen(false);
                },
            },
        );
    };

    const addTierRow = (
        field: 'late_penalty_tiers' | 'early_leave_penalty_tiers',
        labelPrefix: string,
    ) => {
        form.setData(
            field,
            appendPenaltyTierRow(form.data[field] ?? [], labelPrefix),
        );
    };

    const removeTierRow = (
        field: 'late_penalty_tiers' | 'early_leave_penalty_tiers',
        index: number,
    ) => {
        form.setData(field, removePenaltyTierRow(form.data[field] ?? [], index));
    };

    const updateTierField = (
        field: 'late_penalty_tiers' | 'early_leave_penalty_tiers',
        index: number,
        tierKey: keyof PenaltyTier,
        value: string | number | null,
    ) => {
        form.setData(
            field,
            updatePenaltyTierRow(
                form.data[field] ?? [],
                index,
                tierKey,
                value,
            ),
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan Absensi" />
            <SettingsLayout>
                <div className="space-y-6 w-full min-w-0 max-w-full">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <Heading
                            variant="small"
                            title="Pengaturan Absensi & Kehadiran"
                            description="Kelola fitur catat istirahat, keamanan absensi, batas toleransi keterlambatan & pulang mendahului, serta potongan prorata harian."
                        />
                        <Link
                            href="/settings/overtime"
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            Lihat Pengaturan Lembur →
                        </Link>
                    </div>

                    <SettingsSectionNav
                        items={[
                            { id: 'attendance-general', label: 'Umum, Break & Keamanan' },
                            { id: 'attendance-late-penalty', label: 'Denda Terlambat' },
                            { id: 'attendance-early-leave', label: 'Denda Pulang Awal' },
                            { id: 'attendance-half-day', label: 'Prorata Harian' },
                        ]}
                    />

                    <form
                        className="space-y-6 w-full min-w-0 max-w-full"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.patch('/settings/attendance', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        {/* Section 1: Kebijakan Umum, Catat Break & Keamanan Absensi */}
                        <div
                            id="attendance-general"
                            className="scroll-mt-20 rounded-xl border bg-card p-4 sm:p-5 shadow-sm space-y-5 w-full min-w-0 max-w-full overflow-hidden"
                        >
                            <div className="flex items-center gap-2 pb-2 border-b">
                                <ShieldAlert className="h-5 w-5 text-primary" />
                                <h3 className="font-semibold text-base">Kebijakan Umum, Catat Break &amp; Keamanan Absensi</h3>
                            </div>

                            <div className="rounded-lg border border-amber-200/80 bg-amber-50/40 p-4">
                                <label className="flex items-start gap-3 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                        checked={Boolean(form.data.break_tracking_enabled)}
                                        onChange={(e) =>
                                            form.setData(
                                                'break_tracking_enabled',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    <div className="space-y-1">
                                        <span className="text-sm font-medium leading-none">
                                            Aktifkan Fitur Catat Break (Mulai &amp; Selesai Istirahat)
                                        </span>
                                        <p className="text-xs text-muted-foreground">
                                            Nonaktif secara default. Saat diaktifkan, karyawan yang sedang aktif bekerja dapat menekan tombol Mulai Istirahat dan Selesai Istirahat melalui HSS (Humi Self-service)/aplikasi, dan riwayat jam serta durasi istirahat tercatat pada data kehadiran.
                                        </p>
                                    </div>
                                </label>
                            </div>

                            <div className="grid gap-4 grid-cols-1 sm:grid-cols-2 w-full min-w-0">
                                <div className="grid gap-2 min-w-0 w-full">
                                    <Label htmlFor="missing_clock_out_request_days" className="font-medium truncate">
                                        Batas Lupa Absen Pulang (H+N)
                                    </Label>
                                    <Input
                                        id="missing_clock_out_request_days"
                                        type="number"
                                        min="0"
                                        max="31"
                                        className="w-full"
                                        value={form.data.missing_clock_out_request_days}
                                        onChange={(event) =>
                                            form.setData(
                                                'missing_clock_out_request_days',
                                                Number(event.target.value),
                                            )
                                        }
                                    />
                                    <p className="text-xs text-muted-foreground">
                                        Default 2. Absensi tanggal 1 dapat diajukan sampai tanggal 3.
                                    </p>
                                    <InputError
                                        message={form.errors.missing_clock_out_request_days}
                                    />
                                </div>

                                <div className="sm:col-span-2 rounded-lg border border-blue-200/80 bg-blue-50/40 dark:border-blue-900/50 dark:bg-blue-950/20 p-4 space-y-4">
                                    <label className="flex items-start gap-3 cursor-pointer">
                                        <input
                                            id="work_hour_quota_enabled"
                                            type="checkbox"
                                            className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                            checked={Boolean(form.data.work_hour_quota_enabled)}
                                            onChange={(event) =>
                                                form.setData(
                                                    'work_hour_quota_enabled',
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        <div className="space-y-1">
                                            <span className="text-sm font-medium leading-none">
                                                Gunakan Kuota Jam Kerja Mingguan
                                            </span>
                                            <p className="text-xs text-muted-foreground">
                                                Jika aktif, kolom Kuota Jam Kerja ditampilkan pada data kehadiran. Telat atau pulang awal menambah kekurangan jam kerja yang harus diganti, sedangkan lembur memberi kredit pulang lebih awal (bisa dicicil).
                                            </p>
                                        </div>
                                    </label>

                                    {form.data.work_hour_quota_enabled && (
                                        <div className="grid gap-4 grid-cols-1 sm:grid-cols-2 pt-1">
                                            <div className="grid gap-2 min-w-0 w-full">
                                                <Label htmlFor="weekly_work_hour_quota" className="font-medium truncate">
                                                    Kuota Jam Kerja Mingguan (Jam)
                                                </Label>
                                                <Input
                                                    id="weekly_work_hour_quota"
                                                    type="number"
                                                    step="0.5"
                                                    min="1"
                                                    max="168"
                                                    className="w-full bg-background"
                                                    value={form.data.weekly_work_hour_quota ?? 40}
                                                    onChange={(event) =>
                                                        form.setData(
                                                            'weekly_work_hour_quota',
                                                            Number(event.target.value),
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={form.errors.weekly_work_hour_quota}
                                                />
                                            </div>

                                            <div className="grid gap-2 min-w-0 w-full">
                                                <Label htmlFor="work_hour_quota_rounding" className="font-medium truncate">
                                                    Metode Pembulatan Kuota Jam Kerja
                                                </Label>
                                                <select
                                                    id="work_hour_quota_rounding"
                                                    className="h-9 w-full min-w-0 max-w-full rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary truncate"
                                                    value={form.data.work_hour_quota_rounding ?? '30_minutes'}
                                                    onChange={(event) =>
                                                        form.setData(
                                                            'work_hour_quota_rounding',
                                                            event.target.value as 'none' | '30_minutes' | '60_minutes',
                                                        )
                                                    }
                                                >
                                                    <option value="30_minutes">
                                                        Pembulatan 30 Menit
                                                    </option>
                                                    <option value="60_minutes">
                                                        Pembulatan Per Jam (60 Menit)
                                                    </option>
                                                    <option value="none">
                                                        Tanpa Pembulatan (Menit Riil)
                                                    </option>
                                                </select>
                                                <p className="text-[11px] text-muted-foreground">
                                                    Kekurangan (telat/pulang awal) dibulatkan ke atas per blok, sedangkan kelebihan (lembur) dibulatkan ke bawah per blok.
                                                </p>
                                                <InputError
                                                    message={form.errors.work_hour_quota_rounding}
                                                />
                                            </div>
                                        </div>
                                    )}
                                </div>

                                <div className="grid gap-2 min-w-0 w-full">
                                    <Label className="font-medium text-slate-800 dark:text-slate-200 truncate">
                                        Siklus Cut-off Terintegrasi (Payroll &amp; Absensi)
                                    </Label>
                                    <div className="rounded-lg border bg-blue-50/50 dark:bg-blue-950/20 border-blue-200 dark:border-blue-900/50 p-3 text-xs space-y-1.5 w-full min-w-0">
                                        <div className="flex items-center justify-between gap-2">
                                            <span className="font-semibold text-blue-900 dark:text-blue-200 truncate">
                                                {describeCutoffDay(
                                                    form.data.attendance_revision_cutoff_day,
                                                    undefined,
                                                    {
                                                        anchorDate: form.data.payroll_cutoff_anchor_date,
                                                        workingDays: form.data.payroll_cutoff_working_days,
                                                        workweek: form.data.payroll_cutoff_workweek,
                                                        skipHolidays: form.data.payroll_cutoff_skip_holidays,
                                                    },
                                                ).shortLabel}
                                            </span>
                                            <Link
                                                href="/settings/payroll"
                                                className="text-[11px] font-medium text-primary hover:underline shrink-0"
                                            >
                                                Ubah di Payroll →
                                            </Link>
                                        </div>
                                        <p className="text-muted-foreground text-[11px] leading-relaxed">
                                            Tanggal batas cut-off tersinkronisasi otomatis dengan siklus penggajian untuk menjaga konsistensi akumulasi kehadiran, lembur, dan denda.
                                        </p>
                                    </div>
                                    <input
                                        type="hidden"
                                        name="attendance_revision_cutoff_day"
                                        value={form.data.attendance_revision_cutoff_day}
                                    />
                                </div>

                                <div className="sm:col-span-2 rounded-lg border bg-muted/40 p-4">
                                    <label className="flex items-start gap-3 cursor-pointer">
                                        <input
                                            type="checkbox"
                                            className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                            checked={form.data.unrecorded_cutoff_penalty_enabled}
                                            onChange={(e) =>
                                                form.setData(
                                                    'unrecorded_cutoff_penalty_enabled',
                                                    e.target.checked,
                                                )
                                            }
                                        />
                                        <div className="space-y-1">
                                            <span className="text-sm font-medium leading-none">
                                                Potong Alpha (Prorate 1 Hari Kerja) Jika Tidak Absen Sampai Masa Cutoff
                                            </span>
                                            <p className="text-xs text-muted-foreground">
                                                Jika diaktifkan, jadwal kerja yang tidak memiliki catatan clock in maupun clock out hingga melewati batas cutoff bulanan akan otomatis dikenakan potongan Alpha senilai prorate 1 hari kerja ([Gaji Pokok + Tunjangan Tetap] / Hari Kerja).
                                            </p>
                                        </div>
                                    </label>
                                </div>
                            </div>

                            <div className="rounded-lg border p-4">
                                <label className="flex items-start gap-3 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                        checked={form.data.require_attendance_photo}
                                        onChange={(e) =>
                                            form.setData('require_attendance_photo', e.target.checked)
                                        }
                                    />
                                    <div className="space-y-1">
                                        <span className="text-sm font-medium leading-none">
                                            Wajib foto saat absen
                                        </span>
                                        <p className="text-xs text-muted-foreground">
                                            Setelah lokasi terverifikasi, karyawan wajib mengambil foto langsung dari kamera saat absen masuk dan pulang. Foto disimpan dengan label lokasi, koordinat GPS, dan waktu server. Tidak tersedia pilihan galeri.
                                        </p>
                                    </div>
                                </label>
                                {form.errors.require_attendance_photo && (
                                    <p className="mt-2 text-sm text-destructive">{form.errors.require_attendance_photo}</p>
                                )}
                            </div>

                            <div className="rounded-lg border p-4">
                                <label className="flex items-start gap-3 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                        checked={form.data.require_face_recognition}
                                        onChange={(e) =>
                                            form.setData(
                                                'require_face_recognition',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    <div className="space-y-1">
                                        <span className="text-sm font-medium leading-none">
                                            Wajibkan Face Recognition (Pengenalan Wajah)
                                        </span>
                                        <p className="text-xs text-muted-foreground">
                                            Saat diaktifkan, karyawan wajib melakukan verifikasi live detection wajah yang cocok dengan master foto wajah sebelum dapat clock-in atau clock-out.
                                        </p>
                                    </div>
                                </label>
                            </div>

                            <div className="rounded-lg border p-4">
                                <label className="flex items-start gap-3 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                        checked={form.data.backup_attendance_enabled}
                                        onChange={(e) =>
                                            form.setData(
                                                'backup_attendance_enabled',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    <div className="space-y-1">
                                        <span className="text-sm font-medium leading-none">
                                            Aktifkan Fitur Backup Absensi (Kehadiran Rekan Kerja)
                                        </span>
                                        <p className="text-xs text-muted-foreground">
                                            Saat diaktifkan, karyawan dapat melakukan absensi backup untuk rekan kerja yang berhalangan hadir dalam satu company / sub-company melalui menu backup kehadiran di HSS (Humi Self-service).
                                        </p>
                                    </div>
                                </label>
                            </div>
                        </div>

                        {/* Section 2 & 3: Denda Keterlambatan & Denda Pulang Mendahului */}
                        <div id="attendance-late-penalty" className="scroll-mt-20">
                            <MinutePenaltyRuleSection
                                title="Aturan Toleransi & Denda Keterlambatan"
                                toleranceLabel="Batas Toleransi Keterlambatan (Menit)"
                                toleranceHelp="Karyawan yang check-in sebelum melewati batas toleransi ini tetap dianggap hadir tepat waktu (misal jam masuk 09.00 dengan toleransi 15 menit, hingga 09.15 tidak dianggap terlambat)."
                                schemeLabel="Skema / Metode Denda Keterlambatan"
                                schemeHelp="Pilih apakah denda dihitung berdasarkan rentang waktu bertingkat atau tambahan per kelipatan menit."
                                enabledLabel="Aktifkan Denda Keterlambatan"
                                enabledHelp="Saat diaktifkan, keterlambatan check-in akan otomatis menghitung nominal denda pada data absensi dan diakumulasikan ke potongan denda saat generate payroll."
                                tierTableDescription="Tentukan rentang menit keterlambatan (dihitung dari jam shift masuk) dan besaran dendanya."
                                tierPlaceholder="Contoh: Terlambat 16-30 menit"
                                tierLabelPrefix="Terlambat"
                                toleranceValue={form.data.late_tolerance_minutes}
                                toleranceError={form.errors.late_tolerance_minutes}
                                onToleranceChange={(value) => form.setData('late_tolerance_minutes', value)}
                                penaltyType={form.data.late_penalty_type}
                                onPenaltyTypeChange={(value) => form.setData('late_penalty_type', value)}
                                enabled={Boolean(form.data.late_penalty_enabled)}
                                onEnabledChange={(value) => form.setData('late_penalty_enabled', value)}
                                tiers={form.data.late_penalty_tiers ?? []}
                                onAddTier={() => addTierRow('late_penalty_tiers', 'Terlambat')}
                                onRemoveTier={(index) => removeTierRow('late_penalty_tiers', index)}
                                onUpdateTier={(index, key, value) => updateTierField('late_penalty_tiers', index, key, value)}
                                baseMinutes={form.data.late_base_penalty_minutes ?? 15}
                                onBaseMinutesChange={(value) => form.setData('late_base_penalty_minutes', value)}
                                baseAmount={form.data.late_base_penalty_amount ?? 0}
                                onBaseAmountChange={(value) => form.setData('late_base_penalty_amount', value)}
                                incrementalAmount={form.data.late_incremental_penalty_amount ?? 0}
                                onIncrementalAmountChange={(value) => form.setData('late_incremental_penalty_amount', value)}
                                idPrefix="late"
                            />
                        </div>

                        <div id="attendance-early-leave" className="scroll-mt-20">
                            <MinutePenaltyRuleSection
                                title="Aturan Toleransi & Denda Pulang Mendahului"
                                toleranceLabel="Batas Toleransi Pulang Mendahului (Menit)"
                                toleranceHelp="Karyawan yang check-out dalam batas toleransi sebelum jam pulang shift berakhir tidak dikenakan denda (misal jam pulang 17.00 dengan toleransi 15 menit, pulang pukul 16.45 belum dikenakan denda)."
                                schemeLabel="Skema / Metode Denda Pulang Mendahului"
                                schemeHelp="Pilih perhitungan denda bertingkat berdasarkan durasi menit pulang lebih awal atau progresif per kelipatan menit/jam."
                                enabledLabel="Aktifkan Denda Pulang Mendahului"
                                enabledHelp="Saat diaktifkan, check-out sebelum jam berakhir shift (melewati toleransi) akan menghitung nominal denda otomatis dan masuk potongan denda saat generate payroll."
                                tierTableDescription="Tentukan rentang menit pulang mendahului (dihitung dari selisih terhadap jam pulang shift) dan besaran dendanya. Contoh 2 jam lebih awal = 120 menit."
                                tierPlaceholder="Contoh: Pulang awal 61-120 menit"
                                tierLabelPrefix="Pulang awal"
                                toleranceValue={form.data.early_leave_tolerance_minutes}
                                toleranceError={form.errors.early_leave_tolerance_minutes}
                                onToleranceChange={(value) => form.setData('early_leave_tolerance_minutes', value)}
                                penaltyType={form.data.early_leave_penalty_type}
                                onPenaltyTypeChange={(value) => form.setData('early_leave_penalty_type', value)}
                                enabled={Boolean(form.data.early_leave_penalty_enabled)}
                                onEnabledChange={(value) => form.setData('early_leave_penalty_enabled', value)}
                                tiers={form.data.early_leave_penalty_tiers ?? []}
                                onAddTier={() => addTierRow('early_leave_penalty_tiers', 'Pulang awal')}
                                onRemoveTier={(index) => removeTierRow('early_leave_penalty_tiers', index)}
                                onUpdateTier={(index, key, value) => updateTierField('early_leave_penalty_tiers', index, key, value)}
                                baseMinutes={form.data.early_leave_base_penalty_minutes ?? 30}
                                onBaseMinutesChange={(value) => form.setData('early_leave_base_penalty_minutes', value)}
                                baseAmount={form.data.early_leave_base_penalty_amount ?? 25000}
                                onBaseAmountChange={(value) => form.setData('early_leave_base_penalty_amount', value)}
                                incrementalAmount={form.data.early_leave_incremental_penalty_amount ?? 15000}
                                onIncrementalAmountChange={(value) => form.setData('early_leave_incremental_penalty_amount', value)}
                                incrementalUnitMinutes={form.data.early_leave_incremental_unit_minutes ?? 30}
                                onIncrementalUnitMinutesChange={(value) => form.setData('early_leave_incremental_unit_minutes', value)}
                                idPrefix="early_leave"
                            />
                        </div>

                        {/* Section 4: Aturan Potong Prorata Harian (Keterlambatan Maksimal) */}
                        <div
                            id="attendance-half-day"
                            className="scroll-mt-20 rounded-xl border bg-card p-4 sm:p-5 shadow-sm space-y-5 w-full min-w-0 max-w-full overflow-hidden"
                        >
                            <div className="flex items-center gap-2 pb-2 border-b w-full min-w-0">
                                <AlertTriangle className="h-5 w-5 text-amber-500 shrink-0" />
                                <h3 className="font-semibold text-base truncate">Aturan Keterlambatan Maksimal (Potong Prorata Harian)</h3>
                            </div>

                            <div className="rounded-lg border bg-muted/40 p-4">
                                <label className="flex items-start gap-3 cursor-pointer">
                                    <input
                                        type="checkbox"
                                        className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                        checked={form.data.late_half_day_enabled}
                                        onChange={(e) =>
                                            form.setData('late_half_day_enabled', e.target.checked)
                                        }
                                    />
                                    <div className="space-y-1">
                                        <span className="text-sm font-medium leading-none">
                                            Potong Prorata Harian
                                        </span>
                                        <p className="text-xs text-muted-foreground">
                                            Jika karyawan terlambat melebihi batas menit maksimal yang ditentukan, otomatis potong denda senilai 50% dari prorata harian (gaji pokok dibagi total hari kerja standar, tanpa tunjangan).
                                        </p>
                                    </div>
                                </label>
                            </div>

                            {form.data.late_half_day_enabled && (
                                <div className="grid gap-4 grid-cols-1 sm:grid-cols-2 pt-2 w-full min-w-0">
                                    <div className="grid gap-2 min-w-0 w-full">
                                        <Label htmlFor="late_half_day_cutoff_minutes" className="font-medium truncate">
                                            Batas Maksimal Terlambat (Menit)
                                        </Label>
                                        <div className="relative w-full">
                                            <Input
                                                id="late_half_day_cutoff_minutes"
                                                type="number"
                                                min="1"
                                                max="480"
                                                className="w-full pr-16"
                                                value={form.data.late_half_day_cutoff_minutes}
                                                onChange={(e) =>
                                                    form.setData('late_half_day_cutoff_minutes', Number(e.target.value))
                                                }
                                            />
                                            <span className="pointer-events-none absolute right-3 top-2.5 text-xs text-muted-foreground font-medium">
                                                menit
                                            </span>
                                        </div>
                                        <p className="text-xs text-muted-foreground">
                                            Contoh: 60 menit. Karyawan yang terlambat ≥ 60 menit dari jam masuk akan dikenakan denda potong prorata harian (50%).
                                        </p>
                                        <InputError message={form.errors.late_half_day_cutoff_minutes} />
                                    </div>

                                    <div className="grid gap-2 min-w-0 w-full">
                                        <Label htmlFor="late_half_day_penalty_type" className="font-medium truncate">
                                            Metode Denda Keterlambatan Maksimal
                                        </Label>
                                        <select
                                            id="late_half_day_penalty_type"
                                            className="h-9 w-full max-w-full rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary truncate"
                                            value={form.data.late_half_day_penalty_type}
                                            onChange={(e) =>
                                                form.setData('late_half_day_penalty_type', e.target.value as 'nominal' | 'prorate_half_day')
                                            }
                                        >
                                            <option value="prorate_half_day">Potong Setengah Hari Prorate Gaji</option>
                                            <option value="nominal">Nominal Tetap (Rp)</option>
                                        </select>
                                        <p className="text-xs text-muted-foreground">
                                            {form.data.late_half_day_penalty_type === 'prorate_half_day'
                                                ? 'Denda dihitung otomatis: 50% × (Gaji Pokok + Tunjangan Tetap) ÷ Hari Kerja Standar per Bulan.'
                                                : 'Denda menggunakan nominal rupiah tetap.'}
                                        </p>
                                    </div>

                                    {form.data.late_half_day_penalty_type === 'prorate_half_day' && (
                                        <div className="sm:col-span-2 rounded-lg border bg-blue-50/60 dark:bg-blue-950/20 border-blue-200 dark:border-blue-900/50 p-3.5 text-xs text-blue-900 dark:text-blue-200 w-full min-w-0">
                                            <p className="font-semibold mb-1">Rumus Perhitungan Potong Prorata Harian (50%):</p>
                                            <p className="font-mono text-[11px] bg-background/80 p-2 rounded border border-blue-200 dark:border-blue-800 break-words">
                                                Denda = 50% × (Gaji Pokok + Total Tunjangan Tetap Aktif) ÷ {settings.active_working_days ?? 22} Hari Kerja
                                            </p>
                                            <p className="mt-1 text-muted-foreground text-[11px]">
                                                Nilai denda ini otomatis dicatat pada kehadiran dan dipotongkan pada draft slip gaji (Denda Keterlambatan).
                                            </p>
                                        </div>
                                    )}

                                    {form.data.late_half_day_penalty_type === 'nominal' && (
                                        <div className="grid gap-2 min-w-0 w-full">
                                            <Label htmlFor="late_half_day_penalty_amount" className="font-medium truncate">
                                                Nominal Denda Tambahan (Rp)
                                            </Label>
                                            <Input
                                                id="late_half_day_penalty_amount"
                                                type="number"
                                                min="0"
                                                step="1000"
                                                className="font-mono w-full"
                                                value={form.data.late_half_day_penalty_amount}
                                                onChange={(e) =>
                                                    form.setData('late_half_day_penalty_amount', Number(e.target.value))
                                                }
                                            />
                                            <p className="text-xs text-muted-foreground">
                                                Besaran denda tetap yang dikenakan saat terlambat mencapai batas menit maksimal.
                                            </p>
                                        </div>
                                    )}

                                    <div className="sm:col-span-2 rounded-lg border bg-amber-500/10 border-amber-500/20 p-4 w-full min-w-0">
                                        <label className="flex items-start gap-3 cursor-pointer">
                                            <input
                                                type="checkbox"
                                                className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                                checked={form.data.late_half_day_deduct_leave}
                                                onChange={(e) =>
                                                    form.setData('late_half_day_deduct_leave', e.target.checked)
                                                }
                                            />
                                            <div className="space-y-1">
                                                <span className="text-sm font-medium leading-none text-foreground">
                                                    Otomatis Potong Saldo Cuti Tahunan (0.5 Hari)
                                                </span>
                                                <p className="text-xs text-muted-foreground">
                                                    Jika dicentang, sistem juga akan otomatis mencatatkan pemotongan saldo cuti tahunan sebesar 0.5 hari untuk tanggal keterlambatan tersebut.
                                                </p>
                                            </div>
                                        </label>
                                    </div>
                                </div>
                            )}
                        </div>

                        <div className="flex flex-wrap items-center gap-3">
                            <Button disabled={form.processing} className="min-w-[150px]">
                                {form.processing ? 'Menyimpan...' : 'Simpan Pengaturan'}
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSyncLatenessOpen(true)}
                                className="gap-1.5"
                            >
                                <Clock className="size-4" />
                                Sync & Hitung Ulang Denda
                            </Button>
                            {form.recentlySuccessful && (
                                <span className="text-xs text-emerald-600 font-medium animate-fade-in">
                                    Pengaturan berhasil disimpan!
                                </span>
                            )}
                        </div>
                    </form>
                </div>
                    <div className="rounded-lg border p-4">
                        <div className="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p className="text-sm font-medium">
                                    Test Notifikasi Push (PWA / Status Bar)
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    Kirim notifikasi percobaan ke perangkat yang sudah terdaftar di push_subscriptions.
                                </p>
                            </div>
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    router.post(
                                        '/settings/push-notification/test',
                                        {},
                                        { preserveScroll: true },
                                    )
                                }
                            >
                                Kirim Test Notifikasi
                            </Button>
                        </div>
                    </div>
            </SettingsLayout>

            <Dialog open={syncLatenessOpen} onOpenChange={setSyncLatenessOpen}>
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <div className="flex items-center gap-2">
                            <Clock className="size-5 text-primary" />
                            <DialogTitle>Sinkronisasi Keterlambatan Presensi</DialogTitle>
                        </div>
                        <DialogDescription>
                            Sistem akan menghitung ulang menit keterlambatan, status kehadiran (hadir / terlambat), nominal denda keterlambatan sesuai aturan terbaru (termasuk aturan khusus karyawan), dan aturan cuti setengah hari untuk data presensi yang sudah tercatat berdasarkan jadwal kerja dan toleransi terbaru.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitSyncLateness} className="space-y-4 pt-2">
                        <div className="space-y-2.5 rounded-lg border bg-muted/40 p-3">
                            <Label className="font-semibold text-xs uppercase tracking-wider text-muted-foreground">
                                Cakupan Data Presensi
                            </Label>
                            <div className="grid gap-2">
                                <label className="flex items-center gap-2.5 text-sm cursor-pointer font-medium">
                                    <input
                                        type="radio"
                                        name="sync_scope"
                                        checked={syncScope === 'range'}
                                        onChange={() => setSyncScope('range')}
                                        className="size-4 text-primary"
                                    />
                                    <span>Rentang Tanggal Tertentu</span>
                                </label>
                                <label className="flex items-center gap-2.5 text-sm cursor-pointer font-medium">
                                    <input
                                        type="radio"
                                        name="sync_scope"
                                        checked={syncScope === 'all'}
                                        onChange={() => setSyncScope('all')}
                                        className="size-4 text-primary"
                                    />
                                    <span>Seluruh Riwayat Data Presensi</span>
                                </label>
                            </div>
                        </div>

                        {syncScope === 'range' && (
                            <div className="grid gap-2">
                                <Label>Rentang Tanggal Sinkronisasi</Label>
                                <DateRangePicker
                                    value={{
                                        from: syncStartDate,
                                        to: syncEndDate,
                                    }}
                                    onChange={(range) => {
                                        setSyncStartDate(range.from ?? syncStartDate);
                                        setSyncEndDate(range.to ?? range.from ?? syncEndDate);
                                    }}
                                    placeholder="Pilih rentang tanggal sinkronisasi..."
                                />
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="sync_employee_id">Filter Karyawan (Opsional)</Label>
                            <SearchableSelect
                                id="sync_employee_id"
                                value={syncEmployeeId}
                                onValueChange={setSyncEmployeeId}
                                placeholder="Semua karyawan"
                                searchPlaceholder="Cari karyawan..."
                                options={[
                                    { value: '__all', label: 'Semua Karyawan' },
                                    ...employees.map((emp) => ({
                                        value: String(emp.id),
                                        label: emp.label,
                                    })),
                                ]}
                                className="w-full"
                            />
                        </div>

                        <div className="rounded-md bg-blue-50/80 dark:bg-blue-950/30 p-3 text-xs text-blue-800 dark:text-blue-300 space-y-1">
                            <p className="font-semibold flex items-center gap-1.5">
                                <Clock className="size-3.5" />
                                Informasi Aturan:
                            </p>
                            <p>
                                • Presensi yang check-in sebelum melewati batas toleransi akan otomatis diperbarui menjadi <strong>Hadir</strong> (denda &amp; menit keterlambatan direset).
                            </p>
                            <p>
                                • Presensi yang melebihi batas toleransi akan diperbarui menjadi <strong>Terlambat</strong> dan dendanya dihitung ulang sesuai skema denda aktif.
                            </p>
                        </div>

                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSyncLatenessOpen(false)}
                                disabled={isSyncingLateness}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={isSyncingLateness}>
                                {isSyncingLateness ? (
                                    <>
                                        <RotateCcw className="size-4 animate-spin mr-1.5" />
                                        Menyinkronkan...
                                    </>
                                ) : (
                                    <>
                                        <Clock className="size-4 mr-1.5" />
                                        Sync & Hitung Ulang Denda
                                    </>
                                )}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
