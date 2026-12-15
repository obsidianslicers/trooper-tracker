import { describe, expect, it } from 'vitest';
import { suggestFaceCharacter } from '../../../../../resources/svelte/pages/admin/costumes/models/face-character';

describe('suggestFaceCharacter', () => {
    it('prefers a character already in use that the name starts with, the longest that fits', () => {
        expect(suggestFaceCharacter('Kylo Ren TFA', ['Kylo', 'Kylo Ren'])).toBe('Kylo Ren');
        expect(suggestFaceCharacter('darth vader: ESB', ['Darth Vader'])).toBe('Darth Vader');
    });

    it('otherwise takes the name before its first colon or bracket', () => {
        expect(suggestFaceCharacter('Din Djarin (BOBF)', [])).toBe('Din Djarin');
        expect(suggestFaceCharacter('Boba Fett: ROTJ Hero', [])).toBe('Boba Fett');
    });

    it('suggests nothing for a name with neither, or a bracket first', () => {
        expect(suggestFaceCharacter("Vader's Protocol Droid", ['Darth Vader'])).toBeNull();
        expect(suggestFaceCharacter('(Clone Wars Season 7)', [])).toBeNull();
    });
});
