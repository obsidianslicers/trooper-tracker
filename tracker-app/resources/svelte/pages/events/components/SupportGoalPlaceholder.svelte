<!-- Holds the support goal's place while it loads, so the events below don't jump down when it arrives -->
<script lang="ts">
    import { t } from "$lib/i18n";
    import Emoji from "$lib/components/ui/Emoji.svelte";
</script>

<div class="card mb-3 placeholder-glow" aria-busy="true" data-testid="support-goal-placeholder">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <h5 class="mb-0">
                <Emoji name="target" /> {t("This Month's Support Goal")}
                <span class="placeholder amount"></span>
            </h5>
            <span class="btn btn-sm btn-outline-success disabled placeholder col-12 col-sm-3" aria-hidden="true"></span>
        </div>
        <div class="d-flex align-items-center gap-2 mb-2">
            <div class="progress flex-grow-1" aria-hidden="true"></div>
        </div>
        <p class="mb-0 small d-none d-md-block" aria-hidden="true">
            <span class="placeholder col-12"></span>
            <span class="placeholder col-7"></span>
        </p>
    </div>
</div>

<style>
    .progress {
        height: 1.25rem;
    }

    /* as wide as "- $300.00", so the title wraps where the real one does */
    .amount {
        width: 6.5em;
    }
</style>
