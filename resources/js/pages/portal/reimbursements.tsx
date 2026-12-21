import { Camera, FileText, LoaderCircle, Plus, Receipt, X } from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import {
    formatThousandDigits,
    normalizeDigitInput,
} from '@/lib/currency-input';
import {
    formatCurrency,
    formatDate,
    notifyPortal,
    requestApi,
    statusLabels,
    translatePortalError,
} from './lib';
import type { PortalLinkMap } from './lib';
import { PortalShell } from './shell';

type Props = { pageTitle: string };
type BankAccount = {
    id: number;
    bank_name: string;
    account_number: string;
    account_holder_name: string;
    is_primary: boolean;
    label: string;
};
type Item = {
    benefit_category?: string | null;
    benefit_year?: number | null;
    beneficiary_name?: string | null;
    expense_date?: string | null;
    id: number;
    category: string;
    bank_account_id?: number | null;
    bank_name?: string | null;
    account_number?: string | null;
    account_holder_name?: string | null;
    title: string;
    description: string;
    amount: string | number;
    status: string;
    receipt_url: string | null;
    attachments?: { name: string; url: string }[];
    receipt_name: string | null;
    rejection_reason: string | null;
    created_at: string | null;
};
type Payload = {
    medical_enabled?: boolean;
    medical_year?: number;
    medical_balances?: MedicalBalance[];
    items: Item[];
    bank_accounts?: BankAccount[];
    categories?: string[];
};
type MedicalBalance = { category: string; label: string; year: number; policy_id: number | null; limit: number; used: number; remaining: number; covers_dependents: boolean };

const links: PortalLinkMap = {
    attendance: '/portal/attendance',
    leaves: '/portal/leaves',
    overtimes: '/portal/overtimes',
    kasbons: '/portal/kasbons',
    payroll: '/portal/payroll',
    activity: '/portal/activity',
    profile: '/portal/profile',
    dashboard: '/portal',
};

const defaultCategories = ['Travels', 'Meals', 'Supplies', 'Others'];
const medicalLabels: Record<string, string> = { outpatient: 'Rawat Jalan', inpatient: 'Rawat Inap', eyeglasses: 'Kacamata', maternity: 'Persalinan' };

export default function PortalReimbursementsPage({ pageTitle }: Props) {
    const [items, setItems] = useState<Item[]>([]);
    const [bankAccounts, setBankAccounts] = useState<BankAccount[]>([]);
    const [categories, setCategories] = useState<string[]>(defaultCategories);
    const [medicalEnabled, setMedicalEnabled] = useState(false);
    const [medicalBalances, setMedicalBalances] = useState<MedicalBalance[]>([]);
    const [medicalYear, setMedicalYear] = useState(new Date().getFullYear());
    const [open, setOpen] = useState(false);
    const [loading, setLoading] = useState(true);
    const [submitting, setSubmitting] = useState(false);
    const [form, setForm] = useState({
        category: 'Travels',
        employee_bank_account_id: '' as string | number,
        title: '',
        description: '',
        amount: '',
        receipts: [] as File[],
        benefit_category: 'outpatient', beneficiary_type: 'self', beneficiary_name: '', expense_date: '',
    });

    const load = async () => {
        try {
            setLoading(true);
            const response = await requestApi<Payload>(
                '/portal/api/reimbursements',
            );
            setItems(response.data.items);
            setMedicalEnabled(response.data.medical_enabled ?? false);
            setMedicalBalances(response.data.medical_balances ?? []);
            setMedicalYear(response.data.medical_year ?? new Date().getFullYear());
            if (response.data.bank_accounts) {
                setBankAccounts(response.data.bank_accounts);
                const primary = response.data.bank_accounts.find((a) => a.is_primary);
                if (primary) {
                    setForm((p) => ({ ...p, employee_bank_account_id: primary.id }));
                } else if (response.data.bank_accounts.length > 0) {
                    setForm((p) => ({ ...p, employee_bank_account_id: response.data.bank_accounts![0].id }));
                }
            }
            if (response.data.categories && response.data.categories.length > 0) {
                setCategories([...response.data.categories, ...(response.data.medical_enabled ? ['Medical'] : [])]);
            }
        } catch (error) {
            notifyPortal(
                'error',
                translatePortalError(
                    error instanceof Error ? error.message : '',
                    'Data reimbursement tidak bisa dimuat.',
                ),
            );
        } finally {
            setLoading(false);
        }
    };
    useEffect(() => {
        void load();
    }, []);

    const submit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!form.receipts.length) {
            notifyPortal('error', 'Lampiran nota wajib diunggah.');
            return;
        }
        if (form.receipts.some((file) => file.size > 2 * 1024 * 1024)) {
            notifyPortal('error', 'Ukuran setiap lampiran maksimal 2 MB.');
            return;
        }
        const data = new FormData();
        data.append('category', form.category);
        if (form.employee_bank_account_id) {
            data.append('employee_bank_account_id', String(form.employee_bank_account_id));
        }
        data.append('title', form.title);
        data.append('description', form.description);
        data.append('amount', form.amount);
        if (form.category === 'Medical') {
            data.append('benefit_category', form.benefit_category); data.append('beneficiary_type', form.beneficiary_type);
            data.append('beneficiary_name', form.beneficiary_name); data.append('expense_date', form.expense_date);
        }
        form.receipts.forEach((file) => data.append('receipts[]', file));
        const xsrf = document.cookie
            .split('; ')
            .find((row) => row.startsWith('XSRF-TOKEN='))
            ?.split('=')[1];
        try {
            setSubmitting(true);
            const response = await fetch('/portal/api/reimbursements', {
                method: 'POST',
                credentials: 'include',
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    ...(xsrf
                        ? { 'X-XSRF-TOKEN': decodeURIComponent(xsrf) }
                        : {}),
                },
                body: data,
            });
            const payload = (await response.json()) as {
                success: boolean;
                message: string;
            };
            if (!response.ok || !payload.success)
                throw new Error(payload.message);

            const primary = bankAccounts.find((a) => a.is_primary);
            setForm({
                category: 'Travels',
                employee_bank_account_id: primary ? primary.id : (bankAccounts[0]?.id ?? ''),
                title: '',
                description: '',
                amount: '',
                receipts: [],
                benefit_category: 'outpatient', beneficiary_type: 'self', beneficiary_name: '', expense_date: '',
            });
            setOpen(false);
            notifyPortal('success', payload.message);
            await load();
        } catch (error) {
            notifyPortal(
                'error',
                translatePortalError(
                    error instanceof Error ? error.message : '',
                    'Pengajuan reimbursement gagal.',
                ),
            );
        } finally {
            setSubmitting(false);
        }
    };

    return (
        <PortalShell
            title={pageTitle}
            eyebrow="Reimbursement"
            description="Ajukan penggantian biaya dengan nota digital."
            active="home"
            links={links}
            headerAction={
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    className="portal-primary-bg inline-flex size-10 items-center justify-center rounded-full"
                    aria-label="Ajukan reimbursement"
                >
                    <Plus className="size-4" />
                </button>
            }
        >
            <section className="portal-material rounded-[16px] px-5 py-5">
                <div className="flex items-start justify-between gap-3">
                    <div>
                        <p className="text-xs font-bold tracking-[0.18em] text-slate-500 uppercase">
                            Total pengajuan
                        </p>
                        <h2 className="mt-2 text-3xl font-black tracking-[-0.05em] text-slate-950">
                            {items.length}
                        </h2>
                        <p className="mt-1 text-sm text-slate-600">
                            Pantau status penggantian biaya Anda.
                        </p>
                    </div>
                    <span className="portal-primary-soft inline-flex size-12 items-center justify-center rounded-xl">
                        <Receipt className="portal-primary-text size-6" />
                    </span>
                </div>
                <button
                    type="button"
                    onClick={() => setOpen(true)}
                    className="portal-primary-bg mt-5 inline-flex h-12 w-full items-center justify-center gap-2 rounded-[11px] text-sm font-bold"
                >
                    <Plus className="size-4" />
                    Ajukan reimbursement
                </button>
                {medicalEnabled && <section className="mt-5 space-y-3 border-t pt-4" aria-label="Plafon medis tahunan">
                    <h3 className="font-bold">Plafon Medis {medicalYear}</h3><p className="text-xs text-slate-600">Pending ikut mencadangkan plafon. Plafon dipakai bersama oleh karyawan dan keluarga yang ditanggung.</p>
                    <div className="grid gap-3 sm:grid-cols-2">{medicalBalances.map((balance) => <div key={balance.category} className="rounded-lg border p-3 text-sm"><p className="font-semibold">{balance.label}</p><p className="mt-1">Sisa {formatCurrency(balance.remaining)} dari {formatCurrency(balance.limit)}</p><p className="mt-1 text-xs text-slate-600">Terpakai / dicadangkan {formatCurrency(balance.used)}{!balance.policy_id ? '. Belum ada aturan yang sesuai.' : ''}</p></div>)}</div>
                </section>}
            </section>
            <section className="mt-4 space-y-3">
                <div className="flex items-center justify-between">
                    <h2 className="text-base font-extrabold tracking-[-0.03em] text-slate-950">
                        Riwayat pengajuan
                    </h2>
                    <button
                        type="button"
                        onClick={() => void load()}
                        className="text-xs font-bold text-teal-700"
                    >
                        Muat ulang
                    </button>
                </div>
                {loading ? (
                    <div className="portal-material rounded-[14px] p-5 text-center text-sm text-slate-500">
                        <LoaderCircle className="mx-auto size-5 animate-spin" />
                    </div>
                ) : items.length === 0 ? (
                    <div className="portal-material rounded-[14px] p-6 text-center">
                        <FileText className="mx-auto size-7 text-slate-400" />
                        <p className="mt-3 text-sm font-bold text-slate-800">
                            Belum ada pengajuan
                        </p>
                        <p className="mt-1 text-xs text-slate-500">
                            Simpan nota dan ajukan reimbursement saat
                            diperlukan.
                        </p>
                    </div>
                ) : (
                    items.map((item) => (
                        <article
                            key={item.id}
                            className="portal-material rounded-[14px] p-4"
                        >
                            <div className="flex items-start justify-between gap-3">
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <span className="rounded bg-slate-100 px-2 py-0.5 text-[11px] font-bold text-slate-700">
                                            {item.benefit_category ? (medicalLabels[item.benefit_category] ?? item.benefit_category) : (item.category || 'Others')}
                                        </span>
                                        <h3 className="truncate text-sm font-extrabold text-slate-950">
                                            {item.title}
                                        </h3>
                                    </div>
                                    <p className="mt-1 text-xs text-slate-500">
                                        {formatDate(item.created_at)} ·{' '}
                                        {item.receipt_name ?? 'Nota'}
                                    </p>
                                    <div className="mt-2 flex flex-col gap-2">
                                        {(item.attachments ?? (item.receipt_url ? [{ name: item.receipt_name ?? 'Nota', url: item.receipt_url }] : [])).map((file, index) => (
                                            <a key={index} href={file.url} target="_blank" rel="noreferrer" className="break-all text-sm text-teal-800 underline">{file.name}</a>
                                        ))}
                                    </div>
                                    {item.benefit_category && <p className="mt-2 text-xs text-slate-600">Penerima manfaat: {item.beneficiary_name}. Tanggal nota: {item.expense_date}. Plafon tahun {item.benefit_year}.</p>}
                                    {item.bank_name && (
                                        <p className="mt-0.5 text-[11px] text-slate-500">
                                            Rek: {item.bank_name} - {item.account_number} ({item.account_holder_name})
                                        </p>
                                    )}
                                </div>
                                <span
                                    className={`shrink-0 rounded-full px-2.5 py-1 text-[11px] font-bold ${item.status === 'approved' || item.status === 'paid' ? 'portal-primary-soft portal-primary-text' : item.status === 'rejected' ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-900'}`}
                                >
                                    {statusLabels[item.status] ?? item.status}
                                </span>
                            </div>
                            <p className="mt-3 text-lg font-black tracking-[-0.03em] text-slate-950">
                                {formatCurrency(item.amount)}
                            </p>
                            {item.rejection_reason ? (
                                <p className="mt-2 rounded-lg bg-rose-50 px-3 py-2 text-xs text-rose-800">
                                    {item.rejection_reason}
                                </p>
                            ) : null}
                        </article>
                    ))
                )}
            </section>
            {open ? (
                <div className="portal-sheet-backdrop fixed inset-0 z-[var(--portal-z-modal)] flex items-end justify-center bg-slate-950/30 p-0 sm:items-center sm:p-4">
                    <div
                        role="dialog"
                        aria-modal="true"
                        aria-labelledby="reimbursement-sheet-title"
                        className="portal-sheet-panel max-h-[92dvh] w-full max-w-md overflow-y-auto rounded-t-[22px] bg-white p-5 pb-[max(1.25rem,env(safe-area-inset-bottom))] shadow-xl sm:rounded-[18px]"
                    >
                        <div className="flex items-center justify-between">
                            <h2
                                id="reimbursement-sheet-title"
                                className="text-lg font-extrabold text-slate-950"
                            >
                                Ajukan reimbursement
                            </h2>
                            <button
                                type="button"
                                onClick={() => setOpen(false)}
                                className="portal-pressable portal-focus-ring inline-flex size-9 items-center justify-center rounded-full bg-slate-100"
                                aria-label="Tutup"
                            >
                                <X className="size-4" />
                            </button>
                        </div>
                        <form onSubmit={submit} className="mt-5 space-y-4">
                            <label className="block text-sm font-bold text-slate-800">
                                Kategori Reimbursement
                                <select
                                    required
                                    value={form.category}
                                    onChange={(e) =>
                                        setForm((p) => ({
                                            ...p,
                                            category: e.target.value,
                                        }))
                                    }
                                    className="mt-2 h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm"
                                >
                                    {categories.map((cat) => (
                                        <option key={cat} value={cat}>
                                            {cat}
                                        </option>
                                    ))}
                                </select>
                            </label>

                            {medicalEnabled && form.category === 'Medical' && <fieldset className="space-y-3 rounded-lg border p-3">
                                <legend className="px-1 text-sm font-bold">Medical Claim</legend>
                                <label className="grid gap-2 text-sm">Jenis benefit<select className="h-11 rounded-md border bg-white pl-3 pr-8" value={form.benefit_category} onChange={(event) => setForm((p) => ({ ...p, benefit_category: event.target.value }))}>{medicalBalances.map((balance) => <option key={balance.category} value={balance.category}>{balance.label}</option>)}</select></label>
                                <label className="grid gap-2 text-sm">Tanggal nota / layanan<input type="date" required className="h-11 rounded-md border px-3" value={form.expense_date} onChange={(event) => {
                                    const value = event.target.value; setForm((p) => ({ ...p, expense_date: value }));
                                    const year = Number(value.slice(0, 4));
                                    if (value.length === 10 && year !== medicalYear) void requestApi<Payload>(`/portal/api/reimbursements?year=${year}`).then((response) => { setMedicalBalances(response.data.medical_balances ?? []); setMedicalYear(year); }).catch(() => notifyPortal('error', 'Plafon tahun tersebut belum dapat dimuat.'));
                                }} /></label>
                                <label className="grid gap-2 text-sm">Penerima manfaat<select className="h-11 rounded-md border bg-white pl-3 pr-8" value={form.beneficiary_type} onChange={(event) => setForm((p) => ({ ...p, beneficiary_type: event.target.value }))}><option value="self">Karyawan sendiri</option><option value="spouse">Pasangan</option><option value="child">Anak</option></select></label>
                                <label className="grid gap-2 text-sm">Nama penerima manfaat<input required maxLength={150} className="h-11 rounded-md border px-3" value={form.beneficiary_name} onChange={(event) => setForm((p) => ({ ...p, beneficiary_name: event.target.value }))} /></label>
                                <p className="text-xs text-slate-600">Sisa plafon kategori ini: {formatCurrency(medicalBalances.find((balance) => balance.category === form.benefit_category)?.remaining ?? 0)}. Pengajuan tetap melalui approval reimbursement.</p>
                            </fieldset>}
                            {bankAccounts.length > 0 && (
                                <label className="block text-sm font-bold text-slate-800">
                                    Rekening Penerima
                                    <select
                                        value={form.employee_bank_account_id}
                                        onChange={(e) =>
                                            setForm((p) => ({
                                                ...p,
                                                employee_bank_account_id: e.target.value,
                                            }))
                                        }
                                        className="mt-2 h-11 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm"
                                    >
                                        {bankAccounts.map((acc) => (
                                            <option key={acc.id} value={acc.id}>
                                                {acc.label}
                                            </option>
                                        ))}
                                    </select>
                                    <span className="mt-1 block text-xs font-normal text-slate-500">
                                        Default menggunakan rekening utama.
                                    </span>
                                </label>
                            )}

                            <label className="block text-sm font-bold text-slate-800">
                                Judul
                                <input
                                    required
                                    maxLength={150}
                                    value={form.title}
                                    onChange={(e) =>
                                        setForm((p) => ({
                                            ...p,
                                            title: e.target.value,
                                        }))
                                    }
                                    className="mt-2 h-11 w-full rounded-xl border border-slate-200 px-3 text-sm"
                                    placeholder="Contoh: Transport meeting client"
                                />
                            </label>
                            <label className="block text-sm font-bold text-slate-800">
                                Keterangan
                                <textarea
                                    required
                                    maxLength={5000}
                                    value={form.description}
                                    onChange={(e) =>
                                        setForm((p) => ({
                                            ...p,
                                            description: e.target.value,
                                        }))
                                    }
                                    className="mt-2 min-h-24 w-full rounded-xl border border-slate-200 px-3 py-3 text-sm"
                                    placeholder="Jelaskan keperluan biaya"
                                />
                            </label>
                            <label className="block text-sm font-bold text-slate-800">
                                Nominal
                                <input
                                    required
                                    min="1"
                                    type="text"
                                    inputMode="numeric"
                                    value={formatThousandDigits(form.amount)}
                                    onChange={(e) =>
                                        setForm((p) => ({
                                            ...p,
                                            amount: normalizeDigitInput(
                                                e.target.value,
                                            ),
                                        }))
                                    }
                                    className="mt-2 h-11 w-full rounded-xl border border-slate-200 px-3 text-sm"
                                    placeholder="0"
                                />
                            </label>
                            <label className="block text-sm font-bold text-slate-800">
                                Lampiran nota
                                <span className="mt-2 flex h-24 cursor-pointer items-center justify-center gap-2 rounded-xl border border-dashed border-slate-300 bg-slate-50 text-xs text-slate-600">
                                    <Camera className="size-5" />
                                    Pilih JPG, PNG, WEBP, atau PDF
                                    <input
                                        multiple
                                        type="file"
                                        accept="image/jpeg,image/png,image/webp,application/pdf,.pdf"
                                        onChange={(e) => {
                                            const files = Array.from(e.target.files ?? []);
                                            if (files.some((file) => file.size > 2 * 1024 * 1024)) {
                                                notifyPortal('error', 'Ukuran setiap lampiran maksimal 2 MB.');
                                                e.target.value = '';
                                                return;
                                            }
                                            setForm((p) => ({
                                                ...p,
                                                receipts: [...p.receipts, ...files],
                                            }));
                                            e.target.value = '';
                                        }}
                                        className="sr-only"
                                    />
                                </span>
                                <span className="mt-2 block text-xs font-normal text-slate-600">
                                    Bisa memilih beberapa file sekaligus. Maksimal 2 MB per file.
                                </span>
                            </label>
                            <ul className="space-y-2 text-sm">
                                {form.receipts.map((file, index) => (
                                    <li key={index} className="flex items-center justify-between gap-3">
                                        <span className="min-w-0 break-all">{file.name} ({Math.ceil(file.size / 1024)} KB)</span>
                                        <button type="button" className="min-h-11 shrink-0 px-3 text-red-700" aria-label={`Hapus ${file.name}`}
                                            onClick={() => setForm((p) => ({ ...p, receipts: p.receipts.filter((_, i) => i !== index) }))}>Hapus</button>
                                    </li>
                                ))}
                            </ul>
                            <button
                                type="submit"
                                disabled={submitting}
                                className="portal-primary-bg inline-flex h-12 w-full items-center justify-center gap-2 rounded-xl text-sm font-bold"
                            >
                                {submitting ? (
                                    <LoaderCircle className="size-4 animate-spin" />
                                ) : (
                                    <Receipt className="size-4" />
                                )}
                                Kirim pengajuan
                            </button>
                        </form>
                    </div>
                </div>
            ) : null}
        </PortalShell>
    );
}
