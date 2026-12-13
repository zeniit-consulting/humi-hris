import InputError from '@/components/input-error';
import { OvertimeRateSettings } from '@/components/settings/overtime-settings-sections';
import type { OvertimeRegularFields } from '@/components/settings/overtime-settings-sections';
import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';

export const DEFAULT_EMPLOYEE_OVERTIME: OvertimeRegularFields = {
    overtime_calculation_mode: 'hourly',
    overtime_rate_type: 'formula',
    overtime_fixed_rate_per_hour: 0,
    overtime_hour_divisor: 173,
    overtime_multiplier_hour1: 1.5,
    overtime_multiplier_subsequent: 2,
    overtime_threshold_hours: 8,
    overtime_minute_tiers: [],
};

export function EmployeeOvertimeSettings({
    enabled,
    value,
    onEnabledChange,
    onChange,
    errors,
}: {
    enabled: boolean;
    value: OvertimeRegularFields;
    onEnabledChange: (enabled: boolean) => void;
    onChange: (value: OvertimeRegularFields) => void;
    errors: Record<string, string>;
}) {
    function setData<K extends keyof OvertimeRegularFields>(
        key: K,
        next: OvertimeRegularFields[K],
    ): void;
    function setData(
        updater: (previous: OvertimeRegularFields) => OvertimeRegularFields,
    ): void;
    function setData(
        keyOrUpdater:
            | keyof OvertimeRegularFields
            | ((previous: OvertimeRegularFields) => OvertimeRegularFields),
        next?: OvertimeRegularFields[keyof OvertimeRegularFields],
    ): void {
        onChange(
            typeof keyOrUpdater === 'function'
                ? keyOrUpdater(value)
                : { ...value, [keyOrUpdater]: next },
        );
    }
    const fieldErrors = Object.fromEntries(
        Object.entries(errors)
            .filter(([key]) => key.startsWith('overtime_settings.'))
            .map(([key, message]) => [
                key.slice('overtime_settings.'.length),
                message,
            ]),
    );

    fieldErrors.overtime_minute_tiers ??=
        Object.entries(fieldErrors).find(([key]) =>
            key.startsWith('overtime_minute_tiers.'),
        )?.[1] ?? '';

    return (
        <div className="grid items-start gap-2 md:grid-cols-[150px_1fr]">
            <Label className="md:pt-2">Aturan Lembur</Label>
            <div className="min-w-0 space-y-3 rounded-md border bg-muted/20 p-3">
                <label className="flex min-h-11 cursor-pointer items-start gap-2.5">
                    <Checkbox
                        checked={enabled}
                        onCheckedChange={(checked) =>
                            onEnabledChange(checked === true)
                        }
                        className="mt-1"
                    />
                    <span className="text-sm">
                        <span className="font-medium">
                            Gunakan aturan lembur khusus
                        </span>
                        <span className="mt-1 block text-xs leading-relaxed text-muted-foreground">
                            {enabled
                                ? 'Tarif lembur reguler karyawan ini mengikuti pengaturan di bawah.'
                                : 'Mengikuti metode dan tarif lembur di pengaturan perusahaan.'}{' '}
                            Lembur event tetap mengikuti aturan event.
                        </span>
                    </span>
                </label>
                <InputError
                    message={
                        errors.override_overtime || errors.overtime_settings
                    }
                />
                {enabled && (
                    <OvertimeRateSettings
                        form={{ data: value, setData, errors: fieldErrors }}
                    />
                )}
            </div>
        </div>
    );
}
