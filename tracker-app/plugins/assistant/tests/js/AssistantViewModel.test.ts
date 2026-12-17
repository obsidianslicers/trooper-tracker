import { afterEach, describe, expect, it, vi } from 'vitest';
import { AssistantViewModel, MAX_EXCHANGES } from '../../resources/svelte/models/AssistantViewModel.svelte';
import type { DrawerProps, Exchange } from '../../resources/svelte/models/types';
import { answered, sse } from './sse';

const props: DrawerProps = {
    ask_url: '/plugins/assistant/ask',
    feedback_url: '/plugins/assistant/feedback',
    help_url: '/faq',
    max_question_chars: 500,
    reads_records: false,
    messages: { 'Take me there: :page': 'Hin: :page' },
};

function json(body: unknown, status = 200): Response {
    return new Response(JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json' } });
}

function memoryStorage(initial: Record<string, string> = {}) {
    const items = new Map(Object.entries(initial));

    return {
        getItem: (key: string) => items.get(key) ?? null,
        setItem: (key: string, value: string) => void items.set(key, value),
        removeItem: (key: string) => void items.delete(key),
        items,
    };
}

/** Answers the next ask from the stream; questions go through @laravel/stream-svelte's fetch. */
function stubFetch(...responses: Response[]) {
    const fetch = vi.fn();
    responses.forEach((response) => fetch.mockResolvedValueOnce(response));
    vi.stubGlobal('fetch', fetch);

    return fetch;
}

describe('AssistantViewModel', () => {
    afterEach(() => {
        vi.unstubAllGlobals();
    });

    it('sends the question with earlier answered exchanges and shows the answer', async () => {
        const fetch = stubFetch(answered('Open My account.', [{ key: 'account', label: 'My account', url: '/account' }]));
        const earlier: Exchange[] = [
            { question: 'Q1', answer: 'A1', pages: [], notice: null, rating: null },
            { question: 'Q2', answer: null, pages: [], notice: 'Busy', rating: null },
        ];
        const vm = new AssistantViewModel(props, vi.fn(), memoryStorage({ 'assistant.conversation': JSON.stringify(earlier) }));

        vm.draft = '  How do I add a costume?  ';
        await vm.ask();

        const [url, init] = fetch.mock.calls[0];
        expect(url).toBe('/plugins/assistant/ask');
        expect(init.method).toBe('POST');
        expect(JSON.parse(init.body)).toEqual({
            question: 'How do I add a costume?',
            history: [{ question: 'Q1', answer: 'A1' }],
        });
        expect(vm.exchanges[2].answer).toBe('Open My account.');
        expect(vm.exchanges[2].pages[0].url).toBe('/account');
        expect(vm.draft).toBe('');
        expect(vm.is_asking).toBe(false);
    });

    it('sends the path of the page the question was asked from', async () => {
        vi.stubGlobal('window', { location: { pathname: '/events/details/12', search: '?tab=roster' } });
        const fetch = stubFetch(answered('Press Sign Up.'));
        const vm = new AssistantViewModel(props, vi.fn(), memoryStorage());

        vm.draft = 'How do I sign up here?';
        await vm.ask();

        expect(JSON.parse(fetch.mock.calls[0][1].body).page).toBe('/events/details/12');
    });

    it('shows the answer as it is written, then the final reply', async () => {
        const seen: Array<string | null> = [];
        const streamEvents = vi.fn(async ({ onEvent }) => {
            const frame = (event: string) => ({ event, id: null, data: '' });
            onEvent({ text: 'Searching the Help page...' }, frame('status'));
            seen.push(vm.status);
            onEvent({ text: 'Open ' }, frame('delta'));
            seen.push(vm.exchanges[0].answer);
            onEvent({ text: 'My acc' }, frame('delta'));
            seen.push(vm.exchanges[0].answer);
            expect(vm.isWriting(vm.exchanges[0])).toBe(true);
            onEvent({ status: 'answered', answer: 'Open My account.', pages: [] }, frame('done'));

            return true;
        });
        const vm = new AssistantViewModel(props, vi.fn(), memoryStorage(), streamEvents);

        vm.draft = 'Hi?';
        await vm.ask();

        expect(seen).toEqual(['Searching the Help page...', 'Open ', 'Open My acc']);
        expect(vm.exchanges[0].answer).toBe('Open My account.');
        expect(vm.isWriting(vm.exchanges[0])).toBe(false);
        expect(vm.status).toBeNull();
    });

    it('reads a stream whose status lines are padded for a buffering host', async () => {
        stubFetch(
            sse(
                [
                    ['status', { text: 'Searching the Help page...' }],
                    ['delta', { text: 'Open My account.' }],
                    ['done', { status: 'answered', answer: 'Open My account.', pages: [] }],
                ],
                9,
                300,
            ),
        );
        const vm = new AssistantViewModel(props, vi.fn(), memoryStorage());

        vm.draft = 'Hi?';
        await vm.ask();

        expect(vm.exchanges[0].answer).toBe('Open My account.');
        expect(vm.exchanges[0].notice).toBeNull();
    });

    it('replaces streamed text with the notice when the reply fails or is declined', async () => {
        stubFetch(sse([['delta', { text: 'Half an ans' }], ['done', { status: 'declined', message: 'Sorry.' }]]));
        const vm = new AssistantViewModel(props, vi.fn(), memoryStorage());

        vm.draft = 'Hi?';
        await vm.ask();

        expect(vm.exchanges[0].answer).toBeNull();
        expect(vm.exchanges[0].notice).toBe('Sorry.');
    });

    it('shows the server message when Ask is resting, limited or the question is refused', async () => {
        stubFetch(
            sse([['done', { status: 'paused_for_month', message: 'Resting.' }]]),
            json({ message: 'The question may not be greater than 500 characters.' }, 422),
        );
        const vm = new AssistantViewModel(props, vi.fn(), memoryStorage());

        vm.draft = 'Hi?';
        await vm.ask();
        vm.draft = 'Again?';
        await vm.ask();

        expect(vm.exchanges[0].answer).toBeNull();
        expect(vm.exchanges[0].notice).toBe('Resting.');
        expect(vm.exchanges[1].notice).toBe('The question may not be greater than 500 characters.');
    });

    it('shows a friendly notice when the request fails or the stream ends early', async () => {
        stubFetch(new Response('<html>', { status: 500 }), sse([['delta', { text: 'Cut o' }]]));
        const vm = new AssistantViewModel(props, vi.fn(), memoryStorage());

        vm.draft = 'Hi?';
        await vm.ask();
        vm.draft = 'Again?';
        await vm.ask();

        expect(vm.exchanges[0].notice).toBe("Ask couldn't answer just now. Please try again in a moment.");
        expect(vm.exchanges[1].answer).toBeNull();
        expect(vm.exchanges[1].notice).toBe("Ask couldn't answer just now. Please try again in a moment.");
    });

    it('refuses empty, too long or overflowing questions', async () => {
        const http = vi.fn();
        const full = Array.from({ length: MAX_EXCHANGES }, () => ({ question: 'q', answer: 'a', pages: [], notice: null, rating: null }));
        const vm = new AssistantViewModel(props, http, memoryStorage());

        vm.draft = '   ';
        expect(vm.can_ask).toBe(false);
        vm.draft = 'x'.repeat(501);
        expect(vm.can_ask).toBe(false);

        const busy = new AssistantViewModel(props, http, memoryStorage({ 'assistant.conversation': JSON.stringify(full) }));
        busy.draft = 'One more?';
        expect(busy.is_full).toBe(true);
        await busy.ask();

        expect(http).not.toHaveBeenCalled();
    });

    it('keeps the conversation across pages until the member starts over', async () => {
        const storage = memoryStorage();
        stubFetch(answered('Yes.'));
        const http = vi.fn();
        const vm = new AssistantViewModel(props, http, storage);

        vm.draft = 'Hi?';
        await vm.ask();
        expect(new AssistantViewModel(props, http, storage).exchanges).toHaveLength(1);

        vm.startOver();
        expect(vm.exchanges).toHaveLength(0);
        expect(new AssistantViewModel(props, http, storage).exchanges).toHaveLength(0);
    });

    it('sends one rating per answer', async () => {
        const http = vi.fn().mockResolvedValue(new Response(null, { status: 204 }));
        const vm = new AssistantViewModel(props, http, memoryStorage());
        vm.exchanges = [{ question: 'Q', answer: 'A', pages: [], notice: null, rating: null }];

        await vm.rate(vm.exchanges[0], false);
        await vm.rate(vm.exchanges[0], true);

        expect(http).toHaveBeenCalledTimes(1);
        expect(JSON.parse(http.mock.calls[0][1].body)).toEqual({ is_helpful: false, question: 'Q', answer: 'A' });
        expect(vm.exchanges[0].rating).toBe('down');
    });

    it('translates through the messages it was given', () => {
        const vm = new AssistantViewModel(props, vi.fn(), memoryStorage());

        expect(vm.t('Take me there: :page', { page: 'Konto' })).toBe('Hin: Konto');
        expect(vm.t('Ask')).toBe('Ask');
    });
});
