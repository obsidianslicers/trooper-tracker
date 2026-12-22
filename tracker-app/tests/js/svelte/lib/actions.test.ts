// @vitest-environment jsdom
import { afterEach, describe, expect, it, vi } from 'vitest';
import { announce, TRACKER_ACTION_EVENT } from '$lib/actions';

describe('announce', () => {
    const listener = vi.fn();

    afterEach(() => {
        window.removeEventListener(TRACKER_ACTION_EVENT, listener);
        listener.mockReset();
    });

    it('announces the action on window for whoever listens', () => {
        window.addEventListener(TRACKER_ACTION_EVENT, listener);

        announce({ name: 'shift_signed_up', properties: { kind: 'guest' } });

        expect(listener).toHaveBeenCalledOnce();
        expect(listener.mock.calls[0][0].detail).toEqual({
            name: 'shift_signed_up',
            properties: { kind: 'guest' },
        });
    });

    it('is fine with nobody listening', () => {
        expect(() => announce({ name: 'photo_uploaded', properties: { count: 2, type: 'troop' } }))
            .not.toThrow();
    });
});
