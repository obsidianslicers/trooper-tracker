/**
 * A server-sent event response like AskAssistantController's: each event as Laravel writes it,
 * then the "</stream>" end marker, delivered in small chunks so frames arrive split.
 */
export function sse(events: Array<[event: string, data: unknown]>, chunkSize = 9, statusPadding = 0): Response {
    const padding = statusPadding > 0 ? `:${' '.repeat(statusPadding)}\n\n` : '';
    const text = [...events, ['update', '</stream>'] as [string, unknown]]
        .map(([event, data]) => `event: ${event}\ndata: ${typeof data === 'string' ? data : JSON.stringify(data)}\n\n`
            + (event === 'status' ? padding : ''))
        .join('');
    const bytes = new TextEncoder().encode(text);

    const body = new ReadableStream<Uint8Array>({
        start(controller) {
            for (let i = 0; i < bytes.length; i += chunkSize) {
                controller.enqueue(bytes.slice(i, i + chunkSize));
            }

            controller.close();
        },
    });

    return new Response(body, { status: 200, headers: { 'Content-Type': 'text/event-stream; charset=UTF-8' } });
}

/** The answer split into "delta" events, then the "done" event with the final reply. */
export function answered(answer: string, pages: Array<{ key: string; label: string; url: string }> = []): Response {
    const deltas = answer.match(/.{1,6}/gs) ?? [];

    return sse([
        ...deltas.map((text): [string, unknown] => ['delta', { text }]),
        ['done', { status: 'answered', answer, pages }],
    ]);
}
