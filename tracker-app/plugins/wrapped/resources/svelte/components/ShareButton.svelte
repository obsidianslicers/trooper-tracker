<script lang="ts">
    import { shareCardFor } from '../models/ShareCard';
    import { reelFor, reelLength } from '../models/VideoReel';
    import { StorySharer, type ShareResult } from '../models/StorySharer';
    import {
        appVideoChannel,
        sendVideoToApp,
        StoryVideoMaker,
        type StoryVideo,
    } from '../models/StoryVideo';
    import type { WrappedStoryViewModel } from '../models/WrappedStoryViewModel.svelte';

    interface Props {
        vm: WrappedStoryViewModel;
        sharer?: StorySharer;
        videos?: StoryVideoMaker;
    }

    let { vm, sharer, videos }: Props = $props();
    let is_busy = $state(false);
    let result: ShareResult | null = $state(null);
    let copied: boolean | null = $state(null);
    const filename = $derived(shareCardFor(vm).filename);
    // A blob: URL, not a data: URL: pressing and holding an image with a data: URL this long
    // freezes DuckDuckGo on Android until the phone closes it.
    let image_url: string | null = $state(null);

    $effect(() => {
        if (!result?.image) {
            return;
        }

        const url = URL.createObjectURL(result.image);
        image_url = url;

        return () => {
            image_url = null;
            URL.revokeObjectURL(url);
        };
    });

    async function share(): Promise<void> {
        is_busy = true;
        vm.is_paused = true;
        copied = null;
        result = await sharerFor().share(shareCardFor(vm));
        is_busy = false;
    }

    function sharerFor(): StorySharer {
        const font = getComputedStyle(document.body).fontFamily || undefined;

        return sharer ?? new StorySharer({ font });
    }

    const can_copy = $derived((sharer ?? new StorySharer()).canCopy);

    async function copy(): Promise<void> {
        vm.is_paused = true;
        result = null;
        copied = await sharerFor().copy(shareCardFor(vm));
    }

    const can_video = $derived((videos ?? new StoryVideoMaker()).type !== null);
    // How far the recording is, 0 to 1, while a video is being made; null otherwise.
    let video_progress: number | null = $state(null);
    // False while the squad photos load, before recording starts.
    let video_recording = $state(false);
    let video_length = $state(0);
    const video_wait = $derived(
        video_recording && video_progress !== null
            ? vm.t(
                  ':count second left. Keep this screen open until it\'s done.|:count seconds left. Keep this screen open until it\'s done.',
                  { count: vm.number(secondsLeft(video_length, video_progress)) },
                  secondsLeft(video_length, video_progress),
              )
            : vm.t('Keep this screen open until it\'s done.'),
    );
    type MadeVideo = StoryVideo & { url: string; file: File };
    let video = $state<MadeVideo | null>(null);
    let video_failed = $state(false);
    let video_sent = $state(false);
    const can_share_video = $derived(
        video !== null && typeof navigator.canShare === 'function' && navigator.canShare({ files: [video.file] }),
    );

    function secondsLeft(length: number, progress: number): number {
        return Math.max(1, Math.ceil(length * (1 - progress)));
    }

    async function makeVideo(): Promise<void> {
        vm.is_paused = true;
        result = null;
        copied = null;
        video_failed = false;
        video_sent = false;
        video_progress = 0;
        video_recording = false;
        const reel = reelFor(vm);
        video_length = reelLength(reel);
        const font = getComputedStyle(document.body).fontFamily || undefined;
        const made = await (videos ?? new StoryVideoMaker({ font })).make(reel, (share) => {
            video_recording = true;
            video_progress = share;
        });
        video_progress = null;

        if (made === null || made.blob.size === 0) {
            video_failed = true;

            return;
        }

        const app = appVideoChannel();

        if (app) {
            await sendVideoToApp(made, app, shareCardFor(vm).title);
            video_sent = true;

            return;
        }

        video = {
            ...made,
            url: URL.createObjectURL(made.blob),
            file: new File([made.blob], made.filename, { type: made.type }),
        };
    }

    async function shareVideo(): Promise<void> {
        if (video) {
            await navigator.share({ files: [video.file] }).catch(() => {});
        }
    }

    function closeVideo(): void {
        if (video) {
            URL.revokeObjectURL(video.url);
        }

        video = null;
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
            class="btn btn-primary share-main"
            disabled={is_busy}
            onclick={share}>
        <i class="fa fa-fw {is_busy ? 'fa-spinner fa-spin' : 'fa-share-nodes'}"
           aria-hidden="true"></i>
        {vm.t('Share to your story')}
    </button>
    {#if can_video || can_copy}
    <div class="share-more">
    {#if can_video}
        <button type="button"
                class="btn btn-outline-light"
                disabled={video_progress !== null}
                onclick={makeVideo}>
            <i class="fa fa-fw {video_progress !== null ? 'fa-spinner fa-spin' : 'fa-film'}"
               aria-hidden="true"></i>
            {video_progress === null
                ? vm.t('Save as video')
                : video_recording
                  ? vm.t('Making your video...')
                  : vm.t('Getting your photos...')}
        </button>
    {/if}
    {#if can_copy}
        <button type="button"
                class="btn btn-outline-light"
                onclick={copy}>
            <i class="fa fa-fw fa-copy"
               aria-hidden="true"></i>
            {vm.t('Copy image')}
        </button>
    {/if}
    </div>
    {/if}
    {#if video_progress !== null}
        <div class="making">
            <!-- Read when focused, not announced every second as a live region would be. -->
            <progress max="1"
                      value={video_progress}
                      aria-label={vm.t('Making your video...')}
                      aria-valuetext={video_wait}></progress>
            <p class="status">{video_wait}</p>
        </div>
    {/if}
    <p class="status"
       role="status">
        {#if video_sent}
            {vm.t('Shared. May the Force be with your followers.')}
        {:else if video_failed}
            {vm.t('That video could not be made. Try sharing the image instead.')}
        {:else if copied === true}
            {vm.t('Copied. Paste it into your story or a message.')}
        {:else if copied === false}
            {vm.t('That image could not be copied. Try Share instead.')}
        {:else if result?.outcome === 'shared'}
            {vm.t('Shared. May the Force be with your followers.')}
        {:else if result?.outcome === 'failed'}
            {vm.t('That image could not be made. Try a screenshot instead.')}
        {/if}
    </p>

    {#if video}
        <div class="preview"
             {@attach onBody}
             role="dialog"
             aria-label={vm.t('Save as video')}>
            <!-- svelte-ignore a11y_media_has_caption -->
            <video src={video.url}
                   autoplay
                   muted
                   loop
                   playsinline
                   controls></video>
            <div class="d-flex justify-content-center gap-2">
                {#if can_share_video}
                    <button type="button"
                            class="btn btn-outline-light"
                            onclick={shareVideo}>
                        <i class="fa fa-fw fa-share-nodes"
                           aria-hidden="true"></i>
                        {vm.t('Save or share')}
                    </button>
                {/if}
                <a class="btn btn-outline-light"
                   href={video.url}
                   download={video.filename}>
                    <i class="fa fa-fw fa-download"
                       aria-hidden="true"></i>
                    {vm.t('Download')}
                </a>
                <button type="button"
                        class="btn btn-primary"
                        onclick={closeVideo}>
                    {vm.t('Done')}
                </button>
            </div>
        </div>
    {/if}

    {#if result?.outcome === 'preview' && image_url}
        <div class="preview"
             {@attach onBody}
             role="dialog"
             aria-label={vm.t('Share to your story')}>
            <img src={image_url}
                 alt={vm.t(':year Wrapped', { year: vm.story.year })} />
            <p class="line">{vm.t('Tap Download to save the image, or take a screenshot. Then add it to your story.')}</p>
            <div class="d-flex justify-content-center gap-2">
                <a class="btn btn-outline-light"
                   href={image_url}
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
    .share {
        display: flex;
        flex-direction: column;
        align-items: stretch;
        gap: 0.6rem;
        width: 100%;
        max-width: 22rem;
        margin: 0 auto;
    }

    .share-more {
        display: flex;
        gap: 0.6rem;
    }

    .share-more .btn {
        flex: 1 1 0;
    }

    .making {
        display: flex;
        flex-direction: column;
        gap: 0.35rem;
    }

    /* A thin saber-gold bar: the browser's own is a different grey box on every phone. */
    .making progress {
        appearance: none;
        width: 100%;
        height: 0.35rem;
        border: 0;
        border-radius: 0.2rem;
        background: rgba(143, 179, 224, 0.25);
        overflow: hidden;
    }

    .making progress::-webkit-progress-bar {
        background: transparent;
    }

    .making progress::-webkit-progress-value {
        background: #ffd23f;
        box-shadow: 0 0 6px rgba(255, 180, 40, 0.9);
    }

    .making progress::-moz-progress-bar {
        background: #ffd23f;
    }

    .making .status {
        min-height: 0;
    }

    .status {
        min-height: 1.3rem;
        margin: 0;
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

    .preview video {
        max-height: 70vh;
        max-width: 100%;
        border-radius: 0.75rem;
        box-shadow: 0 0 30px rgba(63, 169, 255, 0.45);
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
