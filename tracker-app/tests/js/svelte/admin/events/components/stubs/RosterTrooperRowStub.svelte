<!-- Stands in for RosterTrooperRow: the trooper's name and a Remove button. -->
<script lang="ts">
    import type { RosterTrooper } from "../../../../../../../resources/svelte/pages/admin/events/models/types";

    let { row, onremove }: { row: RosterTrooper; onremove: (row: RosterTrooper) => void } = $props();
</script>

<tr><td>{row.display_name} <button type="button" class="btn" onclick={() => onremove(row)}>Remove {row.display_name}</button></td></tr>
