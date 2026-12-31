interface Flake {
    x: number;
    y: number;
    size: number;
    phase: number;
}

const FALL = 0.035;

/** Slow snow; the larger flakes are nearer and fall faster. */
export class Snowfall {
    private readonly flakes: Flake[];

    constructor(count: number, random: () => number = Math.random) {
        this.flakes = Array.from({ length: count }, () => ({
            x: random(),
            y: random(),
            size: 0.6 + random() ** 2 * 2.2,
            phase: random() * Math.PI * 2,
        }));
    }

    draw(context: CanvasRenderingContext2D, width: number, height: number, clock: number): void {
        context.fillStyle = '#eaf1ff';

        for (const flake of this.flakes) {
            const x = (flake.x + Math.sin(clock * 0.4 + flake.phase) * 0.012) * width;
            const y = ((flake.y + clock * FALL * flake.size * 0.6) % 1) * height;

            context.globalAlpha = 0.25 + flake.size * 0.2;
            context.beginPath();
            context.arc(x, y, flake.size, 0, Math.PI * 2);
            context.fill();
        }

        context.globalAlpha = 1;
    }
}
