<script lang="ts">
    import { t } from "$lib/i18n";
    import SlimView from "$lib/components/ui/SlimView.svelte";
    import pageState from "$lib/states/page-state.svelte";
    import { getRoute } from "$lib/utils";
    import { usePage } from "@inertiajs/svelte";
    import type { CostumeApprovalsPageData, PendingCostumeRow } from "./models/review-types";
    import { ReviewQueueViewModel } from "./models/vms/ReviewQueueViewModel.svelte";

    const page = usePage<CostumeApprovalsPageData>();

    pageState.title = t("Costume Approvals");

    const vm = new ReviewQueueViewModel();
</script>

{#snippet trooperLink(row: PendingCostumeRow)}
    <a href={getRoute("admin.troopers.show", { trooper: row.trooper.id, tab: "costumes" })}>
        {row.trooper.name}
    </a>
{/snippet}

<SlimView wide={true}>
    <p class="text-muted">
        {t("Troopers added these costumes themselves. Approve a costume once and the trooper can use it for that club from then on.")}
    </p>

    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead>
                <tr>
                    <th class="d-none d-md-table-cell">{t("Trooper")}</th>
                    <th>{t("Costume")}</th>
                    <th class="d-none d-lg-table-cell">{t("Club")}</th>
                    <th class="d-none d-lg-table-cell">{t("Requested")}</th>
                    <th><span class="visually-hidden">{t("Actions")}</span></th>
                </tr>
            </thead>
            <tbody>
                {#each page.props.trooper_costumes as row (row.id)}
                    {@const busy = vm.isWorking(`costume-${row.id}`)}
                    <tr>
                        <td class="d-none d-md-table-cell">
                            {@render trooperLink(row)}
                        </td>
                        <td>
                            <div class="d-md-none">{@render trooperLink(row)}</div>
                            {row.costume}
                            <div class="d-lg-none small text-muted">
                                <div>{row.club}</div>
                                <div>{row.requested_at}</div>
                            </div>
                        </td>
                        <td class="d-none d-lg-table-cell">{row.club}</td>
                        <td class="d-none d-lg-table-cell text-nowrap">{row.requested_at}</td>
                        <td>
                            <div class="d-flex flex-wrap justify-content-end gap-1">
                                <button
                                    type="button"
                                    class="btn btn-sm btn-success"
                                    disabled={busy}
                                    onclick={() => vm.approveCostume(row.id)}
                                >
                                    {t("Approve")}
                                </button>
                                <button
                                    type="button"
                                    class="btn btn-sm btn-outline-danger"
                                    disabled={busy}
                                    onclick={() => vm.denyCostume(row.id)}
                                >
                                    {t("Deny")}
                                </button>
                            </div>
                        </td>
                    </tr>
                {:else}
                    <tr>
                        <td colspan="5" class="text-muted">{t("No costumes are waiting for review.")}</td>
                    </tr>
                {/each}
            </tbody>
        </table>
    </div>
</SlimView>
