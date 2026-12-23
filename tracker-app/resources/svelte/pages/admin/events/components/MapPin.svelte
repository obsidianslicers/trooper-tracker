<!--
    The event's map pin. The tracker places it from the venue address when the event is saved,
    so the coordinates stay folded away: most coordinators never need them, and typed-in numbers
    were the only way a pin got placed before. They open to fix a pin that landed in the wrong
    place, and on their own when one of them has an error, came from a pasted request, or the
    tracker couldn't find the address.
-->
<script lang="ts">
    import InputHelp from "$lib/components/form/InputHelp.svelte";
    import InputText from "$lib/components/form/InputText.svelte";
    import { t } from "$lib/i18n";
    import type { EventFormViewModel } from "../models";

    interface Props {
        vm: EventFormViewModel<unknown>;
    }
    let { vm }: Props = $props();

    const latitude = $derived(String(vm.form.latitude ?? "").trim());
    const longitude = $derived(String(vm.form.longitude ?? "").trim());
    const placed = $derived(latitude !== "" && longitude !== "");
    const needs_pin = $derived(vm.geocode_failed && !placed);
    const needs_attention = $derived(
        needs_pin || !!vm.errors.latitude || !!vm.errors.longitude
            || vm.wasPasted(["latitude", "longitude"]));
    const map_url = $derived(
        `https://www.openstreetmap.org/?mlat=${encodeURIComponent(latitude)}&mlon=${encodeURIComponent(longitude)}#map=17/${encodeURIComponent(latitude)}/${encodeURIComponent(longitude)}`);
</script>

<details class="mt-3" open={needs_attention}>
    <summary>
        {placed
            ? t("Map pin: :coordinates", { coordinates: `${latitude}, ${longitude}` })
            : t("Map pin: not placed yet")}
    </summary>
    {#if needs_pin}
        <div class="alert alert-warning mt-2" role="alert">
            {t("The tracker couldn't find the venue address on a map. Check the address, or type the pin's latitude and longitude below.")}
        </div>
    {/if}
    <InputHelp>
        {t("The tracker places the pin from the venue address when you save. Change these only if the pin is in the wrong place; changing the venue address moves it again.")}
        {#if placed}
            <a href={map_url} target="_blank" rel="noopener noreferrer">{t("Check it on a map")}</a>
        {/if}
    </InputHelp>
    <div class="row">
        <div class="col-12 col-md-6 mb-3">
            <InputText
                label={t("Latitude")}
                bind:value={vm.form.latitude}
                errors={vm.errors.latitude}
            />
        </div>
        <div class="col-12 col-md-6">
            <InputText
                label={t("Longitude")}
                bind:value={vm.form.longitude}
                errors={vm.errors.longitude}
            />
        </div>
    </div>
</details>
