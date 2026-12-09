<a href="{{ route('plugins.wrapped.show', ['year' => $year]) }}"
   data-wrapped-story="{{ route('plugins.wrapped.story', ['year' => $year]) }}"
   class="wrapped-replay"
   title="{{ __('wrapped::wrapped.Watch your :year Wrapped', ['year' => $year]) }}">
    <span class="wrapped-replay-icon">
        <i class="fa fa-fw fa-star"
           aria-hidden="true"></i>
    </span>
    <span class="wrapped-replay-label">{{ __('wrapped::wrapped.Watch your :year Wrapped', ['year' => $year]) }}</span>
</a>

<style>
    .wrapped-replay {
        position: fixed;
        right: 1rem;
        bottom: calc(1rem + env(safe-area-inset-bottom));
        z-index: 1030;
        display: flex;
        align-items: center;
        padding: 0.35rem;
        border-radius: 2rem;
        color: #ffd23f;
        text-decoration: none;
        background: #02040c;
        border: 2px solid rgba(63, 169, 255, 0.7);
        box-shadow: 0 0 10px rgba(63, 169, 255, 0.55);
        animation: wrapped-replay-pulse 3s ease-in-out infinite;
        transition: box-shadow 0.3s, border-color 0.3s, padding 0.3s;
    }

    .wrapped-replay-icon {
        display: grid;
        place-items: center;
        width: 2.6rem;
        height: 2.6rem;
        font-size: 1.3rem;
        transition: transform 0.6s cubic-bezier(0.2, 1.4, 0.4, 1);
    }

    .wrapped-replay-label {
        max-width: 0;
        overflow: hidden;
        white-space: nowrap;
        font-weight: 700;
        transition: max-width 0.4s ease, margin 0.4s ease;
    }

    .wrapped-replay:hover,
    .wrapped-replay:focus-visible {
        color: #ffd23f;
        padding-right: 1rem;
        border-color: #fff;
        box-shadow: 0 0 6px #fff, 0 0 18px #3fa9ff, 0 0 36px #3fa9ff;
        animation: none;
    }

    .wrapped-replay:hover .wrapped-replay-icon,
    .wrapped-replay:focus-visible .wrapped-replay-icon {
        transform: rotate(144deg) scale(1.15);
    }

    .wrapped-replay:hover .wrapped-replay-label,
    .wrapped-replay:focus-visible .wrapped-replay-label {
        max-width: 16rem;
        margin-left: 0.6rem;
    }

    /* Above the phone sign-up bar on event pages. */
    body:has(.my-signup-bar) .wrapped-replay {
        bottom: calc(5rem + env(safe-area-inset-bottom));
    }

    @keyframes wrapped-replay-pulse {
        0%, 100% { box-shadow: 0 0 10px rgba(63, 169, 255, 0.55); }
        50% { box-shadow: 0 0 22px rgba(63, 169, 255, 0.9); }
    }

    @media (prefers-reduced-motion: reduce) {
        .wrapped-replay,
        .wrapped-replay-icon,
        .wrapped-replay-label {
            animation: none;
            transition: none;
        }
    }

    @media print {
        .wrapped-replay { display: none; }
    }
</style>

@vite('plugins/wrapped/resources/svelte/wrapped.ts')
