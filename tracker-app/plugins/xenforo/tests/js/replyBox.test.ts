import { describe, expect, it } from 'vitest';
import { insertMention, mentionAt } from '../../resources/svelte/reply/mentions';
import { quoteBbCode } from '../../resources/svelte/reply/quote';

describe('mentionAt', () => {
    it('finds the @name being typed before the caret', () => {
        expect(mentionAt('Thanks @jan', 11)).toEqual({ start: 7, query: 'jan' });
        expect(mentionAt('@ja', 3)).toEqual({ start: 0, query: 'ja' });
    });

    it('ignores email addresses, a lone @ and text after a space', () => {
        expect(mentionAt('mail me@example.com', 19)).toBeNull();
        expect(mentionAt('hi @j', 5)).toBeNull();
        expect(mentionAt('hi @jane ', 9)).toBeNull();
    });
});

describe('insertMention', () => {
    it('replaces the typed @text with the username and a space', () => {
        expect(insertMention('Thanks @jan see you', 7, 11, 'Jane Doe')).toEqual({
            text: 'Thanks @Jane Doe  see you',
            caret: 17,
        });
    });
});

describe('quoteBbCode', () => {
    it('writes XenForo quote BB code without the quotes inside the post', () => {
        expect(quoteBbCode('TK-421', 55, 7, '[QUOTE="Leia"]old[/QUOTE]See you there')).toBe(
            '[QUOTE="TK-421, post: 55, member: 7"]\nSee you there\n[/QUOTE]\n',
        );
    });

    it('leaves out the member when unknown', () => {
        expect(quoteBbCode('Guest', 9, null, 'Hi')).toBe('[QUOTE="Guest, post: 9"]\nHi\n[/QUOTE]\n');
    });
});
