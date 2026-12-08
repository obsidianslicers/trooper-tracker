<script lang="ts">
    import CountUp from '../CountUp.svelte';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
</script>

<p class="kicker rise">{vm.t('In :year you suited up for', { year: story.year })}</p>
<p class="big rise d1"><CountUp value={story.troops}
                          format={(n) => vm.number(n)} /></p>
<p class="unit rise d2">{vm.t('troop|troops', {}, story.troops)}</p>

{#if story.first_troop}
    <p class="line rise d4">{vm.t('It began with :event on :date.', { event: story.first_troop.event, date: story.first_troop.date })}</p>
{/if}
{#if story.last_troop && story.troops > 1}
    <p class="line rise d6">{vm.t('Your latest: :event on :date.', { event: story.last_troop.event, date: story.last_troop.date })}</p>
{/if}
