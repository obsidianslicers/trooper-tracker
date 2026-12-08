import type { Messages } from '$lib/translate';

/** What show.blade.php puts in data-props (ShowWrappedPageData's player). */
export interface PlayerProps {
    story: WrappedStory;
    close_url: string;
    /** The garrison's own music, played instead of the built-in soundtrack. */
    music_url: string | null;
    locale: string;
    messages: Messages;
}

export interface NamedCount {
    name: string;
    troops: number;
}

export interface SquadMember extends NamedCount {
    /** Their club costume photo, when the club has one. */
    photo: string | null;
}

export interface LabelledCount {
    label: string;
    troops: number;
}

export interface TroopDate {
    event: string;
    date: string;
}

/** WrappedStoryResource. */
export interface WrappedStory {
    year: number;
    trooper_name: string;
    tracker_name: string;
    troops: number;
    hours: number;
    funds: number;
    charities: string[];
    months: LabelledCount[];
    busiest_month: LabelledCount | null;
    month_streak: number;
    favorite_weekday: LabelledCount | null;
    first_troop: TroopDate | null;
    last_troop: TroopDate | null;
    costumes: NamedCount[];
    handler_troops: number;
    event_types: NamedCount[];
    biggest_troop: (TroopDate & { troopers: number }) | null;
    squad: SquadMember[];
    milestones: { description: string; icon: string }[];
    awards: string[];
    photos: number;
    standing: { rank: number; troopers: number; top_percent: number };
    garrison: { troops: number; troopers: number; hours: number; funds: number };
}

export type SlideKind =
    | 'intro'
    | 'troops'
    | 'hours'
    | 'charity'
    | 'calendar'
    | 'costumes'
    | 'event_types'
    | 'squad'
    | 'milestones'
    | 'standing'
    | 'garrison'
    | 'summary'
    | 'holidays';
