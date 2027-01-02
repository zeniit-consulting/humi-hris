import { Head, Link, useForm } from '@inertiajs/react';
import { AlertCircle, ArrowLeft, CheckCircle2, Mail } from 'lucide-react';
import { useEffect, useRef } from 'react';
import type { FormEvent } from 'react';
import SeoHead from '@/components/seo-head';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';

export default function PortalForgotPassword({ status }: { status?: string }) {
    const form = useForm({
        identifier: '',
    });
    const identifierRef = useRef<HTMLInputElement>(null);

    useEffect(() => {
        if (form.errors.identifier) {
            identifierRef.current?.focus();
        }
    }, [form.errors.identifier]);

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/portal/forgot-password', {
            preserveScroll: true,
        });
    };

    return (
        <>
            <Head title="Reset Kata Sandi - HSS (Humi Self-service)">
                <meta name="theme-color" content="#004d4d" />
            </Head>
            <SeoHead
                title="Reset Kata Sandi - HSS (Humi Self-service)"
                description="Atur ulang kata sandi akun HSS (Humi Self-service) melalui email terdaftar."
                canonicalPath="/portal/forgot-password"
                noIndex
            />

            <main className="portal-auth">
                <div className="portal-auth__shell">
                    <section
                        className="portal-auth__intro"
                        aria-label="Identitas HSS (Humi Self-service)"
                    >
                        <Link
                            href="/portal/login"
                            className="portal-auth__brand-bar portal-focus-ring"
                        >
                            <img
                                src="/icons/icon-192.png"
                                alt=""
                                width={32}
                                height={32}
                                className="portal-auth__logo"
                            />
                            <span className="portal-auth__brand-name">Humi</span>
                            <span
                                className="portal-auth__brand-sep"
                                aria-hidden="true"
                            >
                                /
                            </span>
                            <span className="portal-auth__context">
                                HSS (Humi Self-service)
                            </span>
                        </Link>

                        <h2 className="portal-auth__intro-title">
                            Atur ulang kata sandi secara mandiri.
                        </h2>
                        <p className="portal-auth__intro-lead">
                            Kami akan mengirimkan tautan reset kata sandi
                            langsung ke alamat email yang terdaftar pada data
                            karyawan Anda.
                        </p>
                    </section>

                    <section
                        className="portal-auth__form-panel"
                        aria-labelledby="portal-forgot-title"
                    >
                        <Link
                            href="/portal/login"
                            className="portal-auth__brand-bar portal-focus-ring"
                        >
                            <img
                                src="/icons/icon-192.png"
                                alt=""
                                width={32}
                                height={32}
                                className="portal-auth__logo"
                            />
                            <span className="portal-auth__brand-name">Humi</span>
                            <span
                                className="portal-auth__brand-sep"
                                aria-hidden="true"
                            >
                                /
                            </span>
                            <span className="portal-auth__context">
                                HSS (Humi Self-service)
                            </span>
                        </Link>

                        <header className="portal-auth__form-heading">
                            <h1 id="portal-forgot-title">Lupa Kata Sandi</h1>
                            <p>
                                Masukkan ID karyawan atau email terdaftar untuk
                                menerima tautan reset kata sandi via email.
                            </p>
                        </header>

                        {status ? (
                            <div
                                role="status"
                                className="mb-4 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm text-emerald-900"
                            >
                                <CheckCircle2
                                    aria-hidden="true"
                                    className="mt-0.5 size-4 shrink-0 text-emerald-600"
                                />
                                <span>{status}</span>
                            </div>
                        ) : null}

                        <form
                            onSubmit={submit}
                            className="portal-auth__form"
                            noValidate
                        >
                            <div className="portal-auth__field">
                                <Label htmlFor="identifier">
                                    ID Karyawan atau Email
                                </Label>
                                <div className="portal-auth__input-wrap">
                                    <Mail
                                        aria-hidden="true"
                                        className="portal-auth__input-icon"
                                    />
                                    <Input
                                        ref={identifierRef}
                                        id="identifier"
                                        name="identifier"
                                        type="text"
                                        value={form.data.identifier}
                                        onChange={(event) =>
                                            form.setData(
                                                'identifier',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="username"
                                        enterKeyHint="send"
                                        placeholder="Contoh: EMP001 atau nama@email.com"
                                        required
                                        aria-invalid={Boolean(
                                            form.errors.identifier,
                                        )}
                                        aria-describedby={
                                            form.errors.identifier
                                                ? 'identifier_error'
                                                : undefined
                                        }
                                        className="portal-auth__input portal-auth__input--icon portal-focus-ring"
                                    />
                                </div>
                                {form.errors.identifier ? (
                                    <p
                                        id="identifier_error"
                                        role="alert"
                                        className="portal-auth__error"
                                    >
                                        <AlertCircle
                                            aria-hidden="true"
                                            className="size-4 shrink-0"
                                        />
                                        <span>{form.errors.identifier}</span>
                                    </p>
                                ) : null}
                            </div>

                            <button
                                type="submit"
                                className="portal-auth__submit portal-pressable portal-focus-ring"
                                disabled={form.processing}
                            >
                                {form.processing ? (
                                    <Spinner aria-hidden="true" />
                                ) : null}
                                <span>
                                    {form.processing
                                        ? 'Mengirim tautan...'
                                        : 'Kirim Tautan Reset ke Email'}
                                </span>
                            </button>
                        </form>

                        <div className="portal-auth__actions-meta">
                            <Link
                                href="/portal/login"
                                className="portal-auth__install-link portal-focus-ring inline-flex items-center gap-1.5"
                            >
                                <ArrowLeft
                                    aria-hidden="true"
                                    className="size-4 shrink-0"
                                />
                                <span>Kembali ke Halaman Masuk</span>
                            </Link>
                        </div>
                    </section>
                </div>

                <footer className="portal-auth__footer">
                    <span>Humi HRIS</span>
                    <span>{new Date().getFullYear()}</span>
                </footer>
            </main>
        </>
    );
}
