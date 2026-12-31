import { ease } from '../easing';
import { jumpSpeed, Starfield } from '../Starfield';
import type { Show } from './Show';

/** A jump to hyperspace that settles into a slow starfield. */
export class MayTheFourth implements Show {
    readonly length = 3.4;

    readonly arrives_at = 2.8;

    readonly takes_over_at = 0;

    private readonly stars = new Starfield();

    drawBackdrop(context: CanvasRenderingContext2D, width: number, height: number, seconds: number, at: number | null): void {
        this.stars.draw(context, width, height, seconds, at === null ? 0 : jumpSpeed(at));
    }

    wordsAt(at: number): number {
        return ease(1.1, 1.5, at) * (1 - ease(2.7, 3.1, at));
    }
}
