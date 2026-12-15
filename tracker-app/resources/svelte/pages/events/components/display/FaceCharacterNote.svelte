<!-- Under a costume picker: someone else is already the picked costume's face character on the shift. Only a warning. -->
<script lang="ts">
    let { warning }: { warning: string } = $props();
</script>

<div class="face-character-notice d-flex align-items-baseline gap-2 w-100" role="note">
    <i class="fa fa-fw fa-triangle-exclamation flex-shrink-0" aria-hidden="true"></i>
    <span>{warning}</span>
</div>
