import { Head, Link, useForm } from '@inertiajs/react';
import { History, PiggyBank, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import { ExcelImportDialog } from '@/components/excel-import-dialog';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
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
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type HistoryItem = {
    id: number;
    period: string;
    code: string;
    status: string;
    employee_deduction: number;
    company_benefit: number;
};

type SavingRow = {
    id: number;
    employee_code: string;
    full_name: string;
    division: string;
    position: string;
    employment_status: string;
    initial_balance: number;
    total_employee_deduction: number;
    total_company_benefit: number;
    current_balance: number;
    total_adjustments: number;
    history: HistoryItem[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Tabungan Perusahaan', href: '/hris/company-savings' },
];

const formatRp = (val: number) => `Rp ${Math.round(val).toLocaleString('id-ID')}`;

export default function CompanySavingsPage({
    rows,
}: {
    rows: SavingRow[];
}) {
    const [search, setSearch] = useState('');
    const [selectedRow, setSelectedRow] = useState<SavingRow | null>(null);
    const [adjusting, setAdjusting] = useState<SavingRow | null>(null);
    const adjustment = useForm({ balance: '', expected_balance: 0, reason: '' });

    const filtered = useMemo(() => {
        const q = search.trim().toLowerCase();
        if (!q) return rows;
        return rows.filter(
            (r) =>
                r.full_name.toLowerCase().includes(q) ||
                r.employee_code.toLowerCase().includes(q) ||
                r.division.toLowerCase().includes(q),
        );
    }, [rows, search]);

    const totals = useMemo(() => {
        return rows.reduce(
            (acc, r) => ({
                balance: acc.balance + r.current_balance,
                employee: acc.employee + r.total_employee_deduction,
                company: acc.company + r.total_company_benefit,
            }),
            { balance: 0, employee: 0, company: 0 },
        );
    }, [rows]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Tabungan Perusahaan" />
            <div className="space-y-6 px-4 py-6 md:px-6">
                <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                    <div className="flex items-start gap-2.5">
                        <PiggyBank className="mt-1 size-5 shrink-0 text-primary" />
                        <Heading
                            variant="small"
                            title="Tabungan Perusahaan"
                            description="Rekap saldo awal, iuran karyawan, benefit perusahaan, dan riwayat per periode payroll."
                        />
                    </div>
                    <ExcelImportDialog
                        title="Import / Export Saldo Awal Tabungan"
                        description="Unduh template berisi daftar karyawan, isi kolom Saldo Awal Baru, lalu unggah kembali."
                        triggerLabel="Import Saldo Awal"
                        templateUrl="/hris/company-savings/initial-template"
                        exportUrl="/hris/company-savings/initial-export"
                        importUrl="/hris/company-savings/initial-import"
                        showOverwriteOption
                        overwriteLabel="Timpa saldo awal yang sudah terisi (> 0)"
                    />
                </div>

                <div className="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-xs font-medium text-muted-foreground">
                                Total Saldo Seluruh Karyawan
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-bold tabular-nums">
                                {formatRp(totals.balance)}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-xs font-medium text-muted-foreground">
                                Total Iuran Karyawan
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-bold tabular-nums">
                                {formatRp(totals.employee)}
                            </p>
                        </CardContent>
                    </Card>
                    <Card>
                        <CardHeader className="pb-2">
                            <CardTitle className="text-xs font-medium text-muted-foreground">
                                Total Benefit Perusahaan
                            </CardTitle>
                        </CardHeader>
                        <CardContent>
                            <p className="text-2xl font-bold tabular-nums">
                                {formatRp(totals.company)}
                            </p>
                        </CardContent>
                    </Card>
                </div>

                <Card>
                    <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <CardTitle className="text-base">
                            Daftar Saldo Karyawan ({filtered.length})
                        </CardTitle>
                        <Button variant="outline" asChild><Link href="/hris/company-savings/history">Riwayat Tabungan</Link></Button>
                        <div className="relative w-full sm:w-64">
                            <Search className="absolute top-2.5 left-2.5 size-4 text-muted-foreground" />
                            <Input
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                                placeholder="Cari nama / kode karyawan..."
                                className="pl-8"
                            />
                        </div>
                    </CardHeader>
                    <CardContent>
                        <div className="overflow-x-auto">
                            <table className="w-full min-w-[760px] text-sm">
                                <thead>
                                    <tr className="border-b text-left text-xs text-muted-foreground">
                                        <th className="py-2.5 pr-3">Karyawan</th>
                                        <th className="py-2.5 pr-3">Divisi / Jabatan</th>
                                        <th className="py-2.5 pr-3 text-right">Saldo Awal</th>
                                        <th className="py-2.5 pr-3 text-right">Iuran Karyawan</th>
                                        <th className="py-2.5 pr-3 text-right">Benefit Perusahaan</th>
                                        <th className="py-2.5 pr-3 text-right">Saldo Akhir</th>
                                        <th className="py-2.5 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody className="divide-y">
                                    {filtered.map((row) => (
                                        <tr key={row.id} className="hover:bg-muted/30">
                                            <td className="py-2.5 pr-3">
                                                <p className="font-medium">{row.full_name}</p>
                                                <p className="text-xs text-muted-foreground">
                                                    {row.employee_code}
                                                </p>
                                            </td>
                                            <td className="py-2.5 pr-3 text-xs text-muted-foreground">
                                                {row.division} · {row.position}
                                            </td>
                                            <td className="py-2.5 pr-3 text-right tabular-nums">
                                                {formatRp(row.initial_balance)}
                                            </td>
                                            <td className="py-2.5 pr-3 text-right tabular-nums">
                                                {formatRp(row.total_employee_deduction)}
                                            </td>
                                            <td className="py-2.5 pr-3 text-right tabular-nums">
                                                {formatRp(row.total_company_benefit)}
                                            </td>
                                            <td className="py-2.5 pr-3 text-right font-semibold tabular-nums">
                                                {formatRp(row.current_balance)}
                                                {row.total_adjustments !== 0 && <p className="text-xs font-normal text-muted-foreground">Penyesuaian: {formatRp(row.total_adjustments)}</p>}
                                            </td>
                                            <td className="py-2.5 text-right">
                                                <Button type="button" size="sm" variant="outline" className="mb-2" onClick={() => {
                                                    adjustment.reset(); adjustment.clearErrors();
                                                    adjustment.setData({ balance: String(Math.round(row.current_balance)), expected_balance: row.current_balance, reason: '' });
                                                    setAdjusting(row);
                                                }}>Sesuaikan Saldo</Button>
                                                <Button
                                                    type="button"
                                                    size="sm"
                                                    variant="outline"
                                                    onClick={() => setSelectedRow(row)}
                                                >
                                                    <History className="size-3.5" />
                                                    Riwayat ({row.history.length})
                                                </Button>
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
                open={selectedRow !== null}
                onOpenChange={(open) => {
                    if (!open) setSelectedRow(null);
                }}
            >
                <DialogContent className="max-h-[85vh] overflow-y-auto sm:max-w-lg">
                    <DialogHeader>
                        <DialogTitle>Riwayat Tabungan: {selectedRow?.full_name}</DialogTitle>
                        <DialogDescription>
                            Saldo Awal: {formatRp(selectedRow?.initial_balance ?? 0)} · Saldo Akhir:{' '}
                            {formatRp(selectedRow?.current_balance ?? 0)}
                        </DialogDescription>
                    </DialogHeader>
                    {selectedRow && <Button asChild variant="outline"><Link href={`/hris/company-savings/history?employee_id=${selectedRow.id}`}>Lihat semua arus tabungan</Link></Button>}
                    {selectedRow && selectedRow.history.length === 0 ? (
                        <p className="py-6 text-center text-sm text-muted-foreground">
                            Belum ada transaksi tabungan dari payroll.
                        </p>
                    ) : (
                        <div className="divide-y text-sm">
                            {selectedRow?.history.map((item) => (
                                <div
                                    key={item.id}
                                    className="flex items-center justify-between py-2.5"
                                >
                                    <div>
                                        <p className="font-medium">
                                            Periode {item.period}
                                        </p>
                                        <p className="text-xs text-muted-foreground">
                                            {item.code} ({item.status})
                                        </p>
                                    </div>
                                    <div className="text-right tabular-nums">
                                        <p className="text-xs text-muted-foreground">
                                            Karyawan: {formatRp(item.employee_deduction)}
                                        </p>
                                        <p className="text-xs text-emerald-700">
                                            Perusahaan: {formatRp(item.company_benefit)}
                                        </p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    )}
                </DialogContent>
            </Dialog>
            <Dialog open={adjusting !== null} onOpenChange={(open) => { if (!open && !adjustment.processing) setAdjusting(null); }}>
                <DialogContent className="sm:max-w-md">
                    <DialogHeader><DialogTitle>Sesuaikan Saldo</DialogTitle><DialogDescription>{adjusting?.full_name}. Saldo saat ini {formatRp(adjusting?.current_balance ?? 0)}. Selisih akan dicatat dalam riwayat.</DialogDescription></DialogHeader>
                    <form className="space-y-4" onSubmit={(event) => { event.preventDefault(); if (adjusting) adjustment.post(`/hris/company-savings/${adjusting.id}/adjust`, { preserveScroll: true, onSuccess: () => { setAdjusting(null); setSelectedRow(null); } }); }}>
                        <div className="grid gap-2"><Label htmlFor="saving-balance">Saldo akhir yang benar (Rp)</Label><Input id="saving-balance" inputMode="numeric" required value={adjustment.data.balance ? Number(adjustment.data.balance).toLocaleString('id-ID') : ''} onChange={(event) => adjustment.setData('balance', event.target.value.replace(/\D/g, ''))} /><InputError message={adjustment.errors.balance} /></div>
                        <p className="text-sm text-muted-foreground">Selisih: {formatRp(Number(adjustment.data.balance || 0) - adjustment.data.expected_balance)}</p>
                        <div className="grid gap-2"><Label htmlFor="saving-reason">Alasan penyesuaian</Label><textarea id="saving-reason" required maxLength={1000} rows={3} className="rounded-md border bg-background p-3 text-sm" value={adjustment.data.reason} onChange={(event) => adjustment.setData('reason', event.target.value)} /><InputError message={adjustment.errors.reason} /></div>
                        <div className="flex justify-end gap-2"><Button type="button" variant="outline" disabled={adjustment.processing} onClick={() => setAdjusting(null)}>Batal</Button><Button type="submit" disabled={adjustment.processing}>{adjustment.processing ? 'Menyimpan...' : 'Simpan Penyesuaian'}</Button></div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
