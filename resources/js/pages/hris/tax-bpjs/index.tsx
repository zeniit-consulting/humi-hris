import { Head, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Download,
    FileSpreadsheet,
    FileText,
    Landmark,
    Search,
} from 'lucide-react';
import { useMemo, useState } from 'react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type AnnualRow = {
    employee_id: number;
    employee_code: string;
    full_name: string;
    position: string;
    npwp: string;
    nik: string;
    ptkp_category: string;
    months_count: number;
    gross_total: number;
    job_expense: number;
    pension_contributions: number;
    net_income: number;
    ptkp_amount: number;
    pkp: number;
    annual_tax: number;
    withheld_tax: number;
    difference: number;
    missing_fields: string[];
};

type EbupotRow = {
    id: number;
    employee_id: number;
    employee_code: string;
    full_name: string;
    npwp: string;
    nik: string;
    ptkp_category: string;
    tax_object_code: string;
    gross_income: number;
    tax_rate_percent: number;
    pph21_amount: number;
    run_code: string;
    run_type: string;
    missing_fields: string[];
};

type BpjsKesRow = {
    id: number;
    employee_code: string;
    bpjs_number: string;
    nik: string;
    full_name: string;
    class: string;
    reported_wage: number;
    company_amount: number;
    employee_amount: number;
    total_amount: number;
    status: string;
};

type BpjsTkRow = {
    id: number;
    employee_code: string;
    kpj_number: string;
    nik: string;
    full_name: string;
    reported_wage: number;
    jkk_company: number;
    jkm_company: number;
    jht_company: number;
    jht_employee: number;
    jp_company: number;
    jp_employee: number;
    total_amount: number;
    status: string;
};

type WarningItem = {
    employee_id: number;
    employee_code: string;
    full_name: string;
    scope: string;
    missing_fields: string[];
};

type Props = {
    year: number;
    period: string;
    availableYears: number[];
    availablePeriods: string[];
    annualRows: AnnualRow[];
    ebupotRows: EbupotRow[];
    bpjsKesRows: BpjsKesRow[];
    bpjsTkRows: BpjsTkRow[];
    warnings: WarningItem[];
};

type TabKey = '1721a1' | 'ebupot' | 'bpjs_kes' | 'bpjs_tk';

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Penggajian', href: '/hris/payrolls' },
    { title: 'Pajak & BPJS', href: '/hris/tax-bpjs' },
];

const MONTH_OPTIONS = [
    { value: '01', label: 'Januari' },
    { value: '02', label: 'Februari' },
    { value: '03', label: 'Maret' },
    { value: '04', label: 'April' },
    { value: '05', label: 'Mei' },
    { value: '06', label: 'Juni' },
    { value: '07', label: 'Juli' },
    { value: '08', label: 'Agustus' },
    { value: '09', label: 'September' },
    { value: '10', label: 'Oktober' },
    { value: '11', label: 'November' },
    { value: '12', label: 'Desember' },
];

const formatRp = (val: number) => `Rp ${Math.round(val).toLocaleString('id-ID')}`;

export default function TaxBpjsPage({
    year,
    period,
    availableYears,
    annualRows,
    ebupotRows,
    bpjsKesRows,
    bpjsTkRows,
    warnings,
}: Props) {
    const [tab, setTab] = useState<TabKey>('1721a1');
    const [search, setSearch] = useState('');
    const selectedMonth = /^\d{4}-\d{2}$/.test(period) ? period.slice(5, 7) : '01';
    const yearOptions = availableYears.includes(year) ? availableYears : [year, ...availableYears].sort((a, b) => b - a);

    const query = search.trim().toLowerCase();

    const filteredAnnual = useMemo(
        () =>
            annualRows.filter(
                (r) =>
                    !query ||
                    r.full_name.toLowerCase().includes(query) ||
                    r.employee_code.toLowerCase().includes(query),
            ),
        [annualRows, query],
    );

    const filteredEbupot = useMemo(
        () =>
            ebupotRows.filter(
                (r) =>
                    !query ||
                    r.full_name.toLowerCase().includes(query) ||
                    r.employee_code.toLowerCase().includes(query),
            ),
        [ebupotRows, query],
    );

    const filteredKes = useMemo(
        () =>
            bpjsKesRows.filter(
                (r) =>
                    !query ||
                    r.full_name.toLowerCase().includes(query) ||
                    r.employee_code.toLowerCase().includes(query),
            ),
        [bpjsKesRows, query],
    );

    const filteredTk = useMemo(
        () =>
            bpjsTkRows.filter(
                (r) =>
                    !query ||
                    r.full_name.toLowerCase().includes(query) ||
                    r.employee_code.toLowerCase().includes(query),
            ),
        [bpjsTkRows, query],
    );

    const changeFilter = (nextYear: number, nextPeriod: string) => {
        router.get(
            '/hris/tax-bpjs',
            { year: nextYear, period: nextPeriod },
            { preserveScroll: true, preserveState: true },
        );
    };

    const tabs: { key: TabKey; label: string; count: number }[] = [
        { key: '1721a1', label: '1721-A1 Tahunan', count: annualRows.length },
        { key: 'ebupot', label: 'e-Bupot / Coretax', count: ebupotRows.length },
        { key: 'bpjs_kes', label: 'BPJS Kes (e-Dabu)', count: bpjsKesRows.length },
        { key: 'bpjs_tk', label: 'BPJS TK (SIPP)', count: bpjsTkRows.length },
    ];

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pajak & BPJS" />
            <div className="space-y-6 px-4 py-6 md:px-6">
                <div className="flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                    <div className="flex items-center gap-2.5">
                        <Landmark className="size-5 shrink-0 text-primary" />
                        <Heading
                            variant="small"
                            title="Pelaporan Pajak & BPJS"
                        />
                    </div>

                    <div className="flex shrink-0 flex-nowrap items-center gap-2">
                        <Select
                            value={String(year)}
                            onValueChange={(val) => {
                                const nextYear = Number(val);
                                changeFilter(nextYear, `${nextYear}-${selectedMonth}`);
                            }}
                        >
                            <SelectTrigger className="w-28" aria-label="Pilih Tahun">
                                <SelectValue placeholder="Tahun" />
                            </SelectTrigger>
                            <SelectContent>
                                {yearOptions.map((y) => (
                                    <SelectItem key={y} value={String(y)}>
                                        {y}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>

                        <Select
                            value={selectedMonth}
                            onValueChange={(nextMonth) => changeFilter(year, `${year}-${nextMonth}`)}
                        >
                            <SelectTrigger className="w-36" aria-label="Pilih Bulan">
                                <SelectValue placeholder="Bulan" />
                            </SelectTrigger>
                            <SelectContent>
                                {MONTH_OPTIONS.map((m) => (
                                    <SelectItem key={m.value} value={m.value}>
                                        {m.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                    </div>
                </div>

                {warnings.length > 0 && (
                    <div className="rounded-lg border border-amber-300 bg-amber-50 p-4 text-sm text-amber-900 dark:border-amber-700/60 dark:bg-amber-950/30 dark:text-amber-200">
                        <div className="flex items-center gap-2 font-semibold">
                            <AlertTriangle className="size-4 shrink-0" />
                            Validasi Pra-Export: {warnings.length} data perlu dilengkapi
                        </div>
                        <p className="mt-1 text-xs opacity-90">
                            Beberapa karyawan belum memiliki NPWP/NIK atau status PTKP. Lengkapi di Master Data Karyawan sebelum unggah ke Coretax/DJP.
                        </p>
                    </div>
                )}

                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div role="tablist" className="flex flex-wrap gap-1.5 rounded-lg border bg-muted/40 p-1">
                        {tabs.map((item) => (
                            <button
                                key={item.key}
                                type="button"
                                role="tab"
                                aria-selected={tab === item.key}
                                onClick={() => setTab(item.key)}
                                className={`inline-flex items-center gap-1.5 rounded-md px-3 py-1.5 text-xs font-medium transition-colors ${
                                    tab === item.key
                                        ? 'bg-background text-foreground shadow-sm'
                                        : 'text-muted-foreground hover:text-foreground'
                                }`}
                            >
                                {item.label}
                                <Badge variant="secondary" className="px-1.5 py-0 text-[10px]">
                                    {item.count}
                                </Badge>
                            </button>
                        ))}
                    </div>

                    <div className="relative w-full sm:w-64">
                        <Search className="pointer-events-none absolute top-1/2 left-2.5 size-4 -translate-y-1/2 text-muted-foreground" />
                        <Input
                            value={search}
                            onChange={(e) => setSearch(e.target.value)}
                            placeholder="Cari nama atau kode..."
                            className="pl-8"
                        />
                    </div>
                </div>

                {tab === '1721a1' && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between">
                            <CardTitle className="text-base">
                                Bukti Potong 1721-A1 — Tahun Pajak {year}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="px-2 py-2">Karyawan</th>
                                        <th className="px-2 py-2">NPWP / NIK</th>
                                        <th className="px-2 py-2">PTKP</th>
                                        <th className="px-2 py-2 text-right">Bruto Setahun</th>
                                        <th className="px-2 py-2 text-right">Neto</th>
                                        <th className="px-2 py-2 text-right">PPh Terutang</th>
                                        <th className="px-2 py-2 text-right">Telah Dipotong</th>
                                        <th className="px-2 py-2 text-right">Selisih</th>
                                        <th className="px-2 py-2 text-right">PDF</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filteredAnnual.length === 0 ? (
                                        <tr>
                                            <td colSpan={9} className="px-2 py-8 text-center text-muted-foreground">
                                                Belum ada data payroll released untuk tahun {year}.
                                            </td>
                                        </tr>
                                    ) : (
                                        filteredAnnual.map((row) => (
                                            <tr key={row.employee_id} className="border-b last:border-0">
                                                <td className="px-2 py-2.5">
                                                    <div className="font-medium">{row.full_name}</div>
                                                    <div className="text-[11px] text-muted-foreground">
                                                        {row.employee_code} · {row.months_count} bln
                                                    </div>
                                                </td>
                                                <td className="px-2 py-2.5">
                                                    <div>{row.npwp || '-'}</div>
                                                    <div className="text-[11px] text-muted-foreground">{row.nik || '-'}</div>
                                                    {row.missing_fields.length > 0 && (
                                                        <Badge variant="outline" className="mt-1 border-amber-400 text-[10px] text-amber-700">
                                                            Kurang: {row.missing_fields.join(', ')}
                                                        </Badge>
                                                    )}
                                                </td>
                                                <td className="px-2 py-2.5">{row.ptkp_category}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.gross_total)}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.net_income)}</td>
                                                <td className="px-2 py-2.5 text-right font-medium">{formatRp(row.annual_tax)}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.withheld_tax)}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.difference)}</td>
                                                <td className="px-2 py-2.5 text-right">
                                                    <Button asChild size="sm" variant="outline">
                                                        <a href={`/hris/tax-bpjs/1721-a1/${row.employee_id}?year=${year}`}>
                                                            <FileText className="mr-1.5 size-3.5" />
                                                            PDF
                                                        </a>
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>
                )}

                {tab === 'ebupot' && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between gap-3">
                            <CardTitle className="text-base">e-Bupot PPh 21 / Impor Coretax — {period}</CardTitle>
                            <Button asChild size="sm">
                                <a href={`/hris/tax-bpjs/ebupot/export?period=${period}`}>
                                    <FileSpreadsheet className="mr-1.5 size-4" />
                                    Export Excel
                                </a>
                            </Button>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="px-2 py-2">Karyawan</th>
                                        <th className="px-2 py-2">NPWP / NIK</th>
                                        <th className="px-2 py-2">PTKP</th>
                                        <th className="px-2 py-2">Kode Objek</th>
                                        <th className="px-2 py-2 text-right">Bruto</th>
                                        <th className="px-2 py-2 text-right">Tarif</th>
                                        <th className="px-2 py-2 text-right">PPh 21</th>
                                        <th className="px-2 py-2">Run</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filteredEbupot.length === 0 ? (
                                        <tr>
                                            <td colSpan={8} className="px-2 py-8 text-center text-muted-foreground">
                                                Belum ada data payroll released untuk periode {period}.
                                            </td>
                                        </tr>
                                    ) : (
                                        filteredEbupot.map((row) => (
                                            <tr key={row.id} className="border-b last:border-0">
                                                <td className="px-2 py-2.5">
                                                    <div className="font-medium">{row.full_name}</div>
                                                    <div className="text-[11px] text-muted-foreground">{row.employee_code}</div>
                                                </td>
                                                <td className="px-2 py-2.5">
                                                    <div>{row.npwp || '-'}</div>
                                                    <div className="text-[11px] text-muted-foreground">{row.nik || '-'}</div>
                                                </td>
                                                <td className="px-2 py-2.5">{row.ptkp_category}</td>
                                                <td className="px-2 py-2.5 font-mono text-[11px]">{row.tax_object_code}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.gross_income)}</td>
                                                <td className="px-2 py-2.5 text-right">{row.tax_rate_percent}%</td>
                                                <td className="px-2 py-2.5 text-right font-medium">{formatRp(row.pph21_amount)}</td>
                                                <td className="px-2 py-2.5 text-[11px] text-muted-foreground">{row.run_code}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>
                )}

                {tab === 'bpjs_kes' && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between gap-3">
                            <CardTitle className="text-base">BPJS Kesehatan (e-Dabu) — {period}</CardTitle>
                            <Button asChild size="sm">
                                <a href={`/hris/tax-bpjs/bpjs-kesehatan/export?period=${period}`}>
                                    <Download className="mr-1.5 size-4" />
                                    Export e-Dabu
                                </a>
                            </Button>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="px-2 py-2">Peserta</th>
                                        <th className="px-2 py-2">No Kartu / NIK</th>
                                        <th className="px-2 py-2">Kelas</th>
                                        <th className="px-2 py-2 text-right">Upah Dilaporkan</th>
                                        <th className="px-2 py-2 text-right">Perusahaan</th>
                                        <th className="px-2 py-2 text-right">Karyawan</th>
                                        <th className="px-2 py-2 text-right">Total</th>
                                        <th className="px-2 py-2">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filteredKes.length === 0 ? (
                                        <tr>
                                            <td colSpan={8} className="px-2 py-8 text-center text-muted-foreground">
                                                Belum ada data BPJS Kesehatan untuk periode {period}.
                                            </td>
                                        </tr>
                                    ) : (
                                        filteredKes.map((row) => (
                                            <tr key={row.id} className="border-b last:border-0">
                                                <td className="px-2 py-2.5">
                                                    <div className="font-medium">{row.full_name}</div>
                                                    <div className="text-[11px] text-muted-foreground">{row.employee_code}</div>
                                                </td>
                                                <td className="px-2 py-2.5">
                                                    <div>{row.bpjs_number || '-'}</div>
                                                    <div className="text-[11px] text-muted-foreground">{row.nik || '-'}</div>
                                                </td>
                                                <td className="px-2 py-2.5">{row.class}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.reported_wage)}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.company_amount)}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.employee_amount)}</td>
                                                <td className="px-2 py-2.5 text-right font-medium">{formatRp(row.total_amount)}</td>
                                                <td className="px-2 py-2.5">
                                                    <Badge variant={row.status === 'AKTIF' ? 'secondary' : 'outline'}>
                                                        {row.status}
                                                    </Badge>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>
                )}

                {tab === 'bpjs_tk' && (
                    <Card>
                        <CardHeader className="flex flex-row items-center justify-between gap-3">
                            <CardTitle className="text-base">BPJS Ketenagakerjaan (SIPP) — {period}</CardTitle>
                            <Button asChild size="sm">
                                <a href={`/hris/tax-bpjs/bpjs-tk/export?period=${period}`}>
                                    <Download className="mr-1.5 size-4" />
                                    Export SIPP
                                </a>
                            </Button>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="px-2 py-2">Tenaga Kerja</th>
                                        <th className="px-2 py-2">KPJ / NIK</th>
                                        <th className="px-2 py-2 text-right">Upah</th>
                                        <th className="px-2 py-2 text-right">JKK</th>
                                        <th className="px-2 py-2 text-right">JKM</th>
                                        <th className="px-2 py-2 text-right">JHT (P/K)</th>
                                        <th className="px-2 py-2 text-right">JP (P/K)</th>
                                        <th className="px-2 py-2 text-right">Total</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {filteredTk.length === 0 ? (
                                        <tr>
                                            <td colSpan={8} className="px-2 py-8 text-center text-muted-foreground">
                                                Belum ada data BPJS Ketenagakerjaan untuk periode {period}.
                                            </td>
                                        </tr>
                                    ) : (
                                        filteredTk.map((row) => (
                                            <tr key={row.id} className="border-b last:border-0">
                                                <td className="px-2 py-2.5">
                                                    <div className="font-medium">{row.full_name}</div>
                                                    <div className="text-[11px] text-muted-foreground">{row.employee_code}</div>
                                                </td>
                                                <td className="px-2 py-2.5">
                                                    <div>{row.kpj_number || '-'}</div>
                                                    <div className="text-[11px] text-muted-foreground">{row.nik || '-'}</div>
                                                </td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.reported_wage)}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.jkk_company)}</td>
                                                <td className="px-2 py-2.5 text-right">{formatRp(row.jkm_company)}</td>
                                                <td className="px-2 py-2.5 text-right">
                                                    {formatRp(row.jht_company)} / {formatRp(row.jht_employee)}
                                                </td>
                                                <td className="px-2 py-2.5 text-right">
                                                    {formatRp(row.jp_company)} / {formatRp(row.jp_employee)}
                                                </td>
                                                <td className="px-2 py-2.5 text-right font-medium">{formatRp(row.total_amount)}</td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>
                )}
            </div>
        </AppLayout>
    );
}
