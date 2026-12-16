import { Head } from '@inertiajs/react';
import { History, PiggyBank, Search } from 'lucide-react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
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
                <div className="flex items-start gap-2.5">
                    <PiggyBank className="mt-1 size-5 shrink-0 text-primary" />
                    <Heading
                        variant="small"
                        title="Tabungan Perusahaan"
                        description="Rekap saldo awal, iuran karyawan, benefit perusahaan, dan riwayat per periode payroll."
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
                                            </td>
                                            <td className="py-2.5 text-right">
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
                        <DialogTitle>Riwayat Tabungan — {selectedRow?.full_name}</DialogTitle>
                        <DialogDescription>
                            Saldo Awal: {formatRp(selectedRow?.initial_balance ?? 0)} · Saldo Akhir:{' '}
                            {formatRp(selectedRow?.current_balance ?? 0)}
                        </DialogDescription>
                    </DialogHeader>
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
        </AppLayout>
    );
}
