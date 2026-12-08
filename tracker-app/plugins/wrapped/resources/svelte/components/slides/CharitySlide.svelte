<script lang="ts">
    import CountUp from '../CountUp.svelte';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
    const credits = Array.from({ length: 14 }, (_, index) => index);
</script>

<div class="credits"
     aria-hidden="true">
    {#each credits as credit (credit)}
        <i class="fa fa-coins"
           style:--x="{(credit * 37) % 100}%"
           style:--d="{(credit % 5) * 0.35}s"></i>
    {/each}
</div>

{#if story.funds > 0}
    <p class="kicker rise">{vm.t('Your troops raised')}</p>
    <p class="big rise"
       style:--i="1"><CountUp value={story.funds}
                              format={(n) => vm.money(n)} /></p>
    <p class="unit rise"
       style:--i="2">{vm.t('for charity')}</p>
{:else}
    <p class="kicker rise">{vm.t('Your troops supported')}</p>
{/if}

{#if story.charities.length > 0}
    <p class="line rise"
       style:--i="4">{vm.t('In support of')}</p>
    <div class="d-flex flex-wrap justify-content-center gap-2">
        {#each story.charities.slice(0, 6) as charity, index (charity)}
            <span class="badge rounded-pill text-bg-light rise"
                  style:--i={index + 5}>{charity}</span>
        {/each}
    </div>
{/if}

<style>
    .credits {
        position: absolute;
        inset: 0;
        overflow: hidden;
        pointer-events: none;
    }

    .credits i {
        position: absolute;
        top: -2rem;
        left: var(--x);
        color: #ffd23f;
        opacity: 0.55;
        animation: fall 3.2s ease-in var(--d) infinite;
    }

    @keyframes fall {
        from { transform: translateY(0) rotate(0); }
        to { transform: translateY(110vh) rotate(540deg); }
    }

    @media (prefers-reduced-motion: reduce) {
        .credits { display: none; }
    }
</style>
