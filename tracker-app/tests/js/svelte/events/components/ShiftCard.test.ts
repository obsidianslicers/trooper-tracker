// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn(), get: vi.fn() } }));

import ShiftCard from '../../../../../resources/svelte/pages/events/components/display/ShiftCard.svelte';
import type { DisplayShift } from '../../../../../resources/svelte/pages/events/models/display-types';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';
import { guestRow, shift, signUpForm, status, trooperRow } from './display-fixtures';

const show = (card: DisplayShift, others: DisplayShift[] = []) => {
    const vm = new EventDisplayViewModel([card, ...others]);
    render(ShiftCard, { vm, shift: card });

    return vm;
};

describe('ShiftCard', () => {
    it('opens and closes from its header, by click or keyboard', async () => {
        show(shift(1, { going: [trooperRow(7)] }), [shift(2)]);
        const header = screen.getByRole('button', { name: /Shift 1/ });

        expect(header.getAttribute('aria-expanded')).toBe('false');
        expect(screen.queryByText('TK-7')).toBeNull();

        await fireEvent.click(header);
        expect(screen.getByText('TK-7')).toBeTruthy();

        await fireEvent.keyDown(header, { key: 'Enter' });
        expect(header.getAttribute('aria-expanded')).toBe('false');

        await fireEvent.keyDown(header, { key: ' ' });
        expect(header.getAttribute('aria-expanded')).toBe('true');

        await fireEvent.keyDown(header, { key: 'Tab' });
        expect(header.getAttribute('aria-expanded')).toBe('true');
    });

    it('lists going, stand-by, guests and cancelled under their own headings', () => {
        show(shift(1, {
            going: [trooperRow(7)],
            stand_by: [trooperRow(8, { status: status('standby', 'Stand-by') })],
            guests: [guestRow(4, { name: 'Leia' })],
            cancelled: [trooperRow(9, { status: status('cancelled', 'Cancelled') })],
        }));

        for (const text of ['TK-7', 'TK-8', 'TK-9', 'Leia', 'Stand-by, in sign-up order', 'Guests', 'Cancelled']) {
            expect(screen.getByText(text)).toBeTruthy();
        }
    });

    it('leaves out empty sections', () => {
        show(shift(1, { going: [trooperRow(7)] }));

        expect(screen.queryByText('Stand-by, in sign-up order')).toBeNull();
        expect(screen.queryByText('Guests')).toBeNull();
        expect(screen.queryByText('Cancelled')).toBeNull();
    });

    it('offers Sign Up at the end of the roster', () => {
        show(shift(1, { sign_up: signUpForm() }));

        expect(screen.getAllByRole('button', { name: 'Sign Up' })).toHaveLength(1);
    });

    it('also offers Sign Up above a long roster, which goes to the one at the end', async () => {
        const going = [1, 2, 3, 4, 5, 6, 7].map((id) => trooperRow(id));
        const vm = show(shift(1, { going, sign_up: signUpForm({ is_full: true }) }));
        Element.prototype.scrollIntoView = vi.fn();

        const [jump] = screen.getAllByRole('button', { name: 'Join stand-by' });
        await fireEvent.click(jump);

        expect(screen.getAllByRole('button', { name: 'Join stand-by' })).toHaveLength(2);
        await vi.waitFor(() => expect(vm.sign_up_requested).toBeNull());
    });

    it('points to the mission brief before sign-ups open', () => {
        show(shift(1, { sign_up: { needs_mission_brief: true } }));

        expect(screen.getByText('Review and acknowledge the mission brief above to enable sign-ups.')).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Sign Up' })).toBeNull();
    });

    it('shows progress while the shift is saving', async () => {
        const vm = show(shift(1));

        expect(screen.queryByRole('progressbar')).toBeNull();

        vm.busy_shift = 1;
        await vi.waitFor(() => expect(screen.getByRole('progressbar', { name: 'Saving...' })).toBeTruthy());
    });
});
