<script lang="ts">
    import { t } from "$lib/i18n";
    import SlimView from "$lib/components/ui/SlimView.svelte";
    import type { EventShiftCharity } from "../models";
    import CharityRow, { FUNDS_HELP_ID } from "./CharityRow.svelte";

    interface Props {
        event_id: number;
        shifts: EventShiftCharity[];
    }
    let { event_id, shifts }: Props = $props();
</script>

<SlimView>
    {#if shifts.length > 0}
        <div id={FUNDS_HELP_ID} class="form-text d-grid gap-1 mt-0 mb-3">
            <div><strong>{t("Direct $")}</strong> &mdash; {t("Money we raised ourselves as a fundraiser, such as our own donation collection.")}</div>
            <div><strong>{t("Indirect $")}</strong> &mdash; {t("Money someone else donated in our name, such as a library's donation for our appearance.")}</div>
            <div>{t("Don't enter money the event itself raised, such as a charity walk's total.")}</div>
        </div>
    {/if}
    <p class="text-muted small">{t("Changes save as you make them.")}</p>
    {#each shifts as shift, i (shift.id)}
        {#if i > 0}
            <hr class="my-3" />
        {/if}
        <CharityRow {event_id} {shift} />
    {:else}
        <p class="text-muted">{t("Add a shift to record charity numbers.")}</p>
    {/each}
</SlimView>
