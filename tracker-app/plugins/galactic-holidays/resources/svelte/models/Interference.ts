import { ease } from './easing';

const TEARS = 9;

// How often the picture jumps. Each jump moves and dims the page a little; nothing flashes from
// dark to light, so it stays clear of the three-flashes-a-second limit (WCAG 2.3.1).
const JUMPS_A_SECOND = 9;

/** When the page is fully dark and can change colours unseen. */
export const SEIZED_AT = 2;

/** The Fifth's entrance over the page: a failing signal, then black, then a line redraws it. */
export class Interference {
    private beat = -1;

    private tears: number[][] = [];

    constructor(
        private readonly root: HTMLElement,
        private readonly random: () => number = Math.random,
    ) {}

    draw(context: CanvasRenderingContext2D, width: number, height: number, at: number): void {
        context.clearRect(0, 0, width, height);

        if (at < SEIZED_AT) {
            this.breakUp(context, width, height, at);
        } else {
            this.calm();
            this.redraw(context, width, height, ease(3.1, 4.1, at));
        }
    }

    calm(): void {
        for (const name of ['--takeover-shift', '--takeover-skew', '--takeover-dim']) {
            this.root.style.removeProperty(name);
        }
    }

    private breakUp(context: CanvasRenderingContext2D, width: number, height: number, at: number): void {
        const damage = ease(0.6, 1.8, at);
        const beat = Math.floor(at * JUMPS_A_SECOND);

        if (beat !== this.beat) {
            this.beat = beat;
            this.tears = Array.from({ length: TEARS }, () => [this.random(), this.random(), this.random()]);
        }

        const [[roll], [shift], [skew]] = this.tears;

        if (damage === 0 || roll > 0.3 + damage * 0.7) {
            this.calm();
        } else {
            this.root.style.setProperty('--takeover-shift', `${(shift - 0.5) * 44 * damage}px`);
            this.root.style.setProperty('--takeover-skew', `${(skew - 0.5) * 7 * damage}deg`);
            this.tears.forEach((tear) => this.tear(context, width, height, tear, damage));
        }

        this.root.style.setProperty('--takeover-dim', String(1 - damage * 0.5));
    }

    private tear(
        context: CanvasRenderingContext2D,
        width: number,
        height: number,
        [top, size, left]: number[],
        damage: number,
    ): void {
        const y = top * height;
        const tall = 4 + size * 46 * damage;

        context.fillStyle = 'rgba(8, 4, 4, 0.82)';
        context.fillRect(0, y, width, tall);
        context.fillStyle = 'rgba(200, 30, 24, 0.55)';
        context.fillRect(left * width * 0.5, y, width * size, 3);
        context.fillStyle = 'rgba(200, 220, 235, 0.22)';

        for (let i = 0; i < 40; i++) {
            context.fillRect(this.random() * width, y + this.random() * tall, 14 + this.random() * 50, 2);
        }
    }

    private redraw(context: CanvasRenderingContext2D, width: number, height: number, drawn: number): void {
        const line = drawn * height;

        context.fillStyle = '#050202';
        context.fillRect(0, line, width, height - line);

        if (drawn > 0 && drawn < 1) {
            context.fillStyle = 'rgba(255, 40, 30, 0.3)';
            context.fillRect(0, line - 9, width, 18);
            context.fillStyle = '#ff8a80';
            context.fillRect(0, line - 1, width, 3);
        }
    }
}
