<!-- Stands in for RosterGuestRow: the guest's name. -->
<script lang="ts">
    import type { RosterGuest } from "../../../../../../../resources/svelte/pages/admin/events/models/types";

    let { guest }: { guest: RosterGuest } = $props();
</script>

<tr><td>{guest.name}</td></tr>
