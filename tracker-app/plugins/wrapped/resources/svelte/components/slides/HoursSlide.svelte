<script lang="ts">
    import CountUp from '../CountUp.svelte';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
</script>

<p class="kicker rise">{vm.t('You spent')}</p>
<p class="big rise d1"><CountUp value={story.hours}
                          format={(n) => vm.number(n)} /></p>
<p class="unit rise d2">{vm.t('hour in armor|hours in armor', {}, story.hours)}</p>

<p class="line rise d4">
    {#if vm.saga_viewings > 0}
        {vm.t('That\'s enough time to watch all nine saga films back to back :count time.|That\'s enough time to watch all nine saga films back to back :count times.', { count: vm.number(vm.saga_viewings) }, vm.saga_viewings)}
    {:else}
        {vm.t('That\'s :count minutes of waving, posing for photos and making people smile.', { count: vm.number(story.hours * 60) })}
    {/if}
</p>
