import { mount } from 'svelte';
import WrappedStory from './WrappedStory.svelte';
import type { PlayerProps } from './models/types';

// The Wrapped page (show.blade.php) mounts the story over the whole screen.
const root = document.getElementById('wrapped-story-root');

if (root && !root.dataset.mounted) {
    root.dataset.mounted = '1';
    root.replaceChildren();
    mount(WrappedStory, {
        target: root,
        props: JSON.parse(root.dataset.props ?? '{}') as PlayerProps,
    });
}
