<script lang="ts">
    import { t } from "$lib/i18n";
    import type { EventDetails } from "../../models";
    import ClubBadge from "../ClubBadge.svelte";
    import SectionTitle from "./SectionTitle.svelte";
    import YesNoIcon from "./YesNoIcon.svelte";

    let { quotas }: { quotas: EventDetails["quotas"] } = $props();

    const closed_clubs = $derived(quotas.clubs.filter((club) => !club.can_attend));
</script>

<SectionTitle>{t("Trooper Quotas")}</SectionTitle>
{#if quotas.is_unlimited}
    <!-- the per-club list would only repeat "a lot / a lot" -->
    <p class="mb-1">{t("No trooper limits")}</p>
    {#if closed_clubs.length > 0}
        <div class="small">
            {#each closed_clubs as club (club.id)}
                <ClubBadge name={club.name} can_attend={false} />
            {/each}
        </div>
    {/if}
{:else}
    <ul class="list-group list-group-flush">
        <li class="list-group-item fw-bold">
            {t("Organization")}
            <span class="float-end">
                <span class="d-none d-md-inline">{t("Troopers / Handlers")}</span>
                <span class="d-inline d-md-none">{t("Trp / Hnd")}</span>
            </span>
        </li>
        {#each quotas.clubs as club (club.id)}
            <li class="list-group-item bg-transparent border-bottom">
                <YesNoIcon value={club.can_attend} />
                {club.name}
                {#if club.can_attend}
                    <span class="float-end">
                        {club.troopers_allowed ?? t("a lot")} / {club.handlers_allowed ?? t("a lot")}
                    </span>
                {/if}
            </li>
        {/each}
    </ul>
{/if}
