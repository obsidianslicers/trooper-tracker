<!-- The 30D, 60D, ... buttons that pick how far back a list looks, with All Time when `all_time` is set. -->
<script lang="ts">
    import { t } from "$lib/i18n";

    interface Props {
        /** null is all time */
        days: number | null;
        all_time?: boolean;
    }

    let { days, all_time = false }: Props = $props();

    const INTERVALS = [30, 60, 90, 180, 360];

    const url = (interval: number | "all"): string => {
        const params = new URLSearchParams(window.location.search);
        params.set("days", String(interval));
        // another range has other pages
        params.delete("page");

        return `${window.location.pathname}?${params}`;
    };
</script>

<div class="btn-group shadow-sm">
    {#if all_time}
        <a href={url("all")} class={["btn btn-sm btn-outline-dark", days === null && "active"]}>
            {t("All Time")}
        </a>
    {/if}
    {#each INTERVALS as interval (interval)}
        <a href={url(interval)} class={["btn btn-sm btn-outline-dark", days === interval && "active"]}>
            {t(":daysD", { days: interval })}
        </a>
    {/each}
</div>
