// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() } }));

import RosterRow from '../../../../../resources/svelte/pages/events/components/display/RosterRow.svelte';
import type { RowEditor, TrooperRow } from '../../../../../resources/svelte/pages/events/models/display-types';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';
import { status, trooperRow } from './display-fixtures';

const HINT = 'Wrong costume? Change it';

//  the editor a closed shift's row gets while its costume can still change
const editor = (costumes: RowEditor['costumes']): RowEditor => ({
    stations: null,
    organizations: null,
    costumes,
    requires_costume: true,
    plans: null,
    can_cancel: false,
    cancel_confirm: 'Cancel your sign-up for this shift?',
});
const costumes = { value: '4', backup_value: '', options: [{ value: '4', label: 'TK' }, { value: '5', label: 'TD' }] };

const attended = (answer: 'attended' | 'unabletoattend' | null, costume_picker: RowEditor['costumes']): TrooperRow =>
    trooperRow(7, { status: status('attended', 'Attended'), editor: editor(costume_picker) }, {
        attendance: { url: '/attendance/7', answer },
    });

let vm: EventDisplayViewModel;

const show = (row: TrooperRow) => render(RosterRow, { vm, row, shift_id: 3, is_open: false });

describe('RosterRow', () => {
    beforeEach(() => {
        vm = new EventDisplayViewModel([]);
    });

    it('offers to change the costume after Made It, opening the costume picker', async () => {
        show(attended('attended', costumes));

        await fireEvent.click(screen.getByRole('button', { name: HINT }));

        expect(vm.isEditing('trooper-7')).toBe(true);
        expect(screen.getByRole('combobox')).toBeTruthy();
        expect(screen.queryByRole('button', { name: HINT })).toBeNull();
    });

    it.each([
        ['before Made It', null, costumes],
        ['after Missed It', 'unabletoattend', costumes],
        ['once the costume can no longer change', 'attended', null],
    ] as const)('offers no costume change %s', (_when, answer, costume_picker) => {
        show(attended(answer, costume_picker));

        expect(screen.queryByRole('button', { name: HINT })).toBeNull();
    });
});
