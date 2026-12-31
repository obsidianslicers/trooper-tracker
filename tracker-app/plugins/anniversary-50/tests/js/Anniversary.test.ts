// @vitest-environment jsdom
import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { installAnniversary } from '../../resources/svelte/models/Anniversary';
import { CUES } from '../../resources/svelte/models/TrenchRun';

const DATE = '2027-05-25';
const root = document.documentElement;

let frames: FrameRequestCallback[] = [];
let now = 0;
let listeners: AbortController;

function play(seconds: number): void {
    for (let i = 0; i < Math.ceil(seconds / 0.05); i++) {
        now += 50;
        const due = frames;
        frames = [];
        due.forEach((frame) => frame(now));
    }
}

function press(action: string): void {
    document.querySelector<HTMLElement>(`[data-anniversary-action="${action}"]`)?.click();
}

function open({ entrance = true, reduced = false, ends_at = 0 } = {}): void {
    root.dataset.anniversaryDate = DATE;
    root.dataset.anniversary = 'on';

    if (entrance) {
        root.dataset.anniversaryEntrance = 'waiting';
    }

    if (ends_at) {
        root.dataset.anniversaryEndsAt = String(ends_at);
    }

    vi.stubGlobal('matchMedia', () => ({ matches: reduced, addEventListener: vi.fn() }));
    installAnniversary(document);
}

describe('Anniversary', () => {
    beforeEach(() => {
        frames = [];
        now = 0;
        localStorage.clear();
        listeners = new AbortController();
        // each test's page listens on the same document, so its listeners go when it ends
        const add = document.addEventListener.bind(document);
        vi.spyOn(document, 'addEventListener').mockImplementation((type: string, listener: unknown) => {
            add(type, listener as EventListener, { signal: listeners.signal });
        });
        vi.spyOn(HTMLCanvasElement.prototype, 'getContext').mockReturnValue(null);
        vi.spyOn(performance, 'now').mockImplementation(() => now);
        vi.spyOn(window, 'scrollTo').mockImplementation(() => undefined);
        vi.stubGlobal('requestAnimationFrame', (frame: FrameRequestCallback) => frames.push(frame));
        vi.stubGlobal('cancelAnimationFrame', () => (frames = []));
        document.body.innerHTML = `
            <canvas class="anniversary-sky"></canvas><canvas class="anniversary-stage"></canvas>
            <div class="anniversary-years"></div>
            <div class="anniversary-controls">
                ${['replay', 'pause', 'off', 'on'].map((a) => `<button data-anniversary-action="${a}"></button>`).join('')}
            </div>`;
    });

    afterEach(() => {
        listeners.abort();
        vi.useRealTimers();
        vi.restoreAllMocks();
        vi.unstubAllGlobals();
        Object.keys(root.dataset).forEach((key) => delete root.dataset[key]);
    });

    it('does nothing on a page without the celebration', () => {
        expect(installAnniversary(document)).toBeNull();
    });

    it('plays the entrance once, then shows the page', () => {
        open();
        expect(root.dataset.anniversaryEntrance).toBe('playing');
        expect(localStorage.getItem('tracker-anniversary-seen')).toBe(DATE);

        play(CUES.fade + 0.2);
        expect(root.dataset.anniversaryEntrance).toBe('arriving');

        play(CUES.end - CUES.fade);
        expect(root.dataset.anniversaryEntrance).toBeUndefined();
        expect(root.dataset.anniversary).toBe('on');
    });

    it('lets any key skip the entrance', () => {
        open();
        document.dispatchEvent(new KeyboardEvent('keydown', { key: 'Tab' }));

        expect(root.dataset.anniversaryEntrance).toBeUndefined();
        expect(root.dataset.anniversary).toBe('on');
    });

    it('replays the entrance from its button', () => {
        open({ entrance: false });
        press('replay');

        expect(root.dataset.anniversaryEntrance).toBe('playing');
    });

    it('stops and restarts the background', () => {
        open({ entrance: false });
        press('pause');
        expect(frames).toHaveLength(0);

        press('pause');
        expect(frames).toHaveLength(1);
    });

    it('stands still for people who ask for less motion', () => {
        open({ entrance: false, reduced: true });

        expect(frames).toHaveLength(0);
    });

    it('turns off for the day and back on', () => {
        open({ entrance: false });
        press('off');
        expect(root.dataset.anniversary).toBeUndefined();
        expect(localStorage.getItem('tracker-anniversary-off')).toBe(DATE);

        press('on');
        expect(root.dataset.anniversary).toBe('on');
        expect(localStorage.getItem('tracker-anniversary-off')).toBeNull();
    });

    it('goes back to normal when the day ends on an open page', () => {
        vi.useFakeTimers({ toFake: ['setTimeout', 'Date'], now: 1_000_000 });
        open({ entrance: false, ends_at: 1_060_000 });

        vi.advanceTimersByTime(59_000);
        expect(root.dataset.anniversary).toBe('on');

        vi.advanceTimersByTime(1_000);
        expect(root.dataset.anniversary).toBeUndefined();
        expect(document.querySelector('.anniversary-controls')).toBeNull();
    });
});
