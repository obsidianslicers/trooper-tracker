import { beforeEach, describe, expect, it, vi } from 'vitest';

const { router, toast } = vi.hoisted(() => ({
    router: { post: vi.fn() },
    toast: { success: vi.fn() },
}));

vi.mock('@inertiajs/svelte', () => ({ router, useForm: vi.fn() }));
vi.mock('ziggy-js', () => ({
    route: (name: string, params: Record<string, unknown> = {}) =>
        `/${name}?${new URLSearchParams(params as Record<string, string>).toString()}`,
}));
vi.mock('../../../../../../resources/svelte/lib/states/toast-state.svelte', () => ({ default: toast }));

import {
    IndexViewModel,
    type IndexPageData,
} from '../../../../../../resources/svelte/pages/admin/faq/models/vms/IndexViewModel.svelte';

const pageData = (): IndexPageData => ({
    sections: [
        {
            id: 1,
            label: 'Getting started',
            icon: 'bi-star',
            faqs: [
                { id: 10, title: 'How do I sign up?', has_video: false },
                { id: 11, title: 'Where is my credit?', has_video: true },
            ],
        },
        { id: 2, label: 'Costumes', icon: 'bi-person', faqs: [{ id: 20, title: 'Approval', has_video: false }] },
    ],
});

const event = () => ({ preventDefault: vi.fn() }) as unknown as Event;

describe('IndexViewModel', () => {
    beforeEach(() => {
        router.post.mockClear();
        toast.success.mockClear();
    });

    it('links each section and item to its editor', () => {
        const [section] = new IndexViewModel(pageData()).sections;

        expect(section.update_route).toBe('/admin.faq.sections.edit?section=1');
        expect(section.create_item_route).toBe('/admin.faq.items.create?section_id=1');
        expect(section.faqs[1].update_route).toBe('/admin.faq.items.edit?item=11');
    });

    it('starts empty without sections', () => {
        expect(new IndexViewModel({ sections: [] }).sections).toEqual([]);
    });

    it('opens one section, then goes back to the list', () => {
        const subject = new IndexViewModel(pageData());
        expect(subject.showing_sections).toBe(true);

        subject.toggleSection(2);

        expect(subject.showing_items).toBe(true);
        expect(subject.expand_section_id).toBe(2);

        subject.toggleSection(2);

        expect(subject.showing_sections).toBe(true);
    });

    it('reorders sections from the list and items inside a section', () => {
        const subject = new IndexViewModel(pageData());

        subject.reorder([2, 1]);
        router.post.mock.calls[0][2].onSuccess();
        subject.toggleSection(1);
        subject.reorder([11, 10]);
        router.post.mock.calls[1][2].onSuccess();

        expect(router.post.mock.calls.map(([url, data]) => [url, data])).toEqual([
            ['/admin.faq.sections.reorder?', { ids: [2, 1] }],
            ['/admin.faq.items.reorder?', { ids: [11, 10] }],
        ]);
        expect(toast.success.mock.calls.map(([message]) => message)).toEqual([
            'Sections reordered successfully.',
            'FAQ items reordered successfully.',
        ]);
    });

    it('deletes the section being confirmed', () => {
        const subject = new IndexViewModel(pageData());
        subject.delete_section = subject.sections[0];
        expect(subject.show_delete_section).toBe(true);

        subject.deleteSection(event());

        expect(subject.deleting).toBe(true);
        expect(router.post).toHaveBeenCalledWith('/admin.faq.sections.destroy?section=1', {}, expect.any(Object));

        router.post.mock.calls[0][2].onFinish();

        expect(subject.deleting).toBe(false);
        expect(subject.delete_section).toBeNull();
        expect(subject.sections.map((s) => s.id)).toEqual([2]);
    });

    it('deletes the item being confirmed', () => {
        const subject = new IndexViewModel(pageData());
        subject.delete_item = subject.sections[0].faqs[0];

        subject.deleteItem(event());
        router.post.mock.calls[0][2].onFinish();

        expect(router.post.mock.calls[0][0]).toBe('/admin.faq.items.destroy?item=10');
        expect(subject.delete_item).toBeNull();
        expect(subject.sections[0].faqs.map((f) => f.id)).toEqual([11]);
    });

    it('deletes nothing without a confirmed section or item', () => {
        const subject = new IndexViewModel(pageData());

        subject.deleteSection(event());
        subject.deleteItem(event());

        expect(router.post).not.toHaveBeenCalled();
    });

    it('cancels a pending delete', () => {
        const subject = new IndexViewModel(pageData());
        subject.delete_section = subject.sections[0];
        subject.delete_item = subject.sections[0].faqs[0];

        subject.cancelDelete();

        expect(subject.show_delete_section).toBe(false);
        expect(subject.show_delete_item).toBe(false);
    });
});
