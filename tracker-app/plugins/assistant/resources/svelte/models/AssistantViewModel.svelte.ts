import { StreamResponseError, streamJsonEvents } from '@laravel/stream-svelte';
import { translate, type Replacements } from '$lib/translate';
import type { AskEvent, AskRequest, AskResponse, DrawerProps, Exchange } from './types';

/** After this many questions the drawer asks the member to start over, to keep each request small. */
export const MAX_EXCHANGES = 10;

const STORAGE_KEY = 'assistant.conversation';

export type Http = (url: string, init: RequestInit) => Promise<Response>;

/** Posts a body and reads server-sent JSON events back (@laravel/stream-svelte's streamJsonEvents). */
export type StreamEvents = typeof streamJsonEvents;

/**
 * The Ask drawer: the conversation, sending questions and ratings, and keeping the conversation
 * in sessionStorage so it survives the full page load a "Take me there" button causes.
 *
 * A question goes with the path of the page it was asked from, so Ask knows what "this page"
 * means; the server turns it into one of the pages Ask knows and sends Claude only that.
 *
 * A question is answered as a stream (AskAssistantController): "status" events say what Ask is
 * looking up, "delta" events carry the answer as Claude writes it, then a "done" event has the
 * final reply, which replaces the streamed text.
 */
export class AssistantViewModel {
    is_open = $state(false);
    draft = $state('');
    exchanges: Exchange[] = $state([]);
    is_asking = $state(false);
    /** What Ask is looking up for the question being answered, if it has said. */
    status: string | null = $state(null);

    private asking: AbortController | null = null;

    constructor(
        private readonly props: DrawerProps,
        private readonly http: Http = (url, init) => fetch(url, init),
        private readonly storage: Pick<Storage, 'getItem' | 'setItem' | 'removeItem'> | null = sessionStorageOrNull(),
        private readonly streamEvents: StreamEvents = streamJsonEvents,
    ) {
        this.exchanges = this.restore();
    }

    t(key: string, replace: Replacements = {}): string {
        return translate([this.props.messages], key, replace);
    }

    get help_url(): string {
        return this.props.help_url;
    }

    get max_chars(): number {
        return this.props.max_question_chars;
    }

    get reads_records(): boolean {
        return this.props.reads_records;
    }

    get is_full(): boolean {
        return this.exchanges.length >= MAX_EXCHANGES;
    }

    get can_ask(): boolean {
        const question = this.draft.trim();

        return !this.is_asking && !this.is_full && question !== '' && question.length <= this.max_chars;
    }

    open(): void {
        this.is_open = true;
    }

    close(): void {
        this.is_open = false;
    }

    /** True while this exchange's answer is still being written. */
    isWriting(exchange: Exchange): boolean {
        return this.is_asking && exchange === this.exchanges[this.exchanges.length - 1];
    }

    startOver(): void {
        this.asking?.abort();
        this.exchanges = [];
        this.draft = '';
        this.storage?.removeItem(STORAGE_KEY);
    }

    async ask(): Promise<void> {
        if (!this.can_ask) {
            return;
        }

        const question = this.draft.trim();
        const history = this.history();

        this.exchanges.push({ question, answer: null, pages: [], notice: null, rating: null });
        const exchange = this.exchanges[this.exchanges.length - 1];
        this.draft = '';
        this.is_asking = true;
        this.status = null;

        const asking = new AbortController();
        this.asking = asking;
        let reply: AskResponse | null = null;

        try {
            await this.streamEvents<AskEvent, AskRequest>({
                url: this.props.ask_url,
                body: { question, history, page: currentPath() },
                signal: asking.signal,
                csrfToken: csrfToken() || undefined,
                // Laravel answers errors (validation, an expired session) as JSON; the stream doesn't depend on it.
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                onEvent: (event, frame) => {
                    if (frame.event === 'status' && 'text' in event) {
                        this.status = event.text;
                    } else if (frame.event === 'delta' && 'text' in event) {
                        exchange.answer = (exchange.answer ?? '') + event.text;
                    } else if (frame.event === 'done' && 'status' in event) {
                        reply = event;
                    }
                },
            });

            this.settle(exchange, reply);
        } catch (error) {
            if (asking.signal.aborted) {
                return;
            }

            this.settle(exchange, null, error);
        } finally {
            if (this.asking === asking) {
                this.asking = null;
                this.is_asking = false;
                this.status = null;
                this.save();
            }
        }
    }

    async rate(exchange: Exchange, helpful: boolean): Promise<void> {
        if (exchange.answer === null || exchange.rating !== null) {
            return;
        }

        exchange.rating = helpful ? 'up' : 'down';
        this.save();

        try {
            await this.post(this.props.feedback_url, {
                is_helpful: helpful,
                question: exchange.question,
                answer: exchange.answer,
            });
        } catch {
            // A lost rating isn't worth bothering the member about.
        }
    }

    /** Puts the final reply in place of the streamed text, or a notice when there isn't one. */
    private settle(exchange: Exchange, reply: AskResponse | null, error: unknown = null): void {
        if (reply !== null && 'answer' in reply) {
            exchange.answer = reply.answer;
            exchange.pages = reply.pages;

            return;
        }

        exchange.answer = null;
        exchange.notice = reply?.message ?? errorMessage(error) ?? this.t("Ask couldn't answer just now. Please try again in a moment.");
    }

    /** Answered exchanges only, so a failed question isn't sent back as context. */
    private history(): Array<{ question: string; answer: string }> {
        return this.exchanges
            .filter((exchange) => exchange.answer !== null)
            .map((exchange) => ({ question: exchange.question, answer: exchange.answer as string }));
    }

    private async post<T>(url: string, body: unknown): Promise<T> {
        const response = await this.http(url, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken(),
                'X-Requested-With': 'XMLHttpRequest',
            },
            credentials: 'same-origin',
            body: JSON.stringify(body),
        });

        if (response.status === 204) {
            return undefined as T;
        }

        const data = (await response.json().catch(() => null)) as T | null;

        if (data === null || (!response.ok && !(typeof data === 'object' && 'message' in data))) {
            throw new Error(`Ask request failed: ${response.status}`);
        }

        return data;
    }

    private restore(): Exchange[] {
        try {
            const saved = JSON.parse(this.storage?.getItem(STORAGE_KEY) ?? '[]');

            return Array.isArray(saved) ? (saved as Exchange[]).slice(-MAX_EXCHANGES) : [];
        } catch {
            return [];
        }
    }

    private save(): void {
        try {
            this.storage?.setItem(STORAGE_KEY, JSON.stringify(this.exchanges));
        } catch {
            // Private browsing can refuse storage; the conversation then lasts until the next page.
        }
    }
}

/** The server's own message for a refused request, such as a question that is too long. */
function errorMessage(error: unknown): string | null {
    if (!(error instanceof StreamResponseError) || error.status >= 500) {
        return null;
    }

    try {
        const body = JSON.parse(error.body) as { message?: unknown };

        return typeof body.message === 'string' ? body.message : null;
    } catch {
        return null;
    }
}

/** The page the drawer is open on; Inertia keeps it current as members move between pages. */
function currentPath(): string | undefined {
    return typeof window === 'undefined' ? undefined : window.location.pathname;
}

function csrfToken(): string {
    if (typeof document === 'undefined') {
        return '';
    }

    return document.querySelector<HTMLMetaElement>('meta[name="csrf-token"]')?.content ?? '';
}

function sessionStorageOrNull(): Storage | null {
    try {
        return typeof sessionStorage === 'undefined' ? null : sessionStorage;
    } catch {
        return null;
    }
}
