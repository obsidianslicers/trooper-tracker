import { describe, expect, it } from 'vitest';
import { snowfallFor } from '../../resources/svelte/models/Snowfall';

describe('snowfallFor', () => {
    it('gives the page and the video the same flakes for a year, and other flakes for another', () => {
        expect(snowfallFor(2026)).toEqual(snowfallFor(2026));
        expect(snowfallFor(2027).back[0]).not.toEqual(snowfallFor(2026).back[0]);
    });

    it('keeps the far flakes sharp and behind, the few near ones soft and in front', () => {
        const { back, front } = snowfallFor(2026);

        expect(back.length).toBeGreaterThan(front.length * 5);
        expect(back.every((flake) => flake.blur === 0)).toBe(true);
        expect(front.every((flake) => flake.blur > 0)).toBe(true);
        expect(Math.min(...front.map((flake) => flake.size))).toBeGreaterThan(
            Math.max(...back.map((flake) => flake.size)),
        );

        for (const flake of [...back, ...front]) {
            expect(flake.x).toBeGreaterThanOrEqual(0);
            expect(flake.x).toBeLessThan(1);
            expect(flake.fall).toBeGreaterThan(0);
            expect(flake.opacity).toBeGreaterThan(0);
            expect(flake.opacity).toBeLessThanOrEqual(1);
        }
    });
});
