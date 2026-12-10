<script lang="ts">
    import { TABS_CONTEXT } from '$lib/constants';
    import { getContext, type Snippet } from 'svelte';

    interface Props {
        id: string;
        children: Snippet;
    }

    let { id, children }: Props = $props();

    const tabs = getContext(TABS_CONTEXT) as { prefix: string; current: string | null };
    const active = $derived(tabs.current === id);

    // Tab reaches only the open tab; the arrow keys, Home and End move along the row, and Enter
    // or Space opens the focused one. Moving doesn't open, so a half-filled form isn't swapped out.
    const KEYS: Record<string, (index: number, count: number) => number> = {
        ArrowRight: (index, count) => (index + 1) % count,
        ArrowLeft: (index, count) => (index - 1 + count) % count,
        Home: () => 0,
        End: (_index, count) => count - 1,
    };

    function onkeydown(event: KeyboardEvent) {
        const move = KEYS[event.key];
        const button = event.currentTarget as HTMLElement;
        const row = Array.from(
            button.closest('[role="tablist"]')?.querySelectorAll<HTMLElement>('[role="tab"]') ?? [],
        );
        if (!move || row.length === 0) {
            return;
        }
        event.preventDefault();
        row[move(row.indexOf(button), row.length)].focus();
    }
</script>

<li class="nav-item" role="presentation">
    <button
        type="button"
        role="tab"
        id="{tabs.prefix}-tab-{id}"
        aria-selected={active}
        aria-controls={active ? `${tabs.prefix}-panel-${id}` : undefined}
        tabindex={active || tabs.current === null ? 0 : -1}
        onclick={() => (tabs.current = id)}
        {onkeydown}
        class={['nav-link', { active }]}
    >
        {@render children()}
    </button>
</li>
