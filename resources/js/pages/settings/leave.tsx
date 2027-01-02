import { Head, useForm } from '@inertiajs/react';
import { CalendarDays } from 'lucide-react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardDescription, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import type { BreadcrumbItem } from '@/types';

type LeaveSettings = {
    allowed_leave_types: string[];
    leave_form_signer_name: string;
    leave_form_signer_position: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pengaturan Cuti', href: '/settings/leave' },
];

const leaveTypeOptions = [
    { value: 'annual', label: 'Cuti Tahunan' },
    { value: 'sick', label: 'Sakit' },
    { value: 'unpaid', label: 'Izin (Unpaid Leave)' },
    { value: 'other', label: 'Lainnya' },
];

export default function LeaveSettingsPage({
    settings,
}: {
    settings: LeaveSettings;
}) {
    const form = useForm<LeaveSettings>({
        allowed_leave_types: settings.allowed_leave_types ?? [
            'annual',
            'sick',
            'unpaid',
            'other',
        ],
        leave_form_signer_name: settings.leave_form_signer_name ?? '',
        leave_form_signer_position:
            settings.leave_form_signer_position || 'Direktur Utama',
    });

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.patch('/settings/leave', { preserveScroll: true });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan Cuti" />
            <SettingsLayout>
                <div className="space-y-6">
                    <div className="flex items-start gap-2.5">
                        <CalendarDays className="mt-1 size-5 shrink-0 text-primary" />
                        <Heading
                            variant="small"
                            title="Pengaturan Cuti"
                            description="Atur kategori cuti dan izin yang tersedia untuk pengajuan karyawan."
                        />
                    </div>

                    <form onSubmit={submit} className="space-y-6">
                        <Card>
                            <CardHeader>
                                <CardTitle>Kategori Cuti yang Tersedia</CardTitle>
                                <CardDescription>
                                    Pilih kategori cuti/izin yang dapat diajukan karyawan di Portal HSS. Minimal satu kategori harus aktif.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid grid-cols-1 gap-3 sm:grid-cols-2">
                                    {leaveTypeOptions.map((option) => {
                                        const current = form.data.allowed_leave_types ?? [];
                                        const checked = current.includes(option.value);

                                        return (
                                            <label
                                                key={option.value}
                                                className="flex cursor-pointer items-center gap-3 rounded-lg border p-3.5 text-sm transition-colors hover:bg-muted/40"
                                            >
                                                <input
                                                    type="checkbox"
                                                    className="size-4 rounded border-gray-300 text-primary focus:ring-primary"
                                                    checked={checked}
                                                    onChange={(e) => {
                                                        const next = e.target.checked
                                                            ? [...current, option.value]
                                                            : current.filter((v) => v !== option.value);
                                                        if (next.length > 0) {
                                                            form.setData('allowed_leave_types', next);
                                                        }
                                                    }}
                                                />
                                                <span className="font-medium">
                                                    {option.label}
                                                </span>
                                            </label>
                                        );
                                    })}
                                </div>

                                {form.errors.allowed_leave_types && (
                                    <p className="text-sm text-destructive">
                                        {form.errors.allowed_leave_types}
                                    </p>
                                )}
                            </CardContent>
                        </Card>

                        <Card>
                            <CardHeader>
                                <CardTitle>Penandatangan Default Formulir Cuti</CardTitle>
                                <CardDescription>
                                    Mengatur nama dan jabatan default pada kolom tanda tangan kanan (Disetujui Oleh) di dokumen PDF formulir permohonan cuti.
                                </CardDescription>
                            </CardHeader>
                            <CardContent className="space-y-4">
                                <div className="grid gap-4 sm:grid-cols-2">
                                    <div className="grid gap-2">
                                        <Label htmlFor="leave_form_signer_position">
                                            Jabatan penandatangan default
                                        </Label>
                                        <Input
                                            id="leave_form_signer_position"
                                            value={form.data.leave_form_signer_position}
                                            onChange={(e) =>
                                                form.setData(
                                                    'leave_form_signer_position',
                                                    e.target.value,
                                                )
                                            }
                                            maxLength={150}
                                            placeholder="Direktur Utama"
                                        />
                                        <InputError
                                            message={form.errors.leave_form_signer_position}
                                        />
                                    </div>
                                    <div className="grid gap-2">
                                        <Label htmlFor="leave_form_signer_name">
                                            Nama penandatangan default (opsional)
                                        </Label>
                                        <Input
                                            id="leave_form_signer_name"
                                            value={form.data.leave_form_signer_name}
                                            onChange={(e) =>
                                                form.setData(
                                                    'leave_form_signer_name',
                                                    e.target.value,
                                                )
                                            }
                                            maxLength={150}
                                            placeholder="Kosongkan untuk mengikuti nama approver"
                                        />
                                        <InputError
                                            message={form.errors.leave_form_signer_name}
                                        />
                                    </div>
                                </div>

                                <div className="flex items-center gap-3 pt-2">
                                    <Button type="submit" disabled={form.processing}>
                                        {form.processing ? 'Menyimpan...' : 'Simpan Pengaturan'}
                                    </Button>
                                    {form.recentlySuccessful && (
                                        <span className="text-sm text-emerald-600">
                                            Tersimpan.
                                        </span>
                                    )}
                                </div>
                            </CardContent>
                        </Card>
                    </form>
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
