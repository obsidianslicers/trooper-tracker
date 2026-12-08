// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

const { form } = vi.hoisted(() => ({
    form: {
        trooper_id: null as string | number | null,
        membership_role: '' as string,
        moderated_organization_ids: [] as number[],
        note: null as string | null,
        extensions: {} as Record<string, unknown>,
        errors: {} as Record<string, string[]>,
        post: vi.fn(),
    },
}));

vi.mock('@inertiajs/svelte', () => ({ useForm: () => form, router: { post: vi.fn() } }));
vi.mock('ziggy-js', () => ({
    route: (name: string, params: Record<string, unknown> = {}) =>
        `/${name}?${new URLSearchParams(params as Record<string, string>).toString()}`,
}));

import {
    RequestPermissionsViewModel,
    type RequestableOrganization,
    type TrooperPermissionsLookup,
} from '../../../../../../resources/svelte/pages/admin/troopers/models/vms/RequestPermissionsViewModel.svelte';

const club: RequestableOrganization = { id: 1, name: '501st', node_path: '1:', depth: 0 };
const region: RequestableOrganization = { id: 2, name: 'Midwest', node_path: '1:2:', depth: 1 };
const unit: RequestableOrganization = { id: 3, name: 'Blurrg Squad', node_path: '1:2:3:', depth: 2 };
const other: RequestableOrganization = { id: 12, name: 'Rebel Legion', node_path: '12:', depth: 0 };

const lookup = (overrides: Partial<TrooperPermissionsLookup> = {}): TrooperPermissionsLookup => ({
    trooper: { membership_role: 'member', membership_role_label: 'Member' },
    moderated_organization_ids: [],
    covered_organization_ids: [],
    extension_sections: [],
    ...overrides,
});

const subject = () =>
    new RequestPermissionsViewModel({
        organizations: [club, region, unit, other],
        permission_requests: [],
    });

const lookedUp = async (result: TrooperPermissionsLookup) => {
    const vm = subject();
    vi.stubGlobal('fetch', vi.fn(async () => ({ json: async () => result })));

    await vm.lookupTrooper(7);

    return vm;
};

describe('RequestPermissionsViewModel', () => {
    beforeEach(() => {
        Object.assign(form, {
            trooper_id: null,
            membership_role: '',
            moderated_organization_ids: [],
            extensions: {},
            errors: {},
        });
        form.post.mockClear();
    });

    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('looks up a picked trooper and starts from what they moderate today', async () => {
        const fetch = vi.fn(async () => ({
            json: async () => lookup({ moderated_organization_ids: [2, 99] }),
        }));
        vi.stubGlobal('fetch', fetch);
        const vm = subject();
        form.membership_role = 'moderator';

        vm.trooper = { id: 7 } as never;

        expect(form.trooper_id).toBe(7);
        expect(form.membership_role).toBe('');
        expect(vm.looking_up).toBe(true);
        await vi.waitFor(() => expect(vm.looking_up).toBe(false));

        expect(fetch).toHaveBeenCalledWith('/admin.troopers.permissions.lookup?trooper=7');
        expect(vm.current_moderated_organizations).toEqual([region]);
        expect(form.moderated_organization_ids).toEqual([2]);
    });

    it('clears the form without a lookup when the trooper is removed', () => {
        const fetch = vi.fn();
        vi.stubGlobal('fetch', fetch);
        const vm = subject();
        form.moderated_organization_ids = [1];

        vm.trooper = null;

        expect(fetch).not.toHaveBeenCalled();
        expect(form.trooper_id).toBeNull();
        expect(form.moderated_organization_ids).toEqual([]);
        expect(vm.lookup).toBeNull();
    });

    it('cannot change the role before the lookup or for administrators', async () => {
        expect(subject().can_change_role).toBe(false);

        for (const role of ['system_owner', 'staff_officer']) {
            const vm = await lookedUp(lookup({ trooper: { membership_role: role, membership_role_label: role } }));
            expect(vm.can_change_role).toBe(false);
        }

        expect((await lookedUp(lookup())).can_change_role).toBe(true);
    });

    it('offers the role changes that fit the current role', async () => {
        const values = async (role: string) =>
            (await lookedUp(lookup({ trooper: { membership_role: role, membership_role_label: role } })))
                .role_options.map((o) => o.value);

        expect(await values('member')).toEqual(['', 'event_coordinator', 'moderator']);
        expect(await values('event_coordinator')).toEqual(['', 'moderator', 'member']);
        expect(await values('moderator')).toEqual(['', 'event_coordinator', 'moderator', 'member']);
    });

    it('labels the moderator option as a change for a current moderator', async () => {
        const moderator = await lookedUp(
            lookup({ trooper: { membership_role: 'moderator', membership_role_label: 'Moderator' } }),
        );
        const member = await lookedUp(lookup());

        expect(moderator.role_options.find((o) => o.value === 'moderator')?.label).toBe(
            'Moderator (change organizations)',
        );
        expect(member.role_options.find((o) => o.value === 'moderator')?.label).toBe('Make moderator');
    });

    it('locks moderation the requester did not grant and cannot change', async () => {
        const vm = await lookedUp(
            lookup({ moderated_organization_ids: [2], covered_organization_ids: [2, 3, 12] }),
        );

        expect(vm.isModerating(other)).toBe(true);
        expect(vm.isModerating(region)).toBe(false);
        expect(vm.isModerating(unit)).toBe(false);
        expect(vm.isModerating(club)).toBe(false);
    });

    it('shows which current moderation a request would remove', async () => {
        const vm = await lookedUp(lookup({ moderated_organization_ids: [2, 3] }));

        expect(vm.willBeRemoved(region)).toBe(false);

        vm.toggleOrganization(3);
        vm.toggleOrganization(2);

        expect(form.moderated_organization_ids).toEqual([]);
        expect(vm.willBeRemoved(region)).toBe(true);
        expect(vm.willBeRemoved(unit)).toBe(true);

        vm.toggleOrganization(1);

        expect(vm.isIncludedByParent(unit)).toBe(true);
        expect(vm.willBeRemoved(unit)).toBe(false);
        expect(vm.isIncludedByParent(club)).toBe(false);
    });

    it('drops children picked earlier when their parent is picked', () => {
        const vm = subject();

        vm.toggleOrganization(3);
        vm.toggleOrganization(12);
        vm.toggleOrganization(1);

        expect(form.moderated_organization_ids).toEqual([12, 1]);

        vm.toggleOrganization(1);

        expect(form.moderated_organization_ids).toEqual([12]);
    });

    it('lists only the errors of the plugin sections', () => {
        form.errors = {
            note: ['Too long.'],
            'extensions.forum.groups': ['Pick a group.'],
            'extensions.discord.role': ['Pick a role.', 'Role is locked.'],
        };

        expect(subject().extension_errors).toEqual(['Pick a group.', 'Pick a role.', 'Role is locked.']);
    });

    it('sends the inputs of the plugin sections with the request', () => {
        const vm = subject();
        const container = document.createElement('div');
        container.innerHTML = `
            <input name="extensions[forum][title]" value="Webmaster">
            <input type="checkbox" name="extensions[forum][groups][]" value="10" checked>
            <input type="checkbox" name="extensions[forum][groups][]" value="11">
            <input type="checkbox" name="extensions[forum][groups][]" value="12" checked>
            <input type="radio" name="extensions[discord][role]" value="a">
            <input type="radio" name="extensions[discord][role]" value="b" checked>
            <select name="extensions[discord][channel]"><option value="general" selected></option></select>
            <textarea name="extensions[discord][note]">hi</textarea>
            <input name="extensions[forum][locked]" value="x" disabled>
            <input name="note" value="not a plugin field">
        `;
        vm.extensions_element = container;
        const event = { preventDefault: vi.fn() } as unknown as Event;

        vm.submit(event);

        expect(event.preventDefault).toHaveBeenCalled();
        expect(form.extensions).toEqual({
            forum: { title: 'Webmaster', groups: ['10', '12'] },
            discord: { role: 'b', channel: 'general', note: 'hi' },
        });
        expect(form.post).toHaveBeenCalledWith('/admin.troopers.permissions.store?', {
            preserveScroll: true,
            preserveState: 'errors',
        });
    });

    it('sends no plugin inputs when there are no plugin sections', () => {
        const vm = subject();

        vm.submit({ preventDefault: vi.fn() } as unknown as Event);

        expect(form.extensions).toEqual({});
    });
});
