// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { describe, expect, it, vi } from 'vitest';

const { form } = vi.hoisted(() => ({ form: { current: null as null | Record<string, unknown> } }));

vi.mock('@inertiajs/svelte', async () => {
    const { proxyState } = await import('../../../account/onboarding/proxy-state.svelte');

    return {
        router: { post: vi.fn() },
        page: { props: {} },
        useForm: (data: Record<string, unknown>) => {
            form.current = proxyState({ ...data, errors: {}, processing: false, post: vi.fn() });
            return form.current;
        },
    };
});
vi.mock('ziggy-js', () => ({ route: (name: string) => `/${name}` }));
vi.mock('$lib/components/form/InputMarkdown.svelte', async () => ({
    default: (await import('./stubs/MarkdownStub.svelte')).default,
}));
vi.mock('../../../../../../resources/js/custom/date-picker.js', () => ({
    usesNativePicker: () => false,
    attachDatePicker: () => ({ sync: vi.fn(), destroy: vi.fn() }),
}));

import EventFields from '../../../../../../resources/svelte/pages/admin/events/components/EventFields.svelte';
import { CreateEventViewModel } from '../../../../../../resources/svelte/pages/admin/events/models/vms/CreateEventViewModel.svelte';
import type { EventTypeOption, NewEvent } from '../../../../../../resources/svelte/pages/admin/events/models/types';

const event_types: EventTypeOption[] = [
    { value: 1, label: 'Troop', description: 'A regular troop.', is_counted: true },
    { value: 2, label: 'Meeting', description: '', is_counted: false },
];

const page = (overrides: Partial<NewEvent['form']> = {}): NewEvent => ({
    form: {
        organization_id: 4,
        name: '',
        event_type_id: 1,
        status: 'draft',
        event_start: null,
        event_end: null,
        event_website: null,
        latitude: null,
        longitude: null,
        venue: null,
        venue_address: null,
        contact_name: null,
        contact_phone: null,
        contact_email: null,
        expected_attendees: null,
        requested_number_characters: null,
        requested_character_types: null,
        shifts_allowed: null,
        troopers_allowed: null,
        handlers_allowed: null,
        friends_allowed: null,
        guests_allowed: null,
        tentative_signups_allowed: true,
        secure_staging_area: true,
        parking_available: true,
        allow_blasters: true,
        allow_props: true,
        accessible: true,
        amenities: null,
        comments: null,
        require_mission_brief_ack: false,
        referred_by: null,
        coordinator_trooper_id: null,
        ...overrides,
    },
    organizations: [],
    host_options: [],
    event_types,
    status_options: [{ value: 'draft', label: 'Draft' }],
    smilies: [],
    plugin_fields: '',
});

const show = (
    form_overrides: Partial<NewEvent['form']> = {},
    props: { plugin_fields?: string; coordinator_options?: { value: number; label: string }[] | null } = {},
) => {
    const vm = new CreateEventViewModel(page(form_overrides));
    render(EventFields, {
        vm,
        event_types,
        status_options: [{ value: 'draft', label: 'Draft' }],
        smilies: [],
        plugin_fields: props.plugin_fields ?? '',
        coordinator_options: props.coordinator_options ?? null,
    });

    return vm;
};

describe('EventFields', () => {
    it('describes the chosen event type', async () => {
        show();

        expect(screen.getByText('A regular troop.')).toBeTruthy();
        expect(screen.queryByText(/Non-troop-credit event/)).toBeNull();

        await fireEvent.change(screen.getByLabelText('Event Type'), { target: { value: '2' } });

        expect(screen.queryByText('A regular troop.')).toBeNull();
        expect(screen.getByText(/Non-troop-credit event/)).toBeTruthy();
    });

    it('asks for a coordinator only where someone can be picked', () => {
        show({}, { coordinator_options: [{ value: 5, label: 'TK-5' }] });

        expect(screen.getByLabelText('Event Coordinator')).toBeTruthy();
    });

    it('leaves the coordinator out of a new event', () => {
        show();

        expect(screen.queryByLabelText('Event Coordinator')).toBeNull();
    });

    it('explains an empty limit and drops the note once one is set', async () => {
        show();

        expect(screen.getAllByText('blank=unlimited')).toHaveLength(2);
        expect(screen.getAllByText('blank=unlimited, zero=none')).toHaveLength(3);

        await fireEvent.input(screen.getByLabelText('Trooper Capacity (per shift)'), { target: { value: '10' } });

        expect(screen.getAllByText('blank=unlimited')).toHaveLength(1);
    });

    it('fills the form from what is typed and picked', async () => {
        show();

        await fireEvent.input(screen.getByLabelText('Name'), { target: { value: 'Hoth Day Parade' } });
        await fireEvent.change(screen.getByLabelText('Allow Blasters'), { target: { value: 'false' } });

        expect(form.current).toMatchObject({ name: 'Hoth Day Parade', allow_blasters: false });
    });

    it('shows what the server rejected', async () => {
        show();

        form.current!.errors = { name: 'The name is required.', venue_address: 'Give the full address.' };

        expect(await screen.findByText('The name is required.')).toBeTruthy();
        expect(screen.getByText('Give the full address.')).toBeTruthy();
    });

    it('adds the fields plugins send and keeps hold of them', () => {
        const vm = show({}, { plugin_fields: '<input name="forum_thread" aria-label="Forum thread">' });

        expect(screen.getByLabelText('Forum thread')).toBeTruthy();
        expect(vm.plugin_fields?.dataset.pluginSlot).toBe('admin.events.form.fields');
    });

    it('has no plugin area without plugin fields', () => {
        const vm = show();

        expect(vm.plugin_fields).toBeNull();
    });
});
