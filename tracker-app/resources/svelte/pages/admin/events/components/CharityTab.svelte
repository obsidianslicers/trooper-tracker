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
            <div><strong>{t("Direct $")}</strong> &mdash; {t("Funds raised through our own fundraising efforts or donated specifically in recognition of our appearance.")}</div>
            <div><strong>{t("Indirect $")}</strong> &mdash; {t("Funds raised by a charitable event that our organization attended or supported, such as a charity walk or benefit.")}</div>
            <div><strong>{t("Reporting")}</strong> &mdash; {t("Only report confirmed fundraising amounts. Do not duplicate amounts across shifts or include direct funds again as indirect funds.")}</div>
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
