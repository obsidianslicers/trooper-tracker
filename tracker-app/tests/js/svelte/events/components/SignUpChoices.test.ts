// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { describe, expect, it } from 'vitest';
import SignUpChoices from '../../../../../resources/svelte/pages/events/components/display/SignUpChoices.svelte';
import { SignUpFormViewModel } from '../../../../../resources/svelte/pages/events/models/vms/SignUpFormViewModel.svelte';

const form = (requires_costume: boolean) => new SignUpFormViewModel({
    organizations: [],
    stations: [],
    requires_costume,
    costumes: requires_costume ? [{ value: '5', label: 'Clone Trooper' }] : [],
    default_costume: requires_costume ? '5' : 'none',
    plans: [{ value: 'going', label: 'Going' }, { value: 'tentative', label: 'Tentative' }],
});

describe('SignUpChoices', () => {
    it('says no costume is needed where the picker would be', () => {
        render(SignUpChoices, { form: form(false), key: 'shift-1' });

        expect(screen.getByText('No costume needed for this event')).toBeTruthy();
        expect(screen.queryByLabelText('Costume')).toBeNull();
    });

    it('marks a taken face character and warns once it is picked', async () => {
        const vm = new SignUpFormViewModel({
            organizations: [],
            stations: [],
            requires_costume: true,
            costumes: [
                { value: '5', label: 'Clone Trooper' },
                { value: '7', label: 'Darth Vader: ESB', warning: 'Jane is already signed up as Darth Vader on this shift.' },
            ],
            default_costume: '5',
        });
        render(SignUpChoices, { form: vm, key: 'shift-1' });

        expect(screen.getByRole('option', { name: 'Darth Vader: ESB (taken on this shift)' })).toBeTruthy();
        expect(screen.queryByRole('note')).toBeNull();

        await fireEvent.change(screen.getByLabelText('Costume'), { target: { value: '7' } });

        expect(screen.getByRole('note').textContent).toContain('Jane is already signed up as Darth Vader on this shift.');
    });

    it('offers the costume picker when the event needs one', () => {
        render(SignUpChoices, { form: form(true), key: 'shift-1' });

        expect(screen.getByLabelText('Costume')).toBeTruthy();
        expect(screen.queryByText('No costume needed for this event')).toBeNull();
    });
});
