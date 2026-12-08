// @vitest-environment jsdom
import { render, screen } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { pageProps } = vi.hoisted(() => ({ pageProps: { current: {} as Record<string, unknown> } }));

vi.mock('@inertiajs/svelte', () => ({
    router: { get: vi.fn(), post: vi.fn() },
    page: { props: {} },
    useForm: vi.fn(),
    usePage: () => ({ props: pageProps.current }),
}));
vi.mock('ziggy-js', () => ({ route: (name: string) => `/${name}` }));
vi.mock('../../../../resources/svelte/lib/cookies', () => ({ getCookie: () => null, setCookie: vi.fn() }));

import PastEvents from '../../../../resources/svelte/pages/events/PastEvents.svelte';
import type { PastEvent, PastEventsPageData } from '../../../../resources/svelte/pages/events/models/types';
import pageState from '../../../../resources/svelte/lib/states/page-state.svelte';

const event = (overrides: Partial<PastEvent> = {}): PastEvent => ({
    id: 1,
    name: 'Library Day',
    url: '/events/details/1',
    date_label: 'Nov 1, 2026',
    organization_id: 3,
    organization_name: 'Blurrg Squad',
    logo_url: '/logo.png',
    shifts: 2,
    unique_troopers: 4,
    total_troopers: 6,
    direct_funds: 1250,
    indirect_funds: 0,
    ...overrides,
});

const show = (overrides: Partial<PastEventsPageData> = {}) => {
    pageProps.current = {
        status: 'closed',
        lookback_days: null,
        events: [event()],
        totals: { shifts: 2, unique_troopers: 4, total_troopers: 6, direct_funds: 1250, indirect_funds: 0 },
        pagination: null,
        hosting_organizations: [],
        has_map: false,
        ...overrides,
    } satisfies PastEventsPageData;

    return render(PastEvents);
};

const headers = () => screen.getAllByRole('columnheader').map((th) => th.textContent?.trim());

describe('PastEvents', () => {
    beforeEach(() => {
        pageState.title = null;
    });

    it('lists closed events with their troopers, funds and a credit link', () => {
        show();

        expect(pageState.title).toBe('Completed Events');
        expect(screen.getByRole('link', { name: 'Library Day' }).getAttribute('href')).toBe('/events/details/1');
        expect(screen.getByText(/Nov 1, 2026.*Blurrg Squad/)).toBeTruthy();
        expect(screen.getAllByText('1,250.00')).toHaveLength(2);
        expect(headers()).toEqual(expect.arrayContaining(['Unique', 'Total']));
        expect(screen.getByRole('link', { name: 'Missing a troop? Request credit' }).getAttribute('href')).toBe(
            '/events.troop-correction-form',
        );
        expect(screen.getByText('Closed Events')).toBeTruthy();
    });

    it('lists cancelled events without trooper totals', () => {
        show({ status: 'cancelled', lookback_days: 30 });

        expect(pageState.title).toBe('Recently Cancelled Events');
        expect(screen.getByText('Summary of Cancelled Events over the last 30 days.')).toBeTruthy();
        expect(headers()).not.toContain('Unique');
        expect(headers()).not.toContain('Total');
        expect(screen.getByText('Events in Total')).toBeTruthy();
    });

    it('says when there are no closed events', () => {
        show({ events: [] });

        expect(screen.getByText('No closed events found.')).toBeTruthy();
        expect(screen.queryByText('Closed Events')).toBeNull();
    });

    it('says when nothing was cancelled lately', () => {
        show({ status: 'cancelled', lookback_days: 30, events: [] });

        expect(screen.getByText('There are not any events that have been cancelled in the last 30 days.')).toBeTruthy();
    });

    it('pages through older and newer events', () => {
        show({
            pagination: { current_page: 2, last_page: 3, total: 120, prev_url: '/events/past?page=1', next_url: '/events/past?page=3' },
        });

        expect(screen.getByText('Page 2 of 3')).toBeTruthy();
        expect(screen.getByRole('link', { name: 'Newer' }).getAttribute('href')).toBe('/events/past?page=1');
        expect(screen.getByRole('link', { name: 'Older' }).getAttribute('href')).toBe('/events/past?page=3');
        expect(screen.getByText('120')).toBeTruthy();
    });

    it('has no paging on a single page', () => {
        show({ pagination: { current_page: 1, last_page: 1, total: 1, prev_url: null, next_url: null } });

        expect(screen.queryByRole('navigation', { name: 'Pages' })).toBeNull();
    });
});
