<script lang="ts">
    import { TABS_CONTEXT } from '$lib/constants';
    import { getContext, type Snippet } from 'svelte';

    interface Props {
        id: string;
        children: Snippet;
    }

    let { id, children }: Props = $props();
    const tabs = getContext<{ prefix: string; current: string | null }>(TABS_CONTEXT);
</script>

{#if tabs && tabs.current === id}
    <div
        class="tab-pane active"
        role="tabpanel"
        id="{tabs.prefix}-panel-{id}"
        aria-labelledby="{tabs.prefix}-tab-{id}"
    >
        {@render children()}
    </div>
{/if}
