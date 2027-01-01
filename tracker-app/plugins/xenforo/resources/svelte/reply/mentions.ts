// @mentions in the event page's forum reply box. XenForo turns "@Username" in a posted message
// into a mention (and alerts the member), so the box only has to help type the username.

export type ForumMember = { username: string; name: string | null; avatar_url: string | null };

/**
 * The "@text" being typed just before the caret, or null. It starts at the text's start or after
 * a space or line break, so an email address doesn't count.
 */
export function mentionAt(text: string, caret: number): { start: number; query: string } | null {
    const match = /(^|\s)@([^\s@]{2,50})$/u.exec(text.slice(0, caret));

    if (!match) {
        return null;
    }

    return { start: caret - match[2].length - 1, query: match[2] };
}

/**
 * The text with "@query" replaced by "@Username ", and where the caret goes after it.
 */
export function insertMention(
    text: string,
    start: number,
    caret: number,
    username: string,
): { text: string; caret: number } {
    const mention = `@${username} `;

    return { text: text.slice(0, start) + mention + text.slice(caret), caret: start + mention.length };
}
