import { describe, expect, it, vi } from 'vitest';

const { post, visit } = vi.hoisted(() => ({ post: vi.fn(), visit: vi.fn() }));

vi.mock('@inertiajs/svelte', () => ({ router: { post, visit } }));
vi.mock('ziggy-js', () => ({
    route: (name: string, params: Record<string, unknown> = {}) =>
        `/${name}?${new URLSearchParams(params as Record<string, string>).toString()}`,
}));

import { ListViewModel } from '../../../../../../resources/svelte/pages/admin/costumes/models/vms/ListViewModel.svelte';
import type { CostumeRow, ListPageData } from '../../../../../../resources/svelte/pages/admin/costumes/models/types';

const row = (id: number, name: string): CostumeRow => ({
    id, name, face_character: null, organizations: '501st Legion', can_delete: true,
});

const pageData = (): ListPageData => ({
    costumes: {
        data: [row(1, 'Darth Vader: ANH'), row(2, 'Darth Vader: ESB')],
    } as ListPageData['costumes'],
    search_term: 'vader',
    face_character: '',
    face_characters: ['Boba Fett'],
});

describe('ListViewModel', () => {
    it('shows one face character, keeping the search', () => {
        const vm = new ListViewModel(pageData());
        vm.character_filter = 'Boba Fett';

        vm.filterByCharacter();

        expect(visit).toHaveBeenLastCalledWith('/admin.costumes.index?search_term=vader&face_character=Boba+Fett');
    });

    it('keeps the chosen face character when searching, and drops it once cleared', () => {
        const vm = new ListViewModel({ ...pageData(), face_character: '*' });
        expect(vm.character_filter).toBe('*');

        vm.search(new Event('submit'));
        expect(visit).toHaveBeenLastCalledWith('/admin.costumes.index?search_term=vader&face_character=*');

        vm.character_filter = '';
        vm.search_term = '';
        vm.filterByCharacter();
        expect(visit).toHaveBeenLastCalledWith('/admin.costumes.index?');
    });

    it('ticks every costume on the page, then none', () => {
        const vm = new ListViewModel(pageData());

        vm.toggleAll();
        expect(vm.all_selected).toBe(true);
        expect([...vm.selected]).toEqual([1, 2]);

        vm.toggleAll();
        expect(vm.selected.size).toBe(0);
    });

    it('posts the ticked costumes and the trimmed character', () => {
        const vm = new ListViewModel(pageData());
        vm.toggle(vm.costumes[1]);
        vm.face_character = ' Darth Vader ';

        vm.assignFaceCharacter(new Event('submit'));

        expect(post).toHaveBeenLastCalledWith(
            '/admin.costumes.assign-face-character?',
            { costume_ids: [2], face_character: 'Darth Vader' },
            expect.objectContaining({ preserveScroll: true }),
        );
        expect(vm.assigning).toBe(true);
    });

    it('sends nothing with no costume ticked', () => {
        const vm = new ListViewModel(pageData());
        post.mockClear();

        vm.assignFaceCharacter(new Event('submit'));

        expect(post).not.toHaveBeenCalled();
    });

    it('shows the rows as saved and clears the ticks once it is done', () => {
        const vm = new ListViewModel(pageData());
        vm.toggle(vm.costumes[0]);
        vm.face_character = 'Darth Vader';

        vm.assignFaceCharacter(new Event('submit'));
        const saved = { ...row(1, 'Darth Vader: ANH'), face_character: 'Darth Vader' };
        post.mock.lastCall![2].onSuccess({
            props: { ...pageData(), costumes: { data: [saved] }, face_characters: ['Darth Vader'] },
        });

        expect(vm.costumes).toEqual([saved]);
        expect(vm.face_characters).toEqual(['Darth Vader']);
        expect(vm.selected.size).toBe(0);
        expect(vm.face_character).toBe('');
    });

    it('shows the first error the server sends back', () => {
        const vm = new ListViewModel(pageData());
        vm.toggle(vm.costumes[0]);

        vm.assignFaceCharacter(new Event('submit'));
        post.mock.lastCall![2].onError({ face_character: 'Too long.' });

        expect(vm.assign_error).toBe('Too long.');
    });
});
