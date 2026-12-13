<script lang="ts">
    import InputError from "./InputError.svelte";
    import InputLabel from "./InputLabel.svelte";
    interface Props {
        value?: string | null;
        type?: "text" | "date" | "datetime" | "time" | "password" | null;
        searching?: boolean | null;
        label?: string | null;
        placeholder?: string | null;
        errors?: string | string[];
        disabled?: boolean;
        multiline?: boolean;
        rows?: number | null;
        style?: string | null;
        bare?: boolean;
        onchange?: (() => void) | null;
        oninput?: (() => void) | null;
        onfocus?: (() => void) | null;
        onblur?: (() => void) | null;
        /** Suggestions offered as you type (a datalist); any other value can still be typed. */
        options?: string[] | null;
    }

    const id = "id-" + crypto.randomUUID();

    let {
        value = $bindable(),
        type = "text",
        searching = false,
        label = null,
        placeholder = null,
        errors = [],
        disabled = false,
        multiline = false,
        rows = null,
        style = null,
        bare = false,
        onchange = null,
        oninput = null,
        onfocus = null,
        onblur = null,
        options = null,
    }: Props = $props();

    const list_id = $derived(options ? `${id}-options` : undefined);
</script>

{#snippet suggestions()}
    {#if options}
        <datalist id={list_id}>
            {#each options as option (option)}
                <option value={option}></option>
            {/each}
        </datalist>
    {/if}
{/snippet}

{#if bare}
    {#if multiline}
        <textarea
            class={[
                "form-control",
                errors && errors.length > 0 ? "is-invalid" : "",
            ]}
            {id}
            {disabled}
            {placeholder}
            {onchange}
            {oninput}
            {onfocus}
            {onblur}
            {rows}
            {style}
            bind:value
            autocomplete="off"></textarea>
    {:else}
        <input
            class={[
                "form-control",
                errors && errors.length > 0 ? "is-invalid" : "",
                searching ? "searching" : "",
            ]}
            {id}
            {type}
            {disabled}
            {placeholder}
            {onchange}
            {oninput}
            {onfocus}
            {onblur}
            list={list_id}
            bind:value
            autocomplete="off"
        />
    {/if}
    {@render suggestions()}
    <InputError {errors} />
{:else}
    <div class="form-floating">
        {#if multiline}
            <textarea
                class={[
                    "form-control",
                    errors && errors.length > 0 ? "is-invalid" : "",
                ]}
                {id}
                {disabled}
                {placeholder}
                {onchange}
                {oninput}
                {onfocus}
                {onblur}
                {rows}
                {style}
                bind:value
                autocomplete="off"></textarea>
        {:else}
            <input
                class={[
                    "form-control",
                    errors && errors.length > 0 ? "is-invalid" : "",
                    searching ? "searching" : "",
                ]}
                {id}
                {type}
                {disabled}
                {placeholder}
                {onchange}
                {oninput}
                {onfocus}
                {onblur}
                list={list_id}
                bind:value
                autocomplete="off"
            />
        {/if}
        <InputLabel {id} {label} />
        {@render suggestions()}
        <InputError {errors} />
    </div>
{/if}
