// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() } }));

import MySignUpSummary from '../../../../../resources/svelte/pages/events/components/display/MySignUpSummary.svelte';
import type { MySignUp, MySignUps } from '../../../../../resources/svelte/pages/events/models/display-types';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';
import { status } from './display-fixtures';

let vm: EventDisplayViewModel;

const signUp = (id: number, overrides: Partial<MySignUp> = {}): MySignUp => ({
    id,
    shift_id: 1,
    time: null,
    status: status('going', 'Going'),
    is_active: true,
    costume: 'Clone Trooper',
    is_without_costume: false,
    is_handler: false,
    requires_costume: true,
    backup: null,
    can_change: false,
    ...overrides,
});

const summary = (overrides: Partial<MySignUps> = {}): MySignUps => ({
    has_open_shift: true,
    open_shift_ids: [1],
    sign_ups: [],
    request_credit_url: null,
    ...overrides,
});

const show = (data: MySignUps) => render(MySignUpSummary, { vm, summary: data });

describe('MySignUpSummary', () => {
    beforeEach(() => {
        vm = new EventDisplayViewModel([]);
    });

    it('invites the viewer to sign up when they are not on the roster', async () => {
        const go = vi.spyOn(vm, 'goToSignUp').mockResolvedValue();
        show(summary({ open_shift_ids: [1, 2] }));

        expect(screen.getByText("You're not signed up for this event yet.")).toBeTruthy();
        expect(screen.getByText('Not signed up')).toBeTruthy();

        const [card_link, bar_link] = screen.getAllByRole('link', { name: 'Sign up' });
        await fireEvent.click(card_link);
        await fireEvent.click(bar_link);

        expect(go).toHaveBeenCalledTimes(2);
        expect(go).toHaveBeenCalledWith([1, 2]);
    });

    it('shows nothing when there is nothing to sign up for or show', () => {
        const { container } = show(summary({ has_open_shift: false, open_shift_ids: [] }));

        expect(container.textContent?.trim()).toBe('');
    });

    it.each([
        ['the costume', { costume: 'Clone Trooper' }, 'Clone Trooper'],
        ['attending without one', { costume: null, is_without_costume: true }, 'Attending without a costume'],
        ['a handler', { costume: null, is_handler: true }, 'Handler'],
        ['none picked yet', { costume: null }, 'No costume picked yet'],
        ['an event without costumes', { requires_costume: false }, 'No costume needed for this event'],
    ] as const)('says what they wear: %s', (_, overrides, text) => {
        show(summary({ sign_ups: [signUp(7, overrides)] }));

        expect(screen.getByText(text)).toBeTruthy();
    });

    it('lists each shift with its time, backup costume and a Change link', async () => {
        const edit = vi.spyOn(vm, 'editSignUp').mockResolvedValue();
        show(summary({
            sign_ups: [
                signUp(7, { time: '10:00 AM', backup: 'Sandtrooper', can_change: true }),
                signUp(8, { time: '2:00 PM', shift_id: 2 }),
            ],
        }));

        expect(screen.getByText('10:00 AM')).toBeTruthy();
        expect(screen.getByText('2:00 PM')).toBeTruthy();
        expect(screen.getByText('Backup: Sandtrooper')).toBeTruthy();
        expect(screen.getAllByRole('link', { name: 'Change' })).toHaveLength(1);

        await fireEvent.click(screen.getByRole('link', { name: 'Change' }));

        expect(edit).toHaveBeenCalledWith(7, 1);
    });

    it('sums up the active sign-ups in the phone bar', async () => {
        const edit = vi.spyOn(vm, 'editSignUp').mockResolvedValue();
        show(summary({
            sign_ups: [
                signUp(6, { is_active: false, status: status('cancelled', 'Cancelled') }),
                signUp(7, { shift_id: 2 }),
                signUp(8, { shift_id: 3 }),
            ],
        }));

        expect(screen.getByText('+ 1 more shift')).toBeTruthy();

        await fireEvent.click(screen.getByRole('link', { name: 'Your sign-up' }));

        expect(edit).toHaveBeenCalledWith(7, 2);
    });

    it('says not signed up in the phone bar when every sign-up is cancelled', () => {
        show(summary({ sign_ups: [signUp(6, { is_active: false })] }));

        expect(screen.getByText('Not signed up')).toBeTruthy();
        expect(screen.queryByRole('link', { name: 'Your sign-up' })).toBeNull();
    });

    it('offers to request credit after an event the viewer never signed up for', () => {
        show(summary({ has_open_shift: false, request_credit_url: '/events/1/request-credit' }));

        expect(screen.getByRole('link', { name: 'I was here, request credit' }).getAttribute('href')).toBe(
            '/events/1/request-credit',
        );
    });
});
