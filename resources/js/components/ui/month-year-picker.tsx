import { CalendarDays } from 'lucide-react';
import { Button } from '@/components/ui/button';
import {
    DropdownMenu,
    DropdownMenuContent,
    DropdownMenuTrigger,
} from '@/components/ui/dropdown-menu';
import { cn } from '@/lib/utils';

export const MONTH_YEAR_OPTIONS: Array<{
    value: string;
    label: string;
    short: string;
}> = [
    { value: '01', label: 'Januari', short: 'Jan' },
    { value: '02', label: 'Februari', short: 'Feb' },
    { value: '03', label: 'Maret', short: 'Mar' },
    { value: '04', label: 'April', short: 'Apr' },
    { value: '05', label: 'Mei', short: 'Mei' },
    { value: '06', label: 'Juni', short: 'Jun' },
    { value: '07', label: 'Juli', short: 'Jul' },
    { value: '08', label: 'Agustus', short: 'Agu' },
    { value: '09', label: 'September', short: 'Sep' },
    { value: '10', label: 'Oktober', short: 'Okt' },
    { value: '11', label: 'November', short: 'Nov' },
    { value: '12', label: 'Desember', short: 'Des' },
];

type MonthYearPickerProps = {
    id?: string;
    value: string;
    onChange: (value: string) => void;
    className?: string;
    align?: 'start' | 'center' | 'end';
    ariaLabel?: string;
    placeholder?: string;
};

export function MonthYearPicker({
    id,
    value,
    onChange,
    className,
    align = 'start',
    ariaLabel = 'Pilih bulan dan tahun',
    placeholder = 'Pilih periode',
}: MonthYearPickerProps) {
    const fallbackYear = String(new Date().getFullYear());
    const [rawYear, rawMonth] = (value || '').split('-');
    const activeYear = rawYear || fallbackYear;
    const activeMonth = rawMonth || '01';
    const activeMonthLabel =
        MONTH_YEAR_OPTIONS.find((option) => option.value === activeMonth)
            ?.label ?? activeMonth;

    const yearOptions = Array.from(
        new Set([
            ...Array.from({ length: 5 }, (_, idx) =>
                String(new Date().getFullYear() - 2 + idx),
            ),
            activeYear,
        ]),
    )
        .filter(Boolean)
        .sort();

    return (
        <DropdownMenu>
            <DropdownMenuTrigger asChild>
                <Button
                    id={id}
                    type="button"
                    variant="outline"
                    aria-label={ariaLabel}
                    className={cn(
                        'h-9 w-full justify-start gap-2 bg-background px-3 text-xs font-normal sm:text-sm',
                        className,
                    )}
                >
                    <CalendarDays className="size-4 shrink-0 text-muted-foreground" />
                    <span className="truncate">
                        {value ? `${activeMonthLabel} ${activeYear}` : placeholder}
                    </span>
                </Button>
            </DropdownMenuTrigger>
            <DropdownMenuContent align={align} className="w-[264px] p-3">
                <div className="mb-2.5 flex items-center justify-between gap-2">
                    <span className="text-xs font-medium text-muted-foreground">
                        Tahun
                    </span>
                    <div className="flex flex-wrap justify-end gap-1">
                        {yearOptions.map((year) => {
                            const isActiveYear = year === activeYear;
                            return (
                                <button
                                    key={year}
                                    type="button"
                                    onClick={() =>
                                        onChange(`${year}-${activeMonth}`)
                                    }
                                    className={cn(
                                        'rounded-md px-2 py-1 text-[11px] font-medium transition-colors',
                                        isActiveYear
                                            ? 'bg-primary text-primary-foreground'
                                            : 'bg-muted text-muted-foreground hover:bg-muted/80 hover:text-foreground',
                                    )}
                                >
                                    {year}
                                </button>
                            );
                        })}
                    </div>
                </div>
                <div className="grid grid-cols-3 gap-1.5">
                    {MONTH_YEAR_OPTIONS.map((option) => {
                        const isActive = option.value === activeMonth;
                        return (
                            <button
                                key={option.value}
                                type="button"
                                onClick={() =>
                                    onChange(`${activeYear}-${option.value}`)
                                }
                                className={cn(
                                    'rounded-md px-2 py-2 text-xs font-medium transition-colors',
                                    isActive
                                        ? 'bg-primary text-primary-foreground'
                                        : 'text-foreground hover:bg-muted',
                                )}
                            >
                                {option.short}
                            </button>
                        );
                    })}
                </div>
            </DropdownMenuContent>
        </DropdownMenu>
    );
}
