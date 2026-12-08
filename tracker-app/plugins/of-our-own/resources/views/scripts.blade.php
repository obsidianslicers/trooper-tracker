<div class="novel-busy" id="novel-busy" role="status" aria-live="polite" hidden>
    <span class="novel-busy-text">{{ __('of-our-own::novel.Receiving transmission') }}</span>
</div>
<script>
    (() => {
        const busy = document.getElementById('novel-busy');
        const book_url = @json(route('plugins.of-our-own.index'));
        const show = (is_busy) => {
            busy.hidden = !is_busy;
            document.body.classList.toggle('novel-loading', is_busy);
        };

        document.addEventListener('click', (event) => {
            const link = event.target.closest('.novel-console a[href]');
            const is_plain_click = event.button === 0
                && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;

            if (link && is_plain_click && !event.defaultPrevented
                && link.target !== '_blank' && link.href.startsWith(book_url)) {
                show(true);
            }
        });

        // Coming back with the Back button can restore this page from the cache, still busy.
        window.addEventListener('pageshow', () => show(false));
    })();
</script>
