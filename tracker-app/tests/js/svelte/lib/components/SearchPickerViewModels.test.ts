import { afterEach, describe, expect, it, vi } from 'vitest';

vi.mock('$lib/utils', () => ({ getRoute: (name: string) => `/${name}` }));

import { CostumePickerViewModel } from '../../../../../resources/svelte/lib/components/models/CostumePickerViewModel.svelte';
import { TrooperPickerViewModel } from '../../../../../resources/svelte/lib/components/models/TrooperPickerViewModel.svelte';

const clone = { id: 5, name: 'Clone Trooper', organizations: [{ id: 1, name: '501st' }] };
const trooper = { id: 7, legal_name: 'Ben Kenobi', display_name: 'TK-7', email: 'ben@example.com' };

/** A fetch that answers each call in turn, holding each answer until it is released. */
function deferredFetch() {
    const pending: { resolve: (rows: unknown) => void; reject: (e: Error) => void }[] = [];
    const fetch = vi.fn(() => new Promise((resolve, reject) => {
        pending.push({
            resolve: (rows) => resolve({ json: () => Promise.resolve(rows) }),
            reject,
        });
    }));
    vi.stubGlobal('fetch', fetch);

    return { fetch, pending };
}

afterEach(() => {
    vi.unstubAllGlobals();
    vi.useRealTimers();
});

describe('CostumePickerViewModel', () => {
    it('has defaults the picker can show', () => {
        const subject = new CostumePickerViewModel();

        expect(subject.options).toMatchObject({
            label: null,
            placeholder: 'No costume selected',
            modal_title: 'Select Costume',
            debounce_ms: 350,
        });
    });

    it('waits for two letters and a pause before searching', () => {
        vi.useFakeTimers();
        const { fetch } = deferredFetch();
        const subject = new CostumePickerViewModel(() => ({ debounce_ms: 100 }));

        subject.scheduleSearch('c');
        vi.advanceTimersByTime(500);
        expect(fetch).not.toHaveBeenCalled();

        subject.scheduleSearch('cl');
        subject.scheduleSearch('clo');
        vi.advanceTimersByTime(100);

        expect(fetch).toHaveBeenCalledTimes(1);
        expect(fetch).toHaveBeenCalledWith('/search.costumes?search_term=clo');
        expect(subject.is_loading).toBe(true);
    });

    it('shows the results of the latest search only', async () => {
        const { pending } = deferredFetch();
        const subject = new CostumePickerViewModel();

        const first = subject.runSearch('clo');
        const second = subject.runSearch('clone');
        pending[1].resolve([clone]);
        await second;
        pending[0].resolve([{ id: 9, name: 'Old', organizations: [] }]);
        await first;

        expect(subject.costumes).toEqual([clone]);
        expect(subject.is_loading).toBe(false);
    });

    it('says when the search fails', async () => {
        const { pending } = deferredFetch();
        const subject = new CostumePickerViewModel();

        const search = subject.runSearch('clone');
        pending[0].reject(new Error('offline'));
        await search;

        expect(subject.costumes).toEqual([]);
        expect(subject.error_message).toBe('Unable to search costumes right now.');
        expect(subject.is_loading).toBe(false);
    });

    it('ignores a failed search that was replaced', async () => {
        const { pending } = deferredFetch();
        const subject = new CostumePickerViewModel();

        const search = subject.runSearch('clone');
        subject.scheduleSearch('');
        pending[0].reject(new Error('offline'));
        await search;

        expect(subject.error_message).toBe('');
    });

    it('picks a costume, closing the search, and clears it again', () => {
        const onSelected = vi.fn();
        const subject = new CostumePickerViewModel(() => ({ onSelected }));
        subject.openModal();
        subject.term = 'clone';
        subject.costumes = [clone];

        expect(subject.selectCostume(clone)).toBe(clone);
        expect(subject).toMatchObject({ show_modal: false, term: '', costumes: [] });
        expect(onSelected).toHaveBeenLastCalledWith(clone);

        expect(subject.clearSelection()).toBeNull();
        expect(onSelected).toHaveBeenLastCalledWith(null);
    });

    it('drops a pending search when closed', () => {
        vi.useFakeTimers();
        const { fetch } = deferredFetch();
        const subject = new CostumePickerViewModel();

        subject.scheduleSearch('clone');
        subject.closeModal();
        vi.advanceTimersByTime(1000);

        expect(fetch).not.toHaveBeenCalled();
    });
});

describe('TrooperPickerViewModel', () => {
    it('needs three letters to search, except to list friends', async () => {
        const { fetch, pending } = deferredFetch();
        const subject = new TrooperPickerViewModel(() => ({ mode: 'admin' }));
        const friends = new TrooperPickerViewModel(() => ({ mode: 'friends' }));

        await subject.runSearch('tk');
        const listing = friends.runSearch('  ');
        pending[0].resolve([trooper]);
        await listing;

        expect(fetch).toHaveBeenCalledTimes(1);
        expect(fetch).toHaveBeenCalledWith('/search.troopers?search_term=%20%20&search_mode=friends');
        expect(friends.troopers).toEqual([trooper]);
    });

    it('searches after a pause, sending no mode when it has none', () => {
        vi.useFakeTimers();
        const { fetch } = deferredFetch();
        const subject = new TrooperPickerViewModel(() => ({ debounce_ms: 50 }));

        subject.scheduleSearch('kenobi');
        vi.advanceTimersByTime(50);

        expect(fetch).toHaveBeenCalledWith('/search.troopers?search_term=kenobi&search_mode=none');
    });

    it('keeps only the latest results and says when a search fails', async () => {
        const { pending } = deferredFetch();
        const subject = new TrooperPickerViewModel();

        const stale = subject.runSearch('ken');
        const latest = subject.runSearch('kenobi');
        pending[0].resolve([{ ...trooper, id: 1 }]);
        await stale;
        pending[1].reject(new Error('offline'));
        await latest;

        expect(subject.troopers).toEqual([]);
        expect(subject.error_message).toBe('Unable to search troopers right now.');
        expect(subject.is_loading).toBe(false);
    });

    it('ignores a failure from a search that was replaced', async () => {
        const { pending } = deferredFetch();
        const subject = new TrooperPickerViewModel();

        const stale = subject.runSearch('ken');
        subject.closeModal();
        pending[0].reject(new Error('offline'));
        await stale;

        expect(subject.error_message).toBe('');
    });

    it('clears results, errors and anything in flight when the search is emptied', async () => {
        vi.useFakeTimers();
        const { fetch } = deferredFetch();
        const subject = new TrooperPickerViewModel();
        subject.troopers = [trooper];
        subject.error_message = 'Unable to search troopers right now.';
        subject.scheduleSearch('kenobi');
        const sequence = subject.request_sequence;

        subject.resetSearchForEmptyQuery();
        vi.advanceTimersByTime(1000);

        expect(fetch).not.toHaveBeenCalled();
        expect(subject).toMatchObject({ troopers: [], error_message: '', is_loading: false });
        expect(subject.request_sequence).toBe(sequence + 1);
    });

    it('leaves the request count alone when nothing was pending', () => {
        const subject = new TrooperPickerViewModel();

        subject.resetSearchForEmptyQuery();

        expect(subject.request_sequence).toBe(0);
    });

    it('picks a trooper and clears the choice', () => {
        const onSelected = vi.fn();
        const subject = new TrooperPickerViewModel(() => ({ onSelected }));
        subject.openModal();

        subject.selectTrooper(trooper);

        expect(subject.selected_trooper).toBe(trooper);
        expect(subject.show_modal).toBe(false);
        expect(onSelected).toHaveBeenCalledWith(trooper);
        expect(subject.clearSelection()).toBeNull();
        expect(subject.selected_trooper).toBeNull();
    });
});
