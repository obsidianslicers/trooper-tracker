/** What one holiday draws. Takeover runs it: the clock, the canvases, the buttons and midnight. */
export interface Show {
    /** Seconds the entrance takes. */
    readonly length: number;

    /** When the page starts to fade in and the stage to fade out. */
    readonly arrives_at: number;

    /** When the holiday's look replaces the page's own. Above 0, the entrance plays over the page. */
    readonly takes_over_at: number;

    /** The moving background; `at` is how far into the entrance it is, or null once that is over. */
    drawBackdrop(context: CanvasRenderingContext2D, width: number, height: number, seconds: number, at: number | null): void;

    /** The entrance, above the page. */
    drawStage?(context: CanvasRenderingContext2D, width: number, height: number, at: number, detail: number): void;

    /** How visible the greeting is, 0 to 1. */
    wordsAt(at: number): number;

    /** The look has come on, or gone; for what CSS alone can't do. */
    begin?(): void;
    end?(): void;

    /** The entrance is over, or was skipped. */
    settle?(): void;
}
