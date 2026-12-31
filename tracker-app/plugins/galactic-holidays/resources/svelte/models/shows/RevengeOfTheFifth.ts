import { ease } from '../easing';
import { ImperialCorridor } from '../ImperialCorridor';
import { Interference, SEIZED_AT } from '../Interference';
import type { Show } from './Show';

/** The trooper's own page breaks up like a hijacked signal, and comes back red. */
export class RevengeOfTheFifth implements Show {
    readonly length = 4.2;

    readonly arrives_at = 4.2;

    readonly takes_over_at = SEIZED_AT;

    private readonly corridor = new ImperialCorridor();

    private readonly interference: Interference;

    constructor(root: HTMLElement) {
        this.interference = new Interference(root);
    }

    drawBackdrop(context: CanvasRenderingContext2D, width: number, height: number, seconds: number): void {
        this.corridor.draw(context, width, height, seconds);
    }

    drawStage(context: CanvasRenderingContext2D, width: number, height: number, at: number): void {
        this.interference.draw(context, width, height, at);
    }

    wordsAt(at: number): number {
        return ease(2.1, 2.4, at) * (1 - ease(3.2, 3.6, at));
    }

    settle(): void {
        this.interference.calm();
    }
}
