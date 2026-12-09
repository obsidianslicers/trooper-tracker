import { beforeEach, describe, expect, it, vi } from 'vitest';

type FakeForm = Record<string, unknown> & {
    post: ReturnType<typeof vi.fn>;
    defaults: ReturnType<typeof vi.fn>;
    reset: ReturnType<typeof vi.fn>;
};

const { forms, router } = vi.hoisted(() => ({
    forms: [] as FakeForm[],
    router: { post: vi.fn() },
}));

vi.mock('@inertiajs/svelte', () => ({
    router,
    useForm: (data: Record<string, unknown>) => {
        const form: FakeForm = { ...data, post: vi.fn(), defaults: vi.fn(), reset: vi.fn() };
        form.defaults.mockReturnValue(form);
        forms.push(form);
        return form;
    },
}));
vi.mock('ziggy-js', () => ({
    route: (name: string, params: Record<string, unknown> = {}) =>
        `/${name}?${new URLSearchParams(params as Record<string, string>).toString()}`,
}));

import { ProfileDetailsViewModel } from '../../../../../../resources/svelte/pages/admin/troopers/models/vms/ProfileDetailsViewModel.svelte';
import type {
    ProfileDetailsPageData,
    ProfilePageData,
} from '../../../../../../resources/svelte/pages/admin/troopers/models/profile-types';

const details = (overrides: Partial<ProfileDetailsPageData> = {}): ProfileDetailsPageData => ({
    legal_name: 'Ben Kenobi',
    display_name: 'TK-1138',
    email: 'ben@example.com',
    phone: null,
    membership_status: 'active',
    membership_status_options: [],
    last_active_at: '2026-12-01',
    is_invalid: false,
    is_departed: false,
    is_untrusted: false,
    untrusted_reason: null,
    can_mark_untrusted: true,
    can_void: true,
    can_unvoid: false,
    can_mark_rip: true,
    can_unmark_rip: false,
    trooper_stamps: {} as ProfileDetailsPageData['trooper_stamps'],
    ...overrides,
});

const event = () => ({ preventDefault: vi.fn() }) as unknown as Event;

describe('ProfileDetailsViewModel', () => {
    let subject: ProfileDetailsViewModel;
    let untrusted: FakeForm;
    let form: FakeForm;

    beforeEach(() => {
        forms.length = 0;
        router.post.mockClear();
        subject = new ProfileDetailsViewModel(42, details());
        [untrusted, form] = forms;
    });

    it('fills the form from the details, with an empty phone instead of null', () => {
        expect(form).toMatchObject({
            legal_name: 'Ben Kenobi',
            display_name: 'TK-1138',
            email: 'ben@example.com',
            phone: '',
            membership_status: 'active',
        });
        expect(untrusted).toMatchObject({ untrusted_reason: '', review_costumes: false });
    });

    it('saves the profile and reloads the form from the fresh details', () => {
        subject.submit(event());

        const [url, options] = form.post.mock.calls[0];
        expect(url).toBe('/admin.troopers.profile.update?trooper=42');

        options.onSuccess({
            props: { results: { details: details({ phone: '555-0100', membership_status: 'retired' }) } },
        });

        expect(form.defaults).toHaveBeenCalledWith(
            expect.objectContaining({ phone: '555-0100', membership_status: 'retired' }),
        );
        expect(form.reset).toHaveBeenCalled();
        expect(untrusted.reset).toHaveBeenCalled();
    });

    it('leaves the form alone when the reload has no details', () => {
        subject.submit(event());

        form.post.mock.calls[0][1].onSuccess({ props: { results: undefined } });
        form.post.mock.calls[0][1].onSuccess({ props: { results: {} as ProfilePageData } });

        expect(form.defaults).not.toHaveBeenCalled();
    });

    it('marks and clears untrusted', () => {
        subject.markUntrusted(event());
        subject.clearUntrusted();

        expect(untrusted.post.mock.calls.map(([url]) => url)).toEqual([
            '/admin.troopers.untrusted?trooper=42',
            '/admin.troopers.trusted?trooper=42',
        ]);
    });

    it.each([
        ['void', 'Void trooper', 'Void'],
        ['unvoid', 'Restore trooper', 'Restore'],
        ['rip', 'Mark R.I.P.', 'Mark R.I.P.'],
        ['unrip', 'Unmark R.I.P.', 'Unmark R.I.P.'],
    ] as const)('asks before %s, then posts it', (action, title, label) => {
        expect(subject.is_confirming).toBe(false);

        subject.action(action);

        expect(subject.is_confirming).toBe(true);
        expect(subject.confirm_prompt).toMatchObject({ title, label });

        subject.confirm();

        expect(subject.is_confirming).toBe(false);
        expect(router.post).toHaveBeenCalledWith(
            `/admin.troopers.${action}?trooper=42`,
            {},
            expect.objectContaining({ only: ['flash', 'results'] }),
        );
    });

    it('posts nothing when the question is cancelled', () => {
        subject.action('void');
        subject.cancel();
        subject.confirm();

        expect(subject.is_confirming).toBe(false);
        expect(router.post).not.toHaveBeenCalled();
    });
});
