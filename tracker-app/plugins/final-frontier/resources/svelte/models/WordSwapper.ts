export type WordList = Record<string, string>;

const SKIPPED = new Set(['SCRIPT', 'STYLE', 'NOSCRIPT', 'TEXTAREA', 'CODE', 'PRE', 'svg']);

function escape(word: string): string {
    return word.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
}

/**
 * Writes `replacement` in the case of `found`: TROOPS => AWAY MISSIONS, troops => away missions,
 * Troops => Away Missions.
 */
function inCaseOf(found: string, replacement: string): string {
    const letters = found.replace(/[^\p{L}]/gu, '');

    if (letters.length > 1 && letters === letters.toUpperCase()) {
        return replacement.toUpperCase();
    }

    if (found[0] === found[0].toLowerCase()) {
        return replacement.toLowerCase();
    }

    return replacement;
}

/**
 * Swaps whole words in text, ignoring case. Longer phrases win over the words inside them
 * ("Command Staff" before "Staff"), and words inside other words stay ("Stormtroopers").
 */
export function makeSwapper(words: WordList): (text: string) => string {
    const lookup = new Map(Object.entries(words).map(([from, to]) => [from.toLowerCase(), to]));

    if (lookup.size === 0) {
        return (text) => text;
    }

    const alternatives = [...lookup.keys()].sort((a, b) => b.length - a.length).map(escape);
    const pattern = new RegExp(`(?<![\\p{L}\\p{N}])(?:${alternatives.join('|')})(?![\\p{L}\\p{N}])`, 'giu');

    return (text) =>
        text.replace(pattern, (found) => inCaseOf(found, lookup.get(found.toLowerCase()) ?? found));
}

function isSkipped(node: Node): boolean {
    for (let el = node.parentElement; el; el = el.parentElement) {
        if (SKIPPED.has(el.tagName) || el.isContentEditable || el.hasAttribute('data-ff-keep')) {
            return true;
        }
    }

    return false;
}

function swapNode(node: Text, swap: (text: string) => string): void {
    const before = node.nodeValue ?? '';
    const after = swap(before);

    // Writing only when something changed keeps the observer from looping on its own writes.
    if (after !== before && !isSkipped(node)) {
        node.nodeValue = after;
    }
}

function swapTree(root: Node, swap: (text: string) => string): void {
    if (root.nodeType === Node.TEXT_NODE) {
        swapNode(root as Text, swap);

        return;
    }

    const walker = (root.ownerDocument ?? document).createTreeWalker(root, NodeFilter.SHOW_TEXT);

    for (let node = walker.nextNode(); node; node = walker.nextNode()) {
        swapNode(node as Text, swap);
    }
}

/**
 * Swaps the words shown on the page now, and keeps doing it as Svelte draws new parts of it.
 * Only text on screen changes: form values and anything sent back to the server stay as they are.
 */
export function swapWordsIn(root: HTMLElement, words: WordList): () => void {
    const swap = makeSwapper(words);

    if (Object.keys(words).length === 0) {
        return () => {};
    }

    swapTree(root, swap);

    const observer = new MutationObserver((mutations) => {
        for (const mutation of mutations) {
            if (mutation.type === 'characterData') {
                swapTree(mutation.target, swap);
            }

            mutation.addedNodes.forEach((node) => swapTree(node, swap));
        }
    });

    observer.observe(root, { childList: true, characterData: true, subtree: true });

    return () => observer.disconnect();
}
