import { Head, useForm } from '@inertiajs/react';
import {
    BellRing,
    Calculator,
    CalendarHeart,
    FileCheck2,
    FileSpreadsheet,
    ShieldCheck,
} from 'lucide-react';
import type { FormEvent } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import {
    Card,
    CardContent,
    CardDescription,
    CardHeader,
    CardTitle,
} from '@/components/ui/card';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import type { BreadcrumbItem } from '@/types';

type SpecialLeaveRule = {
    label: string;
    days: number;
    require_attachment: boolean;
};

type ComplianceProps = {
    special_leave_enabled: boolean;
    special_leave_rules: Record<string, SpecialLeaveRule>;
    policy_acknowledgement_enabled: boolean;
    policy_require_acknowledgement: boolean;
    wlkp_export_enabled: boolean;
    coretax_xml_export_enabled: boolean;
    pjap_enabled: boolean;
    pjap_provider: string;
    pjap_api_url: string;
    has_pjap_api_key: boolean;
    tax_opening_history_enabled: boolean;
    bpjs_jkp_enabled: boolean;
    bpjs_jkp_wage_cap: number;
    bpjs_min_wage_floor: number | string;
    bpjs_jp_retirement_age: number;
    document_expiry_reminder_enabled: boolean;
    document_expiry_reminder_days: number;
    document_expiry_types: string[];
};

const breadcrumbs: BreadcrumbItem[] = [
    { title: 'Pengaturan', href: '/settings/profile' },
    { title: 'Kepatuhan & Regulasi', href: '/settings/compliance' },
];

export default function ComplianceSettingsPage({
    compliance,
    documentExpiryOptions,
    pjapProviders,
}: {
    compliance: ComplianceProps;
    documentExpiryOptions: Record<string, string>;
    pjapProviders: Record<string, string>;
}) {
    const form = useForm({
        ...compliance,
        pjap_api_key: '',
        clear_pjap_api_key: false,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.patch('/settings/compliance', {
            preserveScroll: true,
            onSuccess: () => {
                form.setData((prev) => ({
                    ...prev,
                    pjap_api_key: '',
                    clear_pjap_api_key: false,
                }));
            },
        });
    };

    const updateSpecialRule = (
        key: string,
        patch: Partial<SpecialLeaveRule>,
    ) => {
        form.setData('special_leave_rules', {
            ...form.data.special_leave_rules,
            [key]: {
                ...form.data.special_leave_rules[key],
                ...patch,
            },
        });
    };

    const toggleDocType = (key: string) => {
        const current = form.data.document_expiry_types;
        form.setData(
            'document_expiry_types',
            current.includes(key)
                ? current.filter((item) => item !== key)
                : [...current, key],
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan Kepatuhan & Regulasi" />
            <SettingsLayout>
                <form onSubmit={submit} className="space-y-6">
                    <Heading
                        variant="small"
                        title="Kepatuhan & Regulasi"
                        description="Atur modul kepatuhan ketenagakerjaan Indonesia, perpajakan lanjutan, BPJS, kebijakan perusahaan, dan pengingat dokumen."
                    />

                    {/* 1. Cuti Khusus UU Ketenagakerjaan & UU KIA */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <CalendarHeart className="size-4 text-primary" />
                                Cuti Khusus (UU Ketenagakerjaan &amp; UU KIA)
                            </CardTitle>
                            <CardDescription>
                                Cuti khusus di luar saldo cuti tahunan sesuai ketentuan perundang-undangan.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <label className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                <Checkbox
                                    checked={form.data.special_leave_enabled}
                                    onCheckedChange={(checked) =>
                                        form.setData('special_leave_enabled', checked === true)
                                    }
                                />
                                <span>Aktifkan aturan cuti khusus (tidak memotong cuti tahunan)</span>
                            </label>

                            {form.data.special_leave_enabled && (
                                <div className="divide-y rounded-md border">
                                    {Object.entries(form.data.special_leave_rules).map(([key, rule]) => (
                                        <div
                                            key={key}
                                            className="flex flex-col gap-2 p-3 sm:flex-row sm:items-center sm:justify-between"
                                        >
                                            <span className="text-sm font-medium">{rule.label}</span>
                                            <div className="flex flex-wrap items-center gap-3">
                                                <div className="flex items-center gap-1.5">
                                                    <Input
                                                        type="number"
                                                        min={1}
                                                        max={365}
                                                        className="h-8 w-20"
                                                        value={rule.days}
                                                        onChange={(e) =>
                                                            updateSpecialRule(key, {
                                                                days: Number(e.target.value) || 1,
                                                            })
                                                        }
                                                    />
                                                    <span className="text-xs text-muted-foreground">hari</span>
                                                </div>
                                                <label className="flex cursor-pointer items-center gap-1.5 text-xs">
                                                    <Checkbox
                                                        checked={rule.require_attachment}
                                                        onCheckedChange={(checked) =>
                                                            updateSpecialRule(key, {
                                                                require_attachment: checked === true,
                                                            })
                                                        }
                                                    />
                                                    <span>Wajib lampiran</span>
                                                </label>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* 2. Peraturan Perusahaan (PP) / SOP + Read & Acknowledge */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <FileCheck2 className="size-4 text-primary" />
                                Peraturan Perusahaan (PP) / SOP
                            </CardTitle>
                            <CardDescription>
                                Dokumen kebijakan berversi dengan tanda terima baca digital per karyawan untuk audit Disnaker dan dasar SP.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            <label className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                <Checkbox
                                    checked={form.data.policy_acknowledgement_enabled}
                                    onCheckedChange={(checked) =>
                                        form.setData('policy_acknowledgement_enabled', checked === true)
                                    }
                                />
                                <span>Aktifkan modul PP / SOP &amp; Read &amp; Acknowledge</span>
                            </label>
                            {form.data.policy_acknowledgement_enabled && (
                                <label className="flex cursor-pointer items-center gap-2 pl-6 text-sm">
                                    <Checkbox
                                        checked={form.data.policy_require_acknowledgement}
                                        onCheckedChange={(checked) =>
                                            form.setData('policy_require_acknowledgement', checked === true)
                                        }
                                    />
                                    <span>Wajibkan karyawan menyetujui versi terbaru di portal HSS</span>
                                </label>
                            )}
                        </CardContent>
                    </Card>

                    {/* 3. Ekspor WLKP, XML Coretax & Adapter PJAP */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <FileSpreadsheet className="size-4 text-primary" />
                                Ekspor WLKP, XML Coretax &amp; Adapter PJAP
                            </CardTitle>
                            <CardDescription>
                                Pengaturan pelaporan Disnaker tahunan (WLKP), format XML impor Coretax resmi, dan konektor API PJAP.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <div className="space-y-2.5">
                                <label className="flex cursor-pointer items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={form.data.wlkp_export_enabled}
                                        onCheckedChange={(checked) =>
                                            form.setData('wlkp_export_enabled', checked === true)
                                        }
                                    />
                                    <span>Aktifkan ekspor WLKP (Wajib Lapor Ketenagakerjaan)</span>
                                </label>
                                <label className="flex cursor-pointer items-center gap-2 text-sm">
                                    <Checkbox
                                        checked={form.data.coretax_xml_export_enabled}
                                        onCheckedChange={(checked) =>
                                            form.setData('coretax_xml_export_enabled', checked === true)
                                        }
                                    />
                                    <span>Aktifkan ekspor XML Coretax resmi (selain .xlsx)</span>
                                </label>
                                <label className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                    <Checkbox
                                        checked={form.data.pjap_enabled}
                                        onCheckedChange={(checked) =>
                                            form.setData('pjap_enabled', checked === true)
                                        }
                                    />
                                    <span>Aktifkan opsi adapter API PJAP</span>
                                </label>
                            </div>

                            {form.data.pjap_enabled && (
                                <div className="grid gap-4 rounded-md border bg-muted/30 p-4 sm:grid-cols-2">
                                    <div className="grid gap-1.5">
                                        <Label>Provider PJAP</Label>
                                        <Select
                                            value={form.data.pjap_provider || 'none'}
                                            onValueChange={(val) =>
                                                form.setData('pjap_provider', val === 'none' ? '' : val)
                                            }
                                        >
                                            <SelectTrigger>
                                                <SelectValue placeholder="Pilih provider" />
                                            </SelectTrigger>
                                            <SelectContent>
                                                <SelectItem value="none">Pilih provider</SelectItem>
                                                {Object.entries(pjapProviders).map(([key, label]) => (
                                                    <SelectItem key={key} value={key}>
                                                        {label}
                                                    </SelectItem>
                                                ))}
                                            </SelectContent>
                                        </Select>
                                        <InputError message={form.errors.pjap_provider} />
                                    </div>

                                    <div className="grid gap-1.5">
                                        <Label htmlFor="pjap_api_url">Base URL API PJAP</Label>
                                        <Input
                                            id="pjap_api_url"
                                            type="url"
                                            placeholder="https://api.pjap.example.com"
                                            value={form.data.pjap_api_url}
                                            onChange={(e) => form.setData('pjap_api_url', e.target.value)}
                                        />
                                        <InputError message={form.errors.pjap_api_url} />
                                    </div>

                                    <div className="grid gap-1.5 sm:col-span-2">
                                        <div className="flex items-center gap-2">
                                            <Label htmlFor="pjap_api_key">API Key PJAP</Label>
                                            {compliance.has_pjap_api_key && (
                                                <Badge variant="secondary" className="text-[10px]">
                                                    Tersimpan
                                                </Badge>
                                            )}
                                        </div>
                                        <Input
                                            id="pjap_api_key"
                                            type="password"
                                            placeholder={
                                                compliance.has_pjap_api_key
                                                    ? 'Kosongkan jika tidak ingin mengubah API key'
                                                    : 'Masukkan API key dari PJAP resmi'
                                            }
                                            value={form.data.pjap_api_key}
                                            onChange={(e) => form.setData('pjap_api_key', e.target.value)}
                                        />
                                        <InputError message={form.errors.pjap_api_key} />
                                        {compliance.has_pjap_api_key && (
                                            <label className="mt-1 flex cursor-pointer items-center gap-2 text-xs text-muted-foreground">
                                                <Checkbox
                                                    checked={form.data.clear_pjap_api_key}
                                                    onCheckedChange={(checked) =>
                                                        form.setData('clear_pjap_api_key', checked === true)
                                                    }
                                                />
                                                <span>Hapus API key tersimpan</span>
                                            </label>
                                        )}
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    {/* 4. Histori Pajak Awal Tahun */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <Calculator className="size-4 text-primary" />
                                Histori Pajak Awal Tahun (Jan–Nov)
                            </CardTitle>
                            <CardDescription>
                                Aktifkan untuk perusahaan atau karyawan yang migrasi ke HRIS di tengah tahun agar rekonsiliasi Desember dan 1721-A1 tetap akurat.
                            </CardDescription>
                        </CardHeader>
                        <CardContent>
                            <label className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                <Checkbox
                                    checked={form.data.tax_opening_history_enabled}
                                    onCheckedChange={(checked) =>
                                        form.setData('tax_opening_history_enabled', checked === true)
                                    }
                                />
                                <span>Aktifkan input bruto &amp; PPh 21 awal tahun (Jan–Nov)</span>
                            </label>
                        </CardContent>
                    </Card>

                    {/* 5. Program JKP, Batas Bawah Upah & Usia Pensiun JP */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <ShieldCheck className="size-4 text-primary" />
                                JKP, Batas Bawah Upah &amp; Usia Pensiun JP (BPJS)
                            </CardTitle>
                            <CardDescription>
                                Pengaturan lanjutan BPJS Ketenagakerjaan &amp; Kesehatan sesuai regulasi PP 37/2021 dan PP 45/2015.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <label className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                <Checkbox
                                    checked={form.data.bpjs_jkp_enabled}
                                    onCheckedChange={(checked) =>
                                        form.setData('bpjs_jkp_enabled', checked === true)
                                    }
                                />
                                <span>Aktifkan pencatatan program JKP (Jaminan Kehilangan Pekerjaan)</span>
                            </label>

                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="grid gap-1.5">
                                    <Label htmlFor="bpjs_jkp_wage_cap">Batas Atas Upah JKP (Rp)</Label>
                                    <Input
                                        id="bpjs_jkp_wage_cap"
                                        type="number"
                                        min={0}
                                        value={form.data.bpjs_jkp_wage_cap}
                                        onChange={(e) =>
                                            form.setData('bpjs_jkp_wage_cap', Number(e.target.value) || 0)
                                        }
                                    />
                                    <InputError message={form.errors.bpjs_jkp_wage_cap} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="bpjs_min_wage_floor">UMP / UMK Minimum (Rp)</Label>
                                    <Input
                                        id="bpjs_min_wage_floor"
                                        type="number"
                                        min={0}
                                        placeholder="Opsional"
                                        value={form.data.bpjs_min_wage_floor}
                                        onChange={(e) =>
                                            form.setData('bpjs_min_wage_floor', e.target.value)
                                        }
                                    />
                                    <InputError message={form.errors.bpjs_min_wage_floor} />
                                </div>

                                <div className="grid gap-1.5">
                                    <Label htmlFor="bpjs_jp_retirement_age">Batas Usia Pensiun JP (thn)</Label>
                                    <Input
                                        id="bpjs_jp_retirement_age"
                                        type="number"
                                        min={50}
                                        max={70}
                                        value={form.data.bpjs_jp_retirement_age}
                                        onChange={(e) =>
                                            form.setData('bpjs_jp_retirement_age', Number(e.target.value) || 59)
                                        }
                                    />
                                    <InputError message={form.errors.bpjs_jp_retirement_age} />
                                </div>
                            </div>
                        </CardContent>
                    </Card>

                    {/* 6. Pengingat Masa Berlaku Dokumen */}
                    <Card>
                        <CardHeader>
                            <CardTitle className="flex items-center gap-2 text-base">
                                <BellRing className="size-4 text-primary" />
                                Pengingat Masa Berlaku Dokumen
                            </CardTitle>
                            <CardDescription>
                                Kirim peringatan sebelum dokumen identitas, lisensi, atau izin kerja karyawan habis masa berlakunya.
                            </CardDescription>
                        </CardHeader>
                        <CardContent className="space-y-4">
                            <label className="flex cursor-pointer items-center gap-2 text-sm font-medium">
                                <Checkbox
                                    checked={form.data.document_expiry_reminder_enabled}
                                    onCheckedChange={(checked) =>
                                        form.setData('document_expiry_reminder_enabled', checked === true)
                                    }
                                />
                                <span>Aktifkan pengingat masa berlaku dokumen</span>
                            </label>

                            {form.data.document_expiry_reminder_enabled && (
                                <div className="space-y-4 rounded-md border bg-muted/30 p-4">
                                    <div className="grid max-w-xs gap-1.5">
                                        <Label htmlFor="document_expiry_reminder_days">
                                            Kirim pengingat mulai (hari sebelumnya)
                                        </Label>
                                        <Input
                                            id="document_expiry_reminder_days"
                                            type="number"
                                            min={1}
                                            max={365}
                                            value={form.data.document_expiry_reminder_days}
                                            onChange={(e) =>
                                                form.setData(
                                                    'document_expiry_reminder_days',
                                                    Number(e.target.value) || 30,
                                                )
                                            }
                                        />
                                        <InputError message={form.errors.document_expiry_reminder_days} />
                                    </div>

                                    <div className="space-y-2">
                                        <Label>Jenis Dokumen yang Dipantau</Label>
                                        <div className="grid grid-cols-2 gap-2 sm:grid-cols-4">
                                            {Object.entries(documentExpiryOptions).map(([key, label]) => (
                                                <label
                                                    key={key}
                                                    className="flex cursor-pointer items-center gap-2 text-xs"
                                                >
                                                    <Checkbox
                                                        checked={form.data.document_expiry_types.includes(key)}
                                                        onCheckedChange={() => toggleDocType(key)}
                                                    />
                                                    <span>{label}</span>
                                                </label>
                                            ))}
                                        </div>
                                    </div>
                                </div>
                            )}
                        </CardContent>
                    </Card>

                    <div className="flex justify-end">
                        <Button type="submit" disabled={form.processing}>
                            {form.processing ? 'Menyimpan...' : 'Simpan Pengaturan Kepatuhan'}
                        </Button>
                    </div>
                </form>
            </SettingsLayout>
        </AppLayout>
    );
}
