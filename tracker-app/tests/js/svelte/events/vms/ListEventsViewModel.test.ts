import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const { post } = vi.hoisted(() => ({ post: vi.fn() }));
const cookies = vi.hoisted(() => new Map<string, string>());

vi.mock('@inertiajs/svelte', () => ({ router: { post }, page: { props: {} }, useForm: vi.fn() }));
vi.mock('ziggy-js', () => ({ route: (name: string, params?: Record<string, unknown>) => `/${name}/${params?.notice ?? ''}` }));
vi.mock('../../../../../resources/svelte/lib/cookies', () => ({
    getCookie: (name: string) => cookies.get(name) ?? null,
    setCookie: (name: string, value: string) => cookies.set(name, value),
}));

import {
    ListEventsViewModel,
} from '../../../../../resources/svelte/pages/events/models/vms/ListEventsViewModel.svelte';
import type {
    EventShift,
    EventSummary,
    ListEventsPageData,
} from '../../../../../resources/svelte/pages/events/models/types';

const shift = (overrides: Partial<EventShift> = {}): EventShift => ({
    id: 1,
    url: '/events/details/1#shift-1',
    date: 'Sat Nov 22',
    starts: '10:00am',
    ends: '2:00pm',
    troopers: 2,
    handlers: 0,
    guests: 0,
    my_status: null,
    my_status_label: null,
    ...overrides,
});

const event = (overrides: Partial<EventSummary> = {}): EventSummary => ({
    id: 1,
    name: 'Hospital Visit',
    url: '/events/details/1',
    venue_address: '1 Main St, Tampa',
    lat: 27.9506,
    lng: -82.4572,
    organization_id: 3,
    organization_name: 'Tampa Squad',
    logo_url: '/logo.png',
    month_key: '2026-11',
    month_label: 'November 2026',
    weekday: 'Sat',
    day: '22',
    month: 'Nov',
    date_label: 'Sat Nov 22, 2026',
    is_at_risk: false,
    is_locked: false,
    not_counted_notice: null,
    troopers_allowed: null,
    shifts: [shift()],
    organizations: [
        { id: 10, name: '501st', can_attend: true },
        { id: 11, name: 'Rebel Legion', can_attend: false },
    ],
    ...overrides,
});

const pageData = (events: EventSummary[]): ListEventsPageData => ({
    events,
    hosting_organizations: [
        { id: 1, name: 'Florida Garrison', parent_id: null, depth: 0 },
        { id: 2, name: 'Central Region', parent_id: 1, depth: 1 },
        { id: 3, name: 'Tampa Squad', parent_id: 2, depth: 2 },
        { id: 4, name: 'Orlando Squad', parent_id: 2, depth: 2 },
    ],
    notices: { count: 0, notice: null },
    has_map: false,
});

describe('ListEventsViewModel', () => {
    beforeEach(() => {
        cookies.clear();
        post.mockClear();
    });

    it('groups events by month in the order they arrive', () => {
        const vm = new ListEventsViewModel(pageData([
            event({ id: 1 }),
            event({ id: 2 }),
            event({ id: 3, month_key: '2026-12', month_label: 'December 2026' }),
        ]));

        expect(vm.months.map((m) => [m.label, m.events.length])).toEqual([
            ['November 2026', 2],
            ['December 2026', 1],
        ]);
    });

    it('searches event names and venues', () => {
        const vm = new ListEventsViewModel(pageData([
            event({ id: 1, name: 'Hospital Visit' }),
            event({ id: 2, name: 'Parade', venue_address: 'Downtown Orlando' }),
        ]));

        vm.setSearch('orlando');
        expect(vm.filtered.map((e) => e.id)).toEqual([2]);

        vm.setSearch('HOSPITAL');
        expect(vm.filtered.map((e) => e.id)).toEqual([1]);
    });

    it('shows events hosted above a picked unit, but not by its sibling', () => {
        const vm = new ListEventsViewModel(pageData([
            event({ id: 1, organization_id: 3 }),
            event({ id: 2, organization_id: 1 }),
            event({ id: 3, organization_id: 4 }),
        ]));

        vm.toggleHosting('3', true);

        expect(vm.filtered.map((e) => e.id)).toEqual([1, 2]);
        expect(cookies.get('hosting_organization_ids')).toBe('3');
    });

    it('shows events hosted anywhere beneath a picked club or garrison', () => {
        const vm = new ListEventsViewModel(pageData([
            event({ id: 1, organization_id: 3 }),
            event({ id: 2, organization_id: 4 }),
            event({ id: 3, organization_id: 1 }),
            event({ id: 4, organization_id: 99 }),
        ]));

        vm.toggleHosting('2', true);

        expect(vm.filtered.map((e) => e.id)).toEqual([1, 2, 3]);
    });

    it('treats every host picked as no host filter', () => {
        const vm = new ListEventsViewModel(pageData([event()]));

        for (const id of ['1', '2', '3', '4']) {
            vm.toggleHosting(id, true);
        }

        expect(vm.has_hosting_filter).toBe(false);
        expect(cookies.get('hosting_organization_ids')).toBe('');
    });

    it('narrows to my troops and to troops that need troopers', () => {
        const vm = new ListEventsViewModel(pageData([
            event({ id: 1, shifts: [shift({ my_status: 'going', my_status_label: 'Going' })] }),
            event({ id: 2, shifts: [shift({ troopers: 0 })] }),
            event({ id: 3, is_at_risk: true }),
        ]));

        expect(vm.my_event_count).toBe(1);

        vm.toggleOnlyMine();
        expect(vm.filtered.map((e) => e.id)).toEqual([1]);
        expect(vm.myStatusLabel(vm.filtered[0])).toBe('Going');

        vm.toggleOnlyMine();
        vm.toggleNeedsTroopers();
        expect(vm.filtered.map((e) => e.id)).toEqual([2, 3]);
    });

    it('works out whether a shift is full, empty or filling', () => {
        const vm = new ListEventsViewModel(pageData([]));
        const limited = event({ troopers_allowed: 4 });

        expect(vm.shiftState(limited, shift({ troopers: 4 }))).toBe('full');
        expect(vm.shiftState(limited, shift({ troopers: 0, guests: 1 }))).toBe('going');
        expect(vm.shiftState(event(), shift({ troopers: 0 }))).toBe('empty');
        expect(vm.shiftFill(limited, shift({ troopers: 1 }))).toBe(25);
        expect(vm.shiftFill(event(), shift())).toBeNull();
    });

    it('restores filters from the cookies the other event pages share', () => {
        cookies.set('hosting_organization_ids', '3,99');
        cookies.set('display_allowed_orgs', '0');

        const vm = new ListEventsViewModel(pageData([]));

        expect(vm.hosting_organization_ids).toEqual(['3']);
        expect(vm.show_allowed_orgs).toBe(false);
    });

    it('uses the garrison default for allowed orgs until the trooper picks', () => {
        expect(new ListEventsViewModel({ ...pageData([]), show_allowed_orgs: false }).show_allowed_orgs).toBe(false);

        cookies.set('display_allowed_orgs', '1');

        expect(new ListEventsViewModel({ ...pageData([]), show_allowed_orgs: false }).show_allowed_orgs).toBe(true);
    });

    it('clears every filter at once', () => {
        const vm = new ListEventsViewModel(pageData([event()]));
        vm.setSearch('x');
        vm.toggleHosting('3', true);
        vm.toggleOnlyMine();

        vm.clearFilters();

        expect(vm.has_filters).toBe(false);
        expect(cookies.get('events_only_mine')).toBe('0');
    });

    it('counts the filters folded behind the phone Filters button, but not the search', () => {
        const vm = new ListEventsViewModel(pageData([event()]));
        vm.setSearch('x');
        expect(vm.filter_count).toBe(0);

        vm.toggleHosting('3', true);
        vm.toggleHosting('4', true);
        vm.toggleOnlyMine();
        expect(vm.filter_count).toBe(3);

        expect(vm.show_filters).toBe(false);
        vm.toggleFilters();
        expect(vm.show_filters).toBe(true);
    });

    it('hides a notice right away and marks it read', () => {
        const vm = new ListEventsViewModel({
            ...pageData([]),
            notices: {
                count: 1,
                notice: { id: 7, type: 'info', heading: 'NOW HEAR THIS!', title: 'Hi', html: '<p>Hi</p>' },
            },
        });

        vm.dismissNotice();

        expect(vm.notices.notice).toBeNull();
        expect(post).toHaveBeenCalledWith('/account.update-notice-as-read/7', {}, expect.objectContaining({
            only: ['flash', 'notices'],
        }));
    });
});

//  From Tampa: Clearwater about 20 mi, Orlando about 77 mi, Jacksonville about 172 mi.
const TAMPA = { latitude: 27.9506, longitude: -82.4572 };
const CLEARWATER = { lat: 27.9659, lng: -82.8001 };
const ORLANDO = { lat: 28.5384, lng: -81.3789 };
const JACKSONVILLE = { lat: 30.3322, lng: -81.6557 };
const PERMISSION_DENIED = 1;

describe('ListEventsViewModel near me', () => {
    let answer: (ok: (p: unknown) => void, fail: (e: unknown) => void) => void;
    let language: string;

    let permission: string;

    const stubNavigator = () => vi.stubGlobal('navigator', {
        language,
        geolocation: { getCurrentPosition: (ok: never, fail: never) => answer(ok, fail) },
        permissions: { query: async () => ({ state: permission }) },
    });

    //  In date order, as the page sends them
    const florida = () => pageData([
        event({ id: 1, name: 'Orlando Troop', ...ORLANDO, month_key: '2026-11', month_label: 'November 2026' }),
        event({ id: 2, name: 'Somewhere', lat: null, lng: null, month_key: '2026-11', month_label: 'November 2026' }),
        event({ id: 3, name: 'Jacksonville Troop', ...JACKSONVILLE, month_key: '2026-12', month_label: 'December 2026' }),
        event({ id: 4, name: 'Clearwater Troop', ...CLEARWATER, month_key: '2026-12', month_label: 'December 2026' }),
        event({ id: 5, name: 'Tampa Troop', month_key: '2027-01', month_label: 'January 2027' }),
    ]);

    const sections = (vm: ListEventsViewModel) =>
        vm.sections.map((s) => [s.label, s.events.map((e) => e.name)]);

    beforeEach(() => {
        cookies.clear();
        language = 'en-US';
        permission = 'granted';
        answer = (ok) => ok({ coords: TAMPA });
        stubNavigator();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('lists nearest first by distance band, each band by date, unknown distance last', async () => {
        const vm = new ListEventsViewModel(florida());
        expect(vm.sections.map((s) => s.label)).toEqual(['November 2026', 'December 2026', 'January 2027']);

        await vm.toggleNearMe();

        expect(vm.near_me).toBe(true);
        expect(vm.near_radius).toBe(0);
        expect(sections(vm)).toEqual([
            ['Within 25 mi', ['Clearwater Troop', 'Tampa Troop']],
            ['50–100 mi', ['Orlando Troop']],
            ['Over 100 mi', ['Jacksonville Troop']],
            ['Distance unknown', ['Somewhere']],
        ]);
        expect(cookies.get('events_near_me')).toBe('1');
    });

    it('keeps to the distance picked, but never hides an event with no map pin', async () => {
        const vm = new ListEventsViewModel(florida());
        await vm.toggleNearMe();

        vm.setNearRadius(25);

        expect(vm.filtered.map((e) => e.name)).toEqual(['Somewhere', 'Clearwater Troop', 'Tampa Troop']);
        expect(cookies.get('events_near_radius')).toBe('25');
        expect(vm.radiusLabel(25)).toBe('Within 25 mi');
        expect(vm.radiusLabel(0)).toBe('Any distance');
    });

    it('says roughly how far each venue is, in miles or kilometres by where the browser is set', async () => {
        const miles = new ListEventsViewModel(florida());
        expect(miles.distanceLabel(miles.events[0])).toBeNull();

        await miles.toggleNearMe();

        expect(miles.distanceLabel(miles.events[4])).toBe('~0 mi');
        expect(miles.distanceLabel(miles.events[0])).toBe('~77 mi');
        expect(miles.distanceLabel(miles.events[1])).toBeNull();

        language = 'en-CA';
        stubNavigator();
        const km = new ListEventsViewModel(florida());
        await km.toggleNearMe();

        expect(km.radius_options).toEqual([40, 80, 160, 320, 0]);
        expect(km.distanceLabel(km.events[0])).toBe('~124 km');
        expect(km.sections.map((s) => s.label)).toEqual(['Within 40 km', '80–160 km', 'Over 160 km', 'Distance unknown']);
    });

    it('leaves the list alone and says why when the browser blocks it', async () => {
        answer = (_ok, fail) => fail({ code: PERMISSION_DENIED, PERMISSION_DENIED });
        const vm = new ListEventsViewModel(florida());

        await vm.toggleNearMe();

        expect(vm.near_me).toBe(false);
        expect(vm.location_error).toContain('turned off');
        expect(vm.filtered).toHaveLength(5);
        expect(vm.sections[0].label).toBe('November 2026');
        expect(vm.has_filters).toBe(false);
    });

    it('turns off, counts as a filter and clears with the others', async () => {
        const vm = new ListEventsViewModel(florida());
        await vm.toggleNearMe();

        expect(vm.filter_count).toBe(1);

        vm.clearFilters();

        expect(vm.near_me).toBe(false);
        expect(vm.sections[0].label).toBe('November 2026');
        expect(cookies.get('events_near_me')).toBe('0');
    });

    it('finds them again on the next visit if it was left on', async () => {
        cookies.set('events_near_me', '1');
        cookies.set('events_near_radius', '50');

        const vm = new ListEventsViewModel(florida());
        await vi.waitFor(() => expect(vm.near_me).toBe(true));

        expect(vm.near_radius).toBe(50);
        expect(vm.filtered.map((e) => e.name)).toEqual(['Somewhere', 'Clearwater Troop', 'Tampa Troop']);
    });

    it('waits for the button on the next visit when the browser would ask again', async () => {
        permission = 'prompt';
        answer = vi.fn();
        cookies.set('events_near_me', '1');

        const vm = new ListEventsViewModel(florida());
        await new Promise((resolve) => setTimeout(resolve, 0));

        expect(answer).not.toHaveBeenCalled();
        expect(vm.near_me).toBe(false);
    });

    it('ignores a saved distance that is not one of the choices', () => {
        cookies.set('events_near_radius', '7');

        expect(new ListEventsViewModel(florida()).near_radius).toBe(0);
    });

    describe('from a home postal code', () => {
        //  Orlando's 32801, so Orlando is near and Tampa about 77 miles off
        const fromOrlando = () => ({
            ...florida(),
            home: { postal_code: '32801', lat: 28.5384, lng: -81.3789 },
            can_set_home: true,
        });

        it('measures from home without asking the browser', async () => {
            answer = vi.fn();
            const vm = new ListEventsViewModel(fromOrlando());

            await vm.toggleNearMe();

            expect(answer).not.toHaveBeenCalled();
            expect(vm.near_from).toBe('home');
            expect(vm.sections[0].events.map((e) => e.name)).toEqual(['Orlando Troop']);
        });

        it('switches to where they are, and remembers it', async () => {
            const vm = new ListEventsViewModel(fromOrlando());
            await vm.toggleNearMe();

            await vm.setNearFrom('here');

            expect(cookies.get('events_near_from')).toBe('here');
            expect(vm.sections[0].events.map((e) => e.name)).toEqual(['Clearwater Troop', 'Tampa Troop']);
            expect(new ListEventsViewModel(fromOrlando()).near_from).toBe('here');
        });

        it('works where the browser has no location at all', async () => {
            vi.stubGlobal('navigator', { language: 'en-US' });
            const vm = new ListEventsViewModel(fromOrlando());

            expect(vm.can_locate).toBe(false);
            expect(vm.can_near_me).toBe(true);

            await vm.toggleNearMe();

            expect(vm.near_me).toBe(true);
        });

        it('points to the account page when location is blocked and no home is saved', async () => {
            answer = (_ok, fail) => fail({ code: PERMISSION_DENIED, PERMISSION_DENIED });
            const vm = new ListEventsViewModel({ ...florida(), can_set_home: true });

            await vm.toggleNearMe();

            expect(vm.suggests_home).toBe(true);
            expect(new ListEventsViewModel({ ...florida(), can_set_home: false }).suggests_home).toBe(false);
        });
    });
});
