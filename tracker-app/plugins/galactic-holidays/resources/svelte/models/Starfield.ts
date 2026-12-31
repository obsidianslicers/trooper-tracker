import { ease } from './easing';

interface Star {
    x: number;
    y: number;
    z: number;
    color: string;
}

const STARS = 700;
const NEAREST = 0.03;
const DRIFT = 0.006;
const JUMP = 1.9;
const COLORS = ['#ffffff', '#ffffff', '#cfe6ff', '#ffe9c9'];

/** How fast the stars rush past, 0 to 1, `at` seconds into the hyperspace entrance. */
export function jumpSpeed(at: number): number {
    return ease(0.6, 1.5, at) * (1 - ease(2.4, 3.1, at));
}

/** Stars drifting slowly toward the viewer; a jump stretches them into streaks. */
export class Starfield {
    private readonly stars: Star[];

    constructor(private readonly random: () => number = Math.random) {
        this.stars = Array.from({ length: STARS }, () => ({
            x: this.spread(),
            y: this.spread(),
            z: NEAREST + this.random() * (1 - NEAREST),
            color: COLORS[Math.floor(this.random() * COLORS.length)],
        }));
    }

    draw(context: CanvasRenderingContext2D, width: number, height: number, seconds: number, jump = 0): void {
        const speed = DRIFT + jump * jump * JUMP;
        const scale = Math.max(width, height) * 0.25;
        const cx = width / 2;
        const cy = height / 2;

        context.globalAlpha = 1;
        context.fillStyle = '#02050b';
        context.fillRect(0, 0, width, height);
        context.lineCap = 'round';

        for (const star of this.stars) {
            this.advance(star, speed * seconds);

            const tail = star.z + speed * 0.11;
            const near = 1 - star.z;

            context.globalAlpha = Math.min(1, near * 6) * (0.35 + near * 0.65);
            context.strokeStyle = jump > 0.4 ? '#b9dcff' : star.color;
            context.lineWidth = 0.7 + near * near * 1.9;
            context.beginPath();
            context.moveTo(cx + (star.x / tail) * scale, cy + (star.y / tail) * scale);
            context.lineTo(cx + (star.x / star.z) * scale + 0.01, cy + (star.y / star.z) * scale);
            context.stroke();
        }

        context.globalAlpha = 1;
        this.tunnel(context, width, height, jump);
    }

    private advance(star: Star, distance: number): void {
        star.z -= distance;

        if (star.z < NEAREST) {
            star.z += 1 - NEAREST;
            star.x = this.spread();
            star.y = this.spread();
        }
    }

    private tunnel(context: CanvasRenderingContext2D, width: number, height: number, jump: number): void {
        if (jump <= 0) {
            return;
        }

        const glow = context.createRadialGradient(width / 2, height / 2, 0, width / 2, height / 2, width / 2);
        glow.addColorStop(0, `rgba(120, 190, 255, ${jump * 0.5})`);
        glow.addColorStop(1, 'rgba(20, 70, 160, 0)');
        context.fillStyle = glow;
        context.fillRect(0, 0, width, height);
    }

    private spread(): number {
        return this.random() * 2 - 1;
    }
}
