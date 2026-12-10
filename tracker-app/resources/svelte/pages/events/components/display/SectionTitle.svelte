<script lang="ts">
    import type { Snippet } from "svelte";

    let { children, classes = "" }: { children: Snippet; classes?: string } = $props();
</script>

<h3 class={["h6 text-uppercase text-muted", classes]}>{@render children()}</h3>
