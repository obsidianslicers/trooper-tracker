import { ArmoredTrooper } from './ArmoredTrooper';
import { ease } from './easing';

interface Formation {
    rows: number;
    /** How close the front rank comes; 1 fills the screen. */
    nearest: number;
    /** How brightly the front rank is lit, 0 to 1. */
    light: number;
}

const ROW_GAP = 1.1;
const FILE_GAP = 0.56;
const STEP = ROW_GAP / 4;
const HORIZON = 0.44;
const TROOPER = 1.75;
const EYE_HEIGHT = 0.62;

/** Ranks of 501st clone troopers marching toward the viewer out of the dark, in step. */
export class MarchingRanks {
    private troopers: ArmoredTrooper[] = [];

    private painted_for = '';

    constructor(private readonly formation: Formation) {}

    /** `steps` is how many steps they have taken; at a whole number both boots are down. */
    draw(context: CanvasRenderingContext2D, width: number, height: number, steps: number, detail = 1, reveal = 1): void {
        this.hangar(context, width, height);
        this.paintTroopers(height, detail);

        const walked = (steps * STEP) % ROW_GAP;
        const lift = Math.sin((steps % 1) * Math.PI) * (Math.floor(steps) % 2 === 0 ? 1 : -1);

        for (let row = this.formation.rows - 1; row >= 0; row--) {
            const away = this.formation.nearest + (row + 1) * ROW_GAP - walked;
            const tall = (height * TROOPER) / away;
            const floor = height * HORIZON + tall * EYE_HEIGHT;
            const gap = tall * FILE_GAP;
            const files = Math.ceil(width / 2 / gap) + 1;

            // the last rank fades in out of the dark, and the first fades out as it passes
            context.globalAlpha = Math.min(1, (this.farthest - away) / ROW_GAP)
                * ease(this.formation.nearest, this.formation.nearest + ROW_GAP * 0.5, away);

            for (let file = -files; file <= files; file++) {
                this.troopers[this.shadeOf(away)].draw(context, width / 2 + file * gap, floor, tall, lift);
            }
        }

        context.globalAlpha = 1 - reveal;
        context.fillStyle = '#020409';
        context.fillRect(0, 0, width, height);
        context.globalAlpha = 1;
    }

    private get farthest(): number {
        return this.formation.nearest + (this.formation.rows + 1) * ROW_GAP;
    }

    private shadeOf(away: number): number {
        const depth = (away - this.formation.nearest) / ROW_GAP;

        return Math.min(this.troopers.length - 1, Math.max(0, Math.floor(depth * 4)));
    }

    /** One picture for each quarter of a rank's depth, so armor lights up smoothly on the way. */
    private paintTroopers(height: number, detail: number): void {
        const size = `${height}x${detail}`;

        if (this.painted_for === size) {
            return;
        }

        this.painted_for = size;
        this.troopers = Array.from({ length: (this.formation.rows + 1) * 4 }, (_, i) => {
            const away = this.formation.nearest + (i / 4) * ROW_GAP;
            const light = this.formation.light * Math.min(1, ((this.formation.nearest + ROW_GAP) / away) ** 1.25);

            return new ArmoredTrooper(((height * TROOPER) / away) * detail, light);
        });
    }

    private hangar(context: CanvasRenderingContext2D, width: number, height: number): void {
        const horizon = height * HORIZON;
        const back = context.createLinearGradient(0, 0, 0, height);
        const glow = this.formation.light;

        back.addColorStop(0, '#020409');
        back.addColorStop(HORIZON, `rgb(${Math.round(8 + 22 * glow)}, ${Math.round(12 + 38 * glow)}, ${Math.round(20 + 62 * glow)})`);
        back.addColorStop(1, '#03060b');
        context.globalAlpha = 1;
        context.fillStyle = back;
        context.fillRect(0, 0, width, height);

        // lights in the hangar floor, meeting at the horizon
        context.strokeStyle = `rgba(110, 170, 255, ${0.22 * glow})`;
        context.lineWidth = 2;

        for (let line = -8; line <= 8; line++) {
            context.beginPath();
            context.moveTo(width / 2, horizon);
            context.lineTo(width / 2 + line * width * 0.28, height);
            context.stroke();
        }
    }
}
