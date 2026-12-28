import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    CalendarDays,
    Check,
    ChevronRight,
    HandCoins,
    Pencil,
    Plus,
    Settings2,
    Trash2,
    X,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useMemo, useState } from 'react';
import InputError from '@/components/input-error';
import { LockedFeatureBanner } from '@/components/locked-feature-banner';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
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
    DialogFooter,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import SearchableSelect from '@/components/ui/searchable-select';
import AppLayout from '@/layouts/app-layout';
import {
    formatThousandDigits,
    normalizeDigitInput,
} from '@/lib/currency-input';
import {
    destroy as kasbonsDestroy,
    index as kasbonsIndex,
    store as kasbonsStore,
    update as kasbonsUpdate,
} from '@/routes/hris/kasbons';
import type { BreadcrumbItem } from '@/types';

type KasbonItem = {
    id: number;
    employee_id: number;
    employee_label: string;
    amount: string;
    status?: 'pending' | 'approved' | 'rejected';
    approved_at?: string | null;
    approver_name?: string | null;
    rejection_reason?: string | null;
    deduction_date: string;
    notes: string | null;
    installment_number?: number;
    installment_count?: number;
    total_amount?: number;
};

type EmployeeOption = {
    id: number;
    label: string;
    salary_reference?: number;
    limit_source?: 'salary_percentage' | 'company_saving';
    company_saving_balance?: number | null;
    max_amount?: number;
    used_amount?: number;
    available_amount?: number;
};

type KasbonFormData = {
    employee_id: string;
    amount: string;
    installments: string;
    deduction_date: string;
    notes: string;
    period: string;
};

type KasbonSettings = {
    max_salary_percentage: number;
    max_installments: number;
    limit_source?: 'salary_percentage' | 'company_saving';
    company_saving_enabled?: boolean;
};

type PageProps = {
    period: string;
    kasbons: KasbonItem[];
    employeeOptions: EmployeeOption[];
    kasbonSettings?: KasbonSettings;
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Kasbon',
        href: kasbonsIndex(),
    },
];

const formatCurrency = (value: null | number | string) => {
    return new Intl.NumberFormat('id-ID', {
        style: 'currency',
        currency: 'IDR',
        maximumFractionDigits: 0,
    }).format(Number(value ?? 0));
};

const parseEmployeeLabel = (label: string) => {
    const [code, ...nameParts] = label.split(' - ');

    return {
        code: code ?? '-',
        name: nameParts.join(' - ') || label,
    };
};

const periodStartDate = (period: string) => {
    if (/^\d{4}-\d{2}$/.test(period)) {
        return `${period}-01`;
    }

    return new Date().toISOString().slice(0, 10);
};

export default function KasbonPage() {
    const {
        period,
        kasbons,
        employeeOptions,
        kasbonSettings = { max_salary_percentage: 50, max_installments: 12 },
    } = usePage<PageProps>().props;
    const { subscription } = usePage().props;
    const isLocked = subscription?.locked_features?.includes('kasbon') ?? false;

    const [periodState, setPeriodState] = useState(period);
    const [kasbonDialogOpen, setKasbonDialogOpen] = useState(false);
    const [settingsDialogOpen, setSettingsDialogOpen] = useState(false);
    const [editingKasbon, setEditingKasbon] = useState<KasbonItem | null>(null);
    const [rejectingKasbon, setRejectingKasbon] = useState<KasbonItem | null>(null);
    const rejectForm = useForm({ rejection_reason: '' });

    const handleApproveKasbon = (kasbon: KasbonItem) => {
        router.post(
            `/hris/kasbons/${kasbon.id}/approve`,
            {},
            { preserveScroll: true },
        );
    };

    const openRejectKasbon = (kasbon: KasbonItem) => {
        setRejectingKasbon(kasbon);
        rejectForm.setData({ rejection_reason: '' });
        rejectForm.clearErrors();
    };

    const submitRejectKasbon = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!rejectingKasbon) return;

        rejectForm.post(`/hris/kasbons/${rejectingKasbon.id}/reject`, {
            preserveScroll: true,
            onSuccess: () => setRejectingKasbon(null),
        });
    };

    const kasbonForm = useForm<KasbonFormData>({
        employee_id: '',
        amount: '',
        installments: '1',
        deduction_date: periodStartDate(period),
        notes: '',
        period,
    });

    const settingsForm = useForm({
        kasbon_max_salary_percentage: kasbonSettings.max_salary_percentage ?? 50,
        kasbon_limit_source: (kasbonSettings.limit_source ?? 'salary_percentage') as 'salary_percentage' | 'company_saving',
        kasbon_max_installments: kasbonSettings.max_installments ?? 12,
        period,
    });

    const selectedEmployeeOption = useMemo(
        () =>
            employeeOptions.find(
                (employee) => String(employee.id) === kasbonForm.data.employee_id,
            ) ?? null,
        [employeeOptions, kasbonForm.data.employee_id],
    );

    const summary = useMemo(() => {
        return {
            totalEntries: kasbons.length,
            totalAmount: kasbons.reduce(
                (sum, kasbon) => sum + Number(kasbon.amount ?? 0),
                0,
            ),
        };
    }, [kasbons]);

    const applyPeriodFilter = () => {
        router.get(
            kasbonsIndex.url(),
            { period: periodState },
            {
                preserveScroll: true,
                replace: true,
            },
        );
    };

    const resetKasbonForm = () => {
        setEditingKasbon(null);
        kasbonForm.clearErrors();
        kasbonForm.setData({
            employee_id: '',
            amount: '',
            installments: '1',
            deduction_date: periodStartDate(periodState),
            notes: '',
            period: periodState,
        });
    };

    const openKasbonCreate = () => {
        resetKasbonForm();
        setKasbonDialogOpen(true);
    };

    const openKasbonEdit = (kasbon: KasbonItem) => {
        setEditingKasbon(kasbon);
        kasbonForm.clearErrors();
        kasbonForm.setData({
            employee_id: String(kasbon.employee_id),
            amount: String(Number(kasbon.amount ?? 0)),
            installments: String(kasbon.installment_count ?? 1),
            deduction_date: kasbon.deduction_date,
            notes: kasbon.notes ?? '',
            period: periodState,
        });
        setKasbonDialogOpen(true);
    };

    const openSettingsDialog = () => {
        settingsForm.clearErrors();
        settingsForm.setData({
            kasbon_max_salary_percentage:
                kasbonSettings.max_salary_percentage ?? 50,
            kasbon_limit_source:
                (kasbonSettings.limit_source ?? 'salary_percentage') as 'salary_percentage' | 'company_saving',
            kasbon_max_installments: kasbonSettings.max_installments ?? 12,
            period: periodState,
        });
        setSettingsDialogOpen(true);
    };

    const submitKasbonForm = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();

        kasbonForm.transform((data) => ({
            ...data,
            period: periodState,
            installments: Number(data.installments || 1),
        }));

        if (editingKasbon) {
            kasbonForm.put(kasbonsUpdate.url(editingKasbon.id), {
                preserveScroll: true,
                onSuccess: () => {
                    resetKasbonForm();
                    setKasbonDialogOpen(false);
                },
            });
            return;
        }

        kasbonForm.post(kasbonsStore.url(), {
            preserveScroll: true,
            onSuccess: () => {
                resetKasbonForm();
                setKasbonDialogOpen(false);
            },
        });
    };

    const submitSettingsForm = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        settingsForm.patch('/hris/kasbons/settings', {
            preserveScroll: true,
            onSuccess: () => {
                setSettingsDialogOpen(false);
            },
        });
    };

    const handleDeleteKasbon = (kasbonId: number) => {
        router.delete(kasbonsDestroy.url(kasbonId), {
            data: { period: periodState },
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Kasbon" />

            {isLocked && (
                <LockedFeatureBanner featureName="Kasbon" planRequired="plus" />
            )}

            <div className="space-y-4 p-4">
                {isLocked && (
                    <LockedFeatureBanner
                        featureName="Kasbon"
                        planRequired="plus"
                    />
                )}
                <Card>
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <div>
                            <CardTitle className="flex items-center gap-2">
                                <HandCoins className="size-4" />
                                Manajemen Kasbon
                            </CardTitle>
                            <CardDescription>
                                Kelola kasbon per karyawan. Maksimal pengajuan{' '}
                                <span className="font-medium text-foreground">
                                    {kasbonSettings.max_salary_percentage}% dari gaji
                                </span>{' '}
                                · Maksimal cicilan{' '}
                                <span className="font-medium text-foreground">
                                    {kasbonSettings.max_installments} kali bayar
                                </span>
                                .
                            </CardDescription>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={openSettingsDialog}
                            >
                                <Settings2 className="size-4" />
                                Pengaturan Kasbon
                            </Button>
                            <Button type="button" onClick={openKasbonCreate}>
                                <Plus className="size-4" />
                                Tambah Data Kasbon
                            </Button>
                        </div>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        <form
                            onSubmit={(event) => {
                                event.preventDefault();
                                applyPeriodFilter();
                            }}
                            className="flex flex-wrap items-end gap-2"
                        >
                            <div className="grid w-[220px] shrink-0 gap-2">
                                <Label htmlFor="period">Periode</Label>
                                <div className="relative">
                                    <CalendarDays className="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        id="period"
                                        type="month"
                                        value={periodState}
                                        onChange={(event) =>
                                            setPeriodState(event.target.value)
                                        }
                                        onKeyDown={(event) => {
                                            if (event.key === 'Enter') {
                                                event.preventDefault();
                                                applyPeriodFilter();
                                            }
                                        }}
                                        className="pl-9"
                                    />
                                </div>
                            </div>
                            <Button
                                type="submit"
                                size="icon"
                                variant="outline"
                                className="size-9 shrink-0"
                                title="Terapkan periode"
                                aria-label="Terapkan periode"
                            >
                                <ChevronRight className="size-4" />
                            </Button>
                        </form>

                        <div className="rounded-lg border">
                            <div className="flex flex-wrap items-center justify-between gap-2 border-b px-3 py-2 text-sm">
                                <p className="font-medium">
                                    Daftar Kasbon Periode {period}
                                </p>
                                <p className="text-muted-foreground">
                                    {summary.totalEntries} entri • Total{' '}
                                    {formatCurrency(summary.totalAmount)}
                                </p>
                            </div>

                            <div className="overflow-x-auto">
                                <table className="w-full min-w-[860px] text-sm">
                                    <thead>
                                        <tr className="border-b text-left">
                                            <th className="px-3 py-2">
                                                Tanggal
                                            </th>
                                            <th className="px-3 py-2">
                                                Karyawan
                                            </th>
                                            <th className="px-3 py-2">
                                                Catatan
                                            </th>
                                            <th className="px-3 py-2">
                                                Nominal
                                            </th>
                                            <th className="px-3 py-2">
                                                Status
                                            </th>
                                            <th className="px-3 py-2 text-right">
                                                Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {kasbons.length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={6}
                                                    className="px-3 py-6 text-center text-muted-foreground"
                                                >
                                                    Belum ada kasbon di periode
                                                    ini.
                                                </td>
                                            </tr>
                                        )}
                                        {kasbons.map((kasbon) => (
                                            <tr
                                                key={kasbon.id}
                                                className="border-b align-top"
                                            >
                                                <td className="px-3 py-3">
                                                    {kasbon.deduction_date}
                                                </td>
                                                <td className="px-3 py-3">
                                                    {
                                                        parseEmployeeLabel(
                                                            kasbon.employee_label,
                                                        ).name
                                                    }
                                                    <p className="text-xs text-muted-foreground">
                                                        {
                                                            parseEmployeeLabel(
                                                                kasbon.employee_label,
                                                            ).code
                                                        }
                                                    </p>
                                                </td>
                                                <td className="px-3 py-3">
                                                    {kasbon.notes?.trim() !== ''
                                                        ? kasbon.notes
                                                        : '-'}
                                                </td>
                                                <td className="px-3 py-3 font-medium">
                                                    <div>
                                                        {formatCurrency(
                                                            kasbon.amount,
                                                        )}
                                                    </div>
                                                    {(kasbon.installment_count ??
                                                        1) > 1 && (
                                                        <Badge
                                                            variant="secondary"
                                                            className="mt-1 text-[11px]"
                                                        >
                                                            Cicilan{' '}
                                                            {
                                                                kasbon.installment_number
                                                            }
                                                            /
                                                            {
                                                                kasbon.installment_count
                                                            }{' '}
                                                            (Total{' '}
                                                            {formatCurrency(
                                                                kasbon.total_amount ??
                                                                    kasbon.amount,
                                                            )}
                                                            )
                                                        </Badge>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3">
                                                    {kasbon.status === 'pending' ? (
                                                        <Badge className="bg-amber-100 text-amber-800 hover:bg-amber-100">
                                                            Menunggu
                                                        </Badge>
                                                    ) : kasbon.status === 'rejected' ? (
                                                        <div className="space-y-1">
                                                            <Badge variant="destructive">
                                                                Ditolak
                                                            </Badge>
                                                            {kasbon.rejection_reason && (
                                                                <p className="text-[11px] text-muted-foreground">
                                                                    {kasbon.rejection_reason}
                                                                </p>
                                                            )}
                                                        </div>
                                                    ) : (
                                                        <Badge className="bg-green-100 text-green-800 hover:bg-green-100">
                                                            Disetujui
                                                        </Badge>
                                                    )}
                                                </td>
                                                <td className="px-3 py-3">
                                                    <div className="flex flex-wrap justify-end gap-1">
                                                        {kasbon.status === 'pending' && (
                                                            <>
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    className="border-emerald-200 text-emerald-700 hover:bg-emerald-50 hover:text-emerald-800"
                                                                    onClick={() =>
                                                                        handleApproveKasbon(
                                                                            kasbon,
                                                                        )
                                                                    }
                                                                >
                                                                    <Check className="size-3.5" />
                                                                    Setujui
                                                                </Button>
                                                                <Button
                                                                    type="button"
                                                                    variant="outline"
                                                                    size="sm"
                                                                    className="border-rose-200 text-rose-700 hover:bg-rose-50 hover:text-rose-800"
                                                                    onClick={() =>
                                                                        openRejectKasbon(
                                                                            kasbon,
                                                                        )
                                                                    }
                                                                >
                                                                    <X className="size-3.5" />
                                                                    Tolak
                                                                </Button>
                                                            </>
                                                        )}
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            onClick={() =>
                                                                openKasbonEdit(
                                                                    kasbon,
                                                                )
                                                            }
                                                        >
                                                            <Pencil className="size-3.5" />
                                                            Edit
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            className="text-red-600 hover:text-red-700"
                                                            onClick={() => {
                                                                if (
                                                                    window.confirm(
                                                                        'Hapus data kasbon ini?',
                                                                    )
                                                                ) {
                                                                    handleDeleteKasbon(
                                                                        kasbon.id,
                                                                    );
                                                                }
                                                            }}
                                                        >
                                                            <Trash2 className="size-3.5" />
                                                            Hapus
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))}
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </CardContent>
                </Card>
            </div>

            <Dialog
                open={kasbonDialogOpen}
                onOpenChange={(open) => {
                    setKasbonDialogOpen(open);
                    if (!open) {
                        resetKasbonForm();
                    }
                }}
            >
                <DialogContent className="sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>
                            {editingKasbon
                                ? 'Edit Data Kasbon'
                                : 'Tambah Data Kasbon'}
                        </DialogTitle>
                        <DialogDescription>
                            Isi data pengajuan kasbon karyawan. Nominal cicilan
                            otomatis memotong payroll mulai tanggal yang
                            dipilih.
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitKasbonForm} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="kasbon_employee">Karyawan</Label>
                            <SearchableSelect
                                id="kasbon_employee"
                                value={
                                    kasbonForm.data.employee_id === ''
                                        ? '__none'
                                        : kasbonForm.data.employee_id
                                }
                                onValueChange={(value) =>
                                    kasbonForm.setData(
                                        'employee_id',
                                        value === '__none' ? '' : value,
                                    )
                                }
                                placeholder="Pilih karyawan"
                                searchPlaceholder="Cari karyawan..."
                                options={[
                                    {
                                        value: '__none',
                                        label: 'Pilih karyawan',
                                    },
                                    ...employeeOptions.map((employee) => ({
                                        value: String(employee.id),
                                        label: employee.label,
                                    })),
                                ]}
                                className="w-full"
                            />
                            <InputError message={kasbonForm.errors.employee_id} />
                            {selectedEmployeeOption &&
                                (selectedEmployeeOption.limit_source ===
                                    'company_saving' ||
                                    (selectedEmployeeOption.salary_reference ??
                                        0) > 0) && (
                                    <div className="rounded-md border bg-muted/40 px-3 py-2 text-xs text-muted-foreground">
                                        {selectedEmployeeOption.limit_source ===
                                        'company_saving' ? (
                                            <>
                                                Maksimal (Saldo tabungan
                                                perusahaan):{' '}
                                            </>
                                        ) : (
                                            <>
                                                Maksimal (
                                                {
                                                    kasbonSettings.max_salary_percentage
                                                }
                                                % gaji):{' '}
                                            </>
                                        )}
                                        <span className="font-semibold text-foreground">
                                            {formatCurrency(
                                                selectedEmployeeOption.max_amount ??
                                                    0,
                                            )}
                                        </span>{' '}
                                        · Sisa limit periode ini:{' '}
                                        <span className="font-semibold text-foreground">
                                            {formatCurrency(
                                                selectedEmployeeOption.available_amount ??
                                                    0,
                                            )}
                                        </span>
                                    </div>
                                )}
                        </div>

                        <div className="grid gap-4 sm:grid-cols-2">
                            <div className="grid gap-2">
                                <Label htmlFor="kasbon_date">
                                    Tanggal Mulai Potong
                                </Label>
                                <Input
                                    id="kasbon_date"
                                    type="date"
                                    value={kasbonForm.data.deduction_date}
                                    onChange={(event) =>
                                        kasbonForm.setData(
                                            'deduction_date',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError
                                    message={kasbonForm.errors.deduction_date}
                                />
                            </div>

                            <div className="grid gap-2">
                                <Label htmlFor="kasbon_amount">
                                    Nominal Kasbon
                                </Label>
                                <Input
                                    id="kasbon_amount"
                                    type="text"
                                    inputMode="numeric"
                                    value={formatThousandDigits(
                                        kasbonForm.data.amount,
                                    )}
                                    onChange={(event) =>
                                        kasbonForm.setData(
                                            'amount',
                                            normalizeDigitInput(
                                                event.target.value,
                                            ),
                                        )
                                    }
                                    placeholder="0"
                                />
                                <InputError message={kasbonForm.errors.amount} />
                            </div>
                        </div>

                        {!editingKasbon && (
                            <div className="grid gap-2">
                                <Label htmlFor="kasbon_installments">
                                    Berapa Kali Bayar (Cicilan)
                                </Label>
                                <Input
                                    id="kasbon_installments"
                                    type="number"
                                    min={1}
                                    max={kasbonSettings.max_installments}
                                    value={kasbonForm.data.installments}
                                    onChange={(event) =>
                                        kasbonForm.setData(
                                            'installments',
                                            event.target.value,
                                        )
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Maksimal {kasbonSettings.max_installments}{' '}
                                    kali bayar.
                                    {Number(kasbonForm.data.amount || 0) > 0 &&
                                        Number(
                                            kasbonForm.data.installments || 1,
                                        ) > 1 && (
                                            <>
                                                {' '}
                                                Estimasi per bulan:{' '}
                                                <span className="font-semibold text-foreground">
                                                    {formatCurrency(
                                                        Math.round(
                                                            Number(
                                                                kasbonForm.data
                                                                    .amount,
                                                            ) /
                                                                Number(
                                                                    kasbonForm
                                                                        .data
                                                                        .installments,
                                                                ),
                                                        ),
                                                    )}
                                                </span>{' '}
                                                ×{' '}
                                                {kasbonForm.data.installments}{' '}
                                                bulan.
                                            </>
                                        )}
                                </p>
                                <InputError
                                    message={kasbonForm.errors.installments}
                                />
                            </div>
                        )}

                        <div className="grid gap-2">
                            <Label htmlFor="kasbon_notes">Catatan</Label>
                            <Input
                                id="kasbon_notes"
                                value={kasbonForm.data.notes}
                                onChange={(event) =>
                                    kasbonForm.setData(
                                        'notes',
                                        event.target.value,
                                    )
                                }
                                placeholder="Opsional"
                            />
                            <InputError message={kasbonForm.errors.notes} />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setKasbonDialogOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={
                                    kasbonForm.processing ||
                                    kasbonForm.data.employee_id === '' ||
                                    kasbonForm.data.amount === '' ||
                                    kasbonForm.data.deduction_date === ''
                                }
                            >
                                {kasbonForm.processing
                                    ? 'Menyimpan...'
                                    : editingKasbon
                                      ? 'Update Kasbon'
                                      : 'Simpan Kasbon'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={settingsDialogOpen}
                onOpenChange={setSettingsDialogOpen}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Pengaturan Kebijakan Kasbon</DialogTitle>
                        <DialogDescription>
                            Tentukan persentase maksimal kasbon dari gaji
                            karyawan serta maksimal tenor cicilan (berapa kali
                            bayar).
                        </DialogDescription>
                    </DialogHeader>

                    <form onSubmit={submitSettingsForm} className="space-y-4">
                        {kasbonSettings.company_saving_enabled && (
                            <div className="grid gap-2">
                                <Label htmlFor="dialog_kasbon_limit_source">
                                    Basis Maksimal Penarikan Kasbon
                                </Label>
                                <select
                                    id="dialog_kasbon_limit_source"
                                    className="border-input bg-background flex h-9 w-full rounded-md border px-3 py-1 text-sm shadow-xs"
                                    value={settingsForm.data.kasbon_limit_source}
                                    onChange={(event) =>
                                        settingsForm.setData(
                                            'kasbon_limit_source',
                                            event.target.value as 'salary_percentage' | 'company_saving',
                                        )
                                    }
                                >
                                    <option value="salary_percentage">
                                        Persentase dari Gaji Pokok
                                    </option>
                                    <option value="company_saving">
                                        Saldo Tabungan Perusahaan
                                    </option>
                                </select>
                                <p className="text-xs text-muted-foreground">
                                    {settingsForm.data.kasbon_limit_source ===
                                    'company_saving'
                                        ? 'Maksimal penarikan kasbon mengikuti saldo tabungan perusahaan masing-masing karyawan.'
                                        : 'Maksimal penarikan kasbon dihitung berdasarkan persentase dari gaji pokok karyawan.'}
                                </p>
                                <InputError
                                    message={
                                        settingsForm.errors.kasbon_limit_source
                                    }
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
                                min={1}
                                step="1"
                                disabled={
                                    Boolean(
                                        kasbonSettings.company_saving_enabled,
                                    ) &&
                                    settingsForm.data.kasbon_limit_source ===
                                        'company_saving'
                                }
                                value={
                                    settingsForm.data
                                        .kasbon_max_salary_percentage
                                }
                                onChange={(event) =>
                                    settingsForm.setData(
                                        'kasbon_max_salary_percentage',
                                        Number(event.target.value),
                                    )
                                }
                            />
                            <p className="text-xs text-muted-foreground">
                                Contoh: 50 berarti maksimal pengajuan kasbon
                                sebesar 50% dari gaji pokok karyawan.
                            </p>
                            <InputError
                                message={
                                    settingsForm.errors
                                        .kasbon_max_salary_percentage
                                }
                            />
                        </div>

                        <div className="grid gap-2">
                            <Label htmlFor="kasbon_max_installments">
                                Maksimal Kali Bayar / Cicilan (Kali)
                            </Label>
                            <Input
                                id="kasbon_max_installments"
                                type="number"
                                min={1}
                                max={60}
                                value={
                                    settingsForm.data.kasbon_max_installments
                                }
                                onChange={(event) =>
                                    settingsForm.setData(
                                        'kasbon_max_installments',
                                        Number(event.target.value),
                                    )
                                }
                            />
                            <p className="text-xs text-muted-foreground">
                                Contoh: 1 (sekali lunas), 3, 6, atau 12 kali
                                potong gaji bulanan.
                            </p>
                            <InputError
                                message={
                                    settingsForm.errors.kasbon_max_installments
                                }
                            />
                        </div>

                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setSettingsDialogOpen(false)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                disabled={settingsForm.processing}
                            >
                                {settingsForm.processing
                                    ? 'Menyimpan...'
                                    : 'Simpan Pengaturan'}
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>

            <Dialog
                open={rejectingKasbon !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setRejectingKasbon(null);
                    }
                }}
            >
                <DialogContent className="sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>Tolak Pengajuan Kasbon</DialogTitle>
                        <DialogDescription>
                            {rejectingKasbon?.employee_label} —{' '}
                            {rejectingKasbon
                                ? formatCurrency(rejectingKasbon.amount)
                                : ''}
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submitRejectKasbon} className="space-y-4">
                        <div className="grid gap-2">
                            <Label htmlFor="kasbon_rejection_reason">
                                Alasan Penolakan (opsional)
                            </Label>
                            <Input
                                id="kasbon_rejection_reason"
                                placeholder="Tuliskan alasan penolakan..."
                                value={rejectForm.data.rejection_reason}
                                onChange={(e) =>
                                    rejectForm.setData(
                                        'rejection_reason',
                                        e.target.value,
                                    )
                                }
                            />
                            <InputError
                                message={rejectForm.errors.rejection_reason}
                            />
                        </div>
                        <DialogFooter>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setRejectingKasbon(null)}
                            >
                                Batal
                            </Button>
                            <Button
                                type="submit"
                                variant="destructive"
                                disabled={rejectForm.processing}
                            >
                                Tolak Kasbon
                            </Button>
                        </DialogFooter>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
