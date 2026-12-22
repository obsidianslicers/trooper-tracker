/**
 * Named events for whatever analytics the site turned on (the analytics plugin's
 * window.TrackerAnalytics). Without the plugin, or with no service on, they go nowhere.
 *
 * Properties are ids and set values only: never names, emails, free text or locations.
 */
export type TrackedEvent =
    | { name: "shift_signed_up"; properties: { kind: "trooper" | "friend" | "guest" } }
    | { name: "shift_signup_changed"; properties: { status: string } }
    | { name: "attendance_confirmed"; properties: { status: string; source: "event_page" | "email" } }
    | { name: "photo_uploaded"; properties: { count: number; type: string } };

type Analytics = { track?: (name: string, properties: Record<string, unknown>) => void };

declare global {
    interface Window {
        TrackerAnalytics?: Analytics;
    }
}

export function track(event: TrackedEvent): void {
    try {
        window.TrackerAnalytics?.track?.(event.name, event.properties);
    } catch {
        //  analytics never breaks the page
    }
}
