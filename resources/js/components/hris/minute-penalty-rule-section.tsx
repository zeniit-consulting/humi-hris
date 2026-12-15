import { Clock, Plus, Trash2 } from 'lucide-react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';

export type PenaltyTier = {
    from_minute: number;
    to_minute: number | null | '';
    penalty_amount: number;
    description?: string;
};

export type LatePenaltyTier = PenaltyTier;

export function appendPenaltyTierRow(
    currentTiers: PenaltyTier[],
    labelPrefix: string,
): PenaltyTier[] {
    const lastTier = currentTiers[currentTiers.length - 1];
    const nextFrom =
        lastTier && typeof lastTier.to_minute === 'number'
            ? lastTier.to_minute + 1
            : 1;

    return [
        ...currentTiers,
        {
            from_minute: nextFrom,
            to_minute: nextFrom + 30,
            penalty_amount: 0,
            description: `${labelPrefix} ${nextFrom} - ${nextFrom + 30} menit`,
        },
    ];
}

export function removePenaltyTierRow(
    currentTiers: PenaltyTier[],
    index: number,
): PenaltyTier[] {
    const nextTiers = [...currentTiers];
    nextTiers.splice(index, 1);

    return nextTiers;
}

export function updatePenaltyTierRow(
    currentTiers: PenaltyTier[],
    index: number,
    tierKey: keyof PenaltyTier,
    value: string | number | null,
): PenaltyTier[] {
    const nextTiers = [...currentTiers];
    nextTiers[index] = {
        ...nextTiers[index],
        [tierKey]: value,
    };

    return nextTiers;
}

export type MinutePenaltyRuleSectionProps = {
    idPrefix: string;
    title: string;
    toleranceLabel: string;
    toleranceHelp: string;
    schemeLabel: string;
    schemeHelp: string;
    enabledLabel: string;
    enabledHelp: string;
    tierTableDescription: string;
    tierPlaceholder: string;
    tierLabelPrefix: string;
    toleranceValue: number;
    toleranceError?: string;
    onToleranceChange: (value: number) => void;
    penaltyType: 'tiered' | 'progressive';
    onPenaltyTypeChange: (value: 'tiered' | 'progressive') => void;
    enabled: boolean;
    onEnabledChange: (value: boolean) => void;
    tiers: PenaltyTier[];
    onAddTier: () => void;
    onRemoveTier: (index: number) => void;
    onUpdateTier: (
        index: number,
        key: keyof PenaltyTier,
        value: string | number | null,
    ) => void;
    baseMinutes: number;
    onBaseMinutesChange: (value: number) => void;
    baseAmount: number;
    onBaseAmountChange: (value: number) => void;
    incrementalAmount: number;
    onIncrementalAmountChange: (value: number) => void;
    incrementalUnitMinutes?: number;
    onIncrementalUnitMinutesChange?: (value: number) => void;
};

export function MinutePenaltyRuleSection({
    idPrefix,
    title,
    toleranceLabel,
    toleranceHelp,
    schemeLabel,
    schemeHelp,
    enabledLabel,
    enabledHelp,
    tierTableDescription,
    tierPlaceholder,
    toleranceValue,
    toleranceError,
    onToleranceChange,
    penaltyType,
    onPenaltyTypeChange,
    enabled,
    onEnabledChange,
    tiers,
    onAddTier,
    onRemoveTier,
    onUpdateTier,
    baseMinutes,
    onBaseMinutesChange,
    baseAmount,
    onBaseAmountChange,
    incrementalAmount,
    onIncrementalAmountChange,
    incrementalUnitMinutes,
    onIncrementalUnitMinutesChange,
}: MinutePenaltyRuleSectionProps) {
    return (
        <div className="w-full min-w-0 max-w-full space-y-5 overflow-hidden rounded-xl border bg-card p-4 shadow-sm sm:p-5">
            <div className="flex w-full min-w-0 items-center gap-2 border-b pb-3">
                <Clock className="h-5 w-5 shrink-0 text-primary" />
                <h3 className="truncate text-base font-semibold">{title}</h3>
            </div>

            <div className="grid w-full min-w-0 grid-cols-1 gap-4 sm:grid-cols-2">
                <div className="grid w-full min-w-0 gap-2">
                    <Label
                        htmlFor={`${idPrefix}_tolerance_minutes`}
                        className="truncate font-medium"
                    >
                        {toleranceLabel}
                    </Label>
                    <div className="relative w-full">
                        <Input
                            id={`${idPrefix}_tolerance_minutes`}
                            type="number"
                            min="0"
                            max="480"
                            className="w-full pr-16"
                            value={toleranceValue}
                            onChange={(e) =>
                                onToleranceChange(Number(e.target.value))
                            }
                        />
                        <span className="pointer-events-none absolute top-2.5 right-3 text-xs font-medium text-muted-foreground">
                            menit
                        </span>
                    </div>
                    <p className="text-xs text-muted-foreground">
                        {toleranceHelp}
                    </p>
                    <InputError message={toleranceError} />
                </div>

                <div className="grid w-full min-w-0 gap-2">
                    <Label
                        htmlFor={`${idPrefix}_penalty_type`}
                        className="truncate font-medium"
                    >
                        {schemeLabel}
                    </Label>
                    <select
                        id={`${idPrefix}_penalty_type`}
                        className="h-9 w-full max-w-full truncate rounded-md border border-input bg-background px-3 text-sm focus:ring-1 focus:ring-primary"
                        value={penaltyType}
                        onChange={(e) =>
                            onPenaltyTypeChange(
                                e.target.value as 'tiered' | 'progressive',
                            )
                        }
                    >
                        <option value="tiered">
                            Bertahap per Jenjang Waktu (Tiered Range)
                        </option>
                        <option value="progressive">
                            Progresif per Kelipatan Menit
                        </option>
                    </select>
                    <p className="text-xs text-muted-foreground">
                        {schemeHelp}
                    </p>
                </div>
            </div>

            <div className="rounded-lg border bg-muted/40 p-4">
                <label className="flex cursor-pointer items-start gap-3">
                    <input
                        type="checkbox"
                        className="mt-1 size-4 rounded border-gray-300 text-primary focus:ring-primary"
                        checked={enabled}
                        onChange={(e) => onEnabledChange(e.target.checked)}
                    />
                    <div className="space-y-1">
                        <span className="text-sm leading-none font-medium">
                            {enabledLabel}
                        </span>
                        <p className="text-xs text-muted-foreground">
                            {enabledHelp}
                        </p>
                    </div>
                </label>
            </div>

            {enabled && penaltyType === 'tiered' && (
                <div className="w-full min-w-0 space-y-3 pt-2">
                    <div className="flex w-full min-w-0 flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                        <div className="min-w-0">
                            <Label className="font-medium">
                                Tabel Jenjang Denda Bertahap
                            </Label>
                            <p className="text-xs text-muted-foreground">
                                {tierTableDescription}
                            </p>
                        </div>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={onAddTier}
                            className="h-8 shrink-0 gap-1 self-start text-xs sm:self-auto"
                        >
                            <Plus className="h-3.5 w-3.5" />
                            Tambah Jenjang
                        </Button>
                    </div>

                    <div className="w-full max-w-full overflow-x-auto rounded-lg border">
                        <table className="w-full min-w-[500px] text-left text-sm">
                            <thead className="bg-muted/60 text-xs font-semibold text-muted-foreground uppercase">
                                <tr>
                                    <th className="w-24 px-3 py-2 whitespace-nowrap">
                                        Dari (Menit)
                                    </th>
                                    <th className="w-28 px-3 py-2 whitespace-nowrap">
                                        Sampai (Menit)
                                    </th>
                                    <th className="w-36 px-3 py-2 whitespace-nowrap">
                                        Nominal Denda (Rp)
                                    </th>
                                    <th className="px-3 py-2 whitespace-nowrap">
                                        Keterangan
                                    </th>
                                    <th className="w-12 px-3 py-2 text-center whitespace-nowrap">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {tiers.map((tier, index) => (
                                    <tr
                                        key={index}
                                        className="hover:bg-muted/30"
                                    >
                                        <td className="p-2">
                                            <Input
                                                type="number"
                                                min="0"
                                                className="h-8 w-20 text-xs sm:w-24"
                                                value={tier.from_minute}
                                                onChange={(e) =>
                                                    onUpdateTier(
                                                        index,
                                                        'from_minute',
                                                        Number(e.target.value),
                                                    )
                                                }
                                            />
                                        </td>
                                        <td className="p-2">
                                            <Input
                                                type="number"
                                                min="0"
                                                placeholder="Tak terhingga"
                                                className="h-8 w-24 text-xs sm:w-28"
                                                value={tier.to_minute ?? ''}
                                                onChange={(e) =>
                                                    onUpdateTier(
                                                        index,
                                                        'to_minute',
                                                        e.target.value === ''
                                                            ? null
                                                            : Number(
                                                                  e.target
                                                                      .value,
                                                              ),
                                                    )
                                                }
                                            />
                                        </td>
                                        <td className="p-2">
                                            <Input
                                                type="text"
                                                inputMode="numeric"
                                                placeholder="0"
                                                className="h-8 w-28 text-xs sm:w-36"
                                                value={
                                                    tier.penalty_amount === 0 ||
                                                    tier.penalty_amount ===
                                                        null ||
                                                    tier.penalty_amount ===
                                                        undefined
                                                        ? ''
                                                        : Number(
                                                              tier.penalty_amount,
                                                          ).toLocaleString(
                                                              'id-ID',
                                                          )
                                                }
                                                onChange={(e) => {
                                                    const raw =
                                                        e.target.value.replace(
                                                            /\D/g,
                                                            '',
                                                        );
                                                    onUpdateTier(
                                                        index,
                                                        'penalty_amount',
                                                        raw ? Number(raw) : 0,
                                                    );
                                                }}
                                            />
                                        </td>
                                        <td className="p-2">
                                            <Input
                                                type="text"
                                                className="h-8 w-full min-w-[120px] text-xs"
                                                value={tier.description ?? ''}
                                                placeholder={tierPlaceholder}
                                                onChange={(e) =>
                                                    onUpdateTier(
                                                        index,
                                                        'description',
                                                        e.target.value,
                                                    )
                                                }
                                            />
                                        </td>
                                        <td className="p-2 text-center">
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                onClick={() =>
                                                    onRemoveTier(index)
                                                }
                                                className="h-7 w-7 p-0 text-destructive hover:bg-destructive/10"
                                            >
                                                <Trash2 className="h-3.5 w-3.5" />
                                            </Button>
                                        </td>
                                    </tr>
                                ))}
                                {tiers.length === 0 && (
                                    <tr>
                                        <td
                                            colSpan={5}
                                            className="py-4 text-center text-xs text-muted-foreground"
                                        >
                                            Belum ada jenjang denda. Klik
                                            "Tambah Jenjang" untuk menambahkan
                                            tingkatan denda.
                                        </td>
                                    </tr>
                                )}
                            </tbody>
                        </table>
                    </div>
                </div>
            )}

            {enabled && penaltyType === 'progressive' && (
                <div
                    className={`grid w-full min-w-0 grid-cols-1 gap-4 rounded-lg border bg-muted/20 p-4 pt-2 ${
                        onIncrementalUnitMinutesChange
                            ? 'sm:grid-cols-2 lg:grid-cols-4'
                            : 'sm:grid-cols-3'
                    }`}
                >
                    <div className="grid w-full min-w-0 gap-1.5">
                        <Label
                            htmlFor={`${idPrefix}_base_penalty_minutes`}
                            className="truncate text-xs font-medium"
                        >
                            Mulai Denda Setelah (Menit)
                        </Label>
                        <Input
                            id={`${idPrefix}_base_penalty_minutes`}
                            type="number"
                            min="0"
                            className="h-8 w-full text-xs"
                            value={baseMinutes}
                            onChange={(e) =>
                                onBaseMinutesChange(Number(e.target.value))
                            }
                        />
                        <span className="text-[11px] text-muted-foreground">
                            Contoh: Menit ke-{baseMinutes || 15}
                        </span>
                    </div>

                    <div className="grid w-full min-w-0 gap-1.5">
                        <Label
                            htmlFor={`${idPrefix}_base_penalty_amount`}
                            className="truncate text-xs font-medium"
                        >
                            Denda Pertama (Rp)
                        </Label>
                        <Input
                            id={`${idPrefix}_base_penalty_amount`}
                            type="text"
                            inputMode="numeric"
                            placeholder="0"
                            className="h-8 w-full text-xs"
                            value={
                                baseAmount === 0 ||
                                baseAmount === null ||
                                baseAmount === undefined
                                    ? ''
                                    : Number(baseAmount).toLocaleString('id-ID')
                            }
                            onChange={(e) => {
                                const raw = e.target.value.replace(/\D/g, '');
                                onBaseAmountChange(raw ? Number(raw) : 0);
                            }}
                        />
                        <span className="text-[11px] text-muted-foreground">
                            Contoh: Rp 25.000
                        </span>
                    </div>

                    <div className="grid w-full min-w-0 gap-1.5">
                        <Label
                            htmlFor={`${idPrefix}_incremental_penalty_amount`}
                            className="truncate text-xs font-medium"
                        >
                            Tambahan Denda (Rp)
                        </Label>
                        <Input
                            id={`${idPrefix}_incremental_penalty_amount`}
                            type="text"
                            inputMode="numeric"
                            placeholder="0"
                            className="h-8 w-full text-xs"
                            value={
                                incrementalAmount === 0 ||
                                incrementalAmount === null ||
                                incrementalAmount === undefined
                                    ? ''
                                    : Number(incrementalAmount).toLocaleString(
                                          'id-ID',
                                      )
                            }
                            onChange={(e) => {
                                const raw = e.target.value.replace(/\D/g, '');
                                onIncrementalAmountChange(
                                    raw ? Number(raw) : 0,
                                );
                            }}
                        />
                        <span className="text-[11px] text-muted-foreground">
                            Nominal per kelipatan
                        </span>
                    </div>

                    {onIncrementalUnitMinutesChange && (
                        <div className="grid w-full min-w-0 gap-1.5">
                            <Label
                                htmlFor={`${idPrefix}_incremental_unit_minutes`}
                                className="truncate text-xs font-medium"
                            >
                                Kelipatan (Menit)
                            </Label>
                            <Input
                                id={`${idPrefix}_incremental_unit_minutes`}
                                type="number"
                                min="1"
                                max="240"
                                className="h-8 w-full text-xs"
                                value={incrementalUnitMinutes ?? 30}
                                onChange={(e) =>
                                    onIncrementalUnitMinutesChange(
                                        Number(e.target.value),
                                    )
                                }
                            />
                            <span className="text-[11px] text-muted-foreground">
                                Contoh: 30 atau 60 (1 jam)
                            </span>
                        </div>
                    )}
                </div>
            )}
        </div>
    );
}
