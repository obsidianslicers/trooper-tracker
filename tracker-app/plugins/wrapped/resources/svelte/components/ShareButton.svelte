<script lang="ts">
    import { shareCardFor } from '../models/ShareCard';
    import { StorySharer, type ShareOutcome } from '../models/StorySharer';
    import type { WrappedStoryViewModel } from '../models/WrappedStoryViewModel.svelte';

    interface Props {
        vm: WrappedStoryViewModel;
        sharer?: StorySharer;
    }

    let { vm, sharer }: Props = $props();
    let is_busy = $state(false);
    let outcome: ShareOutcome | null = $state(null);

    function message(result: ShareOutcome | null): string {
        switch (result) {
            case 'shared':
                return vm.t('Shared. May the Force be with your followers.');
            case 'saved':
                return vm.t('Saved to your device. Add it to your story from your photos.');
            case 'failed':
                return vm.t('That image could not be made. Try a screenshot instead.');
            default:
                return '';
        }
    }

    async function share(): Promise<void> {
        is_busy = true;
        vm.is_paused = true;
        const font = getComputedStyle(document.body).fontFamily || undefined;
        outcome = await (sharer ?? new StorySharer({ font })).share(shareCardFor(vm));
        is_busy = false;
    }

    // Inside a slide, a tap moves the story on: the button keeps its taps to itself.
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
        {message(outcome)}
    </p>
</div>

<style>
    .status {
        min-height: 1.3rem;
        margin: 0.4rem 0 0;
        font-size: 0.85rem;
        color: #8fb3e0;
    }
</style>
