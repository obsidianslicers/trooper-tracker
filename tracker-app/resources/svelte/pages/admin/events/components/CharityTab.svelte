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
            <div><strong>{t("Direct $")}</strong> &mdash; {t("Money donated because we appeared, or raised by our own fundraising: a donation for our appearance at a birthday party, a Blast-a-Trooper booth, or our own team at a charity walk.")}</div>
            <div><strong>{t("Indirect $")}</strong> &mdash; {t("Money the event raised that it would most likely have raised without us, such as a charity walk where we only did photo ops.")}</div>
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
