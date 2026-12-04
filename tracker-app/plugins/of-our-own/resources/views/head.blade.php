<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=IBM+Plex+Mono:ital,wght@0,400;0,600;1,400&family=Share+Tech+Mono&display=swap">
<style>
    .novel-console {
        --novel-bg: #070b08;
        --novel-text: #c9f5cf;
        --novel-dim: #6f9c78;
        --novel-glow: #39ff88;
        --novel-amber: #ffbf47;
        --novel-rule: #1d3a24;
        position: relative;
        max-width: 72ch;
        margin: 0 auto;
        padding: 2rem clamp(1rem, 4vw, 2.5rem);
        background: var(--novel-bg);
        color: var(--novel-text);
        border: 1px solid var(--novel-rule);
        border-radius: 0.5rem;
        box-shadow: 0 0 2rem rgba(57, 255, 136, 0.08) inset;
        font-family: 'IBM Plex Mono', ui-monospace, Consolas, monospace;
        font-size: 1rem;
        line-height: 1.75;
    }

    .novel-console::after {
        content: '';
        position: absolute;
        inset: 0;
        pointer-events: none;
        border-radius: inherit;
        background: repeating-linear-gradient(
            to bottom, rgba(255, 255, 255, 0.025) 0 1px, transparent 1px 3px
        );
    }

    .novel-console h2,
    .novel-console h3,
    .novel-console .novel-label {
        font-family: 'Share Tech Mono', ui-monospace, monospace;
        color: var(--novel-glow);
        text-shadow: 0 0 0.4rem rgba(57, 255, 136, 0.45);
        text-transform: none;
    }

    .novel-console .novel-title {
        text-transform: uppercase;
    }

    .novel-console .novel-label {
        font-size: 0.85rem;
        color: var(--novel-dim);
        text-shadow: none;
        letter-spacing: 0.08em;
    }

    .novel-console .novel-label::before {
        content: '> ';
    }

    .novel-console .novel-cursor::after {
        content: '_';
        margin-left: 0.15em;
        animation: novel-blink 1.1s steps(1) infinite;
    }

    @keyframes novel-blink {
        50% { opacity: 0; }
    }

    @media (prefers-reduced-motion: reduce) {
        .novel-console .novel-cursor::after { animation: none; }
    }

    .novel-console a {
        color: var(--novel-amber);
    }

    .novel-console a:hover,
    .novel-console a:focus {
        color: #ffe08a;
    }

    .novel-console .novel-text p {
        margin-bottom: 1.25em;
    }

    .novel-console .novel-text hr {
        border: 0;
        margin: 2rem 0;
        text-align: center;
        opacity: 1;
    }

    .novel-console .novel-text hr::after {
        content: '//    //    //';
        white-space: pre;
        color: var(--novel-dim);
    }

    .novel-console .novel-text blockquote {
        border-left: 2px solid var(--novel-dim);
        padding-left: 1rem;
        color: var(--novel-dim);
    }

    .novel-loading .novel-console {
        opacity: 0.45;
        transition: opacity 0.2s;
    }

    .novel-busy {
        position: fixed;
        left: 50%;
        bottom: 2rem;
        z-index: 1080;
        transform: translateX(-50%);
        padding: 0.6rem 1.25rem;
        background: #070b08;
        color: #39ff88;
        border: 1px solid #39ff88;
        border-radius: 0.25rem;
        box-shadow: 0 0 1.25rem rgba(57, 255, 136, 0.35);
        font-family: 'Share Tech Mono', ui-monospace, monospace;
        letter-spacing: 0.1em;
        text-transform: uppercase;
        text-shadow: 0 0 0.4rem rgba(57, 255, 136, 0.6);
        white-space: nowrap;
    }

    .novel-busy[hidden] {
        display: none;
    }

    .novel-busy-text::before {
        content: '> ';
    }

    .novel-busy-text::after {
        content: '_';
        margin-left: 0.15em;
        animation: novel-blink 0.6s steps(1) infinite;
    }

    @media (prefers-reduced-motion: reduce) {
        .novel-busy-text::after { animation: none; }
        .novel-loading .novel-console { transition: none; }
    }

    .novel-console .novel-synopsis {
        border-top: 1px dashed var(--novel-rule);
        border-bottom: 1px dashed var(--novel-rule);
        padding: 1.5rem 0 0.25rem;
    }

    .novel-console .novel-toc {
        list-style: none;
        padding-left: 0;
        margin-bottom: 0;
    }

    .novel-console .novel-toc li {
        padding: 0.35rem 0;
        border-bottom: 1px dashed var(--novel-rule);
    }

    .novel-console .novel-bookmark {
        display: inline-block;
        width: 1.25em;
        color: var(--novel-amber);
        text-shadow: 0 0 0.4rem rgba(255, 191, 71, 0.5);
    }

    .novel-console .novel-number {
        color: var(--novel-dim);
        margin-right: 0.75rem;
    }

    .novel-console .novel-pager {
        border-top: 1px dashed var(--novel-rule);
        padding-top: 1rem;
        margin-top: 2rem;
    }
</style>
