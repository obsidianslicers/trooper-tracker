// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() } }));
vi.mock('$lib/components/TrooperPicker.svelte', async () => ({
    default: (await import('./stubs/TrooperPickerStub.svelte')).default,
}));

import ShiftLinks from '../../../../../resources/svelte/pages/events/components/display/ShiftLinks.svelte';
import type { DisplayShift, FriendForm } from '../../../../../resources/svelte/pages/events/models/display-types';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';

let vm: EventDisplayViewModel;
let send: ReturnType<typeof vi.spyOn>;

const shift = (links: Partial<DisplayShift['links']> = {}): DisplayShift => ({
    id: 3,
    label: 'Shift 3',
    is_open: true,
    is_mine: true,
    status_label: null,
    fullness: null,
    stations: [],
    same_day: null,
    going: [],
    stand_by: [],
    cancelled: [],
    guests: [],
    sign_up: null,
    links: {
        friend_form_url: '/events/3/friend',
        can_add_friend: false,
        can_add_guest: false,
        guest_url: '/events/3/guests',
        signup_url: '/events/3/friend-sign-up',
        calendar: null,
        csv_url: null,
        ...links,
    },
});

const friendForm = (overrides: Partial<FriendForm> = {}): FriendForm => ({
    trooper: { id: 9, name: 'TK-9' },
    organizations: [],
    stations: [],
    requires_costume: true,
    costumes: [{ value: '5', label: 'Clone Trooper' }],
    default_costume: '',
    ...overrides,
});

const show = (links: Partial<DisplayShift['links']> = {}) => render(ShiftLinks, { vm, shift: shift(links) });

describe('ShiftLinks', () => {
    beforeEach(() => {
        vm = new EventDisplayViewModel([]);
        send = vi.spyOn(vm, 'send').mockImplementation(() => {});
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('shows nothing when the shift has no extra links', () => {
        const { container } = show();

        expect(container.textContent?.trim()).toBe('');
    });

    it('offers the calendars and the CSV', () => {
        show({
            calendar: { google: 'https://g.example', outlook: 'https://o.example', yahoo: 'https://y.example', ics: '/e.ics' },
            csv_url: '/events/3/csv',
        });

        expect(screen.getByRole('link', { name: 'Google Calendar' }).getAttribute('href')).toBe('https://g.example');
        expect(screen.getByRole('link', { name: 'Apple Calendar or other (.ics file)' }).getAttribute('href')).toBe('/e.ics');
        expect(screen.getByRole('link', { name: 'Download this shift as CSV' }).getAttribute('href')).toBe('/events/3/csv');
    });

    it('adds a guest by name', async () => {
        show({ can_add_guest: true });

        await fireEvent.click(screen.getByRole('button', { name: 'Add a guest' }));
        const name = screen.getByLabelText("Guest's name");
        const confirm = screen.getByRole('button', { name: 'Confirm' }) as HTMLButtonElement;

        expect(document.activeElement).toBe(name);
        expect(confirm.disabled).toBe(true);

        await fireEvent.input(name, { target: { value: 'Leia' } });
        await fireEvent.click(confirm);

        const [url, data, options] = send.mock.calls[0];
        expect([url, data]).toEqual(['/events/3/guests', { guest_names: 'Leia' }]);
        expect(options.announce).toEqual({ name: 'shift_signed_up', properties: { kind: 'guest' } });

        options.onSuccess();
        await vi.waitFor(() => expect(screen.queryByLabelText("Guest's name")).toBeNull());
    });

    it('closes the guest form with Never mind', async () => {
        show({ can_add_guest: true });

        await fireEvent.click(screen.getByRole('button', { name: 'Add a guest' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Never mind' }));

        expect(screen.queryByLabelText("Guest's name")).toBeNull();
    });

    it('signs up a picked friend once their costume is chosen', async () => {
        const fetch = vi.fn(async () => ({ ok: true, json: async () => friendForm() }));
        vi.stubGlobal('fetch', fetch);
        show({ can_add_friend: true });

        await fireEvent.click(screen.getByRole('button', { name: 'Add a friend' }));
        await screen.findByText('Sign up TK-9');

        expect(fetch).toHaveBeenCalledWith('/events/3/friend?trooper_id=9', expect.any(Object));
        expect(screen.queryByRole('button', { name: 'Add a friend' })).toBeNull();
        expect(screen.getByText('Pick their costume, then press Confirm.')).toBeTruthy();

        await fireEvent.change(screen.getByLabelText('Costume'), { target: { value: '5' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Confirm' }));

        const [url, data, options] = send.mock.calls[0];
        expect(url).toBe('/events/3/friend-sign-up');
        expect(data).toMatchObject({ trooper_id: 9, costume_id: '5' });
        expect(options.announce).toEqual({ name: 'shift_signed_up', properties: { kind: 'friend' } });

        options.onSuccess();
        await vi.waitFor(() => expect(screen.getByRole('button', { name: 'Add a friend' })).toBeTruthy());
    });

    it('says when a friend cannot be loaded', async () => {
        vi.stubGlobal('fetch', vi.fn(async () => ({ ok: false, status: 500 })));
        show({ can_add_friend: true });

        await fireEvent.click(screen.getByRole('button', { name: 'Add a friend' }));

        expect(await screen.findByText("Unable to load that trooper's choices right now.")).toBeTruthy();
    });

    it('drops a picked friend with Never mind', async () => {
        vi.stubGlobal('fetch', vi.fn(async () => ({ ok: true, json: async () => friendForm() })));
        show({ can_add_friend: true });

        await fireEvent.click(screen.getByRole('button', { name: 'Add a friend' }));
        await screen.findByText('Sign up TK-9');
        await fireEvent.click(screen.getByRole('button', { name: 'Never mind' }));

        expect(screen.queryByText('Sign up TK-9')).toBeNull();
        expect(send).not.toHaveBeenCalled();
    });
});
