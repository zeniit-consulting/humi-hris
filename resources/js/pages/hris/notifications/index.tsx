import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import Dropzone from 'dropzone';
import {
    BellRing,
    FileText,
    Filter,
    Pencil,
    Plus,
    Trash2,
    UploadCloud,
    X,
} from 'lucide-react';
import type { FormEvent } from 'react';
import { useEffect, useRef, useState } from 'react';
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
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { SimplePagination } from '@/components/ui/simple-pagination';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

type Paginator<T> = {
    data: T[];
    links: Array<{ url: string | null; label: string; active: boolean }>;
    from: number | null;
    to: number | null;
    total: number;
};

type NotificationRow = {
    id: number;
    title: string;
    message: string;
    audience: string;
    channel: string;
    status: string;
    publish_at: string | null;
    expires_at: string | null;
    attachment_name: string | null;
    attachment_url: string | null;
};

type NotificationForm = {
    title: string;
    message: string;
    audience: string;
    channel: string;
    status: string;
    publish_at: string;
    expires_at: string;
    attachment: File | null;
};

type PageProps = {
    registeredRecipients: { id: number; name: string }[];
    notifications: Paginator<NotificationRow>;
    filters: { status: string; audience: string };
    statusOptions: string[];
    audienceOptions: string[];
    channelOptions: string[];
    stats: { published: number; draft: number };
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Notifikasi', href: '/hris/notifications' },
];

const defaultForm: NotificationForm = {
    title: '',
    message: '',
    audience: 'all',
    channel: 'portal',
    status: 'draft',
    publish_at: '',
    expires_at: '',
    attachment: null,
};

export default function NotificationIndex() {
    const {
        notifications,
        filters,
        statusOptions,
        audienceOptions,
        channelOptions,
        stats,
        registeredRecipients,
    } = usePage<PageProps>().props;
    const [notificationDialogOpen, setNotificationDialogOpen] = useState(false);
    const [editing, setEditing] = useState<NotificationRow | null>(null);
    const [filterState, setFilterState] = useState(filters);
    const form = useForm<NotificationForm>(defaultForm);
    const customForm = useForm({ title: '', message: '', recipient_ids: [] as number[] });
    const [recipientSearch, setRecipientSearch] = useState('');
    const visibleRecipients = registeredRecipients.filter((recipient) => recipient.name.toLowerCase().includes(recipientSearch.toLowerCase()));

    const resetForm = () => {
        form.reset();
        form.clearErrors();
        setEditing(null);
    };

    const submit = (event: FormEvent) => {
        event.preventDefault();

        const options = {
            preserveScroll: true,
            forceFormData: true,
            onSuccess: () => {
                resetForm();
                setNotificationDialogOpen(false);
            },
        };

        form.transform((data) =>
            editing ? { ...data, _method: 'put' } : data,
        );
        form.post(
            editing
                ? `/hris/notifications/${editing.id}`
                : '/hris/notifications',
            options,
        );
    };

    const startEdit = (row: NotificationRow) => {
        setNotificationDialogOpen(true);
        setEditing(row);
        form.setData({
            title: row.title,
            message: row.message,
            audience: row.audience,
            channel: row.channel,
            status: row.status,
            publish_at: row.publish_at ?? '',
            expires_at: row.expires_at ?? '',
            attachment: null,
        });
    };

    const applyFilters = () => {
        router.get('/hris/notifications', filterState, {
            preserveState: true,
            preserveScroll: true,
        });
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Notifikasi" />
            <div className="flex h-full flex-1 flex-col gap-4 p-4">
                <Card>
                    <CardHeader>
                        <CardTitle>Kirim Notifikasi Khusus</CardTitle>
                        <CardDescription>Pesan masuk ke notifikasi HSS penerima. Push dikirim ke perangkat yang telah mengaktifkan notifikasi.</CardDescription>
                    </CardHeader>
                    <CardContent>
                        <form className="grid gap-4 md:grid-cols-2" onSubmit={(event) => {
                            event.preventDefault();
                            customForm.post('/hris/notifications/send-custom', { preserveScroll: true, onSuccess: () => customForm.reset() });
                        }}>
                            <div className="space-y-4">
                                <div className="grid gap-2"><Label htmlFor="custom-title">Judul notifikasi</Label><Input id="custom-title" required maxLength={150} value={customForm.data.title} onChange={(event) => customForm.setData('title', event.target.value)} /><InputError message={customForm.errors.title} /></div>
                                <div className="grid gap-2"><Label htmlFor="custom-message">Isi notifikasi</Label><textarea id="custom-message" required maxLength={2000} rows={5} className="w-full rounded-md border bg-background p-3 text-sm focus-visible:outline-2 focus-visible:outline-ring" value={customForm.data.message} onChange={(event) => customForm.setData('message', event.target.value)} /><InputError message={customForm.errors.message} /></div>
                            </div>
                            <div className="space-y-3">
                                <Label htmlFor="recipient-search">Penerima ({customForm.data.recipient_ids.length} dipilih)</Label>
                                <Input id="recipient-search" placeholder="Cari nama karyawan" value={recipientSearch} onChange={(event) => setRecipientSearch(event.target.value)} />
                                <Button type="button" variant="outline" onClick={() => customForm.setData('recipient_ids', Array.from(new Set([...customForm.data.recipient_ids, ...visibleRecipients.map((recipient) => recipient.id)])))}>Pilih semua hasil pencarian</Button>
                                <div className="max-h-60 overflow-y-auto rounded-md border p-2">
                                    {visibleRecipients.length === 0 && <p className="p-3 text-sm text-muted-foreground">Tidak ada akun karyawan terdaftar yang sesuai.</p>}
                                    {visibleRecipients.map((recipient) => <label key={recipient.id} className="flex min-h-11 cursor-pointer items-center gap-3 px-2 text-sm"><input type="checkbox" checked={customForm.data.recipient_ids.includes(recipient.id)} onChange={(event) => customForm.setData('recipient_ids', event.target.checked ? [...customForm.data.recipient_ids, recipient.id] : customForm.data.recipient_ids.filter((id) => id !== recipient.id))} />{recipient.name}</label>)}
                                </div>
                                <InputError message={customForm.errors.recipient_ids} />
                            </div>
                            <div className="flex justify-end md:col-span-2"><Button type="submit" disabled={customForm.processing || !customForm.data.recipient_ids.length}>{customForm.processing ? 'Mengirim...' : 'Kirim ke penerima terpilih'}</Button></div>
                        </form>
                    </CardContent>
                </Card>
                <div className="flex flex-col gap-3 md:flex-row md:items-center md:justify-between">
                    <div>
                        <p className="text-sm font-medium text-muted-foreground">
                            HRIS
                        </p>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Notifikasi
                        </h1>
                    </div>
                    <div className="grid grid-cols-2 gap-2 text-sm">
                        <div className="rounded-lg border px-4 py-2">
                            <p className="text-muted-foreground">Published</p>
                            <p className="text-xl font-semibold">
                                {stats.published}
                            </p>
                        </div>
                        <div className="rounded-lg border px-4 py-2">
                            <p className="text-muted-foreground">Draft</p>
                            <p className="text-xl font-semibold">
                                {stats.draft}
                            </p>
                        </div>
                    </div>
                    <Button
                        type="button"
                        onClick={() => {
                            resetForm();
                            setNotificationDialogOpen(true);
                        }}
                    >
                        <Plus className="size-4" />
                        Buat notifikasi
                    </Button>
                </div>

                <div className="grid gap-4">
                    <Card>
                        <CardHeader className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div>
                                <CardTitle className="flex items-center gap-2">
                                    <BellRing className="size-4" />
                                    Daftar notifikasi
                                </CardTitle>
                                <CardDescription>
                                    Kelola pengumuman dan pesan notifikasi.
                                </CardDescription>
                            </div>
                            <SimplePagination data={notifications} />
                        </CardHeader>
                        <CardContent className="grid gap-4">
                            <div className="flex flex-col gap-2 md:flex-row">
                                <FieldSelect
                                    label="Status"
                                    value={filterState.status}
                                    options={['', ...statusOptions]}
                                    onChange={(value) =>
                                        setFilterState((current) => ({
                                            ...current,
                                            status: value,
                                        }))
                                    }
                                />
                                <FieldSelect
                                    label="Audience"
                                    value={filterState.audience}
                                    options={['', ...audienceOptions]}
                                    onChange={(value) =>
                                        setFilterState((current) => ({
                                            ...current,
                                            audience: value,
                                        }))
                                    }
                                />
                                <Button
                                    type="button"
                                    variant="outline"
                                    onClick={applyFilters}
                                    className="md:self-end"
                                >
                                    <Filter className="size-4" />
                                    Filter
                                </Button>
                            </div>

                            <div className="overflow-hidden rounded-lg border">
                                <table className="w-full text-left text-sm">
                                    <thead className="bg-muted/50 text-xs text-muted-foreground uppercase">
                                        <tr>
                                            <th className="px-3 py-2">Judul</th>
                                            <th className="px-3 py-2">
                                                Audience
                                            </th>
                                            <th className="px-3 py-2">
                                                Status
                                            </th>
                                            <th className="px-3 py-2 text-right">
                                                Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        {notifications.data.map((row) => (
                                            <tr
                                                key={row.id}
                                                className="border-t"
                                            >
                                                <td className="px-3 py-3">
                                                    <p className="font-medium">
                                                        {row.title}
                                                    </p>
                                                    <p className="line-clamp-2 text-muted-foreground">
                                                        {row.message}
                                                    </p>
                                                    {row.attachment_url ? (
                                                        <a
                                                            href={
                                                                row.attachment_url
                                                            }
                                                            className="mt-1 inline-flex items-center gap-1 text-xs text-primary hover:underline"
                                                        >
                                                            <FileText className="size-3.5" />
                                                            {row.attachment_name ??
                                                                'Lihat dokumen'}
                                                        </a>
                                                    ) : null}
                                                </td>
                                                <td className="px-3 py-3">
                                                    {row.audience}
                                                </td>
                                                <td className="px-3 py-3">
                                                    <Badge
                                                        variant={
                                                            row.status ===
                                                            'published'
                                                                ? 'default'
                                                                : 'secondary'
                                                        }
                                                    >
                                                        {row.status}
                                                    </Badge>
                                                </td>
                                                <td className="px-3 py-3 text-right">
                                                    <div className="inline-flex gap-1">
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                startEdit(row)
                                                            }
                                                        >
                                                            <Pencil className="size-4" />
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            size="icon"
                                                            variant="ghost"
                                                            onClick={() =>
                                                                router.delete(
                                                                    `/hris/notifications/${row.id}`,
                                                                    {
                                                                        preserveScroll: true,
                                                                    },
                                                                )
                                                            }
                                                        >
                                                            <Trash2 className="size-4" />
                                                        </Button>
                                                    </div>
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
                    open={notificationDialogOpen}
                    onOpenChange={(open) => {
                        setNotificationDialogOpen(open);
                        if (!open) resetForm();
                    }}
                >
                    <DialogContent className="max-h-[90vh] overflow-y-auto sm:max-w-3xl">
                        <DialogHeader>
                            <DialogTitle className="flex items-center gap-2">
                                <Plus className="size-4" />
                                {editing
                                    ? 'Edit notifikasi'
                                    : 'Buat notifikasi'}
                            </DialogTitle>
                            <DialogDescription>
                                Siapkan pengumuman untuk portal, WhatsApp, atau
                                email.
                            </DialogDescription>
                        </DialogHeader>
                        <form className="grid gap-4" onSubmit={submit}>
                            <div className="grid gap-2">
                                <Label htmlFor="title">Judul</Label>
                                <Input
                                    id="title"
                                    value={form.data.title}
                                    onChange={(event) =>
                                        form.setData(
                                            'title',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={form.errors.title} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="message">Pesan</Label>
                                <textarea
                                    id="message"
                                    className="min-h-28 rounded-md border bg-background px-3 py-2 text-sm"
                                    value={form.data.message}
                                    onChange={(event) =>
                                        form.setData(
                                            'message',
                                            event.target.value,
                                        )
                                    }
                                />
                                <InputError message={form.errors.message} />
                            </div>
                            <div className="grid gap-3 md:grid-cols-2">
                                <FieldSelect
                                    label="Audience"
                                    value={form.data.audience}
                                    options={audienceOptions}
                                    onChange={(value) =>
                                        form.setData('audience', value)
                                    }
                                />
                                <FieldSelect
                                    label="Channel"
                                    value={form.data.channel}
                                    options={channelOptions}
                                    onChange={(value) =>
                                        form.setData('channel', value)
                                    }
                                />
                                <FieldSelect
                                    label="Status"
                                    value={form.data.status}
                                    options={statusOptions}
                                    onChange={(value) =>
                                        form.setData('status', value)
                                    }
                                />
                            </div>
                            <div className="grid gap-3 md:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="publish_at">Publish</Label>
                                    <Input
                                        id="publish_at"
                                        type="datetime-local"
                                        value={form.data.publish_at}
                                        onChange={(event) =>
                                            form.setData(
                                                'publish_at',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.publish_at}
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="expires_at">Berakhir</Label>
                                    <Input
                                        id="expires_at"
                                        type="datetime-local"
                                        value={form.data.expires_at}
                                        onChange={(event) =>
                                            form.setData(
                                                'expires_at',
                                                event.target.value,
                                            )
                                        }
                                    />
                                    <InputError
                                        message={form.errors.expires_at}
                                    />
                                </div>
                            </div>
                            <div className="grid gap-2">
                                <Label>Dokumen lampiran</Label>
                                <NotificationAttachmentDropzone
                                    file={form.data.attachment}
                                    existingName={
                                        editing?.attachment_name ?? null
                                    }
                                    error={form.errors.attachment}
                                    onChange={(file) =>
                                        form.setData('attachment', file)
                                    }
                                />
                            </div>
                            <div className="flex flex-wrap justify-end gap-2 border-t pt-4">
                                {editing ? (
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={resetForm}
                                    >
                                        Batal
                                    </Button>
                                ) : null}
                                <Button disabled={form.processing}>
                                    {editing ? 'Simpan' : 'Tambah'}
                                </Button>
                            </div>
                        </form>
                    </DialogContent>
                </Dialog>
            </div>
        </AppLayout>
    );
}

function NotificationAttachmentDropzone({
    file,
    existingName,
    error,
    onChange,
}: {
    file: File | null;
    existingName: string | null;
    error?: string;
    onChange: (file: File | null) => void;
}) {
    const dropzoneRef = useRef<HTMLDivElement>(null);
    const dropzoneInstance = useRef<Dropzone | null>(null);
    const onChangeRef = useRef(onChange);

    useEffect(() => {
        onChangeRef.current = onChange;
    }, [onChange]);

    useEffect(() => {
        if (!dropzoneRef.current) {
            return;
        }

        const dropzone = new Dropzone(dropzoneRef.current, {
            url: '/',
            autoProcessQueue: false,
            clickable: true,
            previewsContainer: false,
            acceptedFiles: '.pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx',
            maxFiles: 1,
            maxFilesize: 10,
        });
        dropzone.on('addedfile', (addedFile) => {
            if (dropzone.files.length > 1) {
                dropzone.removeFile(dropzone.files[0]);
            }
            onChangeRef.current(addedFile);
        });
        dropzoneInstance.current = dropzone;

        return () => {
            dropzone.destroy();
            dropzoneInstance.current = null;
        };
    }, []);

    const clearFile = (event: React.MouseEvent<HTMLButtonElement>) => {
        event.stopPropagation();
        dropzoneInstance.current?.removeAllFiles(true);
        onChange(null);
    };

    return (
        <div className="grid gap-2">
            <div
                ref={dropzoneRef}
                className="cursor-pointer rounded-lg border-2 border-dashed border-muted-foreground/25 px-5 py-6 text-center transition-colors hover:border-primary/60 hover:bg-muted/30"
            >
                {file ? (
                    <div className="flex items-center justify-center gap-3 text-left">
                        <FileText className="size-8 text-primary" />
                        <div className="min-w-0">
                            <p className="truncate text-sm font-medium">
                                {file.name}
                            </p>
                            <p className="text-xs text-muted-foreground">
                                {(file.size / 1024 / 1024).toFixed(2)} MB · Klik
                                untuk mengganti
                            </p>
                        </div>
                        <Button
                            type="button"
                            size="icon"
                            variant="ghost"
                            onClick={clearFile}
                            aria-label="Hapus lampiran"
                        >
                            <X className="size-4" />
                        </Button>
                    </div>
                ) : (
                    <>
                        <UploadCloud className="mx-auto size-8 text-muted-foreground" />
                        <p className="mt-2 text-sm font-medium">
                            Tarik dokumen ke sini atau klik untuk memilih
                        </p>
                        <p className="mt-1 text-xs text-muted-foreground">
                            PDF, JPG, PNG, DOC, DOCX, XLS, XLSX · Maksimal 10 MB
                        </p>
                        {existingName ? (
                            <p className="mt-2 text-xs text-primary">
                                File saat ini: {existingName}
                            </p>
                        ) : null}
                    </>
                )}
            </div>
            <InputError message={error} />
        </div>
    );
}

function FieldSelect({
    label,
    value,
    options,
    onChange,
}: {
    label: string;
    value: string;
    options: string[];
    onChange: (value: string) => void;
}) {
    return (
        <label className="grid gap-2 text-sm">
            <span className="font-medium">{label}</span>
            <select
                className="h-9 rounded-md border bg-background px-3 text-sm"
                value={value}
                onChange={(event) => onChange(event.target.value)}
            >
                {options.map((option) => (
                    <option key={option || 'all'} value={option}>
                        {option || 'Semua'}
                    </option>
                ))}
            </select>
        </label>
    );
}

function Pagination({ links }: { links: Paginator<NotificationRow>['links'] }) {
    return (
        <div className="flex flex-wrap gap-2">
            {links.map((link) => (
                <Button
                    key={`${link.label}-${link.url}`}
                    variant={link.active ? 'default' : 'outline'}
                    size="sm"
                    disabled={!link.url}
                    asChild={Boolean(link.url)}
                >
                    {link.url ? (
                        <Link
                            href={link.url}
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    ) : (
                        <span
                            dangerouslySetInnerHTML={{ __html: link.label }}
                        />
                    )}
                </Button>
            ))}
        </div>
    );
}
