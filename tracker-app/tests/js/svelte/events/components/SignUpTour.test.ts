// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { tick } from 'svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

import SignUpTour from '../../../../../resources/svelte/pages/events/components/display/SignUpTour.svelte';
import type { SignUpTourData } from '../../../../../resources/svelte/pages/events/models/display-types';
import {
    SignUpTourViewModel,
    type TourStep,
} from '../../../../../resources/svelte/pages/events/models/vms/SignUpTourViewModel.svelte';

const KEY = 'tt.signupTourSeen.7';

const steps: TourStep[] = [
    { title: 'Your row', body: 'This is <b>you</b>.', target: null },
    { title: 'Your plans', body: 'Change them here.', target: null },
];

const tour = (overrides: Partial<SignUpTourData> = {}): SignUpTourData => ({
    auto_start: false,
    storage_key: KEY,
    requires_costume: true,
    has_plans: true,
    plans: ['Going', 'Tentative'],
    going_label: 'Going',
    is_brief_pending: false,
    ...overrides,
});

const running = () => {
    const vm = new SignUpTourViewModel(() => steps, KEY);
    vm.active = true;
    vm.steps = steps;

    return vm;
};

describe('SignUpTour', () => {
    beforeEach(() => {
        localStorage.clear();
    });

    afterEach(() => {
        vi.useRealTimers();
    });

    it('shows nothing until the tour runs', () => {
        const { container } = render(SignUpTour, {
            tour: tour(),
            viewer_name: 'TK-1138',
            vm: new SignUpTourViewModel(() => steps, KEY),
        });

        expect(container.textContent?.trim()).toBe('');
    });

    it('starts by itself after the page settles when asked to', async () => {
        vi.useFakeTimers();
        const vm = new SignUpTourViewModel(() => steps, KEY);
        const start = vi.spyOn(vm, 'start').mockResolvedValue();

        render(SignUpTour, { tour: tour({ auto_start: true }), viewer_name: 'TK-1138', vm });
        await vi.advanceTimersByTimeAsync(600);

        expect(start).toHaveBeenCalled();
    });

    it('stops its timer when the page goes away first', async () => {
        vi.useFakeTimers();
        const vm = new SignUpTourViewModel(() => steps, KEY);
        const start = vi.spyOn(vm, 'start').mockResolvedValue();

        const { unmount } = render(SignUpTour, { tour: tour({ auto_start: true }), viewer_name: 'TK-1138', vm });
        unmount();
        await vi.advanceTimersByTimeAsync(600);

        expect(start).not.toHaveBeenCalled();
    });

    it('shows an example row with the viewer, a costume and their plans', () => {
        render(SignUpTour, { tour: tour(), viewer_name: 'TK-1138', vm: running() });

        expect(screen.getByText('Example only, not a real sign-up')).toBeTruthy();
        expect(screen.getAllByText('TK-1138')).toHaveLength(2);
        expect(screen.getByText('Add a backup costume')).toBeTruthy();
        expect((screen.getByLabelText('Your plans') as HTMLSelectElement).value).toBe('Going');
    });

    it('leaves costumes and plans out where the event has none', () => {
        render(SignUpTour, {
            tour: tour({ requires_costume: false, has_plans: false }),
            viewer_name: 'TK-1138',
            vm: running(),
        });

        expect(screen.getByText('No costume needed for this event')).toBeTruthy();
        expect(screen.queryByText('Add a backup costume')).toBeNull();
        expect(screen.queryByLabelText('Your plans')).toBeNull();
    });

    it('steps through and remembers it was seen', async () => {
        const vm = running();
        render(SignUpTour, { tour: tour(), viewer_name: 'TK-1138', vm });

        expect(screen.getByRole('heading', { name: 'Your row' })).toBeTruthy();
        expect(screen.getByText('you').tagName).toBe('B');
        expect(screen.queryByRole('button', { name: 'Back' })).toBeNull();
        await tick();
        expect(document.activeElement).toBe(screen.getByRole('button', { name: 'Next' }));

        await fireEvent.click(screen.getByRole('button', { name: 'Next' }));

        expect(screen.getByRole('heading', { name: 'Your plans' })).toBeTruthy();
        expect(screen.queryByRole('button', { name: 'Skip tour' })).toBeNull();

        await fireEvent.click(screen.getByRole('button', { name: 'Back' }));
        expect(screen.getByRole('heading', { name: 'Your row' })).toBeTruthy();

        await fireEvent.click(screen.getByRole('button', { name: 'Next' }));
        await fireEvent.click(screen.getByRole('button', { name: 'Done' }));

        expect(vm.active).toBe(false);
        expect(screen.queryByRole('dialog')).toBeNull();
        expect(localStorage.getItem(KEY)).not.toBeNull();
    });

    it.each([
        ['Skip tour', (): Promise<boolean> => fireEvent.click(screen.getByRole('button', { name: 'Skip tour' }))],
        ['the close button', () => fireEvent.click(screen.getByRole('button', { name: 'Close the tour' }))],
        ['Escape', () => fireEvent.keyDown(window, { key: 'Escape' })],
    ])('ends with %s', async (_, close) => {
        const vm = running();
        render(SignUpTour, { tour: tour(), viewer_name: 'TK-1138', vm });

        await close();

        expect(vm.active).toBe(false);
    });

    it('puts the dimmed page straight under body and removes it at the end', async () => {
        const vm = running();
        render(SignUpTour, { tour: tour(), viewer_name: 'TK-1138', vm });

        expect(document.body.querySelector(':scope > .signup-tour-spotlight')).not.toBeNull();

        vm.end();
        await tick();

        expect(document.querySelector('.signup-tour-spotlight')).toBeNull();
    });
});
