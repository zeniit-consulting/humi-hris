import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    AlertTriangle,
    Plus,
    Power,
    RefreshCw,
    Settings2,
    Trash2,
    UserCheck,
} from 'lucide-react';
import { useId, useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type Setting = {
    request_type: string;
    two_line_enabled: boolean;
    first_approver_employee_id: number | null;
    second_approver_employee_id: number | null;
    sla_hours: number | null;
    escalation_approver_employee_id: number | null;
    syncable_count?: number;
};

type Delegation = {
    id: number;
    delegator_name: string;
    delegate_name: string;
    request_types: string[];
    start_date: string;
    end_date: string;
    is_active: boolean;
    state: 'active' | 'scheduled' | 'expired' | 'inactive';
    reason: string | null;
};

type EscalationLog = {
    id: number;
    request_type: string;
    request_id: number;
    stage: number;
    from_name: string;
    to_name: string;
    sla_hours: number;
    escalated_at: string;
};

type Employee = { id: number; label: string };

const labels: Record<string, string> = {
    attendance: 'Absensi',
    leave: 'Cuti',
    overtime: 'Lembur',
    shift_change: 'Perubahan Jadwal',
    business_trip: 'Perjalanan Dinas',
};

const requestTypes = ['attendance', 'leave', 'overtime', 'shift_change', 'business_trip'] as const;

const stateBadge: Record<Delegation['state'], { label: string; variant: 'default' | 'secondary' | 'outline' }> = {
    active: { label: 'Aktif', variant: 'default' },
    scheduled: { label: 'Terjadwal', variant: 'secondary' },
    expired: { label: 'Berakhir', variant: 'outline' },
    inactive: { label: 'Nonaktif', variant: 'outline' },
};

export default function ApprovalSettingsPage() {
    const { settings, delegations, escalationLogs, employees } = usePage<{
        settings: Setting[];
        delegations: Delegation[];
        escalationLogs: EscalationLog[];
        employees: Employee[];
    }>().props;

    const [delegationOpen, setDelegationOpen] = useState(false);
    const [slaDrafts, setSlaDrafts] = useState<Record<string, string>>(() =>
        Object.fromEntries(settings.map((s) => [s.request_type, s.sla_hours ? String(s.sla_hours) : ''])),
    );

    const delegationForm = useForm({
        delegator_employee_id: '',
        delegate_employee_id: '',
        request_types: [] as string[],
        start_date: '',
        end_date: '',
        reason: '',
    });

    const breadcrumbs: BreadcrumbItem[] = [
        { title: 'Pengaturan Approval', href: '/hris/approval-settings' },
    ];

    const save = (setting: Setting, patch: Partial<Setting>) =>
        router.put(
            `/hris/approval-settings/${setting.request_type}`,
            { ...setting, ...patch },
            { preserveScroll: true },
        );

    const syncApprovers = (requestType: string) =>
        router.post(
            `/hris/approval-settings/${requestType}/sync-approvers`,
            {},
            { preserveScroll: true },
        );

    const submitDelegation = (e: React.FormEvent) => {
        e.preventDefault();
        delegationForm.post('/hris/approval-settings/delegations', {
            preserveScroll: true,
            onSuccess: () => {
                setDelegationOpen(false);
                delegationForm.reset();
            },
        });
    };

    const toggleRequestType = (type: string) => {
        const current = delegationForm.data.request_types;
        delegationForm.setData(
            'request_types',
            current.includes(type) ? current.filter((t) => t !== type) : [...current, type],
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan Approval" />
            <div className="min-w-0 px-4 py-6 md:px-6">
                <div className="min-w-0 space-y-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div className="flex min-w-0 items-start gap-2">
                            <Settings2 className="mt-1 size-5 shrink-0 text-primary" />
                            <Heading
                                variant="small"
                                title="Kebijakan Approval & Delegasi"
                                description="Atur alur approval 1/2 tahap, batas SLA auto-eskalasi, dan delegasi sementara saat approver sedang cuti atau berhalangan."
                            />
                        </div>
                        <div className="flex flex-wrap gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                size="sm"
                                onClick={() =>
                                    router.post('/hris/approval-settings/escalate-now', {}, { preserveScroll: true })
                                }
                            >
                                <AlertTriangle className="mr-1.5 size-3.5" />
                                Jalankan Eskalasi
                            </Button>
                            <Button type="button" size="sm" onClick={() => setDelegationOpen(true)}>
                                <Plus className="mr-1.5 size-3.5" />
                                Tambah Delegasi
                            </Button>
                        </div>
                    </div>

                    <div className="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-2">
                        {settings.map((setting) => (
                            <Card key={setting.request_type} className="min-w-0">
                                <CardHeader>
                                    <CardTitle>{labels[setting.request_type]}</CardTitle>
                                    <CardDescription>
                                        Default tahap 1 menggunakan field Atasan pada data karyawan. Default tahap 2: President Director (level 0).
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="min-w-0 space-y-4">
                                    <div className="flex items-center gap-2">
                                        <Checkbox
                                            id={`${setting.request_type}-two`}
                                            checked={setting.two_line_enabled}
                                            onCheckedChange={(checked) =>
                                                save(setting, {
                                                    two_line_enabled: checked === true,
                                                })
                                            }
                                        />
                                        <Label htmlFor={`${setting.request_type}-two`}>
                                            Gunakan 2 line approval
                                        </Label>
                                    </div>

                                    <ApproverSelect
                                        label="Approver tahap 1 (opsional override)"
                                        defaultLabel="Default atasan dari data karyawan"
                                        value={setting.first_approver_employee_id}
                                        employees={employees}
                                        onChange={(value) =>
                                            save(setting, {
                                                first_approver_employee_id: value,
                                            })
                                        }
                                    />

                                    {setting.two_line_enabled && (
                                        <ApproverSelect
                                            label="Approver tahap 2 (opsional override)"
                                            value={setting.second_approver_employee_id}
                                            employees={employees}
                                            onChange={(value) =>
                                                save(setting, {
                                                    second_approver_employee_id: value,
                                                })
                                            }
                                        />
                                    )}

                                    <div className="space-y-3 rounded-md border bg-muted/30 p-3">
                                        <div className="grid gap-2 sm:grid-cols-[1fr_auto] sm:items-end">
                                            <div className="grid gap-1.5">
                                                <Label htmlFor={`${setting.request_type}-sla`} className="text-xs">
                                                    SLA Auto-Eskalasi (jam, kosong = nonaktif)
                                                </Label>
                                                <Input
                                                    id={`${setting.request_type}-sla`}
                                                    type="number"
                                                    min={1}
                                                    max={720}
                                                    placeholder="Mis. 48"
                                                    value={slaDrafts[setting.request_type] ?? ''}
                                                    onChange={(e) =>
                                                        setSlaDrafts((prev) => ({
                                                            ...prev,
                                                            [setting.request_type]: e.target.value,
                                                        }))
                                                    }
                                                />
                                            </div>
                                            <Button
                                                type="button"
                                                size="sm"
                                                variant="secondary"
                                                onClick={() => {
                                                    const raw = (slaDrafts[setting.request_type] ?? '').trim();
                                                    save(setting, {
                                                        sla_hours: raw === '' ? null : Number(raw),
                                                    });
                                                }}
                                            >
                                                Simpan SLA
                                            </Button>
                                        </div>

                                        <ApproverSelect
                                            label="Target Eskalasi (opsional)"
                                            defaultLabel="Otomatis: atasan approver / Direktur"
                                            value={setting.escalation_approver_employee_id}
                                            employees={employees}
                                            onChange={(value) =>
                                                save(setting, {
                                                    escalation_approver_employee_id: value,
                                                })
                                            }
                                        />
                                    </div>

                                    <div className="flex flex-wrap items-center justify-between gap-2 border-t pt-3">
                                        <span className="text-xs text-muted-foreground">
                                            {setting.syncable_count ?? 0} pengajuan pending tahap 1 dapat disinkronkan
                                        </span>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() => syncApprovers(setting.request_type)}
                                            disabled={(setting.syncable_count ?? 0) === 0}
                                        >
                                            <RefreshCw className="size-3.5" />
                                            Sync Approver
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>

                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between gap-3">
                            <div>
                                <CardTitle className="flex items-center gap-2 text-base">
                                    <UserCheck className="size-4 text-primary" />
                                    Delegasi Approval Sementara
                                </CardTitle>
                                <CardDescription>
                                    Penerima delegasi dapat melihat dan memproses approval milik pemberi delegasi selama rentang tanggal aktif.
                                </CardDescription>
                            </div>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="px-2 py-2">Pemberi</th>
                                        <th className="px-2 py-2">Penerima</th>
                                        <th className="px-2 py-2">Jenis Pengajuan</th>
                                        <th className="px-2 py-2">Periode</th>
                                        <th className="px-2 py-2">Status</th>
                                        <th className="px-2 py-2 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {delegations.length === 0 ? (
                                        <tr>
                                            <td colSpan={6} className="px-2 py-6 text-center text-muted-foreground">
                                                Belum ada delegasi approval.
                                            </td>
                                        </tr>
                                    ) : (
                                        delegations.map((row) => (
                                            <tr key={row.id} className="border-b last:border-0">
                                                <td className="px-2 py-2.5 font-medium">{row.delegator_name}</td>
                                                <td className="px-2 py-2.5">{row.delegate_name}</td>
                                                <td className="px-2 py-2.5">
                                                    {row.request_types.length === 0
                                                        ? 'Semua jenis'
                                                        : row.request_types.map((t) => labels[t] ?? t).join(', ')}
                                                </td>
                                                <td className="px-2 py-2.5">
                                                    <div>
                                                        {row.start_date} s.d. {row.end_date}
                                                    </div>
                                                    {row.reason && (
                                                        <div className="text-[11px] text-muted-foreground">{row.reason}</div>
                                                    )}
                                                </td>
                                                <td className="px-2 py-2.5">
                                                    <Badge variant={stateBadge[row.state].variant}>
                                                        {stateBadge[row.state].label}
                                                    </Badge>
                                                </td>
                                                <td className="px-2 py-2.5 text-right">
                                                    <div className="inline-flex gap-1">
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            className="size-7"
                                                            title={row.is_active ? 'Nonaktifkan' : 'Aktifkan'}
                                                            onClick={() =>
                                                                router.patch(
                                                                    `/hris/approval-settings/delegations/${row.id}/toggle`,
                                                                    {},
                                                                    { preserveScroll: true },
                                                                )
                                                            }
                                                        >
                                                            <Power className="size-3.5" />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            className="size-7 text-muted-foreground hover:text-destructive"
                                                            title="Hapus"
                                                            onClick={() =>
                                                                router.delete(`/hris/approval-settings/delegations/${row.id}`, {
                                                                    preserveScroll: true,
                                                                })
                                                            }
                                                        >
                                                            <Trash2 className="size-3.5" />
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <AlertTriangle className="size-4 text-amber-600" />
                                Riwayat Auto-Eskalasi (20 Terbaru)
                            </CardTitle>
                            <CardDescription>
                                Sistem memeriksa approval menggantung setiap jam dan otomatis memindahkan ke target eskalasi saat melewati SLA.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="px-2 py-2">Waktu</th>
                                        <th className="px-2 py-2">Jenis / ID</th>
                                        <th className="px-2 py-2">Tahap</th>
                                        <th className="px-2 py-2">Dari</th>
                                        <th className="px-2 py-2">Ke</th>
                                        <th className="px-2 py-2 text-right">SLA</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {escalationLogs.length === 0 ? (
                                        <tr>
                                            <td colSpan={6} className="px-2 py-6 text-center text-muted-foreground">
                                                Belum ada riwayat eskalasi.
                                            </td>
                                        </tr>
                                    ) : (
                                        escalationLogs.map((log) => (
                                            <tr key={log.id} className="border-b last:border-0">
                                                <td className="px-2 py-2">{log.escalated_at}</td>
                                                <td className="px-2 py-2">
                                                    {labels[log.request_type] ?? log.request_type} #{log.request_id}
                                                </td>
                                                <td className="px-2 py-2">Tahap {log.stage}</td>
                                                <td className="px-2 py-2">{log.from_name}</td>
                                                <td className="px-2 py-2 font-medium">{log.to_name}</td>
                                                <td className="px-2 py-2 text-right">{log.sla_hours} jam</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>
                </div>
            </div>

            <Dialog open={delegationOpen} onOpenChange={setDelegationOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah Delegasi Approval</DialogTitle>
                        <DialogDescription>
                            Kosongkan pilihan jenis pengajuan untuk mendelegasikan seluruh jenis approval.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitDelegation} className="space-y-4">
                        <ApproverSelect
                            label="Pemberi Delegasi (Approver Asal)"
                            defaultLabel="Pilih pemberi delegasi"
                            value={delegationForm.data.delegator_employee_id ? Number(delegationForm.data.delegator_employee_id) : null}
                            employees={employees}
                            onChange={(val) => delegationForm.setData('delegator_employee_id', val ? String(val) : '')}
                        />
                        <InputError message={delegationForm.errors.delegator_employee_id} />

                        <ApproverSelect
                            label="Penerima Delegasi (Pengganti Sementara)"
                            defaultLabel="Pilih penerima delegasi"
                            value={delegationForm.data.delegate_employee_id ? Number(delegationForm.data.delegate_employee_id) : null}
                            employees={employees}
                            onChange={(val) => delegationForm.setData('delegate_employee_id', val ? String(val) : '')}
                        />
                        <InputError message={delegationForm.errors.delegate_employee_id} />

                        <div className="grid grid-cols-2 gap-3">
                            <div className="grid gap-1.5">
                                <Label htmlFor="del-start">Mulai</Label>
                                <Input
                                    id="del-start"
                                    type="date"
                                    value={delegationForm.data.start_date}
                                    onChange={(e) => delegationForm.setData('start_date', e.target.value)}
                                    required
                                />
                                <InputError message={delegationForm.errors.start_date} />
                            </div>
                            <div className="grid gap-1.5">
                                <Label htmlFor="del-end">Selesai</Label>
                                <Input
                                    id="del-end"
                                    type="date"
                                    value={delegationForm.data.end_date}
                                    onChange={(e) => delegationForm.setData('end_date', e.target.value)}
                                    required
                                />
                                <InputError message={delegationForm.errors.end_date} />
                            </div>
                        </div>

                        <div className="grid gap-2">
                            <Label>Jenis Pengajuan (opsional, kosong = semua)</Label>
                            <div className="grid grid-cols-2 gap-2">
                                {requestTypes.map((type) => (
                                    <label key={type} className="flex cursor-pointer items-center gap-2 text-xs">
                                        <Checkbox
                                            checked={delegationForm.data.request_types.includes(type)}
                                            onCheckedChange={() => toggleRequestType(type)}
                                        />
                                        <span>{labels[type]}</span>
                                    </label>
                                ))}
                            </div>
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="del-reason">Alasan (opsional)</Label>
                            <Input
                                id="del-reason"
                                placeholder="Mis. Cuti tahunan / dinas luar"
                                value={delegationForm.data.reason}
                                onChange={(e) => delegationForm.setData('reason', e.target.value)}
                            />
                        </div>

                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setDelegationOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={delegationForm.processing}>
                                Simpan Delegasi
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}

function ApproverSelect({
    label,
    defaultLabel = 'Gunakan default',
    value,
    employees,
    onChange,
}: {
    label: string;
    defaultLabel?: string;
    value: number | null;
    employees: Employee[];
    onChange: (value: number | null) => void;
}) {
    const inputId = useId();
    return (
        <div className="grid min-w-0 gap-2">
            <Label htmlFor={inputId} className="leading-5">
                {label}
            </Label>
            <select
                id={inputId}
                className="block h-11 w-full max-w-full min-w-0 rounded-md border bg-background px-3 pr-10 text-sm focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-ring"
                value={value ?? ''}
                onChange={(event) => onChange(event.target.value ? Number(event.target.value) : null)}
            >
                <option value="">{defaultLabel}</option>
                {employees.map((employee) => (
                    <option key={employee.id} value={employee.id}>
                        {employee.label}
                    </option>
                ))}
            </select>
        </div>
    );
}
