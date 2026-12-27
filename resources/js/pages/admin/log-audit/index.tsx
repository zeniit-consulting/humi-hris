import { Head, Link, router } from '@inertiajs/react';
import {
    AlertTriangle,
    Eye,
    Search,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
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
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type ErrorAuditLogRow = {
    id: number;
    level: string;
    source: string;
    exception_class: string | null;
    message: string;
    file: string | null;
    line: number | null;
    url: string | null;
    http_method: string | null;
    status_code: number | null;
    user: { id: number; name: string; email: string } | null;
    owner: { id: number; name: string; email: string } | null;
    ip_address: string | null;
    user_agent: string | null;
    context: Record<string, unknown> | null;
    stack_trace: string | null;
    created_at: string | null;
};

type PaginationLink = {
    url: string | null;
    label: string;
    active: boolean;
};

type PaginatedLogs = {
    data: ErrorAuditLogRow[];
    links: PaginationLink[];
    current_page: number;
    last_page: number;
    total: number;
    from: number | null;
    to: number | null;
};

type Props = {
    logs: PaginatedLogs;
    filters: {
        search: string;
        level: string;
        source: string;
        date_from: string;
        date_to: string;
    };
    levels: string[];
    sources: string[];
};

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Log Audit',
        href: '/admin/log-audit',
    },
];

function formatDateTime(value: string | null): string {
    if (!value) {
        return '-';
    }

    const date = new Date(value);
    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return date.toLocaleString('id-ID', {
        year: 'numeric',
        month: 'short',
        day: '2-digit',
        hour: '2-digit',
        minute: '2-digit',
        second: '2-digit',
    });
}

function levelBadgeVariant(level: string): 'destructive' | 'secondary' | 'outline' {
    const normalized = level.toLowerCase();
    if (['error', 'critical', 'alert', 'emergency'].includes(normalized)) {
        return 'destructive';
    }
    if (['warning', 'notice'].includes(normalized)) {
        return 'secondary';
    }
    return 'outline';
}

export default function AdminLogAuditIndex({
    logs,
    filters,
    levels,
    sources,
}: Props) {
    const [search, setSearch] = useState(filters.search ?? '');
    const [level, setLevel] = useState(filters.level ?? '');
    const [source, setSource] = useState(filters.source ?? '');
    const [dateFrom, setDateFrom] = useState(filters.date_from ?? '');
    const [dateTo, setDateTo] = useState(filters.date_to ?? '');
    const [selectedLog, setSelectedLog] = useState<ErrorAuditLogRow | null>(null);

    const applyFilters = () => {
        router.get(
            '/admin/log-audit',
            {
                search: search || undefined,
                level: level || undefined,
                source: source || undefined,
                date_from: dateFrom || undefined,
                date_to: dateTo || undefined,
            },
            {
                preserveState: true,
                replace: true,
            },
        );
    };

    const resetFilters = () => {
        setSearch('');
        setLevel('');
        setSource('');
        setDateFrom('');
        setDateTo('');
        router.get('/admin/log-audit', {}, { replace: true });
    };

    const handleDelete = (log: ErrorAuditLogRow) => {
        if (!window.confirm(`Hapus log error #${log.id}?`)) {
            return;
        }

        router.delete(`/admin/log-audit/${log.id}`, {
            preserveScroll: true,
            onSuccess: () => {
                if (selectedLog?.id === log.id) {
                    setSelectedLog(null);
                }
            },
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Log Audit Error" />

            <div className="flex flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-col gap-1">
                    <div className="flex items-center gap-2">
                        <AlertTriangle className="h-5 w-5 text-destructive" />
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Log Audit Error
                        </h1>
                    </div>
                    <p className="text-sm text-muted-foreground">
                        Riwayat error dan exception aplikasi yang tercatat otomatis di database.
                    </p>
                </div>

                <Card>
                    <CardHeader className="pb-4">
                        <CardTitle className="text-base">Filter Log</CardTitle>
                    </CardHeader>
                    <CardContent>
                        <div className="grid gap-4 md:grid-cols-5">
                            <div className="grid gap-1.5 md:col-span-2">
                                <Label htmlFor="log-search">Pencarian</Label>
                                <div className="relative">
                                    <Search className="pointer-events-none absolute top-2.5 left-2.5 h-4 w-4 text-muted-foreground" />
                                    <Input
                                        id="log-search"
                                        className="pl-8"
                                        placeholder="Cari pesan, class exception, file, atau URL..."
                                        value={search}
                                        onChange={(e) => setSearch(e.target.value)}
                                        onKeyDown={(e) => {
                                            if (e.key === 'Enter') {
                                                applyFilters();
                                            }
                                        }}
                                    />
                                </div>
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="log-level">Level</Label>
                                <Select
                                    value={level || '__all__'}
                                    onValueChange={(value) =>
                                        setLevel(value === '__all__' ? '' : value)
                                    }
                                >
                                    <SelectTrigger id="log-level">
                                        <SelectValue placeholder="Semua level" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__all__">
                                            Semua level
                                        </SelectItem>
                                        {levels.map((item) => (
                                            <SelectItem key={item} value={item}>
                                                {item}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid gap-1.5">
                                <Label htmlFor="log-source">Source</Label>
                                <Select
                                    value={source || '__all__'}
                                    onValueChange={(value) =>
                                        setSource(value === '__all__' ? '' : value)
                                    }
                                >
                                    <SelectTrigger id="log-source">
                                        <SelectValue placeholder="Semua source" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="__all__">
                                            Semua source
                                        </SelectItem>
                                        {sources.map((item) => (
                                            <SelectItem key={item} value={item}>
                                                {item}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>

                            <div className="grid grid-cols-2 gap-2">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="log-date-from">Dari</Label>
                                    <Input
                                        id="log-date-from"
                                        type="date"
                                        value={dateFrom}
                                        onChange={(e) => setDateFrom(e.target.value)}
                                    />
                                </div>
                                <div className="grid gap-1.5">
                                    <Label htmlFor="log-date-to">Sampai</Label>
                                    <Input
                                        id="log-date-to"
                                        type="date"
                                        value={dateTo}
                                        onChange={(e) => setDateTo(e.target.value)}
                                    />
                                </div>
                            </div>
                        </div>

                        <div className="mt-4 flex flex-wrap items-center gap-2">
                            <Button type="button" onClick={applyFilters}>
                                Terapkan Filter
                            </Button>
                            <Button
                                type="button"
                                variant="outline"
                                onClick={resetFilters}
                            >
                                Reset
                            </Button>
                            <span className="ml-auto text-xs text-muted-foreground">
                                Total: {logs.total} log
                            </span>
                        </div>
                    </CardContent>
                </Card>

                <Card>
                    <CardContent className="p-0">
                        <div className="overflow-x-auto">
                            <table className="w-full text-sm">
                                <thead>
                                    <tr className="border-b bg-muted/40 text-left text-xs font-medium text-muted-foreground">
                                        <th className="px-4 py-3">Waktu</th>
                                        <th className="px-4 py-3">Level</th>
                                        <th className="px-4 py-3">Source</th>
                                        <th className="px-4 py-3">Pesan / Exception</th>
                                        <th className="px-4 py-3">User / Owner</th>
                                        <th className="px-4 py-3 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {logs.data.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="px-4 py-10 text-center text-muted-foreground"
                                            >
                                                Belum ada log error yang sesuai filter.
                                            </td>
                                        </tr>
                                    ) : (
                                        logs.data.map((log) => (
                                            <tr
                                                key={log.id}
                                                className="border-b last:border-b-0 hover:bg-muted/30"
                                            >
                                                <td className="px-4 py-3 whitespace-nowrap text-xs text-muted-foreground">
                                                    {formatDateTime(log.created_at)}
                                                </td>
                                                <td className="px-4 py-3 whitespace-nowrap">
                                                    <Badge variant={levelBadgeVariant(log.level)}>
                                                        {log.level}
                                                    </Badge>
                                                </td>
                                                <td className="px-4 py-3 whitespace-nowrap">
                                                    <Badge variant="outline">
                                                        {log.source}
                                                    </Badge>
                                                </td>
                                                <td className="max-w-md px-4 py-3">
                                                    <div className="truncate font-medium">
                                                        {log.message}
                                                    </div>
                                                    <div className="truncate text-xs text-muted-foreground">
                                                        {log.exception_class ?? '-'}
                                                        {log.file
                                                            ? ` • ${log.file}${log.line ? `:${log.line}` : ''}`
                                                            : ''}
                                                    </div>
                                                </td>
                                                <td className="px-4 py-3 text-xs">
                                                    <div>{log.user?.name ?? '-'}</div>
                                                    {log.owner && (
                                                        <div className="text-muted-foreground">
                                                            Owner: {log.owner.name}
                                                        </div>
                                                    )}
                                                </td>
                                                <td className="px-4 py-3 text-right whitespace-nowrap">
                                                    <div className="inline-flex items-center gap-1">
                                                        <Button
                                                            type="button"
                                                            size="sm"
                                                            variant="outline"
                                                            onClick={() => setSelectedLog(log)}
                                                        >
                                                            <Eye className="mr-1 h-3.5 w-3.5" />
                                                            Detail
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            className="text-destructive hover:bg-destructive/10 hover:text-destructive"
                                                            onClick={() => handleDelete(log)}
                                                            title="Hapus log"
                                                        >
                                                            <Trash2 className="h-4 w-4" />
                                                        </Button>
                                                    </div>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </div>
                    </CardContent>
                </Card>

                {logs.last_page > 1 && (
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <p className="text-xs text-muted-foreground">
                            Menampilkan {logs.from ?? 0}–{logs.to ?? 0} dari {logs.total} data
                        </p>
                        <div className="flex flex-wrap items-center gap-1">
                            {logs.links.map((link, idx) =>
                                link.url ? (
                                    <Button
                                        key={`${link.label}-${idx}`}
                                        asChild
                                        size="sm"
                                        variant={link.active ? 'default' : 'outline'}
                                    >
                                        <Link
                                            href={link.url}
                                            preserveScroll
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    </Button>
                                ) : (
                                    <Button
                                        key={`${link.label}-${idx}`}
                                        size="sm"
                                        variant="outline"
                                        disabled
                                    >
                                        <span
                                            dangerouslySetInnerHTML={{
                                                __html: link.label,
                                            }}
                                        />
                                    </Button>
                                ),
                            )}
                        </div>
                    </div>
                )}
            </div>

            <Dialog
                open={selectedLog !== null}
                onOpenChange={(open) => {
                    if (!open) {
                        setSelectedLog(null);
                    }
                }}
            >
                <DialogContent className="max-h-[85vh] max-w-3xl overflow-y-auto">
                    <DialogHeader>
                        <DialogTitle className="flex items-center gap-2">
                            <span>Detail Log Error #{selectedLog?.id}</span>
                            {selectedLog && (
                                <Badge variant={levelBadgeVariant(selectedLog.level)}>
                                    {selectedLog.level}
                                </Badge>
                            )}
                            {selectedLog && (
                                <Badge variant="outline">
                                    {selectedLog.source}
                                </Badge>
                            )}
                        </DialogTitle>
                        <DialogDescription>
                            {formatDateTime(selectedLog?.created_at ?? null)}
                            {selectedLog?.exception_class
                                ? ` • ${selectedLog.exception_class}`
                                : ''}
                        </DialogDescription>
                    </DialogHeader>

                    {selectedLog && (
                        <div className="space-y-4 text-sm">
                            <div>
                                <div className="mb-1 text-xs font-medium text-muted-foreground">
                                    Pesan Error
                                </div>
                                <pre className="rounded-md border bg-muted/50 p-3 text-xs whitespace-pre-wrap break-words">
                                    {selectedLog.message}
                                </pre>
                            </div>

                            <div className="grid gap-3 sm:grid-cols-2">
                                <div>
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        Request URL
                                    </div>
                                    <div className="rounded-md border bg-muted/30 p-2 text-xs break-all">
                                        {selectedLog.http_method
                                            ? `${selectedLog.http_method} `
                                            : ''}
                                        {selectedLog.url ?? '-'}
                                    </div>
                                </div>
                                <div>
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        Lokasi File
                                    </div>
                                    <div className="rounded-md border bg-muted/30 p-2 text-xs break-all">
                                        {selectedLog.file ?? '-'}
                                        {selectedLog.line ? `:${selectedLog.line}` : ''}
                                    </div>
                                </div>
                                <div>
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        User / Owner
                                    </div>
                                    <div className="rounded-md border bg-muted/30 p-2 text-xs">
                                        User: {selectedLog.user ? `${selectedLog.user.name} (${selectedLog.user.email})` : '-'}
                                        <br />
                                        Owner: {selectedLog.owner ? `${selectedLog.owner.name} (${selectedLog.owner.email})` : '-'}
                                    </div>
                                </div>
                                <div>
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        Client / Status
                                    </div>
                                    <div className="rounded-md border bg-muted/30 p-2 text-xs">
                                        IP: {selectedLog.ip_address ?? '-'}
                                        <br />
                                        Status: {selectedLog.status_code ?? '-'}
                                    </div>
                                </div>
                            </div>

                            {selectedLog.context && (
                                <div>
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        Context JSON
                                    </div>
                                    <pre className="max-h-56 overflow-auto rounded-md border bg-muted/50 p-3 text-xs">
                                        {JSON.stringify(selectedLog.context, null, 2)}
                                    </pre>
                                </div>
                            )}

                            {selectedLog.stack_trace && (
                                <div>
                                    <div className="mb-1 text-xs font-medium text-muted-foreground">
                                        Stack Trace
                                    </div>
                                    <pre className="max-h-72 overflow-auto rounded-md border bg-muted/50 p-3 text-[11px] whitespace-pre-wrap break-all">
                                        {selectedLog.stack_trace}
                                    </pre>
                                </div>
                            )}
                        </div>
                    )}

                    <DialogFooter className="gap-2">
                        {selectedLog && (
                            <Button
                                type="button"
                                variant="destructive"
                                onClick={() => handleDelete(selectedLog)}
                            >
                                <Trash2 className="mr-1.5 h-4 w-4" />
                                Hapus Log
                            </Button>
                        )}
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() => setSelectedLog(null)}
                        >
                            Tutup
                        </Button>
                    </DialogFooter>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
