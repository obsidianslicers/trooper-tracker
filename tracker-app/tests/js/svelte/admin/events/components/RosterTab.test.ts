// @vitest-environment jsdom
import { fireEvent, render, screen, within } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { router } = vi.hoisted(() => ({ router: { post: vi.fn() } }));

vi.mock('@inertiajs/svelte', () => ({ router, page: { props: {} }, useForm: vi.fn() }));
vi.mock('ziggy-js', () => ({
    route: (name: string, params: Record<string, unknown> = {}) =>
        `/${name}?${new URLSearchParams(params as Record<string, string>).toString()}`,
}));
vi.mock('../../../../../../resources/svelte/pages/admin/events/components/RosterTrooperRow.svelte', async () => ({
    default: (await import('./stubs/RosterTrooperRowStub.svelte')).default,
}));
vi.mock('../../../../../../resources/svelte/pages/admin/events/components/RosterGuestRow.svelte', async () => ({
    default: (await import('./stubs/RosterGuestRowStub.svelte')).default,
}));
vi.mock('../../../../../../resources/svelte/pages/admin/events/components/RosterAddTrooper.svelte', async () => ({
    default: (await import('./stubs/RosterAddTrooperStub.svelte')).default,
}));

import RosterTab from '../../../../../../resources/svelte/pages/admin/events/components/RosterTab.svelte';
import type {
    EventRoster,
    RosterShift,
    RosterTrooper,
} from '../../../../../../resources/svelte/pages/admin/events/models/types';

const trooper = (id: number, display_name: string): RosterTrooper => ({
    id,
    display_name,
    legal_name: null,
    profile_url: `/admin/troopers/${id}`,
    costume_id: null,
    costume_options: [],
    backup_costume: null,
    status: 'going',
    event_shift_station_id: null,
    org_options: [],
    organization_ids: [],
    approved_by: null,
    approved_at: null,
});

const shift = (id: number, overrides: Partial<RosterShift> = {}): RosterShift => ({
    id,
    time_display: `Shift ${id}`,
    uses_stations: false,
    station_options: [],
    troopers: [],
    guests: [],
    ...overrides,
});

const roster = (overrides: Partial<EventRoster> = {}): EventRoster => ({
    is_manual_selection: false,
    has_station_shifts: false,
    requires_costume: false,
    can_manage: true,
    status_options: [],
    guest_status_options: [],
    shifts: [shift(1, { troopers: [trooper(7, 'TK-7')] })],
    ...overrides,
});

const show = (data: EventRoster) => render(RosterTab, { event_id: 3, roster: data });

const headers = () => screen.getAllByRole('columnheader').map((th) => th.textContent?.trim());

describe('RosterTab', () => {
    beforeEach(() => {
        router.post.mockClear();
    });

    it('lists a single shift open, with a way to add troopers', () => {
        show(roster());

        expect(screen.getByText('Changes save as you make them.')).toBeTruthy();
        expect(screen.getByText('Shift 1')).toBeTruthy();
        expect(screen.getByRole('button', { name: 'Remove TK-7' })).toBeTruthy();
        expect(screen.getByText('Add a trooper to Shift 1')).toBeTruthy();
        expect(headers()).toEqual(['Trooper Name', 'Status', 'Credited Org', 'Actions']);
    });

    it('shows only the roster to someone who cannot change it', () => {
        show(roster({ can_manage: false }));

        expect(screen.getByText('Only Command Staff for the hosting organization can change the roster.')).toBeTruthy();
        expect(screen.queryByText(/Add a trooper to/)).toBeNull();
    });

    it('adds the costume, station and approval columns the event needs', () => {
        const { container } = show(roster({ is_manual_selection: true, has_station_shifts: true, requires_costume: true }));

        expect(screen.getByText(/Manual Selection Event/)).toBeTruthy();
        expect(headers()).toEqual([
            'Trooper Name', 'Costume', 'Status', 'Station', 'Credited Org', 'Approved By', 'Approved At', 'Actions',
        ]);
        expect(container.querySelector('tr.table-active td')?.getAttribute('colspan')).toBe('8');
    });

    it('folds each shift away when there are several', async () => {
        show(roster({
            shifts: [shift(1, { troopers: [trooper(7, 'TK-7')] }), shift(2)],
        }));
        const first = screen.getByRole('button', { name: 'Shift 1' });

        expect(first.getAttribute('aria-expanded')).toBe('false');
        expect(screen.queryByText('TK-7')).toBeNull();

        await fireEvent.click(first);

        expect(first.getAttribute('aria-expanded')).toBe('true');
        expect(screen.getByRole('button', { name: 'Remove TK-7' })).toBeTruthy();
        expect(screen.queryByText('No troopers assigned to this shift.')).toBeNull();

        await fireEvent.click(screen.getByRole('button', { name: 'Shift 2' }));
        expect(screen.getByText('No troopers assigned to this shift.')).toBeTruthy();

        await fireEvent.click(first);
        expect(screen.queryByText('TK-7')).toBeNull();
    });

    it('lists guests under their own heading', () => {
        show(roster({
            shifts: [shift(1, {
                guests: [{ id: 4, name: 'Leia', added_by: null, status: 'going', approved_by: null, approved_at: null }],
            })],
        }));

        expect(screen.getByText('Guests')).toBeTruthy();
        expect(screen.getByText('Leia')).toBeTruthy();
    });

    it('removes a trooper after asking', async () => {
        show(roster());

        await fireEvent.click(screen.getByRole('button', { name: 'Remove TK-7' }));
        await fireEvent.click(within(question('Remove TK-7 from the roster?')).getByRole('button', { name: 'Remove', hidden: true }));

        expect(router.post).toHaveBeenCalledWith(
            '/admin.events.troopers.destroy?event=3&event_trooper=7',
            {},
            expect.objectContaining({ only: ['flash', 'results'] }),
        );
    });

    it('keeps the trooper when the question is cancelled', async () => {
        show(roster());

        await fireEvent.click(screen.getByRole('button', { name: 'Remove TK-7' }));
        await fireEvent.click(within(question('Remove TK-7 from the roster?')).getByRole('button', { name: 'Cancel', hidden: true }));

        expect(router.post).not.toHaveBeenCalled();
    });
});

/** The confirmation modal asking `text`; Bootstrap keeps it aria-hidden while it fades in. */
function question(text: string): HTMLElement {
    return screen.getByText(text).closest('.modal') as HTMLElement;
}
