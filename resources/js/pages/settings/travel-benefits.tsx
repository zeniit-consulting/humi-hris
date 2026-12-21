import { Head, useForm } from '@inertiajs/react';
import { useState } from 'react';
import type { PropsWithChildren } from 'react';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';

type Rate = {
    city: string;
    position_level: string;
    daily_amount: string;
    pocket_amount: string;
    is_active: boolean;
};
type Policy = {
    id: number;
    name: string;
    category: string;
    position_level: string;
    ptkp_category: string;
    min_dependents: number;
    max_dependents: number;
    annual_limit: string;
    covers_dependents: boolean;
    is_active: boolean;
};
type Props = {
    features: {
        business_travel_enabled: boolean;
        medical_benefits_enabled: boolean;
    };
    rates: Rate[];
    policies: Policy[];
    categories: Record<string, string>;
};
const levels = ['*', '0', '1', '2', '3', '4', '5'];
const ptkps = ['*', 'TK/0', 'TK/1', 'TK/2', 'TK/3', 'K/0', 'K/1', 'K/2', 'K/3'];
const money = (value: string | number) =>
    `Rp ${Number(value).toLocaleString('id-ID')}`;
function Field({ label, children }: PropsWithChildren<{ label: string }>) {
    return (
        <label className="grid gap-2 text-sm [&_input]:min-h-11">
            {label}
            {children}
        </label>
    );
}
function Errors({ errors }: { errors: Record<string, string> }) {
    return Object.keys(errors).length > 0 ? (
        <div role="alert" className="space-y-1 text-sm text-destructive">
            {Object.entries(errors).map(([key, message]) => (
                <p key={key}>{message}</p>
            ))}
        </div>
    ) : null;
}
const selectClass =
    'h-11 rounded-md border bg-background pl-3 pr-8 text-sm focus-visible:outline-2 focus-visible:outline-ring';
export default function TravelBenefits({
    features,
    rates,
    policies,
    categories,
}: Props) {
    const featureForm = useForm(features);
    const rateForm = useForm({
        city: '',
        position_level: '*',
        daily_amount: '',
        pocket_amount: '',
        is_active: true,
    });
    const initialPolicy = {
        id: null as number | null,
        name: '',
        category: 'outpatient',
        position_level: '*',
        ptkp_category: '*',
        min_dependents: '0',
        max_dependents: '20',
        annual_limit: '',
        covers_dependents: false,
        is_active: true,
    };
    const policyForm = useForm(initialPolicy);
    const [editingRate, setEditingRate] = useState(false);
    const [tab, setTab] = useState<'rates' | 'policies'>('rates');
    return (
        <AppLayout
            breadcrumbs={[
                { title: 'Dinas & Benefit', href: '/settings/travel-benefits' },
            ]}
        >
            <Head title="Dinas & Benefit" />
            <SettingsLayout>
                <div className="space-y-7 [&_button]:min-h-11">
                    <div>
                        <h1 className="text-xl font-semibold">
                            Dinas & Benefit
                        </h1>
                        <p className="mt-2 text-sm text-muted-foreground">
                            Aktifkan modul sesuai kebijakan perusahaan, lalu
                            lengkapi tarif dan plafonnya. Tidak ada nominal
                            bawaan.
                        </p>
                    </div>
                    <form
                        className="space-y-4 rounded-lg border p-4"
                        onSubmit={(event) => {
                            event.preventDefault();
                            featureForm.patch('/settings/travel-benefits', {
                                preserveScroll: true,
                            });
                        }}
                    >
                        <label className="flex min-h-11 items-center gap-3 text-sm font-medium">
                            <input
                                type="checkbox"
                                role="switch"
                                checked={
                                    featureForm.data.business_travel_enabled
                                }
                                onChange={(event) =>
                                    featureForm.setData(
                                        'business_travel_enabled',
                                        event.target.checked,
                                    )
                                }
                            />
                            Perjalanan Dinas, SPPD & Cash Advance
                        </label>
                        <label className="flex min-h-11 items-center gap-3 text-sm font-medium">
                            <input
                                type="checkbox"
                                role="switch"
                                checked={
                                    featureForm.data.medical_benefits_enabled
                                }
                                onChange={(event) =>
                                    featureForm.setData(
                                        'medical_benefits_enabled',
                                        event.target.checked,
                                    )
                                }
                            />
                            Plafon Benefit & Medical Claim
                        </label>
                        <p className="text-xs text-muted-foreground">
                            Keduanya nonaktif pada awal penggunaan.
                            Menonaktifkan dinas menutup akses modul tanpa
                            menghapus riwayat. Menonaktifkan medical claim
                            menghentikan pengajuan baru; riwayat tetap ada di
                            Reimbursement.
                        </p>
                        <Errors errors={featureForm.errors} />
                        <Button disabled={featureForm.processing}>
                            Simpan Pengaktifan Modul
                        </Button>
                    </form>
                    <div
                        className="flex flex-wrap gap-2"
                        aria-label="Pengaturan master"
                    >
                        <Button
                            variant={tab === 'rates' ? 'default' : 'outline'}
                            onClick={() => setTab('rates')}
                        >
                            Tarif Dinas
                        </Button>
                        <Button
                            variant={tab === 'policies' ? 'default' : 'outline'}
                            onClick={() => setTab('policies')}
                        >
                            Plafon Medis
                        </Button>
                    </div>
                    {tab === 'rates' ? (
                        <section className="space-y-4">
                            <div>
                                <h2 className="font-semibold">
                                    Tarif per kota dan level jabatan
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Level mengikuti field level jabatan
                                    karyawan. Tarif level spesifik mengalahkan
                                    tarif semua level. Hari awal dan akhir dinas
                                    dihitung.
                                </p>
                            </div>
                            <form
                                className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    rateForm.post(
                                        '/settings/travel-benefits/rates',
                                        {
                                            preserveScroll: true,
                                            onSuccess: () => {
                                                rateForm.reset();
                                                setEditingRate(false);
                                            },
                                        },
                                    );
                                }}
                            >
                                <Field label="Kota tujuan">
                                    <Input
                                        required
                                        readOnly={editingRate}
                                        value={rateForm.data.city}
                                        maxLength={100}
                                        onChange={(event) =>
                                            rateForm.setData(
                                                'city',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field label="Level jabatan">
                                    <select
                                        disabled={editingRate}
                                        className={selectClass}
                                        value={rateForm.data.position_level}
                                        onChange={(event) =>
                                            rateForm.setData(
                                                'position_level',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {levels.map((level) => (
                                            <option key={level} value={level}>
                                                {level === '*'
                                                    ? 'Semua level'
                                                    : `Level ${level}`}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Uang harian per hari (Rp)">
                                    <Input
                                        required
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={rateForm.data.daily_amount}
                                        onChange={(event) =>
                                            rateForm.setData(
                                                'daily_amount',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field label="Uang saku per hari (Rp)">
                                    <Input
                                        required
                                        type="number"
                                        min="0"
                                        step="0.01"
                                        value={rateForm.data.pocket_amount}
                                        onChange={(event) =>
                                            rateForm.setData(
                                                'pocket_amount',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <label className="flex min-h-11 items-center gap-2 text-sm">
                                    <input
                                        type="checkbox"
                                        checked={rateForm.data.is_active}
                                        onChange={(event) =>
                                            rateForm.setData(
                                                'is_active',
                                                event.target.checked,
                                            )
                                        }
                                    />
                                    Tarif aktif
                                </label>
                                <div className="flex flex-wrap justify-end gap-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() => {
                                            rateForm.reset();
                                            setEditingRate(false);
                                        }}
                                    >
                                        Reset
                                    </Button>
                                    <Button disabled={rateForm.processing}>
                                        Simpan Tarif
                                    </Button>
                                </div>
                                <div className="sm:col-span-2">
                                    <Errors errors={rateForm.errors} />
                                </div>
                            </form>
                            <div className="divide-y rounded-lg border">
                                {rates.length === 0 && (
                                    <p className="p-5 text-sm text-muted-foreground">
                                        Belum ada tarif. Tambahkan kota dan
                                        nominal sebelum mengajukan dinas.
                                    </p>
                                )}
                                {rates.map((rate) => (
                                    <div
                                        key={`${rate.city}-${rate.position_level}`}
                                        className="flex flex-wrap items-center justify-between gap-3 p-4 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {rate.city},{' '}
                                                {rate.position_level === '*'
                                                    ? 'semua level'
                                                    : `level ${rate.position_level}`}{' '}
                                                (
                                                {rate.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                                )
                                            </p>
                                            <p className="mt-1 text-muted-foreground">
                                                Harian{' '}
                                                {money(rate.daily_amount)} dan
                                                uang saku{' '}
                                                {money(rate.pocket_amount)} per
                                                hari
                                            </p>
                                        </div>
                                        <Button
                                            variant="outline"
                                            onClick={() => {
                                                rateForm.clearErrors();
                                                rateForm.setData(rate);
                                                setEditingRate(true);
                                            }}
                                        >
                                            Edit Tarif
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        </section>
                    ) : (
                        <section className="space-y-4">
                            <div>
                                <h2 className="font-semibold">
                                    Plafon tahunan medis
                                </h2>
                                <p className="mt-1 text-sm text-muted-foreground">
                                    Satu plafon per kategori per
                                    karyawan/keluarga setiap tahun kalender,
                                    berdasarkan tanggal nota. Pending ikut
                                    mencadangkan plafon; penolakan
                                    mengembalikannya.
                                </p>
                                <p className="mt-1 text-xs text-muted-foreground">
                                    Aturan paling spesifik didahulukan: level,
                                    lalu PTKP, lalu rentang tanggungan
                                    tersempit. Jika sama, aturan terbaru
                                    dipakai. Tanggungan mengikuti angka PTKP,
                                    atau jumlah anak bila PTKP kosong.
                                </p>
                            </div>
                            <form
                                className="grid gap-4 rounded-lg border p-4 sm:grid-cols-2"
                                onSubmit={(event) => {
                                    event.preventDefault();
                                    policyForm.post(
                                        '/settings/travel-benefits/policies',
                                        {
                                            preserveScroll: true,
                                            onSuccess: () =>
                                                policyForm.setData(
                                                    initialPolicy,
                                                ),
                                        },
                                    );
                                }}
                            >
                                <Field label="Nama aturan">
                                    <Input
                                        required
                                        value={policyForm.data.name}
                                        maxLength={150}
                                        onChange={(event) =>
                                            policyForm.setData(
                                                'name',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field label="Kategori">
                                    <select
                                        className={selectClass}
                                        value={policyForm.data.category}
                                        onChange={(event) =>
                                            policyForm.setData(
                                                'category',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {Object.entries(categories).map(
                                            ([key, label]) => (
                                                <option key={key} value={key}>
                                                    {label}
                                                </option>
                                            ),
                                        )}
                                    </select>
                                </Field>
                                <Field label="Level jabatan">
                                    <select
                                        className={selectClass}
                                        value={policyForm.data.position_level}
                                        onChange={(event) =>
                                            policyForm.setData(
                                                'position_level',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {levels.map((level) => (
                                            <option key={level} value={level}>
                                                {level === '*'
                                                    ? 'Semua level'
                                                    : `Level ${level}`}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Status PTKP">
                                    <select
                                        className={selectClass}
                                        value={policyForm.data.ptkp_category}
                                        onChange={(event) =>
                                            policyForm.setData(
                                                'ptkp_category',
                                                event.target.value,
                                            )
                                        }
                                    >
                                        {ptkps.map((ptkp) => (
                                            <option key={ptkp} value={ptkp}>
                                                {ptkp === '*'
                                                    ? 'Semua PTKP'
                                                    : ptkp}
                                            </option>
                                        ))}
                                    </select>
                                </Field>
                                <Field label="Minimal tanggungan">
                                    <Input
                                        type="number"
                                        required
                                        min="0"
                                        max="20"
                                        value={policyForm.data.min_dependents}
                                        onChange={(event) =>
                                            policyForm.setData(
                                                'min_dependents',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field label="Maksimal tanggungan">
                                    <Input
                                        type="number"
                                        required
                                        min="0"
                                        max="20"
                                        value={policyForm.data.max_dependents}
                                        onChange={(event) =>
                                            policyForm.setData(
                                                'max_dependents',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <Field label="Plafon tahunan (Rp)">
                                    <Input
                                        type="number"
                                        required
                                        min="0"
                                        step="0.01"
                                        value={policyForm.data.annual_limit}
                                        onChange={(event) =>
                                            policyForm.setData(
                                                'annual_limit',
                                                event.target.value,
                                            )
                                        }
                                    />
                                </Field>
                                <div>
                                    <label className="flex min-h-11 items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={
                                                policyForm.data
                                                    .covers_dependents
                                            }
                                            onChange={(event) =>
                                                policyForm.setData(
                                                    'covers_dependents',
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        Termasuk pasangan / anak
                                    </label>
                                    <label className="flex min-h-11 items-center gap-2 text-sm">
                                        <input
                                            type="checkbox"
                                            checked={policyForm.data.is_active}
                                            onChange={(event) =>
                                                policyForm.setData(
                                                    'is_active',
                                                    event.target.checked,
                                                )
                                            }
                                        />
                                        Aturan aktif
                                    </label>
                                </div>
                                <div className="sm:col-span-2">
                                    <Errors errors={policyForm.errors} />
                                </div>
                                <div className="flex justify-end gap-2 sm:col-span-2">
                                    <Button
                                        type="button"
                                        variant="outline"
                                        onClick={() =>
                                            policyForm.setData(initialPolicy)
                                        }
                                    >
                                        Reset
                                    </Button>
                                    <Button disabled={policyForm.processing}>
                                        Simpan Plafon
                                    </Button>
                                </div>
                            </form>
                            <div className="divide-y rounded-lg border">
                                {policies.length === 0 && (
                                    <p className="p-5 text-sm text-muted-foreground">
                                        Belum ada plafon medis. Tambahkan
                                        kebijakan sesuai ketentuan perusahaan.
                                    </p>
                                )}
                                {policies.map((policy) => (
                                    <div
                                        key={policy.id}
                                        className="flex flex-wrap items-center justify-between gap-3 p-4 text-sm"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {policy.name}:{' '}
                                                {categories[policy.category]} (
                                                {policy.is_active
                                                    ? 'Aktif'
                                                    : 'Nonaktif'}
                                                )
                                            </p>
                                            <p className="mt-1 text-muted-foreground">
                                                Level {policy.position_level},
                                                PTKP {policy.ptkp_category},
                                                tanggungan{' '}
                                                {policy.min_dependents}–
                                                {policy.max_dependents}.{' '}
                                                {money(policy.annual_limit)} /
                                                tahun.
                                            </p>
                                        </div>
                                        <Button
                                            variant="outline"
                                            onClick={() => {
                                                policyForm.clearErrors();
                                                policyForm.setData({
                                                    ...policy,
                                                    min_dependents: String(
                                                        policy.min_dependents,
                                                    ),
                                                    max_dependents: String(
                                                        policy.max_dependents,
                                                    ),
                                                });
                                            }}
                                        >
                                            Edit Plafon
                                        </Button>
                                    </div>
                                ))}
                            </div>
                        </section>
                    )}
                </div>
            </SettingsLayout>
        </AppLayout>
    );
}
