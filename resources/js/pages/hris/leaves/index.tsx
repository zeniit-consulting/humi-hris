import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    Download,
    Eye,
    Filter,
    Paperclip,
    Pencil,
    Plus,
    Printer,
    RotateCcw,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import ActionIconButton from '@/components/action-icon-button';
import { AttachmentPreviewDialog } from '@/components/attachment-preview-dialog';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { DateRangePicker } from '@/components/ui/date-range-picker';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SearchableSelect from '@/components/ui/searchable-select';
import { SimplePagination } from '@/components/ui/simple-pagination';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import { formatWholeDays } from '@/lib/utils';
import { index as leavesIndex } from '@/routes/hris/leaves';
import type { BreadcrumbItem } from '@/types';

type PaginatorLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type Paginator<T> = {
    data: T[];
    links: PaginatorLink[];
    from: number | null;
    to: number | null;
    total: number;
};

type EmployeeOption = {
    id: number;
    label: string;
};

type LeaveRow = {
    id: number;
    employee_id: number;
    employee_label: string;
    leave_type: string;
    start_date: string;
    end_date: string;
    total_days: string;
    reason: string | null;
    attachment: string | null;
    attachment_name: string | null;
    status: string;
    rejection_reason: string | null;
};

type LeaveFormData = {
    employee_id: string;
    leave_type: string;
    start_date: string;
    end_date: string;
    reason: string;
    status: string;
    rejection_reason: string;
};

type Filters = {
    status: string;
    employee_id: string;
    date?: string;
    start_date?: string;
    end_date?: string;
    sort_dir: 'asc' | 'desc';
};

type PageProps = {
    leaves: Paginator<LeaveRow>;
    employees: EmployeeOption[];
    filters: Filters;
    statusOptions: string[];
    typeOptions: string[];
    stats: {
        pending: number;
        approved: number;
    };
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Cuti',
        href: leavesIndex(),
    },
];

const defaultForm: LeaveFormData = {
    employee_id: '',
    leave_type: 'annual',
    start_date: '',
    end_date: '',
    reason: '',
    status: 'pending',
    rejection_reason: '',
};

const statusLabelMap: Record<string, string> = {
    pending: 'Pending',
    approved: 'Approved',
    rejected: 'Rejected',
    cancelled: 'Cancelled',
};

const typeLabelMap: Record<string, string> = {
    annual: 'Cuti Tahunan (Annual Leave)',
    sick: 'Izin Sakit (Sick Leave)',
    unpaid: 'Izin (Unpaid Leave)',
    other: 'Cuti Khusus (Special Leave)',
};

export default function LeavePage() {
    const { leaves, employees, filters, statusOptions, typeOptions, stats } =
        usePage<PageProps>().props;

    const [filterState, setFilterState] = useState<Filters>(filters);
    const [dialogOpen, setDialogOpen] = useState(false);
    const [editingRow, setEditingRow] = useState<LeaveRow | null>(null);
    const [detailRow, setDetailRow] = useState<LeaveRow | null>(null);
    const [previewAttachment, setPreviewAttachment] = useState<{
        url: string;
        name?: string | null;
        title?: string;
    } | null>(null);
    const [withBackup, setWithBackup] = useState(false);
    const [backupName, setBackupName] = useState('');
    const [backupPosition, setBackupPosition] = useState('');
    const [backupTasks, setBackupTasks] = useState('');

    const buildLeaveFormUrl = (leaveId: number, mode: 'download' | 'stream') => {
        const params = new URLSearchParams();
        params.set('mode', mode);
        if (withBackup) {
            params.set('with_backup', '1');
            if (backupName.trim()) {
                params.set('backup_name', backupName.trim());
            }
            if (backupPosition.trim()) {
                params.set('backup_position', backupPosition.trim());
            }
            if (backupTasks.trim()) {
                params.set('backup_tasks', backupTasks.trim());
            }
        }
        return `/hris/leaves/${leaveId}/form-pdf?${params.toString()}`;
    };

    const form = useForm<LeaveFormData>(defaultForm);

    useEffect(() => {
        setFilterState(filters);
    }, [filters]);

    const openCreate = () => {
        setEditingRow(null);
        form.clearErrors();
        form.setData(defaultForm);
        setDialogOpen(true);
    };

    const openEdit = (row: LeaveRow) => {
        setEditingRow(row);
        form.clearErrors();
        form.setData({
            employee_id: String(row.employee_id),
            leave_type: row.leave_type,
            start_date: row.start_date,
            end_date: row.end_date,
            reason: row.reason ?? '',
            status: row.status,
            rejection_reason: row.rejection_reason ?? '',
        });
        setDialogOpen(true);
    };

    const submitForm = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        if (editingRow) {
            form.put(`/hris/leaves/${editingRow.id}`, {
                preserveScroll: true,
                onSuccess: () => {
                    setDialogOpen(false);
                    setEditingRow(null);
                    form.reset();
                },
            });
            return;
        }

        form.post('/hris/leaves', {
            preserveScroll: true,
            onSuccess: () => {
                setDialogOpen(false);
                form.reset();
            },
        });
    };

    const applyFilter = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        router.get(leavesIndex.url(), filterState, {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        });
    };

    const leaveExportQuery = new URLSearchParams(
        Object.entries({
            start_date: filterState.start_date ?? filterState.date ?? '',
            end_date: filterState.end_date ?? filterState.date ?? '',
            employee_id: filterState.employee_id,
            status: filterState.status,
        }).filter(([, value]) => value !== ''),
    ).toString();

    const leaveExportUrl =
        leaveExportQuery === ''
            ? '/hris/leaves/export'
            : `/hris/leaves/export?${leaveExportQuery}`;

    const dateRangeDisplay = filterState.start_date && filterState.end_date
        ? filterState.start_date === filterState.end_date
            ? filterState.start_date
            : `${filterState.start_date} s/d ${filterState.end_date}`
        : filterState.date || 'Semua';

    return (
        <AppLayout
            breadcrumbs={breadcrumbs}
            headerActions={
                <div className="flex gap-2">
                    <Button asChild size="sm" variant="outline">
                        <Link href="/hris/leaves/balances">
                            <CalendarDays className="size-4" />
                            Jatah Cuti
                        </Link>
                    </Button>
                    <Button size="sm" onClick={openCreate}>
                        <Plus className="size-4" />
                        Tambah Cuti
                    </Button>
                </div>
            }
        >
            <Head title="Cuti" />

            <div className="space-y-4 p-4">
                <div className="grid gap-4 md:grid-cols-2">
                    <Card className="gap-2 py-3">
                        <CardHeader className="px-4 pb-0">
                            <CardDescription>Pending</CardDescription>
                            <CardTitle className="text-2xl">
                                {stats.pending}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                    <Card className="gap-2 py-3">
                        <CardHeader className="px-4 pb-0">
                            <CardDescription>Approved</CardDescription>
                            <CardTitle className="text-2xl">
                                {stats.approved}
                            </CardTitle>
                        </CardHeader>
                    </Card>
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Filter</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={applyFilter}
                            className="grid gap-3 md:grid-cols-[220px_200px_150px_140px_auto]"
                        >
                            <div className="grid gap-2">
                                <Label htmlFor="filter_date">Rentang Tanggal</Label>
                                <DateRangePicker
                                    value={{
                                        from: filterState.start_date ?? filterState.date,
                                        to: filterState.end_date ?? filterState.date,
                                    }}
                                    onChange={(range) => {
                                        setFilterState((prev) => ({
                                            ...prev,
                                            start_date: range.from,
                                            end_date: range.to ?? range.from,
                                            date: range.from,
                                        }));
                                    }}
                                    placeholder="Semua tanggal..."
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="filter_employee">
                                    Karyawan
                                </Label>
                                <SearchableSelect
                                    id="filter_employee"
                                    value={
                                        filterState.employee_id === ''
                                            ? '__all'
                                            : filterState.employee_id
                                    }
                                    onValueChange={(value) =>
                                        setFilterState((prev) => ({
                                            ...prev,
                                            employee_id:
                                                value === '__all' ? '' : value,
                                        }))
                                    }
                                    placeholder="Semua"
                                    searchPlaceholder="Cari karyawan..."
                                    options={[
                                        {
                                            value: '__all',
                                            label: 'Semua karyawan',
                                        },
                                        ...employees.map((employee) => ({
                                            value: String(employee.id),
                                            label: employee.label,
                                        })),
                                    ]}
                                    className="w-full"
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="filter_status">Status</Label>
                                <Select
                                    value={
                                        filterState.status === ''
                                            ? '__all'
                                            : filterState.status
                                    }
                                    onValueChange={(value) =>
                                        setFilterState((prev) => ({
                                            ...prev,
                                            status:
                                                value === '__all' ? '' : value,
                                        }))
                                    }
                                >
                                    <SelectTrigger
                                        id="filter_status"
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="Semua" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__all">
                                            Semua status
                                        </SelectItem>
                                        {statusOptions.map((status) => (
                                            <SelectItem
                                                key={status}
                                                value={status}
                                            >
                                                {statusLabelMap[status] ??
                                                    status}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="filter_sort_dir">Urutkan</Label>
                                <Select
                                    value={filterState.sort_dir || 'desc'}
                                    onValueChange={(value) =>
                                        setFilterState((prev) => ({
                                            ...prev,
                                            sort_dir: value as 'asc' | 'desc',
                                        }))
                                    }
                                >
                                    <SelectTrigger
                                        id="filter_sort_dir"
                                        className="w-full"
                                    >
                                        <SelectValue placeholder="Terbaru" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="desc">
                                            Terbaru
                                        </SelectItem>
                                        <SelectItem value="asc">
                                            Terlama
                                        </SelectItem>
                                    </SelectContent>
                                </Select>
                            </div>
                            <div className="flex items-end gap-2">
                                <Button type="submit">
                                    <Filter className="size-4" />
                                    Terapkan
                                </Button>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() => {
                                        const reset: Filters = {
                                            date: '',
                                            start_date: '',
                                            end_date: '',
                                            employee_id: '',
                                            status: '',
                                            sort_dir: 'desc',
                                        };
                                        setFilterState(reset);
                                        router.get(leavesIndex.url(), reset, {
                                            preserveState: true,
                                            preserveScroll: true,
                                            replace: true,
                                        });
                                    }}
                                >
                                    <RotateCcw className="size-4" />
                                    Reset
                                </Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <CardTitle>Daftar Pengajuan</CardTitle>
                            <CardDescription>
                                Rentang tanggal aktif: {dateRangeDisplay}
                            </CardDescription>
                        </div>
                        <div className="flex flex-wrap items-center gap-3">
                            <SimplePagination data={leaves} />
                            <Button asChild size="sm" variant="outline">
                                <a href={leaveExportUrl}>
                                    <Download className="size-4" />
                                    Export .xls
                                </a>
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[960px] text-sm">
                                <thead>
                                    <tr className="border-b text-left">
                                        <th className="px-3 py-2">Karyawan</th>
                                        <th className="px-3 py-2">Jenis</th>
                                        <th className="px-3 py-2">Tanggal</th>
                                        <th className="px-3 py-2">Durasi</th>
                                        <th className="px-3 py-2">Status</th>
                                        <th className="px-3 py-2">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {leaves.data.length === 0 && (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="px-3 py-6 text-center text-muted-foreground"
                                            >
                                                Belum ada pengajuan cuti.
                                            </td>
                                        </tr>
                                    )}
                                    {leaves.data.map((row) => (
                                        <tr
                                            key={row.id}
                                            className="border-b align-top"
                                        >
                                            <td className="px-3 py-3">
                                                {row.employee_label}
                                            </td>
                                            <td className="px-3 py-3">
                                                {typeLabelMap[row.leave_type] ??
                                                    row.leave_type}
                                            </td>
                                            <td className="px-3 py-3">
                                                {row.start_date} s/d{' '}
                                                {row.end_date}
                                            </td>
                                            <td className="px-3 py-3">
                                                {formatWholeDays(row.total_days)} hari
                                            </td>
                                            <td className="px-3 py-3">
                                                <Badge
                                                    variant={
                                                        row.status ===
                                                        'approved'
                                                            ? 'default'
                                                            : row.status ===
                                                                'rejected'
                                                              ? 'destructive'
                                                              : 'secondary'
                                                    }
                                                >
                                                    {statusLabelMap[
                                                        row.status
                                                    ] ?? row.status}
                                                </Badge>
                                            </td>
                                            <td className="px-3 py-3">
                                                <div className="flex gap-1.5">
                                                    {row.attachment && (
                                                        <ActionIconButton
                                                            label="Lihat Lampiran"
                                                            icon={Paperclip}
                                                            variant="outline"
                                                            onClick={() =>
                                                                setPreviewAttachment({
                                                                    url: row.attachment!,
                                                                    name: row.attachment_name,
                                                                    title: `Lampiran Cuti - ${row.employee_label}`,
                                                                })
                                                            }
                                                        />
                                                    )}
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="icon"
                                                        className="size-8"
                                                        asChild
                                                        title="Unduh Formulir PDF"
                                                    >
                                                        <a
                                                            href={`/hris/leaves/${row.id}/form-pdf?mode=download`}
                                                        >
                                                            <Download className="size-4" />
                                                            <span className="sr-only">
                                                                Unduh Formulir PDF
                                                            </span>
                                                        </a>
                                                    </Button>
                                                    <ActionIconButton
                                                        label="Detail cuti"
                                                        icon={Eye}
                                                        variant="outline"
                                                        onClick={() =>
                                                            setDetailRow(row)
                                                        }
                                                    />
                                                    <ActionIconButton
                                                        label="Edit cuti"
                                                        icon={Pencil}
                                                        variant="outline"
                                                        onClick={() =>
                                                            openEdit(row)
                                                        }
                                                    />
                                                </div>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Dialog
                open={detailRow !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setDetailRow(null);
                    }
                }}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Detail Cuti</DialogTitle>
                        <DialogDescription>
                            Ringkasan pengajuan cuti karyawan.
                        </DialogDescription>
                    </DialogHeader>
                    {detailRow && (
                        <div className="grid gap-2 text-sm">
                            <p>Karyawan: {detailRow.employee_label}</p>
                            <p>
                                Periode: {detailRow.start_date} s/d{' '}
                                {detailRow.end_date}
                            </p>
                            <p>
                                Jenis:{' '}
                                {typeLabelMap[detailRow.leave_type] ??
                                    detailRow.leave_type}
                            </p>
                            <p>Status: {statusLabelMap[detailRow.status]}</p>
                            <p>Total hari: {formatWholeDays(detailRow.total_days)}</p>
                            <p>Alasan: {detailRow.reason ?? '-'}</p>
                            {detailRow.rejection_reason && (
                                <p>Alasan penolakan: {detailRow.rejection_reason}</p>
                            )}
                            {detailRow.attachment && (
                                <div className="pt-2">
                                    <p className="font-semibold text-foreground">
                                        Lampiran / Dokumen Pendukung:
                                    </p>
                                    <div className="mt-1.5">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            className="gap-2 text-xs"
                                            onClick={() =>
                                                setPreviewAttachment({
                                                    url: detailRow.attachment!,
                                                    name: detailRow.attachment_name,
                                                    title: `Lampiran Cuti - ${detailRow.employee_label}`,
                                                })
                                            }
                                        >
                                            <Paperclip className="size-3.5" />
                                            {detailRow.attachment_name || 'Lihat Lampiran'}
                                        </Button>
                                    </div>
                                </div>
                            )}
                            <div className="mt-2 space-y-3 rounded-lg border bg-muted/30 p-3">
                                <p className="text-xs font-semibold text-foreground">
                                    Formulir Permohonan Cuti (PDF / Cetak)
                                </p>
                                <label className="flex cursor-pointer items-start gap-2 text-xs">
                                    <Checkbox
                                        checked={withBackup}
                                        onCheckedChange={(checked) =>
                                            setWithBackup(Boolean(checked))
                                        }
                                    />
                                    <span>
                                        Tambahkan kolom pemberian tugas sementara (backup)
                                    </span>
                                </label>
                                {withBackup && (
                                    <div className="grid gap-2 pt-1">
                                        <div className="grid gap-1">
                                            <Label
                                                htmlFor="leaves_backup_name"
                                                className="text-xs"
                                            >
                                                Nama Pengganti (opsional)
                                            </Label>
                                            <Input
                                                id="leaves_backup_name"
                                                className="h-8 text-xs"
                                                placeholder="Kosongkan untuk tulis tangan"
                                                value={backupName}
                                                onChange={(e) =>
                                                    setBackupName(e.target.value)
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label
                                                htmlFor="leaves_backup_position"
                                                className="text-xs"
                                            >
                                                Jabatan Pengganti (opsional)
                                            </Label>
                                            <Input
                                                id="leaves_backup_position"
                                                className="h-8 text-xs"
                                                placeholder="Kosongkan untuk tulis tangan"
                                                value={backupPosition}
                                                onChange={(e) =>
                                                    setBackupPosition(e.target.value)
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-1">
                                            <Label
                                                htmlFor="leaves_backup_tasks"
                                                className="text-xs"
                                            >
                                                Tugas / Tanggung Jawab (opsional)
                                            </Label>
                                            <textarea
                                                id="leaves_backup_tasks"
                                                rows={2}
                                                className="border-input bg-background placeholder:text-muted-foreground focus-visible:border-ring focus-visible:ring-ring/50 w-full rounded-md border px-2.5 py-1.5 text-xs outline-none focus-visible:ring-[3px]"
                                                placeholder="Kosongkan untuk tulis tangan"
                                                value={backupTasks}
                                                onChange={(e) =>
                                                    setBackupTasks(e.target.value)
                                                }
                                            />
                                        </div>
                                    </div>
                                )}
                                <div className="flex flex-wrap items-center gap-2 pt-1">
                                    <Button
                                        type="button"
                                        size="sm"
                                        asChild
                                        className="h-8 gap-1.5 text-xs"
                                    >
                                        <a href={buildLeaveFormUrl(detailRow.id, 'download')}>
                                            <Download className="size-3.5" />
                                            <span>Unduh Formulir PDF</span>
                                        </a>
                                    </Button>
                                    <Button
                                        type="button"
                                        variant="outline"
                                        size="sm"
                                        asChild
                                        className="h-8 gap-1.5 text-xs"
                                    >
                                        <a
                                            href={buildLeaveFormUrl(detailRow.id, 'stream')}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            <Printer className="size-3.5" />
                                            <span>Cetak / Preview</span>
                                        </a>
                                    </Button>
                                </div>
                            </div>
                        </div>
                    )}
                </DialogContent>
            </Dialog>

            <Dialog
                open={dialogOpen}
                onOpenChange={(open) => {
                    setDialogOpen(open);
                    if (!open) {
                        setEditingRow(null);
                        form.reset();
                        form.clearErrors();
                    }
                }}
            >
                <DialogContent className="sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>
                            {editingRow ? 'Edit Cuti' : 'Tambah Cuti'}
                        </DialogTitle>
                        <DialogDescription>
                            Input detail pengajuan cuti karyawan.
                        </DialogDescription>
                    </DialogHeader>

                    <form
                        className="grid gap-3 md:grid-cols-2"
                        onSubmit={submitForm}
                    >
                        <div className="grid gap-2 md:col-span-2">
                            <Label htmlFor="employee">Karyawan</Label>
                            <SearchableSelect
                                id="employee"
                                value={
                                    form.data.employee_id === ''
                                        ? '__none'
                                        : form.data.employee_id
                                }
                                onValueChange={(value) =>
                                    form.setData(
                                        'employee_id',
                                        value === '__none' ? '' : value,
                                    )
                                }
                                placeholder="Pilih karyawan"
                                searchPlaceholder="Cari karyawan..."
                                options={[
                                    { value: '__none', label: '-' },
                                    ...employees.map((employee) => ({
                                        value: String(employee.id),
                                        label: employee.label,
                                    })),
                                ]}
                                className="w-full"
                            />
                            <InputError message={form.errors.employee_id} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="leave_type">Jenis Cuti</Label>
                            <Select
                                value={form.data.leave_type}
                                onValueChange={(value) =>
                                    form.setData('leave_type', value)
                                }
                            >
                                <SelectTrigger
                                    id="leave_type"
                                    className="w-full"
                                >
                                    <SelectValue placeholder="Pilih jenis" />
                                </SelectTrigger>
                                <SelectContent>
                                    {typeOptions.map((type) => (
                                        <SelectItem key={type} value={type}>
                                            {typeLabelMap[type] ?? type}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.leave_type} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="status">Status</Label>
                            <Select
                                value={form.data.status}
                                onValueChange={(value) =>
                                    form.setData('status', value)
                                }
                            >
                                <SelectTrigger id="status" className="w-full">
                                    <SelectValue placeholder="Pilih status" />
                                </SelectTrigger>
                                <SelectContent>
                                    {statusOptions.map((status) => (
                                        <SelectItem key={status} value={status}>
                                            {statusLabelMap[status] ?? status}
                                        </SelectItem>
                                    ))}
                                </SelectContent>
                            </Select>
                            <InputError message={form.errors.status} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="start_date">Tanggal Mulai</Label>
                            <Input
                                id="start_date"
                                type="date"
                                value={form.data.start_date}
                                onChange={(event) =>
                                    form.setData(
                                        'start_date',
                                        event.target.value,
                                    )
                                }
                                required
                            />
                            <InputError message={form.errors.start_date} />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="end_date">Tanggal Selesai</Label>
                            <Input
                                id="end_date"
                                type="date"
                                value={form.data.end_date}
                                onChange={(event) =>
                                    form.setData('end_date', event.target.value)
                                }
                                required
                            />
                            <InputError message={form.errors.end_date} />
                        </div>

                        <div className="grid gap-2 md:col-span-2">
                            <Label htmlFor="reason">Alasan</Label>
                            <Input
                                id="reason"
                                value={form.data.reason}
                                onChange={(event) =>
                                    form.setData('reason', event.target.value)
                                }
                            />
                            <InputError message={form.errors.reason} />
                        </div>

                        <div className="grid gap-2 md:col-span-2">
                            <Label htmlFor="rejection_reason">
                                Alasan Penolakan
                            </Label>
                            <Input
                                id="rejection_reason"
                                value={form.data.rejection_reason}
                                onChange={(event) =>
                                    form.setData(
                                        'rejection_reason',
                                        event.target.value,
                                    )
                                }
                            />
                            <InputError
                                message={form.errors.rejection_reason}
                            />
                        </div>

                        <div className="flex justify-end gap-2 md:col-span-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setDialogOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {editingRow ? 'Simpan' : 'Tambah'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>

            <AttachmentPreviewDialog
                open={previewAttachment !== null}
                onOpenChange={(open) => {
                    if (!open) setPreviewAttachment(null);
                }}
                url={previewAttachment?.url ?? null}
                name={previewAttachment?.name}
                title={previewAttachment?.title}
            />
        </AppLayout>
    );
}
