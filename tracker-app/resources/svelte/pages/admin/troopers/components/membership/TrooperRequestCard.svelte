<script lang="ts">
    import { t } from "$lib/i18n";
    import { untrack } from "svelte";
    import type { TrooperRequest } from "../../models/vms";
    import { PendingTrooperRequestViewModel } from "../../models/vms";
    import MembershipLookup from "./MembershipLookup.svelte";
    import TrooperRequestCardFooter from "./TrooperRequestCardFooter.svelte";

    interface Props {
        request: TrooperRequest;
    }

    let { request }: Props = $props();

    let vm = new PendingTrooperRequestViewModel(untrack(() => request));
</script>

<div class="card h-100">
    <div
        class="card-header text-uppercase d-flex justify-content-between align-items-start gap-2"
    >
        {vm.request.trooper.legal_name}
        <span class="badge bg-secondary">
            {vm.request.primary_organization.name}
        </span>
    </div>
    <div class="card-body details-list-box">
        <dl class="details-list">
            <dt>{t("Legal Name:")}</dt>
            <dd>{vm.request.trooper.legal_name}</dd>
            <dt>{t("Display Name:")}</dt>
            <dd>{vm.request.trooper.display_name}</dd>
            <dt>{t("Email:")}</dt>
            <dd>{vm.request.trooper.email}</dd>
            <dt>{t("Phone:")}</dt>
            <dd>{vm.request.trooper.phone ?? "n/a"}</dd>
            <dt>{t("Primary Organization:")}</dt>
            <dd>{vm.request.primary_organization.name}</dd>
            {#if vm.request.organization.id !== vm.request.primary_organization.id}
                <dt>{t("Requested Unit:")}</dt>
                <dd>
                    {#if vm.request.organization.parent_name}
                        {vm.request.organization.parent_name} —
                    {/if}
                    {vm.request.organization.name}
                </dd>
            {/if}
            {#if vm.request.identifier}
                <dt>{t("Identifier:")}</dt>
                <dd>{vm.request.identifier}</dd>
            {/if}
            {#if vm.request.denial_reason}
                <dt>{t("Denial Reason:")}</dt>
                <dd>{vm.request.denial_reason}</dd>
            {/if}
        </dl>
        <MembershipLookup trooper_request_id={vm.request.id} />
    </div>
    <TrooperRequestCardFooter {vm} />
</div>
