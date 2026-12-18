import { Head, Link, router } from '@inertiajs/react';
import { Button } from '@/components/ui/button';
import { Label } from '@/components/ui/label';
import { SimplePagination } from '@/components/ui/simple-pagination';
import AppLayout from '@/layouts/app-layout';

type Entry = { source_id: number; type: string; occurred_at: string; employee_code: string; first_name: string; last_name: string | null; amount: number | string; reference: string; status: string; description: string; actor_name: string | null };
type Props = {
    entries: { data: Entry[]; links: { url: string | null; label: string; active: boolean }[]; from: number | null; to: number | null; total: number; current_page: number; last_page: number; per_page: number; prev_page_url: string | null; next_page_url: string | null };
    filters: { employee_id: string };
    employees: { id: number; name: string }[];
};
const money = (value: number | string) => `Rp ${Number(value).toLocaleString('id-ID', { maximumFractionDigits: 2 })}`;
export default function SavingHistory({ entries, filters, employees }: Props) {
    return <AppLayout breadcrumbs={[{ title: 'Tabungan Perusahaan', href: '/hris/company-savings' }, { title: 'Riwayat', href: '/hris/company-savings/history' }]}>
        <Head title="Riwayat Tabungan" />
        <div className="space-y-5 p-4 md:p-6">
            <div className="flex flex-wrap items-center justify-between gap-3"><div><h1 className="text-xl font-semibold">Riwayat Tabungan</h1><p className="mt-1 text-sm text-muted-foreground">Saldo awal, iuran payroll, kontribusi perusahaan, dan penyesuaian. Entri draft mengikuti saldo pada menu Tabungan Perusahaan.</p></div><Button variant="outline" asChild><Link href="/hris/company-savings">Kembali ke Saldo</Link></Button></div>
            <div className="grid max-w-md gap-2"><Label htmlFor="history-employee">Karyawan</Label><select id="history-employee" className="h-11 rounded-md border bg-background pl-3 pr-8 text-sm" value={filters.employee_id} onChange={(event) => router.get('/hris/company-savings/history', { employee_id: event.target.value || undefined }, { preserveScroll: true })}><option value="">Semua karyawan</option>{employees.map((employee) => <option key={employee.id} value={employee.id}>{employee.name}</option>)}</select></div>
            <div className="overflow-x-auto rounded-lg border"><table className="w-full min-w-[750px] text-left text-sm"><thead className="border-b bg-muted/40"><tr><th className="p-3">Tanggal</th><th className="p-3">Karyawan</th><th className="p-3">Sumber / Referensi</th><th className="p-3">Keterangan</th><th className="p-3 text-right">Masuk</th><th className="p-3 text-right">Keluar</th><th className="p-3">Dicatat oleh</th></tr></thead><tbody className="divide-y">{entries.data.map((entry) => <tr key={`${entry.type}-${entry.source_id}`}><td className="p-3">{entry.occurred_at?.slice(0, 10)}</td><td className="p-3">{entry.first_name} {entry.last_name}<p className="text-xs text-muted-foreground">{entry.employee_code}</p></td><td className="p-3">{entry.reference}{entry.status && <p className="text-xs text-muted-foreground">{entry.status === 'released' ? 'Dirilis' : entry.status === 'draft' ? 'Draft' : entry.status}</p>}</td><td className="max-w-xs break-words p-3">{entry.description}</td><td className="whitespace-nowrap p-3 text-right tabular-nums">{Number(entry.amount) > 0 ? money(entry.amount) : '-'}</td><td className="whitespace-nowrap p-3 text-right tabular-nums">{Number(entry.amount) < 0 ? money(-Number(entry.amount)) : '-'}</td><td className="p-3">{entry.actor_name ?? 'Sistem / data awal'}</td></tr>)}{entries.data.length === 0 && <tr><td colSpan={7} className="p-8 text-center text-muted-foreground">Belum ada arus tabungan untuk pilihan ini.</td></tr>}</tbody></table></div>
            <SimplePagination data={entries} />
        </div>
    </AppLayout>;
}
