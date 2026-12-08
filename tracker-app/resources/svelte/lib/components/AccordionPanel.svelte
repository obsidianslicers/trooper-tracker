<script lang="ts">
    import { untrack, type Snippet } from "svelte";

    interface Props {
        label: string;
        /** Starts expanded. Read once: Bootstrap's collapse owns the panel after that. */
        open?: boolean;
        children: Snippet;
    }

    let { label, open = false, children }: Props = $props();

    // Unique ID generator for Bootstrap data-bs-target
    const id = "card-" + crypto.randomUUID();

    const starts_open = untrack(() => open);

    // Reactive state to track collapse state for icon toggle
    let isExpanded = $state(starts_open);

    function toggle() {
        isExpanded = !isExpanded;
    }
</script>

<div class="card mb-3">
    <div
        class={[
            "card-header d-flex justify-content-between align-items-center",
            isExpanded ? "" : "collapsed",
        ]}
        data-bs-toggle="collapse"
        data-bs-target={`#${id}`}
        role="button"
        aria-expanded={isExpanded}
        onclick={toggle}
        onkeydown={(e) =>
            e.key === "Enter" || e.key === " " ? toggle() : null}
        tabindex="0"
    >
        <span>{label}</span>
        <div class="d-flex align-items-center gap-2">
            <i
                class={[
                    "fa-solid collapse-icon",
                    isExpanded ? "fa-minus" : "fa-plus",
                ]}
            ></i>
        </div>
    </div>
    <div class={["collapse", starts_open && "show"]} {id}>
        <div class="card-body">
            {@render children()}
        </div>
    </div>
</div>
