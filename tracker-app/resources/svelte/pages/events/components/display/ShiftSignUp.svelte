<!--
    Sign up, at the end of the roster, where the new row will land. Pressing it shows what there
    is to choose (costume, preselected when we can guess it; plans where the event allows them;
    club or station when needed) and Confirm. With nothing to choose, it signs up straight away.
    When the shift overlaps another of their sign-ups, or someone else is already the picked
    costume's face character on the shift, it first asks whether to sign up anyway.
-->
<script lang="ts">
    import { t } from "$lib/i18n";
    import { tick, untrack } from "svelte";
    import { SignUpFormViewModel, type EventDisplayViewModel, type SignUpForm } from "../../models";
    import BusySpinner from "./BusySpinner.svelte";
    import SignUpChoices from "./SignUpChoices.svelte";

    let { vm, sign_up, shift_id }: { vm: EventDisplayViewModel; sign_up: SignUpForm; shift_id: number } = $props();

    const form = new SignUpFormViewModel(untrack(() => sign_up));
    let box: HTMLDivElement | undefined = $state();
    let area: HTMLDivElement | undefined = $state();
    let button: HTMLButtonElement | undefined = $state();

    const busy_key = $derived(`sign-up-${shift_id}`);
    const send = () => vm.send(sign_up.url, form.payload(), {
        shift_id,
        busy: busy_key,
        announce: { name: "shift_signed_up", properties: { kind: "trooper" } },
    });
    const is_sending = $derived(vm.isBusy(busy_key));

    //  Already on another shift at the same time: ask once, at Sign Up or else at Confirm.
    let overlap_ok = false;

    const checkOverlap = (then: () => void) =>
        vm.confirmOverlap(overlap_ok ? null : sign_up.overlap_warning, () => {
            overlap_ok = true;
            then();
        });

    const confirm = () => checkOverlap(() => vm.confirmFaceCharacter(form.costume_warning, send));

    const openForm = async () => {
        form.open();
        await tick();
        box?.querySelector("select")?.focus();
    };

    const start = () => checkOverlap(form.has_choices ? () => void openForm() : send);

    //  Sign Up above a long roster: come into view ready to go. With nothing to choose, the
    //  trooper still presses Sign Up here, so nobody is signed up by the jump alone.
    const getReady = async () => {
        if (form.has_choices) {
            form.open();
        }

        await tick();
        area?.scrollIntoView({ behavior: "smooth", block: "center" });
        const field = form.is_open ? box?.querySelector("select") : button;
        field?.focus({ preventScroll: true });
    };

    $effect(() => {
        if (vm.sign_up_requested === shift_id) {
            untrack(() => {
                if (vm.takeSignUpRequest(shift_id)) {
                    void getReady();
                }
            });
        }
    });
</script>

<div class="shift-signup" id="shift-signup-{shift_id}" bind:this={area}>
    {#if !form.is_open}
        <div class="shift-signup__start">
            <button type="button" class="btn btn-success shift-signup__button" disabled={vm.sending} onclick={start}
                    bind:this={button} aria-busy={is_sending}>
                <BusySpinner busy={is_sending} />
                {sign_up.is_full ? t("Join stand-by") : t("Sign Up")}
            </button>
            {#if sign_up.hint}
                <span class="text-muted">{sign_up.hint}</span>
            {/if}
        </div>
    {:else}
        <div class="shift-signup-primary shift-signup-primary--form" bind:this={box}>
            <span class="shift-signup-primary__label">{t("Sign up for this shift")}</span>
            <SignUpChoices {form} key="shift-{shift_id}" />
            <div class="shift-signup__confirm">
                <button type="button" class="btn btn-sm btn-success" disabled={!form.can_confirm || vm.sending}
                        onclick={confirm} aria-busy={is_sending}>
                    <BusySpinner busy={is_sending} />
                    {sign_up.is_full ? t("Confirm stand-by") : t("Confirm")}
                </button>
                <button type="button" class="btn btn-link btn-sm text-muted" onclick={form.close}>
                    {t("Never mind")}
                </button>
            </div>
            {#if sign_up.requires_costume && form.costume_id === ""}
                <span class="small text-muted shift-signup__hint">{t("Pick your costume, then press Confirm.")}</span>
            {/if}
        </div>
    {/if}
</div>
