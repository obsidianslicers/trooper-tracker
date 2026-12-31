import { ease } from '../easing';
import { MarchingRanks } from '../MarchingRanks';
import type { Show } from './Show';

const HALT = 3;

/** Ranks of 501st clone troopers march out of the dark, halt, then keep a slow march behind the pages. */
export class LegionDay implements Show {
    readonly length = 5;

    readonly arrives_at = 4.2;

    readonly takes_over_at = 0;

    private readonly parade = new MarchingRanks({ rows: 9, nearest: 1.7, light: 1 });

    private readonly patrol = new MarchingRanks({ rows: 7, nearest: 2.6, light: 0.42 });

    private marched = 0;

    drawBackdrop(context: CanvasRenderingContext2D, width: number, height: number, seconds: number, at: number | null): void {
        if (at === null || at >= this.arrives_at) {
            this.marched += seconds * 0.45;
            this.patrol.draw(context, width, height, this.marched);
        }
    }

    drawStage(context: CanvasRenderingContext2D, width: number, height: number, at: number, detail: number): void {
        // two steps a second until the halt, which ends on a whole step so both boots are down
        const steps = Math.min(at, HALT) * 2;

        this.parade.draw(context, width, height, steps, detail, ease(0, 1.8, at));
    }

    wordsAt(at: number): number {
        return ease(HALT, HALT + 0.35, at) * (1 - ease(this.arrives_at, this.length - 0.2, at));
    }
}
