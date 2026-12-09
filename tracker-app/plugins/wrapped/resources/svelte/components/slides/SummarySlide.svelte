<script lang="ts">
    import type { StorySharer } from '../../models/StorySharer';
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';
    import ShareButton from '../ShareButton.svelte';

    let { vm, sharer }: { vm: WrappedStoryViewModel; sharer?: StorySharer } = $props();
    const story = $derived(vm.story);
</script>

<div class="datapad rise">
    <div class="d-flex justify-content-between align-items-start gap-2">
        <div class="text-start">
            <div class="label">{vm.t('Service record')}</div>
            <div class="name">{story.trooper_name}</div>
        </div>
        <div class="year">{story.year}</div>
    </div>

    <dl class="readout">
        <div><dt>{vm.t('Troops')}</dt><dd>{vm.number(story.troops)}</dd></div>
        <div><dt>{vm.t('Hours')}</dt><dd>{vm.number(story.hours)}</dd></div>
        {#if story.funds > 0}
            <div><dt>{vm.t('Raised')}</dt><dd>{vm.money(story.funds)}</dd></div>
        {/if}
        {#if story.busiest_month}
            <div><dt>{vm.t('Busiest month')}</dt><dd>{story.busiest_month.label}</dd></div>
        {/if}
        {#if story.costumes.length > 0}
            <div class="wide"><dt>{vm.t('Top armor')}</dt><dd>{story.costumes[0].name}</dd></div>
        {/if}
        {#if story.squad.length > 0}
            <div class="wide"><dt>{vm.t('Wingmate')}</dt><dd>{story.squad[0].name}</dd></div>
        {/if}
    </dl>

    <div class="footer">{story.tracker_name}</div>
</div>

<div class="rise d2">
    <ShareButton {vm}
                 {sharer} />
</div>

<style>
    .datapad {
        margin: 0 auto 1.5rem;
        padding: 1.2rem 1.3rem;
        max-width: 22rem;
        color: #dfe9f7;
        border-radius: 0.8rem;
        border: 1px solid rgba(160, 190, 230, 0.45);
        background: linear-gradient(160deg, rgba(40, 52, 74, 0.92), rgba(10, 14, 24, 0.95));
        box-shadow: 0 0 30px rgba(63, 169, 255, 0.35);
        animation: power-on 1s ease-out both;
    }

    .label,
    dt {
        font-size: 0.7rem;
        color: #8fb3e0;
        text-transform: uppercase;
        letter-spacing: 0.08em;
        font-weight: 400;
    }

    .name {
        font-size: 1.3rem;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .year {
        font-size: 1.6rem;
        font-weight: 700;
        color: #ffd23f;
    }

    .readout {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 0.7rem 1rem;
        margin: 1rem 0;
        text-align: left;
    }

    .readout .wide {
        grid-column: 1 / -1;
    }

    dd {
        margin: 0;
        font-size: 1.15rem;
        font-weight: 700;
        overflow-wrap: anywhere;
    }

    .footer {
        font-size: 0.7rem;
        color: #8fb3e0;
        border-top: 1px dashed rgba(160, 190, 230, 0.4);
        padding-top: 0.5rem;
    }

    @keyframes power-on {
        0% { opacity: 0; transform: scaleY(0.02); }
        40% { opacity: 1; transform: scaleY(0.02); }
        100% { transform: none; }
    }

    @media (prefers-reduced-motion: reduce) {
        .datapad { animation: none; }
    }
</style>
