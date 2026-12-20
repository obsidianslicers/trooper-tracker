// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { router, page, post, form } = vi.hoisted(() => ({
    router: { get: vi.fn() },
    page: { props: {} as Record<string, unknown> },
    post: vi.fn(),
    form: { current: null as unknown },
}));

vi.mock('@inertiajs/svelte', async () => {
    const { proxyState } = await import('../account/onboarding/proxy-state.svelte');

    return {
        router,
        usePage: () => page,
        useForm: (data: Record<string, unknown>) => {
            form.current = proxyState({ ...data, errors: {}, processing: false, isDirty: false, post });
            return form.current;
        },
    };
});
vi.mock('ziggy-js', () => ({ route: (name: string) => `/${name}` }));

import RequestCredit from '../../../../resources/svelte/pages/events/RequestCredit.svelte';
import type {
    CorrectionEvent,
    RequestCreditPageData,
} from '../../../../resources/svelte/pages/events/models/correction-types';

const hoth = (overrides: Partial<CorrectionEvent> = {}): CorrectionEvent => ({
    id: 12,
    name: 'Hoth Day Parade',
    date: 'Nov 1, 2026',
    venue: 'Echo Base',
    shifts: [{ id: 120, label: '10:00 AM' }],
    can_request: true,
    ...overrides,
});

const credit_options = {
    costumes: [
        { id: 5, name: 'Clone Trooper', club_ids: [1] },
        { id: 6, name: 'Rebel Pilot', club_ids: [2, 3] },
    ],
    clubs: [{ id: 1, name: '501st' }, { id: 2, name: 'Rebel Legion' }, { id: 3, name: 'Mando Mercs' }],
    no_costume_club_ids: [1, 2],
};

const show = (overrides: Partial<RequestCreditPageData> = {}) => {
    page.props = {
        date: null,
        search: null,
        searched: false,
        events: [],
        event: null,
        credit_options: null,
        no_match_html: '',
        ...overrides,
    } satisfies RequestCreditPageData;

    return render(RequestCredit);
};

describe('RequestCredit', () => {
    beforeEach(() => {
        router.get.mockClear();
        post.mockClear();
    });

    it('starts with the search', async () => {
        const { container } = show();

        expect(screen.getByText(/Trooped an event but never signed up for it/)).toBeTruthy();
        expect(screen.queryByText('Pick your event:')).toBeNull();

        await fireEvent.input(screen.getByLabelText('Or search by title or venue'), { target: { value: 'hoth' } });
        await fireEvent.submit(container.querySelector('form')!);

        expect(router.get).toHaveBeenCalledWith('/events.troop-correction-form', { search: 'hoth' }, expect.any(Object));
    });

    it('lists the matches and picks one', async () => {
        show({
            searched: true,
            events: [hoth(), hoth({ id: 13, name: 'Endor Run', venue: null, can_request: false })],
        });

        expect(screen.getByText('Pick your event:')).toBeTruthy();
        const endor = screen.getByRole('button', { name: /Endor Run/ }) as HTMLButtonElement;
        expect(endor.disabled).toBe(true);
        expect(endor.textContent).toContain('You already have credit or a request waiting for this event.');

        await fireEvent.click(screen.getByRole('button', { name: /Hoth Day Parade/ }));

        expect(router.get.mock.calls[0][1]).toEqual({ event_id: 12 });
    });

    it('says when nothing matches and who to ask', () => {
        show({ searched: true });

        expect(screen.getByText('No completed events match.')).toBeTruthy();
        expect(screen.getByText("Can't find your troop? Contact command staff.")).toBeTruthy();
    });

    it('shows what a plugin adds when nothing matches', () => {
        show({ searched: true, no_match_html: '<p>Ask in the forum thread.</p>' });

        expect(screen.getByText('Ask in the forum thread.')).toBeTruthy();
        expect(screen.queryByText("Can't find your troop? Contact command staff.")).toBeNull();
    });

    it('goes back to the search from a picked event', async () => {
        show({ event: hoth(), credit_options });

        expect(screen.getByText('Hoth Day Parade')).toBeTruthy();
        expect(screen.getByText(/Echo Base/)).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Pick a different event' }));

        expect(router.get.mock.calls[0][1]).toEqual({});
    });

    it('says when the trooper already has credit or a request', () => {
        show({ event: hoth({ can_request: false }), credit_options });

        const notice = screen.getByText('You already have credit or a request waiting for this event.');
        expect(notice.classList.contains('alert-info')).toBe(true);
        expect(screen.queryByRole('button', { name: 'Request credit' })).toBeNull();
    });

    it('asks for the shift only when there are several', () => {
        show({ event: hoth(), credit_options });
        expect(screen.queryByLabelText('Shift')).toBeNull();
    });

    it('asks which shift on an event with several', () => {
        show({ event: hoth({ shifts: [{ id: 120, label: '10:00 AM' }, { id: 121, label: '2:00 PM' }] }), credit_options });

        expect(screen.getByLabelText('Shift')).toBeTruthy();
    });

    it('offers the clubs the chosen costume can credit', async () => {
        show({ event: hoth(), credit_options });

        expect(screen.getByRole('group', { name: 'Which clubs should get credit?' })).toBeTruthy();
        expect((screen.getByLabelText('501st') as HTMLInputElement).checked).toBe(true);
        expect((screen.getByLabelText('Rebel Legion') as HTMLInputElement).checked).toBe(true);

        await fireEvent.change(screen.getByLabelText('Costume'), { target: { value: '6' } });

        expect(screen.queryByLabelText('501st')).toBeNull();
        expect((screen.getByLabelText('Mando Mercs') as HTMLInputElement).checked).toBe(true);

        await fireEvent.click(screen.getByLabelText('Mando Mercs'));

        expect((form.current as { organization_ids: number[] }).organization_ids).toEqual([2]);
    });

    it('needs no club question when the costume credits a single club', async () => {
        show({ event: hoth(), credit_options });

        await fireEvent.change(screen.getByLabelText('Costume'), { target: { value: '5' } });

        expect(screen.queryByRole('group', { name: 'Which clubs should get credit?' })).toBeNull();
    });

    it('sends the details and shows what the server rejected', async () => {
        const { container } = show({ event: hoth(), credit_options });
        const details = screen.getByLabelText('Mention any details about the event that prove you attended.');

        await fireEvent.input(details, { target: { value: 'I held the door.' } });
        await fireEvent.submit(container.querySelector('form')!);

        expect(post).toHaveBeenCalledWith('/events.request-troop-correction', { preserveScroll: true });
        expect((form.current as { details: string }).details).toBe('I held the door.');

        (form.current as { errors: Record<string, string> }).errors = {
            details: 'Tell us more.',
            organization_ids: 'Pick a club.',
        };

        expect(await screen.findByText('Tell us more.')).toBeTruthy();
        expect(screen.getByText('Pick a club.')).toBeTruthy();
        expect(details.classList.contains('is-invalid')).toBe(true);
    });
});
