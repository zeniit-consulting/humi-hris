import { useForm } from '@inertiajs/react';
import { useState } from 'react';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogHeader,
    DialogTitle,
    DialogDescription,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { SimplePagination } from '@/components/ui/simple-pagination';
import { notifyPortal } from '@/pages/portal/lib';

type Expense = {
    description: string;
    date: string;
    amount: string | number;
    files: { name: string }[];
};
type Person = {
    id: number;
    employee_code: string;
    first_name: string;
    last_name: string | null;
    position?: { level: string } | null;
};
export type Trip = {
    id: number;
    number: string;
    employee: Person;
    destination: string;
    purpose: string;
    start_date: string;
    end_date: string;
    days: number;
    allowance_total: string;
    estimated_expenses: string;
    advance_requested: string;
    advance_paid: string;
    advance_paid_at: string | null;
    status: string;
    approval_stage: number;
    approval_levels: number;
    rejection_reason: string | null;
    settlement_status: string | null;
    expenses: Expense[] | null;
    actual_days: number | null;
    actual_total: string;
    actual_expenses: string;
    refund_due: string;
    additional_due: string;
    settlement_notes: string | null;
    advance_reference: string | null;
    settlement_reference: string | null;
    rate_snapshot: {
        daily_amount: number;
        pocket_amount: number;
        position_level: string;
    };
};
type Paginator = {
    data: Trip[];
    links: { url: string | null; label: string; active: boolean }[];
    current_page: number;
    last_page: number;
    from: number | null;
    to: number | null;
    total: number;
    per_page: number;
    next_page_url: string | null;
    prev_page_url: string | null;
};
export type TripProps = {
    trips: Paginator;
    employees: Person[];
    destinations: string[];
    rates: {
        city: string;
        position_level: string;
        daily_amount: string;
        pocket_amount: string;
    }[];
    employeeLevel: string | null;
    portal: boolean;
};
const money = (amount: string | number) =>
    `Rp ${Number(amount).toLocaleString('id-ID', { maximumFractionDigits: 2 })}`;
const date = (value: string) => value?.slice(0, 10);
const statusNames: Record<string, string> = {
    pending: 'Menunggu approval',
    approved: 'Disetujui',
    rejected: 'Ditolak',
    submitted: 'Menunggu review Finance',
    revision: 'Perlu revisi',
    closed: 'Selesai',
};
const selectClass =
    'h-11 w-full rounded-md border bg-background pl-3 pr-8 text-sm focus-visible:outline-2 focus-visible:outline-ring';
function Errors({ errors }: { errors: Record<string, string> }) {
    return (
        <div role="alert" className="space-y-1 text-sm text-destructive">
            {Object.entries(errors).map(([key, message]) => (
                <p key={key}>{message}</p>
            ))}
        </div>
    );
}
export default function BusinessTripWorkspace({
    trips,
    employees,
    destinations,
    rates,
    employeeLevel,
    portal,
}: TripProps) {
    const prefix = portal ? '/portal/business-trips' : '/hris/business-trips';
    const [creating, setCreating] = useState(false);
    const [selected, setSelected] = useState<Trip | null>(null);
    const [settling, setSettling] = useState<Trip | null>(null);
    const [action, setAction] = useState<{
        trip: Trip;
        task: 'decision' | 'advance' | 'review' | 'close';
    } | null>(null);
    const create = useForm({
        employee_id: '',
        destination: '',
        purpose: '',
        start_date: '',
        end_date: '',
        estimated_expenses: '0',
        advance_requested: '0',
    });
    const settlement = useForm({
        actual_days: '',
        notes: '',
        expenses: [] as {
            description: string;
            date: string;
            amount: string;
            receipts: File[];
        }[],
    });
    const operation = useForm({
        decision: 'approve',
        reason: '',
        notes: '',
        reference: '',
        refund_received: '0',
        additional_paid: '0',
    });
    const chosenLevel = portal
        ? String(employeeLevel ?? '')
        : String(
              employees.find(
                  (employee) => employee.id === Number(create.data.employee_id),
              )?.position?.level ?? '',
          );
    const rate =
        rates.find(
            (row) =>
                row.city === create.data.destination &&
                row.position_level === chosenLevel,
        ) ??
        rates.find(
            (row) =>
                row.city === create.data.destination &&
                row.position_level === '*',
        );
    const dayCount =
        create.data.start_date && create.data.end_date
            ? Math.max(
                  0,
                  Math.floor(
                      (Date.parse(create.data.end_date) -
                          Date.parse(create.data.start_date)) /
                          86400000,
                  ) + 1,
              )
            : 0;
    const allowanceEstimate = rate
        ? (Number(rate.daily_amount) + Number(rate.pocket_amount)) * dayCount
        : null;
    const startOperation = (
        trip: Trip,
        task: 'decision' | 'advance' | 'review' | 'close',
    ) => {
        operation.reset();
        operation.clearErrors();
        operation.setData({
            decision: 'approve',
            reason: '',
            notes: '',
            reference: '',
            refund_received: trip.refund_due,
            additional_paid: trip.additional_due,
        });
        setAction({ trip, task });
    };
    return (
        <div className="space-y-5 [&_button]:min-h-11 [&_input]:min-h-11">
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h1 className="text-xl font-semibold">Perjalanan Dinas</h1>
                    <p className="mt-2 max-w-2xl text-sm text-muted-foreground">
                        Surat tugas, cash advance, dan rekonsiliasi biaya dalam
                        satu pengajuan. Pencairan serta pengembalian adalah
                        pencatatan pembayaran oleh Finance.
                    </p>
                </div>
                <Button
                    className="min-h-11"
                    disabled={!destinations.length}
                    onClick={() => {
                        create.reset();
                        create.clearErrors();
                        setCreating(true);
                    }}
                >
                    Ajukan Dinas
                </Button>
            </div>
            {!destinations.length && (
                <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                    Belum ada tarif dinas aktif. Minta admin melengkapi kota dan
                    tarif pada Pengaturan Dinas & Benefit.
                </p>
            )}
            <div className="divide-y rounded-lg border">
                {trips.data.length === 0 && (
                    <p className="p-6 text-center text-sm text-muted-foreground">
                        Belum ada pengajuan perjalanan dinas.
                    </p>
                )}
                {trips.data.map((trip) => (
                    <article key={trip.id} className="space-y-3 p-4 sm:p-5">
                        <div className="flex flex-wrap justify-between gap-3">
                            <div>
                                <h2 className="font-semibold">
                                    {trip.number}: {trip.destination}
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    {trip.employee?.employee_code}{' '}
                                    {trip.employee?.first_name}{' '}
                                    {trip.employee?.last_name}.{' '}
                                    {date(trip.start_date)} s.d.{' '}
                                    {date(trip.end_date)}, {trip.days} hari.
                                </p>
                            </div>
                            <p className="text-sm font-medium">
                                {statusNames[trip.status] ?? trip.status}
                                {trip.status === 'pending'
                                    ? ` (${trip.approval_stage + 1}/${trip.approval_levels})`
                                    : ''}
                            </p>
                        </div>
                        <div className="flex flex-wrap gap-x-6 gap-y-2 text-sm tabular-nums">
                            <span>Tunjangan {money(trip.allowance_total)}</span>
                            <span>
                                Advance diminta {money(trip.advance_requested)}
                            </span>
                            <span>
                                Advance dicairkan {money(trip.advance_paid)}
                            </span>
                        </div>
                        {trip.settlement_status && (
                            <p className="text-sm">
                                Realisasi:{' '}
                                {statusNames[trip.settlement_status] ??
                                    trip.settlement_status}
                                . Total {money(trip.actual_total)}. Pengembalian{' '}
                                {money(trip.refund_due)}. Kekurangan{' '}
                                {money(trip.additional_due)}.
                            </p>
                        )}
                        {trip.rejection_reason && (
                            <p className="text-sm text-destructive">
                                Alasan penolakan: {trip.rejection_reason}
                            </p>
                        )}
                        {trip.settlement_notes && (
                            <p className="text-sm text-muted-foreground">
                                Catatan realisasi: {trip.settlement_notes}
                            </p>
                        )}
                        <div className="flex flex-wrap gap-2">
                            <Button
                                variant="outline"
                                onClick={() => setSelected(trip)}
                            >
                                Rincian
                            </Button>
                            {trip.status === 'approved' && (
                                <Button variant="outline" asChild>
                                    <a
                                        href={`${prefix}/${trip.id}/letter`}
                                        target="_blank"
                                        rel="noreferrer"
                                    >
                                        Surat Tugas PDF
                                    </a>
                                </Button>
                            )}
                            {!portal && trip.status === 'pending' && (
                                <Button
                                    onClick={() =>
                                        startOperation(trip, 'decision')
                                    }
                                >
                                    Proses Approval
                                </Button>
                            )}
                            {!portal &&
                                trip.status === 'approved' &&
                                Number(trip.advance_requested) > 0 &&
                                !trip.advance_paid_at &&
                                !trip.settlement_status && (
                                    <Button
                                        onClick={() =>
                                            startOperation(trip, 'advance')
                                        }
                                    >
                                        Catat Pencairan
                                    </Button>
                                )}
                            {trip.status === 'approved' &&
                                (!trip.settlement_status ||
                                    trip.settlement_status === 'revision') &&
                                (Number(trip.advance_requested) === 0 ||
                                    trip.advance_paid_at) && (
                                    <Button
                                        onClick={() => {
                                            settlement.reset();
                                            settlement.clearErrors();
                                            settlement.setData({
                                                actual_days: String(trip.days),
                                                notes: '',
                                                expenses: [],
                                            });
                                            setSettling(trip);
                                        }}
                                    >
                                        Ajukan Realisasi
                                    </Button>
                                )}
                            {!portal &&
                                trip.settlement_status === 'submitted' && (
                                    <Button
                                        onClick={() =>
                                            startOperation(trip, 'review')
                                        }
                                    >
                                        Review Realisasi
                                    </Button>
                                )}
                            {!portal &&
                                trip.settlement_status === 'approved' && (
                                    <Button
                                        onClick={() =>
                                            startOperation(trip, 'close')
                                        }
                                    >
                                        Selesaikan Rekonsiliasi
                                    </Button>
                                )}
                        </div>
                    </article>
                ))}
            </div>
            <SimplePagination data={trips} />
            <Dialog
                open={creating}
                onOpenChange={(open) => {
                    if (!create.processing) setCreating(open);
                }}
            >
                <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>Pengajuan Dinas</DialogTitle>
                        <DialogDescription>
                            Tarif mengikuti kota dan level jabatan. Uang harian
                            serta uang saku dihitung per hari kalender, termasuk
                            tanggal berangkat dan pulang.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        className="space-y-4 [&_button]:min-h-11 [&_input]:min-h-11"
                        onSubmit={(event) => {
                            event.preventDefault();
                            create.post(prefix, {
                                preserveScroll: true,
                                onSuccess: () => {
                                    setCreating(false);
                                    if (portal)
                                        notifyPortal(
                                            'success',
                                            'Pengajuan dinas dikirim untuk approval.',
                                        );
                                },
                            });
                        }}
                    >
                        {!portal && (
                            <label className="grid gap-2 text-sm">
                                Karyawan
                                <select
                                    required
                                    className={selectClass}
                                    value={create.data.employee_id}
                                    onChange={(event) =>
                                        create.setData(
                                            'employee_id',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="">Pilih karyawan</option>
                                    {employees.map((employee) => (
                                        <option
                                            key={employee.id}
                                            value={employee.id}
                                        >
                                            {employee.employee_code} -{' '}
                                            {employee.first_name}{' '}
                                            {employee.last_name}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        )}
                        <label className="grid gap-2 text-sm">
                            Kota tujuan
                            <select
                                required
                                className={selectClass}
                                value={create.data.destination}
                                onChange={(event) =>
                                    create.setData(
                                        'destination',
                                        event.target.value,
                                    )
                                }
                            >
                                <option value="">Pilih tujuan</option>
                                {destinations.map((destination) => (
                                    <option key={destination}>
                                        {destination}
                                    </option>
                                ))}
                            </select>
                        </label>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="grid gap-2 text-sm">
                                Berangkat
                                <Input
                                    type="date"
                                    required
                                    value={create.data.start_date}
                                    onChange={(event) =>
                                        create.setData(
                                            'start_date',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <label className="grid gap-2 text-sm">
                                Pulang
                                <Input
                                    type="date"
                                    required
                                    min={create.data.start_date}
                                    value={create.data.end_date}
                                    onChange={(event) =>
                                        create.setData(
                                            'end_date',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                        </div>
                        <label className="grid gap-2 text-sm">
                            Tujuan penugasan
                            <textarea
                                required
                                maxLength={3000}
                                rows={3}
                                className="rounded-md border bg-background p-3"
                                value={create.data.purpose}
                                onChange={(event) =>
                                    create.setData(
                                        'purpose',
                                        event.target.value,
                                    )
                                }
                            />
                        </label>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <label className="grid gap-2 text-sm">
                                Estimasi biaya lain (Rp)
                                <Input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    required
                                    value={create.data.estimated_expenses}
                                    onChange={(event) =>
                                        create.setData(
                                            'estimated_expenses',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                            <label className="grid gap-2 text-sm">
                                Cash advance diminta (Rp)
                                <Input
                                    type="number"
                                    min="0"
                                    step="0.01"
                                    required
                                    value={create.data.advance_requested}
                                    onChange={(event) =>
                                        create.setData(
                                            'advance_requested',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                        </div>
                        <p className="text-sm text-muted-foreground">
                            {allowanceEstimate === null
                                ? 'Pilih karyawan dan kota dengan tarif yang sesuai.'
                                : `Estimasi tunjangan ${dayCount} hari: ${money(allowanceEstimate)}. Anggaran total ${money(allowanceEstimate + Number(create.data.estimated_expenses || 0))}.`}
                        </p>
                        <Errors errors={create.errors} />
                        <div className="flex justify-end gap-2">
                            <Button
                                type="button"
                                variant="outline"
                                onClick={() => setCreating(false)}
                            >
                                Batal
                            </Button>
                            <Button disabled={create.processing}>
                                {create.processing
                                    ? 'Mengirim...'
                                    : 'Kirim Pengajuan'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
            <Dialog
                open={selected !== null}
                onOpenChange={(open) => {
                    if (!open) setSelected(null);
                }}
            >
                <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-xl">
                    <DialogHeader>
                        <DialogTitle>{selected?.number}</DialogTitle>
                        <DialogDescription>
                            Rincian anggaran, realisasi, dan nota pendukung.
                        </DialogDescription>
                    </DialogHeader>
                    {selected && (
                        <div className="space-y-4 text-sm break-words">
                            <p>
                                Estimasi biaya lain:{' '}
                                {money(selected.estimated_expenses)}. Total
                                anggaran:{' '}
                                {money(
                                    Number(selected.allowance_total) +
                                        Number(selected.estimated_expenses),
                                )}
                                .
                            </p>
                            <p className="break-words whitespace-pre-wrap">
                                {selected.purpose}
                            </p>
                            <p>
                                Tarif snapshot: harian{' '}
                                {money(selected.rate_snapshot.daily_amount)},
                                uang saku{' '}
                                {money(selected.rate_snapshot.pocket_amount)}{' '}
                                per hari.
                            </p>
                            <p>
                                Referensi pencairan:{' '}
                                {selected.advance_reference ?? '-'}
                            </p>
                            <p>
                                Hari realisasi: {selected.actual_days ?? '-'}.
                                Biaya nota: {money(selected.actual_expenses)}.
                                Total termasuk tunjangan:{' '}
                                {money(selected.actual_total)}.
                            </p>
                            <p>
                                Referensi penyelesaian:{' '}
                                {selected.settlement_reference ?? '-'}
                            </p>
                            {selected.expenses?.map((line, index) => (
                                <div
                                    key={index}
                                    className="space-y-2 border-t pt-3"
                                >
                                    <p className="font-medium">
                                        {line.date}, {line.description}:{' '}
                                        {money(line.amount)}
                                    </p>
                                    {line.files.map((file, fileIndex) => (
                                        <a
                                            key={fileIndex}
                                            className="block break-all text-primary underline"
                                            href={`${prefix}/${selected.id}/receipts/${index}/${fileIndex}`}
                                            target="_blank"
                                            rel="noreferrer"
                                        >
                                            {file.name}
                                        </a>
                                    ))}
                                </div>
                            ))}
                        </div>
                    )}
                </DialogContent>
            </Dialog>
            <Dialog
                open={settling !== null}
                onOpenChange={(open) => {
                    if (!open && !settlement.processing) setSettling(null);
                }}
            >
                <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-2xl">
                    <DialogHeader>
                        <DialogTitle>Realisasi {settling?.number}</DialogTitle>
                        <DialogDescription>
                            Uang harian dan uang saku dihitung dari hari
                            realisasi. Masukkan biaya lain beserta nota; jangan
                            mengulang tunjangan harian sebagai biaya nota.
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        className="space-y-4 [&_button]:min-h-11 [&_input]:min-h-11"
                        onSubmit={(event) => {
                            event.preventDefault();
                            if (settling)
                                settlement.post(
                                    `${prefix}/${settling.id}/settlement`,
                                    {
                                        forceFormData: true,
                                        preserveScroll: true,
                                        onSuccess: () => {
                                            setSettling(null);
                                            if (portal)
                                                notifyPortal(
                                                    'success',
                                                    'Realisasi dikirim untuk review Finance.',
                                                );
                                        },
                                    },
                                );
                        }}
                    >
                        <label className="grid gap-2 text-sm">
                            Hari realisasi
                            <Input
                                type="number"
                                required
                                min="0"
                                max={settling?.days}
                                value={settlement.data.actual_days}
                                onChange={(event) =>
                                    settlement.setData(
                                        'actual_days',
                                        event.target.value,
                                    )
                                }
                            />
                        </label>
                        {settlement.data.expenses.map((line, index) => (
                            <fieldset
                                key={index}
                                className="space-y-3 rounded-lg border p-3"
                            >
                                <legend className="px-1 text-sm">
                                    Biaya {index + 1}
                                </legend>
                                <div className="grid gap-3 sm:grid-cols-2">
                                    <label className="grid gap-2 text-sm">
                                        Uraian
                                        <Input
                                            required
                                            value={line.description}
                                            onChange={(event) =>
                                                settlement.setData(
                                                    'expenses',
                                                    settlement.data.expenses.map(
                                                        (row, i) =>
                                                            i === index
                                                                ? {
                                                                      ...row,
                                                                      description:
                                                                          event
                                                                              .target
                                                                              .value,
                                                                  }
                                                                : row,
                                                    ),
                                                )
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-2 text-sm">
                                        Tanggal nota
                                        <Input
                                            type="date"
                                            required
                                            value={line.date}
                                            onChange={(event) =>
                                                settlement.setData(
                                                    'expenses',
                                                    settlement.data.expenses.map(
                                                        (row, i) =>
                                                            i === index
                                                                ? {
                                                                      ...row,
                                                                      date: event
                                                                          .target
                                                                          .value,
                                                                  }
                                                                : row,
                                                    ),
                                                )
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-2 text-sm">
                                        Nominal (Rp)
                                        <Input
                                            type="number"
                                            required
                                            min="0.01"
                                            step="0.01"
                                            value={line.amount}
                                            onChange={(event) =>
                                                settlement.setData(
                                                    'expenses',
                                                    settlement.data.expenses.map(
                                                        (row, i) =>
                                                            i === index
                                                                ? {
                                                                      ...row,
                                                                      amount: event
                                                                          .target
                                                                          .value,
                                                                  }
                                                                : row,
                                                    ),
                                                )
                                            }
                                        />
                                    </label>
                                    <label className="grid gap-2 text-sm">
                                        Nota, maksimal 2 MB/file
                                        <Input
                                            type="file"
                                            required
                                            multiple
                                            accept="image/jpeg,image/png,image/webp,application/pdf"
                                            onChange={(event) =>
                                                settlement.setData(
                                                    'expenses',
                                                    settlement.data.expenses.map(
                                                        (row, i) =>
                                                            i === index
                                                                ? {
                                                                      ...row,
                                                                      receipts:
                                                                          Array.from(
                                                                              event
                                                                                  .target
                                                                                  .files ??
                                                                                  [],
                                                                          ),
                                                                  }
                                                                : row,
                                                    ),
                                                )
                                            }
                                        />
                                    </label>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={() =>
                                        settlement.setData(
                                            'expenses',
                                            settlement.data.expenses.filter(
                                                (_, i) => i !== index,
                                            ),
                                        )
                                    }
                                >
                                    Hapus Biaya
                                </Button>
                            </fieldset>
                        ))}
                        <Button
                            type="button"
                            variant="outline"
                            disabled={settlement.data.expenses.length >= 25}
                            onClick={() =>
                                settlement.setData('expenses', [
                                    ...settlement.data.expenses,
                                    {
                                        description: '',
                                        date: date(settling?.end_date ?? ''),
                                        amount: '',
                                        receipts: [],
                                    },
                                ])
                            }
                        >
                            Tambah Biaya Nota
                        </Button>
                        <label className="grid gap-2 text-sm">
                            Catatan
                            <textarea
                                rows={3}
                                maxLength={2000}
                                className="rounded-md border bg-background p-3"
                                value={settlement.data.notes}
                                onChange={(event) =>
                                    settlement.setData(
                                        'notes',
                                        event.target.value,
                                    )
                                }
                            />
                        </label>
                        <p className="text-xs text-muted-foreground">
                            Jika tidak ada biaya lain, biarkan daftar nota
                            kosong. Cash advance akan dibandingkan dengan
                            tunjangan realisasi dan biaya nota yang Anda
                            masukkan.
                        </p>
                        <Errors errors={settlement.errors} />
                        <Button disabled={settlement.processing}>
                            {settlement.processing
                                ? 'Mengirim...'
                                : 'Kirim Realisasi'}
                        </Button>
                    </form>
                </DialogContent>
            </Dialog>
            <Dialog
                open={action !== null}
                onOpenChange={(open) => {
                    if (!open && !operation.processing) setAction(null);
                }}
            >
                <DialogContent className="max-h-[90dvh] overflow-y-auto sm:max-w-md">
                    <DialogHeader>
                        <DialogTitle>{action?.trip.number}</DialogTitle>
                        <DialogDescription>
                            {action?.task === 'advance'
                                ? 'Catat pembayaran cash advance yang benar-benar sudah dilakukan.'
                                : action?.task === 'close'
                                  ? 'Catat pengembalian sisa atau pembayaran kekurangan sesuai realisasi yang disetujui.'
                                  : 'Periksa pengajuan dan dokumen pendukung sebelum memberi keputusan.'}
                        </DialogDescription>
                    </DialogHeader>
                    <form
                        className="space-y-4 [&_button]:min-h-11 [&_input]:min-h-11"
                        onSubmit={(event) => {
                            event.preventDefault();
                            if (action)
                                operation.post(
                                    `/hris/business-trips/${action.trip.id}/${action.task}`,
                                    {
                                        preserveScroll: true,
                                        onSuccess: () => setAction(null),
                                    },
                                );
                        }}
                    >
                        {(action?.task === 'decision' ||
                            action?.task === 'review') && (
                            <label className="grid gap-2 text-sm">
                                Keputusan
                                <select
                                    className={selectClass}
                                    value={operation.data.decision}
                                    onChange={(event) =>
                                        operation.setData(
                                            'decision',
                                            event.target.value,
                                        )
                                    }
                                >
                                    <option value="approve">Setujui</option>
                                    <option
                                        value={
                                            action.task === 'decision'
                                                ? 'reject'
                                                : 'revision'
                                        }
                                    >
                                        {action.task === 'decision'
                                            ? 'Tolak'
                                            : 'Minta revisi'}
                                    </option>
                                </select>
                            </label>
                        )}
                        {action?.task === 'decision' &&
                            operation.data.decision === 'reject' && (
                                <label className="grid gap-2 text-sm">
                                    Alasan penolakan
                                    <Input
                                        required
                                        value={operation.data.reason}
                                        onChange={(event) =>
                                            operation.setData(
                                                'reason',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </label>
                            )}
                        {action?.task === 'review' && (
                            <label className="grid gap-2 text-sm">
                                Catatan Finance
                                <textarea
                                    required={
                                        operation.data.decision === 'revision'
                                    }
                                    rows={3}
                                    className="rounded-md border bg-background p-3"
                                    value={operation.data.notes}
                                    onChange={(event) =>
                                        operation.setData(
                                            'notes',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                        )}
                        {action?.task === 'advance' && (
                            <p className="font-medium">
                                Jumlah pencairan:{' '}
                                {money(action.trip.advance_requested)}
                            </p>
                        )}
                        {action?.task === 'close' && (
                            <>
                                <label className="grid gap-2 text-sm">
                                    Sisa dana sudah diterima perusahaan (Rp)
                                    <Input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                        value={operation.data.refund_received}
                                        onChange={(event) =>
                                            operation.setData(
                                                'refund_received',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </label>
                                <label className="grid gap-2 text-sm">
                                    Kekurangan sudah dibayar (Rp)
                                    <Input
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        required
                                        value={operation.data.additional_paid}
                                        onChange={(event) =>
                                            operation.setData(
                                                'additional_paid',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </label>
                            </>
                        )}
                        {(action?.task === 'advance' ||
                            action?.task === 'close') && (
                            <label className="grid gap-2 text-sm">
                                Referensi / bukti transaksi
                                <Input
                                    required
                                    maxLength={255}
                                    value={operation.data.reference}
                                    onChange={(event) =>
                                        operation.setData(
                                            'reference',
                                            event.target.value,
                                        )
                                    }
                                />
                            </label>
                        )}
                        <Errors errors={operation.errors} />
                        <Button disabled={operation.processing}>
                            {operation.processing
                                ? 'Menyimpan...'
                                : 'Simpan Keputusan'}
                        </Button>
                    </form>
                </DialogContent>
            </Dialog>
        </div>
    );
}
