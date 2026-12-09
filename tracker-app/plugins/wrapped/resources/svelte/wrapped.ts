import { installStoryTakeover } from './models/StoryTakeover';
import type { PlayerProps } from './models/types';

declare global {
    interface Window {
        __wrappedTakeover?: boolean;
    }
}

// The story player loads only when a story plays, so pages that just show the link stay light.
async function mountStory(target: HTMLElement, props: PlayerProps, onclose?: () => void) {
    const [{ mount, unmount }, { default: WrappedStory }] = await Promise.all([
        import('svelte'),
        import('./WrappedStory.svelte'),
    ]);
    const story = mount(WrappedStory, { target, props: { ...props, onclose } });

    return () => void unmount(story);
}

// The Wrapped page (show.blade.php) mounts the story over the whole screen.
const root = document.getElementById('wrapped-story-root');

if (root && !root.dataset.mounted) {
    root.dataset.mounted = '1';
    const props = JSON.parse(root.dataset.props ?? '{}') as PlayerProps;
    root.replaceChildren();
    void mountStory(root, props);
}

// Every other page: the menu link and the corner star play it over the page.
if (!window.__wrappedTakeover) {
    window.__wrappedTakeover = true;
    installStoryTakeover(document, async (props, onclose) => {
        const target = document.body.appendChild(document.createElement('div'));
        const unmount = await mountStory(target, props, onclose);

        return () => {
            unmount();
            target.remove();
        };
    });
}
