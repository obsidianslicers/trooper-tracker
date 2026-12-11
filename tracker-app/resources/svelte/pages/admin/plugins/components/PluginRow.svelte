<script lang="ts">
    import { t } from "$lib/i18n";
    import { getRoute } from "$lib/utils";
    import type { ListViewModel, PluginRow } from "../models";

    interface Props {
        vm: ListViewModel;
        plugin: PluginRow;
    }

    let { vm, plugin }: Props = $props();

    const busy = $derived(vm.working === plugin.slug);
    const heading_id = $derived(`plugin-${plugin.slug}`);

    const capability_icons: Record<string, string> = {
        middleware: "fa-route",
        events: "fa-bolt",
        forms: "fa-pen-to-square",
        login: "fa-right-to-bracket",
        donations: "fa-hand-holding-dollar",
        "club-data": "fa-users",
        schedule: "fa-clock",
        webhooks: "fa-plug",
    };
</script>

<div class="col">
    <article
        class="card plugin-card plugin-card-{plugin.status.tone} h-100"
        aria-labelledby={heading_id}
    >
        <div class="card-body">
            <div class="d-flex justify-content-between align-items-start gap-2">
                <div>
                    <h2 class="h5 mb-1" id={heading_id}>{plugin.name}</h2>
                    <div class="plugin-meta small text-muted">
                        <span>{plugin.slug}</span>
                        <span>v{plugin.version}</span>
                        <span>{plugin.source}</span>
                    </div>
                    {#if plugin.author}
                        <div class="small text-muted">{plugin.author}</div>
                    {/if}
                </div>
                <span
                    class="badge text-bg-{plugin.status.tone} text-nowrap"
                    title={plugin.status.title}
                >
                    {plugin.status.label}
                </span>
            </div>

            {#if plugin.description}
                <p class="mt-3 mb-0">{plugin.description}</p>
            {/if}

            {#if plugin.capabilities.length > 0}
                <ul class="plugin-capabilities list-unstyled mt-3 mb-0" aria-label={t("What it can do")}>
                    {#each plugin.capabilities as capability (capability.value)}
                        <li
                            class="badge rounded-pill text-bg-dark border border-secondary fw-normal"
                            title={capability.explanation}
                        >
                            <i class="fa fa-fw {capability_icons[capability.value] ?? 'fa-puzzle-piece'}"></i>
                            {capability.label}
                        </li>
                    {/each}
                </ul>
            {/if}

            {#if plugin.pending_upgrade || plugin.requirements || plugin.last_error}
                <ul class="list-unstyled small mt-3 mb-0">
                    {#if plugin.pending_upgrade}
                        <li
                            class="text-warning"
                            title={t("Run php artisan plugins:reconcile to finish updating it.")}
                        >
                            <i class="fa fa-fw fa-arrows-rotate"></i>
                            {plugin.pending_upgrade}
                        </li>
                    {/if}
                    {#if plugin.requirements}
                        <li class={plugin.requirements.is_problem ? "text-danger" : "text-muted"}>
                            <i
                                class={[
                                    "fa fa-fw",
                                    plugin.requirements.is_problem
                                        ? "fa-triangle-exclamation"
                                        : "fa-box",
                                ]}
                            ></i>
                            {plugin.requirements.text}
                        </li>
                    {/if}
                    {#if plugin.last_error}
                        <li class="text-danger">
                            <i class="fa fa-fw fa-circle-exclamation"></i>
                            {plugin.last_error}
                        </li>
                    {/if}
                </ul>
            {/if}
        </div>

        <div class="card-footer d-flex flex-wrap justify-content-end gap-2">
            {#if plugin.has_settings}
                <a
                    href={getRoute("admin.plugins.settings.edit", { slug: plugin.slug })}
                    class="btn btn-sm btn-outline-secondary"
                >
                    <i class="fa fa-fw fa-gear"></i>
                    {t("Settings")}
                </a>
            {/if}
            {#if plugin.toggle === "disable"}
                <button
                    type="button"
                    class="btn btn-sm btn-outline-danger"
                    disabled={busy}
                    onclick={() => vm.toggle(plugin)}
                >
                    {t("Disable")}
                </button>
            {:else if plugin.toggle === "cancel"}
                <button
                    type="button"
                    class="btn btn-sm btn-link text-muted"
                    disabled={busy}
                    onclick={() => vm.toggle(plugin)}
                >
                    {t("Cancel")}
                </button>
            {:else}
                <button
                    type="button"
                    class="btn btn-sm btn-outline-success"
                    disabled={busy || !plugin.can_enable}
                    onclick={() => vm.toggle(plugin)}
                >
                    {t("Enable")}
                </button>
            {/if}
            {#if plugin.is_installed}
                <button
                    type="button"
                    class="btn btn-sm btn-danger"
                    disabled={busy}
                    onclick={() => vm.confirmUninstall(plugin)}
                >
                    {t("Uninstall")}
                </button>
            {/if}
        </div>
    </article>
</div>

<style>
    .plugin-card {
        border-left: 4px solid var(--bs-border-color);
    }

    .plugin-card-success {
        border-left-color: var(--bs-success);
    }

    .plugin-card-warning {
        border-left-color: var(--bs-warning);
    }

    .plugin-card-danger {
        border-left-color: var(--bs-danger);
    }

    .plugin-card-info {
        border-left-color: var(--bs-info);
    }

    .plugin-meta {
        display: flex;
        flex-wrap: wrap;
        column-gap: 0.5rem;
    }

    .plugin-meta span + span::before {
        content: "·";
        margin-right: 0.5rem;
    }

    .plugin-capabilities {
        display: flex;
        flex-wrap: wrap;
        gap: 0.375rem;
    }
</style>
