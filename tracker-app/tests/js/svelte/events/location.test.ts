import { describe, expect, it, vi } from 'vitest';

vi.mock('@inertiajs/svelte', () => ({ page: { props: {} } }));

import {
    distanceKm,
    distanceUnitFor,
    toUnit,
} from '../../../../resources/svelte/pages/events/models/location';

describe('location', () => {
    it('measures as the crow flies', () => {
        const tampa = { lat: 27.9506, lng: -82.4572 };
        const orlando = { lat: 28.5384, lng: -81.3789 };

        expect(distanceKm(tampa, tampa)).toBe(0);
        expect(distanceKm(tampa, orlando)).toBeCloseTo(124, 0);
        expect(toUnit(distanceKm(tampa, orlando), 'mi')).toBeCloseTo(77, 0);
    });

    it('uses miles where the road signs do', () => {
        expect(distanceUnitFor('en-US')).toBe('mi');
        expect(distanceUnitFor('en-GB')).toBe('mi');
        expect(distanceUnitFor('en')).toBe('mi');
        expect(distanceUnitFor('en-CA')).toBe('km');
        expect(distanceUnitFor('de-DE')).toBe('km');
        expect(distanceUnitFor('fr')).toBe('km');
        expect(distanceUnitFor(undefined)).toBe('mi');
    });
});
