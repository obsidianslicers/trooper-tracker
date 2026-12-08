// @vitest-environment jsdom
import { render, screen } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const cookies = vi.hoisted(() => new Map<string, string>());

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() }, page: { props: {} }, useForm: vi.fn() }));
vi.mock('../../../../../resources/svelte/lib/cookies', () => ({
    getCookie: (name: string) => cookies.get(name) ?? null,
    setCookie: (name: string, value: string) => cookies.set(name, value),
}));

import EventCard from '../../../../../resources/svelte/pages/events/components/EventCard.svelte';
import type { EventShift, EventSummary } from '../../../../../resources/svelte/pages/events/models/types';
import {
    COOKIES,
    ListEventsViewModel,
} from '../../../../../resources/svelte/pages/events/models/vms/ListEventsViewModel.svelte';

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
    venue_address: '1 Main St, Chicago',
    organization_id: 3,
    organization_name: 'Midwest Garrison',
    logo_url: '/logo.png',
    month_key: '2026-11',
    month_label: 'November 2026',
    weekday: 'Sat',
    day: '22',
    month: 'Nov',
    date_label: 'Saturday, November 22',
    is_at_risk: false,
    is_locked: false,
    not_counted_notice: null,
    troopers_allowed: null,
    shifts: [shift()],
    organizations: [],
    ...overrides,
});

const show = (summary: EventSummary, show_allowed_orgs = true) =>
    render(EventCard, { vm: new ListEventsViewModel({ events: [summary], show_allowed_orgs }), event: summary });

describe('EventCard', () => {
    beforeEach(() => {
        cookies.clear();
    });

    it('links the event and its venue on a map, with the club logo', () => {
        show(event());

        expect(screen.getByRole('link', { name: 'Hospital Visit' }).getAttribute('href')).toBe('/events/details/1');
        expect(screen.getByRole('link', { name: /1 Main St, Chicago/ }).getAttribute('href')).toBe(
            'https://www.google.com/maps/search/?api=1&query=1%20Main%20St%2C%20Chicago',
        );
        expect(screen.getByRole('img', { name: 'Midwest Garrison' })).toBeTruthy();
        expect(screen.getByText('Saturday, November 22')).toBeTruthy();
    });

    it('leaves out the venue link without an address', () => {
        show(event({ venue_address: null, organization_name: null }));

        expect(screen.getAllByRole('link')).toHaveLength(2);
        expect(screen.getByRole('img', { name: 'Logo' })).toBeTruthy();
    });

    it('shows where the viewer is signed up', () => {
        show(event({ shifts: [shift({ my_status: 'going', my_status_label: 'Going' })] }));

        expect(screen.getByText('You: Going')).toBeTruthy();
        expect(screen.getByRole('article').classList.contains('border-success')).toBe(true);
    });

    it('warns of an event at risk of cancellation', () => {
        show(event({ is_at_risk: true }));

        expect(screen.getByText('Risk of cancellation')).toBeTruthy();
        expect(screen.queryByRole('img')).toBeNull();
    });

    it('says when sign-ups are locked', () => {
        const { container } = show(event({ is_locked: true }));

        expect(screen.getByText('Sign-ups locked')).toBeTruthy();
        expect(container.querySelector('.card-header')?.classList.contains('bg-secondary')).toBe(true);
    });

    it('says when an event does not count as a troop', () => {
        show(event({ not_counted_notice: 'Does not count toward troop totals.' }));

        expect(screen.getByRole('note').textContent).toContain('Does not count toward troop totals.');
        expect(screen.queryByRole('img')).toBeNull();
    });

    it('counts the shifts when there are several', () => {
        show(event({ shifts: [shift({ id: 1 }), shift({ id: 2, starts: '3:00pm' })] }));

        expect(screen.getByText('2 Shifts Available')).toBeTruthy();
        expect(screen.getAllByRole('listitem')).toHaveLength(2);
    });

    it('lists who can troop, unless the viewer hid it', () => {
        const organizations = [
            { id: 1, name: '501st', can_attend: true },
            { id: 2, name: 'Rebel Legion', can_attend: false },
        ];
        show(event({ organizations }));

        expect(screen.getByText('Who can troop:')).toBeTruthy();
        expect(screen.getByText('Rebel Legion')).toBeTruthy();
    });

    it('hides who can troop when the viewer turned it off', () => {
        cookies.set(COOKIES.allowed_orgs, '0');
        show(event({ organizations: [{ id: 1, name: '501st', can_attend: true }] }), true);

        expect(screen.queryByText('Who can troop:')).toBeNull();
    });
});
