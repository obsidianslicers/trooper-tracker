import { drawOrb } from './orb';
import { Snowfall } from './Snowfall';

interface Trunk {
    x: number;
    wide: number;
    lean: number;
    /** 0 at the back, 1 in front. */
    near: number;
}

interface Orb {
    x: number;
    y: number;
    size: number;
    phase: number;
}

const TRUNKS = 26;
const ORBS = 26;

/** The background on Life Day: giant trees at night, falling snow and orbs of light among them. */
export class SnowyForest {
    private readonly snow = new Snowfall(150);

    private readonly trunks: Trunk[];

    private readonly orbs: Orb[];

    private clock = 0;

    constructor(random: () => number = Math.random) {
        this.trunks = Array.from({ length: TRUNKS }, (_, i) => ({
            x: random(),
            wide: 0.012 + (i / TRUNKS) * 0.03 + random() * 0.012,
            lean: (random() - 0.5) * 0.03,
            near: i / TRUNKS,
        }));
        this.orbs = Array.from({ length: ORBS }, () => ({
            x: random(),
            y: 0.12 + random() * 0.8,
            size: 2 + random() * 5,
            phase: random() * Math.PI * 2,
        }));
    }

    draw(context: CanvasRenderingContext2D, width: number, height: number, seconds: number): void {
        this.clock += seconds;

        const night = context.createLinearGradient(0, 0, 0, height);
        night.addColorStop(0, '#0a0710');
        night.addColorStop(0.7, '#1d0d14');
        night.addColorStop(1, '#2c1416');
        context.globalAlpha = 1;
        context.fillStyle = night;
        context.fillRect(0, 0, width, height);

        this.trunks.forEach((trunk) => this.trunk(context, width, height, trunk));
        this.orbs.forEach((orb) => {
            const x = orb.x * width + Math.sin(this.clock * 0.22 + orb.phase) * 14;
            const y = orb.y * height + Math.sin(this.clock * 0.35 + orb.phase * 2) * 10;

            drawOrb(context, x, y, orb.size, 0.62 + 0.25 * Math.sin(this.clock * 0.6 + orb.phase));
        });
        this.snow.draw(context, width, height, this.clock);
    }

    private trunk(context: CanvasRenderingContext2D, width: number, height: number, { x, wide, lean, near }: Trunk): void {
        const size = Math.max(width, height);
        const half = (wide * size) / 2;
        const foot = x * width;
        const top = foot + lean * size;

        context.fillStyle = `rgb(${Math.round(30 - near * 20)}, ${Math.round(17 - near * 11)}, ${Math.round(26 - near * 17)})`;
        context.beginPath();
        context.moveTo(top - half * 0.7, 0);
        context.lineTo(top + half * 0.7, 0);
        context.quadraticCurveTo(foot + half * 0.8, height * 0.7, foot + half * 2.1, height);
        context.lineTo(foot - half * 2.1, height);
        context.quadraticCurveTo(foot - half * 0.8, height * 0.7, top - half * 0.7, 0);
        context.fill();
    }
}
