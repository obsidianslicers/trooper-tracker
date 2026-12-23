import { getCookie, setCookie } from "$lib/cookies";
import { locale, t } from "$lib/i18n";
import { getRoute } from "$lib/utils";
import { router } from "@inertiajs/svelte";
import type {
    EventMonth,
    HomePosition,
    EventShift,
    EventSummary,
    ListEventsPageData,
    Notices,
} from "../types";
import {
    ANY_DISTANCE,
    canLocate,
    DISTANCE_BANDS,
    distanceKm,
    distanceUnitFor,
    locateUser,
    locationAllowed,
    RADIUS_OPTIONS,
    toUnit,
    type DistanceUnit,
    type LatLng,
} from "../location";
import { EventFiltersViewModel, HOSTING_COOKIE } from "./EventFiltersViewModel.svelte";

export const COOKIES = {
    hosting: HOSTING_COOKIE,
    allowed_orgs: "display_allowed_orgs",
    only_mine: "events_only_mine",
    needs_troopers: "events_needs_troopers",
    near_me: "events_near_me",
    near_radius: "events_near_radius",
    near_from: "events_near_from",
};

export type NearFrom = "home" | "here";

export type ShiftState = "full" | "empty" | "going";

export class ListEventsViewModel extends EventFiltersViewModel {
    events: EventSummary[] = $state([]);
    notices: Notices = $state({ count: 0, notice: null });

    show_allowed_orgs: boolean = $state(true);
    only_mine: boolean = $state(false);
    needs_troopers: boolean = $state(false);

    can_locate: boolean = canLocate();
    home: HomePosition | null = null;
    can_set_home: boolean = false;
    near_from: NearFrom = $state("here");
    distance_unit: DistanceUnit;
    radius_options: number[];
    near_me: boolean = $state(false);
    near_radius: number = $state(0);
    locating: boolean = $state(false);
    location_error: string = $state("");
    user_position: LatLng | null = $state(null);

    constructor(page_data: Partial<ListEventsPageData>) {
        super(page_data);

        this.events = page_data.events ?? [];
        this.notices = page_data.notices ?? { count: 0, notice: null };

        this.show_allowed_orgs = (getCookie(COOKIES.allowed_orgs) ?? (page_data.show_allowed_orgs === false ? "0" : "1")) === "1";
        this.only_mine = getCookie(COOKIES.only_mine) === "1";
        this.needs_troopers = getCookie(COOKIES.needs_troopers) === "1";

        this.distance_unit = distanceUnitFor(typeof navigator !== "undefined" ? navigator.language : locale());
        this.radius_options = RADIUS_OPTIONS[this.distance_unit];

        const radius = Number(getCookie(COOKIES.near_radius));
        this.near_radius = this.radius_options.includes(radius) ? radius : ANY_DISTANCE;

        this.home = page_data.home ?? null;
        this.can_set_home = page_data.can_set_home ?? false;
        this.near_from = this.home && getCookie(COOKIES.near_from) !== "here" ? "home" : "here";

        if (getCookie(COOKIES.near_me) === "1") {
            void this.restoreNearMe();
        }
    }

    //  Near me works from a saved home postal code even where the browser can't locate.
    get can_near_me(): boolean {
        return this.can_locate || this.home !== null;
    }

    get suggests_home(): boolean {
        return this.location_error !== "" && this.home === null && this.can_set_home;
    }

    get home_url(): string {
        return getRoute("account.index");
    }

    filtered: EventSummary[] = $derived.by(() => this.events.filter((event) => this.matches(event)));

    months: EventMonth[] = $derived.by(() => {
        const months: EventMonth[] = [];

        for (const event of this.filtered) {
            let month = months[months.length - 1];

            if (!month || month.key !== event.month_key) {
                month = { key: event.month_key, label: event.month_label, events: [] };
                months.push(month);
            }

            month.events.push(event);
        }

        return months;
    });

    get is_nearest_first(): boolean {
        return this.near_me && this.user_position !== null;
    }

    //  The list's headings: months by date, or distance bands (each by date) for Near me.
    sections: EventMonth[] = $derived.by(() => (this.is_nearest_first ? this.bands() : this.months));

    private bands(): EventMonth[] {
        const limits = DISTANCE_BANDS[this.distance_unit];
        const sections: EventMonth[] = [
            ...limits.map((limit, i) => ({ key: `band-${i}`, label: this.bandLabel(i), events: [] as EventSummary[] })),
            { key: `band-${limits.length}`, label: this.bandLabel(limits.length), events: [] },
            { key: "band-unknown", label: t("Distance unknown"), events: [] },
        ];

        for (const event of this.filtered) {
            const distance = this.distanceTo(event);
            const band = distance === null
                ? sections.length - 1
                : limits.findIndex((limit) => distance <= limit);

            sections[band === -1 ? limits.length : band].events.push(event);
        }

        return sections.filter((section) => section.events.length > 0);
    }

    private bandLabel(index: number): string {
        const limits = DISTANCE_BANDS[this.distance_unit];
        const unit = this.distance_unit;

        if (index === 0) {
            return unit === "mi"
                ? t("Within :distance mi", { distance: limits[0] })
                : t("Within :distance km", { distance: limits[0] });
        }

        if (index === limits.length) {
            return unit === "mi"
                ? t("Over :distance mi", { distance: limits[index - 1] })
                : t("Over :distance km", { distance: limits[index - 1] });
        }

        const range = { from: limits[index - 1], to: limits[index] };

        return unit === "mi" ? t(":from–:to mi", range) : t(":from–:to km", range);
    }

    get my_event_count(): number {
        return this.events.filter((event) => this.isMine(event)).length;
    }

    get has_filters(): boolean {
        return super.has_filters
            || this.only_mine
            || this.needs_troopers
            || this.near_me;
    }

    get filter_count(): number {
        return super.filter_count + Number(this.only_mine) + Number(this.needs_troopers) + Number(this.near_me);
    }

    override matches(event: EventSummary): boolean {
        if (!super.matches(event)) {
            return false;
        }

        if (this.only_mine && !this.isMine(event)) {
            return false;
        }

        if (this.needs_troopers && !this.needsTroopers(event)) {
            return false;
        }

        //  An event with no map pin is listed last as "distance unknown", never hidden.
        if (this.is_nearest_first && this.near_radius !== ANY_DISTANCE) {
            const distance = this.distanceTo(event);

            return distance === null || distance <= this.near_radius;
        }

        return true;
    }

    //  How far the venue is from the person, in their unit; null until we know both places.
    distanceTo(event: EventSummary): number | null {
        if (this.user_position === null || event.lat === null || event.lng === null) {
            return null;
        }

        return toUnit(distanceKm(this.user_position, { lat: event.lat, lng: event.lng }), this.distance_unit);
    }

    distanceLabel(event: EventSummary): string | null {
        const distance = this.distanceTo(event);

        if (distance === null) {
            return null;
        }

        const formatted = new Intl.NumberFormat(locale(), {
            maximumFractionDigits: distance < 10 ? 1 : 0,
        }).format(distance);

        return this.distance_unit === "mi"
            ? t("~:distance mi", { distance: formatted })
            : t("~:distance km", { distance: formatted });
    }

    radiusLabel(radius: number): string {
        if (radius === ANY_DISTANCE) {
            return t("Any distance");
        }

        return this.distance_unit === "mi"
            ? t("Within :distance mi", { distance: radius })
            : t("Within :distance km", { distance: radius });
    }

    isMine(event: EventSummary): boolean {
        return event.shifts.some((shift) => shift.my_status !== null);
    }

    myStatusLabel(event: EventSummary): string | null {
        return event.shifts.find((shift) => shift.my_status !== null)?.my_status_label ?? null;
    }

    needsTroopers(event: EventSummary): boolean {
        return event.is_at_risk || event.shifts.some((shift) => this.shiftState(event, shift) === "empty");
    }

    shiftState(event: EventSummary, shift: EventShift): ShiftState {
        if (event.troopers_allowed !== null && shift.troopers >= event.troopers_allowed) {
            return "full";
        }

        if (shift.troopers + shift.handlers + shift.guests === 0) {
            return "empty";
        }

        return "going";
    }

    shiftFill(event: EventSummary, shift: EventShift): number | null {
        if (!event.troopers_allowed) {
            return null;
        }

        return Math.min(100, Math.round((shift.troopers / event.troopers_allowed) * 100));
    }

    toggleAllowedOrgs = () => {
        this.show_allowed_orgs = !this.show_allowed_orgs;
        setCookie(COOKIES.allowed_orgs, this.show_allowed_orgs ? "1" : "0");
    };

    toggleOnlyMine = () => {
        this.only_mine = !this.only_mine;
        setCookie(COOKIES.only_mine, this.only_mine ? "1" : "0");
    };

    toggleNeedsTroopers = () => {
        this.needs_troopers = !this.needs_troopers;
        setCookie(COOKIES.needs_troopers, this.needs_troopers ? "1" : "0");
    };

    toggleNearMe = async () => {
        if (this.near_me) {
            this.near_me = false;
            this.location_error = "";
            setCookie(COOKIES.near_me, "0");

            return;
        }

        await this.findNearMe();
    };

    setNearRadius = (radius: number) => {
        this.near_radius = radius;
        setCookie(COOKIES.near_radius, String(radius));
    };

    //  Turned on last time. From home needs nothing; from where they are, only when the browser
    //  won't ask again (Safari can), otherwise it waits for the button.
    private async restoreNearMe(): Promise<void> {
        if ((this.near_from === "home" && this.home !== null) || (this.can_locate && await locationAllowed())) {
            await this.findNearMe();
        }
    }

    setNearFrom = async (from: NearFrom) => {
        this.near_from = from;
        setCookie(COOKIES.near_from, from);

        if (this.near_me) {
            await this.findNearMe();
        }
    };

    //  Filters only once the browser answers, so a "no" leaves the list as it was.
    private async findNearMe(): Promise<void> {
        if (this.near_from === "home" && this.home !== null) {
            this.user_position = { lat: this.home.lat, lng: this.home.lng };
            this.location_error = "";
            this.near_me = true;
            setCookie(COOKIES.near_me, "1");

            return;
        }

        if (!this.can_locate) {
            return;
        }

        this.locating = true;
        this.location_error = "";

        try {
            this.user_position = await locateUser();
            this.near_me = true;
            setCookie(COOKIES.near_me, "1");
        } catch (message) {
            this.near_me = false;
            this.location_error = String(message);
            setCookie(COOKIES.near_me, "0");
        } finally {
            this.locating = false;
        }
    }

    protected override clearOwnFilters(): void {
        if (this.only_mine) {
            this.toggleOnlyMine();
        }

        if (this.needs_troopers) {
            this.toggleNeedsTroopers();
        }

        if (this.near_me) {
            void this.toggleNearMe();
        }
    }

    dismissNotice = () => {
        const notice = this.notices.notice;

        if (!notice) {
            return;
        }

        this.notices = { count: 0, notice: null };

        const url = getRoute("account.update-notice-as-read", { notice: notice.id });

        router.post(url, {}, {
            preserveState: true,
            preserveScroll: true,
            only: ["flash", "notices"],
        });
    };
}
