import { Head, Link, useForm } from '@inertiajs/react';
import Heading from '@/components/heading';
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
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { edit } from '@/routes/profile';
import type { BreadcrumbItem } from '@/types';

type OvertimePageSettings = {
    active_working_days: number;
    working_days_type?: 'fixed' | '5_days' | '6_days' | 'shift_count';
    payroll_cutoff_day?: string;
    payroll_period_start_day?: string | null;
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
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Profil', href: edit() },
    { title: 'Pengaturan Lembur', href: '/settings/overtime' },
];

export default function OvertimeSettingsPage({
    settings,
    positions = [],
}: {
    settings: OvertimePageSettings;
    positions?: OvertimePositionOption[];
}) {
    const form = useForm({
        ...settings,
        working_days_type: settings.working_days_type ?? 'fixed',
        payroll_cutoff_day: settings.payroll_cutoff_day ?? 'end_of_month',
        payroll_period_start_day: settings.payroll_period_start_day ?? '',
        overtime_fixed_rate_per_hour:
            settings.overtime_fixed_rate_per_hour ?? '',
        overtime_minute_tiers: settings.overtime_minute_tiers ?? [
            {
                from_minute: 10,
                to_minute: 30,
                nominal: 15000,
                description: 'Lembur 10-30 menit',
            },
            {
                from_minute: 31,
                to_minute: 60,
                nominal: 30000,
                description: 'Lembur 31-60 menit',
            },
            {
                from_minute: 61,
                to_minute: 90,
                nominal: 50000,
                description: 'Lembur 61-90 menit',
            },
        ],
        overtime_events: (settings.overtime_events ?? []).map((e) => ({
            code: e.code ?? '',
            name: e.name ?? '',
            nominal: Number(e.nominal ?? 0),
            unit: e.unit ?? 'kegiatan',
            position_ids: e.position_ids ?? [],
        })),
        auto_overtime_from_attendance: settings.auto_overtime_from_attendance,
        auto_overtime_min_minutes: settings.auto_overtime_min_minutes ?? 30,
    });

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan Lembur" />
            <SettingsLayout>
                <div className="w-full max-w-full min-w-0 space-y-6">
                    <div className="flex flex-wrap items-start justify-between gap-3">
                        <Heading
                            variant="small"
                            title="Pengaturan Lembur"
                            description="Atur metode perhitungan lembur, skema tarif per menit/jam/formula, event insentif lembur, serta otomasi lembur dari absensi."
                        />
                        <Link
                            href="/settings/attendance"
                            className="text-xs font-medium text-primary hover:underline"
                        >
                            Lihat Pengaturan Absensi →
                        </Link>
                    </div>

                    <SettingsSectionNav
                        items={[
                            {
                                id: 'overtime-scheme',
                                label: 'Skema & Tarif Lembur',
                            },
                            {
                                id: 'overtime-events',
                                label: 'Event & Insentif',
                            },
                            {
                                id: 'overtime-auto',
                                label: 'Auto-Lembur Absensi',
                            },
                        ]}
                    />

                    <form
                        className="space-y-6"
                        onSubmit={(event) => {
                            event.preventDefault();
                            form.patch('/settings/overtime', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <OvertimeSettingsSections
                            form={form}
                            positions={positions}
                        />

                        <div className="flex flex-wrap items-center gap-3">
                            <Button
                                disabled={form.processing}
                                className="min-w-[160px]"
                            >
                                {form.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Pengaturan Lembur'}
                            </Button>
                            {form.recentlySuccessful && (
                                <span className="text-xs font-medium text-emerald-600">
                                    Pengaturan lembur berhasil disimpan!
                                </span>
                            )}
                        </div>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
