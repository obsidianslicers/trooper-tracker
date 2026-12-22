<script lang="ts">
    import { t } from "$lib/i18n";
    import type { ListEventsViewModel, NearFrom } from "../models";
    import FilterBar from "./FilterBar.svelte";

    let { vm }: { vm: ListEventsViewModel } = $props();
</script>

<FilterBar {vm} active="list" count={vm.filtered.length}>
    {#snippet quick()}
        <button
            type="button"
            class={["btn btn-sm", vm.only_mine ? "btn-success" : "btn-outline-success"]}
            aria-pressed={vm.only_mine}
            onclick={vm.toggleOnlyMine}
        >
            <i class="fa fa-fw fa-user-check me-1"></i>
            {t("My troops")}
            <span class="badge rounded-pill text-bg-light ms-1">{vm.my_event_count}</span>
        </button>
        <button
            type="button"
            class={["btn btn-sm", vm.needs_troopers ? "btn-danger" : "btn-outline-danger"]}
            aria-pressed={vm.needs_troopers}
            onclick={vm.toggleNeedsTroopers}
        >
            <i class="fa fa-fw fa-bullhorn me-1"></i>
            {t("Needs troopers")}
        </button>
        {#if vm.can_near_me}
            <button
                type="button"
                class={["btn btn-sm", vm.near_me ? "btn-info" : "btn-outline-info"]}
                aria-pressed={vm.near_me}
                disabled={vm.locating}
                onclick={vm.toggleNearMe}
            >
                {#if vm.locating}
                    <span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                    {t("Finding you...")}
                {:else}
                    <i class="fa fa-fw fa-location-crosshairs me-1"></i>
                    {t("Near me")}
                {/if}
            </button>
            {#if vm.near_me && vm.home && vm.can_locate}
                <select
                    class="form-select form-select-sm w-auto"
                    aria-label={t("Measure from")}
                    value={vm.near_from}
                    onchange={(e) => vm.setNearFrom(e.currentTarget.value as NearFrom)}
                >
                    <option value="home">{t("From home (:code)", { code: vm.home.postal_code })}</option>
                    <option value="here">{t("From where I am")}</option>
                </select>
            {/if}
            {#if vm.near_me}
                <select
                    class="form-select form-select-sm w-auto"
                    aria-label={t("How far to look")}
                    value={vm.near_radius}
                    onchange={(e) => vm.setNearRadius(Number(e.currentTarget.value))}
                >
                    {#each vm.radius_options as radius (radius)}
                        <option value={radius}>{vm.radiusLabel(radius)}</option>
                    {/each}
                </select>
                <span class="small text-muted">{t("Straight-line distance, not driving distance")}</span>
            {/if}
            {#if vm.location_error}
                <span class="small text-danger" role="alert">
                    {vm.location_error}
                    {#if vm.suggests_home}
                        <a href={vm.home_url}>{t("Or save a home postal code in your account.")}</a>
                    {/if}
                </span>
            {/if}
        {/if}
    {/snippet}
    {#snippet end()}
        <div class="form-check form-switch mb-0">
            <input
                class="form-check-input"
                type="checkbox"
                role="switch"
                id="show-allowed-orgs"
                checked={vm.show_allowed_orgs}
                onchange={vm.toggleAllowedOrgs}
            />
            <label class="form-check-label small" for="show-allowed-orgs">
                {t("Show allowed orgs")}
            </label>
        </div>
    {/snippet}
</FilterBar>
