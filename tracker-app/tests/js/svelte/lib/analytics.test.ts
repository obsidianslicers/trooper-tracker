// @vitest-environment jsdom
import { afterEach, describe, expect, it, vi } from 'vitest';
import { track } from '$lib/analytics';

describe('track', () => {
    afterEach(() => {
        delete window.TrackerAnalytics;
    });

    it('sends the event to the analytics the site turned on', () => {
        const spy = vi.fn();
        window.TrackerAnalytics = { track: spy };

        track({ name: 'shift_signed_up', properties: { kind: 'guest' } });

        expect(spy).toHaveBeenCalledWith('shift_signed_up', { kind: 'guest' });
    });

    it('does nothing when no analytics is on', () => {
        expect(() => track({ name: 'photo_uploaded', properties: { count: 2, type: 'troop' } }))
            .not.toThrow();
    });

    it('never lets a failing service break the page', () => {
        window.TrackerAnalytics = { track: () => { throw new Error('blocked'); } };

        expect(() => track({ name: 'shift_signup_changed', properties: { status: 'cancelled' } }))
            .not.toThrow();
    });
});
