export type PlanSlug = 'free' | 'core' | 'plus' | 'corporate';

export const PRICE_CORE = 2900;
export const PRICE_PLUS = 7500;
export const PRICE_CORPORATE = 9900;

export const PLAN_PRICES: Record<PlanSlug, number> = {
    free: 0,
    core: PRICE_CORE,
    plus: PRICE_PLUS,
    corporate: PRICE_CORPORATE,
};

export const FREE_TRIAL_FEATURES = [
    'Maks. 10 karyawan',
    'Maks. 30 hari',
    'Fitur inti Basic',
];

export const BASIC_FEATURES = [
    'Data Karyawan & Organisasi',
    'Kehadiran, Shift & Cuti',
    'Lembur & Notifikasi',
    'Portal Karyawan (HSS)',
];

export const CORE_LOCKED_FEATURES = [
    'Penggajian',
    'Rekrutmen',
    'Performance',
    'Kasbon',
    'Asset Management',
];

export const PLUS_FEATURES = ['Seluruh fitur Basic', ...CORE_LOCKED_FEATURES];

export const CORPORATE_FEATURES = [
    'Semua fitur paket Plus',
    'Customized features sesuai alur perusahaan',
    'Custom format slip gaji & laporan',
    'Integrasi & dukungan prioritas',
];

export const idrFormatter = new Intl.NumberFormat('id-ID', {
    style: 'currency',
    currency: 'IDR',
    maximumFractionDigits: 0,
});

export function getPlanPrice(slug: PlanSlug): number {
    return PLAN_PRICES[slug] ?? 0;
}

export function formatPlanPrice(slug: PlanSlug): string {
    const price = getPlanPrice(slug);
    return price === 0 ? 'Gratis' : idrFormatter.format(price);
}
