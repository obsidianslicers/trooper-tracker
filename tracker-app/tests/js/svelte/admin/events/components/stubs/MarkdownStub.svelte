<!-- Stands in for InputMarkdown, whose editor needs a real browser: a plain labelled textarea. -->
<script lang="ts">
    let { label, value = $bindable("") }: { label: string; value?: string | null } = $props();
</script>

<label>{label}<textarea bind:value></textarea></label>
