import { describe, expect, it } from 'vitest';
import { FIFTY_WIDTH, fiftyPoints } from '../../resources/svelte/models/fifty';

describe('fiftyPoints', () => {
    const points = fiftyPoints(1000);

    it('places every spark within the 50', () => {
        expect(points).toHaveLength(1000);

        for (const { x, y } of points) {
            expect(Math.abs(x)).toBeLessThan(FIFTY_WIDTH / 2 + 0.1);
            expect(Math.abs(y)).toBeLessThan(0.6);
        }
    });

    it('draws two digits with a gap between them and a hole in the 0', () => {
        const in_gap = points.filter(({ x }) => x > 0.0 && x < 0.02);
        const in_hole = points.filter(({ x, y }) => Math.hypot(x - 0.4, y) < 0.15);

        expect(in_gap).toHaveLength(0);
        expect(in_hole).toHaveLength(0);
        expect(points.filter(({ x }) => x < 0).length).toBeGreaterThan(300);
        expect(points.filter(({ x }) => x > 0.02).length).toBeGreaterThan(300);
    });
});
