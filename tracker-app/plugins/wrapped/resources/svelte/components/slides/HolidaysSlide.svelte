<script lang="ts">
    import type { StorySharer } from '../../models/StorySharer';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';
    import ShareButton from '../ShareButton.svelte';

    interface Props {
        vm: WrappedStoryViewModel;
        onreplay: () => void;
        sharer?: StorySharer;
    }

    let { vm, onreplay, sharer }: Props = $props();
    const flakes = Array.from({ length: 36 }, (_, index) => index);
</script>

<div class="snow"
     aria-hidden="true">
    {#each flakes as flake (flake)}
        <span style:--x="{(flake * 53) % 100}%"
              style:--d="{(flake % 9) * 0.7}s"
              style:--s="{0.3 + (flake % 4) * 0.15}rem"></span>
    {/each}
</div>

<p class="kicker rise">{vm.t('Thank you for your service, trooper')}</p>
<p class="greeting rise d1">{vm.t('Happy holidays')}</p>
<p class="line rise d3">{vm.t('from the Troop Tracker team at Obsidian Slicers')}</p>
<p class="line force rise d5">{vm.t('May the Force be with you in :year.', { year: vm.story.year + 1 })}</p>

<div class="mt-4 rise d7">
    <ShareButton {vm}
                 {sharer} />
</div>

<div class="d-flex flex-wrap justify-content-center gap-2 mt-2 rise d8">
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

<style>
    .snow {
        position: absolute;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
    }

    .snow span {
        position: absolute;
        top: -1rem;
        left: var(--x);
        width: var(--s);
        height: var(--s);
        border-radius: 50%;
        background: #fff;
        box-shadow: 0 0 6px #cfe8ff;
        opacity: 0.8;
        animation: snow 6s linear var(--d) infinite;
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

    @keyframes snow {
        from { transform: translate(0, 0); }
        50% { transform: translate(1.2rem, 55vh); }
        to { transform: translate(-0.6rem, 110vh); }
    }

    @media (prefers-reduced-motion: reduce) {
        .snow { display: none; }
    }
</style>
