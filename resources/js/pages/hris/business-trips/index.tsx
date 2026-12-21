import { Head } from '@inertiajs/react';
import BusinessTripWorkspace from '@/components/hris/business-trip-workspace';
import type { TripProps } from '@/components/hris/business-trip-workspace';
import AppLayout from '@/layouts/app-layout';
export default function BusinessTrips(props: TripProps) {
    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Perjalanan Dinas', href: '/hris/business-trips' },
            ]}
        >
            <Head title="Perjalanan Dinas" />
            <div className="p-4 md:p-6">
                <BusinessTripWorkspace {...props} />
            </div>
        </AppLayout>
    );
}
