import { Head } from '@inertiajs/react';
import { ArrowLeft } from 'lucide-react';
import type { PropsWithChildren, ReactNode } from 'react';
import type { PortalLinkMap } from './lib';
import { PortalNavbar } from './navbar';
import { PortalToastViewport } from './toast';

// Hallmark · component: portal header · genre: modern-minimal · theme: Quiet
// Hallmark · contrast: pass (46–50) · interaction: direct press + visible focus
// Hallmark · pre-emit critique: P5 H5 E5 S5 R5 V4

type PortalShellProps = PropsWithChildren<{
    title: string;
    eyebrow: string;
    description?: string;
    active:
        | 'home'
        | 'attendance'
        | 'activity'
        | 'payroll'
        | 'profile'
        | 'approvals';
    links: PortalLinkMap;
    headerAction?: ReactNode;
    homeStyle?: boolean;
    hideNavbar?: boolean;
    fullBleed?: boolean;
}>;

export function PortalShell({
    children,
    title,
    eyebrow,
    description,
    homeStyle = false,
    active,
    links,
    headerAction,
    hideNavbar = false,
    fullBleed = false,
}: PortalShellProps) {
    return (
        <>
            <Head title={title}>
                <meta name="theme-color" content="#006069" />
                <meta
                    name="theme-color"
                    content="#006069"
                    media="(prefers-color-scheme: light)"
                />
                <meta
                    name="theme-color"
                    content="#006069"
                    media="(prefers-color-scheme: dark)"
                />
                <meta name="apple-mobile-web-app-capable" content="yes" />
                <meta
                    name="apple-mobile-web-app-status-bar-style"
                    content="black-translucent"
                />
                <meta name="apple-mobile-web-app-title" content="Humi" />
                <link rel="manifest" href="/manifest.webmanifest" />
                <link
                    rel="apple-touch-icon"
                    href="/icons/apple-touch-icon.png"
                />
                <link rel="preconnect" href="https://fonts.googleapis.com" />
                <link
                    rel="preconnect"
                    href="https://fonts.gstatic.com"
                    crossOrigin="anonymous"
                />
                <link
                    href="https://fonts.googleapis.com/css2?family=Inter:wght@100..900&display=swap"
                    rel="stylesheet"
                />
            </Head>

            <div
                className={
                    homeStyle
                        ? 'portal-page portal-workflow min-h-dvh overflow-x-clip'
                        : 'min-h-screen bg-white text-slate-900'
                }
            >
                <PortalToastViewport />
                <div
                    className={`mx-auto flex min-h-screen w-full flex-col bg-white px-4 ${homeStyle ? 'max-w-md pt-[max(1rem,env(safe-area-inset-top))] pb-32 sm:max-w-xl sm:px-6 md:max-w-2xl' : 'pt-4'} ${
                        homeStyle
                            ? ''
                            : fullBleed
                              ? 'max-w-none pb-0'
                              : 'max-w-md pb-28 sm:max-w-lg'
                    }`}
                >
                    {homeStyle ? (
                        <header className="portal-top-header -mx-4 -mt-[max(1rem,env(safe-area-inset-top))] rounded-b-[var(--portal-radius-surface)] bg-[var(--portal-color-accent-strong)] px-4 pt-[max(1rem,env(safe-area-inset-top))] pb-12 text-white shadow-[var(--portal-shadow-raised)] sm:-mx-6 sm:px-6">
                            <div className="flex min-h-12 items-center justify-between gap-3">
                                <a
                                    href="/portal"
                                    className="portal-pressable portal-focus-ring inline-flex min-h-11 items-center gap-2 rounded-[var(--portal-radius-control)] pr-3 text-sm font-semibold"
                                >
                                    <ArrowLeft
                                        className="size-5"
                                        aria-hidden="true"
                                    />
                                    HOME
                                </a>
                                {headerAction}
                            </div>
                            <div className="mt-4">
                                <p className="text-sm font-medium text-white/80">
                                    Humi Self Service
                                </p>
                                <h1 className="portal-display mt-1 text-3xl font-extrabold tracking-[-0.04em]">
                                    {title}
                                </h1>
                                {description ? (
                                    <p className="mt-2 max-w-lg text-sm leading-6 text-white/85">
                                        {description}
                                    </p>
                                ) : (
                                    <p className="mt-2 text-sm text-white/85">
                                        {eyebrow}
                                    </p>
                                )}
                            </div>
                        </header>
                    ) : (
                        <header className="-mx-4 mb-4 border-b border-stone-200 bg-white px-4 pb-4">
                            <div className="grid min-w-0 grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] items-center gap-2">
                                <div className="min-w-0 justify-self-start">
                                    <button
                                        type="button"
                                        onClick={() => {
                                            if (window.history.length > 1) {
                                                window.history.back();
                                                return;
                                            }

                                            window.location.href = '/portal';
                                        }}
                                        className="portal-pressable portal-focus-ring inline-flex size-10 shrink-0 items-center justify-center rounded-full border border-stone-200 bg-white text-slate-900 disabled:cursor-not-allowed disabled:opacity-55"
                                        aria-label="Kembali"
                                    >
                                        <ArrowLeft className="size-4" />
                                    </button>
                                </div>
                                <h1 className="max-w-[calc(100vw-10rem)] justify-self-center truncate text-center text-xl font-bold tracking-[0.2em] text-slate-950">
                                    {title}
                                </h1>
                                <div className="min-w-0 justify-self-end">
                                    {headerAction}
                                </div>
                            </div>
                        </header>
                    )}

                    <main
                        className={
                            homeStyle
                                ? 'relative -mt-6 min-w-0 flex-1 space-y-5'
                                : 'flex-1'
                        }
                    >
                        {children}
                    </main>

                    {hideNavbar ? null : (
                        <PortalNavbar active={active} links={links} />
                    )}
                </div>
            </div>
        </>
    );
}
