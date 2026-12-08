<script lang="ts">
    import RankedSabers from '../RankedSabers.svelte';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
</script>

<p class="kicker rise">{vm.t('Your missions')}</p>
<p class="headline rise"
   style:--i="1">{vm.t('Mostly :type', { type: story.event_types[0].name })}</p>

<RankedSabers {vm}
              items={story.event_types} />

{#if story.biggest_troop && story.biggest_troop.troopers > 1}
    <p class="line rise"
       style:--i="8">{vm.t('Your biggest troop: :event, with :count troopers.', { event: story.biggest_troop.event, count: vm.number(story.biggest_troop.troopers) })}</p>
{/if}
