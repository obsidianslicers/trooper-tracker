// @vitest-environment jsdom
import { fireEvent, render, screen, within } from '@testing-library/svelte';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const { router, post, form, sortable } = vi.hoisted(() => ({
    router: { post: vi.fn() },
    post: vi.fn(),
    form: { current: null as null | Record<string, unknown> },
    sortable: { options: null as null | { onEnd: (e: Record<string, unknown>) => void }, destroy: vi.fn() },
}));

vi.mock('@inertiajs/svelte', async () => {
    const { proxyState } = await import('../../../account/onboarding/proxy-state.svelte');

    return {
        router,
        page: { props: {} },
        useForm: (data: Record<string, unknown>) => {
            form.current = proxyState({
                ...data,
                errors: {},
                processing: false,
                transform: () => ({ post }),
                defaults: () => form.current,
                reset: () => {},
            });
            return form.current;
        },
    };
});
vi.mock('ziggy-js', () => ({
    route: (name: string, params: Record<string, unknown> = {}) =>
        `/${name}?${new URLSearchParams(params as Record<string, string>).toString()}`,
}));
vi.mock('sortablejs', () => ({
    default: {
        create: (_node: HTMLElement, options: { onEnd: (e: Record<string, unknown>) => void }) => {
            sortable.options = options;
            return { destroy: sortable.destroy };
        },
    },
}));
vi.mock('bootstrap', () => ({
    Modal: class {
        show() {}
        hide() {}
        dispose() {}
    },
}));
vi.mock('../../../../../../resources/js/custom/date-picker.js', () => ({
    usesNativePicker: () => false,
    attachDatePicker: () => ({ sync: vi.fn(), destroy: vi.fn() }),
}));

import ShiftRow from '../../../../../../resources/svelte/pages/admin/events/components/ShiftRow.svelte';
import type { EventShift } from '../../../../../../resources/svelte/pages/admin/events/models/types';

const shift = (overrides: Partial<EventShift> = {}): EventShift => ({
    id: 7,
    day: 'Sat',
    date: '2026-12-05',
    starts_at: '10:00',
    ends_at: '14:00',
    status: 'open',
    stations: [],
    ...overrides,
});

const status_options = [{ value: 'open', label: 'Open' }, { value: 'closed', label: 'Closed' }];

const show = (data: EventShift, is_active = true) => {
    const table = document.createElement('table');
    const body = document.createElement('tbody');
    table.appendChild(body);
    document.body.appendChild(table);

    return render(ShiftRow, { target: body, props: { event_id: 3, shift: data, is_active, status_options } });
};

const stations = [
    { id: 11, name: 'Entrance', troopers_allowed: '4' },
    { id: 12, name: 'Photo line', troopers_allowed: '2' },
];

describe('ShiftRow', () => {
    beforeEach(() => {
        document.body.innerHTML = '';
        router.post.mockClear();
        post.mockClear();
        sortable.options = null;
    });

    it('shows the shift with its times and status, saving a change', async () => {
        show(shift());

        expect(screen.getByText('Sat')).toBeTruthy();
        expect((screen.getByLabelText('Starts At') as HTMLInputElement).value).toBe('10:00');
        expect((screen.getByLabelText('Status') as HTMLSelectElement).value).toBe('open');

        await fireEvent.change(screen.getByLabelText('Status'), { target: { value: 'closed' } });

        expect(post).toHaveBeenCalledWith('/admin.events.shifts.update?event=3', expect.any(Object));
    });

    it('locks a shift of an event that is no longer active', () => {
        show(shift(), false);

        expect((screen.getByLabelText('Starts At') as HTMLInputElement).disabled).toBe(true);
        expect((screen.getByLabelText('Status') as HTMLSelectElement).disabled).toBe(true);
        expect(screen.queryByRole('button', { name: /Stations/ })).toBeNull();
    });

    it('shows what the server rejected', async () => {
        show(shift());

        form.current!.errors = { 'shifts.7.ends_at': 'Ends before it starts.' };

        expect(await screen.findByText('Ends before it starts.')).toBeTruthy();
        expect(screen.getByLabelText('Ends At').classList.contains('is-invalid')).toBe(true);
    });

    it('opens the stations editor with a first empty station', async () => {
        show(shift());

        await fireEvent.click(screen.getByRole('button', { name: /Stations/ }));

        expect(screen.getAllByLabelText('Station name')).toHaveLength(1);
        expect(screen.queryByRole('button', { name: /Stations$/ })).toBeNull();
    });

    it('folds the editor away when its only unsaved station is removed', async () => {
        show(shift());
        await fireEvent.click(screen.getByRole('button', { name: /Stations/ }));

        await fireEvent.click(screen.getByTitle('Remove station'));

        expect(screen.queryByLabelText('Station name')).toBeNull();
        expect(screen.getByRole('button', { name: /Stations/ })).toBeTruthy();
        expect(router.post).not.toHaveBeenCalled();
    });

    it('lists saved stations and adds another', async () => {
        show(shift({ stations }));

        expect(screen.getAllByLabelText('Station name').map((input) => (input as HTMLInputElement).value)).toEqual([
            'Entrance',
            'Photo line',
        ]);
        expect(screen.getAllByLabelText('Drag to reorder')).toHaveLength(2);

        await fireEvent.click(screen.getByRole('button', { name: /Add Station/ }));

        expect(screen.getAllByLabelText('Station name')).toHaveLength(3);
        expect(screen.getAllByLabelText('Drag to reorder')).toHaveLength(2);
    });

    it('saves a station once it is renamed', async () => {
        show(shift({ stations }));

        await fireEvent.change(screen.getAllByLabelText('Station name')[0], { target: { value: 'Front door' } });

        expect(post).toHaveBeenCalled();
    });

    it('asks before removing a saved station', async () => {
        show(shift({ stations }));

        await fireEvent.click(screen.getAllByTitle('Remove station')[0]);
        // Bootstrap is stubbed, so nothing lifts the modal's aria-hidden
        const dialog = screen.getByText('Remove station Entrance?').closest('.modal') as HTMLElement;

        await fireEvent.click(within(dialog).getByRole('button', { name: 'Remove', hidden: true }));

        expect(router.post).toHaveBeenCalledWith(
            '/admin.events.shifts.stations.destroy?event=3&event_shift=7&event_shift_station=11',
            {},
            expect.any(Object),
        );
    });

    it('reorders stations dragged into a new place', () => {
        const { container } = show(shift({ stations }));
        const list = container.querySelector('.station-list') as HTMLElement;
        const [first, second] = Array.from(list.children);

        // Sortable has already moved the row in the page; the row goes back and the data moves it
        list.insertBefore(second, first);
        sortable.options!.onEnd({ item: second, from: list, oldIndex: 1, newIndex: 0 });

        expect(router.post).toHaveBeenCalledWith(
            '/admin.events.shifts.stations.reorder?event=3&event_shift=7',
            { ids: [12, 11] },
            expect.any(Object),
        );
    });

    it('ignores a drag that ends where it started', () => {
        const { container } = show(shift({ stations }));
        const list = container.querySelector('.station-list') as HTMLElement;

        sortable.options!.onEnd({ item: list.children[0], from: list, oldIndex: 0, newIndex: 0 });

        expect(router.post).not.toHaveBeenCalled();
    });
});
