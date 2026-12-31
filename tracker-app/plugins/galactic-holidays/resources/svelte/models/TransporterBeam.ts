import { ease } from './easing';

interface Mote {
    x: number;
    y: number;
    size: number;
    speed: number;
    phase: number;
}

const COLUMNS = 7;
const MOTES = 900;
const COLORS = ['#ffe9b0', '#ffcf6b', '#ffffff', '#c9a0ff'];

/** Columns of falling sparkles that brighten, then thin out as what they carried arrives. */
export class TransporterBeam {
    private readonly motes: Mote[];

    constructor(random: () => number = Math.random) {
        this.motes = Array.from({ length: MOTES }, (_, i) => ({
            // near the middle of a column, so the beams have soft edges
            x: ((i % COLUMNS) + 0.5 + (random() + random() - 1) * 0.42) / COLUMNS,
            y: random(),
            size: 0.8 + random() ** 2 * 2.6,
            speed: 0.05 + random() * 0.22,
            phase: random() * Math.PI * 2,
        }));
    }

    draw(context: CanvasRenderingContext2D, width: number, height: number, at: number): void {
        const strength = ease(0.1, 1.2, at);

        context.globalCompositeOperation = 'source-over';
        context.globalAlpha = 1;
        context.fillStyle = '#000';
        context.fillRect(0, 0, width, height);
        context.globalCompositeOperation = 'lighter';

        for (let column = 0; column < COLUMNS; column++) {
            this.column(context, width, height, column, strength * (0.75 + 0.25 * Math.sin(at * 1.6 + column * 2)));
        }

        this.motes.forEach((mote, i) => {
            const y = (mote.y + at * mote.speed) % 1;

            context.globalAlpha = strength * (0.35 + 0.65 * Math.abs(Math.sin(at * 2.2 + mote.phase)));
            context.fillStyle = COLORS[i % COLORS.length];
            context.fillRect(mote.x * width, y * height, mote.size, mote.size * 3);
        });

        context.globalCompositeOperation = 'source-over';
        context.globalAlpha = 1;
    }

    private column(context: CanvasRenderingContext2D, width: number, height: number, column: number, strength: number): void {
        const wide = width / COLUMNS;
        const light = context.createLinearGradient(column * wide, 0, (column + 1) * wide, 0);

        light.addColorStop(0, 'rgba(255, 190, 90, 0)');
        light.addColorStop(0.5, `rgba(255, 200, 110, ${0.26 * strength})`);
        light.addColorStop(1, 'rgba(255, 190, 90, 0)');
        context.globalAlpha = 1;
        context.fillStyle = light;
        context.fillRect(column * wide, 0, wide, height);
    }
}
