<script lang="ts">
    import { onMount } from 'svelte';
    import Starfield from './components/Starfield.svelte';
    import CalendarSlide from './components/slides/CalendarSlide.svelte';
    import CharitySlide from './components/slides/CharitySlide.svelte';
    import CostumesSlide from './components/slides/CostumesSlide.svelte';
    import EventTypesSlide from './components/slides/EventTypesSlide.svelte';
    import GarrisonSlide from './components/slides/GarrisonSlide.svelte';
    import HolidaysSlide from './components/slides/HolidaysSlide.svelte';
    import HoursSlide from './components/slides/HoursSlide.svelte';
    import IntroSlide from './components/slides/IntroSlide.svelte';
    import MilestonesSlide from './components/slides/MilestonesSlide.svelte';
    import SquadSlide from './components/slides/SquadSlide.svelte';
    import StandingSlide from './components/slides/StandingSlide.svelte';
    import SummarySlide from './components/slides/SummarySlide.svelte';
    import TroopsSlide from './components/slides/TroopsSlide.svelte';
    import { Soundtrack } from './models/Soundtrack';
    import type { StorySharer } from './models/StorySharer';
    import { WrappedStoryViewModel } from './models/WrappedStoryViewModel.svelte';
    import type { PlayerProps } from './models/types';

    interface Props extends PlayerProps {
        /** Leaves the story; the page goes back to the list of years by default. */
        onclose?: () => void;
        soundtrack?: Soundtrack;
        sharer?: StorySharer;
    }

    let { onclose, soundtrack, sharer, ...props }: Props = $props();

    // The props are fixed for the page's life: the server renders them once into data-props.
    // svelte-ignore state_referenced_locally
    const vm = new WrappedStoryViewModel(props);
    // svelte-ignore state_referenced_locally
    const sound = soundtrack ?? new Soundtrack(props.music_url);
    let has_sound = $state(false);
    let sound_tapped = $state(false);
    // Sound can only start from a tap: on the first slide the button says so until it's used.
    const hints_sound = $derived(!sound_tapped && vm.index === 0);

    function toggleSound(): void {
        sound_tapped = true;

        if (has_sound) {
            sound.stop();
        } else {
            sound.start(vm.index === 0);
        }

        has_sound = !has_sound;
    }

    $effect(() => {
        if (vm.jumps > 0 && has_sound) {
            sound.whoosh();

            if (vm.slide === 'holidays') {
                sound.chimes();
            }
        }
    });

    const HOLD_MS = 220;
    let pressed_at = 0;
    let hold_timer: ReturnType<typeof setTimeout> | undefined;

    function close(): void {
        if (onclose) {
            onclose();
        } else {
            window.location.href = vm.close_url;
        }
    }

    function press(): void {
        pressed_at = performance.now();
        hold_timer = setTimeout(() => (vm.is_held = true), HOLD_MS);
    }

    function release(event: PointerEvent): void {
        clearTimeout(hold_timer);
        const was_tap = performance.now() - pressed_at < HOLD_MS;
        vm.is_held = false;

        if (!was_tap) {
            return;
        }

        const target = event.currentTarget as HTMLElement;
        const { left, width } = target.getBoundingClientRect();

        if (event.clientX - left < width / 3) {
            vm.previous();
        } else {
            vm.next();
        }
    }

    function keydown(event: KeyboardEvent): void {
        const actions: Record<string, () => void> = {
            ArrowRight: () => vm.next(),
            ArrowLeft: () => vm.previous(),
            Home: () => vm.go(0),
            End: () => vm.go(vm.slides.length - 1),
            ' ': () => vm.togglePause(),
            Escape: close,
        };

        if (actions[event.key] && !(event.target instanceof HTMLButtonElement && event.key === ' ')) {
            event.preventDefault();
            actions[event.key]();
        }
    }

    onMount(() => {
        document.body.classList.add('wrapped-open');
        let frame = 0;
        let last = performance.now();
        const tick = (now: number): void => {
            vm.advance(now - last);
            last = now;
            frame = requestAnimationFrame(tick);
        };

        frame = requestAnimationFrame(tick);

        return () => {
            cancelAnimationFrame(frame);
            sound.stop();
            document.body.classList.remove('wrapped-open');
        };
    });
</script>

<svelte:window onkeydown={keydown} />

<div class="wrapped-story"
     role="dialog"
     aria-modal="true"
     aria-label={vm.t('Your :year Wrapped', { year: vm.story.year })}>
    <Starfield jump={vm.jumps} />

    <div class="stage">
        <div class="progress-row"
             aria-hidden="true">
            {#each vm.slides as slide, index (slide)}
                <span class="segment">
                    <span class="fill"
                          style:--progress={vm.progressOf(index)}></span>
                </span>
            {/each}
        </div>
        <p class="visually-hidden"
           aria-live="polite">
            {vm.t('Slide :number of :count', { number: vm.index + 1, count: vm.slides.length })}
        </p>

        <div class="toolbar">
            <span class="brand">
                <i class="fa fa-star"
                   aria-hidden="true"></i>
                {vm.t(':year Wrapped', { year: vm.story.year })}
            </span>
            <span class="d-flex gap-1">
                <button type="button"
                        class="btn btn-sm btn-outline-light"
                        class:sound-hint={hints_sound}
                        aria-label={has_sound ? vm.t('Sound off') : vm.t('Sound on')}
                        aria-pressed={has_sound}
                        onclick={toggleSound}>
                    <i class="fa fa-fw {has_sound ? 'fa-volume-high' : 'fa-volume-xmark'}"
                       aria-hidden="true"></i>
                    {#if hints_sound}
                        <span class="sound-hint-text"
                              aria-hidden="true">{vm.t('Tap for sound')}</span>
                    {/if}
                </button>
                <button type="button"
                        class="btn btn-sm btn-outline-light"
                        aria-label={vm.is_paused ? vm.t('Play') : vm.t('Pause')}
                        onclick={() => vm.togglePause()}>
                    <i class="fa fa-fw {vm.is_paused ? 'fa-play' : 'fa-pause'}"
                       aria-hidden="true"></i>
                </button>
                <button type="button"
                        class="btn btn-sm btn-outline-light"
                        aria-label={vm.t('Close')}
                        onclick={close}>
                    <i class="fa fa-fw fa-xmark"
                       aria-hidden="true"></i>
                </button>
            </span>
        </div>

        {#key vm.jumps}
            <!-- svelte-ignore a11y_no_static_element_interactions -->
            <div class="slide slide-{vm.slide}"
                 aria-live="polite"
                 onpointerdown={vm.is_last ? undefined : press}
                 onpointerup={vm.is_last ? undefined : release}
                 onpointerleave={() => { clearTimeout(hold_timer); vm.is_held = false; }}>
                <span class="saber-wipe"
                      aria-hidden="true"></span>
                <div class="slide-body">
                    {#if vm.slide === 'intro'}
                        <IntroSlide {vm} />
                    {:else if vm.slide === 'troops'}
                        <TroopsSlide {vm} />
                    {:else if vm.slide === 'hours'}
                        <HoursSlide {vm} />
                    {:else if vm.slide === 'charity'}
                        <CharitySlide {vm} />
                    {:else if vm.slide === 'calendar'}
                        <CalendarSlide {vm} />
                    {:else if vm.slide === 'costumes'}
                        <CostumesSlide {vm} />
                    {:else if vm.slide === 'event_types'}
                        <EventTypesSlide {vm} />
                    {:else if vm.slide === 'squad'}
                        <SquadSlide {vm} />
                    {:else if vm.slide === 'milestones'}
                        <MilestonesSlide {vm} />
                    {:else if vm.slide === 'standing'}
                        <StandingSlide {vm} />
                    {:else if vm.slide === 'garrison'}
                        <GarrisonSlide {vm} />
                    {:else if vm.slide === 'summary'}
                        <SummarySlide {vm}
                                      {sharer} />
                    {:else}
                        <HolidaysSlide {vm}
                                       {sharer}
                                       onreplay={() => vm.replay()} />
                    {/if}
                </div>
            </div>
        {/key}

        <p class="hint">{vm.t('Tap the right side for the next slide, the left side to go back. Hold to pause.')}</p>
    </div>
</div>

<style>
    :global(body.wrapped-open) {
        overflow: hidden;
    }

    .wrapped-story {
        position: fixed;
        inset: 0;
        z-index: 2000;
        color: #f1f5fb;
        background: #02040c;
        text-align: center;
    }

    .stage {
        position: relative;
        display: flex;
        flex-direction: column;
        height: 100%;
        max-width: 30rem;
        margin: 0 auto;
        padding: 0.75rem 1rem 0.5rem;
    }

    .progress-row {
        display: flex;
        gap: 0.25rem;
    }

    .segment {
        flex: 1;
        padding: 0.3rem 0;
    }

    .segment::before,
    .fill {
        content: '';
        display: block;
        height: 3px;
        border-radius: 2px;
    }

    .segment::before {
        background: rgba(255, 255, 255, 0.25);
    }

    .fill {
        margin-top: -3px;
        width: calc(var(--progress) * 100%);
        background: #fff;
        box-shadow: 0 0 6px #3fa9ff;
    }

    .sound-hint {
        color: #ffd23f;
        border-color: #ffd23f;
        animation: sound-hint-glow 1.6s ease-in-out infinite;
    }

    .sound-hint-text {
        margin-left: 0.3rem;
    }

    @keyframes sound-hint-glow {
        0%, 100% { box-shadow: 0 0 4px rgba(255, 210, 63, 0.4); }
        50% { box-shadow: 0 0 14px rgba(255, 210, 63, 0.95), 0 0 24px rgba(255, 159, 28, 0.6); }
    }

    .toolbar {
        display: flex;
        justify-content: space-between;
        align-items: center;
        margin: 0.5rem 0;
    }

    .brand {
        font-weight: 700;
        color: #ffd23f;
    }

    .slide {
        position: relative;
        flex: 1;
        min-height: 0;
        /* On a short screen (a phone app's web view under its own bars) the summary's share
           buttons fall below the slide: it scrolls instead of cutting them off. */
        overflow: hidden auto;
        overscroll-behavior: contain;
        user-select: none;
        touch-action: manipulation;
        cursor: pointer;
    }

    .slide-holidays {
        cursor: default;
    }

    .slide-body {
        position: relative;
        display: flex;
        flex-direction: column;
        justify-content: center;
        min-height: 100%;
        padding: 1rem 0.5rem;
        container-type: inline-size;
    }

    .slide-intro .slide-body {
        height: 100%;
        padding: 0;
    }

    /* A lightsaber sweeps across the screen as each slide comes in. */
    .saber-wipe {
        position: absolute;
        z-index: 2;
        top: 0;
        bottom: 0;
        left: -10%;
        width: 6px;
        border-radius: 3px;
        background: #fff;
        box-shadow: 0 0 8px #fff, 0 0 18px #3fa9ff, 0 0 40px #3fa9ff;
        pointer-events: none;
        animation: wipe 0.65s ease-in both;
    }

    .hint {
        margin: 0.25rem 0 0;
        font-size: 0.7rem;
        color: rgba(220, 230, 245, 0.55);
    }

    .wrapped-story :global(.kicker) {
        color: #4bd5ee;
        font-size: 1.05rem;
        letter-spacing: 0.08em;
        text-transform: uppercase;
        margin-bottom: 0.25rem;
    }

    .wrapped-story :global(.big) {
        /* A long number (--chars) shrinks to fit the slide's width. */
        font-size: min(clamp(3.5rem, 18vw, 6rem), calc(150cqi / var(--chars, 1)));
        font-weight: 800;
        line-height: 1;
        margin: 0.25rem 0;
        color: #ffd23f;
        text-shadow: 0 0 14px rgba(255, 210, 63, 0.7), 0 0 40px rgba(255, 150, 0, 0.4);
    }

    .wrapped-story :global(.headline) {
        font-size: 1.9rem;
        font-weight: 800;
        color: #fff;
        overflow-wrap: anywhere;
    }

    .wrapped-story :global(.unit) {
        font-size: 1.3rem;
        text-transform: uppercase;
        letter-spacing: 0.1em;
    }

    .wrapped-story :global(.line) {
        font-size: 1.05rem;
        margin: 0.6rem 0 0;
        overflow-wrap: anywhere;
    }

    .wrapped-story :global(.rise) {
        animation: rise 0.7s cubic-bezier(0.2, 0.8, 0.3, 1) calc(0.35s + var(--i, 0) * 0.3s) both;
    }

    /* Buttons light up like a saber blade under the pointer. */
    .wrapped-story :global(.btn) {
        transition: box-shadow 0.25s ease, transform 0.25s ease;
    }

    .wrapped-story :global(.btn:hover),
    .wrapped-story :global(.btn:focus-visible) {
        box-shadow: 0 0 4px #fff, 0 0 14px #3fa9ff, 0 0 28px rgba(63, 169, 255, 0.6);
        transform: translateY(-2px);
    }

    .wrapped-story :global(.d1) { --i: 1; }
    .wrapped-story :global(.d2) { --i: 2; }
    .wrapped-story :global(.d3) { --i: 3; }
    .wrapped-story :global(.d4) { --i: 4; }
    .wrapped-story :global(.d5) { --i: 5; }
    .wrapped-story :global(.d6) { --i: 6; }
    .wrapped-story :global(.d7) { --i: 7; }
    .wrapped-story :global(.d8) { --i: 8; }
    .wrapped-story :global(.d9) { --i: 9; }

    @keyframes rise {
        from { opacity: 0; transform: translateY(1.5rem) scale(0.96); filter: blur(4px); }
        to { opacity: 1; transform: none; filter: none; }
    }

    @keyframes wipe {
        from { left: -10%; opacity: 1; }
        90% { opacity: 1; }
        to { left: 110%; opacity: 0; }
    }

    @media (prefers-reduced-motion: reduce) {
        .saber-wipe { display: none; }
        .wrapped-story :global(.rise) { animation: none; }
        .wrapped-story :global(.btn) { transition: none; transform: none; }
        .sound-hint { animation: none; }
    }
</style>
