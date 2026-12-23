import { afterEach, describe, expect, it, vi } from 'vitest';

import { fontsReady } from '../../../../resources/svelte/lib/fonts';

function stubFonts(status: string, ready: Promise<unknown>) {
    vi.stubGlobal('document', { fonts: { status, ready } });
}

describe('fontsReady', () => {
    afterEach(() => {
        vi.useRealTimers();
        vi.unstubAllGlobals();
    });

    it('goes on at once when the fonts are already in', async () => {
        stubFonts('loaded', new Promise(() => {}));

        await expect(fontsReady(1500)).resolves.toBeUndefined();
    });

    it('waits for fonts still loading', async () => {
        let arrive: () => void = () => {};
        stubFonts('loading', new Promise<void>((resolve) => (arrive = resolve)));
        let done = false;

        const waiting = fontsReady(1500).then(() => (done = true));
        await Promise.resolve();
        expect(done).toBe(false);

        arrive();
        await waiting;
        expect(done).toBe(true);
    });

    it('stops waiting after the limit when a font never arrives', async () => {
        vi.useFakeTimers();
        stubFonts('loading', new Promise(() => {}));
        let done = false;

        const waiting = fontsReady(1500).then(() => (done = true));
        await vi.advanceTimersByTimeAsync(1499);
        expect(done).toBe(false);

        await vi.advanceTimersByTimeAsync(1);
        await waiting;
        expect(done).toBe(true);
    });

    it('goes on at once in a browser without the font loading API', async () => {
        vi.stubGlobal('document', {});

        await expect(fontsReady(1500)).resolves.toBeUndefined();
    });
});
