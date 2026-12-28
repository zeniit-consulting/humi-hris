import { Head, Link, useForm, usePage } from '@inertiajs/react';
import {
    ArrowLeft,
    CheckCircle2,
    Copy,
    CreditCard,
    Download,
    ExternalLink,
    QrCode,
    RefreshCw,
} from 'lucide-react';
import { QRCodeSVG } from 'qrcode.react';
import { useEffect, useRef, useState } from 'react';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';

declare global {
    interface Window {
        snap?: {
            pay: (
                token: string,
                callbacks?: {
                    onSuccess?: (result: unknown) => void;
                    onPending?: (result: unknown) => void;
                    onError?: (result: unknown) => void;
                    onClose?: () => void;
                },
            ) => void;
        };
    }
}

type Invoice = {
    id: number;
    invoice_number: string;
    plan_slug: 'free' | 'core' | 'plus' | 'corporate';
    employee_count: number;
    amount: number;
    status: 'pending' | 'paid' | 'expired' | 'cancelled';
    payment_gateway?: string | null;
    payment_method: string | null;
    payment_number: string | null;
    payment_fee: number;
    total_payment: number | null;
    payment_expires_at: string | null;
    payment_url: string | null;
    is_sandbox?: boolean;
};

type PageProps = {
    invoice: Invoice;
    payment_url: string | null;
    snap_token?: string | null;
    midtrans_client_key?: string | null;
    midtrans_snap_js_url?: string | null;
    billing_url: string;
    payment_check_url: string;
    download_url?: string;
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Billing & Langganan', href: '/billing' },
    { title: 'Pembayaran', href: '#' },
];

const planLabels: Record<string, string> = {
    free: 'Free Trial',
    core: 'Basic',
    plus: 'Plus',
};

function getPlanLabel(planSlug?: string | null): string {
    if (!planSlug) return 'Subscription';
    return planLabels[planSlug] ?? (planSlug.charAt(0).toUpperCase() + planSlug.slice(1));
}

const fmt = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

function formatDateTime(value: string | null | undefined) {
    if (!value) return '-';

    try {
        const date = new Date(value);
        if (isNaN(date.getTime())) return '-';
        return new Intl.DateTimeFormat('id-ID', {
            dateStyle: 'medium',
            timeStyle: 'short',
        }).format(date);
    } catch {
        return '-';
    }
}

export default function BillingPaymentPage() {
    const {
        invoice,
        payment_url,
        snap_token,
        midtrans_client_key,
        midtrans_snap_js_url,
        billing_url,
        payment_check_url,
        download_url,
    } = usePage<PageProps>().props;
    const { post, processing } = useForm({});
    const [snapReady, setSnapReady] = useState(false);
    const [snapError, setSnapError] = useState<string | null>(null);
    const isMidtrans = invoice?.payment_gateway === 'midtrans';

    useEffect(() => {
        if (
            !isMidtrans ||
            !snap_token ||
            !midtrans_client_key ||
            !midtrans_snap_js_url ||
            invoice?.status === 'paid'
        ) {
            return;
        }

        if (window.snap?.pay) {
            setSnapReady(true);
            return;
        }

        const existing = document.querySelector<HTMLScriptElement>(
            `script[src="${midtrans_snap_js_url}"]`,
        );
        if (existing) {
            existing.addEventListener('load', () => setSnapReady(true));
            return;
        }

        const script = document.createElement('script');
        script.src = midtrans_snap_js_url;
        script.setAttribute('data-client-key', midtrans_client_key);
        script.async = true;
        script.onload = () => {
            setSnapReady(true);
            setSnapError(null);
        };
        script.onerror = () => {
            setSnapError('Gagal memuat Midtrans Snap. Periksa koneksi atau Client Key.');
        };
        document.body.appendChild(script);
    }, [isMidtrans, snap_token, midtrans_client_key, midtrans_snap_js_url, invoice?.status]);

    const handleOpenSnap = () => {
        if (!snap_token || !window.snap?.pay) {
            setSnapError('Popup pembayaran Midtrans belum siap. Silakan tunggu sebentar atau muat ulang halaman.');
            return;
        }

        setSnapError(null);
        window.snap.pay(snap_token, {
            onSuccess: () => {
                post(payment_check_url, { preserveScroll: true });
            },
            onPending: () => {
                post(`${payment_check_url}?quiet=1`, { preserveScroll: true });
            },
            onError: () => {
                setSnapError('Pembayaran gagal diproses. Silakan coba lagi.');
            },
            onClose: () => {
                post(`${payment_check_url}?quiet=1`, { preserveScroll: true });
            },
        });
    };

    if (!invoice) {
        return (
            <AppLayout breadcrumbs={breadcrumbs}>
                <Head title="Pembayaran" />
                <div className="mx-auto max-w-5xl p-6 text-center">
                    <p className="text-muted-foreground">Invoice tidak ditemukan.</p>
                    <Button variant="outline" className="mt-4" asChild>
                        <Link href={billing_url || '/billing'}>Kembali ke Billing</Link>
                    </Button>
                </div>
            </AppLayout>
        );
    }

    const qrisValue = invoice.payment_number ?? payment_url ?? '';
    const feeAmount = invoice.payment_fee ?? 0;
    const payableAmount = invoice.total_payment ?? invoice.amount ?? 0;
    const nominalAmount =
        feeAmount > 0 && payableAmount > feeAmount && invoice.amount === payableAmount
            ? payableAmount - feeAmount
            : (invoice.amount ?? 0);
    const isPaid = invoice.status === 'paid';

    const handleCopy = async () => {
        if (!qrisValue) return;

        await navigator.clipboard.writeText(qrisValue);
    };

    const handleCheckPayment = () => {
        if (!payment_check_url) return;
        post(payment_check_url, {
            preserveScroll: true,
        });
    };

    const isCheckingRef = useRef(false);

    useEffect(() => {
        if (isPaid || !payment_check_url) return;

        const interval = setInterval(() => {
            if (isCheckingRef.current || document.hidden) return;
            isCheckingRef.current = true;

            const pollUrl = payment_check_url.includes('?')
                ? `${payment_check_url}&quiet=1`
                : `${payment_check_url}?quiet=1`;

            post(pollUrl, {
                preserveScroll: true,
                onFinish: () => {
                    isCheckingRef.current = false;
                },
            });
        }, 5000);

        return () => clearInterval(interval);
    }, [isPaid, payment_check_url]);

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title={`Pembayaran ${invoice.invoice_number ?? ''}`} />

            <div className="mx-auto max-w-5xl space-y-6 p-4">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <div className="mb-2 flex items-center gap-2">
                            <QrCode className="size-5 text-muted-foreground" />
                            <Badge variant={isPaid ? 'default' : 'secondary'}>
                                {isPaid ? 'Lunas' : 'Menunggu Pembayaran'}
                            </Badge>
                            {invoice.is_sandbox && (
                                <Badge variant="outline" className="border-amber-500/50 bg-amber-500/10 text-amber-700 dark:text-amber-400">
                                    Sandbox (Testing)
                                </Badge>
                            )}
                        </div>
                        <h1 className="text-2xl font-semibold tracking-tight">
                            Pembayaran Paket {getPlanLabel(invoice.plan_slug)}
                        </h1>
                        <p className="mt-1 text-sm text-muted-foreground">
                            Invoice {invoice.invoice_number}
                        </p>
                    </div>

                    <div className="flex items-center gap-2">
                        {download_url && (
                            <Button variant="outline" asChild>
                                <a
                                    href={download_url}
                                    target="_blank"
                                    rel="noopener noreferrer"
                                >
                                    <Download className="mr-2 size-4" />
                                    Download PDF
                                </a>
                            </Button>
                        )}
                        <Button variant="outline" asChild>
                            <Link href={billing_url || '/billing'}>
                                <ArrowLeft className="mr-2 size-4" />
                                Kembali ke Billing
                            </Link>
                        </Button>
                    </div>
                </div>

                <div className="grid gap-6 lg:grid-cols-[1fr_0.85fr]">
                    <Card>
                        <CardHeader>
                            <CardTitle>
                                {isMidtrans ? 'Bayar via Midtrans' : 'Bayar via QRIS'}
                            </CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            {isMidtrans ? (
                                <>
                                    <div className="space-y-3 rounded-lg border bg-muted/30 p-5 text-center">
                                        <CreditCard className="mx-auto size-10 text-primary" />
                                        <p className="text-sm text-muted-foreground">
                                            Pilih metode pembayaran (QRIS, Virtual Account, GoPay, ShopeePay, Kartu Kredit) langsung di popup Midtrans tanpa meninggalkan halaman ini.
                                        </p>
                                        {snapError && (
                                            <div className="rounded-md border border-destructive/40 bg-destructive/10 px-3 py-2 text-xs text-destructive">
                                                {snapError}
                                            </div>
                                        )}
                                        <div className="flex flex-col gap-2 sm:flex-row sm:justify-center">
                                            <Button
                                                type="button"
                                                disabled={!snap_token || !snapReady || isPaid || processing}
                                                onClick={handleOpenSnap}
                                            >
                                                <CreditCard className="mr-2 size-4" />
                                                {isPaid
                                                    ? 'Sudah Lunas'
                                                    : !snapReady
                                                      ? 'Memuat Midtrans...'
                                                      : 'Bayar Sekarang'}
                                            </Button>
                                            {payment_url && (
                                                <Button variant="outline" asChild>
                                                    <a
                                                        href={payment_url}
                                                        target="_blank"
                                                        rel="noopener noreferrer"
                                                    >
                                                        <ExternalLink className="mr-2 size-4" />
                                                        Buka Halaman Midtrans
                                                    </a>
                                                </Button>
                                            )}
                                        </div>
                                    </div>
                                </>
                            ) : qrisValue ? (
                                <>
                                    <div className="flex justify-center rounded-lg border bg-white p-5">
                                        <QRCodeSVG
                                            value={qrisValue}
                                            size={280}
                                            marginSize={2}
                                            level="M"
                                        />
                                    </div>
                                    <div className="grid gap-2 sm:grid-cols-2">
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={handleCopy}
                                        >
                                            <Copy className="mr-2 size-4" />
                                            Salin QRIS
                                        </Button>
                                        {payment_url && (
                                            <Button asChild>
                                                <a
                                                    href={payment_url}
                                                    target="_blank"
                                                    rel="noopener noreferrer"
                                                >
                                                    <ExternalLink className="mr-2 size-4" />
                                                    Buka Link Payment
                                                </a>
                                            </Button>
                                        )}
                                    </div>
                                </>
                            ) : (
                                <div className="rounded-md border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
                                    QRIS belum tersedia. Silakan kembali ke
                                    billing dan buat ulang invoice.
                                </div>
                            )}

                            <Button
                                type="button"
                                className="w-full"
                                disabled={processing || isPaid}
                                onClick={handleCheckPayment}
                            >
                                {isPaid ? (
                                    <>
                                        <CheckCircle2 className="mr-2 size-4" />
                                        Pembayaran Sudah Lunas
                                    </>
                                ) : (
                                    <>
                                        <RefreshCw className="mr-2 size-4" />
                                        {processing
                                            ? 'Mengecek pembayaran...'
                                            : 'Saya sudah bayar'}
                                    </>
                                )}
                            </Button>
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Ringkasan Tagihan</CardTitle>
                            <CardDescription>
                                Detail transaksi subscription Anda.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3 text-sm">
                            <div className="flex justify-between gap-4">
                                <span className="text-muted-foreground">
                                    Paket
                                </span>
                                <span className="font-medium">
                                    {getPlanLabel(invoice.plan_slug)}
                                </span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-muted-foreground">
                                    Karyawan aktif
                                </span>
                                <span className="font-medium">
                                    {invoice.employee_count ?? 0}
                                </span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-muted-foreground">
                                    Metode
                                </span>
                                <span className="font-medium uppercase">
                                    {invoice.payment_method ?? 'qris'}
                                </span>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-muted-foreground">
                                    Nominal
                                </span>
                                <span className="font-medium">
                                    {fmt.format(nominalAmount)}
                                </span>
                            </div>
                            {Boolean(feeAmount > 0) && (
                                <div className="flex justify-between gap-4">
                                    <span className="text-muted-foreground">
                                        Fee
                                    </span>
                                    <span className="font-medium">
                                        {fmt.format(feeAmount)}
                                    </span>
                                </div>
                            )}
                            <div className="border-t pt-3">
                                <div className="flex justify-between gap-4">
                                    <span className="font-medium">Total</span>
                                    <span className="font-semibold">
                                        {fmt.format(payableAmount)}
                                    </span>
                                </div>
                            </div>
                            <div className="flex justify-between gap-4">
                                <span className="text-muted-foreground">
                                    Berlaku sampai
                                </span>
                                <span className="text-right font-medium">
                                    {formatDateTime(invoice.payment_expires_at)}
                                </span>
                            </div>
                        </CardContent>
                    </Card>
                </div>
            </div>
        </AppLayout>
    );
}
