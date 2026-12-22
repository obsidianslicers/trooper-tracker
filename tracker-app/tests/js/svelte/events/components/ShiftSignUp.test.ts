// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import { beforeAll, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ router: { post: vi.fn() } }));

import ShiftSignUp from '../../../../../resources/svelte/pages/events/components/display/ShiftSignUp.svelte';
import type { SignUpForm } from '../../../../../resources/svelte/pages/events/models/display-types';
import { EventDisplayViewModel } from '../../../../../resources/svelte/pages/events/models/vms/EventDisplayViewModel.svelte';
import { signUpForm } from './display-fixtures';

let vm: EventDisplayViewModel;
let send: ReturnType<typeof vi.spyOn>;

const withCostume = (overrides: Partial<SignUpForm> = {}) => signUpForm({
    requires_costume: true,
    costumes: [{ value: '5', label: 'Clone Trooper' }],
    default_costume: '',
    ...overrides,
});

const show = (sign_up: SignUpForm) => render(ShiftSignUp, { vm, sign_up, shift_id: 3 });

describe('ShiftSignUp', () => {
    beforeAll(() => {
        Element.prototype.scrollIntoView = vi.fn();
    });

    beforeEach(() => {
        vm = new EventDisplayViewModel([]);
        send = vi.spyOn(vm, 'send').mockImplementation(() => {});
    });

    it('signs up straight away with nothing to choose', async () => {
        show(signUpForm({ hint: 'Two spots left.' }));

        expect(screen.getByText('Two spots left.')).toBeTruthy();
        await fireEvent.click(screen.getByRole('button', { name: 'Sign Up' }));

        expect(send).toHaveBeenCalledWith('/events/1/sign-up', expect.any(Object), {
            shift_id: 3,
            busy: 'sign-up-3',
            announce: { name: 'shift_signed_up', properties: { kind: 'trooper' } },
        });
    });

    it('offers stand-by on a full shift', () => {
        show(signUpForm({ is_full: true }));

        expect(screen.getByRole('button', { name: 'Join stand-by' })).toBeTruthy();
    });

    it('asks for a costume before confirming', async () => {
        show(withCostume());

        await fireEvent.click(screen.getByRole('button', { name: 'Sign Up' }));

        expect(send).not.toHaveBeenCalled();
        expect(screen.getByText('Sign up for this shift')).toBeTruthy();
        expect(screen.getByText('Pick your costume, then press Confirm.')).toBeTruthy();
        const confirm = screen.getByRole('button', { name: 'Confirm' }) as HTMLButtonElement;
        expect(confirm.disabled).toBe(true);

        await fireEvent.change(screen.getByLabelText('Costume'), { target: { value: '5' } });
        await fireEvent.click(confirm);

        expect(send).toHaveBeenCalledWith(
            '/events/1/sign-up',
            expect.objectContaining({ costume_id: '5' }),
            expect.objectContaining({ shift_id: 3 }),
        );
    });

    it('confirms stand-by on a full shift and closes with Never mind', async () => {
        show(withCostume({ is_full: true, default_costume: '5' }));

        await fireEvent.click(screen.getByRole('button', { name: 'Join stand-by' }));
        expect(screen.getByRole('button', { name: 'Confirm stand-by' })).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Never mind' }));

        expect(screen.queryByText('Sign up for this shift')).toBeNull();
        expect(send).not.toHaveBeenCalled();
    });

    it('asks once about an overlapping sign-up', async () => {
        show(withCostume({ default_costume: '5', overlap_warning: 'You are on Shift 2 then.' }));

        await fireEvent.click(screen.getByRole('button', { name: 'Sign Up' }));
        expect(vm.confirmation?.message).toBe('You are on Shift 2 then.');
        expect(screen.queryByText('Sign up for this shift')).toBeNull();

        vm.runConfirmation();
        await tick();
        await fireEvent.click(screen.getByRole('button', { name: 'Confirm' }));

        expect(vm.confirmation).toBeNull();
        expect(send).toHaveBeenCalledTimes(1);
    });

    it('asks before signing up as a face character someone already has on the shift', async () => {
        show(withCostume({
            costumes: [
                { value: '5', label: 'Clone Trooper' },
                { value: '7', label: 'Darth Vader: ESB', warning: 'Jane is already signed up as Darth Vader on this shift.' },
            ],
        }));

        await fireEvent.click(screen.getByRole('button', { name: 'Sign Up' }));
        await fireEvent.change(screen.getByLabelText('Costume'), { target: { value: '7' } });
        await fireEvent.click(screen.getByRole('button', { name: 'Confirm' }));

        expect(send).not.toHaveBeenCalled();
        expect(vm.confirmation?.title).toBe('Face character taken');
        expect(vm.confirmation?.message).toBe(
            'Jane is already signed up as Darth Vader on this shift. Most troops want only one of each character.',
        );
        expect(vm.confirmation?.label).toBe('Sign up anyway');

        vm.runConfirmation();

        expect(send).toHaveBeenCalledWith(
            '/events/1/sign-up',
            expect.objectContaining({ costume_id: '7' }),
            expect.objectContaining({ shift_id: 3 }),
        );
    });

    it('signs up without asking in a costume nobody has on the shift', async () => {
        show(withCostume({
            default_costume: '5',
            costumes: [
                { value: '5', label: 'Clone Trooper' },
                { value: '7', label: 'Darth Vader: ESB', warning: 'Jane is already signed up as Darth Vader on this shift.' },
            ],
        }));

        await fireEvent.click(screen.getByRole('button', { name: 'Sign Up' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Confirm' }));

        expect(vm.confirmation).toBeNull();
        expect(send).toHaveBeenCalledTimes(1);
    });

    it('gets ready when Sign Up above a long roster is pressed', async () => {
        show(withCostume());

        vm.requestSignUp(3);
        await vi.waitFor(() => expect(screen.getByText('Sign up for this shift')).toBeTruthy());

        expect(vm.sign_up_requested).toBeNull();
        expect(Element.prototype.scrollIntoView).toHaveBeenCalled();
        expect(send).not.toHaveBeenCalled();
    });

    it('only scrolls to Sign Up when there is nothing to choose', async () => {
        show(signUpForm());

        vm.requestSignUp(3);
        await vi.waitFor(() => expect(vm.sign_up_requested).toBeNull());
        await tick();

        expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Sign Up' }));
        expect(send).not.toHaveBeenCalled();
    });
});
