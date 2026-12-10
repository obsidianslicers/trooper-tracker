<x-nav-link :url="route('plugins.wrapped.show', ['year' => $year])"
            @class(['wrapped-nav', 'd-none d-lg-flex' => !($compact ?? false)])
            :data-wrapped-story="route('plugins.wrapped.story', ['year' => $year])">
    <i class="fa fa-fw fa-star wrapped-nav-star"
       aria-hidden="true"></i>
    {{ __('wrapped::wrapped.:year Wrapped', ['year' => $year]) }}
</x-nav-link>
@once
@vite('plugins/wrapped/resources/svelte/wrapped.ts')

<style>
    .wrapped-nav {
        display: flex;
        align-items: center;
        margin-right: 0.5rem;
    }

    .wrapped-nav .nav-link {
        padding: 0.25rem 0.85rem;
        border-radius: 2rem;
        font-weight: 700;
        color: #ffd23f;
        background: #02040c;
        border: 1px solid rgba(63, 169, 255, 0.7);
        box-shadow: 0 0 8px rgba(63, 169, 255, 0.5);
        transition: box-shadow 0.3s, border-color 0.3s;
    }

    .navbar-dark .wrapped-nav .nav-link:hover,
    .navbar-dark .wrapped-nav .nav-link:focus-visible {
        color: #ffd23f;
        border-color: #fff;
        box-shadow: 0 0 6px #fff, 0 0 16px #3fa9ff, 0 0 30px #3fa9ff;
    }

    .wrapped-nav-star {
        animation: wrapped-nav-twinkle 2.4s ease-in-out infinite;
    }

    .wrapped-nav .nav-link:hover .wrapped-nav-star {
        animation: none;
        transform: rotate(144deg) scale(1.15);
        transition: transform 0.6s cubic-bezier(0.2, 1.4, 0.4, 1);
    }

    @keyframes wrapped-nav-twinkle {
        0%, 100% { text-shadow: 0 0 2px #ffd23f; }
        50% { text-shadow: 0 0 10px #ffd23f, 0 0 18px #ff9f1c; }
    }

    @media (max-width: 991.98px) {
        .wrapped-nav {
            margin-right: 0;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .wrapped-nav-star,
        .wrapped-nav .nav-link {
            animation: none;
            transition: none;
        }
    }
</style>
@endonce
