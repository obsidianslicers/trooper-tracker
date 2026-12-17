import type { Messages } from '$lib/translate';

/** What drawer.blade.php puts in data-props (AssistantServiceProvider::drawerProps). */
export interface DrawerProps {
    ask_url: string;
    feedback_url: string;
    help_url: string;
    max_question_chars: number;
    /** Ask may look up this member's own sign-ups and costumes (AssistantSettings::readsRecordsOf). */
    reads_records: boolean;
    messages: Messages;
}

/** A page Ask offers a "Take me there" button for. */
export interface AssistantPage {
    key: string;
    label: string;
    url: string;
}

/** The body of POST /plugins/assistant/ask (AskAssistantRequest). */
export interface AskRequest {
    question: string;
    history: Array<{ question: string; answer: string }>;
    /** The path of the page the question was asked from. */
    page?: string;
}

/** The final reply: the "done" event of POST /plugins/assistant/ask (AskAssistantController). */
export type AskResponse =
    | { status: 'answered'; answer: string; pages: AssistantPage[] }
    | { status: string; message: string };

/** One event of the answer stream: what Ask is looking up ("status"), a piece of the answer
 * ("delta") or the final reply ("done"). */
export type AskEvent = { text: string } | AskResponse;

/** One question and what came back. */
export interface Exchange {
    question: string;
    answer: string | null;
    pages: AssistantPage[];
    /** Shown instead of an answer: Ask is off, paused, rate limited or failed. */
    notice: string | null;
    rating: 'up' | 'down' | null;
}
