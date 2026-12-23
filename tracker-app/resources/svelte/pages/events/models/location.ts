import { t } from "$lib/i18n";

export type LatLng = { lat: number; lng: number };

export type DistanceUnit = "mi" | "km";

const EARTH_RADIUS_KM = 6371;
const KM_PER_MILE = 1.609344;

//  Countries whose road signs are in miles
const MILE_REGIONS = ["US", "GB", "LR", "MM"];

//  0 is "Any": off by default, so nobody silently misses an event.
export const ANY_DISTANCE = 0;

export const RADIUS_OPTIONS: Record<DistanceUnit, number[]> = {
    mi: [25, 50, 100, 200, ANY_DISTANCE],
    km: [40, 80, 160, 320, ANY_DISTANCE],
};

//  "Nearest first" sorts by band, then date: a troop months away 3 miles off shouldn't jump
//  above next week's troop 6 miles off.
export const DISTANCE_BANDS: Record<DistanceUnit, number[]> = {
    mi: [25, 50, 100],
    km: [40, 80, 160],
};

export function canLocate(): boolean {
    return typeof navigator !== "undefined" && "geolocation" in navigator;
}

/**
 * Where the browser says the person is. The browser asks for permission the first time; the
 * position stays on the device. Rejects with a message to show.
 */
export function locateUser(): Promise<LatLng> {
    return new Promise((resolve, reject) => {
        navigator.geolocation.getCurrentPosition(
            (position) => resolve({ lat: position.coords.latitude, lng: position.coords.longitude }),
            (error) => reject(
                error.code === error.PERMISSION_DENIED
                    ? t("Location access is turned off for this site in your browser.")
                    : t("Couldn't find your location. Try again in a moment."),
            ),
            //  a fix from the last 10 minutes is close enough and comes back at once
            { maximumAge: 10 * 60 * 1000, timeout: 10 * 1000 },
        );
    });
}

//  True only when the browser will answer without asking, so a page can find someone on load.
export async function locationAllowed(): Promise<boolean> {
    try {
        const status = await navigator.permissions?.query({ name: "geolocation" });

        return status?.state === "granted";
    } catch {
        return false;
    }
}

//  As the crow flies (haversine), which is close enough to choose a troop by.
export function distanceKm(from: LatLng, to: LatLng): number {
    const radians = (degrees: number) => (degrees * Math.PI) / 180;
    const lat = radians(to.lat - from.lat);
    const lng = radians(to.lng - from.lng);
    const a = Math.sin(lat / 2) ** 2
        + Math.cos(radians(from.lat)) * Math.cos(radians(to.lat)) * Math.sin(lng / 2) ** 2;

    return 2 * EARTH_RADIUS_KM * Math.asin(Math.min(1, Math.sqrt(a)));
}

export function toUnit(km: number, unit: DistanceUnit): number {
    return unit === "mi" ? km / KM_PER_MILE : km;
}

export function distanceUnitFor(language: string | undefined): DistanceUnit {
    const region = (language ?? "").split(/[-_]/)[1]?.toUpperCase() ?? "";

    if (region === "") {
        return (language ?? "en").toLowerCase().startsWith("en") ? "mi" : "km";
    }

    return MILE_REGIONS.includes(region) ? "mi" : "km";
}
