import { Head, router, usePage } from '@inertiajs/react';
import { RefreshCw, Settings2 } from 'lucide-react';
import { useId } from 'react';
import Heading from '@/components/heading';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type Setting = {
    request_type: string;
    two_line_enabled: boolean;
    first_approver_employee_id: number | null;
    second_approver_employee_id: number | null;
    syncable_count?: number;
};
type Employee = { id: number; label: string };
const labels: Record<string, string> = {
    attendance: 'Absensi',
    leave: 'Cuti',
    overtime: 'Lembur',
    shift_change: 'Perubahan Jadwal',
};

export default function ApprovalSettingsPage() {
    const { settings, employees } = usePage<{
        settings: Setting[];
        employees: Employee[];
    }>().props;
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
    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan Approval" />
            <div className="min-w-0 px-4 py-6 md:px-6">
                <div className="min-w-0 space-y-5">
                    <div className="flex min-w-0 items-start gap-2">
                        <Settings2 className="mt-1 size-5 shrink-0 text-primary" />
                        <Heading
                            variant="small"
                            title="Pengaturan Approval"
                            description="Atur approval satu atau dua tahap untuk setiap jenis pengajuan baru."
                        />
                    </div>
                    <div className="grid min-w-0 grid-cols-1 gap-4 xl:grid-cols-2">
                        {settings.map((setting) => (
                            <Card
                                key={setting.request_type}
                                className="min-w-0"
                            >
                                <CardHeader>
                                    <CardTitle>
                                        {labels[setting.request_type]}
                                    </CardTitle>
                                    <CardDescription>
                                        Default tahap 1 menggunakan field Atasan
                                        pada data karyawan. Jika kosong atau
                                        atasan tidak aktif, approver belum
                                        ditetapkan. Default tahap 2: President
                                        Director (level 0).
                                    </CardDescription>
                                </CardHeader>
                                <CardContent className="min-w-0 space-y-4">
                                    <div className="flex items-center gap-2">
                                        <Checkbox
                                            id={`${setting.request_type}-two`}
                                            checked={setting.two_line_enabled}
                                            onCheckedChange={(checked) =>
                                                save(setting, {
                                                    two_line_enabled:
                                                        checked === true,
                                                })
                                            }
                                        />
                                        <Label
                                            htmlFor={`${setting.request_type}-two`}
                                        >
                                            Gunakan 2 line approval
                                        </Label>
                                    </div>
                                    <ApproverSelect
                                        label="Approver tahap 1 (opsional override)"
                                        defaultLabel="Default atasan dari data karyawan"
                                        value={
                                            setting.first_approver_employee_id
                                        }
                                        employees={employees}
                                        onChange={(value) =>
                                            save(setting, {
                                                first_approver_employee_id:
                                                    value,
                                            })
                                        }
                                    />
                                    {setting.two_line_enabled && (
                                        <ApproverSelect
                                            label="Approver tahap 2 (opsional override)"
                                            value={
                                                setting.second_approver_employee_id
                                            }
                                            employees={employees}
                                            onChange={(value) =>
                                                save(setting, {
                                                    second_approver_employee_id:
                                                        value,
                                                })
                                            }
                                        />
                                    )}
                                    <div className="flex flex-wrap items-center justify-between gap-2 border-t pt-3">
                                        <span className="text-xs text-muted-foreground">
                                            {setting.syncable_count ?? 0}{' '}
                                            pengajuan pending tahap 1 dapat
                                            disinkronkan
                                        </span>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={() =>
                                                syncApprovers(
                                                    setting.request_type,
                                                )
                                            }
                                            disabled={
                                                (setting.syncable_count ?? 0) ===
                                                0
                                            }
                                        >
                                            <RefreshCw className="size-3.5" />
                                            Sync Approver
                                        </Button>
                                    </div>
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                </div>
            </div>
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
                onChange={(event) =>
                    onChange(
                        event.target.value ? Number(event.target.value) : null,
                    )
                }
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
