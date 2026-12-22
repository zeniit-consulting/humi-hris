import {
    BoltIcon,
    CheckCircleIcon,
    ClockIcon,
    HomeIcon,
    UserIcon,
} from '@heroicons/react/24/outline';
import {
    BoltIcon as BoltSolidIcon,
    CheckCircleIcon as CheckCircleSolidIcon,
    ClockIcon as ClockSolidIcon,
    HomeIcon as HomeSolidIcon,
    UserIcon as UserSolidIcon,
} from '@heroicons/react/24/solid';
import type { PortalLinkMap } from './lib';

type PortalNavbarProps = {
    active:
        | 'home'
        | 'attendance'
        | 'activity'
        | 'payroll'
        | 'profile'
        | 'approvals';
    links: PortalLinkMap;
};

const navItems = [
    { key: 'home', label: 'Beranda', icon: HomeIcon, activeIcon: HomeSolidIcon, href: '/portal' },
    { key: 'attendance', label: 'Jadwal', icon: ClockIcon, activeIcon: ClockSolidIcon },
    { key: 'activity', label: 'Aktivitas', icon: BoltIcon, activeIcon: BoltSolidIcon },
    { key: 'approvals', label: 'Approval', icon: CheckCircleIcon, activeIcon: CheckCircleSolidIcon },
    { key: 'profile', label: 'Profil', icon: UserIcon, activeIcon: UserSolidIcon },
] as const;

const getNavItemHref = (key: string, links: PortalLinkMap): string => {
    switch (key) {
        case 'home':
            return '/portal';
        case 'profile':
            return '/portal/profile';
        case 'attendance':
            return links.attendance ?? '#';
        case 'activity':
            return links.activity ?? '/portal/activity';
        case 'payroll':
            return links.payroll ?? '#';
        case 'approvals':
            return links.approvals ?? '/portal/approvals';
        default:
            return '#';
    }
};

export function PortalNavbar({ active, links }: PortalNavbarProps) {
    const visibleNavItems = navItems.filter((item) => {
        if (item.key === 'approvals') {
            return Boolean(links?.approvals);
        }
        return true;
    });

    const gridColsClass =
        visibleNavItems.length === 4
            ? 'grid-cols-4'
            : visibleNavItems.length === 5
              ? 'grid-cols-5'
              : 'grid-flow-col auto-cols-fr';

    return (
        <nav
            aria-label="Navigasi portal"
            className="fixed inset-x-0 bottom-0 z-[var(--portal-z-sticky)] w-full"
        >
            <div
                className={`portal-material grid ${gridColsClass} gap-1 rounded-t-[1.15rem] rounded-b-none border p-1.5 pb-[max(1.125rem,calc(0.375rem+env(safe-area-inset-bottom)))]`}
            >
                {visibleNavItems.map((item) => {
                    const href = getNavItemHref(item.key, links);
                    const isActive = active === item.key;
                    const Icon = isActive ? item.activeIcon : item.icon;

                    return (
                        <a
                            key={item.key}
                            href={href}
                            aria-current={isActive ? 'page' : undefined}
                            className={`portal-focus-ring portal-pressable flex min-h-14 min-w-0 flex-col items-center justify-center gap-1 rounded-[var(--portal-radius-control)] ${
                                isActive
                                    ? 'border border-[var(--portal-color-accent-strong)] bg-[var(--portal-color-accent-strong)] text-white shadow-sm'
                                    : 'border border-transparent text-[var(--portal-color-muted)]'
                            }`}
                        >
                            <Icon
                                aria-hidden="true"
                                className="size-[19px]"
                            />
                            <span
                                className={`max-w-full truncate text-[11px] tracking-[-0.01em] ${
                                    isActive ? 'font-bold' : 'font-medium'
                                }`}
                            >
                                {item.label}
                            </span>
                        </a>
                    );
                })}
            </div>
        </nav>
    );
}
