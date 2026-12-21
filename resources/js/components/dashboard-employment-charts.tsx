import { Briefcase, Clock3 } from 'lucide-react';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';

export type EmploymentCompositionData = {
    total_active: number;
    types: Array<{
        key: string;
        label: string;
        count: number;
        percentage: number;
        color: string;
    }>;
    tenure_buckets: Array<{
        key: string;
        label: string;
        count: number;
        percentage: number;
        color: string;
    }>;
    expiring_contracts: {
        days_30: number;
        days_60: number;
        days_90: number;
    };
};

function DonutSvg({
    segments,
    total,
}: {
    segments: Array<{ key: string; count: number; color: string }>;
    total: number;
}) {
    const radius = 38;
    const circumference = 2 * Math.PI * radius;
    const visible = segments.filter((s) => s.count > 0);

    let offset = 0;

    return (
        <div className="relative flex size-28 shrink-0 items-center justify-center">
            <svg viewBox="0 0 100 100" className="size-full -rotate-90" aria-hidden="true">
                <circle
                    cx="50"
                    cy="50"
                    r={radius}
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="14"
                    className="text-muted/60"
                />
                {total > 0 &&
                    visible.map((segment) => {
                        const length = (segment.count / total) * circumference;
                        const currentOffset = offset;
                        offset += length;

                        return (
                            <circle
                                key={segment.key}
                                cx="50"
                                cy="50"
                                r={radius}
                                fill="none"
                                stroke={segment.color}
                                strokeWidth="14"
                                strokeDasharray={`${length} ${circumference - length}`}
                                strokeDashoffset={-currentOffset}
                            />
                        );
                    })}
            </svg>
            <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
                <span className="text-lg leading-none font-bold tabular-nums">{total}</span>
                <span className="mt-0.5 text-[10px] text-muted-foreground">Aktif</span>
            </div>
        </div>
    );
}

export function EmploymentTypeCard({ data }: { data: EmploymentCompositionData }) {
    return (
        <Card className="h-full">
            <CardHeader className="pb-2">
                <CardTitle className="flex items-center gap-2 text-sm font-semibold">
                    <Briefcase className="size-4 text-primary" />
                    Komposisi Status Kerja
                </CardTitle>
            </CardHeader>
            <CardContent className="flex flex-col gap-4 sm:flex-row sm:items-center">
                <DonutSvg segments={data.types} total={data.total_active} />

                <div className="min-w-0 flex-1 space-y-2">
                    {data.types.map((item) => (
                        <div key={item.key} className="space-y-1">
                            <div className="flex items-center justify-between gap-2 text-xs">
                                <span className="flex min-w-0 items-center gap-1.5 font-medium">
                                    <span
                                        className="size-2.5 shrink-0 rounded-full"
                                        style={{ backgroundColor: item.color }}
                                    />
                                    <span className="truncate">{item.label}</span>
                                </span>
                                <span className="shrink-0 tabular-nums text-muted-foreground">
                                    <strong className="text-foreground">{item.count}</strong> ({item.percentage}%)
                                </span>
                            </div>
                        </div>
                    ))}
                </div>
            </CardContent>
        </Card>
    );
}

export function TenureDistributionCard({ data }: { data: EmploymentCompositionData }) {
    const maxCount = Math.max(1, ...data.tenure_buckets.map((b) => b.count));

    return (
        <Card className="h-full">
            <CardHeader className="flex flex-row items-center justify-between gap-2 pb-2">
                <CardTitle className="flex items-center gap-2 text-sm font-semibold">
                    <Clock3 className="size-4 text-primary" />
                    Masa Kerja (Tenure)
                </CardTitle>
                <div className="flex flex-wrap items-center gap-1.5 text-[11px]">
                    <span className="rounded-md bg-rose-50 px-1.5 py-0.5 font-medium text-rose-700 dark:bg-rose-950/40 dark:text-rose-300">
                        PKWT ≤30h: <strong>{data.expiring_contracts.days_30}</strong>
                    </span>
                    <span className="rounded-md bg-amber-50 px-1.5 py-0.5 font-medium text-amber-700 dark:bg-amber-950/40 dark:text-amber-300">
                        ≤60h: <strong>{data.expiring_contracts.days_60}</strong>
                    </span>
                    <span className="rounded-md bg-sky-50 px-1.5 py-0.5 font-medium text-sky-700 dark:bg-sky-950/40 dark:text-sky-300">
                        ≤90h: <strong>{data.expiring_contracts.days_90}</strong>
                    </span>
                </div>
            </CardHeader>
            <CardContent className="space-y-2.5">
                {data.tenure_buckets.map((bucket) => {
                    const widthPercent = bucket.count > 0 ? Math.max(4, Math.round((bucket.count / maxCount) * 100)) : 0;

                    return (
                        <div key={bucket.key} className="space-y-1">
                            <div className="flex items-center justify-between gap-2 text-xs">
                                <span className="font-medium">{bucket.label}</span>
                                <span className="tabular-nums text-muted-foreground">
                                    <strong className="text-foreground">{bucket.count}</strong> ({bucket.percentage}%)
                                </span>
                            </div>
                            <div className="h-2.5 w-full overflow-hidden rounded-full bg-muted">
                                <div
                                    className="h-full rounded-full transition-all"
                                    style={{
                                        width: `${widthPercent}%`,
                                        backgroundColor: bucket.color,
                                    }}
                                />
                            </div>
                        </div>
                    );
                })}
            </CardContent>
        </Card>
    );
}
