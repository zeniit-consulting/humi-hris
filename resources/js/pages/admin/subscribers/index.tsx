import { Head, router, useForm, usePage } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowUp,
    ArrowUpDown,
    Ban,
    CheckCircle2,
    ChevronLeft,
    ChevronRight,
    CreditCard,
    RotateCcw,
    Search,
    ShieldCheck,
    SlidersHorizontal,
    Users,
    XCircle,
} from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';
import type { FormEvent } from 'react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Table,
    TableBody,
    TableCell,
    TableHead,
    TableHeader,
    TableRow,
} from '@/components/ui/table';
import AppLayout from '@/layouts/app-layout';
import { formatDeviceDateTime } from '@/lib/utils';
import type { BreadcrumbItem } from '@/types';

type Plan = {
    slug: 'free' | 'core' | 'plus';
    name: string;
    price_per_employee: number;
};

type SubscriberRecord = {
    id: number;
    name: string;
    email: string;
    phone: string | null;
    email_verified_at: string | null;
    company_name: string | null;
    created_at: string | null;
    suspended_at: string | null;
    suspension_reason: string | null;
    sub_users_count: number;
    sub_companies_count: number;
    total_employees_count: number;
    active_employees_count: number;
    inactive_employees_count: number;
    paid_invoices_count: number;
    total_paid_amount: number;
    subscription: null | {
        id: number;
        plan_slug: 'free' | 'core' | 'plus';
        plan_name?: string;
        status: 'trial' | 'active' | 'expired' | 'cancelled';
        employee_count: number;
        current_period_start: string | null;
        current_period_end: string | null;
        trial_ends_at: string | null;
        days_remaining: number;
    };
    latest_invoice: null | {
        id: number;
        invoice_number: string;
        plan_slug: 'free' | 'core' | 'plus';
        status: string;
        amount: number;
        employee_count: number;
        paid_at: string | null;
        due_date: string | null;
        payment_proof: string | null;
    };
};

type SortKey =
    | 'company'
    | 'status'
    | 'employees'
    | 'sub_users'
    | 'period_end'
    | 'created_at';

type PendingInvoice = {
    id: number;
    invoice_number: string;
    user_id: number;
    subscriber_name: string | null;
    subscriber_email: string | null;
    company_name: string | null;
    plan_slug: 'free' | 'core' | 'plus';
    amount: number;
    employee_count: number;
    due_date: string | null;
    created_at: string | null;
    payment_proof: string | null;
    notes: string | null;
};

type PageProps = {
    filters: {
        search: string;
        plan: 'all' | 'free' | 'core' | 'plus';
        status:
            | 'all'
            | 'trial'
            | 'active'
            | 'expired'
            | 'cancelled'
            | 'suspended'
            | 'none';
    };
    stats: {
        total_subscribers: number;
        active_subscribers: number;
        trial_subscribers: number;
        expired_subscribers: number;
        suspended_subscribers: number;
        pending_invoices: number;
        total_employees: number;
        active_employees: number;
    };
    subscribers: SubscriberRecord[];
    pendingInvoices: PendingInvoice[];
    plans: Plan[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Admin Subscriber', href: '/admin/subscribers' },
];

const money = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

const statusBadge: Record<
    string,
    'default' | 'secondary' | 'destructive' | 'outline'
> = {
    active: 'default',
    trial: 'secondary',
    expired: 'destructive',
    cancelled: 'outline',
    pending: 'secondary',
    paid: 'default',
};

export default function SubscriberManagementPage() {
    const { filters, stats, subscribers, pendingInvoices, plans } =
        usePage<PageProps>().props;
    const [selectedSubscriber, setSelectedSubscriber] =
        useState<SubscriberRecord | null>(subscribers[0] ?? null);
    const [tableSearch, setTableSearch] = useState('');
    const [sortKey, setSortKey] = useState<SortKey>('created_at');
    const [sortDir, setSortDir] = useState<'asc' | 'desc'>('desc');
    const [page, setPage] = useState(1);
    const [perPage, setPerPage] = useState(10);

    const filterForm = useForm({
        search: filters.search,
        plan: filters.plan,
        status: filters.status,
    });

    const subscriptionForm = useForm({
        plan_slug:
            selectedSubscriber?.subscription?.plan_slug ??
            ('free' as 'free' | 'core' | 'plus'),
        status:
            selectedSubscriber?.subscription?.status ??
            ('trial' as 'trial' | 'active' | 'expired' | 'cancelled'),
        employee_count:
            selectedSubscriber?.subscription?.employee_count ??
            selectedSubscriber?.active_employees_count ??
            0,
        current_period_start:
            selectedSubscriber?.subscription?.current_period_start ??
            new Date().toISOString().slice(0, 10),
        current_period_end:
            selectedSubscriber?.subscription?.current_period_end ??
            new Date().toISOString().slice(0, 10),
        trial_ends_at: selectedSubscriber?.subscription?.trial_ends_at ?? '',
    });

    const suspendForm = useForm({
        reason: '',
    });

    useEffect(() => {
        if (!selectedSubscriber) {
            setSelectedSubscriber(subscribers[0] ?? null);
            return;
        }

        const updated = subscribers.find((s) => s.id === selectedSubscriber.id);
        if (updated) {
            setSelectedSubscriber(updated);
        }
    }, [subscribers]);

    useEffect(() => {
        if (!selectedSubscriber) {
            return;
        }

        subscriptionForm.setData({
            plan_slug: selectedSubscriber.subscription?.plan_slug ?? 'free',
            status: selectedSubscriber.subscription?.status ?? 'trial',
            employee_count:
                selectedSubscriber.subscription?.employee_count ??
                selectedSubscriber.active_employees_count,
            current_period_start:
                selectedSubscriber.subscription?.current_period_start ??
                new Date().toISOString().slice(0, 10),
            current_period_end:
                selectedSubscriber.subscription?.current_period_end ??
                new Date().toISOString().slice(0, 10),
            trial_ends_at: selectedSubscriber.subscription?.trial_ends_at ?? '',
        });
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [selectedSubscriber?.id, selectedSubscriber?.subscription]);

    const processedSubscribers = useMemo(() => {
        const needle = tableSearch.trim().toLowerCase();
        const filtered =
            needle === ''
                ? subscribers
                : subscribers.filter((subscriber) => {
                      const target = [
                          subscriber.company_name,
                          subscriber.name,
                          subscriber.email,
                          subscriber.phone,
                          subscriber.subscription?.plan_name,
                          subscriber.subscription?.plan_slug,
                          subscriber.suspended_at
                              ? 'suspended'
                              : subscriber.subscription?.status,
                          subscriber.latest_invoice?.invoice_number,
                      ]
                          .filter(Boolean)
                          .join(' ')
                          .toLowerCase();

                      return target.includes(needle);
                  });

        const sorted = [...filtered].sort((a, b) => {
            let cmp = 0;
            switch (sortKey) {
                case 'company':
                    cmp = (a.company_name || a.name).localeCompare(
                        b.company_name || b.name,
                        'id',
                    );
                    break;
                case 'status': {
                    const aStatus = a.suspended_at
                        ? 'suspended'
                        : (a.subscription?.status ?? 'none');
                    const bStatus = b.suspended_at
                        ? 'suspended'
                        : (b.subscription?.status ?? 'none');
                    cmp = aStatus.localeCompare(bStatus);
                    break;
                }
                case 'employees':
                    cmp = a.total_employees_count - b.total_employees_count;
                    if (cmp === 0) {
                        cmp = a.active_employees_count - b.active_employees_count;
                    }
                    break;
                case 'sub_users':
                    cmp = a.sub_users_count - b.sub_users_count;
                    break;
                case 'period_end':
                    cmp = (
                        a.subscription?.current_period_end ?? ''
                    ).localeCompare(b.subscription?.current_period_end ?? '');
                    break;
                case 'created_at':
                default:
                    cmp = (a.created_at ?? '').localeCompare(
                        b.created_at ?? '',
                    );
                    break;
            }

            return sortDir === 'asc' ? cmp : -cmp;
        });

        return sorted;
    }, [subscribers, tableSearch, sortKey, sortDir]);

    const totalPages = Math.max(1, Math.ceil(processedSubscribers.length / perPage));
    const safePage = Math.min(page, totalPages);
    const paginatedSubscribers = useMemo(() => {
        const start = (safePage - 1) * perPage;
        return processedSubscribers.slice(start, start + perPage);
    }, [processedSubscribers, safePage, perPage]);

    const handleSortToggle = (key: SortKey) => {
        if (sortKey === key) {
            setSortDir((prev) => (prev === 'asc' ? 'desc' : 'asc'));
        } else {
            setSortKey(key);
            setSortDir(key === 'company' ? 'asc' : 'desc');
        }
        setPage(1);
    };

    const handleSelectSubscriber = (
        subscriber: SubscriberRecord,
        scrollToPanel = false,
    ) => {
        setSelectedSubscriber(subscriber);
        if (scrollToPanel) {
            document
                .getElementById('manage-subscriber-panel')
                ?.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    };

    const handleFilterSubmit = (event: FormEvent) => {
        event.preventDefault();
        router.get(
            '/admin/subscribers',
            {
                search: filterForm.data.search,
                plan: filterForm.data.plan,
                status: filterForm.data.status,
            },
            { preserveState: true, preserveScroll: true },
        );
    };

    const handleSubscriptionSubmit = (event: FormEvent) => {
        event.preventDefault();
        if (!selectedSubscriber) return;

        subscriptionForm.put(
            `/admin/subscribers/${selectedSubscriber.id}/subscription`,
            {
                preserveScroll: true,
            },
        );
    };

    const handleSuspend = (event: FormEvent) => {
        event.preventDefault();
        if (!selectedSubscriber) return;

        suspendForm.post(
            `/admin/subscribers/${selectedSubscriber.id}/suspend`,
            {
                preserveScroll: true,
            },
        );
    };

    const handleReactivate = () => {
        if (!selectedSubscriber) return;
        if (!confirm('Aktifkan kembali subscriber ini?')) return;

        router.post(
            `/admin/subscribers/${selectedSubscriber.id}/reactivate`,
            {},
            { preserveScroll: true },
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Admin Subscriber" />

            <div className="space-y-6 p-4">
                <div className="grid gap-4 md:grid-cols-4 xl:grid-cols-7">
                    <StatCard
                        label="Total Subscriber"
                        value={stats.total_subscribers}
                    />
                    <StatCard label="Aktif" value={stats.active_subscribers} />
                    <StatCard label="Trial" value={stats.trial_subscribers} />
                    <StatCard
                        label="Expired"
                        value={stats.expired_subscribers}
                    />
                    <StatCard
                        label="Suspended"
                        value={stats.suspended_subscribers}
                    />
                    <StatCard
                        label="Invoice Pending"
                        value={stats.pending_invoices}
                    />
                    <StatCard
                        label="Karyawan Diinput"
                        value={stats.total_employees}
                        subtitle={`${stats.active_employees} aktif`}
                    />
                </div>

                <Card>
                    <CardHeader>
                        <CardTitle>Filter Subscriber</CardTitle>
                        <CardDescription>
                            Cari tenant berdasarkan nama, email, perusahaan,
                            plan, atau status.
                        </CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form
                            onSubmit={handleFilterSubmit}
                            className="grid gap-3 md:grid-cols-4"
                        >
                            <div className="md:col-span-2">
                                <Label htmlFor="search">Cari</Label>
                                <div className="relative mt-1">
                                    <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                    <Input
                                        id="search"
                                        value={filterForm.data.search}
                                        onChange={(event) =>
                                            filterForm.setData(
                                                'search',
                                                event.target.value,
                                            )
                                        }
                                        className="pl-9"
                                        placeholder="Nama, email, perusahaan"
                                    />
                                </div>
                            </div>
                            <div>
                                <Label htmlFor="plan">Plan</Label>
                                <select
                                    id="plan"
                                    value={filterForm.data.plan}
                                    onChange={(event) =>
                                        filterForm.setData(
                                            'plan',
                                            event.target
                                                .value as PageProps['filters']['plan'],
                                        )
                                    }
                                    className="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                >
                                    <option value="all">Semua plan</option>
                                    <option value="free">Free Trial</option>
                                    <option value="core">Basic</option>
                                    <option value="plus">Plus</option>
                                </select>
                            </div>
                            <div>
                                <Label htmlFor="status">Status</Label>
                                <select
                                    id="status"
                                    value={filterForm.data.status}
                                    onChange={(event) =>
                                        filterForm.setData(
                                            'status',
                                            event.target
                                                .value as PageProps['filters']['status'],
                                        )
                                    }
                                    className="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                >
                                    <option value="all">Semua status</option>
                                    <option value="trial">Trial</option>
                                    <option value="active">Active</option>
                                    <option value="expired">Expired</option>
                                    <option value="cancelled">Cancelled</option>
                                    <option value="suspended">Suspended</option>
                                    <option value="none">
                                        Belum ada subscription
                                    </option>
                                </select>
                            </div>
                            <div className="flex justify-end md:col-span-4">
                                <Button type="submit">Terapkan Filter</Button>
                            </div>
                        </form>
                    </CardContent>
                </Card>

                <Card>
                    <CardHeader className="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                        <div>
                            <CardTitle>Daftar Subscriber</CardTitle>
                            <CardDescription>
                                Klik baris atau tombol Kelola untuk mengatur
                                status langganan dan melihat ringkasan akun
                                tenant.
                            </CardDescription>
                        </div>
                        <div className="flex flex-wrap items-center gap-2">
                            <div className="relative w-64">
                                <Search className="absolute top-1/2 left-3 size-4 -translate-y-1/2 text-muted-foreground" />
                                <Input
                                    value={tableSearch}
                                    onChange={(event) => {
                                        setTableSearch(event.target.value);
                                        setPage(1);
                                    }}
                                    className="h-9 pl-9"
                                    placeholder="Filter cepat di tabel..."
                                />
                            </div>
                            <div className="flex items-center gap-1.5 text-sm">
                                <span className="text-muted-foreground">
                                    Baris:
                                </span>
                                <select
                                    aria-label="Jumlah baris per halaman"
                                    value={perPage}
                                    onChange={(event) => {
                                        setPerPage(Number(event.target.value));
                                        setPage(1);
                                    }}
                                    className="h-9 rounded-md border border-input bg-transparent px-2.5 text-sm"
                                >
                                    <option value={10}>10</option>
                                    <option value={25}>25</option>
                                    <option value={50}>50</option>
                                </select>
                            </div>
                        </div>
                    </CardHeader>
                    <CardContent className="space-y-4">
                        {processedSubscribers.length === 0 ? (
                            <div className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                                Tidak ada subscriber yang cocok dengan filter
                                saat ini.
                            </div>
                        ) : (
                            <>
                                <div className="overflow-x-auto rounded-lg border">
                                    <Table>
                                        <TableHeader>
                                            <TableRow className="bg-muted/40">
                                                <TableHead className="w-12 text-center">
                                                    #
                                                </TableHead>
                                                <SortableTableHead
                                                    label="Tenant & PIC"
                                                    column="company"
                                                    activeKey={sortKey}
                                                    sortDir={sortDir}
                                                    onSort={handleSortToggle}
                                                />
                                                <SortableTableHead
                                                    label="Paket & Status"
                                                    column="status"
                                                    activeKey={sortKey}
                                                    sortDir={sortDir}
                                                    onSort={handleSortToggle}
                                                />
                                                <SortableTableHead
                                                    label="Data Karyawan"
                                                    column="employees"
                                                    activeKey={sortKey}
                                                    sortDir={sortDir}
                                                    onSort={handleSortToggle}
                                                />
                                                <SortableTableHead
                                                    label="Organisasi"
                                                    column="sub_users"
                                                    activeKey={sortKey}
                                                    sortDir={sortDir}
                                                    onSort={handleSortToggle}
                                                />
                                                <SortableTableHead
                                                    label="Periode & Tagihan"
                                                    column="period_end"
                                                    activeKey={sortKey}
                                                    sortDir={sortDir}
                                                    onSort={handleSortToggle}
                                                />
                                                <SortableTableHead
                                                    label="Terdaftar"
                                                    column="created_at"
                                                    activeKey={sortKey}
                                                    sortDir={sortDir}
                                                    onSort={handleSortToggle}
                                                />
                                                <TableHead className="text-right">
                                                    Aksi
                                                </TableHead>
                                            </TableRow>
                                        </TableHeader>
                                        <TableBody>
                                            {paginatedSubscribers.map(
                                                (subscriber, idx) => {
                                                    const isSelected =
                                                        selectedSubscriber?.id ===
                                                        subscriber.id;
                                                    const effectiveStatus =
                                                        subscriber.suspended_at
                                                            ? 'suspended'
                                                            : (subscriber
                                                                  .subscription
                                                                  ?.status ??
                                                              'none');
                                                    const billingSlot =
                                                        subscriber.subscription
                                                            ?.employee_count ??
                                                        0;
                                                    const overQuota =
                                                        billingSlot > 0 &&
                                                        subscriber.active_employees_count >
                                                            billingSlot;
                                                    const rowNumber =
                                                        (safePage - 1) *
                                                            perPage +
                                                        idx +
                                                        1;

                                                    return (
                                                        <TableRow
                                                            key={subscriber.id}
                                                            onClick={() =>
                                                                handleSelectSubscriber(
                                                                    subscriber,
                                                                )
                                                            }
                                                            className={`cursor-pointer transition-colors ${
                                                                isSelected
                                                                    ? 'bg-primary/5 hover:bg-primary/10'
                                                                    : 'hover:bg-muted/40'
                                                            }`}
                                                        >
                                                            <TableCell className="text-center font-mono text-xs text-muted-foreground">
                                                                {rowNumber}
                                                            </TableCell>
                                                            <TableCell>
                                                                <div className="space-y-0.5">
                                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                                        <p className="font-semibold">
                                                                            {subscriber.company_name ||
                                                                                subscriber.name}
                                                                        </p>
                                                                        <Badge
                                                                            variant={
                                                                                subscriber.email_verified_at
                                                                                    ? 'outline'
                                                                                    : 'secondary'
                                                                            }
                                                                            className="text-[10px]"
                                                                        >
                                                                            {subscriber.email_verified_at
                                                                                ? 'Terverifikasi'
                                                                                : 'Belum OTP'}
                                                                        </Badge>
                                                                    </div>
                                                                    <p className="text-xs text-muted-foreground">
                                                                        PIC:{' '}
                                                                        {
                                                                            subscriber.name
                                                                        }{' '}
                                                                        ·{' '}
                                                                        {
                                                                            subscriber.email
                                                                        }
                                                                    </p>
                                                                    {subscriber.phone ? (
                                                                        <p className="text-xs text-muted-foreground">
                                                                            Telp:{' '}
                                                                            {
                                                                                subscriber.phone
                                                                            }
                                                                        </p>
                                                                    ) : null}
                                                                </div>
                                                            </TableCell>
                                                            <TableCell>
                                                                <div className="space-y-1">
                                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                                        <Badge
                                                                            variant={
                                                                                subscriber.suspended_at
                                                                                    ? 'destructive'
                                                                                    : (statusBadge[
                                                                                          subscriber
                                                                                              .subscription
                                                                                              ?.status ??
                                                                                              'none'
                                                                                      ] ??
                                                                                      'outline')
                                                                            }
                                                                        >
                                                                            {
                                                                                effectiveStatus
                                                                            }
                                                                        </Badge>
                                                                        <Badge variant="outline">
                                                                            {subscriber
                                                                                .subscription
                                                                                ?.plan_name ??
                                                                                subscriber
                                                                                    .subscription
                                                                                    ?.plan_slug ??
                                                                                'free'}
                                                                        </Badge>
                                                                    </div>
                                                                    {subscriber.subscription ? (
                                                                        <p className="text-xs text-muted-foreground">
                                                                            {subscriber
                                                                                .subscription
                                                                                .days_remaining >
                                                                            0
                                                                                ? `Sisa ${subscriber.subscription.days_remaining} hari`
                                                                                : 'Masa aktif berakhir'}
                                                                        </p>
                                                                    ) : (
                                                                        <p className="text-xs text-muted-foreground">
                                                                            Belum
                                                                            berlangganan
                                                                        </p>
                                                                    )}
                                                                </div>
                                                            </TableCell>
                                                            <TableCell>
                                                                <div className="space-y-0.5 text-xs">
                                                                    <div className="flex items-center gap-1.5 font-semibold text-foreground">
                                                                        <Users className="size-3.5 text-primary" />
                                                                        <span>
                                                                            {
                                                                                subscriber.total_employees_count
                                                                            }{' '}
                                                                            diinput
                                                                        </span>
                                                                    </div>
                                                                    <p className="text-muted-foreground">
                                                                        {
                                                                            subscriber.active_employees_count
                                                                        }{' '}
                                                                        aktif
                                                                        {subscriber.inactive_employees_count >
                                                                        0
                                                                            ? ` · ${subscriber.inactive_employees_count} nonaktif/resign`
                                                                            : ''}
                                                                    </p>
                                                                    <div className="flex flex-wrap items-center gap-1.5">
                                                                        <span className="text-muted-foreground">
                                                                            Slot
                                                                            billing:{' '}
                                                                            {
                                                                                billingSlot
                                                                            }
                                                                        </span>
                                                                        {overQuota ? (
                                                                            <Badge
                                                                                variant="destructive"
                                                                                className="text-[10px]"
                                                                            >
                                                                                Melebihi
                                                                                slot
                                                                            </Badge>
                                                                        ) : null}
                                                                    </div>
                                                                </div>
                                                            </TableCell>
                                                            <TableCell className="text-xs">
                                                                <p>
                                                                    Sub-company:{' '}
                                                                    <span className="font-medium">
                                                                        {
                                                                            subscriber.sub_companies_count
                                                                        }
                                                                    </span>
                                                                </p>
                                                                <p className="text-muted-foreground">
                                                                    Sub-user:{' '}
                                                                    <span className="font-medium text-foreground">
                                                                        {
                                                                            subscriber.sub_users_count
                                                                        }
                                                                    </span>
                                                                </p>
                                                            </TableCell>
                                                            <TableCell className="text-xs">
                                                                <div className="space-y-0.5">
                                                                    <p>
                                                                        {subscriber
                                                                            .subscription
                                                                            ?.current_period_start ??
                                                                            '-'}{' '}
                                                                        s/d{' '}
                                                                        {subscriber
                                                                            .subscription
                                                                            ?.current_period_end ??
                                                                            '-'}
                                                                    </p>
                                                                    {subscriber.latest_invoice ? (
                                                                        <p className="text-muted-foreground">
                                                                            Inv:{' '}
                                                                            <span className="font-mono">
                                                                                {
                                                                                    subscriber
                                                                                        .latest_invoice
                                                                                        .invoice_number
                                                                                }
                                                                            </span>{' '}
                                                                            (
                                                                            {
                                                                                subscriber
                                                                                    .latest_invoice
                                                                                    .status
                                                                            }
                                                                            ) ·{' '}
                                                                            {money.format(
                                                                                subscriber
                                                                                    .latest_invoice
                                                                                    .amount,
                                                                            )}
                                                                        </p>
                                                                    ) : (
                                                                        <p className="text-muted-foreground">
                                                                            Belum
                                                                            ada
                                                                            invoice
                                                                        </p>
                                                                    )}
                                                                    {subscriber.paid_invoices_count >
                                                                    0 ? (
                                                                        <p className="font-medium text-emerald-700 dark:text-emerald-400">
                                                                            Lunas:{' '}
                                                                            {money.format(
                                                                                subscriber.total_paid_amount,
                                                                            )}{' '}
                                                                            (
                                                                            {
                                                                                subscriber.paid_invoices_count
                                                                            }
                                                                            x)
                                                                        </p>
                                                                    ) : null}
                                                                </div>
                                                            </TableCell>
                                                            <TableCell className="text-xs whitespace-nowrap text-muted-foreground">
                                                                {formatDeviceDateTime(
                                                                    subscriber.created_at,
                                                                )}
                                                            </TableCell>
                                                            <TableCell className="text-right">
                                                                <Button
                                                                    type="button"
                                                                    size="sm"
                                                                    variant={
                                                                        isSelected
                                                                            ? 'default'
                                                                            : 'outline'
                                                                    }
                                                                    onClick={(
                                                                        event,
                                                                    ) => {
                                                                        event.stopPropagation();
                                                                        handleSelectSubscriber(
                                                                            subscriber,
                                                                            true,
                                                                        );
                                                                    }}
                                                                >
                                                                    <SlidersHorizontal className="mr-1.5 size-3.5" />
                                                                    {isSelected
                                                                        ? 'Dipilih'
                                                                        : 'Kelola'}
                                                                </Button>
                                                            </TableCell>
                                                        </TableRow>
                                                    );
                                                },
                                            )}
                                        </TableBody>
                                    </Table>
                                </div>

                                <div className="flex flex-wrap items-center justify-between gap-3 text-sm text-muted-foreground">
                                    <span>
                                        Menampilkan{' '}
                                        {(safePage - 1) * perPage + 1}–
                                        {Math.min(
                                            safePage * perPage,
                                            processedSubscribers.length,
                                        )}{' '}
                                        dari {processedSubscribers.length}{' '}
                                        subscriber
                                    </span>
                                    <div className="flex items-center gap-2">
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            disabled={safePage <= 1}
                                            onClick={() =>
                                                setPage((prev) =>
                                                    Math.max(1, prev - 1),
                                                )
                                            }
                                        >
                                            <ChevronLeft className="mr-1 size-4" />
                                            Sebelumnya
                                        </Button>
                                        <span className="px-2 text-xs font-medium text-foreground">
                                            Hal {safePage} / {totalPages}
                                        </span>
                                        <Button
                                            type="button"
                                            size="sm"
                                            variant="outline"
                                            disabled={safePage >= totalPages}
                                            onClick={() =>
                                                setPage((prev) =>
                                                    Math.min(
                                                        totalPages,
                                                        prev + 1,
                                                    ),
                                                )
                                            }
                                        >
                                            Berikutnya
                                            <ChevronRight className="ml-1 size-4" />
                                        </Button>
                                    </div>
                                </div>
                            </>
                        )}
                    </CardContent>
                </Card>

                <div className="grid gap-6 xl:grid-cols-2">
                    <Card id="manage-subscriber-panel">
                        <CardHeader>
                            <CardTitle>Kelola Subscription</CardTitle>
                            <CardDescription>
                                Update plan, status, dan periode subscription
                                subscriber terpilih.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            {!selectedSubscriber ? (
                                <div className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                                    Pilih subscriber pada tabel di atas terlebih
                                    dahulu.
                                </div>
                            ) : (
                                <div className="space-y-4">
                                    <div className="rounded-lg border bg-muted/30 p-4 text-sm">
                                        <p className="font-semibold">
                                            {selectedSubscriber.company_name ||
                                                selectedSubscriber.name}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {selectedSubscriber.name} ·{' '}
                                            {selectedSubscriber.email}
                                            {selectedSubscriber.phone
                                                ? ` · ${selectedSubscriber.phone}`
                                                : ''}
                                        </p>
                                        <div className="mt-3 grid gap-2 text-xs text-muted-foreground sm:grid-cols-2">
                                            <p>
                                                Karyawan diinput:{' '}
                                                <span className="font-semibold text-foreground">
                                                    {
                                                        selectedSubscriber.total_employees_count
                                                    }
                                                </span>{' '}
                                                (
                                                {
                                                    selectedSubscriber.active_employees_count
                                                }{' '}
                                                aktif
                                                {selectedSubscriber.inactive_employees_count >
                                                0
                                                    ? `, ${selectedSubscriber.inactive_employees_count} nonaktif`
                                                    : ''}
                                                )
                                            </p>
                                            <p>
                                                Slot billing:{' '}
                                                <span className="font-semibold text-foreground">
                                                    {selectedSubscriber
                                                        .subscription
                                                        ?.employee_count ?? 0}
                                                </span>
                                            </p>
                                            <p>
                                                Organisasi:{' '}
                                                <span className="font-semibold text-foreground">
                                                    {
                                                        selectedSubscriber.sub_companies_count
                                                    }{' '}
                                                    unit ·{' '}
                                                    {
                                                        selectedSubscriber.sub_users_count
                                                    }{' '}
                                                    sub-user
                                                </span>
                                            </p>
                                            <p>
                                                Total lunas:{' '}
                                                <span className="font-semibold text-foreground">
                                                    {money.format(
                                                        selectedSubscriber.total_paid_amount,
                                                    )}{' '}
                                                    (
                                                    {
                                                        selectedSubscriber.paid_invoices_count
                                                    }
                                                    x)
                                                </span>
                                            </p>
                                        </div>
                                        {selectedSubscriber.suspended_at ? (
                                            <div className="mt-3 rounded-md border border-destructive/30 bg-destructive/5 p-3 text-destructive">
                                                <p className="font-medium">
                                                    Subscriber suspended
                                                </p>
                                                <p className="mt-1">
                                                    Sejak:{' '}
                                                    {formatDeviceDateTime(
                                                        selectedSubscriber.suspended_at,
                                                    )}
                                                </p>
                                                <p className="mt-1">
                                                    {selectedSubscriber.suspension_reason ||
                                                        'Tidak ada alasan tercatat.'}
                                                </p>
                                            </div>
                                        ) : null}
                                    </div>

                                    <form
                                        onSubmit={handleSubscriptionSubmit}
                                        className="space-y-4"
                                    >
                                        <div className="grid gap-4 md:grid-cols-2">
                                            <div>
                                                <Label htmlFor="plan_slug">
                                                    Plan
                                                </Label>
                                                <select
                                                    id="plan_slug"
                                                    value={
                                                        subscriptionForm.data
                                                            .plan_slug
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'plan_slug',
                                                            event.target
                                                                .value as
                                                                | 'free'
                                                                | 'core'
                                                                | 'plus',
                                                        )
                                                    }
                                                    className="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                                >
                                                    {plans.map((plan) => (
                                                        <option
                                                            key={plan.slug}
                                                            value={plan.slug}
                                                        >
                                                            {plan.name} (
                                                            {money.format(
                                                                plan.price_per_employee,
                                                            )}
                                                            )
                                                        </option>
                                                    ))}
                                                </select>
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .plan_slug
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <Label htmlFor="status_value">
                                                    Status
                                                </Label>
                                                <select
                                                    id="status_value"
                                                    value={
                                                        subscriptionForm.data
                                                            .status
                                                    }
                                                    onChange={(event) => {
                                                        const newStatus = event.target.value as
                                                            | 'trial'
                                                            | 'active'
                                                            | 'expired'
                                                            | 'cancelled';

                                                        const todayStr = new Date().toISOString().slice(0, 10);
                                                        const nextMonth = new Date();
                                                        nextMonth.setMonth(nextMonth.getMonth() + 1);
                                                        const nextMonthStr = nextMonth.toISOString().slice(0, 10);

                                                        // If changing from expired/cancelled to active/trial and end date is expired, auto-extend period end
                                                        const isPastEnd = !subscriptionForm.data.current_period_end || subscriptionForm.data.current_period_end < todayStr;

                                                        if ((newStatus === 'active' || newStatus === 'trial') && isPastEnd) {
                                                            subscriptionForm.setData((prev) => ({
                                                                ...prev,
                                                                status: newStatus,
                                                                current_period_start: prev.current_period_start || todayStr,
                                                                current_period_end: nextMonthStr,
                                                                trial_ends_at: newStatus === 'trial' ? (prev.trial_ends_at || nextMonthStr) : prev.trial_ends_at,
                                                            }));
                                                        } else {
                                                            subscriptionForm.setData('status', newStatus);
                                                        }
                                                    }}
                                                    className="mt-1 flex h-9 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm"
                                                >
                                                    <option value="trial">
                                                        Trial
                                                    </option>
                                                    <option value="active">
                                                        Active
                                                    </option>
                                                    <option value="expired">
                                                        Expired
                                                    </option>
                                                    <option value="cancelled">
                                                        Cancelled
                                                    </option>
                                                </select>
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .status
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <Label htmlFor="employee_count">
                                                    Jumlah karyawan billing
                                                </Label>
                                                <Input
                                                    id="employee_count"
                                                    type="number"
                                                    min={0}
                                                    value={
                                                        subscriptionForm.data
                                                            .employee_count
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'employee_count',
                                                            Number(
                                                                event.target
                                                                    .value,
                                                            ),
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .employee_count
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <Label htmlFor="trial_ends_at">
                                                    Trial ends at
                                                </Label>
                                                <Input
                                                    id="trial_ends_at"
                                                    type="date"
                                                    value={
                                                        subscriptionForm.data
                                                            .trial_ends_at
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'trial_ends_at',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .trial_ends_at
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <Label htmlFor="current_period_start">
                                                    Periode mulai
                                                </Label>
                                                <Input
                                                    id="current_period_start"
                                                    type="date"
                                                    value={
                                                        subscriptionForm.data
                                                            .current_period_start
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'current_period_start',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .current_period_start
                                                    }
                                                />
                                            </div>
                                            <div>
                                                <Label htmlFor="current_period_end">
                                                    Periode berakhir
                                                </Label>
                                                <Input
                                                    id="current_period_end"
                                                    type="date"
                                                    value={
                                                        subscriptionForm.data
                                                            .current_period_end
                                                    }
                                                    onChange={(event) =>
                                                        subscriptionForm.setData(
                                                            'current_period_end',
                                                            event.target.value,
                                                        )
                                                    }
                                                />
                                                <InputError
                                                    message={
                                                        subscriptionForm.errors
                                                            .current_period_end
                                                    }
                                                />
                                            </div>
                                        </div>

                                        <Button
                                            type="submit"
                                            disabled={
                                                subscriptionForm.processing
                                            }
                                        >
                                            Simpan Subscription
                                        </Button>
                                    </form>

                                    <div className="border-t pt-4">
                                        {selectedSubscriber.suspended_at ? (
                                            <Button
                                                type="button"
                                                variant="outline"
                                                onClick={handleReactivate}
                                            >
                                                <RotateCcw className="mr-2 size-4" />
                                                Reactivate Subscriber
                                            </Button>
                                        ) : (
                                            <form
                                                onSubmit={handleSuspend}
                                                className="space-y-3"
                                            >
                                                <div>
                                                    <Label htmlFor="suspension_reason">
                                                        Alasan suspend
                                                    </Label>
                                                    <textarea
                                                        id="suspension_reason"
                                                        value={
                                                            suspendForm.data
                                                                .reason
                                                        }
                                                        onChange={(event) =>
                                                            suspendForm.setData(
                                                                'reason',
                                                                event.target
                                                                    .value,
                                                            )
                                                        }
                                                        className="mt-1 min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                                        placeholder="Contoh: pembayaran tertunda lebih dari 14 hari"
                                                    />
                                                    <InputError
                                                        message={
                                                            suspendForm.errors
                                                                .reason
                                                        }
                                                    />
                                                </div>
                                                <Button
                                                    type="submit"
                                                    variant="destructive"
                                                    disabled={
                                                        suspendForm.processing
                                                    }
                                                >
                                                    <Ban className="mr-2 size-4" />
                                                    Suspend Subscriber
                                                </Button>
                                            </form>
                                        )}
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Invoice Pending</CardTitle>
                            <CardDescription>
                                Approve invoice untuk mengaktifkan subscription,
                                atau batalkan jika pembayaran tidak valid.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {pendingInvoices.length === 0 ? (
                                <div className="rounded-lg border border-dashed p-6 text-sm text-muted-foreground">
                                    Tidak ada invoice pending saat ini.
                                </div>
                            ) : (
                                pendingInvoices.map((invoice) => (
                                    <div
                                        key={invoice.id}
                                        className="rounded-xl border p-4"
                                    >
                                        <div className="flex flex-wrap items-start justify-between gap-4">
                                            <div>
                                                <p className="font-semibold">
                                                    {invoice.invoice_number}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    {invoice.company_name ||
                                                        invoice.subscriber_name}{' '}
                                                    · {invoice.subscriber_email}
                                                </p>
                                                <p className="mt-2 text-sm text-muted-foreground">
                                                    {invoice.plan_slug.toUpperCase()}{' '}
                                                    · {invoice.employee_count}{' '}
                                                    karyawan ·{' '}
                                                    {money.format(
                                                        invoice.amount,
                                                    )}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    Due date:{' '}
                                                    {invoice.due_date ?? '-'}
                                                </p>
                                                <p className="text-sm text-muted-foreground">
                                                    Dibuat:{' '}
                                                    {formatDeviceDateTime(
                                                        invoice.created_at,
                                                    )}
                                                </p>
                                            </div>
                                            <div className="flex flex-wrap gap-2">
                                                {invoice.payment_proof ? (
                                                    <Button
                                                        variant="outline"
                                                        asChild
                                                    >
                                                        <a
                                                            href={
                                                                invoice.payment_proof
                                                            }
                                                            target="_blank"
                                                            rel="noopener noreferrer"
                                                        >
                                                            <CreditCard className="mr-2 size-4" />
                                                            Lihat Bukti
                                                        </a>
                                                    </Button>
                                                ) : null}
                                                <Button
                                                    onClick={() =>
                                                        router.post(
                                                            `/admin/subscribers/invoices/${invoice.id}/approve`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <CheckCircle2 className="mr-2 size-4" />
                                                    Approve
                                                </Button>
                                                <Button
                                                    variant="destructive"
                                                    onClick={() =>
                                                        router.post(
                                                            `/admin/subscribers/invoices/${invoice.id}/cancel`,
                                                            {},
                                                            {
                                                                preserveScroll: true,
                                                            },
                                                        )
                                                    }
                                                >
                                                    <XCircle className="mr-2 size-4" />
                                                    Cancel
                                                </Button>
                                            </div>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}

function SortableTableHead({
    label,
    column,
    activeKey,
    sortDir,
    onSort,
}: {
    label: string;
    column: SortKey;
    activeKey: SortKey;
    sortDir: 'asc' | 'desc';
    onSort: (key: SortKey) => void;
}) {
    const isActive = activeKey === column;

    return (
        <TableHead>
            <button
                type="button"
                onClick={() => onSort(column)}
                className="inline-flex items-center gap-1 font-medium text-foreground hover:text-primary"
            >
                <span>{label}</span>
                {isActive ? (
                    sortDir === 'asc' ? (
                        <ArrowUp className="size-3.5" />
                    ) : (
                        <ArrowDown className="size-3.5" />
                    )
                ) : (
                    <ArrowUpDown className="size-3.5 text-muted-foreground" />
                )}
            </button>
        </TableHead>
    );
}

function StatCard({
    label,
    value,
    subtitle,
}: {
    label: string;
    value: number;
    subtitle?: string;
}) {
    return (
        <Card>
            <CardContent className="pt-6">
                <p className="text-sm text-muted-foreground">{label}</p>
                <div className="mt-2 flex items-center gap-2">
                    <ShieldCheck className="size-4 text-primary" />
                    <p className="text-2xl font-semibold">{value}</p>
                </div>
                {subtitle ? (
                    <p className="mt-1 text-xs text-muted-foreground">
                        {subtitle}
                    </p>
                ) : null}
            </CardContent>
        </Card>
    );
}
