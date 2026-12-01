<script lang="ts">
    import { t } from "$lib/i18n";

    let { name, can_attend }: { name: string; can_attend: boolean } = $props();
</script>

{#if can_attend}
    <span class="badge rounded-pill text-bg-success me-1" data-can-attend="1">
        <i class="fa fa-fw fa-check"></i>{name}
        <span class="visually-hidden">{t("can attend")}</span>
    </span>
{:else}
    <span class="badge rounded-pill border border-danger text-danger me-1" data-can-attend="0">
        <i class="fa fa-fw fa-xmark"></i>{name}
        <span class="visually-hidden">{t("can't attend")}</span>
    </span>
{/if}
