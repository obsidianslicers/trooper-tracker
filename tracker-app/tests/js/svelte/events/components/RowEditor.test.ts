// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() } }));

import RowEditor from '../../../../../resources/svelte/pages/events/components/display/RowEditor.svelte';
import type { RowEditor as Editor, TrooperRow } from '../../../../../resources/svelte/pages/events/models/display-types';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';

const editor = (overrides: Partial<Editor> = {}): Editor => ({
    stations: null,
    organizations: null,
    costumes: null,
    requires_costume: true,
    plans: { value: 'going', options: [{ value: 'going', label: 'Going' }, { value: 'tentative', label: 'Tentative' }] },
    can_cancel: true,
    cancel_confirm: 'Cancel your sign-up for this shift?',
    ...overrides,
});

const row = { id: 7, is_mine: true, actions: { update_url: '/events/update/7/trooper' } } as unknown as TrooperRow;

const show = (overrides: Partial<Editor>, vm = new EventDisplayViewModel([])) => render(RowEditor, {
    vm,
    row,
    editor: editor(overrides),
    shift_id: 1,
    has_picker_beside: false,
});

describe('RowEditor', () => {
    it('says no costume is needed when the event needs none', () => {
        show({ requires_costume: false });

        expect(screen.getByText('No costume needed for this event')).toBeTruthy();
    });

    it('says nothing about costumes when the viewer just may not change one', () => {
        show({ requires_costume: true, costumes: null });

        expect(screen.queryByText('No costume needed for this event')).toBeNull();
    });

    it('offers the costume picker when there is one', () => {
        show({ costumes: { value: '5', backup_value: '', options: [{ value: '5', label: 'Clone Trooper' }] } });

        expect(screen.getByLabelText('Costume')).toBeTruthy();
        expect(screen.queryByText('No costume needed for this event')).toBeNull();
    });

    it('warns when someone else is already the face character of the costume worn', () => {
        show({
            costumes: {
                value: '7',
                backup_value: '',
                options: [
                    { value: '5', label: 'Clone Trooper' },
                    { value: '7', label: 'Darth Vader: ESB', warning: 'Jane is already signed up as Darth Vader on this shift.' },
                ],
            },
        });

        expect(screen.getByRole('option', { name: 'Darth Vader: ESB (taken on this shift)' })).toBeTruthy();
        expect(screen.getByRole('note').textContent).toContain('Jane is already signed up as Darth Vader on this shift.');
    });

    it('tells analytics when the plans change, but not the costume', async () => {
        const vm = new EventDisplayViewModel([]);
        const send = vi.spyOn(vm, 'send').mockImplementation(() => {});
        show({ costumes: { value: '5', backup_value: '', options: [{ value: '5', label: 'Clone Trooper' }, { value: '6', label: 'Sandtrooper' }] } }, vm);

        await fireEvent.change(screen.getByLabelText('Your plans'), { target: { value: 'tentative' } });
        await fireEvent.change(screen.getByLabelText('Costume'), { target: { value: '6' } });

        expect(send.mock.calls[0][2]?.track).toEqual({
            name: 'shift_signup_changed',
            properties: { status: 'tentative' },
        });
        expect(send.mock.calls[1][2]?.track).toBeUndefined();
    });

    it('tells analytics about a confirmed cancel', async () => {
        const vm = new EventDisplayViewModel([]);
        const send = vi.spyOn(vm, 'send').mockImplementation(() => {});
        show({}, vm);

        await fireEvent.click(screen.getByRole('button', { name: 'Cancel my sign-up' }));
        vm.runConfirmation();

        expect(send.mock.calls[0][2]?.track).toEqual({
            name: 'shift_signup_changed',
            properties: { status: 'cancelled' },
        });
    });
});
