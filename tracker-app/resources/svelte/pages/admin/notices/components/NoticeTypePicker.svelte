<script lang="ts">
    import InputError from "$lib/components/form/InputError.svelte";
    import Emoji from "$lib/components/ui/Emoji.svelte";
    import type { Option } from "$lib/domains/types.svelte";

    interface Props {
        label: string;
        options: Option[];
        value: unknown;
        errors?: string | string[];
    }

    let { label, options, value = $bindable(), errors = [] }: Props = $props();

    const name = "notice-type-" + crypto.randomUUID();
</script>

<fieldset>
    <legend class="form-label">{label}</legend>
    <div class="d-flex flex-wrap gap-2">
        {#each options as option (option.value)}
            <input
                type="radio"
                class="btn-check"
                id="{name}-{option.value}"
                {name}
                value={option.value}
                bind:group={value}
            />
            <label class="btn btn-outline-secondary" for="{name}-{option.value}">
                <Emoji name={String(option.value)} />
                {option.label}
            </label>
        {/each}
    </div>
    <InputError {errors} />
</fieldset>

<style>
    legend {
        font-size: 1rem;
    }
</style>
