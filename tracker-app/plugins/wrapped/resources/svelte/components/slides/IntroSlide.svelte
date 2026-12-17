<script lang="ts">
    import type { WrappedStoryViewModel } from '../../models/WrappedStoryViewModel.svelte';

    let { vm }: { vm: WrappedStoryViewModel } = $props();
    const story = $derived(vm.story);
</script>

<div class="intro">
    <p class="prelude">{vm.t('Not so long ago, in a garrison not so far away....')}</p>

    <div class="crawl-viewport"
         aria-hidden="true">
        <div class="crawl">
            <p class="episode">{vm.t('Episode :year', { year: story.year })}</p>
            <p class="title">{vm.t(':name\'s Year in Armor', { name: story.trooper_name })}</p>
            <p>{vm.t('It is a period of parades, hospital visits and photo ops. Answering the call :count time, :name brought a little of the galaxy to everyone they met.|It is a period of parades, hospital visits and photo ops. Answering the call :count times, :name brought a little of the galaxy to everyone they met.', { count: vm.number(story.troops), name: story.trooper_name }, story.troops)}</p>
            <p>{vm.t('Now, the archives of :tracker reveal the whole story....', { tracker: story.tracker_name })}</p>
        </div>
    </div>

    <h2 class="visually-hidden">{vm.t('Your :year Wrapped', { year: story.year })}</h2>
</div>

<style>
    .intro {
        position: relative;
        height: 100%;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .prelude {
        color: #4bd5ee;
        font-size: 1.3rem;
        text-transform: none;
        letter-spacing: 0.02em;
        animation: prelude 3.2s ease-in-out both;
        position: absolute;
        inset: 40% 0 auto;
        text-align: center;
    }

    .crawl-viewport {
        position: absolute;
        inset: 0;
        perspective: 320px;
        overflow: hidden;
        mask-image: linear-gradient(to top, #000 55%, transparent 100%);
    }

    .crawl {
        position: absolute;
        left: 6%;
        right: 6%;
        top: 100%;
        color: #ffd23f;
        text-align: justify;
        font-size: 1.35rem;
        font-weight: 700;
        line-height: 1.5;
        transform-origin: 50% 100%;
        transform: rotateX(24deg);
        /* hidden until it rolls: tilted back, its first lines would show over the prelude */
        visibility: hidden;
        animation: crawl 7s linear 3s forwards;
    }

    .episode,
    .title {
        text-align: center;
    }

    .title {
        font-size: 1.9rem;
        text-transform: uppercase;
    }

    @keyframes prelude {
        0% { opacity: 0; }
        15%, 75% { opacity: 1; }
        100% { opacity: 0; }
    }

    @keyframes crawl {
        from { visibility: visible; transform: rotateX(24deg) translateY(0); }
        to { visibility: visible; transform: rotateX(24deg) translateY(-190%); }
    }

    @media (prefers-reduced-motion: reduce) {
        .prelude { display: none; }
        .crawl { animation: none; transform: none; top: 10%; visibility: visible; }
    }
</style>
