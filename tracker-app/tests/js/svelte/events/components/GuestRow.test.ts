// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() } }));

import GuestRowView from '../../../../../resources/svelte/pages/events/components/display/GuestRow.svelte';
import type { GuestRow } from '../../../../../resources/svelte/pages/events/models/display-types';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';
import { guestRow, status } from './display-fixtures';

let vm: EventDisplayViewModel;
let send: ReturnType<typeof vi.spyOn>;

const show = (guest: GuestRow) => render(GuestRowView, { vm, guest, shift_id: 3 });

describe('GuestRow', () => {
    beforeEach(() => {
        vm = new EventDisplayViewModel([]);
        send = vi.spyOn(vm, 'send').mockImplementation(() => {});
    });

    it('names the guest, who added them and their status', () => {
        show(guestRow(4, { name: 'Leia', added_by: 'TK-1138', approved_by: 'Approved by EvCo' }));

        expect(screen.getByText('Leia')).toBeTruthy();
        expect(screen.getByText('Added by TK-1138')).toBeTruthy();
        expect(screen.getByText('Going')).toBeTruthy();
        expect(screen.getByText('Approved by EvCo')).toBeTruthy();
        expect(screen.queryByRole('button')).toBeNull();
    });

    it('lets a moderator approve a guest', async () => {
        show(guestRow(4, { approve: true, reject: true }));

        expect(screen.queryByRole('button', { name: 'Reject' })).toBeNull();
        await fireEvent.click(screen.getByRole('button', { name: 'Approve' }));

        expect(send).toHaveBeenCalledWith('/events/update/4/guest', { status: 'going' }, {
            shift_id: 3,
            busy: undefined,
        });
    });

    it('lets a moderator reject a guest', async () => {
        show(guestRow(4, { reject: true }));

        await fireEvent.click(screen.getByRole('button', { name: 'Reject' }));

        expect(send).toHaveBeenCalledWith('/events/update/4/guest', { status: 'standby' }, expect.anything());
    });

    it('signs a cancelled guest up again', async () => {
        show(guestRow(4, { status: status('cancelled', 'Cancelled'), sign_up_again: 'going' }));

        expect(screen.getByText('Cancelled')).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Sign up again' }));

        expect(send).toHaveBeenCalledWith('/events/update/4/guest', { status: 'going' }, {
            shift_id: 3,
            busy: 'guest-sign-up-again-4',
        });
    });

    it('cancels a guest from Edit, after asking', async () => {
        show(guestRow(4, { can_cancel: true }));
        const edit = screen.getByRole('button', { name: 'Edit' });

        expect(edit.getAttribute('aria-expanded')).toBe('false');
        await fireEvent.click(edit);

        expect(screen.getByRole('button', { name: 'Done' }).getAttribute('aria-expanded')).toBe('true');
        await fireEvent.click(screen.getByRole('button', { name: 'Cancel their sign-up' }));

        expect(send).not.toHaveBeenCalled();
        expect(vm.confirmation).toMatchObject({
            message: 'Cancel their sign-up for this shift?',
            danger: true,
        });

        vm.runConfirmation();

        expect(send).toHaveBeenCalledWith('/events/update/4/guest', { status: 'cancelled' }, {
            shift_id: 3,
            busy: 'guest-cancel-4',
        });
    });
});
