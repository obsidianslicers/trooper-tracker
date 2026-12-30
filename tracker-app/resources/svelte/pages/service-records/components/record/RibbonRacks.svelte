<!--
    Ribbon milestones as rows of ribbons: one per club for troops, then months of support and
    amount donated. Pointing at a ribbon, tapping it or moving
    to it with the arrow keys names its award at the top.
-->
<script lang="ts">
    import { t } from "$lib/i18n";
    import Ribbon from "../Ribbon.svelte";
    import type { RibbonRack } from "../../models/record-types";

    let { racks }: { racks: RibbonRack[] } = $props();

    const id = $props.id();

    let picked = $state<string | null>(null);
    let hovered = $state<string | null>(null);

    const key = (rack: number, count: number) => `${rack}-${count}`;
    const awards = $derived(
        racks.flatMap((rack, index) =>
            rack.awards.map((award) => ({ ...award, club: rack.club, key: key(index, award.count) })),
        ),
    );
    const chosen = $derived(picked ?? key(0, racks[0].awards[racks[0].awards.length - 1].count));
    const shown = $derived(awards.find((award) => award.key === (hovered ?? chosen)));
</script>

<div class="card-body border-bottom" aria-live="polite">
    <div class="fw-bold">{shown?.title}</div>
    <div class="small">{t(":club, :milestone", { club: shown?.club ?? "", milestone: shown?.milestone ?? "" })}</div>
</div>

{#each racks as rack, index (index)}
    <fieldset class="px-3 pt-2 pb-1 border-bottom">
        <legend class="d-flex justify-content-between fs-6 mb-0">
            <span class="fw-bold">{rack.club}</span>
            <span>{rack.awards[rack.awards.length - 1].milestone}</span>
        </legend>
        <div class="rack">
            {#each rack.awards as award (award.count)}
                <label class="slot" onpointerenter={() => (hovered = key(index, award.count))} onpointerleave={() => (hovered = null)}>
                    <input
                        type="radio"
                        name="ribbon-{id}"
                        value={key(index, award.count)}
                        checked={key(index, award.count) === chosen}
                        onchange={() => (picked = key(index, award.count))}
                        aria-label="{award.title}, {award.milestone}"
                    />
                    <Ribbon ribbon={rack.ribbon} count={award.count} />
                </label>
            {/each}
        </div>
    </fieldset>
{/each}

<style>
    .rack {
        display: flex;
        flex-wrap: wrap;
        margin: 0 -2px;
    }

    .slot {
        position: relative;
        padding: 5px 2px;
        line-height: 1;
        cursor: pointer;
    }

    /* Over the whole ribbon, so it can be tapped and focused without showing */
    input {
        position: absolute;
        inset: 0;
        width: 100%;
        height: 100%;
        margin: 0;
        opacity: 0;
        cursor: pointer;
    }

    input:checked + :global(.ribbon) {
        outline: 1px solid var(--bs-body-color);
        outline-offset: 1px;
    }

    input:focus-visible + :global(.ribbon) {
        outline: 2px solid var(--bs-primary);
        outline-offset: 1px;
    }
</style>
