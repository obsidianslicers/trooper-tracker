import { beforeEach, describe, expect, it, vi } from 'vitest';

const { router, toast } = vi.hoisted(() => ({
    router: { post: vi.fn(), get: vi.fn() },
    toast: { success: vi.fn(), danger: vi.fn() },
}));

vi.mock('@inertiajs/svelte', () => ({ router, useForm: vi.fn() }));
vi.mock('ziggy-js', () => ({
    route: (name: string, params: Record<string, unknown> = {}) =>
        `/${name}?${new URLSearchParams(params as Record<string, string>).toString()}`,
}));
vi.mock('../../../../../../resources/svelte/lib/states/toast-state.svelte', () => ({ default: toast }));

import {
    MissingCreditsViewModel,
    type MissingCreditRow,
    type MissingCreditsPageData,
} from '../../../../../../resources/svelte/pages/admin/service-records/models/vms/MissingCreditsViewModel.svelte';

const row = (id: number, overrides: Partial<MissingCreditRow> = {}): MissingCreditRow => ({
    event_trooper_id: id,
    trooper_id: 7,
    trooper_name: 'TK-1138',
    event_name: 'Hoth Day Parade',
    shift_label: '10:00 AM',
    costume_name: 'Stormtrooper',
    org_options: [{ id: 1, name: '501st' }],
    has_orphaned_db_value: false,
    fallback_org_options: [],
    trooper_has_no_club_membership: false,
    ...overrides,
});

const pageData = (overrides: Partial<MissingCreditsPageData> = {}): MissingCreditsPageData => ({
    rows: [row(10), row(11)],
    total: 2,
    next_offset: 2,
    has_more: false,
    filtered_trooper: null,
    ...overrides,
});

const fallbackRow = row(12, { org_options: [], fallback_org_options: [{ id: 2, name: 'Rebel Legion' }] });

describe('MissingCreditsViewModel', () => {
    beforeEach(() => {
        router.post.mockClear();
        router.get.mockClear();
        toast.success.mockClear();
        toast.danger.mockClear();
    });

    it('offers the costume clubs, or every club when the costume has none', () => {
        const subject = new MissingCreditsViewModel(pageData());

        expect(subject.optionsFor(row(1))).toEqual([{ id: 1, name: '501st' }]);
        expect(subject.isFallback(row(1))).toBe(false);
        expect(subject.optionsFor(fallbackRow)).toEqual([{ id: 2, name: 'Rebel Legion' }]);
        expect(subject.isFallback(fallbackRow)).toBe(true);
        expect(subject.isFallback(row(2, { org_options: [] }))).toBe(false);
    });

    it('links the trooper and clearing the filter', () => {
        const subject = new MissingCreditsViewModel(pageData());

        expect(subject.trooperServiceRecordRoute(7)).toBe('/service-records.trooper?trooper=7');
        expect(subject.clear_filter_route).toBe('/admin.service-records.missing-credits.index?');
    });

    it('toggles the clubs picked for each row', () => {
        const subject = new MissingCreditsViewModel(pageData());
        const first = subject.rows[0];

        subject.toggleOrg(first, 1);
        subject.toggleOrg(first, 3);

        expect(subject.isSelected(first, 1)).toBe(true);
        expect(subject.isSelected(subject.rows[1], 1)).toBe(false);

        subject.toggleOrg(first, 1);

        expect(subject.isSelected(first, 1)).toBe(false);
        expect(subject.isSelected(first, 3)).toBe(true);
    });

    it('asks for a club before assigning', () => {
        const subject = new MissingCreditsViewModel(pageData());

        subject.assign(subject.rows[0]);

        expect(toast.danger).toHaveBeenCalledWith('Select at least one organization first.');
        expect(router.post).not.toHaveBeenCalled();
    });

    it('assigns the credit and drops the row', () => {
        const subject = new MissingCreditsViewModel(pageData());
        subject.toggleOrg(subject.rows[0], 1);

        subject.assign(subject.rows[0]);

        expect(subject.assigning_id).toBe(10);
        const [url, data, options] = router.post.mock.calls[0];
        expect(url).toBe('/admin.service-records.missing-credits.assign?event_trooper=10');
        expect(data).toEqual({ organization_ids: [1], is_override: false });

        options.onSuccess();
        options.onFinish();

        expect(subject.rows.map((r) => r.event_trooper_id)).toEqual([11]);
        expect(subject.total).toBe(1);
        expect(subject.assigning_id).toBeNull();
        expect(toast.success).toHaveBeenCalledWith('Credit assigned for TK-1138.');
    });

    it('marks a fallback club as an override', () => {
        const subject = new MissingCreditsViewModel(pageData({ rows: [fallbackRow], total: 0 }));
        subject.toggleOrg(fallbackRow, 2);

        subject.assign(fallbackRow);
        router.post.mock.calls[0][2].onSuccess();

        expect(router.post.mock.calls[0][1]).toEqual({ organization_ids: [2], is_override: true });
        expect(subject.total).toBe(0);
    });

    it('shows the first error when assigning fails', () => {
        const subject = new MissingCreditsViewModel(pageData());
        subject.toggleOrg(subject.rows[0], 1);
        subject.assign(subject.rows[0]);
        const { onError } = router.post.mock.calls[0][2];

        onError({ organization_ids: 'That club is closed.' });
        onError({ organization_ids: ['Pick a club.', 'Another'] });
        onError({});

        expect(toast.danger.mock.calls.map(([message]) => message)).toEqual([
            'That club is closed.',
            'Pick a club.',
            "Couldn't assign credit — please try again.",
        ]);
        expect(subject.rows).toHaveLength(2);
    });

    it('loads the next page for the filtered trooper and appends it', () => {
        const subject = new MissingCreditsViewModel(
            pageData({ has_more: true, filtered_trooper: { id: 7, display_name: 'TK-1138' } }),
        );

        subject.loadMore();
        subject.loadMore();

        expect(router.get).toHaveBeenCalledTimes(1);
        const [url, data, options] = router.get.mock.calls[0];
        expect(url).toBe('/admin.service-records.missing-credits.index?');
        expect(data).toEqual({ offset: 2, trooper_id: 7 });
        expect(options.only).toEqual(['rows', 'total', 'next_offset', 'has_more']);

        options.onSuccess({ props: { rows: [row(20)], total: 3, next_offset: 3, has_more: false } });
        options.onFinish();

        expect(subject.rows.map((r) => r.event_trooper_id)).toEqual([10, 11, 20]);
        expect(subject.isSelected(subject.rows[2], 1)).toBe(false);
        expect(subject).toMatchObject({ total: 3, next_offset: 3, has_more: false, loading_more: false });
    });

    it('loads without a trooper filter and reports a failed load', () => {
        const subject = new MissingCreditsViewModel(pageData({ has_more: true }));

        subject.loadMore();
        const [, data, options] = router.get.mock.calls[0];
        options.onError();

        expect(data).toEqual({ offset: 2 });
        expect(toast.danger).toHaveBeenCalledWith("Couldn't load more — please try again.");
    });

    it('does not load past the last page', () => {
        new MissingCreditsViewModel(pageData({ has_more: false })).loadMore();

        expect(router.get).not.toHaveBeenCalled();
    });
});
