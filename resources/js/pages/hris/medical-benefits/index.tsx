import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { SimplePagination } from '@/components/ui/simple-pagination';
import AppLayout from '@/layouts/app-layout';

type Balance = {
    category: string;
    label: string;
    year: number;
    policy_id: number | null;
    limit: number;
    used: number;
    remaining: number;
    covers_dependents: boolean;
};
type Claim = {
    id: number;
    employee_name: string;
    category: string;
    expense_date: string;
    beneficiary_name: string;
    amount: string;
    status: string;
    created_period: string;
    attachments: { name: string; url: string }[];
};
type Props = {
    balances: Balance[];
    employees: { id: number; name: string }[];
    filters: { employee_id: string; year: number };
    claims: {
        data: Claim[];
        current_page: number;
        last_page: number;
        from: number | null;
        to: number | null;
        total: number;
        per_page: number;
        next_page_url: string | null;
        prev_page_url: string | null;
        links: { url: string | null; label: string; active: boolean }[];
    };
};
const money = (value: number | string) =>
    `Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 2 })}`;
const statuses: Record<string, string> = {
    pending: 'Menunggu approval',
    approved: 'Disetujui',
    processing: 'Diproses Finance',
    paid: 'Dibayar',
    rejected: 'Ditolak',
};
export default function MedicalBenefits({
    balances,
    employees,
    filters,
    claims,
}: Props) {
    return (
        <AppLayout
            breadcrumbs={[
                {
                    title: 'Plafon & Medical Claim',
                    href: '/hris/medical-benefits',
                },
            ]}
        >
            <Head title="Plafon & Medical Claim" />
            <div className="space-y-5 p-4 md:p-6">
                <div className="flex flex-wrap items-start justify-between gap-3">
                    <div>
                        <h1 className="text-xl font-semibold">
                            Plafon Benefit & Medical Claim
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Plafon tahun kalender berdasarkan tanggal nota.
                            Pending, disetujui, diproses, dan dibayar ikut
                            memakai plafon. Penolakan membebaskan kuota.
                        </p>
                    </div>
                    <Button asChild variant="outline">
                        <Link href="/hris/reimbursements">
                            Proses Reimbursement
                        </Link>
                    </Button>
                </div>
                <form
                    className="flex flex-wrap items-end gap-3"
                    onSubmit={(event) => {
                        event.preventDefault();
                        const data = new FormData(event.currentTarget);
                        router.get(
                            '/hris/medical-benefits',
                            {
                                employee_id:
                                    data.get('employee_id') || undefined,
                                year: data.get('year'),
                            },
                            { preserveScroll: true },
                        );
                    }}
                >
                    <label className="grid min-w-0 gap-2 text-sm">
                        Karyawan
                        <select
                            name="employee_id"
                            defaultValue={filters.employee_id}
                            className="h-11 max-w-full rounded-md border bg-background pr-8 pl-3"
                        >
                            <option value="">Semua karyawan</option>
                            {employees.map((employee) => (
                                <option key={employee.id} value={employee.id}>
                                    {employee.name}
                                </option>
                            ))}
                        </select>
                    </label>
                    <label className="grid gap-2 text-sm">
                        Tahun
                        <Input
                            name="year"
                            type="number"
                            required
                            min="1970"
                            max="2200"
                            defaultValue={filters.year}
                            className="w-28"
                        />
                    </label>
                    <Button>Tampilkan</Button>
                </form>
                {balances.length === 0 ? (
                    <p className="rounded-lg border p-4 text-sm text-muted-foreground">
                        Pilih satu karyawan untuk melihat plafon dan sisa
                        benefitnya.
                    </p>
                ) : (
                    <div className="grid gap-3 sm:grid-cols-2">
                        {balances.map((balance) => (
                            <section
                                key={balance.category}
                                className="space-y-2 rounded-lg border p-4"
                            >
                                <h2 className="font-semibold">
                                    {balance.label}, {balance.year}
                                </h2>
                                <p className="text-lg font-semibold tabular-nums">
                                    Sisa {money(balance.remaining)}
                                </p>
                                <p className="text-sm text-muted-foreground">
                                    Plafon {money(balance.limit)}. Terpakai /
                                    dicadangkan {money(balance.used)}.
                                </p>
                                <p className="text-xs text-muted-foreground">
                                    {balance.policy_id
                                        ? balance.covers_dependents
                                            ? 'Plafon bersama untuk karyawan dan keluarga.'
                                            : 'Karyawan sendiri.'
                                        : 'Belum ada aturan aktif yang sesuai.'}
                                </p>
                            </section>
                        ))}
                    </div>
                )}
                <div className="overflow-x-auto rounded-lg border">
                    <table className="w-full min-w-[700px] text-left text-sm">
                        <thead className="border-b bg-muted/40">
                            <tr>
                                <th className="p-3">Karyawan / Penerima</th>
                                <th className="p-3">Benefit / Tanggal Nota</th>
                                <th className="p-3 text-right">Nominal</th>
                                <th className="p-3">Status</th>
                                <th className="p-3">Nota</th>
                            </tr>
                        </thead>
                        <tbody className="divide-y">
                            {claims.data.map((claim) => (
                                <tr key={claim.id}>
                                    <td className="p-3">
                                        {claim.employee_name}
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {claim.beneficiary_name}
                                        </p>
                                    </td>
                                    <td className="p-3">
                                        {claim.category}
                                        <p className="mt-1 text-xs text-muted-foreground">
                                            {claim.expense_date}
                                        </p>
                                    </td>
                                    <td className="p-3 text-right whitespace-nowrap tabular-nums">
                                        {money(claim.amount)}
                                    </td>
                                    <td className="p-3">
                                        {statuses[claim.status] ?? claim.status}
                                        <Link
                                            className="mt-2 block text-xs text-primary underline"
                                            href={`/hris/reimbursements?period=${claim.created_period}&category=Medical`}
                                        >
                                            Proses klaim
                                        </Link>
                                    </td>
                                    <td className="p-3">
                                        {claim.attachments.map(
                                            (file, index) => (
                                                <a
                                                    key={index}
                                                    href={file.url}
                                                    target="_blank"
                                                    rel="noreferrer"
                                                    className="mb-2 block break-all text-primary underline"
                                                >
                                                    {file.name}
                                                </a>
                                            ),
                                        )}
                                    </td>
                                </tr>
                            ))}
                            {!claims.data.length && (
                                <tr>
                                    <td
                                        colSpan={5}
                                        className="p-8 text-center text-muted-foreground"
                                    >
                                        Belum ada klaim medis pada pilihan ini.
                                    </td>
                                </tr>
                            )}
                        </tbody>
                    </table>
                </div>
                <SimplePagination data={claims} />
            </div>
        </AppLayout>
    );
}
