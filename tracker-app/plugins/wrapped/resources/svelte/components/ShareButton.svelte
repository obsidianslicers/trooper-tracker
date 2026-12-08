<script lang="ts">
    import { shareCardFor } from '../models/ShareCard';
    import { StorySharer, type ShareResult } from '../models/StorySharer';
    import type { WrappedStoryViewModel } from '../models/WrappedStoryViewModel.svelte';

    interface Props {
        vm: WrappedStoryViewModel;
        sharer?: StorySharer;
    }

    let { vm, sharer }: Props = $props();
    let is_busy = $state(false);
    let result: ShareResult | null = $state(null);
    const filename = $derived(shareCardFor(vm).filename);

    async function share(): Promise<void> {
        is_busy = true;
        vm.is_paused = true;
        const font = getComputedStyle(document.body).fontFamily || undefined;
        result = await (sharer ?? new StorySharer({ font })).share(shareCardFor(vm));
        is_busy = false;
    }

    // A slide's animations would trap a fixed overlay inside the slide: show it on the body.
    function onBody(node: HTMLElement): () => void {
        document.body.append(node);

        return () => node.remove();
    }

    // Inside a slide, a tap moves the story on: the share controls keep their taps to themselves.
    function keep(event: Event): void {
        event.stopPropagation();
    }
</script>

<div class="share"
     role="presentation"
     onpointerdown={keep}
     onpointerup={keep}>
    <button type="button"
            class="btn btn-primary"
            disabled={is_busy}
            onclick={share}>
        <i class="fa fa-fw {is_busy ? 'fa-spinner fa-spin' : 'fa-share-nodes'}"
           aria-hidden="true"></i>
        {vm.t('Share to your story')}
    </button>
    <p class="status"
       role="status">
        {#if result?.outcome === 'shared'}
            {vm.t('Shared. May the Force be with your followers.')}
        {:else if result?.outcome === 'failed'}
            {vm.t('That image could not be made. Try a screenshot instead.')}
        {/if}
    </p>

    {#if result?.outcome === 'preview' && result.image}
        <div class="preview"
             {@attach onBody}
             role="dialog"
             aria-label={vm.t('Share to your story')}>
            <img src={result.image}
                 alt={vm.t(':year Wrapped', { year: vm.story.year })} />
            <p class="line">{vm.t('Press and hold the image to save it, or take a screenshot. Then add it to your story.')}</p>
            <div class="d-flex justify-content-center gap-2">
                <a class="btn btn-outline-light"
                   href={result.image}
                   download={filename}>
                    <i class="fa fa-fw fa-download"
                       aria-hidden="true"></i>
                    {vm.t('Download')}
                </a>
                <button type="button"
                        class="btn btn-primary"
                        onclick={() => (result = null)}>
                    {vm.t('Done')}
                </button>
            </div>
        </div>
    {/if}
</div>

<style>
    .status {
        min-height: 1.3rem;
        margin: 0.4rem 0 0;
        font-size: 0.85rem;
        color: #8fb3e0;
    }

    .preview {
        position: fixed;
        inset: 0;
        z-index: 2100;
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 0.75rem;
        padding: 1rem;
        text-align: center;
        color: #f1f5fb;
        background: rgba(2, 4, 12, 0.96);
    }

    .preview img {
        max-height: 70vh;
        max-width: 100%;
        border-radius: 0.75rem;
        box-shadow: 0 0 30px rgba(63, 169, 255, 0.45);
        -webkit-touch-callout: default;
        user-select: auto;
    }
</style>
