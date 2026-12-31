import { ease } from '../easing';
import { NightSky } from '../NightSky';
import { CUES, TrenchRun } from '../TrenchRun';
import type { Show } from './Show';

/** The Death Star blows up into fireworks and a gold 50, over a starfield with embers. */
export class Anniversary implements Show {
    readonly length = CUES.end;

    readonly arrives_at = CUES.fade;

    readonly takes_over_at = 0;

    private readonly sky = new NightSky();

    private readonly trench_run = new TrenchRun();

    drawBackdrop(context: CanvasRenderingContext2D, width: number, height: number, seconds: number, at: number | null): void {
        // the stage covers the sky until it starts to fade
        if (at === null || at >= CUES.fade) {
            this.sky.draw(context, width, height, seconds);
        }
    }

    drawStage(context: CanvasRenderingContext2D, width: number, height: number, at: number, detail: number): void {
        this.trench_run.draw(context, width, height, at, detail);
    }

    wordsAt(at: number): number {
        return ease(CUES.fifty + 1.2, CUES.fifty + 1.8, at) * (1 - ease(CUES.fade, CUES.end, at));
    }
}
