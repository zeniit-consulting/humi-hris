import * as DialogPrimitive from '@radix-ui/react-dialog';
import {
    Camera,
    CheckCircle2,
    LoaderCircle,
    RotateCcw,
    ScanFace,
    XCircle,
} from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { MapboxLocationMap } from '@/components/mapbox-location-map';
import { formatAttendanceTime } from '@/lib/attendance-timezone';
import { advanceBlinkChallenge, createBlinkChallenge } from '@/lib/blink-liveness';
import type { BlinkChallenge } from '@/lib/blink-liveness';
import {
    notifyPortal,
    notifyPortalAfterRedirect,
    localDateString,
    requestApi,
    translatePortalError,
    captureValidVideoSnapshot,
} from './lib';
import type { PortalLinkMap } from './lib';
import { PortalShell } from './shell';

type Props = {
    pageTitle: string;
};

type PortalSummary = {
    today: { date: string; formatted: string };
    employee: {
        id: number;
        full_name?: string;
        face_enrolled?: boolean;
        face_embedding?: number[] | null;
        face_photo_url?: string | null;
    } | null;
    shift_options: Array<{
        id: number;
        code: string;
        name: string;
        start_time: string | null;
        end_time: string | null;
        is_day_off: boolean;
    }>;
    quick_action: {
        target_attendance_date?: string | null;
        shift: {
            id: number;
            code: string;
            name: string;
            start_time: string | null;
            end_time: string | null;
            is_day_off: boolean;
        } | null;
        attendance: AttendancePayload | null;
        open_attendance: AttendancePayload | null;
        can_clock_in: boolean;
        can_clock_out: boolean;
    };
    attendance_policy: {
        mode: 'onsite' | 'wfa';
        radius_meters: number;
        require_face_recognition?: boolean;
        require_attendance_photo?: boolean;
        primary_location: {
            name: string;
            address: string | null;
            latitude: number;
            longitude: number;
            radius_meters: number;
        } | null;
        locations: Array<{
            name: string;
            address: string | null;
            latitude: number;
            longitude: number;
            radius_meters: number;
        }>;
    };
    links: PortalLinkMap;
};

type AttendancePayload = {
    id: number;
    attendance_date: string | null;
    status: string;
    shift: {
        id: number;
        code: string;
        name: string;
        start_time: string | null;
        end_time: string | null;
        is_day_off: boolean;
    } | null;
    check_in_at: string | null;
    check_in_latitude: number | null;
    check_in_longitude: number | null;
    check_in_photo_url?: string | null;
    check_out_at: string | null;
    check_out_latitude: number | null;
    check_out_longitude: number | null;
    check_out_photo_url?: string | null;
    face_similarity_score?: number | null;
    notes: string | null;
};

type Coordinates = {
    latitude: number;
    longitude: number;
};

type AttendanceMode = 'clock-in' | 'clock-out';

type OvertimeDetection = {
    excess_minutes: number;
    shift_name: string;
    shift_end_at: string;
    check_out_at: string;
    timezone: string;
    existing_overtime_id: number | null;
    form_url: string;
};

const geolocationOptions: PositionOptions = {
    enableHighAccuracy: true,
    timeout: 10000,
    maximumAge: 0,
};

const locationErrorMessage = (error: GeolocationPositionError): string => {
    if (error.code === 1) {
        return 'Akses lokasi ditolak. Aktifkan izin lokasi untuk melanjutkan.';
    }

    if (error.code === 2) {
        return 'Lokasi perangkat tidak ditemukan.';
    }

    if (error.code === 3) {
        return 'Permintaan lokasi melebihi batas waktu.';
    }

    return 'Gagal mengambil lokasi perangkat.';
};

const calculateDistanceMeters = (
    latitudeA: number,
    longitudeA: number,
    latitudeB: number,
    longitudeB: number,
) => {
    const earthRadius = 6371000;
    const latitudeDelta = ((latitudeB - latitudeA) * Math.PI) / 180;
    const longitudeDelta = ((longitudeB - longitudeA) * Math.PI) / 180;

    const a =
        Math.sin(latitudeDelta / 2) ** 2 +
        Math.cos((latitudeA * Math.PI) / 180) *
            Math.cos((latitudeB * Math.PI) / 180) *
            Math.sin(longitudeDelta / 2) ** 2;

    return 2 * earthRadius * Math.asin(Math.min(1, Math.sqrt(a)));
};

export function PortalAttendanceLocationPage({
    pageTitle,
    mode = 'clock-in',
}: Props & { mode?: AttendanceMode }) {
    const [portal, setPortal] = useState<PortalSummary | null>(null);
    const [selectedShiftId, setSelectedShiftId] = useState<string>('');
    const [coordinates, setCoordinates] = useState<Coordinates | null>(null);
    const [isLocating, setIsLocating] = useState(false);
    const [isTrackingLocation, setIsTrackingLocation] = useState(false);
    const [isSubmitting, setIsSubmitting] = useState(false);
    const [overtimeDetection, setOvertimeDetection] = useState<OvertimeDetection | null>(null);
    const locationWatchId = useRef<number | null>(null);
    const hasStartedLocationCheckRef = useRef(false);
    const actionButtonRef = useRef<HTMLButtonElement | null>(null);

    const requiresFaceRecognition = !!portal?.attendance_policy.require_face_recognition;
    const requiresPhoto = !!portal?.attendance_policy.require_attendance_photo;
    const [isFaceModalOpen, setIsFaceModalOpen] = useState(false);
    const [isCameraActive, setIsCameraActive] = useState(false);
    const [faceDetectionStatus, setFaceDetectionStatus] = useState<
        'idle' | 'detecting' | 'matched' | 'mismatched' | 'no_face' | 'error'
    >('idle');
    const [faceStatusMessage, setFaceStatusMessage] = useState<string>('');

    const videoRef = useRef<HTMLVideoElement | null>(null);
    const streamRef = useRef<MediaStream | null>(null);
    const scanIntervalRef = useRef<ReturnType<typeof setTimeout> | null>(null);
    const cameraSessionRef = useRef(0);
    const blinkChallengeRef = useRef<BlinkChallenge | null>(null);
    const livenessTokenRef = useRef<string | null>(null);
    const isSubmittingRef = useRef<boolean>(false);
    const isCapturingRef = useRef<boolean>(false);

    useEffect(() => {
        const loadData = async () => {
            try {
                const response = await requestApi<PortalSummary>(
                    '/portal/api/summary?view=attendance',
                );

                setPortal(response.data);

                const preferredShiftId =
                    response.data.quick_action.shift?.id ??
                    response.data.shift_options[0]?.id;

                setSelectedShiftId(
                    preferredShiftId ? String(preferredShiftId) : '',
                );
            } catch (loadError) {
                notifyPortal(
                    'error',
                    loadError instanceof Error
                        ? translatePortalError(
                              loadError.message,
                              'Halaman absensi tidak bisa dimuat.',
                          )
                        : 'Halaman absensi tidak bisa dimuat.',
                );
            }
        };

        void loadData();
    }, []);

    useEffect(() => {
        return () => {
            if (locationWatchId.current !== null && navigator.geolocation) {
                navigator.geolocation.clearWatch(locationWatchId.current);
            }
            stopCamera();
        };
    }, []);

    const locations = useMemo(() => {
        const policyLocations = portal?.attendance_policy.locations ?? [];

        if (policyLocations.length > 0) {
            return policyLocations;
        }

        return portal?.attendance_policy.primary_location
            ? [portal.attendance_policy.primary_location]
            : [];
    }, [portal]);

    const selectedShift =
        portal?.shift_options.find(
            (shift) => String(shift.id) === selectedShiftId,
        ) ?? null;
    const openAttendance = portal?.quick_action.open_attendance ?? null;
    const attendanceShift =
        mode === 'clock-out'
            ? (openAttendance?.shift ??
              portal?.quick_action.shift ??
              portal?.quick_action.attendance?.shift ??
              selectedShift)
            : (portal?.quick_action.shift ?? selectedShift);

    const closestLocation = useMemo(() => {
        if (!coordinates || locations.length === 0) {
            return null;
        }

        return locations
            .map((location) => ({
                ...location,
                distance: calculateDistanceMeters(
                    coordinates.latitude,
                    coordinates.longitude,
                    location.latitude,
                    location.longitude,
                ),
            }))
            .sort((a, b) => a.distance - b.distance)[0];
    }, [coordinates, locations]);

    const mapCenter = useMemo<[number, number]>(() => {
        if (coordinates) {
            return [coordinates.latitude, coordinates.longitude];
        }

        if (locations.length > 0) {
            return [locations[0].latitude, locations[0].longitude];
        }

        return [-6.2, 106.816666];
    }, [coordinates, locations]);

    const isWithinRadius =
        !!closestLocation &&
        closestLocation.distance <= closestLocation.radius_meters;
    const isWfa = portal?.attendance_policy.mode === 'wfa';
    const canSubmit =
        !!portal?.employee &&
        !!coordinates &&
        (isWfa || (!!closestLocation && isWithinRadius)) &&
        (mode === 'clock-out'
            ? !!openAttendance && portal.quick_action.can_clock_out
            : portal.quick_action.can_clock_in);
    const isOutsideRadius =
        !isWfa &&
        !!closestLocation &&
        closestLocation.distance > closestLocation.radius_meters;
    const actionButtonText = isOutsideRadius
        ? 'Refresh Lokasi Anda'
        : isSubmitting
          ? mode === 'clock-out'
              ? 'Menyimpan jam pulang...'
              : 'Menyimpan absensi...'
          : isLocating
            ? 'Mengecek lokasi...'
            : portal?.attendance_policy.require_face_recognition
              ? mode === 'clock-out'
                  ? 'Verifikasi Wajah & Clock Out'
                  : 'Verifikasi Wajah & Clock In'
              : requiresPhoto
                ? 'Buka Kamera untuk Absen'
              : mode === 'clock-out'
                ? 'Clock Out'
                : 'Clock In';

    const handleDetectLocation = () => {
        if (!navigator.geolocation) {
            notifyPortal('error', 'Browser Anda tidak mendukung geolocation.');
            return;
        }

        if (locationWatchId.current !== null) {
            navigator.geolocation.clearWatch(locationWatchId.current);
        }

        setIsLocating(true);
        setIsTrackingLocation(false);

        locationWatchId.current = navigator.geolocation.watchPosition(
            (position) => {
                setCoordinates({
                    latitude: position.coords.latitude,
                    longitude: position.coords.longitude,
                });
                setIsLocating(false);
                setIsTrackingLocation(true);
            },
            (positionError) => {
                setIsLocating(false);
                setIsTrackingLocation(false);
                notifyPortal('error', locationErrorMessage(positionError));

                if (locationWatchId.current !== null) {
                    navigator.geolocation.clearWatch(locationWatchId.current);
                    locationWatchId.current = null;
                }
            },
            geolocationOptions,
        );
    };

    useEffect(() => {
        if (!portal || hasStartedLocationCheckRef.current) {
            return;
        }

        hasStartedLocationCheckRef.current = true;
        handleDetectLocation();
    }, [portal]);

    const stopCamera = () => {
        cameraSessionRef.current++;
        blinkChallengeRef.current = null;
        livenessTokenRef.current = null;
        if (scanIntervalRef.current) {
            clearTimeout(scanIntervalRef.current);
            scanIntervalRef.current = null;
        }
        streamRef.current?.getTracks().forEach((track) => track.stop());
        streamRef.current = null;
        setIsCameraActive(false);
    };

    const startCamera = async () => {
        stopCamera();
        const session = cameraSessionRef.current;
        try {
            isCapturingRef.current = false;
            setFaceDetectionStatus('detecting');
            setFaceStatusMessage(requiresFaceRecognition ? 'Memulai kamera & memuat model AI...' : 'Membuka kamera perangkat...');

            if (!navigator.mediaDevices?.getUserMedia) {
                throw new Error('Kamera tidak tersedia. Gunakan HTTPS dan izinkan akses kamera pada browser.');
            }

            let challenge: { token: string; target_blinks: number } | null = null;
            if (requiresFaceRecognition) {
                const { loadFaceRecognitionModels } = await import('@/lib/face-recognition');
                const [, response] = await Promise.all([
                    loadFaceRecognitionModels(),
                    requestApi<{ token: string; target_blinks: number }>(
                        '/portal/api/attendances/liveness-challenge', 'POST',
                    ),
                ]);
                challenge = response.data;
            }
            if (session !== cameraSessionRef.current) return;

            const stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: 'user', width: { ideal: 640 }, height: { ideal: 480 } },
                audio: false,
            });
            if (session !== cameraSessionRef.current || !videoRef.current) {
                stream.getTracks().forEach((track) => track.stop());
                return;
            }
            streamRef.current = stream;
            videoRef.current.srcObject = stream;
            await videoRef.current.play();
            if (session !== cameraSessionRef.current) return;
            setIsCameraActive(true);

            if (!challenge) {
                setFaceDetectionStatus('idle');
                setFaceStatusMessage('Kamera siap. Pastikan wajah terlihat jelas lalu ambil foto.');
                return;
            }

            livenessTokenRef.current = challenge.token;
            blinkChallengeRef.current = createBlinkChallenge(
                challenge.target_blinks,
                performance.now(),
            );
            setFaceStatusMessage('Hadap kamera dan buka kedua mata untuk memulai.');
            startFaceScanning(session);
        } catch (err) {
            if (session !== cameraSessionRef.current) return;
            stopCamera();
            setFaceDetectionStatus('error');
            setFaceStatusMessage(err instanceof Error ? err.message : 'Gagal mengakses kamera depan perangkat.');
        }
    };

    const startFaceScanning = (session: number) => {
        let lastVideoTime = -1;
        let sessionDescriptor: number[] | null = null;
        const scan = async () => {
            if (session !== cameraSessionRef.current || isCapturingRef.current) return;
            const challenge = blinkChallengeRef.current;
            if (!challenge) return;
            if (performance.now() - challenge.startedAt >= 15000 || document.hidden) {
                stopCamera();
                setFaceDetectionStatus('error');
                setFaceStatusMessage('Verifikasi kedip berakhir. Coba lagi dan ikuti instruksi kamera.');
                return;
            }
            try {
                const video = videoRef.current;
                if (!video || video.paused || video.ended || video.readyState < 2 || video.currentTime === lastVideoTime) return;
                lastVideoTime = video.currentTime;
                const { captureLiveVideoFrame, extractLiveFaceObservation, matchFace } = await import('@/lib/face-recognition');
                if (session !== cameraSessionRef.current) return;
                const frame = captureLiveVideoFrame(video);
                if (!frame) return;
                const sampledAt = performance.now();
                const face = await extractLiveFaceObservation(frame);
                if (session !== cameraSessionRef.current || document.hidden) return;
                if (performance.now() - sampledAt > 750) {
                    blinkChallengeRef.current = advanceBlinkChallenge(challenge, null, performance.now());
                    setFaceStatusMessage('Pemindaian lambat. Hadap kamera dan buka mata untuk mencoba lagi.');
                    return;
                }
                if (!face) {
                    sessionDescriptor = null;
                    blinkChallengeRef.current = advanceBlinkChallenge(challenge, null, sampledAt);
                    setFaceDetectionStatus('no_face');
                    setFaceStatusMessage('Pastikan hanya satu wajah terlihat. Buka mata untuk memulai ulang.');
                    return;
                }
                const master = portal?.employee?.face_embedding;
                const reference = master?.length ? master : sessionDescriptor;
                const match = reference ? matchFace(reference, face.descriptor, 0.52) : null;
                if (match && !match.isMatch) {
                    sessionDescriptor = null;
                    blinkChallengeRef.current = advanceBlinkChallenge(challenge, null, sampledAt);
                    setFaceDetectionStatus('mismatched');
                    setFaceStatusMessage('Wajah tidak sesuai. Hadap kamera untuk memulai ulang verifikasi.');
                    return;
                }
                sessionDescriptor ??= face.descriptor;
                const next = advanceBlinkChallenge(challenge, face, sampledAt);
                blinkChallengeRef.current = next;
                setFaceDetectionStatus('detecting');
                if (next.phase === 'passed') {
                    setFaceDetectionStatus('matched');
                    setFaceStatusMessage('Kedipan terverifikasi. Mengambil foto absensi...');
                    captureSnapshotAndSubmit(
                        master?.length && match ? match.similarityPercent / 100 : null,
                        frame,
                        face.descriptor,
                    );
                } else if (next.phase === 'challenge') {
                    setFaceStatusMessage(`Kedipkan kedua mata ${next.target} kali secara perlahan (${next.blinks}/${next.target}).`);
                } else {
                    setFaceStatusMessage('Hadap kamera dan buka kedua mata untuk memulai.');
                }
            } catch {
                if (session === cameraSessionRef.current) {
                    blinkChallengeRef.current = advanceBlinkChallenge(challenge, null, performance.now());
                    setFaceDetectionStatus('detecting');
                    setFaceStatusMessage('Wajah belum terbaca. Tetap hadap kamera dengan pencahayaan cukup.');
                }
            } finally {
                // Schedule after inference finishes so slow devices never overlap frame processing.
                if (session === cameraSessionRef.current && !isCapturingRef.current) {
                    scanIntervalRef.current = setTimeout(() => void scan(), 100);
                }
            }
        };
        void scan();
    };

    const captureSnapshotAndSubmit = (
        score: number | null,
        frame: HTMLCanvasElement,
        faceDescriptor: number[] | null = null,
    ) => {
        if (isCapturingRef.current || isSubmittingRef.current) return;
        const liveness = blinkChallengeRef.current;
        const livenessToken = livenessTokenRef.current;
        if (
            !livenessToken ||
            liveness?.phase !== 'passed' ||
            liveness.lastFrameAt === null ||
            performance.now() - liveness.lastFrameAt > 1000
        ) {
            return;
        }

        const snapshot = captureValidVideoSnapshot(frame, {
            mirror: true,
            quality: 0.85,
        });

        if (!snapshot) {
            setFaceStatusMessage(
                'Gambar kamera belum siap atau terlalu gelap. Tetap hadap ke kamera...',
            );
            return;
        }

        isCapturingRef.current = true;
        if (scanIntervalRef.current) {
            clearTimeout(scanIntervalRef.current);
            scanIntervalRef.current = null;
        }

        stopCamera();

        // Submit attendance with face photo payload
        void executeAttendanceSubmit(
            snapshot.base64,
            score,
            liveness,
            livenessToken,
            faceDescriptor,
        );
    };

    const capturePhotoAndSubmit = () => {
        if (!isCameraActive || !canSubmit || isSubmittingRef.current || isCapturingRef.current) return;
        const snapshot = captureValidVideoSnapshot(videoRef.current, { mirror: true, quality: 0.85 });
        if (!snapshot) {
            setFaceStatusMessage('Foto belum jelas atau terlalu gelap. Perbaiki pencahayaan lalu coba lagi.');
            return;
        }
        isCapturingRef.current = true;
        stopCamera();
        void executeAttendanceSubmit(snapshot.base64, null);
    };

    const handleActionClick = () => {
        if (isSubmitting || isSubmittingRef.current) {
            return;
        }

        if (isOutsideRadius) {
            handleDetectLocation();
            return;
        }

        if (!canSubmit) return;

        if (requiresFaceRecognition || requiresPhoto) {
            setIsFaceModalOpen(true);
            void startCamera();
            return;
        }

        void executeAttendanceSubmit(null, null);
    };

    const executeAttendanceSubmit = async (
        photoBase64: string | null,
        faceScore: number | null,
        liveness: BlinkChallenge | null = null,
        livenessToken: string | null = null,
        faceDescriptor: number[] | null = null,
    ) => {
        if (requiresPhoto && !photoBase64) return;
        if (portal?.attendance_policy.require_face_recognition && (
            !photoBase64 ||
            !livenessToken ||
            liveness?.phase !== 'passed' ||
            liveness.lastFrameAt === null ||
            performance.now() - liveness.lastFrameAt > 1000
        )) return;
        if (!portal?.employee || !coordinates) {
            return;
        }

        if (isSubmittingRef.current) {
            return;
        }
        isSubmittingRef.current = true;
        setIsSubmitting(true);

        try {
            let detectedOvertime: OvertimeDetection | null = null;
            const livenessPayload = portal?.attendance_policy.require_face_recognition
                ? {
                      liveness_token: livenessToken,
                      liveness_blinks: liveness?.blinks ?? null,
                      liveness_duration_ms:
                          liveness && liveness.lastFrameAt !== null
                              ? Math.max(
                                    0,
                                    Math.round(
                                        liveness.lastFrameAt - liveness.startedAt,
                                    ),
                                )
                              : null,
                      face_descriptor: faceDescriptor,
                  }
                : {};

            if (mode === 'clock-out') {
                if (!openAttendance) {
                    isSubmittingRef.current = false;
                    setIsSubmitting(false);
                    notifyPortal(
                        'error',
                        'Tidak ada absensi aktif untuk clock out.',
                    );
                    return;
                }

                const response = await requestApi<{ overtime_detection?: OvertimeDetection | null }>(
                    `/portal/api/attendances/${openAttendance.id}`,
                    'PUT',
                    {
                        employee_id: portal.employee.id,
                        shift_id: attendanceShift?.id ?? null,
                        attendance_date:
                            openAttendance.attendance_date ?? portal.today.date,
                        status: openAttendance.status,
                        check_in_at: openAttendance.check_in_at,
                        check_in_latitude: openAttendance.check_in_latitude,
                        check_in_longitude: openAttendance.check_in_longitude,
                        check_out_at: new Date().toISOString(),
                        check_out_latitude: coordinates.latitude,
                        check_out_longitude: coordinates.longitude,
                        check_out_photo: photoBase64,
                        face_similarity_score: faceScore,
                        ...livenessPayload,
                        notes: openAttendance.notes,
                    },
                );
                detectedOvertime = response.data.overtime_detection ?? null;
            } else {
                await requestApi('/portal/api/attendances', 'POST', {
                    employee_id: portal.employee.id,
                    shift_id: attendanceShift?.id ?? null,
                    attendance_date:
                        portal.quick_action.target_attendance_date ??
                        localDateString(),
                    status: 'present',
                    check_in_at: new Date().toISOString(),
                    check_in_latitude: coordinates.latitude,
                    check_in_longitude: coordinates.longitude,
                    check_in_photo: photoBase64,
                    face_similarity_score: faceScore,
                    ...livenessPayload,
                });
            }

            setIsFaceModalOpen(false);
            if (detectedOvertime) {
                setIsSubmitting(false);
                setOvertimeDetection(detectedOvertime);
                return;
            }
            notifyPortalAfterRedirect(
                'success',
                mode === 'clock-out'
                    ? 'Absensi pulang berhasil disimpan.'
                    : 'Absensi masuk berhasil disimpan.',
            );
            window.location.href = '/portal';
        } catch (submitError) {
            isSubmittingRef.current = false;
            isCapturingRef.current = false;
            setIsSubmitting(false);
            setIsFaceModalOpen(false);
            notifyPortal(
                'error',
                submitError instanceof Error
                    ? translatePortalError(
                          submitError.message,
                          mode === 'clock-out'
                              ? 'Jam pulang gagal.'
                              : 'Absensi masuk gagal.',
                      )
                    : mode === 'clock-out'
                      ? 'Jam pulang gagal.'
                      : 'Absensi masuk gagal.',
            );
        }
    };

    return (
        <PortalShell
            title={pageTitle}
            eyebrow={mode === 'clock-out' ? 'Clock out' : 'Clock in'}
            description={
                mode === 'clock-out'
                    ? 'Pastikan Anda berada di lokasi kerja yang diizinkan sebelum absensi pulang.'
                    : 'Pastikan Anda berada di lokasi kerja yang diizinkan sebelum absensi masuk.'
            }
            active="attendance"
            hideNavbar
            fullBleed
            links={
                portal?.links ?? {
                    attendance: '/portal/attendance',
                    leaves: '/portal/leaves',
                    overtimes: '/portal/overtimes',
                    payroll: '/portal/payroll',
                }
            }
        >
            <section
                data-testid="portal-checkin-canvas"
                className="portal-checkin-canvas relative -mx-4 -mt-4 h-[calc(100svh-5rem)] overflow-hidden"
            >
                <div className="absolute inset-0">
                    <MapboxLocationMap
                        center={{
                            latitude: mapCenter[0],
                            longitude: mapCenter[1],
                        }}
                        zoom={16}
                        className="h-full w-full"
                        locations={locations.map((location) => ({
                            id: `${location.name}-${location.latitude}-${location.longitude}`,
                            name: location.name,
                            address: location.address,
                            latitude: location.latitude,
                            longitude: location.longitude,
                            radiusMeters: location.radius_meters,
                        }))}
                        userLocation={coordinates}
                        isUserPulsing={isLocating || isTrackingLocation}
                        autoCenter={coordinates}
                    />
                </div>

                <div className="portal-checkin-dock pointer-events-none absolute inset-x-0 bottom-0 z-[500]">
                    <div
                        data-testid="portal-checkin-card"
                        className="portal-checkin-card pointer-events-auto"
                    >
                        <div className="portal-checkin-card__header">
                            <h2>Lokasi Absensi</h2>
                            <span
                                aria-live="polite"
                                className={`portal-checkin-status ${
                                    isLocating
                                        ? 'portal-checkin-status--locating'
                                        : isTrackingLocation
                                          ? 'portal-checkin-status--live'
                                          : 'portal-checkin-status--idle'
                                }`}
                            >
                                {isLocating ? (
                                    <LoaderCircle className="size-3 animate-spin motion-reduce:animate-none" />
                                ) : null}
                                {isLocating
                                    ? 'Mencari lokasi'
                                    : isTrackingLocation
                                      ? 'GPS aktif'
                                      : 'GPS belum aktif'}
                            </span>
                        </div>

                        <div className="portal-checkin-card__information">
                            {isWfa ? (
                                <div className="min-w-0">
                                    <p className="portal-checkin-card__label">
                                        Mode kerja
                                    </p>
                                    <p className="portal-checkin-card__primary">
                                        WFA aktif
                                    </p>
                                    <p className="portal-checkin-card__secondary">
                                        Koordinat GPS saat ini akan direkam.
                                    </p>
                                </div>
                            ) : closestLocation ? (
                                <>
                                    <div className="min-w-0">
                                        <p className="portal-checkin-card__label">
                                            {isOutsideRadius
                                                ? 'Di luar radius'
                                                : 'Lokasi terdekat'}
                                        </p>
                                        <p className="portal-checkin-card__primary truncate">
                                            {closestLocation.name}
                                        </p>
                                        <p className="portal-checkin-card__secondary line-clamp-1">
                                            {closestLocation.address ??
                                                'Lokasi absensi'}
                                        </p>
                                    </div>
                                    <div className="portal-checkin-card__distance">
                                        <strong>
                                            {Math.round(
                                                closestLocation.distance,
                                            )}
                                            m
                                        </strong>
                                        <span>
                                            radius{' '}
                                            {closestLocation.radius_meters}m
                                        </span>
                                    </div>
                                </>
                            ) : (
                                <div className="min-w-0">
                                    <p className="portal-checkin-card__label">
                                        Validasi radius
                                    </p>
                                    <p className="portal-checkin-card__primary">
                                        {isLocating
                                            ? 'Mengambil koordinat perangkat'
                                            : 'Menunggu izin lokasi'}
                                    </p>
                                    <p className="portal-checkin-card__secondary">
                                        Posisi Anda diperlukan untuk
                                        melanjutkan.
                                    </p>
                                </div>
                            )}
                        </div>

                        <button
                            ref={actionButtonRef}
                            type="button"
                            onClick={handleActionClick}
                            disabled={
                                isSubmitting ||
                                isLocating ||
                                (!isOutsideRadius && !canSubmit)
                            }
                            aria-busy={isSubmitting || isLocating}
                            className={`portal-checkin-action portal-focus-ring portal-pressable ${
                                isOutsideRadius
                                    ? 'portal-checkin-action--danger'
                                    : ''
                            }`}
                        >
                            {isSubmitting || isLocating ? (
                                <LoaderCircle className="size-4 animate-spin motion-reduce:animate-none" />
                            ) : portal?.attendance_policy.require_face_recognition ? (
                                <ScanFace className="size-4 mr-1.5" />
                            ) : requiresPhoto ? (
                                <Camera className="size-4 mr-1.5" />
                            ) : null}
                            {actionButtonText}
                        </button>
                    </div>
                </div>

                {overtimeDetection && (
                    <DialogPrimitive.Root open onOpenChange={(open) => {
                        if (!open) window.location.href = '/portal';
                    }}>
                        <DialogPrimitive.Portal>
                            <DialogPrimitive.Overlay className="fixed inset-0 z-[1000] bg-slate-950/70" />
                            <DialogPrimitive.Content className="fixed left-1/2 top-1/2 z-[1001] w-[calc(100%-2rem)] max-w-sm -translate-x-1/2 -translate-y-1/2 space-y-4 rounded-2xl border bg-white p-6 text-slate-900">
                                <DialogPrimitive.Title className="text-lg font-bold">Terdeteksi Lembur</DialogPrimitive.Title>
                                <DialogPrimitive.Description className="text-sm leading-6 text-slate-600">
                                    Shift {overtimeDetection.shift_name} berakhir pukul {formatAttendanceTime(overtimeDetection.shift_end_at, overtimeDetection.timezone)}.
                                    {' '}Anda absen pulang {overtimeDetection.excess_minutes} menit setelah akhir shift. Absensi pulang sudah tersimpan.
                                </DialogPrimitive.Description>
                                <p className="text-sm text-slate-600">
                                    {overtimeDetection.existing_overtime_id
                                        ? 'Pengajuan lembur untuk tanggal ini sudah tersedia. Anda dapat melihat statusnya.'
                                        : 'Ajukan lembur dengan tanggal dan jam yang sudah terisi. Lengkapi alasan sebelum mengirim pengajuan.'}
                                </p>
                                <a href={overtimeDetection.form_url} className="portal-primary-bg portal-focus-ring inline-flex min-h-11 w-full items-center justify-center rounded-lg px-4 text-sm font-semibold">
                                    {overtimeDetection.existing_overtime_id ? 'Lihat Pengajuan Lembur' : 'Ajukan Lembur'}
                                </a>
                                <button type="button" onClick={() => { window.location.href = '/portal'; }} className="portal-focus-ring min-h-11 w-full rounded-lg border border-slate-300 px-4 text-sm font-semibold">
                                    Selesai
                                </button>
                            </DialogPrimitive.Content>
                        </DialogPrimitive.Portal>
                    </DialogPrimitive.Root>
                )}

                {isFaceModalOpen && (
                    <DialogPrimitive.Root open onOpenChange={(open) => {
                        if (!open && !isSubmittingRef.current) {
                            stopCamera();
                            setIsFaceModalOpen(false);
                        }
                    }}>
                    <DialogPrimitive.Portal>
                    <DialogPrimitive.Overlay className="fixed inset-0 z-[1000] bg-slate-950/80 backdrop-blur-md" />
                    <DialogPrimitive.Content
                        aria-describedby={undefined}
                        onEscapeKeyDown={(event) => { if (isSubmittingRef.current) event.preventDefault(); }}
                        onInteractOutside={(event) => { if (isSubmittingRef.current) event.preventDefault(); }}
                        onCloseAutoFocus={(event) => { event.preventDefault(); actionButtonRef.current?.focus(); }}
                        className="fixed left-1/2 top-1/2 z-[1001] max-h-[calc(100dvh-2rem)] w-[calc(100%-2rem)] max-w-sm -translate-x-1/2 -translate-y-1/2 overflow-y-auto"
                    >
                        <div className="w-full max-w-sm overflow-hidden rounded-2xl bg-white shadow-2xl border border-slate-100 flex flex-col items-center p-6 text-center">
                            <div className="flex items-center justify-between w-full mb-3">
                                <div className="flex items-center gap-2">
                                    {requiresFaceRecognition ? <ScanFace className="size-5 text-indigo-600" /> : <Camera className="size-5 text-indigo-600" />}
                                    <DialogPrimitive.Title className="font-bold text-slate-900 text-base">
                                        {requiresFaceRecognition ? 'Verifikasi Wajah & Kedip' : 'Foto Absensi'}
                                    </DialogPrimitive.Title>
                                </div>
                                <button
                                    type="button"
                                    disabled={isSubmitting}
                                    onClick={() => {
                                        stopCamera();
                                        setIsFaceModalOpen(false);
                                    }}
                                    className="portal-focus-ring min-h-11 px-2 text-slate-600 hover:text-slate-900 text-xs font-semibold"
                                >
                                    Batal
                                </button>
                            </div>

                            <div className={`relative overflow-hidden bg-slate-900 flex items-center justify-center my-3 ${requiresFaceRecognition ? 'size-60 rounded-full border-4 border-dashed border-indigo-500' : 'aspect-[4/3] w-full rounded-lg'}`}>
                                <video
                                    ref={videoRef}
                                    playsInline
                                    muted
                                    className={`size-full object-cover scale-x-[-1] transition-all ${
                                        faceDetectionStatus === 'matched'
                                            ? 'ring-8 ring-emerald-500 ring-inset'
                                            : faceDetectionStatus === 'mismatched'
                                              ? 'ring-8 ring-rose-500 ring-inset'
                                              : ''
                                    }`}
                                />

                                {/* Visual Feedback Overlay */}
                                <div className="absolute inset-0 pointer-events-none flex items-center justify-center">
                                    {faceDetectionStatus === 'matched' && (
                                        <div className="rounded-full bg-emerald-500/80 p-3 text-white animate-bounce">
                                            <CheckCircle2 className="size-8" />
                                        </div>
                                    )}
                                    {faceDetectionStatus === 'mismatched' && (
                                        <div className="rounded-full bg-rose-500/80 p-3 text-white">
                                            <XCircle className="size-8" />
                                        </div>
                                    )}
                                </div>
                            </div>

                            {/* Status and instructions */}
                            <div className="mt-2 min-h-12 flex flex-col items-center justify-center">
                                <p
                                    role="status"
                                    aria-live="polite"
                                    className={`text-sm font-semibold transition-colors ${
                                        faceDetectionStatus === 'matched'
                                            ? 'text-emerald-600'
                                            : faceDetectionStatus === 'mismatched'
                                              ? 'text-rose-600'
                                              : 'text-slate-700'
                                    }`}
                                >
                                    {faceStatusMessage || 'Memindai wajah...'}
                                </p>
                                <p className="text-xs text-slate-600 mt-0.5">
                                    {requiresPhoto
                                        ? 'Lokasi dan waktu server akan ditambahkan pada foto yang disimpan.'
                                        : 'Arahkan kamera ke wajah tanpa masker'}
                                </p>
                            </div>

                            {!requiresFaceRecognition && faceDetectionStatus !== 'error' && (
                                <button
                                    type="button"
                                    onClick={capturePhotoAndSubmit}
                                    disabled={!isCameraActive || isSubmitting || !canSubmit}
                                    className="portal-focus-ring mt-3 inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-lg bg-indigo-600 px-4 py-2 text-sm font-semibold text-white disabled:opacity-50"
                                >
                                    {isSubmitting ? <LoaderCircle className="size-4 animate-spin" /> : <Camera className="size-4" />}
                                    {isSubmitting ? 'Menyimpan absensi...' : 'Ambil Foto & Simpan Absensi'}
                                </button>
                            )}

                            {faceDetectionStatus === 'error' && (
                                <button
                                    type="button"
                                    onClick={() => void startCamera()}
                                    className="mt-3 inline-flex items-center gap-1.5 rounded-lg bg-indigo-50 px-3 py-1.5 text-xs font-semibold text-indigo-700 hover:bg-indigo-100"
                                >
                                    <RotateCcw className="size-3.5" />
                                    Coba Lagi Kamera
                                </button>
                            )}
                        </div>
                    </DialogPrimitive.Content>
                    </DialogPrimitive.Portal>
                    </DialogPrimitive.Root>
                )}
            </section>
        </PortalShell>
    );
}

export default function PortalCheckInPage({ pageTitle }: Props) {
    return <PortalAttendanceLocationPage pageTitle={pageTitle} />;
}
