import { canLocate, locateUser, type LatLng } from "../location";
import type { MapEvent, MapPageData } from "../types";
import { EventFiltersViewModel } from "./EventFiltersViewModel.svelte";

export class MapViewModel extends EventFiltersViewModel {
    events: MapEvent[] = [];

    can_locate: boolean = canLocate();
    locating: boolean = $state(false);
    location_error: string = $state("");
    user_position: LatLng | null = $state(null);

    constructor(page_data: Partial<MapPageData>) {
        super(page_data);

        this.events = page_data.events ?? [];
    }

    filtered: MapEvent[] = $derived.by(() => this.events.filter((event) => this.matches(event)));

    //  Only on the button: the browser asks for permission the first time.
    locate = async () => {
        this.locating = true;
        this.location_error = "";

        try {
            this.user_position = await locateUser();
        } catch (message) {
            this.location_error = String(message);
        } finally {
            this.locating = false;
        }
    };
}
