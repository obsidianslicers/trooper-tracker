{{-- Set before the page draws, so it never flashes from the usual theme to the starship one. --}}
<script>
    (function () {
        var on = true;
        try {
            on = window.localStorage.getItem(@json($off_key)) !== '1';
        } catch (e) {}
        document.documentElement.classList.toggle('ff-on', on);
    })();
</script>
<link rel="preconnect"
      href="https://fonts.gstatic.com"
      crossorigin>
<link rel="stylesheet"
      href="https://fonts.googleapis.com/css2?family=Antonio:wght@400;700&display=swap">
<style>
    html.ff-on body {
        --ff-orange: #ff9c42;
        --ff-peach: #ffcc99;
        --ff-lavender: #c9a0ff;
        --ff-blue: #8fa8ff;
        --ff-gold: #ffc95c;
        --ff-red: #e8634a;
        --ff-font: "Antonio", "Arial Narrow", sans-serif;

        --bs-primary: var(--ff-orange);
        --bs-secondary: #5e4f86;
        --bs-success: #7fd18b;
        --bs-warning: var(--ff-gold);
        --bs-danger: var(--ff-red);
        --bs-info: var(--ff-blue);
        --bs-body-bg: #000;
        --bs-body-color: var(--ff-peach);
        --bs-body-font-family: var(--ff-font);
        --bs-border-color: var(--ff-lavender);
        --bs-tertiary-bg: #0d0d14;
        --bs-tertiary-bg-rgb: 13, 13, 20;
        --bs-headings-font-family: var(--ff-font);
        --bs-navbar-font-family: var(--ff-font);
        --bs-heading-color: var(--ff-lavender);
        --bs-link-color-rgb: 143, 168, 255;
        --bs-input-bg: #08080f;
        --tt-primary-hover: #ff8510;
        --tt-navbar-bg: #000;
        --tt-main-content-bg: #000;
        --tt-card-bg: #05050b;
        --tt-card-cap-bg: #0c0c18;
        --tt-table-striped-bg: #07070d;
        --tt-select-arrow: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16'%3e%3cpath fill='none' stroke='%23ff9c42' stroke-linecap='round' stroke-linejoin='round' stroke-width='2' d='m2 5 6 6 6-6'/%3e%3c/svg%3e");

        letter-spacing: 0.02em;

        h1, h2, h3, h4, h5, h6 {
            text-transform: uppercase;
        }

        /* The console frame: an orange elbow down the left of the menu bar. */
        .navbar {
            margin: 0.5rem 0.5rem 0;
            background: #000 !important;
            border-left: 3rem solid var(--ff-orange);
            border-bottom: 0.75rem solid var(--ff-lavender);
            border-bottom-left-radius: 2.5rem;
        }

        .main-content {
            border-left: 1rem solid var(--ff-blue);
            border-radius: 2rem 0.5rem 0.5rem 2rem;
        }

        .card {
            border: 0;
            border-left: 0.5rem solid var(--ff-lavender);
            border-radius: 1.25rem 0.25rem 0.25rem 1.25rem;
            overflow: hidden;
        }

        .card-header {
            text-transform: uppercase;
        }

        .card-header.bg-primary,
        .card-header.bg-primary a {
            color: #000 !important;
        }

        .btn {
            border-radius: 2rem;
        }

        footer {
            border-top: 0.75rem solid var(--ff-orange);
        }
    }

    .ff-bar {
        margin-bottom: 1.5rem;
    }

    .ff-bar-on {
        display: none;
    }

    html.ff-on .ff-bar-on {
        display: flex;
        align-items: center;
        gap: 1rem;
    }

    html.ff-on .ff-bar-off {
        display: none;
    }

    .ff-bar-elbow {
        flex: 0 0 4rem;
        align-self: stretch;
        min-height: 3rem;
        background: linear-gradient(var(--ff-orange) 0 55%, #000 55% 62%, var(--ff-red) 62%);
        border-radius: 2rem 0 0 2rem;
    }

    .ff-bar-log {
        flex: 1;
        margin: 0;
        text-transform: uppercase;
        border-bottom: 0.5rem solid transparent;
        border-image: linear-gradient(90deg, var(--ff-gold) 0 30%, #000 30% 31%, var(--ff-blue) 31% 70%, #000 70% 71%, var(--ff-lavender) 71%) 1;
        padding-bottom: 0.25rem;
    }

    .ff-bar-log strong {
        color: var(--ff-gold);
    }

    .ff-bar-switch {
        flex: 0 0 auto;
    }

    .ff-missions h2 {
        color: var(--ff-orange);
        border-bottom: 0.4rem solid var(--ff-orange);
    }

    .ff-mission .card-header {
        color: #000;
        background: var(--ff-lavender);
    }

    .col:nth-child(even) .ff-mission .card-header {
        background: var(--ff-gold);
    }

    .ff-reveal summary {
        list-style: none;
        align-self: flex-start;
    }

    .ff-reveal summary::-webkit-details-marker {
        display: none;
    }

    .ff-reveal[open] summary {
        display: none;
    }

    .ff-reveal-body {
        padding: 0.75rem 1rem;
        border-left: 0.4rem solid var(--ff-red);
        border-radius: 0.75rem;
        background: rgba(232, 99, 74, 0.12);
        animation: ff-beam 1.4s ease-out;
    }

    .ff-reveal-body .h5 {
        color: var(--ff-red);
    }

    /* A transporter shimmer: the joke fades in as a column of light. */
    @keyframes ff-beam {
        0% {
            opacity: 0;
            transform: scaleY(0.15);
            filter: blur(8px) brightness(3);
        }

        55% {
            opacity: 0.8;
            filter: blur(2px) brightness(1.8);
        }

        100% {
            opacity: 1;
            transform: none;
            filter: none;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .ff-reveal-body {
            animation: none;
        }
    }

    @media (max-width: 575.98px) {
        html.ff-on .ff-bar-on {
            flex-wrap: wrap;
        }

        html.ff-on body .main-content {
            border-left-width: 0.5rem;
        }

        .ff-bar-elbow {
            display: none;
        }

        .ff-bar-log {
            flex-basis: 100%;
        }

        .ff-bar-switch {
            padding-left: 0;
        }
    }
</style>
