<script lang="ts">
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
</script>

<p class="kicker rise">{vm.t('Decorated for service')}</p>

<div class="medals">
    {#each story.milestones.slice(0, 4) as milestone, index (milestone.description)}
        <div class="medal"
             style:--i={index + 1}>
            <i class="fa {milestone.icon}"
               aria-hidden="true"></i>
            <span>{milestone.description}</span>
        </div>
    {/each}
</div>

{#if story.milestones.length > 4}
    <p class="line rise"
       style:--i="6">{vm.t('And :count more milestones.', { count: vm.number(story.milestones.length - 4) })}</p>
{/if}

{#if story.awards.length > 0}
    <p class="line rise"
       style:--i="7">{vm.t('Awarded: :awards', { awards: story.awards.join(', ') })}</p>
{/if}

{#if story.photos > 0}
    <p class="line rise"
       style:--i="8">{vm.t('You shared :count photo from your troops.|You shared :count photos from your troops.', { count: vm.number(story.photos) }, story.photos)}</p>
{/if}

<style>
    .medals {
        display: flex;
        flex-direction: column;
        gap: 0.8rem;
        margin: 1.5rem 0;
    }

    .medal {
        display: flex;
        align-items: center;
        gap: 1rem;
        text-align: left;
        animation: award 0.8s cubic-bezier(0.2, 1.4, 0.4, 1) calc(var(--i) * 0.45s) both;
    }

    .medal i {
        flex: none;
        width: 3.2rem;
        height: 3.2rem;
        line-height: 3.2rem;
        text-align: center;
        font-size: 1.5rem;
        color: #3a2a00;
        border-radius: 50%;
        background: radial-gradient(circle at 35% 30%, #fff6c2, #ffd23f 45%, #b7871a);
        box-shadow: 0 0 16px rgba(255, 210, 63, 0.7);
    }

    @keyframes award {
        from { opacity: 0; transform: translateY(-60px) scale(1.6); }
        to { opacity: 1; transform: none; }
    }

    @media (prefers-reduced-motion: reduce) {
        .medal { animation: none; }
    }
</style>
