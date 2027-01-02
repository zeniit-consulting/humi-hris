import {
    CalendarDays,
    Clock,
    NotebookPen,
    Pencil,
    Plus,
    Trash2,
    X,
} from 'lucide-react';
import { useEffect, useState } from 'react';
import type { FormEvent } from 'react';
import { createPortal } from 'react-dom';
import {
    formatDate,
    localDateString,
    notifyPortal,
    requestApi,
    translatePortalError,
} from './lib';
import type { PortalLinkMap } from './lib';
import { PortalShell } from './shell';

type Props = {
    pageTitle?: string;
};

type ActivityCategory =
    | 'pekerjaan'
    | 'rapat'
    | 'kunjungan'
    | 'kendala'
    | 'lainnya';

type ActivityLogItem = {
    id: number;
    activity_date: string;
    title: string;
    description: string | null;
    category: ActivityCategory;
    start_time: string | null;
    end_time: string | null;
    created_at: string | null;
};

type ActivityLogResponse = {
    summary: {
        today_count: number;
        month_count: number;
        today_date: string;
    };
    items: ActivityLogItem[];
};

const categoryOptions: Array<{
    value: ActivityCategory;
    label: string;
    badgeClass: string;
}> = [
    {
        value: 'pekerjaan',
        label: 'Pekerjaan',
        badgeClass: 'bg-teal-50 text-teal-800 border-teal-200/70',
    },
    {
        value: 'rapat',
        label: 'Rapat',
        badgeClass: 'bg-blue-50 text-blue-800 border-blue-200/70',
    },
    {
        value: 'kunjungan',
        label: 'Kunjungan',
        badgeClass: 'bg-emerald-50 text-emerald-800 border-emerald-200/70',
    },
    {
        value: 'kendala',
        label: 'Kendala',
        badgeClass: 'bg-rose-50 text-rose-800 border-rose-200/70',
    },
    {
        value: 'lainnya',
        label: 'Lainnya',
        badgeClass: 'bg-slate-100 text-slate-700 border-slate-200',
    },
];

const categoryMeta = (category: string) =>
    categoryOptions.find((item) => item.value === category) ??
    categoryOptions[0];

const fallbackLinks: PortalLinkMap = {
    attendance: '/portal/attendance',
    leaves: '/portal/leaves',
    overtimes: '/portal/overtimes',
    payroll: '/portal/payroll',
    activity: '/portal/activity',
    activity_logs: '/portal/activity/logs',
    client_visits: '/portal/activity/client-visits',
    performance_activity: '/portal/activity/performance',
    reprimands: '/portal/reprimands',
    profile: '/portal/profile',
};

const defaultFormState = () => ({
    activity_date: localDateString(),
    title: '',
    category: 'pekerjaan' as ActivityCategory,
    start_time: '',
    end_time: '',
    description: '',
});

export default function PortalActivityLogsPage({ pageTitle }: Props) {
    const [links, setLinks] = useState<PortalLinkMap>(fallbackLinks);
    const [items, setItems] = useState<ActivityLogItem[]>([]);
    const [summary, setSummary] = useState({
        today_count: 0,
        month_count: 0,
        today_date: localDateString(),
    });
    const [selectedCategory, setSelectedCategory] = useState<string>('');
    const [selectedMonth, setSelectedMonth] = useState<string>(
        localDateString().slice(0, 7),
    );
    const [isLoading, setIsLoading] = useState(true);
    const [isSheetOpen, setIsSheetOpen] = useState(false);
    const [editingItem, setEditingItem] = useState<ActivityLogItem | null>(null);
    const [form, setForm] = useState(defaultFormState);
    const [isSaving, setIsSaving] = useState(false);
    const [deletingId, setDeletingId] = useState<number | null>(null);

    const loadLogs = async (
        month = selectedMonth,
        category = selectedCategory,
    ) => {
        setIsLoading(true);
        try {
            const params = new URLSearchParams();
            if (month) params.set('month', month);
            if (category) params.set('category', category);
            const query = params.toString();
            const response = await requestApi<ActivityLogResponse>(
                `/portal/api/activity-logs${query ? `?${query}` : ''}`,
            );
            setItems(response.data.items);
            setSummary(response.data.summary);
        } catch (error) {
            notifyPortal(
                'error',
                error instanceof Error
                    ? translatePortalError(
                          error.message,
                          'Catatan aktivitas tidak bisa dimuat.',
                      )
                    : 'Catatan aktivitas tidak bisa dimuat.',
            );
        } finally {
            setIsLoading(false);
        }
    };

    useEffect(() => {
        let cancelled = false;

        const loadSummary = async () => {
            try {
                const res = await requestApi<{ links: PortalLinkMap }>(
                    '/portal/api/summary?view=context',
                );
                if (!cancelled) {
                    setLinks(res.data.links);
                }
            } catch {
                // Keep fallback links
            }
        };

        void loadSummary();
        return () => {
            cancelled = true;
        };
    }, []);

    useEffect(() => {
        void loadLogs(selectedMonth, selectedCategory);
    }, [selectedMonth, selectedCategory]);

    useEffect(() => {
        if (!isSheetOpen) return;

        const onKeyDown = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setIsSheetOpen(false);
            }
        };
        const previousOverflow = document.body.style.overflow;
        document.body.style.overflow = 'hidden';
        window.addEventListener('keydown', onKeyDown);

        return () => {
            document.body.style.overflow = previousOverflow;
            window.removeEventListener('keydown', onKeyDown);
        };
    }, [isSheetOpen]);

    const openCreateSheet = () => {
        setEditingItem(null);
        setForm(defaultFormState());
        setIsSheetOpen(true);
    };

    const openEditSheet = (item: ActivityLogItem) => {
        setEditingItem(item);
        setForm({
            activity_date: item.activity_date,
            title: item.title,
            category: item.category,
            start_time: item.start_time ?? '',
            end_time: item.end_time ?? '',
            description: item.description ?? '',
        });
        setIsSheetOpen(true);
    };

    const handleSubmit = async (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        if (!form.title.trim()) {
            notifyPortal('error', 'Judul aktivitas wajib diisi.');
            return;
        }
        if (form.start_time && form.end_time && form.end_time < form.start_time) {
            notifyPortal(
                'error',
                'Jam selesai tidak boleh lebih awal dari jam mulai.',
            );
            return;
        }

        setIsSaving(true);
        try {
            const payload = {
                activity_date: form.activity_date,
                title: form.title.trim(),
                category: form.category,
                start_time: form.start_time || null,
                end_time: form.end_time || null,
                description: form.description.trim() || null,
            };

            if (editingItem) {
                await requestApi(
                    `/portal/api/activity-logs/${editingItem.id}`,
                    'PUT',
                    payload,
                );
                notifyPortal('success', 'Catatan aktivitas diperbarui.');
            } else {
                await requestApi('/portal/api/activity-logs', 'POST', payload);
                notifyPortal('success', 'Catatan aktivitas disimpan.');
            }

            setIsSheetOpen(false);
            setEditingItem(null);
            setForm(defaultFormState());
            await loadLogs(selectedMonth, selectedCategory);
        } catch (error) {
            notifyPortal(
                'error',
                error instanceof Error
                    ? translatePortalError(
                          error.message,
                          'Gagal menyimpan catatan aktivitas.',
                      )
                    : 'Gagal menyimpan catatan aktivitas.',
            );
        } finally {
            setIsSaving(false);
        }
    };

    const handleDelete = async (item: ActivityLogItem) => {
        if (!window.confirm(`Hapus catatan "${item.title}"?`)) {
            return;
        }

        setDeletingId(item.id);
        try {
            await requestApi(`/portal/api/activity-logs/${item.id}`, 'DELETE');
            notifyPortal('success', 'Catatan aktivitas dihapus.');
            await loadLogs(selectedMonth, selectedCategory);
        } catch (error) {
            notifyPortal(
                'error',
                error instanceof Error
                    ? translatePortalError(
                          error.message,
                          'Gagal menghapus catatan aktivitas.',
                      )
                    : 'Gagal menghapus catatan aktivitas.',
            );
        } finally {
            setDeletingId(null);
        }
    };

    return (
        <PortalShell
            title={pageTitle ?? 'Catatan Aktivitas'}
            eyebrow="Aktivitas Kerja"
            description="Catat pekerjaan harian, rapat, kunjungan, atau kendala selama bekerja."
            active="activity"
            links={links}
        >
            <div className="min-w-0 space-y-4 pb-6">
                {/* Summary Hero Card */}
                <section className="rounded-[20px] bg-[#0f6e6e] p-4.5 text-white shadow-[var(--portal-shadow-material)]">
                    <div className="flex items-start justify-between gap-3">
                        <div className="min-w-0">
                            <p className="text-xs font-medium text-white/80">
                                Catatan Aktivitas Harian
                            </p>
                            <p className="mt-1 text-2xl font-extrabold tracking-tight tabular-nums">
                                {summary.today_count} Hari Ini
                            </p>
                            <p className="mt-0.5 text-xs text-white/75">
                                {summary.month_count} catatan di bulan ini
                            </p>
                        </div>
                        <span className="inline-flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/15">
                            <NotebookPen className="size-5" aria-hidden="true" />
                        </span>
                    </div>

                    <button
                        type="button"
                        onClick={openCreateSheet}
                        className="portal-pressable mt-4 inline-flex h-11 w-full items-center justify-center gap-2 rounded-xl bg-white text-sm font-bold text-[#0f6e6e] shadow-sm"
                    >
                        <Plus className="size-4" aria-hidden="true" />
                        Catat Aktivitas
                    </button>
                </section>

                {/* Filters */}
                <section className="space-y-3 rounded-2xl border border-slate-200/80 bg-white p-3.5 shadow-[var(--portal-shadow-subtle)]">
                    <div className="flex items-center gap-2">
                        <CalendarDays className="size-4 shrink-0 text-[#0f6e6e]" />
                        <input
                            type="month"
                            value={selectedMonth}
                            onChange={(e) => setSelectedMonth(e.target.value)}
                            className="h-9 w-full rounded-lg border border-slate-200 bg-slate-50 px-3 text-sm font-medium text-slate-900"
                        />
                    </div>

                    <div className="flex gap-1.5 overflow-x-auto pb-0.5">
                        <button
                            type="button"
                            onClick={() => setSelectedCategory('')}
                            className={`shrink-0 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors ${
                                selectedCategory === ''
                                    ? 'border-[#0f6e6e] bg-[#0f6e6e] text-white'
                                    : 'border-slate-200 bg-white text-slate-600'
                            }`}
                        >
                            Semua
                        </button>
                        {categoryOptions.map((cat) => (
                            <button
                                key={cat.value}
                                type="button"
                                onClick={() => setSelectedCategory(cat.value)}
                                className={`shrink-0 rounded-full border px-3 py-1.5 text-xs font-semibold transition-colors ${
                                    selectedCategory === cat.value
                                        ? 'border-[#0f6e6e] bg-[#0f6e6e] text-white'
                                        : 'border-slate-200 bg-white text-slate-600'
                                }`}
                            >
                                {cat.label}
                            </button>
                        ))}
                    </div>
                </section>

                {/* List */}
                <section className="space-y-2.5">
                    {isLoading ? (
                        <div className="space-y-2.5">
                            <div className="h-24 animate-pulse rounded-2xl bg-slate-100" />
                            <div className="h-24 animate-pulse rounded-2xl bg-slate-100" />
                        </div>
                    ) : items.length === 0 ? (
                        <div className="rounded-2xl border border-dashed border-slate-300 bg-white px-4 py-8 text-center">
                            <NotebookPen
                                className="mx-auto size-8 text-slate-300"
                                aria-hidden="true"
                            />
                            <p className="mt-2 text-sm font-semibold text-slate-700">
                                Belum ada catatan aktivitas
                            </p>
                            <p className="mt-1 text-xs text-slate-500">
                                Tekan tombol &ldquo;Catat Aktivitas&rdquo; untuk
                                mulai menulis jurnal kerja harian Anda.
                            </p>
                        </div>
                    ) : (
                        items.map((item) => {
                            const meta = categoryMeta(item.category);
                            return (
                                <article
                                    key={item.id}
                                    className="rounded-2xl border border-slate-200/80 bg-white p-4 shadow-[var(--portal-shadow-subtle)]"
                                >
                                    <div className="flex items-start justify-between gap-2">
                                        <div className="min-w-0">
                                            <div className="flex flex-wrap items-center gap-1.5">
                                                <span
                                                    className={`inline-flex items-center rounded-full border px-2 py-0.5 text-[11px] font-semibold ${meta.badgeClass}`}
                                                >
                                                    {meta.label}
                                                </span>
                                                <span className="text-[11px] font-medium text-slate-500">
                                                    {formatDate(item.activity_date)}
                                                </span>
                                            </div>
                                            <h3 className="mt-1.5 text-sm font-bold text-slate-900">
                                                {item.title}
                                            </h3>
                                        </div>
                                        <div className="flex shrink-0 items-center gap-1">
                                            <button
                                                type="button"
                                                onClick={() => openEditSheet(item)}
                                                aria-label="Edit catatan"
                                                className="inline-flex size-8 items-center justify-center rounded-lg border border-slate-200 text-slate-600 hover:bg-slate-50"
                                            >
                                                <Pencil className="size-3.5" />
                                            </button>
                                            <button
                                                type="button"
                                                onClick={() => void handleDelete(item)}
                                                disabled={deletingId === item.id}
                                                aria-label="Hapus catatan"
                                                className="inline-flex size-8 items-center justify-center rounded-lg border border-rose-200 text-rose-600 hover:bg-rose-50 disabled:opacity-50"
                                            >
                                                <Trash2 className="size-3.5" />
                                            </button>
                                        </div>
                                    </div>

                                    {(item.start_time || item.end_time) && (
                                        <p className="mt-1.5 inline-flex items-center gap-1 text-xs font-medium text-[#0f6e6e]">
                                            <Clock className="size-3.5" />
                                            {item.start_time ?? '--:--'}
                                            {item.end_time
                                                ? ` – ${item.end_time}`
                                                : ''}
                                        </p>
                                    )}

                                    {item.description && (
                                        <p className="mt-2 whitespace-pre-line text-xs leading-relaxed text-slate-600">
                                            {item.description}
                                        </p>
                                    )}
                                </article>
                            );
                        })
                    )}
                </section>
            </div>

            {isSheetOpen &&
                createPortal(
                    <div
                        className="fixed inset-0 z-[100] flex items-end justify-center bg-slate-950/45 backdrop-blur-[1px]"
                        onClick={() => setIsSheetOpen(false)}
                    >
                        <div
                            className="portal-sheet-rise-in max-h-[90dvh] w-full max-w-lg overflow-y-auto rounded-t-3xl bg-white p-5 pb-[max(1.5rem,env(safe-area-inset-bottom))] shadow-2xl"
                            onClick={(e) => e.stopPropagation()}
                        >
                            <div className="mb-4 flex items-center justify-between gap-3">
                                <div>
                                    <h2 className="text-base font-extrabold text-slate-900">
                                        {editingItem
                                            ? 'Edit Catatan Aktivitas'
                                            : 'Catat Aktivitas Harian'}
                                    </h2>
                                    <p className="text-xs text-slate-500">
                                        Dokumentasikan aktivitas atau progres kerja hari ini.
                                    </p>
                                </div>
                                <button
                                    type="button"
                                    onClick={() => setIsSheetOpen(false)}
                                    aria-label="Tutup"
                                    className="inline-flex size-9 items-center justify-center rounded-full bg-slate-100 text-slate-600"
                                >
                                    <X className="size-4" />
                                </button>
                            </div>

                            <form onSubmit={handleSubmit} className="space-y-3.5">
                                <div className="grid grid-cols-2 gap-3">
                                    <div className="space-y-1">
                                        <label
                                            htmlFor="activity_date"
                                            className="text-xs font-semibold text-slate-700"
                                        >
                                            Tanggal
                                        </label>
                                        <input
                                            id="activity_date"
                                            type="date"
                                            required
                                            value={form.activity_date}
                                            onChange={(e) =>
                                                setForm((prev) => ({
                                                    ...prev,
                                                    activity_date: e.target.value,
                                                }))
                                            }
                                            className="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm"
                                        />
                                    </div>
                                    <div className="space-y-1">
                                        <label
                                            htmlFor="activity_category"
                                            className="text-xs font-semibold text-slate-700"
                                        >
                                            Kategori
                                        </label>
                                        <select
                                            id="activity_category"
                                            value={form.category}
                                            onChange={(e) =>
                                                setForm((prev) => ({
                                                    ...prev,
                                                    category: e.target
                                                        .value as ActivityCategory,
                                                }))
                                            }
                                            className="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm"
                                        >
                                            {categoryOptions.map((cat) => (
                                                <option
                                                    key={cat.value}
                                                    value={cat.value}
                                                >
                                                    {cat.label}
                                                </option>
                                            ))}
                                        </select>
                                    </div>
                                </div>

                                <div className="space-y-1">
                                    <label
                                        htmlFor="activity_title"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        Judul Aktivitas
                                    </label>
                                    <input
                                        id="activity_title"
                                        type="text"
                                        required
                                        maxLength={150}
                                        placeholder="Contoh: Follow-up klien & rekap laporan"
                                        value={form.title}
                                        onChange={(e) =>
                                            setForm((prev) => ({
                                                ...prev,
                                                title: e.target.value,
                                            }))
                                        }
                                        className="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm"
                                    />
                                </div>

                                <div className="grid grid-cols-2 gap-3">
                                    <div className="space-y-1">
                                        <label
                                            htmlFor="activity_start_time"
                                            className="text-xs font-semibold text-slate-700"
                                        >
                                            Jam Mulai (opsional)
                                        </label>
                                        <input
                                            id="activity_start_time"
                                            type="time"
                                            value={form.start_time}
                                            onChange={(e) =>
                                                setForm((prev) => ({
                                                    ...prev,
                                                    start_time: e.target.value,
                                                }))
                                            }
                                            className="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm"
                                        />
                                    </div>
                                    <div className="space-y-1">
                                        <label
                                            htmlFor="activity_end_time"
                                            className="text-xs font-semibold text-slate-700"
                                        >
                                            Jam Selesai (opsional)
                                        </label>
                                        <input
                                            id="activity_end_time"
                                            type="time"
                                            value={form.end_time}
                                            onChange={(e) =>
                                                setForm((prev) => ({
                                                    ...prev,
                                                    end_time: e.target.value,
                                                }))
                                            }
                                            className="h-10 w-full rounded-xl border border-slate-200 bg-white px-3 text-sm"
                                        />
                                    </div>
                                </div>

                                <div className="space-y-1">
                                    <label
                                        htmlFor="activity_description"
                                        className="text-xs font-semibold text-slate-700"
                                    >
                                        Catatan / Detail Pekerjaan
                                    </label>
                                    <textarea
                                        id="activity_description"
                                        rows={4}
                                        maxLength={2000}
                                        placeholder="Tuliskan rincian tugas yang dikerjakan, hasil, atau kendala..."
                                        value={form.description}
                                        onChange={(e) =>
                                            setForm((prev) => ({
                                                ...prev,
                                                description: e.target.value,
                                            }))
                                        }
                                        className="w-full rounded-xl border border-slate-200 bg-white p-3 text-sm"
                                    />
                                </div>

                                <button
                                    type="submit"
                                    disabled={isSaving}
                                    className="portal-pressable inline-flex h-11 w-full items-center justify-center rounded-xl bg-[#0f6e6e] text-sm font-bold text-white disabled:opacity-60"
                                >
                                    {isSaving
                                        ? 'Menyimpan...'
                                        : editingItem
                                          ? 'Simpan Perubahan'
                                          : 'Simpan Catatan'}
                                </button>
                            </form>
                        </div>
                    </div>,
                    document.body,
                )}
        </PortalShell>
    );
}
