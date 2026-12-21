import BusinessTripWorkspace from '@/components/hris/business-trip-workspace';
import type { TripProps } from '@/components/hris/business-trip-workspace';
import { PortalShell } from './shell';
export default function BusinessTrips(props: TripProps) {
    return (
        <PortalShell
            title="Perjalanan Dinas"
            eyebrow="HSS"
            active="activity"
            links={{
                dashboard: '/portal',
                attendance: '/portal/attendance',
                leaves: '/portal/leaves',
                overtimes: '/portal/overtimes',
                payroll: '/portal/payroll',
                activity: '/portal/activity',
                profile: '/portal/profile',
            }}
        >
            <BusinessTripWorkspace {...props} />
        </PortalShell>
    );
}
