import type { SelectableOrganization } from "$lib/components/models/OrganizationSelectionViewModel.svelte";

/** DeniedRequestResource. */
export type DeniedRequest = {
    id: number;
    club: string | null;
    organization_id: number;
    identifier: string | null;
    region_id: number | null;
    unit_id: number | null;
};

/** DeniedPageData. */
export type DeniedPageData = {
    denial_reason: string | null;
    denied_requests: DeniedRequest[];
    organizations: SelectableOrganization[];
    account_type: "member" | "visitor" | "handler";
};
