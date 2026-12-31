// @vitest-environment jsdom
import { afterEach, describe, expect, it } from 'vitest';
import { makeSwapper, swapWordsIn } from '../../resources/svelte/models/WordSwapper';

const words = {
    'Command Staff': 'Bridge Crew',
    Troopers: 'Crew',
    Trooper: 'Crew Member',
    Troops: 'Away Missions',
    Troop: 'Away Mission',
    'Sign Up': 'Engage',
};

const flush = () => new Promise((resolve) => setTimeout(resolve, 0));

describe('makeSwapper', () => {
    const swap = makeSwapper(words);

    it('swaps whole words in the case they were written', () => {
        expect(swap('Troops')).toBe('Away Missions');
        expect(swap('TROOPS')).toBe('AWAY MISSIONS');
        expect(swap('your troops')).toBe('your away missions');
        expect(swap('Sign up')).toBe('Engage');
    });

    it('prefers the longest phrase and the plural', () => {
        expect(swap('Command Staff and Troopers')).toBe('Bridge Crew and Crew');
    });

    it('leaves words inside other words alone', () => {
        expect(swap('Stormtroopers troop daily')).toBe('Stormtroopers away mission daily');
    });

    it('changes nothing twice', () => {
        const once = swap('Trooper troops with Command Staff');

        expect(swap(once)).toBe(once);
    });

    it('changes nothing without words', () => {
        expect(makeSwapper({})('Troops')).toBe('Troops');
    });
});

describe('swapWordsIn', () => {
    let stop = () => {};

    afterEach(() => {
        stop();
        document.body.innerHTML = '';
    });

    it('swaps the page now and text drawn later, but not form fields or kept parts', async () => {
        document.body.innerHTML = `
            <h1>Troops</h1>
            <textarea>Troops</textarea>
            <div data-ff-keep><span>Troops</span></div>`;

        stop = swapWordsIn(document.body, words);

        expect(document.querySelector('h1')!.textContent).toBe('Away Missions');
        expect(document.querySelector('textarea')!.value).toBe('Troops');
        expect(document.querySelector('[data-ff-keep] span')!.textContent).toBe('Troops');

        const added = document.body.appendChild(document.createElement('p'));
        added.textContent = 'Sign up, trooper';
        await flush();

        expect(added.textContent).toBe('Engage, crew member');

        added.firstChild!.nodeValue = 'Command Staff';
        await flush();

        expect(added.textContent).toBe('Bridge Crew');
    });

    it('puts the page\'s own words back when stopped, but leaves text the page has changed since', async () => {
        document.body.innerHTML = '<h1>Troops</h1><p>Troopers</p>';
        stop = swapWordsIn(document.body, words);
        document.querySelector('p')!.firstChild!.nodeValue = 'Nobody';
        await flush();
        stop();

        expect(document.querySelector('h1')!.textContent).toBe('Troops');
        expect(document.querySelector('p')!.textContent).toBe('Nobody');
    });
});
