<script lang="ts">
    import { t } from "$lib/i18n";
    import type { ListViewModel } from "../models";

    interface Props {
        vm: ListViewModel;
    }

    let { vm }: Props = $props();

    const POLL_MILLISECONDS = 10000;

    $effect(() => {
        if (!vm.is_deploying) {
            return;
        }

        const timer = setInterval(vm.refreshDeploy, POLL_MILLISECONDS);

        return () => clearInterval(timer);
    });
</script>

<div class="card mt-4">
    <div class="card-header">{t("Deploy plugin changes")}</div>
    <div class="card-body">
        <p class="text-muted small">
            {t("Plugins that turn on at the next deploy, and updates waiting for their packages, can go live now. The server installs their packages and turns them on without updating the tracker itself. The site shows a maintenance page for a few seconds.")}
        </p>

        {#if vm.deploy.message}
            <p class="small">
                <i class="fa fa-fw fa-spinner fa-spin"></i>
                {vm.deploy.message}
            </p>
        {/if}

        {#if vm.deploy.is_runner_missing}
            <p class="small text-warning">
                {t("The server hasn't checked for requests lately. It needs a cron entry for bin/plugins-deploy-requested; see Plugin deploys from Command Staff in docs/DEPLOY.md.")}
            </p>
        {/if}

        {#if vm.deploy.last_run}
            <p class={["small", vm.deploy.last_run.succeeded ? "text-success" : "text-danger"]}>
                {vm.deploy.last_run.text}
            </p>
            {#if vm.deploy.last_run.log}
                <pre class="deploy-log small border rounded p-2">{vm.deploy.last_run.log}</pre>
            {/if}
        {/if}

        <button
            type="button"
            class="btn btn-primary"
            disabled={vm.is_deploying || vm.is_requesting_deploy}
            onclick={vm.requestDeploy}
        >
            {#if vm.is_requesting_deploy}
                <i class="fa fa-fw fa-spinner fa-spin"></i>
            {/if}
            {t("Deploy now")}
        </button>
    </div>
</div>

<style>
    .deploy-log {
        max-height: 20rem;
        overflow: auto;
        white-space: pre-wrap;
    }
</style>
