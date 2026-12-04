<script lang="ts">
    import { tooltip } from "$lib/actions/tooltip";
    import { t } from "$lib/i18n";
    import type { PermissionRequest, PermissionRequestOrganization } from "../../models/vms";

    interface Props {
        request: PermissionRequest;
    }

    let { request }: Props = $props();
</script>

<dl class="row mb-0">
    <dt class="col-4">{t("Trooper:")}</dt>
    <dd class="col-8">
        {request.trooper.display_name}
        <span class="text-muted small">({request.trooper.legal_name})</span>
    </dd>
    {#if request.requester}
        <dt class="col-4">{t("Requested By:")}</dt>
        <dd class="col-8">{request.requester.display_name}</dd>
    {/if}
    <dt class="col-4">{t("Submitted:")}</dt>
    <dd class="col-8" use:tooltip={request.created_exact}>{request.created}</dd>
    {#if request.membership_role_label}
        <dt class="col-4">{t("Role:")}</dt>
        <dd class="col-8">{request.membership_role_label}</dd>
    {/if}
    {#snippet organizationList(organizations: PermissionRequestOrganization[])}
        {#each organizations as organization (organization.id)}
            <div>
                {#if organization.parent_name}
                    {organization.parent_name} —
                {/if}
                {organization.name}
            </div>
        {/each}
    {/snippet}
    {#if request.moderated_organizations_to_add.length > 0}
        <dt class="col-4">{t("Add Moderation:")}</dt>
        <dd class="col-8">
            {@render organizationList(request.moderated_organizations_to_add)}
        </dd>
    {/if}
    {#if request.moderated_organizations_to_remove.length > 0}
        <dt class="col-4">{t("Remove Moderation:")}</dt>
        <dd class="col-8">
            {@render organizationList(request.moderated_organizations_to_remove)}
        </dd>
    {/if}
    {#each request.extension_changes as change (change.label)}
        <dt class="col-4">{change.label}:</dt>
        <dd class="col-8">{change.value}</dd>
    {/each}
    {#if request.note}
        <dt class="col-4">{t("Note:")}</dt>
        <dd class="col-8" style="white-space: pre-line">{request.note}</dd>
    {/if}
    {#if request.denial_reason}
        <dt class="col-4">{t("Denial Reason:")}</dt>
        <dd class="col-8">{request.denial_reason}</dd>
    {/if}
</dl>
