import { Head, router, useForm } from '@inertiajs/react';
import {
    CheckCircle2,
    Circle,
    ClipboardCheck,
    Plus,
    RefreshCw,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { Textarea } from '@/components/ui/textarea';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type ChecklistItem = {
    id: number;
    title: string;
    category: string;
    assigned_role: string | null;
    auto_check_key: string | null;
    is_required: boolean;
    is_completed: boolean;
    is_auto_completed: boolean;
    completed_at: string | null;
    notes: string | null;
    phase: string;
    employee_action_required: boolean;
    employee_is_completed: boolean;
    employee_notes: string | null;
};

type EmployeeChecklistRow = {
    id: number;
    employee_id: number;
    employee_name: string;
    employee_code: string;
    employment_status: string;
    type: 'onboarding' | 'offboarding';
    status: string;
    employee_submitted_at: string | null;
    employee_submission_notes: string | null;
    hr_verified_at: string | null;
    hr_review_notes: string | null;
    review_log: {
        decision: string;
        actor_name: string | null;
        at: string;
        notes: string | null;
    }[];
    completed_count: number;
    total_count: number;
    progress_percent: number;
    started_at: string | null;
    completed_at: string | null;
    items: ChecklistItem[];
};

type TemplateItem = {
    id: number;
    title: string;
    category: string;
    assigned_role: string | null;
    auto_check_key: string | null;
    is_required: boolean;
};

type Template = {
    id: number;
    type: 'onboarding' | 'offboarding';
    name: string;
    is_default: boolean;
    items: TemplateItem[];
};

type EmployeeOption = {
    id: number;
    label: string;
    employment_status: string;
};

type Props = {
    checklists: EmployeeChecklistRow[];
    templates: Template[];
    employees: EmployeeOption[];
    autoCheckOptions: Record<string, string>;
    filters: { type: string; status: string };
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Karyawan', href: '/hris/employees' },
    { title: 'Onboarding & Exit Checklist', href: '/hris/checklists' },
];
const statusLabels: Record<string, string> = {
    in_progress: 'Berjalan',
    awaiting_hr: 'Menunggu HR',
    revision: 'Perlu revisi',
    verified: 'Siap offboarding',
    completed: 'Selesai',
};

export default function EmployeeChecklistsPage({
    checklists,
    templates,
    employees,
    autoCheckOptions,
    filters,
}: Props) {
    const [tab, setTab] = useState<'active' | 'templates'>('active');
    const [createOpen, setCreateOpen] = useState(false);
    const [selectedChecklist, setSelectedChecklist] =
        useState<EmployeeChecklistRow | null>(null);
    const [itemFormTarget, setItemFormTarget] = useState<Template | null>(null);
    const reviewForm = useForm({ decision: 'approve', notes: '' });

    const createForm = useForm({
        employee_id: '',
        type: 'onboarding' as 'onboarding' | 'offboarding',
        template_id: '',
    });

    const templateItemForm = useForm({
        title: '',
        category: 'Umum',
        assigned_role: '',
        auto_check_key: '',
        is_required: true,
        phase: 'before_offboarding',
        employee_action_required: false,
    });

    const updateFilter = (nextType: string, nextStatus: string) => {
        router.get(
            '/hris/checklists',
            { type: nextType, status: nextStatus },
            { preserveScroll: true, preserveState: true },
        );
    };

    const submitCreate = (e: React.FormEvent) => {
        e.preventDefault();
        if (!createForm.data.employee_id) return;
        router.post(
            `/hris/checklists/employees/${createForm.data.employee_id}`,
            {
                type: createForm.data.type,
                template_id: createForm.data.template_id || null,
            },
            {
                onSuccess: () => {
                    setCreateOpen(false);
                    createForm.reset();
                },
            },
        );
    };

    const toggleItem = (item: ChecklistItem) => {
        router.patch(
            `/hris/checklists/items/${item.id}`,
            { is_completed: !item.is_completed },
            {
                preserveScroll: true,
                onSuccess: () => {
                    setSelectedChecklist((prev) =>
                        prev
                            ? {
                                  ...prev,
                                  items: prev.items.map((row) =>
                                      row.id === item.id
                                          ? {
                                                ...row,
                                                is_completed:
                                                    !item.is_completed,
                                                is_auto_completed: false,
                                            }
                                          : row,
                                  ),
                              }
                            : null,
                    );
                },
            },
        );
    };

    const submitTemplateItem = (e: React.FormEvent) => {
        e.preventDefault();
        if (!itemFormTarget) return;
        templateItemForm.post(
            `/hris/checklists/templates/${itemFormTarget.id}/items`,
            {
                preserveScroll: true,
                onSuccess: () => {
                    setItemFormTarget(null);
                    templateItemForm.reset();
                },
            },
        );
    };

    const matchingTemplates = templates.filter(
        (t) => t.type === createForm.data.type,
    );
    const liveSelected = selectedChecklist
        ? (checklists.find((c) => c.id === selectedChecklist.id) ??
          selectedChecklist)
        : null;

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Onboarding & Exit Clearance" />
            <div className="space-y-6 px-4 py-6 md:px-6">
                <div className="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                    <div className="flex items-start gap-2.5">
                        <ClipboardCheck className="mt-1 size-5 shrink-0 text-primary" />
                        <Heading
                            variant="small"
                            title="Onboarding & Exit Clearance Checklist"
                            description="Kelola daftar tugas karyawan baru (akun HSS, dokumen, aset, training) dan penyelesaian keluar karyawan (pengembalian aset, kasbon, tabungan)."
                        />
                    </div>
                    <Button onClick={() => setCreateOpen(true)}>
                        <Plus className="mr-1.5 size-4" />
                        Buat Checklist
                    </Button>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div
                        role="tablist"
                        className="flex gap-1.5 rounded-lg border bg-muted/40 p-1"
                    >
                        <button
                            type="button"
                            role="tab"
                            aria-selected={tab === 'active'}
                            onClick={() => setTab('active')}
                            className={`rounded-md px-3 py-1.5 text-xs font-medium ${
                                tab === 'active'
                                    ? 'bg-background shadow-sm'
                                    : 'text-muted-foreground'
                            }`}
                        >
                            Daftar Checklist ({checklists.length})
                        </button>
                        <button
                            type="button"
                            role="tab"
                            aria-selected={tab === 'templates'}
                            onClick={() => setTab('templates')}
                            className={`rounded-md px-3 py-1.5 text-xs font-medium ${
                                tab === 'templates'
                                    ? 'bg-background shadow-sm'
                                    : 'text-muted-foreground'
                            }`}
                        >
                            Template Checklist ({templates.length})
                        </button>
                    </div>

                    {tab === 'active' && (
                        <div className="flex gap-2">
                            <Select
                                value={filters.type}
                                onValueChange={(val) =>
                                    updateFilter(val, filters.status)
                                }
                            >
                                <SelectTrigger className="w-36">
                                    <SelectValue placeholder="Tipe" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        Semua Tipe
                                    </SelectItem>
                                    <SelectItem value="onboarding">
                                        Onboarding
                                    </SelectItem>
                                    <SelectItem value="offboarding">
                                        Exit Clearance
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                            <Select
                                value={filters.status}
                                onValueChange={(val) =>
                                    updateFilter(filters.type, val)
                                }
                            >
                                <SelectTrigger className="w-36">
                                    <SelectValue placeholder="Status" />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="all">
                                        Semua Status
                                    </SelectItem>
                                    <SelectItem value="in_progress">
                                        Berjalan
                                    </SelectItem>
                                    <SelectItem value="completed">
                                        Selesai
                                    </SelectItem>
                                    <SelectItem value="awaiting_hr">
                                        Menunggu HR
                                    </SelectItem>
                                    <SelectItem value="revision">
                                        Perlu revisi
                                    </SelectItem>
                                    <SelectItem value="verified">
                                        Siap offboarding
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                    )}
                </div>

                {tab === 'active' ? (
                    <div className="grid gap-4 md:grid-cols-2 lg:grid-cols-3">
                        {checklists.length === 0 ? (
                            <Card className="md:col-span-2 lg:col-span-3">
                                <CardContent className="py-10 text-center text-sm text-muted-foreground">
                                    Belum ada checklist karyawan. Klik{' '}
                                    <strong>Buat Checklist</strong> untuk
                                    memulai.
                                </CardContent>
                            </Card>
                        ) : (
                            checklists.map((row) => (
                                <Card key={row.id} className="flex flex-col">
                                    <CardHeader className="pb-2">
                                        <div className="flex items-start justify-between gap-2">
                                            <div>
                                                <CardTitle className="text-sm">
                                                    {row.employee_name}
                                                </CardTitle>
                                                <p className="text-xs text-muted-foreground">
                                                    {row.employee_code}
                                                </p>
                                            </div>
                                            <Badge
                                                variant={
                                                    row.type === 'onboarding'
                                                        ? 'default'
                                                        : 'outline'
                                                }
                                            >
                                                {row.type === 'onboarding'
                                                    ? 'Onboarding'
                                                    : 'Exit Clearance'}
                                            </Badge>
                                        </div>
                                    </CardHeader>
                                    <CardContent className="flex flex-1 flex-col justify-between gap-3">
                                        <div>
                                            <div className="mb-1 flex justify-between text-xs">
                                                <span className="text-muted-foreground">
                                                    {row.completed_count}/
                                                    {row.total_count} selesai
                                                </span>
                                                <span className="font-semibold">
                                                    {row.progress_percent}%
                                                </span>
                                            </div>
                                            <div className="h-2 w-full overflow-hidden rounded-full bg-muted">
                                                <div
                                                    className={`h-full transition-all ${
                                                        row.status ===
                                                        'completed'
                                                            ? 'bg-emerald-600'
                                                            : 'bg-primary'
                                                    }`}
                                                    style={{
                                                        width: `${row.progress_percent}%`,
                                                    }}
                                                />
                                            </div>
                                        </div>
                                        <div className="flex items-center justify-between gap-2 pt-1">
                                            <Badge
                                                variant={
                                                    row.status === 'completed'
                                                        ? 'secondary'
                                                        : 'outline'
                                                }
                                            >
                                                {statusLabels[row.status] ??
                                                    row.status}
                                            </Badge>
                                            <div className="flex gap-1.5">
                                                <Button
                                                    size="sm"
                                                    variant="ghost"
                                                    onClick={() =>
                                                        router.post(
                                                            `/hris/checklists/${row.id}/sync`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <RefreshCw className="size-3.5" />
                                                </Button>
                                                <Button
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setSelectedChecklist(
                                                            row,
                                                        )
                                                    }
                                                >
                                                    Detail
                                                </Button>
                                            </div>
                                        </div>
                                    </CardContent>
                                </Card>
                            ))
                        )}
                    </div>
                ) : (
                    <div className="grid gap-4 md:grid-cols-2">
                        {templates.map((tpl) => (
                            <Card key={tpl.id}>
                                <CardHeader className="flex flex-row items-center justify-between gap-2 pb-3">
                                    <div>
                                        <CardTitle className="text-sm">
                                            {tpl.name}
                                        </CardTitle>
                                        <p className="text-xs text-muted-foreground capitalize">
                                            {tpl.type}
                                        </p>
                                    </div>
                                    <Button
                                        size="sm"
                                        variant="outline"
                                        onClick={() => setItemFormTarget(tpl)}
                                    >
                                        <Plus className="mr-1 size-3.5" />
                                        Item
                                    </Button>
                                </CardHeader>
                                <CardContent className="space-y-2">
                                    {tpl.items.map((item) => (
                                        <div
                                            key={item.id}
                                            className="flex items-start justify-between gap-2 rounded-md border p-2.5 text-xs"
                                        >
                                            <div>
                                                <div className="font-medium">
                                                    {item.title}
                                                </div>
                                                <div className="mt-0.5 text-[11px] text-muted-foreground">
                                                    {item.category}
                                                    {item.assigned_role
                                                        ? ` · ${item.assigned_role}`
                                                        : ''}
                                                    {item.auto_check_key
                                                        ? ` · Otomatis: ${autoCheckOptions[item.auto_check_key] ?? item.auto_check_key}`
                                                        : ' · Manual'}
                                                </div>
                                            </div>
                                            <Button
                                                size="icon"
                                                variant="ghost"
                                                className="size-7 text-muted-foreground hover:text-destructive"
                                                onClick={() =>
                                                    router.delete(
                                                        `/hris/checklists/templates/${tpl.id}/items/${item.id}`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                                }
                                            >
                                                <Trash2 className="size-3.5" />
                                            </Button>
                                        </div>
                                    ))}
                                </CardContent>
                            </Card>
                        ))}
                    </div>
                )}
            </div>

            <Dialog open={createOpen} onOpenChange={setCreateOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Buat Checklist Karyawan</DialogTitle>
                        <DialogDescription>
                            Pilih karyawan dan jenis checklist. Item otomatis
                            akan langsung disinkronkan dari data sistem.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitCreate} className="space-y-4">
                        <div className="space-y-1.5">
                            <Label>Karyawan</Label>
                            <Select
                                value={createForm.data.employee_id}
                                onValueChange={(val) =>
                                    createForm.setData('employee_id', val)
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Pilih karyawan..." />
                                </SelectTrigger>
                                <SelectContent>
                                    {employees.map((emp) => (
                                        <SelectItem
                                            key={emp.id}
                                            value={String(emp.id)}
                                        >
                                            {emp.label}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Jenis Checklist</Label>
                            <Select
                                value={createForm.data.type}
                                onValueChange={(val) =>
                                    createForm.setData({
                                        ...createForm.data,
                                        type: val as
                                            | 'onboarding'
                                            | 'offboarding',
                                        template_id: '',
                                    })
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="onboarding">
                                        Onboarding Karyawan Baru
                                    </SelectItem>
                                    <SelectItem value="offboarding">
                                        Exit Clearance / Offboarding
                                    </SelectItem>
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="space-y-1.5">
                            <Label>Template</Label>
                            <Select
                                value={createForm.data.template_id}
                                onValueChange={(val) =>
                                    createForm.setData('template_id', val)
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue placeholder="Template default" />
                                </SelectTrigger>
                                <SelectContent>
                                    {matchingTemplates.map((t) => (
                                        <SelectItem
                                            key={t.id}
                                            value={String(t.id)}
                                        >
                                            {t.name}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreateOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={!createForm.data.employee_id}
                            >
                                Buat &amp; Sinkronkan
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={liveSelected !== null}
                onOpenChange={(open) => !open && setSelectedChecklist(null)}
            >
                <DialogContent className="max-w-lg">
                    <DialogHeader>
                        <DialogTitle>{liveSelected?.employee_name}</DialogTitle>
                        <DialogDescription>
                            {liveSelected?.type === 'onboarding'
                                ? 'Onboarding'
                                : 'Exit Clearance'}{' '}
                            · {liveSelected?.completed_count}/
                            {liveSelected?.total_count} selesai
                        </DialogDescription>
                    </DialogHeader>
                    <div className="max-h-[60vh] space-y-2 overflow-y-auto pr-1">
                        {liveSelected?.type === 'offboarding' && (
                            <div className="space-y-2 rounded-md bg-muted/40 p-3 text-sm">
                                <p className="font-medium">
                                    {statusLabels[liveSelected.status]}
                                </p>
                                <p>
                                    Alur: penugasan HR → form HSS → verifikasi
                                    HR → offboarding.
                                </p>
                                {liveSelected.employee_submitted_at && (
                                    <p>
                                        Form dikirim:{' '}
                                        {new Date(
                                            liveSelected.employee_submitted_at,
                                        ).toLocaleString('id-ID')}
                                    </p>
                                )}
                                {liveSelected.employee_submission_notes && (
                                    <p className="whitespace-pre-wrap">
                                        Catatan karyawan:{' '}
                                        {liveSelected.employee_submission_notes}
                                    </p>
                                )}
                                {liveSelected.hr_review_notes && (
                                    <p className="whitespace-pre-wrap">
                                        Catatan HR:{' '}
                                        {liveSelected.hr_review_notes}
                                    </p>
                                )}
                            </div>
                        )}
                        {liveSelected?.items.map((item) => (
                            <div
                                key={item.id}
                                className="flex items-start gap-2.5 rounded-md border p-3 text-xs"
                            >
                                <button
                                    type="button"
                                    onClick={() => toggleItem(item)}
                                    aria-label={`Verifikasi ${item.title}`}
                                    disabled={
                                        liveSelected?.type === 'offboarding' &&
                                        !!item.auto_check_key
                                    }
                                    className="mt-0.5 shrink-0"
                                >
                                    {item.is_completed ? (
                                        <CheckCircle2 className="size-4 text-emerald-600" />
                                    ) : (
                                        <Circle className="size-4 text-muted-foreground" />
                                    )}
                                </button>
                                <div className="min-w-0 flex-1">
                                    <div
                                        className={`font-medium ${item.is_completed ? 'line-through opacity-70' : ''}`}
                                    >
                                        {item.title}
                                        {item.is_required && (
                                            <span className="ml-1 text-destructive">
                                                *
                                            </span>
                                        )}
                                    </div>
                                    <div className="mt-0.5 text-[11px] text-muted-foreground">
                                        {item.category}
                                        {item.assigned_role
                                            ? ` · ${item.assigned_role}`
                                            : ''}
                                        {item.auto_check_key && (
                                            <span className="ml-1 text-primary">
                                                (
                                                {item.is_auto_completed
                                                    ? 'Terverifikasi otomatis'
                                                    : 'Cek otomatis'}
                                                )
                                            </span>
                                        )}
                                    </div>
                                    {liveSelected?.type === 'offboarding' && (
                                        <div className="mt-3 space-y-2">
                                            <label className="flex items-center gap-2">
                                                <input
                                                    type="checkbox"
                                                    checked={
                                                        item.employee_action_required
                                                    }
                                                    disabled={
                                                        item.phase ===
                                                            'after_offboarding' ||
                                                        liveSelected.employment_status ===
                                                            'resigned'
                                                    }
                                                    onChange={(e) =>
                                                        router.patch(
                                                            `/hris/checklists/items/${item.id}/assignment`,
                                                            {
                                                                phase: item.phase,
                                                                employee_action_required:
                                                                    e.target
                                                                        .checked,
                                                            },
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                />
                                                Diisi karyawan di HSS
                                            </label>
                                            <label className="block space-y-1">
                                                <span>Waktu penyelesaian</span>
                                                <select
                                                    className="w-full rounded border bg-background p-2"
                                                    value={item.phase}
                                                    disabled={
                                                        [
                                                            'portal_deactivated',
                                                            'saving_disbursed',
                                                        ].includes(
                                                            item.auto_check_key ??
                                                                '',
                                                        ) ||
                                                        liveSelected.employment_status ===
                                                            'resigned'
                                                    }
                                                    onChange={(e) =>
                                                        router.patch(
                                                            `/hris/checklists/items/${item.id}/assignment`,
                                                            {
                                                                phase: e.target
                                                                    .value,
                                                                employee_action_required:
                                                                    item.employee_action_required,
                                                            },
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <option value="before_offboarding">
                                                        Sebelum offboarding
                                                    </option>
                                                    <option value="after_offboarding">
                                                        Setelah offboarding
                                                    </option>
                                                </select>
                                            </label>
                                            {item.employee_action_required && (
                                                <p>
                                                    Karyawan:{' '}
                                                    {item.employee_is_completed
                                                        ? 'Sudah dilakukan'
                                                        : 'Belum dicentang'}
                                                </p>
                                            )}
                                            {item.employee_notes && (
                                                <p className="whitespace-pre-wrap">
                                                    Catatan karyawan:{' '}
                                                    {item.employee_notes}
                                                </p>
                                            )}
                                        </div>
                                    )}
                                </div>
                            </div>
                        ))}
                        {liveSelected?.type === 'offboarding' &&
                            liveSelected.employment_status !== 'resigned' && (
                                <div className="space-y-3 border-t pt-4">
                                    <label className="block space-y-2 text-sm">
                                        <span>Catatan verifikasi / revisi</span>
                                        <Textarea
                                            maxLength={2000}
                                            value={reviewForm.data.notes}
                                            onChange={(e) =>
                                                reviewForm.setData(
                                                    'notes',
                                                    e.target.value,
                                                )
                                            }
                                        />
                                    </label>
                                    {Object.values(reviewForm.errors).map(
                                        (error, index) => (
                                            <p
                                                role="alert"
                                                key={index}
                                                className="text-sm text-destructive"
                                            >
                                                {error}
                                            </p>
                                        ),
                                    )}
                                    <div className="flex flex-wrap gap-2">
                                        <Button
                                            size="sm"
                                            disabled={
                                                !liveSelected.employee_submitted_at ||
                                                !!liveSelected.hr_verified_at ||
                                                reviewForm.processing
                                            }
                                            onClick={() =>
                                                reviewForm
                                                    .transform((data) => ({
                                                        ...data,
                                                        decision: 'approve',
                                                    }))
                                                    .post(
                                                        `/hris/checklists/${liveSelected.id}/review`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                            }
                                        >
                                            Verifikasi HR
                                        </Button>
                                        <Button
                                            size="sm"
                                            variant="outline"
                                            disabled={
                                                !liveSelected.employee_submitted_at ||
                                                reviewForm.processing
                                            }
                                            onClick={() =>
                                                reviewForm
                                                    .transform((data) => ({
                                                        ...data,
                                                        decision: 'revision',
                                                    }))
                                                    .post(
                                                        `/hris/checklists/${liveSelected.id}/review`,
                                                        {
                                                            preserveScroll: true,
                                                        },
                                                    )
                                            }
                                        >
                                            Kembalikan untuk revisi
                                        </Button>
                                    </div>
                                    {liveSelected.hr_verified_at && (
                                        <a
                                            className="block text-sm text-primary underline"
                                            href={`/hris/employees?search=${encodeURIComponent(liveSelected.employee_code)}`}
                                        >
                                            Lanjut ke data karyawan untuk
                                            offboarding
                                        </a>
                                    )}
                                </div>
                            )}
                        {liveSelected?.type === 'offboarding' &&
                            liveSelected.review_log.length > 0 && (
                                <details className="border-t pt-3 text-xs">
                                    <summary>Riwayat verifikasi</summary>
                                    {liveSelected.review_log.map(
                                        (entry, index) => (
                                            <p
                                                key={index}
                                                className="mt-2 whitespace-pre-wrap"
                                            >
                                                {new Date(
                                                    entry.at,
                                                ).toLocaleString('id-ID')}{' '}
                                                · {entry.actor_name ?? 'Sistem'}{' '}
                                                · {entry.decision}
                                                {entry.notes
                                                    ? ` — ${entry.notes}`
                                                    : ''}
                                            </p>
                                        ),
                                    )}
                                </details>
                            )}
                    </div>
                    <div className="flex justify-between gap-2 pt-2">
                        <Button
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                liveSelected &&
                                router.post(
                                    `/hris/checklists/${liveSelected.id}/sync`,
                                    {},
                                    { preserveScroll: true },
                                )
                            }
                        >
                            <RefreshCw className="mr-1.5 size-3.5" />
                            Sinkronkan Otomatis
                        </Button>
                        <Button
                            size="sm"
                            onClick={() => setSelectedChecklist(null)}
                        >
                            Tutup
                        </Button>
                    </div>
                </DialogContent>
            </Dialog>

            <Dialog
                open={itemFormTarget !== null}
                onOpenChange={(open) => !open && setItemFormTarget(null)}
            >
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>
                            Tambah Item ke {itemFormTarget?.name}
                        </DialogTitle>
                    </DialogHeader>
                    <form onSubmit={submitTemplateItem} className="space-y-3">
                        {itemFormTarget?.type === 'offboarding' && (
                            <div className="space-y-3">
                                <label className="block space-y-1 text-sm">
                                    <span>Waktu penyelesaian</span>
                                    <select
                                        className="w-full rounded border bg-background p-2"
                                        value={templateItemForm.data.phase}
                                        onChange={(e) =>
                                            templateItemForm.setData(
                                                'phase',
                                                e.target.value,
                                            )
                                        }
                                    >
                                        <option value="before_offboarding">
                                            Sebelum offboarding
                                        </option>
                                        <option value="after_offboarding">
                                            Setelah offboarding
                                        </option>
                                    </select>
                                </label>
                                <label className="flex items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={
                                            templateItemForm.data
                                                .employee_action_required
                                        }
                                        disabled={
                                            templateItemForm.data.phase ===
                                            'after_offboarding'
                                        }
                                        onChange={(e) =>
                                            templateItemForm.setData(
                                                'employee_action_required',
                                                e.target.checked,
                                            )
                                        }
                                    />
                                    Diisi karyawan di HSS
                                </label>
                            </div>
                        )}
                        <div className="space-y-1">
                            <Label>Judul Item</Label>
                            <Input
                                value={templateItemForm.data.title}
                                onChange={(e) =>
                                    templateItemForm.setData(
                                        'title',
                                        e.target.value,
                                    )
                                }
                                required
                            />
                        </div>
                        <div className="grid grid-cols-2 gap-3">
                            <div className="space-y-1">
                                <Label>Kategori</Label>
                                <Input
                                    value={templateItemForm.data.category}
                                    onChange={(e) =>
                                        templateItemForm.setData(
                                            'category',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                            <div className="space-y-1">
                                <Label>PIC / Peran</Label>
                                <Input
                                    value={templateItemForm.data.assigned_role}
                                    onChange={(e) =>
                                        templateItemForm.setData(
                                            'assigned_role',
                                            e.target.value,
                                        )
                                    }
                                />
                            </div>
                        </div>
                        <div className="space-y-1">
                            <Label>Cek Otomatis (opsional)</Label>
                            <Select
                                value={
                                    templateItemForm.data.auto_check_key ||
                                    'manual'
                                }
                                onValueChange={(val) =>
                                    templateItemForm.setData(
                                        'auto_check_key',
                                        val === 'manual' ? '' : val,
                                    )
                                }
                            >
                                <SelectTrigger>
                                    <SelectValue />
                                </SelectTrigger>
                                <SelectContent>
                                    <SelectItem value="manual">
                                        Manual
                                    </SelectItem>
                                    {Object.entries(autoCheckOptions).map(
                                        ([key, label]) => (
                                            <SelectItem key={key} value={key}>
                                                {label}
                                            </SelectItem>
                                        ),
                                    )}
                                </SelectContent>
                            </Select>
                        </div>
                        <div className="flex justify-end gap-2 pt-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setItemFormTarget(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={templateItemForm.processing}
                            >
                                Simpan
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
