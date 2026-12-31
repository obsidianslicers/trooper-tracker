import { ease } from '../easing';
import { Starfield } from '../Starfield';
import { TransporterBeam } from '../TransporterBeam';
import { swapWordsIn, type WordList } from '../WordSwapper';
import type { Show } from './Show';

/** The page is beamed aboard a starship, where troopers are crew and troops are away missions. */
export class AprilFools implements Show {
    readonly length = 3.6;

    readonly arrives_at = 2.7;

    readonly takes_over_at = 0;

    private readonly stars = new Starfield();

    private readonly beam = new TransporterBeam();

    private putBack: (() => void) | null = null;

    constructor(private readonly root: HTMLElement) {}

    drawBackdrop(context: CanvasRenderingContext2D, width: number, height: number, seconds: number): void {
        this.stars.draw(context, width, height, seconds);
    }

    drawStage(context: CanvasRenderingContext2D, width: number, height: number, at: number): void {
        this.beam.draw(context, width, height, at);
    }

    wordsAt(at: number): number {
        return ease(0.5, 0.9, at) * (1 - ease(2.4, 2.9, at));
    }

    begin(): void {
        this.putBack ??= swapWordsIn(this.root, this.words());
    }

    end(): void {
        this.putBack?.();
        this.putBack = null;
    }

    private words(): WordList {
        const words = this.root.querySelector<HTMLElement>('#galactic-holidays-words')?.dataset.words;

        return words ? (JSON.parse(words) as WordList) : {};
    }
}
