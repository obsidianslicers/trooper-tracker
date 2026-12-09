import { beforeEach, describe, expect, it, vi } from 'vitest';

const { form, router } = vi.hoisted(() => ({
    form: {
        event_id: null as number | null,
        event_shift_id: null as number | null,
        costume_id: null as number | null,
        organization_ids: [] as number[],
        details: '',
        errors: {},
        post: vi.fn(),
    },
    router: { get: vi.fn() },
}));

vi.mock('@inertiajs/svelte', () => ({
    router,
    useForm: (data: Record<string, unknown>) => Object.assign(form, data),
}));
vi.mock('ziggy-js', () => ({ route: (name: string) => `/${name}` }));

import { RequestCreditViewModel } from '../../../../../resources/svelte/pages/events/models/vms/RequestCreditViewModel.svelte';
import type {
    CorrectionEvent,
    RequestCreditPageData,
} from '../../../../../resources/svelte/pages/events/models/correction-types';

const hoth: CorrectionEvent = {
    id: 12,
    name: 'Hoth Day Parade',
    date: 'Nov 1, 2026',
    venue: 'Echo Base',
    shifts: [{ id: 120, label: '10:00 AM' }, { id: 121, label: '2:00 PM' }],
    can_request: true,
};

const credit_options = {
    costumes: [
        { id: 5, name: 'Clone Trooper', club_ids: [1] },
        { id: 6, name: 'Rebel Pilot', club_ids: [2, 3] },
    ],
    clubs: [{ id: 1, name: '501st' }, { id: 2, name: 'Rebel Legion' }, { id: 3, name: 'Mando Mercs' }],
    no_costume_club_ids: [1, 2],
};

const pageData = (overrides: Partial<RequestCreditPageData> = {}): RequestCreditPageData => ({
    date: null,
    search: null,
    searched: false,
    events: [],
    event: null,
    credit_options: null,
    no_match_html: '',
    ...overrides,
});

/** The page props as Inertia would swap them after a visit. */
const pageWith = (data: RequestCreditPageData) => {
    const page = { props: data };

    return { page, subject: new RequestCreditViewModel(() => page.props) };
};

describe('RequestCreditViewModel', () => {
    beforeEach(() => {
        router.get.mockClear();
        form.post.mockClear();
    });

    it('starts from the search the page was opened with', () => {
        const { subject } = pageWith(pageData({ date: '2026-11-01', search: 'hoth' }));

        expect(subject.date).toBe('2026-11-01');
        expect(subject.search).toBe('hoth');
        expect(subject.event).toBeNull();
        expect(subject.clubs).toEqual([]);
        expect(form).toMatchObject({ event_id: null, event_shift_id: null, organization_ids: [] });
    });

    it('starts the form on the first shift and the clubs a no-costume troop can credit', () => {
        pageWith(pageData({ event: hoth, credit_options }));

        expect(form).toMatchObject({
            event_id: 12,
            event_shift_id: 120,
            costume_id: null,
            organization_ids: [1, 2],
            details: '',
        });
    });

    it('searches by date and trimmed title', () => {
        const { subject } = pageWith(pageData());
        const event = { preventDefault: vi.fn() } as unknown as Event;
        subject.date = '2026-11-01';
        subject.search = '  hoth ';

        subject.lookup(event);

        expect(event.preventDefault).toHaveBeenCalled();
        expect(router.get).toHaveBeenCalledWith(
            '/events.troop-correction-form',
            { date: '2026-11-01', search: 'hoth' },
            expect.objectContaining({ preserveState: true }),
        );
    });

    it('searches with neither date nor title', () => {
        pageWith(pageData()).subject.lookup({ preventDefault: vi.fn() } as unknown as Event);

        expect(router.get.mock.calls[0][1]).toEqual({});
    });

    it('picks an event, keeping the search, and fills the form from it', () => {
        const { page, subject } = pageWith(pageData({ search: 'hoth' }));

        subject.pick(12);

        expect(router.get.mock.calls[0][1]).toEqual({ event_id: 12, search: 'hoth' });

        page.props = pageData({ search: 'hoth', event: hoth, credit_options });
        router.get.mock.calls[0][2].onSuccess();

        expect(form).toMatchObject({ event_id: 12, event_shift_id: 120, organization_ids: [1, 2] });
    });

    it('goes back to the search and empties the form', () => {
        const { page, subject } = pageWith(pageData({ event: hoth, credit_options }));

        subject.clearEvent();

        expect(router.get.mock.calls[0][1]).toEqual({});

        page.props = pageData();
        router.get.mock.calls[0][2].onSuccess();

        expect(form).toMatchObject({ event_id: null, event_shift_id: null, organization_ids: [] });
    });

    it('offers the clubs the picked costume can credit and checks them all', () => {
        const { subject } = pageWith(pageData({ event: hoth, credit_options }));

        expect(subject.clubs.map((c) => c.id)).toEqual([1, 2]);

        form.costume_id = 6;
        subject.costumeChanged();

        expect(subject.clubs.map((c) => c.id)).toEqual([2, 3]);
        expect(form.organization_ids).toEqual([2, 3]);

        form.costume_id = 99;
        subject.costumeChanged();

        expect(subject.clubs).toEqual([]);
    });

    it('checks and unchecks clubs', () => {
        const { subject } = pageWith(pageData({ event: hoth, credit_options }));

        subject.toggleClub(1, false);
        expect(form.organization_ids).toEqual([2]);

        subject.toggleClub(3, true);
        subject.toggleClub(3, true);
        expect(form.organization_ids).toEqual([2, 3]);
    });

    it('sends the request', () => {
        const { subject } = pageWith(pageData({ event: hoth, credit_options }));
        const event = { preventDefault: vi.fn() } as unknown as Event;

        subject.submit(event);

        expect(event.preventDefault).toHaveBeenCalled();
        expect(form.post).toHaveBeenCalledWith('/events.request-troop-correction', { preserveScroll: true });
    });
});
