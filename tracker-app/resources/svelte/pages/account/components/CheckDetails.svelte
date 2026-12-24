<!-- Asks a trooper imported from an old tracker to check the profile below, until they confirm or save it -->
<script lang="ts">
    import { t } from "$lib/i18n";
    import SubmitButton from "$lib/components/ui/buttons/SubmitButton.svelte";
    import { createPartialReloadOptions, getRoute } from "$lib/utils";
    import { router } from "@inertiajs/svelte";

    interface Props {
        onconfirmed: () => void;
    }

    let { onconfirmed }: Props = $props();

    let submitting = $state(false);

    //  Gone as soon as it's tapped, and back only if saving fails: removed after the round trip,
    //  the profile below would jump up under the trooper's finger.
    function confirm() {
        if (submitting) return;
        submitting = true;
        router.post(getRoute("account.confirm-details"), {}, createPartialReloadOptions({
            onSuccess: onconfirmed,
            onFinish: () => {
                submitting = false;
            },
        }));
    }
</script>

{#if !submitting}
    <section class="card border-info mb-4" aria-labelledby="check-details-title">
        <div class="card-body p-4 d-flex flex-column flex-md-row align-items-md-center gap-3">
            <div class="flex-grow-1">
                <h2 id="check-details-title" class="h4 mb-2">
                    <i class="fa fa-fw fa-id-card text-info"></i>
                    {t("Check your details")}
                </h2>
                <p class="mb-0">
                    {t("Your account came over from the old Troop Tracker. Please check that your legal name below is right, because event coordinators use it. How often we email you is on the Notifications tab.")}
                </p>
            </div>
            <div class="d-grid text-nowrap">
                <SubmitButton label={t("Looks right")} click={confirm} />
            </div>
        </div>
    </section>
{/if}
