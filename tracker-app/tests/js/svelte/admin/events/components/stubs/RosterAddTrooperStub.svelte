<!-- Stands in for RosterAddTrooper: says which shift it adds to. -->
<script lang="ts">
    import type { RosterShift } from "../../../../../../../resources/svelte/pages/admin/events/models/types";

    let { shift }: { shift: RosterShift } = $props();
</script>

<span>Add a trooper to {shift.time_display}</span>
