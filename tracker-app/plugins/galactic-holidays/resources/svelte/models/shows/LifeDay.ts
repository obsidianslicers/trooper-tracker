import { ease } from '../easing';
import { Procession } from '../Procession';
import { SnowyForest } from '../SnowyForest';
import type { Show } from './Show';

/** Robed figures carry glowing orbs through the snow and light the tree; then a quiet forest. */
export class LifeDay implements Show {
    readonly length = 6.6;

    readonly arrives_at = 5.6;

    readonly takes_over_at = 0;

    private readonly forest = new SnowyForest();

    private readonly procession = new Procession();

    drawBackdrop(context: CanvasRenderingContext2D, width: number, height: number, seconds: number, at: number | null): void {
        if (at === null || at >= this.arrives_at) {
            this.forest.draw(context, width, height, seconds);
        }
    }

    drawStage(context: CanvasRenderingContext2D, width: number, height: number, at: number): void {
        this.procession.draw(context, width, height, at);
    }

    wordsAt(at: number): number {
        return ease(3.6, 4.4, at) * (1 - ease(this.arrives_at, this.length - 0.2, at));
    }
}
