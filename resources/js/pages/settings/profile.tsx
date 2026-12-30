import { Transition } from '@headlessui/react';
import { Form, Head, Link, usePage } from '@inertiajs/react';
import {
    ImagePlus,
    LoaderCircle,
    LocateFixed,
    MapPin,
    Pencil,
    Plus,
    Search,
    Trash2,
    Upload,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import CompanySettingController from '@/actions/App/Http/Controllers/Settings/CompanySettingController';
import ProfileController from '@/actions/App/Http/Controllers/Settings/ProfileController';
import DeleteUser from '@/components/delete-user';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { LocationNameSearch } from '@/components/location-name-search';
import { MapboxLocationMap } from '@/components/mapbox-location-map';
import { Button } from '@/components/ui/button';
import {
    Dialog,
    DialogContent,
    DialogDescription,
    DialogHeader,
    DialogTitle,
} from '@/components/ui/dialog';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import AppLayout from '@/layouts/app-layout';
import SettingsLayout from '@/layouts/settings/layout';
import { geocodeAddress } from '@/lib/geocoding';
import { edit } from '@/routes/profile';
import { send } from '@/routes/verification';
import type { BreadcrumbItem } from '@/types';

const breadcrumbs: BreadcrumbItem[] = [
    {
        title: 'Pengaturan profil',
        href: edit(),
    },
];

const defaultMapCenter: [number, number] = [-2.548926, 118.0148634];

const parseCoordinate = (value: string): number | null => {
    if (value.trim() === '') {
        return null;
    }

    const parsed = Number(value);

    return Number.isFinite(parsed) ? parsed : null;
};

type LocationMapPickerProps = {
    latitude: string;
    longitude: string;
    radiusMeters?: number;
    locationName?: string;
    onSelect: (latitude: number, longitude: number) => void;
};

function LocationMapPicker({
    latitude,
    longitude,
    radiusMeters = 100,
    locationName = 'Lokasi Utama',
    onSelect,
}: LocationMapPickerProps) {
    const parsedLatitude = parseCoordinate(latitude);
    const parsedLongitude = parseCoordinate(longitude);
    const hasSelectedPoint =
        parsedLatitude !== null && parsedLongitude !== null;
    const center: [number, number] = hasSelectedPoint
        ? [parsedLatitude, parsedLongitude]
        : defaultMapCenter;

    const selectedLocation = useMemo(
        () =>
            hasSelectedPoint
                ? { latitude: parsedLatitude, longitude: parsedLongitude }
                : null,
        [hasSelectedPoint, parsedLatitude, parsedLongitude],
    );

    const mapLocations = useMemo(
        () =>
            hasSelectedPoint
                ? [
                      {
                          name: locationName,
                          address: null,
                          latitude: parsedLatitude,
                          longitude: parsedLongitude,
                          radiusMeters: Math.max(10, radiusMeters),
                      },
                  ]
                : [],
        [
            hasSelectedPoint,
            locationName,
            parsedLatitude,
            parsedLongitude,
            radiusMeters,
        ],
    );

    return (
        <MapboxLocationMap
            center={{ latitude: center[0], longitude: center[1] }}
            zoom={hasSelectedPoint ? 16 : 5}
            className="h-80 w-full"
            locations={mapLocations}
            selectedLocation={selectedLocation}
            autoCenter={selectedLocation}
            onSelect={onSelect}
        />
    );
}

export default function Profile({
    mustVerifyEmail,
    status,
    company,
}: {
    mustVerifyEmail: boolean;
    status?: string;
    company: {
        document_signer_name: string | null;
        document_signer_position: string | null;
        document_signature_url: string | null;
        document_stamp_url: string | null;
        approval_email_notifications_enabled: boolean;
        name: string;
        details: string | null;
        portal_kasbon_enabled: boolean;
        employee_activation_otp_enabled: boolean;
        show_sub_company_menu: boolean;
        show_manpower_request_menu: boolean;
        show_outsourcing_dashboard: boolean;
        logo_url: string | null;
        location_name: string | null;
        location_address: string | null;
        location_latitude: string | number | null;
        location_longitude: string | number | null;
        attendance_radius_meters: number;
        attendance_locations: Array<{
            id?: string;
            name: string;
            address: string | null;
            latitude: string | number;
            longitude: string | number;
            radius_meters: number;
        }>;
        overtime_hour_divisor: number;
        overtime_calculation_mode: 'hourly' | 'threshold_daily' | 'minute_tiered';
        overtime_threshold_hours: number;
        active_working_days: number;
        auto_deduct_leave_for_missing_checkout: boolean;
        overtime_multiplier_hour1: number;
        overtime_multiplier_subsequent: number;
    };
}) {
    const { auth } = usePage().props;
    const [avatarPreview, setAvatarPreview] = useState<string | null>(
        (auth.user.avatar as string | null | undefined) ?? null,
    );
    const [logoPreview, setLogoPreview] = useState<string | null>(
        company.logo_url,
    );
    const [approvalEmailEnabled, setApprovalEmailEnabled] = useState(company.approval_email_notifications_enabled);
    const [portalKasbonEnabled, setPortalKasbonEnabled] = useState(
        company.portal_kasbon_enabled,
    );
    const [employeeActivationOtpEnabled, setEmployeeActivationOtpEnabled] =
        useState(company.employee_activation_otp_enabled);
    const [showSubCompanyMenu, setShowSubCompanyMenu] = useState(
        company.show_sub_company_menu,
    );
    const [showManpowerRequestMenu, setShowManpowerRequestMenu] = useState(
        company.show_manpower_request_menu,
    );
    const [showOutsourcingDashboard, setShowOutsourcingDashboard] = useState(
        company.show_outsourcing_dashboard,
    );
    const [primaryLocation, setPrimaryLocation] = useState({
        address: company.location_address ?? '',
        latitude:
            company.location_latitude !== null &&
            company.location_latitude !== undefined
                ? String(company.location_latitude)
                : '',
        longitude:
            company.location_longitude !== null &&
            company.location_longitude !== undefined
                ? String(company.location_longitude)
                : '',
    });
    const [isResolvingAddress, setIsResolvingAddress] = useState(false);
    const [reverseGeocodeError, setReverseGeocodeError] = useState<
        string | null
    >(null);
    const [attendanceLocations, setAttendanceLocations] = useState(
        company.attendance_locations.length > 0
            ? company.attendance_locations
            : [],
    );
    const [mapPickerIndex, setMapPickerIndex] = useState<number | null>(null);
    const [locationDialogOpen, setLocationDialogOpen] = useState(false);
    const [editingLocationIndex, setEditingLocationIndex] = useState<number | null>(null);
    const [locationDraft, setLocationDraft] = useState<{
        id?: string;
        name: string;
        address: string;
        latitude: string;
        longitude: string;
        radius_meters: string;
    }>({
        name: '',
        address: '',
        latitude: '',
        longitude: '',
        radius_meters: String(company.attendance_radius_meters ?? 100),
    });
    const [locationDraftError, setLocationDraftError] = useState<string | null>(null);
    const [isLocatingDraft, setIsLocatingDraft] = useState(false);

    const openAddLocationDialog = () => {
        setEditingLocationIndex(null);
        setLocationDraft({
            name: '',
            address: '',
            latitude: '',
            longitude: '',
            radius_meters: String(company.attendance_radius_meters ?? 100),
        });
        setLocationDraftError(null);
        setLocationDialogOpen(true);
    };

    const openEditLocationDialog = (index: number) => {
        const loc = attendanceLocations[index];
        if (!loc) return;
        setEditingLocationIndex(index);
        setLocationDraft({
            id: loc.id,
            name: loc.name ?? '',
            address: loc.address ?? '',
            latitude: String(loc.latitude ?? ''),
            longitude: String(loc.longitude ?? ''),
            radius_meters: String(loc.radius_meters ?? 100),
        });
        setLocationDraftError(null);
        setLocationDialogOpen(true);
    };

    const handleLocateDraft = () => {
        if (!navigator.geolocation) {
            setLocationDraftError('Geolocation tidak didukung pada browser ini.');
            return;
        }
        setIsLocatingDraft(true);
        setLocationDraftError(null);
        navigator.geolocation.getCurrentPosition(
            (position) => {
                setIsLocatingDraft(false);
                setLocationDraft((prev) => ({
                    ...prev,
                    latitude: position.coords.latitude.toFixed(7),
                    longitude: position.coords.longitude.toFixed(7),
                }));
            },
            (error) => {
                setIsLocatingDraft(false);
                let message = 'Gagal mendeteksi lokasi perangkat.';
                if (error.code === error.PERMISSION_DENIED) {
                    message = 'Izin akses lokasi ditolak oleh browser.';
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    message = 'Informasi lokasi tidak tersedia pada perangkat.';
                } else if (error.code === error.TIMEOUT) {
                    message = 'Waktu permintaan lokasi habis (timeout).';
                }
                setLocationDraftError(message);
            },
            { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 },
        );
    };

    const handleSaveLocationDraft = () => {
        const trimmedName = locationDraft.name.trim();
        const lat = parseCoordinate(locationDraft.latitude);
        const lng = parseCoordinate(locationDraft.longitude);
        const radius = Math.max(10, Number(locationDraft.radius_meters || 100));

        if (!trimmedName) {
            setLocationDraftError('Nama lokasi wajib diisi.');
            return;
        }
        if (lat === null || lng === null) {
            setLocationDraftError('Titik koordinat pada peta wajib dipilih.');
            return;
        }

        const nextItem = {
            ...(locationDraft.id ? { id: locationDraft.id } : {}),
            name: trimmedName,
            address: locationDraft.address.trim(),
            latitude: lat,
            longitude: lng,
            radius_meters: Number.isFinite(radius) ? radius : 100,
        };

        setAttendanceLocations((current) => {
            if (editingLocationIndex !== null && current[editingLocationIndex]) {
                return current.map((item, idx) =>
                    idx === editingLocationIndex ? nextItem : item,
                );
            }
            return [...current, nextItem];
        });
        setLocationDialogOpen(false);
        setLocationDraftError(null);
    };
    const avatarPreviewRef = useRef<string | null>(null);
    const uploadedPreviewRef = useRef<string | null>(null);
    const reverseGeocodeRequestRef = useRef(0);

    useEffect(() => {
        return () => {
            if (avatarPreviewRef.current) {
                URL.revokeObjectURL(avatarPreviewRef.current);
            }
            if (uploadedPreviewRef.current) {
                URL.revokeObjectURL(uploadedPreviewRef.current);
            }
        };
    }, []);

    useEffect(() => {
        setAvatarPreview(
            (auth.user.avatar as string | null | undefined) ?? null,
        );
    }, [auth.user.avatar]);

    useEffect(() => {
        setPortalKasbonEnabled(company.portal_kasbon_enabled);
        setEmployeeActivationOtpEnabled(
            company.employee_activation_otp_enabled,
        );
        setShowSubCompanyMenu(company.show_sub_company_menu);
        setShowManpowerRequestMenu(company.show_manpower_request_menu);
        setShowOutsourcingDashboard(company.show_outsourcing_dashboard);
    }, [
        company.employee_activation_otp_enabled,
        company.portal_kasbon_enabled,
        company.show_manpower_request_menu,
        company.show_outsourcing_dashboard,
        company.show_sub_company_menu,
    ]);

    const [isLocatingPrimary, setIsLocatingPrimary] = useState(false);
    const [isGeocodingPrimary, setIsGeocodingPrimary] = useState(false);
    const [locationError, setLocationError] = useState<string | null>(null);
    const [addressGeocodeSuccess, setAddressGeocodeSuccess] = useState<string | null>(null);
    const [isLocatingAttendance, setIsLocatingAttendance] = useState(false);
    const [attendanceLocationError, setAttendanceLocationError] = useState<string | null>(null);

    const handleGeocodePrimaryAddress = async () => {
        const address = primaryLocation.address.trim();
        if (!address) {
            setReverseGeocodeError(
                'Ketik alamat terlebih dahulu pada kolom alamat untuk melacak di peta.',
            );
            return;
        }

        setIsGeocodingPrimary(true);
        setReverseGeocodeError(null);
        setAddressGeocodeSuccess(null);

        try {
            const result = await geocodeAddress(address);
            if (result) {
                setPrimaryLocation((current) => ({
                    ...current,
                    latitude: result.latitude.toFixed(7),
                    longitude: result.longitude.toFixed(7),
                }));
                setAddressGeocodeSuccess(
                    'Titik koordinat berhasil dilacak dan disematkan di peta.',
                );
            } else {
                setReverseGeocodeError(
                    'Alamat tidak dapat ditemukan di peta. Coba perjelas nama jalan, kelurahan, atau kota.',
                );
            }
        } catch {
            setReverseGeocodeError(
                'Terjadi kesalahan saat melacak alamat. Silakan coba lagi.',
            );
        } finally {
            setIsGeocodingPrimary(false);
        }
    };

    const handleLocatePrimaryLocation = () => {
        if (!navigator.geolocation) {
            setLocationError('Geolocation tidak didukung oleh browser Anda.');
            return;
        }

        setIsLocatingPrimary(true);
        setLocationError(null);

        navigator.geolocation.getCurrentPosition(
            (position) => {
                setIsLocatingPrimary(false);
                handlePrimaryLocationSelect(
                    position.coords.latitude,
                    position.coords.longitude,
                );
            },
            (error) => {
                setIsLocatingPrimary(false);
                let message = 'Gagal mendeteksi lokasi perangkat.';
                if (error.code === error.PERMISSION_DENIED) {
                    message = 'Izin akses lokasi ditolak oleh browser. Mohon izinkan akses lokasi pada browser Anda.';
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    message = 'Informasi lokasi tidak tersedia pada perangkat.';
                } else if (error.code === error.TIMEOUT) {
                    message = 'Waktu permintaan lokasi habis (timeout).';
                }
                setLocationError(message);
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            },
        );
    };

    const handleLocateAttendanceLocation = (index: number) => {
        if (!navigator.geolocation) {
            setAttendanceLocationError('Geolocation tidak didukung oleh browser Anda.');
            return;
        }

        setIsLocatingAttendance(true);
        setAttendanceLocationError(null);

        navigator.geolocation.getCurrentPosition(
            (position) => {
                setIsLocatingAttendance(false);
                handleAttendanceLocationSelect(
                    index,
                    position.coords.latitude,
                    position.coords.longitude,
                );
            },
            (error) => {
                setIsLocatingAttendance(false);
                let message = 'Gagal mendeteksi lokasi perangkat.';
                if (error.code === error.PERMISSION_DENIED) {
                    message = 'Izin akses lokasi ditolak oleh browser. Mohon izinkan akses lokasi pada browser Anda.';
                } else if (error.code === error.POSITION_UNAVAILABLE) {
                    message = 'Informasi lokasi tidak tersedia pada perangkat.';
                } else if (error.code === error.TIMEOUT) {
                    message = 'Waktu permintaan lokasi habis (timeout).';
                }
                setAttendanceLocationError(message);
            },
            {
                enableHighAccuracy: true,
                timeout: 10000,
                maximumAge: 0,
            },
        );
    };

    const handlePrimaryLocationSelect = async (
        latitude: number,
        longitude: number,
    ) => {
        const requestId = reverseGeocodeRequestRef.current + 1;
        reverseGeocodeRequestRef.current = requestId;
        const nextLatitude = latitude.toFixed(7);
        const nextLongitude = longitude.toFixed(7);

        setPrimaryLocation((current) => ({
            ...current,
            latitude: nextLatitude,
            longitude: nextLongitude,
        }));
        setReverseGeocodeError(null);
        setIsResolvingAddress(true);

        try {
            const response = await fetch(
                `https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=${encodeURIComponent(
                    nextLatitude,
                )}&lon=${encodeURIComponent(nextLongitude)}`,
                {
                    headers: {
                        Accept: 'application/json',
                    },
                },
            );

            if (!response.ok) {
                throw new Error('Reverse geocoding failed.');
            }

            const payload = (await response.json()) as {
                display_name?: string;
            };
            const address = payload.display_name?.trim();

            if (reverseGeocodeRequestRef.current !== requestId) {
                return;
            }

            if (address) {
                setPrimaryLocation((current) => ({
                    ...current,
                    address,
                }));
            } else {
                setReverseGeocodeError(
                    'Alamat tidak ditemukan. Koordinat sudah terisi, alamat bisa diisi manual.',
                );
            }
        } catch {
            if (reverseGeocodeRequestRef.current === requestId) {
                setReverseGeocodeError(
                    'Alamat otomatis gagal dimuat. Koordinat sudah terisi, alamat bisa diisi manual.',
                );
            }
        } finally {
            if (reverseGeocodeRequestRef.current === requestId) {
                setIsResolvingAddress(false);
            }
        }
    };

    const handleAttendanceLocationSelect = (
        index: number,
        latitude: number,
        longitude: number,
    ) => {
        setAttendanceLocations((current) =>
            current.map((location, currentIndex) =>
                currentIndex === index
                    ? {
                          ...location,
                          latitude: latitude.toFixed(7),
                          longitude: longitude.toFixed(7),
                      }
                    : location,
            ),
        );
    };

    return (
        <AppLayout breadcrumbs={breadcrumbs}>
            <Head title="Pengaturan profil" />

            <h1 className="sr-only">Pengaturan profil</h1>

            <SettingsLayout>
                <div className="space-y-6">
                    <Heading
                        variant="small"
                        title="Informasi profil"
                        description="Perbarui nama, alamat email, dan nomor WhatsApp Anda"
                    />

                    <Form
                        {...ProfileController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, recentlySuccessful, errors }) => (
                            <>
                                <div className="grid gap-3">
                                    <Label htmlFor="avatar">Foto profil</Label>

                                    <div className="flex items-center gap-4 rounded-lg border bg-slate-50/60 p-4">
                                        {avatarPreview ? (
                                            <img
                                                src={avatarPreview}
                                                alt="Pratinjau avatar"
                                                className="size-16 rounded-full border object-cover"
                                            />
                                        ) : (
                                            <div className="flex size-16 items-center justify-center rounded-full border bg-white">
                                                <ImagePlus className="size-5 text-slate-400" />
                                            </div>
                                        )}

                                        <div className="space-y-2">
                                            <label
                                                htmlFor="avatar"
                                                className="inline-flex cursor-pointer items-center gap-2 rounded-md border border-slate-300 bg-white px-3 py-2 text-sm font-medium text-slate-800 transition hover:bg-slate-100"
                                            >
                                                <Upload className="size-4" />
                                                Upload avatar
                                            </label>
                                            <input
                                                id="avatar"
                                                name="avatar"
                                                type="file"
                                                accept="image/png,image/jpeg,image/webp"
                                                className="hidden"
                                                onChange={(event) => {
                                                    const file =
                                                        event.target.files?.[0];

                                                    if (
                                                        avatarPreviewRef.current
                                                    ) {
                                                        URL.revokeObjectURL(
                                                            avatarPreviewRef.current,
                                                        );
                                                        avatarPreviewRef.current =
                                                            null;
                                                    }

                                                    if (!file) {
                                                        setAvatarPreview(
                                                            (auth.user
                                                                .avatar as
                                                                | string
                                                                | null
                                                                | undefined) ??
                                                                null,
                                                        );
                                                        return;
                                                    }

                                                    const previewUrl =
                                                        URL.createObjectURL(
                                                            file,
                                                        );
                                                    avatarPreviewRef.current =
                                                        previewUrl;
                                                    setAvatarPreview(
                                                        previewUrl,
                                                    );
                                                }}
                                            />

                                            <p className="text-xs text-slate-500">
                                                PNG/JPG/WEBP, maksimum 2MB.
                                            </p>

                                            {(auth.user.avatar as
                                                | string
                                                | null
                                                | undefined) ? (
                                                <label className="inline-flex items-center gap-2 text-sm text-slate-600">
                                                    <input
                                                        type="checkbox"
                                                        name="remove_avatar"
                                                        value="1"
                                                        onChange={(event) => {
                                                            if (
                                                                event.target
                                                                    .checked
                                                            ) {
                                                                if (
                                                                    avatarPreviewRef.current
                                                                ) {
                                                                    URL.revokeObjectURL(
                                                                        avatarPreviewRef.current,
                                                                    );
                                                                    avatarPreviewRef.current =
                                                                        null;
                                                                }
                                                                setAvatarPreview(
                                                                    null,
                                                                );
                                                            } else {
                                                                setAvatarPreview(
                                                                    (auth.user
                                                                        .avatar as
                                                                        | string
                                                                        | null
                                                                        | undefined) ??
                                                                        null,
                                                                );
                                                            }
                                                        }}
                                                    />
                                                    Hapus avatar saat simpan
                                                </label>
                                            ) : null}
                                        </div>
                                    </div>

                                    <InputError
                                        className="mt-2"
                                        message={errors.avatar}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="name">Name</Label>

                                    <Input
                                        id="name"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.name}
                                        name="name"
                                        required
                                        autoComplete="name"
                                        placeholder="Full name"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="email">Alamat email</Label>

                                    <Input
                                        id="email"
                                        type="email"
                                        className="mt-1 block w-full"
                                        defaultValue={auth.user.email}
                                        name="email"
                                        required
                                        autoComplete="username"
                                        placeholder="Alamat email"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.email}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="phone">
                                        Nomor WhatsApp
                                    </Label>

                                    <Input
                                        id="phone"
                                        type="tel"
                                        className="mt-1 block w-full"
                                        defaultValue={
                                            (auth.user.phone as
                                                | string
                                                | null
                                                | undefined) ?? ''
                                        }
                                        name="phone"
                                        required
                                        autoComplete="tel"
                                        placeholder="081234567890"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.phone}
                                    />

                                    {(auth.user.phone_verified_at as
                                        | string
                                        | null
                                        | undefined) === null ? (
                                        <p className="text-sm text-amber-600">
                                            Nomor WhatsApp belum terverifikasi.
                                        </p>
                                    ) : null}
                                </div>

                                {mustVerifyEmail &&
                                    auth.user.email_verified_at === null && (
                                        <div>
                                            <p className="-mt-4 text-sm text-muted-foreground">
                                                Alamat email Anda belum
                                                terverifikasi.{' '}
                                                <Link
                                                    href={send()}
                                                    as="button"
                                                    className="text-foreground underline decoration-neutral-300 underline-offset-4 transition-colors duration-300 ease-out hover:decoration-current! dark:decoration-neutral-500"
                                                >
                                                    Klik di sini untuk mengirim
                                                    ulang verifikasi email.
                                                </Link>
                                            </p>

                                            {status ===
                                                'verification-link-sent' && (
                                                <div className="mt-2 text-sm font-medium text-green-600">
                                                    Tautan verifikasi baru telah
                                                    dikirim ke alamat email
                                                    Anda.
                                                </div>
                                            )}
                                        </div>
                                    )}

                                <div className="flex items-center gap-4">
                                    <Button
                                        disabled={processing}
                                        data-test="update-profile-button"
                                    >
                                        Save
                                    </Button>

                                    <Transition
                                        show={recentlySuccessful}
                                        enter="transition ease-in-out"
                                        enterFrom="opacity-0"
                                        leave="transition ease-in-out"
                                        leaveTo="opacity-0"
                                    >
                                        <p className="text-sm text-neutral-600">
                                            Tersimpan
                                        </p>
                                    </Transition>
                                </div>
                            </>
                        )}
                    </Form>

                    <Heading
                        variant="small"
                        title="Informasi perusahaan"
                        description="Perbarui nama dan detail perusahaan"
                    />

                    <Form
                        {...CompanySettingController.update.form()}
                        options={{
                            preserveScroll: true,
                        }}
                        className="space-y-6"
                    >
                        {({ processing, recentlySuccessful, errors }) => (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="company_name">
                                        Nama perusahaan
                                    </Label>

                                    <Input
                                        id="company_name"
                                        className="mt-1 block w-full"
                                        defaultValue={company.name}
                                        name="name"
                                        required
                                        placeholder="Nama perusahaan"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.name}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="company_details">
                                        Detail perusahaan
                                    </Label>

                                    <textarea
                                        id="company_details"
                                        className="mt-1 min-h-28 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                        defaultValue={company.details ?? ''}
                                        name="details"
                                        placeholder="Alamat, NPWP, kontak, atau detail perusahaan lainnya"
                                    />

                                    <InputError
                                        className="mt-2"
                                        message={errors.details}
                                    />
                                </div>

                                <div className="grid gap-2">
                                    <Label htmlFor="telegram_group_chat_id">
                                        Telegram Group Chat ID (Rekap Absensi Harian)
                                    </Label>

                                    <Input
                                        id="telegram_group_chat_id"
                                        name="telegram_group_chat_id"
                                        defaultValue={(company as any).telegram_group_chat_id ?? ''}
                                        placeholder="Contoh: -1001234567890"
                                    />

                                    <p className="text-xs text-slate-500">
                                        Bot Telegram akan otomatis mengirim rekap absensi harian setiap jam 09:00 pagi ke grup/channel ini. Pastikan Bot sudah diundang ke dalam grup.
                                    </p>

                                    <InputError
                                        className="mt-2"
                                        message={(errors as any).telegram_group_chat_id}
                                    />
                                </div>

                                <div className="flex items-start gap-3 rounded-lg border p-4">
                                    <input type="hidden" name="approval_email_notifications_enabled" value={approvalEmailEnabled ? '1' : '0'} />
                                    <input
                                        id="approval_email_notifications_enabled"
                                        type="checkbox"
                                        checked={approvalEmailEnabled}
                                        onChange={(event) => setApprovalEmailEnabled(event.target.checked)}
                                        className="mt-1 size-4 rounded border-input accent-primary"
                                    />
                                    <div>
                                        <Label htmlFor="approval_email_notifications_enabled">Notifikasi Email Pengajuan Karyawan</Label>
                                        <p className="mt-1 text-xs text-slate-500">Kirim email kepada karyawan saat pengajuan terkirim, disetujui per tahap, disetujui final, atau ditolak. Berlaku untuk cuti/izin, lembur, koreksi absensi, perubahan shift, dan reimbursement. Pastikan email karyawan terisi.</p>
                                        <InputError message={errors.approval_email_notifications_enabled} />
                                    </div>
                                </div>

                                <div className="grid gap-3 rounded-lg border bg-slate-50/60 p-4">
                                    <div className="flex items-start gap-3">
                                        <input
                                            type="hidden"
                                            name="portal_kasbon_enabled"
                                            value={
                                                portalKasbonEnabled ? '1' : '0'
                                            }
                                        />
                                        <input
                                            id="portal_kasbon_enabled"
                                            type="checkbox"
                                            checked={portalKasbonEnabled}
                                            onChange={(event) =>
                                                setPortalKasbonEnabled(
                                                    event.target.checked,
                                                )
                                            }
                                            className="mt-1 size-4 rounded border-input accent-primary"
                                        />
                                        <div>
                                            <Label htmlFor="portal_kasbon_enabled">
                                                Tampilkan Kasbon di HSS (Humi
                                                Self-service)
                                            </Label>
                                            <p className="mt-1 text-xs text-slate-500">
                                                Jika dimatikan, menu, halaman,
                                                dan API Kasbon tidak dapat
                                                diakses karyawan.
                                            </p>
                                        </div>
                                    </div>

                                    <div className="flex items-start gap-3 border-t pt-3">
                                        <input
                                            type="hidden"
                                            name="employee_activation_otp_enabled"
                                            value={
                                                employeeActivationOtpEnabled
                                                    ? '1'
                                                    : '0'
                                            }
                                        />
                                        <input
                                            id="employee_activation_otp_enabled"
                                            type="checkbox"
                                            checked={
                                                employeeActivationOtpEnabled
                                            }
                                            onChange={(event) =>
                                                setEmployeeActivationOtpEnabled(
                                                    event.target.checked,
                                                )
                                            }
                                            className="mt-1 size-4 rounded border-input accent-primary"
                                        />
                                        <div>
                                            <Label htmlFor="employee_activation_otp_enabled">
                                                Wajibkan OTP Aktivasi Karyawan
                                            </Label>
                                            <p className="mt-1 text-xs text-slate-500">
                                                Jika dimatikan, karyawan dapat
                                                langsung masuk menggunakan
                                                kredensial dari email undangan.
                                            </p>
                                        </div>
                                    </div>
                                </div>

                                <div className="grid gap-3 rounded-lg border bg-slate-50/60 p-4">
                                    <div>
                                        <p className="text-sm font-medium text-slate-900">
                                            Outsourcing
                                        </p>
                                        <p className="mt-1 text-xs text-slate-500">
                                            Atur menu dan ringkasan outsourcing
                                            yang ditampilkan di aplikasi.
                                        </p>
                                    </div>

                                    <div className="grid gap-3 border-t pt-3">
                                        <div className="flex items-start gap-3">
                                            <input
                                                type="hidden"
                                                name="show_sub_company_menu"
                                                value={
                                                    showSubCompanyMenu
                                                        ? '1'
                                                        : '0'
                                                }
                                            />
                                            <input
                                                id="show_sub_company_menu"
                                                type="checkbox"
                                                checked={showSubCompanyMenu}
                                                onChange={(event) =>
                                                    setShowSubCompanyMenu(
                                                        event.target.checked,
                                                    )
                                                }
                                                className="mt-1 size-4 rounded border-input accent-primary"
                                            />
                                            <div>
                                                <Label htmlFor="show_sub_company_menu">
                                                    Tampilkan menu Sub Company
                                                </Label>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    Sembunyikan menu ini jika
                                                    perusahaan tidak menggunakan
                                                    pengelolaan sub-company.
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex items-start gap-3 border-t pt-3">
                                            <input
                                                type="hidden"
                                                name="show_manpower_request_menu"
                                                value={
                                                    showManpowerRequestMenu
                                                        ? '1'
                                                        : '0'
                                                }
                                            />
                                            <input
                                                id="show_manpower_request_menu"
                                                type="checkbox"
                                                checked={
                                                    showManpowerRequestMenu
                                                }
                                                onChange={(event) =>
                                                    setShowManpowerRequestMenu(
                                                        event.target.checked,
                                                    )
                                                }
                                                className="mt-1 size-4 rounded border-input accent-primary"
                                            />
                                            <div>
                                                <Label htmlFor="show_manpower_request_menu">
                                                    Tampilkan menu Manpower
                                                    Request
                                                </Label>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    Sembunyikan menu permintaan
                                                    tenaga kerja dari sidebar.
                                                </p>
                                            </div>
                                        </div>

                                        <div className="flex items-start gap-3 border-t pt-3">
                                            <input
                                                type="hidden"
                                                name="show_outsourcing_dashboard"
                                                value={
                                                    showOutsourcingDashboard
                                                        ? '1'
                                                        : '0'
                                                }
                                            />
                                            <input
                                                id="show_outsourcing_dashboard"
                                                type="checkbox"
                                                checked={
                                                    showOutsourcingDashboard
                                                }
                                                onChange={(event) =>
                                                    setShowOutsourcingDashboard(
                                                        event.target.checked,
                                                    )
                                                }
                                                className="mt-1 size-4 rounded border-input accent-primary"
                                            />
                                            <div>
                                                <Label htmlFor="show_outsourcing_dashboard">
                                                    Tampilkan card Outsourcing
                                                    di Dashboard
                                                </Label>
                                                <p className="mt-1 text-xs text-slate-500">
                                                    Sembunyikan seluruh
                                                    ringkasan operasional
                                                    outsourcing dari dashboard
                                                    utama.
                                                </p>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                <div className="rounded-lg border bg-slate-50/60 p-4">
                                    <div className="mb-4 flex items-center gap-2">
                                        <MapPin className="size-4 text-slate-600" />
                                        <div>
                                            <p className="text-sm font-medium text-slate-900">
                                                Lokasi perusahaan
                                            </p>
                                            <p className="text-xs text-slate-500">
                                                Lokasi utama kantor dan radius
                                                default attendance.
                                            </p>
                                        </div>
                                    </div>

                                    <div className="grid gap-4 md:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="location_name">
                                                Nama lokasi utama
                                            </Label>
                                            <Input
                                                id="location_name"
                                                name="location_name"
                                                defaultValue={
                                                    company.location_name ?? ''
                                                }
                                                placeholder="Kantor pusat"
                                            />
                                            <InputError
                                                className="mt-2"
                                                message={errors.location_name}
                                            />
                                        </div>

                                        <div className="grid gap-2">
                                            <Label htmlFor="attendance_radius_meters">
                                                Radius default attendance
                                                (meter)
                                            </Label>
                                            <Input
                                                id="attendance_radius_meters"
                                                name="attendance_radius_meters"
                                                type="number"
                                                min="10"
                                                defaultValue={String(
                                                    company.attendance_radius_meters ??
                                                        100,
                                                )}
                                                placeholder="100"
                                            />
                                            <InputError
                                                className="mt-2"
                                                message={
                                                    errors.attendance_radius_meters
                                                }
                                            />
                                        </div>

                                        <div className="grid gap-2 md:col-span-2">
                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <Label htmlFor="location_address">
                                                    Alamat lokasi utama
                                                </Label>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={handleGeocodePrimaryAddress}
                                                    disabled={isGeocodingPrimary || isResolvingAddress}
                                                    className="h-8 gap-1.5 self-start text-xs sm:self-auto shrink-0"
                                                >
                                                    {isGeocodingPrimary ? (
                                                        <LoaderCircle className="size-3.5 animate-spin" />
                                                    ) : (
                                                        <Search className="size-3.5" />
                                                    )}
                                                    {isGeocodingPrimary
                                                        ? 'Melacak alamat...'
                                                        : 'Lacak Alamat di Peta'}
                                                </Button>
                                            </div>
                                            <textarea
                                                id="location_address"
                                                className="min-h-24 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                value={primaryLocation.address}
                                                name="location_address"
                                                onChange={(event) => {
                                                    setPrimaryLocation(
                                                        (current) => ({
                                                            ...current,
                                                            address:
                                                                event.target
                                                                    .value,
                                                        }),
                                                    );
                                                    setReverseGeocodeError(null);
                                                    setAddressGeocodeSuccess(null);
                                                }}
                                                placeholder="Alamat kantor pusat"
                                            />
                                            {isResolvingAddress ? (
                                                <p className="inline-flex items-center gap-2 text-xs text-slate-500">
                                                    <LoaderCircle className="size-3 animate-spin" />
                                                    Mengambil alamat dari titik
                                                    map...
                                                </p>
                                            ) : null}
                                            {addressGeocodeSuccess ? (
                                                <p className="text-xs text-emerald-600 dark:text-emerald-400">
                                                    {addressGeocodeSuccess}
                                                </p>
                                            ) : null}
                                            {reverseGeocodeError ? (
                                                <p className="text-xs text-amber-600">
                                                    {reverseGeocodeError}
                                                </p>
                                            ) : null}
                                            <InputError
                                                className="mt-2"
                                                message={
                                                    errors.location_address
                                                }
                                            />
                                        </div>

                                        <div className="grid gap-3 md:col-span-2">
                                            <input
                                                type="hidden"
                                                name="location_latitude"
                                                value={primaryLocation.latitude}
                                            />
                                            <input
                                                type="hidden"
                                                name="location_longitude"
                                                value={
                                                    primaryLocation.longitude
                                                }
                                            />

                                            <div className="flex flex-wrap items-center justify-between gap-2">
                                                <div>
                                                    <Label>
                                                        Pilih titik lokasi di map
                                                    </Label>
                                                    <p className="mt-1 text-xs text-slate-500">
                                                        Klik pada map atau gunakan tombol lokasi perangkat untuk mengisi
                                                        latitude, longitude, dan
                                                        alamat lokasi utama secara
                                                        otomatis.
                                                    </p>
                                                </div>
                                                <div className="flex items-center gap-2">
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={handleGeocodePrimaryAddress}
                                                        disabled={isGeocodingPrimary}
                                                        className="h-8 gap-1.5 self-start text-xs sm:self-auto shrink-0"
                                                    >
                                                        {isGeocodingPrimary ? (
                                                            <LoaderCircle className="size-3.5 animate-spin" />
                                                        ) : (
                                                            <Search className="size-3.5" />
                                                        )}
                                                        {isGeocodingPrimary
                                                            ? 'Melacak...'
                                                            : 'Lacak dari Alamat'}
                                                    </Button>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={handleLocatePrimaryLocation}
                                                        disabled={isLocatingPrimary}
                                                        className="h-8 gap-1.5 self-start text-xs sm:self-auto shrink-0"
                                                    >
                                                        {isLocatingPrimary ? (
                                                            <LoaderCircle className="size-3.5 animate-spin" />
                                                        ) : (
                                                            <LocateFixed className="size-3.5" />
                                                        )}
                                                        {isLocatingPrimary
                                                            ? 'Mencari lokasi...'
                                                            : 'Locate My Location'}
                                                    </Button>
                                                </div>
                                            </div>

                                            {locationError ? (
                                                <p className="text-xs text-rose-600 dark:text-rose-400">
                                                    {locationError}
                                                </p>
                                            ) : null}

                                            <div className="overflow-hidden rounded-lg border bg-white">
                                                <LocationMapPicker
                                                    latitude={
                                                        primaryLocation.latitude
                                                    }
                                                    longitude={
                                                        primaryLocation.longitude
                                                    }
                                                    radiusMeters={
                                                        Number(
                                                            company.attendance_radius_meters,
                                                        ) || 100
                                                    }
                                                    locationName={
                                                        company.location_name ||
                                                        'Kantor Pusat'
                                                    }
                                                    onSelect={
                                                        handlePrimaryLocationSelect
                                                    }
                                                />
                                            </div>

                                            <div className="grid gap-3 rounded-md border bg-white p-3 text-sm md:grid-cols-2">
                                                <div>
                                                    <p className="text-xs font-medium tracking-wide text-slate-500 uppercase">
                                                        Latitude
                                                    </p>
                                                    <p className="mt-1 font-mono text-slate-900">
                                                        {primaryLocation.latitude ||
                                                            'Belum dipilih'}
                                                    </p>
                                                </div>
                                                <div>
                                                    <p className="text-xs font-medium tracking-wide text-slate-500 uppercase">
                                                        Longitude
                                                    </p>
                                                    <p className="mt-1 font-mono text-slate-900">
                                                        {primaryLocation.longitude ||
                                                            'Belum dipilih'}
                                                    </p>
                                                </div>
                                            </div>

                                            <InputError
                                                className="mt-2"
                                                message={
                                                    errors.location_latitude
                                                }
                                            />
                                            <InputError
                                                className="mt-2"
                                                message={
                                                    errors.location_longitude
                                                }
                                            />
                                        </div>
                                    </div>
                                </div>

                                <div className="rounded-lg border p-4">
                                    <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
                                        <div>
                                            <p className="text-sm font-medium text-slate-900">
                                                Multi-location attendance
                                            </p>
                                            <p className="text-xs text-slate-500">
                                                Tambahkan beberapa titik absensi
                                                dengan radius maksimal
                                                masing-masing.
                                            </p>
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            size="sm"
                                            onClick={openAddLocationDialog}
                                        >
                                            <Plus className="size-4" />
                                            Tambah Lokasi
                                        </Button>
                                    </div>

                                    {attendanceLocations.map(
                                        (location, index) => (
                                            <div
                                                key={`attendance-location-hidden-${index}`}
                                                className="hidden"
                                            >
                                                {location.id ? (
                                                    <input
                                                        type="hidden"
                                                        name={`attendance_locations[${index}][id]`}
                                                        value={location.id}
                                                    />
                                                ) : null}
                                                <input
                                                    type="hidden"
                                                    name={`attendance_locations[${index}][name]`}
                                                    value={location.name ?? ''}
                                                />
                                                <input
                                                    type="hidden"
                                                    name={`attendance_locations[${index}][radius_meters]`}
                                                    value={String(
                                                        location.radius_meters ??
                                                            100,
                                                    )}
                                                />
                                                <input
                                                    type="hidden"
                                                    name={`attendance_locations[${index}][address]`}
                                                    value={
                                                        location.address ?? ''
                                                    }
                                                />
                                                <input
                                                    type="hidden"
                                                    name={`attendance_locations[${index}][latitude]`}
                                                    value={String(
                                                        location.latitude ?? '',
                                                    )}
                                                />
                                                <input
                                                    type="hidden"
                                                    name={`attendance_locations[${index}][longitude]`}
                                                    value={String(
                                                        location.longitude ??
                                                            '',
                                                    )}
                                                />
                                            </div>
                                        ),
                                    )}

                                    {attendanceLocations.length === 0 ? (
                                        <div className="flex flex-col items-center justify-center rounded-md border border-dashed bg-slate-50/50 px-4 py-8 text-center">
                                            <MapPin className="size-6 text-slate-400" />
                                            <p className="mt-2 text-sm font-medium text-slate-700">
                                                Belum ada lokasi tambahan
                                            </p>
                                            <p className="mt-1 text-xs text-slate-500">
                                                Klik &ldquo;Tambah Lokasi&rdquo;
                                                untuk menambahkan cabang atau
                                                titik absensi baru.
                                            </p>
                                        </div>
                                    ) : (
                                        <div className="grid gap-3 sm:grid-cols-2">
                                            {attendanceLocations.map(
                                                (location, index) => (
                                                    <div
                                                        key={`attendance-location-card-${index}`}
                                                        className="flex flex-col justify-between gap-3 rounded-lg border bg-slate-50/60 p-4"
                                                    >
                                                        <div className="space-y-1.5">
                                                            <div className="flex items-start justify-between gap-2">
                                                                <p className="truncate text-sm font-semibold text-slate-900">
                                                                    {location.name ||
                                                                        `Lokasi #${index + 1}`}
                                                                </p>
                                                                <span className="inline-flex shrink-0 items-center rounded-full border bg-white px-2 py-0.5 text-[11px] font-medium text-slate-700">
                                                                    {location.radius_meters ||
                                                                        100}{' '}
                                                                    m
                                                                </span>
                                                            </div>
                                                            <p className="line-clamp-2 text-xs text-slate-600">
                                                                {location.address ||
                                                                    'Alamat belum diisi'}
                                                            </p>
                                                            <p className="font-mono text-[11px] text-slate-500">
                                                                {location.latitude &&
                                                                location.longitude
                                                                    ? `${location.latitude}, ${location.longitude}`
                                                                    : 'Koordinat belum dipilih'}
                                                            </p>
                                                        </div>
                                                        <div className="flex items-center justify-end gap-1.5 border-t pt-2.5">
                                                            <Button
                                                                type="button"
                                                                variant="outline"
                                                                size="sm"
                                                                className="h-8 gap-1.5 text-xs"
                                                                onClick={() =>
                                                                    openEditLocationDialog(
                                                                        index,
                                                                    )
                                                                }
                                                            >
                                                                <Pencil className="size-3.5" />
                                                                Edit
                                                            </Button>
                                                            <Button
                                                                type="button"
                                                                variant="ghost"
                                                                size="sm"
                                                                className="h-8 gap-1.5 text-xs text-rose-600 hover:bg-rose-50 hover:text-rose-700"
                                                                onClick={() =>
                                                                    setAttendanceLocations(
                                                                        (
                                                                            current,
                                                                        ) =>
                                                                            current.filter(
                                                                                (
                                                                                    _item,
                                                                                    currentIndex,
                                                                                ) =>
                                                                                    currentIndex !==
                                                                                    index,
                                                                            ),
                                                                    )
                                                                }
                                                            >
                                                                <Trash2 className="size-3.5" />
                                                                Hapus
                                                            </Button>
                                                        </div>
                                                    </div>
                                                ),
                                            )}
                                        </div>
                                    )}
                                </div>

                                <Dialog
                                    open={locationDialogOpen}
                                    onOpenChange={setLocationDialogOpen}
                                >
                                    <DialogContent className="max-h-[90vh] max-w-2xl overflow-y-auto">
                                        <DialogHeader>
                                            <DialogTitle>
                                                {editingLocationIndex !== null
                                                    ? 'Edit Lokasi Absensi'
                                                    : 'Tambah Lokasi Absensi'}
                                            </DialogTitle>
                                            <DialogDescription>
                                                Cari nama tempat/gedung, gunakan
                                                lokasi saat ini, atau klik
                                                langsung pada peta. Perubahan
                                                disimpan setelah klik
                                                &ldquo;Simpan Lokasi&rdquo; lalu
                                                simpan pengaturan perusahaan.
                                            </DialogDescription>
                                        </DialogHeader>
                                        <div className="space-y-4">
                                            <div className="grid gap-4 sm:grid-cols-2">
                                                <div className="grid gap-2">
                                                    <Label htmlFor="draft-location-name">
                                                        Nama lokasi{' '}
                                                        <span className="text-rose-500">
                                                            *
                                                        </span>
                                                    </Label>
                                                    <Input
                                                        id="draft-location-name"
                                                        value={
                                                            locationDraft.name
                                                        }
                                                        onChange={(event) => {
                                                            setLocationDraftError(
                                                                null,
                                                            );
                                                            setLocationDraft(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    name: event
                                                                        .target
                                                                        .value,
                                                                }),
                                                            );
                                                        }}
                                                        placeholder="Cabang Jakarta"
                                                    />
                                                </div>
                                                <div className="grid gap-2">
                                                    <Label htmlFor="draft-location-radius">
                                                        Radius (meter)
                                                    </Label>
                                                    <Input
                                                        id="draft-location-radius"
                                                        type="number"
                                                        min="10"
                                                        value={
                                                            locationDraft.radius_meters
                                                        }
                                                        onChange={(event) =>
                                                            setLocationDraft(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    radius_meters:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                }),
                                                            )
                                                        }
                                                        placeholder="100"
                                                    />
                                                </div>
                                                <div className="grid gap-2 sm:col-span-2">
                                                    <Label htmlFor="draft-location-address">
                                                        Alamat
                                                    </Label>
                                                    <textarea
                                                        id="draft-location-address"
                                                        className="min-h-16 w-full rounded-md border border-input bg-background px-3 py-2 text-sm"
                                                        value={
                                                            locationDraft.address
                                                        }
                                                        onChange={(event) =>
                                                            setLocationDraft(
                                                                (prev) => ({
                                                                    ...prev,
                                                                    address:
                                                                        event
                                                                            .target
                                                                            .value,
                                                                }),
                                                            )
                                                        }
                                                        placeholder="Alamat lokasi absensi"
                                                    />
                                                </div>
                                            </div>

                                            <div className="space-y-2">
                                                <div className="flex flex-wrap items-center justify-between gap-2">
                                                    <Label htmlFor="draft-location-search">
                                                        Cari Nama Tempat /
                                                        Gedung / Kantor
                                                    </Label>
                                                    <Button
                                                        type="button"
                                                        variant="outline"
                                                        size="sm"
                                                        onClick={
                                                            handleLocateDraft
                                                        }
                                                        disabled={
                                                            isLocatingDraft
                                                        }
                                                        className="h-8 gap-1.5 text-xs"
                                                    >
                                                        {isLocatingDraft ? (
                                                            <LoaderCircle className="size-3.5 animate-spin" />
                                                        ) : (
                                                            <LocateFixed className="size-3.5" />
                                                        )}
                                                        {isLocatingDraft
                                                            ? 'Mencari...'
                                                            : 'Lokasi Saya'}
                                                    </Button>
                                                </div>
                                                <LocationNameSearch
                                                    id="draft-location-search"
                                                    onSelect={(result) => {
                                                        setLocationDraftError(
                                                            null,
                                                        );
                                                        setLocationDraft(
                                                            (prev) => ({
                                                                ...prev,
                                                                latitude:
                                                                    result.latitude.toFixed(
                                                                        7,
                                                                    ),
                                                                longitude:
                                                                    result.longitude.toFixed(
                                                                        7,
                                                                    ),
                                                                name: prev.name.trim()
                                                                    ? prev.name
                                                                    : result.placeName ||
                                                                      '',
                                                                address:
                                                                    prev.address.trim()
                                                                        ? prev.address
                                                                        : result.displayName ||
                                                                          '',
                                                            }),
                                                        );
                                                    }}
                                                />
                                            </div>

                                            <div className="overflow-hidden rounded-lg border">
                                                <LocationMapPicker
                                                    latitude={
                                                        locationDraft.latitude
                                                    }
                                                    longitude={
                                                        locationDraft.longitude
                                                    }
                                                    radiusMeters={
                                                        Number(
                                                            locationDraft.radius_meters,
                                                        ) || 100
                                                    }
                                                    locationName={
                                                        locationDraft.name ||
                                                        'Lokasi Absensi'
                                                    }
                                                    onSelect={(
                                                        latitude,
                                                        longitude,
                                                    ) => {
                                                        setLocationDraftError(
                                                            null,
                                                        );
                                                        setLocationDraft(
                                                            (prev) => ({
                                                                ...prev,
                                                                latitude:
                                                                    latitude.toFixed(
                                                                        7,
                                                                    ),
                                                                longitude:
                                                                    longitude.toFixed(
                                                                        7,
                                                                    ),
                                                            }),
                                                        );
                                                    }}
                                                />
                                            </div>

                                            <div className="flex flex-wrap items-center justify-between gap-2 rounded-md border bg-slate-50 px-3 py-2 text-xs">
                                                <span className="text-slate-600">
                                                    Koordinat:
                                                </span>
                                                <span className="font-mono text-slate-900">
                                                    {locationDraft.latitude &&
                                                    locationDraft.longitude
                                                        ? `${locationDraft.latitude}, ${locationDraft.longitude}`
                                                        : 'Belum dipilih'}
                                                </span>
                                            </div>

                                            {locationDraftError ? (
                                                <p className="text-xs font-medium text-rose-600">
                                                    {locationDraftError}
                                                </p>
                                            ) : null}

                                            <div className="flex items-center justify-end gap-2 pt-1">
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    onClick={() =>
                                                        setLocationDialogOpen(
                                                            false,
                                                        )
                                                    }
                                                >
                                                    Batal
                                                </Button>
                                                <Button
                                                    type="button"
                                                    onClick={
                                                        handleSaveLocationDraft
                                                    }
                                                >
                                                    Simpan Lokasi
                                                </Button>
                                            </div>
                                        </div>
                                    </DialogContent>
                                </Dialog>

                                <Dialog
                                    open={mapPickerIndex !== null}
                                    onOpenChange={(open) => {
                                        if (!open) setMapPickerIndex(null);
                                    }}
                                >
                                    <DialogContent className="max-w-3xl">
                                        <DialogHeader>
                                            <div className="flex flex-wrap items-center justify-between gap-3 pr-6">
                                                <div>
                                                    <DialogTitle>
                                                        Pilih titik lokasi absensi
                                                    </DialogTitle>
                                                    <DialogDescription>
                                                        Klik peta atau gunakan lokasi perangkat untuk menyimpan
                                                        latitude dan longitude pada
                                                        lokasi ini.
                                                    </DialogDescription>
                                                </div>
                                                <Button
                                                    type="button"
                                                    variant="outline"
                                                    size="sm"
                                                    onClick={() =>
                                                        mapPickerIndex !== null &&
                                                        handleLocateAttendanceLocation(mapPickerIndex)
                                                    }
                                                    disabled={isLocatingAttendance}
                                                    className="h-8 gap-1.5 shrink-0 text-xs"
                                                >
                                                    {isLocatingAttendance ? (
                                                        <LoaderCircle className="size-3.5 animate-spin" />
                                                    ) : (
                                                        <LocateFixed className="size-3.5" />
                                                    )}
                                                    {isLocatingAttendance
                                                        ? 'Mencari...'
                                                        : 'Locate My Location'}
                                                </Button>
                                            </div>
                                            {attendanceLocationError ? (
                                                <p className="text-xs text-rose-600 dark:text-rose-400">
                                                    {attendanceLocationError}
                                                </p>
                                            ) : null}
                                        </DialogHeader>
                                        {mapPickerIndex !== null &&
                                        attendanceLocations[mapPickerIndex] ? (
                                            <div className="overflow-hidden rounded-lg border">
                                                <LocationMapPicker
                                                    latitude={String(
                                                        attendanceLocations[
                                                            mapPickerIndex
                                                        ].latitude ?? '',
                                                    )}
                                                    longitude={String(
                                                        attendanceLocations[
                                                            mapPickerIndex
                                                        ].longitude ?? '',
                                                    )}
                                                    radiusMeters={
                                                        Number(
                                                            attendanceLocations[
                                                                mapPickerIndex
                                                            ].radius_meters,
                                                        ) || 100
                                                    }
                                                    locationName={
                                                        attendanceLocations[
                                                            mapPickerIndex
                                                        ].name ||
                                                        'Lokasi Absensi'
                                                    }
                                                    onSelect={(
                                                        latitude,
                                                        longitude,
                                                    ) => {
                                                        handleAttendanceLocationSelect(
                                                            mapPickerIndex,
                                                            latitude,
                                                            longitude,
                                                        );
                                                        setMapPickerIndex(null);
                                                    }}
                                                />
                                            </div>
                                        ) : null}
                                    </DialogContent>
                                </Dialog>

                                <fieldset className="space-y-4 rounded-lg border p-4">
                                    <legend className="px-2 text-sm font-semibold">Pengesahan dokumen</legend>
                                    <p className="text-sm text-muted-foreground">Digunakan pada payslip dan surat teguran. PNG transparan disarankan untuk tanda tangan dan stempel.</p>
                                    <div className="grid gap-4 sm:grid-cols-2">
                                        <div className="grid gap-2">
                                            <Label htmlFor="document_signer_name">Nama penanggung jawab</Label>
                                            <Input id="document_signer_name" name="document_signer_name" defaultValue={company.document_signer_name ?? ''} maxLength={150} placeholder="Nama penanggung jawab" />
                                            <InputError message={errors.document_signer_name} />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor="document_signer_position">Jabatan penanggung jawab</Label>
                                            <Input id="document_signer_position" name="document_signer_position" defaultValue={company.document_signer_position ?? 'HR / Direktur'} maxLength={150} />
                                            <InputError message={errors.document_signer_position} />
                                        </div>
                                        {(['signature', 'stamp'] as const).map((asset) => {
                                            const label = asset === 'signature' ? 'Tanda tangan' : 'Stempel perusahaan';
                                            const url = asset === 'signature' ? company.document_signature_url : company.document_stamp_url;
                                            return <div key={asset} className="space-y-2">
                                                <Label htmlFor={`document_${asset}`}>{label}</Label>
                                                {url && <img src={url} alt={`${label} tersimpan`} className="h-24 max-w-full rounded border bg-white p-2 object-contain" />}
                                                <Input id={`document_${asset}`} name={`document_${asset}`} type="file" accept="image/png,image/jpeg,image/webp" />
                                                <p className="text-xs text-muted-foreground">PNG, JPG, WEBP. Maksimal 2 MB.</p>
                                                <InputError message={errors[`document_${asset}`]} />
                                                {url && <label className="flex min-h-11 items-center gap-2 text-sm"><input type="checkbox" name={`remove_document_${asset}`} value="1" />Hapus {label.toLowerCase()} tersimpan</label>}
                                            </div>;
                                        })}
                                    </div>
                                </fieldset>
                                <div className="grid gap-2">
                                    <Label htmlFor="company_logo">
                                        Logo perusahaan
                                    </Label>

                                    <label
                                        htmlFor="company_logo"
                                        className="block cursor-pointer rounded-lg border border-dashed border-slate-300 bg-slate-50 p-4 transition hover:bg-slate-100"
                                    >
                                        <input
                                            id="company_logo"
                                            name="logo"
                                            type="file"
                                            accept="image/png,image/jpeg,image/webp"
                                            className="hidden"
                                            onChange={(event) => {
                                                const file =
                                                    event.target.files?.[0];

                                                if (!file) {
                                                    if (
                                                        uploadedPreviewRef.current
                                                    ) {
                                                        URL.revokeObjectURL(
                                                            uploadedPreviewRef.current,
                                                        );
                                                        uploadedPreviewRef.current =
                                                            null;
                                                    }
                                                    setLogoPreview(
                                                        company.logo_url,
                                                    );
                                                    return;
                                                }

                                                if (
                                                    uploadedPreviewRef.current
                                                ) {
                                                    URL.revokeObjectURL(
                                                        uploadedPreviewRef.current,
                                                    );
                                                }

                                                const previewUrl =
                                                    URL.createObjectURL(file);
                                                uploadedPreviewRef.current =
                                                    previewUrl;
                                                setLogoPreview(previewUrl);
                                            }}
                                        />

                                        <div className="flex items-center gap-3">
                                            <div className="flex size-10 items-center justify-center rounded-full bg-white shadow-sm">
                                                <Upload className="size-5 text-slate-600" />
                                            </div>
                                            <div className="space-y-1">
                                                <p className="text-sm font-medium text-slate-800">
                                                    Klik untuk upload atau drag
                                                    file logo
                                                </p>
                                                <p className="text-xs text-slate-500">
                                                    PNG/JPG/WEBP. Akan
                                                    dikonversi ke WEBP dan
                                                    dikompres maks 150KB.
                                                </p>
                                            </div>
                                        </div>
                                    </label>

                                    <div className="rounded-md border bg-white p-3">
                                        <p className="mb-2 text-xs text-muted-foreground">
                                            Preview logo aktif
                                        </p>
                                        {logoPreview ? (
                                            <img
                                                src={logoPreview}
                                                alt="Pratinjau logo perusahaan"
                                                className="h-16 w-16 rounded-md border object-cover"
                                            />
                                        ) : (
                                            <div className="flex h-16 w-16 items-center justify-center rounded-md border bg-slate-50">
                                                <ImagePlus className="size-5 text-slate-400" />
                                            </div>
                                        )}
                                    </div>

                                    <InputError
                                        className="mt-2"
                                        message={errors.logo}
                                    />
                                </div>

                                <div className="flex items-center gap-4">
                                    <Button disabled={processing}>
                                        Simpan Perusahaan
                                    </Button>

                                    <Transition
                                        show={recentlySuccessful}
                                        enter="transition ease-in-out"
                                        enterFrom="opacity-0"
                                        leave="transition ease-in-out"
                                        leaveTo="opacity-0"
                                    >
                                        <p className="text-sm text-neutral-600">
                                            Tersimpan
                                        </p>
                                    </Transition>
                                </div>
                            </>
                        )}
                    </Form>
                </div>

                <DeleteUser />
            </SettingsLayout>
        </AppLayout>
    );
}
