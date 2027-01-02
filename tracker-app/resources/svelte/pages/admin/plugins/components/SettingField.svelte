<script lang="ts">
    import { t } from "$lib/i18n";
    import InputContainer from "$lib/components/form/InputContainer.svelte";
    import InputHelp from "$lib/components/form/InputHelp.svelte";
    import InputPassword from "$lib/components/form/InputPassword.svelte";
    import InputSelect from "$lib/components/form/InputSelect.svelte";
    import InputText from "$lib/components/form/InputText.svelte";
    import type { PluginSettingField } from "../models";

    let {
        field,
        value = $bindable(),
        errors,
    }: {
        field: PluginSettingField;
        value: string;
        errors: string | string[];
    } = $props();

    const yes_no = [
        { value: "1", label: t("Yes") },
        { value: "0", label: t("No") },
    ];
</script>

<InputContainer>
    {#if field.type === "secret"}
        <InputPassword label={field.label} bind:value {errors} />
        {#if field.is_saved}
            <InputHelp>{t("Saved. Leave empty to keep it.")}</InputHelp>
        {:else if field.is_from_environment}
            <InputHelp>{t("Set in the server's environment. Leave empty to keep it.")}</InputHelp>
        {/if}
    {:else if field.type === "boolean"}
        <InputSelect label={field.label} options={yes_no} bind:value {errors} />
    {:else}
        <InputText label={field.label} bind:value {errors} />
    {/if}
    {#if field.type !== "secret" && field.is_from_environment}
        <InputHelp>{t("From the server's environment until you change it here.")}</InputHelp>
    {/if}
    {#if field.help}
        <InputHelp>{field.help}</InputHelp>
    {/if}
</InputContainer>
