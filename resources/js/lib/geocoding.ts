export type GeocodeResult = {
    latitude: number;
    longitude: number;
    displayName?: string;
    placeName?: string;
    placeType?: string;
};

type MapboxFeature = {
    center: [number, number];
    text?: string;
    place_name?: string;
    place_type?: string[];
};

type NominatimItem = {
    lat: string;
    lon: string;
    name?: string;
    display_name?: string;
    type?: string;
    class?: string;
    namedetails?: {
        name?: string;
        'name:id'?: string;
    };
};

function mapMapboxFeatures(features: MapboxFeature[] | undefined): GeocodeResult[] {
    if (!Array.isArray(features)) {
        return [];
    }

    const results: GeocodeResult[] = [];
    for (const feature of features) {
        if (!Array.isArray(feature.center) || feature.center.length < 2) {
            continue;
        }
        const [lng, lat] = feature.center;
        if (!Number.isFinite(lat) || !Number.isFinite(lng)) {
            continue;
        }
        results.push({
            latitude: lat,
            longitude: lng,
            displayName: feature.place_name,
            placeName:
                feature.text ||
                feature.place_name?.split(',')[0]?.trim() ||
                undefined,
            placeType: feature.place_type?.[0],
        });
    }

    return results;
}

/**
 * Search places/POIs and addresses using Mapbox Geocoding API (prioritizing POI & address in Indonesia),
 * with fallback to general Mapbox query and then Nominatim (OpenStreetMap).
 */
export async function searchLocations(
    rawQuery: string,
    limit = 6,
): Promise<GeocodeResult[]> {
    const query = rawQuery.trim();
    if (!query) {
        return [];
    }

    const safeLimit = Math.max(1, Math.min(10, limit));
    const mapboxToken = (
        import.meta.env.VITE_MAPBOX_ACCESS_TOKEN as string | undefined
    )?.trim();

    if (mapboxToken) {
        const encodedQuery = encodeURIComponent(query);
        const poiUrl = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodedQuery}.json?access_token=${mapboxToken}&types=poi,address&language=id&country=id&limit=${safeLimit}`;

        try {
            const poiRes = await fetch(poiUrl, {
                headers: { Accept: 'application/json' },
            });
            if (poiRes.ok) {
                const poiData = (await poiRes.json()) as {
                    features?: MapboxFeature[];
                };
                const mapped = mapMapboxFeatures(poiData.features);
                if (mapped.length > 0) {
                    return mapped;
                }
            }
        } catch (error) {
            console.warn(
                'Mapbox POI geocoding failed, trying general Mapbox search...',
                error,
            );
        }

        const generalUrl = `https://api.mapbox.com/geocoding/v5/mapbox.places/${encodedQuery}.json?access_token=${mapboxToken}&language=id&country=id&limit=${safeLimit}`;
        try {
            const generalRes = await fetch(generalUrl, {
                headers: { Accept: 'application/json' },
            });
            if (generalRes.ok) {
                const generalData = (await generalRes.json()) as {
                    features?: MapboxFeature[];
                };
                const mapped = mapMapboxFeatures(generalData.features);
                if (mapped.length > 0) {
                    return mapped;
                }
            }
        } catch (error) {
            console.warn(
                'Mapbox general geocoding failed, trying Nominatim fallback...',
                error,
            );
        }
    }

    try {
        const nominatimUrl = `https://nominatim.openstreetmap.org/search?format=jsonv2&q=${encodeURIComponent(
            query,
        )}&limit=${safeLimit}&namedetails=1&addressdetails=1&accept-language=id&countrycodes=id`;
        const res = await fetch(nominatimUrl, {
            headers: { Accept: 'application/json' },
        });

        if (res.ok) {
            const data = (await res.json()) as NominatimItem[];
            if (Array.isArray(data) && data.length > 0) {
                return data
                    .map((item): GeocodeResult | null => {
                        const lat = parseFloat(item.lat);
                        const lon = parseFloat(item.lon);
                        if (!Number.isFinite(lat) || !Number.isFinite(lon)) {
                            return null;
                        }
                        const placeName =
                            item.namedetails?.['name:id'] ||
                            item.namedetails?.name ||
                            item.name ||
                            item.display_name?.split(',')[0]?.trim() ||
                            undefined;

                        return {
                            latitude: lat,
                            longitude: lon,
                            displayName: item.display_name,
                            placeName,
                            placeType: item.type || item.class,
                        };
                    })
                    .filter((item): item is GeocodeResult => item !== null);
            }
        }
    } catch (error) {
        console.warn('Nominatim location search failed:', error);
    }

    return [];
}

/**
 * Forward geocodes an address string using Mapbox Geocoding API if token is configured,
 * with fallback to Nominatim (OpenStreetMap).
 */
export async function geocodeAddress(
    address: string,
): Promise<GeocodeResult | null> {
    const results = await searchLocations(address, 1);

    return results[0] ?? null;
}
