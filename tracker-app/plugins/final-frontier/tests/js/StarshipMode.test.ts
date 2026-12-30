// @vitest-environment jsdom
import { beforeEach, describe, expect, it, vi } from 'vitest';
import { StarshipMode } from '../../resources/svelte/models/StarshipMode';

const props = { off_key: 'final-frontier-off-2027', words: { Troops: 'Away Missions' } };

function fakeStorage(values: Record<string, string> = {}) {
    return {
        getItem: (key: string) => values[key] ?? null,
        setItem: vi.fn((key: string, value: string) => void (values[key] = value)),
        removeItem: vi.fn((key: string) => void delete values[key]),
    };
}

describe('StarshipMode', () => {
    let doc: Document;

    beforeEach(() => {
        doc = document.implementation.createHTMLDocument();
        doc.body.innerHTML = `
            <h1>Troops</h1>
            <button type="button" class="btn" data-ff-action="off">Back</button>
            <button type="button" class="btn" data-ff-action="on">On</button>`;
    });

    it('turns the page into a starship unless switched off', () => {
        new StarshipMode(props, fakeStorage(), vi.fn()).start(doc);

        expect(doc.documentElement.classList.contains('ff-on')).toBe(true);
        expect(doc.querySelector('h1')!.textContent).toBe('Away Missions');
    });

    it('leaves the page alone for a trooper who switched it off', () => {
        new StarshipMode(props, fakeStorage({ [props.off_key]: '1' }), vi.fn()).start(doc);

        expect(doc.documentElement.classList.contains('ff-on')).toBe(false);
        expect(doc.querySelector('h1')!.textContent).toBe('Troops');
    });

    it('remembers the switch and reloads the page', () => {
        const storage = fakeStorage();
        const reload = vi.fn();
        new StarshipMode(props, storage, reload).start(doc);

        doc.querySelector<HTMLElement>('[data-ff-action="off"]')!.click();

        expect(storage.setItem).toHaveBeenCalledWith(props.off_key, '1');
        expect(reload).toHaveBeenCalledOnce();

        doc.querySelector<HTMLElement>('[data-ff-action="on"]')!.click();

        expect(storage.removeItem).toHaveBeenCalledWith(props.off_key);
    });
});
