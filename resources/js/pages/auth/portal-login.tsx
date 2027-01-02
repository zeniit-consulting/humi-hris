import { Head, Link, useForm } from '@inertiajs/react';
import { AlertCircle, Download, Eye, EyeOff, IdCard, KeyRound } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import type { FormEvent } from 'react';
import SeoHead from '@/components/seo-head';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import { Spinner } from '@/components/ui/spinner';
import { login } from '@/routes';

type BeforeInstallPromptEvent = Event & {
    prompt: () => Promise<void>;
    userChoice: Promise<{
        outcome: 'accepted' | 'dismissed';
        platform: string;
    }>;
};

const isPwaStandalone = () =>
    window.matchMedia('(display-mode: standalone)').matches ||
    ('standalone' in window.navigator &&
        (window.navigator as Navigator & { standalone?: boolean })
            .standalone === true);

export default function PortalLogin({ status }: { status?: string }) {
    const form = useForm({
        employee_code: '',
        password: '',
    });
    const employeeCodeRef = useRef<HTMLInputElement>(null);
    const passwordRef = useRef<HTMLInputElement>(null);
    const [showPassword, setShowPassword] = useState(false);
    const [installPrompt, setInstallPrompt] =
        useState<BeforeInstallPromptEvent | null>(null);

    useEffect(() => {
        if (isPwaStandalone()) {
            return;
        }

        const handleBeforeInstallPrompt = (event: Event) => {
            event.preventDefault();
            setInstallPrompt(event as BeforeInstallPromptEvent);
        };

        const handleAppInstalled = () => {
            setInstallPrompt(null);
        };

        window.addEventListener(
            'beforeinstallprompt',
            handleBeforeInstallPrompt,
        );
        window.addEventListener('appinstalled', handleAppInstalled);

        return () => {
            window.removeEventListener(
                'beforeinstallprompt',
                handleBeforeInstallPrompt,
            );
            window.removeEventListener('appinstalled', handleAppInstalled);
        };
    }, []);

    useEffect(() => {
        if (form.errors.employee_code) {
            employeeCodeRef.current?.focus();
            return;
        }
        if (form.errors.password) {
            passwordRef.current?.focus();
        }
    }, [form.errors.employee_code, form.errors.password]);

    const handleInstallPwa = async () => {
        if (!installPrompt) {
            return;
        }

        await installPrompt.prompt();
        const choice = await installPrompt.userChoice;

        if (choice.outcome === 'accepted') {
            setInstallPrompt(null);
        }
    };

    const submit = (event: FormEvent<HTMLFormElement>) => {
        event.preventDefault();
        form.post('/portal/login/authenticate');
    };

    return (
        <>
            <Head title="HSS (Humi Self-service)">
                <meta name="theme-color" content="#004d4d" />
                <meta name="apple-mobile-web-app-capable" content="yes" />
                <meta
                    name="apple-mobile-web-app-status-bar-style"
                    content="default"
                />
                <meta name="apple-mobile-web-app-title" content="Humi" />
                <meta name="application-name" content="Humi" />
                <link rel="manifest" href="/manifest.webmanifest" />
                <link
                    rel="apple-touch-icon"
                    href="/icons/apple-touch-icon.png"
                />
            </Head>
            <SeoHead
                title="HSS (Humi Self-service)"
                description="Masuk ke HSS (Humi Self-service) menggunakan ID karyawan dan kata sandi Anda."
                canonicalPath="/portal/login"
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
                            Masuk cepat dengan ID karyawan Anda.
                        </h2>
                        <p className="portal-auth__intro-lead">
                            Absensi, cuti, lembur, dan slip gaji dalam satu ruang
                            kerja khusus karyawan terdaftar.
                        </p>
                    </section>

                    <section
                        className="portal-auth__form-panel"
                        aria-labelledby="portal-login-title"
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
                            <h1 id="portal-login-title">Masuk HSS</h1>
                            <p>
                                Masukkan ID karyawan dan kata sandi akun Anda
                                (default: nomor WhatsApp terdaftar).
                            </p>
                        </header>

                        {status ? (
                            <div
                                role="status"
                                className="mb-4 rounded-xl border border-emerald-200 bg-emerald-50 px-3.5 py-3 text-sm text-emerald-900"
                            >
                                {status}
                            </div>
                        ) : null}

                        <form
                            onSubmit={submit}
                            className="portal-auth__form"
                            noValidate
                        >
                            <div className="portal-auth__field">
                                <Label htmlFor="employee_code">
                                    ID Karyawan
                                </Label>
                                <div className="portal-auth__input-wrap">
                                    <IdCard
                                        aria-hidden="true"
                                        className="portal-auth__input-icon"
                                    />
                                    <Input
                                        ref={employeeCodeRef}
                                        id="employee_code"
                                        name="employee_code"
                                        type="text"
                                        value={form.data.employee_code}
                                        onChange={(event) =>
                                            form.setData(
                                                'employee_code',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="username"
                                        autoCapitalize="characters"
                                        enterKeyHint="next"
                                        placeholder="Contoh: EMP001"
                                        required
                                        aria-invalid={Boolean(
                                            form.errors.employee_code,
                                        )}
                                        aria-describedby={
                                            form.errors.employee_code
                                                ? 'employee_code_error'
                                                : undefined
                                        }
                                        className="portal-auth__input portal-auth__input--icon portal-focus-ring"
                                    />
                                </div>
                                {form.errors.employee_code ? (
                                    <p
                                        id="employee_code_error"
                                        role="alert"
                                        className="portal-auth__error"
                                    >
                                        <AlertCircle
                                            aria-hidden="true"
                                            className="size-4 shrink-0"
                                        />
                                        <span>{form.errors.employee_code}</span>
                                    </p>
                                ) : null}
                            </div>

                            <div className="portal-auth__field">
                                <div className="flex items-center justify-between gap-2">
                                    <Label htmlFor="password">Kata Sandi</Label>
                                    <Link
                                        href="/portal/forgot-password"
                                        className="portal-focus-ring text-xs font-medium text-[#006069] underline-offset-4 hover:underline"
                                    >
                                        Lupa kata sandi?
                                    </Link>
                                </div>
                                <div className="portal-auth__input-wrap relative">
                                    <KeyRound
                                        aria-hidden="true"
                                        className="portal-auth__input-icon"
                                    />
                                    <Input
                                        ref={passwordRef}
                                        id="password"
                                        name="password"
                                        type={
                                            showPassword ? 'text' : 'password'
                                        }
                                        value={form.data.password}
                                        onChange={(event) =>
                                            form.setData(
                                                'password',
                                                event.target.value,
                                            )
                                        }
                                        autoComplete="current-password"
                                        enterKeyHint="done"
                                        placeholder="Masukkan kata sandi"
                                        required
                                        aria-invalid={Boolean(
                                            form.errors.password,
                                        )}
                                        aria-describedby={
                                            form.errors.password
                                                ? 'password_error'
                                                : undefined
                                        }
                                        className="portal-auth__input portal-auth__input--icon portal-focus-ring pr-11"
                                    />
                                    <button
                                        type="button"
                                        onClick={() =>
                                            setShowPassword((prev) => !prev)
                                        }
                                        aria-label={
                                            showPassword
                                                ? 'Sembunyikan kata sandi'
                                                : 'Lihat kata sandi'
                                        }
                                        className="portal-focus-ring absolute inset-y-0 right-0 flex w-11 items-center justify-center text-muted-foreground hover:text-foreground"
                                    >
                                        {showPassword ? (
                                            <EyeOff
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        ) : (
                                            <Eye
                                                aria-hidden="true"
                                                className="size-4"
                                            />
                                        )}
                                    </button>
                                </div>
                                {form.errors.password ? (
                                    <p
                                        id="password_error"
                                        role="alert"
                                        className="portal-auth__error"
                                    >
                                        <AlertCircle
                                            aria-hidden="true"
                                            className="size-4 shrink-0"
                                        />
                                        <span>{form.errors.password}</span>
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
                                        ? 'Memeriksa akun...'
                                        : 'Masuk HSS'}
                                </span>
                            </button>
                        </form>

                        <div className="portal-auth__actions-meta">
                            {installPrompt ? (
                                <button
                                    type="button"
                                    onClick={handleInstallPwa}
                                    className="portal-auth__install-link portal-pressable portal-focus-ring"
                                >
                                    <Download
                                        aria-hidden="true"
                                        className="size-4 shrink-0"
                                    />
                                    <span>Instal Aplikasi</span>
                                </button>
                            ) : null}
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
