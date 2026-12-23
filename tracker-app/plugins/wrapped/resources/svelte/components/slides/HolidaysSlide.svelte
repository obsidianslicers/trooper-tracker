<script lang="ts">
    import { snowfallFor, type Flake } from '../../models/Snowfall';
    import type { StorySharer } from '../../models/StorySharer';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';
    import ShareButton from '../ShareButton.svelte';

    interface Props {
        vm: WrappedStoryViewModel;
        onreplay: () => void;
        sharer?: StorySharer;
    }

    let { vm, onreplay, sharer }: Props = $props();
    const snowfall = $derived(snowfallFor(vm.story.year));
</script>

{#snippet snow(flakes: Flake[], layer: string)}
    <div class="snow snow-{layer}"
         aria-hidden="true">
        {#each flakes as flake, index (index)}
            <span class="fall"
                  style:--x="{flake.x * 100}%"
                  style:--fall="{flake.fall}s"
                  style:--fall-delay="{-flake.start * flake.fall}s"
                  style:--drift="{flake.drift}rem">
                <span class="flake"
                      style:--size="{flake.size}rem"
                      style:--sway="{flake.sway}rem"
                      style:--sway-time="{flake.sway_time}s"
                      style:--sway-delay="{-flake.start * flake.sway_time * 2}s"
                      style:--opacity={flake.opacity}
                      style:--blur="{flake.blur}px"></span>
            </span>
        {/each}
    </div>
{/snippet}

{@render snow(snowfall.back, 'back')}

<p class="kicker rise over-snow">{vm.t('Thank you for your service, trooper')}</p>
<p class="greeting rise d1 over-snow">{vm.t('Happy holidays')}</p>
<p class="line rise d3 over-snow">{vm.t('from the Troop Tracker team at Obsidian Slicers')}</p>
<p class="line force rise d5 over-snow">{vm.t('May the Force be with you in :year.', { year: vm.story.year + 1 })}</p>

<div class="mt-4 rise d7 over-snow">
    <ShareButton {vm}
                 {sharer} />
</div>

<div class="d-flex flex-wrap justify-content-center gap-2 mt-2 rise d8 over-snow">
    <button type="button"
            class="btn btn-outline-light"
            onclick={onreplay}>
        <i class="fa fa-fw fa-rotate-left"></i>
        {vm.t('Watch again')}
    </button>
    <a href={vm.close_url}
       class="btn btn-primary">
        {vm.t('All your Wrapped years')}
    </a>
</div>

{@render snow(snowfall.front, 'front')}

<style>
    .snow {
        --depth: 110vh;
        position: absolute;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
        container-type: size;
    }

    @supports (height: 1cqh) {
        .snow { --depth: calc(100cqh + 3rem); }
    }

    /* The far snow falls behind the text and buttons, the few near flakes in front of them. */
    .over-snow {
        position: relative;
        z-index: 1;
    }

    .snow-front {
        z-index: 2;
    }

    .fall {
        position: absolute;
        top: -1.5rem;
        left: var(--x);
        animation: fall var(--fall) linear var(--fall-delay) infinite;
    }

    .flake {
        display: block;
        width: var(--size);
        height: var(--size);
        border-radius: 50%;
        background: radial-gradient(circle, #fff 0 38%, rgba(225, 240, 255, 0.6) 55%, transparent 72%);
        opacity: var(--opacity);
        filter: blur(var(--blur));
        animation: sway var(--sway-time) ease-in-out var(--sway-delay) infinite alternate;
    }

    .greeting {
        font-size: 2.8rem;
        font-weight: 700;
        line-height: 1.1;
        color: #fff;
        text-shadow: 0 0 8px #fff, 0 0 20px #ff3b3b, 0 0 36px #45ff6a;
    }

    .force {
        color: #ffd23f;
    }

    @keyframes fall {
        from { transform: translate(0, 0); }
        to { transform: translate(var(--drift), var(--depth)); }
    }

    @keyframes sway {
        from { transform: translateX(calc(var(--sway) * -1)); }
        to { transform: translateX(var(--sway)); }
    }

    @media (prefers-reduced-motion: reduce) {
        .snow { display: none; }
    }
</style>
