/**
 * Waits for the fonts the page is loading, but no longer than max_wait_ms.
 *
 * The theme's font (Lato) comes from Google after the page's own CSS. A page drawn before it
 * arrives lays out in the fallback font, where wide rows such as the account tabs wrap onto a
 * second line, then jumps up once Lato swaps in.
 */
export function fontsReady(max_wait_ms: number): Promise<void> {
    const fonts = typeof document !== 'undefined' ? document.fonts : undefined;

    if (!fonts || fonts.status === 'loaded') {
        return Promise.resolve();
    }

    return new Promise((resolve) => {
        const timer = setTimeout(resolve, max_wait_ms);

        void fonts.ready.then(() => {
            clearTimeout(timer);
            resolve();
        });
    });
}
