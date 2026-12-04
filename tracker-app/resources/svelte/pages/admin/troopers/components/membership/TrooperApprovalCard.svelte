<script lang="ts">
    import { tooltip } from "$lib/actions/tooltip";
    import { t } from "$lib/i18n";
    import { untrack } from "svelte";
    import Alert from "$lib/components/ui/Alert.svelte";
    import type { TrooperApproval } from "../../models/vms";
    import { PendingTrooperApprovalViewModel } from "../../models/vms";
    import MembershipLookup from "./MembershipLookup.svelte";
    import TrooperApprovalCardFooter from "./TrooperApprovalCardFooter.svelte";

    interface Props {
        approval: TrooperApproval;
    }

    let { approval }: Props = $props();

    let vm = new PendingTrooperApprovalViewModel(untrack(() => approval));
</script>

<div class="card h-100 shadow-sm">
    <div
        class="card-header text-uppercase d-flex justify-content-between align-items-start gap-2"
    >
        {vm.approval.legal_name}
        {#if vm.approval.is_visitor}
            <span class="badge bg-info">{t("Visitor")}</span>
        {:else}
            <span class="badge bg-secondary">
                {vm.approval.membership_role}
            </span>
        {/if}
    </div>
    <div class="card-body details-list-box">
        <dl class="details-list mb-0">
            <dt>{t("Legal Name:")}</dt>
            <dd>{vm.approval.legal_name}</dd>
            <dt>{t("Display Name:")}</dt>
            <dd>{vm.approval.display_name}</dd>
            <dt>{t("Email:")}</dt>
            <dd>{vm.approval.email}</dd>
            <dt>{t("Phone:")}</dt>
            <dd>{vm.approval.phone ?? "n/a"}</dd>
            <dt>{t("Role:")}</dt>
            <dd>{vm.approval.membership_role}</dd>
            {#if vm.approval.is_minor && vm.approval.guardian}
                <dt class="text-warning fw-bold">{t("Parent/Guardian:")}</dt>
                <dd class="text-warning">
                    {vm.approval.guardian.email}
                </dd>
                <dt class="text-warning fw-bold">{t("Legal Name:")}</dt>
                <dd class="text-warning">
                    {vm.approval.guardian.legal_name}
                </dd>
                <dt class="text-warning fw-bold">{t("Display Name:")}</dt>
                <dd class="text-warning">
                    {vm.approval.guardian.display_name}
                </dd>
            {/if}
        </dl>
        <hr />
        {#if vm.visitation_expired}
            <Alert type="warning" icon="fa-solid fa-clock-rotate-left">
                {t("Access renewal, previous access expired")}
                <b use:tooltip={vm.approval.visitor_expires_exact}>{vm.approval.visitor_expires_diff_for_humans}</b>.
            </Alert>
        {/if}
        {#if vm.approval.trooper_requests.length > 0}
            <h6 class="text-uppercase mb-2">{t("Membership Requests")}</h6>
            {#each vm.approval.trooper_requests as request}
                <div class="details-list-box border rounded p-2 mb-2">
                    <dl class="details-list mb-0 small">
                        <dt>{t("Primary Organization:")}</dt>
                        <dd>
                            {#if request.primary_organization.requires_guardian}
                                <i
                                    class="fa-solid fa-shield-halved text-warning me-1"
                                ></i>
                            {/if}
                            {request.primary_organization.name}
                        </dd>
                        <dt>{t("Requested Unit:")}</dt>
                        <dd>
                            {#if request.organization.parent_name}
                                {request.organization.parent_name} —
                            {/if}
                            {request.organization.name}
                        </dd>
                        <dt>{t("Identifier:")}</dt>
                        <dd>
                            {request.identifier || "n/a"}
                        </dd>
                    </dl>
                    <MembershipLookup trooper_request_id={request.id} />
                </div>
            {/each}
        {:else if vm.approval.membership_role === "handler"}
            <Alert type="warning" icon="fa-triangle-exclamation">
                {t("This trooper is registered as a Handler and not required to select a unit.")}
            </Alert>
        {:else}
            <Alert type="info" icon="fa-solid fa-circle-info">
                {t("This trooper has not requested membership in any organization.")}
            </Alert>
        {/if}
    </div>
    <TrooperApprovalCardFooter {vm} />
</div>
