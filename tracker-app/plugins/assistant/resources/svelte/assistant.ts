import { mount } from 'svelte';
import AssistantDrawer from './AssistantDrawer.svelte';
import type { DrawerProps } from './models/types';

// Mounted outside the Inertia root (page.scripts slot), so the drawer and its conversation stay
// put while Inertia swaps pages; on Blade pages it mounts the same way.
const root = document.getElementById('assistant-drawer-root');

if (root && !root.dataset.mounted) {
    root.dataset.mounted = '1';
    mount(AssistantDrawer, {
        target: root,
        props: JSON.parse(root.dataset.props ?? '{}') as DrawerProps,
    });
}
