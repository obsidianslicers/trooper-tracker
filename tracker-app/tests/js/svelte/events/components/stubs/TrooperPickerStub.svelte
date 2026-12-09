<!-- Stands in for TrooperPicker: one button that "picks" trooper 9. -->
<script lang="ts">
    let { button_label, onSelected }: { button_label: string; onSelected: (trooper: { id: number }) => void } = $props();
</script>

<button type="button" class="btn btn-sm" onclick={() => onSelected({ id: 9 })}>{button_label}</button>
