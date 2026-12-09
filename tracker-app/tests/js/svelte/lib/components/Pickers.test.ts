// @vitest-environment jsdom
import { fireEvent, render, screen } from '@testing-library/svelte';
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';

vi.mock('bootstrap', () => ({
    Modal: class {
        constructor(public element: HTMLElement) {}
        show() {}
        hide() {}
        dispose() {}
    },
}));
vi.mock('$lib/utils', () => ({ getRoute: (name: string) => `/${name}` }));

import CostumePicker from '../../../../../resources/svelte/lib/components/CostumePicker.svelte';
import OrganizationPicker from '../../../../../resources/svelte/lib/components/OrganizationPicker.svelte';
import TrooperPicker from '../../../../../resources/svelte/lib/components/TrooperPicker.svelte';

const clone = { id: 5, name: 'Clone Trooper', organizations: [{ id: 1, name: '501st' }, { id: 2, name: 'Mando Mercs' }] };

const organizations = [
    { value: 1, label: 'Midwest Garrison' },
    { value: 2, label: '— Blurrg Squad' },
];

describe('CostumePicker', () => {
    beforeEach(() => {
        vi.useFakeTimers();
        vi.stubGlobal('fetch', vi.fn(() => Promise.resolve({ json: () => Promise.resolve([clone]) })));
    });

    afterEach(() => {
        vi.unstubAllGlobals();
        vi.useRealTimers();
    });

    it('shows the placeholder until a costume is picked', () => {
        render(CostumePicker, { label: 'Costume' });

        expect((screen.getByLabelText('Costume') as HTMLInputElement).value).toBe('No costume selected');
        expect(screen.queryByRole('button', { name: 'Clear' })).toBeNull();
    });

    it('searches as the trooper types and picks a costume', async () => {
        const onSelected = vi.fn();
        render(CostumePicker, { label: 'Costume', onSelected });

        await fireEvent.click(screen.getByLabelText('Costume'));
        await fireEvent.input(screen.getByLabelText('Search'), { target: { value: 'clone' } });
        await vi.advanceTimersByTimeAsync(350);

        const result = await screen.findByText('Clone Trooper', { exact: false });
        expect(screen.getByText(/501st, Mando Mercs/)).toBeTruthy();

        await fireEvent.click(result.closest('button')!);

        expect(onSelected).toHaveBeenCalledWith(clone);
        expect((screen.getByLabelText('Costume') as HTMLInputElement).value).toBe('Clone Trooper (ID: 5)');
    });

    it('opens from the keyboard', async () => {
        render(CostumePicker, { label: 'Costume' });

        await fireEvent.keyDown(screen.getByLabelText('Costume'), { key: 'Enter' });
        await fireEvent.input(screen.getByLabelText('Search'), { target: { value: 'clone' } });
        await vi.advanceTimersByTimeAsync(350);

        expect(fetch).toHaveBeenCalled();
    });

    it('clears a picked costume', async () => {
        const onSelected = vi.fn();
        render(CostumePicker, { label: 'Costume', selected: clone, onSelected });

        await fireEvent.click(screen.getByRole('button', { name: 'Clear' }));

        expect(onSelected).toHaveBeenCalledWith(null);
        expect((screen.getByLabelText('Costume') as HTMLInputElement).value).toBe('No costume selected');
    });

    it('shows its errors', () => {
        render(CostumePicker, { label: 'Costume', errors: ['Pick a costume.'] });

        expect(screen.getByText('Pick a costume.')).toBeTruthy();
        expect(screen.getByLabelText('Costume').classList.contains('is-invalid')).toBe(true);
    });
});

describe('TrooperPicker as a field', () => {
    const kenobi = { id: 7, legal_name: 'Ben Kenobi', display_name: 'TK-7', email: 'ben@example.com' };

    beforeEach(() => {
        vi.useFakeTimers();
        vi.stubGlobal('fetch', vi.fn(() => Promise.resolve({ json: () => Promise.resolve([kenobi]) })));
    });

    afterEach(() => {
        vi.unstubAllGlobals();
        vi.useRealTimers();
    });

    const search = async (term: string) => {
        await fireEvent.input(screen.getByLabelText('Search'), { target: { value: term } });
        await vi.advanceTimersByTimeAsync(350);
    };

    it('searches and fills the field with the picked trooper', async () => {
        const onSelected = vi.fn();
        render(TrooperPicker, { label: 'Trooper', mode: 'admin', onSelected });
        expect((screen.getByLabelText('Trooper') as HTMLInputElement).value).toBe('No trooper selected');

        await fireEvent.keyDown(screen.getByLabelText('Trooper'), { key: 'Enter' });
        await search('kenobi');

        expect(screen.getByText(/ben@example.com/)).toBeTruthy();
        await fireEvent.click(screen.getByText('Ben Kenobi', { exact: false }).closest('button')!);

        expect(onSelected).toHaveBeenCalledWith(kenobi);
        expect((screen.getByLabelText('Trooper') as HTMLInputElement).value).toBe('Ben Kenobi');
        expect(screen.getByRole('button', { name: 'Clear' })).toBeTruthy();
    });

    it('shows the display name only outside admin searches', async () => {
        render(TrooperPicker, { label: 'Trooper', mode: 'moderated' });

        await fireEvent.click(screen.getByLabelText('Trooper'));
        await search('kenobi');

        expect(screen.getByText('(TK-7)')).toBeTruthy();
        expect(screen.queryByText(/ben@example.com/)).toBeNull();
    });

    it('says when nobody matches', async () => {
        vi.stubGlobal('fetch', vi.fn(() => Promise.resolve({ json: () => Promise.resolve([]) })));
        render(TrooperPicker, { label: 'Trooper' });

        await fireEvent.click(screen.getByLabelText('Trooper'));
        await search('nobody');

        expect(screen.getByText('No troopers matched your search.')).toBeTruthy();
    });

    it('says when the search fails', async () => {
        vi.stubGlobal('fetch', vi.fn(() => Promise.reject(new Error('offline'))));
        render(TrooperPicker, { label: 'Trooper' });

        await fireEvent.click(screen.getByLabelText('Trooper'));
        await search('kenobi');

        expect(screen.getByRole('alert', { hidden: true }).textContent).toContain('Unable to search troopers right now.');
    });

    it('clears the picked trooper', async () => {
        render(TrooperPicker, { label: 'Trooper' });
        await fireEvent.click(screen.getByLabelText('Trooper'));
        await search('kenobi');
        await fireEvent.click(screen.getByText('Ben Kenobi', { exact: false }).closest('button')!);

        await fireEvent.click(screen.getByRole('button', { name: 'Clear' }));

        expect((screen.getByLabelText('Trooper') as HTMLInputElement).value).toBe('No trooper selected');
        expect(screen.queryByRole('button', { name: 'Clear' })).toBeNull();
    });

    it('cannot be cleared when it is not clearable, and shows its errors', () => {
        render(TrooperPicker, { label: 'Trooper', selected: kenobi, clearable: false, errors: 'Pick a trooper.' });

        expect(screen.queryByRole('button', { name: 'Clear' })).toBeNull();
        expect(screen.getByText('Pick a trooper.')).toBeTruthy();
    });
});

describe('OrganizationPicker', () => {
    it('shows the picked organization by name', () => {
        render(OrganizationPicker, { options: organizations, value: 2, label: 'Hosted by' });

        expect((screen.getByLabelText('Hosted by') as HTMLInputElement).value).toBe('Blurrg Squad');
    });

    it('shows the placeholder before one is picked', () => {
        render(OrganizationPicker, { options: organizations, label: 'Hosted by' });

        expect((screen.getByLabelText('Hosted by') as HTMLInputElement).value).toBe('Select an Organization');
    });

    it('lists the levels indented, and plain names while searching', async () => {
        const { container } = render(OrganizationPicker, { options: organizations, label: 'Hosted by' });

        await fireEvent.keyDown(screen.getByLabelText('Hosted by'), { key: ' ' });
        const names = () => Array.from(container.ownerDocument.querySelectorAll('.list-group-item')).map((b) => b.textContent?.trim());

        expect(names()).toEqual(['Midwest Garrison', '— Blurrg Squad']);

        await fireEvent.input(screen.getByLabelText('Search'), { target: { value: 'blurrg' } });

        expect(names()).toEqual(['Blurrg Squad']);

        await fireEvent.input(screen.getByLabelText('Search'), { target: { value: 'endor' } });

        expect(screen.getByText('No organizations matched your search.')).toBeTruthy();
    });

    it('picks an organization', async () => {
        render(OrganizationPicker, { options: organizations, label: 'Hosted by' });

        await fireEvent.click(screen.getByLabelText('Hosted by'));
        await fireEvent.click(screen.getByText('— Blurrg Squad'));

        expect((screen.getByLabelText('Hosted by') as HTMLInputElement).value).toBe('Blurrg Squad');
    });

    it('shows its errors', () => {
        render(OrganizationPicker, { options: organizations, label: 'Hosted by', errors: 'Pick one.' });

        expect(screen.getByText('Pick one.')).toBeTruthy();
        expect(screen.getByLabelText('Hosted by').classList.contains('is-invalid')).toBe(true);
    });
});
