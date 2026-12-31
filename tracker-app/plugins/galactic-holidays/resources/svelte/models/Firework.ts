import { ease } from './easing';
import type { Point } from './fifty';

interface Spark {
    dx: number;
    dy: number;
    /** How far it flies, as a share of the burst's radius. */
    reach: number;
}

const DRAG = 2.6;
const FALL = 0.16;
const TRAIL_SECONDS = 0.07;

/** Seconds from the burst until its last spark is out. */
export const FIREWORK_SECONDS = 2.4;

/** One burst. Where each spark is depends only on the burst's age, so it can be drawn at any time. */
export class Firework {
    readonly sparks: Spark[];

    constructor(
        readonly center: Point,
        readonly radius: number,
        readonly color: string,
        count: number,
        random: () => number = Math.random,
    ) {
        this.sparks = Array.from({ length: count }, (_, i) => {
            const angle = ((i + random()) / count) * Math.PI * 2;

            return {
                dx: Math.cos(angle),
                dy: Math.sin(angle),
                reach: 0.25 + 0.75 * Math.sqrt(random()),
            };
        });
    }

    sparkAt(index: number, age: number): Point {
        const spark = this.sparks[index];
        const flown = (1 - Math.exp(-DRAG * Math.max(0, age))) * spark.reach * this.radius;

        return {
            x: this.center.x + spark.dx * flown,
            y: this.center.y + spark.dy * flown + FALL * this.radius * Math.max(0, age) ** 2,
        };
    }

    draw(context: CanvasRenderingContext2D, age: number, strength = 1): void {
        if (age <= 0 || age >= FIREWORK_SECONDS) {
            return;
        }

        context.strokeStyle = this.color;
        context.lineCap = 'round';
        context.lineWidth = 1.6;
        context.globalAlpha = strength * ease(0, 0.12, age) * (1 - ease(FIREWORK_SECONDS * 0.4, FIREWORK_SECONDS, age));
        context.beginPath();

        this.sparks.forEach((_, i) => {
            const head = this.sparkAt(i, age);
            const tail = this.sparkAt(i, age - TRAIL_SECONDS);

            context.moveTo(tail.x, tail.y);
            context.lineTo(head.x + 0.01, head.y);
        });

        context.stroke();
        context.globalAlpha = 1;
    }
}
