<script lang="ts">
    import { onMount, tick } from 'svelte';
    import { AssistantViewModel, type Http, type StreamEvents } from './models/AssistantViewModel.svelte';
    import type { DrawerProps } from './models/types';

    interface Props extends DrawerProps {
        http?: Http;
        streamEvents?: StreamEvents;
    }

    let { http, streamEvents, ...props }: Props = $props();

    // The props are fixed for the page's life: the server renders them once into data-props.
    // svelte-ignore state_referenced_locally
    const vm = new AssistantViewModel(props, http, undefined, streamEvents);
    const t = (key: string, replace = {}) => vm.t(key, replace);

    const examples = [
        'How do I add a costume?',
        'How are troops counted?',
        "Why doesn't my last troop show yet?",
    ];

    let input: HTMLTextAreaElement | undefined = $state();
    let log: HTMLDivElement | undefined = $state();

    async function open(): Promise<void> {
        vm.open();
        await tick();
        input?.focus();
        scrollToEnd();
    }

    function scrollToEnd(): void {
        if (log) {
            log.scrollTop = log.scrollHeight;
        }
    }

    async function ask(): Promise<void> {
        const asking = vm.ask();
        await tick();
        scrollToEnd();
        await asking;
        await tick();
        scrollToEnd();
    }

    // Follow the answer as it is written, unless the member has scrolled up to read.
    $effect(() => {
        const last = vm.exchanges[vm.exchanges.length - 1];
        void last?.answer;

        if (log && vm.is_asking && log.scrollHeight - log.scrollTop - log.clientHeight < 80) {
            scrollToEnd();
        }
    });

    async function askExample(question: string): Promise<void> {
        vm.draft = t(question);
        await ask();
    }

    function onKeydown(event: KeyboardEvent): void {
        if (event.key === 'Enter' && !event.shiftKey) {
            event.preventDefault();
            void ask();
        }
    }

    onMount(() => {
        const onClick = (event: MouseEvent) => {
            const opener = (event.target as Element | null)?.closest('[data-assistant-open]');

            if (opener) {
                event.preventDefault();
                void open();
            }
        };
        const onEscape = (event: KeyboardEvent) => {
            if (event.key === 'Escape' && vm.is_open) {
                vm.close();
            }
        };

        document.addEventListener('click', onClick);
        document.addEventListener('keydown', onEscape);

        return () => {
            document.removeEventListener('click', onClick);
            document.removeEventListener('keydown', onEscape);
        };
    });
</script>

{#if vm.is_open}
    <div class="offcanvas-backdrop fade show" aria-hidden="true" onclick={() => vm.close()}></div>
{/if}

<div
    id="assistant-drawer"
    class="offcanvas offcanvas-end assistant-drawer"
    class:open={vm.is_open}
    role="dialog"
    aria-modal="true"
    aria-labelledby="assistant-title"
    aria-hidden={!vm.is_open}
    tabindex="-1"
>
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="assistant-title">
            <i class="fa fa-fw fa-comments me-1"></i>{t('Ask')}
        </h5>
        <button type="button" class="btn-close" aria-label={t('Close')} onclick={() => vm.close()}></button>
    </div>

    <div class="offcanvas-body d-flex flex-column gap-3" bind:this={log} aria-live="polite">
        {#if vm.exchanges.length === 0}
            <p class="mb-0">{t('Ask a question about the tracker, and Ask will point you to the right page.')}</p>
            <div class="d-flex flex-column align-items-start gap-2">
                {#each examples as example (example)}
                    <button type="button" class="btn btn-outline-secondary btn-secondary-action btn-sm" onclick={() => askExample(example)}>
                        {t(example)}
                    </button>
                {/each}
            </div>
        {/if}

        {#each vm.exchanges as exchange, index (index)}
            <div class="assistant-question align-self-end border rounded px-3 py-2">{exchange.question}</div>

            {#if exchange.answer !== null && vm.isWriting(exchange)}
                <div class="assistant-reply">
                    <div class="assistant-answer assistant-writing">{exchange.answer}</div>
                </div>
            {:else if exchange.answer !== null}
                <div class="assistant-reply">
                    <div class="assistant-answer">{exchange.answer}</div>

                    {#if exchange.pages.length > 0}
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            {#each exchange.pages as page (page.key)}
                                <a class="btn btn-primary btn-sm" href={page.url}>
                                    {t('Take me there: :page', { page: page.label })}
                                </a>
                            {/each}
                        </div>
                    {/if}

                    <div class="d-flex align-items-center gap-1 mt-2 small text-muted">
                        {#if exchange.rating === null}
                            <span>{t('Was this helpful?')}</span>
                            <button type="button" class="btn btn-link btn-sm" aria-label={t('Yes, this helped')} onclick={() => vm.rate(exchange, true)}>
                                <i class="fa fa-fw fa-thumbs-up"></i>
                            </button>
                            <button type="button" class="btn btn-link btn-sm" aria-label={t("No, this didn't help")} onclick={() => vm.rate(exchange, false)}>
                                <i class="fa fa-fw fa-thumbs-down"></i>
                            </button>
                        {:else}
                            <span>{t('Thanks for the feedback.')}</span>
                        {/if}
                    </div>
                </div>
            {:else if exchange.notice !== null}
                <div class="alert alert-secondary mb-0">{exchange.notice}</div>
            {:else}
                <div class="text-muted"><i class="fa fa-fw fa-spinner fa-spin me-1"></i>{vm.status ?? t('Looking that up...')}</div>
            {/if}
        {/each}

        {#if vm.is_full}
            <div class="alert alert-info mb-0">
                {t('This conversation is getting long. Start over to ask something new.')}
            </div>
        {/if}
    </div>

    <form class="border-top p-3" onsubmit={(event) => { event.preventDefault(); void ask(); }}>
        <label class="visually-hidden" for="assistant-question">{t('Your question')}</label>
        <textarea
            id="assistant-question"
            class="form-control"
            rows="2"
            maxlength={vm.max_chars}
            placeholder={t('Type your question')}
            disabled={vm.is_full}
            bind:this={input}
            bind:value={vm.draft}
            onkeydown={onKeydown}
        ></textarea>
        <div class="d-flex justify-content-between align-items-center mt-2">
            <button type="button" class="btn btn-link btn-sm" onclick={() => vm.startOver()} disabled={vm.exchanges.length === 0}>
                {t('Start over')}
            </button>
            <button type="submit" class="btn btn-primary btn-sm" disabled={!vm.can_ask}>
                {t('Ask')}
            </button>
        </div>
        <p class="small text-muted mt-2 mb-0">
            {#if vm.reads_records}
                {t('Ask can look up your own sign-ups and costumes to answer, and sends what it finds to Claude (Anthropic) with your question. Answers can be wrong; check with command staff when it matters.')}
            {:else}
                {t('Answers come from the Help page and can be wrong; check with command staff when it matters. Your question is sent to Claude (Anthropic), so leave out personal details.')}
            {/if}
            <a href={vm.help_url}>{t('Open the Help page')}</a>
        </p>
    </form>
</div>

<style>
    .assistant-drawer {
        --bs-offcanvas-width: 420px;
    }

    /* Open with our own class, not Bootstrap's .show: on window load Bootstrap takes over any
       .offcanvas.show it finds and adds a backdrop of its own, which then stays behind after
       the drawer closes (when Ask was opened before the page finished loading). */
    .assistant-drawer.open {
        transform: none;
        visibility: visible;
    }

    /* Darkly's X is already white (btn-close-white would invert it to black), but at 40%
       opacity it's too faint on the dark header. */
    .btn-close {
        opacity: 0.85;
    }

    .btn-close:hover,
    .btn-close:focus {
        opacity: 1;
    }

    .assistant-question {
        max-width: 85%;
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    .assistant-reply {
        max-width: 95%;
    }

    :global(.assistant-answer) {
        white-space: pre-line;
        overflow-wrap: anywhere;
    }

    /* A blinking caret after the text while the answer is still being written. */
    .assistant-writing::after {
        content: '';
        display: inline-block;
        width: 0.5em;
        height: 1em;
        margin-left: 0.15em;
        vertical-align: text-bottom;
        background: currentColor;
        animation: assistant-caret 1s steps(1) infinite;
    }

    @keyframes assistant-caret {
        50% {
            opacity: 0;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .assistant-writing::after {
            animation: none;
            opacity: 0.5;
        }
    }
</style>
