// Quote buttons on the event page's forum comments: the same BB code XenForo's own Quote writes,
// so the quote links back to the post on the forum.

/**
 * [QUOTE="name, post: 1, member: 2"]message[/QUOTE], without the quotes the post itself
 * quoted (as XenForo leaves them out).
 */
export function quoteBbCode(username: string, postId: number, memberId: number | null, message: string): string {
    const body = message
        .replace(/\[quote(?:=[^\]]*)?\][\s\S]*?\[\/quote\]/giu, '')
        .trim();
    const source = [username.replace(/"/gu, ''), `post: ${postId}`, memberId ? `member: ${memberId}` : null]
        .filter(Boolean)
        .join(', ');

    return `[QUOTE="${source}"]\n${body}\n[/QUOTE]\n`;
}
