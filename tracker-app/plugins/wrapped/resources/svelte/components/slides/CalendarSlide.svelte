<script lang="ts">
    import SaberBar from '../SaberBar.svelte';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
    const most = $derived(Math.max(...story.months.map((month) => month.troops), 1));
</script>

<p class="kicker rise">{vm.t('Your year, month by month')}</p>

<div class="months rise"
     style:--i="1">
    {#each story.months as month, index (index)}
        <div class="month">
            <span class="count">{month.troops > 0 ? vm.number(month.troops) : ''}</span>
            <div class="bar">
                {#if month.troops > 0}
                    <SaberBar vertical
                              length={month.troops / most}
                              color={month.troops === most ? 'red' : 'blue'}
                              delay={0.3 + index * 0.08} />
                {/if}
            </div>
            <span class="label">{month.label}</span>
        </div>
    {/each}
</div>

{#if story.busiest_month}
    <p class="line rise"
       style:--i="4">{vm.t('Your busiest month was :month, with :count troop.|Your busiest month was :month, with :count troops.', { month: story.busiest_month.label, count: vm.number(story.busiest_month.troops) }, story.busiest_month.troops)}</p>
{/if}
{#if story.month_streak > 1}
    <p class="line rise"
       style:--i="5">{vm.t('You trooped :count months in a row.', { count: vm.number(story.month_streak) })}</p>
{/if}
{#if story.favorite_weekday}
    <p class="line rise"
       style:--i="6">{vm.t('Your favorite day to troop: :day.', { day: story.favorite_weekday.label })}</p>
{/if}

<style>
    .months {
        display: grid;
        grid-template-columns: repeat(12, 1fr);
        gap: 0.2rem;
        height: 11rem;
        margin: 1rem 0 1.5rem;
    }

    .month {
        display: flex;
        flex-direction: column;
        align-items: center;
        min-width: 0;
    }

    .bar {
        flex: 1;
        display: flex;
        justify-content: center;
        min-height: 0;
    }

    .count {
        height: 1.2rem;
        font-size: 0.75rem;
        color: #9fc8ff;
    }

    .label {
        font-size: 0.6rem;
        color: #c9d6ea;
        white-space: nowrap;
    }
</style>
