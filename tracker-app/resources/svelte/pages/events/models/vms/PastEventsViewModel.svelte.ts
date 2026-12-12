import type { PastEvent, PastEventsPageData } from "../types";
import { EventFiltersViewModel } from "./EventFiltersViewModel.svelte";

export class PastEventsViewModel extends EventFiltersViewModel {
    events: PastEvent[] = [];
    is_cancelled: boolean = false;
    lookback_days: number | null = null;

    constructor(page_data: Partial<PastEventsPageData>) {
        super(page_data);

        this.events = page_data.events ?? [];
        this.is_cancelled = page_data.status === "cancelled";
        this.lookback_days = page_data.lookback_days ?? null;
    }

    filtered: PastEvent[] = $derived.by(() => this.events.filter((event) => this.matches(event)));

    //  The box only narrows the events already on this page, so a typed term also gets a link to
    //  the site search, which looks through every event. Null until it is long enough to search.
    get search_all_term(): string | null {
        const term = this.search_term.trim();

        return term.length >= SEARCH_MIN_LENGTH ? term : null;
    }
}

//  SearchAllPageData::MIN_TERM_LENGTH
const SEARCH_MIN_LENGTH = 2;
