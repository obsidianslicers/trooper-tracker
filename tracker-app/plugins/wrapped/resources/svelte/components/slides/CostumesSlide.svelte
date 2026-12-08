<script lang="ts">
    import RankedSabers from '../RankedSabers.svelte';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
</script>

<p class="kicker rise">{vm.t('Your most-worn armor')}</p>
<p class="headline rise"
   style:--i="1">{story.costumes[0].name}</p>

<RankedSabers {vm}
              items={story.costumes} />

{#if story.handler_troops > 0}
    <p class="line rise"
       style:--i="8">{vm.t('Plus :count troop as a handler, keeping everyone safe.|Plus :count troops as a handler, keeping everyone safe.', { count: vm.number(story.handler_troops) }, story.handler_troops)}</p>
{/if}
