// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() } }));

import RowStatus from '../../../../../resources/svelte/pages/events/components/display/RowStatus.svelte';
import type { TrooperRow } from '../../../../../resources/svelte/pages/events/models/display-types';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';
import { status, trooperRow } from './display-fixtures';

let vm: EventDisplayViewModel;
let send: ReturnType<typeof vi.spyOn>;

const show = (row: TrooperRow, is_open = true) => render(RowStatus, { vm, row, shift_id: 3, is_open });

describe('RowStatus', () => {
    beforeEach(() => {
        vm = new EventDisplayViewModel([]);
        send = vi.spyOn(vm, 'send').mockImplementation(() => {});
    });

    it('lets a moderator approve or reject a manual-selection sign-up', async () => {
        show(trooperRow(7, {}, { approve: true, reject: true }));

        await fireEvent.click(screen.getByRole('button', { name: 'Approve' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Reject' }));

        expect(send.mock.calls.map(([url, data]) => [url, data])).toEqual([
            ['/events/update/7/trooper', { status: 'going' }],
            ['/events/update/7/trooper', { status: 'standby' }],
        ]);
    });

    it('says a costume is needed before the sign-up can be approved', () => {
        show(trooperRow(7, {}, { needs_costume_to_approve: status('pending', 'Pending') }));

        expect(screen.getByText('Pending')).toBeTruthy();
        expect(screen.getByText(/Select a costume, or mark attending without one/)).toBeTruthy();
        expect(screen.queryByRole('button')).toBeNull();
    });

    it.each([
        ['reinstate', { reinstate: 1 }],
        ['going', { status: 'going' }],
    ] as const)('signs up again (%s)', async (mode, data) => {
        show(trooperRow(7, { status: status('cancelled', 'Cancelled') }, { sign_up_again: mode }));

        await fireEvent.click(screen.getByRole('button', { name: 'Sign up again' }));

        expect(send).toHaveBeenCalledWith('/events/update/7/trooper', data, {
            shift_id: 3,
            busy: 'sign-up-again-7',
        });
    });

    it('asks before signing up again over another sign-up', async () => {
        show(trooperRow(7, {}, { sign_up_again: 'going', overlap_warning: 'You are on Shift 2 then.' }));

        await fireEvent.click(screen.getByRole('button', { name: 'Sign up again' }));

        expect(send).not.toHaveBeenCalled();
        expect(vm.confirmation?.message).toBe('You are on Shift 2 then.');

        vm.runConfirmation();

        expect(send).toHaveBeenCalledTimes(1);
    });

    it('records whether the trooper made it, once', async () => {
        show(trooperRow(7, {}, { attendance: { url: '/attendance/7', answer: 'attended' } }));
        const made_it = screen.getByRole('button', { name: 'Made It' });
        const missed_it = screen.getByRole('button', { name: 'Missed It' });

        expect(made_it.getAttribute('aria-pressed')).toBe('true');
        expect(missed_it.getAttribute('aria-pressed')).toBe('false');

        await fireEvent.click(made_it);
        await fireEvent.click(missed_it);

        expect(send).toHaveBeenCalledTimes(1);
        expect(send).toHaveBeenCalledWith('/attendance/7', { status: 'unabletoattend' }, {
            shift_id: 3,
            busy: 'attendance-7',
            announce: {
                name: 'attendance_confirmed',
                properties: { status: 'unabletoattend', source: 'event_page' },
            },
        });
    });

    it('shows the status, with a hint while it is pending', () => {
        show(trooperRow(7, { status: status('pending', 'Pending'), approved_by: 'Approved by TK-1' }));

        expect(screen.getByText('Pending')).toBeTruthy();
        expect(screen.getByText(/Select a costume, or mark attending without one/)).toBeTruthy();
        expect(screen.getByText('Approved by TK-1')).toBeTruthy();
    });

    it('leaves out the status word on a cancelled row of an open shift', () => {
        show(trooperRow(7, { status: status('cancelled', 'Cancelled') }));

        expect(screen.queryByText('Cancelled')).toBeNull();
    });

    it('shows cancelled once the shift is closed', () => {
        show(trooperRow(7, { status: status('cancelled', 'Cancelled') }), false);

        expect(screen.getByText('Cancelled')).toBeTruthy();
    });
});
