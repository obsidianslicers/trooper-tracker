/**
 * Something a member did that the server accepted, announced on `window` as a
 * `tracker:action` event so plugins can react to it (the analytics plugin sends it on).
 * Core doesn't know who listens.
 *
 * Details are ids, counts and set values only: never names, emails, free text or locations.
 */
export type TrackerAction =
    | { name: "shift_signed_up"; properties: { kind: "trooper" | "friend" | "guest" } }
    | { name: "shift_signup_changed"; properties: { status: string } }
    | { name: "attendance_confirmed"; properties: { status: string; source: "event_page" | "email" } }
    | { name: "photo_uploaded"; properties: { count: number; type: string } };

export const TRACKER_ACTION_EVENT = "tracker:action";

export function announce(action: TrackerAction): void {
    window.dispatchEvent(new CustomEvent(TRACKER_ACTION_EVENT, { detail: action }));
}
