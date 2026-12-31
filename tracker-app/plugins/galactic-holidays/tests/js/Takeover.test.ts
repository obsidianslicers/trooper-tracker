// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { SHOWS } from '../../resources/svelte/models/shows';
import { installTakeover } from '../../resources/svelte/models/Takeover';

// a page of its own for each test, so one test's listeners don't answer another's clicks
let page: Document;
let root: HTMLElement;
const SEEN = 'tracker-takeover-seen';
const OFF = 'tracker-takeover-off';

function open(day: string, state: Record<string, string> = {}): void {
    Object.assign(root.dataset, { takeoverDay: day, takeoverDate: '2027-05-04' }, state);
    installTakeover(page);
}

function press(action: string): void {
    page.querySelector<HTMLElement>(`[data-takeover-action="${action}"]`)!.click();
}

describe('installTakeover', () => {
    let reduced = false;

    beforeEach(() => {
        vi.useFakeTimers({
            toFake: ['setTimeout', 'clearTimeout', 'requestAnimationFrame', 'cancelAnimationFrame', 'performance', 'Date'],
        });
        vi.setSystemTime(new Date('2027-05-04T12:00:00Z'));
        vi.stubGlobal('matchMedia', () => ({ matches: reduced, addEventListener: vi.fn() }));
        vi.stubGlobal('scrollTo', vi.fn());
        HTMLCanvasElement.prototype.getContext = vi.fn(() => null) as never;
        reduced = false;
        localStorage.clear();
        page = document.implementation.createHTMLDocument();
        root = page.documentElement;
        page.body.innerHTML = `
            <canvas class="takeover-backdrop"></canvas><canvas class="takeover-stage"></canvas>
            <div class="takeover-words"></div>
            <div class="takeover-controls">
                ${['skip', 'replay', 'pause', 'off', 'on']
                    .map((action) => `<button data-takeover-action="${action}"></button>`)
                    .join('')}
            </div>`;
    });

    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('does nothing on other days', () => {
        expect(installTakeover(page)).toBeNull();
    });

    it('plays the entrance, then leaves the day on and remembers it was seen', () => {
        open('fourth', { entrance: 'waiting' });
        expect(root.dataset.entrance).toBe('playing');
        expect(localStorage.getItem(SEEN)).toBe('2027-05-04fourth');

        vi.advanceTimersByTime(5000);
        expect(root.dataset.entrance).toBeUndefined();
        expect(root.dataset.takeover).toBe('fourth');
    });

    it.each(Object.keys(SHOWS))('plays the whole entrance of %s and ends on the page', (day) => {
        const show = SHOWS[day](root);
        open(day, { entrance: 'waiting' });

        vi.advanceTimersByTime((show.length - 0.3) * 1000);
        expect(root.dataset.entrance).toBeDefined();
        expect(root.dataset.takeover).toBe(day);

        vi.advanceTimersByTime(1000);
        expect(root.dataset.entrance).toBeUndefined();
        expect(root.dataset.takeover).toBe(day);
    });

    it('swaps words on April Fools\' Day, and puts them back when it is turned off', () => {
        page.body.insertAdjacentHTML('beforeend', `<h1>Troops</h1>
            <div id="galactic-holidays-words" data-words='{"Troops":"Away Missions"}'></div>`);
        open('april_fools', { takeover: 'april_fools' });
        expect(page.querySelector('h1')!.textContent).toBe('Away Missions');

        press('off');
        expect(page.querySelector('h1')!.textContent).toBe('Troops');

        press('on');
        expect(page.querySelector('h1')!.textContent).toBe('Away Missions');
    });

    it('shows the trooper\'s own page until the Empire seizes it', () => {
        open('fifth', { entrance: 'waiting' });
        vi.advanceTimersByTime(1000);
        expect(root.dataset.takeover).toBeUndefined();

        vi.advanceTimersByTime(1500);
        expect(root.dataset.takeover).toBe('fifth');
        expect(root.dataset.entrance).toBe('playing');
    });

    it('skips the entrance on a key press', () => {
        open('fifth', { entrance: 'waiting' });
        page.body.dispatchEvent(new KeyboardEvent('keydown', { key: 'Escape', bubbles: true }));

        expect(root.dataset.entrance).toBeUndefined();
        expect(root.dataset.takeover).toBe('fifth');
    });

    it('gives the trooper their own theme back for the day, and turns it on again', () => {
        open('fourth', { takeover: 'fourth' });
        press('off');
        expect(root.dataset.takeover).toBeUndefined();
        expect(localStorage.getItem(OFF)).toBe('2027-05-04fourth');

        press('on');
        expect(root.dataset.takeover).toBe('fourth');
        expect(localStorage.getItem(OFF)).toBeNull();
    });

    it('stops drawing while paused', () => {
        open('fourth', { takeover: 'fourth' });
        press('pause');
        expect(vi.getTimerCount()).toBe(0);

        press('pause');
        expect(vi.getTimerCount()).toBe(1);
    });

    it('stands still when the device asks for less motion', () => {
        reduced = true;
        open('fourth', { takeover: 'fourth' });

        expect(vi.getTimerCount()).toBe(0);
    });

    it('goes back to normal at midnight on a page left open', () => {
        open('fourth', { takeover: 'fourth', takeoverEndsAt: String(Date.now() + 60_000) });
        vi.advanceTimersByTime(59_000);
        expect(root.dataset.takeover).toBe('fourth');

        vi.advanceTimersByTime(2000);
        expect(root.dataset.takeover).toBeUndefined();
        expect(page.querySelector('.takeover-controls')).toBeNull();
    });
});
