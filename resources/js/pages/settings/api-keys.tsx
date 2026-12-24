import { Head, router, useForm } from '@inertiajs/react';
import { Check, Copy, Key, Plus, Trash2 } from 'lucide-react';
import { useState } from 'react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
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
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import type { BreadcrumbItem } from '@/types';

type ApiKeyRow = {
    id: number;
    name: string;
    abilities: string[];
    last_used_at: string | null;
    expires_at: string | null;
    is_expired: boolean;
    created_at: string | null;
};

type NewApiKeyPayload = {
    name: string;
    token: string;
    expires_at: string | null;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pengaturan', href: '/settings/profile' },
    { title: 'API Keys', href: '/settings/api-keys' },
];

const endpoints = [
    { method: 'GET', path: '/company', desc: 'Profil perusahaan' },
    { method: 'GET', path: '/employees', desc: 'Daftar & detail karyawan' },
    { method: 'GET', path: '/attendances', desc: 'Data kehadiran' },
    { method: 'GET', path: '/leaves', desc: 'Data cuti' },
    { method: 'GET', path: '/overtimes', desc: 'Data lembur' },
    { method: 'GET/POST/PUT', path: '/recruitment/vacancies', desc: 'Lowongan kerja' },
    { method: 'GET/PUT', path: '/recruitment/applications', desc: 'Lamaran & update stage' },
];

export default function ApiKeysSettingsPage({
    apiKeys,
    baseUrl,
    newApiKey,
}: {
    apiKeys: ApiKeyRow[];
    baseUrl: string;
    newApiKey?: NewApiKeyPayload | null;
}) {
    const [dialogOpen, setDialogOpen] = useState(false);
    const [copied, setCopied] = useState(false);
    const [copiedUrl, setCopiedUrl] = useState(false);

    const form = useForm({
        name: '',
        expires_at: '',
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post('/settings/api-keys', {
            preserveScroll: true,
            onSuccess: () => {
                setDialogOpen(false);
                form.reset();
            },
        });
    };

    const copyText = async (value: string, type: 'token' | 'url') => {
        try {
            await navigator.clipboard.writeText(value);
            if (type === 'token') {
                setCopied(true);
                setTimeout(() => setCopied(false), 2000);
            } else {
                setCopiedUrl(true);
                setTimeout(() => setCopiedUrl(false), 2000);
            }
        } catch {
            // Clipboard unavailable in insecure context
        }
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="API Keys (Integrasi)" />
            <SettingsLayout>
                <div className="space-y-6">
                    <div className="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                        <Heading
                            variant="small"
                            title="API Keys (Integrasi Pihak ke-3)"
                            description="Kelola token Bearer Sanctum untuk mengizinkan aplikasi pihak ketiga mengakses endpoint API perusahaan Anda."
                        />
                        <Button size="sm" onClick={() => setDialogOpen(true)}>
                            <Plus className="mr-1.5 size-4" />
                            Tambah API Key
                        </Button>
                    </div>

                    {newApiKey && (
                        <Card className="border-emerald-300 bg-emerald-50/70 dark:border-emerald-700 dark:bg-emerald-950/30">
                            <CardHeader className="pb-2">
                                <CardTitle className="text-sm text-emerald-900 dark:text-emerald-200">
                                    API Key Baru: {newApiKey.name}
                                </CardTitle>
                                <CardDescription className="text-xs text-emerald-800/90 dark:text-emerald-300/90">
                                    Salin API Key ini sekarang. Demi keamanan, token lengkap tidak akan ditampilkan kembali setelah halaman dimuat ulang.
                                </CardDescription>
                            </CardHeader>
                            <CardContent>
                                <div className="flex items-center gap-2">
                                    <Input
                                        readOnly
                                        value={newApiKey.token}
                                        className="bg-background font-mono text-xs"
                                    />
                                    <Button
                                        type="button"
                                        size="sm"
                                        variant="secondary"
                                        onClick={() => void copyText(newApiKey.token, 'token')}
                                    >
                                        {copied ? (
                                            <>
                                                <Check className="mr-1 size-3.5" />
                                                Tersalin
                                            </>
                                        ) : (
                                            <>
                                                <Copy className="mr-1 size-3.5" />
                                                Salin
                                            </>
                                        )}
                                    </Button>
                                </div>
                            </CardContent>
                        </Card>
                    )}

                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Key className="size-4 text-primary" />
                                Daftar API Key Aktif
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="overflow-x-auto">
                            <table className="w-full text-left text-xs">
                                <thead>
                                    <tr className="border-b text-muted-foreground">
                                        <th className="px-2 py-2">Nama</th>
                                        <th className="px-2 py-2">Status</th>
                                        <th className="px-2 py-2">Terakhir Dipakai</th>
                                        <th className="px-2 py-2">Kedaluwarsa</th>
                                        <th className="px-2 py-2">Dibuat</th>
                                        <th className="px-2 py-2 text-right">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {apiKeys.length === 0 ? (
                                        <tr>
                                            <td
                                                colSpan={6}
                                                className="px-2 py-8 text-center text-muted-foreground"
                                            >
                                                Belum ada API Key pihak ketiga. Klik <strong>Tambah API Key</strong> untuk membuat.
                                            </td>
                                        </tr>
                                    ) : (
                                        apiKeys.map((row) => (
                                            <tr key={row.id} className="border-b last:border-0">
                                                <td className="px-2 py-2.5 font-medium">
                                                    {row.name}
                                                </td>
                                                <td className="px-2 py-2.5">
                                                    <Badge variant={row.is_expired ? 'outline' : 'secondary'}>
                                                        {row.is_expired ? 'Kedaluwarsa' : 'Aktif'}
                                                    </Badge>
                                                </td>
                                                <td className="px-2 py-2.5 text-muted-foreground">
                                                    {row.last_used_at ?? 'Belum pernah'}
                                                </td>
                                                <td className="px-2 py-2.5 text-muted-foreground">
                                                    {row.expires_at ?? 'Tidak terbatas'}
                                                </td>
                                                <td className="px-2 py-2.5 text-muted-foreground">
                                                    {row.created_at ?? '-'}
                                                </td>
                                                <td className="px-2 py-2.5 text-right">
                                                    <Button
                                                        type="button"
                                                        size="icon"
                                                        variant="ghost"
                                                        className="size-7 text-muted-foreground hover:text-destructive"
                                                        title="Cabut API Key"
                                                        onClick={() => {
                                                            if (confirm(`Cabut API Key "${row.name}"? Akses integrasi akan langsung terputus.`)) {
                                                                router.delete(`/settings/api-keys/${row.id}`, {
                                                                    preserveScroll: true,
                                                                });
                                                            }
                                                        }}
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))
                                    )}
                                </tbody>
                            </table>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle className="text-base">Panduan Penggunaan</CardTitle>
                            <CardDescription>
                                Kirim token sebagai header <code className="rounded bg-muted px-1 py-0.5 text-[11px]">Authorization: Bearer &lt;API_KEY&gt;</code> pada setiap request.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4 text-xs">
                            <div className="flex items-center gap-2">
                                <Input readOnly value={baseUrl} className="font-mono text-xs" />
                                <Button
                                    type="button"
                                    size="sm"
                                    variant="outline"
                                    onClick={() => void copyText(baseUrl, 'url')}
                                >
                                    {copiedUrl ? (
                                        <Check className="size-3.5" />
                                    ) : (
                                        <Copy className="size-3.5" />
                                    )}
                                </Button>
                            </div>

                            <div className="divide-y rounded-md border">
                                {endpoints.map((ep) => (
                                    <div key={ep.path} className="flex items-center justify-between gap-3 px-3 py-2">
                                        <div className="flex min-w-0 items-center gap-2">
                                            <Badge variant="outline" className="shrink-0 font-mono text-[10px]">
                                                {ep.method}
                                            </Badge>
                                            <code className="truncate font-mono text-[11px]">{ep.path}</code>
                                        </div>
                                        <span className="shrink-0 text-muted-foreground">{ep.desc}</span>
                                    </div>
                                ))}
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </SettingsLayout>

            <Dialog open={dialogOpen} onOpenChange={setDialogOpen}>
                <DialogContent>
                    <DialogHeader>
                        <DialogTitle>Tambah API Key</DialogTitle>
                        <DialogDescription>
                            Token akan memiliki izin <code className="rounded bg-muted px-1 py-0.5 text-[11px]">third-party</code> untuk mengakses API perusahaan Anda.
                        </DialogDescription>
                    </DialogHeader>
                    <form onSubmit={submit} className="space-y-4">
                        <div className="grid gap-1.5">
                            <Label htmlFor="api-key-name">Nama API Key</Label>
                            <Input
                                id="api-key-name"
                                placeholder="Mis. Integrasi ERP / Website Karir"
                                value={form.data.name}
                                onChange={(e) => form.setData('name', e.target.value)}
                                required
                            />
                            <InputError message={form.errors.name} />
                        </div>

                        <div className="grid gap-1.5">
                            <Label htmlFor="api-key-expires">Tanggal Kedaluwarsa (opsional)</Label>
                            <Input
                                id="api-key-expires"
                                type="date"
                                value={form.data.expires_at}
                                onChange={(e) => form.setData('expires_at', e.target.value)}
                            />
                            <InputError message={form.errors.expires_at} />
                        </div>

                        <div className="flex justify-end gap-2">
                            <Button type="button" variant="outline" onClick={() => setDialogOpen(false)}>
                                Batal
                            </Button>
                            <Button type="submit" disabled={form.processing}>
                                {form.processing ? 'Membuat...' : 'Buat API Key'}
                            </Button>
                        </div>
                    </form>
                </DialogContent>
            </Dialog>
        </AppLayout>
    );
}
