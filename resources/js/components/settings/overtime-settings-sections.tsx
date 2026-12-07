import {
    CalendarClock,
    Check,
    Clock,
    Plus,
    Sparkles,
    Tag,
    Trash2,
    Users,
} from 'lucide-react';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    formatThousandDigits,
    normalizeDigitInput,
} from '@/lib/currency-input';

export type OvertimeEventItem = {
    code?: string;
    name: string;
    nominal: number;
    unit?: 'kegiatan' | 'hari' | 'jam' | 'kehadiran';
    position_ids?: number[];
};

export type OvertimeMinuteTier = {
    from_minute: number;
    to_minute: number | null | '';
    nominal: number;
    description?: string;
};

export type OvertimePositionOption = {
    id: number;
    code: string;
    name: string;
};

export type OvertimeSettingsFormFields = {
    overtime_calculation_mode: 'hourly' | 'threshold_daily' | 'minute_tiered';
    overtime_rate_type: 'formula' | 'fixed' | 'minute_tiered';
    overtime_fixed_rate_per_hour: number | string | null;
    overtime_minute_tiers?: OvertimeMinuteTier[];
    overtime_threshold_hours: number;
    overtime_hour_divisor: number;
    overtime_multiplier_hour1: number;
    overtime_multiplier_subsequent: number;
    overtime_events: OvertimeEventItem[];
    auto_overtime_from_attendance: boolean;
    auto_overtime_min_minutes: number;
};

type OvertimeFormAdapter<T extends OvertimeSettingsFormFields> = {
    data: T;
    errors: Partial<Record<keyof T | string, string>>;
    setData: {
        <K extends keyof T>(key: K, value: T[K]): void;
        (updater: (previousData: T) => T): void;
    };
};

export function OvertimeSettingsSections<
    T extends OvertimeSettingsFormFields,
>({
    form,
    positions = [],
}: {
    form: OvertimeFormAdapter<T>;
    positions?: OvertimePositionOption[];
}) {
    const isMinuteTiered =
        form.data.overtime_calculation_mode === 'minute_tiered' ||
        form.data.overtime_rate_type === 'minute_tiered';

    const addMinuteTierRow = () => {
        const current = form.data.overtime_minute_tiers ?? [];
        const last = current[current.length - 1];
        const nextFrom =
            last && typeof last.to_minute === 'number'
                ? last.to_minute + 1
                : 10;

        form.setData('overtime_minute_tiers', [
            ...current,
            {
                from_minute: nextFrom,
                to_minute: nextFrom + 29,
                nominal: 0,
                description: `Lembur ${nextFrom}-${nextFrom + 29} menit`,
            },
        ] as T['overtime_minute_tiers']);
    };

    const removeMinuteTierRow = (index: number) => {
        const next = [...(form.data.overtime_minute_tiers ?? [])];
        next.splice(index, 1);
        form.setData(
            'overtime_minute_tiers',
            next as T['overtime_minute_tiers'],
        );
    };

    const updateMinuteTierField = (
        index: number,
        field: keyof OvertimeMinuteTier,
        value: string | number | null,
    ) => {
        const next = [...(form.data.overtime_minute_tiers ?? [])];
        next[index] = {
            ...next[index],
            [field]: value,
        };
        form.setData(
            'overtime_minute_tiers',
            next as T['overtime_minute_tiers'],
        );
    };

    return (
        <>
            {/* Section 1: Metode & Skema Tarif Lembur */}
            <div
                id="overtime-scheme"
                className="scroll-mt-20 space-y-5 rounded-xl border bg-card p-5 shadow-xs"
            >
                <div className="flex items-center gap-2 border-b pb-3">
                    <Clock className="size-5 shrink-0 text-primary" />
                    <div>
                        <h3 className="text-base font-semibold">
                            Metode &amp; Skema Tarif Lembur
                        </h3>
                        <p className="text-xs text-muted-foreground">
                            Tentukan cara menghitung durasi dan tarif dasar
                            lembur karyawan per kejadian/jam.
                        </p>
                    </div>
                </div>

                <div className="grid grid-cols-1 gap-5 md:grid-cols-2">
                    <div className="w-full min-w-0 space-y-2">
                        <Label htmlFor="overtime_calculation_mode">
                            Metode Hitung Lembur
                        </Label>
                        <select
                            id="overtime_calculation_mode"
                            className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                            value={
                                isMinuteTiered
                                    ? 'minute_tiered'
                                    : form.data.overtime_calculation_mode
                            }
                            onChange={(event) => {
                                const mode = event.target
                                    .value as T['overtime_calculation_mode'];
                                form.setData((prev) => ({
                                    ...prev,
                                    overtime_calculation_mode: mode,
                                    overtime_rate_type:
                                        mode === 'minute_tiered'
                                            ? 'minute_tiered'
                                            : prev.overtime_rate_type ===
                                                'minute_tiered'
                                              ? 'formula'
                                              : prev.overtime_rate_type,
                                }));
                            }}
                        >
                            <option value="hourly">Per jam</option>
                            <option value="threshold_daily">
                                Per ambang jam
                            </option>
                            <option value="minute_tiered">
                                Per menit (Tiered Range)
                            </option>
                        </select>
                        <p className="text-xs text-muted-foreground">
                            {isMinuteTiered
                                ? 'Mode per menit menghitung nominal lembur berjenjang (tiered range) sesuai rentang durasi menit per kejadian.'
                                : 'Mode ambang menghitung setiap ambang yang terpenuhi sebagai 8 jam / 1 hari.'}
                        </p>
                        <InputError
                            message={form.errors.overtime_calculation_mode}
                        />
                    </div>

                    {!isMinuteTiered && (
                        <>
                            <div className="w-full min-w-0 space-y-2">
                                <Label htmlFor="overtime_threshold_hours">
                                    Ambang Jam
                                </Label>
                                <Input
                                    id="overtime_threshold_hours"
                                    type="number"
                                    min="1"
                                    max="24"
                                    className="w-full"
                                    value={form.data.overtime_threshold_hours}
                                    onChange={(event) =>
                                        form.setData(
                                            'overtime_threshold_hours',
                                            Number(
                                                event.target.value,
                                            ) as T['overtime_threshold_hours'],
                                        )
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Contoh: 10 jam dapat dihitung sebagai 8 jam
                                    / 1 hari.
                                </p>
                                <InputError
                                    message={
                                        form.errors.overtime_threshold_hours
                                    }
                                />
                            </div>
                            <div className="w-full min-w-0 space-y-2">
                                <Label htmlFor="overtime_rate_type">
                                    Skema Tarif Lembur
                                </Label>
                                <select
                                    id="overtime_rate_type"
                                    className="h-9 w-full rounded-md border border-input bg-background px-3 text-sm"
                                    value={form.data.overtime_rate_type}
                                    onChange={(event) => {
                                        const rateType = event.target
                                            .value as T['overtime_rate_type'];
                                        form.setData((prev) => ({
                                            ...prev,
                                            overtime_rate_type: rateType,
                                            overtime_calculation_mode:
                                                rateType === 'minute_tiered'
                                                    ? 'minute_tiered'
                                                    : prev.overtime_calculation_mode,
                                        }));
                                    }}
                                >
                                    <option value="formula">
                                        Formula Gaji Pokok (Depnaker / Standar)
                                    </option>
                                    <option value="fixed">
                                        Nominal Flat per Jam (Fixed Rate)
                                    </option>
                                    <option value="minute_tiered">
                                        Nominal Berjenjang per Menit (Tiered
                                        Menit)
                                    </option>
                                </select>
                                <p className="text-xs text-muted-foreground">
                                    Pilih apakah upah lembur dihitung dari gaji
                                    pokok, tarif tetap per jam, atau rentang
                                    menit berjenjang.
                                </p>
                                <InputError
                                    message={form.errors.overtime_rate_type}
                                />
                            </div>
                        </>
                    )}

                    {isMinuteTiered ? (
                        <div className="space-y-3 rounded-lg border bg-muted/20 p-4 md:col-span-2">
                            <div className="flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
                                <div>
                                    <Label className="font-medium">
                                        Tabel Jenjang Lembur per Menit
                                    </Label>
                                    <p className="text-xs text-muted-foreground">
                                        Tentukan rentang menit durasi lembur
                                        (mis. 10-30 menit, 31-60 menit, 61-90
                                        menit) dan nominal lembur per
                                        pengajuan/kejadian.
                                    </p>
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    size="sm"
                                    onClick={addMinuteTierRow}
                                    className="h-8 gap-1 self-start text-xs sm:self-auto"
                                >
                                    <Plus className="size-3.5" />
                                    Tambah Jenjang
                                </Button>
                            </div>
                            <div className="overflow-x-auto rounded-md border bg-background">
                                <table className="w-full min-w-[500px] text-left text-sm">
                                    <thead className="bg-muted/60 text-xs font-semibold text-muted-foreground uppercase">
                                        <tr>
                                            <th className="w-28 px-3 py-2">
                                                Dari (Menit)
                                            </th>
                                            <th className="w-28 px-3 py-2">
                                                Sampai (Menit)
                                            </th>
                                            <th className="w-40 px-3 py-2">
                                                Nominal Lembur (Rp)
                                            </th>
                                            <th className="px-3 py-2">
                                                Keterangan
                                            </th>
                                            <th className="w-14 px-3 py-2 text-center">
                                                Aksi
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody className="divide-y">
                                        {(
                                            form.data.overtime_minute_tiers ??
                                            []
                                        ).map((tier, index) => (
                                            <tr key={index}>
                                                <td className="p-2">
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        className="h-8 text-xs"
                                                        value={tier.from_minute}
                                                        onChange={(e) =>
                                                            updateMinuteTierField(
                                                                index,
                                                                'from_minute',
                                                                Number(
                                                                    e.target
                                                                        .value,
                                                                ),
                                                            )
                                                        }
                                                    />
                                                </td>
                                                <td className="p-2">
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        placeholder="Tak terhingga"
                                                        className="h-8 text-xs"
                                                        value={
                                                            tier.to_minute ?? ''
                                                        }
                                                        onChange={(e) =>
                                                            updateMinuteTierField(
                                                                index,
                                                                'to_minute',
                                                                e.target
                                                                    .value ===
                                                                    ''
                                                                    ? null
                                                                    : Number(
                                                                          e
                                                                              .target
                                                                              .value,
                                                                      ),
                                                            )
                                                        }
                                                    />
                                                </td>
                                                <td className="p-2">
                                                    <Input
                                                        type="number"
                                                        min="0"
                                                        step="1000"
                                                        className="h-8 font-mono text-xs"
                                                        value={tier.nominal}
                                                        onChange={(e) =>
                                                            updateMinuteTierField(
                                                                index,
                                                                'nominal',
                                                                Number(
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
                                                        className="h-8 text-xs"
                                                        placeholder="Contoh: Lembur 10-30 menit"
                                                        value={
                                                            tier.description ??
                                                            ''
                                                        }
                                                        onChange={(e) =>
                                                            updateMinuteTierField(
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
                                                        size="icon"
                                                        className="h-7 w-7 text-destructive hover:bg-destructive/10"
                                                        onClick={() =>
                                                            removeMinuteTierRow(
                                                                index,
                                                            )
                                                        }
                                                    >
                                                        <Trash2 className="size-3.5" />
                                                    </Button>
                                                </td>
                                            </tr>
                                        ))}
                                        {(
                                            form.data.overtime_minute_tiers ??
                                            []
                                        ).length === 0 && (
                                            <tr>
                                                <td
                                                    colSpan={5}
                                                    className="py-4 text-center text-xs text-muted-foreground"
                                                >
                                                    Belum ada jenjang menit.
                                                    Klik &quot;Tambah
                                                    Jenjang&quot; untuk
                                                    menambahkan tarif lembur per
                                                    rentang menit.
                                                </td>
                                            </tr>
                                        )}
                                    </tbody>
                                </table>
                            </div>
                            <InputError
                                message={
                                    form.errors.overtime_minute_tiers as string
                                }
                            />
                        </div>
                    ) : form.data.overtime_rate_type === 'fixed' ? (
                        <div className="grid gap-2">
                            <Label htmlFor="overtime_fixed_rate_per_hour">
                                Nominal Lembur per Jam (Rp)
                            </Label>
                            <Input
                                id="overtime_fixed_rate_per_hour"
                                type="number"
                                min="0"
                                placeholder="Contoh: 20000"
                                value={
                                    form.data.overtime_fixed_rate_per_hour ?? ''
                                }
                                onChange={(event) =>
                                    form.setData(
                                        'overtime_fixed_rate_per_hour',
                                        (event.target.value === ''
                                            ? ''
                                            : Number(
                                                  event.target.value,
                                              )) as T['overtime_fixed_rate_per_hour'],
                                    )
                                }
                            />
                            <p className="text-xs text-muted-foreground">
                                Nominal tetap per jam yang dibayarkan ke
                                karyawan tanpa menghitung gaji pokok.
                            </p>
                            <InputError
                                message={
                                    form.errors.overtime_fixed_rate_per_hour
                                }
                            />
                        </div>
                    ) : (
                        <>
                            <div className="grid gap-2">
                                <Label htmlFor="overtime_hour_divisor">
                                    Pembagi Jam
                                </Label>
                                <Input
                                    id="overtime_hour_divisor"
                                    type="number"
                                    min="1"
                                    value={form.data.overtime_hour_divisor}
                                    onChange={(event) =>
                                        form.setData(
                                            'overtime_hour_divisor',
                                            Number(
                                                event.target.value,
                                            ) as T['overtime_hour_divisor'],
                                        )
                                    }
                                />
                                <p className="text-xs text-muted-foreground">
                                    Gaji per jam = gaji pokok dibagi divisor.
                                    Standar: 173 jam/bulan.
                                </p>
                                <InputError
                                    message={form.errors.overtime_hour_divisor}
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="overtime_multiplier_hour1">
                                    Multiplier Jam Pertama
                                </Label>
                                <Input
                                    id="overtime_multiplier_hour1"
                                    type="number"
                                    step="0.1"
                                    min="1"
                                    value={form.data.overtime_multiplier_hour1}
                                    onChange={(event) =>
                                        form.setData(
                                            'overtime_multiplier_hour1',
                                            Number(
                                                event.target.value,
                                            ) as T['overtime_multiplier_hour1'],
                                        )
                                    }
                                />
                                <InputError
                                    message={
                                        form.errors.overtime_multiplier_hour1
                                    }
                                />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="overtime_multiplier_subsequent">
                                    Multiplier Jam Selanjutnya
                                </Label>
                                <Input
                                    id="overtime_multiplier_subsequent"
                                    type="number"
                                    step="0.1"
                                    min="1"
                                    value={
                                        form.data.overtime_multiplier_subsequent
                                    }
                                    onChange={(event) =>
                                        form.setData(
                                            'overtime_multiplier_subsequent',
                                            Number(
                                                event.target.value,
                                            ) as T['overtime_multiplier_subsequent'],
                                        )
                                    }
                                />
                                <InputError
                                    message={
                                        form.errors
                                            .overtime_multiplier_subsequent
                                    }
                                />
                            </div>
                        </>
                    )}
                </div>
            </div>

            {/* Section 2: Event Lembur & Insentif */}
            <div
                id="overtime-events"
                className="scroll-mt-20 space-y-4 rounded-xl border border-slate-200/90 bg-white p-5 shadow-xs"
            >
                <div className="flex flex-col gap-3 border-b border-slate-100 pb-4 sm:flex-row sm:items-center sm:justify-between">
                    <div className="space-y-0.5">
                        <div className="flex items-center gap-2">
                            <div className="flex size-7 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600">
                                <CalendarClock className="size-4" />
                            </div>
                            <h3 className="text-sm font-semibold text-slate-900">
                                Event Lembur &amp; Insentif per Jabatan
                            </h3>
                        </div>
                        <p className="pl-9 text-xs text-slate-500">
                            Kustomisasi jenis lembur/kegiatan khusus, tarif
                            insentif, dan pembatasan jabatan karyawan yang
                            berhak mengajukan.
                        </p>
                    </div>
                    <Button
                        type="button"
                        size="sm"
                        onClick={() =>
                            form.setData('overtime_events', [
                                ...form.data.overtime_events,
                                {
                                    code: '',
                                    name: '',
                                    nominal: 0,
                                    unit: 'kegiatan',
                                    position_ids: [],
                                },
                            ] as T['overtime_events'])
                        }
                        className="gap-1.5 self-start text-xs font-medium sm:self-auto"
                    >
                        <Plus className="size-3.5" />
                        Tambah Event Baru
                    </Button>
                </div>

                {form.data.overtime_events.length === 0 ? (
                    <div className="flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-200 bg-slate-50/60 px-4 py-8 text-center">
                        <div className="flex size-10 items-center justify-center rounded-full bg-slate-100 text-slate-400">
                            <Sparkles className="size-5" />
                        </div>
                        <p className="mt-2 text-xs font-medium text-slate-700">
                            Belum Ada Komponen Event Khusus
                        </p>
                        <p className="mt-0.5 max-w-sm text-[11px] text-slate-500">
                            Jika perusahaan memiliki insentif lembur event
                            khusus (seperti event toko, stock opname, dinas
                            luar), tambahkan di sini.
                        </p>
                        <Button
                            type="button"
                            variant="outline"
                            size="sm"
                            onClick={() =>
                                form.setData('overtime_events', [
                                    {
                                        code: '',
                                        name: '',
                                        nominal: 0,
                                        unit: 'kegiatan',
                                        position_ids: [],
                                    },
                                ] as T['overtime_events'])
                            }
                            className="mt-3.5 h-8 gap-1.5 text-xs"
                        >
                            <Plus className="size-3.5" />
                            Buat Event Pertama
                        </Button>
                    </div>
                ) : (
                    <div className="space-y-4">
                        {form.data.overtime_events.map((event, index) => {
                            const selectedCount = (event.position_ids ?? [])
                                .length;
                            const isAllPositions = selectedCount === 0;

                            return (
                                <div
                                    key={index}
                                    className="group relative space-y-3.5 rounded-xl border border-slate-200/80 bg-slate-50/40 p-4 transition-all hover:border-slate-300 hover:bg-slate-50/70 hover:shadow-xs"
                                >
                                    <div className="flex items-center justify-between">
                                        <div className="flex items-center gap-2">
                                            <span className="flex size-5 items-center justify-center rounded-full bg-slate-200 text-[10px] font-bold text-slate-700">
                                                {index + 1}
                                            </span>
                                            <span className="text-xs font-medium text-slate-800">
                                                {event.name
                                                    ? event.name
                                                    : 'Event Baru (Belum diberi nama)'}
                                            </span>
                                            {event.code && (
                                                <span className="rounded bg-slate-200/70 px-1.5 py-0.5 font-mono text-[10px] text-slate-600">
                                                    {event.code}
                                                </span>
                                            )}
                                        </div>

                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() => {
                                                const newEvents = [
                                                    ...form.data
                                                        .overtime_events,
                                                ];
                                                newEvents.splice(index, 1);
                                                form.setData(
                                                    'overtime_events',
                                                    newEvents as T['overtime_events'],
                                                );
                                            }}
                                            className="h-7 gap-1 px-2 text-xs text-rose-500 hover:bg-rose-50 hover:text-rose-600"
                                        >
                                            <Trash2 className="size-3.5" />
                                            Hapus
                                        </Button>
                                    </div>

                                    <div className="grid grid-cols-1 gap-3 md:grid-cols-12">
                                        <div className="space-y-1 md:col-span-3">
                                            <Label className="flex items-center gap-1 text-[11px] font-medium text-slate-600">
                                                <Tag className="size-3 text-slate-400" />
                                                Kode (Opsional)
                                            </Label>
                                            <Input
                                                placeholder="Misal: OT_EVENT"
                                                value={event.code ?? ''}
                                                className="h-9 bg-white font-mono text-xs"
                                                onChange={(e) => {
                                                    const newEvents = [
                                                        ...form.data
                                                            .overtime_events,
                                                    ];
                                                    newEvents[index].code =
                                                        e.target.value.toUpperCase();
                                                    form.setData(
                                                        'overtime_events',
                                                        newEvents as T['overtime_events'],
                                                    );
                                                }}
                                            />
                                        </div>

                                        <div className="space-y-1 md:col-span-4">
                                            <Label className="text-[11px] font-medium text-slate-600">
                                                Nama Event / Kegiatan{' '}
                                                <span className="text-rose-500">
                                                    *
                                                </span>
                                            </Label>
                                            <Input
                                                placeholder="Misal: OT Event Toko / Bazaar"
                                                value={event.name}
                                                className="h-9 bg-white text-xs"
                                                required
                                                onChange={(e) => {
                                                    const newEvents = [
                                                        ...form.data
                                                            .overtime_events,
                                                    ];
                                                    newEvents[index].name =
                                                        e.target.value;
                                                    form.setData(
                                                        'overtime_events',
                                                        newEvents as T['overtime_events'],
                                                    );
                                                }}
                                            />
                                            <InputError
                                                message={
                                                    (
                                                        form.errors as Record<
                                                            string,
                                                            string
                                                        >
                                                    )[
                                                        `overtime_events.${index}.name`
                                                    ]
                                                }
                                            />
                                        </div>

                                        <div className="space-y-1 md:col-span-3">
                                            <Label className="text-[11px] font-medium text-slate-600">
                                                Tarif Insentif{' '}
                                                <span className="text-rose-500">
                                                    *
                                                </span>
                                            </Label>
                                            <div className="relative">
                                                <span className="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-2.5 text-xs text-slate-400">
                                                    Rp
                                                </span>
                                                <Input
                                                    type="text"
                                                    inputMode="numeric"
                                                    placeholder="0"
                                                    value={
                                                        event.nominal
                                                            ? formatThousandDigits(
                                                                  event.nominal,
                                                              )
                                                            : ''
                                                    }
                                                    className="h-9 bg-white pl-8 text-xs font-medium"
                                                    required
                                                    onChange={(e) => {
                                                        const raw =
                                                            normalizeDigitInput(
                                                                e.target.value,
                                                            );
                                                        const newEvents = [
                                                            ...form.data
                                                                .overtime_events,
                                                        ];
                                                        newEvents[
                                                            index
                                                        ].nominal = raw
                                                            ? Number(raw)
                                                            : 0;
                                                        form.setData(
                                                            'overtime_events',
                                                            newEvents as T['overtime_events'],
                                                        );
                                                    }}
                                                />
                                            </div>
                                            <InputError
                                                message={
                                                    (
                                                        form.errors as Record<
                                                            string,
                                                            string
                                                        >
                                                    )[
                                                        `overtime_events.${index}.nominal`
                                                    ]
                                                }
                                            />
                                        </div>

                                        <div className="space-y-1 md:col-span-2">
                                            <Label className="text-[11px] font-medium text-slate-600">
                                                Hitungan Per
                                            </Label>
                                            <select
                                                className="h-9 w-full rounded-md border border-input bg-white px-2.5 text-xs outline-none focus:border-primary"
                                                value={event.unit ?? 'kegiatan'}
                                                onChange={(e) => {
                                                    const newEvents = [
                                                        ...form.data
                                                            .overtime_events,
                                                    ];
                                                    newEvents[index].unit = e
                                                        .target.value as
                                                        | 'kegiatan'
                                                        | 'hari'
                                                        | 'jam'
                                                        | 'kehadiran';
                                                    form.setData(
                                                        'overtime_events',
                                                        newEvents as T['overtime_events'],
                                                    );
                                                }}
                                            >
                                                <option value="kegiatan">
                                                    Kegiatan
                                                </option>
                                                <option value="jam">Jam</option>
                                                <option value="hari">
                                                    Hari
                                                </option>
                                                <option value="kehadiran">
                                                    Kehadiran
                                                </option>
                                            </select>
                                        </div>
                                    </div>

                                    <div className="space-y-2 rounded-lg border border-slate-200/60 bg-white p-3">
                                        <div className="flex flex-wrap items-center justify-between gap-1.5">
                                            <div className="flex items-center gap-1.5">
                                                <Users className="size-3.5 text-slate-400" />
                                                <span className="text-[11px] font-medium text-slate-700">
                                                    Hak Akses Jabatan:
                                                </span>
                                                <span className="text-[11px] text-slate-500">
                                                    {isAllPositions ? (
                                                        <Badge
                                                            variant="secondary"
                                                            className="px-1.5 py-0 text-[10px] font-normal"
                                                        >
                                                            Semua Jabatan Bisa
                                                            Mengajukan
                                                        </Badge>
                                                    ) : (
                                                        <Badge
                                                            variant="outline"
                                                            className="border-indigo-200 bg-indigo-50/50 px-1.5 py-0 text-[10px] font-medium text-indigo-700"
                                                        >
                                                            Terbatas (
                                                            {selectedCount}{' '}
                                                            jabatan)
                                                        </Badge>
                                                    )}
                                                </span>
                                            </div>

                                            {!isAllPositions && (
                                                <button
                                                    type="button"
                                                    onClick={() => {
                                                        const newEvents = [
                                                            ...form.data
                                                                .overtime_events,
                                                        ];
                                                        newEvents[
                                                            index
                                                        ].position_ids = [];
                                                        form.setData(
                                                            'overtime_events',
                                                            newEvents as T['overtime_events'],
                                                        );
                                                    }}
                                                    className="cursor-pointer text-[10px] text-slate-500 underline hover:text-indigo-600"
                                                >
                                                    Bebaskan ke Semua Jabatan
                                                </button>
                                            )}
                                        </div>

                                        <div className="flex flex-wrap gap-1.5 pt-1">
                                            {positions.map((pos) => {
                                                const isSelected = (
                                                    event.position_ids ?? []
                                                ).includes(pos.id);
                                                return (
                                                    <button
                                                        key={pos.id}
                                                        type="button"
                                                        onClick={() => {
                                                            const currentIds =
                                                                event.position_ids ??
                                                                [];
                                                            const nextIds =
                                                                isSelected
                                                                    ? currentIds.filter(
                                                                          (
                                                                              id,
                                                                          ) =>
                                                                              id !==
                                                                              pos.id,
                                                                      )
                                                                    : [
                                                                          ...currentIds,
                                                                          pos.id,
                                                                      ];
                                                            const newEvents = [
                                                                ...form.data
                                                                    .overtime_events,
                                                            ];
                                                            newEvents[
                                                                index
                                                            ].position_ids =
                                                                nextIds;
                                                            form.setData(
                                                                'overtime_events',
                                                                newEvents as T['overtime_events'],
                                                            );
                                                        }}
                                                        className={`inline-flex cursor-pointer items-center gap-1 rounded-full border px-2.5 py-0.5 text-[11px] font-medium transition-all ${
                                                            isSelected
                                                                ? 'border-indigo-600 bg-indigo-600 text-white shadow-xs'
                                                                : 'border-slate-200 bg-slate-50 text-slate-600 hover:bg-slate-100 hover:text-slate-800'
                                                        }`}
                                                    >
                                                        {isSelected && (
                                                            <Check className="size-3" />
                                                        )}
                                                        {pos.name}
                                                    </button>
                                                );
                                            })}
                                            {positions.length === 0 && (
                                                <p className="text-[11px] text-slate-400 italic">
                                                    Belum ada master data
                                                    jabatan terdaftar.
                                                </p>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            );
                        })}
                    </div>
                )}
                <InputError message={form.errors.overtime_events as string} />
            </div>

            {/* Section 3: Auto-Lembur dari Kehadiran */}
            <div
                id="overtime-auto"
                className="scroll-mt-20 space-y-4 rounded-xl border bg-card p-5 shadow-xs"
            >
                <div>
                    <h3 className="text-sm font-semibold text-foreground">
                        Otomatisasi Catat Lembur dari Kehadiran
                    </h3>
                    <p className="text-xs text-muted-foreground">
                        Buat pengajuan lembur otomatis ketika karyawan check-out
                        melebihi jam selesai shift.
                    </p>
                </div>

                <label className="flex cursor-pointer items-start gap-3 rounded-lg border bg-muted/30 p-4">
                    <input
                        type="hidden"
                        name="auto_overtime_from_attendance"
                        value={
                            form.data.auto_overtime_from_attendance ? '1' : '0'
                        }
                    />
                    <input
                        id="auto_overtime_from_attendance"
                        type="checkbox"
                        checked={form.data.auto_overtime_from_attendance}
                        onChange={(event) =>
                            form.setData(
                                'auto_overtime_from_attendance',
                                event.target
                                    .checked as T['auto_overtime_from_attendance'],
                            )
                        }
                        className="mt-0.5 size-4 rounded border-input accent-primary"
                    />
                    <span>
                        <span className="block text-sm font-medium">
                            Otomatis catat lembur jika Clock Out melebihi jam
                            selesai shift
                        </span>
                        <span className="mt-1 block text-xs text-muted-foreground">
                            Saat karyawan absen pulang melebihi jam shift, sistem
                            otomatis membuat pengajuan lembur dengan status
                            &quot;Pending&quot; (perlu approval).
                        </span>
                    </span>
                </label>

                {form.data.auto_overtime_from_attendance && (
                    <div className="grid max-w-sm gap-2 pt-1">
                        <Label htmlFor="auto_overtime_min_minutes">
                            Minimal Kelebihan Menit (Batas Awal Lembur)
                        </Label>
                        <Input
                            id="auto_overtime_min_minutes"
                            type="number"
                            min="1"
                            max="480"
                            value={form.data.auto_overtime_min_minutes}
                            onChange={(event) =>
                                form.setData(
                                    'auto_overtime_min_minutes',
                                    Number(
                                        event.target.value,
                                    ) as T['auto_overtime_min_minutes'],
                                )
                            }
                        />
                        <p className="text-xs text-muted-foreground">
                            Contoh: 30 menit. Jika pulang lebih dari 30 menit
                            setelah jam shift, kelebihan tersebut otomatis
                            dicatat lembur.
                        </p>
                        <InputError
                            message={form.errors.auto_overtime_min_minutes}
                        />
                    </div>
                )}
            </div>
        </>
    );
}
