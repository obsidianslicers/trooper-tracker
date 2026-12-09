import type { PlayerProps } from './types';

/** Plays a story over the page; returns what takes it away again. */
export type StoryOpener = (props: PlayerProps, onclose: () => void) => Promise<() => void>;

export type StoryLoader = (url: string) => Promise<PlayerProps | null>;

export async function loadStory(url: string): Promise<PlayerProps | null> {
    try {
        const response = await fetch(url, {
            headers: { Accept: 'application/json' },
            credentials: 'same-origin',
        });

        return response.ok ? ((await response.json()) as PlayerProps) : null;
    } catch {
        return null;
    }
}

/**
 * Links marked data-wrapped-story (on the link or around it) (the menu link, the corner star) play the story over the page
 * the trooper is on instead of loading the Wrapped page. A new-tab click, or a story that can't
 * be loaded, still follows the link.
 */
export function installStoryTakeover(
    root: Document,
    open: StoryOpener,
    load: StoryLoader = loadStory,
    go: (url: string) => void = (url) => window.location.assign(url),
): void {
    let busy = false;

    root.addEventListener('click', (event: MouseEvent) => {
        const target = event.target instanceof Element ? event.target : null;
        const marker = target?.closest<HTMLElement>('[data-wrapped-story]');
        const link = target?.closest('a');

        if (!marker || !link || isNewTabClick(event)) {
            return;
        }

        event.preventDefault();

        if (busy) {
            return;
        }

        busy = true;
        void play(link, marker.dataset.wrappedStory ?? '');
    });

    async function play(link: HTMLAnchorElement, url: string): Promise<void> {
        const props = await load(url);

        if (props === null) {
            busy = false;
            go(link.href);

            return;
        }

        const remove = await open(props, () => {
            remove();
            busy = false;
            link.focus();
        });
    }
}

function isNewTabClick(event: MouseEvent): boolean {
    return (
        event.defaultPrevented ||
        event.button !== 0 ||
        event.metaKey ||
        event.ctrlKey ||
        event.shiftKey ||
        event.altKey
    );
}
