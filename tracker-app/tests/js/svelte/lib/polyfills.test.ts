import { describe, expect, it } from 'vitest';
import { installObjectHasOwn } from '../../../../resources/svelte/lib/polyfills';

type Target = { hasOwn?: (object: object, key: PropertyKey) => boolean };

describe('installObjectHasOwn', () => {
    it('adds hasOwn where the browser has none', () => {
        const target: Target = {};

        installObjectHasOwn(target);

        expect(target.hasOwn!({ a: 1 }, 'a')).toBe(true);
        expect(target.hasOwn!({ a: 1 }, 'toString')).toBe(false);
        expect(target.hasOwn!(Object.create({ inherited: 1 }), 'inherited')).toBe(false);
    });

    it("keeps the browser's own hasOwn", () => {
        const own = () => true;
        const target: Target = { hasOwn: own };

        installObjectHasOwn(target);

        expect(target.hasOwn).toBe(own);
    });
});
