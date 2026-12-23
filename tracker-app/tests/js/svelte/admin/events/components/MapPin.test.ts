// @vitest-environment jsdom
import { render, screen } from '@testing-library/svelte';
import { describe, expect, it } from 'vitest';

import MapPin from '../../../../../../resources/svelte/pages/admin/events/components/MapPin.svelte';
import type { EventFormViewModel } from '../../../../../../resources/svelte/pages/admin/events/models';

//  only what the pin reads from the event form
const vm = (
    latitude: string | null,
    longitude: string | null,
    errors: Record<string, string> = {},
    pasted: string[] = [],
    geocode_failed = false,
) => ({
    form: { latitude, longitude },
    errors,
    geocode_failed,
    wasPasted: (fields: readonly string[]) => fields.some((field) => pasted.includes(field)),
}) as unknown as EventFormViewModel<unknown>;

const details = () => document.querySelector('details') as HTMLDetailsElement;

describe('MapPin', () => {
    it('folds the coordinates away behind where the pin is, with a map to check it', () => {
        render(MapPin, { vm: vm('41.88', '-87.63') });

        expect(screen.getByText('Map pin: 41.88, -87.63')).toBeTruthy();
        expect(details().open).toBe(false);
        expect(screen.getByRole('link', { name: 'Check it on a map' }).getAttribute('href'))
            .toContain('mlat=41.88&mlon=-87.63');
    });

    it('says when there is no pin yet, with nothing to check on a map', () => {
        render(MapPin, { vm: vm(null, '') });

        expect(screen.getByText('Map pin: not placed yet')).toBeTruthy();
        expect(screen.queryByRole('link', { name: 'Check it on a map' })).toBeNull();
    });

    it.each([
        ['a coordinate has an error', vm('91', '-87.63', { latitude: 'The latitude must be between -90 and 90.' })],
        ['a pasted request filled them in', vm('41.88', '-87.63', {}, ['latitude'])],
    ])('opens when %s', (_why, form) => {
        render(MapPin, { vm: form });

        expect(details().open).toBe(true);
    });

    it('opens and asks for a pin when the tracker could not find the address', () => {
        render(MapPin, { vm: vm(null, null, {}, [], true) });

        expect(details().open).toBe(true);
        expect(screen.getByRole('alert').textContent).toContain("couldn't find the venue address");
    });

    it('stops asking once the pin is placed by hand', () => {
        render(MapPin, { vm: vm('41.88', '-87.63', {}, [], true) });

        expect(details().open).toBe(false);
        expect(screen.queryByRole('alert')).toBeNull();
    });
});
