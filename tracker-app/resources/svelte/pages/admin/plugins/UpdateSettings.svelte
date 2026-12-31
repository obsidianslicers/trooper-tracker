<script lang="ts">
    import { t } from "$lib/i18n";
    import SubmitButtonContainer from "$lib/components/form/SubmitButtonContainer.svelte";
    import CancelButton from "$lib/components/ui/buttons/CancelButton.svelte";
    import SubmitButton from "$lib/components/ui/buttons/SubmitButton.svelte";
    import SlimView from "$lib/components/ui/SlimView.svelte";
    import pageState from "$lib/states/page-state.svelte";
    import { getRoute } from "$lib/utils";
    import { usePage } from "@inertiajs/svelte";
    import SettingField from "./components/SettingField.svelte";
    import { UpdateSettingsViewModel, type UpdateSettingsPageData } from "./models";

    const page = usePage<UpdateSettingsPageData>();

    pageState.title = t(":plugin Settings", { plugin: page.props.plugin.name });

    let vm = new UpdateSettingsViewModel(page.props);
</script>

<SlimView wide={true}>
    <form onsubmit={vm.submit} novalidate>
        {#each vm.sections as section, index (index)}
            {#if section.title}
                <fieldset class="border rounded px-3 pb-1 mb-4">
                    <legend class="h5 float-none w-auto px-2 mb-2">{section.title}</legend>
                    {#each section.fields as field (field.key)}
                        <SettingField
                            {field}
                            bind:value={vm.form.settings[field.key]}
                            errors={vm.errorsFor(field)}
                        />
                    {/each}
                </fieldset>
            {:else}
                {#each section.fields as field (field.key)}
                    <SettingField
                        {field}
                        bind:value={vm.form.settings[field.key]}
                        errors={vm.errorsFor(field)}
                    />
                {/each}
            {/if}
        {/each}
        <SubmitButtonContainer>
            <SubmitButton label={t("Save")} submitting={vm.submitting} />
            <CancelButton href={getRoute("admin.plugins.index")} />
        </SubmitButtonContainer>
    </form>
</SlimView>

