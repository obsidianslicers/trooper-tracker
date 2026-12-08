<script lang="ts">
    import CountUp from '../CountUp.svelte';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
    const garrison = $derived(story.garrison);
</script>

<p class="kicker rise">{vm.t('Together, :tracker', { tracker: story.tracker_name })}</p>
<p class="big rise"
   style:--i="1"><CountUp value={garrison.troops}
                          format={(n) => vm.number(n)} /></p>
<p class="unit rise"
   style:--i="2">{vm.t('troop|troops', {}, garrison.troops)}</p>

<div class="fleet">
    <div class="rise"
         style:--i="4">
        <div class="stat"><CountUp value={garrison.troopers}
                                   delay={900}
                                   format={(n) => vm.number(n)} /></div>
        <div class="label">{vm.t('troopers')}</div>
    </div>
    <div class="rise"
         style:--i="5">
        <div class="stat"><CountUp value={garrison.hours}
                                   delay={1100}
                                   format={(n) => vm.number(n)} /></div>
        <div class="label">{vm.t('volunteer hours')}</div>
    </div>
    {#if garrison.funds > 0}
        <div class="rise"
             style:--i="6">
            <div class="stat"><CountUp value={garrison.funds}
                                       delay={1300}
                                       format={(n) => vm.money(n)} /></div>
            <div class="label">{vm.t('raised for charity')}</div>
        </div>
    {/if}
</div>

<p class="line rise"
   style:--i="8">{vm.t('And you were part of every one of those stories.')}</p>

<style>
    .fleet {
        display: flex;
        flex-wrap: wrap;
        justify-content: center;
        gap: 1.5rem;
        margin: 1.5rem 0;
    }

    .stat {
        font-size: 1.8rem;
        font-weight: 700;
        color: #ffd23f;
        text-shadow: 0 0 12px rgba(255, 210, 63, 0.6);
    }

    .label {
        font-size: 0.8rem;
        color: #c9d6ea;
    }
</style>
