// Hallmark · audience: karyawan · use: melihat status kerja dan melakukan absensi · tone: utilitarian
// Hallmark · genre: modern-minimal · macrostructure: Operational Workbench · theme: Starline-adapted · anchor: Humi teal
// Hallmark · pre-emit critique: P4 H5 E4 S5 R4 V4 · contrast: pass (46–50) · responsive: pass (36, 59, 61–69)
import { Head, Link, usePage } from '@inertiajs/react';
import {
    AlertCircle,
    BellRing,
    CalendarDays,
    ChevronRight,
    CircleCheck,
    ClipboardCheck,
    Clock3,
    Coffee,
    HandCoins,
    History,
    LogOut,
    PackageCheck,
    ReceiptText,
    RotateCcw,
    ScanLine,
    UserCheck,
    Wallet,
} from 'lucide-react';
import type { LucideIcon } from 'lucide-react';
import {
    startTransition,
    useCallback,
    useEffect,
    useMemo,
    useRef,
    useState,
} from 'react';
import {
    Dialog,
    DialogContent,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { notifyPortal, requestApi, translatePortalError } from './lib';
import { PortalNavbar } from './navbar';
import { PortalToastViewport } from './toast';

type ShiftPayload = {
    id: number;
    code: string;
    name: string;
    start_time: string | null;
    end_time: string | null;
    is_day_off: boolean;
};

type AttendancePayload = {
    id: number;
    attendance_date: string | null;
    status: string;
    shift: ShiftPayload | null;
    check_in_at: string | null;
    break_start_at?: string | null;
    break_end_at?: string | null;
    break_duration_minutes?: number | null;
    check_out_at: string | null;
    notes: string | null;
};

type PortalSummary = {
    work_hour_quota?: {
        week_start: string; week_end: string; worked_label: string; quota_label: string;
        remaining_minutes: number; remaining_label: string; surplus_minutes: number;
        surplus_label: string; available_label: string; available_minutes: number;
        can_request_early_leave: boolean; shift_end: string | null;
        requests: { id: number; date: string; time: string; minutes: number; status: string; rejection_reason: string | null }[];
    } | null;
    user: {
        id: number;
        name: string;
        email: string;
        role: string | null;
    };
    company?: {
        name?: string | null;
        logo_url?: string | null;
    } | null;
    today: {
        date: string;
        formatted: string;
    };
    employee: {
        id: number;
        employee_code: string;
        full_name: string;
        email: string | null;
        employment_status: string | null;
        employment_type: string | null;
        is_wfa: boolean;
        face_photo_url?: string | null;
        division: { id: number; name: string } | null;
        position: { id: number; name: string } | null;
    } | null;
    quick_action: {
        shift: ShiftPayload | null;
        attendance: AttendancePayload | null;
        open_attendance: AttendancePayload | null;
        break_tracking_enabled?: boolean;
        can_clock_in: boolean;
        can_clock_out: boolean;
        can_start_break?: boolean;
        can_end_break?: boolean;
        hint: string;
    };
    cards: {
        annual_leave_days: number;
        sick_leave_days: number;
        pending_surveys: number;
        assigned_assets: number;
        attendance_penalty?: number;
        payroll_preview: {
            period: string;
            is_saved: boolean;
            generated_at: string | null;
            net_salary: string | null;
        };
    };
    notifications?: Array<{
        id: number;
        type: string;
        title: string;
        message: string;
        url: string;
        read_at: string | null;
        created_at: string;
    }>;
    notification_unread_count?: number;
    announcements: Array<{
        id: number;
        title: string;
        message: string;
        publish_at: string | null;
    }>;
    surveys: Array<{
        id: number;
        title: string;
        description: string | null;
        is_anonymous: boolean;
        questions_count: number;
        ends_at: string | null;
    }>;
    assets: Array<{
        id: number;
        asset_code: string | null;
        name: string;
        category: string | null;
        issued_at: string | null;
        condition_out: string | null;
    }>;
    timeline: Array<{
        id: string;
        type: string;
        date: string;
        month_label: string;
        day_label: string;
        title: string;
        subtitle: string;
        chip: string;
    }>;
    links: {
        attendance: string;
        backup_attendance?: string;
        leaves: string;
        overtimes: string;
        kasbons?: string;
        reimbursements?: string;
        business_trips?: string;
        exit_checklist?: string;
        payroll: string;
        activity?: string;
        profile?: string;
        dashboard: string;
    };
    features?: {
        business_travel?: boolean;
        exit_checklist?: boolean;
        medical_benefits?: boolean;
        kasbon?: boolean;
        backup_attendance?: boolean;
    };
};

type AttendanceFocusState = {
    description: string;
    href: string;
    actionLabel: string;
};

type AttentionItem = {
    key: string;
    label: string;
    title: string;
    href: string;
    icon: LucideIcon;
};

const fallbackLinks: PortalSummary['links'] = {
    attendance: '/portal/attendance',
    backup_attendance: '/portal/backup-attendance',
    leaves: '/portal/leaves',
    overtimes: '/portal/overtimes',
    reimbursements: '/portal/reimbursements',
    business_trips: '/portal/business-trips',
    exit_checklist: '/portal/exit-checklist',
    payroll: '/portal/payroll',
    activity: '/portal/activity',
    profile: '/portal/profile',
    dashboard: '/portal',
};

const quickLinks = [
    { key: 'attendance', label: 'Absensi', icon: ScanLine },
    { key: 'backup_attendance', label: 'Backup', icon: UserCheck },
    { key: 'leaves', label: 'Cuti', icon: CalendarDays },
    { key: 'overtimes', label: 'Lembur', icon: Clock3 },
    { key: 'kasbons', label: 'Kasbon', icon: HandCoins },
    { key: 'reimbursements', label: 'Reimburse', icon: ReceiptText },
    { key: 'business_trips', label: 'Dinas', icon: CalendarDays },
    { key: 'exit_checklist', label: 'Exit Checklist', icon: ReceiptText },
    { key: 'payroll', label: 'Payroll', icon: Wallet },
] as const;

const quickLinkPastels: Record<
    string,
    {
        card: string;
        badge: string;
        label: string;
    }
> = {
    attendance: {
        card: 'bg-emerald-50/80 border-emerald-200/80 hover:bg-emerald-100/70',
        badge: 'bg-emerald-100/90 text-emerald-700',
        label: 'text-emerald-950',
    },
    backup_attendance: {
        card: 'bg-sky-50/80 border-sky-200/80 hover:bg-sky-100/70',
        badge: 'bg-sky-100/90 text-sky-700',
        label: 'text-sky-950',
    },
    leaves: {
        card: 'bg-amber-50/80 border-amber-200/80 hover:bg-amber-100/70',
        badge: 'bg-amber-100/90 text-amber-700',
        label: 'text-amber-950',
    },
    overtimes: {
        card: 'bg-purple-50/80 border-purple-200/80 hover:bg-purple-100/70',
        badge: 'bg-purple-100/90 text-purple-700',
        label: 'text-purple-950',
    },
    kasbons: {
        card: 'bg-rose-50/80 border-rose-200/80 hover:bg-rose-100/70',
        badge: 'bg-rose-100/90 text-rose-700',
        label: 'text-rose-950',
    },
    reimbursements: {
        card: 'bg-indigo-50/80 border-indigo-200/80 hover:bg-indigo-100/70',
        badge: 'bg-indigo-100/90 text-indigo-700',
        label: 'text-indigo-950',
    },
    payroll: {
        card: 'bg-teal-50/80 border-teal-200/80 hover:bg-teal-100/70',
        badge: 'bg-teal-100/90 text-teal-700',
        label: 'text-teal-950',
    },
};

const defaultQuickLinkPastel = {
    card: 'border-[var(--portal-color-accent)] bg-[var(--portal-color-surface-glass)] hover:bg-[var(--portal-color-surface)]',
    badge: 'bg-[var(--portal-color-accent-subtle)] text-[var(--portal-color-accent-strong)]',
    label: 'text-[var(--portal-color-ink)]',
};

const formatRupiah = (amount: number | string | null | undefined) => {
    const num = Math.round(Number(amount ?? 0));
    return `Rp ${num.toLocaleString('id-ID')}`;
};

const formatTime = (value: string | null) => {
    if (!value) {
        return '—';
    }

    const date = new Date(value);

    if (Number.isNaN(date.getTime())) {
        return value;
    }

    return new Intl.DateTimeFormat('id-ID', {
        hour: '2-digit',
        minute: '2-digit',
        hour12: false,
    })
        .format(date)
        .replace('.', ':');
};

const resolveAttendanceFocus = (
    summary: PortalSummary | null,
): AttendanceFocusState => {
    const action = summary?.quick_action;
    const attendanceHref =
        summary?.links.attendance ?? fallbackLinks.attendance;

    if (action?.shift?.is_day_off) {
        return {
            description: action.hint,
            href: attendanceHref,
            actionLabel: 'Lihat jadwal',
        };
    }

    if (action?.can_clock_in) {
        return {
            description: action.hint,
            href: '/portal/check-in',
            actionLabel: 'Mulai kerja',
        };
    }

    if (action?.can_clock_out) {
        return {
            description: action.hint,
            href: '/portal/check-out',
            actionLabel: 'Selesaikan kerja',
        };
    }

    return {
        description: action?.hint ?? 'Lihat rincian kehadiran Anda.',
        href: attendanceHref,
        actionLabel: 'Lihat absensi',
    };
};

const isBreakPendingBeforeClockOut = (
    quickAction: PortalSummary['quick_action'] | null | undefined,
): boolean =>
    Boolean(
        quickAction?.can_clock_out &&
        (quickAction.can_start_break || quickAction.can_end_break),
    );

const initials = (value: string) =>
    value
        .split(' ')
        .slice(0, 2)
        .map((part) => part[0] ?? '')
        .join('')
        .slice(0, 2)
        .toUpperCase();

export default function PortalPage() {
    const { companyLogoUrl } = usePage<{ companyLogoUrl?: string | null }>()
        .props;
    const [summary, setSummary] = useState<PortalSummary | null>(null);
    const [isLoading, setIsLoading] = useState(true);
    const [loadFailed, setLoadFailed] = useState(false);
    const [reloadKey, setReloadKey] = useState(0);
    const [isBreakSubmitting, setIsBreakSubmitting] = useState(false);
    const [notificationsOpen, setNotificationsOpen] = useState(false);
    const [earlyLeaveOpen, setEarlyLeaveOpen] = useState(false);
    const [departureAt, setDepartureAt] = useState('');
    const [departureReason, setDepartureReason] = useState('');
    const [departureError, setDepartureError] = useState('');
    const [sendingDeparture, setSendingDeparture] = useState(false);
    const notificationButtonRef = useRef<HTMLButtonElement>(null);
    const [logoutConfirmOpen, setLogoutConfirmOpen] = useState(false);
    const cancelLogoutRef = useRef<HTMLButtonElement>(null);

    const effectiveAvatarUrl =
        summary?.employee?.face_photo_url ||
        summary?.company?.logo_url ||
        companyLogoUrl;

    useEffect(() => {
        let cancelled = false;

        const loadSummary = async () => {
            setIsLoading(true);
            setLoadFailed(false);

            try {
                const response = await requestApi<PortalSummary>(
                    '/portal/api/summary?view=home',
                );

                if (cancelled) {
                    return;
                }

                startTransition(() => {
                    setSummary(response.data);
                    setIsLoading(false);
                });
            } catch (loadError) {
                if (cancelled) {
                    return;
                }

                notifyPortal(
                    'error',
                    loadError instanceof Error
                        ? translatePortalError(
                              loadError.message,
                              'Data HSS tidak bisa dimuat.',
                          )
                        : 'Data HSS tidak bisa dimuat.',
                );
                setLoadFailed(true);
                setIsLoading(false);
            }
        };

        void loadSummary();

        return () => {
            cancelled = true;
        };
    }, [reloadKey]);

    useEffect(() => {
        if (!logoutConfirmOpen) {
            return;
        }

        cancelLogoutRef.current?.focus();

        const closeOnEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape') {
                setLogoutConfirmOpen(false);
            }
        };

        window.addEventListener('keydown', closeOnEscape);

        return () => window.removeEventListener('keydown', closeOnEscape);
    }, [logoutConfirmOpen]);

    const headlineName =
        summary?.employee?.full_name ?? summary?.user.name ?? 'Pengguna';
    const firstName = headlineName.split(' ')[0] ?? headlineName;
    const links = summary?.links ?? fallbackLinks;
    const visibleQuickLinks = useMemo(
        () =>
            quickLinks.filter((item) => {
                if (item.key === 'exit_checklist') return summary?.features?.exit_checklist === true;
                if (item.key === 'business_trips') return summary?.features?.business_travel === true;
                if (item.key === 'kasbons') {
                    return summary?.features?.kasbon === true;
                }
                if (item.key === 'backup_attendance') {
                    return summary?.features?.backup_attendance === true;
                }
                return true;
            }),
        [summary],
    );
    const attendanceFocus = useMemo(
        () => resolveAttendanceFocus(summary),
        [summary],
    );
    const currentAttendance =
        summary?.quick_action.open_attendance ??
        summary?.quick_action.attendance ??
        null;
    const isAwaitingBreakCompletion = isBreakPendingBeforeClockOut(
        summary?.quick_action,
    );
    const handleBreakAction = async (phase: 'start' | 'end') => {
        if (!currentAttendance?.id || isBreakSubmitting) {
            return;
        }
        setIsBreakSubmitting(true);
        try {
            const endpoint =
                phase === 'start'
                    ? `/portal/api/attendances/${currentAttendance.id}/break-start`
                    : `/portal/api/attendances/${currentAttendance.id}/break-end`;
            const response = await requestApi<AttendancePayload>(
                endpoint,
                'POST',
            );
            notifyPortal(
                'success',
                response.message ||
                    (phase === 'start'
                        ? 'Mulai istirahat berhasil dicatat.'
                        : 'Selesai istirahat berhasil dicatat.'),
            );
            setReloadKey((value) => value + 1);
        } catch (breakError) {
            notifyPortal(
                'error',
                breakError instanceof Error
                    ? translatePortalError(
                          breakError.message,
                          'Gagal mencatat istirahat.',
                      )
                    : 'Gagal mencatat istirahat.',
            );
        } finally {
            setIsBreakSubmitting(false);
        }
    };
    const attentionItems = useMemo<AttentionItem[]>(() => {
        const items: AttentionItem[] = [];
        const announcement = summary?.announcements[0];
        const survey = summary?.surveys[0];
        const asset = summary?.assets[0];

        if (announcement) {
            items.push({
                key: `announcement-${announcement.id}`,
                label: 'Pengumuman terbaru',
                title: announcement.title,
                href: '/portal/announcements',
                icon: BellRing,
            });
        }

        if (survey) {
            items.push({
                key: `survey-${survey.id}`,
                label: 'Perlu diisi',
                title: survey.title,
                href: '/portal/surveys',
                icon: ClipboardCheck,
            });
        }

        if (asset) {
            items.push({
                key: `asset-${asset.id}`,
                label: 'Aset dititipkan',
                title: asset.name,
                href: '/portal/assets',
                icon: PackageCheck,
            });
        }

        return items;
    }, [summary?.announcements, summary?.assets, summary?.surveys]);

    const [readingNotification, setReadingNotification] = useState<
        number | null
    >(null);
    const unreadNotifications = summary?.notification_unread_count ?? 0;
    const notificationEmployeeId = summary?.employee?.id;
    const loadEmployeeNotifications = useCallback(
        async (silent = false) => {
            if (!notificationEmployeeId) return;
            try {
                const response = await requestApi<{
                    items: NonNullable<PortalSummary['notifications']>;
                    unread_count: number;
                }>('/portal/api/notifications');
                setSummary((current) =>
                    current
                        ? {
                              ...current,
                              notifications: response.data.items,
                              notification_unread_count:
                                  response.data.unread_count,
                          }
                        : current,
                );
            } catch (error) {
                if (!silent)
                    notifyPortal(
                        'error',
                        error instanceof Error
                            ? error.message
                            : 'Pemberitahuan belum dapat dimuat.',
                    );
            }
        },
        [notificationEmployeeId],
    );
    useEffect(() => {
        let refreshedAt = Date.now();
        const refreshWhenVisible = () => {
            if (
                document.visibilityState !== 'visible' ||
                Date.now() - refreshedAt < 60_000
            )
                return;
            refreshedAt = Date.now();
            void loadEmployeeNotifications(true);
        };
        window.addEventListener('focus', refreshWhenVisible);
        document.addEventListener('visibilitychange', refreshWhenVisible);
        return () => {
            window.removeEventListener('focus', refreshWhenVisible);
            document.removeEventListener(
                'visibilitychange',
                refreshWhenVisible,
            );
        };
    }, [loadEmployeeNotifications]);

    const openEmployeeNotification = async (
        notification: NonNullable<PortalSummary['notifications']>[number],
    ) => {
        if (readingNotification !== null) return;
        setReadingNotification(notification.id);
        try {
            await requestApi(
                `/portal/api/notifications/${notification.id}/read`,
                'POST',
            );
            window.location.assign(notification.url);
        } catch (error) {
            notifyPortal(
                'error',
                error instanceof Error
                    ? error.message
                    : 'Pemberitahuan belum bisa dibuka. Silakan coba lagi.',
            );
        } finally {
            setReadingNotification(null);
        }
    };

    const notificationItems = [
        ...(summary?.announcements ?? []).map((item) => ({
            key: `announcement-${item.id}`,
            title: item.title,
            label: 'Pengumuman',
            href: '/portal/announcements',
            icon: BellRing,
        })),
        ...(summary?.surveys ?? []).map((item) => ({
            key: `survey-${item.id}`,
            title: item.title,
            label: 'Survei',
            href: '/portal/surveys',
            icon: ClipboardCheck,
        })),
        ...(summary?.assets ?? []).map((item) => ({
            key: `asset-${item.id}`,
            title: item.name,
            label: 'Aset',
            href: '/portal/assets',
            icon: PackageCheck,
        })),
    ];

    return (
        <>
            <Head title="HSS (Humi Self-service)">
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

            <div className="portal-page min-h-screen overflow-x-clip bg-white">
                <PortalToastViewport />
                <div className="mx-auto flex min-h-screen w-full max-w-md flex-col px-4 pt-[max(1rem,env(safe-area-inset-top))] pb-32 sm:max-w-xl sm:px-6 md:max-w-2xl">
                    <div className="portal-top-header -mx-4 -mt-[max(1rem,env(safe-area-inset-top))] rounded-b-[var(--portal-radius-surface)] bg-[var(--portal-color-accent-strong)] px-4 pt-[max(1rem,env(safe-area-inset-top))] pb-28 shadow-[var(--portal-shadow-raised)] sm:-mx-6 sm:px-6 sm:pb-32">
                        <header className="flex items-center justify-between gap-4 py-2">
                            <a
                                href={links.profile ?? fallbackLinks.profile}
                                className="portal-pressable portal-focus-ring flex min-h-14 min-w-0 items-center gap-3 rounded-[var(--portal-radius-control)] pr-2"
                                aria-label="Buka profil"
                            >
                                <span className="relative flex size-12 shrink-0 items-center justify-center overflow-hidden rounded-full bg-white/15 font-bold text-[var(--portal-color-paper)]">
                                    <span>{initials(headlineName)}</span>
                                    {effectiveAvatarUrl ? (
                                        <img
                                            src={effectiveAvatarUrl}
                                            alt={headlineName}
                                            className="absolute inset-0 size-full rounded-full bg-white object-cover"
                                            onError={(e) => {
                                                e.currentTarget.style.display =
                                                    'none';
                                            }}
                                        />
                                    ) : null}
                                </span>
                                <span className="min-w-0 text-left">
                                    <span className="block text-[1.15rem] font-bold text-[var(--portal-color-paper)]">
                                        Halo, {firstName}
                                    </span>
                                    <span className="block truncate text-xs font-normal text-[var(--portal-color-paper)]">
                                        {summary?.employee?.position?.name ??
                                            'HSS (Humi Self-service)'}
                                    </span>
                                </span>
                            </a>
                            <div className="flex shrink-0 items-center gap-2">
                                <button
                                    type="button"
                                    ref={notificationButtonRef}
                                    onClick={() => {
                                        setNotificationsOpen(true);
                                        void loadEmployeeNotifications();
                                    }}
                                    disabled={!summary}
                                    className="portal-pressable portal-focus-ring relative inline-flex size-11 items-center justify-center rounded-full bg-orange-600 text-white transition-colors hover:bg-orange-700 disabled:opacity-60"
                                    aria-label={
                                        summary
                                            ? `Buka pemberitahuan, ${unreadNotifications} belum dibaca`
                                            : 'Memuat pemberitahuan'
                                    }
                                    aria-haspopup="dialog"
                                    aria-expanded={notificationsOpen}
                                >
                                    <BellRing
                                        className="size-5"
                                        aria-hidden="true"
                                    />
                                    <span
                                        className="absolute -top-1 -right-1 flex min-h-5 min-w-5 items-center justify-center rounded-full border-2 border-white bg-red-600 px-1 text-xs font-bold text-white tabular-nums"
                                        aria-hidden="true"
                                    >
                                        {summary ? unreadNotifications : '…'}
                                    </span>
                                </button>
                                <button
                                    type="button"
                                    onClick={() => setLogoutConfirmOpen(true)}
                                    className="portal-pressable portal-focus-ring inline-flex size-11 shrink-0 items-center justify-center text-white transition-opacity hover:opacity-75"
                                    aria-label="Keluar dari HSS"
                                >
                                    <LogOut className="size-5" />
                                </button>
                            </div>
                        </header>
                    </div>

                    <main className="flex-1 pt-0">
                        {isLoading ? <PortalHomeSkeleton /> : null}

                        {loadFailed ? (
                            <section className="rounded-[var(--portal-radius-surface)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] p-5">
                                <RotateCcw className="size-6 text-[var(--portal-color-accent-strong)]" />
                                <h1 className="portal-display mt-4 text-xl font-bold">
                                    Data HSS belum termuat
                                </h1>
                                <p className="mt-2 text-sm leading-6 text-[var(--portal-color-muted)]">
                                    Periksa koneksi Anda, lalu muat ulang data
                                    HSS.
                                </p>
                                <button
                                    type="button"
                                    onClick={() =>
                                        setReloadKey((current) => current + 1)
                                    }
                                    className="portal-pressable portal-focus-ring mt-5 inline-flex min-h-11 items-center justify-center rounded-[var(--portal-radius-control)] bg-[var(--portal-color-ink)] px-5 text-sm font-semibold whitespace-nowrap text-[var(--portal-color-paper)]"
                                >
                                    Muat ulang
                                </button>
                            </section>
                        ) : null}

                        {!isLoading && !loadFailed ? (
                            <div className="space-y-7 pb-3">
                                <section
                                    className="-mt-24 overflow-hidden rounded-[var(--portal-radius-surface)] border border-white/70 bg-[var(--portal-color-surface)] shadow-[var(--portal-shadow-float)] sm:-mt-28"
                                    aria-live="polite"
                                >
                                    <div className="border-b border-[var(--portal-color-rule)] bg-[var(--portal-color-accent-soft)] px-4 py-3 sm:px-5">
                                        <div className="flex items-center justify-between gap-3">
                                            <span className="portal-tabular min-w-0 truncate text-xs font-semibold text-[var(--portal-color-ink-soft)]">
                                                {summary?.today.formatted}
                                            </span>
                                            <span className="portal-tabular shrink-0 text-xs font-bold text-[var(--portal-color-accent-strong)]">
                                                {summary?.quick_action.shift
                                                    ?.code ?? '—'}
                                            </span>
                                        </div>
                                    </div>

                                    <div className="px-4 py-4 sm:px-5">
                                        <dl className="portal-tabular grid grid-cols-2 divide-x divide-[var(--portal-color-rule)]">
                                            <div className="min-w-0 pr-4">
                                                <dt className="text-xs font-medium text-[var(--portal-color-muted)]">
                                                    Jam masuk
                                                </dt>
                                                <dd className="portal-display mt-1 text-3xl font-extrabold tracking-[-0.05em]">
                                                    {formatTime(
                                                        currentAttendance?.check_in_at ??
                                                            null,
                                                    )}
                                                </dd>
                                            </div>
                                            <div className="min-w-0 pl-4">
                                                <dt className="text-xs font-medium text-[var(--portal-color-muted)]">
                                                    Jam pulang
                                                </dt>
                                                <dd className="portal-display mt-1 text-3xl font-extrabold tracking-[-0.05em]">
                                                    {formatTime(
                                                        currentAttendance?.check_out_at ??
                                                            null,
                                                    )}
                                                </dd>
                                            </div>
                                        </dl>

                                        {(summary?.quick_action
                                            .break_tracking_enabled ||
                                            currentAttendance?.break_start_at) && (
                                            <div className="mt-3 flex flex-wrap items-center justify-between gap-2 rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface-raised)] px-3 py-2 text-xs">
                                                <span className="inline-flex items-center gap-1.5 font-medium text-[var(--portal-color-ink-soft)]">
                                                    <Coffee className="size-3.5 text-amber-600" />
                                                    Istirahat
                                                </span>
                                                <span className="portal-tabular font-semibold text-[var(--portal-color-ink)]">
                                                    {currentAttendance?.break_start_at
                                                        ? currentAttendance?.break_end_at
                                                            ? `${formatTime(currentAttendance.break_start_at)} – ${formatTime(currentAttendance.break_end_at)}${
                                                                  currentAttendance.break_duration_minutes !==
                                                                      null &&
                                                                  currentAttendance.break_duration_minutes !==
                                                                      undefined
                                                                      ? ` (${currentAttendance.break_duration_minutes} mnt)`
                                                                      : ''
                                                              }`
                                                            : `Sedang istirahat sejak ${formatTime(currentAttendance.break_start_at)}`
                                                        : 'Belum istirahat'}
                                                </span>
                                            </div>
                                        )}

                                        <div className="mt-4 flex flex-col gap-2.5 sm:flex-row">
                                            {(summary?.quick_action
                                                .can_start_break ||
                                                summary?.quick_action
                                                    .can_end_break) && (
                                                <button
                                                    type="button"
                                                    disabled={isBreakSubmitting}
                                                    autoFocus={
                                                        isAwaitingBreakCompletion
                                                    }
                                                    onClick={() =>
                                                        void handleBreakAction(
                                                            summary.quick_action
                                                                .can_start_break
                                                                ? 'start'
                                                                : 'end',
                                                        )
                                                    }
                                                    className={`portal-pressable portal-focus-ring flex min-h-12 flex-1 items-center justify-between rounded-[var(--portal-radius-control)] px-4 text-sm font-bold whitespace-nowrap text-white shadow-sm ring-2 ring-offset-2 transition-colors disabled:opacity-60 ${
                                                        summary.quick_action
                                                            .can_start_break
                                                            ? 'bg-[#fb8500] ring-[#fb8500]/30 hover:bg-[#e07700]'
                                                            : 'bg-emerald-700 ring-emerald-700/30 hover:bg-emerald-800'
                                                    }`}
                                                >
                                                    <span>
                                                        {isBreakSubmitting
                                                            ? 'Menyimpan...'
                                                            : summary
                                                                    .quick_action
                                                                    .can_start_break
                                                              ? 'Mulai Istirahat'
                                                              : 'Selesai Istirahat'}
                                                    </span>
                                                    <Coffee className="size-5" />
                                                </button>
                                            )}

                                            {!isAwaitingBreakCompletion && (
                                                <a
                                                    href={attendanceFocus.href}
                                                    className="portal-pressable portal-focus-ring flex min-h-12 flex-1 items-center justify-between rounded-[var(--portal-radius-control)] bg-[#fb8500] px-4 text-sm font-bold whitespace-nowrap text-white shadow-sm transition-colors hover:bg-[#e07700]"
                                                >
                                                    {
                                                        attendanceFocus.actionLabel
                                                    }
                                                    <ChevronRight className="size-5" />
                                                </a>
                                            )}
                                        </div>

                                        {isAwaitingBreakCompletion && (
                                            <p className="mt-2.5 text-xs text-[var(--portal-color-muted)]">
                                                Tombol Selesaikan kerja akan
                                                muncul setelah data istirahat
                                                selesai direkam.
                                            </p>
                                        )}
                                    </div>
                                </section>

                                {summary?.work_hour_quota && (
                                    <section className="rounded-[var(--portal-radius-surface)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] p-4 sm:p-5" aria-labelledby="weekly-work-quota">
                                        <div className="flex items-center justify-between gap-3">
                                            <div>
                                                <h2 id="weekly-work-quota" className="text-sm font-bold">Jam Kerja Mingguan</h2>
                                                <p className="mt-0.5 text-xs text-[var(--portal-color-muted)]">{summary.work_hour_quota.week_start} s.d. {summary.work_hour_quota.week_end}</p>
                                            </div>
                                            <p className="portal-tabular text-lg font-bold">{summary.work_hour_quota.worked_label} / {summary.work_hour_quota.quota_label}</p>
                                        </div>
                                        {summary.work_hour_quota.can_request_early_leave && (
                                            <button
                                                type="button"
                                                className="portal-focus-ring portal-primary-bg mt-3 min-h-10 w-full rounded-[var(--portal-radius-control)] px-4 text-xs font-semibold text-white"
                                                onClick={() => {
                                                    setDepartureAt('');
                                                    setDepartureReason('');
                                                    setDepartureError('');
                                                    setEarlyLeaveOpen(true);
                                                }}
                                            >
                                                Ajukan Pulang Mendahului
                                            </button>
                                        )}
                                        {summary.work_hour_quota.requests.length > 0 && (
                                            <div className="mt-3 space-y-1.5 border-t border-[var(--portal-color-rule)] pt-2.5 text-xs text-[var(--portal-color-muted)]">
                                                {summary.work_hour_quota.requests.map((request) => (
                                                    <p key={request.id}>
                                                        {request.date}, {request.time} ({request.minutes} mnt) ·{' '}
                                                        <span className="font-semibold text-[var(--portal-color-ink)]">
                                                            {request.status === 'pending'
                                                                ? 'Menunggu approval'
                                                                : request.status === 'approved'
                                                                  ? 'Disetujui'
                                                                  : 'Ditolak'}
                                                        </span>
                                                        {request.rejection_reason ? `: ${request.rejection_reason}` : ''}
                                                    </p>
                                                ))}
                                            </div>
                                        )}
                                    </section>
                                )}
                                <section aria-labelledby="quick-menu">
                                    <h2
                                        id="quick-menu"
                                        className="portal-display text-[0.95rem] font-extrabold tracking-[-0.04em]"
                                    >
                                        Quick Menu
                                    </h2>
                                    <div className="portal-horizontal-scroll -mx-4 mt-3 overflow-x-auto px-4 pb-2 sm:-mx-6 sm:px-6">
                                        <ul
                                            aria-label="Quick Menu"
                                            className="flex w-max gap-3"
                                        >
                                            {visibleQuickLinks.map((item) => {
                                                const href =
                                                    links[
                                                        item.key as keyof PortalSummary['links']
                                                    ] ?? '#';
                                                const pastel =
                                                    quickLinkPastels[
                                                        item.key
                                                    ] ?? defaultQuickLinkPastel;
                                                return (
                                                    <li
                                                        key={item.key}
                                                        className="w-32 shrink-0"
                                                    >
                                                        <a
                                                            href={href}
                                                            className={`portal-pressable portal-focus-ring flex min-h-24 flex-col justify-between rounded-[var(--portal-radius-control)] border p-3.5 shadow-[var(--portal-shadow-raised)] transition-colors ${pastel.card}`}
                                                        >
                                                            <span
                                                                className={`flex size-8 items-center justify-center rounded-lg ${pastel.badge}`}
                                                            >
                                                                <item.icon className="size-4.5" />
                                                            </span>
                                                            <span
                                                                className={`text-sm font-semibold whitespace-nowrap ${pastel.label}`}
                                                            >
                                                                {item.label}
                                                            </span>
                                                        </a>
                                                    </li>
                                                );
                                            })}
                                        </ul>
                                    </div>
                                </section>

                                <section aria-labelledby="statistik-karyawan">
                                    <h2
                                        id="statistik-karyawan"
                                        className="portal-display text-[0.95rem] font-extrabold tracking-[-0.04em]"
                                    >
                                        Statistik
                                    </h2>
                                    <div className="mt-3 grid grid-cols-2 gap-2 sm:gap-3">
                                        <SummaryCard
                                            label="Cuti tahunan"
                                            value={`${summary?.cards.annual_leave_days ?? 0} hari`}
                                            icon={CalendarDays}
                                            cardClassName="border-purple-200/80 bg-purple-50/70"
                                            labelClassName="text-purple-800/80"
                                            badgeClassName="bg-purple-100/90 text-purple-700"
                                            valueClassName="text-purple-950"
                                        />
                                        <a
                                            href={links.attendance}
                                            className="portal-pressable portal-focus-ring rounded-[var(--portal-radius-control)] border border-red-200/80 bg-red-50/70 p-3 shadow-[var(--portal-shadow-raised)] transition-colors"
                                        >
                                            <span className="flex items-center justify-between gap-2 text-red-800/80">
                                                <span className="text-xs font-medium">
                                                    Denda absensi
                                                </span>
                                                <span className="flex size-6 items-center justify-center rounded-md bg-red-100/90 text-red-700">
                                                    {(summary?.cards
                                                        .attendance_penalty ??
                                                        0) > 0 ? (
                                                        <AlertCircle className="size-3.5" />
                                                    ) : (
                                                        <CircleCheck className="size-3.5" />
                                                    )}
                                                </span>
                                            </span>
                                            <span className="portal-tabular mt-3 block text-sm font-bold text-red-950">
                                                {formatRupiah(
                                                    summary?.cards
                                                        .attendance_penalty ??
                                                        0,
                                                )}
                                            </span>
                                        </a>
                                    </div>
                                </section>

                                {attentionItems.length > 0 ? (
                                    <section
                                        id="attention"
                                        aria-labelledby="perlu-perhatian"
                                    >
                                        <div className="flex items-end justify-between gap-4">
                                            <div>
                                                <p className="text-xs font-semibold tracking-[0.16em] text-[var(--portal-color-muted)] uppercase">
                                                    Prioritas
                                                </p>
                                                <h2
                                                    id="perlu-perhatian"
                                                    className="portal-display mt-1 text-xl font-extrabold tracking-[-0.04em]"
                                                >
                                                    Perlu perhatian
                                                </h2>
                                            </div>
                                            <span className="portal-tabular rounded-full bg-[var(--portal-color-accent-soft)] px-2.5 py-1 text-xs font-bold text-[var(--portal-color-accent-strong)]">
                                                {attentionItems.length}
                                            </span>
                                        </div>
                                        <div className="mt-4 overflow-hidden rounded-[var(--portal-radius-surface)] border border-white/70 bg-[var(--portal-color-surface-glass)] shadow-[var(--portal-shadow-raised)]">
                                            {attentionItems.map(
                                                (item, index) => (
                                                    <a
                                                        key={item.key}
                                                        href={item.href}
                                                        className={`portal-pressable portal-focus-ring flex min-h-16 items-center gap-3 px-4 py-3 ${index > 0 ? 'border-t border-[var(--portal-color-rule)]' : ''}`}
                                                    >
                                                        <span className="flex size-10 shrink-0 items-center justify-center rounded-full bg-[var(--portal-color-accent-soft)] text-[var(--portal-color-accent-strong)]">
                                                            <item.icon className="size-5" />
                                                        </span>
                                                        <span className="min-w-0 flex-1">
                                                            <span className="block text-xs text-[var(--portal-color-muted)]">
                                                                {item.label}
                                                            </span>
                                                            <span className="mt-0.5 block truncate text-sm font-semibold">
                                                                {item.title}
                                                            </span>
                                                        </span>
                                                        <ChevronRight className="size-4 shrink-0 text-[var(--portal-color-muted)]" />
                                                    </a>
                                                ),
                                            )}
                                        </div>
                                    </section>
                                ) : null}

                                <section aria-labelledby="aktivitas-terbaru">
                                    <div className="flex items-center justify-between gap-4">
                                        <div>
                                            <p className="text-xs font-semibold tracking-[0.16em] text-[var(--portal-color-muted)] uppercase">
                                                Riwayat
                                            </p>
                                            <h2
                                                id="aktivitas-terbaru"
                                                className="portal-display mt-1 text-xl font-extrabold tracking-[-0.04em]"
                                            >
                                                Aktivitas terbaru
                                            </h2>
                                        </div>
                                        <a
                                            href={
                                                links.activity ??
                                                fallbackLinks.activity
                                            }
                                            className="portal-focus-ring rounded-md text-sm font-semibold whitespace-nowrap text-[var(--portal-color-accent-strong)]"
                                        >
                                            Lihat semua
                                        </a>
                                    </div>
                                    {summary?.timeline.length ? (
                                        <ol className="mt-4 overflow-hidden rounded-[var(--portal-radius-surface)] border border-white/70 bg-[var(--portal-color-surface-glass)] px-4 shadow-[var(--portal-shadow-raised)]">
                                            {summary.timeline
                                                .slice(0, 3)
                                                .map((item, index) => (
                                                    <li
                                                        key={item.id}
                                                        className={`grid grid-cols-[2.75rem_minmax(0,1fr)] gap-3 py-3.5 ${index > 0 ? 'border-t border-[var(--portal-color-rule)]' : ''}`}
                                                    >
                                                        <time
                                                            dateTime={item.date}
                                                            className="portal-tabular text-center"
                                                        >
                                                            <span className="block text-[10px] font-semibold tracking-[0.08em] text-[var(--portal-color-muted)] uppercase">
                                                                {
                                                                    item.month_label
                                                                }
                                                            </span>
                                                            <span className="portal-display block text-xl font-extrabold">
                                                                {item.day_label}
                                                            </span>
                                                        </time>
                                                        <div className="min-w-0 border-l border-[var(--portal-color-rule)] pl-3">
                                                            <p className="text-sm font-semibold">
                                                                {item.title}
                                                            </p>
                                                            <p className="mt-1 truncate text-sm text-[var(--portal-color-muted)]">
                                                                {item.subtitle}
                                                            </p>
                                                        </div>
                                                    </li>
                                                ))}
                                        </ol>
                                    ) : (
                                        <div className="mt-4 flex items-center gap-3 rounded-[var(--portal-radius-surface)] border border-white/70 bg-[var(--portal-color-surface-glass)] p-4 shadow-[var(--portal-shadow-raised)]">
                                            <History className="size-5 text-[var(--portal-color-muted)]" />
                                            <div className="min-w-0">
                                                <p className="text-sm font-semibold">
                                                    Belum ada aktivitas terbaru
                                                </p>
                                                <a
                                                    href={links.attendance}
                                                    className="portal-focus-ring mt-1 inline-flex rounded text-sm whitespace-nowrap text-[var(--portal-color-accent-strong)]"
                                                >
                                                    Buka riwayat absensi
                                                </a>
                                            </div>
                                        </div>
                                    )}
                                </section>
                            </div>
                        ) : null}
                    </main>

                    <PortalNavbar active="home" links={links} />
                </div>

                <Dialog open={earlyLeaveOpen} onOpenChange={setEarlyLeaveOpen}>
                    <DialogContent aria-describedby="quota-departure-help" className="sm:max-w-md">
                        <DialogTitle>Ajukan Pulang Mendahului</DialogTitle>
                        <p id="quota-departure-help" className="text-sm">Surplus tersedia {summary?.work_hour_quota?.available_label}. Waktu mengikuti zona shift ({summary?.work_hour_quota?.shift_end?.slice(-6)}). Harus disetujui sebelum waktu pulang yang diminta.</p>
                        <form className="space-y-4" onSubmit={async (event) => {
                            event.preventDefault(); setSendingDeparture(true); setDepartureError('');
                            try {
                                const offset = summary?.work_hour_quota?.shift_end?.slice(-6) ?? '+08:00';
                                const response = await requestApi<{ id: number }>('/portal/api/quota-early-leave', 'POST', { departure_at: `${departureAt}:00${offset}`, reason: departureReason });
                                notifyPortal('success', response.message ?? 'Pengajuan dikirim.');
                                setEarlyLeaveOpen(false); setReloadKey((current) => current + 1);
                            } catch (error) { setDepartureError(error instanceof Error ? error.message : 'Pengajuan gagal. Coba lagi.'); }
                            finally { setSendingDeparture(false); }
                        }}>
                            <label className="grid gap-2 text-sm">Tanggal dan jam pulang<Input type="datetime-local" required value={departureAt} onChange={(event) => setDepartureAt(event.target.value)} /></label>
                            <label className="grid gap-2 text-sm">Alasan<textarea required maxLength={800} rows={3} className="rounded-md border bg-background p-3" value={departureReason} onChange={(event) => setDepartureReason(event.target.value)} /></label>
                            {departureError && <p role="alert" className="text-sm text-red-700">{departureError}</p>}
                            <p className="text-xs text-muted-foreground">Persetujuan membebaskan potongan sesuai menit yang disetujui. Tetap lakukan absensi pulang saat meninggalkan tempat kerja.</p>
                            <button type="submit" disabled={sendingDeparture} className="portal-primary-bg min-h-11 w-full rounded-lg px-4 text-sm font-semibold text-white disabled:opacity-60">{sendingDeparture ? 'Mengirim...' : 'Kirim Pengajuan'}</button>
                        </form>
                    </DialogContent>
                </Dialog>
                <Dialog
                    open={notificationsOpen}
                    onOpenChange={setNotificationsOpen}
                >
                    <DialogContent
                        className="portal-page max-h-[85dvh] overflow-y-auto bg-white text-[var(--portal-color-ink)]"
                        aria-describedby={undefined}
                        onCloseAutoFocus={(event) => {
                            event.preventDefault();
                            notificationButtonRef.current?.focus();
                        }}
                    >
                        <DialogTitle className="portal-display text-xl font-bold">
                            {unreadNotifications} pesan
                        </DialogTitle>
                        <div className="divide-y divide-[var(--portal-color-rule)]">
                            {(summary?.notifications ?? []).map((item) => (
                                <button
                                    key={`personal-${item.id}`}
                                    type="button"
                                    disabled={readingNotification !== null}
                                    onClick={() =>
                                        void openEmployeeNotification(item)
                                    }
                                    className="portal-focus-ring portal-pressable flex min-h-16 w-full items-start gap-3 py-3 text-left disabled:opacity-60"
                                >
                                    <BellRing
                                        className={`mt-1 size-5 shrink-0 ${item.read_at ? 'text-[var(--portal-color-muted)]' : 'text-orange-700'}`}
                                        aria-hidden="true"
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-sm font-semibold break-words">
                                            {item.title}
                                            {!item.read_at && (
                                                <span className="ml-2 text-xs font-bold text-red-700">
                                                    Baru
                                                </span>
                                            )}
                                        </span>
                                        <span className="mt-1 block text-sm text-[var(--portal-color-muted)]">
                                            {item.message}
                                        </span>
                                        <time
                                            dateTime={item.created_at}
                                            className="mt-1 block text-xs text-[var(--portal-color-muted)]"
                                        >
                                            {new Date(
                                                item.created_at,
                                            ).toLocaleString('id-ID')}
                                        </time>
                                    </span>
                                </button>
                            ))}
                            {notificationItems.map((item) => (
                                <a
                                    key={item.key}
                                    href={item.href}
                                    className="portal-focus-ring portal-pressable flex min-h-16 items-center gap-3 py-3"
                                >
                                    <item.icon
                                        className="size-5 shrink-0 text-orange-700"
                                        aria-hidden="true"
                                    />
                                    <span className="min-w-0 flex-1">
                                        <span className="block text-xs text-[var(--portal-color-muted)]">
                                            {item.label}
                                        </span>
                                        <span className="block text-sm font-semibold break-words">
                                            {item.title}
                                        </span>
                                    </span>
                                    <ChevronRight
                                        className="size-4 shrink-0"
                                        aria-hidden="true"
                                    />
                                </a>
                            ))}
                            {notificationItems.length === 0 &&
                                (summary?.notifications?.length ?? 0) === 0 && (
                                    <p className="py-6 text-sm text-[var(--portal-color-muted)]">
                                        Belum ada pemberitahuan yang tersedia
                                        untuk Anda.
                                    </p>
                                )}
                        </div>
                    </DialogContent>
                </Dialog>

                {logoutConfirmOpen ? (
                    <div
                        className="fixed inset-0 z-[var(--portal-z-modal)] flex items-end justify-center bg-[var(--portal-color-scrim)] px-4 py-5 backdrop-blur-sm sm:items-center"
                        onMouseDown={(event) => {
                            if (event.target === event.currentTarget) {
                                setLogoutConfirmOpen(false);
                            }
                        }}
                    >
                        <section
                            role="dialog"
                            aria-modal="true"
                            aria-labelledby="logout-dialog-title"
                            className="w-full max-w-sm rounded-[var(--portal-radius-surface)] bg-[var(--portal-color-surface)] p-5 text-[var(--portal-color-ink)] shadow-[var(--portal-shadow-material)]"
                        >
                            <LogOut className="size-6 text-[var(--portal-color-danger)]" />
                            <h2
                                id="logout-dialog-title"
                                className="portal-display mt-4 text-xl font-extrabold"
                            >
                                Keluar dari HSS?
                            </h2>
                            <p className="mt-2 text-sm leading-6 text-[var(--portal-color-muted)]">
                                Anda perlu masuk kembali untuk membuka data HSS
                                (Humi Self-service).
                            </p>
                            <div className="mt-6 grid grid-cols-2 gap-2">
                                <button
                                    ref={cancelLogoutRef}
                                    type="button"
                                    onClick={() => setLogoutConfirmOpen(false)}
                                    className="portal-pressable portal-focus-ring inline-flex min-h-12 items-center justify-center rounded-[var(--portal-radius-control)] border border-[var(--portal-color-rule)] bg-[var(--portal-color-surface)] text-sm font-bold whitespace-nowrap"
                                >
                                    Tetap masuk
                                </button>
                                <Link
                                    href="/logout"
                                    method="post"
                                    as="button"
                                    className="portal-pressable portal-focus-ring inline-flex min-h-12 items-center justify-center rounded-[var(--portal-radius-control)] border border-rose-200 bg-rose-100 text-sm font-bold whitespace-nowrap text-rose-700 transition-colors hover:bg-rose-200"
                                >
                                    Keluar
                                </Link>
                            </div>
                        </section>
                    </div>
                ) : null}
            </div>
        </>
    );
}

function SummaryCard({
    label,
    value,
    icon: Icon,
    cardClassName = 'border-emerald-200/80 bg-emerald-50/70',
    labelClassName = 'text-emerald-800/80',
    badgeClassName = 'bg-emerald-100/90 text-emerald-700',
    valueClassName = 'text-emerald-950',
}: {
    label: string;
    value: string;
    icon: LucideIcon;
    cardClassName?: string;
    labelClassName?: string;
    badgeClassName?: string;
    valueClassName?: string;
}) {
    return (
        <div
            className={`rounded-[var(--portal-radius-control)] border p-3.5 shadow-[var(--portal-shadow-raised)] ${cardClassName}`}
        >
            <span
                className={`flex items-center justify-between gap-2 ${labelClassName}`}
            >
                <span className="text-xs font-medium">{label}</span>
                <span
                    className={`flex size-6 items-center justify-center rounded-md ${badgeClassName}`}
                >
                    <Icon className="size-3.5" />
                </span>
            </span>
            <span
                className={`portal-tabular mt-3 block text-sm font-bold ${valueClassName}`}
            >
                {value}
            </span>
        </div>
    );
}

function PortalHomeSkeleton() {
    return (
        <div className="space-y-7" aria-label="Memuat HSS" aria-busy="true">
            <div className="h-72 animate-pulse rounded-[var(--portal-radius-surface)] bg-[var(--portal-color-surface-raised)]" />
            <div className="grid grid-cols-3 gap-2 sm:gap-3">
                {Array.from({ length: 3 }).map((_, index) => (
                    <div
                        key={index}
                        className="h-28 animate-pulse rounded-[var(--portal-radius-control)] bg-[var(--portal-color-surface-raised)]"
                    />
                ))}
            </div>
            <div className="h-44 animate-pulse rounded-[var(--portal-radius-surface)] bg-[var(--portal-color-surface-raised)]" />
            <div className="grid grid-cols-2 gap-3">
                {Array.from({ length: 4 }).map((_, index) => (
                    <div
                        key={index}
                        className="h-24 animate-pulse rounded-[var(--portal-radius-control)] bg-[var(--portal-color-surface-raised)]"
                    />
                ))}
            </div>
        </div>
    );
}
