import type { Map as LeafletMap } from 'leaflet';
import { ExternalLink, LoaderCircle, MapPin } from 'lucide-react';
import { useEffect, useMemo, useRef, useState } from 'react';
import { attendanceMapLocations } from '@/lib/attendance-map';
import type { AttendanceCoordinates } from '@/lib/attendance-map';
import 'leaflet/dist/leaflet.css';

export function AttendanceLocationMap({
    record,
}: {
    record: AttendanceCoordinates;
}) {
    const {
        check_in_latitude,
        check_in_longitude,
        check_out_latitude,
        check_out_longitude,
    } = record;
    const containerRef = useRef<HTMLDivElement>(null);
    const mapRef = useRef<LeafletMap | null>(null);
    const [status, setStatus] = useState<'loading' | 'ready' | 'error'>(
        'loading',
    );
    const [tilesUnavailable, setTilesUnavailable] = useState(false);
    const [attempt, setAttempt] = useState(0);
    const locations = useMemo(
        () =>
            attendanceMapLocations({
                check_in_latitude,
                check_in_longitude,
                check_out_latitude,
                check_out_longitude,
            }),
        [
            check_in_latitude,
            check_in_longitude,
            check_out_latitude,
            check_out_longitude,
        ],
    );

    useEffect(() => {
        const container = containerRef.current;
        if (!container || locations.length === 0) return;
        let disposed = false;
        let map: LeafletMap | null = null;
        let observer: ResizeObserver | null = null;
        setStatus('loading');
        setTilesUnavailable(false);

        const initialize = async () => {
            try {
                const L = await import('leaflet');
                if (disposed) return;
                map = L.map(container, {
                    zoomControl: false,
                    scrollWheelZoom: false,
                    zoomAnimation: false,
                    fadeAnimation: false,
                    markerZoomAnimation: false,
                });
                mapRef.current = map;
                L.control
                    .zoom({
                        zoomInTitle: 'Perbesar peta',
                        zoomOutTitle: 'Perkecil peta',
                    })
                    .addTo(map);
                const failedTiles = new Set<HTMLElement>();
                L.tileLayer('https://tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution:
                        '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>',
                })
                    .on('tileerror', (event) => {
                        failedTiles.add(event.tile);
                        if (!disposed) setTilesUnavailable(true);
                    })
                    .on('tileload', (event) => {
                        failedTiles.delete(event.tile);
                        if (!disposed) setTilesUnavailable(failedTiles.size > 0);
                    })
                    .on('tileunload', (event) => {
                        failedTiles.delete(event.tile);
                        if (!disposed) setTilesUnavailable(failedTiles.size > 0);
                    })
                    .addTo(map);

                const samePoint =
                    locations.length === 2 &&
                    locations[0].latitude === locations[1].latitude &&
                    locations[0].longitude === locations[1].longitude;
                for (const location of locations) {
                    const isIn = location.type === 'in';
                    const popup = document.createElement('div');
                    popup.textContent = `${location.label}: ${location.latitude}, ${location.longitude}`;
                    L.marker([location.latitude, location.longitude], {
                        title: location.label,
                        alt: location.label,
                        icon: L.divIcon({
                            className: 'attendance-map-marker',
                            html: `<span style="display:flex;width:32px;height:32px;align-items:center;justify-content:center;border:2px solid white;border-radius:50%;background:${isIn ? '#047857' : '#be123c'};color:white;font:bold 14px sans-serif;box-shadow:0 1px 4px #0005">${isIn ? 'M' : 'P'}</span>`,
                            iconSize: [32, 32],
                            iconAnchor: samePoint
                                ? [isIn ? 32 : 0, 16]
                                : [16, 16],
                        }),
                    })
                        .addTo(map)
                        .bindPopup(popup);
                }
                const bounds = L.latLngBounds(
                    locations.map(({ latitude, longitude }) => [
                        latitude,
                        longitude,
                    ]),
                );
                const fitLocations = () => {
                    map?.invalidateSize({ animate: false });
                    map?.fitBounds(bounds, {
                        padding: [40, 40],
                        maxZoom: 16,
                        animate: false,
                    });
                };
                fitLocations();
                observer = new ResizeObserver(fitLocations);
                observer.observe(container);
                setStatus('ready');
            } catch {
                observer?.disconnect();
                map?.remove();
                map = null;
                mapRef.current = null;
                if (!disposed) setStatus('error');
            }
        };
        void initialize();
        return () => {
            disposed = true;
            observer?.disconnect();
            map?.remove();
            mapRef.current = null;
        };
    }, [locations, attempt]);

    return (
        <section
            className="mt-2 space-y-3 rounded-lg border bg-muted/20 p-3"
            aria-label="Lokasi Presensi GPS Karyawan"
        >
            <h3 className="flex items-center gap-1.5 text-xs font-semibold text-foreground">
                <MapPin className="size-3.5 text-primary" />
                Lokasi Presensi GPS Karyawan
            </h3>
            {locations.length === 0 ? (
                <p className="text-xs text-muted-foreground">
                    Belum ada koordinat lokasi presensi yang tersimpan.
                </p>
            ) : (
                <>
                    <div className="relative isolate z-0 overflow-hidden rounded-md border bg-muted">
                        <div
                            ref={containerRef}
                            role="region"
                            aria-label="Peta lokasi masuk dan pulang"
                            className="h-64 w-full sm:h-72"
                        />
                        {status !== 'ready' && (
                            <div
                                role="status"
                                className="absolute inset-0 z-[1000] flex flex-col items-center justify-center gap-2 bg-background/95 p-4 text-center text-sm"
                            >
                                {status === 'loading' ? (
                                    <>
                                        <LoaderCircle className="size-5 animate-spin motion-reduce:animate-none" />
                                        Memuat peta...
                                    </>
                                ) : (
                                    <>
                                        <span>Peta belum dapat dimuat.</span>
                                        <button
                                            type="button"
                                            className="min-h-10 rounded border px-3 font-medium focus-visible:outline-2 focus-visible:outline-primary"
                                            onClick={() =>
                                                setAttempt((value) => value + 1)
                                            }
                                        >
                                            Coba lagi
                                        </button>
                                    </>
                                )}
                            </div>
                        )}
                    </div>
                    {tilesUnavailable && (
                        <p
                            role="status"
                            className="text-xs text-muted-foreground"
                        >
                            Latar peta belum dapat dimuat. Koordinat tetap
                            tersedia di bawah.
                        </p>
                    )}
                    <div className="grid gap-2 text-xs sm:grid-cols-2">
                        {(['in', 'out'] as const).map((type) => {
                            const location = locations.find(
                                (point) => point.type === type,
                            );
                            const isIn = type === 'in';
                            return (
                                <div
                                    key={type}
                                    className="space-y-1 rounded border bg-card p-2.5"
                                >
                                    <div className="flex items-center gap-1.5 font-medium">
                                        <span
                                            className={`flex size-5 items-center justify-center rounded-full text-[11px] font-bold text-white ${isIn ? 'bg-emerald-700' : 'bg-rose-700'}`}
                                        >
                                            {isIn ? 'M' : 'P'}
                                        </span>
                                        {isIn
                                            ? 'Lokasi Masuk'
                                            : 'Lokasi Pulang'}
                                    </div>
                                    {location ? (
                                        <>
                                            <button
                                                type="button"
                                                disabled={status !== 'ready'}
                                                aria-label={`Fokus ke ${location.label.toLowerCase()}`}
                                                className="block min-h-9 text-left break-all text-muted-foreground underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-primary disabled:no-underline"
                                                onClick={() =>
                                                    mapRef.current?.setView(
                                                        [
                                                            location.latitude,
                                                            location.longitude,
                                                        ],
                                                        16,
                                                        { animate: false },
                                                    )
                                                }
                                            >
                                                {location.latitude},{' '}
                                                {location.longitude}
                                            </button>
                                            <a
                                                href={`https://www.google.com/maps?q=${location.latitude},${location.longitude}`}
                                                target="_blank"
                                                rel="noopener noreferrer"
                                                className="inline-flex min-h-9 items-center gap-1 text-primary underline-offset-2 hover:underline focus-visible:outline-2 focus-visible:outline-primary"
                                            >
                                                Buka Google Maps{' '}
                                                <ExternalLink className="size-3" />
                                            </a>
                                        </>
                                    ) : (
                                        <p className="py-1 text-muted-foreground">
                                            Tidak ada data koordinat
                                        </p>
                                    )}
                                </div>
                            );
                        })}
                    </div>
                </>
            )}
        </section>
    );
}
