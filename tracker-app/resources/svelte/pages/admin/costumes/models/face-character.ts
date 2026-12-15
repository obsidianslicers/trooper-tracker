/** The costume list's face_character filter value for every tagged costume (CostumeFilter::ANY_FACE_CHARACTER). */
export const ANY_FACE_CHARACTER = "*";

/**
 * The face character a costume's name points to, to offer with one click (never filled in on its
 * own, so "Vader's Protocol Droid" isn't tagged as Vader by accident). A character already in use
 * that the name starts with comes first ("Kylo Ren TFA" → "Kylo Ren"), the longest if several
 * fit; otherwise the name before its first ":" or "(" ("Din Djarin (BOBF)" → "Din Djarin").
 * Null when the name has neither.
 */
export function suggestFaceCharacter(name: string, known: string[]): string | null {
    const lower = name.trim().toLowerCase();
    const match = known
        .filter((character) => {
            const start = character.toLowerCase();
            return lower === start || lower.startsWith(`${start} `) || lower.startsWith(`${start}:`)
                || lower.startsWith(`${start}(`);
        })
        .sort((a, b) => b.length - a.length)[0];

    if (match) {
        return match;
    }

    const cut = name.search(/[:(]/);
    const before = cut > 0 ? name.slice(0, cut).trim() : "";

    return before !== "" ? before : null;
}
