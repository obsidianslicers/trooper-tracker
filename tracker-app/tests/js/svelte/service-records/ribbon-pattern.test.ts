import { describe, expect, it } from 'vitest';
import { ribbonPattern, spread, starPoints } from '../../../../resources/svelte/pages/service-records/models/ribbon-pattern';

describe('ribbonPattern', () => {
    it.each([
        [1, 'stripes', 0], [10, 'stripes', 1], [25, 'stripes', 2], [50, 'stripes', 3], [75, 'stripes', 4],
        [100, 'silver', 1], [150, 'silver', 2], [200, 'silver', 3], [250, 'silver', 4],
        [300, 'gold', 1], [400, 'gold', 2], [500, 'gold', 3], [501, '501', 0],
    ])('%i troops is %s x%i', (troops, mark, count) => {
        expect(ribbonPattern('501st', troops)).toEqual({ mark, count });
    });

    it('leaves a count it does not know plain', () => {
        expect(ribbonPattern('501st', 42)).toEqual({ mark: 'stripes', count: 0 });
    });
});

describe('ribbonPattern for support', () => {
    it.each([
        ['supporter', 12, 'stripes', 1], ['supporter', 24, 'stripes', 2], ['supporter', 36, 'stripes', 3],
        ['supporter', 60, 'gold', 1], ['donor', 100, 'stripes', 1], ['donor', 250, 'stripes', 2],
        ['donor', 500, 'stripes', 3], ['donor', 1000, 'gold', 1],
    ])('%s %i is %s x%i', (ribbon, amount, mark, count) => {
        expect(ribbonPattern(ribbon, amount)).toEqual({ mark, count });
    });
});

describe('spread', () => {
    it('centres the marks on the ribbon', () => {
        expect(spread(0, 8)).toEqual([]);
        expect(spread(1, 8)).toEqual([33]);
        expect(spread(2, 8)).toEqual([29, 37]);
    });
});

describe('starPoints', () => {
    it('draws ten points, starting at the top', () => {
        const points = starPoints(33, 10, 5).split(' ');

        expect(points).toHaveLength(10);
        expect(points[0]).toBe('33.0,5.0');
    });
});
