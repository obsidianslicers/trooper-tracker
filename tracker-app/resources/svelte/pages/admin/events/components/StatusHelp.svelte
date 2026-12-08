<!--
    What the chosen event status does, with the others a tap away. The names alone don't say
    enough ("Sign Up Locked", "Manual Selection").
-->
<script lang="ts">
    import InputHelp from "$lib/components/form/InputHelp.svelte";
    import type { Option } from "$lib/domains/types.svelte";
    import { t } from "$lib/i18n";

    interface Props {
        status: string;
        options: Option[];
    }
    let { status, options }: Props = $props();

    const descriptions: Record<string, string> = {
        draft: t("Not on the event list yet, and no sign-ups. Opening it from here tells troopers about the event."),
        open: t("Troopers can sign up. Once a shift is full, new sign-ups go on stand-by."),
        manualselection: t("Every sign-up starts on stand-by. You pick who goes by changing them to Going, and they are told."),
        locked: t("No new sign-ups, and troopers can't change or cancel theirs. You can still change the roster."),
        closed: t("The event is over. This is set for you a few hours after the last shift ends."),
        cancelled: t("The event is off. Every sign-up is cancelled, and troopers who were going are told."),
    };
</script>

<InputHelp>
    {#if descriptions[status]}
        <div><i>{descriptions[status]}</i></div>
    {/if}
    <details class="mt-1">
        <summary>{t("What do the statuses mean?")}</summary>
        <dl class="mt-2 mb-0">
            {#each options as option (option.value)}
                <dt>{option.label}</dt>
                <dd>{descriptions[String(option.value)]}</dd>
            {/each}
        </dl>
    </details>
</InputHelp>
