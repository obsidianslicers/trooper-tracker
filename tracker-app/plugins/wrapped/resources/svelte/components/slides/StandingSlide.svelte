<script lang="ts">
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const standing = $derived(vm.story.standing);
    const is_top = $derived(standing.top_percent <= 50 && standing.troopers > 1);
</script>

<div class="reticle"
     aria-hidden="true">
    <span class="ring ring-outer"></span>
    <span class="ring ring-inner"></span>
    <span class="cross"></span>
</div>

<p class="kicker rise"
   style:--i="3">{vm.t('Target locked')}</p>

{#if standing.rank === 1 && standing.troopers > 1}
    <p class="big rise"
       style:--i="4">{vm.t('Number one')}</p>
    <p class="line rise"
       style:--i="5">{vm.t('No one in the garrison trooped more than you this year. :count troopers, and you led the charge.', { count: vm.number(standing.troopers) })}</p>
{:else if is_top}
    <p class="big rise"
       style:--i="4">{vm.t('Top :percent%', { percent: standing.top_percent })}</p>
    <p class="line rise"
       style:--i="5">{vm.t('You out-trooped most of the garrison: number :rank of :count troopers this year.', { rank: vm.number(standing.rank), count: vm.number(standing.troopers) })}</p>
{:else}
    <p class="headline rise"
       style:--i="4">{vm.t('One of :count', { count: vm.number(standing.troopers) })}</p>
    <p class="line rise"
       style:--i="5">{vm.t('You were one of the :count troopers who answered the call this year. Every troop counts.', { count: vm.number(standing.troopers) })}</p>
{/if}

<style>
    .reticle {
        position: relative;
        width: 11rem;
        height: 11rem;
        margin: 0 auto 1.5rem;
    }

    .ring {
        position: absolute;
        inset: 0;
        border-radius: 50%;
        border: 3px dashed rgba(255, 70, 70, 0.85);
        box-shadow: 0 0 16px rgba(255, 60, 60, 0.5);
    }

    .ring-outer {
        animation: lock-outer 1.8s cubic-bezier(0.3, 0.8, 0.3, 1) both, spin 9s linear 1.8s infinite;
    }

    .ring-inner {
        inset: 22%;
        border-style: solid;
        border-width: 2px;
        animation: lock-inner 1.8s cubic-bezier(0.3, 0.8, 0.3, 1) both;
    }

    .cross {
        position: absolute;
        inset: 0;
        background:
            linear-gradient(rgba(255, 70, 70, 0.9), rgba(255, 70, 70, 0.9)) center / 2px 100% no-repeat,
            linear-gradient(rgba(255, 70, 70, 0.9), rgba(255, 70, 70, 0.9)) center / 100% 2px no-repeat;
        animation: lock-inner 1.8s ease-out both;
    }

    @keyframes lock-outer {
        from { transform: scale(2.4) rotate(-120deg); opacity: 0; }
        to { transform: scale(1) rotate(0); opacity: 1; }
    }

    @keyframes lock-inner {
        0% { transform: translate(40%, -30%) scale(0.4); opacity: 0; }
        60% { transform: translate(-6%, 4%) scale(1.05); opacity: 1; }
        100% { transform: none; opacity: 1; }
    }

    @keyframes spin {
        to { transform: rotate(360deg); }
    }

    @media (prefers-reduced-motion: reduce) {
        .ring, .cross { animation: none; }
    }
</style>
